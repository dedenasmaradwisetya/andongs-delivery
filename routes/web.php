<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\DriverController as AdminDriverController;
use App\Http\Controllers\Admin\KeluhanController as AdminKeluhanController;
use App\Http\Controllers\Admin\KeuanganController as AdminKeuanganController;
use App\Http\Controllers\Admin\KonsumenController as AdminKonsumenController;
use App\Http\Controllers\Admin\LaporanController as AdminLaporanController;
use App\Http\Controllers\Admin\PesananController as AdminPesananController;
use App\Http\Controllers\Admin\RestoranController as AdminRestoranController;
use App\Http\Controllers\Admin\TarifController as AdminTarifController;
use App\Http\Controllers\Admin\PengajuanRestoranController as AdminPengajuanController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DaftarRestoranController;
use App\Http\Controllers\Driver\ChatController;
use App\Http\Controllers\Driver\DompetController;
use App\Http\Controllers\Driver\DriverController;
use App\Http\Controllers\Driver\OrderController;
use App\Http\Controllers\FotoController;
use App\Http\Controllers\KeluhanController;
use App\Http\Controllers\LupaSandiController;
use App\Http\Controllers\TemaController;
use App\Http\Controllers\WilayahController;
use App\Http\Controllers\Konsumen\ChatController as KonsumenChatController;
use App\Http\Controllers\Konsumen\KonsumenController;
use App\Http\Controllers\Konsumen\OrderController as KonsumenOrderController;
use App\Http\Controllers\Konsumen\PesanController;
use App\Http\Controllers\Resto\RestoController;
use Illuminate\Support\Facades\Route;

// ---------- Halaman depan ----------
Route::view('/', 'beranda')->name('beranda');

// ---------- Informasi usaha (bisa dibuka siapa saja) ----------
Route::view('/tentang', 'info.tentang')->name('info.tentang');
Route::view('/kontak', 'info.kontak')->name('info.kontak');
Route::view('/gabung-mitra', 'info.mitra')->name('info.mitra');
Route::view('/syarat-ketentuan', 'info.syarat')->name('info.syarat');
Route::view('/kebijakan-privasi', 'info.privasi')->name('info.privasi');

// Batas area layanan (dipakai semua peta; berubah kalau admin memilih satu kecamatan)
Route::get('/batas-layanan.js', [WilayahController::class, 'batas'])->name('wilayah.batas');

// Pemilik rumah makan membuat akun & mendaftarkan restorannya ke Makan Dong (ditinjau admin)
Route::get('/daftar-rumah-makan', [DaftarRestoranController::class, 'form'])->name('info.daftar-resto');
Route::post('/daftar-rumah-makan', [DaftarRestoranController::class, 'simpan'])->middleware('throttle:5,1')->name('info.daftar-resto.kirim');
Route::get('/daftar-rumah-makan/status', [DaftarRestoranController::class, 'status'])->name('daftar.resto.status');
Route::post('/daftar-rumah-makan/daftar-ulang', [DaftarRestoranController::class, 'daftarUlang'])->middleware('throttle:5,1')->name('daftar.resto.ulang');

// ---------- Login & daftar (hanya untuk yang belum login) ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'formLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/daftar-driver', [AuthController::class, 'formDaftarDriver'])->name('daftar.driver');
    Route::post('/daftar-driver', [AuthController::class, 'daftarDriver']);
    Route::get('/daftar-driver/menunggu', [AuthController::class, 'menungguDriver'])->name('daftar.driver.menunggu');
    Route::get('/daftar-driver/ditolak', [AuthController::class, 'ditolakDriver'])->name('daftar.driver.ditolak');
    Route::post('/daftar-driver/ditolak/daftar-ulang', [AuthController::class, 'daftarUlangDriver'])->middleware('throttle:5,1')->name('daftar.driver.ulang');

    Route::get('/daftar', [AuthController::class, 'formDaftarKonsumen'])->name('daftar.konsumen');
    Route::post('/daftar', [AuthController::class, 'daftarKonsumen']);

    // Lupa kata sandi
    Route::get('/lupa-sandi', [LupaSandiController::class, 'form'])->name('password.request');
    Route::post('/lupa-sandi', [LupaSandiController::class, 'kirim'])->middleware('throttle:6,1')->name('password.email');
    Route::post('/lupa-sandi/hp', [LupaSandiController::class, 'kirimHp'])->middleware('throttle:6,1')->name('password.hp.kirim');
    Route::get('/lupa-sandi/kode', [LupaSandiController::class, 'formKode'])->name('password.hp.kode');
    Route::post('/lupa-sandi/kode', [LupaSandiController::class, 'simpanKode'])->middleware('throttle:10,1')->name('password.hp.simpan');
    Route::get('/reset-sandi/{token}', [LupaSandiController::class, 'formReset'])->name('password.reset');
    Route::post('/reset-sandi', [LupaSandiController::class, 'simpan'])->middleware('throttle:6,1')->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/tema', [TemaController::class, 'baca'])->middleware('auth')->name('tema.baca');
Route::post('/tema', [TemaController::class, 'simpan'])->middleware('auth')->name('tema.simpan');

// Foto profil & patokan (hanya untuk yang sudah login)
Route::get('/foto/{path}', [FotoController::class, 'tampil'])
    ->where('path', '[A-Za-z0-9_\-\/\.]+')
    ->middleware('auth')
    ->name('foto');

// ---------- Role: RESTO (pemilik rumah makan) ----------
Route::middleware(['auth', 'role:resto'])->prefix('resto')->name('resto.')->group(function () {
    Route::get('/', [RestoController::class, 'dashboard'])->name('dashboard');
    Route::post('/buka', [RestoController::class, 'ubahBuka'])->name('buka');
    Route::get('/menu', [RestoController::class, 'menu'])->name('menu');
    Route::post('/menu', [RestoController::class, 'tambahMenu'])->name('menu.tambah');
    Route::put('/menu/{menu}', [RestoController::class, 'ubahMenu'])->name('menu.ubah');
    Route::delete('/menu/{menu}', [RestoController::class, 'hapusMenu'])->name('menu.hapus');
    Route::get('/pesanan', [RestoController::class, 'pesanan'])->name('pesanan');
    Route::get('/profil', [RestoController::class, 'profil'])->name('profil');
    Route::put('/profil', [RestoController::class, 'simpanProfil'])->name('profil.simpan');
});

// ---------- Role: DRIVER ----------
Route::middleware(['auth', 'role:driver'])->prefix('driver')->name('driver.')->group(function () {
    Route::get('/', [DriverController::class, 'dashboard'])->name('dashboard');
    Route::post('/status', [DriverController::class, 'ubahStatus'])->name('status');
    Route::put('/wilayah-order', [DriverController::class, 'simpanWilayahOrder'])->name('wilayah-order');
    Route::post('/simulasi-order', [DriverController::class, 'simulasiOrder'])->name('simulasi');
    Route::get('/order-masuk', [DriverController::class, 'cekOrderMasuk'])->name('order.masuk');

    Route::get('/order/{order}', [OrderController::class, 'show'])->name('order.show');
    Route::get('/order/{order}/status', [OrderController::class, 'status'])->name('order.status');
    Route::post('/order/{order}/lanjut', [OrderController::class, 'lanjut'])->name('order.lanjut');
    Route::post('/order/{order}/batal', [OrderController::class, 'batal'])->name('order.batal');
    Route::post('/order/{order}/foto-demo', [OrderController::class, 'unggahFotoDemo'])->name('order.foto-demo');

    // Chat dengan konsumen
    Route::get('/order/{order}/chat', [ChatController::class, 'index'])->name('chat');
    Route::get('/order/{order}/chat/ambil', [ChatController::class, 'ambil'])->name('chat.ambil');
    Route::post('/order/{order}/chat', [ChatController::class, 'kirim'])->name('chat.kirim');

    // Dompet: saldo ShopeePay, rekening tujuan, tarik saldo
    Route::get('/dompet', [DompetController::class, 'index'])->name('dompet');
    Route::put('/dompet/shopeepay', [DompetController::class, 'hubungkanShopeePay'])->name('dompet.shopeepay');
    Route::post('/dompet/isi-demo', [DompetController::class, 'isiDemo'])->name('dompet.isi');
    Route::post('/dompet/tarik', [DompetController::class, 'tarik'])->name('dompet.tarik');
    Route::post('/dompet/rekening', [DompetController::class, 'simpanRekening'])->name('dompet.rekening');
    Route::patch('/dompet/rekening/{rekening}/utama', [DompetController::class, 'jadikanUtama'])->name('dompet.rekening.utama');
    Route::delete('/dompet/rekening/{rekening}', [DompetController::class, 'hapusRekening'])->name('dompet.rekening.hapus');

    Route::get('/riwayat', [DriverController::class, 'riwayat'])->name('riwayat');
    Route::get('/profil', [DriverController::class, 'profil'])->name('profil');
    Route::get('/profil/pengaturan', [DriverController::class, 'pengaturan'])->name('profil.pengaturan');
    Route::post('/profil/dokumen', [DriverController::class, 'simpanDokumen'])->name('profil.dokumen');
    Route::post('/posisi', [DriverController::class, 'simpanPosisi'])->name('posisi');
    Route::put('/profil', [DriverController::class, 'simpanProfil'])->name('profil.simpan');
});

// ---------- Role: ADMIN ----------
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/peta-langsung', [AdminController::class, 'petaLangsung'])->name('peta');

    // Verifikasi dokumen driver baru
    Route::get('/verifikasi', [AdminController::class, 'daftarVerifikasi'])->name('verifikasi.index');
    Route::post('/driver/{driver}/verifikasi', [AdminController::class, 'verifikasi'])->name('verifikasi');

    // Data driver & konsumen: tambah, ubah, nonaktifkan, reset password, hapus permanen
    foreach (['driver' => AdminDriverController::class, 'konsumen' => AdminKonsumenController::class] as $nama => $kontroler) {
        Route::get("/{$nama}", [$kontroler, 'index'])->name("{$nama}.index");
        Route::get("/{$nama}/tambah", [$kontroler, 'create'])->name("{$nama}.create");
        Route::post("/{$nama}", [$kontroler, 'store'])->name("{$nama}.store");
        Route::get("/{$nama}/{user}", [$kontroler, 'show'])->name("{$nama}.show");
        Route::get("/{$nama}/{user}/ubah", [$kontroler, 'edit'])->name("{$nama}.edit");
        Route::put("/{$nama}/{user}", [$kontroler, 'update'])->name("{$nama}.update");
        Route::post("/{$nama}/{user}/status", [$kontroler, 'ubahStatus'])->name("{$nama}.status");
        Route::post("/{$nama}/{user}/password", [$kontroler, 'resetPassword'])->name("{$nama}.password");
        Route::delete("/{$nama}/{user}", [$kontroler, 'hapus'])->name("{$nama}.hapus");
    }
    Route::post('/driver/{user}/saldo', [AdminDriverController::class, 'koreksiSaldo'])->name('driver.saldo');

    // Pesanan
    Route::get('/pesanan', [AdminPesananController::class, 'index'])->name('pesanan.index');
    Route::get('/pesanan/{order}', [AdminPesananController::class, 'show'])->name('pesanan.show');
    Route::post('/pesanan/{order}/batal', [AdminPesananController::class, 'batal'])->name('pesanan.batal');

    // Keuangan, keluhan, tarif & promo, wilayah, laporan
    Route::get('/keuangan', [AdminKeuanganController::class, 'index'])->name('keuangan');
    Route::get('/keluhan', [AdminKeluhanController::class, 'index'])->name('keluhan.index');
    Route::get('/keluhan/{keluhan}', [AdminKeluhanController::class, 'show'])->name('keluhan.show');
    Route::put('/keluhan/{keluhan}', [AdminKeluhanController::class, 'update'])->name('keluhan.update');
    Route::get('/tarif-promo', [AdminTarifController::class, 'index'])->name('tarif');
    Route::put('/tarif-promo/tarif', [AdminTarifController::class, 'simpanTarif'])->name('tarif.simpan');
    Route::post('/tarif-promo/voucher', [AdminTarifController::class, 'simpanVoucher'])->name('tarif.voucher');
    Route::put('/tarif-promo/voucher/{voucher}', [AdminTarifController::class, 'ubahVoucher'])->name('tarif.voucher.ubah');
    // Restoran Makan Dong & menunya
    Route::get('/restoran', [AdminRestoranController::class, 'index'])->name('restoran.index');
    Route::get('/restoran/tambah', [AdminRestoranController::class, 'create'])->name('restoran.create');
    Route::post('/restoran', [AdminRestoranController::class, 'store'])->name('restoran.store');
    Route::get('/restoran/{restoran}', [AdminRestoranController::class, 'show'])->name('restoran.show');
    Route::get('/restoran/{restoran}/ubah', [AdminRestoranController::class, 'edit'])->name('restoran.edit');
    Route::put('/restoran/{restoran}', [AdminRestoranController::class, 'update'])->name('restoran.update');
    Route::post('/restoran/{restoran}/status', [AdminRestoranController::class, 'ubahStatus'])->name('restoran.status');
    Route::post('/restoran/{restoran}/menu', [AdminRestoranController::class, 'tambahMenu'])->name('restoran.menu.tambah');
    Route::put('/restoran/{restoran}/menu/{menu}', [AdminRestoranController::class, 'ubahMenu'])->name('restoran.menu.ubah');
    Route::delete('/restoran/{restoran}/menu/{menu}', [AdminRestoranController::class, 'hapusMenu'])->name('restoran.menu.hapus');

    // Pengajuan rumah makan dari formulir publik
    Route::get('/pengajuan-resto', [AdminPengajuanController::class, 'index'])->name('pengajuan.index');
    Route::get('/pengajuan-resto/{pengajuan}', [AdminPengajuanController::class, 'show'])->name('pengajuan.show');
    Route::post('/pengajuan-resto/{pengajuan}/setujui', [AdminPengajuanController::class, 'setujui'])->name('pengajuan.setujui');
    Route::post('/pengajuan-resto/{pengajuan}/tolak', [AdminPengajuanController::class, 'tolak'])->name('pengajuan.tolak');

    Route::get('/wilayah', [AdminController::class, 'wilayah'])->name('wilayah');
    Route::post('/wilayah/tempat', [AdminController::class, 'simpanTempat'])->name('tempat.simpan');
    Route::post('/wilayah/area', [AdminController::class, 'simpanWilayah'])->name('wilayah.simpan');
    Route::delete('/wilayah/area', [AdminController::class, 'kembalikanWilayah'])->name('wilayah.kembalikan');
    Route::delete('/wilayah/tempat/{tempat}', [AdminController::class, 'hapusTempat'])->name('tempat.hapus');
    Route::get('/laporan', [AdminLaporanController::class, 'index'])->name('laporan');
    Route::get('/laporan/unduh/{jenis}', [AdminLaporanController::class, 'unduh'])->whereIn('jenis', ['pesanan', 'driver', 'konsumen', 'keuangan'])->name('laporan.unduh');
});

// ---------- Bantuan & keluhan (konsumen dan driver) ----------
Route::middleware(['auth', 'role:konsumen,driver'])->group(function () {
    Route::get('/bantuan', [KeluhanController::class, 'index'])->name('bantuan');
    Route::post('/bantuan', [KeluhanController::class, 'store'])->name('bantuan.kirim');
});

// ---------- Role: KONSUMEN ----------
Route::middleware(['auth', 'role:konsumen'])->prefix('konsumen')->name('konsumen.')->group(function () {
    Route::get('/', [KonsumenController::class, 'dashboard'])->name('dashboard');

    // Buat pesanan: ride (jemput penumpang), food (pesan makanan), send (antar barang)
    Route::get('/pesan/{layanan}', [PesanController::class, 'form'])->whereIn('layanan', ['ride', 'food', 'send'])->name('pesan');
    Route::get('/driver-sekitar', [PesanController::class, 'driverSekitar'])->name('driver.sekitar');
    Route::post('/pesan/{layanan}', [PesanController::class, 'simpan'])->whereIn('layanan', ['ride', 'food', 'send'])->name('pesan.simpan');

    // Lacak, batalkan, dan nilai pesanan
    Route::get('/order/{order}', [KonsumenOrderController::class, 'show'])->name('order.show');
    Route::get('/order/{order}/status', [KonsumenOrderController::class, 'status'])->name('order.status');
    Route::post('/order/{order}/bayar-qris', [KonsumenOrderController::class, 'bayarQris'])->middleware('throttle:10,1')->name('order.bayar-qris');
    Route::post('/order/{order}/batal', [KonsumenOrderController::class, 'batal'])->name('order.batal');
    Route::post('/order/{order}/nilai', [KonsumenOrderController::class, 'nilai'])->name('order.nilai');
    Route::post('/order/{order}/tip', [KonsumenOrderController::class, 'tip'])->middleware('throttle:10,1')->name('order.tip');
    Route::put('/order/{order}/nilai', [KonsumenOrderController::class, 'ubahNilai'])->name('order.nilai.ubah');
    Route::delete('/order/{order}/nilai', [KonsumenOrderController::class, 'hapusNilai'])->name('order.nilai.hapus');

    // Chat dengan driver
    Route::get('/order/{order}/chat', [KonsumenChatController::class, 'index'])->name('chat');
    Route::get('/order/{order}/chat/ambil', [KonsumenChatController::class, 'ambil'])->name('chat.ambil');
    Route::post('/order/{order}/chat', [KonsumenChatController::class, 'kirim'])->name('chat.kirim');

    Route::get('/pesanan', [KonsumenController::class, 'pesanan'])->name('pesanan');
    Route::get('/profil', [KonsumenController::class, 'profil'])->name('profil');
    Route::put('/profil', [KonsumenController::class, 'simpanProfil'])->name('profil.simpan');
});
