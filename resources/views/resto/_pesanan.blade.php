{{-- Satu pesanan dari sudut pandang resto. Alamat & nomor HP pelanggan sengaja tidak ditampilkan. Variabel: $o --}}
<div class="kartu">
    <div class="order-kepala">
        <strong>{{ $o->kode }}</strong>
        <span class="lencana {{ $o->status === 'dibatalkan' ? 'abu' : '' }}">{{ $o->labelStatus() }}</span>
    </div>
    <p style="white-space:pre-line; margin:8px 0">{{ $o->detail }}</p>
    <div class="info-baris"><span class="pudar">Total {{ $o->sebutan('barang') }}</span><span class="nilai">{{ \App\Models\Order::rupiah($o->harga_makanan) }}</span></div>
    <div class="info-baris"><span class="pudar">Pemesan</span><span class="nilai">{{ \App\Support\Sapaan::namaDepan($o->konsumen?->name ?? 'Pelanggan') }}</span></div>
    @if ($o->driver)
        <div class="info-baris"><span class="pudar">Driver</span><span class="nilai">{{ \App\Support\Sapaan::namaDepan($o->driver->name) }} · {{ $o->driver->driver?->plat_nomor }}</span></div>
    @endif
    <small class="pudar">{{ $o->created_at->translatedFormat('d M Y, H:i') }}</small>
</div>
