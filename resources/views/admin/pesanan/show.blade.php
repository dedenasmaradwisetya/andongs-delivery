@extends('layouts.admin')

@section('judul', 'Pesanan '.$order->kode)

@php($rp = fn ($n) => \App\Models\Order::rupiah($n))
@php($waktu = fn ($t) => $t ? $t->translatedFormat('d M Y, H:i') : '–')

@section('isi')
    <p><a href="{{ route('admin.pesanan.index') }}" class="tautan-kecil">← Pesanan</a></p>

    <div class="dua-panel">
        <div>
            <div class="kartu">
                <div class="judul-kartu">
                    <h2><span class="lencana {{ $order->layanan }}">{{ $order->ikonLayanan() }} {{ $order->namaLayanan() }}</span> {{ $order->kode }}</h2>
                    <span class="status-akun {{ $order->status === 'selesai' ? 'aktif' : ($order->status === 'dibatalkan' ? 'nonaktif' : 'biru') }}">{{ $order->labelStatus() }}</span>
                </div>
                <dl class="daftar-info">
                    <dt>Konsumen</dt>
                    <dd>@if ($order->konsumen) <a href="{{ route('admin.konsumen.show', $order->konsumen) }}">{{ $order->konsumen->name }}</a> · {{ $order->konsumen->no_hp }} @else – @endif</dd>
                    <dt>Driver</dt>
                    <dd>@if ($order->driver) <a href="{{ route('admin.driver.show', $order->driver) }}">{{ $order->driver->name }}</a> · {{ $order->driver->driver?->plat_nomor }} @else Belum ada @endif</dd>
                    <dt>{{ $order->labelJemput() }}</dt><dd>{{ $order->alamat_jemput }}@if ($order->patokan_jemput)<br><small class="pudar">Patokan: {{ $order->patokan_jemput }}</small>@endif</dd>
                    <dt>Tujuan</dt><dd>{{ $order->alamat_tujuan }}@if ($order->patokan_tujuan)<br><small class="pudar">Patokan: {{ $order->patokan_tujuan }}</small>@endif</dd>
                    @if ($order->detail)<dt>{{ $order->labelDetail() }}</dt><dd style="white-space:pre-line">{{ $order->detail }}</dd>@endif
                    @if ($order->nama_penerima)<dt>Penerima</dt><dd>{{ $order->nama_penerima }} · {{ $order->hp_penerima }}</dd>@endif
                    <dt>Jarak</dt><dd>{{ str_replace('.', ',', $order->jarak_km) }} km</dd>
                    <dt>Chat</dt><dd>{{ $jumlahChat }} pesan</dd>
                </dl>
            </div>

            @if ($peta)
                <div class="kartu"><div id="peta-pesanan" class="peta-admin" style="height:280px" data-peta='@json($peta)'></div></div>
            @endif

            <div class="kartu">
                <div class="judul-kartu"><h2>⏱️ Riwayat waktu</h2></div>
                <dl class="daftar-info">
                    <dt>Dipesan</dt><dd>{{ $waktu($order->created_at) }}</dd>
                    <dt>Diterima driver</dt><dd>{{ $waktu($order->diterima_at) }}</dd>
                    <dt>Driver berangkat</dt><dd>{{ $waktu($order->berangkat_at) }}</dd>
                    <dt>Selesai</dt><dd>{{ $waktu($order->selesai_at) }}</dd>
                    @if ($order->status === 'dibatalkan')
                        <dt>Dibatalkan</dt><dd>{{ $waktu($order->dibatalkan_at) }}{{ $order->dibatalkan_oleh ? ' oleh '.$order->dibatalkan_oleh : '' }}</dd>
                        @if ($order->catatan_admin)<dt>Catatan admin</dt><dd>{{ $order->catatan_admin }}</dd>@endif
                    @endif
                </dl>
                @if ($pembatalan->isNotEmpty())
                    <p class="kecil-pudar mt">Pernah dibatalkan driver (lalu dicarikan driver lain):</p>
                    @foreach ($pembatalan as $p)
                        <small>• {{ $p->driver?->name }}: {{ $p->alasan }}{{ $p->catatan ? ' – '.$p->catatan : '' }} ({{ $waktu($p->created_at) }})</small><br>
                    @endforeach
                @endif
            </div>
        </div>

        <div>
            <div class="kartu">
                <div class="judul-kartu"><h2>💳 Pembayaran</h2><span>{{ $order->labelBayar() }}</span></div>
                <dl class="daftar-info">
                    <dt>Ongkos</dt><dd>{{ $rp($order->ongkos) }}</dd>
                    @if ($order->harga_makanan)<dt>Harga {{ $order->sebutan('barang') }}</dt><dd>{{ $rp($order->harga_makanan) }}</dd>@endif
                    @if ($order->hemat_promo)<dt>Hemat promo {{ $order->sebutan('tempat') }}</dt><dd>−{{ $rp($order->hemat_promo) }} (sudah termasuk)</dd>@endif
                    @if ($order->pakaiVoucher())<dt>Voucher {{ $order->kode_voucher }}</dt><dd>−{{ $rp($order->diskon_voucher) }} <small class="pudar">(didanai Andong’s)</small></dd>@endif
                    <dt>Dibayar konsumen</dt><dd>{{ $rp($order->totalBayar()) }}</dd>
                    @if ($order->metode_bayar === 'qris')
                        <dt>Status QRIS</dt><dd>{{ $order->dibayar_at ? 'Lunas '.$order->dibayar_at->translatedFormat('d M Y, H:i') : 'Belum dibayar' }} <small class="pudar">(simulasi)</small></dd>
                    @endif
                    <dt>Bagian driver</dt><dd>{{ $rp($order->pendapatanDriver()) }}</dd>
                    <dt>Komisi aplikasi</dt><dd>{{ $rp($order->potonganAplikasi()) }}</dd>
                </dl>
            </div>

            @if ($order->rating)
                <div class="kartu">
                    <div class="judul-kartu"><h2>⭐ Penilaian</h2><b>{{ str_repeat('★', $order->rating) }}{{ str_repeat('☆', 5 - $order->rating) }}</b></div>
                    @if ($order->ulasan)<p class="isi-keluhan mb-0">{{ $order->ulasan }}</p>@endif
                </div>
            @endif

            @if ($keluhan->isNotEmpty())
                <div class="kartu">
                    <div class="judul-kartu"><h2>📣 Keluhan</h2></div>
                    @foreach ($keluhan as $k)
                        <a href="{{ route('admin.keluhan.show', $k) }}" class="baris-ringkas">
                            <span class="tengah"><b>{{ $k->kategori }}</b><small>{{ $k->pelapor?->name }}</small></span>
                            <small>{{ $k->labelStatus() }}</small>
                        </a>
                    @endforeach
                </div>
            @endif

            @if ($bisaDibatalkan)
                <div class="kartu" style="border-left: 4px solid var(--merah)">
                    <div class="judul-kartu"><h2>⛔ Batalkan pesanan</h2></div>
                    <p class="kecil-pudar">Untuk pesanan macet, mis. driver tidak bergerak atau tidak bisa dihubungi. Belum ada saldo yang berpindah, jadi tidak ada uang yang perlu dikembalikan.</p>
                    <form method="POST" action="{{ route('admin.pesanan.batal', $order) }}" class="form-admin">
                        @csrf
                        <div class="penuh">
                            <label for="catatan">Alasan</label>
                            <input type="text" id="catatan" name="catatan" maxlength="200" required placeholder="mis. driver tidak bergerak 30 menit, pemesan minta dibatalkan">
                        </div>
                        <div class="penuh"><button type="submit" class="tombol merah kecil">Batalkan pesanan</button></div>
                    </form>
                </div>
            @endif
        </div>
    </div>
@endsection

@if ($peta)
    @include('admin._leaflet')
    @push('script')
        <script>
            (function () {
                const el = document.getElementById('peta-pesanan');
                if (!el || !window.L) return;
                const d = JSON.parse(el.dataset.peta);
                const peta = window.petaAdmin(el, d.jemput, 14);
                L.marker(d.jemput, { icon: window.pinAdmin('A', '#1f9254') }).addTo(peta).bindPopup('Jemput');
                L.marker(d.tujuan, { icon: window.pinAdmin('B', '#f08c00') }).addTo(peta).bindPopup('Tujuan');
                peta.fitBounds([d.jemput, d.tujuan], { padding: [40, 40] });
                // Rute lewat jalan (butuh internet)
                fetch('https://router.project-osrm.org/route/v1/driving/' + d.jemput[1] + ',' + d.jemput[0] + ';' + d.tujuan[1] + ',' + d.tujuan[0] + '?overview=full&geometries=geojson')
                    .then((r) => r.json())
                    .then((j) => {
                        const garis = j.routes && j.routes[0] ? j.routes[0].geometry.coordinates.map((c) => [c[1], c[0]]) : [d.jemput, d.tujuan];
                        L.polyline(garis, { color: '#1f9254', weight: 5 }).addTo(peta);
                    })
                    .catch(() => L.polyline([d.jemput, d.tujuan], { color: '#1f9254', weight: 3, dashArray: '8 8' }).addTo(peta));
            })();
        </script>
    @endpush
@endif
