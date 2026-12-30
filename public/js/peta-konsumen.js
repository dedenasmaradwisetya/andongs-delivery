/* =========================================================
   Peta untuk konsumen - Andong’s Delivery
   Mode "pilih" : memilih titik jemput & tujuan saat memesan
   Mode "lacak" : melihat rute dan perkiraan posisi driver
   Library : Leaflet (public/vendor/leaflet)
   Peta    : OpenStreetMap / Esri (butuh internet)
   Rute    : OSRM (butuh internet, kalau gagal pakai garis lurus)
   ========================================================= */
window.HayuPeta = (function () {
    // ---------- Hitungan jarak & tarif (sama dengan App\Models\Order) ----------
    function jarakMeter(a, b) {
        const R = 6371000;
        const rad = (x) => x * Math.PI / 180;
        const dLat = rad(b[0] - a[0]);
        const dLng = rad(b[1] - a[1]);
        const h = Math.sin(dLat / 2) ** 2 + Math.cos(rad(a[0])) * Math.cos(rad(b[0])) * Math.sin(dLng / 2) ** 2;
        return 2 * R * Math.asin(Math.sqrt(h));
    }

    /** Perkiraan jarak lewat jalan = jarak lurus x 1,3 (km, 1 angka di belakang koma). */
    function perkiraanKm(a, b) {
        return Math.max(0.5, Math.round(jarakMeter(a, b) / 1000 * 1.3 * 10) / 10);
    }

    /** Rp8.000 untuk 2 km pertama, lalu Rp2.500/km, dibulatkan ke atas per Rp500. */
    function hitungOngkos(km, tarif) {
        tarif = tarif || { dasar: 8000, kmDasar: 2, perKm: 2500 };
        const ongkos = tarif.dasar + Math.max(0, km - tarif.kmDasar) * tarif.perKm;
        return Math.ceil(ongkos / 500) * 500;
    }

    const rupiah = (n) => 'Rp' + Math.round(n).toLocaleString('id-ID');

    /** Titik di dalam wilayah Kabupaten Subang? (ray casting) */
    function diSubang(lat, lng) {
        const batas = window.BATAS_SUBANG;
        if (!Array.isArray(batas)) return true;
        let dalam = false;
        for (let i = 0, j = batas.length - 1; i < batas.length; j = i++) {
            const xi = batas[i][0], yi = batas[i][1], xj = batas[j][0], yj = batas[j][1];
            if ((yi > lat) !== (yj > lat) && lng < (xj - xi) * (lat - yi) / ((yj - yi) || 1e-12) + xi) dalam = !dalam;
        }
        return dalam;
    }

    // ---------- Peta dasar (dipakai kedua mode) ----------
    function buatPeta(el, pusat) {
        const peta = L.map(el, { zoomControl: false, maxZoom: 18 }).setView(pusat, 14);
        L.control.zoom({ position: 'bottomright' }).addTo(peta);
        pasangGerakan(peta, el);

        const lapisanJalan = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18, className: 'ubin-peta', attribution: '&copy; OpenStreetMap',
        });
        const lapisanSatelit = L.layerGroup([
            L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                maxZoom: 18, className: 'ubin-satelit', attribution: '&copy; Esri, Maxar',
            }),
            L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Transportation/MapServer/tile/{z}/{y}/{x}', {
                maxZoom: 18, maxNativeZoom: 17, className: 'ubin-label',
            }),
        ]);

        // Konsumen: bawaan peta jalan (lebih mudah membaca nama jalan)
        let pilihan = 'jalan';
        try { pilihan = localStorage.getItem('hayu-lapisan-peta-konsumen') || 'jalan'; } catch (e) {}
        (pilihan === 'satelit' ? lapisanSatelit : lapisanJalan).addTo(peta);

        L.control.layers({ '🗺️ Peta': lapisanJalan, '🛰️ Satelit': lapisanSatelit }, null, { position: 'topright' }).addTo(peta);
        peta.on('baselayerchange', function (e) {
            try { localStorage.setItem('hayu-lapisan-peta-konsumen', e.layer === lapisanSatelit ? 'satelit' : 'jalan'); } catch (err) {}
        });

        // Wilayah layanan: garis biru Kabupaten Subang
        if (Array.isArray(window.BATAS_SUBANG)) {
            const batas = window.BATAS_SUBANG.map((t) => [t[1], t[0]]);
            L.polygon([[[-90, -360], [-90, 360], [90, 360], [90, -360]], batas], {
                stroke: false, fillColor: '#0b1220', fillOpacity: 0.3, interactive: false,
            }).addTo(peta);
            L.polygon(batas, { color: '#2f6fed', weight: 2.5, fill: false, interactive: false }).addTo(peta);
        }

        // Kalau gambar peta gagal dimuat (tidak ada internet), beri tahu
        let gagal = 0;
        const ubinGagal = function () {
            if (++gagal === 4) {
                const c = document.createElement('div');
                c.className = 'peta-catatan';
                c.textContent = 'Gambar peta butuh internet. Lokasi tetap bisa dipilih dari daftar.';
                el.appendChild(c);
            }
        };
        lapisanJalan.on('tileerror', ubinGagal);
        lapisanSatelit.eachLayer((l) => l.on('tileerror', ubinGagal));

        return peta;
    }

    // ---------- Touchpad (sama seperti peta driver) ----------
    // Usap 2 jari = geser peta · Cubit (pinch) di touchpad / Ctrl + scroll mouse = zoom
    function pasangGerakan(peta, el) {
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
            peta.fire('geserpengguna');
        }, { passive: false });
        peta.on('dragstart', function () { peta.fire('geserpengguna'); });
    }

    // ---------- Tombol titik fokus (sama seperti peta driver) ----------
    // ambilFokus() mengembalikan [lat, lng] yang difokuskan (atau Promise-nya), null kalau belum ada.
    // Saat aktif, peta mengikuti titik itu sampai pengguna menggeser peta sendiri.
    function pasangFokus(peta, ambilFokus, judul) {
        let tombol = null;
        const state = { ikuti: false };
        function atur(nilai) { state.ikuti = nilai; if (tombol) tombol.classList.toggle('aktif', nilai); }
        const Kontrol = L.Control.extend({
            options: { position: 'bottomright' },
            onAdd: function () {
                tombol = L.DomUtil.create('button', 'tombol-fokus');
                tombol.type = 'button';
                tombol.title = judul;
                tombol.setAttribute('aria-label', judul);
                tombol.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">'
                    + '<circle cx="12" cy="12" r="4"/><circle cx="12" cy="12" r="8.5"/>'
                    + '<line x1="12" y1="1" x2="12" y2="3.5"/><line x1="12" y1="20.5" x2="12" y2="23"/>'
                    + '<line x1="1" y1="12" x2="3.5" y2="12"/><line x1="20.5" y1="12" x2="23" y2="12"/></svg>';
                L.DomEvent.disableClickPropagation(tombol);
                L.DomEvent.on(tombol, 'click', async function () {
                    const titik = await ambilFokus();
                    if (!titik) return;
                    peta.setView(titik, Math.max(peta.getZoom(), 17), { animate: true });
                    atur(true);
                });
                return tombol;
            },
        });
        new Kontrol().addTo(peta);
        peta.on('geserpengguna', function () { atur(false); });
        return {
            // dipanggil saat titik yang diikuti bergerak (mis. motor driver)
            gerak: function (titik) { if (state.ikuti) peta.panTo(titik, { animate: false }); },
        };
    }

    // Lokasi konsumen dari GPS browser (titik biru), dipakai tombol fokus saat titik jemput belum dipilih
    function lokasiSaya(peta) {
        return new Promise(function (selesai) {
            if (!('geolocation' in navigator)) return selesai(null);
            navigator.geolocation.getCurrentPosition(function (p) {
                const titik = [p.coords.latitude, p.coords.longitude];
                if (!diSubang(titik[0], titik[1])) return selesai(null);
                if (!peta._titikSaya) {
                    peta._titikSaya = L.circleMarker(titik, { radius: 8, color: '#fff', weight: 3, fillColor: '#2f6fed', fillOpacity: 1 })
                        .addTo(peta).bindTooltip('Lokasimu sekarang');
                } else {
                    peta._titikSaya.setLatLng(titik);
                }
                selesai(titik);
            }, function () { selesai(null); }, { enableHighAccuracy: true, timeout: 8000, maximumAge: 30000 });
        });
    }

    const ikon = (isi, kelas) => L.divIcon({
        className: '',
        html: '<div class="pin ' + kelas + '">' + isi + '</div>',
        iconSize: [36, 36],
        iconAnchor: [18, 18],
        popupAnchor: [0, -18],
    });

    async function ambilRute(dari, ke) {
        const url = 'https://router.project-osrm.org/route/v1/driving/'
            + dari[1] + ',' + dari[0] + ';' + ke[1] + ',' + ke[0] + '?overview=full&geometries=geojson';
        try {
            const kontrol = new AbortController();
            const batas = setTimeout(() => kontrol.abort(), 6000);
            const res = await fetch(url, { signal: kontrol.signal });
            clearTimeout(batas);
            const json = await res.json();
            if (json.code !== 'Ok' || !json.routes.length) throw new Error('rute kosong');
            return { titik: json.routes[0].geometry.coordinates.map((c) => [c[1], c[0]]), meter: json.routes[0].distance, lewatJalan: true };
        } catch (e) {
            const titik = [];
            for (let i = 0; i <= 60; i++) titik.push([dari[0] + (ke[0] - dari[0]) * i / 60, dari[1] + (ke[1] - dari[1]) * i / 60]);
            return { titik: titik, meter: jarakMeter(dari, ke) * 1.3, lewatJalan: false };
        }
    }

    // =========================================================
    // MODE PILIH: memilih titik jemput (A) & tujuan (B)
    // opsi.onPilih(jenis, lat, lng)  dipanggil saat peta diketuk
    // =========================================================
    function pilih(el, data, opsi) {
        const peta = buatPeta(el, [data.pangkalan.lat, data.pangkalan.lng]);
        const penanda = { jemput: null, tujuan: null };
        let garis = null;
        pasangFokus(peta, async function () {
            if (penanda.jemput) return penanda.jemput.getLatLng();
            return (await lokasiSaya(peta)) || [data.pangkalan.lat, data.pangkalan.lng];
        }, 'Fokus ke titik jemput / lokasimu');

        function atur(jenis, lat, lng, nama) {
            const titik = [lat, lng];
            if (!penanda[jenis]) {
                const ik = jenis === 'jemput' ? ikon(data.layanan === 'food' ? '🛍️' : 'A', 'pin-jemput') : ikon('B', 'pin-tujuan');
                penanda[jenis] = L.marker(titik, { icon: ik, draggable: data.layanan !== 'food' || jenis === 'tujuan' }).addTo(peta);
                penanda[jenis].on('dragend', function (e) {
                    const p = e.target.getLatLng();
                    opsi.onPilih(jenis, p.lat, p.lng);
                });
            } else {
                penanda[jenis].setLatLng(titik);
            }
            penanda[jenis].bindPopup((jenis === 'jemput' ? (data.layanan === 'food' ? 'Restoran' : 'Jemput') : 'Tujuan') + ': ' + nama);
            gambarGaris();
        }

        // Rute A -> B menyusuri jalan raya (OSRM), seperti di aplikasi ojek online sungguhan
        let nomorRute = 0;
        function gambarGaris() {
            if (garis) { peta.removeLayer(garis); garis = null; }
            const a = penanda.jemput && penanda.jemput.getLatLng();
            const b = penanda.tujuan && penanda.tujuan.getLatLng();
            const nomor = ++nomorRute;
            if (a && b) {
                peta.fitBounds([a, b], { padding: [40, 40], maxZoom: 16 });
                if (opsi.onRute) opsi.onRute(null); // sedang mencari rute
                ambilRute([a.lat, a.lng], [b.lat, b.lng]).then(function (rute) {
                    if (nomor !== nomorRute) return; // titik sudah diganti lagi
                    garis = L.layerGroup([
                        // Garis putih di bawah supaya rute tetap jelas di peta satelit / mode malam
                        L.polyline(rute.titik, { color: '#ffffff', weight: 9, opacity: 0.9, lineJoin: 'round' }),
                        L.polyline(rute.titik, rute.lewatJalan
                            ? { color: '#00a85a', weight: 5, opacity: 1, lineJoin: 'round' }
                            : { color: '#00a85a', weight: 4, opacity: 0.8, dashArray: '8 8' }),
                    ]).addTo(peta);
                    peta.fitBounds(L.latLngBounds(rute.titik), { padding: [40, 40], maxZoom: 16 });
                    if (opsi.onRute) opsi.onRute(rute);
                });
            } else if (a || b) {
                peta.setView(a || b, Math.max(peta.getZoom(), 15));
            }
        }

        peta.on('click', function (e) {
            const jenis = opsi.titikAktif();
            if (!jenis) return;
            opsi.onPilih(jenis, e.latlng.lat, e.latlng.lng);
        });

        // Restoran sudah pasti (Beli Dong)
        if (data.resto) atur('jemput', data.resto.lat, data.resto.lng, data.resto.nama);

        // Driver di sekitar titik jemput (kalau belum dipilih: sekitar tengah peta)
        driverSekitar(peta, data, function () {
            if (penanda.jemput) { const p = penanda.jemput.getLatLng(); return [p.lat, p.lng]; }
            const c = peta.getCenter();
            return [c.lat, c.lng];
        });

        return { atur: atur, peta: peta };
    }

    // =========================================================
    // DRIVER DI SEKITAR: ikon motor driver yang sedang On Bid,
    // diperbarui tiap 8 detik dan bergerak halus kalau drivernya jalan
    // =========================================================
    function driverSekitar(peta, data, ambilPusat) {
        if (!data.urlDriverSekitar) return;
        const ikonJenis = data.ikonMotor || {};
        const penanda = {};   // id driver -> marker
        let sudahDiperlihatkan = false;

        // Kotak keterangan di pojok kiri atas peta
        let kotak = null;
        const Keterangan = L.Control.extend({
            options: { position: 'topleft' },
            onAdd: function () {
                kotak = L.DomUtil.create('div', 'info-driver-sekitar');
                kotak.textContent = '🛵 Mencari driver di sekitar…';
                L.DomEvent.disableClickPropagation(kotak);
                return kotak;
            },
        });
        new Keterangan().addTo(peta);

        function ikonDriver(jenis) {
            return L.divIcon({
                className: '',
                html: '<div class="pin-driver-sekitar">' + (ikonJenis[jenis] || ikonJenis.matic || '🛵') + '</div>',
                iconSize: [30, 30], iconAnchor: [15, 15],
            });
        }

        // Geser marker pelan-pelan ke posisi baru (seperti motor berjalan)
        function geserHalus(marker, ke) {
            const dari = marker.getLatLng();
            const mulai = performance.now();
            const lama = 1500;
            const el = marker.getElement && marker.getElement();
            if (el && Math.abs(ke[1] - dari.lng) > 1e-6) el.querySelector('.pin-driver-sekitar')?.classList.toggle('hadap-kiri', ke[1] < dari.lng);
            (function langkah(w) {
                const t = Math.min(1, (w - mulai) / lama);
                marker.setLatLng([dari.lat + (ke[0] - dari.lat) * t, dari.lng + (ke[1] - dari.lng) * t]);
                if (t < 1) requestAnimationFrame(langkah);
            })(mulai);
        }

        async function perbarui() {
            const [lat, lng] = ambilPusat();
            try {
                const res = await fetch(data.urlDriverSekitar + '?lat=' + lat.toFixed(5) + '&lng=' + lng.toFixed(5),
                    { headers: { 'Accept': 'application/json' } });
                if (!res.ok) throw new Error(res.status);
                const hasil = await res.json();
                const ada = {};
                hasil.driver.forEach(function (d) {
                    ada[d.id] = true;
                    const titik = [d.lat, d.lng];
                    if (!penanda[d.id]) {
                        penanda[d.id] = L.marker(titik, { icon: ikonDriver(d.jenis), interactive: false, keyboard: false }).addTo(peta);
                    } else {
                        geserHalus(penanda[d.id], titik);
                    }
                });
                Object.keys(penanda).forEach(function (id) {
                    if (!ada[id]) { peta.removeLayer(penanda[id]); delete penanda[id]; }
                });
                // Pertama kali: perlihatkan driver terdekat (maks. 3) di layar
                if (!sudahDiperlihatkan && hasil.driver.length) {
                    sudahDiperlihatkan = true;
                    const titik = [[lat, lng]].concat(hasil.driver.slice(0, 3).map((d) => [d.lat, d.lng]));
                    const batas = L.latLngBounds(titik);
                    if (!peta.getBounds().contains(batas)) peta.fitBounds(batas, { padding: [50, 50], maxZoom: 16 });
                }
                if (kotak) {
                    kotak.innerHTML = hasil.jumlah
                        ? '🛵 <b>' + hasil.jumlah + ' driver</b> di sekitar · terdekat ±' + hasil.terdekat_menit + ' menit'
                        : '🛵 Belum ada driver di sekitar. Pesan saja, order dicarikan otomatis.';
                    kotak.classList.toggle('kosong', !hasil.jumlah);
                }
            } catch (e) {
                if (kotak) kotak.textContent = '🛵 Info driver sekitar belum bisa dimuat.';
            }
            setTimeout(perbarui, 8000);
        }
        perbarui();
    }

    // =========================================================
    // MODE LACAK: rute + perkiraan posisi driver
    // =========================================================
    function lacak(el, data, info) {
        const tulis = (html) => { if (info) info.innerHTML = html; };
        const o = data.order;
        const jemput = [o.jemput.lat, o.jemput.lng];
        const tujuan = [o.tujuan.lat, o.tujuan.lng];
        const peta = buatPeta(el, jemput);

        L.marker(jemput, { icon: ikon(o.layanan === 'food' ? '🛍️' : 'A', 'pin-jemput') }).addTo(peta).bindPopup(o.label_jemput + ': ' + o.jemput.nama);
        L.marker(tujuan, { icon: ikon('B', 'pin-tujuan') }).addTo(peta).bindPopup('Tujuan: ' + o.tujuan.nama);
        peta.fitBounds([jemput, tujuan], { padding: [40, 40], maxZoom: 16 });
        let motor = null;
        const fokus = pasangFokus(peta, function () {
            return motor ? motor.getLatLng() : jemput;
        }, 'Fokus ke posisi driver');

        // Garis rute jemput -> tujuan
        ambilRute(jemput, tujuan).then(function (rute) {
            L.polyline(rute.titik, { color: '#ffffff', weight: 9, opacity: 0.85, lineJoin: 'round' }).addTo(peta);
            L.polyline(rute.titik, { color: '#00a85a', weight: 5, opacity: o.status === 'dalam_perjalanan' ? 1 : 0.6, lineJoin: 'round' }).addTo(peta);
            peta.fitBounds(L.latLngBounds(rute.titik), { padding: [40, 40], maxZoom: 16 });
        });

        const sedangJalan = (o.status === 'menuju_jemput' || o.status === 'dalam_perjalanan') && data.ikonMotor;
        if (!sedangJalan) return { posisiAsli: function () {} };

        // Perkiraan posisi driver: dihitung dari waktu status terakhir berubah,
        // dengan kecepatan animasi yang sama seperti di aplikasi driver.
        const dari = o.status === 'menuju_jemput' ? [data.pangkalan.lat, data.pangkalan.lng] : jemput;
        const ke = o.status === 'menuju_jemput' ? jemput : tujuan;
        motor = L.marker(dari, {
            zIndexOffset: 1000,
            icon: L.divIcon({
                className: '',
                html: '<div class="pin-saya"><span class="label-saya">Driver</span><div class="badan-saya">' + data.ikonMotor + '</div></div>',
                iconSize: [46, 46], iconAnchor: [23, 23],
            }),
        }).addTo(peta);

        // Begitu posisi asli driver diterima dari server, perkiraan berhenti & motor mengikuti posisi asli
        let pakaiAsli = false;
        const target = o.status === 'menuju_jemput' ? (o.layanan === 'food' ? 'restoran' : (o.layanan === 'send' ? 'lokasi ambil barang' : 'lokasimu')) : 'tujuan';
        function posisiAsli(lat, lng, jarakTemu) {
            const pertama = !pakaiAsli;
            pakaiAsli = true;
            const dariPos = motor.getLatLng();
            const mulaiGeser = performance.now();
            (function geser(w) {
                const t = pertama ? 1 : Math.min(1, (w - mulaiGeser) / 1500);
                motor.setLatLng([dariPos.lat + (lat - dariPos.lat) * t, dariPos.lng + (lng - dariPos.lng) * t]);
                fokus.gerak(motor.getLatLng());
                if (t < 1) requestAnimationFrame(geser);
            })(mulaiGeser);
            if (jarakTemu !== undefined && jarakTemu !== null) {
                tulis(jarakTemu <= 60
                    ? '📍 <strong>Driver sudah tiba</strong> di ' + target + '.'
                    : '🛵 Driver menuju ' + target + ' · ±' + (jarakTemu < 1000 ? jarakTemu + ' m' : (jarakTemu / 1000).toFixed(1).replace('.', ',') + ' km') + ' lagi');
            }
        }

        ambilRute(dari, ke).then(function (rute) {
            const titik = rute.titik;
            const kumulatif = [0];
            for (let i = 1; i < titik.length; i++) kumulatif.push(kumulatif[i - 1] + jarakMeter(titik[i - 1], titik[i]));
            const total = kumulatif[kumulatif.length - 1] || 1;
            const durasi = Math.min(45000, Math.max(15000, rute.meter / 1000 * 12000));
            const mulai = data.mulai || Date.now();

            function langkah() {
                if (pakaiAsli) return;
                const progres = Math.min(1, Math.max(0, (Date.now() - mulai) / durasi));
                const jarak = progres * total;
                let i = 1;
                while (i < kumulatif.length - 1 && kumulatif[i] < jarak) i++;
                const ruas = kumulatif[i] - kumulatif[i - 1] || 1;
                const t = Math.min(1, Math.max(0, (jarak - kumulatif[i - 1]) / ruas));
                motor.setLatLng([
                    titik[i - 1][0] + (titik[i][0] - titik[i - 1][0]) * t,
                    titik[i - 1][1] + (titik[i][1] - titik[i - 1][1]) * t,
                ]);
                fokus.gerak(motor.getLatLng());

                const sisa = (total - jarak) * (rute.meter / total);
                if (progres < 1) {
                    tulis('🛵 Driver menuju ' + target + ' · ±' + (sisa / 1000).toFixed(1).replace('.', ',') + ' km lagi');
                    requestAnimationFrame(langkah);
                } else {
                    tulis('📍 Driver sudah dekat ' + target + '.');
                }
            }
            requestAnimationFrame(langkah);
        });

        return { posisiAsli: posisiAsli };
    }

    return { pilih: pilih, lacak: lacak, jarakMeter: jarakMeter, perkiraanKm: perkiraanKm, hitungOngkos: hitungOngkos, rupiah: rupiah, diSubang: diSubang };
})();
