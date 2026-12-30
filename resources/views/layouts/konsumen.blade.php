<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Beranda') · Andong’s Delivery</title>
    @include('partials.tema-head', ['tampilan' => true])
    <link rel="stylesheet" href="{{ asset('css/hayu.css') }}">
    <link rel="stylesheet" href="{{ asset('css/konsumen.css') }}">
    <link rel="stylesheet" href="{{ asset('css/andong-ui.css') }}?v={{ filemtime(public_path('css/andong-ui.css')) }}">
    @stack('head')
</head>
<body class="latar-app">
    @php($user = auth()->user())
    @php($jumlahBerjalan = $user->orderSebagaiKonsumen()->whereIn('status', ['mencari', 'diterima', 'menuju_jemput', 'dalam_perjalanan'])->count())

    <div class="aplikasi konsumen">
        {{-- Bagian atas hijau --}}
        <header class="atas">
            @hasSection('kembali')
                <a href="@yield('kembali')" class="kembali">← Kembali</a>
            @endif
            <div class="baris">
                <div>
                    <div class="sapaan">@include('partials.ikon-nanas', ['id' => 'atas']) @yield('sapaan', 'Andong’s Delivery')</div>
                    <div class="nama">
                        @hasSection('judul-atas')
                            @yield('judul-atas')
                        @else
                            {{ \App\Support\Sapaan::waktu() }}, {{ \App\Support\Sapaan::namaDepan($user->name) }}!
                        @endif
                    </div>
                    @hasSection('sub-atas')
                        <div class="motor">@yield('sub-atas')</div>
                    @endif
                </div>
                <div class="kanan">
                    @include('partials.tombol-tampilan')
                    @include('partials.tombol-tema')
                </div>
            </div>
        </header>

        <main class="isi">
            @include('partials.pesan')

            @yield('isi')
        </main>

        {{-- Menu bawah --}}
        <nav class="menu-bawah">
            {{-- Merek di menu samping (hanya tampil di versi desktop) --}}
            <div class="merek-samping">@include('partials.ikon-nanas', ['id' => 'samping']) <span>Andong’s Delivery<small>Aplikasi Pelanggan</small></span></div>
            <a href="{{ route('konsumen.dashboard') }}" class="{{ request()->routeIs('konsumen.dashboard', 'konsumen.pesan') ? 'aktif' : '' }}">
                <span class="ikon">🏠</span>Beranda
            </a>
            <a href="{{ route('konsumen.pesanan') }}" class="{{ request()->routeIs('konsumen.pesanan', 'konsumen.order.*', 'konsumen.chat') ? 'aktif' : '' }}">
                <span class="ikon">🧾</span>Pesanan
                @if ($jumlahBerjalan)
                    <span class="badge-menu">{{ $jumlahBerjalan }}</span>
                @endif
            </a>
            <a href="{{ route('konsumen.profil') }}" class="{{ request()->routeIs('konsumen.profil') ? 'aktif' : '' }}">
                <span class="ikon">👤</span>Profil
            </a>
        </nav>
    </div>

    @stack('script')
    <script src="{{ asset('js/tema.js') }}"></script>
    <script src="{{ asset('js/tampilan.js') }}"></script>
</body>
</html>
