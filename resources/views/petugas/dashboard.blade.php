@extends('layout.app')

@section('content')
<div class="space-y-6">

    {{-- Header Dashboard Petugas --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
        <div>
            <h1 class="text-base font-bold text-slate-800">Dashboard Petugas Pendaftaran & Antrian</h1>
            <p class="text-xs text-slate-400">Kelola pendaftaran pasien (manual / impor CSV) dan masukkan pasien ke antrian poli dokter</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('petugas.pasien.create') }}"
               class="bg-[#0ea5e9] hover:bg-[#0284c7] text-white text-xs font-semibold px-4 py-2.5 rounded-xl shadow-xs transition">
                + Daftarkan Pasien Baru
            </a>
            <a href="{{ route('petugas.pasien.index') }}"
               class="bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-4 py-2.5 rounded-xl transition">
                Data Semua Pasien
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl text-sm">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl text-sm">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl text-sm">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- TAMBAHAN: Card Impor Data Pasien dari File CSV (pasien.csv) --}}
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-3">
            <div>
                <h2 class="text-sm font-bold text-slate-800">Impor Data Pasien dari CSV</h2>
                <p class="text-[11px] text-slate-400">Otomatis menggabungkan NIK ganda, menyeragamkan format tanggal lahir (DD/MM/YYYY, YYYY-MM-DD, DD-MM-YYYY), dan merapikan nama.</p>
            </div>
            <span class="text-[11px] bg-sky-50 text-[#0ea5e9] font-semibold px-3 py-1 rounded-lg">Format: .csv</span>
        </div>
        <form action="{{ route('petugas.pasien.importCsv') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
            @csrf
            <div class="sm:col-span-2">
                <label class="block text-gray-500 text-[11px] font-bold uppercase mb-1">Pilih File pasien.csv</label>
                <input type="file" name="files_csv[]" accept=".csv,.txt" required
                       class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-sm file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#0ea5e9] file:text-white hover:file:bg-[#0284c7]" multiple>
            </div>
            <div>
                <button type="submit"
                        class="w-full bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold px-4 py-2.5 rounded-xl transition cursor-pointer">
                    Impor Pasien CSV
                </button>
            </div>
        </form>
    </div>

    {{-- Form Cepat: Masukkan Pasien ke Antrian Poli Hari Ini (Otomatis Muncul di Dashboard Dokter) --}}
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
        <h2 class="text-sm font-bold text-slate-800 mb-3">Daftarkan Pasien ke Antrian Poli Hari Ini</h2>
        <form action="{{ route('petugas.antrian.store') }}" method="POST" autocomplete="off" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            @csrf
            <div>
                <label class="block text-gray-500 text-[11px] font-bold uppercase mb-1">Pilih Pasien</label>
                <select name="pasien_id" autocomplete="off" required class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-sm">
                    <option value="">-- Pilih Pasien / No. RM --</option>
                    @foreach(($pasiens ?? []) as $p)
                        <option value="{{ $p->id }}" {{ request('pasien_id') == $p->id ? 'selected' : '' }}>
                            {{ $p->no_rm }} - {{ $p->nama }} ({{ $p->jenis_pasien }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-gray-500 text-[11px] font-bold uppercase mb-1">Poli Tujuan</label>
                <select name="poli" autocomplete="off" required class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-sm">
    @php
        $poliTable = \Illuminate\Support\Facades\Schema::hasTable('polis') ? 'polis'
            : (\Illuminate\Support\Facades\Schema::hasTable('master_polis') ? 'master_polis'
            : (\Illuminate\Support\Facades\Schema::hasTable('poli') ? 'poli' : null));
        $colNamaPoli = ($poliTable && \Illuminate\Support\Facades\Schema::hasColumn($poliTable, 'nama_poli')) ? 'nama_poli' : 'nama';
        $daftarPoli = $poliTable
            ? \Illuminate\Support\Facades\DB::table($poliTable)->orderBy($colNamaPoli)->get()
            : collect();
    @endphp
    @forelse ($daftarPoli as $poli)
        <option value="{{ $poli->{$colNamaPoli} }}" {{ str_contains(strtolower($poli->{$colNamaPoli}), 'umum') ? 'selected' : '' }}>{{ $poli->{$colNamaPoli} }}</option>
    @empty
        <option value="Poli Umum" selected>Poli Umum</option>
        <option value="Poli Gigi">Poli Gigi</option>
    @endforelse
            </select>
            </div>
            <div>
                <label class="block text-gray-500 text-[11px] font-bold uppercase mb-1">Keluhan Singkat</label>
                <input type="text" name="keluhan" placeholder="Contoh: Demam & pusing (Wajib diisi)" required minlength="2" pattern=".*[^-\s].*" title="Keluhan wajib diisi dan tidak boleh kosong"
                       class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-sm">
            </div>
            <div>
                <button type="submit"
                        class="w-full bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2.5 rounded-xl transition cursor-pointer">
                    + Kirim ke Antrian Dokter
                </button>
            </div>
        </form>
    </div>

    {{-- Tabel Antrian Hari Ini --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-800">Daftar Antrian Poli Hari Ini</h2>
            <span class="text-xs text-slate-400">Total: {{ count($antrians ?? []) }} antrian</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 text-[11px] uppercase">
                        <th class="py-3 px-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Hasil &amp; Obat Dokter</th>
                        <th class="py-3 px-4">No. Antrian</th>
                        <th class="py-3 px-4">Pasien</th>
                        <th class="py-3 px-4">Poli</th>
                        <th class="py-3 px-4">Keluhan</th>
                        <th class="py-3 px-4">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse(($antrians ?? []) as $item)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 font-bold text-[#0ea5e9]">{{ $item->nomor_antrian ?? '-' }}</td>
                            <td class="py-3 px-4 font-medium text-slate-800">{{ $item->pasien->nama ?? $item->nama_pasien ?? '-' }}</td>
                            <td class="py-3 px-4">{{ $item->poli ?? '-' }}</td>
                            <td class="py-3 px-4 text-slate-500">{{ $item->keluhan ?? '-' }}</td>
                            <!-- START_BTN_HASIL_DOKTER -->
<td class="py-3.5 px-4 whitespace-nowrap">
    @php
        $resepList = json_decode($item->resep_data ?? '[]', true);
        if (!is_array($resepList)) $resepList = [];
        $sudahDiperiksa = !empty($item->diagnosis) || count($resepList) > 0 || in_array(strtolower($item->status ?? ''), ['diproses', 'diperiksa', 'menunggu_obat', 'selesai']);
        $obatSelesai = ($item->status_obat ?? '') === 'sudah_diserahkan' || strtolower($item->status ?? '') === 'selesai';
        $payloadHasil = base64_encode(json_encode([
            'id'            => $item->id,
            'nomor_antrian' => $item->nomor_antrian ?? '-',
            'nama_pasien'   => $item->pasien->nama ?? '-',
            'no_rm'         => $item->pasien->no_rm ?? '-',
            'poli'          => $item->poli ?? '-',
            'keluhan'       => $item->keluhan ?? '-',
            'diagnosis'     => $item->diagnosis ?? 'Belum ada catatan diagnosis dokter',
            'dokter'        => $item->dokter_pemeriksa ?? 'Dokter Poli',
            'status'        => $item->status ?? 'menunggu',
            'status_obat'   => $obatSelesai ? 'sudah_diserahkan' : 'siap_diserahkan',
            'petugas_obat'  => $item->petugas_obat ?? '-',
            'resep'         => $resepList,
            'serah_url'     => route('petugas.antrian.serahkan_obat', $item->id),
        ], JSON_UNESCAPED_UNICODE));
    @endphp

    <div class="flex flex-wrap items-center gap-1.5">
        @if($sudahDiperiksa)
            <button type="button"
                data-hasil="{{ $payloadHasil }}"
                onclick="bukaModalHasilDiagnosis(this)"
                class="inline-flex items-center gap-1.5 {{ $obatSelesai ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-sky-600 hover:bg-sky-700' }} text-white text-xs font-semibold px-3 py-1.5 rounded-lg shadow-xs transition cursor-pointer">
                <span>{{ $obatSelesai ? 'Obat Diterima Pasien' : 'Lihat Hasil & Obat Dokter' }}</span>
                @if(count($resepList) > 0)
                    <span class="bg-white/20 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full">{{ count($resepList) }} Obat</span>
                @endif
            </button>
        @else
            <span class="inline-flex items-center text-[11px] font-medium text-slate-400 bg-slate-100 px-2.5 py-1 rounded-md">
                Menunggu Pemeriksaan Dokter
            </span>
        @endif

        @if(Route::has('petugas.antrian.destroy'))
            <form action="{{ route('petugas.antrian.destroy', $item->id) }}" method="POST"
                  onsubmit="return confirm('Hapus antrian {{ $item->nomor_antrian ?? '' }} untuk dikoreksi?');"
                  class="inline">
                @csrf
                @method('DELETE')
                <button type="submit"
                    class="bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200 text-[11px] font-semibold px-2 py-1 rounded-lg transition cursor-pointer"
                    title="Hapus antrian jika keluhan/poli salah">
                    Hapus
                </button>
            </form>
        @endif
    </div>
</td>
<!-- END_BTN_HASIL_DOKTER -->
                        <td class="py-3 px-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700">
                                    {{ $item->status ?? 'Menunggu' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-xs text-slate-400">
                                Belum ada pasien di antrian hari ini. Impor <strong>pasien.csv</strong>, klik <strong>+ Daftarkan Pasien Baru</strong>, atau pilih pasien di atas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>



<!-- START_PANEL_OBAT_DOKTER -->
@php
    $daftarResepDokter = \App\Models\Antrian::with('pasien')
        ->whereDate('created_at', \Carbon\Carbon::today())
        ->where(function ($q) {
            $q->whereNotNull('diagnosis')
              ->orWhereNotNull('resep_data')
              ->orWhereIn('status', ['diproses', 'diperiksa', 'menunggu_obat', 'selesai']);
        })
        ->orderBy('updated_at', 'desc')
        ->get();
@endphp

<div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 mt-6">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <div>
            <h2 class="text-base font-bold text-slate-800">Penerimaan Resep &amp; Penyerahan Obat dari Dokter</h2>
            <p class="text-xs text-slate-500">Daftar diagnosis dokter dan obat terpotong stok FEFO yang siap diserahkan petugas kepada pasien.</p>
        </div>
        <span class="bg-sky-50 text-sky-700 border border-sky-200 text-xs font-semibold px-3 py-1 rounded-full">
            {{ $daftarResepDokter->count() }} Resep Terhubung
        </span>
    </div>

    @if($daftarResepDokter->isEmpty())
        <div class="text-center py-6 text-xs text-slate-400 bg-slate-50 rounded-xl border border-dashed border-slate-200">
            Belum ada hasil diagnosis &amp; resep obat yang dikirimkan oleh dokter hari ini.
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-400 uppercase font-semibold">
                        <th class="py-3 px-3">No. Antrian</th>
                        <th class="py-3 px-3">Pasien &amp; Poli</th>
                        <th class="py-3 px-3">Dokter &amp; Diagnosis</th>
                        <th class="py-3 px-3">Obat &amp; Batch FEFO</th>
                        <th class="py-3 px-3">Status Obat</th>
                        <th class="py-3 px-3 text-right">Aksi Petugas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($daftarResepDokter as $rx)
                        @php
                            $itemsRx = json_decode($rx->resep_data ?? '[]', true);
                            if (!is_array($itemsRx)) $itemsRx = [];
                            $isDelivered = ($rx->status_obat ?? '') === 'sudah_diserahkan' || strtolower($rx->status ?? '') === 'selesai';
                            $payloadRx = base64_encode(json_encode([
                                'id'            => $rx->id,
                                'nomor_antrian' => $rx->nomor_antrian ?? '-',
                                'nama_pasien'   => $rx->pasien->nama ?? '-',
                                'no_rm'         => $rx->pasien->no_rm ?? '-',
                                'poli'          => $rx->poli ?? '-',
                                'keluhan'       => $rx->keluhan ?? '-',
                                'diagnosis'     => $rx->diagnosis ?? '-',
                                'dokter'        => $rx->dokter_pemeriksa ?? 'Dokter Poli',
                                'status'        => $rx->status ?? 'diproses',
                                'status_obat'   => $isDelivered ? 'sudah_diserahkan' : 'siap_diserahkan',
                                'petugas_obat'  => $rx->petugas_obat ?? '-',
                                'resep'         => $itemsRx,
                                'serah_url'     => route('petugas.antrian.serahkan_obat', $rx->id),
                            ], JSON_UNESCAPED_UNICODE));
                        @endphp
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-3 px-3 font-bold text-sky-600">{{ $rx->nomor_antrian }}</td>
                            <td class="py-3 px-3">
                                <div class="font-semibold text-slate-800">{{ $rx->pasien->nama ?? '-' }}</div>
                                <div class="text-[11px] text-slate-400">{{ $rx->pasien->no_rm ?? '-' }} • {{ $rx->poli }}</div>
                            </td>
                            <td class="py-3 px-3">
                                <div class="text-[11px] font-semibold text-slate-500">{{ $rx->dokter_pemeriksa ?? 'Dokter' }}</div>
                                <div class="font-medium text-slate-800">{{ $rx->diagnosis ?? '-' }}</div>
                            </td>
                            <td class="py-3 px-3">
                                @forelse($itemsRx as $ob)
                                    <div class="mb-1">
                                        <span class="font-semibold text-slate-800">{{ $ob['nama_obat'] ?? '-' }}</span>
                                        <span class="text-sky-700 font-mono font-bold">({{ $ob['jumlah'] ?? 1 }} {{ $ob['satuan'] ?? '' }})</span>
                                        <span class="text-slate-500">• {{ $ob['aturan'] ?? '-' }}</span>
                                        <div class="text-[10px] font-mono text-emerald-700">Batch FEFO: {{ $ob['batch_fefo'] ?? '-' }}</div>
                                    </div>
                                @empty
                                    <span class="text-slate-400">Tanpa resep obat</span>
                                @endforelse
                            </td>
                            <td class="py-3 px-3">
                                @if($isDelivered)
                                    <span class="inline-flex items-center bg-emerald-100 text-emerald-700 text-[11px] font-semibold px-2.5 py-1 rounded-full">
                                        Obat Diterima Pasien
                                    </span>
                                @else
                                    <span class="inline-flex items-center bg-amber-100 text-amber-700 text-[11px] font-semibold px-2.5 py-1 rounded-full">
                                        Siap Diserahkan
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right whitespace-nowrap">
                                <button type="button"
                                    data-hasil="{{ $payloadRx }}"
                                    onclick="bukaModalHasilDiagnosis(this)"
                                    class="inline-flex items-center gap-1 {{ $isDelivered ? 'bg-slate-700 hover:bg-slate-800' : 'bg-sky-600 hover:bg-sky-700' }} text-white text-xs font-semibold px-3 py-1.5 rounded-lg shadow-xs cursor-pointer">
                                    {{ $isDelivered ? 'Detail Penyerahan' : 'Lihat & Serahkan Obat' }}
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
<!-- END_PANEL_OBAT_DOKTER -->

<!-- MODAL HASIL DARI DIAGNOSIS & RESEP DOKTER -->
<div id="modalHasilDiagnosisResep" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-2xl w-full overflow-hidden">
        <div class="bg-sky-600 px-6 py-4 flex items-center justify-between text-white">
            <div>
                <h3 class="text-sm font-bold uppercase tracking-wide">Hasil Diagnosis &amp; Penerimaan Obat Pasien</h3>
                <p id="hdrSubInfo" class="text-xs text-sky-100 mt-0.5">-</p>
            </div>
            <button type="button" onclick="tutupModalHasilDiagnosis()" class="text-white/80 hover:text-white text-xl font-bold cursor-pointer">&times;</button>
        </div>

        <div class="p-6 space-y-4 max-h-[75vh] overflow-y-auto text-sm">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-slate-50 border border-slate-200/80 rounded-xl p-4">
                <div>
                    <div class="text-[11px] font-bold uppercase text-slate-400">Keluhan Pasien</div>
                    <div id="hdrKeluhan" class="text-slate-700 font-medium mt-0.5">-</div>
                </div>
                <div>
                    <div class="text-[11px] font-bold uppercase text-slate-400">Diagnosis Dokter</div>
                    <div id="hdrDiagnosis" class="text-slate-900 font-bold mt-0.5">-</div>
                </div>
            </div>

            <div>
                <div class="text-xs font-bold uppercase text-slate-500 mb-2">Rincian Obat dari Dokter (Stok Batch FEFO Otomatis Terpotong)</div>
                <div class="border border-slate-200 rounded-xl overflow-hidden">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
                                <th class="py-2.5 px-3">Nama Obat</th>
                                <th class="py-2.5 px-3">Jumlah</th>
                                <th class="py-2.5 px-3">Aturan Pakai</th>
                                <th class="py-2.5 px-3">Batch FEFO</th>
                                <th class="py-2.5 px-3 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody id="hdrResepBody" class="divide-y divide-slate-100 text-slate-700">
                        </tbody>
                        <tfoot>
                            <tr class="bg-slate-50 font-bold text-slate-800 border-t border-slate-200">
                                <td colspan="4" class="py-2.5 px-3 text-right">Total Biaya Obat:</td>
                                <td id="hdrTotalBiaya" class="py-2.5 px-3 text-right font-mono text-sky-700">Rp 0</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div id="hdrStatusBanner" class="hidden rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs text-emerald-800 font-medium">
            </div>
        </div>

        <div class="bg-slate-50 border-t border-slate-200 px-6 py-3.5 flex flex-wrap items-center justify-between gap-2">
            <button type="button" onclick="tutupModalHasilDiagnosis()"
                class="bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-semibold px-4 py-2 rounded-lg cursor-pointer">
                Tutup
            </button>

            <form id="hdrSelesaiForm" method="POST" class="inline">
                @csrf
                <button type="submit" id="hdrBtnSerahkan"
                    class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-4 py-2 rounded-lg shadow-xs cursor-pointer">
                    Konfirmasi Obat Diterima Pasien &amp; Selesai
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function bukaModalHasilDiagnosis(btn) {
    const raw = btn.getAttribute('data-hasil');
    const jsonStr = new TextDecoder().decode(Uint8Array.from(atob(raw), c => c.charCodeAt(0)));
    const data = JSON.parse(jsonStr);

    document.getElementById('hdrSubInfo').textContent =
        data.nomor_antrian + ' • ' + data.nama_pasien + ' (' + data.no_rm + ') • ' + data.poli + ' • Pemeriksa: ' + data.dokter;
    document.getElementById('hdrKeluhan').textContent = data.keluhan || '-';
    document.getElementById('hdrDiagnosis').textContent = data.diagnosis || 'Belum ada catatan diagnosis dokter';
    document.getElementById('hdrSelesaiForm').action = data.serah_url;

    const banner = document.getElementById('hdrStatusBanner');
    const btnSerah = document.getElementById('hdrBtnSerahkan');
    if (data.status_obat === 'sudah_diserahkan') {
        banner.classList.remove('hidden');
        banner.textContent = 'Obat sudah diserahkan kepada pasien oleh ' + (data.petugas_obat || 'Petugas') + ' dan status telah tersinkron ke Dokter.';
        btnSerah.textContent = 'Sudah Diserahkan (Tandai Ulang Selesai)';
    } else {
        banner.classList.add('hidden');
        btnSerah.textContent = 'Konfirmasi Obat Diterima Pasien & Selesai';
    }

    const tbody = document.getElementById('hdrResepBody');
    tbody.innerHTML = '';
    let total = 0;

    if (!data.resep || data.resep.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="py-4 px-3 text-center text-slate-400">Tidak ada resep obat yang dikirimkan dokter.</td></tr>';
    } else {
        data.resep.forEach(item => {
            const sub = Number(item.subtotal || 0);
            total += sub;
            const tr = document.createElement('tr');
            tr.innerHTML =
                '<td class="py-2.5 px-3 font-semibold text-slate-800">' + (item.nama_obat || '-') + '</td>' +
                '<td class="py-2.5 px-3 font-mono font-bold text-sky-700">' + (item.jumlah || 1) + ' ' + (item.satuan || '') + '</td>' +
                '<td class="py-2.5 px-3">' + (item.aturan || '-') + '</td>' +
                '<td class="py-2.5 px-3 text-[11px] font-mono text-emerald-700">' + (item.batch_fefo || '-') + '</td>' +
                '<td class="py-2.5 px-3 text-right font-mono">Rp ' + sub.toLocaleString('id-ID') + '</td>';
            tbody.appendChild(tr);
        });
    }

    document.getElementById('hdrTotalBiaya').textContent = 'Rp ' + total.toLocaleString('id-ID');

    const modal = document.getElementById('modalHasilDiagnosisResep');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function tutupModalHasilDiagnosis() {
    const modal = document.getElementById('modalHasilDiagnosisResep');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>
@endsection

@section('content')
<div class="space-y-6">

    {{-- Header Dashboard Petugas --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
        <div>
            <h1 class="text-base font-bold text-slate-800">Dashboard Petugas Pendaftaran & Antrian</h1>
            <p class="text-xs text-slate-400">Kelola pendaftaran pasien (manual / impor CSV) dan masukkan pasien ke antrian poli dokter</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('petugas.pasien.create') }}"
               class="bg-[#0ea5e9] hover:bg-[#0284c7] text-white text-xs font-semibold px-4 py-2.5 rounded-xl shadow-xs transition">
                + Daftarkan Pasien Baru
            </a>
            <a href="{{ route('petugas.pasien.index') }}"
               class="bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold px-4 py-2.5 rounded-xl transition">
                Data Semua Pasien
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl text-sm">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl text-sm">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl text-sm">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- TAMBAHAN: Card Impor Data Pasien dari File CSV (pasien.csv) --}}
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-3">
            <div>
                <h2 class="text-sm font-bold text-slate-800">Impor Data Pasien dari CSV</h2>
                <p class="text-[11px] text-slate-400">Otomatis menggabungkan NIK ganda, menyeragamkan format tanggal lahir (DD/MM/YYYY, YYYY-MM-DD, DD-MM-YYYY), dan merapikan nama.</p>
            </div>
            <span class="text-[11px] bg-sky-50 text-[#0ea5e9] font-semibold px-3 py-1 rounded-lg">Format: .csv</span>
        </div>
        <form action="{{ route('petugas.pasien.importCsv') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
            @csrf
            <div class="sm:col-span-2">
                <label class="block text-gray-500 text-[11px] font-bold uppercase mb-1">Pilih File pasien.csv</label>
                <input type="file" name="files_csv[]" accept=".csv,.txt" required
                       class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-sm file:mr-3 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#0ea5e9] file:text-white hover:file:bg-[#0284c7]" multiple>
            </div>
            <div>
                <button type="submit"
                        class="w-full bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold px-4 py-2.5 rounded-xl transition cursor-pointer">
                    Impor Pasien CSV
                </button>
            </div>
        </form>
    </div>

    {{-- Form Cepat: Masukkan Pasien ke Antrian Poli Hari Ini (Otomatis Muncul di Dashboard Dokter) --}}
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
        <h2 class="text-sm font-bold text-slate-800 mb-3">Daftarkan Pasien ke Antrian Poli Hari Ini</h2>
        <form action="{{ route('petugas.antrian.store') }}" method="POST" autocomplete="off" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            @csrf
            <div>
                <label class="block text-gray-500 text-[11px] font-bold uppercase mb-1">Pilih Pasien</label>
                <select name="pasien_id" autocomplete="off" required class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-sm">
                    <option value="">-- Pilih Pasien / No. RM --</option>
                    @foreach(($pasiens ?? []) as $p)
                        <option value="{{ $p->id }}" {{ request('pasien_id') == $p->id ? 'selected' : '' }}>
                            {{ $p->no_rm }} - {{ $p->nama }} ({{ $p->jenis_pasien }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-gray-500 text-[11px] font-bold uppercase mb-1">Poli Tujuan</label>
                <select name="poli" autocomplete="off" required class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-sm">
    @php
        $poliTable = \Illuminate\Support\Facades\Schema::hasTable('polis') ? 'polis'
            : (\Illuminate\Support\Facades\Schema::hasTable('master_polis') ? 'master_polis'
            : (\Illuminate\Support\Facades\Schema::hasTable('poli') ? 'poli' : null));
        $colNamaPoli = ($poliTable && \Illuminate\Support\Facades\Schema::hasColumn($poliTable, 'nama_poli')) ? 'nama_poli' : 'nama';
        $daftarPoli = $poliTable
            ? \Illuminate\Support\Facades\DB::table($poliTable)->orderBy($colNamaPoli)->get()
            : collect();
    @endphp
    @forelse ($daftarPoli as $poli)
        <option value="{{ $poli->{$colNamaPoli} }}" {{ str_contains(strtolower($poli->{$colNamaPoli}), 'umum') ? 'selected' : '' }}>{{ $poli->{$colNamaPoli} }}</option>
    @empty
        <option value="Poli Umum">Poli Umum</option>
        <option value="Poli Gigi">Poli Gigi</option>
    @endforelse
            </select>
            </div>
            <div>
                <label class="block text-gray-500 text-[11px] font-bold uppercase mb-1">Keluhan Singkat</label>
                <input type="text" name="keluhan" placeholder="Contoh: Demam & pusing (Wajib diisi)" required minlength="2" pattern=".*[^-\s].*" title="Keluhan wajib diisi dan tidak boleh kosong"
                       class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2.5 text-sm">
            </div>
            <div>
                <button type="submit"
                        class="w-full bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2.5 rounded-xl transition cursor-pointer">
                    + Kirim ke Antrian Dokter
                </button>
            </div>
        </form>
    </div>

    {{-- Tabel Antrian Hari Ini --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-800">Daftar Antrian Poli Hari Ini</h2>
            <span class="text-xs text-slate-400">Total: {{ count($antrians ?? []) }} antrian</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 text-[11px] uppercase">
                        <th class="py-3 px-4">No. Antrian</th>
                        <th class="py-3 px-4">Pasien</th>
                        <th class="py-3 px-4">Poli</th>
                        <th class="py-3 px-4">Keluhan</th>
                        <th class="py-3 px-4">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse(($antrians ?? []) as $item)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-4 font-bold text-[#0ea5e9]">{{ $item->nomor_antrian ?? '-' }}</td>
                            <td class="py-3 px-4 font-medium text-slate-800">{{ $item->pasien->nama ?? $item->nama_pasien ?? '-' }}</td>
                            <td class="py-3 px-4">{{ $item->poli ?? '-' }}</td>
                            <td class="py-3 px-4 text-slate-500">{{ $item->keluhan ?? '-' }}</td>
                            <td class="py-3 px-4">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700">
                                    {{ $item->status ?? 'Menunggu' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-xs text-slate-400">
                                Belum ada pasien di antrian hari ini. Impor <strong>pasien.csv</strong>, klik <strong>+ Daftarkan Pasien Baru</strong>, atau pilih pasien di atas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection