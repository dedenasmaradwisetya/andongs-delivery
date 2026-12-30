<?php

namespace Database\Seeders;

use App\Models\Driver;
use App\Models\PembatalanOrder;
use App\Models\RekeningDriver;
use App\Models\User;
use App\Support\Dompet;
use App\Support\OrderContoh;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Data awal untuk demo. Akun demo memakai password: password
 * (kecuali akun driver utama)
 *
 * Jalankan dengan: php artisan migrate:fresh --seed
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // ---------- Akun ----------
        User::create([
            'name' => 'Admin Andong’s',
            'email' => 'admin@andong.test',
            'role' => 'admin',
            'no_hp' => '081200000001',
            'password' => 'password',
        ]);

        // Akun driver utama (pemilik project)
        $driver = User::create([
            'name' => 'Deden Asmara Dwi Setya',
            'email' => 'dedenasmaradwisetya@gmail.com',
            'role' => 'driver',
            'no_hp' => '085860420232',
            // Password TIDAK ditulis di sini. Isi di file .env:  PASSWORD_DRIVER_UTAMA=passwordmu
            'password' => env('PASSWORD_DRIVER_UTAMA', 'password'),
        ]);
        $driver->driver()->create([
            'plat_nomor' => 'T 6113 XN',
            'merk_motor' => 'Honda Beat',
            'jenis_motor' => Driver::tebakJenis('Honda Beat'),
            'status' => 'offline',
            'shopeepay_hp' => '085860420232',
        ]);

        $driver2 = User::create([
            'name' => 'Ujang Sopandi',
            'email' => 'driver2@andong.test',
            'role' => 'driver',
            'no_hp' => '081200000003',
            'password' => 'password',
        ]);
        $driver2->driver()->create([
            'plat_nomor' => 'T 5678 CD',
            'merk_motor' => 'Yamaha R15',
            'jenis_motor' => Driver::tebakJenis('Yamaha R15'),
            'status' => 'offline',
            'shopeepay_hp' => '081200000003',
        ]);

        $konsumen = collect([
            ['Rina Marlina', 'konsumen@andong.test', '081300000001'],
            ['Asep Saepudin', 'asep@andong.test', '081300000002'],
            ['Siti Nurhaliza', 'siti@andong.test', '081300000003'],
        ])->map(fn ($k) => User::create([
            'name' => $k[0],
            'email' => $k[1],
            'role' => 'konsumen',
            'no_hp' => $k[2],
            'password' => 'password',
        ]));

        // Pemilik resto demo: mengelola restoran bawaan pertama
        $pemilik = User::create([
            'name' => 'Euis Komariah', 'email' => 'resto@andong.test', 'role' => 'resto',
            'no_hp' => '081400000001', 'password' => 'password',
        ]);
        \App\Models\Restoran::where('nama', 'RM Saung Empang')->first()?->update(['pemilik_id' => $pemilik->id]);

        // ---------- Dompet: rekening tujuan (nomor rekening CONTOH, bukan asli) ----------
        $seabank = RekeningDriver::create([
            'user_id' => $driver->id, 'jenis' => 'bank', 'penyedia' => 'SeaBank',
            'nomor' => '901234567890', 'atas_nama' => 'DEDEN ASMARA DWI SETYA', 'utama' => true,
        ]);
        RekeningDriver::create([
            'user_id' => $driver->id, 'jenis' => 'ewallet', 'penyedia' => 'DANA',
            'nomor' => '085860420232', 'atas_nama' => 'DEDEN ASMARA DWI SETYA', 'utama' => false,
        ]);
        RekeningDriver::create([
            'user_id' => $driver2->id, 'jenis' => 'bank', 'penyedia' => 'BCA',
            'nomor' => '1234567890', 'atas_nama' => 'UJANG SOPANDI', 'utama' => true,
        ]);

        // Modal awal: isi saldo ShopeePay seminggu lalu
        Dompet::isi($driver->id, 100000, now()->subDays(7)->setTime(6, 30));
        Dompet::isi($driver2->id, 50000, now()->subDays(3)->setTime(7, 0));

        // ---------- Riwayat order yang sudah selesai (milik driver demo) ----------
        // Urut dari yang paling lama supaya saldo di riwayat transaksi berurutan
        $urutanPerHari = [];
        foreach ([6, 5, 3, 3, 2, 1, 1, 0, 0] as $hariLalu) {
            $ke = $urutanPerHari[$hariLalu] = ($urutanPerHari[$hariLalu] ?? -1) + 1; // order ke-0 / ke-1 di hari itu
            $order = OrderContoh::buat($konsumen->random());
            $selesai = now()->subDays($hariLalu)->setTime(9 + $ke * 6, mt_rand(0, 59));
            if ($selesai->isFuture()) {
                // Hari ini masih pagi: taruh beberapa menit sebelum sekarang, tetap berurutan
                $selesai = now()->subMinutes(60 - $ke * 40);
            }

            $order->forceFill([
                'driver_id' => $driver->id,
                'status' => 'selesai',
                'diterima_at' => $selesai->copy()->subMinutes(25),
                'selesai_at' => $selesai,
                'created_at' => $selesai->copy()->subMinutes(30),
            ])->save();

            // Potong / tambah saldo sesuai metode bayar
            Dompet::prosesOrderSelesai($order, $selesai);

            // Contoh tarik saldo 2 hari lalu (setelah order hari itu)
            if ($hariLalu === 2) {
                Dompet::tarik($seabank, 25000, $selesai->copy()->addHour());
            }
        }

        // ---------- Contoh pembatalan oleh driver utama ----------
        $contohBatal = [
            // [berapa hari lalu, layanan, alasan, catatan]
            [0, 'ride', 'Motor bermasalah / ban bocor', 'Ban belakang bocor di Jl. Otto Iskandardinata'],
            [2, 'food', 'Restoran tutup', null],
        ];
        foreach ($contohBatal as [$hariLalu, $layanan, $alasan, $catatan]) {
            $order = OrderContoh::buat($konsumen->random(), $layanan);
            $waktu = now()->subDays($hariLalu)->setTime(mt_rand(7, 20), mt_rand(0, 59));
            if ($waktu->isFuture()) {
                $waktu = now()->subMinutes(mt_rand(20, 60));
            }

            $batal = new PembatalanOrder([
                'order_id' => $order->id,
                'driver_id' => $driver->id,
                'alasan' => $alasan,
                'catatan' => $catatan,
            ]);
            $batal->created_at = $waktu;
            $batal->updated_at = $waktu;
            $batal->save();

            // Order lama yang tidak dapat driver lain dianggap dibatalkan
            $order->forceFill([
                'status' => 'dibatalkan',
                'created_at' => $waktu->copy()->subMinutes(5),
            ])->save();
        }

        // ---------- Order baru yang sedang mencari driver ----------
        OrderContoh::buat($konsumen[0], 'ride');
        OrderContoh::buat($konsumen[1], 'food');
        OrderContoh::buat($konsumen[2], 'send');
        OrderContoh::buat($konsumen[1], 'ride');
        OrderContoh::buat($konsumen[0], 'food');
    }
}
