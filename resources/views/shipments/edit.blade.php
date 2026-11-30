@extends('layouts.app')

@section('title', __('app.edit') . ' ' . $shipment->shipment_number)

@section('content')
<div class="max-w-3xl mx-auto space-y-6">

    <!-- Header -->
    <div class="flex items-center justify-between bg-navy-850 p-4 rounded-2xl border border-navy-700/80 shadow-xl">
        <div class="flex items-center gap-3">
            <a href="{{ route('shipments.show', $shipment->id) }}" class="p-1.5 rounded-lg bg-navy-800 hover:bg-navy-700 text-slate-300 transition">
                ←
            </a>
            <div>
                <h1 class="text-base sm:text-lg font-black text-white font-mono uppercase tracking-wider">
                    {{ __('app.edit') }}: {{ $shipment->shipment_number }}
                </h1>
                <p class="text-xs text-slate-400 mt-0.5">{{ $shipment->origin?->name }} → {{ $shipment->destination?->name }}</p>
            </div>
        </div>
    </div>

    <!-- Edit Form Card -->
    <div class="bg-navy-850 p-6 rounded-2xl border border-navy-700/80 shadow-xl">
        <form action="{{ route('shipments.update', $shipment->id) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-300 mb-1">Identitas Kapal / Armada *</label>
                    <input type="text" name="vehicle_identifier" value="{{ old('vehicle_identifier', $shipment->vehicle_identifier) }}" required
                           class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">Total Berat (kg) *</label>
                    <input type="number" step="any" name="total_weight_kg" value="{{ old('total_weight_kg', $shipment->total_weight_kg) }}" required
                           class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white font-mono">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">Total Volume (CBM) *</label>
                    <input type="number" step="any" name="total_volume_cbm" value="{{ old('total_volume_cbm', $shipment->total_volume_cbm) }}" required
                           class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white font-mono">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">Kecepatan Navigasi Saat Ini (kts/kmh)</label>
                    <input type="number" step="any" name="speed_knots_or_kmh" value="{{ old('speed_knots_or_kmh', $shipment->speed_knots_or_kmh) }}"
                           class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white font-mono">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">Arah Derajat Navigasi (0-360°)</label>
                    <input type="number" name="heading_degrees" min="0" max="360" value="{{ old('heading_degrees', $shipment->heading_degrees) }}"
                           class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white font-mono">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-300 mb-1">Perkiraan Waktu Tiba Baru (Dynamic Estimated Arrival / ETA)</label>
                    <input type="datetime-local" name="estimated_arrival" 
                           value="{{ $shipment->estimated_arrival ? $shipment->estimated_arrival->format('Y-m-d\TH:i') : '' }}"
                           class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white font-mono">
                    <p class="text-[11px] text-slate-400 mt-1">Mengubah ETA akan secara otomatis memicu evaluasi business rule perhitungan keterlambatan (delay severity).</p>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-300 mb-1">Catatan Khusus</label>
                    <textarea name="notes" rows="3" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white">{{ old('notes', $shipment->notes) }}</textarea>
                </div>
            </div>

            <!-- Submit -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-navy-700">
                <a href="{{ route('shipments.show', $shipment->id) }}" class="px-4 py-2 rounded-xl bg-navy-800 text-slate-300 text-xs font-bold">
                    {{ __('app.cancel') }}
                </a>
                <button type="submit" class="px-5 py-2 rounded-xl bg-gradient-to-r from-gold-600 via-gold-500 to-gold-600 hover:brightness-110 text-navy-950 font-black text-xs shadow-md shadow-gold-500/20 border border-gold-400/50">
                    {{ __('app.save') }}
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
