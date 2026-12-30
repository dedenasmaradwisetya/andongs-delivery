@extends('layouts.admin')

@section('judul', 'Keuangan')

@php($rp = fn ($n) => \App\Models\Order::rupiah($n))

@section('isi')
    <form method="GET" class="saring">
        <div>
            <label for="bulan">Bulan</label>
            <select id="bulan" name="bulan" onchange="this.form.submit()">
                @foreach ($pilihanBulan as $b)
                    <option value="{{ $b->format('Y-m') }}" @selected($b->isSameMonth($bulan))>{{ $b->translatedFormat('F Y') }}</option>
                @endforeach
            </select>
        </div>
        <a href="{{ route('admin.laporan.unduh', ['jenis' => 'keuangan', 'bulan' => $bulan->format('Y-m')]) }}" class="tombol garis kecil">⬇️ Unduh transaksi (Excel/CSV)</a>
    </form>

    <div class="grid-angka">
        <div class="kotak-angka"><small>Order selesai</small><b>{{ $ringkasan['order'] }}</b><span class="ket">💵 {{ $ringkasan['tunai'] }} tunai · 🟠 {{ $ringkasan['shopeepay'] }} ShopeePay · 🔳 {{ $ringkasan['qris'] }} QRIS</span></div>
        <div class="kotak-angka biru"><small>Total ongkos</small><b>{{ $rp($ringkasan['ongkos']) }}</b><span class="ket">80% untuk driver: {{ $rp($ringkasan['bagianDriver']) }}</span></div>
        <div class="kotak-angka kuning"><small>Komisi aplikasi (20%)</small><b>{{ $rp($ringkasan['komisi']) }}</b></div>
        <div class="kotak-angka oranye"><small>Voucher ditanggung Andong’s</small><b>−{{ $rp($ringkasan['voucher']) }}</b></div>
        <div class="kotak-angka {{ $ringkasan['bersih'] < 0 ? 'merah' : '' }}"><small>Pendapatan bersih Andong’s</small><b>{{ $rp($ringkasan['bersih']) }}</b><span class="ket">komisi − voucher</span></div>
        <div class="kotak-angka biru"><small>Penjualan makanan & belanja (Beli Dong)</small><b>{{ $rp($ringkasan['makanan']) }}</b><span class="ket">dibayar ke mitra usaha</span></div>
    </div>

    <div class="dua-panel">
        <div class="kartu">
            <div class="judul-kartu">
                <h2>📒 Mutasi saldo driver · {{ $bulan->translatedFormat('F Y') }}</h2>
                <form method="GET">
                    <input type="hidden" name="bulan" value="{{ $bulan->format('Y-m') }}">
                    <select name="jenis" onchange="this.form.submit()" class="pilih-kecil">
                        <option value="">Semua jenis</option>
                        @foreach (\App\Models\TransaksiSaldo::JENIS as $kode => $j)
                            <option value="{{ $kode }}" @selected($jenis === $kode)>{{ $j['ikon'] }} {{ $j['label'] }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            <div class="bungkus-tabel">
                <table class="tabel-admin">
                    <thead><tr><th>Waktu</th><th>Driver</th><th>Keterangan</th><th class="angka">Jumlah</th><th class="angka">Saldo akhir</th></tr></thead>
                    <tbody>
                        @forelse ($daftar as $t)
                            <tr>
                                <td class="ringkas kecil-pudar">{{ $t->created_at->translatedFormat('d M, H:i') }}</td>
                                <td>@if ($t->user)<a href="{{ route('admin.driver.show', $t->user) }}">{{ $t->user->name }}</a>@endif</td>
                                <td><small>{{ $t->ikon() }} {{ $t->keterangan }}</small></td>
                                <td class="angka" style="color: {{ $t->masuk() ? 'var(--hijau-tua)' : 'var(--merah)' }}">{{ $t->jumlahBertanda() }}</td>
                                <td class="angka">{{ $rp($t->saldo_akhir) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="pudar">Belum ada transaksi di bulan ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @include('admin._halaman', ['data' => $daftar])
        </div>

        <div>
            <div class="kartu">
                <div class="judul-kartu"><h2>🧮 Rekap per jenis</h2></div>
                <table class="tabel-admin">
                    @foreach (\App\Models\TransaksiSaldo::JENIS as $kode => $j)
                        @php($r = $perJenis->get($kode))
                        <tr>
                            <td>{{ $j['ikon'] }} {{ $j['label'] }}<br><small class="kecil-pudar">{{ $r->jumlah ?? 0 }} transaksi</small></td>
                            <td class="angka">{{ $rp(abs($r->total ?? 0)) }}</td>
                        </tr>
                    @endforeach
                </table>
            </div>

            <div class="kartu">
                <div class="judul-kartu"><h2>💳 Saldo ShopeePay driver</h2><b>{{ $rp($saldoDriver['total']) }}</b></div>
                <p class="kecil-pudar">Total saldo seluruh driver saat ini. Driver dengan saldo menipis tidak bisa menerima order tunai (potongan 20% diambil dari saldo).</p>
                @forelse ($saldoDriver['menipis'] as $d)
                    <a href="{{ route('admin.driver.show', $d->user_id) }}" class="baris-ringkas">
                        <span class="tengah"><b>{{ $d->user?->name }}</b><small>{{ $d->plat_nomor }}</small></span>
                        <b style="color: var(--merah)">{{ $rp($d->saldo) }}</b>
                    </a>
                @empty
                    <p class="pudar mb-0">Semua saldo driver aman.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
