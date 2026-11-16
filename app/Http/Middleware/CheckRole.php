<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        // TAMBAHKAN BARIS INI UNTUK MENGECEK DATA
        ([
            'user_login' => $request->user(),
            'role_di_database' => $request->user()->role ?? null,
            'role_yang_diminta_route' => $role,
            'apakah_sama' => ($request->user()->role ?? null) === $role,
        ]);

        if ($request->user() && $request->user()->role === $role) {
            return $next($request);
        }

        abort(403, 'Unauthorized.');
    }
}
