@extends('layouts.tamu')

@section('judul', 'Masuk')

@section('isi')
    {{-- Pilih jenis akun --}}
    <nav class="tab-peran" style="grid-template-columns: 1fr 1fr" aria-label="Pilih jenis akun">
        @foreach ($daftarPeran as $kode => $p)
            <a href="{{ route('login', ['peran' => $kode]) }}" class="peran-{{ $kode }} {{ $peran === $kode ? 'aktif' : '' }}"
               @if ($peran === $kode) aria-current="page" @endif>{{ $p['ikon'] }} {{ $p['label'] }}</a>
        @endforeach
    </nav>

    <div class="kartu kartu-login login-{{ $peran }}">
        @if ($peran === 'driver')
            <h2>🛵 Masuk Mitra Driver</h2>
            <p class="pudar">Mangga lebet, Akang/Teteh driver. Siap narik di Kabupaten Subang?</p>
        @elseif ($peran === 'resto')
            <h2>🏪 Masuk Mitra Usaha</h2>
            <p class="pudar">Untuk rumah makan, warung, apotek, dan toko: kelola barang, harga, dan jam buka.</p>
        @elseif ($peran === 'admin')
            <h2>🛠️ Masuk Admin</h2>
            <p class="pudar">Khusus pengelola Andong’s Delivery: verifikasi driver & pantau order.</p>
        @else
            <h2>🙋 Masuk Pelanggan</h2>
            <p class="pudar">Mangga lebet! Pesan ojek, makanan, atau kirim barang di Subang.</p>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <input type="hidden" name="peran" value="{{ $peran }}">

            <div class="kolom">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                       class="@error('email') salah @enderror" required autofocus>
                @error('email') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="kolom">
                <label for="password">Password</label>
                <div class="kolom-sandi">
                    <input type="password" id="password" name="password" required>
                    @include('partials.tombol-mata')
                </div>
                @error('password') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="baris-antara centang-lupa">
                <label class="centang">
                    <input type="checkbox" name="ingat" value="1"> Ingat saya
                </label>
                <a href="{{ route('password.request') }}" class="tautan-lupa">Lupa kata sandi?</a>
            </div>

            <button type="submit" class="tombol penuh">Masuk sebagai {{ $daftarPeran[$peran]['label'] }}</button>
        </form>

        @if ($peran !== 'admin')
            <p class="teks-tengah mt mb-0">
                Teu acan gaduh akun? (Belum punya akun?)
                @if ($peran === 'driver')
                    <a href="{{ route('daftar.driver') }}">Daftar jadi mitra driver</a>
                @elseif ($peran === 'resto')
                    <a href="{{ route('info.daftar-resto') }}">Daftarkan usahamu</a>
                @else
                    <a href="{{ route('daftar.konsumen') }}">Daftar sebagai pelanggan</a>
                @endif
            </p>
        @endif
    </div>

    @if (config('hayu.mode_demo') && ($peran !== 'resto' || \App\Models\User::where('email', 'resto@andong.test')->exists()))
        <div class="kartu akun-demo">
            <strong>Akun demo</strong> (password: <code>password</code>)<br>
            @if ($peran === 'driver')
                Driver: <code>driver2@andong.test</code>
            @elseif ($peran === 'resto')
                Mitra usaha: <code>resto@andong.test</code>
            @elseif ($peran === 'admin')
                Admin: <code>admin@andong.test</code>
            @else
                Pelanggan: <code>konsumen@andong.test</code>
            @endif
        </div>
    @endif
@endsection
