@extends('layouts.tamu')

@section('judul', 'Buat Kata Sandi Baru')

@section('isi')
    <div class="kartu">
        <h2>🔐 Buat kata sandi baru</h2>
        <p class="pudar">Minimal 8 karakter. Gunakan yang mudah kamu ingat tapi sulit ditebak orang lain.</p>

        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="kolom">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email', $email) }}"
                       class="@error('email') salah @enderror" required>
                @error('email') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="kolom">
                <label for="password">Kata sandi baru</label>
                <div class="kolom-sandi">
                    <input type="password" id="password" name="password" required autocomplete="new-password" autofocus>
                    @include('partials.tombol-mata')
                </div>
                @error('password') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="kolom">
                <label for="password_confirmation">Ulangi kata sandi baru</label>
                <div class="kolom-sandi">
                    <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
                    @include('partials.tombol-mata')
                </div>
            </div>

            <button type="submit" class="tombol penuh">Simpan kata sandi baru</button>
        </form>
    </div>
@endsection
