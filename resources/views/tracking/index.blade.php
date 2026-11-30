@extends('layouts.app')

@section('title', __('app.nav_tracking_maps') . ' — ' . __('app.brand_name'))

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

    @keyframes radar-ring {
        0% { transform: scale(0.6); opacity: 1; }
        100% { transform: scale(2.6); opacity: 0; }
    }
    .radar-pulse-ring {
        animation: radar-ring 2s cubic-bezier(0, 0, 0.2, 1) infinite;
    }

    /* Custom scrollbar for tracking shipment list */
    .tracking-list-scroll::-webkit-scrollbar {
        width: 5px;
    }
    .tracking-list-scroll::-webkit-scrollbar-track {
        background: #06242c;
    }
    .tracking-list-scroll::-webkit-scrollbar-thumb {
        background: #1b5e6e;
        border-radius: 4px;
    }
    .tracking-list-scroll::-webkit-scrollbar-thumb:hover {
        background: #D2B477;
    }
</style>
@endpush

@section('content')
<div class="space-y-6">

    <!-- Top Command Header -->
    <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4 bg-navy-850 p-4 rounded-2xl border border-navy-700/80 shadow-xl">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-navy-800 via-navy-750 to-burgundy-700 flex items-center justify-center text-gold-400 shadow-lg shadow-black/50 border border-gold-500/40">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"></path>
                </svg>
            </div>
            <div>
                <h1 class="text-lg font-black text-white font-mono uppercase tracking-wider flex items-center gap-2">
                    <span>{{ __('app.nav_tracking_maps') }}</span>
                    <span class="px-2 py-0.5 text-[10px] font-extrabold uppercase rounded bg-gold-400/20 text-gold-300 border border-gold-400/40">
                        {{ __('app.live_sync_active') }}
                    </span>
                </h1>
                <p class="text-xs text-slate-400 mt-0.5">{{ __('app.tracking_hub_subtitle') }}</p>
            </div>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap text-xs font-mono">
            <span class="px-3 py-1.5 rounded-xl bg-navy-800 border border-navy-700 text-slate-300">
                Total: <strong class="text-gold-400">{{ $shipments->count() }}</strong>
            </span>
            <span class="px-3 py-1.5 rounded-xl bg-navy-800 border border-navy-700 text-slate-300">
                Aktif di Peta: <strong class="text-gold-400">{{ $selectedShipment ? $selectedShipment->shipment_number : 'Semua' }}</strong>
            </span>
            <a href="{{ route('shipments.index') }}" class="px-3 py-1.5 rounded-xl bg-navy-800 hover:bg-navy-750 border border-navy-700 text-slate-300 hover:text-white transition flex items-center gap-1.5">
                <span>{{ __('app.nav_shipments') }}</span> →
            </a>
        </div>
    </div>

    <!-- Main Workspace: Split-View (Left: Search & Shipment List, Right: Interactive Leaflet Radar Map) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Left Column: Search, Filter, and Shipment Directory (4 Columns) -->
        <div class="lg:col-span-4 space-y-4">

            <!-- Search & Filter Controls Card -->
            <div class="bg-navy-850 p-4 rounded-2xl border border-navy-700/80 shadow-xl space-y-3">
                <form action="{{ route('tracking.index') }}" method="GET" class="space-y-3" id="tracking-search-form">
                    <!-- Resi / Tracking ID Search Input -->
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">
                            {{ __('app.search') }} Resi / Tracking ID
                        </label>
                        <div class="relative">
                            <input type="text" name="search" value="{{ request('search') }}" 
                                   placeholder="Contoh: CT-SEA-2026-..." 
                                   class="w-full bg-navy-900 border border-navy-700 focus:border-gold-400 rounded-xl px-3.5 py-2 pl-9 text-xs text-slate-100 placeholder-slate-500 outline-none transition font-mono">
                            <svg class="w-4 h-4 text-slate-500 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                        </div>
                    </div>

                    <!-- Quick Status Filter Pills -->
                    <div>
                        <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">
                            Status Pengiriman
                        </label>
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <a href="{{ route('tracking.index', array_merge(request()->query(), ['status' => 'ALL'])) }}" 
                                class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition {{ (!request('status') || request('status') === 'ALL') ? 'bg-gold-500 text-navy-950 shadow-sm' : 'bg-navy-800 text-slate-400 hover:text-white' }}">
                                Semua
                            </a>
                            @foreach($statuses as $st)
                                <a href="{{ route('tracking.index', array_merge(request()->query(), ['status' => $st])) }}" 
                                    class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition {{ request('status') === $st ? 'bg-gold-500 text-navy-950 shadow-sm' : 'bg-navy-800 text-slate-400 hover:text-white' }}">
                                    {{ __("app.status_{$st}") }}
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <!-- Mode Quick Toggle -->
                    <div class="pt-2 border-t border-navy-750 flex items-center justify-between">
                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Moda Transportasi</span>
                        <div class="flex items-center gap-1">
                            @foreach(['ALL' => 'Semua', 'SEA' => 'Laut', 'AIR' => 'Udara', 'LAND' => 'Darat'] as $mKey => $mLabel)
                                <a href="{{ route('tracking.index', array_merge(request()->query(), ['mode' => $mKey])) }}" 
                                   class="px-2 py-0.5 rounded text-[10px] font-bold font-mono transition {{ (request('mode', 'ALL') === $mKey) ? 'bg-navy-700 text-gold-300 border border-gold-500/40' : 'text-slate-400 hover:text-white' }}">
                                    {{ $mLabel }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                </form>
            </div>

            <!-- Scrollable Shipment Cards List -->
            <div class="space-y-2.5 max-h-[340px] lg:max-h-[560px] overflow-y-auto tracking-list-scroll pr-1">
                @forelse($shipments as $s)
                    @php
                        $isSelected = $selectedShipment && $selectedShipment->id === $s->id;
                    @endphp
                    <div class="p-4 rounded-xl border transition-all cursor-pointer relative group
                        {{ $isSelected ? 'bg-navy-800 border-gold-500/80 shadow-lg shadow-black/60 ring-2 ring-gold-500/20' : 'bg-navy-850 hover:bg-navy-800/80 border-navy-700/80 hover:border-slate-600' }}"
                        onclick="window.location.href='{{ route('tracking.index', array_merge(request()->query(), ['selected_id' => $s->id])) }}'">
                        
                        <!-- Top Header: Resi & Mode -->
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold font-mono uppercase
                                    @if($s->transport_mode === 'SEA') bg-blue-950/70 text-blue-300 border border-blue-800/60
                                    @elseif($s->transport_mode === 'AIR') bg-gold-950/70 text-gold-300 border border-gold-800/60
                                    @else bg-burgundy-950/70 text-burgundy-300 border border-burgundy-800/60 @endif">
                                    {{ $s->transport_mode }}
                                </span>
                                <span class="text-xs font-black font-mono text-white tracking-wider">{{ $s->shipment_number }}</span>
                            </div>

                            <!-- Status Badge -->
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold font-mono uppercase
                                @if($s->status === 'DELIVERED') bg-gold-500/15 text-gold-300 border border-gold-500/30
                                @elseif($s->status === 'IN_TRANSIT') bg-blue-500/15 text-blue-300 border border-blue-500/30 animate-pulse
                                @elseif($s->status === 'PICKED_UP') bg-purple-500/15 text-purple-300 border border-purple-500/30
                                @else bg-slate-500/15 text-slate-300 border border-slate-500/30 @endif">
                                {{ __("app.status_{$s->status}") }}
                            </span>
                        </div>

                        <!-- Cargo Name & Customer / Parties -->
                        <div class="text-xs text-slate-200 font-semibold truncate">
                            📦 {{ $s->cargo_description ?? 'General Freight Manifest' }}
                        </div>
                        <div class="text-[11px] text-slate-400 mt-0.5 flex items-center justify-between">
                            <span>Pengirim: <strong class="text-slate-300">{{ $s->customer?->name ?? 'Enterprise Shipper' }}</strong></span>
                            <span>Carrier: <strong class="text-gold-300">{{ $s->carrier?->name }}</strong></span>
                        </div>

                        <!-- Origin -> Destination Route -->
                        <div class="mt-2.5 p-2 rounded-lg bg-navy-900/60 border border-navy-750 flex items-center justify-between text-[11px] font-mono">
                            <div>
                                <span class="text-slate-400 block text-[9px] uppercase tracking-wider">Asal</span>
                                <strong class="text-slate-200">{{ $s->origin?->code }}</strong>
                                <span class="text-[10px] text-slate-400 block truncate max-w-[110px]">{{ $s->origin?->name }}</span>
                            </div>
                            <div class="text-slate-500 text-xs font-bold px-2">➔</div>
                            <div class="text-right">
                                <span class="text-slate-400 block text-[9px] uppercase tracking-wider">Tujuan</span>
                                <strong class="text-slate-200">{{ $s->destination?->code }}</strong>
                                <span class="text-[10px] text-slate-400 block truncate max-w-[110px]">{{ $s->destination?->name }}</span>
                            </div>
                        </div>

                        <!-- Telemetry Info: Last Position & ETA -->
                        <div class="mt-2 pt-2 border-t border-navy-750 flex items-center justify-between text-[11px] font-mono text-slate-400">
                            <div>
                                <span class="text-slate-500 text-[10px]">Pembaruan:</span>
                                <span class="text-slate-300">{{ $s->updated_at->diffForHumans() }}</span>
                            </div>
                            <div>
                                <span class="text-slate-500 text-[10px]">ETA:</span>
                                <span class="text-gold-400 font-bold">{{ $s->estimated_arrival?->format('d M H:i') ?? '-' }}</span>
                            </div>
                        </div>

                        <!-- Card Selection Indicator / Action Button -->
                        <div class="mt-3 flex items-center justify-between">
                            <span class="text-[10px] font-bold uppercase tracking-wider
                                @if($s->telemetry_source === 'ACTUAL_HARDWARE') text-gold-400
                                @elseif($s->telemetry_source === 'SIMULATED') text-slate-300
                                @else text-burgundy-400 @endif">
                                @if($s->telemetry_source === 'ACTUAL_HARDWARE') ● GPS AKTUAL
                                @elseif($s->telemetry_source === 'SIMULATED') ○ MODE DEMO
                                @else × TELEMETRI PASIF @endif
                            </span>

                            <a href="{{ route('tracking.show', $s->id) }}" 
                               class="text-[10px] font-extrabold text-gold-400 hover:text-gold-300 underline"
                               onclick="event.stopPropagation()">
                                Halaman Detail →
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center bg-navy-850 rounded-2xl border border-navy-700/80 text-slate-400 text-xs">
                        Tidak ada pengiriman yang cocok dengan filter pelacakan saat ini.
                    </div>
                @endforelse
            </div>

        </div>

        <!-- Right Column: Interactive Leaflet Radar Map & Active Shipment Timeline (8 Columns) -->
        <div class="lg:col-span-8 space-y-6">

            <!-- Interactive Leaflet Radar Map Viewport -->
            <div class="bg-navy-850 rounded-2xl border border-navy-700/80 shadow-2xl overflow-hidden relative">

                <!-- Map Header & Tactical Toolbar -->
                <div class="p-3.5 bg-navy-900/90 border-b border-navy-700/80 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-gold-400 animate-radar-pulse"></span>
                        <span class="text-xs font-black uppercase tracking-wider text-white font-mono">
                            Radar Pelacakan: 
                            <span class="text-gold-400">{{ $selectedShipment ? $selectedShipment->shipment_number : 'Semua Kargo' }}</span>
                        </span>
                        @if($selectedShipment)
                            <span class="text-[11px] text-slate-400 font-mono hidden sm:inline">
                                ({{ $selectedShipment->origin?->code }} → {{ $selectedShipment->destination?->code }})
                            </span>
                        @endif
                    </div>

                    <!-- Basemap Layer Switcher (5 Working Layers - Bebas Watermark) -->
                    <div class="flex items-center gap-1 bg-navy-950/90 p-1 rounded-xl border border-navy-700/80 text-[10px] font-mono flex-wrap">
                        <button type="button" onclick="switchTrackingBasemap('dark_radar')" id="btn-tbm-dark_radar" class="tbm-btn px-2 py-0.5 rounded-lg font-bold bg-brass-500 text-charcoal-950 transition">
                            🌐 Dark Radar
                        </button>
                        <button type="button" onclick="switchTrackingBasemap('dark_canvas')" id="btn-tbm-dark_canvas" class="tbm-btn px-2 py-0.5 rounded-lg font-bold text-slate-300 hover:text-white transition">
                            🗺️ Dark Canvas
                        </button>
                        <button type="button" onclick="switchTrackingBasemap('osm_std')" id="btn-tbm-osm_std" class="tbm-btn px-2 py-0.5 rounded-lg font-bold text-slate-300 hover:text-white transition">
                            🌍 Standard OSM
                        </button>
                        <button type="button" onclick="switchTrackingBasemap('satellite')" id="btn-tbm-satellite" class="tbm-btn px-2 py-0.5 rounded-lg font-bold text-slate-300 hover:text-white transition">
                            🛰️ Satellite
                        </button>
                        <button type="button" onclick="switchTrackingBasemap('hybrid')" id="btn-tbm-hybrid" class="tbm-btn px-2 py-0.5 rounded-lg font-bold text-slate-300 hover:text-white transition">
                            🛰️ Hybrid Satellite
                        </button>
                        <button type="button" onclick="switchTrackingBasemap('terrain')" id="btn-tbm-terrain" class="tbm-btn px-2 py-0.5 rounded-lg font-bold text-slate-300 hover:text-white transition">
                            🏔️ Terrain
                        </button>
                    </div>

                    <!-- Map Actions: Recenter, Auto-follow, Fullscreen -->
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <button id="btn-recenter" class="px-2.5 py-1 rounded-lg bg-navy-800 hover:bg-navy-750 border border-navy-700 text-[11px] font-bold text-slate-300 hover:text-white transition flex items-center gap-1" title="Pusatkan peta ke rute kargo terpilih">
                            🎯 <span>{{ __('app.recenter_map') }}</span>
                        </button>
                        <button id="btn-auto-follow" class="px-2.5 py-1 rounded-lg bg-navy-800 hover:bg-navy-750 border border-navy-700 text-[11px] font-bold text-brass-300 transition flex items-center gap-1" title="Otomatis mengikuti posisi kendaraan">
                            📡 <span>{{ __('app.auto_follow') }}</span>
                        </button>
                        <button id="btn-fullscreen" class="px-2.5 py-1 rounded-lg bg-navy-800 hover:bg-navy-750 border border-navy-700 text-[11px] font-bold text-slate-300 hover:text-white transition" title="Layar penuh">
                            ⛶
                        </button>
                    </div>
                </div>

                <!-- Leaflet Map Container -->
                <div id="tracking-radar-map" class="w-full h-[380px] sm:h-[520px] bg-navy-950 relative"></div>

                <!-- Live Map Telemetry Overlay Card (Floating over bottom-left of map) -->
                @if($selectedShipment)
                    <div class="absolute bottom-3 left-3 right-3 sm:right-auto sm:left-4 sm:bottom-4 z-[400] sm:max-w-sm bg-navy-850/95 backdrop-blur-md p-3 sm:p-3.5 rounded-xl border border-gold-500/40 shadow-2xl text-xs space-y-2 pointer-events-auto">
                        <div class="flex items-center justify-between gap-2 border-b border-navy-750 pb-2">
                            <div>
                                <span class="text-[10px] font-mono text-slate-400 uppercase tracking-wider block">Armada Kargo</span>
                                <strong class="text-white font-mono text-xs">{{ $selectedShipment->vehicle_identifier ?? $selectedShipment->shipment_number }}</strong>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-black font-mono uppercase bg-navy-800 text-gold-300 border border-gold-500/30">
                                {{ $selectedShipment->transport_mode }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-[11px] font-mono">
                            <div>
                                <span class="text-slate-400 block text-[9px]">Kecepatan:</span>
                                <strong class="text-slate-200">{{ $selectedShipment->current_speed ? $selectedShipment->current_speed . ' km/h' : 'Navigasi Aktif' }}</strong>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[9px]">Status Delay:</span>
                                <strong class="{{ $selectedShipment->delay_status === 'ON_TIME' ? 'text-gold-400' : 'text-amber-400' }}">
                                    {{ __("app.delay_status_{$selectedShipment->delay_status}") }}
                                </strong>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[9px]">Koordinat:</span>
                                <span class="text-slate-300 text-[10px]">
                                    {{ round((float)$selectedShipment->current_lat, 4) }}, {{ round((float)$selectedShipment->current_lng, 4) }}
                                </span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[9px]">Estimasi Tiba:</span>
                                <strong class="text-gold-400">{{ $selectedShipment->estimated_arrival?->format('d M Y H:i') ?? '-' }}</strong>
                            </div>
                        </div>

                        @if($weatherData)
                            <div class="pt-2 border-t border-navy-750 flex items-center justify-between text-[10px] text-slate-400">
                                <span>Cuaca Sekitar: <strong class="text-gold-300">{{ $weatherData['temperature'] ?? '28' }}°C, {{ $weatherData['windspeed'] ?? '15' }} km/h</strong></span>
                                <span class="text-slate-500">Open-Meteo</span>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Active Selected Shipment: Detailed Journey Timeline (Wajib PPT 5 Stages) -->
            @if($selectedShipment)
                <div class="bg-navy-850 p-5 rounded-2xl border border-navy-700/80 shadow-xl space-y-5">
                    
                    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 border-b border-navy-750 pb-4">
                        <div>
                            <h3 class="text-xs font-mono font-extrabold uppercase tracking-widest text-slate-300 flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-gold-400"></span>
                                {{ __('app.route_timeline') }}
                            </h3>
                            <p class="text-xs text-slate-400 mt-0.5">
                                Riwayat tahapan status dan jejak posko pelacakan resmi untuk resi 
                                <strong class="text-white font-mono">{{ $selectedShipment->shipment_number }}</strong>.
                            </p>
                        </div>
                        <a href="{{ route('shipments.show', $selectedShipment->id) }}" 
                           class="px-3 py-1.5 rounded-xl bg-navy-800 hover:bg-navy-750 border border-navy-700 text-gold-400 text-xs font-bold transition flex items-center gap-1.5">
                            <span>Buka Console Detail</span> ↗
                        </a>
                    </div>

                    <!-- 5-Stage Lifecycle Pipeline Visualization -->
                    @php
                        $pipeline = ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'];
                        $currentIndex = array_search($selectedShipment->status, $pipeline);
                    @endphp
                    <div>
                        <div class="grid grid-cols-5 gap-2 relative">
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
                                        @if($isCurrent) text-gold-300 
                                        @elseif($isDone) text-slate-200 
                                        @else text-slate-500 @endif">
                                        {{ __("app.status_{$st}") }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Chronological Milestones & Tracking Events Table -->
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-navy-900/60 text-slate-400 uppercase text-[10px] font-mono tracking-wider">
                                <tr>
                                    <th class="py-2.5 px-3">Waktu Kejadian</th>
                                    <th class="py-2.5 px-3">Jenis Tahapan</th>
                                    <th class="py-2.5 px-3">Lokasi / Posko</th>
                                    <th class="py-2.5 px-3">Koordinat</th>
                                    <th class="py-2.5 px-3">Keterangan & Catatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-navy-750 font-mono">
                                @forelse($selectedShipment->trackingEvents as $ev)
                                    <tr class="hover:bg-navy-800/40">
                                        <td class="py-3 px-3 text-slate-200 whitespace-nowrap">
                                            {{ $ev->event_time ? $ev->event_time->format('d M Y H:i') : '-' }}
                                        </td>
                                        <td class="py-3 px-3">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase
                                                @if($ev->event_type === 'DELIVERED') bg-gold-500/15 text-gold-300 border border-gold-500/30
                                                @elseif($ev->event_type === 'DEPARTED' || $ev->event_type === 'IN_TRANSIT') bg-blue-500/15 text-blue-300 border border-blue-500/30
                                                @elseif($ev->event_type === 'EXCEPTION') bg-burgundy-950 text-burgundy-400 border border-burgundy-800
                                                @else bg-navy-800 text-slate-300 border border-navy-700 @endif">
                                                {{ $ev->event_type }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-3 text-slate-200 font-sans font-medium">
                                            {{ $ev->location_name ?? '-' }}
                                        </td>
                                        <td class="py-3 px-3 text-slate-400 text-[11px]">
                                            @if($ev->latitude && $ev->longitude)
                                                {{ round((float)$ev->latitude, 3) }}, {{ round((float)$ev->longitude, 3) }}
                                            @else
                                                <span class="text-slate-600">-</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-3 text-slate-300 font-sans">
                                            {{ $ev->notes ?? '-' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-6 text-center text-slate-400 font-sans">
                                            Belum ada posko checkpoint yang dicatat untuk pengiriman ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                </div>
            @endif

        </div>

    </div>

</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectedRouteData = @json($selectedRouteData);
    const allMapShipments = @json($allMapShipments);
    const selectedShipmentId = {{ $selectedShipment ? $selectedShipment->id : 'null' }};

    // 1. Initialize Map with Full Interaction (Drag, Pan, Scroll Wheel Zoom)
    let defaultCenter = [16.0, 60.0];
    let defaultZoom = 3;

    if (selectedRouteData && selectedRouteData.points && selectedRouteData.points.length > 0) {
        const curPoint = selectedRouteData.points.find(p => p.type === 'CURRENT') || selectedRouteData.points[0];
        defaultCenter = [curPoint.lat, curPoint.lng];
        defaultZoom = 4;
    }

    const map = L.map('tracking-radar-map', {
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
        keyboard: true,
        worldCopyJump: true,
        attributionControl: true
    });

    // Create Dedicated Panes to Guarantee Route Lines and Markers NEVER Disappear
    map.createPane('routesPane');
    map.getPane('routesPane').style.zIndex = 450;
    map.createPane('markersPane');
    map.getPane('markersPane').style.zIndex = 500;

    // 2. Define 5 Reliable Tile Layers (Bebas Watermark & Latin/English Labels)
    const trackingBasemaps = {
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

    let activeTrackingLayer = trackingBasemaps['dark_radar'].addTo(map);

    window.switchTrackingBasemap = function(key) {
        if (!trackingBasemaps[key]) return;
        if (activeTrackingLayer) {
            map.removeLayer(activeTrackingLayer);
        }
        activeTrackingLayer = trackingBasemaps[key].addTo(map);

        document.querySelectorAll('.tbm-btn').forEach(btn => {
            btn.classList.remove('bg-brass-500', 'text-charcoal-950');
            btn.classList.add('text-slate-300');
        });
        const activeBtn = document.getElementById(`btn-tbm-${key}`);
        if (activeBtn) {
            activeBtn.classList.remove('text-slate-300');
            activeBtn.classList.add('bg-brass-500', 'text-charcoal-950');
        }
    };

    // Feature Groups for Map Objects
    const routeLayerGroup = L.featureGroup().addTo(map);
    const markerLayerGroup = L.featureGroup().addTo(map);

    // Custom Icon Generators (European Luxury Corporate styling)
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
                className: 'custom-origin-pin',
                html: `<div style="background:#131F33; border:2px solid #3B82F6; border-radius:50%; width:32px; height:32px; display:flex; align-items:center; justify-content:center; box-shadow:0 0 14px rgba(59,130,246,0.5); font-size:15px; color:#3B82F6;">⚓</div>`,
                iconSize: [32, 32],
                iconAnchor: [16, 16]
            });
        }

        if (type === 'DESTINATION') {
            return L.divIcon({
                className: 'custom-destination-pin',
                html: `<div style="background:#131F33; border:2px solid #D2B477; border-radius:50%; width:32px; height:32px; display:flex; align-items:center; justify-content:center; box-shadow:0 0 14px rgba(210,180,119,0.5); font-size:15px; color:#D2B477;">🏁</div>`,
                iconSize: [32, 32],
                iconAnchor: [16, 16]
            });
        }

        // Current Vessel / Vehicle Icon with Pulse Ring
        return L.divIcon({
            className: 'custom-vessel-marker',
            html: `
                <div style="position:relative; width:38px; height:38px;">
                    <div class="radar-pulse-ring" style="position:absolute; inset:0; border-radius:50%; border:2px solid ${borderColor}; opacity:0.85;"></div>
                    <div style="position:absolute; inset:2px; background:#131F33; border:2px solid ${borderColor}; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:18px; box-shadow:0 0 16px ${borderColor};">
                        ${symbol}
                    </div>
                </div>
            `,
            iconSize: [38, 38],
            iconAnchor: [19, 19]
        });
    }

    // Safe antimeridian polyline helper placed in routesPane
    function drawSafePolyline(latlngs, options) {
        let segments = [];
        let currentSegment = [];

        for (let i = 0; i < latlngs.length; i++) {
            if (currentSegment.length > 0) {
                const prevLng = currentSegment[currentSegment.length - 1][1];
                const currLng = latlngs[i][1];

                // If longitude jumps > 180 degrees, split segment to prevent world wrapping
                if (Math.abs(currLng - prevLng) > 180) {
                    segments.push(currentSegment);
                    currentSegment = [];
                }
            }
            currentSegment.push(latlngs[i]);
        }
        if (currentSegment.length > 0) {
            segments.push(currentSegment);
        }

        segments.forEach(seg => {
            if (seg.length > 1) {
                L.polyline(seg, Object.assign({ pane: 'routesPane' }, options)).addTo(routeLayerGroup);
            }
        });
    }

    // 3. Render Selected Shipment's Full Route & Waypoints
    if (selectedRouteData && selectedRouteData.points && selectedRouteData.points.length > 0) {
        const pts = selectedRouteData.points;

        // Use high-fidelity realistic route_coordinates (nautical channels / flight arcs / highways)
        const polylineCoords = (selectedRouteData.route_coordinates && selectedRouteData.route_coordinates.length >= 2)
            ? selectedRouteData.route_coordinates
            : pts.map(p => [p.lat, p.lng]);

        // European Luxury Transport Mode Palette
        let routeColor = '#3B82F6'; // SEA (Royal Sapphire Blue)
        let dashArray = null;

        if (selectedRouteData.mode === 'AIR') {
            routeColor = '#D2B477'; // AIR (Champagne Gold dashed)
            dashArray = '8, 6';
        } else if (selectedRouteData.mode === 'LAND') {
            routeColor = '#702D40'; // LAND (Burgundy solid line)
        }

        // Draw the complete voyage polyline in routesPane
        drawSafePolyline(polylineCoords, {
            color: routeColor,
            weight: 3.5,
            opacity: 0.95,
            dashArray: dashArray,
            smoothFactor: 1
        });

        // Add Markers for Origin, Waypoints, Current Position, Destination
        pts.forEach(p => {
            let marker = L.marker([p.lat, p.lng], {
                icon: createSemanticIcon(p.type, selectedRouteData.mode),
                pane: 'markersPane'
            }).addTo(markerLayerGroup);

            let teleBadge = '';
            if (p.type === 'CURRENT') {
                if (selectedRouteData.is_gps_actual) {
                    teleBadge = `<div style="font-size:10px; font-weight:bold; color:#D2B477; margin-top:4px; background:rgba(210,180,119,0.15); border:1px solid rgba(210,180,119,0.4); padding:2px 6px; border-radius:4px;">● GPS AKTUAL (${selectedRouteData.gps_device_name || 'Hardware Terhubung'})</div>`;
                } else if (selectedRouteData.gps_source_status === 'SIGNAL_LOST') {
                    teleBadge = `<div style="font-size:10px; font-weight:bold; color:#C35977; margin-top:4px; background:rgba(112,45,64,0.3); border:1px solid rgba(112,45,64,0.6); padding:2px 6px; border-radius:4px;">× SINYAL TERPUTUS / PERANGKAT BELUM TERHUBUNG</div>`;
                } else {
                    teleBadge = `<div style="font-size:10px; font-weight:bold; color:#BAC2CF; margin-top:4px; background:rgba(72,86,110,0.25); border:1px solid rgba(72,86,110,0.5); padding:2px 6px; border-radius:4px;">○ ESTIMASI RUTE (SIMULASI TERHITUNG)</div>`;
                }
            }

            let popupContent = `
                <div style="font-family:'Inter',sans-serif; min-width:220px; padding:4px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #285645; padding-bottom:4px; margin-bottom:6px;">
                        <span style="font-size:10px; font-weight:800; color:#d4af37; text-transform:uppercase;">${p.type}</span>
                        <span style="font-size:10px; color:#c5a059; font-family:monospace;">${p.time || ''}</span>
                    </div>
                    <div style="font-size:12px; font-weight:700; color:#ffffff; margin-bottom:4px;">${p.title}</div>
                    <div style="font-size:11px; color:#cbd5e1; font-family:monospace;">Lat: ${p.lat.toFixed(4)}, Lng: ${p.lng.toFixed(4)}</div>
                    ${p.speed ? `<div style="font-size:11px; color:#d4af37; margin-top:2px;">Kecepatan: <strong>${p.speed} km/h</strong></div>` : ''}
                    ${teleBadge}
                </div>
            `;
            marker.bindPopup(popupContent);

            if (p.type === 'CURRENT') {
                marker.openPopup();
            }
        });

        // Fit Bounds to the full route
        const allBounds = polylineCoords.concat(pts.map(p => [p.lat, p.lng]));
        if (allBounds.length > 1) {
            map.fitBounds(allBounds, { padding: [50, 50], maxZoom: 8 });
        }
    } else {
        // Fallback: render markers for all shipments
        allMapShipments.forEach(s => {
            if (s.current_lat && s.current_lng) {
                let marker = L.marker([s.current_lat, s.current_lng], {
                    icon: createSemanticIcon('CURRENT', s.transport_mode),
                    pane: 'markersPane'
                }).addTo(markerLayerGroup);

                marker.bindPopup(`
                    <div style="font-family:'Inter',sans-serif; min-width:200px;">
                        <div style="font-size:12px; font-weight:800; color:#d4af37; font-family:monospace;">${s.shipment_number}</div>
                        <div style="font-size:11px; color:#ffffff; margin:3px 0;">${s.cargo_description}</div>
                        <div style="font-size:10px; color:#94a3b8;">${s.origin_name} → ${s.destination_name}</div>
                        <div style="margin-top:6px;">
                            <a href="?selected_id=${s.id}" style="font-size:11px; font-weight:bold; color:#d4af37; text-decoration:underline;">
                                Lacak Rute Ini ➔
                            </a>
                        </div>
                    </div>
                `);
            }
        });
    }

    // 4. Map Control Button Handlers
    document.getElementById('btn-recenter').addEventListener('click', function () {
        if (selectedRouteData && selectedRouteData.points && selectedRouteData.points.length > 0) {
            const latlngs = selectedRouteData.points.map(p => [p.lat, p.lng]);
            map.fitBounds(latlngs, { padding: [50, 50], maxZoom: 8 });
        } else {
            map.setView([16.0, 60.0], 3);
        }
    });

    let autoFollowActive = false;
    document.getElementById('btn-auto-follow').addEventListener('click', function () {
        autoFollowActive = !autoFollowActive;
        this.classList.toggle('bg-brass-500', autoFollowActive);
        this.classList.toggle('text-charcoal-950', autoFollowActive);

        if (autoFollowActive && selectedRouteData && selectedRouteData.points) {
            const cur = selectedRouteData.points.find(p => p.type === 'CURRENT');
            if (cur) {
                map.flyTo([cur.lat, cur.lng], 7, { animate: true, duration: 1.5 });
            }
        }
    });

    document.getElementById('btn-fullscreen').addEventListener('click', function () {
        const container = document.getElementById('tracking-radar-map');
        if (!document.fullscreenElement) {
            container.requestFullscreen().catch(err => alert(`Error: ${err.message}`));
        } else {
            document.exitFullscreen();
        }
    });

    // Invalidate size on load to guarantee smooth rendering
    setTimeout(() => { map.invalidateSize(); }, 250);
});
</script>
@endpush
