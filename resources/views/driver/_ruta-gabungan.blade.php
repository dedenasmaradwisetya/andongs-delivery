{{-- Rute gabungan: 2 order searah dari pemesan yang sama, titik dikerjakan berurutan --}}
@php($ruta = $order->rutaGabungan())
@if ($ruta)
    <div class="kartu" style="border: 2px dashed var(--hijau)">
        <div class="kartu-judul" style="margin-top:0">🧭 Rute gabungan · {{ count($ruta) }} titik</div>
        <p class="pudar" style="margin:0 0 10px"><small>Dua pesanan searah dari pemesan yang sama. Kerjakan berurutan sesuai nomor: ambil semua dulu, baru antar.</small></p>
        @php($total = $order->totalGabungan())
        @if ($total)
            <div class="catatan" style="margin-bottom:10px">
                💰 Ongkos digabung ({{ $total['jumlah'] }} pesanan, 1 kali antar): ongkos {{ \App\Models\Order::rupiah($total['ongkos']) }},
                bagian kamu <b>{{ \App\Models\Order::rupiah($total['pendapatan']) }}</b>.
                @if ($total['tunai']) Tagih tunai total <b>{{ \App\Models\Order::rupiah($total['tunai']) }}</b>. @endif
            </div>
        @endif
        @php($giliran = collect($ruta)->search(fn ($x) => ! $x['selesai']))
        @foreach ($ruta as $t)
            <div style="display:flex; gap:10px; align-items:flex-start; margin-bottom:10px; {{ $t['selesai'] ? 'opacity:.55' : '' }}">
                <span style="flex:0 0 26px; height:26px; border-radius:50%; background:var(--hijau); color:#fff; font-weight:700; display:flex; align-items:center; justify-content:center">{{ $t['selesai'] ? '✓' : $t['no'] }}</span>
                <div>
                    <div class="label-rute">{{ $t['judul'] }}@if ($loop->index === $giliran) <span class="lencana">sekarang</span>@endif</div>
                    <div class="alamat">{{ $t['alamat'] }}</div>
                    <small class="pudar">{{ implode(' · ', $t['kode']) }}</small>
                    @if ($t['id'] && $t['id'] !== $order->id)
                        · <a href="{{ route('driver.order.show', $t['id']) }}">Buka order ini</a>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@endif
