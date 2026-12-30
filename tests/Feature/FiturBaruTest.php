<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PengajuanRestoran;
use App\Models\PesanChat;
use App\Models\User;
use App\Support\Dompet;
use App\Support\Penugasan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fitur tambahan 30 Nov 2026: bayar QRIS (simulasi), nomor HP dirahasiakan
 * (chat saja, nomor di chat disamarkan), dan pendaftaran rumah makan.
 */
class FiturBaruTest extends TestCase
{
    use RefreshDatabase;

    private function buatDriver(): User
    {
        $user = User::create(['name' => 'Driver Uji', 'email' => 'driver@uji.test', 'role' => 'driver', 'no_hp' => '081200009999', 'password' => 'password']);
        $user->driver()->create([
            'plat_nomor' => 'T 1111 UJ', 'merk_motor' => 'Honda Beat', 'jenis_motor' => 'matic', 'status' => 'online',
            'shopeepay_hp' => '081200009999', 'status_verifikasi' => 'disetujui',
            'lat' => -6.571001, 'lng' => 107.761717, 'posisi_at' => now(),
        ]);

        return $user->fresh();
    }

    private function buatKonsumen(): User
    {
        return User::create(['name' => 'Konsumen Uji', 'email' => 'konsumen@uji.test', 'role' => 'konsumen', 'no_hp' => '081377778888', 'password' => 'password']);
    }

    private function buatOrder(User $konsumen, array $data = []): Order
    {
        return Order::create(array_merge([
            'kode' => Order::buatKode(), 'konsumen_id' => $konsumen->id, 'layanan' => 'ride',
            'alamat_jemput' => 'Alun-alun Subang', 'jemput_lat' => -6.571001, 'jemput_lng' => 107.761717,
            'alamat_tujuan' => 'Universitas Subang', 'tujuan_lat' => -6.5772543, 'tujuan_lng' => 107.7831548,
            'jarak_km' => 3, 'ongkos' => 10000, 'status' => 'mencari', 'metode_bayar' => 'tunai', 'dari_aplikasi' => true,
        ], $data));
    }

    // ---------------- QRIS ----------------

    public function test_pesanan_qris_baru_dicarikan_driver_setelah_dibayar(): void
    {
        $driver = $this->buatDriver();
        $konsumen = $this->buatKonsumen();
        $order = $this->buatOrder($konsumen, ['metode_bayar' => 'qris']);

        $this->assertTrue($order->menungguBayar());
        $this->assertNull(Penugasan::untuk($driver)['order']);   // belum bayar: belum dicarikan driver

        $this->actingAs($konsumen)->get(route('konsumen.order.show', $order))
            ->assertOk()->assertSee('Menunggu pembayaran QRIS')->assertSee('ANDONGS|QRIS-SIMULASI|'.$order->kode, false);

        $this->actingAs($konsumen)->post(route('konsumen.order.bayar-qris', $order))->assertSessionHas('sukses');
        $this->assertNotNull($order->fresh()->dibayar_at);

        $this->assertSame($order->id, Penugasan::untuk($driver)['order']?->id);
    }

    public function test_qris_selesai_masuk_ke_saldo_driver_seperti_non_tunai(): void
    {
        $driver = $this->buatDriver();
        $order = $this->buatOrder($this->buatKonsumen(), [
            'metode_bayar' => 'qris', 'dibayar_at' => now(), 'driver_id' => $driver->id, 'status' => 'selesai',
        ]);

        $this->assertFalse($order->isTunai());
        Dompet::prosesOrderSelesai($order);
        $this->assertSame(8000, $driver->driver->fresh()->saldo);
    }

    public function test_hanya_pemilik_yang_bisa_bayar_dan_tidak_bisa_bayar_dua_kali(): void
    {
        $konsumen = $this->buatKonsumen();
        $orang = User::create(['name' => 'Lain', 'email' => 'lain@uji.test', 'role' => 'konsumen', 'no_hp' => '081311112222', 'password' => 'password']);
        $order = $this->buatOrder($konsumen, ['metode_bayar' => 'qris']);

        $this->actingAs($orang)->post(route('konsumen.order.bayar-qris', $order))->assertForbidden();
        $this->actingAs($konsumen)->post(route('konsumen.order.bayar-qris', $order))->assertSessionHas('sukses');
        $this->actingAs($konsumen)->post(route('konsumen.order.bayar-qris', $order))->assertSessionHas('gagal');
    }

    // ---------------- Nomor HP dirahasiakan ----------------

    public function test_driver_tidak_melihat_nomor_hp_konsumen(): void
    {
        $driver = $this->buatDriver();
        $konsumen = $this->buatKonsumen();
        $order = $this->buatOrder($konsumen, ['driver_id' => $driver->id, 'status' => 'menuju_jemput']);

        $this->actingAs($driver)->get(route('driver.order.show', $order))
            ->assertOk()->assertDontSee('081377778888')->assertDontSee('tel:', false);
        $this->actingAs($driver)->get(route('driver.chat', $order))
            ->assertOk()->assertDontSee('081377778888')->assertDontSee('tel:', false);
        $this->actingAs($konsumen)->get(route('konsumen.order.show', $order))
            ->assertOk()->assertDontSee('081200009999')->assertDontSee('tel:', false);
    }

    public function test_nomor_hp_di_chat_disamarkan(): void
    {
        $driver = $this->buatDriver();
        $konsumen = $this->buatKonsumen();
        $order = $this->buatOrder($konsumen, ['driver_id' => $driver->id, 'status' => 'menuju_jemput']);

        $this->actingAs($driver)->postJson(route('driver.chat.kirim', $order), ['isi' => 'Minta nomor WA, punya saya 0812-0000-9999'])->assertOk();
        $this->actingAs($konsumen)->postJson(route('konsumen.chat.kirim', $order), ['isi' => 'wa +62 813 7777 8888 aja'])->assertOk();

        $isi = PesanChat::where('order_id', $order->id)->pluck('isi')->implode(' ');
        $this->assertStringNotContainsString('9999', $isi);
        $this->assertStringNotContainsString('8888', $isi);
        $this->assertStringContainsString('[nomor disamarkan]', $isi);
        $this->assertSame('Ongkos 15000 ya', PesanChat::samarkanNomor('Ongkos 15000 ya'));
    }

    // ---------------- Daftarkan rumah makan ----------------

    private function dataPengajuan(array $ubah = []): array
    {
        return array_merge([
            'nama_usaha' => 'Sate Maranggi Bu Eem', 'nama_pemilik' => 'Eem Sukaesih', 'whatsapp' => '081234567890',
            'alamat' => 'Jl. Raya Cagak No. 5', 'kecamatan' => 'Jalancagak', 'kategori' => 'Sunda',
            'jam_buka' => '08.00 - 21.00', 'contoh_menu' => "Sate maranggi 10 tusuk - 30.000\nNasi timbel - 15.000", 'setuju' => '1',
            'email' => 'eem@uji.test', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
            'lat' => -6.6701, 'lng' => 107.6964,
        ], $ubah);
    }

    public function test_pemilik_rumah_makan_mendaftar_dan_menunggu_verifikasi(): void
    {
        $this->get(route('info.daftar-resto'))->assertOk()->assertSee('Daftarkan usahamu');

        $this->post(route('info.daftar-resto.kirim'), $this->dataPengajuan())
            ->assertRedirect(route('daftar.resto.status'));
        $this->assertGuest();
        $this->get(route('daftar.resto.status'))->assertOk()->assertSee('Menunggu verifikasi admin');

        $this->assertDatabaseHas('pengajuan_restoran', ['nama_usaha' => 'Sate Maranggi Bu Eem', 'status' => 'baru']);
    }

    public function test_pendaftaran_rumah_makan_divalidasi(): void
    {
        $this->post(route('info.daftar-resto.kirim'), $this->dataPengajuan(['whatsapp' => '12345', 'kecamatan' => 'Bandung', 'setuju' => null]))
            ->assertSessionHasErrors(['whatsapp', 'kecamatan', 'setuju']);
        $this->assertDatabaseCount('pengajuan_restoran', 0);
    }

    public function test_admin_menyetujui_pengajuan_lalu_restoran_tertaut(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@uji.test', 'role' => 'admin', 'password' => 'password']);
        $p = PengajuanRestoran::create(\Illuminate\Support\Arr::except($this->dataPengajuan(), ['setuju', 'email', 'password', 'password_confirmation', 'lat', 'lng']));

        $this->actingAs($admin)->get(route('admin.pengajuan.index'))->assertOk()->assertSee('Sate Maranggi Bu Eem');
        $this->actingAs($admin)->post(route('admin.pengajuan.setujui', $p))
            ->assertRedirect(route('admin.restoran.create', ['pengajuan' => $p->id]));
        $this->assertSame('disetujui', $p->fresh()->status);

        $this->actingAs($admin)->get(route('admin.restoran.create', ['pengajuan' => $p->id]))
            ->assertOk()->assertSee('value="Sate Maranggi Bu Eem"', false)->assertSee('Nasi timbel');

        $this->actingAs($admin)->post(route('admin.restoran.store'), [
            'nama' => 'Sate Maranggi Bu Eem', 'alamat' => 'Jl. Raya Cagak No. 5, Jalancagak', 'kategori' => 'Sunda',
            'lat' => -6.6638, 'lng' => 107.6857, 'pengajuan_id' => $p->id,
        ])->assertRedirect();

        $this->assertNotNull($p->fresh()->restoran_id);
    }

    public function test_menolak_pengajuan_wajib_alasan(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@uji.test', 'role' => 'admin', 'password' => 'password']);
        $p = PengajuanRestoran::create(\Illuminate\Support\Arr::except($this->dataPengajuan(), ['setuju', 'email', 'password', 'password_confirmation', 'lat', 'lng']));

        $this->actingAs($admin)->post(route('admin.pengajuan.tolak', $p), ['alasan_tolak' => ''])->assertSessionHasErrors('alasan_tolak');
        $this->actingAs($admin)->post(route('admin.pengajuan.tolak', $p), ['alasan_tolak' => 'Di luar Kabupaten Subang'])->assertRedirect();
        $this->assertSame('ditolak', $p->fresh()->status);
    }

    // ---------------- Akun pemilik resto ----------------

    private function daftarkanResto(array $ubah = []): array
    {
        $this->post(route('info.daftar-resto.kirim'), $this->dataPengajuan($ubah))->assertSessionHasNoErrors();
        $pemilik = User::where('email', $ubah['email'] ?? 'eem@uji.test')->firstOrFail();

        return [$pemilik, $pemilik->pengajuanRestoran];
    }

    private function adminUji(): User
    {
        return User::firstOrCreate(['email' => 'admin@uji.test'], ['name' => 'Admin', 'role' => 'admin', 'password' => 'password']);
    }

    private function masukResto(): \Illuminate\Testing\TestResponse
    {
        return $this->post(route('login'), ['email' => 'eem@uji.test', 'password' => 'rahasia123', 'peran' => 'resto']);
    }

    public function test_resto_disetujui_lalu_pemilik_masuk_mengisi_menu_dan_tampil_ke_pelanggan(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        [$pemilik, $p] = $this->daftarkanResto();
        $this->assertSame('resto', $pemilik->role);

        // Belum disetujui: tidak bisa masuk
        $this->masukResto()->assertRedirect(route('daftar.resto.status'));
        $this->assertGuest();

        $this->actingAs($this->adminUji())->get(route('admin.pengajuan.show', $p))->assertOk()->assertSee('eem@uji.test');
        $this->actingAs($this->adminUji())->post(route('admin.pengajuan.setujui', $p))->assertRedirect();
        \Illuminate\Support\Facades\Notification::assertSentTo($pemilik, \App\Notifications\RestoDitinjau::class);
        $resto = $pemilik->fresh()->restoran;
        $this->assertSame('Sate Maranggi Bu Eem', $resto->nama);
        $this->actingAs($this->adminUji())->get(route('admin.restoran.show', $resto))->assertOk()->assertSee('Eem Sukaesih');

        \Illuminate\Support\Facades\Auth::logout();
        $this->masukResto()->assertRedirect(route('resto.dashboard'));
        $this->get(route('resto.dashboard'))->assertOk()->assertSee('Belum ada menu yang tersedia');
        $tampil = fn () => collect(\App\Support\DaftarRestoran::semua())->contains('id', $resto->id);
        $this->assertFalse($tampil());

        $this->post(route('resto.menu.tambah'), ['menu_id' => 'baru', 'nama' => 'Sate Maranggi', 'harga' => 30000])->assertSessionHas('sukses');
        $this->assertTrue($tampil());
        foreach (['resto.menu', 'resto.pesanan', 'resto.profil'] as $rute) {
            $this->get(route($rute))->assertOk();
        }

        // Pemilik menutup resto: hilang dari Beli Dong. Kalau admin yang menutup, pemilik tidak bisa membuka.
        $this->post(route('resto.buka'));
        $this->assertFalse($tampil());
        $this->post(route('resto.buka'));
        $resto->update(['aktif' => false]);
        $this->actingAs($pemilik->fresh())->post(route('resto.buka'))->assertSessionHas('gagal');
        $this->assertFalse($tampil());
    }

    public function test_resto_ditolak_melihat_alasan_dan_bisa_daftar_ulang(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        [$pemilik, $p] = $this->daftarkanResto();
        $this->actingAs($this->adminUji())->post(route('admin.pengajuan.tolak', $p), ['alasan_tolak' => 'Alamat tidak ditemukan']);
        \Illuminate\Support\Facades\Notification::assertSentTo($pemilik, \App\Notifications\RestoDitinjau::class);

        \Illuminate\Support\Facades\Auth::logout();
        $this->masukResto()->assertRedirect(route('daftar.resto.status'));
        $this->get(route('daftar.resto.status'))->assertOk()->assertSee('Alamat tidak ditemukan');
        $this->post(route('daftar.resto.ulang'))->assertRedirect(route('info.daftar-resto'));
        $this->get(route('info.daftar-resto'))->assertOk()->assertSee('value="Sate Maranggi Bu Eem"', false);
        $this->daftarkanResto(); // email & nomor yang sama bisa dipakai lagi
        $this->assertSame('ditolak', $p->fresh()->status);
    }

    public function test_pemilik_resto_hanya_bisa_mengelola_restonya_sendiri(): void
    {
        [$pemilik, $p] = $this->daftarkanResto();
        $this->actingAs($this->adminUji())->post(route('admin.pengajuan.setujui', $p));
        $menuLain = \App\Models\MenuRestoran::where('restoran_id', '!=', $pemilik->fresh()->restoran->id)->firstOrFail();

        $this->actingAs($pemilik->fresh());
        $this->put(route('resto.menu.ubah', $menuLain), ['nama' => 'Dibajak', 'harga' => 1000])->assertNotFound();
        $this->delete(route('resto.menu.hapus', $menuLain))->assertNotFound();
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('konsumen.dashboard'))->assertForbidden();

        $konsumen = User::create(['name' => 'K', 'email' => 'k@uji.test', 'role' => 'konsumen', 'password' => 'password']);
        $this->actingAs($konsumen)->get(route('resto.dashboard'))->assertForbidden();
    }

    public function test_pesanan_masuk_ke_resto_dan_menu_yang_berubah_tidak_tertukar(): void
    {
        [$pemilik, $p] = $this->daftarkanResto();
        $this->actingAs($this->adminUji())->post(route('admin.pengajuan.setujui', $p));
        $resto = $pemilik->fresh()->restoran;
        $menu = $resto->menu()->create(['nama' => 'Sate Maranggi', 'harga' => 30000, 'tersedia' => true]);

        $semua = \App\Support\DaftarRestoran::semua();
        $i = collect($semua)->search(fn ($r) => $r['id'] === $resto->id);
        $sidik = \App\Support\DaftarRestoran::sidik($semua[$i]);
        $konsumen = User::create(['name' => 'Rina Marlina', 'email' => 'k@uji.test', 'role' => 'konsumen', 'no_hp' => '081377778888', 'password' => 'password']);
        $kirim = fn () => $this->actingAs($konsumen)->post(route('konsumen.pesan', 'food'), [
            'resto' => $i, 'sidik' => $sidik, 'jumlah' => [2], 'metode_bayar' => 'tunai',
            'alamat_tujuan' => 'Rumah Rina', 'tujuan_lat' => -6.6638, 'tujuan_lng' => 107.6857,
        ]);

        // Harga diubah pemilik setelah pelanggan membuka halaman: pelanggan diminta memilih ulang
        $menu->update(['harga' => 35000]);
        $kirim()->assertRedirect(route('konsumen.pesan', 'food'))->assertSessionHas('gagal');
        $this->assertSame(0, \App\Models\Order::count());

        $menu->update(['harga' => 30000]);
        $kirim()->assertSessionHasNoErrors();
        $this->assertSame($resto->id, \App\Models\Order::firstOrFail()->restoran_id);

        // Resto melihat pesanannya, tanpa alamat rumah & nomor HP pelanggan
        $this->actingAs($pemilik->fresh())->get(route('resto.dashboard'))->assertOk()
            ->assertSee('2x Sate Maranggi')->assertSee('Rina')->assertDontSee('Rumah Rina')->assertDontSee('081377778888');
    }

    public function test_apotek_wajib_nomor_izin_dan_warung_bisa_mendaftar(): void
    {
        $this->post(route('info.daftar-resto.kirim'), $this->dataPengajuan(['kategori' => 'Apotek']))->assertSessionHasErrors('no_izin');
        $this->daftarkanResto(['nama_usaha' => 'Apotek Sehat', 'kategori' => 'Apotek', 'no_izin' => 'SIA-123/2026']);
        $this->daftarkanResto(['nama_usaha' => 'Warung Berkah', 'kategori' => 'Warung kelontong', 'email' => 'warung@uji.test', 'whatsapp' => '081299990000']);

        $p = PengajuanRestoran::where('kategori', 'Apotek')->firstOrFail();
        $this->actingAs($this->adminUji())->get(route('admin.pengajuan.show', $p))->assertOk()->assertSee('SIA-123/2026');
    }

    public function test_belanja_di_warung_memakai_sebutan_belanjaan_dan_voucher_makanan_ditolak(): void
    {
        [$pemilik, $p] = $this->daftarkanResto(['nama_usaha' => 'Warung Berkah', 'kategori' => 'Warung kelontong']);
        $this->actingAs($this->adminUji())->post(route('admin.pengajuan.setujui', $p));
        $toko = $pemilik->fresh()->restoran;
        $toko->menu()->create(['nama' => 'Beras 5 kg', 'harga' => 75000, 'tersedia' => true]);
        $this->actingAs($pemilik->fresh())->get(route('resto.menu'))->assertOk()->assertSee('Tambah produk');

        $i = collect(\App\Support\DaftarRestoran::semua())->search(fn ($r) => $r['id'] === $toko->id);
        $konsumen = User::create(['name' => 'Rina', 'email' => 'k@uji.test', 'role' => 'konsumen', 'no_hp' => '081377778888', 'password' => 'password']);
        $this->actingAs($konsumen)->get(route('konsumen.pesan', 'food'))->assertOk()->assertSee('Warung & sembako');
        $this->get(route('konsumen.pesan', ['layanan' => 'food', 'resto' => $i]))->assertOk()->assertSee('Harga belanjaan')->assertDontSee('data-kode="ANDONGS"', false);

        $isi = ['resto' => $i, 'jumlah' => [1], 'metode_bayar' => 'tunai', 'alamat_tujuan' => 'Rumah', 'tujuan_lat' => -6.6638, 'tujuan_lng' => 107.6857];
        $this->post(route('konsumen.pesan', 'food'), $isi + ['voucher' => 'ANDONGS'])->assertSessionHasErrors('voucher');
        $this->post(route('konsumen.pesan', 'food'), $isi)->assertSessionHasNoErrors();

        $order = \App\Models\Order::firstOrFail();
        $this->assertSame('Warung', $order->labelJemput());
        $order->status = 'dalam_perjalanan';
        $this->assertSame('Belanjaan sedang diantar', $order->labelStatusKonsumen());
        $this->get(route('konsumen.order.show', $order))->assertOk()->assertSee('Harga belanjaan');
    }
}
