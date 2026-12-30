@extends('layouts.tamu')

@php($usaha = config('hayu.usaha'))

@section('judul', 'Tentang Kami')

@section('isi')
    <div class="kartu">
        <a href="{{ route('beranda') }}" class="tautan-kembali">← Halaman utama</a>
        <h2>Tentang Andong’s Delivery</h2>
        <p class="pil-status">🌱 Rintisan usaha · sedang disiapkan</p>
        <p>{{ $usaha['nama'] }} adalah ojek online lokal yang disiapkan khusus untuk warga Kabupaten Subang:
            antar-jemput penumpang, pesan makanan, dan kirim barang dalam satu aplikasi.</p>
        <p class="pudar">Idenya lahir dari pengalaman penggagasnya sebagai mitra driver ojek online di Subang.
            Banyak warga, terutama di luar pusat kota dan para orang tua, masih memesan ojek lewat pangkalan
            atau telepon, sementara aplikasi nasional berpusat di kota besar. Terinspirasi dari ojek online
            lokal yang sudah tumbuh di Subang, Andong’s Delivery ingin menghadirkan layanan yang terasa dekat:
            berbahasa Sunda, tarifnya jelas, dan wilayahnya khusus Kabupaten Subang.</p>
    </div>

    <div class="kartu">
        <div class="kartu-judul" style="margin-top:0">🎯 Visi</div>
        <p>{{ $usaha['visi'] }}</p>
        <div class="kartu-judul">🧭 Misi</div>
        <ol class="daftar-usaha">
            @foreach ($usaha['misi'] as $misi)
                <li>{{ $misi }}</li>
            @endforeach
        </ol>
    </div>

    <div class="kartu">
        <div class="kartu-judul" style="margin-top:0">🛵 Layanan</div>
        <div class="layanan-grid">
            @foreach (\App\Models\Order::LAYANAN as $layanan)
                <div class="item">
                    <div class="ikon">{{ $layanan['ikon'] }}</div>
                    <div class="judul">{{ $layanan['nama'] }}</div>
                    <div class="ket">{{ $layanan['keterangan'] }}</div>
                </div>
            @endforeach
        </div>
        <p class="pudar mb-0">Wilayah layanan: <b>{{ $usaha['wilayah'] }}</b>.</p>
    </div>

    <div class="dua-kolom">
        <a href="{{ route('info.kontak') }}" class="tombol">📞 Hubungi kami</a>
        <a href="{{ route('info.mitra') }}" class="tombol tombol-driver">🛵 Jadi mitra</a>
    </div>

    @include('info._tautan')
@endsection
