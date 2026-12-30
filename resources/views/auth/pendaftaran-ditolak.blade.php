@extends('layouts.tamu')

@section('judul', 'Pendaftaran Ditolak')

@section('isi')
    @include('partials.status-pendaftaran')

    <div class="kartu tp-kartu tp-tolak">
        <div class="tp-ikon" aria-hidden="true"><span>⚠️</span></div>

        <h2>Pendaftaran belum disetujui</h2>
        <p class="pudar">Mohon maaf, {{ $user->name }}. Admin belum bisa menyetujui dokumen pendaftaran driver kamu.</p>
        <span class="tp-lencana">DITOLAK</span>

        <div class="tp-alasan">
            <small>Alasan dari admin</small>
            <p>{{ $profil->catatan_verifikasi ?: 'Dokumen belum memenuhi syarat. Silakan periksa kembali.' }}</p>
        </div>

        <ol class="tp-tahap">
            <li class="tp-selesai"><span class="tp-titik">✓</span><div><b>Pendaftaran terkirim</b><small>{{ $user->created_at->translatedFormat('d M Y, H:i') }}</small></div></li>
            <li class="tp-gagal"><span class="tp-titik">!</span><div><b>Dokumen diperiksa admin</b><small>Ditolak{{ $profil->diverifikasi_at ? ', '.$profil->diverifikasi_at->translatedFormat('d M Y, H:i') : '' }}</small></div></li>
            <li class="tp-jalan"><span class="tp-titik">3</span><div><b>Daftar ulang</b><small>Siapkan SIM, STNK, dan KTP yang jelas dan sesuai</small></div></li>
            <li><span class="tp-titik">4</span><div><b>Diperiksa ulang oleh admin</b><small>Bisa masuk setelah disetujui</small></div></li>
        </ol>

        <div class="tp-ringkas">
            <div><span>Email</span><b>{{ $user->email }}</b></div>
            <div><span>Motor</span><b>{{ $profil->merk_motor }} · {{ $profil->plat_nomor }}</b></div>
        </div>

        <form method="POST" action="{{ route('daftar.driver.ulang') }}"
              onsubmit="return confirm('Data pendaftaran yang ditolak akan dihapus, lalu kamu mengisi pendaftaran dari awal. Lanjutkan?');">
            @csrf
            <button type="submit" class="tombol penuh">Daftar ulang dengan dokumen baru</button>
        </form>
        <a href="https://wa.me/{{ config('hayu.usaha.whatsapp_link') }}" class="tombol garis penuh" style="margin-top:8px" target="_blank" rel="noopener">💬 Tanya admin lewat WhatsApp</a>
    </div>
@endsection
