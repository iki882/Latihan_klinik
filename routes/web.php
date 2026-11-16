<?php

use App\Http\Controllers\AntrianController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PasienController;
use App\Models\Pasien;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->get('/dashboard', function () {
    return match (Auth::user()->role) {
        'admin'   => redirect()->route('admin.staf'),
        'dokter'  => redirect()->route('dokter.antrian_poli'),
        'petugas' => redirect()->route('petugas.dashboard'),
        'staf'    => redirect()->route('staf.dashboard'),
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
    Route::get('/antrian-poli', function () {
        $poliDokter = Auth::user()->poli ?? 'Umum';
        $pasien  = Schema::hasTable('pasiens') ? Pasien::latest()->get() : collect();

        $antrian = collect();
        if (class_exists(\App\Models\Antrian::class) && Schema::hasTable('antrians')) {
            $query = \App\Models\Antrian::whereDate('created_at', today());
            if (Schema::hasColumn('antrians', 'poli')) {
                $query->where('poli', 'like', "%{$poliDokter}%");
            }
            $antrian = $query->orderBy('id')->get();
        }

        $obat = class_exists(\App\Models\Obat::class) && Schema::hasTable('obats')
            ? \App\Models\Obat::latest()->get()
            : collect();

        return view('dokter.antrian_poli', compact('pasien', 'antrian', 'obat'));
    })->name('antrian_poli');

    Route::patch('/antrian/{id}/mulai-periksa', function ($id) {
        if (class_exists(\App\Models\Antrian::class)) {
            $antrian = \App\Models\Antrian::findOrFail($id);
            if (strtolower($antrian->status) === 'menunggu') {
                $antrian->update(['status' => 'Diperiksa']);
                return back()->with('success', 'Pasien dipanggil. Status berubah menjadi Diperiksa.');
            }
            return back()->with('error', 'Status antrian tidak boleh loncat tahap.');
        }
        return back();
    })->name('antrian.mulai_periksa');

    Route::get('/rekam-medis/{id?}', function ($id = null) {
        $antrian = (class_exists(\App\Models\Antrian::class) && $id) ? \App\Models\Antrian::find($id) : null;
        $daftarObat = (class_exists(\App\Models\Obat::class) && Schema::hasTable('obats'))
            ? \App\Models\Obat::orderBy('nama_obat')->get()
            : collect();

        return view('dokter.rekam_medis', compact('id', 'antrian', 'daftarObat'));
    })->name('rekam_medis');

    Route::post('/rekam-medis/{id}', function (Request $request, $id) {
        $request->validate([
            'diagnosis' => 'required|string',
        ]);

        if (class_exists(\App\Models\Antrian::class)) {
            $antrian = \App\Models\Antrian::findOrFail($id);

            if (strtolower($antrian->status) !== 'diperiksa') {
                return back()->with('error', 'Status antrian harus Diperiksa sebelum dikirim ke Menunggu Obat.');
            }

            $updateData = ['status' => 'Menunggu Obat'];
            if (Schema::hasColumn('antrians', 'diagnosis')) {
                $updateData['diagnosis'] = $request->diagnosis;
            }
            if (Schema::hasColumn('antrians', 'keluhan') && $request->filled('keluhan')) {
                $updateData['keluhan'] = $request->keluhan;
            }
            $antrian->update($updateData);
        }

        return redirect()->route('dokter.antrian_poli')->with('success', 'Diagnosis & resep disimpan. Status kunjungan menjadi Menunggu Obat.');
    })->name('rekam_medis.store');

    Route::get('/riwayat-pasien/{id?}', function ($id = null) {
        return view('dokter.riwayat_pasien', compact('id'));
    })->name('riwayat_pasien');

    Route::get('/laporan', function (Request $request) {
        $startDate = $request->input('start_date', now()->startOfMonth()->toDateString());
        $endDate   = $request->input('end_date', now()->toDateString());

        $transaksiSelesai = collect();
        $kunjunganUmum = 0;
        $kunjunganGigi = 0;
        $totalPendapatan = 0;

        if (class_exists(\App\Models\Antrian::class) && Schema::hasTable('antrians')) {
            $kunjunganPeriode = \App\Models\Antrian::whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])->get();
            $kunjunganUmum = $kunjunganPeriode->filter(fn($item) => str_contains(strtolower($item->poli ?? ''), 'umum'))->count();
            $kunjunganGigi = $kunjunganPeriode->filter(fn($item) => str_contains(strtolower($item->poli ?? ''), 'gigi'))->count();

            $transaksiSelesai = $kunjunganPeriode->filter(fn($item) => strtolower($item->status ?? '') === 'selesai');
            $totalPendapatan = $transaksiSelesai->sum(function ($trx) {
                return (int) ($trx->biaya_konsultasi ?? 0) + (int) ($trx->biaya_obat ?? 0);
            });
        }

        $daftarObat = (class_exists(\App\Models\Obat::class) && Schema::hasTable('obats'))
            ? \App\Models\Obat::orderBy('nama_obat')->get()
            : collect();
        $totalStokObat = $daftarObat->sum('stok');

        return view('dokter.laporan', compact(
            'startDate', 'endDate', 'kunjunganUmum', 'kunjunganGigi',
            'totalStokObat', 'totalPendapatan', 'transaksiSelesai', 'daftarObat'
        ));
    })->name('laporan');
});

// ==========================================
// RUTE KHUSUS PETUGAS & STAF
// ==========================================
Route::middleware(['auth', 'role:petugas'])->prefix('petugas')->name('petugas.')->group(function () {
    Route::get('/dashboard', function () {
        return view('petugas.dashboard');
    })->name('dashboard');

    Route::get('/pasien', [PasienController::class, 'index'])->name('pasien.index');
    Route::post('/pasien', [PasienController::class, 'store'])->name('pasien.store');
    Route::put('/pasien/{id}', [PasienController::class, 'update'])->name('pasien.update');
    Route::delete('/pasien/{id}', [PasienController::class, 'destroy'])->name('pasien.destroy');

    Route::get('/antrian', [AntrianController::class, 'index'])->name('antrian.index');
    Route::post('/antrian', [AntrianController::class, 'store'])->name('antrian.store');
    Route::put('/antrian/{id}/status', [AntrianController::class, 'update'])->name('antrian.updateStatus');

    Route::get('/ganti-password', function () {
        return view('petugas.ganti_password');
    })->name('ganti_password');

    Route::get('/riwayat-kunjungan', function () {
        return view('petugas.riwayat_kunjungan');
    })->name('riwayat_kunjungan');
});

Route::middleware(['auth', 'role:staf'])->prefix('staf')->name('staf.')->group(function () {
    Route::get('/dashboard', function () {
        return view('petugas.dashboard');
    })->name('dashboard');
});

// ==========================================
// RUTE PASIEN
// ==========================================
Route::middleware(['auth', 'role:pasien'])->prefix('pasien')->name('pasien.')->group(function () {
    Route::get('/pendaftaran', function () {
        return view('pasien.pendaftaran');
    })->name('pendaftaran');
});
