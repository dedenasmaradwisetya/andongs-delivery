@extends('layouts.konsumen')

@section('judul', 'Profil')
@section('judul-atas', 'Profil Saya')
@section('sub-atas', $user->email)

@section('isi')
    <div class="kartu teks-tengah">
        <div class="avatar-profil">@include('partials.avatar', ['user' => $user, 'ukuran' => 84])</div>
        <strong>{{ $user->name }}</strong><br>
        <small class="pudar">Pelanggan urang Subang sejak {{ $user->created_at?->translatedFormat('F Y') }} · {{ $user->orderSebagaiKonsumen()->where('status', 'selesai')->count() }} pesanan selesai</small>
    </div>

    {{-- Data diri: ringkasan saja, form baru muncul setelah tombol "Ubah data diri" ditekan --}}
    <div class="kartu">
        <div class="info-baris"><span class="pudar">Nama</span><span class="nilai">{{ $user->name }}</span></div>
        <div class="info-baris"><span class="pudar">Email</span><span class="nilai">{{ $user->email }}</span></div>
        <div class="info-baris"><span class="pudar">Nomor HP</span><span class="nilai">{{ $user->no_hp ?: '–' }}</span></div>

        <details class="ubah-data" @if ($errors->any()) open @endif>
            <summary class="tombol garis penuh">✏️ Ubah data diri</summary>
            <div class="form-ubah-data">
                <form method="POST" action="{{ route('konsumen.profil.simpan') }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="kolom">
                        <label for="name">Nama lengkap</label>
                        <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" class="@error('name') salah @enderror" required>
                        @error('name') <div class="error">{{ $message }}</div> @enderror
                    </div>

                    <div class="kolom">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" class="@error('email') salah @enderror" required>
                        @error('email') <div class="error">{{ $message }}</div> @enderror
                    </div>

                    <div class="kolom">
                        <label for="no_hp">Nomor HP</label>
                        <input type="tel" id="no_hp" name="no_hp" value="{{ old('no_hp', $user->no_hp) }}" placeholder="08xxxxxxxxxx" class="@error('no_hp') salah @enderror" required>
                        <small class="pudar">Dipakai driver untuk menelepon saat menjemput.</small>
                        @error('no_hp') <div class="error">{{ $message }}</div> @enderror
                    </div>

                    <div class="kolom">
                        <label for="foto">Foto profil</label>
                        <input type="file" id="foto" name="foto" accept="image/*">
                        <small class="pudar">Untuk Jemput Dong, driver mencocokkan wajahmu dengan foto ini. Maks 4 MB.</small>
                        @error('foto') <div class="error">{{ $message }}</div> @enderror
                    </div>

                    <button type="submit" class="tombol penuh">Simpan Profil</button>
                </form>
                <button type="button" class="tombol abu penuh mt tutup-ubah">Batal</button>
            </div>
        </details>
    </div>

    <a href="{{ route('bantuan') }}" class="tombol garis penuh" style="margin-bottom:12px">📣 Bantuan & keluhan</a>
    <a href="{{ route('info.tentang') }}" class="tombol garis penuh" style="margin-bottom:12px">ℹ️ Tentang Andong’s Delivery</a>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="tombol abu penuh">Keluar</button>
    </form>
@endsection

@push('script')
    <script>
        // Tombol Batal: tutup lagi form ubah data
        document.querySelector('.tutup-ubah')?.addEventListener('click', function () {
            this.closest('details').open = false;
        });
    </script>
@endpush
