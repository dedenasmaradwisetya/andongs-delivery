<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Menampilkan foto (profil, patokan, dokumen driver) hanya untuk pengguna yang sudah login.
 * Foto disimpan privat di storage/app/private/foto, jadi tidak bisa dibuka sembarang orang.
 *
 * Dokumen driver (SIM, STNK, KTP) di foto/dokumen/{id_user}/... lebih ketat:
 * hanya pemiliknya sendiri dan admin yang boleh membuka.
 */
class FotoController extends Controller
{
    public function tampil(Request $request, string $path)
    {
        abort_if(str_contains($path, '..'), 404);

        if (str_starts_with($path, 'dokumen/')) {
            $pemilik = (int) explode('/', $path)[1];
            $user = $request->user();
            abort_unless($user->isAdmin() || $user->id === $pemilik, 403);
        }

        $lokasi = 'foto/'.$path;
        abort_unless(Storage::disk('local')->exists($lokasi), 404);

        return Storage::disk('local')->response($lokasi);
    }
}
