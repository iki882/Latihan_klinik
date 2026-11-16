<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_all_staff_accounts_and_can_be_run_again(): void
    {
        $this->seed();
        $this->seed();

        $accounts = [
            'admin' => ['admin', 'AdminKlinik2026!'],
            'staf' => ['staf', 'StafKlinik2026!'],
            'petugas' => ['petugas', 'PetugasKlinik2026!'],
            'dokter' => ['dokter', 'DokterKlinik2026!'],
        ];

        $this->assertSame(4, User::count());

        foreach ($accounts as $username => [$role, $password]) {
            $user = User::where('username', $username)->firstOrFail();

            $this->assertSame($role, $user->role);
            $this->assertTrue($user->is_active);
            $this->assertTrue(Hash::check($password, $user->password));
        }
    }
}
