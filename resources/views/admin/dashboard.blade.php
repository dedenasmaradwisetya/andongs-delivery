@extends('layouts.admin')

@section('judul', 'Beranda Admin')

@php($rp = fn ($n) => \App\Models\Order::rupiah($n))

@section('isi')
    {{-- Angka penting hari ini --}}
    <div class="grid-angka">
        <a href="{{ route('admin.pesanan.index', ['tanggal' => today()->toDateString()]) }}" class="kotak-angka">
            <small>Pesanan hari ini</small><b>{{ $angka['orderHariIni'] }}</b>
            <span class="ket">{{ $angka['selesaiHariIni'] }} selesai</span>
        </a>
        <a href="{{ route('admin.pesanan.index', ['status' => 'berjalan']) }}" class="kotak-angka biru">
            <small>Pesanan berjalan</small><b>{{ $angka['orderBerjalan'] }}</b>
            <span class="ket">{{ $angka['mencari'] }} masih mencari driver</span>
        </a>
        <a href="{{ route('admin.keuangan') }}" class="kotak-angka kuning">
            <small>Komisi aplikasi hari ini</small><b>{{ $rp($angka['komisiHariIni']) }}</b>
            <span class="ket">Bulan ini {{ $rp($angka['komisiBulanIni']) }}</span>
        </a>
        <a href="{{ route('admin.driver.index', ['status' => 'online']) }}" class="kotak-angka">
            <small>Driver On Bid</small><b>{{ $angka['driverOnBid'] }} <span class="kecil-pudar">/ {{ $angka['driver'] }}</span></b>
            <span class="ket">dari seluruh mitra driver</span>
        </a>
        <a href="{{ route('admin.konsumen.index') }}" class="kotak-angka biru">
            <small>Konsumen</small><b>{{ $angka['konsumen'] }}</b>
            <span class="ket">+{{ $angka['konsumenBaru'] }} dalam 7 hari</span>
        </a>
        <a href="{{ route('admin.verifikasi.index') }}" class="kotak-angka {{ $angka['verifikasi'] ? 'oranye' : '' }}">
            <small>Menunggu verifikasi</small><b>{{ $angka['verifikasi'] }}</b>
            <span class="ket">driver baru</span>
        </a>
        <a href="{{ route('admin.keluhan.index') }}" class="kotak-angka {{ $angka['keluhanBaru'] ? 'merah' : '' }}">
            <small>Keluhan baru</small><b>{{ $angka['keluhanBaru'] }}</b>
            <span class="ket">belum ditanggapi</span>
        </a>
    </div>

    <div class="dua-panel">
        {{-- Peta langsung --}}
        <div class="kartu">
            <div class="judul-kartu">
                <h2>🗺️ Peta langsung</h2>
                <small class="pudar" id="info-peta">Memuat…</small>
            </div>
            <div id="peta-admin" class="peta-admin" data-peta='@json($peta)'></div>
            <small class="pudar">🟢 driver On Bid · 🔵 driver sedang antar · 🟠 pesanan mencari driver. Diperbarui tiap 10 detik.</small>
        </div>

        {{-- Grafik 7 hari --}}
        <div class="kartu">
            <div class="judul-kartu"><h2>📈 Pesanan selesai 7 hari</h2></div>
            @php($maks = max(1, $grafik->max('jumlah')))
            <div class="grafik">
                @foreach ($grafik as $g)
                    <div class="kol {{ $g['tanggal']->isToday() ? 'hari-ini' : '' }}" title="{{ $g['jumlah'] }} order · komisi {{ $rp($g['komisi']) }}">
                        <div class="batang" style="height: {{ max(2, $g['jumlah'] / $maks * 100) }}%"><span>{{ $g['jumlah'] }}</span></div>
                        <div class="tgl">{{ $g['tanggal']->isToday() ? 'Hari ini' : $g['tanggal']->translatedFormat('D d') }}</div>
                    </div>
                @endforeach
            </div>
            <small class="pudar">Komisi 7 hari: <b>{{ $rp($grafik->sum('komisi')) }}</b></small>
        </div>
    </div>

    <div class="dua-sama mt">
        <div class="kartu">
            <div class="judul-kartu">
                <h2>🧾 Pesanan berjalan</h2>
                <a href="{{ route('admin.pesanan.index', ['status' => 'berjalan']) }}" class="tautan-kecil">Semua →</a>
            </div>
            @forelse ($orderBerjalan as $o)
                <a href="{{ route('admin.pesanan.show', $o) }}" class="baris-ringkas">
                    <span class="lencana {{ $o->layanan }}">{{ $o->ikonLayanan() }} {{ $o->namaLayanan() }}</span>
                    <span class="tengah"><b>{{ $o->kode }}</b><small>{{ $o->konsumen?->name }} → {{ $o->driver?->name ?? 'belum ada driver' }}</small></span>
                    <small class="pudar">{{ $o->labelStatus() }}</small>
                </a>
            @empty
                <p class="pudar mb-0">Tidak ada pesanan yang sedang berjalan.</p>
            @endforelse
        </div>

        <div class="kartu">
            <div class="judul-kartu">
                <h2>📣 Keluhan baru</h2>
                <a href="{{ route('admin.keluhan.index') }}" class="tautan-kecil">Semua →</a>
            </div>
            @forelse ($keluhanBaru as $k)
                <a href="{{ route('admin.keluhan.show', $k) }}" class="baris-ringkas">
                    <span class="lencana abu">{{ $k->pelapor?->role === 'driver' ? '🛵 Driver' : '🙋 Konsumen' }}</span>
                    <span class="tengah"><b>{{ $k->kategori }}</b><small>{{ $k->pelapor?->name }} · {{ $k->created_at->diffForHumans() }}</small></span>
                </a>
            @empty
                <p class="pudar mb-0">Tidak ada keluhan baru. Mantap!</p>
            @endforelse
        </div>
    </div>
@endsection

@include('admin._leaflet')
@push('script')
    <script>
        (function () {
            const el = document.getElementById('peta-admin');
            if (!el || !window.L) return;
            const data = JSON.parse(el.dataset.peta);
            const peta = window.petaAdmin(el, [data.pusat.lat, data.pusat.lng], 13);
            const lapisan = L.layerGroup().addTo(peta);
            const info = document.getElementById('info-peta');
            async function muat() {
                try {
                    const r = await fetch(data.url, { headers: { Accept: 'application/json' } });
                    const d = await r.json();
                    lapisan.clearLayers();
                    d.driver.forEach(function (x) {
                        L.marker([x.lat, x.lng], { icon: window.pinAdmin('🛵', x.sibuk ? '#2f6fed' : '#1f9254') }).addTo(lapisan)
                            .bindPopup('<b>' + x.nama + '</b><br>' + x.plat + (x.sibuk ? '<br>Sedang antar order' : '<br>Siap terima order') + '<br><a href="' + x.url + '">Detail driver →</a>');
                    });
                    d.order.forEach(function (x) {
                        L.marker([x.lat, x.lng], { icon: window.pinAdmin(x.ikon, '#f08c00') }).addTo(lapisan)
                            .bindPopup('<b>' + x.kode + '</b> · ' + x.layanan + '<br>' + x.alamat + '<br><a href="' + x.url + '">Detail pesanan →</a>');
                    });
                    info.textContent = d.driver.length + ' driver · ' + d.order.length + ' pesanan mencari';
                } catch (e) { info.textContent = 'Peta belum bisa dimuat'; }
            }
            muat();
            setInterval(muat, 10000);
        })();
    </script>
@endpush
