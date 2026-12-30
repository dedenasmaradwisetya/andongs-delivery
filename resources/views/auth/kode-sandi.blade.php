@extends('layouts.tamu')

@section('judul', 'Masukkan Kode Verifikasi')

@section('isi')
    <div class="kartu">
        <a href="{{ route('password.request') }}" class="tautan-kembali">← Kembali</a>
        <h2>📱 Masukkan kode verifikasi</h2>
        <p class="pudar">Kode 6 angka untuk nomor <b>{{ $hp }}</b>, berlaku 5 menit.</p>

        @if (session('kode_demo'))
            <div class="pesan info-demo">
                <b>Mode demo:</b> belum ada pengirim SMS, jadi kodenya ditampilkan di sini:
                <b style="font-size:1.3em;letter-spacing:3px">{{ session('kode_demo') }}</b>
            </div>
        @endif

        <form method="POST" action="{{ route('password.hp.simpan') }}">
            @csrf
            <input type="hidden" name="hp" value="{{ old('hp', $hp) }}">

            <div class="kolom">
                <label for="kode">Kode verifikasi</label>
                <input type="text" id="kode" name="kode" inputmode="numeric" maxlength="6" autocomplete="one-time-code"
                       class="@error('kode') salah @enderror" required autofocus>
                @error('kode') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="kolom">
                <label for="password">Kata sandi baru</label>
                <div class="kolom-sandi">
                    <input type="password" id="password" name="password" required autocomplete="new-password">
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
