<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi halaman hanya untuk role tertentu.
 * Contoh pemakaian di route: ->middleware('role:driver')
 */
class CekRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            abort(403, 'Kamu tidak punya akses ke halaman ini.');
        }

        // Akun dinonaktifkan admin saat sedang login: langsung dikeluarkan
        if (! $user->isAktif()) {
            $user->driver?->update(['status' => 'offline']);
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login', ['peran' => $user->role])
                ->withErrors(['email' => 'Punten, akun ini sedang dinonaktifkan admin. Hubungi admin Hayu Subang.']);
        }

        return $next($request);
    }
}
