/* Form pemesanan konsumen: pilih lokasi, hitung tarif, atur jumlah menu. */
(function () {
    const form = document.getElementById('form-pesan');
    const el = document.getElementById('peta');
    if (!form || !el) return;

    const data = JSON.parse(el.dataset.peta);
    const H = window.HayuPeta;
    const info = document.getElementById('peta-info');
    const kotak = {};
    form.querySelectorAll('.pilih-lokasi').forEach((k) => { kotak[k.dataset.jenis] = k; });

    let ruteJalan = null;  // rute dari OSRM (jarak sungguhan lewat jalan)
    let titikAktif = null; // 'jemput' / 'tujuan' yang sedang ditandai lewat peta
    let peta = null;

    // ---------- Isi kolom lokasi ----------
    function ambilTitik(jenis) {
        if (jenis === 'jemput' && data.resto) return [data.resto.lat, data.resto.lng];
        const k = kotak[jenis];
        if (!k) return null;
        const lat = parseFloat(k.querySelector('.isi-lat').value);
        const lng = parseFloat(k.querySelector('.isi-lng').value);
        return isNaN(lat) || isNaN(lng) ? null : [lat, lng];
    }

    function isiLokasi(jenis, lat, lng, nama, dariPeta) {
        const k = kotak[jenis];
        k.querySelector('.isi-lat').value = lat.toFixed(7);
        k.querySelector('.isi-lng').value = lng.toFixed(7);
        const alamat = k.querySelector('.isi-alamat');
        // Kolom alamat hanya ditampilkan untuk titik dari peta (bisa diketik ulang)
        alamat.hidden = !dariPeta;
        if (nama) alamat.value = nama;
        alamat.dataset.otomatis = dariPeta ? '1' : '';
        if (peta) peta.atur(jenis, lat, lng, alamat.value || 'Titik di peta');

        if (!H.diSubang(lat, lng)) {
            tulisInfo('⚠️ Titik itu di luar area layanan. Andong’s saat ini melayani ' + (window.NAMA_WILAYAH || 'Kabupaten Subang') + ' (garis biru).');
        } else if (dariPeta) {
            tulisInfo('✅ Titik ' + (jenis === 'jemput' ? 'jemput' : 'tujuan') + ' ditandai. Geser penanda kalau kurang pas.');
        }
        hitung();
    }

    // Titik dari peta: cari nama jalannya (butuh internet), kalau gagal pakai koordinat
    async function namaDariPeta(jenis, lat, lng) {
        const cadangan = 'Titik di peta (' + lat.toFixed(5) + ', ' + lng.toFixed(5) + ')';
        isiLokasi(jenis, lat, lng, cadangan, true);
        try {
            const kontrol = new AbortController();
            const batas = setTimeout(() => kontrol.abort(), 5000);
            const res = await fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&zoom=18&accept-language=id&lat=' + lat + '&lon=' + lng, { signal: kontrol.signal });
            clearTimeout(batas);
            const json = await res.json();
            const a = json.address || {};
            const bagian = [a.road, a.neighbourhood || a.hamlet || a.village || a.suburb, a.town || a.city || a.county].filter(Boolean);
            const alamat = kotak[jenis].querySelector('.isi-alamat');
            // Jangan timpa kalau pengguna sudah mengetik sendiri
            if (bagian.length && alamat.dataset.otomatis === '1' && alamat.value === cadangan) {
                alamat.value = bagian.join(', ').slice(0, 255);
                if (peta) peta.atur(jenis, lat, lng, alamat.value);
            }
        } catch (e) { /* tanpa internet: tetap pakai koordinat */ }
    }

    function tulisInfo(html) { if (info) info.innerHTML = html; }

    // ---------- Cari tempat dengan mengetik (mis. "SMA 1") ----------
    // 1) daftar tempat Andong’s Delivery, 2) OpenStreetMap lewat Photon (butuh internet), hanya di Kab. Subang
    function rapikan(t) {
        return (t || '').toLowerCase()
            .replace(/\bsma\s*negeri\b|\bsman\b/g, 'sma').replace(/\bsmp\s*negeri\b|\bsmpn\b/g, 'smp')
            .replace(/\bsd\s*negeri\b|\bsdn\b/g, 'sd').replace(/\bsmk\s*negeri\b|\bsmkn\b/g, 'smk')
            .replace(/[^a-z0-9 ]/g, ' ').replace(/\s+/g, ' ').trim();
    }
    const cacheCari = {};
    async function cariOnline(kata) {
        const q = /subang/i.test(kata) ? kata : kata + ' Subang';
        if (cacheCari[q]) return cacheCari[q];
        const kontrol = new AbortController();
        const batas = setTimeout(() => kontrol.abort(), 6000);
        const res = await fetch('https://photon.komoot.io/api/?limit=8&lat=-6.57&lon=107.76&bbox=107.52,-6.82,107.93,-6.17&q='
            + encodeURIComponent(q), { signal: kontrol.signal });
        clearTimeout(batas);
        const json = await res.json();
        const hasil = (json.features || []).map(function (f) {
            const p = f.properties || {};
            const [lng, lat] = f.geometry.coordinates;
            const nama = p.name || p.street;
            if (!nama) return null;
            const ket = [p.name ? p.street : null, p.district || p.locality, p.city || p.county]
                .filter((x, i, a) => x && a.indexOf(x) === i && x !== nama).join(', ');
            return { nama: nama, ket: ket, lat: lat, lng: lng };
        }).filter((h) => h && H.diSubang(h.lat, h.lng));
        cacheCari[q] = hasil;
        return hasil;
    }

    Object.keys(kotak).forEach(function (jenis) {
        const k = kotak[jenis];
        const input = k.querySelector('.cari-tempat');
        const daftar = k.querySelector('.saran-tempat');
        const pilih = k.querySelector('.pilih-preset');
        if (!input || !daftar) return;
        let jeda = null, urutan = 0;

        function tampil(hasil, sedangCari) {
            daftar.innerHTML = '';
            hasil.forEach(function (h) {
                const li = document.createElement('li');
                li.setAttribute('role', 'option');
                li.innerHTML = '<span class="ikon-saran">' + (h.lokal ? '⭐' : '📍') + '</span><span><b></b><small></small></span>';
                li.querySelector('b').textContent = h.nama;
                li.querySelector('small').textContent = h.ket || '';
                li.addEventListener('click', function () {
                    const alamat = h.ket ? h.nama + ', ' + h.ket : h.nama;
                    if (h.lokal) {
                        pilih.value = h.indeks;
                        isiLokasi(jenis, h.lat, h.lng, h.namaPenuh, false);
                    } else {
                        pilih.value = '';
                        isiLokasi(jenis, h.lat, h.lng, alamat.slice(0, 255), true);
                        tulisInfo('✅ ' + (jenis === 'jemput' ? 'Titik jemput' : 'Tujuan') + ': <strong>' + h.nama + '</strong>. Cek penanda di peta, geser kalau kurang pas.');
                    }
                    k.querySelector('.petunjuk-peta').hidden = true;
                    titikAktif = null;
                    input.value = h.nama;
                    daftar.hidden = true;
                });
                daftar.appendChild(li);
            });
            if (sedangCari) {
                const li = document.createElement('li');
                li.className = 'saran-info';
                li.textContent = 'Mencari di peta…';
                daftar.appendChild(li);
            } else if (!hasil.length) {
                const li = document.createElement('li');
                li.className = 'saran-info';
                li.textContent = 'Tempat tidak ditemukan. Coba kata lain, pilih dari daftar, atau tandai di peta.';
                daftar.appendChild(li);
            }
            daftar.hidden = false;
        }

        input.addEventListener('input', function () {
            clearTimeout(jeda);
            const kata = input.value.trim();
            if (kata.length < 2) { daftar.hidden = true; return; }
            const kunci = rapikan(kata).split(' ');
            const lokal = Array.from(pilih.options).filter((o) => o.dataset.lat).filter(function (o) {
                const nama = rapikan(o.dataset.nama);
                return kunci.every((kk) => nama.includes(kk));
            }).slice(0, 4).map(function (o) {
                const [nama, ...sisa] = o.dataset.nama.split(', ');
                return { lokal: true, indeks: o.value, nama: nama, ket: sisa.join(', '), namaPenuh: o.dataset.nama,
                    lat: parseFloat(o.dataset.lat), lng: parseFloat(o.dataset.lng) };
            });
            tampil(lokal, true);
            const nomor = ++urutan;
            jeda = setTimeout(async function () {
                let online = [];
                try { online = await cariOnline(kata); } catch (e) { /* tanpa internet: hasil lokal saja */ }
                if (nomor !== urutan) return; // sudah diketik ulang
                const sudah = lokal.map((h) => rapikan(h.nama));
                tampil(lokal.concat(online.filter((h) => !sudah.includes(rapikan(h.nama)))).slice(0, 8), false);
            }, 450);
        });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { // jangan kirim form, pilih hasil pertama
                e.preventDefault();
                const pertama = daftar.querySelector('li[role=option]');
                if (pertama && !daftar.hidden) pertama.click();
            }
        });
        document.addEventListener('click', function (e) {
            if (!k.querySelector('.cari-tempat-bungkus').contains(e.target)) daftar.hidden = true;
        });
    });

    // ---------- Pilihan tempat (dropdown) ----------
    Object.keys(kotak).forEach(function (jenis) {
        const k = kotak[jenis];
        const pilih = k.querySelector('.pilih-preset');
        const petunjuk = k.querySelector('.petunjuk-peta');

        pilih.addEventListener('change', function () {
            const opsi = pilih.selectedOptions[0];
            petunjuk.hidden = true;
            if (pilih.value === 'peta') {
                titikAktif = jenis;
                petunjuk.hidden = false;
                tulisInfo('👆 Ketuk peta untuk menandai <strong>' + (jenis === 'jemput' ? 'titik jemput' : 'tujuan') + '</strong>.');
                el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }
            if (!pilih.value) return;
            titikAktif = null;
            isiLokasi(jenis, parseFloat(opsi.dataset.lat), parseFloat(opsi.dataset.lng), opsi.dataset.nama, false);
        });

        const alamat = k.querySelector('.isi-alamat');
        alamat.addEventListener('input', function () { this.dataset.otomatis = ''; });

        // Setelah error validasi: titik dari peta (tidak ada di daftar) -> pilih "Tandai di peta"
        if (alamat.value && !pilih.value) {
            pilih.value = 'peta';
            alamat.hidden = false;
        } else if (pilih.value && pilih.value !== 'peta') {
            alamat.hidden = true;
        }
    });

    // ---------- Peta ----------
    if (window.L) {
        peta = H.pilih(el, data, {
            titikAktif: function () {
                // Belum memilih apa pun: ketukan pertama untuk jemput, berikutnya untuk tujuan
                if (titikAktif) return titikAktif;
                if (kotak.jemput && !ambilTitik('jemput')) return 'jemput';
                if (!ambilTitik('tujuan')) return 'tujuan';
                return null;
            },
            onRute: function (rute) {
                // Jarak sungguhan lewat jalan dipakai untuk ongkos (server tetap memeriksa)
                ruteJalan = rute && rute.lewatJalan ? rute : null;
                const isian = form.querySelector('[name=jarak_jalan]');
                // dibulatkan sama persis dengan yang tampil di layar supaya ongkos di server sama
                if (isian) isian.value = ruteJalan ? (Math.round(ruteJalan.meter / 100) / 10).toFixed(1) : '';
                if (rute === null) tulisInfo('🧭 Mencari rute lewat jalan&hellip;');
                else tulisInfo(rute.lewatJalan
                    ? '🛵 Rute lewat jalan: <strong>' + (rute.meter / 1000).toFixed(1).replace('.', ',') + ' km</strong> · ±'
                        + Math.max(1, Math.round(rute.meter / 1000 / 25 * 60)) + ' menit'
                    : '⚠️ Rute jalan butuh internet, jarak memakai perkiraan.');
                hitung();
            },
            onPilih: function (jenis, lat, lng) {
                const pilih = kotak[jenis].querySelector('.pilih-preset');
                pilih.value = 'peta';
                kotak[jenis].querySelector('.petunjuk-peta').hidden = false;
                namaDariPeta(jenis, lat, lng);
                // Setelah jemput ditandai, ketukan berikutnya untuk tujuan
                if (titikAktif === 'jemput' && !ambilTitik('tujuan')) titikAktif = 'tujuan';
            },
        });
        // Tampilkan kembali titik yang sudah terisi (misalnya setelah error validasi)
        ['jemput', 'tujuan'].forEach(function (jenis) {
            const t = kotak[jenis] && ambilTitik(jenis);
            if (t) peta.atur(jenis, t[0], t[1], kotak[jenis].querySelector('.isi-alamat').value);
        });
    } else {
        tulisInfo('⚠️ Peta tidak bisa dimuat. Pilih lokasi dari daftar.');
    }

    // ---------- Jumlah menu (Beli Dong) ----------
    form.querySelectorAll('.atur-jumlah').forEach(function (atur) {
        const input = atur.querySelector('input');
        const ubah = function (n) {
            input.value = Math.min(20, Math.max(0, (parseInt(input.value, 10) || 0) + n));
            atur.classList.toggle('ada', parseInt(input.value, 10) > 0);
            hitung();
        };
        atur.querySelector('.kurang').addEventListener('click', () => ubah(-1));
        atur.querySelector('.tambah').addEventListener('click', () => ubah(1));
        input.addEventListener('input', () => ubah(0));
        atur.classList.toggle('ada', parseInt(input.value, 10) > 0);
    });

    // ---------- Ringkasan biaya ----------
    const r = (id) => document.getElementById(id);
    // Perkiraan potongan voucher (aturan sama dengan App\Support\Voucher di server)
    const inputVoucher = document.getElementById('voucher');
    function hitungVoucher(ongkos, makanan) {
        const kode = (inputVoucher ? inputVoucher.value : '').trim().toUpperCase();
        if (!kode) return { diskon: 0, pesan: '' };
        const v = (data.voucher || {})[kode];
        if (!v) return { diskon: 0, pesan: 'Kode voucher tidak ditemukan.', salah: true };
        if (v.layanan.indexOf(data.layanan) === -1) return { diskon: 0, pesan: 'Voucher ini tidak berlaku untuk layanan ini.', salah: true };
        const dasar = v.jenis === 'makanan' ? makanan : ongkos;
        if (ongkos === null && v.jenis === 'ongkos') return { diskon: 0, pesan: 'Pilih lokasi dulu untuk menghitung potongan.' };
        if (dasar < v.min) return { diskon: 0, pesan: 'Butuh minimal ' + (v.jenis === 'makanan' ? 'belanja makanan ' : 'ongkos ') + H.rupiah(v.min) + '.', salah: true };
        let diskon = v.persen > 0 ? Math.floor(dasar * v.persen / 100) : v.nominal;
        diskon = Math.min(diskon, v.maks > 0 ? v.maks : Infinity, dasar); // maks 0 = tanpa batas
        return { diskon: diskon, kode: kode, pesan: '✅ ' + v.judul + ': hemat ' + H.rupiah(diskon) };
    }
    if (inputVoucher) {
        inputVoucher.addEventListener('input', () => hitung());
        document.querySelectorAll('.chip-voucher').forEach(function (chip) {
            chip.addEventListener('click', function () { inputVoucher.value = chip.dataset.kode; hitung(); });
        });
    }
    function tampilkanVoucher(ongkos, makanan, hematPromo) {
        const hasil = hitungVoucher(ongkos, makanan);
        const pesan = r('pesan-voucher');
        if (pesan) { pesan.textContent = hasil.pesan; pesan.classList.toggle('salah', !!hasil.salah); }
        if (r('baris-voucher')) {
            r('baris-voucher').hidden = !hasil.diskon;
            r('r-kode-voucher').textContent = hasil.kode || '';
            r('r-voucher').textContent = '−' + H.rupiah(hasil.diskon);
        }
        return hasil.diskon;
    }

    function hitung() {
        let makanan = 0, hematPromo = 0;
        form.querySelectorAll('.atur-jumlah').forEach(function (atur) {
            const qty = parseInt(atur.querySelector('input').value, 10) || 0;
            const harga = parseInt(atur.dataset.harga, 10);
            makanan += qty * harga;
            hematPromo += qty * (parseInt(atur.dataset.coret || harga, 10) - harga);
        });
        if (r('r-makanan')) r('r-makanan').textContent = H.rupiah(makanan);
        if (r('baris-hemat')) {
            r('baris-hemat').hidden = !hematPromo;
            r('r-hemat').textContent = '−' + H.rupiah(hematPromo);
        }

        const a = ambilTitik('jemput');
        const b = ambilTitik('tujuan');
        if (!a || !b) {
            r('r-jarak').textContent = '–';
            r('r-ongkos').textContent = '–';
            r('r-total').textContent = makanan ? H.rupiah(makanan) + ' + ongkos' : '–';
            if (r('r-total-awal')) r('r-total-awal').hidden = true;
            tampilkanVoucher(null, makanan, hematPromo);
            return;
        }
        const lewatJalan = ruteJalan && Math.abs(ruteJalan.titik[0][0] - a[0]) < 0.01;
        const km = lewatJalan ? Math.max(0.5, Math.round(ruteJalan.meter / 100) / 10) : H.perkiraanKm(a, b);
        let ongkos = H.hitungOngkos(km, data.tarif);
        // Pesanan kedua yang searah: satu rute bersama pesanan pertama (rumus sama dengan Order::ongkosGabungan di server)
        const g = data.gabung;
        const infoGabung = r('info-gabung');
        if (g) {
            const kmAmbil = H.perkiraanKm(g.jemput, a);
            const kmTujuan = H.jarakMeter(g.tujuan, b) >= 150 ? H.perkiraanKm(g.tujuan, b) : 0;
            const gabungan = H.hitungOngkos(kmAmbil + km + kmTujuan, data.tarif) + g.tambah;
            const normal = ongkos;
            ongkos = Math.min(normal, Math.max(g.tambah, gabungan - g.ongkos));
            if (infoGabung) {
                infoGabung.hidden = false;
                infoGabung.textContent = '🛵 Searah dengan pesanan ' + g.kode + ': ongkos digabung satu kali antar'
                    + (normal > ongkos ? ', hemat ' + H.rupiah(normal - ongkos) + '.' : '.');
            }
        } else if (infoGabung) {
            infoGabung.hidden = true;
        }
        r('r-jarak').textContent = km.toFixed(1).replace('.', ',') + ' km' + (lewatJalan ? ' (lewat jalan)' : ' (perkiraan)');
        r('r-ongkos').textContent = H.rupiah(ongkos);
        const diskon = tampilkanVoucher(ongkos, makanan, hematPromo);
        // Total sebelum potongan (harga normal + ongkos) dicoret, total sesudah potongan ditampilkan
        const sebelum = ongkos + makanan + hematPromo;
        const sesudah = Math.max(0, ongkos + makanan - diskon);
        r('r-total').textContent = H.rupiah(sesudah);
        if (r('r-total-awal')) {
            r('r-total-awal').hidden = sebelum === sesudah;
            r('r-total-awal').textContent = H.rupiah(sebelum);
        }
    }
    hitung();

    // ---------- Cek sebelum kirim ----------
    form.addEventListener('submit', function (e) {
        const kurang = [];
        if (kotak.jemput && !ambilTitik('jemput')) kurang.push('lokasi jemput');
        if (!ambilTitik('tujuan')) kurang.push('lokasi tujuan');
        if (form.querySelector('.atur-jumlah') && ![...form.querySelectorAll('.atur-jumlah input')].some((i) => parseInt(i.value, 10) > 0)) {
            kurang.push('minimal 1 menu');
        }
        if (kurang.length) {
            e.preventDefault();
            alert('Lengkapi dulu: ' + kurang.join(', ') + '.');
            return;
        }
        const tombol = document.getElementById('tombol-pesan');
        tombol.disabled = true;
        tombol.textContent = 'Memesan…';
    });
})();
