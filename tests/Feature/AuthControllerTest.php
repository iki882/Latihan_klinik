<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public static function seededAccounts(): array
    {
        return [
            'admin' => ['admin', 'AdminKlinik2026!'],
            'staf' => ['staf', 'StafKlinik2026!'],
            'petugas' => ['petugas', 'PetugasKlinik2026!'],
            'dokter' => ['dokter', 'DokterKlinik2026!'],
        ];
    }

    #[DataProvider('seededAccounts')]
    public function test_seeded_account_can_login_and_open_its_landing_page(
        string $username,
        string $password
    ): void {
        $this->seed();

        $this->post('/login', [
            'username' => $username,
            'password' => $password,
        ])->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('laporan.index')
            ->assertViewHas('pasiens');
    }

    public function test_doctor_can_open_the_examination_screen(): void
    {
        $doctor = User::factory()->create([
            'role' => 'dokter',
            'poli' => 'Dokter Umum',
        ]);

        $this->actingAs($doctor)
            ->get(route('dokter.rekam_medis'))
            ->assertOk()
            ->assertSee('Pemeriksaan — U-002')
            ->assertSee('Resep Obat')
            ->assertSee('Selesai Periksa');
    }
}
