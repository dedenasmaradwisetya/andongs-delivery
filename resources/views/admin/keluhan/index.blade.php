@extends('layouts.admin')

@section('judul', 'Keluhan')

@section('isi')
    <div class="tab-admin">
        <a href="{{ route('admin.keluhan.index', ['dari' => $dari]) }}" class="{{ ! $status ? 'aktif' : '' }}">Semua ({{ $jumlah->sum() }})</a>
        @foreach (\App\Models\Keluhan::STATUS as $kode => $s)
            <a href="{{ route('admin.keluhan.index', ['status' => $kode, 'dari' => $dari]) }}" class="{{ $status === $kode ? 'aktif' : '' }}">{{ $s['ikon'] }} {{ $s['label'] }} ({{ $jumlah[$kode] ?? 0 }})</a>
        @endforeach
        <span style="flex:1"></span>
        <a href="{{ route('admin.keluhan.index', ['status' => $status]) }}" class="{{ ! $dari ? 'aktif' : '' }}">Semua pelapor</a>
        <a href="{{ route('admin.keluhan.index', ['status' => $status, 'dari' => 'konsumen']) }}" class="{{ $dari === 'konsumen' ? 'aktif' : '' }}">🙋 Konsumen</a>
        <a href="{{ route('admin.keluhan.index', ['status' => $status, 'dari' => 'driver']) }}" class="{{ $dari === 'driver' ? 'aktif' : '' }}">🛵 Driver</a>
    </div>

    <div class="kartu">
        <div class="bungkus-tabel">
            <table class="tabel-admin">
                <thead><tr><th>Status</th><th>Kategori</th><th>Pelapor</th><th>Pesanan</th><th>Isi</th><th>Masuk</th></tr></thead>
                <tbody>
                    @forelse ($keluhan as $k)
                        <tr>
                            <td class="ringkas"><span class="status-akun {{ $k->status === 'baru' ? 'nonaktif' : ($k->status === 'diproses' ? 'menunggu' : 'aktif') }}">{{ $k->labelStatus() }}</span></td>
                            <td><a href="{{ route('admin.keluhan.show', $k) }}" class="tautan-tabel">{{ $k->kategori }}</a></td>
                            <td class="ringkas">{{ $k->pelapor?->role === 'driver' ? '🛵' : '🙋' }} {{ $k->pelapor?->name }}</td>
                            <td class="ringkas">{{ $k->order?->kode ?? '–' }}</td>
                            <td><small>{{ \Illuminate\Support\Str::limit($k->isi, 70) }}</small></td>
                            <td class="ringkas kecil-pudar">{{ $k->created_at->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="pudar" style="text-align:center;padding:24px">Tidak ada keluhan. 🎉</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin._halaman', ['data' => $keluhan])
    </div>
@endsection
