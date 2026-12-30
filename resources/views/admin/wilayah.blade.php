@extends('layouts.admin')

@section('judul', 'Wilayah Layanan')

@section('isi')
    <div class="dua-panel">
        <div class="kartu">
            <div class="judul-kartu"><h2>🗺️ {{ $namaWilayah }}</h2><small class="pudar">{{ count($peta['titik']) }} tempat populer · {{ count($peta['restoran']) }} restoran</small></div>
            <div id="peta-wilayah" class="peta-admin" style="height:460px" data-peta='@json($peta)'></div>
            <small class="pudar">🔵 Garis biru = batas layanan. 📍 tempat populer · 🟢 tempat tambahan admin · 🍽️ restoran Beli Dong. <b>Ketuk peta</b> untuk memilih titik tempat baru.</small>

            {{-- Area layanan: seluruh kabupaten atau satu kecamatan --}}
            <div class="mt" id="kontrol-area" style="border-top:1px solid var(--garis, #2a3a30); padding-top:10px">
                <p class="mb-0">
                    <b>Area layanan:</b> {{ $namaWilayah }}
                    <span class="status-akun aktif">{{ $areaKhusus ? 'satu kecamatan' : 'seluruh kabupaten' }}</span>
                </p>
                <small class="pudar">Order hanya diterima kalau titik jemput dan tujuan ada di dalam garis biru.</small>

                <form method="POST" action="{{ route('admin.wilayah.simpan') }}" class="form-admin mt" id="form-area">
                    @csrf
                    <div class="penuh">
                        <label for="kecamatan">Ubah area: ketik nama kecamatan</label>
                        <div style="display:flex; gap:6px; flex-wrap:wrap">
                            <input type="text" id="kecamatan" name="kecamatan" list="daftar-kecamatan" maxlength="60" required autocomplete="off"
                                   value="{{ old('kecamatan') }}" placeholder="mis. Pagaden" style="flex:1; min-width:160px">
                            <button type="submit" class="tombol kecil">Terapkan</button>
                        </div>
                        <datalist id="daftar-kecamatan">
                            @foreach (array_keys($kecamatan) as $k)
                                <option value="{{ $k }}"></option>
                            @endforeach
                        </datalist>
                        <small class="pudar" id="info-area">Pilih dari {{ count($kecamatan) }} kecamatan. Batasnya tampil dulu di peta (garis oranye) sebelum diterapkan.</small>
                        @error('kecamatan') <div class="error">{{ $message }}</div> @enderror
                    </div>
                </form>
                @if ($areaKhusus)
                    <form method="POST" action="{{ route('admin.wilayah.kembalikan') }}" class="mt" onsubmit="return confirm('Kembalikan area layanan ke seluruh Kabupaten Subang?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="tombol abu kecil">↩️ Kembalikan ke seluruh Kabupaten Subang</button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Tambah tempat --}}
        <div class="kartu" id="tambah-tempat">
            <div class="judul-kartu"><h2>➕ Tambah tempat</h2></div>
            <form method="POST" action="{{ route('admin.tempat.simpan') }}" class="form-admin" id="form-tempat">
                @csrf
                <div class="penuh">
                    <label for="cari-tempat">1. Cari di peta <span class="pudar">(opsional)</span></label>
                    <div style="display:flex; gap:6px">
                        <input type="search" id="cari-tempat" placeholder="mis. RSUD Subang, Masjid Agung" autocomplete="off">
                        <button type="button" class="tombol abu kecil" id="tombol-cari">Cari</button>
                    </div>
                    <div id="hasil-cari" class="hasil-cari-admin"></div>
                </div>
                <div class="penuh">
                    <label>2. Titik di peta</label>
                    <div id="info-titik" class="isi-keluhan" style="margin:0">👆 Ketuk lokasi tempatnya di peta sebelah kiri.</div>
                    <input type="hidden" name="lat" id="lat" value="{{ old('lat') }}">
                    <input type="hidden" name="lng" id="lng" value="{{ old('lng') }}">
                    @error('lat') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="penuh">
                    <label for="nama">3. Nama tempat</label>
                    <input type="text" id="nama" name="nama" value="{{ old('nama') }}" maxlength="100" required placeholder="mis. RSUD Subang">
                    @error('nama') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="penuh">
                    <label for="alamat">Alamat singkat <span class="pudar">(opsional)</span></label>
                    <input type="text" id="alamat" name="alamat" value="{{ old('alamat') }}" maxlength="150" placeholder="mis. Jl. Brigjen Katamso No. 37, Dangdeur">
                </div>
                <div class="penuh">
                    <label for="kategori">Kategori</label>
                    <select id="kategori" name="kategori">
                        @foreach (\App\Models\Tempat::KATEGORI as $k)
                            <option value="{{ $k }}" @selected(old('kategori', 'Umum') === $k)>{{ $k }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="penuh"><button type="submit" class="tombol">Simpan tempat</button></div>
            </form>
            <p class="kecil-pudar mt">Tempat baru langsung muncul di pilihan & pencarian alamat konsumen (bertanda ⭐), tanpa mengubah kode.</p>
        </div>
    </div>

    <div class="dua-sama mt">
        <div class="kartu">
            <div class="judul-kartu"><h2>📍 Tempat populer</h2><small class="pudar">urut dari paling sering dipakai</small></div>
            <table class="tabel-admin">
                <thead><tr><th>Tempat</th><th class="angka">Dipakai</th><th></th></tr></thead>
                @foreach ($titik as $t)
                    <tr>
                        <td><b>{{ \Illuminate\Support\Str::before($t['nama'], ',') }}</b>
                            @if ($t['id']) <span class="status-akun aktif">{{ $t['kategori'] }}</span> @endif
                            <br><small class="kecil-pudar">{{ str_contains($t['nama'], ',') ? \Illuminate\Support\Str::after($t['nama'], ', ') : '' }}</small></td>
                        <td class="angka">{{ $t['dipakai'] }}×</td>
                        <td class="ringkas">
                            @if ($t['id'])
                                <form method="POST" action="{{ route('admin.tempat.hapus', $t['id']) }}" onsubmit="return confirm('Hapus tempat ini dari daftar?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="tombol abu kecil">Hapus</button>
                                </form>
                            @else
                                <small class="kecil-pudar" title="Tempat bawaan di config/lokasi.php">bawaan</small>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
        <div>
            <div class="kartu">
                <div class="judul-kartu"><h2>🍽️ Restoran Beli Dong</h2><a href="{{ route('admin.restoran.index') }}" class="tautan-kecil">Kelola restoran →</a></div>
                <table class="tabel-admin">
                    <thead><tr><th>Restoran</th><th class="angka">Menu</th><th class="angka">Pesanan</th></tr></thead>
                    @foreach ($restoran as $r)
                        <tr><td><b>{{ \Illuminate\Support\Str::before($r['nama'], ',') }}</b><br><small class="kecil-pudar">{{ isset($r['sumber']) ? 'Harga: '.$r['sumber'] : 'Harga perkiraan' }}</small></td>
                            <td class="angka">{{ count($r['menu'] ?? []) }}</td><td class="angka">{{ $r['dipakai'] }}</td></tr>
                    @endforeach
                </table>
            </div>
            <div class="kartu">
                <div class="judul-kartu"><h2>⚙️ Aturan wilayah</h2></div>
                <dl class="daftar-info">
                    <dt>Area layanan</dt><dd>{{ $namaWilayah }}{{ $areaKhusus ? ', Kabupaten Subang' : ', Jawa Barat' }}</dd>
                    <dt>Jarak jemput maks.</dt><dd>{{ $radius }} km dari posisi driver</dd>
                    <dt>Notifikasi dekat</dt><dd>{{ config('hayu.jarak_notif_dekat_m') }} m ("driver sudah dekat")</dd>
                    <dt>Notifikasi tiba</dt><dd>{{ config('hayu.jarak_notif_tiba_m') }} m ("driver sudah tiba")</dd>
                </dl>
            </div>
        </div>
    </div>
@endsection

@include('admin._leaflet')
@push('script')
    <script>
        (function () {
            const el = document.getElementById('peta-wilayah');
            if (!el || !window.L) return;
            const d = JSON.parse(el.dataset.peta);
            const peta = window.petaAdmin(el, [d.pusat.lat, d.pusat.lng], 12);
            d.titik.forEach((t) => L.marker([t.lat, t.lng], { icon: window.pinAdmin('📍', t.baru ? '#1f9254' : '#ffffff') }).addTo(peta).bindPopup(t.nama));
            d.restoran.forEach((r) => L.marker([r.lat, r.lng], { icon: window.pinAdmin('🍽️', '#f08c00') }).addTo(peta).bindPopup(r.nama));
            const batas = (window.BATAS_SUBANG || []).map((t) => [t[1], t[0]]);
            if (batas.length) peta.fitBounds(batas, { padding: [10, 10] });

            // ---------- Pilih titik tempat baru ----------
            const lat = document.getElementById('lat');
            const lng = document.getElementById('lng');
            const info = document.getElementById('info-titik');
            const nama = document.getElementById('nama');
            const alamat = document.getElementById('alamat');
            let penanda = null;

            function diSubang(y, x) { // ray casting pada area layanan aktif
                const p = window.BATAS_SUBANG || [];
                if (!p.length) return true;
                let dalam = false;
                for (let i = 0, j = p.length - 1; i < p.length; j = i++) {
                    if (((p[i][1] > y) !== (p[j][1] > y)) && (x < (p[j][0] - p[i][0]) * (y - p[i][1]) / (p[j][1] - p[i][1]) + p[i][0])) dalam = !dalam;
                }
                return dalam;
            }

            function pilih(y, x, zoom) {
                if (!diSubang(y, x)) { info.innerHTML = '⚠️ Titik itu di luar area layanan. Pilih di dalam garis biru.'; return; }
                lat.value = y.toFixed(7); lng.value = x.toFixed(7);
                if (!penanda) {
                    penanda = L.marker([y, x], { draggable: true, icon: window.pinAdmin('➕', '#2f6fed') }).addTo(peta);
                    penanda.on('dragend', () => { const p = penanda.getLatLng(); pilih(p.lat, p.lng); });
                } else penanda.setLatLng([y, x]);
                if (zoom) peta.setView([y, x], 17);
                info.innerHTML = '✅ Titik dipilih: ' + y.toFixed(5) + ', ' + x.toFixed(5) + ' <small class="pudar">(penanda biru bisa digeser)</small>';
            }
            peta.on('click', (e) => pilih(e.latlng.lat, e.latlng.lng));
            if (lat.value && lng.value) pilih(+lat.value, +lng.value, true);

            // ---------- Ubah area layanan: ketik nama kecamatan, batasnya langsung tampil ----------
            const semuaKecamatan = @json($kecamatan);
            const inputKec = document.getElementById('kecamatan');
            const infoArea = document.getElementById('info-area');
            const infoAwal = infoArea.textContent;
            const rapikan = (t) => t.toLowerCase().replace(/^\s*(kecamatan|kec)\b\.?/, '').replace(/[^a-z]/g, '');
            let pratinjau = null;
            function tampilkanKecamatan() {
                if (pratinjau) { pratinjau.remove(); pratinjau = null; }
                const cari = rapikan(inputKec.value);
                const namaKec = Object.keys(semuaKecamatan).find((n) => rapikan(n) === cari);
                if (!namaKec) { infoArea.textContent = infoAwal; return; }
                pratinjau = L.polygon(semuaKecamatan[namaKec].map((t) => [t[1], t[0]]), {
                    color: '#e8590c', weight: 3, dashArray: '6 4', fillColor: '#e8590c', fillOpacity: 0.12, interactive: false,
                }).addTo(peta);
                peta.fitBounds(pratinjau.getBounds(), { padding: [20, 20], animate: false });
                infoArea.textContent = 'Garis oranye = Kecamatan ' + namaKec + '. Klik Terapkan untuk memakainya.';
            }
            inputKec.addEventListener('input', tampilkanKecamatan);
            if (inputKec.value) tampilkanKecamatan();

            // ---------- Cari tempat di OpenStreetMap ----------
            const kotak = document.getElementById('cari-tempat');
            const hasil = document.getElementById('hasil-cari');
            async function cari() {
                const q = kotak.value.trim();
                if (q.length < 3) return;
                hasil.innerHTML = '<small class="pudar">Mencari…</small>';
                try {
                    const r = await fetch(d.cariUrl + '?limit=6&bbox=107.52,-6.82,107.93,-6.17&q=' + encodeURIComponent(/subang/i.test(q) ? q : q + ' Subang'));
                    const j = await r.json();
                    const daftar = (j.features || []).filter((f) => diSubang(f.geometry.coordinates[1], f.geometry.coordinates[0]));
                    hasil.innerHTML = daftar.length ? '' : '<small class="pudar">Tidak ketemu. Ketuk langsung di peta saja.</small>';
                    daftar.forEach((f) => {
                        const p = f.properties || {};
                        const ket = [p.street, p.district || p.locality, p.city].filter(Boolean).join(', ');
                        const b = document.createElement('button');
                        b.type = 'button';
                        b.className = 'baris-ringkas';
                        b.innerHTML = '<span class="tengah"><b></b><small></small></span>';
                        b.querySelector('b').textContent = p.name || p.street || 'Tanpa nama';
                        b.querySelector('small').textContent = ket;
                        b.onclick = () => {
                            pilih(f.geometry.coordinates[1], f.geometry.coordinates[0], true);
                            if (!nama.value) nama.value = p.name || '';
                            if (!alamat.value) alamat.value = ket.slice(0, 150);
                            hasil.innerHTML = '';
                        };
                        hasil.appendChild(b);
                    });
                } catch (e) { hasil.innerHTML = '<small class="pudar">Pencarian butuh internet. Ketuk langsung di peta.</small>'; }
            }
            document.getElementById('tombol-cari').onclick = cari;
            kotak.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); cari(); } });
        })();
    </script>
@endpush
