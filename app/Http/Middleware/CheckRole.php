<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $userRole = strtolower(trim((string) Auth::user()->role));
        $allowedRoles = array_map(fn($r) => strtolower(trim($r)), $roles);

        if (!in_array($userRole, $allowedRoles, true)) {
            $homeRoute = match ($userRole) {
                'admin'   => 'admin.staf',
                'dokter'  => 'dokter.antrian_poli',
                'petugas', 'staf' => 'petugas.dashboard',
                'pasien'  => 'pasien.pendaftaran',
                default   => 'login',
            };

            return redirect()->route($homeRoute)
                ->with('error', "Akses dialihkan: peran Anda ({$userRole}) tidak memiliki izin membuka halaman tersebut.");
        }

        return $next($request);
    }
}
