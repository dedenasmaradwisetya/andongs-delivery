@extends('layouts.admin')

@section('judul', 'Pesanan')

@php($rp = fn ($n) => \App\Models\Order::rupiah($n))

@section('isi')
    <div class="kartu">
        <form method="GET" class="saring">
            <div class="cari">
                <label for="q">Cari</label>
                <input type="search" id="q" name="q" value="{{ $q }}" placeholder="Kode pesanan, nama konsumen / driver, alamat">
            </div>
            <div>
                <label for="status">Status</label>
                <select id="status" name="status">
                    @foreach (\App\Http\Controllers\Admin\PesananController::STATUS as $kode => $label)
                        <option value="{{ $kode }}" @selected($status === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="layanan">Layanan</label>
                <select id="layanan" name="layanan">
                    <option value="">Semua layanan</option>
                    @foreach (\App\Models\Order::LAYANAN as $kode => $l)
                        <option value="{{ $kode }}" @selected($layanan === $kode)>{{ $l['ikon'] }} {{ $l['nama'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tanggal">Tanggal</label>
                <input type="date" id="tanggal" name="tanggal" value="{{ $tanggal }}">
            </div>
            <button type="submit" class="tombol kecil">Saring</button>
            @if ($q || $status !== 'semua' || $layanan || $tanggal)
                <a href="{{ route('admin.pesanan.index') }}" class="tombol abu kecil">Reset</a>
            @endif
        </form>

        <p class="kecil-pudar">{{ $jumlahSelesai }} pesanan selesai di hasil saringan ini · total ongkos {{ $rp($jumlahOngkos) }} · komisi aplikasi {{ $rp(round($jumlahOngkos * (1 - \App\Models\Order::BAGIAN_DRIVER))) }}</p>

        <div class="bungkus-tabel">
            <table class="tabel-admin">
                <thead><tr><th>Kode</th><th>Layanan</th><th>Konsumen</th><th>Driver</th><th>Rute</th><th>Status</th><th class="angka">Ongkos</th><th>Bayar</th><th>Dibuat</th></tr></thead>
                <tbody>
                    @forelse ($orders as $o)
                        <tr>
                            <td class="ringkas"><a href="{{ route('admin.pesanan.show', $o) }}" class="tautan-tabel">{{ $o->kode }}</a>
                                @unless ($o->dari_aplikasi) <br><small class="kecil-pudar">contoh</small> @endunless</td>
                            <td class="ringkas"><span class="lencana {{ $o->layanan }}">{{ $o->ikonLayanan() }} {{ $o->namaLayanan() }}</span></td>
                            <td>{{ $o->konsumen?->name ?? '–' }}</td>
                            <td>{{ $o->driver?->name ?? '–' }}</td>
                            <td style="min-width:200px"><small>{{ \Illuminate\Support\Str::limit($o->alamat_jemput, 34) }}<br>→ {{ \Illuminate\Support\Str::limit($o->alamat_tujuan, 34) }}</small></td>
                            <td>
                                <span class="status-akun {{ $o->status === 'selesai' ? 'aktif' : ($o->status === 'dibatalkan' ? 'nonaktif' : ($o->status === 'mencari' ? 'menunggu' : 'biru')) }}">{{ $o->labelStatus() }}</span>
                            </td>
                            <td class="angka">{{ $rp($o->ongkos) }}</td>
                            <td class="ringkas">{{ $o->labelBayar() }}</td>
                            <td class="ringkas kecil-pudar">{{ $o->created_at->translatedFormat('d M Y, H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="pudar" style="text-align:center;padding:24px">Tidak ada pesanan yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin._halaman', ['data' => $orders])
    </div>
@endsection
