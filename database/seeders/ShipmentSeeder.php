<?php

namespace Database\Seeders;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ShipmentSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@cargotrace.com')->first();
        $operator = User::where('email', 'operator@cargotrace.com')->first();
        $sultan = User::where('email', 'sultan@cargotrace.com')->first();
        $elena = User::where('email', 'customer@cargotrace.com')->first();

        // Locations
        $priok = Location::where('code', 'IDTPP')->first();
        $perak = Location::where('code', 'IDTPS')->first();
        $singapore = Location::where('code', 'SGSIN')->first();
        $klang = Location::where('code', 'MYPKG')->first();
        $danang = Location::where('code', 'VNDAD')->first();
        $shanghai = Location::where('code', 'CNSHA')->first();
        $rotterdam = Location::where('code', 'NLRTM')->first();
        $helsinki = Location::where('code', 'FIHEL')->first();
        $aberdeen = Location::where('code', 'GBABZ')->first();
        $losAngeles = Location::where('code', 'USLAX')->first();
        $santos = Location::where('code', 'BRSSZ')->first();
        $tokyo = Location::where('code', 'JPTYO')->first();

        // Air locations
        $cgkAir = Location::where('code', 'CGK-AIR')->first();
        $sinAir = Location::where('code', 'SIN-AIR')->first();
        $hkgAir = Location::where('code', 'HKG-AIR')->first();
        $dxbAir = Location::where('code', 'DXB-AIR')->first();
        $fraAir = Location::where('code', 'FRA-AIR')->first();
        $laxAir = Location::where('code', 'LAX-AIR')->first();

        // Land locations
        $ckrLand = Location::where('code', 'ID-CKR')->first();
        $bdgLand = Location::where('code', 'ID-BDG')->first();
        $subLand = Location::where('code', 'ID-SUB')->first();
        $duiLand = Location::where('code', 'DE-DUI')->first();
        $lyoLand = Location::where('code', 'FR-LYO')->first();
        $chiLand = Location::where('code', 'US-CHI')->first();

        // Carriers
        $maersk = Carrier::where('code', 'MSK')->first();
        $msc = Carrier::where('code', 'MSC')->first();
        $cosco = Carrier::where('code', 'COSCO')->first();
        $samudera = Carrier::where('code', 'SMDR')->first();
        $emirates = Carrier::where('code', 'UAE-CARGO')->first();
        $cargolux = Carrier::where('code', 'CLX')->first();
        $garuda = Carrier::where('code', 'GIA-CARGO')->first();
        $dhlFreight = Carrier::where('code', 'DHL-FRT')->first();
        $jneTruck = Carrier::where('code', 'JNE-TRK')->first();
        $fedexFreight = Carrier::where('code', 'FDX-FRT')->first();

        // ========================================================
        // 1. SEA SHIPMENT: MV Nusantara Voyager (IDTPP -> NLRTM)
        // ========================================================
        $s1 = Shipment::updateOrCreate(
            ['shipment_number' => 'CT-2026-SEA-0914'],
            [
                'reference_number' => 'BOL-NV-2026-9901',
                'customer_id' => $sultan->id,
                'carrier_id' => $samudera->id,
                'origin_location_id' => $priok->id,
                'destination_location_id' => $rotterdam->id,
                'current_location_id' => null,
                'transport_mode' => 'SEA',
                'cargo_type' => 'CONTAINER',
                'total_weight_kg' => 142000.0,
                'total_volume_cbm' => 520.0,
                'vehicle_identifier' => 'Kapal MV Nusantara Voyager',
                'speed_knots_or_kmh' => 18.8,
                'heading_degrees' => 312,
                'status' => 'IN_TRANSIT',
                'expected_departure' => Carbon::now()->subDays(12),
                'actual_departure' => Carbon::now()->subDays(12),
                'expected_arrival' => Carbon::now()->addDays(8),
                'estimated_arrival' => Carbon::now()->addDays(8)->addHours(4),
                'actual_arrival' => null,
                'delay_status' => 'DELAYED',
                'delay_duration_minutes' => 240,
                'delay_severity' => 'LOW',
                'current_latitude' => 12.8250,
                'current_longitude' => 45.1200, // Gulf of Aden entering Red Sea
                'route_coordinates' => [
                    [-6.1018, 106.8833], // Tanjung Priok
                    [-5.9500, 105.8500], // Sunda Strait
                    [5.9000, 80.5000],   // South Sri Lanka
                    [12.8250, 45.1200],  // Gulf of Aden (Current Position)
                    [13.5000, 42.8000],  // Bab-el-Mandeb
                    [22.0000, 38.0000],  // Red Sea
                    [27.8000, 34.0000],  // Gulf of Suez
                    [31.3000, 32.3000],  // Port Said / Suez Canal
                    [34.5000, 24.5000],  // South Crete
                    [37.2000, 11.5000],  // Strait of Sicily
                    [36.0000, -5.3000],  // Strait of Gibraltar
                    [37.0000, -9.0000],  // Cape St. Vincent
                    [43.0000, -9.5000],  // Cape Finisterre
                    [48.5000, -5.5000],  // English Channel approach
                    [50.2000, -0.5000],  // English Channel
                    [51.1000, 1.6000],   // Dover Strait
                    [51.9500, 4.1333],   // Port of Rotterdam
                ],
                'notes' => 'Bulk export of high-grade Indonesian coffee beans and artisanal textiles.',
            ]
        );

        $this->seedItems($s1, [
            ['item_name' => 'Grade-1 Arabica Gayo Green Beans in GrainPro Bags', 'package_type' => 'CONTAINER_40FT', 'quantity' => 4, 'weight_kg' => 88000, 'volume_cbm' => 260],
            ['item_name' => 'Woven Organic Java Cotton Fabric Rolls', 'package_type' => 'CONTAINER_40FT', 'quantity' => 2, 'weight_kg' => 54000, 'volume_cbm' => 260],
        ]);

        $this->seedEvents($s1, [
            ['event_type' => 'STATUS_CHANGE', 'status' => 'CREATED', 'loc' => $priok, 'time' => Carbon::now()->subDays(14), 'desc' => 'Shipment booking confirmed and export manifest created.'],
            ['event_type' => 'STATUS_CHANGE', 'status' => 'BOOKED', 'loc' => $priok, 'time' => Carbon::now()->subDays(13), 'desc' => 'Customs export documentation approved. Containers staged at Terminal 3.'],
            ['event_type' => 'STATUS_CHANGE', 'status' => 'PICKED_UP', 'loc' => $priok, 'time' => Carbon::now()->subDays(12), 'desc' => 'Gantry cranes loaded 6 containers aboard MV Nusantara Voyager.'],
            ['event_type' => 'STATUS_CHANGE', 'status' => 'IN_TRANSIT', 'loc' => $priok, 'time' => Carbon::now()->subDays(12)->addHours(4), 'desc' => 'Vessel unberthed, clearing Sunda & Malacca Strait transit corridor.'],
            ['event_type' => 'CHECKPOINT', 'status' => 'IN_TRANSIT', 'loc' => null, 'time' => Carbon::now()->subDays(7), 'desc' => 'Traversing northern Indian Ocean at steady speed 19.2 knots.', 'lat' => 6.10, 'lon' => 80.50, 'weather' => 'Moderate Monsoon Swell', 'temp' => 28.5],
            ['event_type' => 'CHECKPOINT', 'status' => 'IN_TRANSIT', 'loc' => null, 'time' => Carbon::now()->subHours(8), 'desc' => 'Vessel entered Gulf of Aden international transit corridor. ETA shifted +4h due to convoy escort scheduling.', 'lat' => 12.8250, 'lon' => 45.1200, 'weather' => 'Clear Sky', 'temp' => 31.0],
        ]);

        // ========================================================
        // 2. SEA SHIPMENT: Kapal PORTKLAN-EXPLORER (MYPKG -> FIHEL) - Delivered
        // ========================================================
        $s2 = Shipment::updateOrCreate(
            ['shipment_number' => 'CT-2026-SEA-4412'],
            [
                'reference_number' => 'BOL-PK-HEL-7821',
                'customer_id' => $elena->id,
                'carrier_id' => $maersk->id,
                'origin_location_id' => $klang->id,
                'destination_location_id' => $helsinki->id,
                'current_location_id' => $helsinki->id,
                'transport_mode' => 'SEA',
                'cargo_type' => 'CONTAINER',
                'total_weight_kg' => 96000.0,
                'total_volume_cbm' => 340.0,
                'vehicle_identifier' => 'Kapal PORTKLAN-EXPLORER',
                'speed_knots_or_kmh' => 0.0,
                'heading_degrees' => 0,
                'status' => 'DELIVERED',
                'expected_departure' => Carbon::now()->subDays(28),
                'actual_departure' => Carbon::now()->subDays(28),
                'expected_arrival' => Carbon::now()->subDays(1),
                'estimated_arrival' => Carbon::now()->subDays(1),
                'actual_arrival' => Carbon::now()->subDays(1)->addHours(2),
                'delay_status' => 'ON_TIME',
                'delay_duration_minutes' => 0,
                'delay_severity' => 'NONE',
                'current_latitude' => $helsinki->latitude,
                'current_longitude' => $helsinki->longitude,
                'route_coordinates' => [
                    [$klang->latitude, $klang->longitude],
                    [5.6000, 95.5000],  // Malacca exit
                    [5.9000, 80.5000],  // South Sri Lanka
                    [12.5000, 45.0000], // Gulf of Aden
                    [21.0000, 38.5000], // Red Sea
                    [31.3000, 32.3000], // Suez Canal
                    [35.0000, 18.0000], // Mediterranean
                    [36.0000, -5.3000], // Gibraltar
                    [39.5000, -9.5000], // Portugal coast
                    [50.2000, -0.5000], // English Channel
                    [55.0000, 5.0000],  // North Sea
                    [57.8000, 10.5000], // Skagerrak
                    [56.5000, 12.0000], // Kattegat
                    [56.0000, 19.0000], // Baltic Sea
                    [59.8000, 24.5000], // Gulf of Finland
                    [$helsinki->latitude, $helsinki->longitude],
                ],
                'notes' => 'Container ready for gate pickup at Vuosaari harbour terminal.',
            ]
        );

        $this->seedEvents($s2, [
            ['event_type' => 'STATUS_CHANGE', 'status' => 'DELIVERED', 'loc' => $helsinki, 'time' => Carbon::now()->subDays(1)->addHours(2), 'desc' => 'Kapal PORTKLAN-EXPLORER (CONTAINER READY) telah bersandar dengan aman di Port of Helsinki.'],
        ]);

        // ========================================================
        // 3. SEA SHIPMENT: Kapal DANANG-EXPLORER (VNDAD -> GBABZ) - Delivered
        // ========================================================
        $s3 = Shipment::updateOrCreate(
            ['shipment_number' => 'CT-2026-SEA-7731'],
            [
                'reference_number' => 'BOL-DN-ABZ-3112',
                'customer_id' => $elena->id,
                'carrier_id' => $msc->id,
                'origin_location_id' => $danang->id,
                'destination_location_id' => $aberdeen->id,
                'current_location_id' => $aberdeen->id,
                'transport_mode' => 'SEA',
                'cargo_type' => 'GENERAL_CARGO',
                'total_weight_kg' => 84000.0,
                'total_volume_cbm' => 280.0,
                'vehicle_identifier' => 'Kapal DANANG-EXPLORER',
                'speed_knots_or_kmh' => 0.0,
                'heading_degrees' => 0,
                'status' => 'DELIVERED',
                'expected_departure' => Carbon::now()->subDays(25),
                'actual_departure' => Carbon::now()->subDays(25),
                'expected_arrival' => Carbon::now()->subHours(18),
                'estimated_arrival' => Carbon::now()->subHours(18),
                'actual_arrival' => Carbon::now()->subHours(16),
                'delay_status' => 'ON_TIME',
                'delay_duration_minutes' => 0,
                'delay_severity' => 'NONE',
                'current_latitude' => $aberdeen->latitude,
                'current_longitude' => $aberdeen->longitude,
                'route_coordinates' => [
                    [$danang->latitude, $danang->longitude],
                    [7.0000, 106.0000],  // South China Sea
                    [1.2500, 103.8500],  // Singapore Strait
                    [5.5000, 95.3000],   // Malacca Strait
                    [5.9000, 80.5000],   // South Sri Lanka
                    [12.5000, 45.0000],  // Gulf of Aden
                    [20.0000, 39.0000],  // Red Sea
                    [31.3000, 32.3000],  // Suez Canal
                    [36.0000, 15.0000],  // Mediterranean Sea
                    [36.0000, -5.3000],  // Gibraltar
                    [40.0000, -9.5000],  // Portugal coast
                    [45.0000, -8.0000],  // Bay of Biscay outer
                    [49.5000, -6.0000],  // Celtic Sea
                    [52.0000, -5.5000],  // St George's Channel
                    [55.2000, -5.5000],  // North Channel
                    [58.6000, -3.5000],  // Pentland Firth
                    [$aberdeen->latitude, $aberdeen->longitude],
                ],
                'notes' => 'Finished precision machinery components unladen successfully.',
            ]
        );

        $this->seedEvents($s3, [
            ['event_type' => 'STATUS_CHANGE', 'status' => 'DELIVERED', 'loc' => $aberdeen, 'time' => Carbon::now()->subHours(16), 'desc' => 'Kapal DANANG-EXPLORER (CONTAINER READY) telah bersandar dengan aman di Aberdeen.'],
        ]);

        // ========================================================
        // 4. SEA SHIPMENT: Kapal Pacific Express II (CNSHA -> USLAX) - In Transit Trans-Pacific
        // ========================================================
        $s4 = Shipment::updateOrCreate(
            ['shipment_number' => 'CT-2026-SEA-2280'],
            [
                'reference_number' => 'BOL-COSCO-LA-8822',
                'customer_id' => $sultan->id,
                'carrier_id' => $cosco->id,
                'origin_location_id' => $shanghai->id,
                'destination_location_id' => $losAngeles->id,
                'current_location_id' => null,
                'transport_mode' => 'SEA',
                'cargo_type' => 'ELECTRONICS',
                'total_weight_kg' => 210000.0,
                'total_volume_cbm' => 880.0,
                'vehicle_identifier' => 'Kapal Pacific Express II',
                'speed_knots_or_kmh' => 20.4,
                'heading_degrees' => 86,
                'status' => 'IN_TRANSIT',
                'expected_departure' => Carbon::now()->subDays(8),
                'actual_departure' => Carbon::now()->subDays(8),
                'expected_arrival' => Carbon::now()->addDays(4),
                'estimated_arrival' => Carbon::now()->addDays(4),
                'actual_arrival' => null,
                'delay_status' => 'ON_TIME',
                'delay_duration_minutes' => 0,
                'delay_severity' => 'NONE',
                'current_latitude' => 32.4000,
                'current_longitude' => -158.2000, // Mid North Pacific Ocean
                'route_coordinates' => [
                    [$shanghai->latitude, $shanghai->longitude],
                    [32.5000, 132.0000], // Bungo Channel outer
                    [34.5000, 140.5000], // Tokyo Bay outer
                    [38.0000, 160.0000], // North Pacific West
                    [40.0000, 180.0000], // Date Line
                    [40.0000, -180.0000], // Date Line East
                    [38.0000, -160.0000], // North Pacific East
                    [33.5000, -140.0000], // Current Position (approaching California)
                    [$losAngeles->latitude, $losAngeles->longitude],
                ],
                'notes' => 'High-value telecommunication equipment and solar inverter assemblies.',
            ]
        );

        $this->seedEvents($s4, [
            ['event_type' => 'STATUS_CHANGE', 'status' => 'IN_TRANSIT', 'loc' => $shanghai, 'time' => Carbon::now()->subDays(8), 'desc' => 'Vessel departed Yangshan deepwater port via eastern traffic lane.'],
            ['event_type' => 'CHECKPOINT', 'status' => 'IN_TRANSIT', 'loc' => null, 'time' => Carbon::now()->subDays(3), 'desc' => 'Passed 180° meridian international date line. All reefers nominal.', 'lat' => 35.00, 'lon' => 180.00, 'weather' => 'Clear Sky', 'temp' => 19.2],
            ['event_type' => 'CHECKPOINT', 'status' => 'IN_TRANSIT', 'loc' => null, 'time' => Carbon::now()->subHours(6), 'desc' => 'Cruising eastern Pacific at 20.4 knots towards San Pedro Bay.', 'lat' => 32.40, 'lon' => -158.20, 'weather' => 'Partly Cloudy', 'temp' => 18.0],
        ]);

        // ========================================================
        // 5. SEA SHIPMENT: Kapal PORTOFRE-EXPLORER (SGSIN -> BRSSZ) - Critical Delay / Exceptions
        // ========================================================
        $s5 = Shipment::updateOrCreate(
            ['shipment_number' => 'CT-2026-SEA-5510'],
            [
                'reference_number' => 'BOL-SG-SSZ-9102',
                'customer_id' => $sultan->id,
                'carrier_id' => $msc->id,
                'origin_location_id' => $singapore->id,
                'destination_location_id' => $santos->id,
                'current_location_id' => null,
                'transport_mode' => 'SEA',
                'cargo_type' => 'CONTAINER',
                'total_weight_kg' => 180000.0,
                'total_volume_cbm' => 640.0,
                'vehicle_identifier' => 'Kapal PORTOFRE-EXPLORER',
                'speed_knots_or_kmh' => 14.1,
                'heading_degrees' => 245,
                'status' => 'IN_TRANSIT',
                'expected_departure' => Carbon::now()->subDays(18),
                'actual_departure' => Carbon::now()->subDays(18),
                'expected_arrival' => Carbon::now()->addDays(2),
                'estimated_arrival' => Carbon::now()->addDays(3)->addHours(8),
                'actual_arrival' => null,
                'delay_status' => 'CRITICAL_DELAY',
                'delay_duration_minutes' => 1920, // 32 hours delay
                'delay_severity' => 'HIGH',
                'current_latitude' => -18.2400,
                'current_longitude' => -32.5000, // South Atlantic off Brazil
                'route_coordinates' => [
                    [$singapore->latitude, $singapore->longitude],
                    [-6.0000, 105.5000], // Sunda Strait
                    [-15.0000, 80.0000], // South Indian Ocean
                    [-28.0000, 50.0000], // South Madagascar
                    [-34.8000, 20.0000], // Cape of Good Hope
                    [-28.0000, 0.0000],  // South Atlantic
                    [-24.0000, -25.0000], // Mid South Atlantic
                    [-20.5000, -38.0000], // Current Position off Rio/Santos
                    [$santos->latitude, $santos->longitude],
                ],
                'notes' => 'Heavy industrial machinery parts. Delayed due to gale warnings and Santos outer anchorage backlog.',
            ]
        );

        $this->seedEvents($s5, [
            ['event_type' => 'STATUS_CHANGE', 'status' => 'IN_TRANSIT', 'loc' => $singapore, 'time' => Carbon::now()->subDays(18), 'desc' => 'Vessel departed PSA Singapore heading around Cape Route.'],
            ['event_type' => 'CHECKPOINT', 'status' => 'IN_TRANSIT', 'loc' => null, 'time' => Carbon::now()->subDays(6), 'desc' => 'Rounded Cape of Good Hope into South Atlantic Ocean.', 'lat' => -34.5, 'lon' => 20.0, 'weather' => 'Maritime Swell', 'temp' => 16.5],
            ['event_type' => 'EXCEPTION_FLAG', 'status' => 'IN_TRANSIT', 'loc' => null, 'time' => Carbon::now()->subHours(14), 'desc' => '[EXCEPTION: WEATHER_DELAY] Strong Atlantic winter cyclone forced vessel to reduce speed to 12 knots.', 'lat' => -18.24, 'lon' => -32.5, 'is_exception' => true, 'weather' => 'Gale Warning', 'temp' => 17.2],
        ]);

        // Create open exceptions for shipment 5
        ShipmentException::updateOrCreate(
            ['shipment_id' => $s5->id, 'exception_type' => 'WEATHER_DELAY'],
            [
                'severity' => 'HIGH',
                'status' => 'OPEN',
                'title' => 'South Atlantic Cyclone Weather Delay',
                'description' => 'Swell exceeding 6.5 meters in the South Atlantic required course deviation and speed abatement, creating a 22-hour voyage lag.',
                'detected_at' => Carbon::now()->subHours(14),
                'reported_by_user_id' => $operator->id,
            ]
        );

        ShipmentException::updateOrCreate(
            ['shipment_id' => $s5->id, 'exception_type' => 'PORT_CONGESTION'],
            [
                'severity' => 'MEDIUM',
                'status' => 'INVESTIGATING',
                'title' => 'Port of Santos Berthing Queue Alert',
                'description' => 'Terminal 2 at Santos reports a 6-ship queue for deep-draft container vessels due to crane maintenance.',
                'detected_at' => Carbon::now()->subHours(10),
                'reported_by_user_id' => $operator->id,
            ]
        );

        // ========================================================
        // 6. AIR SHIPMENT: Cargolux CV782 (FRA-AIR -> CGK-AIR) - In Transit
        // ========================================================
        $s6 = Shipment::updateOrCreate(
            ['shipment_number' => 'CT-2026-AIR-8012'],
            [
                'reference_number' => 'AWB-CLX-782-9014',
                'customer_id' => $sultan->id,
                'carrier_id' => $cargolux->id,
                'origin_location_id' => $fraAir->id,
                'destination_location_id' => $cgkAir->id,
                'current_location_id' => null,
                'transport_mode' => 'AIR',
                'cargo_type' => 'PERISHABLE',
                'total_weight_kg' => 18500.0,
                'total_volume_cbm' => 85.0,
                'vehicle_identifier' => 'Boeing 747-8F (LX-VCF) Cargolux',
                'speed_knots_or_kmh' => 885.0,
                'heading_degrees' => 124,
                'status' => 'IN_TRANSIT',
                'expected_departure' => Carbon::now()->subHours(11),
                'actual_departure' => Carbon::now()->subHours(11),
                'expected_arrival' => Carbon::now()->addHours(5),
                'estimated_arrival' => Carbon::now()->addHours(5),
                'actual_arrival' => null,
                'delay_status' => 'ON_TIME',
                'delay_duration_minutes' => 0,
                'delay_severity' => 'NONE',
                'current_latitude' => 14.2500,
                'current_longitude' => 86.4000, // Bay of Bengal airspace
                'route_coordinates' => [
                    [$fraAir->latitude, $fraAir->longitude], // Frankfurt
                    [41.0000, 28.9700],                     // Istanbul waypoint
                    [25.2532, 55.3657],                     // Dubai waypoint
                    [14.2500, 86.4000],                     // Bay of Bengal (Current Position)
                    [3.2000, 101.5000],                     // Malacca corridor
                    [$cgkAir->latitude, $cgkAir->longitude], // CGK Jakarta
                ],
                'notes' => 'Temperature-controlled pharmaceutical vaccines and high-purity medical reagents in Envirotainers.',
            ]
        );

        $this->seedItems($s6, [
            ['item_name' => 'Vaccine Concentrates in RAP e2 Active Containers', 'package_type' => 'PALLET', 'quantity' => 12, 'weight_kg' => 14000, 'volume_cbm' => 65],
            ['item_name' => 'Hospital Diagnostic Kits', 'package_type' => 'CARTON', 'quantity' => 45, 'weight_kg' => 4500, 'volume_cbm' => 20],
        ]);

        $this->seedEvents($s6, [
            ['event_type' => 'STATUS_CHANGE', 'status' => 'CREATED', 'loc' => $fraAir, 'time' => Carbon::now()->subHours(16), 'desc' => 'Air Waybill issued at Frankfurt CargoCity South.'],
            ['event_type' => 'STATUS_CHANGE', 'status' => 'PICKED_UP', 'loc' => $fraAir, 'time' => Carbon::now()->subHours(12), 'desc' => 'Pallets loaded into main deck cargo hold of Boeing 747-8F.'],
            ['event_type' => 'STATUS_CHANGE', 'status' => 'IN_TRANSIT', 'loc' => $fraAir, 'time' => Carbon::now()->subHours(11), 'desc' => 'Wheels up from Frankfurt Main runway 18.'],
            ['event_type' => 'CHECKPOINT', 'status' => 'IN_TRANSIT', 'loc' => null, 'time' => Carbon::now()->subHours(4), 'desc' => 'Flight level FL350 over Arabian airspace. Temp sensors reading +4.1°C inside cold hold.', 'lat' => 25.10, 'lon' => 55.40, 'weather' => 'Clear Sky', 'temp' => -48.0],
            ['event_type' => 'CHECKPOINT', 'status' => 'IN_TRANSIT', 'loc' => null, 'time' => Carbon::now()->subMinutes(45), 'desc' => 'Descending into Southeast Asian FIR zone. ETA on time.', 'lat' => 14.25, 'lon' => 86.40, 'weather' => 'Partly Cloudy', 'temp' => -35.0],
        ]);

        // ========================================================
        // 7. AIR SHIPMENT: Emirates SkyCargo (HKG-AIR -> DXB-AIR) - Delay / Customs Exception
        // ========================================================
        $s7 = Shipment::updateOrCreate(
            ['shipment_number' => 'CT-2026-AIR-3341'],
            [
                'reference_number' => 'AWB-EK-9221-5510',
                'customer_id' => $elena->id,
                'carrier_id' => $emirates->id,
                'origin_location_id' => $hkgAir->id,
                'destination_location_id' => $dxbAir->id,
                'current_location_id' => null,
                'transport_mode' => 'AIR',
                'cargo_type' => 'ELECTRONICS',
                'total_weight_kg' => 24000.0,
                'total_volume_cbm' => 110.0,
                'vehicle_identifier' => 'Boeing 777F (A6-EFS) Emirates',
                'speed_knots_or_kmh' => 860.0,
                'heading_degrees' => 278,
                'status' => 'IN_TRANSIT',
                'expected_departure' => Carbon::now()->subHours(8),
                'actual_departure' => Carbon::now()->subHours(6), // Departed 2h late
                'expected_arrival' => Carbon::now()->addHours(1),
                'estimated_arrival' => Carbon::now()->addHours(3),
                'actual_arrival' => null,
                'delay_status' => 'DELAYED',
                'delay_duration_minutes' => 120, // 2h delay
                'delay_severity' => 'LOW',
                'current_latitude' => 23.4000,
                'current_longitude' => 64.2000, // Approaching Arabian Peninsula
                'route_coordinates' => [
                    [$hkgAir->latitude, $hkgAir->longitude],
                    [21.0000, 105.8000],
                    [22.5000, 88.3000],
                    [23.4000, 64.2000],
                    [$dxbAir->latitude, $dxbAir->longitude],
                ],
                'notes' => 'Shipment held at HKG apron for battery safety compliance reinspection before takeoff.',
            ]
        );

        ShipmentException::updateOrCreate(
            ['shipment_id' => $s7->id, 'exception_type' => 'CUSTOMS_HOLD'],
            [
                'severity' => 'LOW',
                'status' => 'INVESTIGATING',
                'title' => 'Lithium Ion UN3481 Documentation Check',
                'description' => 'HKG civil aviation authority conducted sample audit on battery packaging declaration, causing a 2-hour ramp delay.',
                'detected_at' => Carbon::now()->subHours(7),
                'reported_by_user_id' => $operator->id,
                'resolution_notes' => 'Carrier safety agent uploaded certified MSDS certificate. Clearance completed.',
            ]
        );

        // ========================================================
        // 8. LAND SHIPMENT: Volvo FH16 (IDTPP -> ID-BDG) - Highway Trucking
        // ========================================================
        $s8 = Shipment::updateOrCreate(
            ['shipment_number' => 'CT-2026-LND-6011'],
            [
                'reference_number' => 'CMR-ID-TRK-8819',
                'customer_id' => $sultan->id,
                'carrier_id' => $jneTruck->id,
                'origin_location_id' => $priok->id,
                'destination_location_id' => $bdgLand->id,
                'current_location_id' => null,
                'transport_mode' => 'LAND',
                'cargo_type' => 'GENERAL_CARGO',
                'total_weight_kg' => 22000.0,
                'total_volume_cbm' => 68.0,
                'vehicle_identifier' => 'Volvo FH16 Multi-Axle (B 9821 TPG)',
                'speed_knots_or_kmh' => 64.0,
                'heading_degrees' => 135,
                'status' => 'IN_TRANSIT',
                'expected_departure' => Carbon::now()->subHours(4),
                'actual_departure' => Carbon::now()->subHours(4),
                'expected_arrival' => Carbon::now()->addHours(2),
                'estimated_arrival' => Carbon::now()->addHours(2),
                'actual_arrival' => null,
                'delay_status' => 'ON_TIME',
                'delay_duration_minutes' => 0,
                'delay_severity' => 'NONE',
                'current_latitude' => -6.5500,
                'current_longitude' => 107.4400, // Near Purwakarta on Cipularang Toll Road
                'route_coordinates' => [
                    [$priok->latitude, $priok->longitude], // Tanjung Priok
                    [-6.2400, 107.0000],                   // Bekasi Toll
                    [-6.3900, 107.3000],                   // Karawang Toll
                    [-6.5500, 107.4400],                   // Purwakarta / Cipularang (Current)
                    [-6.8500, 107.5500],                   // Padalarang
                    [$bdgLand->latitude, $bdgLand->longitude], // Gedebage Bandung
                ],
                'notes' => 'Imported auto spare parts distribution from seaport to Bandung manufacturing plant.',
            ]
        );

        $this->seedItems($s8, [
            ['item_name' => 'Automotive Brake Caliper Assemblies', 'package_type' => 'CRATE', 'quantity' => 120, 'weight_kg' => 14000, 'volume_cbm' => 42],
            ['item_name' => 'Wiring Harness & ECU Sensor Boxes', 'package_type' => 'CARTON', 'quantity' => 80, 'weight_kg' => 8000, 'volume_cbm' => 26],
        ]);

        $this->seedEvents($s8, [
            ['event_type' => 'STATUS_CHANGE', 'status' => 'PICKED_UP', 'loc' => $priok, 'time' => Carbon::now()->subHours(4), 'desc' => 'Truck gate pass scanned out at Tanjung Priok Gate 9.'],
            ['event_type' => 'STATUS_CHANGE', 'status' => 'IN_TRANSIT', 'loc' => null, 'time' => Carbon::now()->subHours(3), 'desc' => 'Entered Jakarta-Cikampek elevated expressway.', 'lat' => -6.24, 'lon' => 107.00],
            ['event_type' => 'CHECKPOINT', 'status' => 'IN_TRANSIT', 'loc' => null, 'time' => Carbon::now()->subMinutes(30), 'desc' => 'Passing KM 88 Rest Area Cipularang. Vehicle speed 64 km/h.', 'lat' => -6.55, 'lon' => 107.44, 'weather' => 'Partly Cloudy', 'temp' => 27.0],
        ]);

        // ========================================================
        // 9. LAND SHIPMENT: Scania R500 (ID-CKR -> ID-SUB) - Trans-Java Route
        // ========================================================
        $s9 = Shipment::updateOrCreate(
            ['shipment_number' => 'CT-2026-LND-7220'],
            [
                'reference_number' => 'CMR-TJ-9921',
                'customer_id' => $sultan->id,
                'carrier_id' => $dhlFreight->id,
                'origin_location_id' => $ckrLand->id,
                'destination_location_id' => $subLand->id,
                'current_location_id' => null,
                'transport_mode' => 'LAND',
                'cargo_type' => 'CONTAINER',
                'total_weight_kg' => 31000.0,
                'total_volume_cbm' => 76.0,
                'vehicle_identifier' => 'Scania R500 (L 8820 ZX) DHL',
                'speed_knots_or_kmh' => 72.0,
                'heading_degrees' => 105,
                'status' => 'IN_TRANSIT',
                'expected_departure' => Carbon::now()->subHours(10),
                'actual_departure' => Carbon::now()->subHours(10),
                'expected_arrival' => Carbon::now()->addHours(4),
                'estimated_arrival' => Carbon::now()->addHours(7),
                'actual_arrival' => null,
                'delay_status' => 'DELAYED',
                'delay_duration_minutes' => 180, // 3h delay
                'delay_severity' => 'LOW',
                'current_latitude' => -6.9800,
                'current_longitude' => 110.4200, // Near Semarang Trans-Java Toll
                'route_coordinates' => [
                    [$ckrLand->latitude, $ckrLand->longitude], // Cikarang
                    [-6.7200, 108.5500],                     // Cirebon
                    [-6.8700, 109.1300],                     // Tegal
                    [-6.9800, 110.4200],                     // Semarang (Current)
                    [-7.3000, 111.4500],                     // Ngawi
                    [$subLand->latitude, $subLand->longitude], // Surabaya
                ],
                'notes' => 'Express overland container transport across Java industrial corridor.',
            ]
        );

        $this->seedEvents($s9, [
            ['event_type' => 'STATUS_CHANGE', 'status' => 'IN_TRANSIT', 'loc' => $ckrLand, 'time' => Carbon::now()->subHours(10), 'desc' => 'Trailer departed Cikarang Dry Port customs compound.'],
            ['event_type' => 'CHECKPOINT', 'status' => 'IN_TRANSIT', 'loc' => null, 'time' => Carbon::now()->subHours(5), 'desc' => 'Passed Cirebon toll checkpoint KM 214.', 'lat' => -6.72, 'lon' => 108.55],
            ['event_type' => 'CHECKPOINT', 'status' => 'IN_TRANSIT', 'loc' => null, 'time' => Carbon::now()->subHours(1), 'desc' => 'Congestion near Semarang Krapyak toll gate due to scheduled road resurfacing. ETA revised +3h.', 'lat' => -6.98, 'lon' => 110.42, 'weather' => 'Clear Sky', 'temp' => 30.5],
        ]);

        // ========================================================
        // 10. LAND SHIPMENT: Mercedes-Benz Actros (DE-DUI -> FR-LYO) - Delivered
        // ========================================================
        $s10 = Shipment::updateOrCreate(
            ['shipment_number' => 'CT-2026-LND-4100'],
            [
                'reference_number' => 'CMR-EUR-DUI-LYO-114',
                'customer_id' => $elena->id,
                'carrier_id' => $dhlFreight->id,
                'origin_location_id' => $duiLand->id,
                'destination_location_id' => $lyoLand->id,
                'current_location_id' => $lyoLand->id,
                'transport_mode' => 'LAND',
                'cargo_type' => 'GENERAL_CARGO',
                'total_weight_kg' => 24500.0,
                'total_volume_cbm' => 82.0,
                'vehicle_identifier' => 'Mercedes Actros (DU-TR 4410)',
                'speed_knots_or_kmh' => 0.0,
                'heading_degrees' => 0,
                'status' => 'DELIVERED',
                'expected_departure' => Carbon::now()->subDays(2),
                'actual_departure' => Carbon::now()->subDays(2),
                'expected_arrival' => Carbon::now()->subHours(5),
                'estimated_arrival' => Carbon::now()->subHours(5),
                'actual_arrival' => Carbon::now()->subHours(4),
                'delay_status' => 'ON_TIME',
                'delay_duration_minutes' => 0,
                'delay_severity' => 'NONE',
                'current_latitude' => $lyoLand->latitude,
                'current_longitude' => $lyoLand->longitude,
                'route_coordinates' => [
                    [$duiLand->latitude, $duiLand->longitude],
                    [49.1200, 6.1700], // Metz
                    [47.2800, 5.0400], // Dijon
                    [$lyoLand->latitude, $lyoLand->longitude],
                ],
                'notes' => 'Cross-border overland transit completed through Schengen logistics corridor.',
            ]
        );

        $this->seedEvents($s10, [
            ['event_type' => 'STATUS_CHANGE', 'status' => 'DELIVERED', 'loc' => $lyoLand, 'time' => Carbon::now()->subHours(4), 'desc' => 'Truck arrived at Lyon Logistics Park. Electronic CMR signed by consignee.'],
        ]);

        // ========================================================
        // SEED INITIAL SHIPMENT BELL NOTIFICATIONS FOR ALL ROLES
        // ========================================================
        $seedNotifications = [
            [
                'shipment' => $s5,
                'type' => 'EXCEPTION_TRIGGERED',
                'title' => "Alert: WEATHER_DELAY on {$s5->shipment_number}",
                'message' => 'South Atlantic cyclone weather delay detected (+32h delay vs ETA).',
            ],
            [
                'shipment' => $s1,
                'type' => 'DELAY_ALERT',
                'title' => "Delay Detected: {$s1->shipment_number}",
                'message' => 'MV Nusantara Voyager experiencing +4h schedule drift entering Gulf of Aden.',
            ],
            [
                'shipment' => $s6,
                'type' => 'STATUS_UPDATE',
                'title' => "Tracking Update: {$s6->shipment_number}",
                'message' => 'Cargolux Boeing 747-8F approaching Southeast Asian FIR zone on schedule.',
            ],
            [
                'shipment' => $s8,
                'type' => 'STATUS_UPDATE',
                'title' => "Tracking Update: {$s8->shipment_number}",
                'message' => 'Volvo FH16 Multi-Axle passed KM 88 Rest Area Cipularang.',
            ],
            [
                'shipment' => $s10,
                'type' => 'STATUS_UPDATE',
                'title' => "Shipment DELIVERED: {$s10->shipment_number}",
                'message' => 'Mercedes Actros arrived at Lyon Logistics Park and electronic CMR signed.',
            ],
        ];

        foreach ($seedNotifications as $notif) {
            $ship = $notif['shipment'];
            $targets = collect([$admin?->id, $operator?->id, $ship->customer_id])->filter()->unique();
            foreach ($targets as $uid) {
                Notification::firstOrCreate(
                    [
                        'user_id' => $uid,
                        'shipment_id' => $ship->id,
                        'title' => $notif['title'],
                    ],
                    [
                        'type' => $notif['type'],
                        'message' => $notif['message'],
                        'is_read' => false,
                    ]
                );
            }
        }
    }

    protected function seedItems(Shipment $shipment, array $items): void
    {
        foreach ($items as $item) {
            ShipmentItem::create(array_merge(['shipment_id' => $shipment->id], $item));
        }
    }

    protected function seedEvents(Shipment $shipment, array $events): void
    {
        foreach ($events as $e) {
            $loc = $e['loc'] ?? null;
            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'event_type' => $e['event_type'],
                'status' => $e['status'],
                'location_id' => $loc?->id,
                'location_name' => $loc?->name ?? 'En-Route Waypoint',
                'latitude' => $e['lat'] ?? $loc?->latitude ?? $shipment->current_latitude,
                'longitude' => $e['lon'] ?? $loc?->longitude ?? $shipment->current_longitude,
                'event_time' => $e['time'],
                'description' => $e['desc'],
                'is_exception' => $e['is_exception'] ?? false,
                'weather_condition' => $e['weather'] ?? null,
                'weather_temperature' => $e['temp'] ?? null,
            ]);
        }
    }
}
