<?php

namespace App\Services;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ShipmentService
{
    public const VALID_TRANSITIONS = [
        'CREATED' => ['BOOKED'],
        'BOOKED' => ['PICKED_UP'],
        'PICKED_UP' => ['IN_TRANSIT'],
        'IN_TRANSIT' => ['DELIVERED'],
        'DELIVERED' => [], // Terminal status
    ];

    public function __construct(
        protected EtaService $etaService,
        protected TrackingService $trackingService
    ) {}

    /**
     * Validate whether transitioning from $current to $new is permitted.
     */
    public function validateStatusTransition(string $current, string $next): bool
    {
        $current = strtoupper($current);
        $next = strtoupper($next);

        if ($current === $next) {
            return true;
        }

        $allowed = self::VALID_TRANSITIONS[$current] ?? [];
        return in_array($next, $allowed);
    }

    /**
     * Create a new shipment with relations and initial tracking event.
     */
    public function createShipment(array $data, ?User $actor = null): Shipment
    {
        return DB::transaction(function () use ($data, $actor) {
            $mode = strtoupper($data['transport_mode'] ?? 'SEA');
            $shipmentNumber = $data['shipment_number'] ?? $this->generateShipmentNumber($mode);

            $origin = Location::findOrFail($data['origin_location_id']);
            $destination = Location::findOrFail($data['destination_location_id']);

            $expectedDeparture = Carbon::parse($data['expected_departure'] ?? now());
            $expectedArrival = Carbon::parse($data['expected_arrival'] ?? now()->addDays(5));
            $estimatedArrival = !empty($data['estimated_arrival'])
                ? Carbon::parse($data['estimated_arrival'])
                : $expectedArrival->copy();

            $shipment = new Shipment([
                'shipment_number' => $shipmentNumber,
                'reference_number' => $data['reference_number'] ?? ('REF-' . strtoupper(Str::random(8))),
                'customer_id' => $data['customer_id'],
                'carrier_id' => $data['carrier_id'],
                'origin_location_id' => $origin->id,
                'destination_location_id' => $destination->id,
                'current_location_id' => $origin->id,
                'transport_mode' => $mode,
                'cargo_type' => strtoupper($data['cargo_type'] ?? 'CONTAINER'),
                'total_weight_kg' => (float) ($data['total_weight_kg'] ?? 1000.0),
                'total_volume_cbm' => (float) ($data['total_volume_cbm'] ?? 10.0),
                'vehicle_identifier' => $data['vehicle_identifier'] ?? $this->generateVehicleIdentifier($mode),
                'speed_knots_or_kmh' => isset($data['speed_knots_or_kmh']) ? (float) $data['speed_knots_or_kmh'] : null,
                'heading_degrees' => isset($data['heading_degrees']) ? (int) $data['heading_degrees'] : null,
                'status' => 'CREATED',
                'expected_departure' => $expectedDeparture,
                'actual_departure' => null,
                'expected_arrival' => $expectedArrival,
                'estimated_arrival' => $estimatedArrival,
                'actual_arrival' => null,
                'current_latitude' => $origin->latitude,
                'current_longitude' => $origin->longitude,
                'route_coordinates' => $data['route_coordinates'] ?? [
                    [$origin->latitude, $origin->longitude],
                    [$destination->latitude, $destination->longitude],
                ],
                'notes' => $data['notes'] ?? null,
            ]);

            $this->etaService->applyToShipment($shipment, $estimatedArrival);
            $shipment->save();

            // Insert shipment items if provided
            if (!empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $itemData) {
                    ShipmentItem::create([
                        'shipment_id' => $shipment->id,
                        'item_name' => $itemData['item_name'] ?? 'General Cargo Consignment',
                        'package_type' => strtoupper($itemData['package_type'] ?? 'CARTON'),
                        'quantity' => (int) ($itemData['quantity'] ?? 1),
                        'weight_kg' => (float) ($itemData['weight_kg'] ?? 100.0),
                        'volume_cbm' => isset($itemData['volume_cbm']) ? (float) $itemData['volume_cbm'] : null,
                        'hs_code' => $itemData['hs_code'] ?? null,
                        'is_hazardous' => (bool) ($itemData['is_hazardous'] ?? false),
                    ]);
                }
            } else {
                ShipmentItem::create([
                    'shipment_id' => $shipment->id,
                    'item_name' => 'Initial Consignment Goods',
                    'package_type' => 'CONTAINER_20FT',
                    'quantity' => 1,
                    'weight_kg' => $shipment->total_weight_kg,
                    'volume_cbm' => $shipment->total_volume_cbm,
                    'hs_code' => '8471.30.00',
                    'is_hazardous' => false,
                ]);
            }

            // Initial tracking event
            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'event_type' => 'STATUS_CHANGE',
                'status' => 'CREATED',
                'location_id' => $origin->id,
                'location_name' => $origin->name,
                'latitude' => $origin->latitude,
                'longitude' => $origin->longitude,
                'event_time' => now(),
                'description' => "Shipment order booked and manifest registered at {$origin->name}.",
                'created_by_user_id' => $actor?->id,
                'is_exception' => false,
            ]);

            // Notification
            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'type' => 'STATUS_UPDATE',
                'title' => "Shipment Created: {$shipment->shipment_number}",
                'message' => "Your shipment from {$origin->name} to {$destination->name} has been initiated.",
                'is_read' => false,
            ]);

            AuditService::log(
                $actor,
                'CREATE_SHIPMENT',
                'Shipment',
                $shipment->id,
                null,
                $shipment->toArray(),
                "Created new shipment {$shipment->shipment_number}"
            );

            return $shipment->fresh(['customer', 'carrier', 'origin', 'destination', 'items', 'trackingEvents']);
        });
    }

    /**
     * Transition status with validation, tracking event and audit log.
     */
    public function transitionStatus(Shipment $shipment, string $newStatus, array $eventDetails = [], ?User $actor = null): Shipment
    {
        $newStatus = strtoupper($newStatus);

        if (!$this->validateStatusTransition($shipment->status, $newStatus)) {
            throw new InvalidArgumentException(
                "Cannot transition shipment {$shipment->shipment_number} from status [{$shipment->status}] to [{$newStatus}]. Strictly prohibited by business rules."
            );
        }

        $oldStatus = $shipment->status;
        $old = $shipment->toArray();

        $shipment->status = $newStatus;

        if ($newStatus === 'PICKED_UP' && !$shipment->actual_departure) {
            $shipment->actual_departure = now();
        }

        if ($newStatus === 'DELIVERED') {
            $shipment->actual_arrival = now();
            // Re-evaluate on-time delivery
            if ($shipment->actual_arrival->greaterThan($shipment->expected_arrival)) {
                $shipment->delay_status = 'DELAYED';
            } else {
                $shipment->delay_status = 'ON_TIME';
            }
            $shipment->current_location_id = $shipment->destination_location_id;
            $shipment->current_latitude = $shipment->destination?->latitude;
            $shipment->current_longitude = $shipment->destination?->longitude;
        }

        $shipment->save();

        // Add corresponding tracking event
        $locName = $eventDetails['location_name'] ?? ($shipment->currentLocation?->name ?? 'Checkpoint Hub');
        $desc = $eventDetails['description'] ?? "Shipment status updated to {$newStatus}.";

        $this->trackingService->addEvent($shipment, [
            'event_type' => 'STATUS_CHANGE',
            'status' => $newStatus,
            'location_id' => $eventDetails['location_id'] ?? $shipment->current_location_id,
            'location_name' => $locName,
            'latitude' => $eventDetails['latitude'] ?? $shipment->current_latitude,
            'longitude' => $eventDetails['longitude'] ?? $shipment->current_longitude,
            'description' => $desc,
            'event_time' => now(),
            'is_exception' => false,
        ], $actor);

        // In-app notifications for customer
        if ($shipment->customer_id) {
            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'type' => 'STATUS_UPDATE',
                'title' => "Shipment {$newStatus}: {$shipment->shipment_number}",
                'message' => "Shipment status changed from {$oldStatus} to {$newStatus}. {$desc}",
                'is_read' => false,
            ]);

            if ($shipment->delay_status === 'DELAYED' && $newStatus !== 'DELIVERED') {
                Notification::create([
                    'user_id' => $shipment->customer_id,
                    'shipment_id' => $shipment->id,
                    'type' => 'DELAY_ALERT',
                    'title' => "Delay Detected: {$shipment->shipment_number}",
                    'message' => "Shipment {$shipment->shipment_number} has experienced an arrival delay.",
                    'is_read' => false,
                ]);
            }
        }

        AuditService::log(
            $actor,
            'STATUS_TRANSITION',
            'Shipment',
            $shipment->id,
            ['status' => $oldStatus],
            ['status' => $newStatus],
            "Transitioned status of {$shipment->shipment_number} from {$oldStatus} to {$newStatus}"
        );

        return $shipment;
    }

    /**
     * Update editable shipment metadata.
     */
    public function updateShipment(Shipment $shipment, array $data, ?User $actor = null): Shipment
    {
        $old = $shipment->toArray();

        if (isset($data['vehicle_identifier'])) {
            $shipment->vehicle_identifier = $data['vehicle_identifier'];
        }
        if (isset($data['total_weight_kg'])) {
            $shipment->total_weight_kg = (float) $data['total_weight_kg'];
        }
        if (isset($data['total_volume_cbm'])) {
            $shipment->total_volume_cbm = (float) $data['total_volume_cbm'];
        }
        if (isset($data['notes'])) {
            $shipment->notes = $data['notes'];
        }
        if (isset($data['speed_knots_or_kmh'])) {
            $shipment->speed_knots_or_kmh = (float) $data['speed_knots_or_kmh'];
        }
        if (isset($data['heading_degrees'])) {
            $shipment->heading_degrees = (int) $data['heading_degrees'];
        }
        if (!empty($data['estimated_arrival'])) {
            $this->etaService->applyToShipment($shipment, Carbon::parse($data['estimated_arrival']));
        }

        $shipment->save();

        AuditService::log(
            $actor,
            'UPDATE_SHIPMENT',
            'Shipment',
            $shipment->id,
            $old,
            $shipment->toArray(),
            "Updated shipment details for {$shipment->shipment_number}"
        );

        return $shipment;
    }

    /**
     * Delete shipment with cascade and audit log.
     */
    public function deleteShipment(Shipment $shipment, ?User $actor = null): bool
    {
        $shipmentNumber = $shipment->shipment_number;
        $id = $shipment->id;
        $old = $shipment->toArray();

        $deleted = $shipment->delete();

        AuditService::log(
            $actor,
            'DELETE_SHIPMENT',
            'Shipment',
            $id,
            $old,
            null,
            "Deleted shipment {$shipmentNumber}"
        );

        return $deleted;
    }

    /**
     * Calculate comprehensive dashboard metrics from real database data.
     */
    public function calculateMetrics(?User $forUser = null): array
    {
        $query = Shipment::query()->forUser($forUser);

        $total = (clone $query)->count();
        $inTransit = (clone $query)->where('status', 'IN_TRANSIT')->count();
        $delivered = (clone $query)->where('status', 'DELIVERED')->count();
        $pickedUp = (clone $query)->where('status', 'PICKED_UP')->count();
        $booked = (clone $query)->where('status', 'BOOKED')->count();
        $created = (clone $query)->where('status', 'CREATED')->count();

        $delayed = (clone $query)->whereIn('delay_status', ['DELAYED', 'CRITICAL_DELAY'])->count();
        $criticalDelay = (clone $query)->where('delay_status', 'CRITICAL_DELAY')->count();

        $sea = (clone $query)->where('transport_mode', 'SEA')->count();
        $air = (clone $query)->where('transport_mode', 'AIR')->count();
        $land = (clone $query)->where('transport_mode', 'LAND')->count();

        // Open exceptions
        $openExceptionsQuery = DB::table('shipment_exceptions')
            ->join('shipments', 'shipment_exceptions.shipment_id', '=', 'shipments.id')
            ->whereIn('shipment_exceptions.status', ['OPEN', 'INVESTIGATING']);

        if ($forUser && !$forUser->isAdmin() && !$forUser->isOperator()) {
            $openExceptionsQuery->where('shipments.customer_id', $forUser->id);
        }
        $openExceptions = $openExceptionsQuery->count();

        $delayRate = $total > 0 ? round(($delayed / $total) * 100, 1) : 0;
        $onTimeRate = $total > 0 ? round((($total - $delayed) / $total) * 100, 1) : 100;

        // Carrier breakdown
        $carriers = Carrier::withCount(['shipments' => function ($q) use ($forUser) {
            $q->forUser($forUser);
        }])->get()->map(fn($c) => [
            'name' => $c->name,
            'code' => $c->code,
            'mode' => $c->mode,
            'count' => $c->shipments_count,
        ]);

        return [
            'total_shipments' => $total,
            'in_transit' => $inTransit,
            'delivered' => $delivered,
            'picked_up' => $pickedUp,
            'booked' => $booked,
            'created' => $created,
            'delayed' => $delayed,
            'critical_delay' => $criticalDelay,
            'open_exceptions' => $openExceptions,
            'delay_rate_percent' => $delayRate,
            'on_time_rate_percent' => $onTimeRate,
            'by_mode' => [
                'SEA' => $sea,
                'AIR' => $air,
                'LAND' => $land,
            ],
            'by_status' => [
                'CREATED' => $created,
                'BOOKED' => $booked,
                'PICKED_UP' => $pickedUp,
                'IN_TRANSIT' => $inTransit,
                'DELIVERED' => $delivered,
            ],
            'carriers' => $carriers,
        ];
    }

    protected function generateShipmentNumber(string $mode): string
    {
        $year = date('Y');
        $prefix = match ($mode) {
            'AIR' => 'AIR',
            'LAND' => 'LND',
            default => 'SEA',
        };
        $rand = strtoupper(Str::random(5));
        return "CT-{$year}-{$prefix}-{$rand}";
    }

    protected function generateVehicleIdentifier(string $mode): string
    {
        return match ($mode) {
            'AIR' => 'Boeing 777F (' . Str::upper(Str::random(6)) . ')',
            'LAND' => 'Scania R500 (' . Str::upper(Str::random(6)) . ')',
            default => 'MV Pacific Star (' . Str::upper(Str::random(6)) . ')',
        };
    }
}
