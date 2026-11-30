@extends('layouts.app')

@section('title', __('app.nav_locations'))

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="bg-navy-850 p-4 rounded-2xl border border-navy-700/80 shadow-xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-lg font-black text-white font-mono uppercase tracking-wider flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-radar-cyan"></span>
                {{ __('app.nav_locations') }}
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">Daftar simpul geografis pelabuhan peti kemas, bandara kargo internasional, dan terminal darat antar-moda.</p>
        </div>

        @auth
            @if(Auth::user()->isAdmin())
                <button onclick="document.getElementById('modal-location-add').classList.remove('hidden')" 
                        class="px-4 py-2 rounded-xl bg-gradient-to-r from-gold-600 via-gold-500 to-gold-600 hover:brightness-110 text-navy-950 font-extrabold text-xs transition shadow-lg shadow-gold-500/20 border border-gold-400/50 flex items-center gap-1.5 shrink-0">
                    + Tambah Lokasi
                </button>
            @endif
        @endauth
    </div>

    <!-- Filter & Search Toolbar -->
    <form action="{{ route('locations.index') }}" method="GET" class="bg-navy-850 p-4 rounded-2xl border border-navy-700/80 shadow-xl grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div>
            <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Cari Lokasi / Pelabuhan</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Ketik nama, kota, negara, atau kode..." 
                   class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-1.5 text-xs text-white outline-none">
        </div>

        <div>
            <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Tipe Fasilitas</label>
            <select name="type" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-1.5 text-xs text-white">
                <option value="ALL">{{ __('app.all') }}</option>
                <option value="PORT" {{ request('type') === 'PORT' ? 'selected' : '' }}>Pelabuhan Laut (Port)</option>
                <option value="AIRPORT" {{ request('type') === 'AIRPORT' ? 'selected' : '' }}>Bandara Kargo (Airport)</option>
                <option value="LAND_HUB" {{ request('type') === 'LAND_HUB' ? 'selected' : '' }}>Terminal Darat / Dry Port (Land Hub)</option>
            </select>
        </div>

        <div class="flex items-end gap-2">
            <button type="submit" class="flex-1 py-1.5 rounded-xl bg-navy-750 hover:bg-navy-700 text-xs font-bold text-slate-200 transition">
                {{ __('app.filter') }}
            </button>
            <a href="{{ route('locations.index') }}" class="px-3 py-1.5 rounded-xl bg-navy-800 text-xs text-slate-400 hover:text-white transition">
                {{ __('app.reset') }}
            </a>
        </div>
    </form>

    <!-- Interactive Locations Global Map -->
    <div class="bg-navy-850 border border-navy-700/80 rounded-2xl shadow-xl overflow-hidden relative">
        <div class="p-3.5 border-b border-navy-750 flex flex-col md:flex-row items-start md:items-center justify-between gap-3 bg-navy-900/90">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-radar-cyan animate-pulse"></span>
                <span class="text-xs font-bold uppercase tracking-wider text-white font-mono">
                    {{ __('app.locations_map_title', ['count' => count($mapLocations ?? $locations)]) }}
                </span>
            </div>

            <!-- Tactical Map Controls: 5 Basemaps, Recenter, Fullscreen -->
            <div class="flex items-center gap-1.5 flex-wrap">
                <div class="flex items-center gap-1 bg-navy-950/90 p-1 rounded-xl border border-navy-700/80 text-[10px] font-mono flex-wrap">
                    <button type="button" onclick="switchLocBasemap('dark_radar')" id="btn-loc-dark_radar" class="loc-bm-btn px-2 py-0.5 rounded-lg font-bold bg-brass-500 text-charcoal-950 transition">
                        🌐 Dark Radar
                    </button>
                    <button type="button" onclick="switchLocBasemap('osm_std')" id="btn-loc-osm_std" class="loc-bm-btn px-2 py-0.5 rounded-lg font-bold text-slate-300 hover:text-white transition">
                        🌍 OSM Standard
                    </button>
                    <button type="button" onclick="switchLocBasemap('satellite')" id="btn-loc-satellite" class="loc-bm-btn px-2 py-0.5 rounded-lg font-bold text-slate-300 hover:text-white transition">
                        🛰️ Satellite
                    </button>
                    <button type="button" onclick="switchLocBasemap('hybrid')" id="btn-loc-hybrid" class="loc-bm-btn px-2 py-0.5 rounded-lg font-bold text-slate-300 hover:text-white transition">
                        🛰️ Hybrid Satellite
                    </button>
                    <button type="button" onclick="switchLocBasemap('terrain')" id="btn-loc-terrain" class="loc-bm-btn px-2 py-0.5 rounded-lg font-bold text-slate-300 hover:text-white transition">
                        🏔️ Terrain
                    </button>
                </div>

                <button type="button" id="btn-loc-recenter" class="px-2.5 py-1 rounded-lg bg-navy-800 hover:bg-navy-750 border border-navy-700 text-[11px] font-bold text-slate-300 hover:text-white transition flex items-center gap-1">
                    <span>🎯</span> <span>{{ __('app.recenter_map') }}</span>
                </button>
                <button type="button" id="btn-loc-fullscreen" class="px-2.5 py-1 rounded-lg bg-navy-800 hover:bg-navy-750 border border-navy-700 text-[11px] font-bold text-slate-300 hover:text-white transition flex items-center gap-1">
                    <span>⛶</span> <span>{{ __('app.fullscreen') }}</span>
                </button>
            </div>
        </div>

        <div id="locations-map" class="h-[380px] sm:h-[500px] w-full bg-navy-950 relative"></div>
    </div>

    <!-- Locations Table -->
    <div class="bg-navy-850 border border-navy-700/80 rounded-2xl shadow-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-navy-900/80 border-b border-navy-700/80 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">
                        <th class="py-3 px-4">Kode</th>
                        <th class="py-3 px-4">Nama Fasilitas & Wilayah</th>
                        <th class="py-3 px-4">Tipe Simpul</th>
                        <th class="py-3 px-4">Status Operasional</th>
                        <th class="py-3 px-4">Kapasitas Throughput</th>
                        <th class="py-3 px-4">Koordinat Geografis</th>
                        <th class="py-3 px-4 text-right">Pengiriman Terkait</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-navy-750 font-medium">
                    @forelse($locations as $loc)
                        <tr class="hover:bg-navy-800/40 transition">
                            <td class="py-3.5 px-4 font-mono font-bold text-radar-cyan">
                                {{ $loc->code }}
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-white">{{ $loc->name }}</div>
                                <div class="text-[11px] text-slate-400">{{ $loc->city }}, <span class="text-slate-200">{{ $loc->country_name }}</span> ({{ $loc->country_code }})</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold font-mono uppercase
                                    @if($loc->type === 'PORT') bg-orange-950 text-orange-400 border border-orange-800
                                    @elseif($loc->type === 'AIRPORT') bg-sky-950 text-sky-400 border border-sky-800
                                    @else bg-amber-950 text-amber-400 border border-amber-800 @endif">
                                    {{ $loc->type }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold font-mono
                                    @if($loc->operational_status === 'ACTIVE') bg-navy-800 text-gold-300 border border-gold-500/40
                                    @elseif($loc->operational_status === 'CONGESTED') bg-amber-950 text-amber-400 border border-amber-800/50 animate-pulse
                                    @else bg-burgundy-950 text-burgundy-400 border border-burgundy-800/50 @endif">
                                    {{ $loc->operational_status }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-[11px] text-slate-300">
                                {{ $loc->capacity_level ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4 font-mono text-[11px] text-slate-400">
                                {{ round($loc->latitude, 4) }}, {{ round($loc->longitude, 4) }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-mono text-[11px]">
                                <span class="text-radar-cyan font-bold">{{ $loc->origin_shipments_count + $loc->destination_shipments_count }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-10 text-slate-400">
                                Tidak ada lokasi atau fasilitas yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-navy-700/80 bg-navy-900/40">
            {{ $locations->links() }}
        </div>
    </div>

    <!-- Modal Add Location (Admin only - Slide 5 Wajib PPT) -->
    @auth
    @if(Auth::user()->isAdmin())
    <div id="modal-location-add" class="hidden fixed inset-0 bg-navy-950/80 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-navy-850 border border-navy-700 rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
            <h3 class="text-sm font-bold uppercase text-white font-mono flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-gold-400"></span>
                Tambah Simpul Lokasi / Pelabuhan (Admin)
            </h3>
            <form action="{{ route('locations.store') }}" method="POST" class="space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-400 mb-1">Kode Lokasi (UN/LOCODE) *</label>
                        <input type="text" name="code" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white font-mono uppercase" placeholder="Contoh: DEHAM, IDJKT">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-400 mb-1">Tipe Fasilitas *</label>
                        <select name="type" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white">
                            <option value="PORT">Pelabuhan Laut (PORT)</option>
                            <option value="AIRPORT">Bandara Kargo (AIRPORT)</option>
                            <option value="LAND_HUB">Terminal Darat (LAND_HUB)</option>
                            <option value="WAREHOUSE">Pusat Distribusi (WAREHOUSE)</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-400 mb-1">Nama Fasilitas / Hub *</label>
                    <input type="text" name="name" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white" placeholder="Contoh: Port of Hamburg Terminal">
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-400 mb-1">Kota *</label>
                        <input type="text" name="city" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white" placeholder="Hamburg">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-400 mb-1">Negara *</label>
                        <input type="text" name="country_name" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white" placeholder="Germany">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-400 mb-1">Kode Negara *</label>
                        <input type="text" name="country_code" required maxlength="5" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white uppercase font-mono" placeholder="DE">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-400 mb-1">Latitude (-90 s/d 90) *</label>
                        <input type="number" step="any" name="latitude" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white font-mono" placeholder="53.5353">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-400 mb-1">Longitude (-180 s/d 180) *</label>
                        <input type="number" step="any" name="longitude" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white font-mono" placeholder="9.9872">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-400 mb-1">Status Operasional *</label>
                        <select name="operational_status" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white">
                            <option value="ACTIVE">ACTIVE (Normal)</option>
                            <option value="CONGESTED">CONGESTED (Padat)</option>
                            <option value="RESTRICTED">RESTRICTED (Terbatas)</option>
                            <option value="MAINTENANCE">MAINTENANCE (Pemeliharaan)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-400 mb-1">Tingkat Kapasitas</label>
                        <input type="text" name="capacity_level" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white" placeholder="Contoh: High (88%)">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-400 mb-1">Deskripsi Tambahan</label>
                    <textarea name="description" rows="2" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white" placeholder="Catatan fasilitas dermaga, kedalaman draft, terminal container, dll."></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="document.getElementById('modal-location-add').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-navy-800 text-xs font-bold text-slate-300">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-gradient-to-r from-gold-600 via-gold-500 to-gold-600 hover:brightness-110 text-navy-950 text-xs font-extrabold shadow-md border border-gold-400/50">Simpan Lokasi</button>
                </div>
            </form>
        </div>
    </div>
    @endif
    @endauth

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const locations = @json($mapLocations ?? $locations->items());
        const isIndonesian = @json(app()->getLocale() === 'id');

        const locMap = L.map('locations-map', {
            center: [20.0, 40.0],
            zoom: 2,
            minZoom: 2,
            maxZoom: 18,
            zoomControl: true,
            scrollWheelZoom: true,
            dragging: true,
            touchZoom: true,
            doubleClickZoom: true,
            boxZoom: true,
            worldCopyJump: true,
        });

        // Dedicated custom panes to keep markers on top
        locMap.createPane('routesPane');
        locMap.getPane('routesPane').style.zIndex = 450;
        locMap.createPane('markersPane');
        locMap.getPane('markersPane').style.zIndex = 500;

        // 5 Operational Basemaps
        const locBasemaps = {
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

        let activeLocBasemap = locBasemaps['dark_radar'].addTo(locMap);

        window.switchLocBasemap = function(key) {
            if (!locBasemaps[key]) return;
            if (activeLocBasemap) {
                locMap.removeLayer(activeLocBasemap);
            }
            activeLocBasemap = locBasemaps[key].addTo(locMap);

            document.querySelectorAll('.loc-bm-btn').forEach(btn => {
                btn.classList.remove('bg-brass-500', 'text-charcoal-950');
                btn.classList.add('text-slate-300');
            });
            const activeBtn = document.getElementById(`btn-loc-${key}`);
            if (activeBtn) {
                activeBtn.classList.remove('text-slate-300');
                activeBtn.classList.add('bg-brass-500', 'text-charcoal-950');
            }
        };

        const markers = L.markerClusterGroup({
            maxClusterRadius: 40,
            spiderfyOnMaxZoom: true,
            showCoverageOnHover: false,
            zoomToBoundsOnClick: true,
        });

        const latlngBounds = [];

        locations.forEach(loc => {
            let color = '#f97316';
            let iconText = '⚓';
            let badgeBg = 'bg-orange-500/20 text-orange-400 border border-orange-500/40';

            if (loc.type === 'AIRPORT') {
                color = '#0284c7';
                iconText = '✈';
                badgeBg = 'bg-sky-500/20 text-sky-400 border border-sky-500/40';
            } else if (loc.type === 'LAND_HUB' || loc.type === 'WAREHOUSE') {
                color = '#f59e0b';
                iconText = '🚛';
                badgeBg = 'bg-amber-500/20 text-amber-400 border border-amber-500/40';
            }

            const htmlIcon = L.divIcon({
                className: 'custom-hub-icon',
                html: `
                    <div style="background-color: ${color}; width: 24px; height: 24px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 12px; border: 2px solid #071510; box-shadow: 0 0 12px ${color};">
                        ${iconText}
                    </div>
                `,
                iconSize: [24, 24],
                iconAnchor: [12, 12],
            });

            if (loc.latitude && loc.longitude) {
                latlngBounds.push([loc.latitude, loc.longitude]);
                const m = L.marker([loc.latitude, loc.longitude], { 
                    icon: htmlIcon,
                    pane: 'markersPane'
                });

                const statusLabel = loc.operational_status === 'ACTIVE' 
                    ? (isIndonesian ? 'Beroperasi Penuh' : 'Fully Operational')
                    : (loc.operational_status === 'CONGESTED' 
                        ? (isIndonesian ? 'Padat / Antrean' : 'Congested') 
                        : loc.operational_status);

                m.bindPopup(`
                    <div class="text-xs space-y-2 p-1 min-w-[220px] font-sans">
                        <div class="flex items-center justify-between gap-2 border-b border-navy-700 pb-1.5">
                            <span class="font-extrabold text-brass-400 font-mono text-xs">${loc.code}</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold ${badgeBg}">${loc.type}</span>
                        </div>
                        <div>
                            <div class="font-bold text-white text-sm">${loc.name}</div>
                            <div class="text-slate-300 text-xs mt-0.5">${loc.city ? loc.city + ', ' : ''}<span class="font-semibold text-slate-100">${loc.country_name}</span></div>
                        </div>
                        <div class="bg-navy-900/90 p-2.5 rounded-xl space-y-1 text-[11px] font-mono text-slate-300 border border-navy-700/60">
                            <div class="flex justify-between">
                                <span class="text-slate-400">${isIndonesian ? 'Status:' : 'Status:'}</span>
                                <span class="font-bold ${loc.operational_status === 'ACTIVE' ? 'text-gold-400' : 'text-slate-400'}">${statusLabel}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-400">${isIndonesian ? 'Kapasitas:' : 'Throughput:'}</span>
                                <span class="text-white font-bold">${loc.capacity_level || '-'}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-400">${isIndonesian ? 'Koordinat:' : 'Coordinates:'}</span>
                                <span class="text-slate-300">${Number(loc.latitude).toFixed(4)}, ${Number(loc.longitude).toFixed(4)}</span>
                            </div>
                        </div>
                    </div>
                `);
                markers.addLayer(m);
            }
        });

        locMap.addLayer(markers);

        // Recenter Button
        const recenterBtn = document.getElementById('btn-loc-recenter');
        if (recenterBtn) {
            recenterBtn.addEventListener('click', () => {
                if (latlngBounds.length > 0) {
                    locMap.fitBounds(latlngBounds, { padding: [50, 50], maxZoom: 6 });
                } else {
                    locMap.setView([20.0, 40.0], 2);
                }
            });
        }

        // Fullscreen Button
        const fullscreenBtn = document.getElementById('btn-loc-fullscreen');
        if (fullscreenBtn) {
            fullscreenBtn.addEventListener('click', () => {
                const mapEl = document.getElementById('locations-map');
                if (!document.fullscreenElement) {
                    mapEl.requestFullscreen().catch(err => alert(`Fullscreen error: ${err.message}`));
                } else {
                    document.exitFullscreen();
                }
            });
        }

        setTimeout(() => locMap.invalidateSize(), 250);
    });
</script>
@endpush
