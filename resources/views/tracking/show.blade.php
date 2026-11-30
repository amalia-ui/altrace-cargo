@extends('layouts.app')

@section('title', 'Tracking: ' . $shipment->shipment_number . ' — ' . __('app.brand_name'))

@push('styles')
<style>
    .dark-radar-tiles .leaflet-tile {
        filter: brightness(1.05) contrast(1.15) !important;
    }
    .osm-dark-tiles .leaflet-tile {
        filter: brightness(0.65) invert(1) contrast(3.5) hue-rotate(185deg) saturate(0.35) !important;
    }
    .esri-dark-tiles .leaflet-tile {
        filter: brightness(0.9) contrast(1.1) !important;
    }

    @keyframes live-ping {
        0% { transform: scale(0.6); opacity: 1; }
        100% { transform: scale(2.5); opacity: 0; }
    }
    .live-ping-ring {
        animation: live-ping 2s cubic-bezier(0, 0, 0.2, 1) infinite;
    }
</style>
@endpush

@section('content')
<div class="space-y-6">

    <!-- Top Header Navigation & Action Bar -->
    <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4 bg-navy-850 p-4 rounded-2xl border border-navy-700/80 shadow-xl">
        <div>
            <div class="flex items-center gap-3">
                <a href="{{ route('tracking.index') }}" class="p-1.5 rounded-lg bg-navy-800 hover:bg-navy-700 text-slate-300 transition" title="Kembali ke Pelacakan & Peta">
                    ←
                </a>
                <h1 class="text-lg font-black text-white font-mono uppercase tracking-wider flex items-center gap-2">
                    <span>{{ $shipment->shipment_number }}</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-extrabold font-mono uppercase
                        @if($shipment->transport_mode === 'SEA') bg-cyan-950 text-cyan-400 border border-cyan-800
                        @elseif($shipment->transport_mode === 'AIR') bg-sky-950 text-sky-400 border border-sky-800
                        @else bg-amber-950 text-amber-400 border border-amber-800 @endif">
                        {{ $shipment->transport_mode }}
                    </span>
                </h1>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold font-mono uppercase
                    @if($shipment->status === 'DELIVERED') bg-gold-500/15 text-gold-300 border border-gold-500/30
                    @elseif($shipment->status === 'IN_TRANSIT') bg-blue-500/15 text-blue-300 border border-blue-500/30 animate-pulse
                    @elseif($shipment->status === 'PICKED_UP') bg-purple-500/15 text-purple-300 border border-purple-500/30
                    @else bg-slate-500/15 text-slate-300 border border-slate-500/30 @endif">
                    {{ __("app.status_{$shipment->status}") }}
                </span>
            </div>
            <p class="text-xs text-slate-400 mt-1 font-mono">
                Ref: <span class="text-slate-200 font-bold">{{ $shipment->reference_number }}</span> • 
                Operator: <span class="text-gold-300 font-bold">{{ $shipment->carrier?->name }}</span> • 
                Armada: <span class="text-slate-200 font-bold">{{ $shipment->vehicle_identifier }}</span>
            </p>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <!-- Driver Live GPS Button (HTML5 Geolocation API) -->
            <button id="btn-transmit-gps" 
                    class="px-3.5 py-2 rounded-xl bg-navy-800 hover:bg-gold-500 hover:text-navy-950 border border-gold-500/50 text-gold-300 text-xs font-bold transition shadow-md flex items-center gap-1.5"
                    title="Kirim koordinat GPS perangkat fisik kurir/pengemudi ke server">
                <span>🛰️</span>
                <span id="btn-gps-text">Kirim Posisi GPS Saya</span>
            </button>

            <a href="{{ route('shipments.show', $shipment->id) }}" 
               class="px-3.5 py-2 rounded-xl bg-navy-800 hover:bg-navy-750 border border-navy-700 text-slate-200 text-xs font-bold transition">
                Rincian Konsinyasi →
            </a>
        </div>
    </div>

    <!-- 5-Stage Lifecycle Pipeline Visualization -->
    @php
        $pipeline = ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'];
        $currentIndex = array_search($shipment->status, $pipeline);
    @endphp
    <div class="bg-navy-850 p-4 sm:p-5 rounded-2xl border border-navy-700/80 shadow-xl overflow-x-auto">
        <h3 class="text-xs font-mono font-extrabold uppercase tracking-widest text-slate-400 mb-4">
            Tahapan Siklus Hidup Pengiriman (Shipment Lifecycle)
        </h3>
        <div class="min-w-[500px] grid grid-cols-5 gap-2 relative">
            @foreach($pipeline as $idx => $st)
                @php
                    $isDone = $idx <= $currentIndex;
                    $isCurrent = $idx === $currentIndex;
                @endphp
                <div class="flex flex-col items-center text-center">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs font-mono transition-all
                        @if($isCurrent) bg-gold-500 text-navy-950 shadow-lg shadow-gold-500/50 ring-4 ring-gold-500/20
                        @elseif($isDone) bg-navy-750 text-gold-300 border border-gold-500/40
                        @else bg-navy-900 text-slate-500 border border-navy-700 @endif">
                        @if($isDone && !$isCurrent) ✓ @else {{ $idx + 1 }} @endif
                    </div>
                    <span class="text-[11px] font-bold font-mono mt-2 
                        @if($isCurrent) text-gold-400 
                        @elseif($isDone) text-slate-200 
                        @else text-slate-500 @endif">
                        {{ __("app.status_{$st}") }}
                    </span>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Interactive Route Map & Telematics Panel -->
    <div class="bg-navy-850 rounded-2xl border border-navy-700/80 shadow-2xl overflow-hidden relative">
        <div class="p-3.5 bg-navy-900/90 border-b border-navy-700/80 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span class="w-3 h-3 rounded-full bg-gold-400 animate-radar-pulse"></span>
                <span class="text-xs font-black uppercase tracking-wider text-white font-mono">
                    Peta Rute Perjalanan: {{ $shipment->origin?->code }} ➔ {{ $shipment->destination?->code }}
                </span>
            </div>
            <div class="flex items-center gap-1.5 flex-wrap">
                <!-- 5 Layer Switcher (Bebas Watermark) -->
                <div class="flex items-center gap-1 bg-navy-950/90 p-1 rounded-xl border border-navy-700/80 text-[10px] font-mono flex-wrap">
                    <button type="button" onclick="switchDetailBasemap('dark_radar')" id="btn-dbm-dark_radar" class="dbm-btn px-2 py-0.5 rounded-lg font-bold bg-brass-500 text-charcoal-950 transition">
                        🌐 Dark Radar
                    </button>
                    <button type="button" onclick="switchDetailBasemap('dark_canvas')" id="btn-dbm-dark_canvas" class="dbm-btn px-2 py-0.5 rounded-lg font-bold text-slate-300 hover:text-white transition">
                        🗺️ Dark Canvas
                    </button>
                    <button type="button" onclick="switchDetailBasemap('osm_std')" id="btn-dbm-osm_std" class="dbm-btn px-2 py-0.5 rounded-lg font-bold text-slate-300 hover:text-white transition">
                        🌍 Standard OSM
                    </button>
                    <button type="button" onclick="switchDetailBasemap('satellite')" id="btn-dbm-satellite" class="dbm-btn px-2 py-0.5 rounded-lg font-bold text-slate-300 hover:text-white transition">
                        🛰️ Satellite
                    </button>
                    <button type="button" onclick="switchDetailBasemap('hybrid')" id="btn-dbm-hybrid" class="dbm-btn px-2 py-0.5 rounded-lg font-bold text-slate-300 hover:text-white transition">
                        🛰️ Hybrid Satellite
                    </button>
                    <button type="button" onclick="switchDetailBasemap('terrain')" id="btn-dbm-terrain" class="dbm-btn px-2 py-0.5 rounded-lg font-bold text-slate-300 hover:text-white transition">
                        🏔️ Terrain
                    </button>
                </div>

                <button id="btn-recenter" class="px-2.5 py-1 rounded-lg bg-navy-800 hover:bg-navy-750 border border-navy-700 text-[11px] font-bold text-slate-300 hover:text-white transition">
                    🎯 Pusatkan
                </button>
                <button id="btn-fullscreen" class="px-2.5 py-1 rounded-lg bg-navy-800 hover:bg-navy-750 border border-navy-700 text-[11px] font-bold text-slate-300 hover:text-white transition">
                    ⛶ Layar Penuh
                </button>
            </div>
        </div>

        <div id="shipment-detail-map" class="w-full h-[380px] sm:h-[480px] bg-midnight-950 relative"></div>

        <!-- Float Telemetry Card -->
        <div class="absolute bottom-3 left-3 right-3 sm:right-auto sm:bottom-4 sm:left-4 z-[400] max-w-sm bg-navy-850/95 backdrop-blur-md p-3.5 rounded-xl border border-gold-500/40 shadow-2xl text-xs space-y-2 pointer-events-auto">
            <div class="flex items-center justify-between gap-2 border-b border-navy-750 pb-2">
                <div>
                    <span class="text-[10px] font-mono text-slate-400 uppercase tracking-wider block">Status Telemetri</span>
                    <strong class="text-white font-mono text-xs">
                        @if($shipment->gps_source_status === 'GPS_ACTUAL') 
                            <span class="text-gold-400">● GPS AKTUAL (FISIK)</span>
                        @elseif($shipment->gps_source_status === 'SIGNAL_LOST') 
                            <span class="text-burgundy-400">× PERANGKAT BELUM TERHUBUNG</span>
                        @else 
                            <span class="text-slate-300">○ ESTIMASI RUTE (SIMULASI)</span> 
                        @endif
                    </strong>
                </div>
                <span class="px-2 py-0.5 rounded text-[10px] font-black font-mono uppercase bg-navy-800 text-gold-300 border border-gold-500/30">
                    {{ $shipment->transport_mode }}
                </span>
            </div>

            <div class="grid grid-cols-2 gap-2 text-[11px] font-mono">
                <div>
                    <span class="text-slate-400 block text-[9px]">Posisi Terakhir:</span>
                    <span class="text-slate-200">{{ round((float)$shipment->current_lat, 4) }}, {{ round((float)$shipment->current_lng, 4) }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[9px]">Kecepatan:</span>
                    <strong class="text-slate-200">{{ $shipment->current_speed ? $shipment->current_speed . ' km/h' : 'Beroperasi' }}</strong>
                </div>
                <div>
                    <span class="text-slate-400 block text-[9px]">Pembaruan:</span>
                    <span class="text-gold-300">{{ $shipment->updated_at->diffForHumans() }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block text-[9px]">Estimasi Tiba:</span>
                    <strong class="text-gold-400">{{ $shipment->estimated_arrival?->format('d M H:i') ?? '-' }}</strong>
                </div>
            </div>

            @if($weatherData)
                <div class="pt-2 border-t border-navy-750 flex items-center justify-between text-[10px] text-slate-400">
                    <span>Kondisi Cuaca: <strong class="text-gold-300">{{ $weatherData['temperature'] ?? '28' }}°C, {{ $weatherData['windspeed'] ?? '15' }} km/h</strong></span>
                    <span class="text-slate-500">Open-Meteo</span>
                </div>
            @endif
        </div>
    </div>

    <!-- Two-Column Overview: Origin/Destination & Tracking Milestones Timeline -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        <!-- Left: Logistics & Manifest Details (5 Columns) -->
        <div class="lg:col-span-5 space-y-6">
            <div class="bg-navy-850 p-5 rounded-2xl border border-navy-700/80 shadow-xl space-y-4">
                <h3 class="text-xs font-mono font-extrabold uppercase tracking-widest text-slate-300 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-gold-400"></span>
                    Profil Pengiriman & Kargo
                </h3>

                <div class="space-y-3 text-xs">
                    <div class="p-3 rounded-xl bg-navy-900/60 border border-navy-750">
                        <span class="text-[10px] font-mono text-slate-400 uppercase tracking-wider block">Deskripsi Barang / Kargo</span>
                        <div class="text-sm font-bold text-white mt-0.5">📦 {{ $shipment->cargo_description ?? 'General Freight Manifest' }}</div>
                        <div class="text-[11px] text-slate-400 mt-1">Jenis: <strong class="text-gold-300">{{ $shipment->cargo_type }}</strong></div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="p-3 rounded-xl bg-navy-900/60 border border-navy-750">
                            <span class="text-[10px] font-mono text-slate-400 uppercase tracking-wider block">Berat Total</span>
                            <strong class="text-slate-200 text-sm font-mono">{{ number_format($shipment->total_weight, 1) }} kg</strong>
                        </div>
                        <div class="p-3 rounded-xl bg-navy-900/60 border border-navy-750">
                            <span class="text-[10px] font-mono text-slate-400 uppercase tracking-wider block">Volume</span>
                            <strong class="text-slate-200 text-sm font-mono">{{ number_format($shipment->total_volume, 1) }} m³</strong>
                        </div>
                    </div>

                    <div class="p-3 rounded-xl bg-navy-900/60 border border-navy-750 space-y-2">
                        <div class="flex items-center justify-between text-slate-300">
                            <span>Pengirim:</span>
                            <strong class="text-white">{{ $shipment->customer?->name }}</strong>
                        </div>
                        <div class="flex items-center justify-between text-slate-300">
                            <span>Perusahaan:</span>
                            <strong class="text-slate-200">{{ $shipment->customer?->company_name ?? 'Logistics Corp' }}</strong>
                        </div>
                        <div class="flex items-center justify-between text-slate-300">
                            <span>Jadwal Keberangkatan:</span>
                            <strong class="text-slate-200 font-mono">{{ $shipment->expected_departure?->format('d M Y') }}</strong>
                        </div>
                        <div class="flex items-center justify-between text-slate-300">
                            <span>SLA Komitmen Tiba:</span>
                            <strong class="text-gold-400 font-mono">{{ $shipment->expected_arrival?->format('d M Y') }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Append-Only Tracking Event Timeline (7 Columns) -->
        <div class="lg:col-span-7 space-y-6">
            <div class="bg-navy-850 p-5 rounded-2xl border border-navy-700/80 shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b border-navy-750 pb-3">
                    <h3 class="text-xs font-mono font-extrabold uppercase tracking-widest text-slate-300 flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-gold-400"></span>
                        Riwayat Perjalanan (Tracking Timeline)
                    </h3>
                    <span class="text-xs text-slate-400 font-mono">{{ $shipment->trackingEvents->count() }} Checkpoints</span>
                </div>

                <div class="relative pl-6 space-y-6 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-navy-700">
                    @forelse($shipment->trackingEvents as $ev)
                        <div class="relative group">
                            <!-- Bullet Marker -->
                            <div class="absolute -left-6 top-1 w-4 h-4 rounded-full border-2 
                                @if($ev->event_type === 'DELIVERED') bg-gold-500 border-gold-400
                                @elseif($ev->event_type === 'EXCEPTION') bg-burgundy-600 border-burgundy-400
                                @else bg-blue-600 border-blue-400 @endif shadow-md"></div>
                            
                            <div class="p-3.5 rounded-xl bg-navy-900/80 border border-navy-750 hover:border-slate-600 transition">
                                <div class="flex items-center justify-between gap-2 mb-1">
                                    <span class="text-xs font-bold text-white font-mono">{{ $ev->location_name ?? $ev->event_type }}</span>
                                    <span class="text-[10px] text-slate-400 font-mono">{{ $ev->event_time?->format('d M Y H:i') }}</span>
                                </div>
                                <div class="flex items-center gap-2 mb-1.5">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase
                                        @if($ev->event_type === 'DELIVERED') bg-gold-500/15 text-gold-300 border border-gold-500/30
                                        @elseif($ev->event_type === 'EXCEPTION') bg-burgundy-950 text-burgundy-400 border border-burgundy-800
                                        @else bg-navy-800 text-slate-300 border border-navy-700 @endif font-mono">
                                        {{ $ev->event_type }}
                                    </span>
                                    @if($ev->latitude && $ev->longitude)
                                        <span class="text-[10px] text-slate-400 font-mono">
                                            ({{ round((float)$ev->latitude, 3) }}, {{ round((float)$ev->longitude, 3) }})
                                        </span>
                                    @endif
                                </div>
                                @if($ev->notes)
                                    <p class="text-xs text-slate-300 leading-relaxed">{{ $ev->notes }}</p>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-slate-400 text-xs">
                            Belum ada riwayat event perjalanan untuk pengiriman ini.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

    </div>

</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const routeData = @json($routeData);

    let defaultCenter = [10.0, 70.0];
    let defaultZoom = 3;

    if (routeData && routeData.points && routeData.points.length > 0) {
        const cur = routeData.points.find(p => p.type === 'CURRENT') || routeData.points[0];
        defaultCenter = [cur.lat, cur.lng];
        defaultZoom = 5;
    }

    const map = L.map('shipment-detail-map', {
        center: defaultCenter,
        zoom: defaultZoom,
        minZoom: 2,
        maxZoom: 18,
        zoomControl: true,
        scrollWheelZoom: true,
        dragging: true,
        touchZoom: true,
        doubleClickZoom: true,
        boxZoom: true,
        worldCopyJump: true,
        attributionControl: true
    });

    // Create Dedicated Panes to Guarantee Route Lines and Markers NEVER Disappear
    map.createPane('routesPane');
    map.getPane('routesPane').style.zIndex = 450;
    map.createPane('markersPane');
    map.getPane('markersPane').style.zIndex = 500;

    const detailBasemaps = {
        'dark_radar': L.layerGroup([
            L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Base/MapServer/tile/{z}/{y}/{x}', {
                maxNativeZoom: 16,
                maxZoom: 18,
                attribution: '© Esri Canvas'
            }),
            L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Reference/MapServer/tile/{z}/{y}/{x}', {
                maxNativeZoom: 16,
                maxZoom: 18,
                attribution: '© Esri Reference'
            })
        ]),
        'dark_canvas': L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Base/MapServer/tile/{z}/{y}/{x}', {
            maxNativeZoom: 16,
            maxZoom: 18,
            attribution: '© Esri Dark Canvas'
        }),
        'osm_std': L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxNativeZoom: 19,
            maxZoom: 19,
            attribution: '© OpenStreetMap contributors'
        }),
        'satellite': L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxNativeZoom: 18,
            maxZoom: 18,
            attribution: '© Esri World Imagery'
        }),
        'hybrid': L.layerGroup([
            L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                maxNativeZoom: 18,
                maxZoom: 18,
                attribution: '© Esri World Imagery'
            }),
            L.tileLayer('https://services.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
                maxNativeZoom: 18,
                maxZoom: 18,
                attribution: '© Esri Reference'
            }),
            L.tileLayer('https://services.arcgisonline.com/ArcGIS/rest/services/Reference/World_Transportation/MapServer/tile/{z}/{y}/{x}', {
                maxNativeZoom: 18,
                maxZoom: 18,
                attribution: '© Esri Transportation'
            })
        ]),
        'terrain': L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}', {
            maxNativeZoom: 18,
            maxZoom: 18,
            attribution: '© Esri World Topo Map'
        })
    };

    let activeDetailLayer = detailBasemaps['dark_radar'].addTo(map);

    window.switchDetailBasemap = function(key) {
        if (!detailBasemaps[key]) return;
        if (activeDetailLayer) {
            map.removeLayer(activeDetailLayer);
        }
        activeDetailLayer = detailBasemaps[key].addTo(map);

        document.querySelectorAll('.dbm-btn').forEach(btn => {
            btn.classList.remove('bg-brass-500', 'text-charcoal-950');
            btn.classList.add('text-slate-300');
        });
        const activeBtn = document.getElementById(`btn-dbm-${key}`);
        if (activeBtn) {
            activeBtn.classList.remove('text-slate-300');
            activeBtn.classList.add('bg-brass-500', 'text-charcoal-950');
        }
    };

    const routeGroup = L.featureGroup().addTo(map);
    const markerGroup = L.featureGroup().addTo(map);

    function createSemanticIcon(type, mode) {
        let symbol = '🚢';
        let borderColor = '#3B82F6';

        if (mode === 'AIR') {
            symbol = '✈️';
            borderColor = '#D2B477';
        } else if (mode === 'LAND') {
            symbol = '🚛';
            borderColor = '#702D40';
        }

        if (type === 'ORIGIN') {
            return L.divIcon({
                className: 'custom-pin',
                html: `<div style="background:#131F33; border:2px solid #3B82F6; border-radius:50%; width:32px; height:32px; display:flex; align-items:center; justify-content:center; box-shadow:0 0 14px rgba(59,130,246,0.6); font-size:15px; color:#3B82F6;">⚓</div>`,
                iconSize: [32, 32],
                iconAnchor: [16, 16]
            });
        }

        if (type === 'DESTINATION') {
            return L.divIcon({
                className: 'custom-pin',
                html: `<div style="background:#131F33; border:2px solid #D2B477; border-radius:50%; width:32px; height:32px; display:flex; align-items:center; justify-content:center; box-shadow:0 0 14px rgba(210,180,119,0.6); font-size:15px; color:#D2B477;">🏁</div>`,
                iconSize: [32, 32],
                iconAnchor: [16, 16]
            });
        }

        return L.divIcon({
            className: 'custom-vessel',
            html: `
                <div style="position:relative; width:40px; height:40px;">
                    <div class="live-ping-ring" style="position:absolute; inset:0; border-radius:50%; border:2px solid ${borderColor}; opacity:0.85;"></div>
                    <div style="position:absolute; inset:3px; background:#131F33; border:2px solid ${borderColor}; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:19px; box-shadow:0 0 16px ${borderColor};">
                        ${symbol}
                    </div>
                </div>
            `,
            iconSize: [40, 40],
            iconAnchor: [20, 20]
        });
    }

    if (routeData && routeData.points && routeData.points.length > 0) {
        const pts = routeData.points;
        const polylineCoords = (routeData.route_coordinates && routeData.route_coordinates.length >= 2)
            ? routeData.route_coordinates
            : pts.map(p => [p.lat, p.lng]);

        let routeColor = '#3B82F6'; // SEA (Royal Sapphire Blue)
        let dash = null;

        if (routeData.mode === 'AIR') {
            routeColor = '#D2B477'; // AIR (Champagne Gold dashed)
            dash = '8, 6';
        } else if (routeData.mode === 'LAND') {
            routeColor = '#702D40'; // LAND (Burgundy solid)
        }

        L.polyline(polylineCoords, {
            color: routeColor,
            weight: 4,
            opacity: 0.95,
            dashArray: dash,
            smoothFactor: 1,
            pane: 'routesPane'
        }).addTo(routeGroup);

        pts.forEach(p => {
            let marker = L.marker([p.lat, p.lng], {
                icon: createSemanticIcon(p.type, routeData.mode),
                pane: 'markersPane'
            }).addTo(markerGroup);

            let teleBadge = '';
            if (p.type === 'CURRENT') {
                if (routeData.is_gps_actual) {
                    teleBadge = `<div style="font-size:10px; font-weight:bold; color:#D2B477; margin-top:4px; background:rgba(210,180,119,0.15); border:1px solid rgba(210,180,119,0.4); padding:2px 6px; border-radius:4px;">● GPS AKTUAL (${routeData.gps_device_name || 'Hardware Terhubung'})</div>`;
                } else if (routeData.gps_source_status === 'SIGNAL_LOST') {
                    teleBadge = `<div style="font-size:10px; font-weight:bold; color:#C35977; margin-top:4px; background:rgba(112,45,64,0.3); border:1px solid rgba(112,45,64,0.6); padding:2px 6px; border-radius:4px;">× SINYAL TERPUTUS / PERANGKAT BELUM TERHUBUNG</div>`;
                } else {
                    teleBadge = `<div style="font-size:10px; font-weight:bold; color:#BAC2CF; margin-top:4px; background:rgba(72,86,110,0.25); border:1px solid rgba(72,86,110,0.5); padding:2px 6px; border-radius:4px;">○ ESTIMASI RUTE (SIMULASI TERHITUNG)</div>`;
                }
            }

            marker.bindPopup(`
                <div style="font-family:'Inter',sans-serif; min-width:220px; padding:4px;">
                    <div style="font-size:10px; font-weight:800; color:#d4af37; text-transform:uppercase;">${p.type}</div>
                    <div style="font-size:12px; font-weight:bold; color:#ffffff; margin:3px 0;">${p.title}</div>
                    <div style="font-size:11px; color:#cbd5e1; font-family:monospace;">Lat: ${p.lat.toFixed(4)}, Lng: ${p.lng.toFixed(4)}</div>
                    ${teleBadge}
                </div>
            `);

            if (p.type === 'CURRENT') {
                marker.openPopup();
            }
        });

        const allBounds = polylineCoords.concat(pts.map(p => [p.lat, p.lng]));
        if (allBounds.length > 1) {
            map.fitBounds(allBounds, { padding: [60, 60], maxZoom: 8 });
        }
    }

    document.getElementById('btn-recenter').addEventListener('click', function () {
        if (routeData && routeData.points && routeData.points.length > 0) {
            const allBounds = (routeData.route_coordinates && routeData.route_coordinates.length >= 2)
                ? routeData.route_coordinates
                : routeData.points.map(p => [p.lat, p.lng]);
            map.fitBounds(allBounds, { padding: [60, 60], maxZoom: 8 });
        }
    });

    document.getElementById('btn-fullscreen').addEventListener('click', function () {
        const container = document.getElementById('shipment-detail-map');
        if (!document.fullscreenElement) {
            container.requestFullscreen().catch(err => alert(`Error: ${err.message}`));
        } else {
            document.exitFullscreen();
        }
    });

    // Driver GPS Transmission Trigger
    const btnGps = document.getElementById('btn-transmit-gps');
    const btnGpsText = document.getElementById('btn-gps-text');

    btnGps.addEventListener('click', function () {
        if (!navigator.geolocation) {
            alert('Browser Anda tidak mendukung HTML5 Geolocation API.');
            return;
        }

        btnGpsText.innerText = 'Mengambil GPS Fisik...';
        btnGps.disabled = true;

        navigator.geolocation.getCurrentPosition(
            function (pos) {
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                const speed = pos.coords.speed ? (pos.coords.speed * 3.6).toFixed(1) : 45.0;
                const heading = pos.coords.heading || 0;

                fetch("{{ route('shipments.live-gps', $shipment->id) }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        latitude: lat,
                        longitude: lng,
                        speed: speed,
                        heading: heading,
                        device_identifier: 'MOBILE-DRIVER-' + navigator.userAgent.substring(0, 20)
                    })
                })
                .then(r => r.json())
                .then(data => {
                    btnGpsText.innerText = 'Posisi GPS Terkirim!';
                    setTimeout(() => window.location.reload(), 1200);
                })
                .catch(err => {
                    btnGpsText.innerText = 'Gagal Kirim GPS';
                    alert('Gagal mengirim koordinat GPS: ' + err.message);
                    btnGps.disabled = false;
                });
            },
            function (err) {
                btnGpsText.innerText = 'GPS Ditolak / Timeout';
                btnGps.disabled = false;
                alert('Akses GPS ditolak atau timeout: ' + err.message);
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );
    });
});
</script>
@endpush
