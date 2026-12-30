@extends('layouts.admin')

@section('judul', 'Pengajuan Mitra Usaha')

@section('isi')
    <div class="tab-admin">
        @foreach (\App\Models\PengajuanRestoran::LABEL_STATUS as $kode => $label)
            <a href="{{ route('admin.pengajuan.index', ['status' => $kode]) }}" class="{{ $status === $kode ? 'aktif' : '' }}">{{ $label }} ({{ $jumlah[$kode] ?? 0 }})</a>
        @endforeach
        <a href="{{ route('admin.pengajuan.index', ['status' => 'semua']) }}" class="{{ $status === 'semua' ? 'aktif' : '' }}">Semua ({{ $jumlah->sum() }})</a>
    </div>

    <div class="kartu">
        <p class="kecil-pudar">Pemilik usaha mengisi formulir di halaman <a href="{{ route('info.daftar-resto') }}" target="_blank">Daftarkan Usaha</a>.
            Hubungi pemilik lewat WhatsApp untuk memastikan lokasi dan harga, lalu setujui atau tolak.</p>
        <div class="bungkus-tabel">
            <table class="tabel-admin">
                <thead><tr><th>No.</th><th>Usaha</th><th>Pemilik</th><th>Kecamatan</th><th>Status</th><th>Masuk</th></tr></thead>
                <tbody>
                    @forelse ($pengajuan as $p)
                        <tr>
                            <td class="ringkas">{{ $p->nomor() }}</td>
                            <td><a href="{{ route('admin.pengajuan.show', $p) }}" class="tautan-tabel">{{ $p->nama_usaha }}</a><br><small class="pudar">{{ $p->kategori }}</small></td>
                            <td class="ringkas">{{ $p->nama_pemilik }}</td>
                            <td class="ringkas">{{ $p->kecamatan }}</td>
                            <td class="ringkas"><span class="status-akun {{ $p->status === 'baru' ? 'menunggu' : ($p->status === 'disetujui' ? 'aktif' : 'nonaktif') }}">{{ $p->labelStatus() }}</span></td>
                            <td class="ringkas kecil-pudar">{{ $p->created_at->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="pudar" style="text-align:center;padding:24px">Belum ada pengajuan di sini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
