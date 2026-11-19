@extends('layout.app')

@section('content')
@php
    $activeTab = request('tab', 'antrian');
    $poliDokter = strtoupper(auth()->user()->poli ?? 'UMUM');
@endphp

<div class="space-y-5">

    <!-- 1. BARIS ATAS: Judul Halaman & Badge Poli Dokter -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-base font-bold text-slate-800">
                @if($activeTab === 'pasien')
                    Daftar Riwayat Pasien
                @elseif($activeTab === 'obat')
                    Stok Batch Obat Klinik (Urutan FEFO)
                @else
                    Antrian Pemeriksaan Poli {{ ucfirst(strtolower($poliDokter)) }}
                @endif
            </h1>
            <p class="text-xs text-slate-400">
                Dokter Pemeriksa: <span class="font-semibold text-slate-600">{{ auth()->user()->nama_lengkap ?? '-' }}</span>
            </p>
        </div>

        <div class="bg-sky-50 border border-sky-200 text-[#0ea5e9] text-xs font-semibold px-4 py-2.5 rounded-lg uppercase">
            POLI {{ $poliDokter }} &bull; {{ now()->translatedFormat('d M Y') }}
        </div>
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-lg text-sm">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-lg text-sm">
            {{ session('error') }}
        </div>
    @endif

    <!-- 2. BARIS KONTROL: Pencarian, Filter & Tombol Laporan -->
    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
        <div class="flex flex-1 flex-wrap items-center gap-3 max-w-3xl">
            <input type="text" id="searchTableInput" autocomplete="off" oninput="filterActiveTable()" onkeyup="filterActiveTable()"
                value="{{ request('search') }}"
                placeholder="{{ $activeTab === 'obat' ? 'Cari nama obat atau nomor batch...' : ($activeTab === 'pasien' ? 'Cari nama pasien, No. RM, atau NIK...' : 'Cari no. antrian (U-001/G-001), nama pasien, atau No. RM...') }}"
                class="flex-1 min-w-[230px] bg-white border border-slate-200 rounded-lg px-4 py-2 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#0ea5e9] transition">

            @if($activeTab === 'antrian')
                <select id="filterPoliSelect" autocomplete="off" onchange="window.location.href='{{ route('dokter.antrian_poli') }}?poli=' + this.value"
                    class="w-44 bg-white border border-slate-200 rounded-lg px-3 py-2 text-sm text-slate-600 focus:outline-none focus:ring-2 focus:ring-[#0ea5e9] transition">
                    <option value="mine" {{ request('poli', 'mine') === 'mine' ? 'selected' : '' }}>Poli Saya ({{ ucfirst(strtolower($poliDokter)) }})</option>
                    <option value="all" {{ request('poli') === 'all' ? 'selected' : '' }}>Semua Poli</option>
                    <option value="umum" {{ request('poli') === 'umum' ? 'selected' : '' }}>Poli Umum</option>
                    <option value="gigi" {{ request('poli') === 'gigi' ? 'selected' : '' }}>Poli Gigi</option>
                </select>

                <select id="filterJenisSelect" autocomplete="off" onchange="filterActiveTable()"
                    class="w-36 bg-white border border-slate-200 rounded-lg px-3 py-2 text-sm text-slate-600 focus:outline-none focus:ring-2 focus:ring-[#0ea5e9] transition">
                    <option value="">Semua Jenis</option>
                    <option value="umum">UMUM</option>
                    <option value="bpjs">BPJS</option>
                </select>
            @endif

            <select id="filterStatusSelect" autocomplete="off" onchange="filterActiveTable()"
                class="w-48 bg-white border border-slate-200 rounded-lg px-3 py-2 text-sm text-slate-600 focus:outline-none focus:ring-2 focus:ring-[#0ea5e9] transition">
                @if($activeTab === 'obat')
                    <option value="">Semua Kondisi Stok</option>
                    <option value="aman">Aman</option>
                    <option value="hampir kedaluwarsa">Hampir Kedaluwarsa</option>
                    <option value="kedaluwarsa">Kedaluwarsa</option>
                    <option value="habis">Habis</option>
                @elseif($activeTab === 'pasien')
                    <option value="">Semua Gender</option>
                    <option value="laki">Laki-laki</option>
                    <option value="perempuan">Perempuan</option>
                @else
                    <option value="">Semua Status</option>
                    <option value="menunggu">Menunggu</option>
                    <option value="diproses">Diproses</option>
                    <option value="selesai">Selesai</option>
                @endif
            </select>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('dokter.laporan') }}"
               class="bg-[#0ea5e9] hover:bg-[#0284c7] text-white text-xs font-semibold px-5 py-2.5 rounded-lg shadow-xs transition text-center">
                Buka Laporan Klinik
            </a>
        </div>
    </div>

    <!-- 3. TABEL UTAMA -->
    <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">

            @if($activeTab === 'obat')
                <table class="w-full text-left border-collapse" id="mainDokterTable">
                    <thead>
                        <tr class="bg-gray-50 text-gray-400 text-[11px] font-bold uppercase tracking-wide border-b border-gray-100">
                            <th class="py-3.5 px-6">Nomor Batch</th>
                            <th class="py-3.5 px-6">Nama Obat & Satuan</th>
                            <th class="py-3.5 px-6">Harga Jual</th>
                            <th class="py-3.5 px-6">Tanggal Kedaluwarsa</th>
                            <th class="py-3.5 px-6">Status Batch</th>
                            <th class="py-3.5 px-6 text-right">Sisa Stok</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm text-gray-700">
                        @forelse($obat ?? [] as $itemObat)
                            @php
                                $stok = (int) ($itemObat->stok ?? $itemObat->jumlah ?? 0);
                                $expDate = $itemObat->tanggal_kedaluwarsa ?? $itemObat->tanggal_kadaluarsa ?? $itemObat->expired_date ?? null;
                                $isExpired = $expDate && \Carbon\Carbon::parse($expDate)->startOfDay()->lt(now()->startOfDay());
                                $isNearExpired = !$isExpired && $expDate && \Carbon\Carbon::parse($expDate)->startOfDay()->lte(now()->addDays(30)->startOfDay());
                                $hargaJual = $itemObat->harga_jual ?? $itemObat->obat->harga_jual ?? null;
                            @endphp
                            <tr class="transition data-row {{ $isExpired ? 'bg-rose-50/50 hover:bg-rose-50' : ($isNearExpired ? 'bg-amber-50/40 hover:bg-amber-50/70' : 'hover:bg-slate-50/80') }}">
                                <td class="py-3.5 px-6 font-mono text-xs font-bold text-[#0ea5e9] whitespace-nowrap">
                                    {{ $itemObat->nomor_batch ?? $itemObat->no_batch ?? $itemObat->kode_batch ?? 'BATCH-' . str_pad($loop->iteration, 3, '0', STR_PAD_LEFT) }}
                                </td>
                                <td class="py-3.5 px-6">
                                    <div class="font-semibold text-gray-800">{{ $itemObat->nama_obat ?? $itemObat->obat->nama_obat ?? '-' }}</div>
                                    <div class="text-[11px] text-gray-400">Satuan: {{ $itemObat->satuan ?? $itemObat->obat->satuan ?? 'Tablet' }}</div>
                                </td>
                                <td class="py-3.5 px-6 text-xs text-gray-600 whitespace-nowrap">
                                    @if(!empty($hargaJual) && $hargaJual > 0)
                                        Rp{{ number_format($hargaJual, 0, ',', '.') }}
                                    @else
                                        <span class="text-rose-500 font-medium">Belum terisi</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-6 text-xs whitespace-nowrap {{ $isExpired ? 'text-rose-600 font-bold' : ($isNearExpired ? 'text-amber-700 font-semibold' : 'text-gray-600') }}">
                                    {{ $expDate ? \Carbon\Carbon::parse($expDate)->format('d M Y') : '-' }}
                                </td>
                                <td class="py-3.5 px-6 whitespace-nowrap">
                                    @if($isExpired)
                                        <span class="bg-rose-100 border border-rose-200 text-rose-700 text-[11px] font-bold px-2.5 py-1 rounded-md">Kedaluwarsa</span>
                                    @elseif($isNearExpired)
                                        <span class="bg-amber-100 border border-amber-200 text-amber-800 text-[11px] font-bold px-2.5 py-1 rounded-md">Hampir Kedaluwarsa</span>
                                    @elseif($stok <= 0)
                                        <span class="bg-slate-100 text-slate-500 text-[11px] font-bold px-2.5 py-1 rounded-md">Habis</span>
                                    @else
                                        <span class="bg-emerald-50 text-emerald-700 text-[11px] font-bold px-2.5 py-1 rounded-md">Aman</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-6 text-right font-bold whitespace-nowrap {{ $stok <= 5 ? 'text-rose-600' : 'text-slate-800' }}">
                                    {{ $stok }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 px-6 text-center text-gray-400 text-sm">
                                    Data stok batch obat belum tersedia.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

            @elseif($activeTab === 'pasien')
                <table class="w-full text-left border-collapse" id="mainDokterTable">
                    <thead>
                        <tr class="bg-gray-50 text-gray-400 text-[11px] font-bold uppercase tracking-wide border-b border-gray-100">
                            <th class="py-3.5 px-6">No. RM</th>
                            <th class="py-3.5 px-6">NIK</th>
                            <th class="py-3.5 px-6">Nama Pasien</th>
                            <th class="py-3.5 px-6">Jenis Kelamin</th>
                            <th class="py-3.5 px-6">Tanggal Lahir</th>
                            <th class="py-3.5 px-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm text-gray-700">
                        @forelse($pasien ?? [] as $p)
                            @php
                                $pasienId = $p->id_pasien ?? $p->id ?? $loop->iteration;
                                $namaPasien = $p->nama ?? $p->nama_pasien ?? '-';
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition data-row">
                                <td class="py-3.5 px-6 font-mono text-xs font-bold text-[#0ea5e9] whitespace-nowrap">
                                    {{ $p->no_rm ?? 'RM-' . str_pad($pasienId, 6, '0', STR_PAD_LEFT) }}
                                </td>
                                <td class="py-3.5 px-6 font-mono text-xs text-gray-500 whitespace-nowrap">{{ $p->nik ?? '-' }}</td>
                                <td class="py-3.5 px-6 font-semibold text-gray-800">{{ $namaPasien }}</td>
                                <td class="py-3.5 px-6 text-xs text-gray-600">{{ $p->jenis_kelamin ?? '-' }}</td>
                                <td class="py-3.5 px-6 text-xs text-gray-500 whitespace-nowrap">{{ $p->tanggal_lahir ?? '-' }}</td>
                                <td class="py-3.5 px-6 text-right whitespace-nowrap">
                                    <a href="{{ route('dokter.riwayat_pasien', $pasienId) }}"
                                       class="inline-block bg-sky-50 hover:bg-[#0ea5e9] text-[#0ea5e9] hover:text-white text-xs font-semibold px-3.5 py-1 rounded-md transition">
                                        Lihat Riwayat Medis
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 px-6 text-center text-gray-400 text-sm">
                                    Data pasien belum tersedia.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

            @else
                <!-- TABEL ANTRIAN POLI DOKTER -->
                <table class="w-full text-left border-collapse" id="mainDokterTable">
                    <thead>
                        <tr class="bg-gray-50 text-gray-400 text-[11px] font-bold uppercase tracking-wide border-b border-gray-100">
                            <th class="py-3.5 px-6">No. Antrian</th>
                            <th class="py-3.5 px-6">No. RM & Nama Pasien</th>
                            <th class="py-3.5 px-6">Jenis Pasien</th>
                            <th class="py-3.5 px-6">Keluhan</th>
                            <th class="py-3.5 px-6">Status Antrian (Edit)</th>
                            <th class="py-3.5 px-6 text-right">Aksi Pemeriksaan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm text-gray-700">
                        @forelse($antrian ?? [] as $row)
                            @php
                                $status = strtolower(trim($row->status ?? 'menunggu'));
                                $normalizedStatus = in_array($status, ['diproses', 'diperiksa', 'menunggu_obat', 'menunggu obat']) ? 'diproses' : ($status === 'selesai' ? 'selesai' : 'menunggu');
                                $jenisBayar = strtoupper($row->jenis_pasien ?? $row->kategori_pasien ?? 'UMUM');
                                $rowId = $row->id ?? $row->id_antrian ?? $loop->iteration;
                                $prefixAntrian = str_contains($poliDokter, 'GIGI') ? 'G-' : 'U-';
                                $nomorTampil = $row->nomor_antrian ?? $row->no_antrian ?? ($prefixAntrian . str_pad($loop->iteration, 3, '0', STR_PAD_LEFT));
                            @endphp
                            <tr class="transition data-row {{ $normalizedStatus === 'diproses' ? 'bg-amber-50/40 hover:bg-amber-50/70' : ($normalizedStatus === 'selesai' ? 'bg-emerald-50/30 hover:bg-emerald-50/60' : 'hover:bg-slate-50/80') }}"
                                data-status="{{ $normalizedStatus }}"
                                data-jenis="{{ strtolower($jenisBayar) }}">
                                <td class="py-3.5 px-6 font-mono font-bold text-[#0ea5e9] whitespace-nowrap">
                                    {{ $nomorTampil }}
                                </td>
                                <td class="py-3.5 px-6">
                                    <div class="font-semibold text-gray-800">
                                        {{ $row->nama_pasien ?? $row->pasien->nama ?? $row->pasien->nama_pasien ?? '-' }}
                                    </div>
                                    <div class="text-[11px] font-mono text-gray-400">
                                        {{ $row->no_rm ?? $row->pasien->no_rm ?? '-' }}
                                    </div>
                                </td>
                                <td class="py-3.5 px-6 whitespace-nowrap">
                                    @if(str_contains($jenisBayar, 'BPJS'))
                                        <span class="bg-emerald-50 text-emerald-700 text-xs font-bold px-2.5 py-1 rounded-md uppercase">BPJS</span>
                                    @else
                                        <span class="bg-sky-50 text-sky-700 text-xs font-bold px-2.5 py-1 rounded-md uppercase">UMUM</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-6 text-xs text-gray-600">
                                    {{ $row->keluhan ?: '-' }}
                                </td>
                                <td class="py-3.5 px-6 whitespace-nowrap">
                                    <form action="{{ route('dokter.antrian.update_status', $rowId) }}" method="POST" class="inline-flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" onchange="this.form.submit()"
                                            class="text-xs font-semibold px-3 py-1.5 rounded-lg border cursor-pointer focus:outline-none focus:ring-2 focus:ring-[#0ea5e9] {{ $normalizedStatus === 'selesai' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : ($normalizedStatus === 'diproses' ? 'bg-amber-50 border-amber-200 text-amber-700' : 'bg-slate-100 border-slate-200 text-slate-700') }}">
                                            <option value="menunggu" {{ $normalizedStatus === 'menunggu' ? 'selected' : '' }}>Menunggu</option>
                                            <option value="diproses" {{ $normalizedStatus === 'diproses' ? 'selected' : '' }}>Diproses</option>
                                            <option value="selesai" {{ $normalizedStatus === 'selesai' ? 'selected' : '' }}>Selesai</option>
                                        </select>
                                    </form>
                                </td>
                                <td class="py-3.5 px-6 text-right whitespace-nowrap space-x-1.5">
                                    <a href="{{ route('dokter.rekam_medis', $rowId) }}"
                                       class="inline-block bg-[#0ea5e9] hover:bg-[#0284c7] text-white text-xs font-semibold px-3.5 py-1.5 rounded-md transition">
                                        Isi Diagnosis & Resep
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 px-6 text-center text-gray-400 text-sm">
                                    Belum ada antrian pasien untuk Poli {{ ucfirst(strtolower($poliDokter)) }} hari ini.
@php $antrianPoliLain = \Illuminate\Support\Facades\DB::table('antrian')->whereDate('created_at', today())->get(); @endphp
@if($antrianPoliLain->count() > 0)
    <div class="mt-2 text-xs text-sky-600 font-medium">
        Terdapat {{ $antrianPoliLain->count() }} antrian aktif di poli lain ({{ $antrianPoliLain->pluck('poli')->unique()->implode(', ') }}). Pastikan Petugas memilih <strong>Poli {{ ucfirst(strtolower($poliDokter)) }}</strong> saat mendaftarkan pasien, atau <a href="{{ route('dokter.antrian_poli', ['poli' => 'all']) }}" class="underline font-bold hover:text-sky-800">klik di sini untuk tampilkan semua poli</a>.
    </div>
@endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @endif

        </div>
    </div>

    <!-- 4. BARIS BAWAH: Ringkasan -->
    <div class="bg-white rounded-xl border border-slate-200/80 px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500">
        <span>
            Antrian Poli {{ ucfirst(strtolower($poliDokter)) }}: <strong class="text-slate-700">{{ count($antrian ?? []) }}</strong> &bull;
            Total Pasien: <strong class="text-slate-700">{{ count($pasien ?? []) }}</strong> &bull;
            Total Batch Obat: <strong class="text-slate-700">{{ count($obat ?? []) }}</strong>
        </span>
        <span class="text-slate-400">Klinik Pratama Sehat Bersama</span>
    </div>

</div>

<script>
    function filterActiveTable() {
        const searchEl = document.getElementById('searchTableInput');
        const keyword = searchEl ? searchEl.value.toLowerCase().trim() : '';
        const jenisEl = document.getElementById('filterJenisSelect');
        const jenisVal = jenisEl ? jenisEl.value.toLowerCase().trim() : '';
        const statusEl = document.getElementById('filterStatusSelect');
        const filterVal = statusEl ? statusEl.value.toLowerCase().trim() : '';
        const rows = document.querySelectorAll('#mainDokterTable .data-row');

        rows.forEach(row => {
            const cells = Array.from(row.querySelectorAll('td'));
            const searchableText = cells.slice(0, 4).map(td => td.innerText.toLowerCase()).join(' ');
            const rowJenis = (row.dataset.jenis || searchableText).toLowerCase();
            const statusSelect = row.querySelector('select[name="status"]');
            const rowStatus = statusSelect ? statusSelect.value.toLowerCase() : (row.dataset.status || row.innerText.toLowerCase());

            const matchSearch = keyword === '' || searchableText.includes(keyword);
            const matchJenis  = jenisVal === '' || rowJenis.includes(jenisVal);
            const matchFilter = filterVal === '' || rowStatus.includes(filterVal);

            row.style.display = (matchSearch && matchJenis && matchFilter) ? '' : 'none';
        });
    }

    document.addEventListener('DOMContentLoaded', filterActiveTable);
</script>
@endsection