<?php

namespace App\Support;

use App\Models\Order;
use App\Models\User;

/**
 * Pembuat order contoh untuk demo/presentasi,
 * selama halaman konsumen belum dibuat.
 *
 * Daftar lokasi, restoran, menu, dan koordinatnya ada di: config/lokasi.php
 */
class OrderContoh
{
    private const BARANG = [
        'Dokumen dalam map coklat',
        'Paket baju, 1 kardus kecil',
        'Kue ulang tahun (hati-hati, jangan dibalik)',
        'Charger laptop ketinggalan',
        'Nanas madu Subang 5 buah',
        'Berkas lamaran kerja',
    ];

    private const NAMA_PENERIMA = ['Bu Siti', 'Pak Ujang', 'Teh Rina', 'Kang Asep', 'Neng Dewi'];

    private const CATATAN_RIDE = [
        'Saya pakai jaket merah, di depan gerbang',
        'Tunggu di depan minimarket ya',
        'Bawa helm 1 lagi ya, Kang',
        null,
    ];

    // Keterangan patokan (diisi konsumen saat memesan)
    private const PATOKAN_JEMPUT = [
        'Depan gerbang utama, saya pakai jaket hijau',
        'Samping warung kopi, dekat tiang listrik',
        'Di halte depan, pakai helm putih',
        'Pintu keluar parkiran motor',
    ];

    private const PATOKAN_RUMAH = [
        'Rumah cat hijau, pagar hitam, ada pohon mangga',
        'Masuk gang samping masjid, rumah ke-3 sebelah kiri',
        'Kos-kosan 2 lantai, pintu biru, kamar nomor 5',
        'Toko kelontong "Barokah", masuk lewat pintu samping',
        'Rumah pojok, ada motor merah di teras',
    ];

    /** Membuat 1 order acak berstatus "mencari driver". */
    public static function buat(User $konsumen, ?string $layanan = null): Order
    {
        $layanan ??= array_rand(Order::LAYANAN);
        $titik = DaftarTempat::semua();

        // Tentukan lokasi jemput & tujuan
        if ($layanan === 'food') {
            $jemput = self::acak(DaftarRestoran::semua());
        } else {
            $jemput = self::acak($titik);
        }

        do {
            $tujuan = self::acak($titik);
        } while ($tujuan['nama'] === $jemput['nama']);

        $jarak = Order::perkiraanJarakKm($jemput, $tujuan);

        $data = [
            'kode' => Order::buatKode(),
            'konsumen_id' => $konsumen->id,
            'layanan' => $layanan,
            'alamat_jemput' => $jemput['nama'],
            'jemput_lat' => $jemput['lat'],
            'jemput_lng' => $jemput['lng'],
            'alamat_tujuan' => $tujuan['nama'],
            'tujuan_lat' => $tujuan['lat'],
            'tujuan_lng' => $tujuan['lng'],
            'jarak_km' => $jarak,
            'ongkos' => Order::hitungOngkos($jarak),
            'metode_bayar' => ($acak = mt_rand(1, 100)) <= 55 ? 'tunai' : ($acak <= 80 ? 'shopeepay' : 'qris'),
            'dibayar_at' => $acak > 80 ? now() : null,
            'status' => 'mencari',
        ];

        // Patokan: Ride -> titik jemput, Food -> rumah tujuan, Send -> keduanya
        if ($layanan !== 'food') {
            $data['patokan_jemput'] = self::acak($layanan === 'ride' ? self::PATOKAN_JEMPUT : self::PATOKAN_RUMAH);
        }
        if ($layanan !== 'ride') {
            $data['patokan_tujuan'] = self::acak(self::PATOKAN_RUMAH);
        }

        if ($layanan === 'food') {
            $data['detail'] = collect($jemput['menu'])
                ->map(fn ($harga, $nama) => "1x {$nama} (".Order::rupiah($harga).')')
                ->implode("\n");
            $data['harga_makanan'] = array_sum($jemput['menu']);
        } elseif ($layanan === 'send') {
            $data['detail'] = self::acak(self::BARANG);
            $data['nama_penerima'] = self::acak(self::NAMA_PENERIMA);
            $data['hp_penerima'] = '08'.mt_rand(1200000000, 1999999999);
        } else {
            $data['detail'] = self::acak(self::CATATAN_RIDE);
        }

        return Order::create($data);
    }

    private static function acak(array $daftar): mixed
    {
        return $daftar[array_rand($daftar)];
    }
}
