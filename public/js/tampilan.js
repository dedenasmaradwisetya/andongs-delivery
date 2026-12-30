/* Tombol pindah tampilan HP <-> desktop - pilihan disimpan di browser */
(function () {
    var html = document.documentElement;

    // Tampilan yang sedang dipakai sekarang
    function sekarang() {
        var pilihan = html.getAttribute('data-tampilan');
        if (pilihan === 'hp' || pilihan === 'desktop') return pilihan;
        return window.innerWidth >= 960 ? 'desktop' : 'hp';
    }

    // Tampilan bawaan layar ini kalau belum pernah memilih
    function bawaan() {
        return Math.min(screen.width, window.outerWidth || screen.width) >= 960 ? 'desktop' : 'hp';
    }

    function pasangLabel() {
        var ke = sekarang() === 'desktop' ? 'hp' : 'desktop';
        html.setAttribute('data-tampilan-aktif', sekarang());
        document.querySelectorAll('.tombol-tampilan').forEach(function (tombol) {
            var teks = ke === 'desktop' ? 'Pindah ke tampilan desktop' : 'Pindah ke tampilan HP';
            tombol.title = teks;
            tombol.setAttribute('aria-label', teks);
        });
    }

    document.querySelectorAll('.tombol-tampilan').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var baru = sekarang() === 'desktop' ? 'hp' : 'desktop';
            try {
                // Kembali ke bawaan layar = hapus pilihan, supaya ikut otomatis lagi
                if (baru === bawaan()) localStorage.removeItem('hayu-tampilan');
                else localStorage.setItem('hayu-tampilan', baru);
            } catch (e) {}
            location.reload();
        });
    });

    pasangLabel();
    window.addEventListener('resize', pasangLabel);
})();
