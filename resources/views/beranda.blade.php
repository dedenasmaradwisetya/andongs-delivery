@extends('layouts.tamu')

@section('judul', 'Wilujeng Sumping')

@section('isi')
    <div class="kartu">
        <img src="{{ asset('img/logo-andong.png') }}" alt="Logo Andong’s Delivery" class="ilustrasi-sisingaan logo-beranda">
        <p class="keterangan-gambar">Andong’s Delivery, jasa antar urang Subang sejak 2019</p>

        <div class="pita-nanas mt"></div>
        <h2>Wilujeng sumping! 👋</h2>
        <p class="pudar">Selamat datang di Andong’s Delivery. <b>Badé ka mana dinten ieu?</b> (Mau ke mana hari ini?)
            Tiga layanan untuk kebutuhan sehari-hari warga Kabupaten Subang.</p>

        <div class="layanan-grid">
            @foreach (\App\Models\Order::LAYANAN as $layanan)
                <div class="item">
                    <div class="ikon">{{ $layanan['ikon'] }}</div>
                    <div class="judul">{{ $layanan['nama'] }}</div>
                    <div class="ket">{{ $layanan['keterangan'] }}</div>
                </div>
            @endforeach
        </div>

        @auth
            <a href="{{ auth()->user()->halamanUtama() }}" class="tombol penuh">Mangga, lanjut ke aplikasi</a>
        @else
            <div class="dua-kolom">
                <a href="{{ route('login', ['peran' => 'konsumen']) }}" class="tombol">🙋 Masuk Pelanggan</a>
                <a href="{{ route('login', ['peran' => 'driver']) }}" class="tombol tombol-driver">🛵 Masuk Driver</a>
            </div>
            <a href="{{ route('login', ['peran' => 'resto']) }}" class="tombol garis penuh mt">🏪 Masuk Mitra Usaha</a>
            <a href="{{ route('daftar.konsumen') }}" class="tombol garis penuh mt">Daftar Pelanggan</a>
            <a href="{{ route('daftar.driver') }}" class="tombol garis penuh mt">Daftar Jadi Mitra Driver</a>
            <a href="{{ route('info.daftar-resto') }}" class="tombol garis penuh mt">Daftarkan Usaha / Toko</a>
        @endauth
    </div>

    @include('info._tautan')
@endsection
