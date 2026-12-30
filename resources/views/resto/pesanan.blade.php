@extends('layouts.resto')

@section('judul', 'Pesanan')
@section('sub-atas', 'Semua pesanan')

@section('isi')
    @forelse ($orders as $o)
        @include('resto._pesanan', ['o' => $o])
    @empty
        <div class="kartu kosong"><div class="ikon-besar">🧾</div>Belum ada pesanan.</div>
    @endforelse

    @if ($orders->hasPages())
        <div class="dua-kolom">
            @if ($orders->previousPageUrl()) <a href="{{ $orders->previousPageUrl() }}" class="tombol garis">← Lebih baru</a> @endif
            @if ($orders->nextPageUrl()) <a href="{{ $orders->nextPageUrl() }}" class="tombol garis">Lebih lama →</a> @endif
        </div>
    @endif
@endsection
