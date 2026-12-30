<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Area layanan Andong’s.
 *
 * - Bawaan: seluruh Kabupaten Subang (public/data/batas-subang.js).
 * - Admin boleh membatasinya ke satu kecamatan di menu Wilayah dengan mengetik
 *   namanya. Batas kecamatan ada di config/kecamatan.php, pilihan admin disimpan
 *   di storage (wilayah-layanan.json) dan langsung dipakai untuk garis biru di
 *   peta dan untuk menolak order di luar area.
 * Semua titik berformat [lng, lat].
 */
class WilayahSubang
{
    public const NAMA_KABUPATEN = 'Kabupaten Subang';

    private const BERKAS = 'wilayah-layanan.json';

    /** @var array<int, array{0: float, 1: float}>|null */
    private static ?array $kabupaten = null;

    private static bool $kustomTerbaca = false;

    /** @var array{nama: string, titik: array}|null */
    private static ?array $kustom = null;

    /** Titik [lat, lng] ada di dalam area layanan yang sedang aktif? */
    public static function berisi(float $lat, float $lng): bool
    {
        return self::didalam(self::titikAktif(), $lat, $lng);
    }

    /** @return array<string, array> nama kecamatan => titik batasnya */
    public static function daftarKecamatan(): array
    {
        return (array) config('kecamatan', []);
    }

    /** Titik [lat, lng] ada di dalam salah satu kecamatan ini? */
    public static function diKecamatan(array $namaKecamatan, float $lat, float $lng): bool
    {
        $daftar = self::daftarKecamatan();
        foreach ($namaKecamatan as $nama) {
            if (count($daftar[$nama] ?? []) >= 3 && self::didalam($daftar[$nama], $lat, $lng)) {
                return true;
            }
        }

        return false;
    }

    /** Cocokkan ketikan admin ("kec. subang", "PAGADEN BARAT") dengan nama kecamatan. */
    public static function cariKecamatan(string $ketikan): ?string
    {
        $rapikan = fn (string $t) => preg_replace('/[^a-z]/', '', preg_replace('/^\s*(kecamatan|kec)\b\.?/', '', strtolower($t)));
        $cari = $rapikan($ketikan);
        foreach (array_keys(self::daftarKecamatan()) as $nama) {
            if ($cari !== '' && $rapikan($nama) === $cari) {
                return $nama;
            }
        }

        return null;
    }

    /** Titik ada di Kabupaten Subang (batas terluas, tidak terpengaruh kecamatan pilihan admin)? */
    public static function berisiKabupaten(float $lat, float $lng): bool
    {
        return self::didalam(self::kabupaten(), $lat, $lng);
    }

    /** Batas Kabupaten Subang penuh. */
    public static function kabupaten(): array
    {
        if (self::$kabupaten !== null) {
            return self::$kabupaten;
        }

        $file = public_path('data/batas-subang.js');
        $isi = is_file($file) ? (string) file_get_contents($file) : '';
        preg_match_all('/\[\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*\]/', $isi, $cocok, PREG_SET_ORDER);

        return self::$kabupaten = array_map(fn ($c) => [(float) $c[1], (float) $c[2]], $cocok);
    }

    /** Area yang berlaku sekarang: kecamatan pilihan admin, atau seluruh kabupaten. */
    public static function titikAktif(): array
    {
        return self::kustom()['titik'] ?? self::kabupaten();
    }

    public static function nama(): string
    {
        return self::kustom()['nama'] ?? self::NAMA_KABUPATEN;
    }

    public static function adaAreaKhusus(): bool
    {
        return self::kustom() !== null;
    }

    /** @return array{nama: string, titik: array}|null */
    public static function kustom(): ?array
    {
        if (self::$kustomTerbaca) {
            return self::$kustom;
        }
        self::$kustomTerbaca = true;
        self::$kustom = null;

        try {
            $disk = Storage::disk('local');
            $data = $disk->exists(self::BERKAS) ? json_decode((string) $disk->get(self::BERKAS), true) : null;
        } catch (\Throwable) {
            $data = null;
        }

        $kecamatan = is_array($data) ? (string) ($data['kecamatan'] ?? '') : '';
        $titik = self::daftarKecamatan()[$kecamatan] ?? [];
        if (count($titik) >= 3) {
            self::$kustom = ['nama' => 'Kecamatan '.$kecamatan, 'titik' => $titik];
        }

        return self::$kustom;
    }

    public static function simpan(string $kecamatan, ?int $adminId = null): void
    {
        Storage::disk('local')->put(self::BERKAS, json_encode([
            'kecamatan' => $kecamatan,
            'diubah_oleh' => $adminId,
            'diubah_at' => now()->toDateTimeString(),
        ], JSON_UNESCAPED_UNICODE));
        self::lupakan();
    }

    public static function kembalikanKeKabupaten(): void
    {
        Storage::disk('local')->delete(self::BERKAS);
        self::lupakan();
    }

    /** Buang cache di memori (dipakai setelah area berubah, juga di tes). */
    public static function lupakan(): void
    {
        self::$kustomTerbaca = false;
        self::$kustom = null;
    }

    /** Ray casting: hitung berapa kali garis dari titik memotong batas. */
    private static function didalam(array $batas, float $lat, float $lng): bool
    {
        // Kalau data batas tidak ada, pakai kotak kasar Kabupaten Subang
        if (count($batas) < 3) {
            return $lat >= -6.82 && $lat <= -6.17 && $lng >= 107.52 && $lng <= 107.93;
        }

        $di_dalam = false;
        $n = count($batas);
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            [$xi, $yi] = $batas[$i];
            [$xj, $yj] = $batas[$j];
            $memotong = (($yi > $lat) !== ($yj > $lat))
                && ($lng < ($xj - $xi) * ($lat - $yi) / (($yj - $yi) ?: 1e-12) + $xi);
            if ($memotong) {
                $di_dalam = ! $di_dalam;
            }
        }

        return $di_dalam;
    }
}
