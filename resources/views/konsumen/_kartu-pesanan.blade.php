{{-- Kartu ringkas 1 pesanan milik konsumen. Variabel: $order --}}
<a href="{{ route('konsumen.order.show', $order) }}" class="kartu kartu-pesanan">
    <div class="order-kepala">
        <span class="lencana {{ $order->layanan }}">{{ $order->ikonLayanan() }} {{ $order->namaLayanan() }}</span>
        <span class="lencana {{ in_array($order->status, ['selesai', 'dibatalkan']) ? 'abu' : ($order->status === 'mencari' ? 'menunggu' : '') }}">
            @if ($order->status === 'mencari')<span class="titik on"></span>@endif{{ $order->labelStatusKonsumen() }}
        </span>
    </div>

    <div class="rute">
        <div class="titik-rute">
            <div class="label-rute">{{ $order->labelJemput() }}</div>
            <div class="alamat">{{ $order->alamat_jemput }}</div>
        </div>
        <div class="titik-rute tujuan">
            <div class="label-rute">Tujuan</div>
            <div class="alamat">{{ $order->alamat_tujuan }}</div>
        </div>
    </div>

    <div class="order-kepala mb-0">
        <small class="pudar">
            {{ $order->created_at->translatedFormat('d M, H:i') }}
            @if ($order->driver) · 🛵 {{ $order->driver->name }} @endif
            @if ($order->rating) · {{ str_repeat('★', $order->rating) }} @endif
        </small>
        <strong>{{ \App\Models\Order::rupiah($order->totalBayar()) }}</strong>
    </div>
</a>
