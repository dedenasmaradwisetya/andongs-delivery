<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan aplikasi yang bisa diubah admin (mis. tarif), disimpan sebagai kunci => nilai.
 */
class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $primaryKey = 'kunci';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['kunci', 'nilai'];

    /** Nilai bawaan kalau belum diatur (atau tabel belum dibuat). */
    public const BAWAAN = [
        'tarif_dasar' => 8000,      // ongkos untuk jarak km dasar pertama
        'tarif_km_dasar' => 2,      // km yang sudah termasuk tarif dasar
        'tarif_per_km' => 2500,     // tambahan per km berikutnya
    ];

    private static ?array $cache = null;

    public static function ambil(string $kunci): int|float|string|null
    {
        if (self::$cache === null) {
            try {
                self::$cache = self::query()->pluck('nilai', 'kunci')->all();
            } catch (\Throwable) {
                self::$cache = []; // tabel belum ada (belum migrate): pakai nilai bawaan
            }
        }

        $nilai = self::$cache[$kunci] ?? self::BAWAAN[$kunci] ?? null;

        return is_numeric($nilai) ? $nilai + 0 : $nilai;
    }

    public static function simpan(string $kunci, string|int|float $nilai): void
    {
        self::updateOrCreate(['kunci' => $kunci], ['nilai' => (string) $nilai]);
        self::$cache = null;
    }

    /** Tarif untuk perhitungan ongkos (server & tampilan di HP konsumen). */
    public static function tarif(): array
    {
        return [
            'dasar' => (int) self::ambil('tarif_dasar'),
            'kmDasar' => (float) self::ambil('tarif_km_dasar'),
            'perKm' => (int) self::ambil('tarif_per_km'),
        ];
    }

    public static function lupakanCache(): void
    {
        self::$cache = null;
    }
}
