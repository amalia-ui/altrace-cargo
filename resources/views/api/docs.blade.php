@extends('layouts.app')

@section('title', 'Dokumentasi REST API')

@section('content')
<div class="space-y-6 max-w-5xl mx-auto">

    <!-- Header -->
    <div class="bg-navy-850 p-6 rounded-2xl border border-navy-700/80 shadow-xl space-y-2">
        <div class="flex items-center gap-2">
            <span class="w-3 h-3 rounded-full bg-brass-400 shadow-sm shadow-brass-400 animate-pulse"></span>
            <h1 class="text-xl font-serif font-bold text-ivory-50 uppercase tracking-wider">ALTRACE CARGO REST API Specification</h1>
        </div>
        <p class="text-xs text-ivory-200/80">
            Spesifikasi resmi endpoint REST API ALTRACE CARGO sesuai Project Brief PPT (Slide 12 & 13) menggunakan Laravel Sanctum Token Authentication, validasi request 422, otorisasi RBAC (401/403), integrasi IoT GPS Hardware, dan format respons JSON konsisten.
        </p>
        <div class="flex items-center gap-3 pt-2 text-xs font-mono">
            <span class="px-2.5 py-1 rounded-lg bg-navy-900 border border-navy-700 text-brass-400">Base URL: /api</span>
            <span class="px-2.5 py-1 rounded-lg bg-navy-900 border border-navy-700 text-ivory-100">Auth: Bearer Token (Sanctum)</span>
        </div>
    </div>

    <!-- Endpoints List -->
    <div class="space-y-4">

        <!-- 1. Authentication -->
        <div class="bg-navy-850 p-5 rounded-2xl border border-navy-700/80 shadow-xl space-y-3">
            <h3 class="text-sm font-bold text-white uppercase font-mono border-b border-navy-700 pb-2">1. Authentication (Sanctum)</h3>
            <div class="space-y-2 text-xs font-mono">
                <div class="flex flex-wrap items-center gap-2 sm:gap-3 p-2.5 rounded-xl bg-navy-900 border border-navy-750">
                    <span class="px-2 py-0.5 rounded bg-navy-800 text-gold-300 border border-gold-500/50 font-extrabold text-[10px]">POST</span>
                    <span class="text-white font-bold">/api/register</span>
                    <span class="text-slate-400 text-[11px] font-sans">— Registrasi akun pelanggan baru</span>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3 p-2.5 rounded-xl bg-navy-900 border border-navy-750">
                    <span class="px-2 py-0.5 rounded bg-navy-800 text-gold-300 border border-gold-500/50 font-extrabold text-[10px]">POST</span>
                    <span class="text-white font-bold">/api/login</span>
                    <span class="text-slate-400 text-[11px] font-sans">— Otentikasi dan penerbitan API bearer token</span>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3 p-2.5 rounded-xl bg-navy-900 border border-navy-750">
                    <span class="px-2 py-0.5 rounded bg-burgundy-950 text-burgundy-400 border border-burgundy-800 font-extrabold text-[10px]">POST</span>
                    <span class="text-white font-bold">/api/logout</span>
                    <span class="text-slate-400 text-[11px] font-sans">— Pencabutan active token (Revoke)</span>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3 p-2.5 rounded-xl bg-navy-900 border border-navy-750">
                    <span class="px-2 py-0.5 rounded bg-blue-950 text-blue-300 border border-blue-800 font-extrabold text-[10px]">GET</span>
                    <span class="text-white font-bold">/api/user</span>
                    <span class="text-slate-400 text-[11px] font-sans">— Mengambil data profil user saat ini</span>
                </div>
            </div>
        </div>

        <!-- 2. Shipments -->
        <div class="bg-navy-850 p-5 rounded-2xl border border-navy-700/80 shadow-xl space-y-3">
            <h3 class="text-sm font-bold text-white uppercase font-mono border-b border-navy-700 pb-2">2. Shipments & Tracking Resources</h3>
            <div class="space-y-2 text-xs font-mono">
                <div class="flex flex-wrap items-center gap-2 sm:gap-3 p-2.5 rounded-xl bg-navy-900 border border-navy-750">
                    <span class="px-2 py-0.5 rounded bg-blue-950 text-blue-300 border border-blue-800 font-extrabold text-[10px]">GET</span>
                    <span class="text-white font-bold">/api/shipments</span>
                    <span class="text-slate-400 text-[11px] font-sans">— Daftar pengiriman dengan pagination, filter status & mode</span>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3 p-2.5 rounded-xl bg-navy-900 border border-navy-750">
                    <span class="px-2 py-0.5 rounded bg-navy-800 text-gold-300 border border-gold-500/50 font-extrabold text-[10px]">POST</span>
                    <span class="text-white font-bold">/api/shipments</span>
                    <span class="text-slate-400 text-[11px] font-sans">— Buat pengiriman baru (Operator / Admin)</span>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3 p-2.5 rounded-xl bg-navy-900 border border-navy-750">
                    <span class="px-2 py-0.5 rounded bg-blue-950 text-blue-300 border border-blue-800 font-extrabold text-[10px]">GET</span>
                    <span class="text-white font-bold">/api/shipments/{id}</span>
                    <span class="text-slate-400 text-[11px] font-sans">— Rincian shipment, rute, barang, dan status</span>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3 p-2.5 rounded-xl bg-navy-900 border border-navy-750">
                    <span class="px-2 py-0.5 rounded bg-amber-950 text-amber-300 border border-amber-800 font-extrabold text-[10px]">PUT/PATCH</span>
                    <span class="text-white font-bold">/api/shipments/{id}</span>
                    <span class="text-slate-400 text-[11px] font-sans">— Perbarui metadata pengiriman</span>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3 p-2.5 rounded-xl bg-navy-900 border border-navy-750">
                    <span class="px-2 py-0.5 rounded bg-burgundy-950 text-burgundy-400 border border-burgundy-800 font-extrabold text-[10px]">DELETE</span>
                    <span class="text-white font-bold">/api/shipments/{id}</span>
                    <span class="text-slate-400 text-[11px] font-sans">— Hapus pengiriman (Admin only)</span>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3 p-2.5 rounded-xl bg-navy-900 border border-navy-750">
                    <span class="px-2 py-0.5 rounded bg-blue-950 text-blue-300 border border-blue-800 font-extrabold text-[10px]">GET</span>
                    <span class="text-white font-bold">/api/shipments/{id}/tracking</span>
                    <span class="text-slate-400 text-[11px] font-sans">— Riwayat tracking timeline kronologis</span>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3 p-2.5 rounded-xl bg-navy-900 border border-navy-750">
                    <span class="px-2 py-0.5 rounded bg-navy-800 text-gold-300 border border-gold-500/50 font-extrabold text-[10px]">POST</span>
                    <span class="text-white font-bold">/api/shipments/{id}/tracking</span>
                    <span class="text-slate-400 text-[11px] font-sans">— Tambah tracking checkpoint baru</span>
                </div>
            </div>
        </div>

        <!-- 3. Related Resources -->
        <div class="bg-navy-850 p-5 rounded-2xl border border-navy-700/80 shadow-xl space-y-3">
            <h3 class="text-sm font-bold text-white uppercase font-mono border-b border-navy-700 pb-2">3. Related Resources (Carriers, Locations, Exceptions, External)</h3>
            <div class="space-y-2 text-xs font-mono">
                <div class="flex flex-wrap items-center gap-2 sm:gap-3 p-2.5 rounded-xl bg-navy-900 border border-navy-750">
                    <span class="px-2 py-0.5 rounded bg-blue-950 text-blue-300 border border-blue-800 font-extrabold text-[10px]">GET</span>
                    <span class="text-white font-bold">/api/carriers</span>
                    <span class="text-slate-400 text-[11px] font-sans">— Daftar operator armada</span>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3 p-2.5 rounded-xl bg-navy-900 border border-navy-750">
                    <span class="px-2 py-0.5 rounded bg-blue-950 text-blue-300 border border-blue-800 font-extrabold text-[10px]">GET</span>
                    <span class="text-white font-bold">/api/locations</span>
                    <span class="text-slate-400 text-[11px] font-sans">— Daftar pelabuhan, bandara kargo, dan hub darat</span>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3 p-2.5 rounded-xl bg-navy-900 border border-navy-750">
                    <span class="px-2 py-0.5 rounded bg-blue-950 text-blue-300 border border-blue-800 font-extrabold text-[10px]">GET</span>
                    <span class="text-white font-bold">/api/shipments/{id}/exceptions</span>
                    <span class="text-slate-400 text-[11px] font-sans">— Riwayat gangguan/exception pada shipment</span>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3 p-2.5 rounded-xl bg-navy-900 border border-navy-750">
                    <span class="px-2 py-0.5 rounded bg-navy-800 text-gold-300 border border-gold-500/50 font-extrabold text-[10px]">POST</span>
                    <span class="text-white font-bold">/api/shipments/{id}/exceptions</span>
                    <span class="text-slate-400 text-[11px] font-sans">— Laporkan insiden gangguan baru</span>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3 p-2.5 rounded-xl bg-navy-900 border border-navy-750">
                    <span class="px-2 py-0.5 rounded bg-amber-950 text-amber-300 border border-amber-800 font-extrabold text-[10px]">PATCH</span>
                    <span class="text-white font-bold">/api/exceptions/{id}</span>
                    <span class="text-slate-400 text-[11px] font-sans">— Selesaikan atau investigasi status exception</span>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3 p-2.5 rounded-xl bg-navy-900 border border-navy-750">
                    <span class="px-2 py-0.5 rounded bg-navy-800 text-gold-300 border border-gold-500/50 font-extrabold text-[10px]">GET</span>
                    <span class="text-white font-bold">/api/external/weather?lat=-6.1&lon=106.8</span>
                    <span class="text-slate-400 text-[11px] font-sans">— Integrasi cuaca maritim Open-Meteo dengan fallback</span>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3 p-2.5 rounded-xl bg-navy-900 border border-navy-750">
                    <span class="px-2 py-0.5 rounded bg-navy-800 text-gold-300 border border-gold-500/50 font-extrabold text-[10px]">GET</span>
                    <span class="text-white font-bold">/api/external/geocode?q=Rotterdam</span>
                    <span class="text-slate-400 text-[11px] font-sans">— Integrasi geocoding Nominatim OpenStreetMap</span>
                </div>
            </div>
        </div>

        <!-- 4. IoT GPS Hardware & Live Telematics Ingestion -->
        <div class="bg-navy-850 p-5 rounded-2xl border border-navy-700/80 shadow-xl space-y-3">
            <h3 class="text-sm font-bold text-white uppercase font-mono border-b border-navy-700 pb-2">4. IoT GPS Hardware & Live Telematics Ingestion</h3>
            <div class="space-y-2 text-xs font-mono">
                <div class="flex flex-wrap items-center gap-2 sm:gap-3 p-2.5 rounded-xl bg-navy-900 border border-navy-750">
                    <span class="px-2 py-0.5 rounded bg-navy-800 text-gold-300 border border-gold-500/50 font-extrabold text-[10px]">POST</span>
                    <span class="text-white font-bold">/api/tracking/gps-ping</span>
                    <span class="text-slate-400 text-[11px] font-sans">— Webhook penerima koordinat GPS tracker fisik (Teltonika, Queclink, IoT)</span>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3 p-2.5 rounded-xl bg-navy-900 border border-navy-700 font-mono">
                    <span class="px-2 py-0.5 rounded bg-navy-800 text-gold-300 border border-gold-500/50 font-extrabold text-[10px]">POST</span>
                    <span class="text-white font-bold">/api/tracking/ais-ingest</span>
                    <span class="text-slate-400 text-[11px] font-sans">— Ingest paket telemetri maritim AIS (MMSI, SOG, COG)</span>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3 p-2.5 rounded-xl bg-navy-900 border border-navy-750">
                    <span class="px-2 py-0.5 rounded bg-navy-800 text-gold-300 border border-gold-500/50 font-extrabold text-[10px]">POST</span>
                    <span class="text-white font-bold">/api/tracking/adsb-ingest</span>
                    <span class="text-slate-400 text-[11px] font-sans">— Ingest paket telemetri penerbangan ADS-B (ICAO24, Altitude, Track)</span>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3 p-2.5 rounded-xl bg-navy-900 border border-navy-750">
                    <span class="px-2 py-0.5 rounded bg-blue-950 text-blue-300 border border-blue-800 font-extrabold text-[10px]">GET</span>
                    <span class="text-white font-bold">/api/tracking/adsb-live</span>
                    <span class="text-slate-400 text-[11px] font-sans">— Sinkronisasi data penerbangan live via OpenSky Network</span>
                </div>
            </div>
        </div>

    </div>

</div>
@endsection
