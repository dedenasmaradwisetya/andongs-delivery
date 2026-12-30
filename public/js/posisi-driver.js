/* Kirim posisi GPS driver ke server selama On Bid.
   Dipakai untuk mencari order terdekat & titik awal motor di peta.
   Catatan: browser hanya mengizinkan GPS di http://localhost / 127.0.0.1 atau https. */
(function () {
    const skrip = document.currentScript;
    const url = skrip && skrip.dataset.url;
    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    const status = document.getElementById('status-gps');
    if (!url || !token || !('geolocation' in navigator)) {
        if (status) status.textContent = '📍 Browser ini tidak mendukung GPS, memakai titik pangkalan.';
        return;
    }

    let terakhirKirim = 0;
    let posisiTerakhir = null;

    // GPS dijeda 30 menit selama motor keliling lewat peta atau setelah menyelesaikan order,
    // supaya posisi motor / titik antar terakhir tidak loncat karena GPS laptop yang meleset.
    const KUNCI_JEDA = 'hayu_jeda_gps';
    const LAMA_JEDA = 30 * 60 * 1000;
    const tombolGps = document.getElementById('pakai-gps-lagi');
    function bacaJeda() { try { return Number(localStorage.getItem(KUNCI_JEDA)) || 0; } catch (e) { return 0; } }
    function aturJeda(sampai) { try { sampai ? localStorage.setItem(KUNCI_JEDA, String(sampai)) : localStorage.removeItem(KUNCI_JEDA); } catch (e) {} }
    if (skrip.dataset.jeda === '1') aturJeda(Date.now() + LAMA_JEDA);
    const sedangJeda = () => bacaJeda() > Date.now();

    if (sedangJeda()) {
        if (status) status.textContent = '📍 Order dicari dari posisi motor terakhir di peta. GPS dijeda sementara.';
        if (tombolGps) tombolGps.hidden = false;
    }
    if (tombolGps) tombolGps.addEventListener('click', function () {
        aturJeda(0);
        tombolGps.hidden = true;
        terakhirKirim = 0; posisiTerakhir = null;
        tulis('📍 Memakai GPS lagi…', true);
        navigator.geolocation.getCurrentPosition(kirim, function () {}, { enableHighAccuracy: true, timeout: 20000 });
    });

    function tulis(teks, aktif) {
        if (!status) return;
        status.textContent = teks;
        status.classList.toggle('aktif', !!aktif);
    }

    // Jarak kasar (meter) antara dua titik
    function jarakMeter(a, b) {
        const r = 6371000, k = Math.PI / 180;
        const dLat = (b.lat - a.lat) * k, dLng = (b.lng - a.lng) * k;
        const h = Math.sin(dLat / 2) ** 2 + Math.cos(a.lat * k) * Math.cos(b.lat * k) * Math.sin(dLng / 2) ** 2;
        return 2 * r * Math.asin(Math.sqrt(h));
    }

    function kirim(posisi) {
        if (sedangJeda()) return;
        // Lokasi laptop (dari Wi-Fi) bisa meleset berkilo-kilometer: abaikan kalau terlalu kasar
        if (posisi.coords.accuracy && posisi.coords.accuracy > 1500) {
            tulis('📍 Sinyal lokasi kurang akurat, posisi tidak diubah. Ketuk peta untuk keliling cari order.', false);
            return;
        }
        const sekarang = Date.now();
        const baru = { lat: posisi.coords.latitude, lng: posisi.coords.longitude };
        // Hemat: kirim tiap 20 detik, atau lebih cepat kalau sudah pindah > 50 m
        if (sekarang - terakhirKirim < 20000 && posisiTerakhir && jarakMeter(posisiTerakhir, baru) < 50) return;
        terakhirKirim = sekarang;
        posisiTerakhir = baru;

        fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify(baru),
        })
            .then(r => r.ok ? r.json() : null)
            .then(function (data) {
                if (!data) return;
                tulis(data.di_subang
                    ? '📍 Lokasi GPS aktif: order terdekat dihitung dari posisimu.'
                    : '⚠️ Kamu di luar area layanan (' + (data.wilayah || 'Kabupaten Subang') + '). Mendekat ke area supaya dapat order.', true);
            })
            .catch(function () { /* koneksi putus sebentar, coba lagi nanti */ });
    }

    navigator.geolocation.watchPosition(kirim, function (galat) {
        if (sedangJeda()) return;
        tulis(galat.code === 1
            ? '📍 Izin lokasi ditolak. Memakai posisi terakhir di peta.'
            : '📍 Lokasi belum terbaca, memakai posisi terakhir.', false);
    }, { enableHighAccuracy: true, maximumAge: 15000, timeout: 20000 });
})();
