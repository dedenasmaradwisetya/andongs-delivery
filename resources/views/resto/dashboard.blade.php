@extends('layouts.resto')

@section('judul', 'Beranda')

@section('isi')
    @php($rp = fn ($n) => \App\Models\Order::rupiah($n))
    @php($bukaSekarang = $r->aktif && $r->buka)

    <div class="kartu">
        <div class="saklar">
            <div>
                <div class="status {{ $bukaSekarang ? 'on' : 'off' }}"><span class="titik {{ $bukaSekarang ? 'on' : '' }}"></span> {{ $bukaSekarang ? 'Sedang buka' : 'Sedang tutup' }}</div>
                <small>{{ ! $r->aktif ? 'Ditutup admin' : ($r->buka ? 'Pelanggan bisa memesan' : 'Pelanggan tidak bisa memesan') }}</small>
            </div>
            @if ($r->aktif)
                <form method="POST" action="{{ route('resto.buka') }}">
                    @csrf
                    <button type="submit" class="tombol {{ $r->buka ? 'abu' : '' }}">{{ $r->buka ? 'Tutup' : 'Buka' }}</button>
                </form>
            @endif
        </div>
    </div>

    @unless ($r->aktif)
        <div class="pesan gagal">⚠️ Usahamu sedang ditutup admin. <a href="https://wa.me/{{ config('hayu.usaha.whatsapp_link') }}" target="_blank" rel="noopener">Hubungi admin</a> untuk membukanya lagi.</div>
    @endunless
    @if (! $menuTersedia)
        <div class="pesan gagal">⚠️ Belum ada {{ $r->sebutan('item') }} yang tersedia, jadi usahamu belum tampil di Beli Dong. <a href="{{ route('resto.menu') }}">Tambah {{ $r->sebutan('item') }}</a></div>
    @endif
    @unless ($dalamArea)
        <div class="pesan gagal">⚠️ Usahamu di luar area layanan sekarang ({{ \App\Support\WilayahSubang::nama() }}), jadi belum bisa dipesan.</div>
    @endunless

    <div class="kartu statistik">
        <div><div class="label">Penjualan hari ini</div><div class="angka">{{ $rp($hariIni['penjualan']) }}</div></div>
        <div class="garis-pisah"><div class="label">Pesanan selesai hari ini</div><div class="angka">{{ $hariIni['jumlah'] }}</div></div>
    </div>
    <p class="pudar teks-tengah"><small>Total: {{ $total['jumlah'] }} pesanan · {{ $rp($total['penjualan']) }}</small></p>

    <div class="kartu-judul">Pesanan berjalan</div>
    @forelse ($berjalan as $o)
        @include('resto._pesanan', ['o' => $o])
    @empty
        <div class="kartu kosong"><div class="ikon-besar">{{ $r->sebutan('ikon') }}</div>Belum ada pesanan berjalan.<br><small>Halaman ini diperbarui otomatis.</small></div>
    @endforelse
@endsection

@push('script')
    {{-- Pesanan baru muncul tanpa perlu memuat ulang manual --}}
    <script>setInterval(() => { if (!document.hidden) location.reload(); }, 20000);</script>
@endpush
