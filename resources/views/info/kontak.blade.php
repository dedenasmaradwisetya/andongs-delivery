@extends('layouts.tamu')

@php($usaha = config('hayu.usaha'))

@section('judul', 'Kontak')

@section('isi')
    <div class="kartu">
        <a href="{{ route('beranda') }}" class="tautan-kembali">← Halaman utama</a>
        <h2>Hubungi Andong’s Delivery</h2>
        <p class="pudar">Punya pertanyaan, ingin bekerja sama, atau mau mendaftarkan warung makan? Mangga hubungi kami.</p>

        <a class="baris-kontak" href="https://wa.me/{{ $usaha['whatsapp_link'] }}?text={{ rawurlencode('Sampurasun, saya ingin bertanya tentang Andong’s Delivery.') }}" target="_blank" rel="noopener">
            <span class="bulat-ikon">💬</span>
            <span><b>WhatsApp</b><br><small class="pudar">{{ $usaha['whatsapp'] }}</small></span>
        </a>
        <a class="baris-kontak" href="mailto:{{ $usaha['email'] }}?subject={{ rawurlencode('Pertanyaan tentang Andong’s Delivery') }}">
            <span class="bulat-ikon">✉️</span>
            <span><b>Email</b><br><small class="pudar">{{ $usaha['email'] }}</small></span>
        </a>
        <div class="baris-kontak">
            <span class="bulat-ikon">📍</span>
            <span><b>Wilayah layanan</b><br><small class="pudar">{{ $usaha['wilayah'] }}</small></span>
        </div>
        <div class="baris-kontak">
            <span class="bulat-ikon">🏠</span>
            <span><b>Alamat</b><br><small class="pudar">{{ $usaha['alamat'] ?: 'Belum ada kantor. Layanan dikelola secara daring.' }}</small></span>
        </div>
    </div>

    <div class="kartu">
        <div class="kartu-judul" style="margin-top:0">📣 Ada masalah dengan pesanan?</div>
        <p class="pudar mb-0">Masuk ke aplikasi, lalu buka menu <b>Bantuan</b> di halaman profil. Laporanmu tercatat
            dan bisa dipantau sampai ditanggapi admin.</p>
    </div>

    @include('info._tautan')
@endsection
