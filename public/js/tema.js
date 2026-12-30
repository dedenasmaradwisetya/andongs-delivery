/* Tombol ganti mode siang / malam.
   Pilihan disimpan di akun (supaya ikut ke HP / laptop lain) dan di browser (untuk tamu).
   Mode hanya berubah kalau pengguna menekan tombolnya sendiri; halaman lain yang sedang
   terbuka (HP / desktop) ikut menyamakan diri dengan pilihan terakhir itu. */
(function () {
    var html = document.documentElement;
    var terakhirKlik = 0;

    function pasang(tema) {
        if (tema !== 'siang' && tema !== 'malam') return;
        if (html.getAttribute('data-tema') !== tema) html.setAttribute('data-tema', tema);
        try { localStorage.setItem('hayu-tema', tema); } catch (e) {}
    }

    function kirimKeAkun(tema) {
        var url = html.getAttribute('data-tema-url');
        if (!url) return; // belum login: cukup di browser
        var token = document.querySelector('meta[name="csrf-token"]');
        var body = new URLSearchParams({ tema: tema });
        if (token) body.append('_token', token.content);
        try {
            fetch(url, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: body,
                credentials: 'same-origin',
                keepalive: true,
            });
        } catch (e) {}
    }

    // Ambil pilihan terakhir dari akun, lalu terapkan kalau berbeda
    function samakanDenganAkun() {
        var url = html.getAttribute('data-tema-baca');
        if (!url || document.hidden) return;
        if (Date.now() - terakhirKlik < 5000) return; // baru saja klik sendiri
        try {
            fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                credentials: 'same-origin',
                cache: 'no-store',
            })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (d) {
                    if (d && Date.now() - terakhirKlik >= 5000) pasang(d.tema);
                })
                .catch(function () {});
        } catch (e) {}
    }

    // Pilihan lama yang baru ada di browser ini ikut disimpan ke akun (sekali saja)
    (function samakan() {
        if (!html.getAttribute('data-tema-url') || html.getAttribute('data-tema-akun')) return;
        var lokal = null;
        try { lokal = localStorage.getItem('hayu-tema'); } catch (e) {}
        if (lokal === 'siang' || lokal === 'malam') kirimKeAkun(lokal);
    })();

    document.querySelectorAll('.tombol-tema').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var baru = html.getAttribute('data-tema') === 'malam' ? 'siang' : 'malam';
            terakhirKlik = Date.now();
            pasang(baru);
            kirimKeAkun(baru);
        });
    });

    // Tab / jendela lain di browser yang sama mengganti mode
    window.addEventListener('storage', function (e) {
        if (e.key === 'hayu-tema') pasang(e.newValue);
    });

    // Kembali ke halaman ini (tombol back, pindah tab, buka lagi dari HP) -> samakan
    window.addEventListener('pageshow', function (e) {
        var lokal = null;
        try { lokal = localStorage.getItem('hayu-tema'); } catch (x) {}
        pasang(lokal);
        samakanDenganAkun();
    });
    window.addEventListener('focus', samakanDenganAkun);
    document.addEventListener('visibilitychange', samakanDenganAkun);
    if (html.getAttribute('data-tema-baca')) setInterval(samakanDenganAkun, 15000);
})();
