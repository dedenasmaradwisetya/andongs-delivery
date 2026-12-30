<?php

namespace App\Support;

use App\Models\Restoran;

/**
 * Semua restoran Hayu Food dari database (dikelola admin di menu Restoran).
 * Restoran bawaan di config/lokasi.php sudah diimpor ke database, jadi bisa diedit juga.
 * Kalau database belum berisi restoran (belum migrate), memakai config/lokasi.php.
 * Format sama dengan config: ['nama', 'lat', 'lng', 'menu' => [nama => harga], 'harga_coret' => [nama => harga], 'sumber', 'id']
 * Restoran tambahan hanya tampil kalau aktif & punya minimal 1 menu yang tersedia.
 */
class DaftarRestoran
{
    /** Restoran ada di dalam area layanan yang berlaku sekarang (kabupaten / kecamatan pilihan admin)? */
    public static function dalamArea(array $resto): bool
    {
        return WilayahSubang::berisi((float) $resto['lat'], (float) $resto['lng']);
    }

    /**
     * Sidik isi restoran (nama, menu, harga). Dikirim bersama formulir pesanan supaya ketahuan
     * kalau resto mengubah menu / harga selagi pelanggan memilih.
     */
    public static function sidik(array $resto): string
    {
        return md5(json_encode([$resto['id'] ?? null, $resto['nama'], $resto['menu']]));
    }

    public static function semua(): array
    {
        try {
            if (! Restoran::query()->exists()) {
                throw new \RuntimeException('Belum ada restoran di database');
            }

            return Restoran::with(['menu' => fn ($q) => $q->where('tersedia', true)])
                ->where('aktif', true)->where('buka', true)->orderBy('id')->get()
                ->filter(fn (Restoran $r) => $r->menu->isNotEmpty())
                ->map(fn (Restoran $r) => [
                    'nama' => $r->namaLengkap(),
                    'lat' => $r->lat,
                    'lng' => $r->lng,
                    'menu' => $r->menu->pluck('harga', 'nama')->all(),
                    'harga_coret' => $r->menu->filter(fn ($m) => $m->harga_coret > $m->harga)->pluck('harga_coret', 'nama')->all(),
                    'sumber' => $r->sumber ?: 'Harga dari restoran (diinput admin)',
                    'id' => $r->id,
                    'jenis' => Restoran::jenisDari($r->kategori),
                ])->values()->all();
        } catch (\Throwable) {
            // Tabel belum dibuat / masih kosong: pakai restoran bawaan di config
            return collect(config('lokasi.restoran', []))->map(fn ($r) => $r + ['id' => null, 'jenis' => 'makan'])->values()->all();
        }
    }
}
