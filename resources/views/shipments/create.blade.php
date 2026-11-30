@extends('layouts.app')

@section('title', __('app.nav_input_cargo'))

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <!-- Header -->
    <div class="flex items-center justify-between bg-navy-850 p-4 rounded-2xl border border-navy-700/80 shadow-xl">
        <div class="flex items-center gap-3">
            <a href="{{ route('shipments.index') }}" class="p-1.5 rounded-lg bg-navy-800 hover:bg-navy-700 text-slate-300 transition">
                ←
            </a>
            <div>
                <h1 class="text-base sm:text-lg font-black text-white font-mono uppercase tracking-wider">
                    {{ __('app.nav_input_cargo') }}
                </h1>
                <p class="text-xs text-slate-400 mt-0.5">Daftarkan konsinyasi kargo baru ke dalam sistem visibilitas.</p>
            </div>
        </div>
    </div>

    <!-- Create Form Card -->
    <div class="bg-navy-850 p-6 rounded-2xl border border-navy-700/80 shadow-xl">
        <form action="{{ route('shipments.store') }}" method="POST" class="space-y-6">
            @csrf

            <!-- Section 1: Customer & Carrier -->
            <div>
                <h3 class="text-xs font-mono font-bold uppercase tracking-wider text-radar-cyan pb-2 border-b border-navy-750 mb-4">
                    1. Pihak Terkait & Moda Pengiriman
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Pelanggan (Customer) *</label>
                        <select name="customer_id" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white">
                            @foreach($customers as $cust)
                                <option value="{{ $cust->id }}">{{ $cust->name }} ({{ $cust->company_name }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Moda Transportasi (Transport Mode) *</label>
                        <select name="transport_mode" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white">
                            <option value="SEA">SEA (Jalur Laut - Kapal Kontainer)</option>
                            <option value="AIR">AIR (Jalur Udara - Pesawat Kargo)</option>
                            <option value="LAND">LAND (Jalur Darat - Truk Kontainer)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Operator Logistik (Carrier) *</label>
                        <select name="carrier_id" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white">
                            @foreach($carriers as $car)
                                <option value="{{ $car->id }}">{{ $car->name }} ({{ $car->mode }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <!-- Section 2: Origin & Destination -->
            <div>
                <h3 class="text-xs font-mono font-bold uppercase tracking-wider text-radar-cyan pb-2 border-b border-navy-750 mb-4">
                    2. Rute Perjalanan (Origin & Destination)
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Titik Asal (Origin Hub / Port) *</label>
                        <select name="origin_location_id" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white">
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->city }}, {{ $loc->country_code }}) [{{ $loc->type }}]</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Titik Tujuan (Destination Hub / Port) *</label>
                        <select name="destination_location_id" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white">
                            @foreach($locations->reverse() as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->name }} ({{ $loc->city }}, {{ $loc->country_code }}) [{{ $loc->type }}]</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <!-- Section 3: Cargo Details & Fleet Identification -->
            <div>
                <h3 class="text-xs font-mono font-bold uppercase tracking-wider text-radar-cyan pb-2 border-b border-navy-750 mb-4">
                    3. Spesifikasi Kargo & Identitas Armada
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-300 mb-1">Nama Armada / Nomor Penerbangan / Truk *</label>
                        <input type="text" name="vehicle_identifier" required placeholder="Contoh: Kapal MV Pacific Horizon, Boeing 777F, Truk B 1234 CD"
                               class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Kategori Kargo *</label>
                        <select name="cargo_type" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white">
                            <option value="CONTAINER">CONTAINER (Kontainer ISO)</option>
                            <option value="GENERAL_CARGO">GENERAL_CARGO (Kargo Umum)</option>
                            <option value="PERISHABLE">PERISHABLE (Barang Dingin/Obat)</option>
                            <option value="DANGEROUS_GOODS">DANGEROUS_GOODS (Hazmat)</option>
                            <option value="BULK">BULK (Curah)</option>
                            <option value="ELECTRONICS">ELECTRONICS (Elektronik)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Nomor Referensi (Opsional)</label>
                        <input type="text" name="reference_number" placeholder="Contoh: BOL-2026-X88"
                               class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Total Berat (kg) *</label>
                        <input type="number" step="any" name="total_weight_kg" required value="25000"
                               class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Total Volume (CBM) *</label>
                        <input type="number" step="any" name="total_volume_cbm" required value="65.5"
                               class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Rencana Berangkat *</label>
                        <input type="datetime-local" name="expected_departure" required value="{{ date('Y-m-d\TH:i') }}"
                               class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white font-mono">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Jadwal Tiba (Expected Arrival) *</label>
                        <input type="datetime-local" name="expected_arrival" required value="{{ date('Y-m-d\TH:i', strtotime('+5 days')) }}"
                               class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white font-mono">
                    </div>
                </div>
            </div>

            <!-- Section 4: Initial Manifest Item & Notes -->
            <div>
                <h3 class="text-xs font-mono font-bold uppercase tracking-wider text-radar-cyan pb-2 border-b border-navy-750 mb-4">
                    4. Manifest Barang Awal & Catatan Khusus
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Nama Barang Konsinyasi</label>
                        <input type="text" name="item_name" value="Industrial Electrical Machinery Consignment"
                               class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Kemasan Paket</label>
                        <select name="package_type" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white">
                            <option value="CONTAINER_20FT">Kontainer 20ft</option>
                            <option value="CONTAINER_40FT">Kontainer 40ft</option>
                            <option value="PALLET">Pallet Industri</option>
                            <option value="CRATE">Peti Kayu (Crate)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-300 mb-1">Jumlah Unit (Qty)</label>
                        <input type="number" name="quantity" value="2" min="1"
                               class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white font-mono">
                    </div>
                </div>

                <div class="mt-4">
                    <label class="block text-xs font-bold text-slate-300 mb-1">Instruksi Khusus / Catatan Penanganan</label>
                    <textarea name="notes" rows="2" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-xs text-white"
                              placeholder="Instruksi suhu dingin, dokumen pabean, atau protokol bongkar muat..."></textarea>
                </div>
            </div>

            <!-- Submit Buttons -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-navy-700">
                <a href="{{ route('shipments.index') }}" class="px-5 py-2.5 rounded-xl bg-navy-800 hover:bg-navy-750 text-slate-300 text-xs font-bold transition">
                    {{ __('app.cancel') }}
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-gold-600 via-gold-500 to-gold-600 hover:brightness-110 text-navy-950 font-black text-xs transition shadow-lg shadow-gold-500/20 border border-gold-400/50">
                    Simpan & Daftarkan Pengiriman
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
