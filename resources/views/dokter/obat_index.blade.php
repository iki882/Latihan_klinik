@extends('layout.app')

@section('content')
@php
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\Schema;
    use Carbon\Carbon;

    // Deteksi otomatis nama tabel batch stok obat di database
    $batchTable = collect(['obat_batches', 'stok_batches', 'batch_obats', 'stok_obat'])
        ->first(fn ($t) => Schema::hasTable($t));

    $expCol = null;
    $qtyCol = null;
    $batchNoCol = null;
    $batchesByObat = collect();
    $allBatches = collect();

    if ($batchTable) {
        $cols = Schema::getColumnListing($batchTable);
        $expCol = collect(['tanggal_kedaluwarsa', 'tanggal_kadaluarsa', 'expired_date', 'tgl_kedaluwarsa', 'kadaluarsa'])
            ->first(fn ($c) => in_array($c, $cols));
        $qtyCol = collect(['stok', 'jumlah', 'qty', 'sisa_stok'])
            ->first(fn ($c) => in_array($c, $cols));
        $batchNoCol = collect(['nomor_batch', 'no_batch', 'kode_batch', 'batch'])
            ->first(fn ($c) => in_array($c, $cols));

        if ($expCol && in_array('obat_id', $cols)) {
            $rawBatches = DB::table($batchTable)
                ->leftJoin('obats', "{$batchTable}.obat_id", '=', 'obats.id')
                ->select(
                    "{$batchTable}.*",
                    'obats.kode_obat',
                    'obats.nama_obat',
                    'obats.satuan'
                )
                ->orderBy("{$batchTable}.{$expCol}", 'asc')
                ->get();

            $allBatches = $rawBatches;
            $batchesByObat = $rawBatches->groupBy('obat_id');
        }
    }

    $today = Carbon::today();
    $limit30 = Carbon::today()->addDays(30);
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    @if (session('success'))
        <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 rounded-xl text-sm font-medium flex justify-between items-center">
            <span>{{ session('success') }}</span>
            <button onclick="this.parentElement.remove()" class="font-bold text-lg">&times;</button>
        </div>
    @endif

    @if (session('error'))
        <div class="p-4 bg-red-50 border-l-4 border-red-500 text-red-800 rounded-xl text-sm font-medium">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 bg-red-50 border-l-4 border-red-500 text-red-800 rounded-xl text-sm">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Header -->
    <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-gray-900">CRUD &amp; Impor CSV Data Obat Dokter</h1>
            <p class="text-sm text-gray-500">Impor file obat.csv &amp; stok_batch.csv, pantau masa kedaluwarsa batch (FEFO), atau kelola master obat</p>
        </div>
        <a href="{{ route('dokter.antrian_poli') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold rounded-xl transition w-fit">
            &larr; Kembali ke Antrian Poli
        </a>
    </div>

    <!-- KOTAK IMPOR CSV OBAT & STOK BATCH -->
    <div class="bg-sky-50/60 p-6 rounded-2xl shadow-sm border border-sky-200">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-3">
            <div>
                <h2 class="text-base font-bold text-gray-900">Impor Data Obat &amp; Stok Batch dari CSV</h2>
                <p class="text-xs text-gray-600 mt-0.5">
                    Pilih sekaligus file <strong>obat.csv</strong>, <strong>stok_batch.csv</strong>, atau <strong>seed_stok_demo.csv</strong> untuk langsung mengisi tabel di bawah.
                </p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-sky-100 text-sky-700 w-fit">
                Multi-File .csv
            </span>
        </div>

        <form action="{{ route('dokter.obat.importCsv') }}" method="POST" enctype="multipart/form-data" class="flex flex-col md:flex-row items-stretch md:items-center gap-3 mt-3">
            @csrf
            <input type="file" name="files_csv[]" accept=".csv,text/csv" multiple required class="flex-1 text-sm text-gray-700 border border-sky-200 rounded-xl px-3 py-2 bg-white file:mr-4 file:py-1.5 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-sky-600 file:text-white hover:file:bg-sky-700 cursor-pointer">
            <button type="submit" class="px-6 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold rounded-xl transition whitespace-nowrap">
                Impor CSV Obat Sekarang
            </button>
        </form>
    </div>

    <!-- CRUD & TABEL DAFTAR OBAT -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Form Tambah Manual (Opsional) -->
        <div class="space-y-6">
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100">
                <h2 class="text-base font-bold text-gray-900 mb-4 border-b pb-2">Tambah Obat Satuan (Opsional)</h2>
                <form action="{{ route('dokter.obat.store') }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Kode Obat</label>
                        <input type="text" name="kode_obat" placeholder="OBT-001" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Nama Obat</label>
                        <input type="text" name="nama_obat" placeholder="Paracetamol 500mg" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1">Satuan</label>
                            <input type="text" name="satuan" value="Tablet" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-600 mb-1">Stok</label>
                            <input type="number" name="stok" value="0" min="0" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-600 mb-1">Harga Jual (Rp)</label>
                        <input type="number" name="harga_jual" value="5000" min="0" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm">
                    </div>
                    <button type="submit" class="w-full py-2.5 bg-sky-600 hover:bg-sky-700 text-white text-sm font-semibold rounded-xl transition">
                        + Simpan Obat
                    </button>
                </form>
            </div>

            <!-- Keterangan Status Kedaluwarsa -->
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100 space-y-2.5 text-xs">
                <h3 class="font-bold text-gray-800 uppercase tracking-wider text-[11px]">Indikator Masa Kedaluwarsa</h3>
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded-full font-semibold bg-red-100 text-red-700">Kedaluwarsa</span>
                    <span class="text-gray-600">Lewat tanggal (tidak boleh diserahkan)</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded-full font-semibold bg-amber-100 text-amber-800">Hampir Kedaluwarsa</span>
                    <span class="text-gray-600">&le; 30 hari ke depan (tetap boleh diserahkan)</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded-full font-semibold bg-emerald-100 text-emerald-700">Aman</span>
                    <span class="text-gray-600">&gt; 30 hari ke depan</span>
                </div>
            </div>
        </div>

        <!-- Tabel Daftar Obat -->
        <div class="lg:col-span-2 bg-white p-5 rounded-2xl shadow-sm border border-gray-100">
            <form action="{{ route('dokter.obat.index') }}" method="GET" class="mb-4 flex gap-2">
                <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari nama atau kode obat..." class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm">
                <button type="submit" class="px-4 py-2 bg-slate-900 text-white rounded-xl text-sm font-semibold">Cari</button>
                @if (!empty($search))
                    <a href="{{ route('dokter.obat.index') }}" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-xl text-sm font-semibold">Reset</a>
                @endif
            </form>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-2 text-left text-xs font-bold text-gray-500">KODE</th>
                            <th class="px-3 py-2 text-left text-xs font-bold text-gray-500">NAMA OBAT</th>
                            <th class="px-3 py-2 text-left text-xs font-bold text-gray-500">HARGA (RP)</th>
                            <th class="px-3 py-2 text-left text-xs font-bold text-gray-500">STOK</th>
                            <th class="px-3 py-2 text-left text-xs font-bold text-gray-500">STATUS KEDALUWARSA</th>
                            <th class="px-3 py-2 text-center text-xs font-bold text-gray-500">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($obats as $o)
                            @php
                                $obatBatches = $batchesByObat->get($o->id, collect());
                                $hasExpired = false;
                                $nearExpDays = null;
                                $nearestDate = null;

                                foreach ($obatBatches as $b) {
                                    $bQty = $qtyCol ? (int) ($b->{$qtyCol} ?? 0) : 1;
                                    if ($bQty <= 0 || empty($b->{$expCol})) continue;

                                    $expDate = Carbon::parse($b->{$expCol})->startOfDay();
                                    if ($expDate->lt($today)) {
                                        $hasExpired = true;
                                    } elseif ($expDate->lte($limit30)) {
                                        $diff = $today->diffInDays($expDate);
                                        if ($nearExpDays === null || $diff < $nearExpDays) {
                                            $nearExpDays = $diff;
                                            $nearestDate = $expDate->format('d/m/Y');
                                        }
                                    } elseif ($nearestDate === null && $nearExpDays === null) {
                                        $nearestDate = $expDate->format('d/m/Y');
                                    }
                                }
                            @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-3 py-2.5 font-semibold text-sky-600 whitespace-nowrap">{{ $o->kode_obat ?? '-' }}</td>
                                <td class="px-3 py-2.5">
                                    <div class="font-medium text-gray-900">{{ $o->nama_obat }}</div>
                                    <div class="text-[11px] text-gray-400">Satuan: {{ $o->satuan ?? 'Tablet' }}</div>
                                </td>
                                <td class="px-3 py-2.5 text-gray-800 whitespace-nowrap">Rp {{ number_format($o->harga_jual ?? 0, 0, ',', '.') }}</td>
                                <td class="px-3 py-2.5 font-bold {{ ($o->stok ?? 0) <= 5 ? 'text-red-600' : 'text-gray-800' }}">
                                    {{ $o->stok ?? 0 }}
                                </td>
                                <td class="px-3 py-2.5 whitespace-nowrap">
                                    @if ($nearExpDays !== null)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                                            &#9888; Hampir Kedaluwarsa ({{ $nearExpDays }} hari)
                                        </span>
                                        <div class="text-[10px] text-amber-700 mt-0.5">Exp terdekat: {{ $nearestDate }}</div>
                                    @elseif ($hasExpired)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-red-100 text-red-700 border border-red-200">
                                            Ada Batch Kedaluwarsa
                                        </span>
                                    @elseif ($nearestDate)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Aman (Exp: {{ $nearestDate }})
                                        </span>
                                    @else
                                        <span class="text-xs text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-center whitespace-nowrap space-x-2">
                                    <button type="button"
                                        onclick="bukaModalEditObat({{ $o->id }}, '{{ addslashes($o->kode_obat ?? '') }}', '{{ addslashes($o->nama_obat) }}', '{{ addslashes($o->satuan ?? 'Tablet') }}', {{ $o->harga_jual ?? 0 }}, {{ $o->stok ?? 0 }})"
                                        class="text-amber-600 hover:text-amber-800 text-xs font-semibold">
                                        Edit
                                    </button>
                                    <form action="{{ route('dokter.obat.destroy', $o->id) }}" method="POST" class="inline" onsubmit="return confirm('Yakin hapus obat {{ addslashes($o->nama_obat) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-800 text-xs font-semibold">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-gray-400">Belum ada data obat. Silakan impor obat.csv di kotak biru di atas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $obats->withQueryString()->links() }}
            </div>
        </div>
    </div>

    <!-- TABEL DETAIL BATCH STOK & PENANDA HAMPIR KEDALUWARSA (FEFO) -->
    @if ($batchTable && $allBatches->isNotEmpty())
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-base font-bold text-gray-900">Daftar Stok Batch Obat &amp; Status Masa Kedaluwarsa (FEFO)</h2>
                    <p class="text-xs text-gray-500">Batch dengan tanggal kedaluwarsa &le; 30 hari ke depan ditandai otomatis sebagai <strong>Hampir Kedaluwarsa</strong> dan tetap dapat diserahkan.</p>
                </div>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200 w-fit">
                    Total {{ $allBatches->count() }} Batch Tercatat
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-2 text-left text-xs font-bold text-gray-500">NO. BATCH</th>
                            <th class="px-3 py-2 text-left text-xs font-bold text-gray-500">NAMA OBAT</th>
                            <th class="px-3 py-2 text-left text-xs font-bold text-gray-500">SISA STOK</th>
                            <th class="px-3 py-2 text-left text-xs font-bold text-gray-500">TANGGAL KEDALUWARSA</th>
                            <th class="px-3 py-2 text-left text-xs font-bold text-gray-500">STATUS KEDALUWARSA</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($allBatches as $b)
                            @php
                                $bExp = Carbon::parse($b->{$expCol})->startOfDay();
                                $bQty = $qtyCol ? (int) ($b->{$qtyCol} ?? 0) : 0;
                                $isExpired = $bExp->lt($today);
                                $isNearExp = !$isExpired && $bExp->lte($limit30);
                                $sisaHari = $today->diffInDays($bExp, false);
                            @endphp
                            <tr class="{{ $isNearExp ? 'bg-amber-50/40' : ($isExpired ? 'bg-red-50/30' : 'hover:bg-gray-50') }}">
                                <td class="px-3 py-2.5 font-mono text-xs font-semibold text-gray-700 whitespace-nowrap">
                                    {{ $batchNoCol ? ($b->{$batchNoCol} ?? '-') : ('BATCH-' . $b->id) }}
                                </td>
                                <td class="px-3 py-2.5 font-medium text-gray-900">
                                    {{ $b->nama_obat ?? '-' }}
                                    <span class="text-xs text-gray-400">({{ $b->kode_obat ?? '-' }})</span>
                                </td>
                                <td class="px-3 py-2.5 font-bold text-gray-800 whitespace-nowrap">
                                    {{ $bQty }} {{ $b->satuan ?? '' }}
                                </td>
                                <td class="px-3 py-2.5 text-gray-700 whitespace-nowrap">
                                    {{ $bExp->format('d/m/Y') }}
                                </td>
                                <td class="px-3 py-2.5 whitespace-nowrap">
                                    @if ($isExpired)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700 border border-red-200">
                                            Kedaluwarsa (Ditolak FEFO)
                                        </span>
                                    @elseif ($isNearExp)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-300">
                                            &#9888; Hampir Kedaluwarsa ({{ $sisaHari }} hari lagi)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">
                                            Aman ({{ $sisaHari }} hari lagi)
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

<!-- Modal Edit Obat -->
<div id="modalEditObat" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
        <div class="flex justify-between items-center border-b pb-3 mb-4">
            <h3 class="text-base font-bold text-gray-900">Edit Data Obat</h3>
            <button type="button" onclick="tutupModalEditObat()" class="text-gray-400 hover:text-gray-700 font-bold text-xl">&times;</button>
        </div>
        <form id="formEditObat" method="POST" class="space-y-3">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">Kode Obat</label>
                <input type="text" id="edit_kode_obat" name="kode_obat" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">Nama Obat</label>
                <input type="text" id="edit_nama_obat" name="nama_obat" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Satuan</label>
                    <input type="text" id="edit_satuan" name="satuan" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 mb-1">Stok</label>
                    <input type="number" id="edit_stok" name="stok" min="0" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-600 mb-1">Harga Jual (Rp)</label>
                <input type="number" id="edit_harga_jual" name="harga_jual" min="0" required class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm">
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t">
                <button type="button" onclick="tutupModalEditObat()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-xl text-sm font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-xl text-sm font-semibold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
function bukaModalEditObat(id, kode, nama, satuan, harga, stok) {
    document.getElementById('formEditObat').action = `/dokter/obat/${id}`;
    document.getElementById('edit_kode_obat').value = kode;
    document.getElementById('edit_nama_obat').value = nama;
    document.getElementById('edit_satuan').value = satuan;
    document.getElementById('edit_harga_jual').value = harga;
    document.getElementById('edit_stok').value = stok;
    const modal = document.getElementById('modalEditObat');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}
function tutupModalEditObat() {
    const modal = document.getElementById('modalEditObat');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>
@endsection
