<?php

namespace Tests\Feature;

use App\Models\Keluhan;
use App\Models\Order;
use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Uji aplikasi admin: data driver & konsumen, pesanan, keluhan, tarif & voucher, laporan.
 */
class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create(['name' => 'Admin Uji', 'email' => 'admin@uji.test', 'role' => 'admin', 'no_hp' => '081200000000', 'password' => 'password']);
    }

    private function konsumen(string $email = 'konsumen@uji.test'): User
    {
        return User::create(['name' => 'Ceu Uji', 'email' => $email, 'role' => 'konsumen', 'no_hp' => '081200001111', 'password' => 'password']);
    }

    private function driver(): User
    {
        $user = User::create(['name' => 'Kang Uji', 'email' => 'driver@uji.test', 'role' => 'driver', 'no_hp' => '081200002222', 'password' => 'password']);
        $user->driver()->create([
            'plat_nomor' => 'T 2222 UJ', 'merk_motor' => 'Honda Beat', 'jenis_motor' => 'matic',
            'status' => 'online', 'shopeepay_hp' => '081200002222', 'status_verifikasi' => 'disetujui',
        ]);

        return $user->fresh();
    }

    private function order(User $konsumen, array $data = []): Order
    {
        return Order::create(array_merge([
            'kode' => Order::buatKode(), 'layanan' => 'ride', 'konsumen_id' => $konsumen->id, 'dari_aplikasi' => true,
            'alamat_jemput' => 'Alun-alun Subang', 'jemput_lat' => -6.571001, 'jemput_lng' => 107.761717,
            'alamat_tujuan' => 'Universitas Subang', 'tujuan_lat' => -6.5772543, 'tujuan_lng' => 107.7831548,
            'jarak_km' => 3.2, 'ongkos' => 11000, 'metode_bayar' => 'tunai', 'status' => 'mencari',
        ], $data));
    }

    public function test_semua_halaman_admin_bisa_dibuka(): void
    {
        $admin = $this->admin();
        $driver = $this->driver();
        $konsumen = $this->konsumen();
        $order = $this->order($konsumen, ['driver_id' => $driver->id, 'status' => 'selesai', 'selesai_at' => now()]);
        $keluhan = Keluhan::create(['user_id' => $konsumen->id, 'order_id' => $order->id, 'kategori' => 'Lainnya', 'isi' => 'Uji keluhan admin']);

        $halaman = [
            route('admin.dashboard'), route('admin.peta'), route('admin.verifikasi.index'),
            route('admin.driver.index'), route('admin.driver.show', $driver), route('admin.driver.create'), route('admin.driver.edit', $driver),
            route('admin.konsumen.index'), route('admin.konsumen.show', $konsumen), route('admin.konsumen.create'), route('admin.konsumen.edit', $konsumen),
            route('admin.pesanan.index'), route('admin.pesanan.show', $order), route('admin.keuangan'),
            route('admin.keluhan.index'), route('admin.keluhan.show', $keluhan), route('admin.tarif'),
            route('admin.wilayah'), route('admin.laporan'),
        ];

        foreach ($halaman as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        foreach (['pesanan', 'driver', 'konsumen', 'keuangan'] as $jenis) {
            $this->actingAs($admin)->get(route('admin.laporan.unduh', $jenis))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        }
    }

    public function test_bukan_admin_tidak_bisa_membuka_halaman_admin(): void
    {
        $this->actingAs($this->konsumen())->get(route('admin.driver.index'))->assertForbidden();
    }

    public function test_admin_menambah_driver_langsung_terverifikasi(): void
    {
        $this->actingAs($this->admin())->post(route('admin.driver.store'), [
            'name' => 'Asep Sunandar', 'email' => 'asep@uji.test', 'no_hp' => '081234567890',
            'plat_nomor' => 't 9090 ab', 'merk_motor' => 'Yamaha NMAX', 'shopeepay_hp' => '081234567890',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect();

        $baru = User::where('email', 'asep@uji.test')->first();
        $this->assertSame('driver', $baru->role);
        $this->assertSame('T 9090 AB', $baru->driver->plat_nomor);
        $this->assertTrue($baru->driver->terverifikasi());
        $this->assertSame('matic', $baru->driver->jenis_motor);
    }

    public function test_admin_menambah_dan_mengubah_konsumen(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.konsumen.store'), [
            'name' => 'Mak Iyah', 'email' => 'iyah@uji.test', 'no_hp' => '081311112222',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect();

        $iyah = User::where('email', 'iyah@uji.test')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.konsumen.update', $iyah), [
            'name' => 'Mak Iyah Rokayah', 'email' => 'iyah@uji.test', 'no_hp' => '081311113333',
        ])->assertRedirect();

        $this->assertSame('Mak Iyah Rokayah', $iyah->fresh()->name);
        $this->assertSame('konsumen', $iyah->fresh()->role);
    }

    public function test_akun_nonaktif_tidak_bisa_login_dan_driver_jadi_off_bid(): void
    {
        $driver = $this->driver();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.driver.status', $driver), [
            'aksi' => 'nonaktifkan', 'alasan' => 'Banyak keluhan pelanggan',
        ])->assertRedirect();

        $this->assertFalse($driver->fresh()->isAktif());
        $this->assertSame('offline', $driver->driver->fresh()->status);

        auth()->logout();
        $this->post('/login', ['email' => 'driver@uji.test', 'password' => 'password', 'peran' => 'driver'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // Diaktifkan lagi: bisa login
        $this->actingAs($admin)->post(route('admin.driver.status', $driver), ['aksi' => 'aktifkan']);
        auth()->logout();
        $this->post('/login', ['email' => 'driver@uji.test', 'password' => 'password', 'peran' => 'driver']);
        $this->assertAuthenticatedAs($driver->fresh());
    }

    public function test_akun_yang_dinonaktifkan_saat_login_langsung_dikeluarkan(): void
    {
        $konsumen = $this->konsumen();
        $konsumen->update(['aktif' => false]);

        $this->actingAs($konsumen->fresh())->get(route('konsumen.dashboard'))->assertRedirect();
        $this->assertGuest();
    }

    public function test_admin_membatalkan_pesanan_macet(): void
    {
        $driver = $this->driver();
        $order = $this->order($this->konsumen(), ['driver_id' => $driver->id, 'status' => 'menuju_jemput']);

        $this->actingAs($this->admin())->post(route('admin.pesanan.batal', $order), ['catatan' => 'Driver tidak bergerak 30 menit'])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('dibatalkan', $order->status);
        $this->assertSame('admin', $order->dibatalkan_oleh);
    }

    public function test_keluhan_dikirim_konsumen_lalu_ditanggapi_admin(): void
    {
        $konsumen = $this->konsumen();
        $order = $this->order($konsumen);

        $this->actingAs($konsumen)->post(route('bantuan.kirim'), [
            'kategori' => 'Driver tidak datang / lama', 'order_id' => $order->id, 'isi' => 'Driver telat 30 menit tanpa kabar.',
        ])->assertRedirect(route('bantuan'));

        $keluhan = Keluhan::firstOrFail();
        $this->assertSame($order->id, $keluhan->order_id);

        $this->actingAs($this->admin())->put(route('admin.keluhan.update', $keluhan), [
            'status' => 'selesai', 'tanggapan' => 'Hampura, driver sudah kami tegur.',
        ])->assertRedirect();

        $this->assertSame('selesai', $keluhan->fresh()->status);
        $this->actingAs($konsumen)->get(route('bantuan'))->assertOk()->assertSee('driver sudah kami tegur');
    }

    public function test_keluhan_tidak_bisa_untuk_pesanan_orang_lain(): void
    {
        $orangLain = $this->order($this->konsumen('lain@uji.test'));

        $this->actingAs($this->konsumen())->post(route('bantuan.kirim'), [
            'kategori' => 'Lainnya', 'order_id' => $orangLain->id, 'isi' => 'Mencoba melaporkan pesanan orang lain.',
        ])->assertNotFound();
    }

    public function test_tarif_diubah_admin_dipakai_untuk_ongkos(): void
    {
        $this->actingAs($this->admin())->put(route('admin.tarif.simpan'), [
            'tarif_dasar' => 10000, 'tarif_km_dasar' => 2, 'tarif_per_km' => 3000,
        ])->assertRedirect();

        $this->assertSame(16000, Order::hitungOngkos(4)); // 10.000 + 2 km x 3.000

        Pengaturan::simpan('tarif_dasar', 8000);
        Pengaturan::simpan('tarif_per_km', 2500);
    }

    public function test_voucher_baru_dari_admin_bisa_dipakai_dan_bisa_dinonaktifkan(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.tarif.voucher'), [
            'kode' => 'tangkuban', 'judul' => 'Potongan Rp3.000', 'jenis' => 'ongkos',
            'nominal' => 3000, 'layanan' => ['ride', 'send'],
        ])->assertRedirect();

        $hasil = \App\Support\Voucher::hitung('TANGKUBAN', 'ride', 12000, 0);
        $this->assertSame(3000, $hasil['diskon']); // maks kosong = tanpa batas

        $voucher = \App\Models\VoucherPromo::where('kode', 'TANGKUBAN')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.tarif.voucher.ubah', $voucher), ['ubah_aktif' => 1]);

        $this->expectException(\InvalidArgumentException::class);
        \App\Support\Voucher::hitung('TANGKUBAN', 'ride', 12000, 0);
    }

    public function test_koreksi_saldo_driver_tercatat(): void
    {
        $driver = $this->driver();

        $this->actingAs($this->admin())->post(route('admin.driver.saldo', $driver), [
            'jumlah' => 5000, 'keterangan' => 'pengembalian potongan ganda',
        ])->assertRedirect();

        $this->assertSame(5000, (int) $driver->driver->fresh()->saldo);
        $this->assertDatabaseHas('transaksi_saldo', ['user_id' => $driver->id, 'jumlah' => 5000]);
    }

    public function test_admin_menambah_tempat_lalu_muncul_untuk_konsumen(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.tempat.simpan'), [
            'nama' => 'Balai Desa Uji', 'alamat' => 'Jl. Uji Coba', 'kategori' => 'Kesehatan',
            'lat' => -6.5583, 'lng' => 107.7612,
        ])->assertSessionHas('sukses');

        $this->assertTrue(collect(\App\Support\DaftarTempat::semua())->contains('nama', 'Balai Desa Uji, Jl. Uji Coba'));
        $this->actingAs($this->konsumen())->get(route('konsumen.pesan', 'ride'))->assertOk()->assertSee('Balai Desa Uji');

        // Di luar Subang ditolak, nama kembar ditolak
        $this->actingAs($admin)->post(route('admin.tempat.simpan'), ['nama' => 'Gedung Sate', 'kategori' => 'Umum', 'lat' => -6.9025, 'lng' => 107.6188])
            ->assertSessionHasErrors('lat');
        $this->actingAs($admin)->post(route('admin.tempat.simpan'), ['nama' => 'balai desa uji', 'kategori' => 'Umum', 'lat' => -6.5583, 'lng' => 107.7612])
            ->assertSessionHasErrors('nama');

        $tempat = \App\Models\Tempat::firstOrFail();
        $this->actingAs($admin)->delete(route('admin.tempat.hapus', $tempat))->assertRedirect();
        $this->assertDatabaseMissing('tempat', ['id' => $tempat->id]);
    }

    public function test_admin_menambah_restoran_dan_menu_lalu_konsumen_bisa_pesan(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.restoran.store'), [
            'nama' => 'Bakso Uji Kumis', 'alamat' => 'Jl. Uji No. 1', 'kategori' => 'Bakso & mie',
            'lat' => -6.5650, 'lng' => 107.7600,
        ])->assertRedirect();
        $resto = \App\Models\Restoran::where('nama', 'Bakso Uji Kumis')->firstOrFail();

        // Belum punya menu: belum tampil di aplikasi
        $this->assertFalse(collect(\App\Support\DaftarRestoran::semua())->contains('id', $resto->id));

        $this->actingAs($admin)->post(route('admin.restoran.menu.tambah', $resto), ['nama' => 'Bakso Urat', 'harga' => 18000, 'harga_coret' => 22000])
            ->assertSessionHas('sukses');
        $this->actingAs($admin)->post(route('admin.restoran.menu.tambah', $resto), ['nama' => 'Es Teh', 'harga' => 5000])
            ->assertSessionHas('sukses');
        // Nama menu kembar & harga coret lebih kecil ditolak
        $this->actingAs($admin)->post(route('admin.restoran.menu.tambah', $resto), ['nama' => 'Es Teh', 'harga' => 6000])->assertSessionHasErrors('nama');
        $this->actingAs($admin)->post(route('admin.restoran.menu.tambah', $resto), ['nama' => 'Mie Yamin', 'harga' => 15000, 'harga_coret' => 10000])->assertSessionHasErrors('harga_coret');

        $daftar = collect(\App\Support\DaftarRestoran::semua());
        $indeks = $daftar->search(fn ($r) => $r['id'] === $resto->id);
        $this->assertNotFalse($indeks);
        $this->assertSame(['Bakso Urat' => 18000, 'Es Teh' => 5000], $daftar[$indeks]['menu']);
        $this->assertSame(['Bakso Urat' => 22000], $daftar[$indeks]['harga_coret']);

        // Konsumen melihat restoran & menunya
        $konsumen = $this->konsumen();
        $this->actingAs($konsumen)->get(route('konsumen.pesan', ['layanan' => 'food']))->assertOk()->assertSee('Bakso Uji Kumis');
        $this->actingAs($konsumen)->get(route('konsumen.pesan', ['layanan' => 'food', 'resto' => $indeks]))->assertOk()->assertSee('Bakso Urat');

        // Menu habis tidak tampil; restoran ditutup tidak tampil
        $esTeh = $resto->menu()->where('nama', 'Es Teh')->first();
        $this->actingAs($admin)->put(route('admin.restoran.menu.ubah', [$resto, $esTeh]), ['ubah_tersedia' => 1])->assertSessionHas('sukses');
        $this->assertFalse($esTeh->fresh()->tersedia);
        $this->assertArrayNotHasKey('Es Teh', collect(\App\Support\DaftarRestoran::semua())->firstWhere('id', $resto->id)['menu']);

        $this->actingAs($admin)->post(route('admin.restoran.status', $resto));
        $this->assertFalse(collect(\App\Support\DaftarRestoran::semua())->contains('id', $resto->id));

        foreach ([route('admin.restoran.index'), route('admin.restoran.create'), route('admin.restoran.show', $resto), route('admin.restoran.edit', $resto)] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_restoran_bawaan_sudah_di_database_dan_bisa_diedit(): void
    {
        $bawaan = config('lokasi.restoran');
        $this->assertSame(count($bawaan), \App\Models\Restoran::count());

        // Nama lengkap & menu tetap sama seperti sebelum dipindah ke database
        $daftar = \App\Support\DaftarRestoran::semua();
        $this->assertSame($bawaan[0]['nama'], $daftar[0]['nama']);
        $this->assertSame(array_keys($bawaan[0]['menu']), array_keys($daftar[0]['menu']));

        // Admin mengubah harga satu menu restoran bawaan
        $resto = \App\Models\Restoran::orderBy('id')->first();
        $menu = $resto->menu()->first();
        $this->actingAs($this->admin())->put(route('admin.restoran.menu.ubah', [$resto, $menu]), [
            'nama' => $menu->nama, 'harga' => 12345,
        ])->assertSessionHas('sukses');

        $this->assertSame(12345, \App\Support\DaftarRestoran::semua()[0]['menu'][$menu->nama]);
    }
}
