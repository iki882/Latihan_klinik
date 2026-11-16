@extends('layout.app')

@section('content')
<div class="flex-1 flex flex-col justify-between">

    <!-- BAGIAN ATAS & TENGAH -->
    <div class="space-y-5">

        <!-- 1. Banner Kuning Atas -->
        <div class="bg-[#fef3c7] border border-[#fbbf24] rounded-xl px-5 py-4 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-2.5 h-2.5 bg-[#f59e0b] rounded-full animate-pulse"></div>
                <span class="text-sm font-medium text-amber-900">Panel Manajemen Akun Staf Klinik (Admin, Dokter & Petugas)</span>
            </div>
        </div>

        <!-- Notifikasi Sukses & Error -->
        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl text-sm">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-xl text-sm">
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- 2. Search Bar Full-Width + Tombol Hapus Semua & Tambah Data -->
        <div class="space-y-3 pt-1">
            <form action="{{ route('dashboard') }}" method="GET" class="w-full">
                <input type="text" name="search" value="{{ request('search') }}" 
                    placeholder="Cari berdasarkan Nama Lengkap, Username, Poli, atau Role (Admin / Dokter / Petugas)..." 
                    class="w-full bg-white border border-slate-200/90 rounded-lg px-4 py-2.5 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-[#0ea5e9] transition">
            </form>

            <div class="flex justify-end items-center gap-2">
                <button type="button" onclick="openDeleteAllModal()" class="bg-rose-500 hover:bg-rose-600 text-white text-xs font-semibold px-4 py-2 rounded-md shadow-sm transition cursor-pointer">
                    Hapus Semua Data
                </button>

                <button type="button" onclick="openModal()" class="bg-[#0ea5e9] hover:bg-[#0284c7] text-white text-xs font-semibold px-4 py-2 rounded-md shadow-sm transition cursor-pointer">
                    + Tambah Data Baru
                </button>
            </div>
        </div>

        <!-- 3. Tabel Data Admin, Dokter, & Petugas -->
        <div class="bg-white rounded-xl border border-slate-200/80 overflow-hidden shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 text-gray-400 text-[11px] font-bold uppercase tracking-wide border-b border-gray-100">
                            <th class="py-3.5 px-6">ID Staf</th>
                            <th class="py-3.5 px-6">Nama Lengkap</th>
                            <th class="py-3.5 px-6">Username</th>
                            <th class="py-3.5 px-6">Role / Poli</th>
                            <th class="py-3.5 px-6">Status Akun</th>
                            <th class="py-3.5 px-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm text-gray-700">
                        @forelse($users ?? [] as $item)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 px-6 font-bold text-[#0ea5e9] whitespace-nowrap">
                                    STF-{{ str_pad($item->id_user, 4, '0', STR_PAD_LEFT) }}
                                </td>
                                <td class="py-3.5 px-6 font-semibold text-gray-800">
                                    {{ $item->nama_lengkap ?? '-' }}
                                </td>
                                <td class="py-3.5 px-6 font-mono text-xs text-slate-600 whitespace-nowrap">
                                    {{ $item->username }}
                                </td>
                                <td class="py-3.5 px-6 whitespace-nowrap">
                                    @if($item->role == 'admin')
                                        <span class="bg-purple-50 text-purple-700 text-xs font-semibold px-2.5 py-1 rounded-md uppercase">Admin</span>
                                    @elseif($item->role == 'dokter')
                                        <span class="bg-sky-50 text-sky-700 text-xs font-semibold px-2.5 py-1 rounded-md uppercase">
                                            Dokter {{ $item->poli ? '(' . $item->poli . ')' : '' }}
                                        </span>
                                    @else
                                        <span class="bg-amber-50 text-amber-700 text-xs font-semibold px-2.5 py-1 rounded-md uppercase">Petugas</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-6 whitespace-nowrap">
                                    @if($item->is_active)
                                        <span class="inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-700 text-xs font-semibold px-2.5 py-1 rounded-md">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 bg-rose-50 text-rose-600 text-xs font-semibold px-2.5 py-1 rounded-md">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-6 text-right whitespace-nowrap space-x-1.5">
                                    <button type="button" onclick='openDetailModal(@json($item))'
                                        class="text-xs font-medium text-[#0ea5e9] hover:text-[#0284c7] px-2.5 py-1.5 rounded-md bg-sky-50/70 hover:bg-sky-100 transition cursor-pointer">
                                        Detail
                                    </button>

                                    <button type="button" onclick='openEditModal(@json($item))'
                                        class="text-xs font-medium text-amber-600 hover:text-amber-700 px-2.5 py-1.5 rounded-md bg-amber-50 hover:bg-amber-100 transition cursor-pointer">
                                        Edit
                                    </button>

                                    <form action="{{ route('admin.staf.toggle', $item->id_user) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        @if($item->is_active)
                                            <button type="submit" class="text-xs font-medium text-slate-600 hover:text-slate-800 px-2.5 py-1.5 rounded-md bg-slate-100 hover:bg-slate-200 transition cursor-pointer">
                                                Nonaktifkan
                                            </button>
                                        @else
                                            <button type="submit" class="text-xs font-medium text-emerald-600 hover:text-emerald-700 px-2.5 py-1.5 rounded-md bg-emerald-50 hover:bg-emerald-100 transition cursor-pointer">
                                                Aktifkan
                                            </button>
                                        @endif
                                    </form>

                                    <button type="button" onclick='openDeleteModal(@json($item))'
                                        class="text-xs font-medium text-rose-600 hover:text-rose-700 px-2.5 py-1.5 rounded-md bg-rose-50 hover:bg-rose-100 transition cursor-pointer">
                                        Hapus
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 px-6 text-center text-gray-400 text-sm">
                                    Tidak ada data Admin, Dokter, atau Petugas ditemukan. Klik <strong class="text-gray-600">+ Tambah Data Baru</strong> untuk menambahkan akun.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- 4. BAGIAN BAWAH -->
    <div class="flex justify-end items-center space-x-3 pt-10">
        <form action="{{ route('logout') }}" method="POST" class="inline">
            @csrf
            <button type="submit" class="bg-[#e2e8f0] hover:bg-slate-300 text-slate-700 text-sm font-medium px-5 py-3 rounded-lg transition text-center cursor-pointer">
                Kembali
            </button>
        </form>
        
        <a href="{{ route('dashboard') }}" class="bg-[#0ea5e9] hover:bg-[#0284c7] text-white text-sm font-semibold px-16 py-3 rounded-lg transition text-center">
            Simpan & Lanjutkan
        </a>
    </div>
</div>

<!-- MODAL TAMBAH AKUN BARU -->
<div id="modalTambah" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 px-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg p-6 space-y-4 relative max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between border-b border-gray-100 pb-3">
            <h3 class="font-bold text-gray-800 text-base">Tambah Akun Staf Baru</h3>
            <button type="button" onclick="closeModal()" class="text-gray-400 hover:text-gray-600 text-xl font-bold cursor-pointer">&times;</button>
        </div>

        <form action="{{ route('admin.staf.store') }}" method="POST" autocomplete="off" class="space-y-4">
            @csrf
            <div>
                <label class="block text-gray-500 text-[11px] font-bold uppercase tracking-wider mb-1.5">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" placeholder="Masukkan nama lengkap staf / dokter" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-sky-400 focus:bg-white transition" required>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-gray-500 text-[11px] font-bold uppercase tracking-wider mb-1.5">Username Login</label>
                    <input type="text" name="username" placeholder="Contoh: dokter_budi" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-sky-400 focus:bg-white transition" required>
                </div>
                <div>
                    <label class="block text-gray-500 text-[11px] font-bold uppercase tracking-wider mb-1.5">Password</label>
                    <input type="password" name="password" autocomplete="new-password" placeholder="Minimal 6 karakter" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-sky-400 focus:bg-white transition" required>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-gray-500 text-[11px] font-bold uppercase tracking-wider mb-1.5">Role / Jabatan</label>
                    <select name="role" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-sky-400 focus:bg-white transition" required>
                        <option value="petugas">Petugas</option>
                        <option value="dokter">Dokter</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div>
                    <label class="block text-gray-500 text-[11px] font-bold uppercase tracking-wider mb-1.5">Poli (Dokter)</label>
                    <input type="text" name="poli" placeholder="Poli Umum / Gigi" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-sky-400 focus:bg-white transition">
                </div>
                <div>
                    <label class="block text-gray-500 text-[11px] font-bold uppercase tracking-wider mb-1.5">Status Akun</label>
                    <select name="is_active" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-sky-400 focus:bg-white transition">
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>
            </div>

            <div class="flex justify-end space-x-3 pt-3 border-t border-gray-100">
                <button type="button" onclick="closeModal()" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-medium px-4 py-2 rounded-xl transition cursor-pointer">Batal</button>
                <button type="submit" class="bg-[#0ea5e9] hover:bg-[#0284c7] text-white text-sm font-medium px-5 py-2 rounded-xl shadow-md transition cursor-pointer">Simpan Akun</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDIT AKUN & STATUS -->
<div id="modalEdit" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 px-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg p-6 space-y-4 relative max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between border-b border-gray-100 pb-3">
            <h3 class="font-bold text-gray-800 text-base">Edit Akun Staf (<span id="edit_label_id" class="text-[#0ea5e9]"></span>)</h3>
            <button type="button" onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600 text-xl font-bold cursor-pointer">&times;</button>
        </div>

        <form id="formEdit" method="POST" autocomplete="off" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-gray-500 text-[11px] font-bold uppercase tracking-wider mb-1.5">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" id="edit_nama" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-sky-400 focus:bg-white transition" required>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-gray-500 text-[11px] font-bold uppercase tracking-wider mb-1.5">Username Login</label>
                    <input type="text" name="username" id="edit_username" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-sky-400 focus:bg-white transition" required>
                </div>
                <div>
                    <label class="block text-gray-500 text-[11px] font-bold uppercase tracking-wider mb-1.5">Password Baru (Opsional)</label>
                    <input type="password" name="password" id="edit_password" autocomplete="new-password" placeholder="Kosongkan jika tetap" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-sky-400 focus:bg-white transition">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-gray-500 text-[11px] font-bold uppercase tracking-wider mb-1.5">Role / Jabatan</label>
                    <select name="role" id="edit_role" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-sky-400 focus:bg-white transition" required>
                        <option value="petugas">Petugas</option>
                        <option value="dokter">Dokter</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div>
                    <label class="block text-gray-500 text-[11px] font-bold uppercase tracking-wider mb-1.5">Poli (Dokter)</label>
                    <input type="text" name="poli" id="edit_poli" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-sky-400 focus:bg-white transition">
                </div>
                <div>
                    <label class="block text-gray-500 text-[11px] font-bold uppercase tracking-wider mb-1.5">Status Akun</label>
                    <select name="is_active" id="edit_status" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-sky-400 focus:bg-white transition" required>
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>
            </div>

            <div class="flex justify-end space-x-3 pt-3 border-t border-gray-100">
                <button type="button" onclick="closeEditModal()" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-medium px-4 py-2 rounded-xl transition cursor-pointer">Batal</button>
                <button type="submit" class="bg-[#0ea5e9] hover:bg-[#0284c7] text-white text-sm font-medium px-5 py-2 rounded-xl shadow-md transition cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL KONFIRMASI HAPUS SATU AKUN -->
<div id="modalHapus" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 px-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6 space-y-4 relative">
        <div class="flex items-center justify-between border-b border-gray-100 pb-3">
            <h3 class="font-bold text-rose-600 text-base">Konfirmasi Hapus Akun</h3>
            <button type="button" onclick="closeDeleteModal()" class="text-gray-400 hover:text-gray-600 text-xl font-bold cursor-pointer">&times;</button>
        </div>
        <p class="text-sm text-gray-600">
            Apakah Anda yakin ingin menghapus akun <strong id="hapus_nama" class="text-gray-900"></strong> (<span id="hapus_username" class="font-mono text-xs"></span>)? Tindakan ini tidak dapat dibatalkan.
        </p>
        <form id="formHapus" method="POST" class="flex justify-end space-x-3 pt-3 border-t border-gray-100">
            @csrf
            @method('DELETE')
            <button type="button" onclick="closeDeleteModal()" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-medium px-4 py-2 rounded-xl transition cursor-pointer">Batal</button>
            <button type="submit" class="bg-rose-500 hover:bg-rose-600 text-white text-sm font-medium px-5 py-2 rounded-xl shadow-md transition cursor-pointer">Ya, Hapus Akun</button>
        </form>
    </div>
</div>

<!-- MODAL KONFIRMASI HAPUS SEMUA AKUN -->
<div id="modalHapusSemua" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 px-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6 space-y-4 relative">
        <div class="flex items-center justify-between border-b border-gray-100 pb-3">
            <h3 class="font-bold text-rose-600 text-base">Peringatan Hapus Semua Data</h3>
            <button type="button" onclick="closeDeleteAllModal()" class="text-gray-400 hover:text-gray-600 text-xl font-bold cursor-pointer">&times;</button>
        </div>
        <p class="text-sm text-gray-600">
            Anda akan menghapus <strong>seluruh data akun Admin, Dokter, dan Petugas</strong> (kecuali akun Anda yang sedang login). Lanjutkan?
        </p>
        <form action="{{ route('admin.staf.destroyAll') }}" method="POST" class="flex justify-end space-x-3 pt-3 border-t border-gray-100">
            @csrf
            @method('DELETE')
            <button type="button" onclick="closeDeleteAllModal()" class="bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-medium px-4 py-2 rounded-xl transition cursor-pointer">Batal</button>
            <button type="submit" class="bg-rose-500 hover:bg-rose-600 text-white text-sm font-medium px-5 py-2 rounded-xl shadow-md transition cursor-pointer">Ya, Hapus Semua</button>
        </form>
    </div>
</div>

<!-- MODAL DETAIL AKUN -->
<div id="modalDetail" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 px-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6 space-y-4 relative">
        <div class="flex items-center justify-between border-b border-gray-100 pb-3">
            <h3 class="font-bold text-gray-800 text-base">Detail Informasi Akun</h3>
            <button type="button" onclick="closeDetailModal()" class="text-gray-400 hover:text-gray-600 text-xl font-bold cursor-pointer">&times;</button>
        </div>
        <div class="space-y-3 text-sm text-gray-700">
            <div class="flex justify-between border-b border-gray-100 pb-2">
                <span class="text-gray-400">ID Staf</span>
                <span id="det_nip" class="font-bold text-[#0ea5e9]"></span>
            </div>
            <div class="flex justify-between border-b border-gray-100 pb-2">
                <span class="text-gray-400">Nama Lengkap</span>
                <span id="det_nama" class="font-semibold"></span>
            </div>
            <div class="flex justify-between border-b border-gray-100 pb-2">
                <span class="text-gray-400">Username</span>
                <span id="det_username"></span>
            </div>
            <div class="flex justify-between border-b border-gray-100 pb-2">
                <span class="text-gray-400">Role / Jabatan</span>
                <span id="det_role" class="uppercase font-semibold"></span>
            </div>
            <div class="flex justify-between border-b border-gray-100 pb-2">
                <span class="text-gray-400">Poli</span>
                <span id="det_poli"></span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-400">Status Akun</span>
                <span id="det_status" class="uppercase font-bold"></span>
            </div>
        </div>
        <div class="flex justify-end pt-3 border-t border-gray-100">
            <button type="button" onclick="closeDetailModal()" class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium px-4 py-2 rounded-xl transition cursor-pointer">Tutup</button>
        </div>
    </div>
</div>

<!-- Script Modal -->
<script>
    function openModal() {
        document.getElementById('modalTambah').classList.remove('hidden');
        document.getElementById('modalTambah').classList.add('flex');
    }
    function closeModal() {
        document.getElementById('modalTambah').classList.remove('flex');
        document.getElementById('modalTambah').classList.add('hidden');
    }

    function openEditModal(user) {
        document.getElementById('formEdit').action = '/admin/staf/' + user.id_user;
        document.getElementById('edit_label_id').innerText = 'STF-' + String(user.id_user).padStart(4, '0');
        document.getElementById('edit_nama').value = user.nama_lengkap ?? '';
        document.getElementById('edit_username').value = user.username ?? '';
        document.getElementById('edit_password').value = '';
        document.getElementById('edit_role').value = user.role ?? 'petugas';
        document.getElementById('edit_poli').value = user.poli ?? '';
        document.getElementById('edit_status').value = user.is_active ? '1' : '0';
        document.getElementById('modalEdit').classList.remove('hidden');
        document.getElementById('modalEdit').classList.add('flex');
    }
    function closeEditModal() {
        document.getElementById('modalEdit').classList.remove('flex');
        document.getElementById('modalEdit').classList.add('hidden');
    }

    function openDeleteModal(user) {
        document.getElementById('formHapus').action = '/admin/staf/' + user.id_user;
        document.getElementById('hapus_nama').innerText = user.nama_lengkap ?? '-';
        document.getElementById('hapus_username').innerText = user.username ?? '-';
        document.getElementById('modalHapus').classList.remove('hidden');
        document.getElementById('modalHapus').classList.add('flex');
    }
    function closeDeleteModal() {
        document.getElementById('modalHapus').classList.remove('flex');
        document.getElementById('modalHapus').classList.add('hidden');
    }

    function openDeleteAllModal() {
        document.getElementById('modalHapusSemua').classList.remove('hidden');
        document.getElementById('modalHapusSemua').classList.add('flex');
    }
    function closeDeleteAllModal() {
        document.getElementById('modalHapusSemua').classList.remove('flex');
        document.getElementById('modalHapusSemua').classList.add('hidden');
    }

    function openDetailModal(user) {
        document.getElementById('det_nip').innerText = 'STF-' + String(user.id_user).padStart(4, '0');
        document.getElementById('det_nama').innerText = user.nama_lengkap ?? '-';
        document.getElementById('det_username').innerText = user.username ?? '-';
        document.getElementById('det_role').innerText = user.role ?? '-';
        document.getElementById('det_poli').innerText = user.poli ?? '-';
        document.getElementById('det_status').innerText = user.is_active ? 'AKTIF' : 'NONAKTIF';
        document.getElementById('modalDetail').classList.remove('hidden');
        document.getElementById('modalDetail').classList.add('flex');
    }
    function closeDetailModal() {
        document.getElementById('modalDetail').classList.remove('flex');
        document.getElementById('modalDetail').classList.add('hidden');
    }
</script>
@endsection
