<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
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
    }
}
