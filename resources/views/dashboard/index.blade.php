@extends('layouts.app')

@section('title', __('app.control_tower_title'))

@push('styles')
<style>
    /* Cyber Dark Radar Filter for Esri Dark Gray */
    .dark-radar-tiles .leaflet-tile {
        filter: brightness(1.05) contrast(1.15) !important;
    }
    .osm-dark-tiles .leaflet-tile {
        filter: brightness(0.7) invert(1) contrast(3) hue-rotate(185deg) saturate(0.35) !important;
    }
    .esri-dark-tiles .leaflet-tile {
        filter: brightness(0.9) contrast(1.1) !important;
    }
    /* Pulse animations */
    @keyframes radar-ring {
        0% { transform: scale(0.6); opacity: 1; }
        100% { transform: scale(2.4); opacity: 0; }
    }
    .radar-ping-ring {
        animation: radar-ring 2s cubic-bezier(0, 0, 0.2, 1) infinite;
    }
    /* Custom scrollbar for search dropdown */
    #search-results-dropdown::-webkit-scrollbar {
        width: 5px;
    }
    #search-results-dropdown::-webkit-scrollbar-thumb {
        background: #1c3257;
        border-radius: 4px;
    }
</style>
@endpush

@section('content')
<div class="space-y-6">

    <!-- Top Radar Control Bar & Mode Toggles -->
    <div class="bg-navy-850 border border-navy-700/80 rounded-2xl p-4 shadow-xl flex flex-col lg:flex-row items-center justify-between gap-4">
        
        <!-- Radar Title & Subtitle -->
        <div class="w-full lg:w-auto">
            <div class="flex items-center gap-2.5">
                <div class="w-3.5 h-3.5 rounded-full bg-radar-cyan shadow-lg shadow-radar-cyan/60 animate-pulse"></div>
                <h1 class="text-base sm:text-lg font-black tracking-wider text-white uppercase font-mono">{{ __('app.control_tower_title') }}</h1>
            </div>
            <p class="text-[11px] font-mono tracking-widest text-slate-400 mt-0.5">{{ __('app.control_tower_sub') }}</p>
        </div>

        <!-- Three Transport Modes Filter Buttons (SEA | AIR | LAND | ALL) -->
        <div class="flex items-center flex-wrap gap-2 w-full lg:w-auto justify-start sm:justify-center">
            <button type="button" onclick="filterTransportMode('ALL')" id="btn-mode-ALL"
                    class="mode-btn px-3.5 py-1.5 rounded-xl text-xs font-bold font-mono transition-all border {{ $mode === 'ALL' ? 'bg-navy-750 text-gold-300 border-gold-500/50 shadow-md shadow-black/40' : 'bg-navy-800 text-slate-300 border-navy-700 hover:border-slate-500' }}">
                🌐 {{ __('app.filter_all_modes') }}
            </button>
            <button type="button" onclick="filterTransportMode('SEA')" id="btn-mode-SEA"
                    class="mode-btn px-3.5 py-1.5 rounded-xl text-xs font-bold font-mono transition-all border {{ $mode === 'SEA' ? 'bg-blue-600/30 text-blue-300 border-blue-500 shadow-md' : 'bg-navy-800 text-blue-400 border-navy-700 hover:border-blue-400/50' }}">
                🚢 {{ __('app.filter_sea') }}
            </button>
            <button type="button" onclick="filterTransportMode('AIR')" id="btn-mode-AIR"
                    class="mode-btn px-3.5 py-1.5 rounded-xl text-xs font-bold font-mono transition-all border {{ $mode === 'AIR' ? 'bg-gold-500/30 text-gold-300 border-gold-500 shadow-md' : 'bg-navy-800 text-gold-400 border-navy-700 hover:border-gold-400/50' }}">
                ✈️ {{ __('app.filter_air') }}
            </button>
            <button type="button" onclick="filterTransportMode('LAND')" id="btn-mode-LAND"
                    class="mode-btn px-3.5 py-1.5 rounded-xl text-xs font-bold font-mono transition-all border {{ $mode === 'LAND' ? 'bg-burgundy-700/40 text-burgundy-300 border-burgundy-500 shadow-md' : 'bg-navy-800 text-burgundy-400 border-navy-700 hover:border-burgundy-400/50' }}">
                🚛 {{ __('app.filter_land') }}
            </button>
        </div>

        <!-- Intelligent Unified Global Search Bar (Countries, Ports, Cities, Shipments) -->
        <div class="relative w-full lg:w-80">
            <div class="relative flex items-center">
                <span class="absolute left-3 text-slate-400 pointer-events-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </span>
                <input type="text" id="map-search-input" 
                       placeholder="Cari negara, pelabuhan, kargo, resi (cth: Indonesia, Iran, Rotterdam)..."
                       autocomplete="off"
                       class="w-full bg-navy-900 border border-navy-700 focus:border-radar-cyan focus:ring-1 focus:ring-radar-cyan rounded-xl pl-9 pr-9 py-2 text-xs text-slate-100 placeholder-slate-400 font-sans outline-none transition shadow-inner">
                
                <!-- Clear Button -->
                <button type="button" id="btn-clear-search" onclick="clearGlobalSearch()" 
                        class="hidden absolute right-2.5 p-1 rounded-md text-slate-400 hover:text-white hover:bg-navy-800">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>

                <!-- Search Loading Spinner -->
                <div id="search-spinner" class="hidden absolute right-3 pointer-events-none">
                    <svg class="animate-spin h-3.5 w-3.5 text-radar-cyan" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                </div>
            </div>

            <!-- Autocomplete Live Dropdown Results -->
            <div id="search-results-dropdown" 
                 class="hidden absolute left-0 right-0 top-full mt-2 bg-navy-900/98 border border-navy-700 rounded-xl shadow-2xl z-50 max-h-80 overflow-y-auto divide-y divide-navy-750 backdrop-blur-xl">
            </div>
        </div>

    </div>

    <!-- Main Radar Grid: Map (Left 72%) & Activity Panel (Right 28%) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- World Radar Map Container (Span 8 or 9) -->
        <div id="dashboard-map-container" class="lg:col-span-8 xl:col-span-9 bg-navy-850 border border-navy-700/80 rounded-2xl overflow-hidden shadow-2xl relative flex flex-col min-h-[640px] lg:min-h-[720px]">
            
            <!-- Map Top Overlay: Controls, Basemap Switcher & Reset -->
            <div class="absolute top-3 left-3 right-3 z-10 flex flex-wrap items-center justify-between gap-2 pointer-events-none">
                
                <!-- Quick Mode Badge & Live Real-Time Feed Status -->
                <div class="pointer-events-auto flex items-center gap-2 flex-wrap">
                    <div class="bg-navy-900/95 backdrop-blur-md border border-navy-700 px-3 py-1.5 rounded-xl shadow-lg flex items-center gap-2">
                        <span id="active-mode-indicator" class="text-xs font-mono font-bold text-gold-400">
                            MODE: SEMUA JALUR (SEA • AIR • LAND)
                        </span>
                    </div>

                    <!-- Live Real-Time Feed Connection Badge -->
                    <div class="bg-navy-900/95 backdrop-blur-md border border-navy-700 px-3 py-1.5 rounded-xl shadow-lg flex items-center gap-2 text-xs font-mono">
                        <span id="live-feed-dot" class="w-2.5 h-2.5 rounded-full bg-gold-400 animate-pulse"></span>
                        <span id="live-connection-badge" class="font-bold text-gold-300">● STATUS KONEKSI: AKTIF (REAL-TIME 5S)</span>
                        <span id="live-timestamp-badge" class="text-[10px] text-slate-400 hidden xl:inline">Pembaruan: {{ now()->format('H:i:s') }} WIB</span>
                    </div>
                </div>

                <!-- Basemap Layer Switcher & Camera Reset (100% Free / No API Key) -->
                <div class="pointer-events-auto flex items-center gap-1.5 bg-navy-900/95 backdrop-blur-md border border-navy-700 p-1 rounded-xl shadow-lg text-[11px] font-mono flex-wrap">
                    <span class="text-slate-400 px-2 font-bold hidden sm:inline">{{ __('app.coordinates') ? 'LAYER:' : 'LAYER:' }}</span>
                    <button type="button" onclick="switchBasemap('dark_osm')" id="btn-bm-dark_osm"
                            class="bm-btn px-2.5 py-1 rounded-lg font-bold bg-radar-cyan text-navy-950 transition">
                        🌐 {{ __('app.basemap_dark_radar') }}
                    </button>
                    <button type="button" onclick="switchBasemap('esri_canvas')" id="btn-bm-esri_canvas"
                            class="bm-btn px-2.5 py-1 rounded-lg font-bold text-slate-300 hover:text-white transition">
                        🗺️ {{ __('app.basemap_dark_canvas') }}
                    </button>
                    <button type="button" onclick="switchBasemap('osm_std')" id="btn-bm-osm_std"
                            class="bm-btn px-2.5 py-1 rounded-lg font-bold text-slate-300 hover:text-white transition">
                        🌍 {{ __('app.basemap_osm_std') }}
                    </button>
                    <button type="button" onclick="switchBasemap('satellite')" id="btn-bm-satellite"
                            class="bm-btn px-2.5 py-1 rounded-lg font-bold text-slate-300 hover:text-white transition">
                        🛰️ {{ __('app.basemap_satellite') }}
                    </button>
                    <button type="button" onclick="switchBasemap('hybrid')" id="btn-bm-hybrid"
                            class="bm-btn px-2.5 py-1 rounded-lg font-bold text-slate-300 hover:text-white transition">
                        🛰️ {{ __('app.basemap_hybrid') }}
                    </button>
                    <button type="button" onclick="switchBasemap('terrain')" id="btn-bm-terrain"
                            class="bm-btn px-2.5 py-1 rounded-lg font-bold text-slate-300 hover:text-white transition">
                        🏔️ {{ __('app.basemap_terrain') }}
                    </button>
                    <button onclick="resetMapCamera()" title="Reset Global View"
                            class="ml-1 p-1.5 rounded-lg bg-navy-800 hover:bg-navy-700 text-slate-200 transition">
                        <svg class="w-3.5 h-3.5 text-radar-cyan" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"></path>
                        </svg>
                    </button>
                    <button onclick="toggleMapFullscreen()" title="Layar Penuh (Fullscreen)"
                            class="p-1.5 rounded-lg bg-navy-800 hover:bg-navy-700 text-slate-200 transition">
                        <svg class="w-3.5 h-3.5 text-radar-cyan" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 3H5a2 2 0 00-2 2v3m18 0V5a2 2 0 00-2-2h-3m0 18h3a2 2 0 002-2v-3M3 16v3a2 2 0 002 2h3"></path>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Leaflet Interactive Map Canvas -->
            <div id="radar-map" class="w-full flex-1 h-full min-h-[420px] sm:min-h-[540px] lg:min-h-[720px] z-0"></div>

            <!-- Map Bottom Overlay: Legend Bar & Attribution -->
            <div class="bg-navy-900/98 border-t border-navy-700/80 px-4 py-2.5 text-xs flex flex-wrap items-center justify-between gap-4 z-10">
                <div class="flex items-center gap-4 flex-wrap text-[11px] font-medium text-slate-300">
                    <span class="font-bold text-slate-400 uppercase tracking-wider">{{ __('app.map_legend_title') }}:</span>
                    
                    <span class="flex items-center gap-1.5">
                        <span class="w-3.5 h-3.5 rounded-full bg-orange-500 shadow-sm shadow-orange-500/50 flex items-center justify-center text-[9px] text-white">⚓</span>
                        <span>{{ __('app.legend_port') }}</span>
                    </span>

                    <span class="flex items-center gap-1.5">
                        <span class="w-3.5 h-3.5 rounded-full bg-sky-500 shadow-sm shadow-sky-500/50 flex items-center justify-center text-[9px] text-white">✈</span>
                        <span>{{ __('app.legend_airport') }}</span>
                    </span>

                    <span class="flex items-center gap-1.5">
                        <span class="w-3.5 h-3.5 rounded-full bg-amber-500 shadow-sm shadow-amber-500/50 flex items-center justify-center text-[9px] text-white">🚛</span>
                        <span>{{ __('app.legend_land_hub') }}</span>
                    </span>

                    <span class="flex items-center gap-1.5">
                        <span class="w-4 h-1 bg-blue-500 shadow-sm shadow-blue-500/50 inline-block rounded"></span>
                        <span class="text-blue-300 font-semibold">Jalur Laut (Sapphire Navy)</span>
                    </span>

                    <span class="flex items-center gap-1.5">
                        <span class="w-4 h-1 border-b-2 border-dashed border-gold-400 inline-block"></span>
                        <span class="text-gold-300 font-semibold">Jalur Udara (Champagne Gold)</span>
                    </span>

                    <span class="flex items-center gap-1.5">
                        <span class="w-4 h-1 bg-burgundy-500 shadow-sm shadow-burgundy-500/50 inline-block rounded"></span>
                        <span class="text-burgundy-300 font-semibold">Jalur Darat (Burgundy)</span>
                    </span>

                    <span class="flex items-center gap-1.5">
                        <span class="relative flex h-2.5 w-2.5">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-gold-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-gold-500"></span>
                        </span>
                        <span>{{ __('app.legend_current_vessel') }}</span>
                    </span>
                </div>

                <div class="text-[10px] text-slate-400 font-mono flex items-center gap-2">
                    <span>Base: <b id="lbl-active-provider" class="text-slate-200">OpenStreetMap</b></span>
                    <span>•</span>
                    <span>100% Free / No API Key Required</span>
                </div>
            </div>
        </div>

        <!-- Right Side Panel: Activity Feed & Early Warning (matches reference screenshot) -->
        <div class="lg:col-span-4 xl:col-span-3 space-y-6 flex flex-col justify-between">
            
            <!-- 1. Arrival Reports / Vessel Activity Feed -->
            <div class="bg-navy-850 border border-navy-700/80 rounded-2xl p-4 shadow-xl flex-1 flex flex-col">
                <div class="flex items-center justify-between pb-3 border-b border-navy-700">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-gold-400 animate-pulse"></span>
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-200 font-mono">{{ __('app.arrival_reports') }}</h3>
                    </div>
                    <!-- 6 Jam & 24 Jam Time Filter Pills (Persyaratan H UAS) -->
                    <div class="flex items-center bg-navy-900 rounded-lg p-0.5 border border-navy-750 text-[10px] font-mono">
                        <a href="{{ request()->fullUrlWithQuery(['time_filter' => 'all']) }}" 
                           class="px-2 py-0.5 rounded transition {{ ($timeFilter ?? 'all') === 'all' ? 'bg-gold-500 text-navy-950 font-bold shadow' : 'text-slate-400 hover:text-white' }}">
                            Semua
                        </a>
                        <a href="{{ request()->fullUrlWithQuery(['time_filter' => '6h']) }}" 
                           class="px-2 py-0.5 rounded transition {{ ($timeFilter ?? '') === '6h' ? 'bg-gold-500 text-navy-950 font-bold shadow' : 'text-slate-400 hover:text-white' }}">
                            6 Jam
                        </a>
                        <a href="{{ request()->fullUrlWithQuery(['time_filter' => '24h']) }}" 
                           class="px-2 py-0.5 rounded transition {{ ($timeFilter ?? '') === '24h' ? 'bg-gold-500 text-navy-950 font-bold shadow' : 'text-slate-400 hover:text-white' }}">
                            24 Jam
                        </a>
                    </div>
                </div>

                <div class="mt-3 space-y-3 overflow-y-auto max-h-[340px] pr-1 divide-y divide-navy-750">
                    @forelse($arrivalReports as $report)
                        <div class="pt-3 first:pt-0 group">
                            <div class="flex items-center justify-between text-[11px] mb-1">
                                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold font-mono uppercase
                                    @if($report->status === 'DELIVERED') bg-gold-500/20 text-gold-300 border border-gold-500/40
                                    @elseif($report->is_exception) bg-burgundy-950 text-burgundy-400 border border-burgundy-800/60
                                    @else bg-navy-800 text-slate-300 border border-navy-700 @endif">
                                    {{ $report->status }}
                                </span>
                                <span class="text-[10px] text-slate-400 font-mono">{{ $report->event_time->format('d M H:i') }}</span>
                            </div>
                            
                            <a href="{{ route('shipments.show', $report->shipment_id) }}" class="block">
                                <p class="text-xs font-semibold text-slate-200 group-hover:text-gold-300 transition-colors leading-snug">
                                    {{ $report->description }}
                                </p>
                                <div class="flex items-center gap-2 mt-1 text-[10px] text-slate-400 font-mono">
                                    <span>{{ $report->shipment->shipment_number }}</span>
                                    <span>•</span>
                                    <span>{{ $report->shipment->vehicle_identifier }}</span>
                                </div>
                            </a>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 text-center py-6">Belum ada laporan aktivitas terbaru.</p>
                    @endforelse
                </div>
            </div>

            <!-- 2. Automated Early Warning System / Weather Monitoring (matches reference screenshot) -->
            <div class="bg-navy-850 border border-navy-700/80 rounded-2xl p-4 shadow-xl">
                <div class="flex items-center justify-between pb-3 border-b border-navy-700">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-radar-orange animate-ping"></span>
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-radar-orange font-mono">{{ __('app.early_warning_system') }}</h3>
                    </div>
                    <span class="text-[10px] font-mono text-slate-400">{{ date('d M Y') }}</span>
                </div>

                <div class="mt-3 space-y-2.5">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-radar-cyan" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 00-9.78 2.096A4.001 4.001 0 003 15z"></path>
                        </svg>
                        <span>{{ __('app.weather_monitoring') }}</span>
                    </div>

                    @foreach($weatherAlerts as $w)
                        <div class="p-2.5 rounded-xl bg-navy-900 border border-navy-750 text-xs space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-200 text-[11px]">{{ $w['zone'] }}</span>
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold uppercase
                                    @if($w['status'] === 'ACTIVE') bg-red-950 text-red-400 border border-red-800
                                    @else bg-amber-950 text-amber-400 border border-amber-800 @endif">
                                    {{ $w['level'] }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-300 font-mono">{{ $w['details'] }}</p>
                            <p class="text-[10px] text-slate-400 italic">{{ $w['impact'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>
    </div>

    <!-- Statistical Metric Cards (6 KPI Grid) -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        
        <!-- Total Shipments -->
        <div class="p-4 rounded-2xl bg-navy-850 border border-navy-700/80 shadow-lg hover:border-slate-500 transition-all">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400 block">{{ __('app.total_shipments') }}</span>
            <div class="text-2xl lg:text-3xl font-black text-white font-mono mt-1">{{ $metrics['total_shipments'] }}</div>
            <div class="text-[10px] text-slate-400 mt-1 flex items-center gap-1">
                <span class="text-radar-cyan font-bold">100%</span> tercatat di sistem
            </div>
        </div>

        <!-- In Transit -->
        <div class="p-4 rounded-2xl bg-navy-850 border border-navy-700/80 shadow-lg hover:border-cyan-500/50 transition-all">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-cyan-400 block">{{ __('app.in_transit') }}</span>
            <div class="text-2xl lg:text-3xl font-black text-cyan-300 font-mono mt-1">{{ $metrics['in_transit'] }}</div>
            <div class="text-[10px] text-slate-400 mt-1">
                Aktif di rute pelayaran
            </div>
        </div>

        <!-- Delivered -->
        <div class="p-4 rounded-2xl bg-navy-850 border border-navy-700/80 shadow-lg hover:border-gold-500/50 transition-all">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-gold-400 block">{{ __('app.delivered') }}</span>
            <div class="text-2xl lg:text-3xl font-black text-gold-300 font-mono mt-1">{{ $metrics['delivered'] }}</div>
            <div class="text-[10px] text-slate-400 mt-1">
                Tiba dengan aman di tujuan
            </div>
        </div>

        <!-- Delayed -->
        <div class="p-4 rounded-2xl bg-navy-850 border border-navy-700/80 shadow-lg hover:border-burgundy-500/50 transition-all">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-burgundy-400 block">{{ __('app.delayed') }}</span>
            <div class="text-2xl lg:text-3xl font-black text-burgundy-300 font-mono mt-1">{{ $metrics['delayed'] }}</div>
            <div class="text-[10px] text-burgundy-400/80 mt-1 font-mono">
                Rate: {{ $metrics['delay_rate_percent'] }}%
            </div>
        </div>

        <!-- Open Exceptions -->
        <div class="p-4 rounded-2xl bg-navy-850 border border-navy-700/80 shadow-lg hover:border-burgundy-500/50 transition-all">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-burgundy-400 block">{{ __('app.open_exceptions') }}</span>
            <div class="text-2xl lg:text-3xl font-black text-burgundy-300 font-mono mt-1">{{ $metrics['open_exceptions'] }}</div>
            <div class="text-[10px] text-slate-400 mt-1">
                Membutuhkan investigasi
            </div>
        </div>

        <!-- On-Time Performance Rate -->
        <div class="p-4 rounded-2xl bg-navy-850 border border-navy-700/80 shadow-lg hover:border-blue-500/50 transition-all">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-blue-400 block">{{ __('app.on_time_rate') }}</span>
            <div class="text-2xl lg:text-3xl font-black text-blue-300 font-mono mt-1">{{ $metrics['on_time_rate_percent'] }}%</div>
            <div class="text-[10px] text-gold-400 mt-1">
                Standar SLA internasional
            </div>
        </div>

    </div>

    <!-- Global Fleet & GPS Telemetry Segregation Bar -->
    <div class="bg-navy-850 border border-navy-700/80 rounded-2xl p-3.5 shadow-xl flex flex-wrap items-center justify-between gap-4 text-xs font-mono">
        <div class="flex items-center gap-3 flex-wrap">
            <span class="text-slate-400 font-bold uppercase tracking-wider text-[11px] flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-gold-400 animate-ping"></span>
                <span>ARMADA AKTIF:</span>
            </span>
            <span class="px-2.5 py-1 rounded-lg bg-navy-900 border border-navy-700 text-blue-300 flex items-center gap-1.5 font-bold">
                <span>🚢</span> <span>Kapal Laut:</span> <b class="text-white text-sm" id="stat-ships">{{ $activeShipsCount }}</b>
            </span>
            <span class="px-2.5 py-1 rounded-lg bg-navy-900 border border-navy-700 text-gold-300 flex items-center gap-1.5 font-bold">
                <span>✈️</span> <span>Pesawat Udara:</span> <b class="text-white text-sm" id="stat-planes">{{ $activePlanesCount }}</b>
            </span>
            <span class="px-2.5 py-1 rounded-lg bg-navy-900 border border-navy-700 text-burgundy-300 flex items-center gap-1.5 font-bold">
                <span>🚛</span> <span>Truk Darat:</span> <b class="text-white text-sm" id="stat-trucks">{{ $activeTrucksCount }}</b>
            </span>
            <span class="px-2.5 py-1 rounded-lg bg-navy-900 border border-navy-700 text-slate-300 flex items-center gap-1.5 font-bold">
                <span>⚓</span> <span>Pelabuhan Dipantau:</span> <b class="text-white text-sm">{{ $monitoredPortsCount }}</b>
            </span>
        </div>

        <!-- Honest GPS Telemetry Data Segregation -->
        <div class="flex items-center gap-2 flex-wrap text-[11px]">
            <span class="text-slate-400 font-semibold uppercase text-[10px]">INTEGRITAS TELEMETRI:</span>
            <span class="px-2 py-0.5 rounded font-bold bg-navy-800 text-gold-300 border border-gold-500/50 flex items-center gap-1" title="Data posisi real-time dari driver Geolocation, AIS transponder, atau ADS-B">
                <span class="w-1.5 h-1.5 rounded-full bg-gold-400"></span>
                <span>GPS AKTUAL: <span id="stat-gps-actual">{{ $gpsActualCount }}</span></span>
            </span>
            <span class="px-2 py-0.5 rounded font-bold bg-navy-800 text-slate-300 border border-navy-700 flex items-center gap-1" title="Data koridor navigasi simulasi sesuai skenario pengujian UAS">
                <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                <span>MODE DEMO: <span id="stat-gps-demo">{{ $demoModeCount }}</span></span>
            </span>
            <span class="px-2 py-0.5 rounded font-bold bg-burgundy-950 text-burgundy-400 border border-burgundy-800/80 flex items-center gap-1" title="Perangkat tidak mengirimkan sinyal > 60 menit">
                <span class="w-1.5 h-1.5 rounded-full bg-burgundy-400"></span>
                <span>SINYAL TERPUTUS: <span id="stat-gps-lost">{{ $signalLostCount }}</span></span>
            </span>
        </div>
    </div>

    <!-- Analytics Grid (4 Executive Charts: Status, Carrier, Volume Over Time, Delay & Exception Analytics) -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        
        <!-- Chart 1: Status Distribution (Doughnut) -->
        <div class="bg-navy-850 border border-navy-700/80 rounded-2xl p-4 shadow-xl flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-200 font-mono">{{ __('app.shipments_by_status') }}</h3>
                <span class="text-[10px] text-lavender-400 font-mono">Status Live</span>
            </div>
            <div class="h-48 relative flex items-center justify-center">
                <canvas id="chart-status"></canvas>
            </div>
        </div>

        <!-- Chart 2: Carrier Distribution (Bar) -->
        <div class="bg-navy-850 border border-navy-700/80 rounded-2xl p-4 shadow-xl flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-200 font-mono">{{ __('app.carrier_performance') }}</h3>
                <span class="text-[10px] text-gold-400 font-mono">By Operator</span>
            </div>
            <div class="h-48 relative flex items-center justify-center">
                <canvas id="chart-carrier"></canvas>
            </div>
        </div>

        <!-- Chart 3: Shipment Volume Over Time (Trend) -->
        <div class="bg-navy-850 border border-navy-700/80 rounded-2xl p-4 shadow-xl flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-200 font-mono">Volume Over Time</h3>
                <span class="text-[10px] text-gold-400 font-mono">Tren Periode</span>
            </div>
            <div class="h-48 relative flex items-center justify-center">
                <canvas id="chart-volume-time"></canvas>
            </div>
        </div>

        <!-- Chart 4: Delay and Exception Analytics -->
        <div class="bg-navy-850 border border-navy-700/80 rounded-2xl p-4 shadow-xl flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-200 font-mono">Delay & Exception Risk</h3>
                <span class="text-[10px] text-gold-400 font-mono">Tingkat Keparahan</span>
            </div>
            <div class="h-48 relative flex items-center justify-center">
                <canvas id="chart-delay-analytics"></canvas>
            </div>
        </div>

    </div>

    <!-- Section 2.F / 3.E: Recent Shipments (Konsinyasi Terbaru di Dashboard) -->
    <div class="bg-navy-850 border border-navy-700/80 rounded-2xl shadow-xl overflow-hidden">
        <div class="p-4 border-b border-navy-750 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <span class="w-2.5 h-2.5 rounded-full bg-gold-400 animate-pulse"></span>
                <div>
                    <h2 class="text-sm font-extrabold uppercase tracking-wider text-white font-mono">Recent Shipments</h2>
                    <p class="text-[11px] text-slate-400">Daftar konsinyasi kargo terbaru yang sedang beroperasi di menara kontrol.</p>
                </div>
            </div>
            <a href="{{ route('shipments.index') }}" 
               class="text-xs font-bold text-gold-400 hover:text-gold-300 flex items-center gap-1 transition">
                <span>Lihat Semua di Direktori</span>
                <span>→</span>
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-navy-900/80 border-b border-navy-700/80 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">
                        <th class="py-3 px-4">Shipment Number</th>
                        <th class="py-3 px-4">Customer</th>
                        <th class="py-3 px-4">Route (Asal → Tujuan)</th>
                        <th class="py-3 px-4">Carrier & Fleet</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4">ETA / Delay</th>
                        <th class="py-3 px-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-navy-750 font-medium">
                    @forelse($recentShipments as $s)
                        <tr class="hover:bg-navy-800/40 transition">
                            <!-- Shipment Number -->
                            <td class="py-3 px-4 font-mono">
                                <a href="{{ route('shipments.show', $s->id) }}" class="font-bold text-gold-400 hover:text-gold-300 hover:underline block">
                                    {{ $s->shipment_number }}
                                </a>
                                <span class="text-[10px] text-slate-400 block">{{ $s->reference_number }}</span>
                            </td>

                            <!-- Customer -->
                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-200">{{ $s->customer?->name }}</div>
                                <div class="text-[10px] text-slate-400 truncate max-w-[140px]">{{ $s->customer?->company_name ?? '-' }}</div>
                            </td>

                            <!-- Route -->
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-1.5">
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold font-mono uppercase
                                        @if($s->transport_mode === 'SEA') bg-blue-950/70 text-blue-300 border border-blue-800/60
                                        @elseif($s->transport_mode === 'AIR') bg-gold-950/70 text-gold-300 border border-gold-800/60
                                        @else bg-burgundy-950/70 text-burgundy-300 border border-burgundy-800/60 @endif">
                                        {{ $s->transport_mode }}
                                    </span>
                                    <span class="font-semibold text-slate-200">{{ $s->origin?->name }} ({{ $s->origin?->country_code }})</span>
                                </div>
                                <div class="text-[11px] text-slate-400 mt-0.5">→ {{ $s->destination?->name }} ({{ $s->destination?->country_code }})</div>
                            </td>

                            <!-- Carrier & Fleet -->
                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-200">{{ $s->carrier?->name }}</div>
                                <div class="text-[10px] text-slate-400 truncate max-w-[130px] font-mono">{{ $s->vehicle_identifier }}</div>
                            </td>

                            <!-- Status -->
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold font-mono uppercase
                                    @if($s->status === 'DELIVERED') bg-gold-500/15 text-gold-300 border border-gold-500/30
                                    @elseif($s->status === 'IN_TRANSIT') bg-blue-500/15 text-blue-300 border border-blue-500/30 animate-pulse
                                    @elseif($s->status === 'PICKED_UP') bg-purple-500/15 text-purple-300 border border-purple-500/30
                                    @elseif($s->status === 'BOOKED') bg-navy-700 text-slate-200 border border-navy-600
                                    @else bg-slate-500/15 text-slate-300 border border-slate-500/30 @endif">
                                    {{ __("app.status_{$s->status}") }}
                                </span>
                            </td>

                            <!-- ETA / Delay -->
                            <td class="py-3 px-4 font-mono text-[11px]">
                                <div class="text-slate-200">{{ $s->estimated_arrival?->format('d M H:i') ?? '-' }}</div>
                                <span class="inline-block mt-0.5 px-1.5 py-0.2 rounded text-[9px] font-bold
                                    @if($s->delay_status === 'ON_TIME') bg-navy-800 text-gold-300 border border-gold-500/40
                                    @elseif($s->delay_status === 'DELAYED') bg-amber-950 text-amber-300 border border-amber-800/50
                                    @else bg-burgundy-950 text-burgundy-400 border border-burgundy-800/50 @endif">
                                    {{ __("app.delay_status_{$s->delay_status}") }}
                                    @if($s->delay_duration_minutes > 0)
                                        (+{{ round($s->delay_duration_minutes / 60, 1) }}h)
                                    @endif
                                </span>
                            </td>

                            <!-- Action -->
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <a href="{{ route('shipments.show', $s->id) }}" 
                                   class="px-3 py-1 rounded-lg bg-navy-750 hover:bg-gold-500 hover:text-navy-950 border border-navy-600 text-[11px] font-bold text-slate-200 transition shadow">
                                    View Details
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-6 text-slate-400 text-xs">Belum ada pengiriman terbaru.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    // Global State
    let map;
    let currentTileLayer;
    let currentTileClass = 'osm-dark-tiles';
    let locationClusterGroup;
    let shipmentRouteLayerGroup;
    let vehicleMarkerLayerGroup;
    let searchHighlightMarker = null;
    let currentModeFilter = '{{ $mode }}';
    let searchDebounceTimer = null;

    // Raw initial server data passed into JS
    const initialShipments = @json($mapShipments);
    const initialLocations = @json($locations);
    const metricsData = @json($metrics);
    const volumeTrendsData = @json($volumeTrends ?? []);
    const delayStatsData = @json($delaySeverityStats ?? []);

    const currentLocale = '{{ app()->getLocale() }}';
    const isIndonesian = currentLocale === 'id';

    // 5 Operational Basemaps (100% Free / Zero API Key Dependency)
    const BASEMAPS = {
        'dark_osm': {
            type: 'composite',
            base: 'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Base/MapServer/tile/{z}/{y}/{x}',
            overlay: 'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Reference/MapServer/tile/{z}/{y}/{x}',
            attr: '&copy; Esri &copy; OpenStreetMap contributors (Control Tower Dark Radar)',
            cssClass: 'dark-radar-tiles',
            label: isIndonesian ? 'Dark Radar (Control Tower)' : 'Dark Radar (Control Tower)',
            options: { maxNativeZoom: 16, maxZoom: 19, crossOrigin: true }
        },
        'esri_canvas': {
            type: 'single',
            url: 'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Base/MapServer/tile/{z}/{y}/{x}',
            attr: '&copy; Esri, DeLorme, TomTom &copy; OpenStreetMap contributors',
            cssClass: 'esri-dark-tiles',
            label: isIndonesian ? 'Esri Dark Canvas (Monokrom)' : 'Esri Dark Canvas (Monochrome)',
            options: { maxNativeZoom: 16, maxZoom: 19, crossOrigin: true }
        },
        'osm_std': {
            type: 'single',
            url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}',
            attr: '&copy; Esri, HERE, Garmin, USGS, OpenStreetMap contributors',
            cssClass: '',
            label: isIndonesian ? 'Navigasi Jalan & Geografis (Google Style)' : 'Street & Geographic Navigation (Google Style)',
            options: { maxNativeZoom: 18, maxZoom: 19, crossOrigin: true }
        },
        'satellite': {
            type: 'single',
            url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
            attr: '&copy; Esri, Maxar, Earthstar Geographics, CNES/Airbus DS',
            cssClass: '',
            label: isIndonesian ? 'Satelit Murni (Esri World Imagery)' : 'Pure Satellite (Esri World Imagery)',
            options: { maxNativeZoom: 18, maxZoom: 18, crossOrigin: true }
        },
        'hybrid': {
            type: 'hybrid',
            base: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
            overlay: 'https://services.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}',
            overlay2: 'https://services.arcgisonline.com/ArcGIS/rest/services/Reference/World_Transportation/MapServer/tile/{z}/{y}/{x}',
            attr: '&copy; Esri Imagery &amp; World Boundaries / Transportation &copy; OpenStreetMap',
            cssClass: '',
            label: isIndonesian ? 'Satelit Hibrida (Batas, Kota & Jalan)' : 'Satellite Hybrid (Borders, Cities & Roads)',
            options: { maxNativeZoom: 18, maxZoom: 18, crossOrigin: true }
        },
        'terrain': {
            type: 'single',
            url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}',
            attr: '&copy; Esri World Topo Map &copy; OpenStreetMap contributors',
            cssClass: '',
            label: isIndonesian ? 'Peta Topografi & Kontur (Terrain)' : 'Topographic & Terrain Map',
            options: { maxNativeZoom: 18, maxZoom: 18, crossOrigin: true }
        }
    };

    document.addEventListener('DOMContentLoaded', () => {
        initRadarMap();
        initCharts();
        initSearchAutocomplete();
        startLiveFeedPolling();
        window.addEventListener('resize', () => { if (map) map.invalidateSize(); });
    });

    /**
     * Initialize Leaflet Dark Map & Basemap without any API keys
     */
    function initRadarMap() {
        map = L.map('radar-map', {
            center: [16.0, 60.0],
            zoom: 3,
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
        });

        // Dedicated panes to ensure vector routes and markers NEVER disappear beneath tiles
        map.createPane('routesPane');
        map.getPane('routesPane').style.zIndex = 450;
        map.createPane('markersPane');
        map.getPane('markersPane').style.zIndex = 500;

        // Set initial basemap (OpenStreetMap Dark Radar)
        switchBasemap('dark_osm');

        // Layers setup
        locationClusterGroup = L.markerClusterGroup({
            maxClusterRadius: 40,
            spiderfyOnMaxZoom: true,
            showCoverageOnHover: false,
            zoomToBoundsOnClick: true,
        });
        map.addLayer(locationClusterGroup);

        shipmentRouteLayerGroup = L.layerGroup().addTo(map);
        vehicleMarkerLayerGroup = L.layerGroup().addTo(map);

        renderLocations(initialLocations);
        renderShipmentRoutes(initialShipments, currentModeFilter);

        setTimeout(() => { map.invalidateSize(); }, 300);
    }

    /**
     * Switch Basemap Tile Provider (NO API KEY REQUIRED)
     */
    function switchBasemap(key) {
        if (!BASEMAPS[key]) return;
        const bm = BASEMAPS[key];

        if (currentTileLayer) {
            map.removeLayer(currentTileLayer);
        }

        const mapContainer = document.getElementById('radar-map');
        mapContainer.classList.remove('osm-dark-tiles', 'esri-dark-tiles', 'dark-radar-tiles');
        if (bm.cssClass) {
            mapContainer.classList.add(bm.cssClass);
        }

        if (bm.type === 'composite') {
            const baseLayer = L.tileLayer(bm.base, { attribution: bm.attr, ...bm.options });
            const overlayLayer = L.tileLayer(bm.overlay, { attribution: '', ...bm.options });
            currentTileLayer = L.layerGroup([baseLayer, overlayLayer]).addTo(map);
        } else if (bm.type === 'hybrid') {
            const baseLayer = L.tileLayer(bm.base, { attribution: bm.attr, ...bm.options });
            const overlayLayer = L.tileLayer(bm.overlay, { attribution: '', ...bm.options });
            const transLayer = L.tileLayer(bm.overlay2, { attribution: '', ...bm.options });
            currentTileLayer = L.layerGroup([baseLayer, overlayLayer, transLayer]).addTo(map);
        } else {
            currentTileLayer = L.tileLayer(bm.url, {
                attribution: bm.attr,
                crossOrigin: true,
                ...bm.options
            }).addTo(map);
        }

        // Update buttons UI
        document.querySelectorAll('.bm-btn').forEach(btn => {
            btn.classList.remove('bg-brass-500', 'text-charcoal-950', 'bg-radar-cyan', 'text-navy-950');
            btn.classList.add('text-slate-300');
        });
        const activeBtn = document.getElementById(`btn-bm-${key}`);
        if (activeBtn) {
            activeBtn.classList.remove('text-slate-300');
            activeBtn.classList.add('bg-brass-500', 'text-charcoal-950');
        }

        const lbl = document.getElementById('lbl-active-provider');
        if (lbl) lbl.innerText = bm.label;
    }

    /**
     * Render global port, airport and hub markers
     */
    function renderLocations(locations) {
        locationClusterGroup.clearLayers();

        locations.forEach(loc => {
            let color = '#f97316'; // Orange for Ports
            let iconText = '⚓';
            let badgeBg = 'bg-orange-500/20 text-orange-400 border border-orange-500/40';

            if (loc.type === 'AIRPORT') {
                color = '#0284c7'; // Sky for Airports
                iconText = '✈';
                badgeBg = 'bg-sky-500/20 text-sky-400 border border-sky-500/40';
            } else if (loc.type === 'LAND_HUB' || loc.type === 'WAREHOUSE') {
                color = '#f59e0b'; // Amber for Land hubs
                iconText = '🚛';
                badgeBg = 'bg-amber-500/20 text-amber-400 border border-amber-500/40';
            }

            const htmlIcon = L.divIcon({
                className: 'custom-hub-icon',
                html: `
                    <div style="background-color: ${color}; width: 22px; height: 22px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 11px; border: 2px solid #070e1b; box-shadow: 0 0 10px ${color};">
                        ${iconText}
                    </div>
                `,
                iconSize: [22, 22],
                iconAnchor: [11, 11],
            });

            const marker = L.marker([loc.latitude, loc.longitude], { icon: htmlIcon });

            const popupHtml = `
                <div class="text-xs space-y-2 p-1 min-w-[210px] font-sans">
                    <div class="flex items-center justify-between gap-2 border-b border-navy-700 pb-1.5">
                        <span class="font-extrabold text-radar-cyan font-mono text-sm">${loc.code}</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold ${badgeBg}">${loc.type}</span>
                    </div>
                    <div>
                        <div class="font-bold text-white text-sm leading-snug">${loc.name}</div>
                        <div class="text-slate-300 text-xs mt-0.5">${loc.city ? loc.city + ', ' : ''}<span class="font-semibold text-slate-100">${loc.country_name}</span></div>
                    </div>
                    <div class="bg-navy-900/90 p-2 rounded-lg space-y-1 text-[11px] font-mono text-slate-300">
                        <div class="flex justify-between">
                            <span class="text-slate-400">Status:</span>
                            <span class="font-bold ${loc.operational_status === 'ACTIVE' ? 'text-gold-400' : 'text-slate-400'}">${loc.operational_status}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">Kapasitas:</span>
                            <span class="text-white font-bold">${loc.capacity_level || '-'}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">Koordinat:</span>
                            <span class="text-slate-400">${loc.latitude.toFixed(2)}, ${loc.longitude.toFixed(2)}</span>
                        </div>
                    </div>
                    <p class="text-[10px] text-slate-400 italic leading-snug">${loc.description || ''}</p>
                </div>
            `;
            marker.bindPopup(popupHtml);
            locationClusterGroup.addLayer(marker);
        });
    }

    // Persistent vehicle marker registry for smooth zero-flicker movement
    let activeVehicleMarkers = {};

    function focusVehicle(lat, lng) {
        if (!map) return;
        map.flyTo([lat, lng], 8, { duration: 1.2 });
    }

    /**
     * Create safe polylines splitting at the 180th meridian (International Date Line)
     * to eliminate radiating lines or world-wrapping artifacts.
     */
    function createSafePolylines(coords, options) {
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
        if (currentSegment.length >= 2) {
            segments.push(currentSegment);
        }

        const group = L.featureGroup();
        segments.forEach(seg => {
            if (seg.length >= 2) {
                group.addLayer(L.polyline(seg, Object.assign({ pane: 'routesPane' }, options)));
            }
        });
        return group;
    }

    /**
     * Render shipment paths and live vehicles on map
     */
    function renderShipmentRoutes(shipments, modeFilter) {
        shipmentRouteLayerGroup.clearLayers();

        const visibleIds = new Set();
        let visibleCount = 0;

        shipments.forEach(s => {
            if (modeFilter !== 'ALL' && s.transport_mode !== modeFilter) {
                return;
            }
            visibleCount++;
            visibleIds.add(s.id);

            // Path styling according to transport mode: European Luxury Palette
            let routeColor = '#3B82F6'; // SEA Royal Sapphire Navy Blue
            let dashArray = null;
            let weight = 3.5;
            let modeBadgeColor = 'text-blue-300 bg-blue-950/80 border-blue-700/60';

            // Distinct SVG Icons for each mode
            let iconSvg = '';
            if (s.transport_mode === 'AIR') {
                routeColor = '#D2B477'; // AIR Champagne Gold dashed
                dashArray = '8, 6';
                weight = 3;
                modeBadgeColor = 'text-gold-300 bg-navy-950/80 border-gold-500/60';
                iconSvg = `<svg style="width: 17px; height: 17px; color: ${routeColor}; transform: rotate(${s.heading_degrees || 0}deg);" fill="currentColor" viewBox="0 0 24 24"><path d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/></svg>`;
            } else if (s.transport_mode === 'LAND') {
                routeColor = '#702D40'; // LAND Burgundy road line
                dashArray = null;
                weight = 4;
                modeBadgeColor = 'text-burgundy-300 bg-burgundy-950/80 border-burgundy-700/60';
                iconSvg = `<svg style="width: 17px; height: 17px; color: ${routeColor};" fill="currentColor" viewBox="0 0 24 24"><path d="M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2c0 1.66 1.34 3 3 3s3-1.34 3-3h6c0 1.66 1.34 3 3 3s3-1.34 3-3h2v-5l-3-4zM6 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm13.5-9l1.96 2.5H17V9.5h2.5zm-1.5 9c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/></svg>`;
            } else {
                // SEA Vessel
                iconSvg = `<svg style="width: 17px; height: 17px; color: ${routeColor}; transform: rotate(${s.heading_degrees || 0}deg);" fill="currentColor" viewBox="0 0 24 24"><path d="M3 17h18l-2 3H5l-2-3zm1-3l1.5-6h13L20 14H4zm7-9h2v2h-2V5zm-4 4h10l-1-4H8l-1 4z"/></svg>`;
            }

            // Draw polyline safely without crossing the international dateline incorrectly
            if (s.route_coordinates && Array.isArray(s.route_coordinates) && s.route_coordinates.length >= 2) {
                const polylineGroup = createSafePolylines(s.route_coordinates, {
                    color: routeColor,
                    weight: weight,
                    opacity: 0.95,
                    dashArray: dashArray,
                    lineJoin: 'round',
                    smoothFactor: 1.0,
                    pane: 'routesPane'
                });

                if (polylineGroup) {
                    polylineGroup.bindTooltip(`
                        <div class="font-mono text-xs">
                            <b class="text-radar-cyan">${s.shipment_number}</b> (${s.transport_mode})<br>
                            ${s.vehicle_identifier}<br>
                            <span class="text-slate-300">${s.origin ? s.origin.name : ''} → ${s.destination ? s.destination.name : ''}</span>
                        </div>
                    `, {
                        sticky: true,
                        className: 'bg-navy-900 text-white font-mono text-xs border border-navy-700 shadow-xl'
                    });

                    shipmentRouteLayerGroup.addLayer(polylineGroup);
                }
            }

            // Render or smoothly update vehicle marker
            if (s.current_latitude && s.current_longitude) {
                const vehicleIcon = L.divIcon({
                    className: 'custom-vehicle-icon',
                    html: `
                        <div class="relative flex items-center justify-center" style="cursor: pointer;">
                            <span class="radar-ping-ring absolute inline-flex h-9 w-9 rounded-full" style="background-color: ${routeColor}44;"></span>
                            <div style="background: linear-gradient(135deg, #070e1b, #0f1c34); border: 2.5px solid ${routeColor}; width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 0 14px ${routeColor}88; z-index: 10;">
                                ${iconSvg}
                            </div>
                        </div>
                    `,
                    iconSize: [32, 32],
                    iconAnchor: [16, 16],
                });

                let gpsBadge = isIndonesian
                    ? '<span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-navy-800 text-slate-300 border border-navy-700">○ MODE DEMO</span>'
                    : '<span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-navy-800 text-slate-300 border border-navy-700">○ DEMO MODE</span>';
                if (s.gps_source_status === 'GPS_ACTUAL') {
                    gpsBadge = isIndonesian
                        ? '<span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-navy-800 text-gold-300 border border-gold-500/60">● GPS AKTUAL</span>'
                        : '<span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-navy-800 text-gold-300 border border-gold-500/60">● ACTUAL GPS</span>';
                } else if (s.gps_source_status === 'SIGNAL_LOST') {
                    gpsBadge = isIndonesian
                        ? '<span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-burgundy-950 text-burgundy-400 border border-burgundy-800">× SINYAL TERPUTUS</span>'
                        : '<span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-burgundy-950 text-burgundy-400 border border-burgundy-800">× SIGNAL LOST</span>';
                }

                let telematicsInfo = '';
                if (s.transport_mode === 'SEA' && s.mmsi_number) {
                    telematicsInfo = `<div>MMSI: <b class="text-white">${s.mmsi_number}</b></div>`;
                } else if (s.transport_mode === 'AIR' && (s.flight_icao24 || s.altitude_feet)) {
                    telematicsInfo = `<div>ICAO: <b class="text-white">${s.flight_icao24 || '-'}</b> (${s.altitude_feet ? s.altitude_feet.toLocaleString() + ' ft' : ''})</div>`;
                } else if (s.gps_device_name) {
                    telematicsInfo = `<div class="col-span-2 text-[9px] text-slate-400">Device: ${s.gps_device_name}</div>`;
                }

                const speedUnit = s.transport_mode === 'LAND' ? 'km/h' : 'kts';
                const speedVal = s.speed_knots_or_kmh ? `${s.speed_knots_or_kmh} ${speedUnit}` : (isIndonesian ? 'Berlayar' : 'Cruising');
                const headingVal = s.heading_degrees ? `${s.heading_degrees}°` : '-';

                const vehiclePopup = `
                    <div class="text-xs space-y-2 p-1 min-w-[270px] font-sans">
                        <div class="flex items-center justify-between gap-2 border-b border-navy-700 pb-1.5">
                            <span class="font-extrabold text-radar-cyan font-mono text-sm">${s.shipment_number}</span>
                            <div class="flex items-center gap-1">
                                ${gpsBadge}
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold border ${modeBadgeColor}">${s.transport_mode}</span>
                            </div>
                        </div>
                        <div>
                            <div class="font-bold text-white text-sm">${s.vehicle_identifier}</div>
                            <div class="text-[11px] text-slate-300 mt-0.5 font-mono">
                                <b>${s.origin ? s.origin.name : 'Origin'}</b> → <b>${s.destination ? s.destination.name : 'Destination'}</b>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5 text-[10px] bg-navy-900 p-2.5 rounded-lg font-mono text-slate-300">
                            <div>${isIndonesian ? 'Status:' : 'Status:'} <b class="text-white">${s.status_label || s.status}</b></div>
                            <div>${isIndonesian ? 'Kecepatan:' : 'Speed:'} <b class="text-radar-cyan">${speedVal}</b></div>
                            <div>${isIndonesian ? 'Arah:' : 'Heading:'} <b class="text-white">${headingVal}</b></div>
                            <div>Carrier: <b class="text-white">${s.carrier ? s.carrier.name : '-'}</b></div>
                            <div class="col-span-2">${isIndonesian ? 'Posisi:' : 'Position:'} <b class="text-slate-300">${s.current_latitude.toFixed(4)}°, ${s.current_longitude.toFixed(4)}°</b></div>
                            ${telematicsInfo}
                            <div class="col-span-2">${isIndonesian ? 'Kargo:' : 'Cargo:'} <b class="text-slate-200">${s.cargo_type || '-'}</b></div>
                        </div>
                        <div class="pt-1 flex items-center justify-between gap-2">
                            <button type="button" onclick="focusVehicle(${s.current_latitude}, ${s.current_longitude})"
                                    class="px-2.5 py-1 rounded-lg bg-navy-800 hover:bg-navy-750 text-slate-300 text-[11px] font-bold transition flex items-center gap-1">
                                🎯 ${isIndonesian ? 'Pusatkan' : 'Focus'}
                            </button>
                            <a href="/shipments/${s.id}" class="px-3 py-1 rounded-lg bg-radar-cyan text-navy-950 font-black text-[11px] hover:bg-cyan-400 transition shadow-md">
                                ${isIndonesian ? 'Rincian Pengiriman →' : 'Track Details →'}
                            </a>
                        </div>
                    </div>
                `;

                if (activeVehicleMarkers[s.id]) {
                    // Update position and content smoothly without destroying marker
                    activeVehicleMarkers[s.id].setLatLng([s.current_latitude, s.current_longitude]);
                    activeVehicleMarkers[s.id].setIcon(vehicleIcon);
                    activeVehicleMarkers[s.id].setPopupContent(vehiclePopup);
                } else {
                    const vehicleMarker = L.marker([s.current_latitude, s.current_longitude], { icon: vehicleIcon, pane: 'markersPane' });
                    vehicleMarker.bindPopup(vehiclePopup);
                    vehicleMarkerLayerGroup.addLayer(vehicleMarker);
                    activeVehicleMarkers[s.id] = vehicleMarker;
                }
            }
        });

        // Clean up markers that are no longer visible in current mode filter
        Object.keys(activeVehicleMarkers).forEach(id => {
            if (!visibleIds.has(Number(id))) {
                vehicleMarkerLayerGroup.removeLayer(activeVehicleMarkers[id]);
                delete activeVehicleMarkers[id];
            }
        });
    }

    /**
     * Filter Mode Handler (SEA | AIR | LAND | ALL)
     */
    function filterTransportMode(mode) {
        currentModeFilter = mode;

        document.querySelectorAll('.mode-btn').forEach(btn => {
            btn.classList.remove('bg-radar-cyan', 'bg-cyan-500', 'bg-sky-400', 'bg-amber-400', 'text-navy-950', 'shadow-md');
            btn.classList.add('bg-navy-800', 'text-slate-300', 'border-navy-700');
        });

        const activeBtn = document.getElementById(`btn-mode-${mode}`);
        if (activeBtn) {
            activeBtn.classList.remove('bg-navy-800', 'text-slate-300', 'text-cyan-400', 'text-sky-400', 'text-amber-400');
            if (mode === 'SEA') activeBtn.classList.add('bg-cyan-500', 'text-navy-950', 'shadow-md');
            else if (mode === 'AIR') activeBtn.classList.add('bg-sky-400', 'text-navy-950', 'shadow-md');
            else if (mode === 'LAND') activeBtn.classList.add('bg-amber-400', 'text-navy-950', 'shadow-md');
            else activeBtn.classList.add('bg-radar-cyan', 'text-navy-950', 'shadow-md');
        }

        const modeLabel = mode === 'ALL' ? 'SEMUA JALUR (SEA • AIR • LAND)' : `${mode} ROUTE EXCLUSIVE`;
        document.getElementById('active-mode-indicator').innerText = `MODE: ${modeLabel}`;

        renderShipmentRoutes(initialShipments, mode);
    }

    /**
     * Unified Global Search with Autocomplete & Geocoding
     */
    function initSearchAutocomplete() {
        const input = document.getElementById('map-search-input');
        const clearBtn = document.getElementById('btn-clear-search');
        const spinner = document.getElementById('search-spinner');
        const dropdown = document.getElementById('search-results-dropdown');

        input.addEventListener('input', () => {
            const query = input.value.trim();
            if (query.length > 0) {
                clearBtn.classList.remove('hidden');
            } else {
                clearBtn.classList.add('hidden');
                dropdown.classList.add('hidden');
                return;
            }

            if (query.length < 2) {
                dropdown.classList.add('hidden');
                return;
            }

            clearTimeout(searchDebounceTimer);
            spinner.classList.remove('hidden');

            searchDebounceTimer = setTimeout(() => {
                fetch(`/dashboard/search?q=${encodeURIComponent(query)}`)
                    .then(res => res.json())
                    .then(data => {
                        spinner.classList.add('hidden');
                        renderSearchResults(data.data, query);
                    })
                    .catch(err => {
                        spinner.classList.add('hidden');
                        console.error('Search error:', err);
                    });
            }, 300);
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', (e) => {
            if (!input.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.classList.add('hidden');
            }
        });

        // Re-open if query exists on focus
        input.addEventListener('focus', () => {
            if (input.value.trim().length >= 2 && dropdown.innerHTML.trim() !== '') {
                dropdown.classList.remove('hidden');
            }
        });

        // Enter key selects first result
        input.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                const firstResult = dropdown.querySelector('.search-item');
                if (firstResult) {
                    firstResult.click();
                }
            }
        });
    }

    /**
     * Render Autocomplete Search Results in Dropdown
     */
    function renderSearchResults(items, query) {
        const dropdown = document.getElementById('search-results-dropdown');
        dropdown.innerHTML = '';

        if (!items || items.length === 0) {
            dropdown.innerHTML = `
                <div class="p-4 text-center text-xs text-slate-400">
                    <p class="font-bold text-slate-300">Tidak ada hasil ditemukan</p>
                    <p class="text-[11px] mt-0.5">Tidak ada negara, pelabuhan, atau nomor pengiriman yang cocok untuk "<span class="text-radar-cyan font-mono">${query}</span>"</p>
                </div>
            `;
            dropdown.classList.remove('hidden');
            return;
        }

        items.forEach(item => {
            let icon = '📍';
            let badgeBg = 'bg-slate-800 text-slate-300';
            if (item.category === 'SHIPMENT') {
                icon = item.badge === 'SEA' ? '🚢' : (item.badge === 'AIR' ? '✈️' : '🚛');
                badgeBg = item.badge === 'SEA' ? 'bg-cyan-950 text-cyan-400 border border-cyan-800' : 
                         (item.badge === 'AIR' ? 'bg-sky-950 text-sky-400 border border-sky-800' : 'bg-amber-950 text-amber-400 border border-amber-800');
            } else if (item.category === 'PORT' || item.category === 'PELABUHAN') {
                icon = '⚓';
                badgeBg = 'bg-orange-950 text-orange-400 border border-orange-800';
            } else if (item.category === 'AIRPORT' || item.category === 'BANDARA') {
                icon = '✈️';
                badgeBg = 'bg-sky-950 text-sky-400 border border-sky-800';
            } else if (item.category === 'COUNTRY' || item.category === 'NEGARA') {
                icon = '🌍';
                badgeBg = 'bg-purple-950 text-purple-300 border border-purple-800';
            } else if (item.category === 'CITY' || item.category === 'KOTA') {
                icon = '🏙️';
                badgeBg = 'bg-blue-950 text-blue-300 border border-blue-800';
            } else if (item.category === 'KOORDINAT') {
                icon = '🎯';
                badgeBg = 'bg-navy-800 text-gold-300 border border-gold-500/50';
            }

            const el = document.createElement('div');
            el.className = 'search-item p-2.5 hover:bg-navy-800 cursor-pointer transition flex items-center justify-between gap-3 text-xs';
            el.innerHTML = `
                <div class="flex items-center gap-2.5 overflow-hidden">
                    <span class="text-base shrink-0">${icon}</span>
                    <div class="overflow-hidden">
                        <div class="font-bold text-slate-100 truncate">${item.title}</div>
                        <div class="text-[11px] text-slate-400 truncate">${item.subtitle || ''}</div>
                    </div>
                </div>
                <div class="text-right shrink-0">
                    <span class="px-1.5 py-0.5 rounded text-[10px] font-mono font-bold ${badgeBg}">${item.badge || item.category}</span>
                </div>
            `;

            el.addEventListener('click', () => {
                selectSearchResult(item);
                dropdown.classList.add('hidden');
            });

            dropdown.appendChild(el);
        });

        dropdown.classList.remove('hidden');
    }

    /**
     * Handle Selection of Search Result
     */
    function selectSearchResult(item) {
        const input = document.getElementById('map-search-input');
        input.value = item.title;

        // Smooth flight animation to location
        map.flyTo([item.latitude, item.longitude], item.zoom || 8, {
            duration: 1.6,
            easeLinearity: 0.25
        });

        // Drop temporary highlighted radar ping marker
        if (searchHighlightMarker) {
            map.removeLayer(searchHighlightMarker);
        }

        const highlightIcon = L.divIcon({
            className: 'search-spotlight-icon',
            html: `
                <div class="relative flex items-center justify-center">
                    <span class="radar-ping-ring absolute inline-flex h-12 w-12 rounded-full bg-radar-cyan"></span>
                    <div style="background-color: #00f2fe; width: 18px; height: 18px; border-radius: 50%; border: 3px solid #070e1b; box-shadow: 0 0 20px #00f2fe;"></div>
                </div>
            `,
            iconSize: [20, 20],
            iconAnchor: [10, 10]
        });

        searchHighlightMarker = L.marker([item.latitude, item.longitude], { icon: highlightIcon }).addTo(map);

        const popupContent = `
            <div class="text-xs space-y-1.5 p-1 font-sans">
                <div class="flex items-center justify-between gap-2 border-b border-navy-700 pb-1">
                    <span class="font-extrabold text-radar-cyan font-mono">${item.badge || item.category}</span>
                    <span class="text-[10px] text-slate-400 font-mono">${item.latitude.toFixed(2)}, ${item.longitude.toFixed(2)}</span>
                </div>
                <div class="font-bold text-white text-sm">${item.title}</div>
                <div class="text-slate-300 text-xs">${item.subtitle || ''}</div>
                <div class="text-[11px] text-slate-400 italic">${item.detail || ''}</div>
                ${item.url ? `<div class="pt-1"><a href="${item.url}" class="px-3 py-1 rounded bg-radar-cyan text-navy-950 font-bold text-[10px] inline-block hover:bg-cyan-400 transition">Buka Halaman Pengiriman →</a></div>` : ''}
            </div>
        `;

        searchHighlightMarker.bindPopup(popupContent).openPopup();
    }

    /**
     * Clear Search Input
     */
    function clearGlobalSearch() {
        const input = document.getElementById('map-search-input');
        input.value = '';
        document.getElementById('btn-clear-search').classList.add('hidden');
        document.getElementById('search-results-dropdown').classList.add('hidden');
        if (searchHighlightMarker) {
            map.removeLayer(searchHighlightMarker);
            searchHighlightMarker = null;
        }
    }

    /**
     * Reset Map Camera to Global View
     */
    function resetMapCamera() {
        map.flyTo([16.0, 60.0], 3, { duration: 1.2 });
    }

    /**
     * Toggle Map Fullscreen
     */
    function toggleMapFullscreen() {
        const el = document.getElementById('dashboard-map-container');
        if (!document.fullscreenElement) {
            if (el.requestFullscreen) el.requestFullscreen();
            else if (el.webkitRequestFullscreen) el.webkitRequestFullscreen();
        } else {
            if (document.exitFullscreen) document.exitFullscreen();
        }
        setTimeout(() => { if (map) map.invalidateSize(); }, 250);
    }

    /**
     * Initialize Chart.js Data Visualizations
     */
    function initCharts() {
        // Chart 1: Status Distribution (Doughnut)
        const canvasStatus = document.getElementById('chart-status');
        if (canvasStatus) {
            const ctxStatus = canvasStatus.getContext('2d');
            new Chart(ctxStatus, {
                type: 'doughnut',
                data: {
                    labels: ['Created', 'Booked', 'Picked Up', 'In Transit', 'Delivered'],
                    datasets: [{
                        data: [
                            metricsData.by_status.CREATED || 0,
                            metricsData.by_status.BOOKED || 0,
                            metricsData.by_status.PICKED_UP || 0,
                            metricsData.by_status.IN_TRANSIT || 0,
                            metricsData.by_status.DELIVERED || 0,
                        ],
                        backgroundColor: ['#48566E', '#17243A', '#702D40', '#3B82F6', '#D2B477'],
                        borderWidth: 1,
                        borderColor: '#0E1726'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: { color: '#BAC2CF', font: { size: 10, family: 'Inter' } }
                        }
                    }
                }
            });
        }

        // Chart 2: Carrier Distribution (Horizontal Bar)
        const canvasCarrier = document.getElementById('chart-carrier');
        if (canvasCarrier) {
            const ctxCarrier = canvasCarrier.getContext('2d');
            const carrierLabels = (metricsData.carriers || []).map(c => c.name.substring(0, 14));
            const carrierCounts = (metricsData.carriers || []).map(c => c.count);

            new Chart(ctxCarrier, {
                type: 'bar',
                data: {
                    labels: carrierLabels.slice(0, 6),
                    datasets: [{
                        label: 'Volume',
                        data: carrierCounts.slice(0, 6),
                        backgroundColor: '#334B73',
                        borderRadius: 6,
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: { ticks: { color: '#BAC2CF', font: { size: 10 }, stepSize: 1 }, grid: { color: '#1D2D47' } },
                        y: { ticks: { color: '#BAC2CF', font: { size: 10 } }, grid: { display: false } }
                    },
                    plugins: { legend: { display: false } }
                }
            });
        }

        // Chart 3: Shipment Volume Over Time (Trend)
        const canvasVol = document.getElementById('chart-volume-time');
        if (canvasVol) {
            const ctxVol = canvasVol.getContext('2d');
            let volLabels = [];
            let volValues = [];

            if (Array.isArray(volumeTrendsData)) {
                volLabels = volumeTrendsData.map(v => v.period || v);
                volValues = volumeTrendsData.map(v => v.count !== undefined ? v.count : 0);
            } else if (typeof volumeTrendsData === 'object' && volumeTrendsData !== null) {
                volLabels = Object.keys(volumeTrendsData);
                volValues = Object.values(volumeTrendsData);
            }

            if (volLabels.length === 0) {
                volLabels = ['Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov'];
                volValues = [12, 18, 25, 30, 42, 50];
            }

            new Chart(ctxVol, {
                type: 'line',
                data: {
                    labels: volLabels,
                    datasets: [{
                        label: 'Shipment Volume',
                        data: volValues,
                        borderColor: '#D2B477',
                        backgroundColor: 'rgba(210, 180, 119, 0.12)',
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.35,
                        pointBackgroundColor: '#DFCA95',
                        pointBorderColor: '#0E1726',
                        pointRadius: 4,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: { ticks: { color: '#BAC2CF', font: { size: 10 } }, grid: { display: false } },
                        y: { ticks: { color: '#BAC2CF', font: { size: 10 }, stepSize: 1 }, grid: { color: '#1D2D47' } }
                    },
                    plugins: { legend: { display: false } }
                }
            });
        }

        // Chart 4: Delay and Exception Risk Severity (Bar)
        const canvasDelay = document.getElementById('chart-delay-analytics');
        if (canvasDelay) {
            const ctxDelay = canvasDelay.getContext('2d');
            new Chart(ctxDelay, {
                type: 'bar',
                data: {
                    labels: ['Tepat Waktu', 'Rendah (0-6h)', 'Sedang (6-24h)', 'Kritis (>24h)'],
                    datasets: [{
                        label: 'Konsinyasi',
                        data: [
                            delayStatsData.ON_TIME || 0,
                            delayStatsData.LOW || 0,
                            delayStatsData.MEDIUM || 0,
                            delayStatsData.HIGH || 0,
                        ],
                        backgroundColor: ['#D2B477', '#3B82F6', '#8B384F', '#702D40'],
                        borderRadius: 6,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: { ticks: { color: '#BAC2CF', font: { size: 9 } }, grid: { display: false } },
                        y: { ticks: { color: '#BAC2CF', font: { size: 10 }, stepSize: 1 }, grid: { color: '#1D2D47' } }
                    },
                    plugins: { legend: { display: false } }
                }
            });
        }
    }

    /**
     * Real-Time Polling Engine: Periodic zero-refresh telematics updates
     */
    let liveFeedTimer = null;

    function startLiveFeedPolling() {
        if (liveFeedTimer) clearInterval(liveFeedTimer);
        liveFeedTimer = setInterval(fetchLiveFeed, 5000);
    }

    async function fetchLiveFeed() {
        try {
            const resp = await fetch(`/dashboard/map-feed?mode=${currentModeFilter}`, {
                headers: { 'Accept': 'application/json' }
            });
            if (!resp.ok) throw new Error('Network error');
            const data = await resp.json();
            if (data.status === 'success' && data.shipments) {
                // Re-render markers with latest positions
                renderShipmentRoutes(data.shipments, currentModeFilter);

                // Update live connection badge
                const liveBadge = document.getElementById('live-connection-badge');
                const liveDot = document.getElementById('live-feed-dot');
                const timeBadge = document.getElementById('live-timestamp-badge');
                if (liveBadge) liveBadge.innerText = '● STATUS KONEKSI: AKTIF (REAL-TIME 5S)';
                if (liveDot) liveDot.className = 'w-2.5 h-2.5 rounded-full bg-gold-400 animate-pulse';
                if (timeBadge && data.formatted_time) timeBadge.innerText = 'Pembaruan: ' + data.formatted_time;

                // Update fleet counters if returned
                if (data.fleet_summary) {
                    const elShips = document.getElementById('stat-ships');
                    const elPlanes = document.getElementById('stat-planes');
                    const elTrucks = document.getElementById('stat-trucks');
                    const elActual = document.getElementById('stat-gps-actual');
                    const elDemo = document.getElementById('stat-gps-demo');
                    const elLost = document.getElementById('stat-gps-lost');
                    if (elShips) elShips.innerText = data.fleet_summary.active_ships;
                    if (elPlanes) elPlanes.innerText = data.fleet_summary.active_planes;
                    if (elTrucks) elTrucks.innerText = data.fleet_summary.active_trucks;
                    if (elActual) elActual.innerText = data.fleet_summary.gps_actual;
                    if (elDemo) elDemo.innerText = data.fleet_summary.demo_mode;
                    if (elLost) elLost.innerText = data.fleet_summary.signal_lost;
                }
            }
        } catch (err) {
            const liveBadge = document.getElementById('live-connection-badge');
            const liveDot = document.getElementById('live-feed-dot');
            if (liveBadge) liveBadge.innerText = '🟡 MENGHUBUNGKAN ULANG (POLLING)...';
            if (liveDot) liveDot.className = 'w-2.5 h-2.5 rounded-full bg-amber-400 animate-ping';
        }
    }
</script>
@endpush
