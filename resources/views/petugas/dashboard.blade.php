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
                <input type="text" name="keluhan" placeholder="Contoh: Demam & pusing" required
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
                <input type="text" name="keluhan" placeholder="Contoh: Demam & pusing" required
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