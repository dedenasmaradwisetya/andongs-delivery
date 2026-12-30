@extends('layouts.driver')

@section('judul', 'Pendapatan')
@section('judul-atas', 'Pendapatan')

@section('isi')
    @php($rp = fn ($n) => \App\Models\Order::rupiah($n))
    @php($ini = $mingguan->first())

    {{-- Pendapatan minggu ini (seperti Grab Driver) --}}
    <div class="kartu kartu-minggu">
        <div class="label pudar"><small>Pendapatan minggu ini · {{ $ini['mulai']->translatedFormat('d M') }} – {{ $ini['sampai']->translatedFormat('d M Y') }}</small></div>
        <div class="order-harga angka-minggu">{{ $rp($pendapatanMingguIni) }}</div>
        <small class="pudar">{{ $ini['jumlah'] }} order selesai · mulai lagi dari Rp0 setiap Senin 00.00</small>
        <hr style="border: 0; border-top: 1px solid var(--garis); margin: 12px 0">
        <div class="statistik">
            <div>
                <div class="label">Hari ini</div>
                <div class="angka">{{ $rp($pendapatanHariIni) }}</div>
            </div>
            <div class="garis-pisah">
                <div class="label">Total sejak gabung ({{ $jumlahTotal }} order)</div>
                <div class="angka">{{ $rp($pendapatanTotal) }}</div>
            </div>
        </div>
    </div>

    {{-- Rekap per minggu --}}
    @php($tertinggi = max(1, $mingguan->max('pendapatan')))
    <details class="kartu lipat rekap-minggu" @if ($tab === 'selesai' && ! request('page')) open @endif>
        <summary>📊 Rekap per minggu (8 minggu terakhir)</summary>
        @foreach ($mingguan as $i => $m)
            <div class="baris-minggu {{ $i === 0 ? 'ini' : '' }}">
                <div class="label-minggu">
                    <b>{{ $i === 0 ? 'Minggu ini' : ($i === 1 ? 'Minggu lalu' : $m['mulai']->translatedFormat('d M').' – '.$m['sampai']->translatedFormat('d M')) }}</b>
                    <small class="pudar">{{ $m['jumlah'] }} order</small>
                </div>
                <div class="batang-minggu" aria-hidden="true"><span style="width: {{ round($m['pendapatan'] / $tertinggi * 100) }}%"></span></div>
                <div class="nilai-minggu">{{ $rp($m['pendapatan']) }}</div>
            </div>
        @endforeach
    </details>

    {{-- Tab: order selesai / dibatalkan --}}
    <div class="tab-riwayat">
        <a href="{{ route('driver.riwayat') }}" class="{{ $tab === 'selesai' ? 'aktif' : '' }}">✅ Selesai ({{ $jumlahTotal }})</a>
        <a href="{{ route('driver.riwayat', ['tab' => 'batal']) }}" class="{{ $tab === 'batal' ? 'aktif' : '' }}">❌ Dibatalkan ({{ $jumlahBatal }})</a>
    </div>

    @php($tanggalSebelumnya = null)

    {{-- ================= TAB: SELESAI ================= --}}
    @if ($tab === 'selesai')
        @forelse ($orders as $order)
            @if ($order->selesai_at->toDateString() !== $tanggalSebelumnya)
                @php($tanggalSebelumnya = $order->selesai_at->toDateString())
                @include('driver._label-tanggal', ['tanggal' => $order->selesai_at])
            @endif

            <a href="{{ route('driver.order.show', $order) }}" class="kartu" style="display: block; color: inherit; text-decoration: none">
                <div class="order-kepala mb-0">
                    <div>
                        <span class="lencana {{ $order->layanan }}">{{ $order->ikonLayanan() }} {{ $order->namaLayanan() }}</span>
                        <div class="mt"><strong>{{ $order->alamat_tujuan }}</strong></div>
                        <small>{{ $order->selesai_at->format('H:i') }} · {{ $order->jarak_km }} km · {{ $order->konsumen->name }}</small>
                    </div>
                    <span class="order-harga">+{{ \App\Models\Order::rupiah($order->pendapatanDriver()) }}</span>
                </div>
            </a>
        @empty
            <div class="kartu kosong">
                <div class="ikon-besar">🧾</div>
                Belum ada order yang selesai.
            </div>
        @endforelse

        @include('driver._halaman', ['data' => $orders])

    {{-- ================= TAB: DIBATALKAN ================= --}}
    @else
        @forelse ($daftarBatal as $batal)
            @if ($batal->created_at->toDateString() !== $tanggalSebelumnya)
                @php($tanggalSebelumnya = $batal->created_at->toDateString())
                @include('driver._label-tanggal', ['tanggal' => $batal->created_at])
            @endif

            <div class="kartu">
                <div class="order-kepala mb-0">
                    <div>
                        <span class="lencana {{ $batal->order->layanan }}">{{ $batal->order->ikonLayanan() }} {{ $batal->order->namaLayanan() }}</span>
                        <div class="mt"><strong>{{ $batal->order->alamat_jemput }}</strong></div>
                        <small>{{ $batal->created_at->format('H:i') }} · {{ $batal->order->kode }} · {{ $batal->order->konsumen->name }}</small>
                    </div>
                    <span class="lencana abu">Dibatalkan</span>
                </div>
                <div class="alasan-batal">
                    <strong>Alasan:</strong> {{ $batal->alasan }}
                    @if ($batal->catatan)
                        <br><small>“{{ $batal->catatan }}”</small>
                    @endif
                </div>
            </div>
        @empty
            <div class="kartu kosong">
                <div class="ikon-besar">👍</div>
                Belum pernah membatalkan order. Pertahankan!
            </div>
        @endforelse

        @include('driver._halaman', ['data' => $daftarBatal])
    @endif
@endsection
