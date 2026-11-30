@extends('layouts.app')

@section('title', 'Manajemen Pengguna (RBAC)')

@section('content')
<div class="space-y-6" x-data="{ showCreateModal: false, editUser: null }">

    <!-- Header & Action Bar -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-navy-850 p-4 rounded-2xl border border-navy-700/80 shadow-xl">
        <div>
            <h1 class="text-lg font-black text-white font-mono uppercase tracking-wider flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-radar-cyan"></span>
                Manajemen Pengguna & Hak Akses (RBAC)
            </h1>
            <p class="text-xs text-slate-400 mt-0.5">Kelola akun Administrator, Operator Menara Kontrol, dan Portal Pelanggan Kargo.</p>
        </div>

        <button onclick="document.getElementById('modal-create-user').classList.remove('hidden')" 
                class="px-4 py-2 rounded-xl bg-gradient-to-r from-gold-600 via-gold-500 to-gold-600 hover:brightness-110 text-navy-950 font-extrabold text-xs transition shadow-lg shadow-gold-500/20 border border-gold-400/50 flex items-center gap-1.5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
            </svg>
            <span>Tambah Pengguna Baru</span>
        </button>
    </div>

    <!-- Filter & Search Toolbar -->
    <form action="{{ route('users.index') }}" method="GET" class="bg-navy-850 p-4 rounded-2xl border border-navy-700/80 shadow-xl grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div>
            <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Cari Pengguna</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, email, perusahaan..." 
                   class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-1.5 text-xs text-white outline-none">
        </div>

        <div>
            <label class="block text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">Peran Akses (Role)</label>
            <select name="role" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-1.5 text-xs text-white">
                <option value="ALL">SEMUA PERAN</option>
                <option value="ADMIN" {{ request('role') === 'ADMIN' ? 'selected' : '' }}>ADMIN (Administrator)</option>
                <option value="OPERATOR" {{ request('role') === 'OPERATOR' ? 'selected' : '' }}>OPERATOR (Petugas Terminal)</option>
                <option value="CUSTOMER" {{ request('role') === 'CUSTOMER' ? 'selected' : '' }}>CUSTOMER (Pelanggan)</option>
            </select>
        </div>

        <div class="flex items-end gap-2">
            <button type="submit" class="flex-1 py-1.5 rounded-xl bg-navy-750 hover:bg-navy-700 text-xs font-bold text-slate-200 transition">
                Filter
            </button>
            <a href="{{ route('users.index') }}" class="px-3 py-1.5 rounded-xl bg-navy-800 text-xs text-slate-400 hover:text-white transition">
                Reset
            </a>
        </div>
    </form>

    <!-- Users Table -->
    <div class="bg-navy-850 border border-navy-700/80 rounded-2xl shadow-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-navy-900/80 border-b border-navy-700/80 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">
                        <th class="py-3 px-4">Pengguna</th>
                        <th class="py-3 px-4">Alamat Email</th>
                        <th class="py-3 px-4">Peran (Role)</th>
                        <th class="py-3 px-4">Perusahaan</th>
                        <th class="py-3 px-4">Kargo Terkait</th>
                        <th class="py-3 px-4">Terdaftar Sejak</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-navy-750 font-medium">
                    @forelse($users as $u)
                        <tr class="hover:bg-navy-800/40 transition">
                            <td class="py-3.5 px-4 flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-purple-700 to-indigo-600 flex items-center justify-center font-bold text-white text-xs shrink-0">
                                    {{ substr($u->name, 0, 1) }}
                                </div>
                                <div>
                                    <div class="font-bold text-white">{{ $u->name }}</div>
                                    @if($u->id === Auth::id())
                                        <span class="text-[10px] text-gold-400 font-bold">(Akun Anda)</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-slate-300">
                                {{ $u->email }}
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold font-mono uppercase
                                    @if($u->role === 'ADMIN') bg-burgundy-950 text-burgundy-400 border border-burgundy-800
                                    @elseif($u->role === 'OPERATOR') bg-navy-800 text-gold-300 border border-gold-500/50
                                    @else bg-navy-800 text-slate-300 border border-navy-700 @endif">
                                    {{ $u->role }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-slate-300">
                                {{ $u->company_name ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4 font-mono text-white font-bold">
                                {{ $u->shipments_count }}
                            </td>
                            <td class="py-3.5 px-4 font-mono text-[11px] text-slate-400">
                                {{ $u->created_at->format('d M Y') }}
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button onclick="openEditModal({{ json_encode($u) }})" 
                                            class="px-2.5 py-1 rounded bg-navy-750 hover:bg-navy-700 text-[11px] font-bold text-slate-200 transition">
                                        Edit
                                    </button>
                                    @if($u->id !== Auth::id())
                                        <form action="{{ route('users.destroy', $u->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun pengguna ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2 py-1 rounded bg-red-950/60 hover:bg-red-900 border border-red-800 text-red-300 text-[11px] font-bold transition">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-8 text-slate-400">Tidak ada akun pengguna yang ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-navy-700/80 bg-navy-900/40">
            {{ $users->links() }}
        </div>
    </div>

    <!-- Create User Modal -->
    <div id="modal-create-user" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4">
        <div class="bg-navy-850 border border-navy-700 rounded-2xl w-full max-w-md p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-navy-750">
                <h3 class="text-sm font-extrabold uppercase font-mono text-white">Buat Akun Pengguna Baru</h3>
                <button onclick="document.getElementById('modal-create-user').classList.add('hidden')" class="text-slate-400 hover:text-white">✕</button>
            </div>

            <form action="{{ route('users.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-300 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-300 mb-1">Alamat Email</label>
                    <input type="email" name="email" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-300 mb-1">Peran Akses (Role)</label>
                    <select name="role" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-white">
                        <option value="CUSTOMER">CUSTOMER (Pelanggan Kargo)</option>
                        <option value="OPERATOR">OPERATOR (Petugas Terminal / Logistik)</option>
                        <option value="ADMIN">ADMIN (Administrator)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-300 mb-1">Nama Perusahaan / Organisasi</label>
                    <input type="text" name="company_name" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-300 mb-1">Kata Sandi Awal</label>
                    <input type="password" name="password" required minlength="6" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-white">
                </div>

                <div class="pt-3 flex justify-end gap-2 border-t border-navy-750">
                    <button type="button" onclick="document.getElementById('modal-create-user').classList.add('hidden')" class="px-3.5 py-2 rounded-xl bg-navy-800 text-slate-300 font-bold">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-gradient-to-r from-gold-600 via-gold-500 to-gold-600 hover:brightness-110 text-navy-950 font-extrabold shadow-md border border-gold-400/50">Simpan Akun</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div id="modal-edit-user" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm p-4">
        <div class="bg-navy-850 border border-navy-700 rounded-2xl w-full max-w-md p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-navy-750">
                <h3 class="text-sm font-extrabold uppercase font-mono text-white">Edit Akun Pengguna</h3>
                <button onclick="document.getElementById('modal-edit-user').classList.add('hidden')" class="text-slate-400 hover:text-white">✕</button>
            </div>

            <form id="form-edit-user" method="POST" class="space-y-3 text-xs">
                @csrf
                @method('PUT')
                <div>
                    <label class="block font-bold text-slate-300 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" id="edit-name" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-300 mb-1">Alamat Email</label>
                    <input type="email" name="email" id="edit-email" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-300 mb-1">Peran Akses (Role)</label>
                    <select name="role" id="edit-role" required class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-white">
                        <option value="CUSTOMER">CUSTOMER (Pelanggan Kargo)</option>
                        <option value="OPERATOR">OPERATOR (Petugas Terminal / Logistik)</option>
                        <option value="ADMIN">ADMIN (Administrator)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-300 mb-1">Nama Perusahaan / Organisasi</label>
                    <input type="text" name="company_name" id="edit-company" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-300 mb-1">Ganti Kata Sandi (Kosongkan jika tidak diubah)</label>
                    <input type="password" name="password" minlength="6" placeholder="Opsional" class="w-full bg-navy-900 border border-navy-700 rounded-xl px-3 py-2 text-white">
                </div>

                <div class="pt-3 flex justify-end gap-2 border-t border-navy-750">
                    <button type="button" onclick="document.getElementById('modal-edit-user').classList.add('hidden')" class="px-3.5 py-2 rounded-xl bg-navy-800 text-slate-300 font-bold">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-gradient-to-r from-gold-600 via-gold-500 to-gold-600 hover:brightness-110 text-navy-950 font-extrabold shadow-md border border-gold-400/50">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

</div>

<script>
    function openEditModal(user) {
        document.getElementById('form-edit-user').action = `/users/${user.id}`;
        document.getElementById('edit-name').value = user.name;
        document.getElementById('edit-email').value = user.email;
        document.getElementById('edit-role').value = user.role;
        document.getElementById('edit-company').value = user.company_name || '';
        document.getElementById('modal-edit-user').classList.remove('hidden');
    }
</script>
@endsection
