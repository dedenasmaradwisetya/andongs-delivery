<?php

namespace App\Support;

use App\Models\Order;
use App\Models\User;

/**
 * Penugasan order otomatis (seperti Grab):
 * driver tidak memilih dari daftar, sistem langsung memasukkan
 * SATU order terdekat ke akun driver yang sedang On Bid.
 * Order hanya berasal dari pesanan yang dibuat akun konsumen.
 */
class Penugasan
{
    /**
     * Cari & tugaskan order untuk driver ini.
     *
     * @return array{order: ?Order, alasan: ?string}
     *   order  : order yang berhasil ditugaskan (null kalau tidak ada)
     *   alasan : penjelasan kalau tidak ada order (mis. saldo kurang)
     */
    public static function untuk(User $user): array
    {
        $profil = $user->driver;

        // Hanya driver yang sudah diverifikasi admin, On Bid, dan ShopeePay-nya terhubung
        if (! $profil || ! $profil->terverifikasi() || ! $profil->isOnline() || ! $profil->shopeePayTerhubung()) {
            return ['order' => null, 'alasan' => null];
        }

        // Driver hanya membawa 1 order dalam satu waktu
        if (Order::where('driver_id', $user->id)->aktif()->exists()) {
            return ['order' => null, 'alasan' => null];
        }

        $kandidat = Order::mencariDriver()
            // hanya pesanan sungguhan dari akun konsumen (bukan order contoh seeder / simulasi)
            ->where('dari_aplikasi', true)
            // order yang pernah dibatalkan driver ini tidak ditugaskan lagi kepadanya
            ->whereDoesntHave('pembatalan', fn ($q) => $q->where('driver_id', $user->id))
            ->oldest()
            ->get();

        if ($kandidat->isEmpty()) {
            return ['order' => null, 'alasan' => null];
        }

        // Driver boleh memilih kecamatan: order yang jemput / tujuannya di luar pilihannya dilewati
        [$kandidat, $luarPilihan] = $kandidat->partition(fn (Order $o) => $profil->mauOrder($o));

        if ($kandidat->isEmpty()) {
            $posisi = $profil->posisi();
            $adaDekat = $luarPilihan->contains(fn (Order $o) => self::jarakKm($posisi['lat'], $posisi['lng'], (float) $o->jemput_lat, (float) $o->jemput_lng) <= (float) config('hayu.radius_jemput_km', 5));

            return [
                'order' => null,
                'alasan' => $adaDekat ? 'Ada order di sekitarmu, tapi di luar wilayah order pilihanmu. Tambah kecamatan kalau mau menerimanya.' : null,
            ];
        }

        // (order tanpa titik peta atau lebih dari radius jemput tidak ditugaskan, lihat di bawah)
        // Order tunai butuh saldo untuk potongan 20%; lewati kalau saldo kurang
        $bisa = $kandidat->filter(fn (Order $o) => ! $o->isTunai() || $profil->saldo >= $o->potonganAplikasi());

        if ($bisa->isEmpty()) {
            return [
                'order' => null,
                'alasan' => 'Ada order tunai di sekitarmu, tapi saldo ShopeePay kamu kurang untuk potongannya. Isi saldo dulu di menu Dompet.',
            ];
        }

        // Hanya titik jemput dalam radius maksimal (5 km) dari posisi driver, urut dari yang terdekat
        $posisi = $profil->posisi();
        $radius = (float) config('hayu.radius_jemput_km', 5);
        $urut = $bisa
            ->filter(fn (Order $o) => $o->punyaKoordinat())
            ->map(fn (Order $o) => [$o, self::jarakKm($posisi['lat'], $posisi['lng'], (float) $o->jemput_lat, (float) $o->jemput_lng)])
            ->filter(fn ($p) => $p[1] <= $radius)
            ->sortBy(fn ($p) => $p[1])
            ->map(fn ($p) => $p[0]);

        foreach ($urut as $order) {
            // Update hanya berhasil kalau order masih "mencari",
            // supaya 1 order tidak masuk ke 2 driver sekaligus.
            $berhasil = Order::whereKey($order->id)->mencariDriver()->update([
                'driver_id' => $user->id,
                'status' => 'diterima',
                'diterima_at' => now(),
            ]);

            if ($berhasil) {
                self::tarikPesananSearah($order, $user, $profil);

                return ['order' => $order->fresh(), 'alasan' => null];
            }
        }

        return ['order' => null, 'alasan' => null];
    }

    /**
     * Pemesan yang sama punya pesanan kedua (searah, sudah divalidasi saat memesan) yang masih mencari driver:
     * driver yang sama membawanya, supaya rute tidak bercabang dan driver tidak bolak-balik.
     */
    private static function tarikPesananSearah(Order $utama, User $user, $profil): void
    {
        if (! in_array($utama->layanan, ['food', 'send'], true)) {
            return;
        }

        $saudara = Order::mencariDriver()
            ->where('dari_aplikasi', true)
            ->where('konsumen_id', $utama->konsumen_id)
            ->where('layanan', $utama->layanan)
            ->where('id', '!=', $utama->id)
            ->whereDoesntHave('pembatalan', fn ($q) => $q->where('driver_id', $user->id))
            ->oldest()
            ->first();

        if (! $saudara || ! $profil->mauOrder($saudara)) {
            return;
        }

        // Dua order tunai: saldo harus cukup untuk dua potongan
        $butuh = ($utama->isTunai() ? $utama->potonganAplikasi() : 0) + ($saudara->isTunai() ? $saudara->potonganAplikasi() : 0);
        if ($profil->saldo < $butuh) {
            return;
        }

        Order::whereKey($saudara->id)->mencariDriver()->update([
            'driver_id' => $user->id,
            'status' => 'diterima',
            'diterima_at' => now(),
        ]);
    }

    /** Jarak lurus (Haversine) dalam km. */
    public static function jarakKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * 6371 * asin(sqrt($h));
    }

    /** Pesan yang muncul di halaman order saat order baru masuk. */
    public static function pesanMasuk(Order $order): string
    {
        return '🔔 Aya orderan! (Ada order) '.$order->namaLayanan().' ('.$order->labelBayar().'). '
            .'Tekan Berangkat untuk mulai. Chat / Telepon pemesan kalau perlu.';
    }
}
