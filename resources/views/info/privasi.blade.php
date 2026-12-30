@extends('layouts.tamu')

@php($usaha = config('hayu.usaha'))

@section('judul', 'Kebijakan Privasi')

@section('isi')
    <div class="kartu teks-panjang">
        <a href="{{ route('beranda') }}" class="tautan-kembali">← Halaman utama</a>
        <h2>Kebijakan Privasi</h2>
        <p class="pudar">Kami hanya mengumpulkan data yang diperlukan agar pesanan bisa berjalan.</p>

        <div class="kartu-judul">Data yang kami simpan</div>
        <ul class="daftar-usaha">
            <li>Nama, email, nomor HP, dan foto profil.</li>
            <li>Alamat dan titik jemput serta tujuan setiap pesanan.</li>
            <li>Posisi driver selama aplikasi driver dibuka, untuk membagikan order dan ditampilkan kepada pelanggan.</li>
            <li>Untuk mitra driver: foto KTP, SIM, STNK, data motor, dan nomor ShopeePay.</li>
            <li>Isi chat dan laporan keluhan.</li>
            <li>Untuk pemilik usaha yang mendaftar: nama usaha, nama pemilik, email, nomor WhatsApp, alamat, lokasi, jam buka, nomor izin (apotek), dan contoh menu atau produk.</li>
        </ul>

        <div class="kartu-judul">Siapa yang bisa melihat</div>
        <ul class="daftar-usaha">
            <li>Nama dan foto hanya terlihat oleh pelanggan dan driver dalam pesanan yang sama.</li>
            <li>Nomor HP pelanggan dan driver tidak ditampilkan satu sama lain. Komunikasi lewat chat di aplikasi,
                dan nomor HP yang diketik di chat otomatis disamarkan.</li>
            <li>Dokumen driver hanya bisa dibuka oleh driver itu sendiri dan admin.</li>
            <li>Saldo dan riwayat transaksi mitra driver (potongan, pendapatan, isi saldo, penarikan) dapat dilihat admin Andong’s Delivery
                untuk keperluan pencairan, penanganan keluhan, dan laporan keuangan. Nomor rekening penarikan ditampilkan tersamar.</li>
            <li>Data tidak dijual atau dibagikan kepada pihak lain.</li>
        </ul>

        <div class="kartu-judul">Keamanan</div>
        <p>Password disimpan dalam bentuk terenkripsi (hash), sehingga admin pun tidak bisa membacanya.</p>

        <div class="kartu-judul">Hak kamu</div>
        <p class="mb-0">Kamu bisa mengubah data diri kapan saja di halaman profil. Untuk menghapus akun, hubungi kami lewat
            WhatsApp {{ $usaha['whatsapp'] }} atau email {{ $usaha['email'] }}.</p>
    </div>

    @include('info._tautan')
@endsection
