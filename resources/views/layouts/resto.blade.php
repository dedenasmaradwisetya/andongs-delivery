<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Beranda') · Andong’s Delivery Mitra Usaha</title>
    @include('partials.tema-head', ['tampilan' => true])
    <link rel="stylesheet" href="{{ asset('css/hayu.css') }}">
    <link rel="stylesheet" href="{{ asset('css/konsumen.css') }}">
    <link rel="stylesheet" href="{{ asset('css/andong-ui.css') }}?v={{ filemtime(public_path('css/andong-ui.css')) }}">
    @stack('head')
</head>
<body class="latar-app">
    @php($restoSaya = auth()->user()->restoran)

    <div class="aplikasi konsumen">
        <header class="atas">
            <div class="baris">
                <div>
                    <div class="sapaan">@include('partials.ikon-nanas', ['id' => 'atas']) Mitra Usaha</div>
                    <div class="nama">{{ $restoSaya?->nama }}</div>
                    <div class="motor">@yield('sub-atas', \App\Support\Sapaan::waktu().', '.\App\Support\Sapaan::namaDepan(auth()->user()->name).'!')</div>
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

        <nav class="menu-bawah">
            <div class="merek-samping">@include('partials.ikon-nanas', ['id' => 'samping']) <span>Andong’s Delivery<small>Mitra Usaha</small></span></div>
            @foreach ([['resto.dashboard', '🏠', 'Beranda'], ['resto.menu', '📋', ucfirst($restoSaya?->sebutan('item') ?? 'menu')], ['resto.pesanan', '🧾', 'Pesanan'], ['resto.profil', '👤', 'Profil']] as [$rute, $ikon, $label])
                <a href="{{ route($rute) }}" class="{{ request()->routeIs($rute) ? 'aktif' : '' }}"><span class="ikon">{{ $ikon }}</span>{{ $label }}</a>
            @endforeach
        </nav>
    </div>

    @stack('script')
    <script src="{{ asset('js/tema.js') }}"></script>
    <script src="{{ asset('js/tampilan.js') }}"></script>
</body>
</html>
