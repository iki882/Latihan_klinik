@extends('layout.app')

@section('content')
<div class="max-w-2xl mx-auto space-y-5">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-base font-bold text-slate-800">Formulir Pendaftaran Pasien Baru</h1>
            <p class="text-xs text-slate-400">Nomor Rekam Medis (RM-000001) dibuat otomatis setelah disimpan</p>
        </div>
        <a href="{{ route('petugas.pasien.index') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-3 py-2 rounded-lg transition">
            &larr; Daftar Pasien
        </a>
    </div>

    @if ($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl text-sm">
            <ul class="list-disc list-inside">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- PERBAIKAN: Memperbaiki typo class "broder" menjadi "border" --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">
        <form action="{{ route('petugas.pasien.store') }}" method="POST" class="space-y-4">
            @csrf

            {{-- PERBAIKAN: Memperbaiki typo "sm-grid-cols-2" menjadi "sm:grid-cols-2" --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-gray-500 text-[11px] font-bold uppercase mb-1">NIK Wajib 16 Angka</label>
                    <input type="text" name="nik" value="{{ old('nik') }}" maxlength="16" minlength="16" pattern="\d{16}" placeholder="3204xxxxxxxxxxxx" required
                        class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm outline-none focus:ring-2 focus:ring-[#0ea5e9]">
                </div>
                <div>
                    <label class="block text-gray-500 text-[11px] font-bold uppercase mb-1">Nama Lengkap Pasien</label>
                    <input type="text" name="nama" value="{{ old('nama') }}" placeholder="Nama Lengkap" required
                        class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm outline-none focus:ring-2 focus:ring-[#0ea5e9]">
                </div>
            </div>

            {{-- PERBAIKAN: Memisahkan Jenis Kelamin, menambahkan Tanggal Lahir (wajib di controller), dan Jenis Pasien (Umum/BPJS) --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-gray-500 text-[11px] font-bold uppercase mb-1">Jenis Kelamin</label>
                    <select name="jenis_kelamin" required class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm outline-none focus:ring-2 focus:ring-[#0ea5e9]">
                        <option value="Laki-laki" {{ old('jenis_kelamin') === 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                        <option value="Perempuan" {{ old('jenis_kelamin') === 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                    </select>
                </div>
                <div>
                    <label class="block text-gray-500 text-[11px] font-bold uppercase mb-1">Tanggal Lahir</label>
                    <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" required
                        class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm outline-none focus:ring-2 focus:ring-[#0ea5e9]">
                </div>
                <div>
                    <label class="block text-gray-500 text-[11px] font-bold uppercase mb-1">Jenis Pasien</label>
                    <select name="jenis_pasien" required class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm outline-none focus:ring-2 focus:ring-[#0ea5e9]">
                        <option value="Umum" {{ old('jenis_pasien') === 'Umum' ? 'selected' : '' }}>Umum</option>
                        <option value="BPJS" {{ old('jenis_pasien') === 'BPJS' ? 'selected' : '' }}>BPJS</option>
                    </select>
                </div>
            </div>

            {{-- PERBAIKAN: Memperbaiki class input no_hp dan huruf kecil pada name="password_sementara" --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-gray-500 text-[11px] font-bold uppercase mb-1">No. HP / WhatsApp</label>
                    <input type="text" name="no_hp" value="{{ old('no_hp') }}" placeholder="08xxxxxxxxxx"
                        class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm outline-none focus:ring-2 focus:ring-[#0ea5e9]">
                </div>
                <div>
                    <label class="block text-gray-500 text-[11px] font-bold uppercase mb-1">Password Sementara (Minimal 8 Karakter)</label>
                    <input type="text" name="password_sementara" value="{{ old('password_sementara', 'Pasien123!') }}" minlength="8" required
                        class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm outline-none focus:ring-2 focus:ring-[#0ea5e9]">
                </div>
            </div>

            <div>
                <label class="block text-gray-500 text-[11px] font-bold uppercase mb-1">Alamat Lengkap</label>
                <textarea name="alamat" rows="2" placeholder="Alamat tempat tinggal pasien..."
                    class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm outline-none focus:ring-2 focus:ring-[#0ea5e9]">{{ old('alamat') }}</textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                <a href="{{ route('petugas.dashboard') }}" class="bg-gray-200 hover:bg-gray-300 text-gray-700 text-sm px-4 py-2.5 rounded-xl transition">
                    Batal
                </a>
                {{-- PERBAIKAN: Mengubah teks tombol submit dari "Kembali" menjadi "Simpan Data Pasien" --}}
                <button type="submit" class="bg-[#0ea5e9] hover:bg-[#0284c7] text-white text-sm font-semibold px-6 py-2.5 rounded-xl shadow-xs transition cursor-pointer">
                    Simpan Data Pasien
                </button>
            </div>
        </form>
    </div>

</div>
@endsection