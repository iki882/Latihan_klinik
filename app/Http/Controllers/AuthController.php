<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            $user = Auth::user();

            if (isset($user->is_active) && !$user->is_active) {
                Auth::logout();
                return back()->withErrors([
                    'username' => 'Akun Anda tidak aktif. Hubungi Admin.',
                ])->onlyInput('username');
            }

            $request->session()->regenerate();

            return $this->redirectByRole($user->role);
        }

        return back()->withErrors([
            'username' => 'Username atau password yang Anda masukkan salah.',
        ])->onlyInput('username');
    }

    private function redirectByRole(?string $role)
    {
        return match ($role) {
            'admin'   => redirect()->route('admin.staf'),
            'dokter'  => redirect()->route('dokter.antrian_poli'),
            'petugas' => redirect()->route('petugas.dashboard'),
            'staf'    => redirect()->route('staf.dashboard'),
            default   => redirect()->route('dashboard'),
        };
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}