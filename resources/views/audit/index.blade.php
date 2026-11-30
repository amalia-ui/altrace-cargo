@extends('layouts.app')

@section('title', __('app.nav_audit_logs'))

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="bg-navy-850 p-4 rounded-2xl border border-navy-700/80 shadow-xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-lg font-black text-white font-mono uppercase tracking-wider flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-red-400"></span>
                {{ __('app.nav_audit_logs') }}
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">Jejak audit keamanan sistem mencatat setiap aktor, perubahan status pengiriman, otorisasi, dan aksi entitas.</p>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <form action="{{ route('audit.index') }}" method="GET" class="bg-navy-850 p-4 rounded-2xl border border-navy-700/80 shadow-xl grid grid-cols-1 sm:grid-cols-4 gap-3">
        <div>
            <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Cari Audit</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Aktor, deskripsi, email..." 
                   class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-1.5 text-xs text-white outline-none">
        </div>

        <div>
            <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Aksi (Action)</label>
            <select name="action" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-1.5 text-xs text-white">
                <option value="">{{ __('app.all') }}</option>
                @foreach($actions as $act)
                    <option value="{{ $act }}" {{ request('action') === $act ? 'selected' : '' }}>{{ $act }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Tipe Entitas</label>
            <select name="entity_type" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-1.5 text-xs text-white">
                <option value="">{{ __('app.all') }}</option>
                @foreach($entities as $ent)
                    <option value="{{ $ent }}" {{ request('entity_type') === $ent ? 'selected' : '' }}>{{ $ent }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-end gap-2">
            <button type="submit" class="flex-1 py-1.5 rounded-xl bg-navy-750 hover:bg-navy-700 text-xs font-bold text-slate-200 transition">
                {{ __('app.filter') }}
            </button>
            <a href="{{ route('audit.index') }}" class="px-3 py-1.5 rounded-xl bg-navy-800 text-xs text-slate-400 hover:text-white transition">
                {{ __('app.reset') }}
            </a>
        </div>
    </form>

    <!-- Audit Logs Table -->
    <div class="bg-navy-850 border border-navy-700/80 rounded-2xl shadow-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-navy-900/80 border-b border-navy-700/80 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">
                        <th class="py-3 px-4">Waktu (Timestamp)</th>
                        <th class="py-3 px-4">Aktor / Pengguna</th>
                        <th class="py-3 px-4">Aksi (Action)</th>
                        <th class="py-3 px-4">Entitas Terkait</th>
                        <th class="py-3 px-4">Deskripsi Aktivitas</th>
                        <th class="py-3 px-4">Alamat IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-navy-750 font-medium">
                    @forelse($logs as $log)
                        <tr class="hover:bg-navy-800/40 transition font-mono">
                            <td class="py-3.5 px-4 text-slate-300 text-[11px] whitespace-nowrap">
                                {{ $log->created_at->format('Y-m-d H:i:s') }}
                            </td>
                            <td class="py-3.5 px-4 font-sans">
                                <span class="font-bold text-white block">{{ $log->user?->name ?? 'System' }}</span>
                                <span class="text-[10px] text-slate-400 font-mono">{{ $log->user_email ?? 'system@internal' }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase
                                    @if(str_contains($log->action, 'CREATE')) bg-navy-800 text-gold-300 border border-gold-500/50
                                    @elseif(str_contains($log->action, 'DELETE')) bg-burgundy-950 text-burgundy-400 border border-burgundy-800
                                    @elseif(str_contains($log->action, 'STATUS') || str_contains($log->action, 'TRANSITION')) bg-blue-950 text-blue-300 border border-blue-800
                                    @else bg-navy-800 text-slate-300 border border-navy-700 @endif">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-slate-300">
                                {{ $log->entity_type }} #{{ $log->entity_id }}
                            </td>
                            <td class="py-3.5 px-4 font-sans text-slate-200 text-xs max-w-md">
                                {{ $log->description }}
                            </td>
                            <td class="py-3.5 px-4 text-slate-400 text-[11px]">
                                {{ $log->ip_address }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-10 text-slate-400 font-sans">
                                Belum ada catatan log audit yang terekam.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-navy-700/80 bg-navy-900/40">
            {{ $logs->links() }}
        </div>
    </div>

</div>
@endsection
