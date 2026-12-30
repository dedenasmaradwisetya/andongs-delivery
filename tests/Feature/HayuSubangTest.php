<?php

namespace Tests\Feature;

use App\Models\Driver;
use App\Models\Order;
use App\Models\RekeningDriver;
use App\Models\User;
use App\Support\Dompet;
use App\Support\Penugasan;
use App\Support\WilayahSubang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/**
 * Pengujian alur utama Hayu Subang.
 * Memakai database SQLite sementara di memori (lihat phpunit.xml),
 * jadi database MySQL hayu_subang TIDAK tersentuh.
 *
 * Jalankan: php artisan test
 */
class HayuSubangTest extends TestCase
{
    use RefreshDatabase;

    // ---------------- Pembantu ----------------

    private function buatDriver(array $driver = [], string $email = 'driver@uji.test'): User
    {
        $user = User::create([
            'name' => 'Driver Uji', 'email' => $email, 'role' => 'driver',
            'no_hp' => '081200009999', 'password' => 'password',
        ]);
        $user->driver()->create(array_merge([
            'plat_nomor' => 'T 1111 UJ', 'merk_motor' => 'Honda Beat', 'jenis_motor' => 'matic',
            'status' => 'online', 'shopeepay_hp' => '081200009999', 'status_verifikasi' => 'disetujui',
        ], $driver));

        return $user->fresh();
    }

    private function buatKonsumen(string $email = 'konsumen@uji.test'): User
    {
        return User::create([
            'name' => 'Konsumen Uji', 'email' => $email, 'role' => 'konsumen',
            'no_hp' => '081300009999', 'password' => 'password',
        ]);
    }

    private function buatOrder(User $konsumen, array $data = []): Order
    {
        return Order::create(array_merge([
            'kode' => Order::buatKode(), 'konsumen_id' => $konsumen->id, 'layanan' => 'ride',
            'alamat_jemput' => 'Alun-alun Subang', 'jemput_lat' => -6.571001, 'jemput_lng' => 107.761717,
            'alamat_tujuan' => 'Universitas Subang', 'tujuan_lat' => -6.5772543, 'tujuan_lng' => 107.7831548,
            'jarak_km' => 3, 'ongkos' => 10000, 'status' => 'mencari',
            'metode_bayar' => 'tunai', 'dari_aplikasi' => true,
        ], $data));
    }

    /**
     * Foto PNG kecil (1x1 piksel) yang sudah jadi.
     * Sengaja tidak memakai UploadedFile::fake()->image() karena itu butuh ekstensi GD,
     * yang di XAMPP belum aktif. Aplikasinya sendiri tidak butuh GD.
     */
    private function fotoContoh(string $nama): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nama, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        ));
    }

    private function tambahSaldo(User $driver, int $jumlah): void
    {
        Dompet::isi($driver->id, $jumlah);
    }

    // ---------------- Dompet ----------------

    public function test_order_tunai_selesai_memotong_20_persen_dari_saldo(): void
    {
        $driver = $this->buatDriver();
        $this->tambahSaldo($driver, 50000);
        $order = $this->buatOrder($this->buatKonsumen(), ['driver_id' => $driver->id, 'status' => 'selesai']);

        Dompet::prosesOrderSelesai($order);

        $this->assertSame(48000, $driver->driver->fresh()->saldo); // 50.000 - 2.000
        $this->assertDatabaseHas('transaksi_saldo', ['order_id' => $order->id, 'jenis' => 'potongan', 'jumlah' => -2000]);
    }

    public function test_order_shopeepay_selesai_menambah_80_persen_ke_saldo(): void
    {
        $driver = $this->buatDriver();
        $order = $this->buatOrder($this->buatKonsumen(), [
            'driver_id' => $driver->id, 'status' => 'selesai', 'metode_bayar' => 'shopeepay',
        ]);

        Dompet::prosesOrderSelesai($order);
        Dompet::prosesOrderSelesai($order); // diproses 2x tetap dihitung sekali

        $this->assertSame(8000, $driver->driver->fresh()->saldo);
    }

    public function test_order_tunai_pakai_voucher_selisihnya_diganti_ke_saldo_driver(): void
    {
        $driver = $this->buatDriver();
        $this->tambahSaldo($driver, 50000);
        $order = $this->buatOrder($this->buatKonsumen(), [
            'driver_id' => $driver->id, 'status' => 'selesai',
            'kode_voucher' => 'NANASMADU', 'diskon_voucher' => 5000,
        ]);

        Dompet::prosesOrderSelesai($order);

        // pemesan hanya bayar tunai 5.000; Hayu ganti 5.000, lalu potongan 20% = 2.000
        $this->assertSame(5000, $order->totalBayar());
        $this->assertSame(53000, $driver->driver->fresh()->saldo);
    }

    public function test_tarik_saldo_gagal_kalau_saldo_tidak_cukup(): void
    {
        $driver = $this->buatDriver();
        $this->tambahSaldo($driver, 10000);
        $rekening = RekeningDriver::create([
            'user_id' => $driver->id, 'jenis' => 'bank', 'penyedia' => 'BCA',
            'nomor' => '1234567890', 'atas_nama' => 'DRIVER UJI', 'utama' => true,
        ]);

        $this->expectException(RuntimeException::class);
        Dompet::tarik($rekening, 10000); // 10.000 + biaya admin > saldo
    }

    // ---------------- Penugasan order otomatis ----------------

    public function test_order_terdekat_masuk_otomatis_ke_driver(): void
    {
        $driver = $this->buatDriver(['lat' => -6.5772, 'lng' => 107.7831, 'posisi_at' => now()]); // di Universitas Subang
        $this->tambahSaldo($driver, 50000);
        $konsumen = $this->buatKonsumen();
        $jauh = $this->buatOrder($konsumen, ['alamat_jemput' => 'RSUD', 'jemput_lat' => -6.557128, 'jemput_lng' => 107.747206]);
        $dekat = $this->buatOrder($konsumen, ['alamat_jemput' => 'Unsub', 'jemput_lat' => -6.5772543, 'jemput_lng' => 107.7831548]);

        $hasil = Penugasan::untuk($driver);

        $this->assertSame($dekat->id, $hasil['order']->id);
        $this->assertSame('diterima', $hasil['order']->status);
        $this->assertSame('mencari', $jauh->fresh()->status);
    }

    public function test_order_contoh_seeder_tidak_ditugaskan(): void
    {
        $driver = $this->buatDriver();
        $this->tambahSaldo($driver, 50000);
        $this->buatOrder($this->buatKonsumen(), ['dari_aplikasi' => false]);

        $this->assertNull(Penugasan::untuk($driver)['order']);
    }

    public function test_order_tunai_dilewati_kalau_saldo_kurang(): void
    {
        $driver = $this->buatDriver(); // saldo 0
        $this->buatOrder($this->buatKonsumen());

        $hasil = Penugasan::untuk($driver);

        $this->assertNull($hasil['order']);
        $this->assertNotNull($hasil['alasan']);
    }

    // ---------------- Verifikasi driver ----------------

    public function test_driver_belum_diverifikasi_tidak_dapat_order_dan_tidak_bisa_on_bid(): void
    {
        $driver = $this->buatDriver(['status' => 'offline', 'status_verifikasi' => 'menunggu']);
        $this->tambahSaldo($driver, 50000);
        $this->buatOrder($this->buatKonsumen());

        $this->actingAs($driver)->post(route('driver.status'));

        $this->assertSame('offline', $driver->driver->fresh()->status);
        $this->assertNull(Penugasan::untuk($driver->fresh())['order']);
    }

    public function test_daftar_driver_wajib_unggah_dokumen_dan_menunggu_verifikasi(): void
    {
        Storage::fake('local');

        $this->post(route('daftar.driver'), [
            'name' => 'Cecep Supriatna', 'email' => 'cecep@uji.test', 'no_hp' => '081200001234',
            'plat_nomor' => 't 1234 ab', 'merk_motor' => 'Honda Vario 160',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
            'foto_sim' => $this->fotoContoh('sim.png'),
            'foto_stnk' => $this->fotoContoh('stnk.png'),
            'foto_ktp' => $this->fotoContoh('ktp.png'),
        ])->assertRedirect(route('daftar.driver.menunggu'));

        // Tidak langsung masuk: harus menunggu persetujuan admin
        $this->assertGuest();
        $this->get(route('daftar.driver.menunggu'))->assertOk()->assertSee('Menunggu verifikasi admin');

        $profil = User::where('email', 'cecep@uji.test')->first()->driver;
        $this->assertSame('menunggu', $profil->status_verifikasi);
        $this->assertSame('T 1234 AB', $profil->plat_nomor);
        Storage::disk('local')->assertExists($profil->foto_ktp);
    }

    public function test_admin_menyetujui_driver(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@uji.test', 'role' => 'admin', 'no_hp' => '081200000000', 'password' => 'password']);
        $driver = $this->buatDriver(['status_verifikasi' => 'menunggu']);

        $this->actingAs($admin)
            ->post(route('admin.verifikasi', $driver->driver), ['aksi' => 'setujui'])
            ->assertRedirect();

        $this->assertTrue($driver->driver->fresh()->terverifikasi());
    }

    public function test_driver_terverifikasi_memperbarui_dokumen_tetap_bisa_on_bid(): void
    {
        Storage::fake('local');
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@uji.test', 'role' => 'admin', 'no_hp' => '081200000000', 'password' => 'password']);
        $driver = $this->buatDriver(['foto_sim' => 'foto/dokumen/lama/sim.png', 'foto_stnk' => 'foto/dokumen/lama/stnk.png', 'foto_ktp' => 'foto/dokumen/lama/ktp.png']);

        // SIM diperpanjang: kirim foto SIM baru saja
        $this->actingAs($driver)
            ->post(route('driver.profil.dokumen'), ['foto_sim' => $this->fotoContoh('sim-baru.png')])
            ->assertSessionHas('sukses');

        $profil = $driver->driver->fresh();
        $this->assertTrue($profil->terverifikasi());          // tetap terverifikasi
        $this->assertSame('online', $profil->status);          // tetap On Bid
        $this->assertTrue($profil->menungguPembaruanDokumen());
        $this->assertNotSame('foto/dokumen/lama/sim.png', $profil->foto_sim);

        // Admin memeriksa & menyetujui dokumen baru
        $this->actingAs($admin)->get(route('admin.verifikasi.index', ['tab' => 'pembaruan']))->assertOk()->assertSee($driver->name);
        $this->actingAs($admin)->post(route('admin.verifikasi', $profil), ['aksi' => 'setujui'])->assertRedirect();
        $this->assertFalse($profil->fresh()->menungguPembaruanDokumen());
    }

    public function test_menolak_driver_wajib_ada_alasan(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@uji.test', 'role' => 'admin', 'no_hp' => '081200000000', 'password' => 'password']);
        $driver = $this->buatDriver(['status_verifikasi' => 'menunggu']);

        $this->actingAs($admin)
            ->post(route('admin.verifikasi', $driver->driver), ['aksi' => 'tolak'])
            ->assertSessionHasErrors('catatan');

        $this->assertSame('menunggu', $driver->driver->fresh()->status_verifikasi);
    }

    public function test_driver_ditolak_menerima_email_beserta_alasan_dan_tidak_bisa_masuk(): void
    {
        Notification::fake();
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@uji.test', 'role' => 'admin', 'no_hp' => '081200000000', 'password' => 'password']);
        $driver = $this->buatDriver(['status_verifikasi' => 'menunggu']);

        $this->actingAs($admin)
            ->post(route('admin.verifikasi', $driver->driver), ['aksi' => 'tolak', 'catatan' => 'Foto SIM buram'])
            ->assertSessionHas('sukses');

        Notification::assertSentTo($driver, \App\Notifications\DriverDitolak::class, fn ($n) => $n->catatan === 'Foto SIM buram');

        // Driver yang ditolak tidak bisa masuk ke aplikasi driver
        auth()->logout();
        $this->post(route('login'), ['email' => 'driver@uji.test', 'password' => 'password', 'peran' => 'driver'])
            ->assertRedirect(route('daftar.driver.ditolak'));

        $this->assertGuest();
    }

    public function test_driver_ditolak_bisa_daftar_ulang_dengan_email_yang_sama(): void
    {
        $driver = $this->buatDriver(['status_verifikasi' => 'ditolak', 'catatan_verifikasi' => 'Foto SIM buram']);

        $this->withSession(['menunggu_driver_id' => $driver->id])
            ->post(route('daftar.driver.ulang'))
            ->assertRedirect(route('daftar.driver'));

        $this->assertNull(User::where('email', 'driver@uji.test')->first());
    }

    public function test_halaman_pendaftaran_ditolak_terpisah_dari_halaman_menunggu(): void
    {
        $driver = $this->buatDriver(['status_verifikasi' => 'ditolak', 'catatan_verifikasi' => 'Foto KTP tidak terbaca']);

        $this->withSession(['menunggu_driver_id' => $driver->id])
            ->get(route('daftar.driver.menunggu'))
            ->assertRedirect(route('daftar.driver.ditolak'));

        $this->withSession(['menunggu_driver_id' => $driver->id])
            ->get(route('daftar.driver.ditolak'))
            ->assertOk()
            ->assertSee('Pendaftaran belum disetujui')
            ->assertSee('Foto KTP tidak terbaca');

        $menunggu = $this->buatDriver(['status_verifikasi' => 'menunggu'], 'lain@uji.test');
        $this->withSession(['menunggu_driver_id' => $menunggu->id])
            ->get(route('daftar.driver.ditolak'))
            ->assertRedirect(route('daftar.driver.menunggu'));
    }

    public function test_dokumen_driver_tidak_bisa_dibuka_pengguna_lain(): void
    {
        Storage::fake('local');
        $driver = $this->buatDriver();
        Storage::disk('local')->put('foto/dokumen/'.$driver->id.'/ktp.jpg', 'isi');

        $this->actingAs($this->buatKonsumen())
            ->get(route('foto', ['path' => 'dokumen/'.$driver->id.'/ktp.jpg']))
            ->assertForbidden();

        $this->actingAs($driver)
            ->get(route('foto', ['path' => 'dokumen/'.$driver->id.'/ktp.jpg']))
            ->assertOk();
    }

    // ---------------- Login dipisah per jenis akun ----------------

    public function test_driver_tidak_bisa_masuk_lewat_login_pelanggan(): void
    {
        $this->buatDriver();

        $this->post(route('login'), ['email' => 'driver@uji.test', 'password' => 'password', 'peran' => 'konsumen'])
            ->assertRedirect(route('login', ['peran' => 'driver']))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_driver_yang_menunggu_verifikasi_tidak_bisa_masuk(): void
    {
        $this->buatDriver(['status_verifikasi' => 'menunggu']);

        $this->post(route('login'), ['email' => 'driver@uji.test', 'password' => 'password', 'peran' => 'driver'])
            ->assertRedirect(route('daftar.driver.menunggu'));

        $this->assertGuest();
    }

    public function test_driver_masuk_lewat_login_driver(): void
    {
        $this->buatDriver();

        $this->post(route('login'), ['email' => 'driver@uji.test', 'password' => 'password', 'peran' => 'driver'])
            ->assertRedirect(route('driver.dashboard'));

        $this->assertAuthenticated();
    }

    // ---------------- Posisi GPS & wilayah ----------------

    public function test_posisi_gps_driver_tersimpan(): void
    {
        $driver = $this->buatDriver();

        $this->actingAs($driver)
            ->postJson(route('driver.posisi'), ['lat' => -6.571, 'lng' => 107.7617])
            ->assertOk()
            ->assertJson(['di_subang' => true]);

        $this->assertTrue($driver->driver->fresh()->punyaPosisiGps());
    }

    public function test_order_dicari_dari_posisi_driver_yang_sedang_jalan(): void
    {
        $driver = $this->buatDriver();
        $this->tambahSaldo($driver, 50000);
        $konsumen = $this->buatKonsumen();
        $dekatPagaden = $this->buatOrder($konsumen, ['alamat_jemput' => 'Pasar Pagaden', 'jemput_lat' => -6.45689, 'jemput_lng' => 107.81794]);
        $this->buatOrder($konsumen); // Alun-alun Subang (jauh dari Pagaden)

        // Motor sudah jalan sampai dekat Pasar Pagaden (posisi dikirim dari peta)
        $this->actingAs($driver)->postJson(route('driver.posisi'), ['lat' => -6.4580, 'lng' => 107.8170])->assertOk();

        $hasil = Penugasan::untuk($driver->fresh());

        $this->assertSame($dekatPagaden->id, $hasil['order']->id);
    }

    public function test_posisi_driver_pindah_ke_titik_antar_setelah_order_selesai(): void
    {
        $driver = $this->buatDriver(['shopeepay_hp' => '081200009999']);
        $this->tambahSaldo($driver, 50000);
        $order = $this->buatOrder($this->buatKonsumen(), ['driver_id' => $driver->id, 'status' => 'dalam_perjalanan']);

        $this->actingAs($driver)->post(route('driver.order.lanjut', $order))->assertRedirect();

        $this->assertSame('selesai', $order->fresh()->status);
        $posisi = $driver->driver->fresh()->posisi();
        $this->assertEqualsWithDelta(-6.5772543, $posisi['lat'], 0.00001); // Universitas Subang
        $this->assertEqualsWithDelta(107.7831548, $posisi['lng'], 0.00001);
    }

    public function test_konsumen_melihat_driver_on_bid_di_sekitar(): void
    {
        $dekat = $this->buatDriver(['lat' => -6.5720, 'lng' => 107.7620, 'posisi_at' => now()], 'dekat@uji.test');
        $this->buatDriver(['lat' => -6.5725, 'lng' => 107.7625, 'posisi_at' => now(), 'status' => 'offline'], 'off@uji.test');
        $sibuk = $this->buatDriver(['lat' => -6.5718, 'lng' => 107.7618, 'posisi_at' => now()], 'sibuk@uji.test');
        $konsumen = $this->buatKonsumen();
        $this->buatOrder($konsumen, ['driver_id' => $sibuk->id, 'status' => 'menuju_jemput']);

        $hasil = $this->actingAs($konsumen)
            ->getJson(route('konsumen.driver.sekitar', ['lat' => -6.571001, 'lng' => 107.761717]))
            ->assertOk()
            ->json();

        $this->assertSame(1, $hasil['jumlah']);                       // yang Off Bid & sedang bawa order tidak tampil
        $this->assertSame($dekat->driver->id, $hasil['driver'][0]['id']);
        $this->assertArrayNotHasKey('plat_nomor', $hasil['driver'][0]); // data pribadi tidak dikirim
    }

    public function test_order_lebih_dari_5_km_tidak_masuk_ke_driver(): void
    {
        $driver = $this->buatDriver(['lat' => -6.571, 'lng' => 107.7617, 'posisi_at' => now()]); // Alun-alun Subang
        $this->tambahSaldo($driver, 50000);
        $this->buatOrder($this->buatKonsumen(), [ // Pasar Pagaden, ±13 km
            'alamat_jemput' => 'Pasar Pagaden', 'jemput_lat' => -6.45689, 'jemput_lng' => 107.81794,
        ]);

        $this->assertNull(Penugasan::untuk($driver)['order']);
    }

    public function test_konsumen_dapat_jarak_driver_ke_titik_jemput(): void
    {
        $driver = $this->buatDriver(['lat' => -6.5728, 'lng' => 107.7617, 'posisi_at' => now()]); // ±200 m dari jemput
        $konsumen = $this->buatKonsumen();
        $order = $this->buatOrder($konsumen, ['driver_id' => $driver->id, 'status' => 'menuju_jemput']);

        $hasil = $this->actingAs($konsumen)->getJson(route('konsumen.order.status', $order))->assertOk()->json();

        $this->assertArrayHasKey('posisiDriver', $hasil);
        $this->assertLessThan(300, $hasil['jarakTemu']); // cukup dekat untuk notifikasi "driver sudah dekat"
    }

    public function test_batas_wilayah_kabupaten_subang(): void
    {
        $this->assertTrue(WilayahSubang::berisi(-6.571001, 107.761717));  // Alun-alun Subang
        $this->assertFalse(WilayahSubang::berisi(-6.917464, 107.619123)); // Kota Bandung
    }

    public function test_nomor_hp_yang_sama_tidak_bisa_dipakai_daftar_dua_kali(): void
    {
        $this->buatKonsumen(); // nomor HP-nya sudah terpakai akun ini
        $hp = User::where('email', 'konsumen@uji.test')->value('no_hp');

        $this->post(route('daftar.konsumen'), [
            'name' => 'Orang Sama', 'email' => 'lain@uji.test', 'no_hp' => $hp,
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('no_hp');

        $this->assertDatabaseMissing('users', ['email' => 'lain@uji.test']);
    }

    public function test_admin_hapus_akun_konsumen_wajib_memilih_alasan(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@uji.test', 'role' => 'admin', 'no_hp' => '081200000000', 'password' => 'password']);
        $konsumen = $this->buatKonsumen();

        $this->actingAs($admin)->delete(route('admin.konsumen.hapus', $konsumen), ['konfirmasi' => 'HAPUS'])
            ->assertSessionHasErrors('alasan');
        $this->assertDatabaseHas('users', ['id' => $konsumen->id]);

        $this->actingAs($admin)->delete(route('admin.konsumen.hapus', $konsumen), ['konfirmasi' => 'HAPUS', 'alasan' => 'Akun ganda / duplikat'])
            ->assertRedirect(route('admin.konsumen.index'));
        $this->assertDatabaseMissing('users', ['id' => $konsumen->id]);
    }

    public function test_admin_bisa_mengubah_area_layanan_ke_satu_kecamatan_lalu_mengembalikannya(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@uji.test', 'role' => 'admin', 'no_hp' => '081200000000', 'password' => 'password']);

        // Cukup ketik nama; huruf besar/kecil dan awalan "kec." tidak berpengaruh
        $this->actingAs($admin)->post(route('admin.wilayah.simpan'), ['kecamatan' => 'kec. subang'])
            ->assertRedirect(route('admin.wilayah'));

        $this->assertSame('Kecamatan Subang', WilayahSubang::nama());
        $this->assertTrue(WilayahSubang::berisi(-6.571001, 107.761717));    // Alun-alun Subang
        $this->assertFalse(WilayahSubang::berisi(-6.288763, 107.820320));   // Pamanukan: masih kabupaten, beda kecamatan
        $this->get(route('wilayah.batas'))->assertOk()->assertSee('Kecamatan Subang', false);
        $this->actingAs($admin)->get(route('admin.wilayah'))->assertOk()->assertSee('Kecamatan Subang');

        // Nama yang bukan kecamatan di Subang ditolak, area tidak berubah
        $this->actingAs($admin)->post(route('admin.wilayah.simpan'), ['kecamatan' => 'Coblong'])
            ->assertSessionHasErrors('kecamatan');
        $this->assertSame('Kecamatan Subang', WilayahSubang::nama());

        $this->actingAs($admin)->delete(route('admin.wilayah.kembalikan'))->assertRedirect(route('admin.wilayah'));
        $this->assertSame('Kabupaten Subang', WilayahSubang::nama());
        $this->assertTrue(WilayahSubang::berisi(-6.288763, 107.820320));
    }

    // ---------------- Wilayah order pilihan driver ----------------

    public function test_driver_memilih_kecamatan_dan_hanya_menerima_order_di_dalamnya(): void
    {
        $driver = $this->buatDriver(['lat' => -6.5710, 'lng' => 107.7617, 'posisi_at' => now()]);
        $this->tambahSaldo($driver, 50000);
        $this->actingAs($driver)->put(route('driver.wilayah-order'), ['wilayah' => ['Subang']])->assertSessionHas('sukses');
        $this->assertSame(['Subang'], $driver->driver->fresh()->wilayahOrder());

        // Jemput di Subang, tujuan jauh ke Pamanukan: dilewati, driver diberi tahu alasannya
        $jauh = $this->buatOrder($this->buatKonsumen(), ['tujuan_lat' => -6.288763, 'tujuan_lng' => 107.820320]);
        $hasil = Penugasan::untuk($driver->fresh());
        $this->assertNull($hasil['order']);
        $this->assertStringContainsString('di luar wilayah order pilihanmu', $hasil['alasan']);

        // Jemput & tujuan di Subang: masuk
        $dekat = $this->buatOrder($this->buatKonsumen('dua@uji.test'), ['tujuan_lat' => -6.557128, 'tujuan_lng' => 107.747206]);
        $this->assertSame($dekat->id, Penugasan::untuk($driver->fresh())['order']?->id);
        $this->assertSame('mencari', $jauh->fresh()->status);
    }

    public function test_driver_tanpa_pilihan_wilayah_menerima_order_jauh_seperti_biasa(): void
    {
        $driver = $this->buatDriver(['lat' => -6.5710, 'lng' => 107.7617, 'posisi_at' => now(), 'wilayah_order' => ['Pagaden']]);
        $this->tambahSaldo($driver, 50000);
        $this->actingAs($driver)->put(route('driver.wilayah-order'), [])->assertSessionHas('sukses');
        $this->assertSame([], $driver->driver->fresh()->wilayahOrder());

        $jauh = $this->buatOrder($this->buatKonsumen(), ['tujuan_lat' => -6.288763, 'tujuan_lng' => 107.820320]);
        $this->assertSame($jauh->id, Penugasan::untuk($driver->fresh())['order']?->id);
    }

    public function test_beranda_driver_menampilkan_pilihan_wilayah_dan_peringatan_kalau_bentrok_dengan_admin(): void
    {
        $driver = $this->buatDriver(['wilayah_order' => ['Pagaden']]);
        $this->actingAs($driver)->get(route('driver.dashboard'))->assertOk()->assertSee('Wilayah order')->assertDontSee('Admin sedang membatasi');

        WilayahSubang::simpan('Subang');
        $this->actingAs($driver)->get(route('driver.dashboard'))->assertOk()->assertSee('Admin sedang membatasi');

        $this->actingAs($driver)->put(route('driver.wilayah-order'), ['wilayah' => ['Coblong']])->assertSessionHasErrors('wilayah.0');
    }

    public function test_restoran_di_luar_area_layanan_ditolak(): void
    {
        $konsumen = $this->buatKonsumen();
        $semua = \App\Support\DaftarRestoran::semua();
        $this->assertEmpty(array_filter($semua, fn ($r) => ! \App\Support\DaftarRestoran::dalamArea($r))); // kabupaten: semua bisa dipesan

        WilayahSubang::simpan('Subang');
        $luar = array_key_first(array_filter($semua, fn ($r) => ! \App\Support\DaftarRestoran::dalamArea($r)));
        $dalam = array_key_first(array_filter($semua, fn ($r) => \App\Support\DaftarRestoran::dalamArea($r)));
        $this->assertNotNull($luar);

        $this->actingAs($konsumen)->get(route('konsumen.pesan', 'food'))->assertOk()->assertSee('Di luar area layanan (Kecamatan Subang)');
        $this->actingAs($konsumen)->get(route('konsumen.pesan', ['layanan' => 'food', 'resto' => $dalam]))->assertOk();
        $this->actingAs($konsumen)->get(route('konsumen.pesan', ['layanan' => 'food', 'resto' => $luar]))
            ->assertRedirect(route('konsumen.pesan', 'food'))->assertSessionHas('gagal');

        // Dikirim langsung tanpa lewat halaman: tetap ditolak server
        $kirim = fn (int $resto) => $this->actingAs($konsumen)->post(route('konsumen.pesan', 'food'), [
            'resto' => $resto, 'jumlah' => [1], 'metode_bayar' => 'tunai',
            'alamat_tujuan' => 'Alun-alun Subang', 'tujuan_lat' => -6.571001, 'tujuan_lng' => 107.761717,
        ]);
        $kirim($luar)->assertSessionHasErrors('resto');
        $this->assertSame(0, Order::count());
        $kirim($dalam)->assertSessionHasNoErrors();
        $this->assertSame(1, Order::count());
    }
}
