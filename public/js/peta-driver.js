/* =========================================================
   Peta navigasi driver - Hayu Subang
   Library : Leaflet (public/vendor/leaflet)
   Peta    : OpenStreetMap (butuh internet)
   Rute    : OSRM (butuh internet, kalau gagal pakai garis lurus)
   ========================================================= */
(function () {
    const el = document.getElementById('peta');
    if (!el) return;

    const info = document.getElementById('peta-info');
    const tulisInfo = (html) => { if (info) info.innerHTML = html; };

    if (!window.L) {
        tulisInfo('⚠️ Peta tidak bisa dimuat.');
        return;
    }

    const data = JSON.parse(el.dataset.peta);
    const pangkalan = [data.pangkalan.lat, data.pangkalan.lng];

    // ---------- Peta dasar ----------
    // maxZoom 18: batas citra satelit yang masih tajam
    const peta = L.map(el, { zoomControl: false, attributionControl: true, maxZoom: 18 }).setView(pangkalan, 15);
    L.control.zoom({ position: 'bottomright' }).addTo(peta);

    // ---------- Tombol "Fokus ke saya" ----------
    let penandaSaya = null;   // marker posisi driver
    let ikutiSaya = false;    // true = peta otomatis mengikuti posisi driver
    let tombolFokus = null;

    function aturIkuti(nilai) {
        ikutiSaya = nilai;
        if (tombolFokus) tombolFokus.classList.toggle('aktif', nilai);
    }

    function fokusKeSaya() {
        if (!penandaSaya) return;
        peta.setView(penandaSaya.getLatLng(), Math.max(peta.getZoom(), 17), { animate: true });
        aturIkuti(true);
    }

    const KontrolFokus = L.Control.extend({
        options: { position: 'bottomright' },
        onAdd: function () {
            tombolFokus = L.DomUtil.create('button', 'tombol-fokus');
            tombolFokus.type = 'button';
            tombolFokus.title = 'Fokus ke posisi saya';
            tombolFokus.setAttribute('aria-label', 'Fokus ke posisi saya');
            tombolFokus.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">'
                + '<circle cx="12" cy="12" r="4"/><circle cx="12" cy="12" r="8.5"/>'
                + '<line x1="12" y1="1" x2="12" y2="3.5"/><line x1="12" y1="20.5" x2="12" y2="23"/>'
                + '<line x1="1" y1="12" x2="3.5" y2="12"/><line x1="20.5" y1="12" x2="23" y2="12"/></svg>';
            L.DomEvent.disableClickPropagation(tombolFokus);
            L.DomEvent.on(tombolFokus, 'click', fokusKeSaya);
            return tombolFokus;
        },
    });
    new KontrolFokus().addTo(peta);

    // Keterangan warna peta
    const KontrolLegenda = L.Control.extend({
        options: { position: 'bottomleft' },
        onAdd: function () {
            const kotak = L.DomUtil.create('div', 'legenda-peta');
            kotak.innerHTML = '<div><i class="warna-subang"></i>Area layanan: ' + (window.NAMA_WILAYAH || 'Kabupaten Subang') + '</div>'
                + '<div><i class="warna-luar"></i>Di luar area layanan</div>'
                + '<div id="legenda-pilihan" hidden><i style="background:rgba(0,168,90,.35);border:2px solid #00a85a"></i>Wilayah order pilihanmu</div>';
            L.DomEvent.disableClickPropagation(kotak);
            return kotak;
        },
    });
    new KontrolLegenda().addTo(peta);

    // Kalau peta digeser manual, berhenti mengikuti (tekan tombol fokus untuk kembali)
    peta.on('dragstart', function () { aturIkuti(false); });

    // ---------- Geser peta dengan usap 2 jari di touchpad (tanpa klik-tahan) ----------
    // Usap 2 jari  = geser peta
    // Cubit (pinch) di touchpad / Ctrl + scroll mouse = zoom
    peta.scrollWheelZoom.disable();
    let kumpulanZoom = 0;
    el.addEventListener('wheel', function (e) {
        e.preventDefault();
        const kali = e.deltaMode === 1 ? 16 : 1; // mouse lama mengirim satuan baris

        if (e.ctrlKey) {
            kumpulanZoom += e.deltaY * kali;
            if (Math.abs(kumpulanZoom) >= 40) {
                const arah = kumpulanZoom > 0 ? -1 : 1;
                kumpulanZoom = 0;
                peta.setZoomAround(peta.mouseEventToContainerPoint(e), peta.getZoom() + arah);
            }
            return;
        }

        peta.panBy([e.deltaX * kali, e.deltaY * kali], { animate: false });
        aturIkuti(false);
    }, { passive: false });

    // ---------- Lapisan peta: Satelit (bawaan) & Peta jalan ----------
    const opsiEsri = { maxZoom: 18, maxNativeZoom: 18 };

    // Satelit = citra Esri + nama jalan & tempat (mirip mode satelit Google Maps)
    const lapisanSatelit = L.layerGroup([
        L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
            Object.assign({ className: 'ubin-satelit', attribution: '&copy; Esri, Maxar' }, opsiEsri)),
        // Garis & nama jalan dari Esri (gratis, tanpa API key). Data tersedia sampai zoom 17.
        L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Transportation/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 18,
            maxNativeZoom: 17,
            className: 'ubin-label',
        }),
        // Nama kota / kecamatan (tampil saat peta di-zoom jauh)
        L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 13,
            className: 'ubin-label',
        }),
    ]);

    const lapisanJalan = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        className: 'ubin-peta',
        attribution: '&copy; OpenStreetMap',
    });

    // Ingat pilihan terakhir (bawaan: satelit)
    let pilihanLapisan = 'satelit';
    try { pilihanLapisan = localStorage.getItem('hayu-lapisan-peta') || 'satelit'; } catch (e) {}
    (pilihanLapisan === 'jalan' ? lapisanJalan : lapisanSatelit).addTo(peta);

    // ---------- Wilayah layanan (Kabupaten Subang, atau satu kecamatan kalau dibatasi admin) ----------
    // Biru  = area layanan
    // Gelap = di luar area layanan
    const lapisanWilayah = L.layerGroup();
    if (Array.isArray(window.BATAS_SUBANG)) {
        const batas = window.BATAS_SUBANG.map(function (t) { return [t[1], t[0]]; });
        const dunia = [[-90, -360], [-90, 360], [90, 360], [90, -360]];
        // Lapisan gelap di luar area (polygon dunia dengan lubang berbentuk area layanan)
        L.polygon([dunia, batas], {
            stroke: false, fillColor: '#0b1220', fillOpacity: 0.38, interactive: false,
        }).addTo(lapisanWilayah);
        // Arsiran + garis biru area layanan
        L.polygon(batas, {
            color: '#2f6fed', weight: 3, opacity: 0.95,
            fillColor: '#2f6fed', fillOpacity: 0.07, interactive: false,
        }).addTo(lapisanWilayah);
        lapisanWilayah.addTo(peta);
    }

    // ---------- Wilayah order pilihan driver (hijau), berubah langsung saat kecamatan diketuk ----------
    const lapisanPilihan = L.layerGroup().addTo(peta);
    function gambarPilihan(nama, fokus) {
        lapisanPilihan.clearLayers();
        const garis = nama.filter((n) => (data.kecamatan || {})[n]).map((n) =>
            L.polygon(data.kecamatan[n].map((t) => [t[1], t[0]]), {
                color: '#00a85a', weight: 3, fillColor: '#00a85a', fillOpacity: 0.16, interactive: false,
            }).addTo(lapisanPilihan));
        const legenda = document.getElementById('legenda-pilihan');
        if (legenda) legenda.hidden = !garis.length;
        if (fokus && garis.length) {
            aturIkuti(false);
            peta.fitBounds(L.featureGroup(garis).getBounds(), { padding: [20, 20], animate: false });
        }
    }
    gambarPilihan(data.wilayahPilihan || [], false);
    document.addEventListener('wilayah-order', (e) => gambarPilihan(e.detail, true));

    L.control.layers({ '🛰️ Satelit': lapisanSatelit, '🗺️ Peta': lapisanJalan }, { '🔵 Area layanan': lapisanWilayah }, {
        position: 'topright',
        collapsed: true,
    }).addTo(peta);

    peta.on('baselayerchange', function (e) {
        try { localStorage.setItem('hayu-lapisan-peta', e.layer === lapisanJalan ? 'jalan' : 'satelit'); } catch (err) {}
    });

    // Kalau gambar peta gagal dimuat (tidak ada internet), beri tahu
    let gagalUbin = 0;
    function ubinGagal() {
        gagalUbin++;
        if (gagalUbin === 4) {
            el.classList.add('peta-offline');
            const catatan = document.createElement('div');
            catatan.className = 'peta-catatan';
            catatan.textContent = 'Gambar peta butuh internet. Posisi & rute tetap ditampilkan.';
            el.appendChild(catatan);
        }
    }
    lapisanJalan.on('tileerror', ubinGagal);
    lapisanSatelit.eachLayer(function (l) { l.on('tileerror', ubinGagal); });

    // ---------- Ikon ----------
    const ikon = (isi, kelas) => L.divIcon({
        className: '',
        html: '<div class="pin ' + kelas + '">' + isi + '</div>',
        iconSize: [36, 36],
        iconAnchor: [18, 18],
        popupAnchor: [0, -18],
    });
    // Posisi driver: gambar motor sesuai jenis motor driver (matic / bebek / sport)
    // di lingkaran biru + label "Kamu" (beda dari ikon order Hayu Ride).
    // SVG-nya dikirim dari server (Driver::svgMotor) supaya sama dengan form profil.
    const svgPengendara = data.ikonMotor || '<svg viewBox="0 0 64 64" width="30" height="30"><circle cx="32" cy="32" r="10" fill="#fff"/></svg>';
    const ikonMotor = L.divIcon({
        className: '',
        html: '<div class="pin-saya"><span class="label-saya">Kamu</span><div class="badan-saya">' + svgPengendara + '</div></div>',
        iconSize: [46, 46],
        iconAnchor: [23, 23],
        popupAnchor: [0, -26],
    });

    // Hadapkan motor ke arah jalan (kiri / kanan)
    function hadapkanMotor(marker, dariLng, keLng) {
        const el = marker.getElement && marker.getElement();
        if (!el || Math.abs(keLng - dariLng) < 1e-7) return;
        el.querySelector('.badan-saya')?.classList.toggle('hadap-kiri', keLng < dariLng);
    }
    const ikonJemput = ikon('A', 'pin-jemput');
    const ikonTujuan = ikon('B', 'pin-tujuan');

    // ---------- Hitung jarak (meter) antara 2 titik ----------
    function jarakMeter(a, b) {
        const R = 6371000;
        const rad = (x) => x * Math.PI / 180;
        const dLat = rad(b[0] - a[0]);
        const dLng = rad(b[1] - a[1]);
        const h = Math.sin(dLat / 2) ** 2 + Math.cos(rad(a[0])) * Math.cos(rad(b[0])) * Math.sin(dLng / 2) ** 2;
        return 2 * R * Math.asin(Math.sqrt(h));
    }

    // ---------- Ambil rute lewat jalan (OSRM), cadangan: garis lurus ----------
    async function ambilRute(dari, ke) {
        const url = 'https://router.project-osrm.org/route/v1/driving/'
            + dari[1] + ',' + dari[0] + ';' + ke[1] + ',' + ke[0]
            + '?overview=full&geometries=geojson';
        try {
            const kontrol = new AbortController();
            const batas = setTimeout(() => kontrol.abort(), 6000);
            const res = await fetch(url, { signal: kontrol.signal });
            clearTimeout(batas);
            const json = await res.json();
            if (json.code !== 'Ok' || !json.routes.length) throw new Error('rute kosong');
            const r = json.routes[0];
            return {
                titik: r.geometry.coordinates.map((c) => [c[1], c[0]]),
                meter: r.distance,
                lewatJalan: true,
            };
        } catch (e) {
            // Tanpa internet: garis lurus dibagi 60 titik
            const titik = [];
            for (let i = 0; i <= 60; i++) {
                titik.push([dari[0] + (ke[0] - dari[0]) * i / 60, dari[1] + (ke[1] - dari[1]) * i / 60]);
            }
            return { titik: titik, meter: jarakMeter(dari, ke) * 1.3, lewatJalan: false };
        }
    }

    const formatKm = (m) => (m / 1000).toFixed(1).replace('.', ',') + ' km';
    const formatMenit = (m) => Math.max(1, Math.round(m / 1000 / 25 * 60)) + ' menit'; // rata-rata 25 km/jam

    // Kirim posisi motor ke server (dipakai: order dicari dari posisi ini, konsumen melihat driver mendekat)
    const tokenCsrf = document.querySelector('meta[name="csrf-token"]')?.content;
    function kirimPosisiServer(p) {
        if (!data.urlPosisi || !tokenCsrf) return;
        fetch(data.urlPosisi, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': tokenCsrf },
            body: JSON.stringify({ lat: +(+p[0]).toFixed(7), lng: +(+p[1]).toFixed(7) }),
        }).catch(function () { /* coba lagi di langkah berikutnya */ });
    }
    // Selama motor jalan lewat peta, GPS laptop dijeda supaya posisi tidak loncat
    function jedaGps(menit) {
        try { localStorage.setItem('hayu_jeda_gps', String(Date.now() + menit * 60000)); } catch (e) {}
    }

    // Titik di dalam Kabupaten Subang? (ray casting, [[lng,lat],...]). Motor boleh keliling sekabupaten.
    function diDalamSubang(lat, lng) {
        const poli = window.BATAS_KABUPATEN || window.BATAS_SUBANG || [];
        let dalam = false;
        for (let i = 0, j = poli.length - 1; i < poli.length; j = i++) {
            const xi = poli[i][0], yi = poli[i][1], xj = poli[j][0], yj = poli[j][1];
            if (((yi > lat) !== (yj > lat)) && (lng < (xj - xi) * (lat - yi) / (yj - yi) + xi)) dalam = !dalam;
        }
        return dalam;
    }

    // =========================================================
    // MODE 1: OFF BID - hanya posisi driver
    // =========================================================
    if (data.mode === 'offline') {
        penandaSaya = L.marker(pangkalan, { icon: ikonMotor }).addTo(peta).bindPopup('Posisi kamu');
        el.classList.add('peta-redup');
        tulisInfo('😴 Kamu sedang <strong>Off Bid</strong>. Nyalakan On Bid, order akan masuk otomatis.');
        return;
    }

    // =========================================================
    // MODE 2: ON BID - posisi driver + titik order masuk
    // =========================================================
    if (data.mode === 'online') {
        const semua = [pangkalan];
        penandaSaya = L.marker(pangkalan, { icon: ikonMotor, zIndexOffset: 1000 }).addTo(peta).bindPopup('Posisi kamu');

        (data.orderMasuk || []).forEach(function (o) {
            const titik = [o.jemput.lat, o.jemput.lng];
            semua.push(titik);
            L.marker(titik, { icon: ikon(o.ikon, 'pin-order pin-' + o.layanan) })
                .addTo(peta)
                .bindPopup(
                    '<strong>' + o.ikon + ' ' + o.nama + '</strong> · ' + o.pendapatan + '<br>'
                    + '<small>' + o.label_jemput + ': ' + o.jemput.nama + '</small><br>'
                    + '<a href="' + o.url + '">Lihat detail →</a>'
                );
        });

        if (semua.length > 1) peta.fitBounds(semua, { padding: [30, 30], maxZoom: 16 });

        tulisInfo('🔎 On Bid. Order terdekat akan <strong>masuk otomatis</strong> ke akunmu.'
            + (data.bisaJalan ? '<br><small>Mau keliling cari order? Ketuk peta, motor jalan lewat jalan raya ke sana.</small>' : ''));

        // ---------- Keliling cari order: motor jalan menyusuri jalan (rute OSRM) ----------
        if (data.bisaJalan) {
            let penandaTujuan = null;
            let jalan = null;            // perjalanan yang sedang berlangsung
            const garisSisa = L.polyline([], { color: '#00a85a', weight: 6, opacity: 0.85 }).addTo(peta);
            const garisLewat = L.polyline([], { color: '#9aa0a6', weight: 6, opacity: 0.7 }).addTo(peta);

            const kirimPosisi = kirimPosisiServer;

            function berhenti(pesan) {
                if (jalan) { jalan.batal = true; jalan = null; }
                const p = penandaSaya.getLatLng();
                kirimPosisi([p.lat, p.lng]);
                if (pesan) tulisInfo(pesan);
            }

            async function jalanKe(ke, nama) {
                if (jalan) jalan.batal = true;
                const sekarang = penandaSaya.getLatLng();
                const dari = [sekarang.lat, sekarang.lng];
                const ini = { batal: false };
                jalan = ini;
                jedaGps(30);
                tulisInfo('🧭 Mencari jalan ke ' + nama + '&hellip;');

                const rute = await ambilRute(dari, ke);
                if (ini.batal) return;
                const titik = rute.titik;
                const kumulatif = [0];
                for (let i = 1; i < titik.length; i++) kumulatif.push(kumulatif[i - 1] + jarakMeter(titik[i - 1], titik[i]));
                const total = kumulatif[kumulatif.length - 1] || 1;
                const skala = rute.meter / total;
                // Kecepatan demo: 1 km ditempuh ±10 detik (dipercepat dari ±2,5 menit di jalan sungguhan)
                const durasi = Math.max(6000, rute.meter / 1000 * 10000);
                const catatan = rute.lewatJalan ? '' : ' <small>(garis lurus, rute jalan butuh internet)</small>';
                let mulai = null, terakhirKirim = 0;
                aturIkuti(true);

                function langkah(waktu) {
                    if (ini.batal) return;
                    if (!mulai) mulai = waktu;
                    const progres = Math.min(1, (waktu - mulai) / durasi);
                    const target = progres * total;
                    let i = 1;
                    while (i < kumulatif.length - 1 && kumulatif[i] < target) i++;
                    const ruas = kumulatif[i] - kumulatif[i - 1] || 1;
                    const t = Math.min(1, Math.max(0, (target - kumulatif[i - 1]) / ruas));
                    const p = [titik[i - 1][0] + (titik[i][0] - titik[i - 1][0]) * t,
                        titik[i - 1][1] + (titik[i][1] - titik[i - 1][1]) * t];

                    const sebelum = penandaSaya.getLatLng();
                    penandaSaya.setLatLng(p);
                    hadapkanMotor(penandaSaya, sebelum.lng, p[1]);
                    garisLewat.setLatLngs(titik.slice(0, i).concat([p]));
                    garisSisa.setLatLngs([p].concat(titik.slice(i)));
                    if (ikutiSaya) peta.panTo(p, { animate: false });

                    // Kirim posisi ke server tiap 3 detik: order dicari dari posisi motor saat ini
                    if (waktu - terakhirKirim > 3000) { terakhirKirim = waktu; kirimPosisi(p); }

                    if (progres < 1) {
                        const sisa = (total - target) * skala;
                        tulisInfo('🛵 Keliling cari order · ' + formatKm(sisa) + ' lagi ke <strong>' + nama + '</strong>' + catatan
                            + '<br><small>Order yang dekat dengan posisimu tetap masuk otomatis di jalan. </small>'
                            + '<button type="button" class="tautan-kecil" id="tombol-berhenti">⏹ Berhenti di sini</button>');
                        const tb = document.getElementById('tombol-berhenti');
                        if (tb && !tb.dataset.siap) {
                            tb.dataset.siap = '1';
                            tb.onclick = function () {
                                berhenti('📍 Berhenti di sini. Milarian orderan di sekitar posisimu&hellip;');
                                garisSisa.setLatLngs([]);
                                if (penandaTujuan) { peta.removeLayer(penandaTujuan); penandaTujuan = null; }
                            };
                        }
                        requestAnimationFrame(langkah);
                    } else {
                        jalan = null;
                        kirimPosisi(ke);
                        garisSisa.setLatLngs([]);
                        if (penandaTujuan) { peta.removeLayer(penandaTujuan); penandaTujuan = null; }
                        tulisInfo('📍 Sudah sampai di <strong>' + nama + '</strong>. Milarian orderan di sekitar sini&hellip;'
                            + '<br><small>Ketuk peta lagi kalau mau keliling ke tempat lain.</small>');
                    }
                }
                requestAnimationFrame(langkah);
            }

            peta.on('click', function (e) {
                const t = e.latlng;
                if (window.BATAS_SUBANG && !diDalamSubang(t.lat, t.lng)) {
                    L.popup().setLatLng(t).setContent('Punten, titik ini di luar Kabupaten Subang.').openOn(peta);
                    return;
                }
                if (!penandaTujuan) penandaTujuan = L.marker(t, { icon: ikon('🏁', 'pin-geser') }).addTo(peta);
                else penandaTujuan.setLatLng(t);

                const jarak = jarakMeter([penandaSaya.getLatLng().lat, penandaSaya.getLatLng().lng], [t.lat, t.lng]);
                const isi = L.DomUtil.create('div', 'popup-geser');
                isi.innerHTML = '<strong>Jalan ke sini?</strong><br><small>±' + formatKm(jarak * 1.3) + ' lewat jalan</small><br>';
                const tombol = L.DomUtil.create('button', 'tombol kecil', isi);
                tombol.type = 'button';
                tombol.textContent = '🛵 Jalan ke sini';
                L.DomEvent.on(tombol, 'click', function () {
                    peta.closePopup();
                    jalanKe([t.lat, t.lng], 'titik pilihanmu');
                });
                penandaTujuan.bindPopup(isi).openPopup();
            });
        }
        return;
    }

    // =========================================================
    // MODE 3: ORDER AKTIF - navigasi berjalan
    // =========================================================
    const o = data.order;
    if (!o) {
        tulisInfo('⚠️ Order ini dibuat sebelum fitur peta ada, jadi belum punya titik lokasi.'
            + '<br><small>Buat order baru dari akun konsumen untuk mencoba navigasi.</small>');
        return;
    }

    const jemput = [o.jemput.lat, o.jemput.lng];
    const tujuan = [o.tujuan.lat, o.tujuan.lng];
    const keJemput = o.status === 'diterima' || o.status === 'menuju_jemput';
    const belumBerangkat = o.status === 'diterima';
    // Motor mulai dari posisi terakhirnya (kalau halaman dimuat ulang di tengah jalan, lanjut dari situ)
    const dari = keJemput || data.pangkalan.gps ? pangkalan : jemput;
    const ke = keJemput ? jemput : tujuan;
    const namaTarget = keJemput ? o.jemput.nama : o.tujuan.nama;

    L.marker(jemput, { icon: ikonJemput }).addTo(peta).bindPopup(o.label_jemput + ': ' + o.jemput.nama);
    L.marker(tujuan, { icon: ikonTujuan }).addTo(peta).bindPopup('Tujuan: ' + o.tujuan.nama);
    const motor = L.marker(dari, { icon: ikonMotor, zIndexOffset: 1000 }).addTo(peta);
    penandaSaya = motor;

    // Tombol buka navigasi asli di Google Maps
    const tombolGmaps = document.getElementById('tombol-gmaps');
    if (tombolGmaps) {
        tombolGmaps.href = 'https://www.google.com/maps/dir/?api=1&destination=' + ke[0] + ',' + ke[1] + '&travelmode=driving';
    }

    peta.fitBounds([dari, ke], { padding: [40, 40], maxZoom: 16 });
    tulisInfo('🧭 Mencari rute&hellip;');

    ambilRute(dari, ke).then(function (rute) {
        const titik = rute.titik;

        // Belum berangkat: tampilkan rute saja, motor diam sampai driver menekan Berangkat
        if (belumBerangkat) {
            L.polyline(titik, { color: '#00a85a', weight: 6, opacity: 0.55, dashArray: '10 10' }).addTo(peta);
            peta.fitBounds(L.latLngBounds(titik), { padding: [40, 40], maxZoom: 17 });
            tulisInfo('🛵 Order diterima. Tekan <strong>Berangkat</strong> untuk mulai navigasi.'
                + '<br><small>Rute ke ' + namaTarget + ': ' + formatKm(rute.meter) + ' · ±' + formatMenit(rute.meter) + '</small>');
            return;
        }

        // Garis rute: hijau = sisa perjalanan, abu = sudah dilewati
        const garisSisa = L.polyline(titik, { color: '#00a85a', weight: 6, opacity: 0.9 }).addTo(peta);
        const garisLewat = L.polyline([], { color: '#9aa0a6', weight: 6, opacity: 0.8 }).addTo(peta);

        // Jarak kumulatif tiap titik rute
        const kumulatif = [0];
        for (let i = 1; i < titik.length; i++) {
            kumulatif.push(kumulatif[i - 1] + jarakMeter(titik[i - 1], titik[i]));
        }
        const total = kumulatif[kumulatif.length - 1] || 1;
        const skala = rute.meter / total; // samakan dengan jarak dari OSRM

        // Lama animasi: 12 detik per km, minimal 15 detik, maksimal 45 detik
        const durasi = Math.min(45000, Math.max(15000, rute.meter / 1000 * 12000));
        const catatanRute = rute.lewatJalan ? '' : ' <small>(garis lurus, rute jalan butuh internet)</small>';
        let mulai = null, terakhirKirim = 0;
        jedaGps(30);
        // Saat navigasi: langsung fokus & ikuti posisi driver
        peta.setView(dari, 17, { animate: false });
        aturIkuti(true);

        function langkah(waktu) {
            if (!mulai) mulai = waktu;
            const progres = Math.min(1, (waktu - mulai) / durasi);
            const target = progres * total;

            // Cari posisi motor di sepanjang rute
            let i = 1;
            while (i < kumulatif.length - 1 && kumulatif[i] < target) i++;
            const panjangRuas = kumulatif[i] - kumulatif[i - 1] || 1;
            const t = Math.min(1, Math.max(0, (target - kumulatif[i - 1]) / panjangRuas));
            const posisi = [
                titik[i - 1][0] + (titik[i][0] - titik[i - 1][0]) * t,
                titik[i - 1][1] + (titik[i][1] - titik[i - 1][1]) * t,
            ];

            const sebelum = motor.getLatLng();
            motor.setLatLng(posisi);
            hadapkanMotor(motor, sebelum.lng, posisi[1]);
            garisLewat.setLatLngs(titik.slice(0, i).concat([posisi]));
            garisSisa.setLatLngs([posisi].concat(titik.slice(i)));
            if (ikutiSaya) peta.panTo(posisi, { animate: false });

            // Posisi dikirim tiap 3 detik: konsumen melihat driver mendekat & dapat notifikasi
            if (waktu - terakhirKirim > 3000 || progres >= 1) { terakhirKirim = waktu; kirimPosisiServer(posisi); }

            const sisaMeter = (total - target) * skala;
            if (progres < 1) {
                tulisInfo('🛵 <strong>' + o.label_status + '</strong> · ' + formatKm(sisaMeter)
                    + ' · ±' + formatMenit(sisaMeter) + catatanRute
                    + '<br><small>Ke: ' + namaTarget + '</small>');
                requestAnimationFrame(langkah);
            } else {
                tulisInfo('📍 <strong>Sudah sampai</strong> di ' + namaTarget
                    + '<br><small>Tekan tombol status di bawah untuk melanjutkan.</small>');
                el.classList.add('peta-sampai');
            }
        }

        requestAnimationFrame(langkah);
    });
})();
