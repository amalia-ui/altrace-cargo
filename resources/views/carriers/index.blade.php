@extends('layouts.app')

@section('title', __('app.nav_carriers'))

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="bg-navy-850 p-4 rounded-2xl border border-navy-700/80 shadow-xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-lg font-black text-white font-mono uppercase tracking-wider flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-radar-cyan"></span>
                {{ __('app.nav_carriers') }}
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">Daftar operator logistik maritim, maskapai kargo udara, dan armada darat internasional.</p>
        </div>

        @auth
            @if(Auth::user()->isAdmin())
                <button onclick="document.getElementById('modal-carrier-add').classList.remove('hidden')" 
                        class="px-4 py-2 rounded-xl bg-gradient-to-r from-gold-600 via-gold-500 to-gold-600 hover:brightness-110 text-navy-950 font-extrabold text-xs transition shadow-lg shadow-gold-500/20 border border-gold-400/50 flex items-center gap-1.5">
                    + Tambah Operator
                </button>
            @endif
        @endauth
    </div>

    <!-- Carriers Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($carriers as $c)
            <div class="bg-navy-850 p-5 rounded-2xl border border-navy-700/80 shadow-xl space-y-3 hover:border-slate-500 transition">
                <div class="flex items-center justify-between">
                    <span class="px-2 py-0.5 rounded text-[10px] font-extrabold font-mono uppercase
                        @if($c->mode === 'SEA') bg-cyan-950 text-cyan-400 border border-cyan-800
                        @elseif($c->mode === 'AIR') bg-sky-950 text-sky-400 border border-sky-800
                        @else bg-amber-950 text-amber-400 border border-amber-800 @endif">
                        {{ $c->mode }}
                    </span>
                    <span class="font-mono text-xs font-bold text-radar-cyan">{{ $c->code }}</span>
                </div>

                <div>
                    <h3 class="text-base font-bold text-white">{{ $c->name }}</h3>
                    <p class="text-[11px] text-slate-400 mt-0.5">{{ $c->website ?? 'Official Logistics Fleet' }}</p>
                </div>

                <div class="pt-2 border-t border-navy-750 text-xs font-mono space-y-1 text-slate-300">
                    <div class="flex justify-between">
                        <span class="text-slate-400">Kontak:</span>
                        <span>{{ $c->contact_email ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Total Pengiriman:</span>
                        <span class="text-white font-bold">{{ $c->shipments_count }}</span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

</div>

<!-- Modal Add Carrier (Admin only) -->
@auth
@if(Auth::user()->isAdmin())
<div id="modal-carrier-add" class="hidden fixed inset-0 bg-navy-950/80 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-navy-850 border border-navy-700 rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <h3 class="text-sm font-bold uppercase text-white font-mono">Tambah Operator Logistik</h3>
        <form action="{{ route('carriers.store') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-400 mb-1">Kode Unik Operator *</label>
                <input type="text" name="code" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white font-mono" placeholder="Contoh: HAPAG, FEDEX-AIR">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-400 mb-1">Nama Perusahaan *</label>
                <input type="text" name="name" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white" placeholder="Contoh: Hapag-Lloyd AG">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-400 mb-1">Moda Transportasi *</label>
                <select name="mode" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white">
                    <option value="SEA">SEA (Laut)</option>
                    <option value="AIR">AIR (Udara)</option>
                    <option value="LAND">LAND (Darat)</option>
                    <option value="MULTIMODAL">MULTIMODAL</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-400 mb-1">Email Kontak</label>
                <input type="email" name="contact_email" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modal-carrier-add').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-navy-800 text-xs font-bold text-slate-300">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-gradient-to-r from-gold-600 via-gold-500 to-gold-600 hover:brightness-110 text-navy-950 text-xs font-extrabold shadow-md border border-gold-400/50">Simpan Operator</button>
            </div>
        </form>
    </div>
</div>
@endif
@endauth

@endsection
