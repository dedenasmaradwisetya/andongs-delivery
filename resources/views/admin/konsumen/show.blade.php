@extends('layouts.admin')

@section('judul', $user->name)
@section('judul-atas', '🙋 '.$user->name)

@php($rp = fn ($n) => \App\Models\Order::rupiah($n))

@section('isi')
    <p><a href="{{ route('admin.konsumen.index') }}" class="tautan-kecil">← Data Konsumen</a></p>

    <div class="dua-panel">
        <div>
            <div class="kartu">
                <div class="profil-admin">
                    @include('partials.avatar', ['user' => $user, 'ukuran' => 64])
                    <div style="flex:1">
                        <h2>{{ $user->name }}</h2>
                        <span class="status-akun {{ $user->isAktif() ? 'aktif' : 'nonaktif' }}">{{ $user->isAktif() ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                    <a href="{{ route('admin.konsumen.edit', $user) }}" class="tombol garis kecil">✏️ Ubah data</a>
                </div>
                <dl class="daftar-info mt">
                    <dt>Email</dt><dd>{{ $user->email }}</dd>
                    <dt>No. HP</dt><dd>{{ $user->no_hp }}</dd>
                    <dt>Bergabung</dt><dd>{{ $user->created_at?->translatedFormat('d F Y') }}</dd>
                </dl>
            </div>

            <div class="grid-angka">
                <div class="kotak-angka"><small>Total pesanan</small><b>{{ $statistik['total'] }}</b></div>
                <div class="kotak-angka biru"><small>Selesai</small><b>{{ $statistik['selesai'] }}</b></div>
                <div class="kotak-angka {{ $statistik['batal'] ? 'oranye' : '' }}"><small>Dibatalkan</small><b>{{ $statistik['batal'] }}</b></div>
                <div class="kotak-angka kuning"><small>Total belanja</small><b>{{ $rp($statistik['belanja']) }}</b></div>
            </div>

            <div class="kartu">
                <div class="judul-kartu"><h2>🧾 10 pesanan terakhir</h2><a href="{{ route('admin.pesanan.index', ['q' => $user->name]) }}" class="tautan-kecil">Semua →</a></div>
                <div class="bungkus-tabel">
                    <table class="tabel-admin">
                        <thead><tr><th>Kode</th><th>Layanan</th><th>Driver</th><th>Status</th><th class="angka">Total</th><th>Waktu</th></tr></thead>
                        <tbody>
                            @forelse ($orders as $o)
                                <tr>
                                    <td><a href="{{ route('admin.pesanan.show', $o) }}" class="tautan-tabel">{{ $o->kode }}</a></td>
                                    <td>{{ $o->ikonLayanan() }} {{ $o->namaLayanan() }}</td>
                                    <td>{{ $o->driver?->name ?? '–' }}</td>
                                    <td>{{ $o->labelStatus() }}</td>
                                    <td class="angka">{{ $rp($o->totalBayar()) }}</td>
                                    <td class="ringkas kecil-pudar">{{ $o->created_at->translatedFormat('d M, H:i') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="pudar">Belum pernah memesan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div>
            @include('admin._status-akun', ['user' => $user, 'rute' => 'konsumen'])

            <div class="kartu">
                <div class="judul-kartu"><h2>📣 Keluhan dari konsumen ini</h2></div>
                @forelse ($keluhan as $k)
                    <a href="{{ route('admin.keluhan.show', $k) }}" class="baris-ringkas">
                        <span class="tengah"><b>{{ $k->kategori }}</b><small>{{ $k->created_at->translatedFormat('d M Y') }}</small></span>
                        <small>{{ $k->labelStatus() }}</small>
                    </a>
                @empty
                    <p class="pudar mb-0">Belum pernah mengirim keluhan.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
