@extends('layouts.app')

@section('title', $shipment->shipment_number . ' — ' . __('app.view_details'))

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
    @keyframes detail-ping {
        0% { transform: scale(0.6); opacity: 1; }
        100% { transform: scale(2.4); opacity: 0; }
    }
    .detail-ping-ring {
        animation: detail-ping 2s cubic-bezier(0, 0, 0.2, 1) infinite;
    }
</style>
@endpush

@section('content')
<div class="space-y-6">

    <!-- Header Navigation & Action Bar -->
    <div class="bg-navy-850 p-4 rounded-2xl border border-navy-700/80 shadow-xl flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <a href="{{ route('shipments.index') }}" class="p-1.5 rounded-lg bg-navy-800 hover:bg-navy-700 text-slate-300 transition" title="Kembali ke Daftar">
                    ←
                </a>
                <h1 class="text-lg font-black text-white font-mono uppercase tracking-wider">
                    {{ $shipment->shipment_number }}
                </h1>
                <span class="px-2.5 py-0.5 rounded text-[11px] font-extrabold font-mono uppercase
                    @if($shipment->transport_mode === 'SEA') bg-cyan-950 text-cyan-400 border border-cyan-800
                    @elseif($shipment->transport_mode === 'AIR') bg-sky-950 text-sky-400 border border-sky-800
                    @else bg-amber-950 text-amber-400 border border-amber-800 @endif">
                    {{ $shipment->transport_mode }}
                </span>
            </div>
            <p class="text-xs text-slate-400 mt-1 font-mono">
                Ref: <span class="text-slate-200 font-bold">{{ $shipment->reference_number }}</span> • 
                Carrier: <span class="text-radar-cyan font-bold">{{ $shipment->carrier?->name }}</span> • 
                Armada: <span class="text-slate-200 font-bold">{{ $shipment->vehicle_identifier }}</span>
            </p>
        </div>

        <!-- Action Modals Triggers (for Operator/Admin) -->
        @auth
            @if(Auth::user()->canManageShipments())
                <div class="flex items-center flex-wrap gap-2">
                    <!-- Status Transition Button -->
                    @if(!empty($allowedTransitions))
                        <button onclick="document.getElementById('modal-status').classList.remove('hidden')" 
                                class="px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-500 hover:to-indigo-500 text-white font-extrabold text-xs transition shadow-md">
                            ⚡ {{ __('app.advance_status_btn') }}
                        </button>
                    @endif

                    <!-- Add Tracking Checkpoint Event -->
                    <button onclick="document.getElementById('modal-event').classList.remove('hidden')" 
                            class="px-3.5 py-1.5 rounded-xl bg-navy-750 hover:bg-navy-700 border border-lavender-400/30 text-lavender-300 text-xs font-bold transition">
                        📍 {{ __('app.add_event_btn') }}
                    </button>

                    <!-- Raise Exception Button -->
                    <button onclick="document.getElementById('modal-exception').classList.remove('hidden')" 
                            class="px-3.5 py-1.5 rounded-xl bg-red-950/80 hover:bg-red-900 border border-red-700/60 text-red-300 text-xs font-bold transition">
                        ⚠️ {{ __('app.raise_exception_btn') }}
                    </button>
                </div>
            @endif
        @endauth
    </div>

    <!-- Status Progression Pipeline Bar (CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED) -->
    @php
        $pipeline = ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'];
        $currentIndex = array_search($shipment->status, $pipeline);
    @endphp
    <div class="bg-navy-850 p-4 sm:p-5 rounded-2xl border border-navy-700/80 shadow-xl overflow-x-auto">
        <h3 class="text-xs font-mono font-extrabold uppercase tracking-widest text-slate-400 mb-4">Siklus Hidup Pengiriman (Shipment Lifecycle Pipeline)</h3>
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
                        @else bg-navy-800 text-slate-500 border border-navy-700 @endif">
                        @if($isDone && !$isCurrent) ✓ @else {{ $idx + 1 }} @endif
                    </div>
                    <span class="text-[11px] font-bold mt-2 {{ $isDone ? 'text-gold-300' : 'text-slate-500' }}">
                        {{ __("app.status_{$st}") }}
                    </span>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Top Grid: Interactive Corridor Map & Key Metas -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- Large Interactive Corridor Map (Span 7) -->
        <div id="shipment-map-wrapper" class="lg:col-span-7 bg-navy-850 border border-navy-700/80 rounded-2xl overflow-hidden shadow-2xl min-h-[380px] sm:min-h-[480px] lg:min-h-[540px] relative flex flex-col">
            
            <!-- Map Header Toolbar: Basemaps & Controls -->
            <div class="p-3 bg-navy-900/95 border-b border-navy-700/80 flex flex-wrap items-center justify-between gap-2 text-xs z-10">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full 
                        @if($shipment->transport_mode === 'SEA') bg-radar-cyan shadow-sm shadow-radar-cyan
                        @elseif($shipment->transport_mode === 'AIR') bg-sky-400 shadow-sm shadow-sky-400
                        @else bg-amber-400 shadow-sm shadow-amber-400 @endif animate-pulse"></span>
                    <span class="font-mono font-bold text-white uppercase tracking-wider">Peta Koridor & Posisi Real-Time</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-extrabold uppercase
                        @if($shipment->transport_mode === 'SEA') bg-cyan-950 text-cyan-400 border border-cyan-800
                        @elseif($shipment->transport_mode === 'AIR') bg-sky-950 text-sky-400 border border-sky-800
                        @else bg-amber-950 text-amber-400 border border-amber-800 @endif">
                        {{ $shipment->transport_mode }}
                    </span>
                </div>

                <!-- Basemap Switcher & View Controls (NO API KEY REQUIRED) -->
                <div class="flex items-center gap-1 bg-navy-950/80 p-1 rounded-xl border border-navy-750 text-[11px] font-mono flex-wrap">
                    <button type="button" onclick="switchDetailBasemap('dark_osm')" id="btn-dt-dark_osm" class="dt-bm-btn px-2 py-0.5 rounded bg-radar-cyan text-navy-950 font-bold transition">{{ __('app.basemap_dark_radar') }}</button>
                    <button type="button" onclick="switchDetailBasemap('esri_canvas')" id="btn-dt-esri_canvas" class="dt-bm-btn px-2 py-0.5 rounded text-slate-300 hover:text-white transition">{{ __('app.basemap_dark_canvas') }}</button>
                    <button type="button" onclick="switchDetailBasemap('osm_std')" id="btn-dt-osm_std" class="dt-bm-btn px-2 py-0.5 rounded text-slate-300 hover:text-white transition">{{ __('app.basemap_osm_std') }}</button>
                    <button type="button" onclick="switchDetailBasemap('satellite')" id="btn-dt-satellite" class="dt-bm-btn px-2 py-0.5 rounded text-slate-300 hover:text-white transition">{{ __('app.basemap_satellite') }}</button>
                    <button type="button" onclick="switchDetailBasemap('hybrid')" id="btn-dt-hybrid" class="dt-bm-btn px-2 py-0.5 rounded text-slate-300 hover:text-white transition">{{ __('app.basemap_hybrid') }}</button>
                    
                    <button type="button" onclick="toggleAutoFollow()" id="btn-auto-follow" title="Ikuti Posisi Kendaraan Otomatis (Auto-Follow)" class="px-2 py-0.5 rounded bg-navy-800 hover:bg-navy-700 text-slate-300 transition flex items-center gap-1">
                        <span>🎯</span> <span id="lbl-auto-follow" class="hidden sm:inline">Auto-Follow</span>
                    </button>

                    @if(Auth::user()->canManageShipments())
                    <button type="button" onclick="sendDriverLiveGps()" title="Kirim Lokasi Driver Sekarang (Browser Geolocation API)" class="px-2 py-0.5 rounded bg-navy-800 hover:bg-gold-500 hover:text-navy-950 border border-gold-500/50 text-gold-300 font-bold transition flex items-center gap-1 shadow-sm">
                        <span>📡</span> <span class="hidden sm:inline">Kirim GPS Driver</span>
                    </button>
                    @endif

                    <button type="button" onclick="resetDetailView()" title="Fit Bounds / Reset View" class="p-1 rounded bg-navy-800 hover:bg-navy-700 text-gold-400 transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"></path></svg>
                    </button>
                    <button type="button" onclick="toggleDetailFullscreen()" title="Layar Penuh (Fullscreen)" class="p-1 rounded bg-navy-800 hover:bg-navy-700 text-slate-200 transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 3H5a2 2 0 00-2 2v3m18 0V5a2 2 0 00-2-2h-3m0 18h3a2 2 0 002-2v-3M3 16v3a2 2 0 002 2h3"></path></svg>
                    </button>
                </div>
            </div>

            <!-- Leaflet Interactive Map Canvas -->
            <div id="shipment-detail-map" class="w-full flex-1 min-h-[420px] lg:min-h-[460px] z-0"></div>

            <!-- Map Bottom Legend Bar -->
            <div class="p-2.5 bg-navy-900/98 border-t border-navy-700/80 text-[11px] flex flex-wrap items-center justify-between gap-3 text-slate-300 z-10">
                <div class="flex items-center gap-3 flex-wrap">
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-blue-500 inline-block shadow-sm shadow-blue-500"></span><span class="text-white font-medium">Asal (Origin)</span></span>
                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-burgundy-500 inline-block shadow-sm shadow-burgundy-500"></span><span class="text-white font-medium">Tujuan (Destination)</span></span>
                    <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-gold-400 inline-block"></span><span>Waypoint Pelacakan</span></span>
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full border border-gold-400 bg-navy-950 text-[9px] flex items-center justify-center">🎯</span><span>Posisi Terkini</span></span>
                    <span class="flex items-center gap-1"><span class="w-4 h-1 {{ $shipment->transport_mode === 'AIR' ? 'border-b-2 border-dashed border-gold-400' : ($shipment->transport_mode === 'LAND' ? 'bg-burgundy-500' : 'bg-blue-500') }} inline-block"></span><span>Garis Koridor</span></span>
                </div>
                <div class="text-[10px] text-slate-400 italic font-mono">
                    * Rute & waypoint adalah visualisasi koridor logistik multimoda
                </div>
            </div>
        </div>

        <!-- Consignment Key Information Cards (Span 5) -->
        <div class="lg:col-span-5 space-y-4">
            
            <!-- Origin & Destination -->
            <div class="bg-navy-850 p-4 rounded-2xl border border-navy-700/80 shadow-xl space-y-3">
                <div class="flex items-start justify-between border-b border-navy-700 pb-3">
                    <div>
                        <span class="text-[10px] font-mono font-bold uppercase text-slate-400">Titik Asal (Origin)</span>
                        <div class="text-sm font-bold text-white">{{ $shipment->origin?->name }} ({{ $shipment->origin?->code }})</div>
                        <div class="text-xs text-slate-400">{{ $shipment->origin?->city }}, {{ $shipment->origin?->country_name }}</div>
                    </div>
                    <span class="text-xl">🛫</span>
                </div>
                <div class="flex items-start justify-between">
                    <div>
                        <span class="text-[10px] font-mono font-bold uppercase text-slate-400">Titik Tujuan (Destination)</span>
                        <div class="text-sm font-bold text-white">{{ $shipment->destination?->name }} ({{ $shipment->destination?->code }})</div>
                        <div class="text-xs text-slate-400">{{ $shipment->destination?->city }}, {{ $shipment->destination?->country_name }}</div>
                    </div>
                    <span class="text-xl">🛬</span>
                </div>
            </div>

            <!-- Current Location & Fleet Telemetry -->
            <div class="bg-navy-850 p-4 rounded-2xl border border-navy-700/80 shadow-xl space-y-2 text-xs font-mono">
                <div class="flex items-center justify-between border-b border-navy-700 pb-1.5">
                    <span class="text-[10px] text-slate-400 uppercase font-bold tracking-wider">Telemetri & Posisi Terkini</span>
                    @if($shipment->gps_source_status === 'GPS_ACTUAL')
                        <span id="badge-gps-status" class="px-2 py-0.5 rounded text-[10px] font-bold bg-navy-800 text-gold-300 border border-gold-500/60">● GPS AKTUAL</span>
                    @elseif($shipment->gps_source_status === 'SIGNAL_LOST')
                        <span id="badge-gps-status" class="px-2 py-0.5 rounded text-[10px] font-bold bg-burgundy-950 text-burgundy-400 border border-burgundy-800">× SINYAL TERPUTUS</span>
                    @else
                        <span id="badge-gps-status" class="px-2 py-0.5 rounded text-[10px] font-bold bg-navy-800 text-slate-300 border border-navy-700">○ MODE DEMO</span>
                    @endif
                </div>
                <div class="grid grid-cols-2 gap-2 text-slate-300">
                    <div>
                        <span class="text-[10px] text-slate-400 block">Armada:</span>
                        <span class="text-white font-bold">{{ $shipment->vehicle_identifier }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 block">Carrier:</span>
                        <span class="text-radar-cyan font-bold">{{ $shipment->carrier?->name }} ({{ $shipment->carrier?->code }})</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 block">Kecepatan:</span>
                        <span id="field-speed" class="text-slate-200 font-bold">{{ $shipment->speed_knots_or_kmh ? $shipment->speed_knots_or_kmh . ' kts/kmh' : 'Cruising' }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 block">Arah (Heading):</span>
                        <span id="field-heading" class="text-slate-200 font-bold">{{ $shipment->heading_degrees ? $shipment->heading_degrees . '°' : '-' }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 block">Koordinat Terkini:</span>
                        <span id="field-coords" class="text-slate-300">{{ $shipment->current_latitude ? number_format($shipment->current_latitude, 4) . ', ' . number_format($shipment->current_longitude, 4) : '-' }}</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 block">Terakhir Update:</span>
                        <span id="field-last-update" class="text-slate-300">{{ $shipment->last_gps_update_at ? $shipment->last_gps_update_at->format('H:i:s d M') : 'Sesuai Rute' }}</span>
                    </div>
                    @if($shipment->transport_mode === 'SEA' && $shipment->mmsi_number)
                        <div class="col-span-2 text-[11px] bg-navy-900/60 p-1.5 rounded border border-navy-750">
                            <span class="text-slate-400">Transponder AIS MMSI:</span> <b class="text-white">{{ $shipment->mmsi_number }}</b>
                        </div>
                    @elseif($shipment->transport_mode === 'AIR' && $shipment->flight_icao24)
                        <div class="col-span-2 text-[11px] bg-navy-900/60 p-1.5 rounded border border-navy-750">
                            <span class="text-slate-400">Transponder ADS-B:</span> <b class="text-white">{{ $shipment->flight_icao24 }}</b> • Ketinggian: <b class="text-sky-300">{{ $shipment->altitude_feet ? number_format($shipment->altitude_feet) . ' ft' : '-' }}</b>
                        </div>
                    @elseif($shipment->gps_device_name)
                        <div class="col-span-2 text-[10px] text-slate-400 italic">
                            Perangkat: <span class="text-slate-300 not-italic">{{ $shipment->gps_device_name }}</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Schedules, Cargo Specs & Delays -->
            <div class="bg-navy-850 p-4 rounded-2xl border border-navy-700/80 shadow-xl grid grid-cols-2 gap-3 text-xs font-mono">
                <div>
                    <span class="text-[10px] text-slate-400 block uppercase">Rencana Berangkat</span>
                    <span class="text-slate-200 font-bold">{{ $shipment->expected_departure?->format('d M Y H:i') }}</span>
                </div>
                <div>
                    <span class="text-[10px] text-slate-400 block uppercase">Realisasi Berangkat</span>
                    <span class="text-slate-200 font-bold">{{ $shipment->actual_departure?->format('d M Y H:i') ?? 'Pending' }}</span>
                </div>
                <div>
                    <span class="text-[10px] text-slate-400 block uppercase">Jadwal Tiba (Expected)</span>
                    <span class="text-slate-200 font-bold">{{ $shipment->expected_arrival?->format('d M Y H:i') }}</span>
                </div>
                <div>
                    <span class="text-[10px] text-slate-400 block uppercase">Estimasi Tiba (Dynamic ETA)</span>
                    <span class="text-radar-cyan font-bold">{{ $shipment->estimated_arrival?->format('d M Y H:i') ?? '-' }}</span>
                </div>
                <div>
                    <span class="text-[10px] text-slate-400 block uppercase">Status Keterlambatan</span>
                    <span class="font-bold {{ $shipment->delay_status === 'ON_TIME' ? 'text-gold-400' : 'text-amber-400' }}">
                        {{ $shipment->delay_status }} ({{ $shipment->delay_severity }})
                    </span>
                </div>
                <div>
                    <span class="text-[10px] text-slate-400 block uppercase">Durasi Keterlambatan</span>
                    <span class="text-slate-200 font-bold">{{ round($shipment->delay_duration_minutes / 60, 1) }} Jam</span>
                </div>
                <div>
                    <span class="text-[10px] text-slate-400 block uppercase">Total Berat / Volume</span>
                    <span class="text-slate-200 font-bold">{{ number_format($shipment->total_weight_kg) }} kg / {{ $shipment->total_volume_cbm }} cbm</span>
                </div>
                <div>
                    <span class="text-[10px] text-slate-400 block uppercase">Jenis Kargo</span>
                    <span class="text-slate-200 font-bold">{{ $shipment->cargo_type }}</span>
                </div>
            </div>

            <!-- Active Exceptions Warning Banner if any -->
            @if($shipment->exceptions->whereIn('status', ['OPEN', 'INVESTIGATING'])->count() > 0)
                <div class="bg-red-950/80 border border-red-700 p-4 rounded-2xl shadow-xl space-y-2">
                    <div class="flex items-center gap-2 text-red-300 font-bold text-xs uppercase font-mono">
                        <span class="animate-ping w-2 h-2 rounded-full bg-red-400"></span>
                        <span>Gangguan Operasional Aktif (Open Exception)</span>
                    </div>
                    @foreach($shipment->exceptions->whereIn('status', ['OPEN', 'INVESTIGATING']) as $ex)
                        <div class="text-xs bg-red-900/40 p-2.5 rounded-xl border border-red-800/50">
                            <div class="flex justify-between font-bold text-white">
                                <span>{{ $ex->title }} ({{ $ex->exception_type }})</span>
                                <span class="text-red-400">Severity: {{ $ex->severity }}</span>
                            </div>
                            <p class="text-slate-300 text-[11px] mt-1">{{ $ex->description }}</p>
                        </div>
                    @endforeach
                </div>
            @endif

        </div>

    </div>

    <!-- Cargo Manifest Items & Chronological Tracking Timeline -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- Manifest Items Table (Span 5) -->
        <div class="lg:col-span-5 bg-navy-850 p-4 rounded-2xl border border-navy-700/80 shadow-xl space-y-3">
            <h3 class="text-xs font-mono font-extrabold uppercase tracking-wider text-slate-200 flex items-center gap-2">
                <span>📦</span>
                <span>{{ __('app.items_manifest_title') }}</span>
            </h3>
            
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs divide-y divide-navy-750">
                    <thead>
                        <tr class="text-[10px] text-slate-400 uppercase font-mono">
                            <th class="py-2">Item</th>
                            <th class="py-2">Tipe Kemasan</th>
                            <th class="py-2 text-right">Qty</th>
                            <th class="py-2 text-right">Berat (kg)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-navy-750 font-medium">
                        @forelse($shipment->items as $item)
                            <tr>
                                <td class="py-2.5 text-slate-200 font-bold">{{ $item->item_name }}</td>
                                <td class="py-2.5 text-slate-400 font-mono text-[11px]">{{ $item->package_type }}</td>
                                <td class="py-2.5 text-right font-mono">{{ $item->quantity }}</td>
                                <td class="py-2.5 text-right font-mono">{{ number_format($item->weight_kg, 1) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-4 text-center text-slate-400">Tidak ada rincian item.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tracking Timeline (Span 7) -->
        <div class="lg:col-span-7 bg-navy-850 p-4 rounded-2xl border border-navy-700/80 shadow-xl space-y-4">
            <h3 class="text-xs font-mono font-extrabold uppercase tracking-wider text-slate-200 flex items-center gap-2">
                <span>⏱️</span>
                <span>{{ __('app.timeline_title') }} (Historis Kronologis)</span>
            </h3>

            <div class="relative pl-6 space-y-6 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-navy-700">
                @forelse($shipment->trackingEvents as $ev)
                    <div class="relative group">
                        <!-- Node Circle -->
                        <div class="absolute -left-6 top-1 w-3.5 h-3.5 rounded-full border-2 
                            @if($ev->is_exception) bg-burgundy-500 border-navy-900 shadow-sm shadow-burgundy-500
                            @elseif($ev->status === 'DELIVERED') bg-gold-400 border-navy-900
                            @else bg-blue-400 border-navy-900 shadow-sm shadow-blue-400 @endif">
                        </div>

                        <div class="bg-navy-900/60 p-3 rounded-xl border border-navy-750 space-y-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-white">{{ $ev->event_type }} — {{ $ev->location_name }}</span>
                                <span class="text-[11px] text-slate-400 font-mono">{{ $ev->event_time->format('d M Y H:i') }}</span>
                            </div>
                            <p class="text-slate-300 text-xs">{{ $ev->description }}</p>
                            @if($ev->weather_condition)
                                <div class="text-[10px] text-radar-cyan font-mono flex items-center gap-2 pt-1 border-t border-navy-800">
                                    <span>🌡️ Cuaca: {{ $ev->weather_condition }} ({{ $ev->weather_temperature }}°C)</span>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada titik pelacakan tercatat.</p>
                @endforelse
            </div>
        </div>

    </div>

</div>

<!-- Modal 1: Advance Status Transition -->
@auth
@if(Auth::user()->canManageShipments() && !empty($allowedTransitions))
<div id="modal-status" class="hidden fixed inset-0 z-50 bg-black/70 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-navy-850 border border-navy-700 rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl">
        <div class="flex items-center justify-between border-b border-navy-750 pb-3">
            <h3 class="text-sm font-bold uppercase tracking-wider text-white font-mono">Pembaruan Status Pengiriman</h3>
            <button onclick="document.getElementById('modal-status').classList.add('hidden')" class="text-slate-400 hover:text-white">✕</button>
        </div>
        <form action="{{ route('shipments.transition', $shipment->id) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-400 mb-1">Status Saat Ini</label>
                <div class="px-3 py-2 rounded-xl bg-navy-900 border border-navy-700 font-mono text-xs text-radar-cyan font-bold">
                    {{ $shipment->status }}
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-400 mb-1">Pilih Status Berikutnya yang Valid</label>
                <select name="status" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white">
                    @foreach($allowedTransitions as $targetStatus)
                        <option value="{{ $targetStatus }}">{{ $targetStatus }} ({{ __("app.status_{$targetStatus}") }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-400 mb-1">Catatan Log Operasional (Opsional)</label>
                <textarea name="notes" rows="2" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white" placeholder="Contoh: Kargo telah selesai diperiksa oleh otoritas bea cukai..."></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modal-status').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-navy-800 text-xs font-bold text-slate-300">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-radar-cyan text-navy-950 text-xs font-black shadow-md">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endif

<!-- Modal 2: Add Tracking Checkpoint Event -->
@if(Auth::user()->canManageShipments())
<div id="modal-event" class="hidden fixed inset-0 z-50 bg-black/70 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-navy-850 border border-navy-700 rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl">
        <div class="flex items-center justify-between border-b border-navy-750 pb-3">
            <h3 class="text-sm font-bold uppercase tracking-wider text-white font-mono">Tambah Titik Pemeriksaan (Checkpoint)</h3>
            <button onclick="document.getElementById('modal-event').classList.add('hidden')" class="text-slate-400 hover:text-white">✕</button>
        </div>
        <form action="{{ route('shipments.tracking.store', $shipment->id) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-400 mb-1">Jenis Milestone / Kejadian</label>
                <select name="event_type" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white">
                    <option value="CHECKPOINT">CHECKPOINT (Pemeriksaan Pos / Titik Lintas)</option>
                    <option value="DEPARTED">DEPARTED (Keberangkatan dari Hub)</option>
                    <option value="ARRIVED">ARRIVED (Tiba di Terminal Tujuan)</option>
                    <option value="CUSTOMS_CLEARED">CUSTOMS_CLEARED (Pembersihan Bea Cukai)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-400 mb-1">Nama Lokasi / Waypoint</label>
                <input type="text" name="location_name" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white" placeholder="Contoh: Selat Malaka Waypoint Charlie">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 mb-1">Latitude</label>
                    <input type="number" step="0.0001" name="latitude" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white" placeholder="-6.2088">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 mb-1">Longitude</label>
                    <input type="number" step="0.0001" name="longitude" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white" placeholder="106.8456">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-400 mb-1">Keterangan Aktivitas</label>
                <textarea name="description" required rows="2" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white" placeholder="Rincian status pergerakan armada..."></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modal-event').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-navy-800 text-xs font-bold text-slate-300">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-radar-cyan text-navy-950 text-xs font-black shadow-md">Catat Checkpoint</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 3: Raise Exception Incident -->
<div id="modal-exception" class="hidden fixed inset-0 z-50 bg-black/70 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-navy-850 border border-navy-700 rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl">
        <div class="flex items-center justify-between border-b border-navy-750 pb-3">
            <h3 class="text-sm font-bold uppercase tracking-wider text-red-400 font-mono">Laporkan Gangguan (Exception Incident)</h3>
            <button onclick="document.getElementById('modal-exception').classList.add('hidden')" class="text-slate-400 hover:text-white">✕</button>
        </div>
        <form action="{{ route('shipments.exception.store', $shipment->id) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-400 mb-1">Jenis Kendala (Exception Type)</label>
                <select name="exception_type" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white">
                    <option value="CUSTOMS_HOLD">CUSTOMS_HOLD (Penahanan Otoritas Pabean)</option>
                    <option value="WEATHER_DELAY">WEATHER_DELAY (Cuaca Buruk / Badai)</option>
                    <option value="PORT_CONGESTION">PORT_CONGESTION (Antrean Pelabuhan Padat)</option>
                    <option value="DAMAGED">DAMAGED (Kerusakan Kargo Fisik)</option>
                    <option value="MISROUTED">MISROUTED (Salah Jalur Pengiriman)</option>
                    <option value="DOCUMENTATION_ISSUE">DOCUMENTATION_ISSUE (Masalah Berkas Manifest)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-400 mb-1">Tingkat Keparahan (Severity)</label>
                <select name="severity" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white">
                    <option value="LOW">LOW (Rendah: Keterlambatan 0–6 Jam)</option>
                    <option value="MEDIUM" selected>MEDIUM (Sedang: Keterlambatan 6–24 Jam)</option>
                    <option value="HIGH">HIGH (Tinggi: Keterlambatan >24 Jam)</option>
                    <option value="CRITICAL">CRITICAL (Kritis: Risiko Kerugian Besar)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-400 mb-1">Judul Ringkas Insiden</label>
                <input type="text" name="title" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white" placeholder="Contoh: Gelombang 5 meter di Samudera Atlantik">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-400 mb-1">Rincian Deskripsi</label>
                <textarea name="description" required rows="2" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white" placeholder="Rincian penyebab kendala operasional..."></textarea>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-400 mb-1">Estimasi Tambahan Keterlambatan (Jam)</label>
                <input type="number" name="additional_delay_hours" min="0" value="4" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modal-exception').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-navy-800 text-xs font-bold text-slate-300">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-red-600 text-white text-xs font-bold shadow-md">Laporkan Insiden</button>
            </div>
        </form>
    </div>
</div>
@endif
@endauth

@endsection

@push('scripts')
<script>
    let detailMap;
    let detailTileLayer;
    let detailPolyline;

    let currentVehicleMarker = null;
    let isAutoFollow = false;

    // 5 Professional Detail Basemaps (100% Free / Zero API Key Dependency)
    const DETAIL_BASEMAPS = {
        'dark_osm': {
            type: 'composite',
            base: 'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Base/MapServer/tile/{z}/{y}/{x}',
            overlay: 'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Reference/MapServer/tile/{z}/{y}/{x}',
            attr: '&copy; Esri &copy; OpenStreetMap contributors (Dark Radar)',
            cssClass: 'dark-radar-tiles',
            options: { maxNativeZoom: 16, maxZoom: 19, crossOrigin: true }
        },
        'esri_canvas': {
            type: 'single',
            url: 'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Base/MapServer/tile/{z}/{y}/{x}',
            attr: '&copy; Esri, DeLorme, TomTom &copy; OpenStreetMap contributors',
            cssClass: 'esri-dark-tiles',
            options: { maxNativeZoom: 16, maxZoom: 19, crossOrigin: true }
        },
        'osm_std': {
            type: 'single',
            url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}',
            attr: '&copy; Esri, HERE, Garmin, USGS, OpenStreetMap contributors',
            cssClass: '',
            options: { maxNativeZoom: 18, maxZoom: 19, crossOrigin: true }
        },
        'satellite': {
            type: 'single',
            url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
            attr: '&copy; Esri, Maxar, Earthstar Geographics',
            cssClass: '',
            options: { maxNativeZoom: 17, maxZoom: 19, crossOrigin: true }
        },
        'hybrid': {
            type: 'hybrid',
            base: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
            overlay: 'https://services.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}',
            overlay2: 'https://services.arcgisonline.com/ArcGIS/rest/services/Reference/World_Transportation/MapServer/tile/{z}/{y}/{x}',
            attr: '&copy; Esri Imagery &amp; World Boundaries / Transportation',
            cssClass: '',
            options: { maxNativeZoom: 17, maxZoom: 19, crossOrigin: true }
        }
    };

    function createDetailSafePolylines(coords, options) {
        if (!coords || !Array.isArray(coords) || coords.length < 2) return null;
        const segments = [];
        let currentSegment = [];
        for (let i = 0; i < coords.length; i++) {
            const pt = coords[i];
            if (!Array.isArray(pt) || pt.length < 2) continue;
            const lat = Number(pt[0]);
            const lng = Number(pt[1]);
            if (isNaN(lat) || isNaN(lng)) continue;
            if (currentSegment.length > 0) {
                const prevLng = currentSegment[currentSegment.length - 1][1];
                if (Math.abs(lng - prevLng) > 180) {
                    segments.push(currentSegment);
                    currentSegment = [];
                }
            }
            currentSegment.push([lat, lng]);
        }
        if (currentSegment.length >= 2) segments.push(currentSegment);
        const group = L.featureGroup();
        segments.forEach(seg => {
            if (seg.length >= 2) {
                group.addLayer(L.polyline(seg, options));
            }
        });
        return group;
    }

    document.addEventListener('DOMContentLoaded', () => {
        const originLat = {{ $shipment->origin?->latitude ?? 0 }};
        const originLng = {{ $shipment->origin?->longitude ?? 0 }};
        const destLat = {{ $shipment->destination?->latitude ?? 0 }};
        const destLng = {{ $shipment->destination?->longitude ?? 0 }};
        const curLat = {{ $shipment->current_latitude ?? $shipment->origin?->latitude ?? 0 }};
        const curLng = {{ $shipment->current_longitude ?? $shipment->origin?->longitude ?? 0 }};
        const routeCoords = @json($shipment->route_coordinates ?? []);
        const trackingEvents = @json($shipment->trackingEvents ?? []);

        detailMap = L.map('shipment-detail-map', {
            center: [curLat, curLng],
            zoom: 4,
            worldCopyJump: true,
            zoomControl: true,
        });

        // Default to Dark Radar
        switchDetailBasemap('dark_osm');

        // Transport route line styling with Modern Global Enterprise palette
        let routeColor = '#3B82F6'; // SEA Royal Sapphire Blue
        let dashStyle = null;
        let weight = 4;
        let vehicleIconChar = '🚢';

        if ('{{ $shipment->transport_mode }}' === 'AIR') {
            routeColor = '#D2B477'; // AIR Champagne Gold
            dashStyle = '8, 8';
            weight = 3;
            vehicleIconChar = '✈️';
        } else if ('{{ $shipment->transport_mode }}' === 'LAND') {
            routeColor = '#702D40'; // LAND Burgundy
            dashStyle = null;
            weight = 4;
            vehicleIconChar = '🚛';
        }

        // Draw Safe Polyline without antimeridian wrapping
        if (routeCoords && routeCoords.length >= 2) {
            detailPolyline = createDetailSafePolylines(routeCoords, {
                color: routeColor,
                weight: weight,
                opacity: 0.9,
                dashArray: dashStyle,
                lineJoin: 'round',
            });
            if (detailPolyline) {
                detailPolyline.addTo(detailMap);
                const b = detailPolyline.getBounds();
                if (b.isValid()) {
                    detailMap.fitBounds(b, { padding: [50, 50] });
                }
            }
        }

        // 1. Origin Marker (Blue Pin)
        const originIcon = L.divIcon({
            className: 'origin-marker-icon',
            html: `<div style="background-color: #3B82F6; width: 22px; height: 22px; border-radius: 50%; border: 2.5px solid #070e1b; box-shadow: 0 0 12px #3B82F6; display: flex; align-items: center; justify-content: center; color: white; font-size: 11px;">🛫</div>`,
            iconSize: [22, 22],
            iconAnchor: [11, 11]
        });
        L.marker([originLat, originLng], { icon: originIcon })
            .addTo(detailMap)
            .bindPopup(`
                <div class="text-xs space-y-1 font-sans">
                    <span class="text-[10px] font-mono text-gold-400 font-bold uppercase">TITIK ASAL (ORIGIN)</span>
                    <div class="font-bold text-white text-sm">{{ $shipment->origin?->name }} ({{ $shipment->origin?->code }})</div>
                    <div class="text-slate-300">{{ $shipment->origin?->city }}, {{ $shipment->origin?->country_name }}</div>
                </div>
            `);

        // 2. Destination Marker (Red Pin)
        const destIcon = L.divIcon({
            className: 'dest-marker-icon',
            html: `<div style="background-color: #ef4444; width: 22px; height: 22px; border-radius: 50%; border: 2.5px solid #070e1b; box-shadow: 0 0 12px #ef4444; display: flex; align-items: center; justify-content: center; color: white; font-size: 11px;">🛬</div>`,
            iconSize: [22, 22],
            iconAnchor: [11, 11]
        });
        L.marker([destLat, destLng], { icon: destIcon })
            .addTo(detailMap)
            .bindPopup(`
                <div class="text-xs space-y-1 font-sans">
                    <span class="text-[10px] font-mono text-red-400 font-bold uppercase">TITIK TUJUAN (DESTINATION)</span>
                    <div class="font-bold text-white text-sm">{{ $shipment->destination?->name }} ({{ $shipment->destination?->code }})</div>
                    <div class="text-slate-300">{{ $shipment->destination?->city }}, {{ $shipment->destination?->country_name }}</div>
                </div>
            `);

        // 3. Intermediate Tracking Checkpoints (Waypoints)
        trackingEvents.forEach(ev => {
            if (ev.latitude && ev.longitude) {
                const isEx = ev.is_exception;
                const dotColor = isEx ? '#ef4444' : '#00f2fe';
                const wpIcon = L.divIcon({
                    className: 'wp-icon',
                    html: `<div style="background-color: ${dotColor}; width: 10px; height: 10px; border-radius: 50%; border: 1.5px solid #070e1b; box-shadow: 0 0 6px ${dotColor};"></div>`,
                    iconSize: [10, 10],
                    iconAnchor: [5, 5]
                });

                L.marker([ev.latitude, ev.longitude], { icon: wpIcon })
                    .addTo(detailMap)
                    .bindPopup(`
                        <div class="text-xs space-y-1 font-sans">
                            <span class="text-[10px] font-mono font-bold ${isEx ? 'text-red-400' : 'text-radar-cyan'}">${ev.event_type}</span>
                            <div class="font-bold text-white">${ev.location_name || 'Checkpoint'}</div>
                            <p class="text-slate-300 text-[11px]">${ev.description}</p>
                            ${ev.weather_condition ? `<div class="text-[10px] text-slate-400 pt-1 border-t border-navy-700">🌡️ ${ev.weather_condition} (${ev.weather_temperature}°C)</div>` : ''}
                        </div>
                    `);
            }
        });

        // 4. Current Vehicle Position (Pulsing Radar Pin)
        if (curLat && curLng) {
            const vIcon = L.divIcon({
                className: 'detail-vehicle-icon',
                html: `
                    <div class="relative flex items-center justify-center">
                        <span class="detail-ping-ring absolute inline-flex h-8 w-8 rounded-full" style="background-color: ${routeColor};"></span>
                        <div style="background: #070e1b; border: 2.5px solid ${routeColor}; width: 26px; height: 26px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 13px; box-shadow: 0 0 12px ${routeColor}; z-index: 10;">
                            ${vehicleIconChar}
                        </div>
                    </div>
                `,
                iconSize: [26, 26],
                iconAnchor: [13, 13],
            });

            currentVehicleMarker = L.marker([curLat, curLng], { icon: vIcon })
                .addTo(detailMap)
                .bindPopup(`
                    <div class="text-xs space-y-1.5 p-1 font-sans">
                        <div class="flex items-center justify-between border-b border-navy-700 pb-1">
                            <span class="font-mono text-radar-cyan font-bold">{{ $shipment->shipment_number }}</span>
                            <span class="text-[10px] text-white font-mono font-bold bg-navy-900 px-1.5 py-0.5 rounded">{{ $shipment->status }}</span>
                        </div>
                        <div class="font-bold text-white text-sm">{{ $shipment->vehicle_identifier }}</div>
                        <div class="text-slate-300 text-[11px] font-mono">
                            Kecepatan: <b class="text-radar-cyan">{{ $shipment->speed_knots_or_kmh ? $shipment->speed_knots_or_kmh . ' kts/kmh' : 'Cruising' }}</b>
                        </div>
                        <div class="text-[10px] text-slate-400 font-mono">
                            Koordinat: ${curLat.toFixed(4)}, ${curLng.toFixed(4)}
                        </div>
                    </div>
                `).openPopup();
        }

        setTimeout(() => { if (detailMap) detailMap.invalidateSize(); }, 250);
    });

    function switchDetailBasemap(key) {
        if (!DETAIL_BASEMAPS[key]) return;
        const bm = DETAIL_BASEMAPS[key];

        if (detailTileLayer) {
            detailMap.removeLayer(detailTileLayer);
        }

        const mapEl = document.getElementById('shipment-detail-map');
        mapEl.classList.remove('osm-dark-tiles', 'esri-dark-tiles', 'dark-radar-tiles');
        if (bm.cssClass) {
            mapEl.classList.add(bm.cssClass);
        }

        if (bm.type === 'composite') {
            const baseLayer = L.tileLayer(bm.base, { attribution: bm.attr, ...bm.options });
            const overlayLayer = L.tileLayer(bm.overlay, { attribution: '', ...bm.options });
            detailTileLayer = L.layerGroup([baseLayer, overlayLayer]).addTo(detailMap);
        } else if (bm.type === 'hybrid') {
            const baseLayer = L.tileLayer(bm.base, { attribution: bm.attr, ...bm.options });
            const overlayLayer = L.tileLayer(bm.overlay, { attribution: '', ...bm.options });
            const transLayer = L.tileLayer(bm.overlay2, { attribution: '', ...bm.options });
            detailTileLayer = L.layerGroup([baseLayer, overlayLayer, transLayer]).addTo(detailMap);
        } else {
            detailTileLayer = L.tileLayer(bm.url, {
                attribution: bm.attr,
                crossOrigin: true,
                ...bm.options
            }).addTo(detailMap);
        }

        document.querySelectorAll('.dt-bm-btn').forEach(btn => {
            btn.classList.remove('bg-radar-cyan', 'text-navy-950', 'font-bold');
            btn.classList.add('text-slate-300');
        });
        const activeBtn = document.getElementById(`btn-dt-${key}`);
        if (activeBtn) {
            activeBtn.classList.remove('text-slate-300');
            activeBtn.classList.add('bg-radar-cyan', 'text-navy-950', 'font-bold');
        }
    }

    /**
     * Auto-Follow Toggle: Keeps map centered on vehicle as it moves
     */
    function toggleAutoFollow() {
        isAutoFollow = !isAutoFollow;
        const btn = document.getElementById('btn-auto-follow');
        const lbl = document.getElementById('lbl-auto-follow');
        if (isAutoFollow) {
            btn.classList.remove('bg-navy-800', 'text-slate-300');
            btn.classList.add('bg-radar-cyan', 'text-navy-950', 'font-bold');
            lbl.innerText = 'Auto-Follow AKTIF';
            if (currentVehicleMarker) {
                detailMap.panTo(currentVehicleMarker.getLatLng());
            }
        } else {
            btn.classList.remove('bg-radar-cyan', 'text-navy-950', 'font-bold');
            btn.classList.add('bg-navy-800', 'text-slate-300');
            lbl.innerText = 'Auto-Follow';
        }
    }

    /**
     * Send Driver Live GPS via HTML5 Geolocation API
     */
    function sendDriverLiveGps() {
        if (!navigator.geolocation) {
            alert('Peramban web ini tidak mendukung fitur HTML5 Geolocation API.');
            return;
        }

        const notify = alert; // simple popup or UI badge
        navigator.geolocation.getCurrentPosition(
            async (pos) => {
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                const speedKmh = pos.coords.speed ? (pos.coords.speed * 3.6).toFixed(1) : null;
                const heading = pos.coords.heading ? Math.round(pos.coords.heading) : null;
                const accuracy = pos.coords.accuracy ? Math.round(pos.coords.accuracy) : null;

                try {
                    const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                    const resp = await fetch("{{ route('shipments.live-gps', $shipment->id) }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            latitude: lat,
                            longitude: lng,
                            speed: speedKmh,
                            heading: heading,
                            accuracy: accuracy,
                            device_name: 'Driver Mobile Browser (HTML5 Geolocation)'
                        })
                    });

                    const resData = await resp.json();
                    if (resData.success) {
                        // Dynamically move vehicle marker on map
                        if (currentVehicleMarker) {
                            currentVehicleMarker.setLatLng([lat, lng]);
                            currentVehicleMarker.getPopup().setContent(`
                                <div class="text-xs space-y-1.5 p-1 font-sans">
                                    <div class="flex items-center justify-between border-b border-navy-700 pb-1">
                                        <span class="font-mono text-gold-400 font-bold">{{ $shipment->shipment_number }}</span>
                                        <span class="text-[9px] text-gold-300 font-mono font-bold bg-navy-800 border border-gold-500/50 px-1.5 py-0.5 rounded">● GPS AKTUAL</span>
                                    </div>
                                    <div class="font-bold text-white text-sm">{{ $shipment->vehicle_identifier }}</div>
                                    <div class="text-slate-300 text-[11px] font-mono">
                                        Kecepatan: <b class="text-gold-400">${speedKmh ? speedKmh + ' km/h' : '0 km/h'}</b>
                                    </div>
                                    <div class="text-[10px] text-slate-400 font-mono">
                                        Koordinat: ${lat.toFixed(4)}, ${lng.toFixed(4)}
                                    </div>
                                </div>
                            `);
                        } else {
                            currentVehicleMarker = L.marker([lat, lng]).addTo(detailMap);
                        }

                        // Update DOM fields
                        const badgeGps = document.getElementById('badge-gps-status');
                        const fieldCoords = document.getElementById('field-coords');
                        const fieldSpeed = document.getElementById('field-speed');
                        const fieldHeading = document.getElementById('field-heading');
                        const fieldUpdate = document.getElementById('field-last-update');
                        if (badgeGps) {
                            badgeGps.className = "px-2 py-0.5 rounded text-[10px] font-bold bg-navy-800 text-gold-300 border border-gold-500/50";
                            badgeGps.innerText = "● GPS AKTUAL";
                        }
                        if (fieldCoords) fieldCoords.innerText = `${lat.toFixed(4)}, ${lng.toFixed(4)}`;
                        if (fieldSpeed) fieldSpeed.innerText = speedKmh ? `${speedKmh} km/h` : '0 km/h';
                        if (fieldHeading && heading) fieldHeading.innerText = `${heading}°`;
                        if (fieldUpdate) fieldUpdate.innerText = 'Baru saja';

                        detailMap.panTo([lat, lng]);

                        alert(`✅ Koordinat GPS Driver Berhasil Dikirim!

Koordinat: ${lat.toFixed(5)}, ${lng.toFixed(5)}
Kecepatan: ${speedKmh ? speedKmh + ' km/h' : '-'}
Akurasi: ±${accuracy}m

Status telemetri kargo kini aktif: 🟢 GPS AKTUAL`);
                    } else {
                        alert('Gagal mengirim koordinat: ' + (resData.message || 'Terjadi kesalahan'));
                    }
                } catch (e) {
                    alert('Kesalahan koneksi saat mengirim GPS: ' + e.message);
                }
            },
            (err) => {
                let msg = 'Izin akses lokasi ditolak oleh peramban atau perangkat tidak merespons.';
                if (err.code === 1) msg = 'Izin lokasi (Geolocation Permission) ditolak. Mohon aktifkan izin GPS pada peramban Anda.';
                else if (err.code === 2) msg = 'Posisi perangkat tidak dapat ditentukan (sinyal GPS lemah).';
                else if (err.code === 3) msg = 'Waktu permintaan lokasi habis (timeout).';
                alert('⚠️ Peringatan GPS: ' + msg);
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );
    }

    function resetDetailView() {
        if (detailPolyline) {
            detailMap.fitBounds(detailPolyline.getBounds(), { padding: [40, 40] });
        } else {
            detailMap.setView([{{ $shipment->current_latitude ?? 0 }}, {{ $shipment->current_longitude ?? 0 }}], 4);
        }
    }

    function toggleDetailFullscreen() {
        const el = document.getElementById('shipment-map-wrapper');
        if (!document.fullscreenElement) {
            if (el.requestFullscreen) el.requestFullscreen();
            else if (el.webkitRequestFullscreen) el.webkitRequestFullscreen();
        } else {
            if (document.exitFullscreen) document.exitFullscreen();
        }
        setTimeout(() => { if (detailMap) detailMap.invalidateSize(); }, 250);
    }
</script>
@endpush
