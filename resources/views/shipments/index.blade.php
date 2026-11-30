@extends('layouts.app')

@section('title', __('app.nav_shipments'))

@section('content')
<div class="space-y-6">

    <!-- Header & Action Bar -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-navy-850 p-4 rounded-2xl border border-navy-700/80 shadow-xl">
        <div>
            <h1 class="text-lg font-black text-white font-mono uppercase tracking-wider flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-radar-cyan"></span>
                {{ __('app.nav_shipments') }}
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">Daftar lengkap konsinyasi kargo laut, udara, dan darat yang terdaftar di menara kontrol.</p>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap">
            <!-- CSV Export Button with current filters -->
            <a href="{{ route('shipments.export', request()->query()) }}" 
               class="px-3.5 py-2 rounded-xl bg-navy-800 hover:bg-navy-750 border border-navy-700 hover:border-gold-400 text-gold-300 font-bold text-xs transition shadow flex items-center gap-1.5"
               title="Ekspor data pengiriman terfilter ke CSV Excel">
                <svg class="w-4 h-4 text-gold-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <span>Export CSV</span>
            </a>

            @auth
                @if(Auth::user()->canManageShipments())
                    <a href="{{ route('shipments.create') }}" 
                       class="px-4 py-2 rounded-xl bg-gradient-to-r from-gold-600 via-gold-500 to-gold-600 hover:brightness-110 text-navy-950 font-extrabold text-xs transition shadow-lg shadow-gold-500/20 border border-gold-400/50 flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        <span>{{ __('app.nav_input_cargo') }}</span>
                    </a>
                @endif
            @endauth
        </div>
    </div>

    <!-- Filter & Search Toolbar (Multi-Facet Enterprise Search) -->
    <form action="{{ route('shipments.index') }}" method="GET" class="bg-navy-850 p-4 rounded-2xl border border-navy-700/80 shadow-xl space-y-3">
        <!-- Row 1: Primary Search & Category Selectors -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <!-- Search Query -->
            <div class="sm:col-span-2">
                <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">{{ __('app.search') }}</label>
                <input type="text" name="search" value="{{ request('search') }}" 
                       placeholder="{{ __('app.search_shipment_placeholder') }}"
                       class="w-full bg-navy-900 border border-navy-700 focus:border-radar-cyan rounded-xl px-3 py-1.5 text-xs text-slate-100 placeholder-slate-500 outline-none">
            </div>

            <!-- Filter Mode -->
            <div>
                <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Moda</label>
                <select name="mode" class="w-full bg-navy-900 border border-navy-700 focus:border-radar-cyan rounded-xl px-3 py-1.5 text-xs text-slate-100 outline-none">
                    <option value="ALL">{{ __('app.all') }}</option>
                    <option value="SEA" {{ request('mode') === 'SEA' ? 'selected' : '' }}>SEA (Laut)</option>
                    <option value="AIR" {{ request('mode') === 'AIR' ? 'selected' : '' }}>AIR (Udara)</option>
                    <option value="LAND" {{ request('mode') === 'LAND' ? 'selected' : '' }}>LAND (Darat)</option>
                </select>
            </div>

            <!-- Filter Status -->
            <div>
                <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Status</label>
                <select name="status" class="w-full bg-navy-900 border border-navy-700 focus:border-radar-cyan rounded-xl px-3 py-1.5 text-xs text-slate-100 outline-none">
                    <option value="ALL">{{ __('app.all') }}</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ __("app.status_{$st}") }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Carrier -->
            <div>
                <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Operator</label>
                <select name="carrier_id" class="w-full bg-navy-900 border border-navy-700 focus:border-radar-cyan rounded-xl px-3 py-1.5 text-xs text-slate-100 outline-none">
                    <option value="ALL">{{ __('app.all') }}</option>
                    @foreach($carriers as $c)
                        <option value="{{ $c->id }}" {{ request('carrier_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Row 2: Origin, Destination, Delay Risk, Dates & Sorting -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 pt-2 border-t border-navy-750">
            <!-- Origin Hub -->
            <div>
                <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Pelabuhan Asal</label>
                <select name="origin_id" class="w-full bg-navy-900 border border-navy-700 focus:border-radar-cyan rounded-xl px-3 py-1.5 text-xs text-slate-100 outline-none">
                    <option value="ALL">{{ __('app.all') }}</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" {{ request('origin_id') == $loc->id ? 'selected' : '' }}>{{ $loc->code }} - {{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Destination Hub -->
            <div>
                <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Pelabuhan Tujuan</label>
                <select name="destination_id" class="w-full bg-navy-900 border border-navy-700 focus:border-radar-cyan rounded-xl px-3 py-1.5 text-xs text-slate-100 outline-none">
                    <option value="ALL">{{ __('app.all') }}</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" {{ request('destination_id') == $loc->id ? 'selected' : '' }}>{{ $loc->code }} - {{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Delay Status -->
            <div>
                <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Status Keterlambatan</label>
                <select name="delay_status" class="w-full bg-navy-900 border border-navy-700 focus:border-radar-cyan rounded-xl px-3 py-1.5 text-xs text-slate-100 outline-none">
                    <option value="ALL">{{ __('app.all') }}</option>
                    <option value="ON_TIME" {{ request('delay_status') === 'ON_TIME' ? 'selected' : '' }}>Tepat Waktu (On Time)</option>
                    <option value="DELAYED" {{ request('delay_status') === 'DELAYED' ? 'selected' : '' }}>Terlambat (Delayed)</option>
                    <option value="CRITICAL" {{ request('delay_status') === 'CRITICAL' ? 'selected' : '' }}>Kritis (Critical > 24h)</option>
                </select>
            </div>

            <!-- Date From -->
            <div>
                <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Dari Tanggal</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}"
                       class="w-full bg-navy-900 border border-navy-700 focus:border-radar-cyan rounded-xl px-3 py-1.5 text-xs text-slate-100 outline-none">
            </div>

            <!-- Date To -->
            <div>
                <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Sampai Tanggal</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}"
                       class="w-full bg-navy-900 border border-navy-700 focus:border-radar-cyan rounded-xl px-3 py-1.5 text-xs text-slate-100 outline-none">
            </div>

            <!-- Buttons -->
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-1.5 rounded-xl bg-navy-750 hover:bg-navy-700 border border-navy-600 text-xs font-bold text-slate-200 transition">
                    {{ __('app.filter') }}
                </button>
                <a href="{{ route('shipments.index') }}" class="px-3 py-1.5 rounded-xl bg-navy-800 hover:bg-navy-750 border border-navy-700 text-xs text-slate-400 hover:text-white transition">
                    {{ __('app.reset') }}
                </a>
            </div>
        </div>
    </form>

    <!-- Shipments Table -->
    <div class="bg-navy-850 border border-navy-700/80 rounded-2xl shadow-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-navy-900/80 border-b border-navy-700/80 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">
                        <th class="py-3 px-4">{{ __('app.shipment_number') }}</th>
                        <th class="py-3 px-4">Moda & Armada</th>
                        <th class="py-3 px-4">Rute (Asal → Tujuan)</th>
                        <th class="py-3 px-4">{{ __('app.customer') }}</th>
                        <th class="py-3 px-4">Jadwal / ETA</th>
                        <th class="py-3 px-4">{{ __('app.status') }}</th>
                        <th class="py-3 px-4">Keterlambatan</th>
                        <th class="py-3 px-4 text-right">{{ __('app.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-navy-750 font-medium">
                    @forelse($shipments as $s)
                        <tr class="hover:bg-navy-800/40 transition">
                            <!-- Number & BOL -->
                            <td class="py-3.5 px-4 font-mono">
                                <a href="{{ route('shipments.show', $s->id) }}" class="font-bold text-radar-cyan hover:underline block">
                                    {{ $s->shipment_number }}
                                </a>
                                <span class="text-[10px] text-slate-400 block">{{ $s->reference_number }}</span>
                            </td>

                            <!-- Transport Mode & Vehicle -->
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-1.5">
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-extrabold font-mono uppercase
                                        @if($s->transport_mode === 'SEA') bg-cyan-950 text-cyan-400 border border-cyan-800
                                        @elseif($s->transport_mode === 'AIR') bg-sky-950 text-sky-400 border border-sky-800
                                        @else bg-amber-950 text-amber-400 border border-amber-800 @endif">
                                        {{ $s->transport_mode }}
                                    </span>
                                    <span class="font-bold text-slate-200">{{ $s->carrier?->name }}</span>
                                </div>
                                <span class="text-[11px] text-slate-400 mt-0.5 block truncate max-w-xs">{{ $s->vehicle_identifier }}</span>
                            </td>

                            <!-- Origin -> Destination -->
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-slate-200">{{ $s->origin?->name }} ({{ $s->origin?->country_code }})</div>
                                <div class="text-[11px] text-slate-400">→ {{ $s->destination?->name }} ({{ $s->destination?->country_code }})</div>
                            </td>

                            <!-- Customer -->
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-200">{{ $s->customer?->name }}</div>
                                <div class="text-[10px] text-slate-400 truncate max-w-[140px]">{{ $s->customer?->company_name }}</div>
                            </td>

                            <!-- ETA -->
                            <td class="py-3.5 px-4 font-mono text-[11px]">
                                <div>ETA: <span class="text-slate-200">{{ $s->estimated_arrival?->format('d M Y H:i') ?? '-' }}</span></div>
                                <div class="text-[10px] text-slate-400">Exp: {{ $s->expected_arrival?->format('d M Y') }}</div>
                            </td>

                            <!-- Status -->
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold font-mono uppercase
                                    @if($s->status === 'DELIVERED') bg-gold-500/15 text-gold-300 border border-gold-500/30
                                    @elseif($s->status === 'IN_TRANSIT') bg-blue-500/15 text-blue-300 border border-blue-500/30 animate-pulse
                                    @elseif($s->status === 'PICKED_UP') bg-purple-500/15 text-purple-300 border border-purple-500/30
                                    @elseif($s->status === 'BOOKED') bg-navy-700 text-slate-200 border border-navy-600
                                    @else bg-slate-500/15 text-slate-300 border border-slate-500/30 @endif">
                                    {{ __("app.status_{$s->status}") }}
                                </span>
                            </td>

                            <!-- Delay Status -->
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold font-mono
                                    @if($s->delay_status === 'ON_TIME') bg-navy-800 text-gold-300 border border-gold-500/40
                                    @elseif($s->delay_status === 'DELAYED') bg-amber-950 text-amber-400 border border-amber-800/50
                                    @else bg-burgundy-950 text-burgundy-400 border border-burgundy-800/50 @endif">
                                    {{ __("app.delay_status_{$s->delay_status}") }}
                                    @if($s->delay_duration_minutes > 0)
                                        (+{{ round($s->delay_duration_minutes / 60, 1) }}h)
                                    @endif
                                </span>
                                @if($s->openExceptions->count() > 0)
                                    <span class="block mt-1 text-[10px] text-burgundy-400 font-bold">⚠️ {{ $s->openExceptions->count() }} Gangguan</span>
                                @endif
                            </td>

                            <!-- Actions -->
                            <td class="py-3.5 px-4 text-right space-x-1.5 whitespace-nowrap">
                                <a href="{{ route('tracking.index', ['selected_id' => $s->id]) }}" 
                                   class="px-2.5 py-1 rounded-lg bg-navy-750 hover:bg-gold-500 hover:text-navy-950 border border-gold-500/40 text-gold-300 text-[11px] font-extrabold transition shadow-sm inline-flex items-center gap-1"
                                   title="Lacak rute geospasial kargo pada peta">
                                    <svg class="w-3 h-3 text-gold-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    </svg>
                                    <span>{{ __('app.view_tracking') }}</span>
                                </a>

                                <a href="{{ route('shipments.show', $s->id) }}" 
                                   class="px-2.5 py-1 rounded-lg bg-navy-750 hover:bg-radar-cyan hover:text-navy-950 border border-navy-600 text-[11px] font-bold transition">
                                    {{ __('app.view_details') }}
                                </a>

                                @auth
                                    @if(Auth::user()->canManageShipments())
                                        <a href="{{ route('shipments.edit', $s->id) }}" 
                                           class="px-2 py-1 rounded-lg bg-navy-800 hover:bg-navy-700 text-slate-300 text-[11px] font-medium transition">
                                            {{ __('app.edit') }}
                                        </a>
                                    @endif
                                    @if(Auth::user()->isAdmin())
                                        <form action="{{ route('shipments.destroy', $s->id) }}" method="POST" class="inline" onsubmit="return confirm('{{ __('app.confirm_delete') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2 py-1 rounded-lg bg-red-950 hover:bg-red-900 text-red-300 text-[11px] font-medium transition">
                                                ✕
                                            </button>
                                        </form>
                                    @endif
                                @endauth
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-10 text-slate-400">
                                Tidak ada pengiriman yang sesuai dengan kriteria pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Server-side Pagination -->
        <div class="p-4 border-t border-navy-700/80 bg-navy-900/40">
            {{ $shipments->links() }}
        </div>
    </div>

</div>
@endsection
