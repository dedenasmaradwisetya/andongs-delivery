@extends('layouts.admin')

@section('judul', 'Mitra Usaha')

@php($rp = fn ($n) => \App\Models\Order::rupiah($n))

@section('isi')
    <div class="kartu">
        <form method="GET" class="saring mb-0">
            <div class="cari">
                <label for="q">Cari usaha, menu, atau produk</label>
                <input type="search" id="q" name="q" value="{{ $q }}" placeholder="mis. bakso, kopi, nasi liwet">
            </div>
            <button type="submit" class="tombol kecil">Cari</button>
            <a href="{{ route('admin.restoran.create') }}" class="tombol kecil oranye">＋ Tambah usaha</a>
        </form>
    </div>

    <div class="kartu">
        <div class="judul-kartu"><h2>🏪 Semua mitra usaha</h2><small class="pudar">{{ $restoran->count() }} usaha</small></div>
        <div class="bungkus-tabel">
            <table class="tabel-admin">
                <thead><tr><th>Usaha</th><th>Kategori</th><th class="angka">Barang</th><th class="angka">Mulai</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($restoran as $r)
                        <tr>
                            <td><a href="{{ route('admin.restoran.show', $r) }}" class="tautan-tabel">{{ $r->nama }}</a><br><small class="kecil-pudar">{{ $r->alamat }}</small>
                                @if ($r->sumber) <br><small class="kecil-pudar">💲 {{ $r->sumber }}</small> @endif</td>
                            <td class="ringkas">{{ $r->kategori }}</td>
                            <td class="angka">{{ $r->menu_tersedia }} / {{ $r->menu_count }}</td>
                            <td class="angka">{{ $r->termurah ? $rp($r->termurah) : '–' }}</td>
                            <td>
                                @if (! $r->aktif) <span class="status-akun abu">Tutup</span>
                                @elseif (! $r->buka) <span class="status-akun abu">Ditutup pemilik</span>
                                @elseif (! $r->menu_tersedia) <span class="status-akun menunggu">Belum ada barang</span>
                                @else <span class="status-akun aktif">Tampil di aplikasi</span> @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="pudar" style="text-align:center; padding:20px">
                            Belum ada usaha. <a href="{{ route('admin.restoran.create') }}">Tambah usaha pertama →</a>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection
