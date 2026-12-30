@extends('layouts.admin')

@section('judul', 'Data Konsumen')

@section('isi')
    <div class="kartu">
        <form method="GET" class="saring">
            <div class="cari">
                <label for="q">Cari</label>
                <input type="search" id="q" name="q" value="{{ $q }}" placeholder="Nama, email, no HP">
            </div>
            <div>
                <label for="status">Status</label>
                <select id="status" name="status" onchange="this.form.submit()">
                    @foreach (['semua' => 'Semua', 'aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', 'baru' => 'Baru (7 hari)'] as $kode => $label)
                        <option value="{{ $kode }}" @selected($status === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="tombol kecil">Cari</button>
            <a href="{{ route('admin.konsumen.create') }}" class="tombol kecil oranye">＋ Tambah konsumen</a>
        </form>

        <div class="bungkus-tabel">
            <table class="tabel-admin">
                <thead><tr><th>Konsumen</th><th>Status</th><th class="angka">Pesanan</th><th class="angka">Selesai</th><th>Pesan terakhir</th><th>Bergabung</th></tr></thead>
                <tbody>
                    @forelse ($konsumen as $u)
                        <tr>
                            <td>
                                <a href="{{ route('admin.konsumen.show', $u) }}" class="orang">
                                    @include('partials.avatar', ['user' => $u, 'ukuran' => 34])
                                    <span><b>{{ $u->name }}</b><small>{{ $u->no_hp }} · {{ $u->email }}</small></span>
                                </a>
                            </td>
                            <td><span class="status-akun {{ $u->isAktif() ? 'aktif' : 'nonaktif' }}">{{ $u->isAktif() ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="angka">{{ $u->jumlah_order }}</td>
                            <td class="angka">{{ $u->order_selesai }}</td>
                            <td class="ringkas kecil-pudar">{{ $u->order_terakhir ? \Illuminate\Support\Carbon::parse($u->order_terakhir)->diffForHumans() : '–' }}</td>
                            <td class="ringkas kecil-pudar">{{ $u->created_at?->translatedFormat('d M Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="pudar" style="text-align:center;padding:24px">Tidak ada konsumen yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin._halaman', ['data' => $konsumen])
    </div>
@endsection
