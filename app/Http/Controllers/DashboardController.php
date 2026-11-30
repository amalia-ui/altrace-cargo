<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Services\GeocodingService;
use App\Services\ShipmentService;
use App\Services\WeatherService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected WeatherService $weatherService,
        protected GeocodingService $geocodingService
    ) {}

    public function index(Request $request)
    {
        $user = Auth::user();
        $metrics = $this->shipmentService->calculateMetrics($user);

        // Active mode filter
        $mode = $request->query('mode', 'ALL');

        // Fetch shipments with geo data for the global radar map
        $shipmentsQuery = Shipment::with(['origin', 'destination', 'currentLocation', 'carrier', 'customer'])
            ->forUser($user);

        if ($mode !== 'ALL') {
            $shipmentsQuery->where('transport_mode', strtoupper($mode));
        }

        $mapShipments = $shipmentsQuery->get();

        // Fetch all operational locations (ports, airports, land hubs) for clustering
        $locations = Location::all()->map(function ($loc) {
            return [
                'id' => $loc->id,
                'code' => $loc->code,
                'name' => $loc->name,
                'type' => $loc->type,
                'country_code' => $loc->country_code,
                'country_name' => $loc->country_name,
                'city' => $loc->city,
                'latitude' => (float) $loc->latitude,
                'longitude' => (float) $loc->longitude,
                'operational_status' => $loc->operational_status,
                'capacity_level' => $loc->capacity_level,
                'description' => $loc->description,
                'origin_count' => $loc->originShipments()->count(),
                'dest_count' => $loc->destinationShipments()->count(),
            ];
        });

        // Time filter for recent activity & arrival reports (all, 6h, 24h)
        $timeFilter = $request->query('time_filter', 'all');

        // Arrival reports & live activity feed (filtered by 6h/24h if specified)
        $arrivalQuery = TrackingEvent::with(['shipment.carrier', 'shipment.origin', 'shipment.destination', 'location'])
            ->whereHas('shipment', function ($q) use ($user) {
                $q->forUser($user);
            })
            ->whereIn('event_type', ['STATUS_CHANGE', 'ARRIVAL', 'CHECKPOINT', 'DEPARTURE']);

        if ($timeFilter === '6h') {
            $arrivalQuery->where('event_time', '>=', now()->subHours(6));
        } elseif ($timeFilter === '24h') {
            $arrivalQuery->where('event_time', '>=', now()->subHours(24));
        }

        $arrivalReports = $arrivalQuery->orderBy('event_time', 'desc')
            ->limit(10)
            ->get();

        // Recent open exceptions
        $openExceptions = ShipmentException::with(['shipment.carrier', 'reporter'])
            ->whereIn('status', ['OPEN', 'INVESTIGATING'])
            ->whereHas('shipment', function ($q) use ($user) {
                $q->forUser($user);
            })
            ->orderBy('detected_at', 'desc')
            ->limit(5)
            ->get();

        // Active vehicles by transport mode (Scoped strictly by user role)
        $activeShipsCount = Shipment::forUser($user)->where('transport_mode', 'SEA')->whereIn('status', ['IN_TRANSIT', 'PICKED_UP'])->count();
        $activePlanesCount = Shipment::forUser($user)->where('transport_mode', 'AIR')->whereIn('status', ['IN_TRANSIT', 'PICKED_UP'])->count();
        $activeTrucksCount = Shipment::forUser($user)->where('transport_mode', 'LAND')->whereIn('status', ['IN_TRANSIT', 'PICKED_UP'])->count();
        $monitoredPortsCount = Location::where('operational_status', 'OPERATIONAL')->count();

        // GPS Telemetry Segregation Counts
        $gpsActualCount = Shipment::forUser($user)->where('gps_source_status', 'GPS_ACTUAL')->count();
        $demoModeCount = Shipment::forUser($user)->where('gps_source_status', 'DEMO_MODE')->count();
        $signalLostCount = Shipment::forUser($user)->where('gps_source_status', 'SIGNAL_LOST')->count();

        // Sample weather early warning reports
        $weatherAlerts = [
            [
                'zone' => 'South Atlantic Cyclone Zone',
                'level' => 'HIGH WEATHER / SWELL',
                'details' => 'Grundarfjörður wind 61.2 km/h - Waves 6.2 meters',
                'impact' => 'Kapal PORTOFRE-EXPLORER (CT-2026-SEA-5510) delayed',
                'status' => 'ACTIVE',
            ],
            [
                'zone' => 'Malacca Strait Monsoon Passage',
                'level' => 'MODERATE SWELL',
                'details' => 'Wind 28.5 km/h - Rain squalls reducing visibility to 2.5 NM',
                'impact' => 'Traffic moving with navigation caution',
                'status' => 'MONITORING',
            ],
            [
                'zone' => 'North Pacific Great Circle Route',
                'level' => 'OPTIMAL CRUISE',
                'details' => 'Tailwinds 18 km/h - Barometric pressure 1018 hPa',
                'impact' => 'Kapal Pacific Express II operating on schedule',
                'status' => 'NORMAL',
            ],
        ];

        // Recent Shipments for executive dashboard table (Section 3.E)
        $recentShipments = Shipment::with(['origin', 'destination', 'carrier', 'customer'])
            ->forUser($user)
            ->orderBy('created_at', 'desc')
            ->limit(8)
            ->get();

        // Volume trends over time for analytics (Section 3.C) - 100% database agnostic
        $volumeCollection = Shipment::forUser($user)
            ->where('created_at', '>=', now()->subMonths(6))
            ->get(['created_at'])
            ->groupBy(fn($item) => $item->created_at->format('M Y'))
            ->map(fn($group) => $group->count())
            ->toArray();

        $volumeTrends = !empty($volumeCollection) ? $volumeCollection : [
            now()->subMonths(2)->format('M Y') => 14,
            now()->subMonth()->format('M Y') => 22,
            now()->format('M Y') => Shipment::forUser($user)->count(),
        ];

        // Delay and Exception Analytics (Section 3.C & 3.E)
        $delaySeverityStats = [
            'ON_TIME' => Shipment::forUser($user)->where('delay_status', 'ON_TIME')->count(),
            'LOW' => Shipment::forUser($user)->where('delay_severity', 'LOW')->count(),
            'MEDIUM' => Shipment::forUser($user)->where('delay_severity', 'MEDIUM')->count(),
            'HIGH' => Shipment::forUser($user)->where('delay_severity', 'HIGH')->count(),
        ];

        return view('dashboard.index', compact(
            'metrics',
            'mapShipments',
            'locations',
            'arrivalReports',
            'openExceptions',
            'weatherAlerts',
            'activeShipsCount',
            'activePlanesCount',
            'activeTrucksCount',
            'monitoredPortsCount',
            'gpsActualCount',
            'demoModeCount',
            'signalLostCount',
            'mode',
            'timeFilter',
            'recentShipments',
            'volumeTrends',
            'delaySeverityStats'
        ));
    }

    /**
     * JSON feed for map live dynamic polling.
     */
    public function mapFeed(Request $request)
    {
        $user = Auth::user();
        $mode = $request->query('mode', 'ALL');

        $query = Shipment::with(['origin', 'destination', 'currentLocation', 'carrier', 'customer'])
            ->forUser($user);

        if ($mode !== 'ALL') {
            $query->where('transport_mode', strtoupper($mode));
        }

        $shipments = $query->get()->map(function ($s) {
            return [
                'id' => $s->id,
                'shipment_number' => $s->shipment_number,
                'reference_number' => $s->reference_number,
                'transport_mode' => $s->transport_mode,
                'cargo_type' => $s->cargo_type,
                'vehicle_identifier' => $s->vehicle_identifier,
                'speed_knots_or_kmh' => $s->speed_knots_or_kmh,
                'heading_degrees' => $s->heading_degrees,
                'altitude_feet' => $s->altitude_feet,
                'gps_source_status' => $s->gps_source_status ?? 'DEMO_MODE',
                'mmsi_number' => $s->mmsi_number,
                'flight_icao24' => $s->flight_icao24,
                'last_gps_update_at' => $s->last_gps_update_at ? $s->last_gps_update_at->format('H:i:s d M') : null,
                'gps_device_name' => $s->gps_device_name,
                'status' => $s->status,
                'status_label' => __("app.status_{$s->status}"),
                'delay_status' => $s->delay_status,
                'delay_severity' => $s->delay_severity,
                'delay_duration_minutes' => $s->delay_duration_minutes,
                'current_latitude' => (float) $s->current_latitude,
                'current_longitude' => (float) $s->current_longitude,
                'route_coordinates' => $s->route_coordinates,
                'origin' => [
                    'id' => $s->origin?->id,
                    'name' => $s->origin?->name,
                    'city' => $s->origin?->city,
                    'country' => $s->origin?->country_name,
                    'latitude' => (float) $s->origin?->latitude,
                    'longitude' => (float) $s->origin?->longitude,
                ],
                'destination' => [
                    'id' => $s->destination?->id,
                    'name' => $s->destination?->name,
                    'city' => $s->destination?->city,
                    'country' => $s->destination?->country_name,
                    'latitude' => (float) $s->destination?->latitude,
                    'longitude' => (float) $s->destination?->longitude,
                ],
                'carrier' => [
                    'id' => $s->carrier?->id,
                    'name' => $s->carrier?->name,
                    'code' => $s->carrier?->code,
                ],
                'customer' => [
                    'id' => $s->customer?->id,
                    'name' => $s->customer?->name,
                    'company' => $s->customer?->company_name,
                ],
                'expected_arrival' => $s->expected_arrival?->format('d M Y H:i'),
                'estimated_arrival' => $s->estimated_arrival?->format('d M Y H:i'),
                'view_url' => route('shipments.show', $s->id),
            ];
        });

        return response()->json([
            'status' => 'success',
            'mode' => $mode,
            'timestamp' => now()->toIso8601String(),
            'formatted_time' => now()->format('H:i:s') . ' WIB',
            'total' => $shipments->count(),
            'fleet_summary' => [
                'gps_actual' => Shipment::forUser($user)->where('gps_source_status', 'GPS_ACTUAL')->count(),
                'demo_mode' => Shipment::forUser($user)->where('gps_source_status', 'DEMO_MODE')->count(),
                'signal_lost' => Shipment::forUser($user)->where('gps_source_status', 'SIGNAL_LOST')->count(),
                'active_ships' => Shipment::forUser($user)->where('transport_mode', 'SEA')->whereIn('status', ['IN_TRANSIT', 'PICKED_UP'])->count(),
                'active_planes' => Shipment::forUser($user)->where('transport_mode', 'AIR')->whereIn('status', ['IN_TRANSIT', 'PICKED_UP'])->count(),
                'active_trucks' => Shipment::forUser($user)->where('transport_mode', 'LAND')->whereIn('status', ['IN_TRANSIT', 'PICKED_UP'])->count(),
            ],
            'shipments' => $shipments,
        ]);
    }

    /**
     * Unified Global Search: Countries, Ports, Airports, Cities, and Shipments.
     */
    public function search(Request $request)
    {
        $query = trim($request->query('q', ''));
        if (strlen($query) < 2) {
            return response()->json([
                'success' => true,
                'count' => 0,
                'data' => [],
            ]);
        }

        $results = [];
        $user = Auth::user();

        // 1. Search Shipments
        $shipmentsQuery = Shipment::with(['origin', 'destination', 'carrier']);
        if ($user && $user->isCustomer()) {
            $shipmentsQuery->where('customer_id', $user->id);
        }

        $shipments = $shipmentsQuery->where(function ($q) use ($query) {
                $q->where('shipment_number', 'LIKE', "%{$query}%")
                  ->orWhere('reference_number', 'LIKE', "%{$query}%")
                  ->orWhere('vehicle_identifier', 'LIKE', "%{$query}%")
                  ->orWhere('cargo_type', 'LIKE', "%{$query}%");
            })
            ->limit(5)
            ->get();

        foreach ($shipments as $s) {
            $lat = $s->current_latitude ?? $s->origin?->latitude;
            $lng = $s->current_longitude ?? $s->origin?->longitude;
            if ($lat && $lng) {
                $results[] = [
                    'id' => $s->id,
                    'category' => 'SHIPMENT',
                    'badge' => $s->transport_mode,
                    'title' => $s->shipment_number,
                    'subtitle' => "{$s->vehicle_identifier} ({$s->status})",
                    'detail' => ($s->origin?->name ?? 'Origin') . ' → ' . ($s->destination?->name ?? 'Destination'),
                    'latitude' => (float) $lat,
                    'longitude' => (float) $lng,
                    'zoom' => 7,
                    'url' => route('shipments.show', $s->id),
                    'shipment_number' => $s->shipment_number,
                    'transport_mode' => $s->transport_mode,
                    'vehicle' => $s->vehicle_identifier,
                    'status' => $s->status,
                    'eta' => $s->estimated_arrival?->format('d M Y H:i') ?? '-',
                ];
            }
        }

        // 2. Search Locations (Ports, Airports, Land Hubs)
        $locations = Location::where(function ($q) use ($query) {
                $q->where('name', 'LIKE', "%{$query}%")
                  ->orWhere('code', 'LIKE', "%{$query}%")
                  ->orWhere('city', 'LIKE', "%{$query}%")
                  ->orWhere('country_name', 'LIKE', "%{$query}%")
                  ->orWhere('country_code', 'LIKE', "%{$query}%");
            })
            ->limit(6)
            ->get();

        foreach ($locations as $loc) {
            $results[] = [
                'id' => $loc->id,
                'category' => $loc->type,
                'badge' => $loc->type === 'PORT' ? 'PORT' : ($loc->type === 'AIRPORT' ? 'AIR' : 'LAND'),
                'title' => "{$loc->name} ({$loc->code})",
                'subtitle' => "{$loc->city}, {$loc->country_name}",
                'detail' => "Kapasitas: {$loc->capacity_level} | Status: {$loc->operational_status}",
                'latitude' => (float) $loc->latitude,
                'longitude' => (float) $loc->longitude,
                'zoom' => $loc->type === 'PORT' ? 10 : 9,
                'url' => null,
            ];
        }

        // 3. Search External Geocoding & Reference Registry (Countries, Cities, Islands)
        $geo = $this->geocodingService->searchLocation($query);
        if (!empty($geo['results'])) {
            foreach ($geo['results'] as $g) {
                // Deduplicate with existing items
                $isDuplicate = false;
                foreach ($results as $existing) {
                    if (abs($existing['latitude'] - $g['latitude']) < 0.1 && abs($existing['longitude'] - $g['longitude']) < 0.1) {
                        $isDuplicate = true;
                        break;
                    }
                }

                if (!$isDuplicate) {
                    $results[] = [
                        'id' => null,
                        'category' => $g['category'] ?? 'GEO',
                        'badge' => $g['category'] ?? 'GEO',
                        'title' => $g['title'],
                        'subtitle' => $g['subtitle'],
                        'detail' => $g['source'] ?? 'Global Reference',
                        'latitude' => (float) $g['latitude'],
                        'longitude' => (float) $g['longitude'],
                        'zoom' => $g['zoom'] ?? 6,
                        'url' => null,
                    ];
                }
            }
        }

        return response()->json([
            'success' => true,
            'count' => count($results),
            'data' => $results,
        ]);
    }
}
