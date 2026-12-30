{{-- Pilih titik di peta (cari OpenStreetMap / ketuk peta). Variabel: $lat, $lng (nilai awal), $isiNama (id input nama, opsional), $isiAlamat (id input alamat, opsional), $seKabupaten (true = boleh di seluruh kabupaten walau area layanan sedang dibatasi) --}}
<div class="pilih-titik-admin">
    <div style="display:flex; gap:6px; margin-bottom:6px">
        <input type="search" id="cari-titik" placeholder="Cari di peta, mis. Bakso Pa Kumis Subang" autocomplete="off" style="flex:1">
        <button type="button" class="tombol abu kecil" id="tombol-cari-titik">Cari</button>
    </div>
    <div id="hasil-cari-titik" class="hasil-cari-admin"></div>
    <div id="peta-titik" class="peta-admin" style="height:300px"></div>
    <div id="info-titik" class="kecil-pudar" style="margin-top:6px">👆 Ketuk lokasinya di peta. Penanda bisa digeser supaya pas.</div>
    <input type="hidden" name="lat" id="lat" value="{{ $lat }}">
    <input type="hidden" name="lng" id="lng" value="{{ $lng }}">
    @error('lat') <div class="error">{{ $message }}</div> @enderror
</div>

@include('admin._leaflet')
@push('script')
    <script>
        (function () {
            const el = document.getElementById('peta-titik');
            if (!el || !window.L) return;
            const pusat = @json(config('lokasi.pangkalan'));
            const peta = window.petaAdmin(el, [pusat.lat, pusat.lng], 14);
            const lat = document.getElementById('lat'), lng = document.getElementById('lng'), info = document.getElementById('info-titik');
            const isiNama = document.getElementById(@json($isiNama ?? '')), isiAlamat = document.getElementById(@json($isiAlamat ?? ''));
            let penanda = null;

            function diSubang(y, x) {
                const p = {{ ($seKabupaten ?? false) ? 'window.BATAS_KABUPATEN' : 'window.BATAS_SUBANG' }} || [];
                if (!p.length) return true;
                let dalam = false;
                for (let i = 0, j = p.length - 1; i < p.length; j = i++) {
                    if (((p[i][1] > y) !== (p[j][1] > y)) && (x < (p[j][0] - p[i][0]) * (y - p[i][1]) / (p[j][1] - p[i][1]) + p[i][0])) dalam = !dalam;
                }
                return dalam;
            }
            function pilih(y, x, zoom) {
                if (!diSubang(y, x)) { info.innerHTML = '⚠️ Titik itu di luar {{ ($seKabupaten ?? false) ? 'Kabupaten Subang' : 'area layanan (garis biru)' }}.'; return; }
                lat.value = y.toFixed(7); lng.value = x.toFixed(7);
                if (!penanda) {
                    penanda = L.marker([y, x], { draggable: true, icon: window.pinAdmin('🍽️', '#f08c00') }).addTo(peta);
                    penanda.on('dragend', () => { const p = penanda.getLatLng(); pilih(p.lat, p.lng); });
                } else penanda.setLatLng([y, x]);
                if (zoom) peta.setView([y, x], 17);
                info.innerHTML = '✅ Titik: ' + y.toFixed(5) + ', ' + x.toFixed(5) + ' (penanda bisa digeser)';
            }
            peta.on('click', (e) => pilih(e.latlng.lat, e.latlng.lng));
            if (lat.value && lng.value) pilih(+lat.value, +lng.value, true);

            const kotak = document.getElementById('cari-titik'), hasil = document.getElementById('hasil-cari-titik');
            async function cari() {
                const q = kotak.value.trim();
                if (q.length < 3) return;
                hasil.innerHTML = '<small class="pudar">Mencari…</small>';
                try {
                    const r = await fetch('https://photon.komoot.io/api/?limit=6&bbox=107.52,-6.82,107.93,-6.17&q=' + encodeURIComponent(/subang/i.test(q) ? q : q + ' Subang'));
                    const daftar = ((await r.json()).features || []).filter((f) => diSubang(f.geometry.coordinates[1], f.geometry.coordinates[0]));
                    hasil.innerHTML = daftar.length ? '' : '<small class="pudar">Tidak ketemu. Ketuk langsung di peta saja.</small>';
                    daftar.forEach((f) => {
                        const p = f.properties || {};
                        const ket = [p.street, p.district || p.locality, p.city].filter(Boolean).join(', ');
                        const b = document.createElement('button');
                        b.type = 'button'; b.className = 'baris-ringkas';
                        b.innerHTML = '<span class="tengah"><b></b><small></small></span>';
                        b.querySelector('b').textContent = p.name || p.street || 'Tanpa nama';
                        b.querySelector('small').textContent = ket;
                        b.onclick = () => {
                            pilih(f.geometry.coordinates[1], f.geometry.coordinates[0], true);
                            if (isiNama && !isiNama.value) isiNama.value = p.name || '';
                            if (isiAlamat && !isiAlamat.value) isiAlamat.value = ket.slice(0, 150);
                            hasil.innerHTML = '';
                        };
                        hasil.appendChild(b);
                    });
                } catch (e) { hasil.innerHTML = '<small class="pudar">Pencarian butuh internet. Ketuk langsung di peta.</small>'; }
            }
            document.getElementById('tombol-cari-titik').onclick = cari;
            kotak.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); cari(); } });
        })();
    </script>
@endpush
