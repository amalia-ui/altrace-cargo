@extends('layouts.app')

@section('title', __('app.nav_exception_risk'))

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="bg-navy-850 p-4 rounded-2xl border border-navy-700/80 shadow-xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-lg font-black text-white font-mono uppercase tracking-wider flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-radar-orange animate-pulse"></span>
                {{ __('app.nav_exception_risk') }}
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">Pusat kendali investigasi keterlambatan, penahanan bea cukai, cuaca ekstrim, dan hambatan terminal.</p>
        </div>
    </div>

    <!-- Filter Toolbar -->
    <form action="{{ route('exceptions.index') }}" method="GET" class="bg-navy-850 p-4 rounded-2xl border border-navy-700/80 shadow-xl grid grid-cols-1 sm:grid-cols-4 gap-3">
        <div>
            <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Tipe Gangguan</label>
            <select name="exception_type" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-1.5 text-xs text-white">
                <option value="ALL">{{ __('app.all') }}</option>
                @foreach($validTypes as $t)
                    <option value="{{ $t }}" {{ request('exception_type') === $t ? 'selected' : '' }}>{{ __("app.exception_{$t}") }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Tingkat Keparahan</label>
            <select name="severity" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-1.5 text-xs text-white">
                <option value="ALL">{{ __('app.all') }}</option>
                @foreach($validSeverities as $sev)
                    <option value="{{ $sev }}" {{ request('severity') === $sev ? 'selected' : '' }}>{{ $sev }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Status Investigasi</label>
            <select name="status" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-1.5 text-xs text-white">
                <option value="ALL">{{ __('app.all') }}</option>
                @foreach($validStatuses as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ __("app.exception_status_{$st}") }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-end gap-2">
            <button type="submit" class="flex-1 py-1.5 rounded-xl bg-navy-750 hover:bg-navy-700 text-xs font-bold text-slate-200 transition">
                {{ __('app.filter') }}
            </button>
            <a href="{{ route('exceptions.index') }}" class="px-3 py-1.5 rounded-xl bg-navy-800 text-xs text-slate-400 hover:text-white transition">
                {{ __('app.reset') }}
            </a>
        </div>
    </form>

    <!-- Exceptions Table -->
    <div class="bg-navy-850 border border-navy-700/80 rounded-2xl shadow-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-navy-900/80 border-b border-navy-700/80 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">
                        <th class="py-3 px-4">Pengiriman</th>
                        <th class="py-3 px-4">Tipe & Judul Insiden</th>
                        <th class="py-3 px-4">Keparahan (Severity)</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4">Waktu Terdeteksi</th>
                        <th class="py-3 px-4">Pelapor / Penyelidik</th>
                        <th class="py-3 px-4 text-right">{{ __('app.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-navy-750 font-medium">
                    @forelse($exceptions as $ex)
                        <tr class="hover:bg-navy-800/40 transition">
                            <td class="py-3.5 px-4 font-mono">
                                <a href="{{ route('shipments.show', $ex->shipment_id) }}" class="font-bold text-radar-cyan hover:underline">
                                    {{ $ex->shipment->shipment_number }}
                                </a>
                                <span class="text-[10px] text-slate-400 block">{{ $ex->shipment->vehicle_identifier }}</span>
                            </td>

                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-200">{{ $ex->title }}</div>
                                <div class="text-[11px] text-slate-400 mt-0.5 max-w-sm">{{ $ex->description }}</div>
                                @if($ex->resolution_notes)
                                    <div class="text-[10px] text-gold-400 mt-1 font-mono"><b>Solusi:</b> {{ $ex->resolution_notes }}</div>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 font-mono">
                                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase
                                    @if($ex->severity === 'CRITICAL' || $ex->severity === 'HIGH') bg-burgundy-950 text-burgundy-400 border border-burgundy-800
                                    @elseif($ex->severity === 'MEDIUM') bg-amber-950 text-amber-400 border border-amber-800
                                    @else bg-navy-800 text-slate-300 border border-navy-700 @endif">
                                    {{ $ex->severity }}
                                </span>
                            </td>

                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase font-mono
                                    @if($ex->status === 'RESOLVED') bg-navy-800 text-gold-300 border border-gold-500/40
                                    @elseif($ex->status === 'INVESTIGATING') bg-amber-950 text-amber-400 border border-amber-800/60 animate-pulse
                                    @else bg-burgundy-950 text-burgundy-400 border border-burgundy-800/60 @endif">
                                    {{ __("app.exception_status_{$ex->status}") }}
                                </span>
                            </td>

                            <td class="py-3.5 px-4 font-mono text-[11px] text-slate-300">
                                {{ $ex->detected_at->format('d M Y H:i') }}
                                @if($ex->resolved_at)
                                    <span class="block text-[10px] text-gold-400">Selesai: {{ $ex->resolved_at->format('d M H:i') }}</span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4">
                                <span class="text-slate-200">{{ $ex->reporter?->name ?? 'Sistem Otomatis' }}</span>
                                @if($ex->resolver)
                                    <span class="block text-[10px] text-slate-400">Oleh: {{ $ex->resolver->name }}</span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 text-right">
                                @auth
                                    @if(Auth::user()->canManageShipments() && $ex->status !== 'RESOLVED')
                                        <button onclick="openResolveModal({{ $ex->id }}, '{{ addslashes($ex->title) }}')"
                                                class="px-2.5 py-1 rounded-lg bg-navy-800 hover:bg-gold-500 hover:text-navy-950 border border-gold-500/50 text-gold-300 text-[11px] font-bold transition">
                                            {{ __('app.resolve_btn') }}
                                        </button>
                                    @else
                                        <span class="text-[10px] text-slate-500 font-mono">Terselesaikan</span>
                                    @endif
                                @endauth
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-10 text-slate-400">
                                Tidak ada catatan insiden / gangguan yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-navy-700/80 bg-navy-900/40">
            {{ $exceptions->links() }}
        </div>
    </div>

</div>

<!-- Resolve Exception Modal -->
<div id="modal-resolve" class="hidden fixed inset-0 bg-navy-950/80 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-navy-850 border border-navy-700 rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <h3 class="text-sm font-bold uppercase text-white font-mono" id="resolve-modal-title">Selesaikan Gangguan</h3>
        <form id="resolve-form" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-400 mb-1">Status Baru</label>
                <select name="status" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white">
                    <option value="RESOLVED" selected>RESOLVED (Masalah Terselesaikan)</option>
                    <option value="INVESTIGATING">INVESTIGATING (Sedang Diinvestigasi Lanjutan)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-400 mb-1">Catatan Penyelesaian & Tindakan Korektif</label>
                <textarea name="resolution_notes" required rows="3" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white" 
                          placeholder="Jelaskan bagaimana masalah ditangani, konfirmasi bea cukai, atau perbaikan armada..."></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modal-resolve').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-navy-800 text-xs font-bold text-slate-300">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-gradient-to-r from-gold-600 via-gold-500 to-gold-600 hover:brightness-110 text-navy-950 text-xs font-extrabold shadow-md border border-gold-400/50">Simpan Penyelesaian</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openResolveModal(id, title) {
        document.getElementById('resolve-modal-title').innerText = `Selesaikan: ${title}`;
        document.getElementById('resolve-form').action = `/exceptions/${id}/resolve`;
        document.getElementById('modal-resolve').classList.remove('hidden');
    }
</script>
@endpush
@endsection
