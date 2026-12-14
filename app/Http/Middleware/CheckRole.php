<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     *   Route::middleware(['auth', 'role:admin'])
     *   Route::middleware(['auth', 'role:petugas'])
     *   Route::middleware(['auth', 'role:pengunjung'])
     *   Route::middleware(['auth', 'role:admin,petugas'])
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! auth()->check()) {
            return redirect()->route('auth.login');
        }

        $userRole = auth()->user()->role ?? null;

        if (! in_array($userRole, $roles)) {
            $tujuan = match ($userRole) {
                'admin'      => 'admin.dashboard',
                'petugas'    => 'petugas.dashboard',
                'pengunjung' => 'pengunjung.dashboard',
                default      => null,
            };

            if ($tujuan) {
                return redirect()->route($tujuan)
                    ->with('error', 'Anda tidak memiliki akses ke halaman tersebut.');
            }

            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        return $next($request);
    }
}