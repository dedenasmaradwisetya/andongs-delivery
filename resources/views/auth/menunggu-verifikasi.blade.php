@extends('layouts.tamu')

@section('judul', 'Menunggu Verifikasi')

@section('isi')
    @php($disetujui = $profil->terverifikasi())
    @include('partials.status-pendaftaran')

    <div class="kartu tp-kartu {{ $disetujui ? 'tp-ok' : 'tp-tunggu' }}">
        <div class="tp-ikon" aria-hidden="true"><span>{{ $disetujui ? '✅' : '⏳' }}</span></div>

        @if ($disetujui)
            <h2>Akunmu sudah disetujui!</h2>
            <p class="pudar">Wilujeng sumping, {{ $user->name }}. Sekarang kamu bisa masuk dan mulai narik.</p>
            <span class="tp-lencana">DISETUJUI</span>
        @else
            <h2>Menunggu verifikasi admin</h2>
            <p class="pudar">Pendaftaranmu sudah kami terima, {{ $user->name }}. Admin sedang memeriksa SIM, STNK, dan KTP-mu. Kamu belum bisa masuk sebelum disetujui.</p>
            <span class="tp-lencana">MENUNGGU VERIFIKASI</span>
        @endif

        <ol class="tp-tahap">
            <li class="tp-selesai"><span class="tp-titik">✓</span><div><b>Pendaftaran terkirim</b><small>{{ $user->created_at->translatedFormat('d M Y, H:i') }}</small></div></li>
            <li class="{{ $disetujui ? 'tp-selesai' : 'tp-jalan' }}">
                <span class="tp-titik">{{ $disetujui ? '✓' : '2' }}</span>
                <div><b>Dokumen diperiksa admin</b><small>{{ $disetujui ? 'Dokumen lengkap & sesuai' : 'Sedang berlangsung' }}</small></div>
            </li>
            <li class="{{ $disetujui ? 'tp-selesai' : '' }}">
                <span class="tp-titik">{{ $disetujui ? '✓' : '3' }}</span>
                <div><b>Akun aktif</b><small>{{ $disetujui ? 'Silakan masuk' : 'Bisa masuk & mulai terima order' }}</small></div>
            </li>
        </ol>

        <div class="tp-ringkas">
            <div><span>Email</span><b>{{ $user->email }}</b></div>
            <div><span>Motor</span><b>{{ $profil->merk_motor }} · {{ $profil->plat_nomor }}</b></div>
        </div>

        @if ($disetujui)
            <a href="{{ route('login', ['peran' => 'driver']) }}" class="tombol penuh">Masuk sekarang</a>
        @else
            <a href="{{ route('daftar.driver.menunggu') }}" class="tombol penuh">🔄 Cek status</a>
            <a href="{{ route('login', ['peran' => 'driver']) }}" class="tombol garis penuh" style="margin-top:8px">Ke halaman masuk</a>
        @endif
    </div>
@endsection
