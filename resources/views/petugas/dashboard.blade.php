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
            <span class="text-[11px] bg-sky-50 text-[#0ea5e9] font-semibold px-3 py-1 rounded-lg" style="white-space:nowrap">Format: .csv</span>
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
                        <th class="py-3 px-4">No. Antrian</th>
                        <th class="py-3 px-4">Pasien</th>
                        <th class="py-3 px-4">Poli</th>
                        <th class="py-3 px-4">Keluhan</th>
                        <th class="py-3 px-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Hasil &amp; Obat Dokter</th>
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
            'serah_url'     => route('petugas.antrian.serahkan_obat', ($item->id ?? $antrian->id ?? $rx->id ?? 0)),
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
                                Belum ada pasien di antrian hari ini. Impor <strong>pasien.csv</strong>, klik <strong style="white-space:nowrap">+ Daftarkan Pasien Baru</strong>, atau pilih pasien di atas.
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


    <!-- CARD PENERIMAAN RESEP & PENYERAHAN OBAT DARI DOKTER -->
    @php
        $__resepHariIni = \Illuminate\Support\Facades\DB::table('antrian')
            ->leftJoin('pasiens', 'antrian.pasien_id', '=', 'pasiens.id')
            ->whereDate('antrian.created_at', now()->toDateString())
            ->where(function ($q) {
                $q->whereNotNull('antrian.diagnosis')
                  ->orWhereNotNull('antrian.resep_data')
                  ->orWhereIn('antrian.status', ['diproses', 'diperiksa', 'menunggu_obat', 'Menunggu Obat', 'selesai', 'Selesai']);
            })
            ->select(
                'antrian.*',
                \Illuminate\Support\Facades\DB::raw('COALESCE(pasiens.nama, "-") as nama_pasien'),
                \Illuminate\Support\Facades\DB::raw('COALESCE(pasiens.no_rm, "-") as no_rm')
            )
            ->orderBy('antrian.updated_at', 'desc')
            ->get();
    @endphp

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 mt-6 w-full">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
            <div>
                <h2 class="text-base font-bold text-slate-800">Penerimaan Resep &amp; Penyerahan Obat dari Dokter</h2>
                <p class="text-xs text-slate-500 mt-0.5">Daftar diagnosis dokter dan rincian obat terpotong stok batch FEFO yang siap diserahkan petugas kepada pasien.</p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-sky-50 text-sky-700 border border-sky-200 whitespace-nowrap self-start sm:self-auto">
                {{ $__resepHariIni->count() }} Resep Terhubung
            </span>
        </div>

        @if($__resepHariIni->isEmpty())
            <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/70 py-8 px-4 text-center text-xs text-slate-400">
                Belum ada hasil diagnosis &amp; resep obat yang dikirimkan oleh dokter hari ini.
            </div>
        @else
            <div class="space-y-4">
                @foreach($__resepHariIni as $rx)
                    @php
                        $rawResep = $rx->resep_data ?? ($rx->resep ?? null);
                        $items = is_string($rawResep) ? json_decode($rawResep, true) : (is_array($rawResep) ? $rawResep : []);
                        if (!is_array($items)) $items = [];
                        $totalBiaya = 0;
                        foreach ($items as $it) {
                            $qty = (float) ($it['jumlah'] ?? $it['qty'] ?? 1);
                            $harga = (float) ($it['harga'] ?? $it['harga_satuan'] ?? 0);
                            $sub = isset($it['subtotal']) ? (float) $it['subtotal'] : ($qty * $harga);
                            $totalBiaya += $sub;
                        }
                        $statusNorm = strtolower(trim((string) ($rx->status ?? '')));
                        $statusObatNorm = strtolower(trim((string) ($rx->status_obat ?? '')));
                        $isSelesai = in_array($statusNorm, ['selesai']) || in_array($statusObatNorm, ['obat diterima pasien', 'selesai']);
                    @endphp

                    <div class="rounded-xl border {{ $isSelesai ? 'border-emerald-200/80 bg-emerald-50/20' : 'border-slate-200 bg-slate-50/40' }} p-4">
                        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 pb-3 border-b border-slate-200/70">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-sky-100 text-sky-700">
                                    {{ $rx->nomor_antrian }}
                                </span>
                                <span class="font-bold text-sm text-slate-800">{{ $rx->nama_pasien }}</span>
                                <span class="text-xs text-slate-500">• RM: {{ $rx->no_rm }} • {{ $rx->poli }}</span>
                            </div>

                            <div class="flex flex-wrap items-center gap-2.5">
                                @if($isSelesai)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                        Selesai • Obat Diterima Pasien
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        Menunggu Penyerahan Obat
                                    </span>
                                    <form action="{{ route('petugas.antrian.serahkan_obat', $rx->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm transition whitespace-nowrap">
                                            ✓ Serahkan Obat (Selesai)
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        <div class="mt-3 text-xs text-slate-700">
                            <span class="font-semibold text-slate-500 uppercase tracking-wider text-[11px]">Diagnosis Dokter:</span>
                            <span class="ml-1 font-medium text-slate-800">{{ $rx->diagnosis ?: '-' }}</span>
                        </div>

                        <div class="mt-3 bg-white rounded-lg border border-slate-200/80 overflow-x-auto">
                            <div class="px-3.5 py-2 bg-slate-50 border-b border-slate-200/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                Rincian Obat dari Dokter (Stok Batch FEFO Otomatis Terpotong)
                            </div>
                            @if(count($items) > 0)
                                <table class="w-full text-xs text-left">
                                    <thead>
                                        <tr class="border-b border-slate-100 text-[11px] font-semibold uppercase text-slate-400">
                                            <th class="py-2 px-3.5">Nama Obat</th>
                                            <th class="py-2 px-3.5">Jumlah</th>
                                            <th class="py-2 px-3.5">Aturan Pakai</th>
                                            <th class="py-2 px-3.5">Batch FEFO</th>
                                            <th class="py-2 px-3.5 text-right">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach($items as $it)
                                            @php
                                                $qty = (float) ($it['jumlah'] ?? $it['qty'] ?? 1);
                                                $harga = (float) ($it['harga'] ?? $it['harga_satuan'] ?? 0);
                                                $sub = isset($it['subtotal']) ? (float) $it['subtotal'] : ($qty * $harga);
                                            @endphp
                                            <tr>
                                                <td class="py-2 px-3.5 font-semibold text-slate-800">{{ $it['nama_obat'] ?? $it['nama'] ?? '-' }}</td>
                                                <td class="py-2 px-3.5 text-slate-700">{{ $qty }} {{ $it['satuan'] ?? '' }}</td>
                                                <td class="py-2 px-3.5 text-slate-600">{{ $it['aturan_pakai'] ?? $it['dosis'] ?? '-' }}</td>
                                                <td class="py-2 px-3.5 text-slate-500">{{ $it['batch_fefo'] ?? $it['kode_batch'] ?? $it['batch'] ?? 'FEFO Terpotong' }}</td>
                                                <td class="py-2 px-3.5 text-right font-medium text-slate-800">Rp {{ number_format($sub, 0, ',', '.') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr class="bg-slate-50/80 border-t border-slate-200/70">
                                            <td colspan="4" class="py-2 px-3.5 text-right font-bold text-slate-600">Total Biaya Obat:</td>
                                            <td class="py-2 px-3.5 text-right font-bold text-sky-700">Rp {{ number_format($totalBiaya, 0, ',', '.') }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            @else
                                <div class="px-3.5 py-3 text-xs text-slate-600">
                                    {{ is_string($rawResep) && trim($rawResep) !== '' ? $rawResep : 'Tidak ada resep obat tambahan.' }}
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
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
            <span class="text-[11px] bg-sky-50 text-[#0ea5e9] font-semibold px-3 py-1 rounded-lg" style="white-space:nowrap">Format: .csv</span>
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
                                Belum ada pasien di antrian hari ini. Impor <strong>pasien.csv</strong>, klik <strong style="white-space:nowrap">+ Daftarkan Pasien Baru</strong>, atau pilih pasien di atas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection