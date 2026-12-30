<?php

namespace Tests\Unit;

use App\Models\Driver;
use App\Models\Order;
use App\Support\Voucher;
use Tests\TestCase;

/**
 * Pengujian perhitungan sederhana (tanpa database).
 * Jalankan: php artisan test
 */
class HitunganTest extends TestCase
{
    public function test_ongkos_2_km_pertama_rp8000(): void
    {
        $this->assertSame(8000, Order::hitungOngkos(1));
        $this->assertSame(8000, Order::hitungOngkos(2));
    }

    public function test_ongkos_tambah_rp2500_per_km_dan_dibulatkan_ke_atas_500(): void
    {
        $this->assertSame(10500, Order::hitungOngkos(3));   // 8.000 + 2.500
        $this->assertSame(9000, Order::hitungOngkos(2.3));  // 8.750 -> 9.000
    }

    public function test_bagian_driver_80_persen_dan_potongan_20_persen(): void
    {
        $order = new Order(['ongkos' => 10000]);

        $this->assertSame(8000, $order->pendapatanDriver());
        $this->assertSame(2000, $order->potonganAplikasi());
    }

    public function test_voucher_andongs_20_persen_maksimal_15000(): void
    {
        $this->assertSame(10000, Voucher::hitung('ANDONGS', 'food', 8000, 50000)['diskon']); // 20% x 50.000
        $this->assertSame(15000, Voucher::hitung('andongs', 'food', 8000, 120000)['diskon']); // dibatasi 15.000
    }

    public function test_voucher_ditolak_kalau_tidak_memenuhi_syarat(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Voucher::hitung('ANDONGS', 'food', 8000, 30000); // belanja < 40.000
    }

    public function test_voucher_tidak_berlaku_untuk_layanan_lain(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Voucher::hitung('SISINGAAN', 'send', 20000, 0); // khusus Hayu Ride
    }

    public function test_total_bayar_dikurangi_voucher(): void
    {
        $order = new Order(['ongkos' => 10000, 'harga_makanan' => 50000, 'diskon_voucher' => 10000]);

        $this->assertSame(60000, $order->totalSebelumVoucher());
        $this->assertSame(50000, $order->totalBayar());
        $this->assertSame(8000, $order->pendapatanDriver()); // pendapatan driver tetap dari ongkos penuh
    }

    public function test_jenis_motor_ditebak_dari_merk(): void
    {
        $this->assertSame('matic', Driver::tebakJenis('Honda Beat'));
        $this->assertSame('sport', Driver::tebakJenis('Yamaha R15'));
        $this->assertSame('bebek', Driver::tebakJenis('Honda Supra X 125'));
        $this->assertSame('matic', Driver::tebakJenis('Motor tidak dikenal'));
    }

    public function test_jarak_lewat_jalan_dipakai_kalau_wajar(): void
    {
        $alun = ['lat' => -6.571001, 'lng' => 107.761717];   // Alun-alun Subang
        $unsub = ['lat' => -6.5772543, 'lng' => 107.7831548]; // Universitas Subang (±2,5 km lurus)

        $this->assertSame(3.4, Order::jarakKm($alun, $unsub, 3.42));                          // rute jalan
        $this->assertSame(Order::perkiraanJarakKm($alun, $unsub), Order::jarakKm($alun, $unsub, 0.3)); // terlalu pendek
        $this->assertSame(Order::perkiraanJarakKm($alun, $unsub), Order::jarakKm($alun, $unsub, 50));  // tidak wajar
        $this->assertSame(Order::perkiraanJarakKm($alun, $unsub), Order::jarakKm($alun, $unsub));      // tanpa rute
    }
}
