@extends('layouts.admin')

@php($baru = ! $user->exists)
@section('judul', $baru ? 'Tambah Konsumen' : 'Ubah Data Konsumen')

@section('isi')
    <p><a href="{{ $baru ? route('admin.konsumen.index') : route('admin.konsumen.show', $user) }}" class="tautan-kecil">← Kembali</a></p>
    <div class="kartu" style="max-width: 760px">
        <form method="POST" action="{{ $baru ? route('admin.konsumen.store') : route('admin.konsumen.update', $user) }}" class="form-admin">
            @csrf
            @unless ($baru) @method('PUT') @endunless
            <div class="penuh">
                <label for="name">Nama lengkap</label>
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
            @if ($baru)
                <div><label for="password">Password awal</label><input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"></div>
                <div><label for="password_confirmation">Ulangi password</label><input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password"></div>
                <div class="penuh"><small>Cocok untuk mendaftarkan pelanggan yang kesulitan mendaftar sendiri (mis. orang tua). Minta mereka mengganti password setelah login.</small></div>
            @endif
            <div class="penuh aksi-baris">
                <button type="submit" class="tombol">{{ $baru ? 'Tambah konsumen' : 'Simpan perubahan' }}</button>
                <a href="{{ $baru ? route('admin.konsumen.index') : route('admin.konsumen.show', $user) }}" class="tombol abu">Batal</a>
            </div>
        </form>
    </div>
@endsection
