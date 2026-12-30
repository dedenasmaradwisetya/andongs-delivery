@extends('layouts.konsumen')

@section('judul', 'Pesanan Saya')
@section('judul-atas', 'Pesanan Saya')
@section('sub-atas', 'Total belanja selesai: '.\App\Models\Order::rupiah($totalBelanja))

@section('isi')
    <div class="kartu tab-pesanan">
        @foreach (['berjalan' => 'Berjalan', 'selesai' => 'Selesai', 'batal' => 'Dibatalkan'] as $kode => $label)
            <a href="{{ route('konsumen.pesanan', ['tab' => $kode]) }}" class="{{ $tab === $kode ? 'aktif' : '' }}">
                {{ $label }} <span>{{ $jumlah[$kode] }}</span>
            </a>
        @endforeach
    </div>

    @forelse ($orders as $order)
        @include('konsumen._kartu-pesanan', ['order' => $order])
    @empty
        <div class="kartu kosong">
            <div class="ikon-besar">{{ $tab === 'berjalan' ? '🛵' : ($tab === 'selesai' ? '🧾' : '🙅') }}</div>
            @if ($tab === 'berjalan')
                Belum ada pesanan yang berjalan.<br>
                <a href="{{ route('konsumen.dashboard') }}">Pesan sekarang →</a>
            @else
                Belum ada pesanan {{ $tab === 'selesai' ? 'yang selesai' : 'yang dibatalkan' }}.
            @endif
        </div>
    @endforelse

    @include('driver._halaman', ['data' => $orders])
@endsection
