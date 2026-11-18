@extends('layout.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">CRUD Data Master Pasien</h1>
            <p class="text-sm text-gray-500">Tambah, cari, ubah, dan hapus data pasien klinik</p>
        </div>
        <a href="{{ route('petugas.dashboard') }}" class="inline-flex items-center px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-medium rounded-lg transition">
            &larr; Kembali ke Dashboard
        </a>
    </div>

    @if (session('success'))
        <div class="mb-4 p-4 bg-green-50 border border-green-200 text-green-700 rounded-lg text-sm">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Form Create Pasien -->
        <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-200 h-fit">
            <h2 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Registrasi Pasien Baru</h2>
            <form action="{{ route('petugas.pasien.store') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label>
                    <input type="text" name="nama" value="{{ old('nama') }}" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" required>
                </div>
                <div class="mb-3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">NIK (16 Digit)</label>
                    <input type="text" name="nik" value="{{ old('nik') }}" maxlength="16" minlength="16" pattern="\d{16}" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" required>
                </div>
                <div class="mb-3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Jenis Kelamin</label>
                    <select name="jenis_kelamin" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" required>
                        <option value="">Pilih...</option>
                        <option value="L" {{ old('jenis_kelamin') == 'L' ? 'selected' : '' }}>Laki-laki</option>
                        <option value="P" {{ old('jenis_kelamin') == 'P' ? 'selected' : '' }}>Perempuan</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Lahir</label>
                    <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" required>
                </div>
                <div class="mb-3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nomor Telepon</label>
                    <input type="text" name="telepon" value="{{ old('telepon') }}" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" required>
                </div>
                <div class="mb-3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Jenis Pasien</label>
                    <select name="jenis_pasien" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" required>
                        <option value="Umum" {{ old('jenis_pasien') == 'Umum' ? 'selected' : '' }}>Umum</option>
                        <option value="BPJS" {{ old('jenis_pasien') == 'BPJS' ? 'selected' : '' }}>BPJS</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Alamat</label>
                    <textarea name="alamat" rows="2" class="w-full border border-gray-300 rounded px-3 py-2 text-sm">{{ old('alamat') }}</textarea>
                </div>
                <button type="submit" class="w-full bg-blue-600 text-white font-semibold py-2 rounded hover:bg-blue-700 text-sm transition">
                    Simpan &amp; Daftar Pasien
                </button>
            </form>
        </div>

        <!-- Tabel Read, Update, Delete Pasien -->
        <div class="lg:col-span-2 bg-white p-5 rounded-xl shadow-sm border border-gray-200">
            <form action="{{ route('petugas.pasien.index') }}" method="GET" class="mb-4 flex gap-2">
                <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari nama, NIK, atau No. RM..." class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700 transition">Cari</button>
                @if (!empty($search))
                    <a href="{{ route('petugas.pasien.index') }}" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-200 transition">Reset</a>
                @endif
            </form>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-2 text-left font-medium text-gray-600">No. RM</th>
                            <th class="px-3 py-2 text-left font-medium text-gray-600">Nama Pasien</th>
                            <th class="px-3 py-2 text-left font-medium text-gray-600">NIK</th>
                            <th class="px-3 py-2 text-left font-medium text-gray-600">L/P</th>
                            <th class="px-3 py-2 text-left font-medium text-gray-600">Penjamin</th>
                            <th class="px-3 py-2 text-center font-medium text-gray-600">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($pasiens as $pasien)
                            <tr class="hover:bg-gray-50">
                                <td class="px-3 py-2 font-semibold text-blue-600 whitespace-nowrap">{{ $pasien->no_rm }}</td>
                                <td class="px-3 py-2 font-medium text-gray-800">{{ $pasien->nama }}</td>
                                <td class="px-3 py-2 text-gray-600">{{ $pasien->nik }}</td>
                                <td class="px-3 py-2 text-gray-600">{{ $pasien->jenis_kelamin === 'P' ? 'P' : 'L' }}</td>
                                <td class="px-3 py-2">
                                    <span class="px-2 py-1 text-xs font-medium rounded {{ $pasien->jenis_pasien === 'BPJS' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800' }}">
                                        {{ $pasien->jenis_pasien ?? 'Umum' }}
                                    </span>
                                </td>
                                <td class="px-3 py-2 text-center whitespace-nowrap space-x-2">
                                    <button type="button"
                                        onclick="bukaModalEditPasien({{ $pasien->id }}, '{{ addslashes($pasien->nama) }}', '{{ $pasien->nik }}', '{{ $pasien->jenis_kelamin === 'P' ? 'P' : 'L' }}', '{{ $pasien->tanggal_lahir ?? '' }}', '{{ addslashes($pasien->telepon ?? $pasien->no_hp ?? '') }}', '{{ $pasien->jenis_pasien ?? 'Umum' }}', '{{ addslashes($pasien->alamat ?? '') }}')"
                                        class="text-amber-600 hover:text-amber-800 text-xs font-semibold">
                                        Edit
                                    </button>
                                    <form action="{{ route('petugas.pasien.destroy', $pasien->id) }}" method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus data pasien ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-800 text-xs font-semibold">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-gray-500">Belum ada data pasien ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $pasiens->withQueryString()->links() }}
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Pasien -->
<div id="modalEditPasien" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
        <div class="flex justify-between items-center border-b pb-3 mb-4">
            <h3 class="text-base font-bold text-gray-900">Edit Data Pasien</h3>
            <button type="button" onclick="tutupModalEditPasien()" class="text-gray-400 hover:text-gray-700 font-bold text-xl">&times;</button>
        </div>
        <form id="formEditPasien" method="POST" class="space-y-3">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">Nama Lengkap</label>
                <input type="text" id="edit_p_nama" name="nama" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">NIK (16 Digit)</label>
                <input type="text" id="edit_p_nik" name="nik" maxlength="16" minlength="16" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Jenis Kelamin</label>
                    <select id="edit_p_jk" name="jenis_kelamin" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Tanggal Lahir</label>
                    <input type="date" id="edit_p_tgl" name="tanggal_lahir" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Nomor Telepon</label>
                    <input type="text" id="edit_p_telp" name="telepon" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Penjamin</label>
                    <select id="edit_p_jenis" name="jenis_pasien" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        <option value="Umum">Umum</option>
                        <option value="BPJS">BPJS</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">Alamat</label>
                <textarea id="edit_p_alamat" name="alamat" rows="2" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t">
                <button type="button" onclick="tutupModalEditPasien()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
function bukaModalEditPasien(id, nama, nik, jk, tgl, telp, jenis, alamat) {
    document.getElementById('formEditPasien').action = `/petugas/pasien/${id}`;
    document.getElementById('edit_p_nama').value = nama;
    document.getElementById('edit_p_nik').value = nik;
    document.getElementById('edit_p_jk').value = jk;
    document.getElementById('edit_p_tgl').value = tgl;
    document.getElementById('edit_p_telp').value = telp;
    document.getElementById('edit_p_jenis').value = jenis;
    document.getElementById('edit_p_alamat').value = alamat;
    const modal = document.getElementById('modalEditPasien');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}
function tutupModalEditPasien() {
    const modal = document.getElementById('modalEditPasien');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>
@endsection
