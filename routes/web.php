<?php

use App\Http\Controllers\AntrianController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ObatController;
use App\Http\Controllers\PasienController;
use App\Models\Antrian;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', function () {
    if (Auth::check()) {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
    }
    return app(AuthController::class)->showLoginForm();
})->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->get('/dashboard', function () {
    return match (strtolower(trim((string) Auth::user()->role))) {
        'admin'   => redirect()->route('admin.staf'),
        'dokter'  => redirect()->route('dokter.antrian_poli'),
        'petugas' => redirect()->route('petugas.dashboard'),
        'staf'    => redirect()->route('petugas.dashboard'),
        'pasien'  => redirect()->route('pasien.pendaftaran'),
        default   => abort(403, 'Role tidak dikenali.'),
    };
})->name('dashboard');

// ==========================================
// RUTE KHUSUS ADMIN
// ==========================================
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/staf', function (Request $request) {
        $query = User::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('role', 'like', "%{$search}%")
                  ->orWhere('poli', 'like', "%{$search}%");
            });
        }

        $users = $query->latest('id_user')->get();

        return view('laporan.index', compact('users'));
    })->name('staf');

    Route::post('/staf', function (Request $request) {
        $data = $request->validate([
            'nama_lengkap' => 'required|string|max:255',
            'username'     => 'required|string|max:100|unique:users,username',
            'password'     => 'required|string|min:6',
            'role'         => 'required|in:admin,dokter,petugas,staf',
            'poli'         => 'nullable|string|max:100',
            'is_active'    => 'required|boolean',
        ]);

        $data['password'] = Hash::make($data['password']);
        User::create($data);

        return redirect()->route('admin.staf')->with('success', 'Akun staf baru berhasil ditambahkan.');
    })->name('staf.store');

    Route::put('/staf/{id}', function (Request $request, $id) {
        $user = User::where('id_user', $id)->firstOrFail();

        $data = $request->validate([
            'nama_lengkap' => 'required|string|max:255',
            'username'     => 'required|string|max:100|unique:users,username,' . $id . ',id_user',
            'password'     => 'nullable|string|min:6',
            'role'         => 'required|in:admin,dokter,petugas,staf',
            'poli'         => 'nullable|string|max:100',
            'is_active'    => 'required|boolean',
        ]);

        if ($user->id_user === Auth::user()->id_user && !$data['is_active']) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('admin.staf')->with('success', 'Data akun staf berhasil diperbarui.');
    })->name('staf.update');

    Route::patch('/staf/{id}/toggle', function ($id) {
        $user = User::where('id_user', $id)->firstOrFail();

        if ($user->id_user === Auth::user()->id_user) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->update(['is_active' => !$user->is_active]);

        return redirect()->route('admin.staf')->with('success', 'Status akun staf berhasil diubah.');
    })->name('staf.toggle');

    Route::delete('/staf/destroy-all', function () {
        User::where('id_user', '!=', Auth::user()->id_user)->delete();

        return redirect()->route('admin.staf')->with('success', 'Seluruh data akun staf lainnya berhasil dihapus.');
    })->name('staf.destroyAll');

    Route::delete('/staf/{id}', function ($id) {
        $user = User::where('id_user', $id)->firstOrFail();

        if ($user->id_user === Auth::user()->id_user) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $user->delete();

        return redirect()->route('admin.staf')->with('success', 'Akun staf berhasil dihapus.');
    })->name('staf.destroy');
});

// ==========================================
// RUTE KHUSUS DOKTER
// ==========================================
Route::middleware(['auth', 'role:dokter'])->prefix('dokter')->name('dokter.')->group(function () {
        Route::get('/antrian-poli', function (Request $request) {
        if ($request->input('tab') === 'obat') {
            return redirect()->route('dokter.obat.index');
        }
        if ($request->input('tab') === 'pasien') {
            return redirect()->route('dokter.riwayat_pasien');
        }
        if ($request->input('tab') === 'laporan') {
            return redirect()->route('dokter.laporan');
        }

        $poliDokter  = Auth::user()->poli ?? 'Umum';
        $poliFilter  = strtolower(trim((string) $request->input('poli', 'mine')));
        $poliKeyword = strtolower(trim(preg_replace('/^poli\s+/i', '', (string) $poliDokter)));
        $pasien      = Schema::hasTable('pasiens') ? Pasien::latest()->get() : collect();

        $antrian = collect();
        if (class_exists(Antrian::class) && Schema::hasTable('antrian')) {
            $todayWib = \Carbon\Carbon::now('Asia/Jakarta')->toDateString();
            $todayUtc = \Carbon\Carbon::now('UTC')->toDateString();

            $query = Antrian::with('pasien')
                ->where(function ($q) use ($todayWib, $todayUtc) {
                    $q->whereDate('created_at', $todayWib)
                      ->orWhereDate('created_at', $todayUtc);
                });

            if (Schema::hasColumn('antrian', 'poli') && $poliFilter !== 'all') {
                $targetPoli = ($poliFilter === 'mine' || $poliFilter === '')
                    ? $poliKeyword
                    : strtolower(trim(preg_replace('/^poli\s+/i', '', $poliFilter)));
                if ($targetPoli !== '') {
                    $query->whereRaw('LOWER(poli) LIKE ?', ["%{$targetPoli}%"]);
                }
            }

            $antrian = $query->orderBy('id')->get();
        }

        $antrians = $antrian;
        $obat = (class_exists(Obat::class) && Schema::hasTable('obats'))
            ? Obat::latest()->get()
            : collect();

        return view('dokter.antrian_poli', compact('pasien', 'antrian', 'antrians', 'obat'));
    })->name('antrian_poli');

    Route::patch('/antrian/{id}/mulai-periksa', function ($id) {
        if (class_exists(Antrian::class)) {
            $antrian = Antrian::findOrFail($id);
            if (strtolower($antrian->status) === 'menunggu') {
                $antrian->update(['status' => 'Diperiksa']);
                return back()->with('success', 'Pasien dipanggil. Status berubah menjadi Diperiksa.');
            }
            return back()->with('error', 'Status antrian tidak boleh loncat tahap.');
        }
        return back();
    })->name('antrian.mulai_periksa');

    Route::patch('/antrian/{id}/status', function (\Illuminate\Http\Request $request, $id) {
        $antrian = \App\Models\Antrian::findOrFail($id);
        $status = strtolower(trim((string) $request->input('status')));
        if (!in_array($status, ['menunggu', 'diproses', 'diperiksa', 'menunggu_obat', 'selesai', 'batal'])) {
            return back()->with('error', 'Status antrian tidak valid.');
        }
        $antrian->update(['status' => $status]);
        return back()->with('success', 'Status antrian ' . $antrian->nomor_antrian . ' berhasil diubah menjadi ' . ucfirst($status) . '.');
    })->name('antrian.update_status');

    // === START_SYNC_DIAGNOSIS_FEFO ===
    Route::get('/rekam-medis/{id}', function ($id) {
        $antrian = Antrian::with('pasien')->findOrFail($id);
        if (in_array(strtolower((string) $antrian->status), ['menunggu', ''])) {
            $antrian->update(['status' => 'diproses']);
        }

        $obatTable = Schema::hasTable('obats') ? 'obats' : (Schema::hasTable('obat') ? 'obat' : null);
        $batchTable = Schema::hasTable('stok_batches') ? 'stok_batches' : (Schema::hasTable('stok_batch') ? 'stok_batch' : null);
        $today = \Carbon\Carbon::now('Asia/Jakarta')->toDateString();

        $obats = collect();
        if ($obatTable) {
            $obats = DB::table($obatTable)->get()->map(function ($o) use ($batchTable, $today) {
                $totalStok = (int) ($o->stok ?? 0);
                $nearestExp = null;
                $nearestBatch = null;

                if ($batchTable) {
                    $fkCol = Schema::hasColumn($batchTable, 'obat_id') ? 'obat_id' : 'id_obat';
                    $stokCol = Schema::hasColumn($batchTable, 'stok') ? 'stok' : 'jumlah';
                    $expCol = Schema::hasColumn($batchTable, 'tanggal_kedaluwarsa') ? 'tanggal_kedaluwarsa'
                        : (Schema::hasColumn($batchTable, 'tanggal_kadaluarsa') ? 'tanggal_kadaluarsa' : 'expired_date');
                    $batchCol = Schema::hasColumn($batchTable, 'nomor_batch') ? 'nomor_batch'
                        : (Schema::hasColumn($batchTable, 'no_batch') ? 'no_batch' : 'kode_batch');

                    $batches = DB::table($batchTable)
                        ->where($fkCol, $o->id)
                        ->where($stokCol, '>', 0)
                        ->orderBy($expCol, 'asc')
                        ->get();

                    if ($batches->count() > 0) {
                        $totalStok = (int) $batches->sum($stokCol);
                        $validBatch = $batches->first(fn($b) => empty($b->{$expCol}) || $b->{$expCol} >= $today) ?? $batches->first();
                        $nearestExp = $validBatch->{$expCol} ?? null;
                        $nearestBatch = $validBatch->{$batchCol} ?? null;
                    }
                }

                $o->stok_tersedia = $totalStok;
                $o->stok = $totalStok;
                $namaAsli = $o->nama_obat ?? $o->nama ?? 'Obat #' . $o->id;
                $satuan = $o->satuan ?? 'Tablet';
                $infoBatch = $nearestBatch ? " | Batch FEFO: {$nearestBatch}" : '';
                $infoExp = $nearestExp ? " | Exp: " . \Carbon\Carbon::parse($nearestExp)->format('d M Y') : '';
                $o->nama_obat = "{$namaAsli} (Stok: {$totalStok} {$satuan}{$infoBatch}{$infoExp})";
                $o->nama = $o->nama_obat;
                return $o;
            });
        }

        $obat = $obats;
        $daftarObat = $obats;
        $noAntrian = $antrian->nomor_antrian ?? '-';

        return view('dokter.rekam_medis', compact('antrian', 'obats', 'obat', 'daftarObat', 'noAntrian'));
    })->name('rekam_medis');

    Route::post('/rekam-medis/{id}', function (Request $request, $id) {
        $antrian = Antrian::with('pasien')->findOrFail($id);
        $request->validate([
            'diagnosis' => 'required|string|max:2000',
        ], [
            'diagnosis.required' => 'Diagnosis dokter wajib diisi sebelum dikirim ke petugas.',
        ]);

        $keluhan = trim((string) $request->input('keluhan', $antrian->keluhan ?? ''));
        $diagnosis = trim((string) $request->input('diagnosis'));

        $items = [];
        if ($request->has('resep') && is_array($request->input('resep'))) {
            foreach ($request->input('resep') as $row) {
                if (!empty($row['obat_id'])) {
                    $items[] = [
                        'obat_id' => $row['obat_id'],
                        'jumlah'  => $row['jumlah'] ?? $row['qty'] ?? 1,
                        'aturan'  => $row['aturan_pakai'] ?? $row['aturan'] ?? '3x1 Sesudah Makan',
                    ];
                }
            }
        } else {
            $obatIds = (array) ($request->input('obat_id') ?? $request->input('obat_ids') ?? $request->input('resep_obat_id') ?? []);
            $jumlahs = (array) ($request->input('jumlah') ?? $request->input('jumlahs') ?? $request->input('qty') ?? $request->input('resep_jumlah') ?? []);
            $aturans = (array) ($request->input('aturan_pakai') ?? $request->input('aturan') ?? $request->input('dosis') ?? $request->input('resep_aturan') ?? []);
            foreach ($obatIds as $idx => $oid) {
                if (!empty($oid)) {
                    $items[] = [
                        'obat_id' => $oid,
                        'jumlah'  => $jumlahs[$idx] ?? 1,
                        'aturan'  => $aturans[$idx] ?? '3x1 Sesudah Makan',
                    ];
                }
            }
        }

        $obatTable = Schema::hasTable('obats') ? 'obats' : (Schema::hasTable('obat') ? 'obat' : null);
        $batchTable = Schema::hasTable('stok_batches') ? 'stok_batches' : (Schema::hasTable('stok_batch') ? 'stok_batch' : null);
        $today = \Carbon\Carbon::now('Asia/Jakarta')->toDateString();

        $daftarResepTerkirim = [];

        DB::transaction(function () use ($antrian, $keluhan, $diagnosis, $items, $obatTable, $batchTable, $today, &$daftarResepTerkirim) {
            foreach ($items as $it) {
                $obatId = $it['obat_id'];
                $qty = max(1, (int) $it['jumlah']);
                $aturan = trim((string) $it['aturan']) ?: '3x1 Sesudah Makan';

                $obatRow = $obatTable ? DB::table($obatTable)->where('id', $obatId)->first() : null;
                $namaObat = $obatRow ? ($obatRow->nama_obat ?? $obatRow->nama ?? 'Obat #' . $obatId) : 'Obat #' . $obatId;
                $satuan = $obatRow->satuan ?? 'Tablet';
                $hargaJual = (float) ($obatRow->harga_jual ?? 0);

                $batchDigunakan = [];
                $sisaPotong = $qty;

                if ($batchTable) {
                    $fkCol = Schema::hasColumn($batchTable, 'obat_id') ? 'obat_id' : 'id_obat';
                    $stokCol = Schema::hasColumn($batchTable, 'stok') ? 'stok' : 'jumlah';
                    $expCol = Schema::hasColumn($batchTable, 'tanggal_kedaluwarsa') ? 'tanggal_kedaluwarsa'
                        : (Schema::hasColumn($batchTable, 'tanggal_kadaluarsa') ? 'tanggal_kadaluarsa' : 'expired_date');
                    $batchCol = Schema::hasColumn($batchTable, 'nomor_batch') ? 'nomor_batch'
                        : (Schema::hasColumn($batchTable, 'no_batch') ? 'no_batch' : 'kode_batch');

                    $batches = DB::table($batchTable)
                        ->where($fkCol, $obatId)
                        ->where($stokCol, '>', 0)
                        ->orderByRaw("CASE WHEN {$expCol} >= ? THEN 0 ELSE 1 END ASC", [$today])
                        ->orderBy($expCol, 'asc')
                        ->get();

                    foreach ($batches as $b) {
                        if ($sisaPotong <= 0) break;
                        $tersedia = (int) $b->{$stokCol};
                        $ambil = min($tersedia, $sisaPotong);
                        DB::table($batchTable)->where('id', $b->id)->update([
                            $stokCol => max(0, $tersedia - $ambil),
                        ]);
                        $kodeB = $b->{$batchCol} ?? ('BATCH-' . $b->id);
                        $expB = !empty($b->{$expCol}) ? \Carbon\Carbon::parse($b->{$expCol})->format('d M Y') : '-';
                        $batchDigunakan[] = "{$kodeB} ({$ambil} {$satuan}, Exp: {$expB})";
                        $sisaPotong -= $ambil;
                    }
                }

                if ($obatTable && Schema::hasColumn($obatTable, 'stok') && $obatRow) {
                    DB::table($obatTable)->where('id', $obatId)->update([
                        'stok' => max(0, ((int) $obatRow->stok) - $qty),
                    ]);
                }

                $daftarResepTerkirim[] = [
                    'obat_id'    => $obatId,
                    'nama_obat'  => $namaObat,
                    'jumlah'     => $qty,
                    'satuan'     => $satuan,
                    'aturan'     => $aturan,
                    'harga_jual' => $hargaJual,
                    'subtotal'   => $hargaJual * $qty,
                    'batch_fefo' => !empty($batchDigunakan) ? implode(', ', $batchDigunakan) : 'Stok Master',
                ];
            }

            if (Schema::hasTable('rekam_medis')) {
                $rmData = [];
                if (Schema::hasColumn('rekam_medis', 'antrian_id')) $rmData['antrian_id'] = $antrian->id;
                if (Schema::hasColumn('rekam_medis', 'pasien_id')) $rmData['pasien_id'] = $antrian->pasien_id;
                if (Schema::hasColumn('rekam_medis', 'dokter_id')) $rmData['dokter_id'] = Auth::id();
                if (Schema::hasColumn('rekam_medis', 'keluhan')) $rmData['keluhan'] = $keluhan;
                if (Schema::hasColumn('rekam_medis', 'diagnosis')) $rmData['diagnosis'] = $diagnosis;
                if (Schema::hasColumn('rekam_medis', 'diagnosa')) $rmData['diagnosa'] = $diagnosis;
                if (Schema::hasColumn('rekam_medis', 'created_at')) $rmData['created_at'] = now();
                if (Schema::hasColumn('rekam_medis', 'updated_at')) $rmData['updated_at'] = now();
                if (!empty($rmData)) {
                    DB::table('rekam_medis')->insert($rmData);
                }
            }

            $antrian->update([
                'keluhan'          => ($keluhan !== '' && $keluhan !== '-') ? $keluhan : $antrian->keluhan,
                'diagnosis'        => $diagnosis,
                'resep_data'       => json_encode($daftarResepTerkirim, JSON_UNESCAPED_UNICODE),
                'dokter_pemeriksa' => Auth::user()->nama_lengkap ?? Auth::user()->name ?? 'Dokter',
                'status'           => 'diproses',
                'status_obat'      => 'siap_diserahkan',
            ]);
        });

        $jmlObat = count($daftarResepTerkirim);
        return redirect()->route('dokter.antrian_poli', ['poli' => 'all'])
            ->with('success', "Diagnosis & {$jmlObat} resep obat untuk antrian {$antrian->nomor_antrian} berhasil disimpan (stok FEFO terpotong) dan dikirim ke Dashboard Petugas!");
    })->name('rekam_medis.store');
    // === END_SYNC_DIAGNOSIS_FEFO ===

    Route::get('/rekam-medis/{id?}', function ($id = null) {
        $antrian = (class_exists(Antrian::class) && $id) ? Antrian::find($id) : null;
        $daftarObat = (class_exists(Obat::class) && Schema::hasTable('obats') && Schema::hasColumn('obats', 'nama_obat'))
            ? Obat::orderBy('nama_obat')->get()
            : collect();

        return view('dokter.rekam_medis', compact('id', 'antrian', 'daftarObat'));
    })->name('rekam_medis');

    Route::post('/rekam-medis/{id?}', function (Request $request, $id = null) {
        if (!$id || (int) $id === 0) {
            return back()->with('error', 'Silakan pilih pasien dari menu Antrian Poli terlebih dahulu sebelum menyimpan pemeriksaan.');
        }
        $request->validate([
            'diagnosis' => 'required|string',
        ]);

        if (class_exists(Antrian::class)) {
            $antrian = Antrian::findOrFail($id);

            if (strtolower($antrian->status) !== 'diperiksa') {
                return back()->with('error', 'Status antrian harus Diperiksa sebelum dikirim ke Menunggu Obat.');
            }

            $updateData = ['status' => 'Menunggu Obat'];
            if (Schema::hasColumn('antrian', 'diagnosis')) {
                $updateData['diagnosis'] = $request->diagnosis;
            }
            if (Schema::hasColumn('antrian', 'keluhan') && $request->filled('keluhan')) {
                $updateData['keluhan'] = $request->keluhan;
            }
            $antrian->update($updateData);
        }

        return redirect()->route('dokter.antrian_poli')->with('success', 'Diagnosis & resep disimpan. Status kunjungan menjadi Menunggu Obat.');
    })->name('rekam_medis.store');

    Route::get('/riwayat-pasien/{id?}', function ($id = null) {
        $pasiens = \Illuminate\Support\Facades\Schema::hasTable('pasiens')
            ? \App\Models\Pasien::orderBy('nama')->get()
            : collect();

        $pasien = null;
        if ($id && \Illuminate\Support\Facades\Schema::hasTable('pasiens')) {
            $pasien = \App\Models\Pasien::find($id);
            if (!$pasien && \Illuminate\Support\Facades\Schema::hasTable('antrian')) {
                $antrian = \Illuminate\Support\Facades\DB::table('antrian')->where('id', $id)->first();
                if ($antrian && isset($antrian->pasien_id)) {
                    $pasien = \App\Models\Pasien::find($antrian->pasien_id);
                }
            }
        }

        if (!$pasien && $pasiens->isNotEmpty() && !$id) {
            $pasien = $pasiens->first();
        }

        $riwayats = collect();
        if ($pasien && \Illuminate\Support\Facades\Schema::hasTable('rekam_medis')) {
            $riwayats = \Illuminate\Support\Facades\DB::table('rekam_medis')
                ->where('pasien_id', $pasien->id)
                ->orderByDesc('created_at')
                ->get()
                ->map(function ($rm) {
                    $reseps = collect();
                    if (\Illuminate\Support\Facades\Schema::hasTable('reseps') && \Illuminate\Support\Facades\Schema::hasTable('obats')) {
                        $reseps = \Illuminate\Support\Facades\DB::table('reseps')
                            ->leftJoin('obats', 'reseps.obat_id', '=', 'obats.id')
                            ->where('reseps.rekam_medis_id', $rm->id)
                            ->select('reseps.*', 'obats.nama_obat', 'obats.satuan')
                            ->get();
                    }
                    $rm->daftar_obat = $reseps;
                    return $rm;
                });
        }

        return view('dokter.riwayat_pasien', compact('pasiens', 'pasien', 'riwayats'));
    })->name('riwayat_pasien');

    Route::get('/laporan', function (Request $request) {
        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate   = $request->input('end_date', now()->toDateString());

        $transaksiSelesai = collect();
        $kunjunganUmum = 0;
        $kunjunganGigi = 0;
        $totalPendapatan = 0;

        if (class_exists(Antrian::class) && Schema::hasTable('antrian')) {
            $kunjunganPeriode = Antrian::whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])->get();
            $kunjunganUmum = $kunjunganPeriode->filter(fn($item) => str_contains(strtolower($item->poli ?? ''), 'umum'))->count();
            $kunjunganGigi = $kunjunganPeriode->filter(fn($item) => str_contains(strtolower($item->poli ?? ''), 'gigi'))->count();

            $transaksiSelesai = $kunjunganPeriode->filter(fn($item) => strtolower($item->status ?? '') === 'selesai');
            $totalPendapatan = $transaksiSelesai->sum(function ($trx) {
                return (int) ($trx->biaya_konsultasi ?? 0) + (int) ($trx->biaya_obat ?? 0);
            });
        }

        $daftarObat = (class_exists(Obat::class) && Schema::hasTable('obats') && Schema::hasColumn('obats', 'nama_obat'))
            ? Obat::orderBy('nama_obat')->get()
            : collect();
        $totalStokObat = Schema::hasColumn('obats', 'stok') ? $daftarObat->sum('stok') : 0;

        return view('dokter.laporan', compact(
            'startDate', 'endDate', 'kunjunganUmum', 'kunjunganGigi',
            'totalStokObat', 'totalPendapatan', 'transaksiSelesai', 'daftarObat'
        ));
    })->name('laporan');

    Route::get('/obat', [ObatController::class, 'index'])->name('obat.index');
    Route::post('/obat/import-csv', [PasienController::class, 'importCsv'])->name('obat.importCsv');
    Route::post('/obat/import-csv', [PasienController::class, 'importCsv'])->name('obat.importCsv');
    Route::post('/obat', [ObatController::class, 'storeObat'])->name('obat.store');
    Route::put('/obat/{id}', [ObatController::class, 'update'])->name('obat.update');
    Route::patch('/obat/{id}/harga', [ObatController::class, 'updateHarga'])->name('obat.updateHarga');
    Route::post('/obat/batch', [ObatController::class, 'storeBatch'])->name('obat.storeBatch');
    Route::delete('/obat/{id}', [ObatController::class, 'destroy'])->name('obat.destroy');

});

// ==========================================
// RUTE KHUSUS PETUGAS & STAF (BEBAS ERROR KOLOM OBAT / RELASI)
// ==========================================
Route::middleware(['auth', 'role:petugas,staf'])->prefix('petugas')->name('petugas.')->group(function () {
    Route::get('/dashboard', function () {
        $pasiens = Schema::hasTable('pasiens') ? Pasien::orderBy('nama')->get() : collect();

        $antrians = collect();
        if (class_exists(Antrian::class) && Schema::hasTable('antrian')) {
            $queryAntrian = Antrian::whereDate('created_at', today())->orderByDesc('id');
            if (method_exists(Antrian::class, 'pasien')) {
                $queryAntrian->with('pasien');
            }
            $antrians = $queryAntrian->get();
        }

        // PERBAIKAN: Cek keberadaan kolom nama_obat dulu agar tidak error SQL 1054 saat tabel obats belum lengkap
        $obats = (class_exists(Obat::class) && Schema::hasTable('obats') && Schema::hasColumn('obats', 'nama_obat'))
            ? Obat::orderBy('nama_obat')->get()
            : collect();

        return view('petugas.dashboard', compact('pasiens', 'antrians', 'obats'));
    })->name('dashboard');

    // Data Pasien, Form Pendaftaran, & Impor CSV
    Route::get('/pasien', [PasienController::class, 'index'])->name('pasien.index');
    Route::get('/pasien/pendaftaran', [PasienController::class, 'create'])->name('pasien.create');
    Route::post('/pasien', [PasienController::class, 'store'])->name('pasien.store');
    Route::post('/pasien/import-csv', [PasienController::class, 'importCsv'])->name('pasien.importCsv');
    Route::put('/pasien/{id}', [PasienController::class, 'update'])->name('pasien.update');
    Route::patch('/pasien/{id}/reset-password', [PasienController::class, 'resetPassword'])->name('pasien.resetPassword');
    Route::delete('/pasien/{id}', [PasienController::class, 'destroy'])->name('pasien.destroy');

    // Antrian Poli & Penyerahan Obat FEFO
    Route::get('/antrian', [AntrianController::class, 'index'])->name('antrian.index');
    Route::post('/antrian', [AntrianController::class, 'store'])->name('antrian.store');
    Route::put('/antrian/{id}/status', [AntrianController::class, 'update'])->name('antrian.updateStatus');
    Route::patch('/antrian/{id}/batalkan', [AntrianController::class, 'batalkan'])->name('antrian.batalkan');
    Route::post('/antrian/{id}/serahkan-obat', [AntrianController::class, 'serahkanObat'])->name('antrian.serahkanObat');
    Route::get('/antrian/{id}/struk', [AntrianController::class, 'struk'])->name('antrian.struk');

    // Manajemen Master Obat, Harga Jual, & Stok Masuk Batch FEFO
    Route::get('/obat', [ObatController::class, 'index'])->name('obat.index');
    Route::post('/obat/import-csv', [PasienController::class, 'importCsv'])->name('obat.importCsv');
    Route::post('/obat/import-csv', [PasienController::class, 'importCsv'])->name('obat.importCsv');
    Route::post('/obat', [ObatController::class, 'storeObat'])->name('obat.store');
    Route::patch('/obat/{id}/harga', [ObatController::class, 'updateHarga'])->name('obat.updateHarga');
    Route::post('/obat/batch', [ObatController::class, 'storeBatch'])->name('obat.storeBatch');
    Route::delete('/obat/{id}', [ObatController::class, 'destroy'])->name('obat.destroy');

    Route::get('/ganti-password', function () {
        return view('petugas.ganti_password');
    })->name('ganti_password');

    Route::get('/riwayat-kunjungan', function () {
        $riwayat = collect();
        if (class_exists(Antrian::class) && Schema::hasTable('antrian')) {
            $q = Antrian::latest();
            if (method_exists(Antrian::class, 'pasien')) {
                $q->with('pasien');
            }
            $riwayat = $q->get();
        }
        return view('petugas.riwayat_kunjungan', compact('riwayat'));
    })->name('riwayat_kunjungan');
});

Route::middleware(['auth', 'role:staf'])->prefix('staf')->name('staf.')->group(function () {
    Route::get('/dashboard', function () {
        return redirect()->route('petugas.dashboard');
    })->name('dashboard');
});

// ==========================================
// RUTE PASIEN (Terbuka untuk role pasien, petugas, & staf)
// ==========================================
Route::middleware(['auth', 'role:pasien,petugas,staf'])->prefix('pasien')->name('pasien.')->group(function () {
    Route::get('/pendaftaran', [PasienController::class, 'create'])->name('pendaftaran');
    Route::post('/pendaftaran', [PasienController::class, 'store'])->name('pendaftaran.store');
});

// ==========================================
// RUTE AKTIVASI AKUN & DATA DEMO (TANPA TERMINAL)
// ==========================================
Route::get('/aktifkan-akun', function () {
    Artisan::call('db:seed', ['--force' => true]);
    return redirect()->route('login')->with('success', 'Akun petugas, dokter, dan admin berhasil diaktifkan! Silakan login.');
});
// Endpoint API Obat Acuan (Tanpa Prefix /api)
Route::get('/klinik/obat-acuan', [\App\Http\Controllers\Api\ObatAcuanController::class, 'index'])->name('klinik.obat_acuan');


Route::middleware(['auth', 'role:petugas,staf,admin'])
    ->post('/petugas/import-csv', [\App\Http\Controllers\PasienController::class, 'importCsv'])
    ->name('petugas.import_csv');


Route::delete('/petugas/antrian/{id}', function ($id) {
    $antrian = Antrian::findOrFail($id);
    $nomor = $antrian->nomor_antrian ?? ('#' . $id);
    $antrian->delete();
    return back()->with('success', "Data antrian {$nomor} berhasil dihapus. Silakan daftarkan ulang jika ada koreksi.");
})->middleware('auth')->name('petugas.antrian.destroy');


Route::post('/petugas/antrian/{id}/serahkan-obat', function ($id) {
    $antrian = Antrian::with('pasien')->findOrFail($id);
    $petugasNama = Auth::user()->nama_lengkap ?? Auth::user()->name ?? 'Petugas Apotek';

    $antrian->update([
        'status'           => 'selesai',
        'status_obat'      => 'sudah_diserahkan',
        'petugas_obat'     => $petugasNama,
        'waktu_serah_obat' => now(),
    ]);

    return back()->with('success', "Obat untuk pasien {$antrian->pasien->nama} ({$antrian->nomor_antrian}) telah diserahkan oleh {$petugasNama}. Status pasien selesai dan terhubung ke Dokter!");
})->middleware('auth')->name('petugas.antrian.serahkan_obat');
