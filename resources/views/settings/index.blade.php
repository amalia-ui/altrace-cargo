@extends('layouts.app')

@section('title', 'Pengaturan Akun & Sistem Menara Kontrol')

@section('content')
<div class="space-y-6 max-w-5xl mx-auto">

    <!-- Header -->
    <div class="bg-navy-850 p-4 rounded-2xl border border-navy-700/80 shadow-xl flex items-center justify-between gap-4">
        <div>
            <h1 class="text-lg font-black text-white font-mono uppercase tracking-wider flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-radar-cyan"></span>
                Pengaturan Akun & Menara Kontrol
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">Konfigurasi profil pengguna, preferensi telemetri, dan parameter ambang batas risiko keterlambatan.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- Panel 1: Profil Akun Pengguna -->
        <div class="bg-navy-850 p-6 rounded-2xl border border-navy-700/80 shadow-xl space-y-4">
            <div class="flex items-center gap-3 pb-3 border-b border-navy-750">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-purple-700 to-indigo-600 flex items-center justify-center font-bold text-white text-base">
                    {{ substr($user->name, 0, 1) }}
                </div>
                <div>
                    <h2 class="text-sm font-extrabold uppercase font-mono text-white">Profil Pengguna</h2>
                    <p class="text-xs text-slate-400">Kelola identitas dan kredensial login akun Anda.</p>
                </div>
            </div>

            <form action="{{ route('settings.profile') }}" method="POST" class="space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-300 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                           class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-white outline-none focus:border-gold-400">
                </div>

                <div>
                    <label class="block font-bold text-slate-300 mb-1">Alamat Email</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                           class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-white outline-none focus:border-gold-400">
                </div>

                <div>
                    <label class="block font-bold text-slate-300 mb-1">Perusahaan / Entitas Logistik</label>
                    <input type="text" name="company_name" value="{{ old('company_name', $user->company_name) }}"
                           class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-white outline-none focus:border-gold-400">
                </div>

                <div class="pt-3 border-t border-navy-750 space-y-3">
                    <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 font-mono">Ubah Kata Sandi (Opsional)</span>
                    
                    <div>
                        <label class="block font-medium text-slate-400 mb-1">Kata Sandi Saat Ini</label>
                        <input type="password" name="current_password" placeholder="Wajib diisi jika mengubah kata sandi"
                               class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-white outline-none focus:border-gold-400">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-medium text-slate-400 mb-1">Kata Sandi Baru</label>
                            <input type="password" name="new_password" minlength="6" placeholder="Min. 6 karakter"
                                   class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-white outline-none focus:border-gold-400">
                        </div>
                        <div>
                            <label class="block font-medium text-slate-400 mb-1">Konfirmasi Kata Sandi Baru</label>
                            <input type="password" name="new_password_confirmation" placeholder="Ulangi kata sandi"
                                   class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-white outline-none focus:border-gold-400">
                        </div>
                    </div>
                </div>

                <div class="pt-3 flex justify-end">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-gradient-to-r from-gold-600 via-gold-500 to-gold-600 hover:brightness-110 text-navy-950 font-extrabold text-xs transition shadow-lg shadow-gold-500/20 border border-gold-400/50">
                        Simpan Perubahan Profil
                    </button>
                </div>
            </form>
        </div>

        <!-- Panel 2: Parameter Kontrol & Ambang Batas Delay (Admin Only) -->
        <div class="bg-navy-850 p-6 rounded-2xl border border-navy-700/80 shadow-xl space-y-4 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between pb-3 border-b border-navy-750">
                    <div class="flex items-center gap-2.5">
                        <span class="text-xl">⚙️</span>
                        <div>
                            <h2 class="text-sm font-extrabold uppercase font-mono text-white">Konfigurasi Menara Kontrol</h2>
                            <p class="text-xs text-slate-400">Pengaturan engine deteksi keterlambatan & telemetri.</p>
                        </div>
                    </div>
                    @if(Auth::user()->isAdmin())
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-red-950 text-red-400 border border-red-800">ADMIN</span>
                    @else
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-navy-800 text-slate-400">HANYA LIHAT</span>
                    @endif
                </div>

                <form action="{{ route('settings.system') }}" method="POST" class="mt-4 space-y-3.5 text-xs">
                    @csrf

                    <div>
                        <label class="block font-bold text-slate-300 mb-1">Ambang Batas Keterlambatan Rendah / LOW (Jam)</label>
                        <input type="number" name="low_hours" value="{{ $thresholds['low_hours'] ?? 6 }}" min="1" max="12" {{ Auth::user()->isAdmin() ? '' : 'disabled' }}
                               class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-white font-mono">
                        <p class="text-[10px] text-slate-400 mt-0.5">Keterlambatan di bawah batas ini dianggap deviasi wajar rute operasional.</p>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-300 mb-1">Ambang Batas Keterlambatan Sedang / MEDIUM (Jam)</label>
                        <input type="number" name="medium_hours" value="{{ $thresholds['medium_hours'] ?? 24 }}" min="12" max="48" {{ Auth::user()->isAdmin() ? '' : 'disabled' }}
                               class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-white font-mono">
                        <p class="text-[10px] text-slate-400 mt-0.5">Memicu peringatan otomatis tingkat sedang di menara kontrol.</p>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-300 mb-1">Ambang Batas Keterlambatan Kritis / HIGH (Jam)</label>
                        <input type="number" name="critical_hours" value="{{ $thresholds['critical_hours'] ?? 48 }}" min="24" max="96" {{ Auth::user()->isAdmin() ? '' : 'disabled' }}
                               class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-white font-mono">
                        <p class="text-[10px] text-slate-400 mt-0.5">Memicu status CRITICAL dan eskalasi langsung ke operator terminal.</p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-300 mb-1">Moda Tampilan Default</label>
                            <select name="default_mode" {{ Auth::user()->isAdmin() ? '' : 'disabled' }}
                                    class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-white">
                                <option value="ALL" {{ ($thresholds['default_mode'] ?? 'ALL') === 'ALL' ? 'selected' : '' }}>Semua Jalur</option>
                                <option value="SEA" {{ ($thresholds['default_mode'] ?? '') === 'SEA' ? 'selected' : '' }}>Jalur Laut</option>
                                <option value="AIR" {{ ($thresholds['default_mode'] ?? '') === 'AIR' ? 'selected' : '' }}>Jalur Udara</option>
                                <option value="LAND" {{ ($thresholds['default_mode'] ?? '') === 'LAND' ? 'selected' : '' }}>Jalur Darat</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-300 mb-1">Interval Polling (Detik)</label>
                            <input type="number" name="refresh_interval_seconds" value="{{ $thresholds['refresh_interval_seconds'] ?? 5 }}" min="3" max="60" {{ Auth::user()->isAdmin() ? '' : 'disabled' }}
                                   class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-white font-mono">
                        </div>
                    </div>

                    <div class="pt-2 flex items-center gap-2">
                        <input type="checkbox" id="weather-toggle" name="enable_weather_monitoring" value="1" {{ ($thresholds['enable_weather_monitoring'] ?? true) ? 'checked' : '' }} {{ Auth::user()->isAdmin() ? '' : 'disabled' }}
                               class="rounded bg-navy-900 border-navy-700 text-gold-500 focus:ring-0">
                        <label for="weather-toggle" class="text-xs text-slate-300 font-medium">Aktifkan integrasi sistem peringatan dini gelombang cuaca maritim</label>
                    </div>

                    @if(Auth::user()->isAdmin())
                        <div class="pt-3 flex justify-end">
                            <button type="submit" class="px-4 py-2 rounded-xl bg-navy-750 hover:bg-gold-500 hover:text-navy-950 border border-gold-500/40 text-gold-300 font-extrabold text-xs transition">
                                Simpan Parameter Sistem
                            </button>
                        </div>
                    @endif
                </form>
            </div>
        </div>

    </div>

</div>
@endsection
