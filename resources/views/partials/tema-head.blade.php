<link rel="icon" type="image/png" href="{{ asset('img/favicon.png') }}">
{{-- Pasang tema (siang/malam) secepatnya supaya layar tidak berkedip --}}
<script>
    (function () {
        var html = document.documentElement;
        // Pilihan yang tersimpan di akun (kosong kalau belum memilih / belum login)
        var akun = @json(auth()->check() ? auth()->user()->tema : null);
        var tema = null;
        if (akun === 'siang' || akun === 'malam') {
            // Akun menang: mode yang dipilih sendiri ikut ke semua perangkat dan tidak berubah sendiri
            tema = akun;
            try { localStorage.setItem('hayu-tema', akun); } catch (e) {}
        } else {
            try { tema = localStorage.getItem('hayu-tema'); } catch (e) {}
        }
        if (tema !== 'siang' && tema !== 'malam') {
            // Belum pernah memilih: ikuti pengaturan laptop/HP
            tema = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'malam' : 'siang';
        }
        html.setAttribute('data-tema', tema);
        @auth
        html.setAttribute('data-tema-url', @json(route('tema.simpan')));
        html.setAttribute('data-tema-baca', @json(route('tema.baca')));
        html.setAttribute('data-tema-akun', akun || '');
        @endauth
    })();
</script>
@if ($tampilan ?? false)
    {{-- Tampilan HP / desktop. Pilihan disimpan di browser; kalau belum memilih, ikut lebar layar.
         Versi desktop di HP: halaman digambar selebar laptop (seperti "situs desktop" di browser HP). --}}
    <script>
        (function () {
            var pilihan = null;
            try { pilihan = localStorage.getItem('hayu-tampilan'); } catch (e) {}
            if (pilihan !== 'hp' && pilihan !== 'desktop') pilihan = 'otomatis';
            var html = document.documentElement;
            html.setAttribute('data-tampilan', pilihan);
            if (pilihan === 'desktop' && Math.min(screen.width, window.innerWidth) < 960) {
                var meta = document.querySelector('meta[name="viewport"]');
                if (meta) meta.setAttribute('content', 'width=1280');
            }
        })();
    </script>
@endif
