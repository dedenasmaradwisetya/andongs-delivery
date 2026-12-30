<?php

namespace App\Support;

use App\Models\Tempat;

/**
 * Semua tempat populer: bawaan (config/lokasi.php) + yang ditambahkan admin (tabel tempat).
 * Format tiap tempat: ['nama' => 'Nama, alamat', 'lat' => ..., 'lng' => ..., 'id' => null|int]
 */
class DaftarTempat
{
    public static function semua(): array
    {
        $bawaan = collect(config('lokasi.titik', []))->map(fn ($t) => $t + ['id' => null, 'kategori' => 'Bawaan']);

        try {
            $tambahan = Tempat::orderBy('nama')->get()->map(fn (Tempat $t) => [
                'nama' => $t->namaLengkap(), 'lat' => $t->lat, 'lng' => $t->lng, 'id' => $t->id, 'kategori' => $t->kategori,
            ]);
        } catch (\Throwable) {
            $tambahan = collect(); // tabel belum dibuat (belum migrate)
        }

        return $bawaan->concat($tambahan)->values()->all();
    }
}
