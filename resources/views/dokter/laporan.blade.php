@extends('layout.app')

@section('content')
<div class="space-y-5">

    <!-- 1. BARIS ATAS: Judul & Filter Periode -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-base font-bold text-slate-800">Laporan Kunjungan, Stok & Pendapatan Klinik</h1>
            <p class="text-xs text-slate-400">
                Akses Khusus Dokter &bull; Periode:
                <span class="font-semibold text-slate-600">
                    {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} – {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}
                </span>
            </p>
        </div>

        <form action="{{ route('dokter.laporan') }}" method="GET" class="flex flex-wrap items-center gap-2">
            <input type="date" name="start_date" value="{{ $startDate }}"
                class="bg-white border border-slate-200 rounded-lg px-3 py-1.5 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#0ea5e9]">
            <span class="text-xs text-slate-400">s/d</span>
            <input type="date" name="end_date" value="{{ $endDate }}"
                class="bg-white border border-slate-200 rounded-lg px-3 py-1.5 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#0ea5e9]">
            <button type="submit"
                class="bg-[#0ea5e9] hover:bg-[#0284c7] text-white text-xs font-semibold px-4 py-2 rounded-lg transition cursor-pointer">
                Filter Laporan
            </button>
            <button type="button" onclick="window.print()"
                class="bg-slate-700 hover:bg-slate-800 text-white text-xs font-semibold px-4 py-2 rounded-lg transition cursor-pointer">
                Cetak
            </button>
        </form>
    </div>

    <!-- 2. RINGKASAN KARTU STATISTIK -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200/80 p-4">
            <p class="text-[11px] font-bold uppercase text-slate-400">Kunjungan Poli Umum</p>
            <p class="text-xl font-bold text-slate-800 mt-1">{{ $kunjunganUmum }} <span class="text-xs font-normal text-slate-400">kunjungan</span></p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200/80 p-4">
            <p class="text-[11px] font-bold uppercase text-slate-400">Kunjungan Poli Gigi</p>
            <p class="text-xl font-bold text-slate-800 mt-1">{{ $kunjunganGigi }} <span class="text-xs font-normal text-slate-400">kunjungan</span></p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200/80 p-4">
            <p class="text-[11px] font-bold uppercase text-slate-400">Sisa Stok Obat Valid</p>
            <p class="text-xl font-bold text-[#0ea5e9] mt-1">{{ $totalStokObat }} <span class="text-xs font-normal text-slate-400">unit</span></p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200/80 p-4">
            <p class="text-[11px] font-bold uppercase text-slate-400">Pendapatan (Status Selesai)</p>
            <p class="text-xl font-bold text-emerald-600 mt-1">Rp{{ number_format($totalPendapatan, 0, ',', '.') }}</p>
        </div>
    </div>

    <!-- 3. TABEL RINCIAN PENDAPATAN KUNJUNGAN SELESAI -->
    <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-xs font-bold uppercase tracking-wide text-slate-700">Rincian Pendapatan Kunjungan (Status Selesai)</h2>
            <span class="text-[11px] text-slate-400">Umum Rp50.000 &bull; Gigi Rp100.000 &bull; BPJS Konsultasi Rp0 (Obat tetap dihitung)</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 text-gray-400 text-[11px] font-bold uppercase tracking-wide border-b border-gray-100">
                        <th class="py-3 px-6">Tanggal Kunjungan</th>
                        <th class="py-3 px-6">No. Antrian</th>
                        <th class="py-3 px-6">Nama Pasien</th>
                        <th class="py-3 px-6">Poli</th>
                        <th class="py-3 px-6">Jenis</th>
                        <th class="py-3 px-6 text-right">Konsultasi</th>
                        <th class="py-3 px-6 text-right">Obat Diserahkan</th>
                        <th class="py-3 px-6 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm text-gray-700">
                    @forelse($transaksiSelesai as $trx)
                        @php
                            $konsultasi = (int) ($trx->biaya_konsultasi ?? 0);
                            $obatBayar = (int) ($trx->biaya_obat ?? 0);
                            $subtotal = $konsultasi + $obatBayar;
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3 px-6 text-xs text-gray-500 whitespace-nowrap">
                                {{ \Carbon\Carbon::parse($trx->created_at)->format('d/m/Y') }}
                            </td>
                            <td class="py-3 px-6 font-mono text-xs font-bold text-[#0ea5e9]">
                                {{ $trx->no_antrian ?? '-' }}
                            </td>
                            <td class="py-3 px-6 font-semibold text-gray-800">
                                {{ $trx->nama_pasien ?? $trx->pasien->nama ?? '-' }}
                            </td>
                            <td class="py-3 px-6 text-xs font-semibold text-gray-700">
                                {{ ucfirst(strtolower($trx->poli ?? 'Umum')) }}
                            </td>
                            <td class="py-3 px-6">
                                @if(str_contains(strtoupper($trx->jenis_pasien ?? ''), 'BPJS'))
                                    <span class="bg-emerald-50 text-emerald-700 text-[11px] font-bold px-2 py-0.5 rounded uppercase">BPJS</span>
                                @else
                                    <span class="bg-sky-50 text-sky-700 text-[11px] font-bold px-2 py-0.5 rounded uppercase">UMUM</span>
                                @endif
                            </td>
                            <td class="py-3 px-6 text-right text-xs">Rp{{ number_format($konsultasi, 0, ',', '.') }}</td>
                            <td class="py-3 px-6 text-right text-xs">Rp{{ number_format($obatBayar, 0, ',', '.') }}</td>
                            <td class="py-3 px-6 text-right font-semibold text-gray-800">Rp{{ number_format($subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 px-6 text-center text-gray-400 text-sm">
                                Belum ada kunjungan berstatus Selesai pada periode tanggal ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 4. TABEL RINGKASAN STOK OBAT -->
    <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-xs font-bold uppercase tracking-wide text-slate-700">Laporan Sisa Stok Obat & Batch</h2>
            <a href="{{ route('dokter.antrian_poli', ['tab' => 'obat']) }}" class="text-xs font-semibold text-[#0ea5e9] hover:underline">
                Lihat Detail Batch FEFO &rarr;
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 text-gray-400 text-[11px] font-bold uppercase tracking-wide border-b border-gray-100">
                        <th class="py-3 px-6">Kode / Batch</th>
                        <th class="py-3 px-6">Nama Obat</th>
                        <th class="py-3 px-6">Satuan</th>
                        <th class="py-3 px-6">Kedaluwarsa</th>
                        <th class="py-3 px-6 text-right">Harga Jual</th>
                        <th class="py-3 px-6 text-right">Sisa Stok</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm text-gray-700">
                    @forelse($daftarObat as $o)
                        @php
                            $exp = $o->tanggal_kedaluwarsa ?? $o->tanggal_kadaluarsa ?? null;
                            $expired = $exp && \Carbon\Carbon::parse($exp)->startOfDay()->lt(now()->startOfDay());
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition {{ $expired ? 'bg-rose-50/40' : '' }}">
                            <td class="py-3 px-6 font-mono text-xs text-[#0ea5e9]">{{ $o->nomor_batch ?? $o->no_batch ?? $o->kode_obat ?? '-' }}</td>
                            <td class="py-3 px-6 font-semibold text-gray-800">{{ $o->nama_obat ?? $o->obat->nama_obat ?? '-' }}</td>
                            <td class="py-3 px-6 text-xs text-gray-500">{{ $o->satuan ?? $o->obat->satuan ?? '-' }}</td>
                            <td class="py-3 px-6 text-xs {{ $expired ? 'text-rose-600 font-bold' : 'text-gray-500' }}">
                                {{ $exp ? \Carbon\Carbon::parse($exp)->format('d/m/Y') : '-' }}
                                @if($expired) (Kedaluwarsa) @endif
                            </td>
                            <td class="py-3 px-6 text-right text-xs">
                                {{ !empty($o->harga_jual) ? 'Rp' . number_format($o->harga_jual, 0, ',', '.') : 'Belum diisi' }}
                            </td>
                            <td class="py-3 px-6 text-right font-semibold">{{ $o->stok ?? $o->jumlah ?? 0 }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 px-6 text-center text-gray-400 text-sm">
                                Data stok obat belum tersedia.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
