@extends('layouts.tamu')

@section('judul', 'Daftar Driver')

@section('isi')
    <div class="kartu">
        <h2>Daftar Mitra Driver</h2>
        <p class="pudar">Hayu jadi mitra driver urang Subang! Isi data diri dan kendaraanmu.</p>

        <form method="POST" action="{{ route('daftar.driver') }}" enctype="multipart/form-data">
            @csrf

            <div class="kolom">
                <label for="name">Nama lengkap</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}"
                       class="@error('name') salah @enderror" required>
                @error('name') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="kolom">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                       class="@error('email') salah @enderror" required>
                @error('email') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="kolom">
                <label for="no_hp">Nomor HP</label>
                <input type="tel" id="no_hp" name="no_hp" value="{{ old('no_hp') }}" placeholder="08xxxxxxxxxx"
                       class="@error('no_hp') salah @enderror" required>
                @error('no_hp') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="dua-kolom">
                <div class="kolom">
                    <label for="plat_nomor">Plat nomor</label>
                    <input type="text" id="plat_nomor" name="plat_nomor" value="{{ old('plat_nomor') }}" placeholder="T 1234 AB"
                           class="@error('plat_nomor') salah @enderror" required>
                    @error('plat_nomor') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="kolom">
                    <label for="merk_motor">Merk motor</label>
                    <input type="text" id="merk_motor" name="merk_motor" value="{{ old('merk_motor') }}" placeholder="Honda Beat"
                           class="@error('merk_motor') salah @enderror" required>
                    @error('merk_motor') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="kolom">
                <label for="password">Password</label>
                <div class="kolom-sandi">
                    <input type="password" id="password" name="password"
                           class="@error('password') salah @enderror" required>
                    @include('partials.tombol-mata')
                </div>
                @error('password') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="kolom">
                <label for="password_confirmation">Ulangi password</label>
                <div class="kolom-sandi">
                    <input type="password" id="password_confirmation" name="password_confirmation" required>
                    @include('partials.tombol-mata')
                </div>
            </div>

            @include('driver._unggah-dokumen')

            <p class="pudar"><small>Setelah daftar, admin memeriksa dokumenmu dulu. Kamu bisa On Bid setelah disetujui.</small></p>

            <button type="submit" class="tombol penuh">Daftar Ayeuna (Sekarang)</button>
        </form>

        <p class="teks-tengah mt mb-0">
            Sudah punya akun? <a href="{{ route('login') }}">Masuk</a>
        </p>
    </div>
@endsection
