<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Driver') · Andong’s Delivery Mitra</title>
    @include('partials.tema-head')
    <link rel="stylesheet" href="{{ asset('css/hayu.css') }}">
    <link rel="stylesheet" href="{{ asset('css/andong-ui.css') }}?v={{ filemtime(public_path('css/andong-ui.css')) }}">
    @stack('head')
</head>
<body class="latar-app">
    @php($user = auth()->user())
    @php($profilDriver = $user->driver)

    <div class="aplikasi">
        {{-- Bagian atas hijau --}}
        <header class="atas">
            @hasSection('kembali')
                <a href="@yield('kembali')" class="kembali">← Kembali</a>
            @endif
            <div class="baris">
                <div>
                    <div class="sapaan">@include('partials.ikon-nanas', ['id' => 'atas']) {{ \App\Support\Sapaan::waktu() }}</div>
                    <div class="nama">@yield('judul-atas', $user->name)</div>
                    <div class="motor">{{ $profilDriver->merk_motor }} · {{ $profilDriver->plat_nomor }}</div>
                </div>
                <div class="kanan">
                    @yield('aksi-atas')
                    <span class="lencana {{ $profilDriver->isOnline() ? '' : 'abu' }}">
                        <span class="titik {{ $profilDriver->isOnline() ? 'on' : '' }}"></span>{{ $profilDriver->isOnline() ? 'On Bid' : 'Off Bid' }}
                    </span>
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
            <a href="{{ route('driver.dashboard') }}" class="{{ request()->routeIs('driver.dashboard', 'driver.order.*') ? 'aktif' : '' }}">
                <span class="ikon">🏠</span>Beranda
            </a>
            <a href="{{ route('driver.riwayat') }}" class="{{ request()->routeIs('driver.riwayat') ? 'aktif' : '' }}">
                <span class="ikon">💰</span>Pendapatan
            </a>
            <a href="{{ route('driver.dompet') }}" class="{{ request()->routeIs('driver.dompet') ? 'aktif' : '' }}">
                <span class="ikon">👛</span>Dompet
            </a>
            <a href="{{ route('driver.profil') }}" class="{{ request()->routeIs('driver.profil*') ? 'aktif' : '' }}">
                <span class="ikon">👤</span>Profil
            </a>
        </nav>
    </div>

    @stack('script')
    <script src="{{ asset('js/tema.js') }}"></script>
    @if ($profilDriver->isOnline())
        {{-- Kirim posisi GPS berkala selama On Bid --}}
        <script src="{{ asset('js/posisi-driver.js') }}?v={{ filemtime(public_path('js/posisi-driver.js')) }}" data-url="{{ route('driver.posisi') }}" data-jeda="{{ session('jedaGps') ? '1' : '' }}"></script>
    @endif
</body>
</html>
