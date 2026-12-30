@extends('layouts.tamu')

@section('judul', 'Status Pendaftaran Usaha')

@section('isi')
    @php($ditolak = ! $disetujui && $p?->status === 'ditolak')
    @include('partials.status-pendaftaran')

    <div class="kartu tp-kartu {{ $disetujui ? 'tp-ok' : ($ditolak ? 'tp-tolak' : 'tp-tunggu') }}">
        <div class="tp-ikon" aria-hidden="true"><span>{{ $disetujui ? '✅' : ($ditolak ? '⚠️' : '⏳') }}</span></div>

        @if ($disetujui)
            <h2>Usahamu disetujui!</h2>
            <p class="pudar">Wilujeng sumping, {{ $user->name }}. Masuk lalu isi menu atau produk beserta harganya supaya tampil di Beli Dong.</p>
            <span class="tp-lencana">DISETUJUI</span>
        @elseif ($ditolak)
            <h2>Pendaftaran belum disetujui</h2>
            <p class="pudar">Mohon maaf, {{ $user->name }}. Admin belum bisa menyetujui {{ $p->nama_usaha }}.</p>
            <span class="tp-lencana">DITOLAK</span>
            <div class="tp-alasan"><small>Alasan dari admin</small><p>{{ $p->alasan_tolak }}</p></div>
        @else
            <h2>Menunggu verifikasi admin</h2>
            <p class="pudar">Pendaftaranmu sudah kami terima, {{ $user->name }}. Admin sedang memeriksa data dan lokasi usahamu. Kamu belum bisa masuk sebelum disetujui.</p>
            <span class="tp-lencana">MENUNGGU VERIFIKASI</span>
        @endif

        <ol class="tp-tahap">
            <li class="tp-selesai"><span class="tp-titik">✓</span><div><b>Pendaftaran terkirim</b><small>{{ $user->created_at->translatedFormat('d M Y, H:i') }}</small></div></li>
            <li class="{{ $disetujui ? 'tp-selesai' : ($ditolak ? 'tp-gagal' : 'tp-jalan') }}">
                <span class="tp-titik">{{ $disetujui ? '✓' : ($ditolak ? '!' : '2') }}</span>
                <div><b>Diperiksa admin</b><small>{{ $disetujui ? 'Data sesuai' : ($ditolak ? 'Ditolak' : 'Sedang berlangsung') }}</small></div>
            </li>
            <li class="{{ $disetujui || $ditolak ? 'tp-jalan' : '' }}">
                <span class="tp-titik">3</span>
                <div><b>{{ $ditolak ? 'Daftar ulang' : 'Masuk & isi daftar barang' }}</b><small>{{ $ditolak ? 'Data lama terisi otomatis, tinggal diperbaiki' : 'Tampil di Beli Dong setelah ada barangnya' }}</small></div>
            </li>
        </ol>

        <div class="tp-ringkas">
            @if ($p)
                <div><span>Nama usaha</span><b>{{ $p->nama_usaha }}</b></div>
                <div><span>No. pengajuan</span><b>{{ $p->nomor() }}</b></div>
            @endif
            <div><span>Email</span><b>{{ $user->email }}</b></div>
        </div>

        @if ($disetujui)
            <a href="{{ route('login', ['peran' => 'resto']) }}" class="tombol penuh">Masuk sekarang</a>
        @elseif ($ditolak)
            <form method="POST" action="{{ route('daftar.resto.ulang') }}">
                @csrf
                <button type="submit" class="tombol penuh">Perbaiki & daftar ulang</button>
            </form>
            <a href="https://wa.me/{{ config('hayu.usaha.whatsapp_link') }}" class="tombol garis penuh" style="margin-top:8px" target="_blank" rel="noopener">💬 Tanya admin lewat WhatsApp</a>
        @else
            <a href="{{ route('daftar.resto.status') }}" class="tombol penuh">🔄 Cek status</a>
            <a href="{{ route('login', ['peran' => 'resto']) }}" class="tombol garis penuh" style="margin-top:8px">Ke halaman masuk</a>
        @endif
    </div>
@endsection
