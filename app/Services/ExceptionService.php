<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use InvalidArgumentException;

class ExceptionService
{
    public const VALID_TYPES = [
        'CUSTOMS_HOLD',
        'WEATHER_DELAY',
        'PORT_CONGESTION',
        'DAMAGED',
        'MISROUTED',
        'DOCUMENTATION_ISSUE',
    ];

    public const VALID_SEVERITIES = [
        'LOW',
        'MEDIUM',
        'HIGH',
        'CRITICAL',
    ];

    public const VALID_STATUSES = [
        'OPEN',
        'INVESTIGATING',
        'RESOLVED',
    ];

    public function __construct(
        protected EtaService $etaService
    ) {}

    /**
     * Raise a new shipment exception.
     */
    public function raiseException(Shipment $shipment, array $data, ?User $actor = null): ShipmentException
    {
        $type = strtoupper($data['exception_type'] ?? 'PORT_CONGESTION');
        if (!in_array($type, self::VALID_TYPES)) {
            throw new InvalidArgumentException("Invalid exception type: {$type}");
        }

        $severity = strtoupper($data['severity'] ?? 'MEDIUM');
        if (!in_array($severity, self::VALID_SEVERITIES)) {
            throw new InvalidArgumentException("Invalid exception severity: {$severity}");
        }

        $detectedAt = isset($data['detected_at']) ? Carbon::parse($data['detected_at']) : now();

        $exception = ShipmentException::create([
            'shipment_id' => $shipment->id,
            'exception_type' => $type,
            'severity' => $severity,
            'status' => 'OPEN',
            'title' => $data['title'] ?? "Exception: {$type} reported",
            'description' => $data['description'] ?? "Operational exception raised on shipment {$shipment->shipment_number}",
            'detected_at' => $detectedAt,
            'reported_by_user_id' => $actor?->id,
        ]);

        // Auto-create tracking event indicating exception
        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'event_type' => 'EXCEPTION_FLAG',
            'status' => $shipment->status,
            'location_id' => $shipment->current_location_id,
            'location_name' => $shipment->currentLocation?->name ?? 'Operational Checkpoint',
            'latitude' => $shipment->current_latitude,
            'longitude' => $shipment->current_longitude,
            'event_time' => $detectedAt,
            'description' => "[EXCEPTION: {$type}] {$exception->title} - {$exception->description}",
            'created_by_user_id' => $actor?->id,
            'is_exception' => true,
        ]);

        // If delay hours added due to exception, bump estimated arrival
        if (!empty($data['additional_delay_hours'])) {
            $hours = (int) $data['additional_delay_hours'];
            $baseEta = $shipment->estimated_arrival ?? $shipment->expected_arrival;
            $newEta = $baseEta->copy()->addHours($hours);
            $this->etaService->applyToShipment($shipment, $newEta);
            $shipment->save();
        }

        // Notify customer
        Notification::create([
            'user_id' => $shipment->customer_id,
            'shipment_id' => $shipment->id,
            'type' => 'EXCEPTION_TRIGGERED',
            'title' => "Alert: {$type} on {$shipment->shipment_number}",
            'message' => $exception->description,
            'is_read' => false,
        ]);

        AuditService::log(
            $actor,
            'EXCEPTION_RAISED',
            'ShipmentException',
            $exception->id,
            null,
            $exception->toArray(),
            "Raised exception {$type} with severity {$severity} on shipment {$shipment->shipment_number}"
        );

        return $exception;
    }

    /**
     * Update exception status (e.g. INVESTIGATING or RESOLVED).
     */
    public function updateStatus(ShipmentException $exception, string $newStatus, ?string $notes = null, ?User $actor = null): ShipmentException
    {
        $newStatus = strtoupper($newStatus);
        if (!in_array($newStatus, self::VALID_STATUSES)) {
            throw new InvalidArgumentException("Invalid exception status: {$newStatus}");
        }

        $old = $exception->toArray();
        $exception->status = $newStatus;

        if ($notes) {
            $exception->resolution_notes = $notes;
        }

        if ($newStatus === 'RESOLVED') {
            $exception->resolved_at = now();
            $exception->resolved_by_user_id = $actor?->id;

            // Log clearance tracking event
            $shipment = $exception->shipment;
            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'event_type' => 'EXCEPTION_RESOLVED',
                'status' => $shipment->status,
                'location_id' => $shipment->current_location_id,
                'location_name' => $shipment->currentLocation?->name ?? 'Operational Checkpoint',
                'latitude' => $shipment->current_latitude,
                'longitude' => $shipment->current_longitude,
                'event_time' => now(),
                'description' => "[EXCEPTION RESOLVED: {$exception->exception_type}] " . ($notes ?? 'Resolved by operations team'),
                'created_by_user_id' => $actor?->id,
                'is_exception' => false,
            ]);

            // Notify customer of resolution
            Notification::create([
                'user_id' => $shipment->customer_id,
                'shipment_id' => $shipment->id,
                'type' => 'EXCEPTION_RESOLVED',
                'title' => "Resolved: {$exception->exception_type} on {$shipment->shipment_number}",
                'message' => $notes ?? 'Exception has been successfully cleared. Shipment operations resuming.',
                'is_read' => false,
            ]);
        }

        $exception->save();

        AuditService::log(
            $actor,
            'EXCEPTION_STATUS_UPDATED',
            'ShipmentException',
            $exception->id,
            $old,
            $exception->toArray(),
            "Exception #{$exception->id} status transitioned to {$newStatus}"
        );

        return $exception;
    }
}
