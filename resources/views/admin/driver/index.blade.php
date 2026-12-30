@extends('layouts.admin')

@section('judul', 'Data Driver')

@section('isi')
    <div class="kartu">
        <form method="GET" class="saring">
            <div class="cari">
                <label for="q">Cari</label>
                <input type="search" id="q" name="q" value="{{ $q }}" placeholder="Nama, email, no HP, plat nomor, merk motor">
            </div>
            <div>
                <label for="status">Status</label>
                <select id="status" name="status" onchange="this.form.submit()">
                    @foreach (\App\Http\Controllers\Admin\DriverController::FILTER as $kode => $label)
                        <option value="{{ $kode }}" @selected($status === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="tombol kecil">Cari</button>
            <a href="{{ route('admin.driver.create') }}" class="tombol kecil oranye">＋ Tambah driver</a>
        </form>

        <div class="bungkus-tabel">
            <table class="tabel-admin">
                <thead>
                    <tr><th>Driver</th><th>Motor</th><th>Status</th><th>Verifikasi</th><th class="angka">Order selesai</th><th class="angka">Rating</th><th class="angka">Saldo</th></tr>
                </thead>
                <tbody>
                    @forelse ($drivers as $u)
                        @php($d = $u->driver)
                        <tr>
                            <td>
                                <a href="{{ route('admin.driver.show', $u) }}" class="orang">
                                    @include('partials.avatar', ['user' => $u, 'ukuran' => 34])
                                    <span><b>{{ $u->name }}</b><small>{{ $u->no_hp }} · {{ $u->email }}</small></span>
                                </a>
                            </td>
                            <td class="ringkas">{{ $d?->merk_motor }}<br><small class="pudar">{{ $d?->plat_nomor }}</small></td>
                            <td>
                                @if (! $u->isAktif())
                                    <span class="status-akun nonaktif">Nonaktif</span>
                                @elseif ($d?->isOnline())
                                    <span class="status-akun online">● On Bid</span>
                                @else
                                    <span class="status-akun abu">Off Bid</span>
                                @endif
                            </td>
                            <td>
                                @php($v = $d?->status_verifikasi)
                                <span class="status-akun {{ $v === 'disetujui' ? 'aktif' : ($v === 'ditolak' ? 'nonaktif' : 'menunggu') }}">{{ ucfirst($v ?? '-') }}</span>
                            </td>
                            <td class="angka">{{ $u->order_selesai }}</td>
                            <td class="angka">{{ $u->rata_rating ? '⭐ '.number_format($u->rata_rating, 1, ',', '') : '–' }}</td>
                            <td class="angka">{{ \App\Models\Order::rupiah($d?->saldo ?? 0) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="pudar" style="text-align:center;padding:24px">Tidak ada driver yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin._halaman', ['data' => $drivers])
    </div>
@endsection
