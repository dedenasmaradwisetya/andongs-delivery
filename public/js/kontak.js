/* Saat tombol Telepon ditekan: catat ke server (= sudah menghubungi pemesan)
   dan langsung aktifkan tombol Berangkat. */
(function () {
    const token = document.querySelector('meta[name="csrf-token"]')?.content;

    document.querySelectorAll('[data-catat-telepon]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            const data = new FormData();
            data.append('_token', token);
            navigator.sendBeacon(tombol.dataset.catatTelepon, data);

            const berangkat = document.getElementById('tombol-berangkat');
            if (berangkat) berangkat.disabled = false;
            const status = document.getElementById('status-konfirmasi');
            if (status) status.textContent = '✅ Sudah';
            const petunjuk = document.getElementById('petunjuk-berangkat');
            if (petunjuk) petunjuk.hidden = true;
            document.getElementById('kotak-konfirmasi')?.classList.add('selesai');
        });
    });
})();
