@extends('layouts.admin')

@php($baru = ! $user->exists)
@section('judul', $baru ? 'Tambah Driver' : 'Ubah Data Driver')

@section('isi')
    <p><a href="{{ $baru ? route('admin.driver.index') : route('admin.driver.show', $user) }}" class="tautan-kecil">← Kembali</a></p>
    <div class="kartu" style="max-width: 760px">
        <form method="POST" action="{{ $baru ? route('admin.driver.store') : route('admin.driver.update', $user) }}" class="form-admin">
            @csrf
            @unless ($baru) @method('PUT') @endunless

            <div class="penuh"><h2 style="margin:0;font-size:16px">👤 Data diri</h2></div>
            <div class="penuh">
                <label for="name">Nama lengkap (sesuai KTP)</label>
                <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="100">
            </div>
            <div>
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="100">
            </div>
            <div>
                <label for="no_hp">No. HP</label>
                <input type="tel" id="no_hp" name="no_hp" value="{{ old('no_hp', $user->no_hp) }}" required placeholder="08xxxxxxxxxx">
            </div>

            <div class="penuh"><h2 style="margin:8px 0 0;font-size:16px">🛵 Motor & ShopeePay</h2></div>
            <div>
                <label for="merk_motor">Merk & tipe motor</label>
                <input type="text" id="merk_motor" name="merk_motor" value="{{ old('merk_motor', $profil->merk_motor) }}" required maxlength="50" placeholder="mis. Honda Beat">
                <small>Ikon motor di peta otomatis mengikuti merk.</small>
            </div>
            <div>
                <label for="plat_nomor">Plat nomor</label>
                <input type="text" id="plat_nomor" name="plat_nomor" value="{{ old('plat_nomor', $profil->plat_nomor) }}" required maxlength="15" placeholder="T 1234 AB">
            </div>
            <div class="penuh">
                <label for="shopeepay_hp">No. HP ShopeePay <span class="pudar">(opsional)</span></label>
                <input type="tel" id="shopeepay_hp" name="shopeepay_hp" value="{{ old('shopeepay_hp', $profil->shopeepay_hp) }}" placeholder="08xxxxxxxxxx">
                <small>Driver baru bisa menerima order setelah ShopeePay terhubung.</small>
            </div>

            @if ($baru)
                <div class="penuh"><h2 style="margin:8px 0 0;font-size:16px">🔐 Password awal</h2></div>
                <div><label for="password">Password</label><input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"></div>
                <div><label for="password_confirmation">Ulangi password</label><input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password"></div>
                <div class="penuh"><small>Driver yang ditambahkan admin langsung berstatus <b>terverifikasi</b> (dokumen sudah diperiksa admin). Minta driver mengganti password setelah login.</small></div>
            @endif

            <div class="penuh aksi-baris">
                <button type="submit" class="tombol">{{ $baru ? 'Tambah driver' : 'Simpan perubahan' }}</button>
                <a href="{{ $baru ? route('admin.driver.index') : route('admin.driver.show', $user) }}" class="tombol abu">Batal</a>
            </div>
        </form>
    </div>
@endsection
