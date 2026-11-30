<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LiveTrackingEngineService
{
    public function __construct(
        protected WeatherService $weatherService
    ) {}

    /**
     * Process live GPS ping from driver's mobile device (via HTML5 Geolocation API)
     * or dedicated telematics hardware.
     */
    public function recordDriverGpsPing(Shipment $shipment, array $data, ?User $actor = null): array
    {
        $lat = isset($data['latitude']) ? (float) $data['latitude'] : null;
        $lng = isset($data['longitude']) ? (float) $data['longitude'] : null;
        $speed = isset($data['speed']) ? (float) $data['speed'] : null;
        $heading = isset($data['heading']) ? (int) $data['heading'] : null;
        $altitude = isset($data['altitude']) ? (int) $data['altitude'] : null;
        $accuracy = isset($data['accuracy']) ? (float) $data['accuracy'] : null;
        $deviceName = $data['device_name'] ?? 'Driver Mobile Browser (HTML5 Geolocation)';

        if (!$lat || !$lng) {
            return [
                'success' => false,
                'message' => 'Koordinat lintang (latitude) dan bujur (longitude) tidak valid.',
            ];
        }

        // Update shipment current location & live telematics
        $shipment->current_latitude = $lat;
        $shipment->current_longitude = $lng;
        if ($speed !== null) {
            $shipment->speed_knots_or_kmh = $speed;
        }
        if ($heading !== null) {
            $shipment->heading_degrees = $heading;
        }
        if ($altitude !== null) {
            $shipment->altitude_feet = $altitude;
        }
        $shipment->gps_source_status = 'GPS_ACTUAL';
        $shipment->last_gps_update_at = now();
        $shipment->gps_device_name = $deviceName;

        // Append to route coordinates if array exists
        $routeCoords = $shipment->route_coordinates ?? [];
        $routeCoords[] = [$lat, $lng];
        $shipment->route_coordinates = $routeCoords;

        $shipment->save();

        // Check weather snapshot asynchronously/gracefully
        $weatherCondition = null;
        $weatherTemp = null;
        try {
            $weather = $this->weatherService->getWeatherAtCoordinates($lat, $lng);
            if (!empty($weather['success'])) {
                $weatherCondition = $weather['condition'] ?? null;
                $weatherTemp = $weather['temperature'] ?? null;
            }
        } catch (\Throwable $e) {
            // Non-blocking
        }

        // Record tracking checkpoint event
        $accuracyText = $accuracy ? " (Akurasi: ±" . round($accuracy, 1) . "m)" : "";
        $speedText = $speed !== null ? " - Kecepatan: " . round($speed, 1) . " km/h" : "";
        $headingText = $heading !== null ? " - Arah: " . $heading . "°" : "";

        $event = TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'event_type' => 'CHECKPOINT',
            'status' => $shipment->status,
            'location_id' => null,
            'location_name' => "Posisi GPS Aktual ({$lat}, {$lng})",
            'latitude' => $lat,
            'longitude' => $lng,
            'speed_knots_or_kmh' => $speed,
            'heading_degrees' => $heading,
            'event_time' => now(),
            'description' => "Pembaruan telematika GPS driver terkini{$accuracyText}{$speedText}{$headingText} via {$deviceName}.",
            'created_by_user_id' => $actor?->id,
            'is_exception' => false,
            'weather_condition' => $weatherCondition,
            'weather_temperature' => $weatherTemp,
        ]);

        return [
            'success' => true,
            'message' => 'Koordinat GPS driver berhasil diperbarui dan dicatat ke riwayat perjalanan.',
            'shipment_number' => $shipment->shipment_number,
            'gps_status' => 'GPS_ACTUAL',
            'latitude' => $lat,
            'longitude' => $lng,
            'speed' => $speed,
            'heading' => $heading,
            'updated_at' => $shipment->last_gps_update_at->format('Y-m-d H:i:s'),
            'event_id' => $event->id,
        ];
    }

    /**
     * Ingest physical GPS tracker hardware ping (e.g. Teltonika, Queclink, Concox, or custom IoT device).
     */
    public function ingestIotGpsPing(array $data): array
    {
        $deviceId = $data['device_id'] ?? $data['imei'] ?? null;
        $shipmentNumber = $data['shipment_number'] ?? null;

        $query = Shipment::query();
        if ($shipmentNumber) {
            $query->where('shipment_number', $shipmentNumber);
        } elseif ($deviceId) {
            $query->where(function ($q) use ($deviceId) {
                $q->where('vehicle_identifier', $deviceId)
                  ->orWhere('gps_device_name', $deviceId);
            });
        }

        $shipment = $query->first();

        // If not explicitly matched, attach to the most recent active in-transit shipment
        if (!$shipment) {
            $shipment = Shipment::where('status', 'IN_TRANSIT')->latest('updated_at')->first();
        }

        if (!$shipment) {
            return [
                'success' => false,
                'message' => 'No active shipment found matching device ID or shipment number.',
            ];
        }

        $pingData = [
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'speed' => $data['speed'] ?? null,
            'heading' => $data['heading'] ?? null,
            'altitude' => $data['altitude'] ?? null,
            'accuracy' => $data['accuracy'] ?? null,
            'device_name' => $deviceId ? "Physical GPS Tracker ({$deviceId})" : 'External IoT GPS Hardware',
        ];

        return $this->recordDriverGpsPing($shipment, $pingData, null);
    }

    /**
     * Process marine AIS (Automatic Identification System) message ingest.
     * Supports AIS Type 1, 2, 3 position reports (MMSI, SOG, COG, lat, lon).
     */
    public function ingestAisPacket(array $aisData): array
    {
        $mmsi = $aisData['mmsi'] ?? null;
        $lat = isset($aisData['latitude']) ? (float) $aisData['latitude'] : null;
        $lng = isset($aisData['longitude']) ? (float) $aisData['longitude'] : null;
        $sog = isset($aisData['sog_knots']) ? (float) $aisData['sog_knots'] : (isset($aisData['speed']) ? (float) $aisData['speed'] : null);
        $cog = isset($aisData['cog_degrees']) ? (int) $aisData['cog_degrees'] : (isset($aisData['heading']) ? (int) $aisData['heading'] : null);
        $vesselName = $aisData['vessel_name'] ?? null;
        $navStatus = $aisData['navigational_status'] ?? 'Under way using engine';

        if (!$mmsi || !$lat || !$lng) {
            return [
                'success' => false,
                'message' => 'Parameter AIS wajib tidak lengkap (memerlukan MMSI, latitude, longitude).',
            ];
        }

        // Find shipment by MMSI or vessel identifier
        $shipment = Shipment::where('transport_mode', 'SEA')
            ->where(function ($q) use ($mmsi, $vesselName) {
                $q->where('mmsi_number', $mmsi);
                if ($vesselName) {
                    $q->orWhere('vehicle_identifier', 'LIKE', "%{$vesselName}%");
                }
            })
            ->first();

        if (!$shipment) {
            return [
                'success' => false,
                'message' => "Tidak ada kapal kargo aktif yang cocok dengan MMSI: {$mmsi}.",
            ];
        }

        $shipment->current_latitude = $lat;
        $shipment->current_longitude = $lng;
        if ($sog !== null) {
            $shipment->speed_knots_or_kmh = $sog;
        }
        if ($cog !== null) {
            $shipment->heading_degrees = $cog;
        }
        $shipment->mmsi_number = (string) $mmsi;
        $shipment->gps_source_status = 'GPS_ACTUAL';
        $shipment->last_gps_update_at = now();
        $shipment->gps_device_name = "Marine AIS Transponder (MMSI: {$mmsi})";
        $shipment->save();

        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'event_type' => 'CHECKPOINT',
            'status' => $shipment->status,
            'location_name' => "Posisi AIS Kapal ({$lat}, {$lng})",
            'latitude' => $lat,
            'longitude' => $lng,
            'speed_knots_or_kmh' => $sog,
            'heading_degrees' => $cog,
            'event_time' => now(),
            'description' => "Pembaruan telemetri AIS laut - Kecepatan: {$sog} knots, Haluan: {$cog}°, Status: {$navStatus}.",
            'is_exception' => false,
        ]);

        return [
            'success' => true,
            'message' => "Data AIS kapal {$shipment->vehicle_identifier} (MMSI: {$mmsi}) berhasil diterima.",
            'shipment_number' => $shipment->shipment_number,
            'vessel' => $shipment->vehicle_identifier,
            'mmsi' => $mmsi,
            'latitude' => $lat,
            'longitude' => $lng,
            'sog_knots' => $sog,
            'cog_degrees' => $cog,
        ];
    }

    /**
     * Process ADS-B (Automatic Dependent Surveillance–Broadcast) aircraft state vector ingest.
     */
    public function ingestAdsbStateVector(array $adsbData): array
    {
        $icao24 = strtolower($adsbData['icao24'] ?? '');
        $callsign = trim($adsbData['callsign'] ?? '');
        $lat = isset($adsbData['latitude']) ? (float) $adsbData['latitude'] : null;
        $lng = isset($adsbData['longitude']) ? (float) $adsbData['longitude'] : null;
        $altitude = isset($adsbData['altitude_feet']) ? (int) $adsbData['altitude_feet'] : null;
        $velocity = isset($adsbData['velocity_kmh']) ? (float) $adsbData['velocity_kmh'] : null;
        $heading = isset($adsbData['true_track_degrees']) ? (int) $adsbData['true_track_degrees'] : null;

        if (!$icao24 || !$lat || !$lng) {
            return [
                'success' => false,
                'message' => 'Parameter ADS-B wajib tidak lengkap (memerlukan ICAO24, latitude, longitude).',
            ];
        }

        // Find air shipment
        $shipment = Shipment::where('transport_mode', 'AIR')
            ->where(function ($q) use ($icao24, $callsign) {
                if ($icao24) {
                    $q->where('flight_icao24', $icao24);
                }
                if ($callsign) {
                    $q->orWhere('vehicle_identifier', 'LIKE', "%{$callsign}%");
                }
            })
            ->first();

        if (!$shipment) {
            return [
                'success' => false,
                'message' => "Tidak ada penerbangan kargo aktif yang cocok dengan ICAO24: {$icao24}.",
            ];
        }

        $shipment->current_latitude = $lat;
        $shipment->current_longitude = $lng;
        if ($velocity !== null) {
            $shipment->speed_knots_or_kmh = $velocity;
        }
        if ($heading !== null) {
            $shipment->heading_degrees = $heading;
        }
        if ($altitude !== null) {
            $shipment->altitude_feet = $altitude;
        }
        $shipment->flight_icao24 = $icao24;
        $shipment->gps_source_status = 'GPS_ACTUAL';
        $shipment->last_gps_update_at = now();
        $shipment->gps_device_name = "ADS-B Mode-S Transponder ({$icao24})";
        $shipment->save();

        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'event_type' => 'CHECKPOINT',
            'status' => $shipment->status,
            'location_name' => "Posisi ADS-B Pesawat ({$lat}, {$lng})",
            'latitude' => $lat,
            'longitude' => $lng,
            'speed_knots_or_kmh' => $velocity,
            'heading_degrees' => $heading,
            'event_time' => now(),
            'description' => "Pembaruan telemetri ADS-B penerbangan kargo - Ketinggian: {$altitude} ft, Kecepatan: {$velocity} km/h, Heading: {$heading}°.",
            'is_exception' => false,
        ]);

        return [
            'success' => true,
            'message' => "Data ADS-B penerbangan {$shipment->vehicle_identifier} berhasil diperbarui.",
            'shipment_number' => $shipment->shipment_number,
            'flight' => $shipment->vehicle_identifier,
            'icao24' => $icao24,
            'latitude' => $lat,
            'longitude' => $lng,
            'altitude_feet' => $altitude,
            'velocity_kmh' => $velocity,
        ];
    }

    /**
     * Query public OpenSky Network ADS-B API (https://opensky-network.org/api/states/all)
     * Real aircraft positions without API key required for anonymous rate limits.
     */
    public function queryOpenSkyAdsb(): array
    {
        try {
            $response = Http::timeout(4)
                ->withHeaders([
                    'User-Agent' => 'AltraceCargo-Logistics-Radar/2.4 (OpenSky Student Integration)'
                ])
                ->get('https://opensky-network.org/api/states/all');

            if ($response->successful()) {
                $data = $response->json();
                $states = $data['states'] ?? [];

                // Filter flights that have valid coordinates and velocity
                $validFlights = [];
                foreach ($states as $s) {
                    if (!empty($s[5]) && !empty($s[6]) && !empty($s[1])) {
                        $validFlights[] = [
                            'icao24' => $s[0],
                            'callsign' => trim($s[1]),
                            'origin_country' => $s[2],
                            'longitude' => (float) $s[5],
                            'latitude' => (float) $s[6],
                            'altitude_m' => $s[7] ? (float) $s[7] : null,
                            'altitude_feet' => $s[7] ? round($s[7] * 3.28084) : null,
                            'velocity_kmh' => $s[9] ? round($s[9] * 3.6, 1) : null,
                            'true_track' => $s[10] ? round($s[10]) : null,
                            'source' => 'OpenSky Network Live ADS-B',
                        ];
                    }
                    if (count($validFlights) >= 15) {
                        break;
                    }
                }

                return [
                    'success' => true,
                    'status' => 'GPS_ACTUAL',
                    'count' => count($validFlights),
                    'flights' => $validFlights,
                ];
            }
        } catch (\Throwable $e) {
            Log::warning("OpenSky ADS-B query failed: " . $e->getMessage());
        }

        return [
            'success' => false,
            'status' => 'SIGNAL_LOST',
            'message' => 'Layanan OpenSky ADS-B tidak merespons atau terkena rate-limit. Menggunakan data posisi terkonfirmasi terakhir.',
            'flights' => [],
        ];
    }

    /**
     * Data Segregation and Integrity Audit:
     * Segregates fleet data by GPS status: GPS_ACTUAL vs DEMO_MODE vs SIGNAL_LOST
     */
    public function getFleetStatusSummary(): array
    {
        $all = Shipment::all();

        $actual = $all->where('gps_source_status', 'GPS_ACTUAL')->count();
        $demo = $all->where('gps_source_status', 'DEMO_MODE')->count();
        $signalLost = $all->where('gps_source_status', 'SIGNAL_LOST')->count();

        // Check if any GPS_ACTUAL hasn't sent ping in > 1 hour -> automatically mark as SIGNAL_LOST
        foreach ($all->where('gps_source_status', 'GPS_ACTUAL') as $s) {
            if ($s->last_gps_update_at && $s->last_gps_update_at->diffInMinutes(now()) > 60) {
                $s->gps_source_status = 'SIGNAL_LOST';
                $s->save();
            }
        }

        return [
            'total_fleet' => $all->count(),
            'gps_actual' => $actual,
            'demo_mode' => $demo,
            'signal_lost' => $signalLost,
            'status_label' => $actual > 0 ? '🟢 GPS AKTUAL TERHUBUNG' : '🟡 MODE DEMO AKTIF',
        ];
    }
}
