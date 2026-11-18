@extends('layout.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <!-- Header -->
    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-gray-900">Riwayat Rekam Medis Pasien</h1>
            <p class="text-sm text-gray-500">Catatan pemeriksaan, diagnosis, tindakan, dan resep obat pasien</p>
        </div>
        <a href="{{ route('dokter.antrian_poli') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold rounded-xl transition w-fit">
            &larr; Kembali ke Antrian Poli
        </a>
    </div>

    <!-- Pilih Pasien -->
    <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100">
        <label class="block text-xs font-bold text-gray-600 mb-2">Pilih Pasien untuk Melihat Riwayat Pemeriksaan</label>
        <select onchange="if(this.value) window.location.href='/dokter/riwayat-pasien/' + this.value"
                class="w-full md:w-1/2 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm bg-white focus:ring-2 focus:ring-sky-500">
            <option value="">-- Pilih Pasien --</option>
            @foreach ($pasiens as $p)
                <option value="{{ $p->id }}" {{ ($pasien && $pasien->id == $p->id) ? 'selected' : '' }}>
                    {{ $p->no_rm ?? 'RM-' . $p->id }} - {{ $p->nama }} (NIK: {{ $p->nik ?? '-' }})
                </option>
            @endforeach
        </select>
    </div>

    @if ($pasien)
        <!-- Kartu Identitas Pasien -->
        <div class="bg-sky-50/70 border border-sky-200 p-5 rounded-2xl grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
            <div>
                <span class="block text-xs text-gray-500">No. Rekam Medis</span>
                <span class="font-bold text-sky-700">{{ $pasien->no_rm ?? '-' }}</span>
            </div>
            <div>
                <span class="block text-xs text-gray-500">Nama Lengkap</span>
                <span class="font-bold text-gray-900">{{ $pasien->nama }}</span>
            </div>
            <div>
                <span class="block text-xs text-gray-500">NIK / Penjamin</span>
                <span class="font-semibold text-gray-800">{{ $pasien->nik ?? '-' }} ({{ $pasien->jenis_pasien ?? 'Umum' }})</span>
            </div>
            <div>
                <span class="block text-xs text-gray-500">Jenis Kelamin / Tgl Lahir</span>
                <span class="font-semibold text-gray-800">{{ ($pasien->jenis_kelamin ?? '') === 'P' ? 'Perempuan' : 'Laki-laki' }} / {{ $pasien->tanggal_lahir ?? '-' }}</span>
            </div>
        </div>

        <!-- Daftar Riwayat Kunjungan -->
        <div class="space-y-4">
            @forelse ($riwayats as $rm)
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b pb-3 gap-2">
                        <span class="text-xs font-bold px-3 py-1 rounded-full bg-sky-100 text-sky-800 w-fit">
                            Kunjungan: {{ \Carbon\Carbon::parse($rm->created_at)->format('d M Y, H:i') }}
                        </span>
                        <span class="text-xs text-gray-400">ID Rekam Medis #{{ $rm->id }}</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                        <div>
                            <p class="text-xs font-bold text-gray-500 uppercase">Keluhan / Anamnesis</p>
                            <p class="text-gray-800 mt-1">{{ $rm->keluhan ?? $rm->anamnesis ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-gray-500 uppercase">Diagnosis</p>
                            <p class="font-semibold text-gray-900 mt-1">{{ $rm->diagnosis ?? $rm->diagnosa ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-gray-500 uppercase">Tindakan</p>
                            <p class="text-gray-800 mt-1">{{ $rm->tindakan ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-gray-500 uppercase">Catatan Dokter</p>
                            <p class="text-gray-800 mt-1">{{ $rm->catatan ?? '-' }}</p>
                        </div>
                    </div>

                    @if (isset($rm->daftar_obat) && $rm->daftar_obat->isNotEmpty())
                        <div class="pt-3 border-t">
                            <p class="text-xs font-bold text-gray-500 uppercase mb-2">Resep Obat Diberikan</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($rm->daftar_obat as $obat)
                                    <span class="px-3 py-1 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-xs font-medium">
                                        {{ $obat->nama_obat ?? 'Obat #' . $obat->obat_id }} ({{ $obat->jumlah ?? 1 }} {{ $obat->satuan ?? '' }}) — {{ $obat->aturan_pakai ?? $obat->dosis ?? 'Sesuai anjuran' }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @empty
                <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-100 text-center text-gray-400 text-sm">
                    Belum ada riwayat pemeriksaan untuk pasien <strong>{{ $pasien->nama }}</strong>.
                </div>
            @endforelse
        </div>
    @else
        <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-100 text-center text-gray-400 text-sm">
            Data pasien tidak ditemukan. Silakan pilih pasien pada dropdown di atas.
        </div>
    @endif
</div>
@endsection
