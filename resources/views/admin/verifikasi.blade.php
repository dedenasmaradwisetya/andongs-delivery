@extends('layouts.admin')

@section('judul', 'Verifikasi Driver')

@section('isi')
    {{-- Verifikasi driver --}}
    <p class="pudar">Periksa foto SIM, STNK, dan KTP. Driver baru bisa On Bid setelah disetujui. Tab <b>Pembaruan</b> berisi driver lama yang mengirim dokumen baru (mis. SIM diperpanjang); mereka tetap bisa On Bid selama diperiksa.</p>
    <div class="tab-pesanan tab-admin">
        @foreach (['menunggu' => '⏳ Menunggu', 'pembaruan' => '🔄 Pembaruan', 'disetujui' => '✅ Disetujui', 'ditolak' => '❌ Ditolak'] as $kode => $label)
            <a href="{{ route('admin.verifikasi.index', ['tab' => $kode]) }}" class="{{ $tab === $kode ? 'aktif' : '' }}">
                {{ $label }} ({{ $jumlah[$kode] ?? 0 }})
            </a>
        @endforeach
    </div>

    @forelse ($drivers as $d)
        <div class="kartu kartu-verifikasi" style="max-width: 760px">
            <div class="kepala-verifikasi">
                @include('partials.avatar', ['user' => $d->user, 'ukuran' => 44])
                <div>
                    <strong>{{ $d->user->name }}</strong><br>
                    <small class="pudar">{{ $d->user->email }} · {{ $d->user->no_hp }}</small><br>
                    <small>{{ $d->merk_motor }} · <b>{{ $d->plat_nomor }}</b> · daftar {{ $d->created_at?->translatedFormat('d M Y, H:i') }}</small>
                    @if ($d->dokumen_diperbarui_at)
                        <br><small class="status-akun menunggu">🔄 Dokumen baru dikirim {{ $d->dokumen_diperbarui_at->translatedFormat('d M Y, H:i') }}</small>
                    @endif
                    · <a href="{{ route('admin.driver.show', $d->user_id) }}" class="tautan-kecil">Detail driver →</a>
                </div>
            </div>

            <div class="dokumen-grid">
                @foreach (\App\Models\Driver::DOKUMEN as $kolom => $label)
                    <div class="dokumen">
                        @if ($d->urlDokumen($kolom))
                            <a href="{{ $d->urlDokumen($kolom) }}" target="_blank" rel="noopener">
                                <img src="{{ $d->urlDokumen($kolom) }}" alt="{{ $label }} {{ $d->user->name }}">
                            </a>
                        @else
                            <div class="dokumen-kosong">Belum ada</div>
                        @endif
                        <small>{{ $label }}</small>
                    </div>
                @endforeach
            </div>

            @if ($d->catatan_verifikasi)
                <div class="pesan gagal mb-0">Alasan ditolak: {{ $d->catatan_verifikasi }}</div>
            @endif

            @if ($tab !== 'disetujui' || $d->dokumen_diperbarui_at)
                <form method="POST" action="{{ route('admin.verifikasi', $d) }}" class="form-verifikasi mt">
                    @csrf
                    <input type="text" name="catatan" placeholder="Alasan kalau ditolak, mis. foto SIM buram" maxlength="300"
                           value="{{ old('catatan') }}">
                    <div class="dua-kolom mt">
                        <button type="submit" name="aksi" value="tolak" class="tombol abu">Tolak</button>
                        <button type="submit" name="aksi" value="setujui" class="tombol">Setujui</button>
                    </div>
                    @error('catatan') <div class="error">{{ $message }}</div> @enderror
                </form>
            @elseif ($d->diverifikasi_at)
                <small class="pudar">Disetujui {{ $d->diverifikasi_at->translatedFormat('d M Y, H:i') }}</small>
            @endif
        </div>
    @empty
        <div class="kartu kosong">
            <div class="ikon-besar">{{ $tab === 'menunggu' ? '🎉' : '📭' }}</div>
            {{ $tab === 'menunggu' ? 'Teu aya nu antosan. Semua driver sudah diverifikasi.' : 'Belum ada data.' }}
        </div>
    @endforelse
@endsection
