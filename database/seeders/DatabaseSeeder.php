<?php

namespace Database\Seeders;

use App\Models\Obat;
use App\Models\Pasien;
use App\Models\StokBatch;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Staf Klinik
        $accounts = [
            [
                'username'     => 'admin',
                'password'     => Hash::make('AdminKlinik2026!'),
                'nama_lengkap' => 'Administrator Klinik',
                'role'         => 'admin',
                'poli'         => null,
            ],
            [
                'username'     => 'dokter',
                'password'     => Hash::make('DokterKlinik2026!'),
                'nama_lengkap' => 'dr. Budi Santoso',
                'role'         => 'dokter',
                'poli'         => 'UMUM',
            ],
            [
                'username'     => 'dokter_gigi',
                'password'     => Hash::make('DokterKlinik2026!'),
                'nama_lengkap' => 'drg. Sinta Maharani',
                'role'         => 'dokter',
                'poli'         => 'GIGI',
            ],
            [
                'username'     => 'petugas',
                'password'     => Hash::make('PetugasKlinik2026!'),
                'nama_lengkap' => 'Petugas Pendaftaran',
                'role'         => 'petugas',
                'poli'         => null,
            ],
            [
                'username'     => 'staf',
                'password'     => Hash::make('StafKlinik2026!'),
                'nama_lengkap' => 'Staf Klinik',
                'role'         => 'staf',
                'poli'         => null,
            ],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['username' => $account['username']],
                [
                    'password'     => $account['password'],
                    'nama_lengkap' => $account['nama_lengkap'],
                    'role'         => $account['role'],
                    'poli'         => $account['poli'],
                    'is_active'    => true,
                ]
            );
        }

        // 2. Data Demo Pasien
        if (Schema::hasTable('pasiens')) {
            $pasienDemo = [
                [
                    'no_rm'         => 'RM-000001',
                    'nik'           => '3204011508950001',
                    'nama'          => 'Budi Santoso',
                    'jenis_kelamin' => 'L',
                    'tanggal_lahir' => '1995-08-15',
                    'telepon'       => '081234567890',
                    'alamat'        => 'Jl. Merdeka No. 12, Katapang',
                    'jenis_pasien'  => 'Umum',
                ],
                [
                    'no_rm'         => 'RM-000002',
                    'nik'           => '3204016204980002',
                    'nama'          => 'Siti Aminah',
                    'jenis_kelamin' => 'P',
                    'tanggal_lahir' => '1998-04-22',
                    'telepon'       => '081298765432',
                    'alamat'        => 'Jl. Terusan Kopo No. 45',
                    'jenis_pasien'  => 'BPJS',
                ],
            ];

            foreach ($pasienDemo as $p) {
                Pasien::updateOrCreate(['nik' => $p['nik']], $p);
            }
        }

        // 3. Data Demo Obat (hanya dijalankan jika kolom nama_obat / nama sudah dibuat di migration)
        $kolomNamaObat = Schema::hasColumn('obats', 'nama_obat')
            ? 'nama_obat'
            : (Schema::hasColumn('obats', 'nama') ? 'nama' : null);

        if ($kolomNamaObat && class_exists(Obat::class)) {
            $hasSatuan = Schema::hasColumn('obats', 'satuan');
            $hasHarga  = Schema::hasColumn('obats', 'harga_jual') ? 'harga_jual' : (Schema::hasColumn('obats', 'harga') ? 'harga' : null);
            $hasStok   = Schema::hasColumn('obats', 'stok');

            $dataPcm = [];
            if ($hasSatuan) $dataPcm['satuan'] = 'Tablet';
            if ($hasHarga)  $dataPcm[$hasHarga] = 5000;
            if ($hasStok)   $dataPcm['stok'] = 5;
            Obat::updateOrCreate([$kolomNamaObat => 'Paracetamol 500mg'], $dataPcm);
        }
    }
}