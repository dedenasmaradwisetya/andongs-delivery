<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Pilihan mode siang / malam disimpan di akun pengguna (dipanggil dari public/js/tema.js).
 * Berubah hanya kalau pengguna sendiri menekan tombol mode.
 */
class TemaController extends Controller
{
    /** Mode yang tersimpan di akun (dipakai halaman lain yang sedang terbuka untuk menyamakan diri). */
    public function baca(Request $request)
    {
        $tema = Schema::hasColumn('users', 'tema') ? $request->user()->tema : null;

        return response()->json(['tema' => in_array($tema, ['siang', 'malam'], true) ? $tema : null])
            ->header('Cache-Control', 'no-store');
    }

    public function simpan(Request $request)
    {
        $data = $request->validate(['tema' => ['required', 'in:siang,malam']]);

        // Kolom baru dibuat oleh: php artisan migrate
        if (Schema::hasColumn('users', 'tema')) {
            $request->user()->forceFill(['tema' => $data['tema']])->save();
        }

        return response()->noContent();
    }
}
