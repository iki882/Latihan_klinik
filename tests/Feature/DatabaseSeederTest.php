<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_one_admin_user_and_can_be_run_again(): void
    {
        $this->seed();
        $this->seed();

        $admin = User::where('username', 'admin')->firstOrFail();

        $this->assertSame(1, User::count());
        $this->assertSame('Administrator klinik', $admin->nama_lengkap);
        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertTrue(Hash::check('password123', $admin->password));
    }
}
