<?php

namespace App\Support;

use App\Models\Driver;
use App\Models\Order;

/**
 * Driver di sekitar konsumen (ditampilkan sebagai ikon motor di peta, seperti Grab).
 *
 * Yang ditampilkan hanya driver yang benar-benar bisa menerima order:
 * terverifikasi, On Bid, ShopeePay terhubung, tidak sedang membawa order,
 * dan posisinya diketahui (GPS / posisi motor terakhir belum kedaluwarsa).
 * Data pribadi (nama lengkap, plat, no HP) TIDAK dikirim; posisi dibulatkan ±10 m.
 */
class DriverSekitar
{
    public const RADIUS_KM = 5;
    public const MAKS = 10;

    /** @return array{driver: array<int, array>, jumlah: int, terdekat_menit: ?int} */
    public static function cari(float $lat, float $lng, ?float $radiusKm = null): array
    {
        $radiusKm ??= (float) config('hayu.radius_jemput_km', self::RADIUS_KM);
        $sibuk = Order::aktif()->whereNotNull('driver_id')->pluck('driver_id');

        $driver = Driver::query()
            ->where('status', 'online')
            ->where('status_verifikasi', 'disetujui')
            ->whereNotNull('shopeepay_hp')
            ->whereNotIn('user_id', $sibuk)
            ->whereNotNull('lat')->whereNotNull('lng')
            ->where('posisi_at', '>=', now()->subMinutes((int) config('hayu.posisi_berlaku_menit', 15)))
            ->get()
            // driver yang memilih kecamatan lain tidak dihitung untuk titik jemput ini
            ->filter(fn (Driver $d) => $d->mauKe($lat, $lng))
            ->map(function (Driver $d) use ($lat, $lng) {
                $jarak = Penugasan::jarakKm($lat, $lng, (float) $d->lat, (float) $d->lng);

                return [
                    'id' => $d->id,
                    'lat' => round((float) $d->lat, 4),
                    'lng' => round((float) $d->lng, 4),
                    'jenis' => $d->jenis_motor ?: 'matic',
                    'jarak_km' => round($jarak, 1),
                    // perkiraan waktu jemput: jarak jalan ±1,3x jarak lurus, rata-rata 25 km/jam
                    'menit' => max(1, (int) ceil($jarak * 1.3 / 25 * 60)),
                ];
            })
            ->filter(fn ($d) => $d['jarak_km'] <= $radiusKm)
            ->sortBy('jarak_km')
            ->take(self::MAKS)
            ->values();

        return [
            'driver' => $driver->all(),
            'jumlah' => $driver->count(),
            'terdekat_menit' => $driver->first()['menit'] ?? null,
        ];
    }
}
