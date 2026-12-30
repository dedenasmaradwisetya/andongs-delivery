@extends('layouts.tamu')

@section('judul', 'Halaman '.$peran)

@section('isi')
    <div class="kartu teks-tengah">
        <div class="kosong">
            <div class="ikon-besar">🚧</div>
            <h2>Halaman {{ $peran }}</h2>
            <p>Wilujeng sumping, {{ auth()->user()->name }}! Halaman untuk {{ strtolower($peran) }} sedang dibuat.</p>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="tombol abu penuh">Keluar</button>
        </form>
    </div>
@endsection
