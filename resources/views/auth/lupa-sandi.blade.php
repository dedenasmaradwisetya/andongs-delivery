@extends('layouts.tamu')

@section('judul', 'Lupa Kata Sandi')

@section('isi')
    <div class="kartu">
        <a href="{{ route('login') }}" class="tautan-kembali">← Kembali ke halaman masuk</a>
        <h2>🔑 Lupa kata sandi?</h2>
        <p class="pudar">Tenang, teu kunanaon. Masukkan email akunmu, nanti kami kirim tautan untuk membuat kata sandi baru.</p>

        @if (session('tautan_demo'))
            <div class="pesan info-demo">
                <b>Mode demo:</b> belum ada server email, jadi tautannya ditampilkan di sini.<br>
                <a href="{{ session('tautan_demo') }}">Buat kata sandi baru →</a>
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="kolom">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                       class="@error('email') salah @enderror" required autofocus>
                @error('email') <div class="error">{{ $message }}</div> @enderror
            </div>
            <button type="submit" class="tombol penuh">Kirim tautan reset</button>
        </form>

        <div style="text-align:center;margin:16px 0 4px"><span class="pudar">— atau lewat nomor HP —</span></div>
        <form method="POST" action="{{ route('password.hp.kirim') }}">
            @csrf
            <div class="kolom">
                <label for="no_hp">Nomor HP</label>
                <input type="tel" id="no_hp" name="no_hp" value="{{ old('no_hp') }}" inputmode="tel" placeholder="08xxxxxxxxxx"
                       class="@error('no_hp') salah @enderror">
                @error('no_hp') <div class="error">{{ $message }}</div> @enderror
            </div>
            <button type="submit" class="tombol penuh">Kirim kode verifikasi</button>
        </form>

        <p class="pudar teks-tengah mb-0" style="margin-top:12px">Email sudah tidak aktif? Hubungi admin lewat WhatsApp
            <a href="https://wa.me/{{ config('hayu.usaha.whatsapp_link') }}?text={{ rawurlencode('Sampurasun, saya lupa kata sandi akun Andong’s Delivery.') }}" target="_blank" rel="noopener">{{ config('hayu.usaha.whatsapp') }}</a>.</p>
    </div>
@endsection
