@extends('layouts.driver')

@section('judul', 'Pengaturan Akun')
@section('judul-atas', 'Pengaturan Akun')
@section('kembali', route('driver.profil'))

@section('isi')
    <div class="kartu">
        <form method="POST" action="{{ route('driver.profil.simpan') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            {{-- Foto profil --}}
            <div class="kolom ganti-foto">
                <span id="pratinjau-foto">@include('partials.avatar', ['user' => $user, 'ukuran' => 72])</span>
                <div>
                    <label for="foto" class="tombol garis kecil" style="cursor:pointer">📷 {{ $user->foto ? 'Ganti foto' : 'Pasang foto' }}</label>
                    <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" hidden>
                    <div><small class="pudar">JPG / PNG / WEBP, maks. 4 MB</small></div>
                    @error('foto') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="kolom">
                <label for="name">Nama lengkap</label>
                <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}"
                       class="@error('name') salah @enderror" required>
                @error('name') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="kolom">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}"
                       class="@error('email') salah @enderror" required>
                @error('email') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="kolom">
                <label for="no_hp">Nomor HP</label>
                <input type="tel" id="no_hp" name="no_hp" value="{{ old('no_hp', $user->no_hp) }}"
                       class="@error('no_hp') salah @enderror" required>
                @error('no_hp') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="dua-kolom">
                <div class="kolom">
                    <label for="plat_nomor">Plat nomor</label>
                    <input type="text" id="plat_nomor" name="plat_nomor" value="{{ old('plat_nomor', $profil->plat_nomor) }}"
                           class="@error('plat_nomor') salah @enderror" required>
                    @error('plat_nomor') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="kolom">
                    <label for="merk_motor">Merk motor</label>
                    <input type="text" id="merk_motor" name="merk_motor" value="{{ old('merk_motor', $profil->merk_motor) }}"
                           class="@error('merk_motor') salah @enderror" required>
                    @error('merk_motor') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>

            <button type="submit" class="tombol penuh">Simpan Profil</button>
        </form>
    </div>

    {{-- Dokumen: SIM, STNK, KTP (bisa diperbarui kapan saja, mis. SIM diperpanjang) --}}
    <div class="kartu" id="dokumen">
        <div class="kartu-judul" style="margin-top:0">📄 Dokumen (SIM, STNK, KTP)</div>
        @if ($profil->ditolak())
            <div class="pesan gagal">Ditolak admin: {{ $profil->catatan_verifikasi }}. Unggah ulang dokumen yang benar.</div>
        @elseif ($profil->menungguVerifikasi())
            <p class="pudar"><small>Status: ⏳ menunggu diperiksa admin.</small></p>
        @elseif ($profil->menungguPembaruanDokumen())
            <p class="pudar"><small>Status: ✅ terverifikasi · ⏳ dokumen baru (dikirim {{ $profil->dokumen_diperbarui_at->translatedFormat('d M Y') }}) sedang diperiksa admin. Kamu tetap bisa On Bid.</small></p>
        @else
            <p class="pudar"><small>Status: ✅ terverifikasi{{ $profil->diverifikasi_at ? ' sejak '.$profil->diverifikasi_at->translatedFormat('d M Y') : '' }}. Perbarui kalau SIM / STNK diperpanjang atau ganti motor.</small></p>
        @endif
        <form method="POST" action="{{ route('driver.profil.dokumen') }}" enctype="multipart/form-data">
            @csrf
            @include('driver._unggah-dokumen', ['profil' => $profil])
            <button type="submit" class="tombol penuh">{{ $profil->terverifikasi() ? 'Kirim Dokumen Baru' : 'Kirim Dokumen' }}</button>
        </form>
    </div>

    <p class="teks-tengah"><small class="pudar">Ikon motor di peta otomatis mengikuti merk motor.</small></p>
@endsection

@push('script')
<script>
// Pratinjau foto sebelum disimpan
document.getElementById('foto').addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;
    const img = document.createElement('img');
    img.className = 'avatar';
    img.style.width = img.style.height = '72px';
    img.src = URL.createObjectURL(file);
    const wadah = document.getElementById('pratinjau-foto');
    wadah.innerHTML = '';
    wadah.appendChild(img);
});
</script>
@endpush
