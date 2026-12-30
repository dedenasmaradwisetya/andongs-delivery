@extends('layouts.resto')

@section('judul', 'Profil')
@section('sub-atas', $user->email)

@section('isi')
    <div class="kartu">
        <div class="kartu-judul" style="margin-top:0">Usaha</div>
        <div class="info-baris"><span class="pudar">Nama</span><span class="nilai">{{ $r->nama }}</span></div>
        <div class="info-baris"><span class="pudar">Alamat</span><span class="nilai">{{ $r->alamat ?: '–' }}</span></div>
        <div class="info-baris"><span class="pudar">Jenis</span><span class="nilai">{{ $r->kategori }}</span></div>
        <form method="POST" action="{{ route('resto.profil.simpan') }}" class="mt">
            @csrf @method('PUT')
            <div class="kolom">
                <label for="jam_buka">Jam buka</label>
                <input type="text" id="jam_buka" name="jam_buka" value="{{ old('jam_buka', $r->jam_buka) }}" maxlength="30" placeholder="mis. 08.00 - 21.00">
                @error('jam_buka') <div class="error">{{ $message }}</div> @enderror
            </div>
            <button type="submit" class="tombol penuh">Simpan jam buka</button>
        </form>
        <p class="pudar mt mb-0"><small>Mau mengubah nama, alamat, atau lokasi? <a href="https://wa.me/{{ config('hayu.usaha.whatsapp_link') }}?text={{ rawurlencode('Sampurasun, saya pemilik '.$r->nama.' ingin mengubah data usaha.') }}" target="_blank" rel="noopener">Hubungi admin</a>.</small></p>
    </div>

    <div class="kartu">
        <div class="kartu-judul" style="margin-top:0">Pemilik</div>
        <div class="info-baris"><span class="pudar">Nama</span><span class="nilai">{{ $user->name }}</span></div>
        <div class="info-baris"><span class="pudar">Nomor HP</span><span class="nilai">{{ $user->no_hp }}</span></div>
        <div class="info-baris"><span class="pudar">Email</span><span class="nilai">{{ $user->email }}</span></div>
    </div>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="tombol abu penuh">Keluar</button>
    </form>
@endsection
