@extends('layout.app')

@section('content')
@php
    $activeTab = request('tab', 'antrian');
@endphp

<div class="space-y-5">

    <!-- 1. BARIS ATAS: Judul Halaman & Kotak Info Poli (UMUM / BPJS) -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-base font-bold text-slate-800">
                @if($activeTab === 'pasien')
                    Daftar Data Pasien (Umum & BPJS)
                @elseif($activeTab === 'obat')
                    Stok Batch Obat Klinik
                @else
                    Antrian Pemeriksaan Poli
                @endif
            </h1>
            <p class="text-xs text-slate-400">
                Dokter: <span class="font-semibold text-slate-600">{{ auth()->user()->nama_lengkap ?? '-' }}</span>
            </p>
        </div>

        <!-- Kotak Info Poli Kanan Atas -->
        <div class="bg-sky-50 border border-sky-200 text-[#0ea5e9] text-xs font-semibold px-4 py-2.5 rounded-lg uppercase">
            Poli {{ auth()->user()->poli ?? 'UMUM & BPJS' }} &bull; {{ now()->translatedFormat('d M Y') }}
        </div>
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-lg text-sm">
            {{ session('success') }}
        </div>
    @endif

    <!-- 2. BARIS KONTROL: Pencarian (Kiri), Filter Poli UMUM/BPJS & Status (Tengah), Tombol Aksi Biru (Kanan) -->
    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
        <div class="flex flex-1 flex-wrap items-center gap-3 max-w-3xl">
            <!-- Input Pencarian -->
            <input type="text" id="searchTableInput" onkeyup="filterActiveTable()"
                placeholder="{{ $activeTab === 'obat' ? 'Cari nama obat atau kode batch...' : ($activeTab === 'pasien' ? 'Cari nama pasien, No. RM, atau No. BPJS...' : 'Cari no. antrian atau nama pasien...') }}"
                class="flex-1 min-w-[200px] bg-white border border-slate-200 rounded-lg px-4 py-2 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#0ea5e9] transition">

            <!-- Filter Poli / Jenis Pasien (UMUM / BPJS) -->
            @if($activeTab !== 'obat')
                <select id="filterPoliSelect" onchange="filterActiveTable()"
                    class="w-40 bg-white border border-slate-200 rounded-lg px-3 py-2 text-sm text-slate-600 focus:outline-none focus:ring-2 focus:ring-[#0ea5e9] transition">
                    <option value="">Semua Poli</option>
                    <option value="umum">UMUM</option>
                    <option value="bpjs">BPJS</option>
                </select>
            @endif

            <!-- Filter Status -->
            <select id="filterStatusSelect" onchange="filterActiveTable()"
                class="w-44 bg-white border border-slate-200 rounded-lg px-3 py-2 text-sm text-slate-600 focus:outline-none focus:ring-2 focus:ring-[#0ea5e9] transition">
                @if($activeTab === 'obat')
                    <option value="">Semua Stok</option>
                    <option value="tersedia">Tersedia</option>
                    <option value="menipis">Menipis</option>
                    <option value="habis">Habis</option>
                @elseif($activeTab === 'pasien')
                    <option value="">Semua Gender</option>
                    <option value="laki">Laki-laki</option>
                    <option value="perempuan">Perempuan</option>
                @else
                    <option value="">Semua Status</option>
                    <option value="menunggu">Menunggu</option>
                    <option value="diperiksa">Diperiksa</option>
                    <option value="selesai">Selesai</option>
                @endif
            </select>
        </div>

        <!-- Tombol Aksi Biru di Kanan -->
        <div class="flex items-center gap-2">
            @if($activeTab === 'obat')
                <a href="{{ route('dokter.antrian_poli') }}"
                   class="bg-[#0ea5e9] hover:bg-[#0284c7] text-white text-xs font-semibold px-5 py-2.5 rounded-lg shadow-xs transition text-center">
                    Kembali ke Antrian
                </a>
            @else
                <a href="{{ route('dokter.antrian_poli', ['tab' => 'obat']) }}"
                   class="bg-[#0ea5e9] hover:bg-[#0284c7] text-white text-xs font-semibold px-5 py-2.5 rounded-lg shadow-xs transition text-center">
                    Cek Stok Batch Obat
                </a>
            @endif
        </div>
    </div>

    <!-- 3. TABEL UTAMA -->
    <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">

            @if($activeTab === 'obat')
                <!-- TABEL STOK BATCH OBAT -->
                <table class="w-full text-left border-collapse" id="mainDokterTable">
                    <thead>
                        <tr class="bg-gray-50 text-gray-400 text-[11px] font-bold uppercase tracking-wide border-b border-gray-100">
                            <th class="py-3.5 px-6">Batch</th>
                            <th class="py-3.5 px-6">Nama Obat</th>
                            <th class="py-3.5 px-6">Jenis / Satuan</th>
                            <th class="py-3.5 px-6">Kedaluwarsa</th>
                            <th class="py-3.5 px-6 text-right">Sisa Stok</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm text-gray-700">
                        @forelse($obat ?? [] as $itemObat)
                            @php
                                $stok = (int) ($itemObat->stok ?? 0);
                                $isLow = $stok <= 10;
                            @endphp
                            <tr class="transition data-row {{ $isLow ? 'bg-rose-50/40 hover:bg-rose-50/70' : 'hover:bg-slate-50/80' }}">
                                <td class="py-3.5 px-6 font-mono text-xs font-bold text-[#0ea5e9] whitespace-nowrap">
                                    {{ $itemObat->no_batch ?? $itemObat->kode_batch ?? $itemObat->kode_obat ?? 'BCH-' . str_pad($loop->iteration, 4, '0', STR_PAD_LEFT) }}
                                </td>
                                <td class="py-3.5 px-6 font-semibold text-gray-800">
                                    {{ $itemObat->nama_obat ?? '-' }}
                                </td>
                                <td class="py-3.5 px-6 text-xs text-gray-500">
                                    {{ $itemObat->jenis_obat ?? $itemObat->kategori ?? 'Umum' }}
                                    {{ !empty($itemObat->satuan) ? '(' . $itemObat->satuan . ')' : '' }}
                                </td>
                                <td class="py-3.5 px-6 text-xs text-gray-500 whitespace-nowrap">
                                    {{ $itemObat->tanggal_kadaluarsa ?? $itemObat->expired_date ?? '-' }}
                                </td>
                                <td class="py-3.5 px-6 text-right whitespace-nowrap">
                                    @if($stok <= 0)
                                        <span class="bg-rose-50 border border-rose-200 text-rose-600 text-xs font-semibold px-3 py-1 rounded-md">
                                            Habis (0)
                                        </span>
                                    @elseif($stok <= 10)
                                        <span class="bg-rose-50 border border-rose-200 text-rose-600 text-xs font-semibold px-3 py-1 rounded-md">
                                            Menipis ({{ $stok }})
                                        </span>
                                    @else
                                        <span class="bg-slate-100 text-slate-700 text-xs font-semibold px-3 py-1 rounded-md">
                                            Tersedia ({{ $stok }})
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 px-6 text-center text-gray-400 text-sm">
                                    Data stok batch obat belum tersedia.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

            @elseif($activeTab === 'pasien')
                <!-- TABEL DATA PASIEN (UMUM & BPJS) -->
                <table class="w-full text-left border-collapse" id="mainDokterTable">
                    <thead>
                        <tr class="bg-gray-50 text-gray-400 text-[11px] font-bold uppercase tracking-wide border-b border-gray-100">
                            <th class="py-3.5 px-6">No. Rekam Medis</th>
                            <th class="py-3.5 px-6">Nama Pasien</th>
                            <th class="py-3.5 px-6">Poli / Jaminan</th>
                            <th class="py-3.5 px-6">Jenis Kelamin</th>
                            <th class="py-3.5 px-6">No. Telepon</th>
                            <th class="py-3.5 px-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm text-gray-700">
                        @forelse($pasien ?? [] as $p)
                            @php
                                $jenisPasien = strtoupper($p->poli ?? $p->jenis_pasien ?? $p->kategori_pasien ?? 'UMUM');
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition data-row">
                                <td class="py-3.5 px-6 font-mono text-xs font-bold text-[#0ea5e9] whitespace-nowrap">
                                    {{ $p->no_rm ?? 'RM-' . str_pad($p->id_pasien ?? $p->id ?? $loop->iteration, 4, '0', STR_PAD_LEFT) }}
                                </td>
                                <td class="py-3.5 px-6">
                                    <div class="font-semibold text-gray-800">{{ $p->nama_pasien ?? $p->nama ?? '-' }}</div>
                                    @if(!empty($p->no_bpjs))
                                        <div class="text-[11px] font-mono text-emerald-600">BPJS: {{ $p->no_bpjs }}</div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-6 whitespace-nowrap">
                                    @if(str_contains($jenisPasien, 'BPJS'))
                                        <span class="bg-emerald-50 text-emerald-700 text-xs font-bold px-2.5 py-1 rounded-md uppercase">BPJS</span>
                                    @else
                                        <span class="bg-sky-50 text-sky-700 text-xs font-bold px-2.5 py-1 rounded-md uppercase">UMUM</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-6 text-xs text-gray-600">
                                    {{ $p->jenis_kelamin ?? '-' }}
                                </td>
                                <td class="py-3.5 px-6 text-xs text-gray-600">
                                    {{ $p->no_hp ?? $p->no_telp ?? '-' }}
                                </td>
                                <td class="py-3.5 px-6 text-right whitespace-nowrap">
                                    <a href="{{ url('/dokter/riwayat-pasien/' . ($p->id_pasien ?? $p->id ?? $loop->iteration)) }}"
                                       class="inline-block bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-3 py-1 rounded-md transition">
                                        Riwayat Medis
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 px-6 text-center text-gray-400 text-sm">
                                    Data pasien UMUM & BPJS belum tersedia.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

            @else
                <!-- TABEL ANTRIAN POLI (UMUM & BPJS) -->
                <table class="w-full text-left border-collapse" id="mainDokterTable">
                    <thead>
                        <tr class="bg-gray-50 text-gray-400 text-[11px] font-bold uppercase tracking-wide border-b border-gray-100">
                            <th class="py-3.5 px-6">No. Antrian</th>
                            <th class="py-3.5 px-6">Nama Pasien</th>
                            <th class="py-3.5 px-6">Poli</th>
                            <th class="py-3.5 px-6">Keluhan</th>
                            <th class="py-3.5 px-6">Status</th>
                            <th class="py-3.5 px-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm text-gray-700">
                        @forelse($antrian ?? [] as $row)
                            @php
                                $status = strtolower($row->status ?? 'menunggu');
                                $poliRow = strtoupper($row->poli ?? $row->jenis_pasien ?? 'UMUM');
                            @endphp
                            <tr class="transition data-row {{ $status === 'diperiksa' ? 'bg-rose-50/40 hover:bg-rose-50/70' : 'hover:bg-slate-50/80' }}">
                                <td class="py-3.5 px-6 font-bold text-[#0ea5e9] whitespace-nowrap">
                                    {{ $row->no_antrian ?? (str_contains($poliRow, 'BPJS') ? 'B-' : 'U-') . str_pad($loop->iteration, 3, '0', STR_PAD_LEFT) }}
                                </td>
                                <td class="py-3.5 px-6 font-semibold text-gray-800">
                                    {{ $row->nama_pasien ?? $row->pasien->nama_pasien ?? '-' }}
                                </td>
                                <td class="py-3.5 px-6 whitespace-nowrap">
                                    @if(str_contains($poliRow, 'BPJS'))
                                        <span class="bg-emerald-50 text-emerald-700 text-xs font-bold px-2.5 py-1 rounded-md uppercase">BPJS</span>
                                    @else
                                        <span class="bg-sky-50 text-sky-700 text-xs font-bold px-2.5 py-1 rounded-md uppercase">UMUM</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-6 text-xs text-gray-600">
                                    {{ $row->keluhan ?? '-' }}
                                </td>
                                <td class="py-3.5 px-6 whitespace-nowrap">
                                    @if($status === 'selesai')
                                        <span class="bg-slate-100 text-slate-600 text-xs font-semibold px-3 py-1 rounded-md">Selesai</span>
                                    @elseif($status === 'diperiksa')
                                        <span class="bg-rose-50 border border-rose-200 text-rose-600 text-xs font-semibold px-3 py-1 rounded-md">Diperiksa</span>
                                    @else
                                        <span class="bg-slate-100 text-slate-700 text-xs font-semibold px-3 py-1 rounded-md">Menunggu</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-6 text-right whitespace-nowrap">
                                    @if($status !== 'selesai')
                                        <a href="{{ url('/dokter/rekam-medis/' . ($row->id_kunjungan ?? $row->id ?? $loop->iteration)) }}"
                                           class="inline-block bg-slate-100 hover:bg-[#0ea5e9] text-slate-700 hover:text-white text-xs font-semibold px-3.5 py-1 rounded-md transition">
                                            Periksa
                                        </a>
                                    @else
                                        <span class="bg-slate-100 text-slate-400 text-xs font-medium px-3.5 py-1 rounded-md">Selesai</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 px-6 text-center text-gray-400 text-sm">
                                    Belum ada antrian pasien poli UMUM maupun BPJS hari ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @endif

        </div>
    </div>

    <!-- 4. BARIS BAWAH: Panel Ringkasan -->
    <div class="bg-white rounded-xl border border-slate-200/80 px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500">
        <span>
            Total Antrian: <strong class="text-slate-700">{{ count($antrian ?? []) }}</strong> &bull;
            Total Pasien: <strong class="text-slate-700">{{ count($pasien ?? []) }}</strong> &bull;
            Item Batch Obat: <strong class="text-slate-700">{{ count($obat ?? []) }}</strong>
        </span>
        <span class="text-slate-400">Klinik Pratama Sehat Bersama &bull; Poli UMUM & BPJS</span>
    </div>

</div>

<!-- Script Pencarian & Filter Langsung (Termasuk Filter Poli UMUM / BPJS) -->
<script>
    function filterActiveTable() {
        const keyword = document.getElementById('searchTableInput').value.toLowerCase().trim();
        const poliEl = document.getElementById('filterPoliSelect');
        const poliVal = poliEl ? poliEl.value.toLowerCase().trim() : '';
        const filterVal = document.getElementById('filterStatusSelect').value.toLowerCase().trim();
        const rows = document.querySelectorAll('#mainDokterTable .data-row');

        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            const matchSearch = keyword === '' || text.includes(keyword);
            const matchPoli = poliVal === '' || text.includes(poliVal);
            const matchFilter = filterVal === '' || text.includes(filterVal);

            if (matchSearch && matchPoli && matchFilter) {
                row.classList.remove('hidden');
            } else {
                row.classList.add('hidden');
            }
        });
    }
</script>
@endsection