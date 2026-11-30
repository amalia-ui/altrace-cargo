<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class TrackingService
{
    public function __construct(
        protected EtaService $etaService,
        protected WeatherService $weatherService
    ) {}

    /**
     * Add a tracking checkpoint or status event.
     */
    public function addEvent(Shipment $shipment, array $data, ?User $actor = null): TrackingEvent
    {
        $eventTime = isset($data['event_time']) ? Carbon::parse($data['event_time']) : now();

        $latitude = $data['latitude'] ?? null;
        $longitude = $data['longitude'] ?? null;

        // Auto-fetch weather snapshot if coordinates are provided and weather isn't supplied
        $weatherCondition = $data['weather_condition'] ?? null;
        $weatherTemp = $data['weather_temperature'] ?? null;

        if ($latitude && $longitude && !$weatherCondition) {
            $weather = $this->weatherService->getWeatherAtCoordinates((float) $latitude, (float) $longitude);
            if ($weather['success']) {
                $weatherCondition = $weather['condition'];
                $weatherTemp = $weather['temperature'];
            }
        }

        $event = TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'event_type' => $data['event_type'] ?? 'CHECKPOINT',
            'status' => $data['status'] ?? $shipment->status,
            'location_id' => $data['location_id'] ?? null,
            'location_name' => $data['location_name'] ?? ($shipment->currentLocation?->name ?? 'In Transit Location'),
            'latitude' => $latitude,
            'longitude' => $longitude,
            'event_time' => $eventTime,
            'description' => $data['description'] ?? 'Shipment checkpoint scanned.',
            'created_by_user_id' => $actor?->id,
            'is_exception' => (bool) ($data['is_exception'] ?? false),
            'weather_condition' => $weatherCondition,
            'weather_temperature' => $weatherTemp,
        ]);

        // Update shipment current position if valid coordinates supplied
        if ($latitude && $longitude) {
            $shipment->current_latitude = $latitude;
            $shipment->current_longitude = $longitude;
        }

        if (!empty($data['location_id'])) {
            $shipment->current_location_id = $data['location_id'];
        }

        // If new estimated arrival provided with event, recalculate ETA
        if (!empty($data['estimated_arrival'])) {
            $this->etaService->applyToShipment($shipment, Carbon::parse($data['estimated_arrival']));
        }

        $shipment->save();

        // Send In-App notification to customer
        Notification::create([
            'user_id' => $shipment->customer_id,
            'shipment_id' => $shipment->id,
            'type' => $event->is_exception ? 'EXCEPTION_TRIGGERED' : 'STATUS_UPDATE',
            'title' => "Tracking Update: {$shipment->shipment_number}",
            'message' => "{$event->description} ({$event->location_name})",
            'is_read' => false,
        ]);

        AuditService::log(
            $actor,
            'TRACKING_EVENT_ADDED',
            'Shipment',
            $shipment->id,
            null,
            $event->toArray(),
            "Added tracking event: {$event->description}"
        );

        return $event;
    }

    /**
     * Retrieve chronologically ordered timeline.
     */
    public function getTimeline(Shipment $shipment): Collection
    {
        return $shipment->trackingEvents()->with(['location', 'creator'])->orderBy('event_time', 'desc')->get();
    }
}
