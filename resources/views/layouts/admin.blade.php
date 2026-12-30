<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Admin') · Andong’s Delivery Admin</title>
    @include('partials.tema-head', ['tampilan' => true])
    <link rel="stylesheet" href="{{ asset('css/hayu.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('css/andong-ui.css') }}?v={{ filemtime(public_path('css/andong-ui.css')) }}">
    @stack('head')
</head>
<body class="latar-app">
    @php
        // Angka kecil di menu: yang perlu segera ditindaklanjuti admin
        $badgeVerifikasi = \App\Models\Driver::where('status_verifikasi', 'menunggu')->count()
            + (\Illuminate\Support\Facades\Schema::hasColumn('drivers', 'dokumen_diperbarui_at')
                ? \App\Models\Driver::where('status_verifikasi', 'disetujui')->whereNotNull('dokumen_diperbarui_at')->count() : 0);
        $badgePengajuan = \Illuminate\Support\Facades\Schema::hasTable('pengajuan_restoran') ? \App\Models\PengajuanRestoran::where('status', 'baru')->count() : 0;
        $badgeKeluhan = \Illuminate\Support\Facades\Schema::hasTable('keluhan') ? \App\Models\Keluhan::where('status', 'baru')->count() : 0;
        $menuAdmin = [
            ['admin.dashboard', '🏠', 'Beranda', 0, 'admin.dashboard'],
            ['admin.verifikasi.index', '🪪', 'Verifikasi Driver', $badgeVerifikasi, 'admin.verifikasi*'],
            ['admin.driver.index', '🛵', 'Data Driver', 0, 'admin.driver.*'],
            ['admin.konsumen.index', '🙋', 'Data Konsumen', 0, 'admin.konsumen.*'],
            ['admin.pesanan.index', '🧾', 'Pesanan', 0, 'admin.pesanan.*'],
            ['admin.keuangan', '💰', 'Keuangan', 0, 'admin.keuangan*'],
            ['admin.keluhan.index', '📣', 'Keluhan', $badgeKeluhan, 'admin.keluhan.*'],
            ['admin.tarif', '🎟️', 'Tarif & Promo', 0, 'admin.tarif*'],
            ['admin.restoran.index', '🏪', 'Mitra Usaha', 0, 'admin.restoran.*'],
            ['admin.pengajuan.index', '📝', 'Pengajuan Mitra', $badgePengajuan, 'admin.pengajuan.*'],
            ['admin.wilayah', '🗺️', 'Wilayah Layanan', 0, 'admin.wilayah'],
            ['admin.laporan', '📊', 'Laporan', 0, 'admin.laporan*'],
        ];
    @endphp

    <div class="panel-admin">
        {{-- Menu samping (di HP jadi baris menu yang bisa digeser) --}}
        <aside class="samping-admin">
            <a href="{{ route('admin.dashboard') }}" class="merek-admin">
                @include('partials.ikon-nanas', ['id' => 'admin'])
                <span><b>Andong’s Delivery</b><small>Panel Admin</small></span>
            </a>
            <nav class="menu-admin" aria-label="Menu admin">
                @foreach ($menuAdmin as [$rute, $ikon, $label, $badge, $pola])
                    <a href="{{ route($rute) }}" class="{{ request()->routeIs($pola) ? 'aktif' : '' }}">
                        <span class="ikon">{{ $ikon }}</span><span class="label">{{ $label }}</span>
                        @if ($badge) <span class="badge-admin">{{ $badge }}</span> @endif
                    </a>
                @endforeach
            </nav>
        </aside>

        <div class="utama-admin">
            <header class="atas-admin">
                <div>
                    <small class="pudar">{{ \App\Support\Sapaan::waktu() }}, {{ \App\Support\Sapaan::namaDepan(auth()->user()->name) }}</small>
                    <h1>@hasSection('judul-atas') @yield('judul-atas') @else @yield('judul', 'Admin') @endif</h1>
                </div>
                <div class="kanan">
                    @include('partials.tombol-tampilan')
                    @include('partials.tombol-tema')
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="tombol abu kecil">Keluar</button>
                    </form>
                </div>
            </header>

            <main class="isi-admin">
                @include('partials.pesan')
                @if ($errors->any())
                    <div class="pesan gagal">⚠️ {{ $errors->first() }}</div>
                @endif
                @yield('isi')
            </main>
        </div>
    </div>

    <script src="{{ asset('js/tema.js') }}"></script>
    <script src="{{ asset('js/tampilan.js') }}"></script>
    @stack('script')
</body>
</html>
