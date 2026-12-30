@extends('layouts.tamu')

@php($tarif = \App\Models\Pengaturan::tarif())

@section('judul', 'Syarat & Ketentuan')

@section('isi')
    <div class="kartu teks-panjang">
        <a href="{{ route('beranda') }}" class="tautan-kembali">← Halaman utama</a>
        <h2>Syarat & Ketentuan</h2>
        <p class="pudar">Dengan mendaftar dan memakai Andong’s Delivery, kamu menyetujui ketentuan berikut.</p>

        <div class="kartu-judul">1. Wilayah layanan</div>
        <p>Titik jemput dan tujuan harus berada di Kabupaten Subang. Pesanan di luar wilayah tidak bisa dibuat.</p>

        <div class="kartu-judul">2. Tarif</div>
        <p>Ongkos dihitung dari jarak tempuh: Rp{{ number_format($tarif['dasar'], 0, ',', '.') }} untuk
            {{ rtrim(rtrim(number_format($tarif['kmDasar'], 1, ',', '.'), '0'), ',') }} km pertama, lalu Rp{{ number_format($tarif['perKm'], 0, ',', '.') }} per km berikutnya,
            dibulatkan ke atas ke kelipatan Rp500. Ongkos ditampilkan sebelum memesan. Untuk Beli Dong, harga makanan atau belanjaan dibayar terpisah dari ongkos.
            Apotek mitra hanya melayani obat bebas dan bebas terbatas; obat resep dan obat keras tidak dilayani.</p>

        <div class="kartu-judul">3. Pembayaran</div>
        <p>Pembayaran bisa tunai kepada driver, lewat ShopeePay, atau scan QRIS. Pembayaran ShopeePay dan QRIS saat ini masih tahap uji coba (simulasi).
            Pesanan QRIS baru dicarikan driver setelah pembayaran berhasil.
            Voucher hanya berlaku sesuai syarat yang tertulis pada voucher tersebut.</p>

        <div class="kartu-judul">4. Pembatalan</div>
        <p>Pelanggan dapat membatalkan pesanan selama belum diambil driver. Driver yang membatalkan wajib menyebutkan alasan,
            dan pesanan dicarikan driver lain.</p>

        <div class="kartu-judul">5. Kewajiban pelanggan</div>
        <p>Mengisi titik jemput dan tujuan dengan benar, bisa dihubungi lewat chat di aplikasi, dan bersikap sopan kepada driver.</p>

        <div class="kartu-judul">6. Kewajiban mitra driver</div>
        <p>Memiliki dokumen yang sah dan masih berlaku, menjaga keselamatan berkendara, serta mengantar sesuai pesanan.
            Bagian aplikasi sebesar 20% dari ongkos; untuk pesanan tunai, bagian ini dipotong dari saldo ShopeePay driver.
            Driver dilarang meminta nomor HP pelanggan atau menawarkan pesanan di luar aplikasi.</p>

        <div class="kartu-judul">7. Akun</div>
        <p>Admin dapat menonaktifkan akun yang memberikan data palsu, menyalahgunakan layanan, atau berulang kali dilaporkan.</p>

        <div class="kartu-judul">8. Keluhan</div>
        <p>Keluhan disampaikan lewat menu Bantuan di aplikasi dan akan ditanggapi admin.</p>

        <div class="kartu-judul">9. Perubahan</div>
        <p class="mb-0">Andong’s Delivery masih dalam tahap persiapan. Ketentuan ini dapat diperbarui, dan perubahan akan diumumkan di aplikasi.</p>
    </div>

    @include('info._tautan')
@endsection
