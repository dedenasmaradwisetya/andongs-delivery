@extends('layouts.tamu')

@php($usaha = config('hayu.usaha'))

@section('judul', 'Gabung Jadi Mitra')

@section('isi')
    <div class="kartu">
        <a href="{{ route('beranda') }}" class="tautan-kembali">← Halaman utama</a>
        <h2>Gabung jadi mitra driver 🛵</h2>
        <p class="pudar">Punya motor dan waktu luang? Tambah penghasilan dengan mengantar warga Subang,
            di jam yang kamu pilih sendiri.</p>

        <div class="kartu-judul">✅ Syarat</div>
        <ul class="daftar-usaha">
            <li>Warga yang tinggal di Kabupaten Subang.</li>
            <li>Memiliki <b>KTP</b>, <b>SIM C</b>, dan <b>STNK</b> yang masih berlaku.</li>
            <li>Motor dalam kondisi layak jalan.</li>
            <li>HP dengan internet dan GPS (lokasi) aktif.</li>
            <li>Nomor HP yang terhubung ke ShopeePay untuk saldo dan pencairan pendapatan.</li>
        </ul>

        <div class="kartu-judul">💰 Yang kamu dapat</div>
        <ul class="daftar-usaha">
            <li><b>80%</b> dari setiap ongkos perjalanan menjadi bagianmu.</li>
            <li>Order dibagikan otomatis ke driver terdekat, maksimal <b>{{ config('hayu.radius_jemput_km') }} km</b> dari titik jemput.</li>
            <li>Bebas atur jam kerja: tinggal nyalakan <b>On Bid</b> kapan saja.</li>
            <li>Pendapatan harian dan mingguan tercatat rapi di aplikasi.</li>
        </ul>

        <div class="kartu-judul">📝 Cara daftar</div>
        <ol class="daftar-usaha">
            <li>Isi formulir daftar mitra driver dan unggah foto KTP, SIM, serta STNK.</li>
            <li>Admin memeriksa dokumenmu.</li>
            <li>Setelah disetujui, hubungkan ShopeePay lalu mulai On Bid.</li>
        </ol>

        <a href="{{ route('daftar.driver') }}" class="tombol tombol-driver penuh">Daftar Jadi Mitra Driver</a>
        <p class="pudar teks-tengah mb-0" style="margin-top:10px">Masih ragu? Tanya dulu lewat WhatsApp
            <a href="https://wa.me/{{ $usaha['whatsapp_link'] }}?text={{ rawurlencode('Sampurasun, saya ingin tanya cara jadi mitra driver Andong’s Delivery.') }}" target="_blank" rel="noopener">{{ $usaha['whatsapp'] }}</a>.</p>
    </div>

    <div class="kartu">
        <h2>Punya rumah makan, warung, atau toko? 🏪</h2>
        <p class="pudar">Daftarkan rumah makan, warung kelontong, apotek, atau tokomu supaya tampil di Beli Dong. Gratis, dan kamu dapat akun sendiri untuk mengatur barang dan harga:
            driver kami yang datang memesan, membayar, lalu mengantarkannya ke pembeli.</p>
        <a href="{{ route('info.daftar-resto') }}" class="tombol penuh">Daftarkan Usaha</a>
    </div>

    @include('info._tautan')
@endsection
