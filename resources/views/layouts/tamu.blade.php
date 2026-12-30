<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Andong’s Delivery') · Andong’s Delivery</title>
    @include('partials.tema-head', ['tampilan' => true])
    <link rel="stylesheet" href="{{ asset('css/hayu.css') }}">
    <link rel="stylesheet" href="{{ asset('css/andong-ui.css') }}?v={{ filemtime(public_path('css/andong-ui.css')) }}">
    @stack('head')
</head>
<body>
    @include('partials.tombol-tema', ['kelas' => 'tema-tamu'])
    @include('partials.tombol-tampilan', ['kelas' => 'tampilan-tamu'])

    {{-- Menu burger: pilih mau masuk ke akun mana --}}
    <button type="button" class="tombol-burger" id="tombol-burger" aria-label="Buka menu" aria-expanded="false" aria-controls="menu-burger">
        <span></span><span></span><span></span>
    </button>
    <div class="latar-menu" id="latar-menu" hidden></div>
    <nav class="menu-burger" id="menu-burger" aria-label="Menu" hidden>
        <div class="kepala-menu">@include('partials.ikon-nanas', ['id' => 'menu']) <b>Andong’s Delivery</b></div>
        @auth
            <a href="{{ auth()->user()->halamanUtama() }}">➡️ Lanjut ke aplikasi</a>
        @else
            <div class="judul-menu">Masuk sebagai</div>
            <a href="{{ route('login', ['peran' => 'konsumen']) }}">🙋 Pelanggan</a>
            <a href="{{ route('login', ['peran' => 'driver']) }}">🛵 Mitra Driver</a>
            <a href="{{ route('login', ['peran' => 'resto']) }}">🏪 Mitra Usaha</a>
            <a href="{{ route('login', ['peran' => 'admin']) }}">🛠️ Admin</a>
            <div class="judul-menu">Belum punya akun?</div>
            <a href="{{ route('daftar.konsumen') }}">📝 Daftar Pelanggan</a>
            <a href="{{ route('daftar.driver') }}">📝 Daftar Mitra Driver</a>
            <a href="{{ route('info.daftar-resto') }}">📝 Daftar Mitra Usaha</a>
        @endauth
        <div class="judul-menu">Lainnya</div>
        <a href="{{ route('beranda') }}">🏠 Halaman utama</a>
        <a href="{{ route('info.tentang') }}">ℹ️ Tentang Kami</a>
        <a href="{{ route('info.mitra') }}">🤝 Gabung Jadi Mitra</a>
        <a href="{{ route('info.kontak') }}">📞 Kontak</a>
        <a href="{{ route('info.syarat') }}">📄 Syarat & Ketentuan</a>
        <a href="{{ route('info.privasi') }}">🔒 Kebijakan Privasi</a>
    </nav>

    <div class="halaman-tamu">
        {{-- Latar bawah: kebun teh berundak dan hamparan sawah (hiasan) --}}
        <div class="latar-bawah" aria-hidden="true"></div>

        {{-- Latar bergerak khas Subang: awan, kebun teh, nanas melayang, motor ojek lewat (hiasan saja) --}}
        <div class="latar-gerak" aria-hidden="true">
            <span class="awan awan-1"></span>
            <span class="awan awan-2"></span>
            <span class="awan awan-3"></span>
            <span class="gunung-tangkuban"></span>
            <span class="bukit-gerak bukit-jauh"></span>
            <span class="bukit-gerak bukit-dekat"></span>
            <span class="jalan"></span>
            <span class="motor-lewat">@include('partials.motor-pengemudi')</span>
            <span class="nanas-melayang n1"><img src="{{ asset('img/logo-andong.png') }}" alt="" class="logo-melayang"></span>
            <span class="nanas-melayang n2"><img src="{{ asset('img/logo-andong.png') }}" alt="" class="logo-melayang"></span>
            <span class="nanas-melayang n3"><img src="{{ asset('img/logo-andong.png') }}" alt="" class="logo-melayang"></span>
            <span class="nanas-melayang n4">🍃</span>
            <span class="nanas-melayang n5">🍃</span>
        </div>

        {{-- Panel pamer: hanya tampil di laptop/layar lebar (gaya halaman login Instagram) --}}
        <aside class="panel-pamer" aria-label="Andong’s Delivery">
            <img class="logo-pamer" src="{{ asset('img/logo-andong.png') }}" alt="Andong’s Delivery">
        </aside>

        <div class="kotak-tamu">
            <div class="logo">
                <div class="nama-app">@include('partials.ikon-nanas', ['id' => 'logo']) Andong’s Delivery</div>
                <div class="slogan">Ojek online <b>urang Subang</b> · antar, jemput, kirim</div>
            </div>

            @include('partials.pesan')

            @yield('isi')

            <p class="kaki-subang">Ti Subang, kanggo Subang <img src="{{ asset('img/logo-andong.png') }}" alt="" class="logo-kecil"> <b>Kabupaten Subang</b>, Jawa Barat</p>
        </div>
    </div>

    <script>
        // Tombol mata: tampilkan / sembunyikan password
        document.querySelectorAll('.lihat-sandi').forEach(function (tombol) {
            tombol.addEventListener('click', function () {
                const input = tombol.parentElement.querySelector('input');
                const terlihat = input.type === 'text';
                input.type = terlihat ? 'password' : 'text';
                tombol.classList.toggle('terbuka', !terlihat);
                tombol.setAttribute('aria-label', terlihat ? 'Tampilkan password' : 'Sembunyikan password');
            });
        });
    </script>
    <script>
        // Buka / tutup menu burger
        (function () {
            const tombol = document.getElementById('tombol-burger');
            const menu = document.getElementById('menu-burger');
            const latar = document.getElementById('latar-menu');
            function atur(buka) {
                menu.hidden = latar.hidden = !buka;
                tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
                tombol.classList.toggle('buka', buka);
                if (buka) menu.querySelector('a').focus();
            }
            tombol.addEventListener('click', () => atur(menu.hidden));
            latar.addEventListener('click', () => atur(false));
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !menu.hidden) { atur(false); tombol.focus(); } });
        })();
    </script>
    @stack('script')
    <script src="{{ asset('js/tema.js') }}"></script>
    <script src="{{ asset('js/tampilan.js') }}"></script>
</body>
</html>
