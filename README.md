# ALTRACE CARGO — Continental & Maritime Logistics Visibility Platform
> **European Luxury Enterprise Multimodal Supply Chain Radar & Control Tower System**  
> *Final Project UAS Brief Implementation — High-Fidelity Logistics Control Platform*

---

## 1. Executive Summary & Problem Statement

Global supply chain and freight forwarding networks suffer from fragmented operational visibility, data silos between maritime, aviation, and ground corridors, and latency in exception handling. Shippers, freight operators, and cargo owners frequently face:

- **Visibility Blind Spots:** Disconnected tracking systems where maritime vessels, air cargo freighters, and overland trucking lack unified geospatial monitoring.
- **Uncontrolled Schedule Slippage:** Delays from customs holds, port congestion, and severe maritime weather go unquantified until penalties or breach of contractual service level agreements (SLAs) occur.
- **Inflexible Access Control:** Lack of role-specific visibility, exposing sensitive manifest costs to customers or denying field operators rapid milestone logging capabilities.
- **Localization Barriers:** Logistics platforms lacking localized multilingual support for domestic operators while maintaining standardized international nomenclature.

**ALTRACE CARGO** addresses these challenges through a centralized **Continental & Global Supply Chain Radar & Control Tower**. Engineered on **Laravel 12**, **MySQL**, **Leaflet.js**, **Tailwind CSS**, and **Sanctum**, ALTRACE CARGO delivers continuous real-time multimodal tracking, deterministic ETA drift calculations, automated exception resolution workflows, fine-grained Role-Based Access Control (RBAC), and persistent bilingual localization.

---

## 2. Core Architectural Highlights & Key Features

### 2.1 European Luxury Corporate Design & Geospatial Radar Map
- **Geospatial Canvas:** High-resolution world map powered by **Leaflet.js** and **OpenStreetMap**, styled in a prestigious **European Luxury Corporate Design**:
  - **Deep Forest Green** (`#071510`, `#0C1F18`, `#112A21`, `#17372B`): Primary canvas and container surface.
  - **Antique Brass & Champagne Gold** (`#C5A059`, `#D4AF37`, `#E6C875`): Fine borders, navigation crest, and telemetry indicators.
  - **Warm Ivory / Champagne** (`#FBF9F5`, `#F5F0E6`, `#EDE4D0`): High-legibility typography and contrast surfaces.
  - **Muted Burgundy** (`#3A0F14`, `#6F1D26`, `#AA323F`): Critical exception highlights and overland corridors.
  - **Warm Charcoal & Slate** (`#0E1113`, `#13171A`, `#20262B`): Dark tactile surfaces and table rows.
- **5 Multi-Layer Basemaps (Zero API Key Dependency & Latin/English Labels):**
  1. `Dark Radar`: Esri World Dark Gray Base + Reference composite layer with 100% standardized Latin/English typography (zero Mandarin/Arabic script interference).
  2. `OSM Standard`: High-resolution World Street Map with crisp street, boundary, and terrain details.
  3. `Satellite`: Esri World Imagery high-resolution satellite basemap (`maxNativeZoom: 18, maxZoom: 18`).
  4. `Hybrid Satellite`: Composite layer grouping high-resolution satellite imagery with national boundaries, place names, and international transportation corridors.
  5. `Terrain`: Esri World Topographic & Shaded Relief basemap (`maxNativeZoom: 18, maxZoom: 18`) highlighting elevation, contours, and physical terrain corridors.
- **Route Line Persistence Guarantee:** Vector routes are rendered on a dedicated high-priority pane (`routesPane`, `zIndex: 450`) and markers on (`markersPane`, `zIndex: 500`) to guarantee that routes and waypoints never disappear or get buried beneath tiles when zooming, panning, or switching basemaps.
- **Port & Hub Density:** 50 seeded international maritime ports, international cargo airports, and inland dry container depots geographically distributed across Asia-Pacific, Europe, the Americas, and the Middle East.
- **Marker Clustering:** High-performance Leaflet marker clusters that automatically consolidate dense regional hubs into interactive count clusters with antique brass halos.
- **Interactive Inspection Popups:** Real-time modal cards detailing Port UN/LOCODE, operational status, country, cargo handling capacity, coordinates, active departures, and telematics badges.

### 2.2 Three Mandatory Multimodal Transport Corridors
| Transport Mode | Color & Line Typography | Fleet Representative | Corridor & Route Characteristics |
| :--- | :--- | :--- | :--- |
| **SEA ROUTE (Maritime)** | Deep Maritime Teal (`#2dd4bf`, 3.5px) | Container Ships / Cargo Vessels (e.g. *MV Nusantara Voyager*, *Pacific Express II*) | Realistic nautical channels (Malacca Strait, Bab el-Mandeb, Red Sea, Suez Canal, Gibraltar, English Channel) |
| **AIR ROUTE (Aviation)** | Champagne Gold (`#d4af37`, 3px, `8 6` dash) | Air Cargo Freighters (e.g. *Cargolux CV782*, *Emirates SkyCargo EK9221*) | Great-circle high-altitude air transit corridors linking international aerodromes |
| **LAND ROUTE (Ground)** | Muted Burgundy (`#c94b5a`, 4px) | Heavy Articulated Trucks (e.g. *Volvo FH16*, *Scania R500*) | Overland highway corridors linking dry ports, industrial estates, and border checkpoints |

- **Instant Corridor Switching:** Dedicated `ALL | SEA | AIR | LAND` tactical filter buttons dynamically isolate and re-render target routes, markers, and vessels on the fly.

### 2.3 Strict State-Machine Lifecycle
Every shipment adheres to an irreversible, business-rule validated lifecycle:
$$\text{CREATED} \longrightarrow \text{BOOKED} \longrightarrow \text{PICKED\_UP} \longrightarrow \text{IN\_TRANSIT} \longrightarrow \text{DELIVERED}$$
- **Terminal State Guard:** Once a consignment reaches `DELIVERED`, the state is permanently locked and cannot revert to previous states.
- **Immutable Milestone Ledger:** Every state progression and waypoint check generates a tamper-evident `TrackingEvent` record capturing timestamp, geolocation, sea/land coordinates, event type, and notes.

### 2.4 Deterministic Delay & Exception Management Engine
- **ETA Drift Calculation:** Compares real-time estimated arrival (`estimated_arrival`) against initial SLA commitment (`expected_arrival`).
- **Configurable Severity Thresholds:**
  - $\Delta t \le 0\text{ hours}$: `ON_TIME` (Green pulse)
  - $0 < \Delta t \le 6\text{ hours}$: `LOW` severity (Blue pulse)
  - $6 < \Delta t \le 24\text{ hours}$: `MEDIUM` severity (Amber pulse)
  - $\Delta t > 24\text{ hours}$: `HIGH` severity (Crimson strobe)
- **Standard Disruption Categories:** `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`.
- **Three-Tier Resolution Workflow:** `OPEN` $\rightarrow$ `INVESTIGATING` $\rightarrow$ `RESOLVED`.

### 2.5 True Bilingual Localization (ID Default | EN Switch)
- **Default Locale:** Bahasa Indonesia (`id`), fully swappable to English (`en`) via session-persisted header switcher.
- **Comprehensive Lexicon:** Translates navigation sidebars, statistical KPI counters, modal dialogs, status badges, exception classes, forms, validation messages, and system audit entries without untranslated leftovers.

### 2.6 Enterprise Role-Based Access Control (RBAC)
- **ADMINISTRATOR:** Full administrative governance, system configuration, carrier & location master registry, audit security log inspection, and hard deletion rights.
- **LOGISTICS OPERATOR:** Consignment ingestion, shipment scheduling, tracking event logging, exception logging & resolution, and fleet updates.
- **CUSTOMER:** Secure customer portal scoped strictly to user-owned consignments, live shipment radar, tracking milestones, and exception advisories.

### 2.7 External Microservice Integrations
- **Open-Meteo Meteorological Service:** Real-time atmospheric querying (temperature, wind velocity, wind direction, maritime weather code) for waypoint coordinates with 4-second timeout protection and deterministic offline fallback.
- **OpenStreetMap Nominatim Geocoding:** Multi-tier search engine parsing database records, local 45+ international geographic registry, coordinate pairs (`-6.2, 106.8`), and forward geocoding with user-agent identification and 24-hour caching.

### 2.8 Real-Time Live Telemetry & GPS Ingestion Architecture
- **Mobile Driver GPS Integration:** Field drivers can transmit actual hardware coordinates, speed (km/h), heading, altitude, and GPS accuracy directly from mobile browsers via HTML5 Geolocation API (`navigator.geolocation.getCurrentPosition()`) to `POST /shipments/{id}/live-gps` or `POST /api/shipments/{id}/live-gps`.
- **Maritime AIS Transponder Feed:** Automated ingestion of marine vessel transponder packets (MMSI, Speed Over Ground / SOG in knots, Course Over Ground / COG in degrees, vessel name) via `POST /api/tracking/ais-ingest`.
- **Aviation ADS-B Mode-S Ingestion:** Automated ingestion of air cargo freighter transponder state vectors (ICAO 24-bit address, barometric altitude, ground speed, heading) via `POST /api/tracking/adsb-ingest`.
- **OpenSky Network Live Stream:** Live query integration with the international OpenSky Network flight radar API via `GET /api/tracking/adsb-live`.
- **Data Segregation & Engineering Honesty:** Every consignment is visually and programmatically tagged with one of three transparent telematics badges:
  - `🟢 GPS AKTUAL`: Physical hardware ping from driver device or live transponder feed received within the past 60 minutes.
  - `🟡 MODE DEMO`: Seeded high-fidelity baseline simulation waypoint for testing and evaluation.
  - `🔴 SINYAL TERPUTUS`: Telematics signal timed out or vehicle offline for greater than 60 minutes.
- **Zero-Refresh 5s Auto-Polling:** The global radar control tower polls `/dashboard/map-feed` every 5 seconds, updating moving vessel coordinates, speed, and status popups without browser refresh, accompanied by a live connection badge (`🟢 STATUS KONEKSI: AKTIF (REAL-TIME 5S)`).

### 2.9 Executive Reports & SLA Scorecard
- **Dedicated Intelligence Portal (`/reports`):** Comprehensive delivery SLA compliance tracking, average delay analytics (hours), exception root cause breakdown, and monthly volume throughput trends.
- **Carrier Performance Leaderboard:** Ranks logistics carriers by SLA compliance percentage, on-time ratio, total volume handled, and reliability rating (`EXCELLENT`, `GOOD`, `ACTION REQUIRED`).
- **Scorecard CSV & Print Export (`/reports/export`):** Downloadable executive scorecard compatible with Microsoft Excel and Power BI, plus print-optimized layout.

### 2.10 Multi-Facet Shipments Directory & CSV Export
- **Multi-Parameter Filtering:** Filter consignments by transport mode (`SEA`, `AIR`, `LAND`), lifecycle status, carrier, origin port, destination port, date range, and delay severity status (`ON_TIME`, `DELAYED`, `CRITICAL`).
- **Streaming CSV Export (`/shipments/export`):** Direct UTF-8 BOM CSV export of filtered consignment records preserving active search parameters.

### 2.11 Interactive Port & Hub Cartography
- **Locations Geographic Map (`/locations`):** Dedicated interactive Leaflet radar map rendering all 50 international maritime ports, cargo airports, and overland hubs with automatic marker clustering and operational capacity popups.

### 2.12 Administrative RBAC & System Settings
- **User Management (`/users`):** Complete administrative CRUD for managing accounts, credentials, and roles (`ADMIN`, `OPERATOR`, `CUSTOMER`) with self-deletion guards.
- **Control Tower Settings (`/settings`):** User profile customization and administrative configuration of delay thresholds (Low 6h, Medium 24h, Critical 48h), polling intervals, and marine weather alert triggers.

### 2.13 Dedicated Tracking & Maps Command Center (`/tracking`)
- **Dual-Pane Operational Viewport:** Interactive sidebar listing filtered shipments with real-time tracking IDs, shipper & consignee details, and ETA alongside a high-resolution Leaflet map.
- **Dynamic Route Focus:** Selecting any consignment instantly animates the map (`fitBounds` / `flyTo`), connects origin, chronological checkpoints, live vessel coordinates, and destination with antimeridian-safe polylines.
- **Dedicated Single-Consignment Cockpit (`/tracking/{id}`):** Granular tracking details, 5-stage lifecycle visual pipeline (`CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED`), live weather snapshot from Open-Meteo, and field driver GPS transmission button via HTML5 Geolocation API.
- **Direct Shipments Directory Integration:** Instant **"View Tracking"** button integrated into every record in `/shipments`.

### 2.14 Mobile Responsive Design & Slide-Over Hamburger Navigation
- **Optimized Mobile Viewport:** Complete responsive redesign ensuring seamless usability across smartphones (360px+), tablets, laptops, and ultra-wide desktop monitors.
- **Role-Scoped Hamburger Drawer:** On mobile screens, the desktop sidebar tucks into a smooth slide-over navigation drawer accessible via the top-header hamburger menu button:
  - **Dynamic Slide-Over Animation:** High-performance backdrop blur (`backdrop-blur-sm`) and GPU-accelerated transition (`translate-x-0` / `-translate-x-full`) with Escape key and backdrop dismissal.
  - **Active User Profile & Role Indicator:** Displays active user initials, name, and role badge (`ADMIN`, `OPERATOR`, `CUSTOMER`).
  - **Slide 5 UAS Role-Filtered Links:** Navigation options adapt strictly to active user permissions (Administrator sees Governance, Operator sees Terminal Operations, Customer sees Portal Cargo).
  - **Interactive 1-Click UAS Demo Switcher:** Mobile drawer includes the 1-click account switcher (`ADMIN` Alexander Vance, `OPERATOR` Budi Santoso, `CUSTOMER` Sultan Iskandar) enabling instant role evaluations.
  - **Integrated Mobile Utility Controls:** Includes localized language switcher (`ID` / `EN`) and secure logout button directly within the drawer footer.
- **Mobile-Adaptive Cartography & Tables:** Map canvas heights scale dynamically (`h-[380px] sm:h-[480px]`), floating telemetry overlays dock responsively (`bottom-3 left-3 right-3 sm:right-auto`), and all tabular data supports horizontal scrolling (`overflow-x-auto`) to eliminate viewport clipping.

---

## 3. System Architecture Diagram

```mermaid
flowchart TD
    subgraph ClientLayer["Client & Presentation Tier"]
        Browser["Modern Web Browser (Blade / Tailwind / Leaflet.js / Chart.js)"]
        Postman["Postman API Client / Third-Party Integration"]
    end

    subgraph MiddlewareLayer["HTTP Routing & Middleware Pipeline"]
        RouteWeb["Web Routes (routes/web.php)"]
        RouteApi["API Routes (routes/api.php)"]
        SetLocale["SetLocale Middleware (Session / Query)"]
        SanctumAuth["Laravel Sanctum (Bearer Token Guard)"]
        RoleMiddleware["RoleMiddleware (ADMIN / OPERATOR / CUSTOMER)"]
    end

    subgraph ControllerLayer["Controllers (HTTP Entry Points)"]
        WebControllers["Dashboard, Shipment, Exception, Carrier, Location, Audit, Auth"]
        ApiControllers["ApiShipment, ApiCarrier, ApiLocation, ApiException, ExternalApi"]
    end

    subgraph ServiceLayer["Domain Business Logic Layer"]
        ShipmentService["ShipmentService (State Machine & Metrics)"]
        TrackingService["TrackingService (Waypoints & Coordinates)"]
        EtaService["EtaService (Delay Engine & Severity Rules)"]
        ExceptionService["ExceptionService (Disruption Lifecycle)"]
        WeatherService["WeatherService (Open-Meteo Integration)"]
        GeocodingService["GeocodingService (OSM Nominatim API)"]
        AuditService["AuditService (Security & Access Logging)"]
    end

    subgraph DataLayer["Persistence & External Services"]
        MySQL[("MySQL 8.x / MariaDB Database")]
        OpenMeteo["Open-Meteo Weather API (External)"]
        Nominatim["OSM Nominatim Geocoding API (External)"]
    end

    Browser --> RouteWeb
    Postman --> RouteApi

    RouteWeb --> SetLocale --> RoleMiddleware --> WebControllers
    RouteApi --> SanctumAuth --> ApiControllers

    WebControllers --> ServiceLayer
    ApiControllers --> ServiceLayer

    ShipmentService --> MySQL
    TrackingService --> MySQL
    EtaService --> MySQL
    ExceptionService --> MySQL
    AuditService --> MySQL

    WeatherService --> OpenMeteo
    GeocodingService --> Nominatim
```

---

## 4. Entity-Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : "places/owns as customer"
    USERS ||--o{ AUDIT_LOGS : "performs actions"
    USERS ||--o{ NOTIFICATIONS : "receives"
    
    LOCATIONS ||--o{ SHIPMENTS : "serves as origin"
    LOCATIONS ||--o{ SHIPMENTS : "serves as destination"
    
    CARRIERS ||--o{ SHIPMENTS : "transports"
    
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : "contains manifest lines"
    SHIPMENTS ||--o{ TRACKING_EVENTS : "records chronological history"
    SHIPMENTS ||--o{ SHIPMENT_EXCEPTIONS : "encounters disruptions"
    
    USERS {
        bigint id PK
        string name
        string email UK
        string password
        enum role "ADMIN, OPERATOR, CUSTOMER"
        string phone
        timestamp created_at
    }

    LOCATIONS {
        bigint id PK
        string code UK "UN-LOCODE / IATA"
        string name
        enum type "PORT, AIRPORT, WAREHOUSE, BORDER_CHECKPOINT"
        string city
        string country
        decimal latitude "10,7"
        decimal longitude "10,7"
        enum operational_status "OPERATIONAL, CONGESTED, CLOSED"
    }

    CARRIERS {
        bigint id PK
        string name
        string code UK
        enum mode "SEA, AIR, LAND"
        string contact_email
        string contact_phone
        boolean is_active
    }

    SHIPMENTS {
        bigint id PK
        string shipment_number UK "CT-YYYY-XXXXX"
        bigint customer_id FK
        bigint carrier_id FK
        bigint origin_id FK
        bigint destination_id FK
        enum transport_mode "SEA, AIR, LAND"
        enum status "CREATED, BOOKED, PICKED_UP, IN_TRANSIT, DELIVERED"
        string cargo_type
        string vessel_flight_truck_name
        decimal total_weight_kg "10,2"
        decimal total_volume_cbm "10,2"
        decimal current_latitude "10,7"
        decimal current_longitude "10,7"
        timestamp expected_departure
        timestamp expected_arrival
        timestamp actual_departure
        timestamp actual_arrival
        timestamp estimated_arrival
        enum delay_status "ON_TIME, DELAYED"
        decimal delay_hours "6,2"
        enum delay_severity "LOW, MEDIUM, HIGH"
        enum gps_source_status "GPS_ACTUAL, DEMO_MODE, SIGNAL_LOST"
        string mmsi_number "Maritime MMSI (9 digits)"
        string flight_icao24 "Aviation ICAO 24-bit hex"
        integer altitude_feet "Altitude above MSL"
        timestamp last_gps_update_at
        string gps_device_name
    }

    SHIPMENT_ITEMS {
        bigint id PK
        bigint shipment_id FK
        string item_name
        integer quantity
        decimal weight_kg "10,2"
        decimal volume_cbm "10,2"
        string hs_code
        string package_type
    }

    TRACKING_EVENTS {
        bigint id PK
        bigint shipment_id FK
        enum event_type "ORDER_CREATED, CARGO_RECEIVED, DEPARTED, CHECKPOINT_REACHED, ARRIVED, DELIVERED, EXCEPTION_TRIGGERED"
        enum status "CREATED, BOOKED, PICKED_UP, IN_TRANSIT, DELIVERED"
        string location_name
        decimal latitude "10,7"
        decimal longitude "10,7"
        text description
        decimal speed_knots_or_kmh "8,2"
        decimal heading_degrees "5,2"
        json weather_snapshot
        timestamp event_time
    }

    SHIPMENT_EXCEPTIONS {
        bigint id PK
        bigint shipment_id FK
        enum exception_type "CUSTOMS_HOLD, WEATHER_DELAY, PORT_CONGESTION, DAMAGED, MISROUTED, DOCUMENTATION_ISSUE"
        enum severity "LOW, MEDIUM, HIGH"
        enum status "OPEN, INVESTIGATING, RESOLVED"
        text description
        decimal delay_hours "6,2"
        text resolution_notes
        timestamp detected_at
        timestamp resolved_at
    }

    NOTIFICATIONS {
        bigint id PK
        bigint user_id FK
        bigint shipment_id FK
        string title
        text message
        string type
        boolean is_read
        timestamp created_at
    }

    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK
        string action
        string entity_type
        bigint entity_id
        json old_values
        json new_values
        string ip_address
        text user_agent
        timestamp created_at
    }

    SYSTEM_SETTINGS {
        bigint id PK
        string key UK
        text value
        string description
    }
```

---

## 5. Technology Stack & Key Dependencies

| Component | Technology | Version | Purpose |
| :--- | :--- | :--- | :--- |
| **Backend Framework** | Laravel | `12.70.1` | Core MVC framework, Service container, Eloquent ORM |
| **Language Runtime** | PHP | `8.2.12` | Server-side execution engine (typed properties, enums) |
| **Database** | MySQL / MariaDB | `10.4.32` | Relational storage with foreign keys, indexes, and transactions |
| **Authentication** | Laravel Sanctum | `v4.5.0` | Token-based API auth and stateful web session guard |
| **Frontend Styling** | Tailwind CSS | `v3.4+` (CDN) | European Luxury Control Tower tactical design system |
| **Radar Mapping** | Leaflet.js | `v1.9.4` | Interactive geospatial mapping with tile layer rendering |
| **Map Tiles** | OpenStreetMap & Esri ArcGIS | Web Service (No API Key Required) | 5 multi-layer basemaps: Dark Radar, Dark Canvas, Standard OSM, Satellite, and Hybrid |
| **Marker Clustering**| Leaflet.markercluster | `v1.5.3` | Performance-optimized port and waypoint grouping |
| **Data Visuals** | Chart.js | `v4.4.1` | Real-time statistics, shipment mode & status distribution |
| **External APIs** | Open-Meteo & Nominatim | REST | Live meteorological snapshots and global geocoding |
| **Testing** | PHPUnit | `11.5.50` | Automated feature, integration, and unit tests |

---

## 6. Step-by-Step Installation Guide

### Prerequisites
- PHP 8.2 or higher with `pdo_mysql`, `mbstring`, `openssl`, `curl`, `json` extensions enabled.
- Composer 2.x
- MySQL / MariaDB Server running on port 3306
- Git

### Installation Steps

```bash
# 1. Clone repository or navigate to workspace directory
cd "c:\xampp\htdocs\CARGO TRACE"

# 2. Install project dependencies via Composer
composer install --no-interaction --prefer-dist

# 3. Configure environment variables
copy .env.example .env

# 4. Generate unique application key
php artisan key:generate

# 5. Verify MySQL database connectivity
# Ensure database 'cargotrace' exists in MySQL. If not created:
mysql -u root -e "CREATE DATABASE IF NOT EXISTS cargotrace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 6. Execute database migrations and seed realistic demo dataset
php artisan migrate:fresh --seed

# 7. Publish translation catalogs (if necessary)
php artisan lang:publish

# 8. Start the local development server
php artisan serve
```
The application will be accessible at: `http://127.0.0.1:8000` (or via Apache/XAMPP at `http://localhost/CARGO%20TRACE/public`).

---

## 7. Demo Accounts & 1-Click Role Switcher

For seamless evaluation by lecturers, reviewers, and quality assurance testers, ALTRACE CARGO includes pre-configured demo users across all three roles, with a **1-Click Test Login Switcher** located directly on the login screen, desktop navbar, and mobile hamburger drawer:

| Role | Name | Email Address | Password | Privileges & Permissions |
| :--- | :--- | :--- | :--- | :--- |
| **ADMINISTRATOR** | Alexander Vance | `admin@cargotrace.com` | `password` | Full system governance, User Management (`/users`), Master Registries (`/carriers`, `/locations`), Security Audit Logs (`/audit`), hard delete |
| **LOGISTICS OPERATOR** | Budi Santoso | `operator@cargotrace.com` | `password` | Operational control tower, Consignment Ingestion (`/shipments/create`), Tracking Checkpoints, Disruption Management (`/exceptions`), SLA Reports |
| **CUSTOMER** | Sultan Iskandar | `customer@cargotrace.com` | `password` | Customer Portal, view owned shipments only, tracking milestones, live radar map, exception alerts |
| **CUSTOMER (Secondary)** | Alice Customer | `alice@cargotrace.com` | `password` | Verified customer account for customer isolation tests |

---

## 8. REST API Reference & Endpoints

All API endpoints return standard, formatted JSON envelopes:
```json
{
  "success": true,
  "message": "Operation completed successfully.",
  "data": { ... }
}
```

### 8.1 API Endpoints Summary

| Category | Method | Endpoint | Auth Required | Description |
| :--- | :--- | :--- | :--- | :--- |
| **Auth** | `POST` | `/api/register` | No | Register new customer account |
| **Auth** | `POST` | `/api/login` | No | Obtain Sanctum bearer token |
| **Auth** | `POST` | `/api/logout` | Bearer Token | Revoke bearer token |
| **Auth** | `GET` | `/api/user` | Bearer Token | Get authenticated user profile |
| **Shipments** | `GET` | `/api/shipments` | Bearer Token | Paginated list with `transport_mode`, `status`, and `search` filters |
| **Shipments** | `POST` | `/api/shipments` | Bearer Token (Admin/Operator) | Ingest new shipment with manifest items |
| **Shipments** | `GET` | `/api/shipments/{id}` | Bearer Token (RBAC Scoped) | Retrieve detailed shipment profile |
| **Shipments** | `PUT/PATCH` | `/api/shipments/{id}` | Bearer Token (Admin/Operator) | Update shipment notes or status |
| **Shipments** | `DELETE` | `/api/shipments/{id}` | Bearer Token (Admin Only) | Remove shipment record |
| **Tracking** | `GET` | `/api/shipments/{id}/tracking` | Bearer Token | Retrieve chronological waypoint history |
| **Tracking** | `POST` | `/api/shipments/{id}/tracking` | Bearer Token (Admin/Operator) | Append new waypoint tracking milestone |
| **Exceptions**| `GET` | `/api/shipments/{id}/exceptions`| Bearer Token | List exceptions for a shipment |
| **Exceptions**| `POST` | `/api/shipments/{id}/exceptions`| Bearer Token (Admin/Operator) | Log operational exception with delay hours |
| **Exceptions**| `PATCH` | `/api/exceptions/{id}` | Bearer Token (Admin/Operator) | Update status or resolve exception |
| **Carriers** | `GET` | `/api/carriers` | Bearer Token | List registered shipping lines and carriers |
| **Carriers** | `POST` | `/api/carriers` | Bearer Token (Admin/Operator) | Register new carrier |
| **Locations**| `GET` | `/api/locations` | Bearer Token | List ports, airports, and hubs |
| **Locations**| `POST` | `/api/locations` | Bearer Token (Admin/Operator) | Register new hub or port |
| **External** | `GET` | `/api/external/weather` | Bearer Token | Live Open-Meteo weather by latitude & longitude |
| **External** | `GET` | `/api/external/geocode` | Bearer Token | Nominatim OpenStreetMap forward geocoding |
| **Live Telemetry** | `POST` | `/api/shipments/{id}/live-gps` | Bearer Token (Driver/Operator/Admin) | Submit real-time driver device GPS ping (`lat`, `lng`, `speed`, `heading`, `accuracy`) |
| **Live Telemetry** | `POST` | `/api/tracking/ais-ingest` | Bearer Token (Admin/Operator) | Ingest maritime vessel AIS transponder packet (`mmsi`, `lat`, `lng`, `sog_knots`, `cog_degrees`) |
| **Live Telemetry** | `POST` | `/api/tracking/adsb-ingest`| Bearer Token (Admin/Operator) | Ingest air cargo freighter ADS-B state vector (`icao24`, `lat`, `lng`, `altitude_feet`, `speed_knots`) |
| **Live Telemetry** | `GET` | `/api/tracking/adsb-live` | Bearer Token | Query live airborne cargo flights via OpenSky Network |

### 8.2 Sample cURL Commands

#### Authentication (Login)
```bash
curl -X POST "http://localhost/CARGO%20TRACE/public/api/login" \
     -H "Accept: application/json" \
     -H "Content-Type: application/json" \
     -d '{"email":"admin@cargotrace.com","password":"password123","device_name":"Terminal"}'
```

#### Fetch Shipments
```bash
curl -X GET "http://localhost/CARGO%20TRACE/public/api/shipments?transport_mode=SEA&status=IN_TRANSIT" \
     -H "Accept: application/json" \
     -H "Authorization: Bearer YOUR_SANCTUM_TOKEN"
```

#### Ingest New Tracking Waypoint
```bash
curl -X POST "http://localhost/CARGO%20TRACE/public/api/shipments/1/tracking" \
     -H "Accept: application/json" \
     -H "Content-Type: application/json" \
     -H "Authorization: Bearer YOUR_SANCTUM_TOKEN" \
     -d '{
       "event_type": "CHECKPOINT_REACHED",
       "status": "IN_TRANSIT",
       "location_name": "Sunda Strait Checkpoint Bravo",
       "latitude": -5.9220,
       "longitude": 105.8900,
       "description": "Passed Krakatoa transit channel, speed 16 knots."
     }'
```

---

## 9. Automated Testing & Verification

The application features comprehensive automated feature and integration tests covering API endpoints, authentication, role-based authorization (RBAC), ETA calculations, IoT GPS telematics, and bilingual localization:

```bash
php artisan test
```

### Test Suite Execution Results (100% PASS):
```text
   PASS  Tests\Feature\ApiEndpointsTest
  ✓ api register and login returns sanctum token                                 1.00s  
  ✓ api shipments list requires authentication                                   0.06s  
  ✓ api authenticated user can fetch shipments                                   0.08s  
  ✓ api external weather endpoint returns json                                   2.76s  

   PASS  Tests\Feature\AuthenticationTest
  ✓ user can view login screen                                                   0.07s  
  ✓ user can authenticate with valid credentials                                 0.05s  
  ✓ user cannot authenticate with invalid credentials                            0.25s  
  ✓ unauthenticated user is redirected to login                                  0.05s  
  ✓ user can logout                                                              0.05s  

   PASS  Tests\Feature\AuthorizationTest
  ✓ customer can view own shipment                                               2.18s  
  ✓ customer cannot view other customer shipment                                 0.07s  
  ✓ customer cannot access create shipment page                                  0.07s  
  ✓ operator cannot delete shipment                                              0.04s  
  ✓ admin can delete shipment                                                    0.05s  
  ✓ only admin can view audit logs                                               0.08s  
  ✓ customer cannot access sla reports                                           0.47s  
  ✓ customer cannot access carrier or location registries                        0.38s  
  ✓ only admin can manage carriers and locations                                 0.10s  
  ✓ only admin can update system configuration                                   0.09s  
  ✓ operator can add tracking event while customer cannot                        3.74s  
  ✓ operator can manage exceptions while customer cannot                         0.11s  
  ✓ customer shipments list only shows own shipments                             0.15s  
  ✓ tracking single shipment authorization                                       0.67s  

   PASS  Tests\Feature\EtaDelayCalculationTest
  ✓ on time shipment evaluation                                                  0.09s  
  ✓ low severity delay calculation                                               0.04s  
  ✓ medium severity delay calculation                                            0.05s  
  ✓ high severity delay calculation                                              0.04s  

   PASS  Tests\Feature\LiveGpsTrackingTest
  ✓ driver can post live gps ping and activate actual status                     1.04s  
  ✓ unauthorized customer cannot update gps of other customer                    0.06s  
  ✓ ais marine telemetry ingestion updates shipment                              0.05s  
  ✓ adsb telemetry ingestion updates flight                                      0.05s  
  ✓ iot gps ping webhook updates shipment                                        3.50s  

   PASS  Tests\Feature\LocalizationTest
  ✓ default locale is indonesian                                                 0.04s  
  ✓ user can switch locale to english                                            0.66s  
  ✓ user can switch locale back to indonesian                                    0.05s  

   PASS  Tests\Feature\ReportsAndAdminManagementTest
  ✓ shipments csv export returns streamed csv                                    0.07s  
  ✓ reports page accessible and computes sla                                     0.06s  
  ✓ reports csv export returns scorecard                                         0.06s  
  ✓ admin can manage users while customer is forbidden                           0.08s  
  ✓ settings page and configuration updates                                      0.06s  

   PASS  Tests\Feature\ShipmentLifecycleTest
  ✓ operator can create shipment                                                 0.05s  
  ✓ valid status transition sequence                                             7.95s  
  ✓ invalid status transition is rejected                                        0.07s  
  ✓ delivered status is terminal and cannot revert                               6.38s  
  ✓ adding tracking event updates shipment position and history                  3.79s  
  ✓ operator can view shipment detail page                                       0.12s  
  ✓ operator can advance status via transition route                             1.97s  
  ✓ dashboard supports time filters 6h and 24h                                   0.15s  

   PASS  Tests\Feature\TrackingAndMapsTest
  ✓ tracking page is accessible and renders map                                  2.60s  
  ✓ tracking search filters by shipment number                                   1.10s  
  ✓ tracking show page renders single shipment route                             1.00s  
  ✓ shipments directory has view tracking button                                 0.06s  
  ✓ tracking page supports bilingual navigation                                  4.05s  

  Tests:    53 passed (207 assertions)
  Duration: 48.38s
```

---

## 10. Postman Collection

A complete Postman Collection is provided in the repository root:
`ALTRACE_CARGO_API.postman_collection.json` (or `CargoTrace_API.postman_collection.json`).

Import this collection directly into Postman to test all authentication, shipment CRUD, tracking event, exception handling, and telematics ingestion endpoints, pre-configured with environment variables for local testing.

---

## 11. Production Deployment & Security Hardening

### Web Server VirtualHost Configuration (Apache)
```apache
<VirtualHost *:80>
    ServerName altrace.local
    DocumentRoot "c:/xampp/htdocs/CARGO TRACE/public"
    <Directory "c:/xampp/htdocs/CARGO TRACE/public">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

### Production Optimizations
```bash
# Cache configuration, routes, and views
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Set secure environment
# In .env:
# APP_ENV=production
# APP_DEBUG=false
```

---

## 12. Known Limitations & Future Roadmap

### Operational Integrity & Integration Matrix
1. **Data Segregation Architecture:** ALTRACE CARGO explicitly segregates physical telemetry from baseline simulation (`GPS_ACTUAL`, `DEMO_MODE`, `SIGNAL_LOST`) ensuring complete academic and professional engineering integrity.
2. **Marine AIS & Air ADS-B Ingestion:** Real-time ingestion endpoints (`/api/tracking/ais-ingest` and `/api/tracking/adsb-ingest`) process NMEA AIS and Mode-S transponder packets, while the OpenSky Network endpoint queries live airborne cargo freighters.
3. **Mobile Driver GPS:** Field drivers directly submit live hardware coordinates via HTML5 Geolocation API on their mobile browsers without requiring native mobile application installation.
4. **Multi-Leg Segment Transitions:** Multimodal shipments model predominant transport corridors with chronological sequential waypoints; full multi-carrier multimodal manifest decoupling is planned for Phase 2.

### Future Roadmap
- [ ] Integration with live AIS satellite providers (Spire / MarineTraffic).
- [ ] Direct EDIFACT / ANSI X12 EDI electronic data interchange parser for customs declarations.
- [ ] Automated push notifications via WebSockets / Pusher for immediate geo-fenced port arrival alerts.
- [ ] Mobile companion application built with Flutter or React Native leveraging the Sanctum REST API.

---

## 13. Project Authors & Acknowledgements
- Developed for: **UAS Final Project — Global Shipment Visibility & Tracking Platform (ALTRACE CARGO)**
- Project Architecture: Senior Full-Stack Laravel Architecture, UI/UX Control Tower Engineering & Database Design.
