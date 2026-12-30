@extends('layouts.tamu')

@section('judul', 'Daftar Pelanggan')

@section('isi')
    <div class="kartu">
        <h2>Daftar Pelanggan</h2>
        <p class="pudar">Hayu gabung! Pesan ojek, makanan, dan kirim barang di sakuliah (seluruh) Kabupaten Subang.</p>

        <form method="POST" action="{{ route('daftar.konsumen') }}">
            @csrf

            <div class="kolom">
                <label for="name">Nama lengkap</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}"
                       class="@error('name') salah @enderror" required autofocus>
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

            <button type="submit" class="tombol penuh">Daftar Ayeuna (Sekarang)</button>
        </form>

        <p class="teks-tengah mt mb-0">
            Sudah punya akun? <a href="{{ route('login') }}">Masuk</a>
        </p>
    </div>
@endsection
