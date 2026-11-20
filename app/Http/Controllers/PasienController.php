<?php

namespace App\Http\Controllers;

use App\Models\Obat;
use App\Models\Pasien;
use App\Models\StokBatch;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PasienController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $pasiens = Pasien::when($search, function ($query, $search) {
            return $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%")
                  ->orWhere('no_rm', 'like', "%{$search}%");
            });
        })
        ->latest()
        ->paginate(10);

        return view('petugas.pasien_index', compact('pasiens', 'search'));
    }

    public function create()
    {
        return view('pasien.pendaftaran');
    }

    public function store(Request $request)
    {
        $request->validate([
            'no_rm'         => 'nullable|string|max:50|unique:pasiens,no_rm',
            'nama'          => 'required|string|max:255',
            'nik'           => 'required|digits:16|unique:pasiens,nik',
            'tanggal_lahir' => 'nullable|date',
            'jenis_kelamin' => 'required|in:L,P,Laki-laki,Perempuan',
            'alamat'        => 'nullable|string',
            'telepon'       => 'nullable|string|max:20',
            'no_hp'         => 'nullable|string|max:20',
            'jenis_pasien'  => 'required|in:Umum,BPJS',
        ]);

        if ($request->filled('no_rm')) {
            $noRm = $request->no_rm;
        } else {
            $lastPasien = Pasien::orderBy('id', 'desc')->first();
            $nextId = $lastPasien ? $lastPasien->id + 1 : 1;
            $noRm = 'RM-' . str_pad($nextId, 6, '0', STR_PAD_LEFT);
        }

        $nomorTelepon = $request->input('telepon') ?? $request->input('no_hp');

        $dataSimpan = [
            'no_rm'         => $noRm,
            'nama'          => ucwords(strtolower($request->nama)),
            'nik'           => $request->nik,
            'tanggal_lahir' => $request->tanggal_lahir,
            'jenis_kelamin' => str_starts_with(strtoupper($request->jenis_kelamin), 'P') ? 'P' : 'L',
            'alamat'        => $request->alamat,
            'jenis_pasien'  => $request->jenis_pasien,
        ];

        if (Schema::hasColumn('pasiens', 'telepon')) $dataSimpan['telepon'] = $nomorTelepon;
        if (Schema::hasColumn('pasiens', 'no_hp'))   $dataSimpan['no_hp'] = $nomorTelepon;

        $pasien = Pasien::create($dataSimpan);

        return redirect()->route('petugas.dashboard', ['pasien_id' => $pasien->id])
            ->with('success', 'Pasien baru berhasil didaftarkan dengan No. RM: ' . $noRm);
    }

    public function update(Request $request, $id)
    {
        $pasien = Pasien::findOrFail($id);

        $request->validate([
            'nama'          => 'required|string|max:255',
            'nik'           => 'required|digits:16|unique:pasiens,nik,' . $id,
            'tanggal_lahir' => 'nullable|date',
            'jenis_kelamin' => 'required|in:L,P,Laki-laki,Perempuan',
            'alamat'        => 'nullable|string',
            'telepon'       => 'nullable|string|max:20',
            'no_hp'         => 'nullable|string|max:20',
            'jenis_pasien'  => 'required|in:Umum,BPJS',
        ]);

        $nomorTelepon = $request->input('telepon') ?? $request->input('no_hp');

        $dataUpdate = [
            'nama'          => ucwords(strtolower($request->nama)),
            'nik'           => $request->nik,
            'tanggal_lahir' => $request->tanggal_lahir,
            'jenis_kelamin' => str_starts_with(strtoupper($request->jenis_kelamin), 'P') ? 'P' : 'L',
            'alamat'        => $request->alamat,
            'jenis_pasien'  => $request->jenis_pasien,
        ];

        if (Schema::hasColumn('pasiens', 'telepon')) $dataUpdate['telepon'] = $nomorTelepon;
        if (Schema::hasColumn('pasiens', 'no_hp'))   $dataUpdate['no_hp'] = $nomorTelepon;

        $pasien->update($dataUpdate);

        return redirect()->route('petugas.pasien.index')->with('success', 'Data pasien telah diperbarui.');
    }

    public function destroy($id)
    {
        Pasien::findOrFail($id)->delete();
        return redirect()->route('petugas.pasien.index')->with('success', 'Data pasien berhasil dihapus.');
    }

    public function importCsv(Request $request)
    {
        $files = [];
        if ($request->hasFile('files_csv')) {
            $files = $request->file('files_csv');
        } elseif ($request->hasFile('file_csv')) {
            $files = [$request->file('file_csv')];
        }

        if (empty($files)) {
            return back()->with('error', 'Pilih minimal 1 file CSV terlebih dahulu.');
        }

        // Proses file master (obat, poli, pasien) terlebih dahulu sebelum batch / seed stok
        usort($files, function ($a, $b) {
            $prio = fn($name) => str_contains($name, 'batch') || str_contains($name, 'seed') ? 2 : 1;
            return $prio(strtolower($a->getClientOriginalName())) <=> $prio(strtolower($b->getClientOriginalName()));
        });

        $ringkasan = [];

        foreach ($files as $file) {
            $origName = strtolower($file->getClientOriginalName());
            $lines = file($file->getRealPath(), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (count($lines) < 2) {
                $ringkasan[] = "{$file->getClientOriginalName()}: file kosong";
                continue;
            }

            $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $lines[0]);
            $delimiter = str_contains($firstLine, ';') ? ';' : ',';
            $headers = array_map(
                fn($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', $h), " \t\n\r\0\x0B\"'")),
                str_getcsv($firstLine, $delimiter)
            );

            $rows = [];
            for ($i = 1; $i < count($lines); $i++) {
                $cols = str_getcsv($lines[$i], $delimiter);
                if (count($cols) < 1) continue;
                $item = [];
                foreach ($headers as $idx => $h) {
                    $item[$h] = isset($cols[$idx]) ? trim($cols[$idx], " \t\n\r\0\x0B\"'") : null;
                }
                $rows[] = $item;
            }

            if (str_contains($origName, 'poli') || in_array('nama_poli', $headers)) {
                $count = $this->prosesCsvPoli($rows);
                $ringkasan[] = "{$file->getClientOriginalName()} ({$count} data poli)";
            } elseif (str_contains($origName, 'batch') || str_contains($origName, 'seed') || in_array('nomor_batch', $headers) || in_array('kode_batch', $headers) || in_array('tanggal_kedaluwarsa', $headers) || in_array('expired_date', $headers)) {
                $count = $this->prosesCsvBatch($rows);
                $ringkasan[] = "{$file->getClientOriginalName()} ({$count} batch stok)";
            } elseif (str_contains($origName, 'obat') || in_array('nama_obat', $headers) || in_array('satuan', $headers)) {
                $count = $this->prosesCsvObat($rows);
                $ringkasan[] = "{$file->getClientOriginalName()} ({$count} master obat)";
            } else {
                [$baru, $gabung] = $this->prosesCsvPasien($rows);
                $ringkasan[] = "{$file->getClientOriginalName()} ({$baru} pasien baru, {$gabung} NIK digabung)";
            }
        }

        return back()->with('success', 'Impor CSV Berhasil: ' . implode(' | ', $ringkasan));
    }

    private function prosesCsvPasien(array $rows): array
    {
        $baru = 0;
        $gabung = 0;

        foreach ($rows as $data) {
            $nik = preg_replace('/\D/', '', $data['nik'] ?? '');
            if (strlen($nik) !== 16) continue;

            $rawNama = $data['nama'] ?? $data['nama_pasien'] ?? $data['nama_lengkap'] ?? 'Tanpa Nama';
            $nama = ucwords(strtolower(preg_replace('/\s+/', ' ', $rawNama)));

            $rawTgl = $data['tanggal_lahir'] ?? $data['tgl_lahir'] ?? null;
            $tanggalLahir = null;
            if (!empty($rawTgl)) {
                foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'] as $fmt) {
                    try {
                        $tanggalLahir = Carbon::createFromFormat($fmt, $rawTgl)->format('Y-m-d');
                        break;
                    } catch (\Exception $e) {}
                }
            }

            $rawJk = strtoupper($data['jenis_kelamin'] ?? $data['jk'] ?? 'L');
            $jenisKelamin = str_starts_with($rawJk, 'P') ? 'P' : 'L';

            $rawJenis = strtoupper($data['jenis_pasien'] ?? $data['penjamin'] ?? 'UMUM');
            $jenisPasien = str_contains($rawJenis, 'BPJS') ? 'BPJS' : 'Umum';

            $noHp = $data['no_hp'] ?? $data['telepon'] ?? $data['no_telepon'] ?? null;
            $alamat = $data['alamat'] ?? null;

            $existing = Pasien::where('nik', $nik)->first();

            $payload = [
                'nama'          => $nama,
                'tanggal_lahir' => $tanggalLahir ?? ($existing->tanggal_lahir ?? null),
                'jenis_kelamin' => $jenisKelamin,
                'alamat'        => !empty($alamat) ? $alamat : ($existing->alamat ?? null),
                'jenis_pasien'  => $jenisPasien,
            ];

            if (Schema::hasColumn('pasiens', 'telepon')) $payload['telepon'] = !empty($noHp) ? $noHp : ($existing->telepon ?? null);
            if (Schema::hasColumn('pasiens', 'no_hp'))   $payload['no_hp'] = !empty($noHp) ? $noHp : ($existing->no_hp ?? null);

            if ($existing) {
                $existing->update($payload);
                $gabung++;
            } else {
                $last = Pasien::orderBy('id', 'desc')->first();
                $nextId = $last ? $last->id + 1 : 1;
                $payload['nik'] = $nik;
                $payload['no_rm'] = !empty($data['no_rm']) ? $data['no_rm'] : ('RM-' . str_pad($nextId, 6, '0', STR_PAD_LEFT));
                Pasien::create($payload);
                $baru++;
            }
        }

        return [$baru, $gabung];
    }

    private function prosesCsvObat(array $rows): int
    {
        $table = null;
        foreach (['obats', 'obat'] as $candidate) {
            if (Schema::hasTable($candidate)) {
                $table = $candidate;
                break;
            }
        }

        if (!$table) {
            return 0;
        }

        $colNama = Schema::hasColumn($table, 'nama_obat')
            ? 'nama_obat'
            : (Schema::hasColumn($table, 'nama') ? 'nama' : null);

        if (!$colNama) {
            return 0;
        }

        $count = 0;

        foreach ($rows as $data) {
            $namaObat = trim((string) ($data['nama_obat'] ?? $data['nama'] ?? $data['obat'] ?? ''));
            if ($namaObat === '') {
                continue;
            }

            $kodeObat = trim((string) ($data['kode_obat'] ?? $data['kode'] ?? ''));
            $payload = [];

            if ($kodeObat !== '' && Schema::hasColumn($table, 'kode_obat')) {
                $payload['kode_obat'] = $kodeObat;
            } elseif ($kodeObat !== '' && Schema::hasColumn($table, 'kode')) {
                $payload['kode'] = $kodeObat;
            }

            if (Schema::hasColumn($table, 'kategori') && !empty($data['kategori'])) {
                $payload['kategori'] = $data['kategori'];
            }
            if (Schema::hasColumn($table, 'satuan')) {
                $payload['satuan'] = !empty($data['satuan']) ? $data['satuan'] : 'Tablet';
            }
            if (Schema::hasColumn($table, 'harga_beli') && isset($data['harga_beli'])) {
                $payload['harga_beli'] = (float) preg_replace('/[^\d.]/', '', (string) $data['harga_beli']);
            }
            if (Schema::hasColumn($table, 'harga_jual') && isset($data['harga_jual'])) {
                $payload['harga_jual'] = (float) preg_replace('/[^\d.]/', '', (string) $data['harga_jual']);
            }
            if (Schema::hasColumn($table, 'stok') && isset($data['stok'])) {
                $payload['stok'] = (int) $data['stok'];
            }
            if (Schema::hasColumn($table, 'stok_minimal') && isset($data['stok_minimal'])) {
                $payload['stok_minimal'] = (int) $data['stok_minimal'];
            }
            if (Schema::hasColumn($table, 'updated_at')) {
                $payload['updated_at'] = now();
            }

            $exists = DB::table($table)->where($colNama, $namaObat)->exists();

            if ($exists) {
                if (!empty($payload)) {
                    DB::table($table)->where($colNama, $namaObat)->update($payload);
                }
            } else {
                $insertData = array_merge([$colNama => $namaObat], $payload);
                if (Schema::hasColumn($table, 'created_at')) {
                    $insertData['created_at'] = now();
                }
                DB::table($table)->insert($insertData);
            }

            $count++;
        }

        return $count;
    }

    private function prosesCsvBatch(array $rows): int
    {
        if (!Schema::hasTable('stok_batches') || !Schema::hasTable('obats')) return 0;
        $count = 0;

        foreach ($rows as $data) {
            $namaObat = $data['nama_obat'] ?? $data['obat'] ?? null;
            $kodeObat = $data['kode_obat'] ?? null;

            $obat = null;
            if (!empty($data['obat_id'])) {
                $obat = Obat::find($data['obat_id']);
            }
            if (!$obat && !empty($kodeObat) && Schema::hasColumn('obats', 'kode_obat')) {
                $obat = Obat::where('kode_obat', $kodeObat)->first();
            }
            if (!$obat && !empty($namaObat)) {
                $obat = Obat::firstOrCreate(
                    ['nama_obat' => $namaObat],
                    ['satuan' => $data['satuan'] ?? 'Tablet', 'harga_jual' => 0, 'stok' => 0]
                );
            }
            if (!$obat) continue;

            $batch = $data['nomor_batch'] ?? $data['kode_batch'] ?? $data['batch'] ?? ('BCH-' . rand(1000, 9999));
            $stok = (int) ($data['stok'] ?? $data['jumlah'] ?? $data['qty'] ?? 0);

            $rawExp = $data['tanggal_kedaluwarsa'] ?? $data['expired_date'] ?? $data['exp'] ?? null;
            $expDate = now()->addMonths(6)->toDateString();
            if (!empty($rawExp)) {
                foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'] as $fmt) {
                    try {
                        $expDate = Carbon::createFromFormat($fmt, $rawExp)->format('Y-m-d');
                        break;
                    } catch (\Exception $e) {}
                }
            }

            if (class_exists(StokBatch::class)) {
                StokBatch::updateOrCreate(
                    ['obat_id' => $obat->id, 'nomor_batch' => $batch],
                    ['stok' => $stok, 'tanggal_kedaluwarsa' => $expDate]
                );
            } else {
                DB::table('stok_batches')->updateOrInsert(
                    ['obat_id' => $obat->id, 'nomor_batch' => $batch],
                    ['stok' => $stok, 'tanggal_kedaluwarsa' => $expDate, 'updated_at' => now(), 'created_at' => now()]
                );
            }

            if (Schema::hasColumn('obats', 'stok')) {
                $totalStok = DB::table('stok_batches')->where('obat_id', $obat->id)->sum('stok');
                $obat->update(['stok' => $totalStok]);
            }

            $count++;
        }

        return $count;
    }

    private function prosesCsvPoli(array $rows): int
    {
        $table = null;
        foreach (['polis', 'master_polis', 'poli'] as $candidate) {
            if (Schema::hasTable($candidate)) {
                $table = $candidate;
                break;
            }
        }

        if (!$table) {
            return 0;
        }

        $colNama = Schema::hasColumn($table, 'nama_poli')
            ? 'nama_poli'
            : (Schema::hasColumn($table, 'nama') ? 'nama' : null);

        if (!$colNama) {
            return 0;
        }

        $count = 0;

        foreach ($rows as $data) {
            $namaPoli = trim((string) ($data['nama_poli'] ?? $data['poli'] ?? $data['nama'] ?? $data['unit'] ?? ''));
            if ($namaPoli === '') {
                continue;
            }

            $kodePoli = trim((string) ($data['kode_poli'] ?? $data['kode'] ?? substr(strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $namaPoli)), 0, 4)));

            $payload = [];

            if (Schema::hasColumn($table, 'kode_poli')) {
                $payload['kode_poli'] = $kodePoli;
            } elseif (Schema::hasColumn($table, 'kode')) {
                $payload['kode'] = $kodePoli;
            }
            if (Schema::hasColumn($table, 'keterangan') && isset($data['keterangan'])) {
                $payload['keterangan'] = $data['keterangan'];
            }
            if (Schema::hasColumn($table, 'status')) {
                $payload['status'] = $data['status'] ?? 'aktif';
            }
            if (Schema::hasColumn($table, 'updated_at')) {
                $payload['updated_at'] = now();
            }

            $exists = DB::table($table)->where($colNama, $namaPoli)->exists();

            if ($exists) {
                if (!empty($payload)) {
                    DB::table($table)->where($colNama, $namaPoli)->update($payload);
                }
            } else {
                $insertData = array_merge([$colNama => $namaPoli], $payload);
                if (Schema::hasColumn($table, 'created_at')) {
                    $insertData['created_at'] = now();
                }
                DB::table($table)->insert($insertData);
            }

            $count++;
        }

        return $count;
    }
}