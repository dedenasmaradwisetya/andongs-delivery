@extends('layouts.admin')

@section('judul', 'Laporan')

@php($rp = fn ($n) => \App\Models\Order::rupiah($n))
@php($periode = ['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString()])

@section('isi')
    <div class="kartu">
        <form method="GET" class="saring mb-0">
            <div><label for="dari">Dari</label><input type="date" id="dari" name="dari" value="{{ $periode['dari'] }}"></div>
            <div><label for="sampai">Sampai</label><input type="date" id="sampai" name="sampai" value="{{ $periode['sampai'] }}"></div>
            <button type="submit" class="tombol kecil">Tampilkan</button>
            <a href="{{ route('admin.laporan', ['dari' => now()->startOfMonth()->toDateString(), 'sampai' => today()->toDateString()]) }}" class="tombol abu kecil">Bulan ini</a>
            <a href="{{ route('admin.laporan', ['dari' => today()->subDays(6)->toDateString(), 'sampai' => today()->toDateString()]) }}" class="tombol abu kecil">7 hari</a>
        </form>
        <div class="aksi-baris mt">
            <span class="kecil-pudar" style="align-self:center">⬇️ Unduh untuk Excel:</span>
            <a href="{{ route('admin.laporan.unduh', ['jenis' => 'pesanan'] + $periode) }}" class="tombol garis kecil">Pesanan periode ini</a>
            <a href="{{ route('admin.laporan.unduh', ['jenis' => 'driver']) }}" class="tombol garis kecil">Data driver</a>
            <a href="{{ route('admin.laporan.unduh', ['jenis' => 'konsumen']) }}" class="tombol garis kecil">Data konsumen</a>
        </div>
    </div>

    <h2 style="font-size:16px">{{ $dari->translatedFormat('d M Y') }} – {{ $sampai->translatedFormat('d M Y') }}</h2>
    <div class="grid-angka">
        <div class="kotak-angka"><small>Pesanan masuk</small><b>{{ $ringkasan['pesanan'] }}</b><span class="ket">{{ $ringkasan['konsumenAktif'] }} konsumen memesan</span></div>
        <div class="kotak-angka biru"><small>Selesai</small><b>{{ $ringkasan['selesai'] }}</b>
            <span class="ket">{{ $ringkasan['pesanan'] ? round($ringkasan['selesai'] / $ringkasan['pesanan'] * 100) : 0 }}% dari pesanan</span></div>
        <div class="kotak-angka oranye"><small>Dibatalkan</small><b>{{ $ringkasan['batal'] }}</b></div>
        <div class="kotak-angka kuning"><small>Komisi aplikasi</small><b>{{ $rp($ringkasan['komisi']) }}</b><span class="ket">dari ongkos {{ $rp($ringkasan['ongkos']) }}</span></div>
        <div class="kotak-angka"><small>Rata-rata rating</small><b>{{ $ringkasan['rating'] ? '⭐ '.str_replace('.', ',', $ringkasan['rating']) : '–' }}</b></div>
        <div class="kotak-angka biru"><small>Pengguna baru</small><b>{{ $ringkasan['konsumenBaru'] }} <span class="kecil-pudar">konsumen</span></b><span class="ket">{{ $ringkasan['driverBaru'] }} driver baru</span></div>
    </div>

    <div class="kartu">
        <div class="judul-kartu"><h2>📈 Pesanan per hari</h2><small class="pudar">hijau = selesai, abu = semua pesanan</small></div>
        @php($maks = max(1, $hari->max('jumlah')))
        <div class="grafik" style="gap: {{ $hari->count() > 20 ? 2 : 8 }}px">
            @foreach ($hari as $h)
                <div class="kol" title="{{ $h['tanggal']->translatedFormat('d M') }}: {{ $h['jumlah'] }} pesanan, {{ $h['selesai'] }} selesai">
                    <div class="batang" style="height: {{ max(2, $h['jumlah'] / $maks * 100) }}%; background: var(--abu); display:flex; align-items:flex-end">
                        <div style="width:100%; height: {{ $h['jumlah'] ? $h['selesai'] / $h['jumlah'] * 100 : 0 }}%; background: var(--hijau); border-radius: 6px 6px 0 0"></div>
                        @if ($hari->count() <= 14) <span>{{ $h['jumlah'] }}</span> @endif
                    </div>
                    <div class="tgl">{{ $hari->count() <= 14 || $h['tanggal']->day % 5 === 1 ? $h['tanggal']->format('d/m') : '' }}</div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="dua-sama">
        <div class="kartu">
            <div class="judul-kartu"><h2>🛵 Per layanan</h2></div>
            <table class="tabel-admin">
                <thead><tr><th>Layanan</th><th class="angka">Pesanan</th><th class="angka">Selesai</th><th class="angka">Ongkos</th></tr></thead>
                @foreach ($perLayanan as $kode => $l)
                    <tr><td><span class="lencana {{ $kode }}">{{ $l['ikon'] }} {{ $l['nama'] }}</span></td>
                        <td class="angka">{{ $l['jumlah'] }}</td><td class="angka">{{ $l['selesai'] }}</td><td class="angka">{{ $rp($l['ongkos']) }}</td></tr>
                @endforeach
            </table>
        </div>

        <div class="kartu">
            <div class="judul-kartu"><h2>🏆 Driver terbaik</h2></div>
            <table class="tabel-admin">
                <thead><tr><th>Driver</th><th class="angka">Selesai</th><th class="angka">Pendapatan</th><th class="angka">Rating</th></tr></thead>
                @forelse ($driverTerbaik as $i => $u)
                    <tr><td>{{ ['🥇', '🥈', '🥉', '4.', '5.'][$loop->index] }} <a href="{{ route('admin.driver.show', $u) }}">{{ $u->name }}</a></td>
                        <td class="angka">{{ $u->selesai }}</td><td class="angka">{{ $rp(round(($u->ongkos ?? 0) * \App\Models\Order::BAGIAN_DRIVER)) }}</td>
                        <td class="angka">{{ $u->rating ? number_format($u->rating, 1, ',', '') : '–' }}</td></tr>
                @empty
                    <tr><td colspan="4" class="pudar">Belum ada order selesai di periode ini.</td></tr>
                @endforelse
            </table>
        </div>

        <div class="kartu">
            <div class="judul-kartu"><h2>📍 Titik jemput paling ramai</h2></div>
            @forelse ($tempatRamai as $t)
                <div class="baris-ringkas"><span class="tengah"><b>{{ \Illuminate\Support\Str::before($t->alamat_jemput, ',') }}</b><small>{{ \Illuminate\Support\Str::after($t->alamat_jemput, ', ') }}</small></span><b>{{ $t->jumlah }}×</b></div>
            @empty
                <p class="pudar mb-0">Belum ada data.</p>
            @endforelse
        </div>

        <div class="kartu">
            <div class="judul-kartu"><h2>🕒 Jam paling sibuk</h2></div>
            @php($maksJam = max(1, $jamSibuk->max() ?? 1))
            <div class="grafik" style="height:120px; gap:2px">
                @for ($j = 5; $j <= 23; $j++)
                    <div class="kol" title="{{ sprintf('%02d.00', $j) }}: {{ $jamSibuk->get($j, 0) }} pesanan">
                        <div class="batang" style="height: {{ max(2, $jamSibuk->get($j, 0) / $maksJam * 100) }}%; background: var(--nanas)"></div>
                        <div class="tgl">{{ $j % 3 === 0 ? $j : '' }}</div>
                    </div>
                @endfor
            </div>
            <small class="pudar">Jam 05.00–23.00. Berguna untuk mengatur kapan driver perlu banyak yang On Bid.</small>
        </div>
    </div>
@endsection
