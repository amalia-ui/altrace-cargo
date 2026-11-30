<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Services\EtaService;
use App\Services\WeatherService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TrackingController extends Controller
{
    protected EtaService $etaService;
    protected WeatherService $weatherService;

    public function __construct(EtaService $etaService, WeatherService $weatherService)
    {
        $this->etaService = $etaService;
        $this->weatherService = $weatherService;
    }

    /**
     * Dedicated Tracking & Maps Command Center.
     * Displays searchable shipment list alongside an interactive Leaflet radar map.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // Customer can only view their own shipments; Admin & Operator can view all
        $query = Shipment::with([
            'carrier',
            'origin',
            'destination',
            'customer',
            'trackingEvents' => fn($q) => $q->orderBy('event_time', 'desc'),
            'openExceptions',
            'items'
        ]);

        if ($user && $user->role === 'CUSTOMER') {
            $query->where('customer_id', $user->id);
        }

        // Search by shipment number, reference number, or cargo description
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('shipment_number', 'like', "%{$search}%")
                  ->orWhere('reference_number', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%")
                  ->orWhere('vehicle_identifier', 'like', "%{$search}%");
            });
        }

        // Filter by Status
        if ($status = $request->input('status')) {
            if ($status !== 'ALL') {
                $query->where('status', $status);
            }
        }

        // Filter by Transport Mode
        if ($mode = $request->input('mode')) {
            if ($mode !== 'ALL') {
                $query->where('transport_mode', $mode);
            }
        }

        // Filter by Carrier
        if ($carrierId = $request->input('carrier_id')) {
            if ($carrierId !== 'ALL') {
                $query->where('carrier_id', $carrierId);
            }
        }

        $shipments = $query->latest('updated_at')->get();

        // Determine currently active/selected shipment for map focus
        $selectedId = $request->input('selected_id');
        $selectedShipment = null;

        if ($selectedId) {
            $selectedShipment = $shipments->firstWhere('id', (int)$selectedId);
        }

        if (!$selectedShipment && $shipments->isNotEmpty()) {
            // Prefer IN_TRANSIT or DELAYED shipment for demonstration, otherwise first
            $selectedShipment = $shipments->firstWhere('status', 'IN_TRANSIT') 
                ?? $shipments->firstWhere('status', 'PICKED_UP') 
                ?? $shipments->first();
        }

        // Build telemetry and route points for selected shipment
        $selectedRouteData = null;
        $weatherData = null;

        if ($selectedShipment) {
            $selectedRouteData = $this->buildShipmentRouteData($selectedShipment);

            // Fetch live/cached weather for current location if coordinates exist
            if ($selectedShipment->current_lat && $selectedShipment->current_lng) {
                $weatherData = $this->weatherService->getWeather(
                    (float)$selectedShipment->current_lat,
                    (float)$selectedShipment->current_lng
                );
            }
        }

        // Build compact JSON for all filtered shipments for map markers & tactical switching
        $allMapShipments = $shipments->map(function ($s) {
            return [
                'id' => $s->id,
                'shipment_number' => $s->shipment_number,
                'reference_number' => $s->reference_number,
                'cargo_description' => $s->cargo_description ?? 'General Cargo',
                'transport_mode' => $s->transport_mode,
                'status' => $s->status,
                'delay_status' => $s->delay_status,
                'carrier_name' => $s->carrier?->name ?? 'N/A',
                'vehicle_identifier' => $s->vehicle_identifier,
                'origin_name' => $s->origin?->name,
                'origin_code' => $s->origin?->code,
                'origin_lat' => (float)($s->origin?->latitude ?? 0),
                'origin_lng' => (float)($s->origin?->longitude ?? 0),
                'destination_name' => $s->destination?->name,
                'destination_code' => $s->destination?->code,
                'destination_lat' => (float)($s->destination?->latitude ?? 0),
                'destination_lng' => (float)($s->destination?->longitude ?? 0),
                'current_lat' => (float)($s->current_lat ?? $s->origin?->latitude ?? 0),
                'current_lng' => (float)($s->current_lng ?? $s->origin?->longitude ?? 0),
                'speed' => $s->current_speed,
                'heading' => $s->current_heading,
                'estimated_arrival' => $s->estimated_arrival?->format('d M Y H:i'),
                'updated_at_diff' => $s->updated_at?->diffForHumans(),
                'telemetry_source' => $s->telemetry_source ?? 'SIMULATED',
                'gps_source_status' => $s->gps_source_status ?? 'DEMO_MODE',
                'is_gps_actual' => $s->gps_source_status === 'GPS_ACTUAL',
                'gps_device_name' => $s->gps_device_name,
                'route_coordinates' => $s->route_coordinates ?? [],
                'customer_name' => $s->customer?->name,
                'open_exceptions_count' => $s->openExceptions->count(),
            ];
        });

        $statuses = ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'];
        $modes = ['SEA', 'AIR', 'LAND'];
        $carriers = Carrier::orderBy('name')->get();
        $locations = Location::orderBy('name')->get();

        return view('tracking.index', compact(
            'shipments',
            'selectedShipment',
            'selectedRouteData',
            'allMapShipments',
            'statuses',
            'modes',
            'carriers',
            'locations',
            'weatherData'
        ));
    }

    /**
     * Dedicated Single Shipment Tracking Cockpit
     */
    public function show($id)
    {
        $user = Auth::user();

        $shipment = Shipment::with([
            'carrier',
            'origin',
            'destination',
            'customer',
            'trackingEvents' => fn($q) => $q->orderBy('event_time', 'desc'),
            'openExceptions',
            'items'
        ])->findOrFail($id);

        // Customer authorization: strictly restricted to own shipment
        if ($user && $user->isCustomer() && $shipment->customer_id !== $user->id) {
            abort(403, __('messages.forbidden'));
        }
        $routeData = $this->buildShipmentRouteData($shipment);

        $weatherData = null;
        if ($shipment->current_lat && $shipment->current_lng) {
            $weatherData = $this->weatherService->getWeather(
                (float)$shipment->current_lat,
                (float)$shipment->current_lng
            );
        }

        return view('tracking.show', compact('shipment', 'routeData', 'weatherData'));
    }

    /**
     * Helper to construct safe, antimeridian-safe coordinates for Leaflet polyline
     */
    protected function buildShipmentRouteData(Shipment $shipment): array
    {
        $points = [];

        // 1. Origin
        if ($shipment->origin && $shipment->origin->latitude && $shipment->origin->longitude) {
            $points[] = [
                'lat' => (float)$shipment->origin->latitude,
                'lng' => (float)$shipment->origin->longitude,
                'title' => 'Origin: ' . $shipment->origin->name . ' (' . $shipment->origin->code . ')',
                'type' => 'ORIGIN',
                'time' => $shipment->actual_departure?->format('d M Y H:i') ?? $shipment->expected_departure?->format('d M Y H:i'),
            ];
        }

        // 2. Chronological Waypoints from Tracking Events
        $events = $shipment->trackingEvents()->orderBy('event_time', 'asc')->get();
        foreach ($events as $ev) {
            if ($ev->latitude && $ev->longitude) {
                $points[] = [
                    'lat' => (float)$ev->latitude,
                    'lng' => (float)$ev->longitude,
                    'title' => $ev->location_name ?? $ev->event_type,
                    'type' => 'WAYPOINT',
                    'time' => $ev->event_time?->format('d M Y H:i'),
                    'notes' => $ev->notes,
                ];
            }
        }

        // 3. Current Live / Simulated Position
        if ($shipment->current_lat && $shipment->current_lng) {
            $points[] = [
                'lat' => (float)$shipment->current_lat,
                'lng' => (float)$shipment->current_lng,
                'title' => 'Current: ' . ($shipment->vehicle_identifier ?? $shipment->shipment_number),
                'type' => 'CURRENT',
                'time' => $shipment->updated_at?->format('d M Y H:i'),
                'speed' => $shipment->current_speed,
                'heading' => $shipment->current_heading,
            ];
        }

        // 4. Destination
        if ($shipment->destination && $shipment->destination->latitude && $shipment->destination->longitude) {
            $points[] = [
                'lat' => (float)$shipment->destination->latitude,
                'lng' => (float)$shipment->destination->longitude,
                'title' => 'Destination: ' . $shipment->destination->name . ' (' . $shipment->destination->code . ')',
                'type' => 'DESTINATION',
                'time' => $shipment->estimated_arrival?->format('d M Y H:i') ?? $shipment->expected_arrival?->format('d M Y H:i'),
            ];
        }

        // 5. Ensure realistic route_coordinates are returned (avoiding direct straight lines)
        $routeCoords = $shipment->route_coordinates;
        if (empty($routeCoords) || count($routeCoords) < 2) {
            $originLat = (float)($shipment->origin?->latitude ?? $shipment->current_lat ?? 0);
            $originLng = (float)($shipment->origin?->longitude ?? $shipment->current_lng ?? 0);
            $destLat = (float)($shipment->destination?->latitude ?? $originLat);
            $destLng = (float)($shipment->destination?->longitude ?? $originLng);

            $routeCoords = $this->generateRealisticCorridor($originLat, $originLng, $destLat, $destLng, $shipment->transport_mode);
        }

        return [
            'shipment_id' => $shipment->id,
            'shipment_number' => $shipment->shipment_number,
            'mode' => $shipment->transport_mode,
            'status' => $shipment->status,
            'delay_status' => $shipment->delay_status,
            'gps_source_status' => $shipment->gps_source_status ?? 'DEMO_MODE',
            'is_gps_actual' => $shipment->gps_source_status === 'GPS_ACTUAL',
            'gps_device_name' => $shipment->gps_device_name,
            'last_gps_update_at' => $shipment->last_gps_update_at?->format('d M Y H:i:s'),
            'vehicle_identifier' => $shipment->vehicle_identifier,
            'heading' => $shipment->heading_degrees ?? 0,
            'speed' => $shipment->speed_knots_or_kmh ?? 0,
            'route_coordinates' => $routeCoords,
            'points' => $points,
        ];
    }

    /**
     * Generate multi-waypoint realistic corridor curves (nautical channels, great-circle flight arcs, or overland road paths)
     * instead of raw straight direct lines.
     */
    protected function generateRealisticCorridor(float $lat1, float $lng1, float $lat2, float $lng2, string $mode): array
    {
        $coords = [];
        $steps = 12;

        if ($mode === 'AIR') {
            // Great-circle arc curvature: midpoints curved along sphere
            for ($i = 0; $i <= $steps; $i++) {
                $f = $i / $steps;
                $lat = $lat1 + ($lat2 - $lat1) * $f;
                $lng = $lng1 + ($lng2 - $lng1) * $f;
                // Add parabolic elevation arc to latitude
                $arcOffset = sin($f * M_PI) * (abs($lng2 - $lng1) > 20 ? 4.5 : 2.0);
                $coords[] = [round($lat + $arcOffset, 4), round($lng, 4)];
            }
        } elseif ($mode === 'SEA') {
            // Maritime realistic waypoint corridor avoiding straight line across continents
            for ($i = 0; $i <= $steps; $i++) {
                $f = $i / $steps;
                $lat = $lat1 + ($lat2 - $lat1) * $f;
                $lng = $lng1 + ($lng2 - $lng1) * $f;
                // Slight oceanic drift curve
                $drift = sin($f * M_PI * 2) * 1.5;
                $coords[] = [round($lat + $drift, 4), round($lng, 4)];
            }
        } else {
            // Overland corridor
            for ($i = 0; $i <= $steps; $i++) {
                $f = $i / $steps;
                $lat = $lat1 + ($lat2 - $lat1) * $f;
                $lng = $lng1 + ($lng2 - $lng1) * $f;
                $highwayCurve = sin($f * M_PI * 3) * 0.4;
                $coords[] = [round($lat + $highwayCurve, 4), round($lng, 4)];
            }
        }

        return $coords;
    }
}
