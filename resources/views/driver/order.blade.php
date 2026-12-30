@extends('layouts.driver')

@section('judul', 'Order '.$order->kode)
@section('judul-atas', $order->ikonLayanan().' '.$order->namaLayanan())
@section('kembali', route('driver.dashboard'))

@section('isi')
    {{-- Peta navigasi (hanya saat order sedang dikerjakan) --}}
    @if ($peta)
        @include('driver._peta', ['peta' => $peta])
    @endif

    @include('driver._ruta-gabungan', ['order' => $order])

    <div class="kartu">
        <div class="order-kepala">
            <small>{{ $order->kode }}</small>
            <span class="lencana {{ in_array($order->status, ['selesai', 'dibatalkan']) ? 'abu' : $order->layanan }}">
                {{ $order->labelStatus() }}
            </span>
        </div>

        {{-- Progres status (hanya untuk order milik driver ini) --}}
        @if ($order->driver_id)
            @php($posisi = array_search($order->status, \App\Models\Order::ALUR_STATUS))
            <div class="langkah">
                <div class="{{ $posisi >= 1 ? 'sudah' : '' }}">Diterima</div>
                <div class="{{ $posisi >= 2 ? 'sudah' : '' }}">Berangkat</div>
                <div class="{{ $posisi >= 3 ? 'sudah' : '' }}">{{ $order->layanan === 'ride' ? 'Dijemput' : 'Diambil' }}</div>
                <div class="{{ $posisi >= 4 ? 'sudah' : '' }}">Selesai</div>
            </div>
        @endif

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

        @if ($order->detail)
            <div class="label-rute pudar"><small>
                {{ $order->labelDetail() }}
            </small></div>
            <div class="catatan">{{ $order->detail }}</div>
        @endif

        @if ($order->layanan === 'send')
            <div class="info-baris"><span class="pudar">Penerima</span><span class="nilai">{{ $order->nama_penerima }}{{ $order->driver_id ? ' · '.$order->hp_penerima : '' }}</span></div>
        @endif
        <div class="info-baris"><span class="pudar">Jarak</span><span class="nilai">{{ $order->jarak_km }} km</span></div>
        <div class="info-baris"><span class="pudar">Ongkos</span><span class="nilai">{{ \App\Models\Order::rupiah($order->ongkos) }}</span></div>
        @if ($order->layanan === 'food')
            <div class="info-baris"><span class="pudar">Harga {{ $order->sebutan('barang') }} (talangan)</span><span class="nilai">{{ \App\Models\Order::rupiah($order->harga_makanan) }}</span></div>
        @endif
        @if ($order->pakaiVoucher())
            <div class="info-baris baris-hemat"><span>🎟️ Voucher pemesan <b>{{ $order->kode_voucher }}</b></span><span class="nilai">−{{ \App\Models\Order::rupiah($order->diskon_voucher) }}</span></div>
        @endif
        @if ($order->layanan === 'food' || $order->pakaiVoucher())
            <div class="info-baris"><span class="pudar">{{ $order->isTunai() ? 'Tagih ke pemesan' : 'Total dibayar pemesan' }}</span><span class="nilai">{{ \App\Models\Order::rupiah($order->totalBayar()) }}</span></div>
        @endif
        <div class="info-baris"><span class="pudar">Pendapatanmu (80%)</span><span class="nilai order-harga">{{ \App\Models\Order::rupiah($order->pendapatanDriver()) }}</span></div>
        <div class="info-baris"><span class="pudar">Pembayaran</span><span class="nilai"><span class="lencana {{ $order->isTunai() ? '' : 'spay' }}">{{ $order->labelBayar() }}</span></span></div>

        {{-- Penjelasan uang untuk driver --}}
        <div class="info-uang {{ $order->isTunai() ? '' : 'spay' }}">
            @if ($order->isTunai())
                💵 Terima <b>tunai {{ \App\Models\Order::rupiah($order->totalBayar()) }}</b> dari pemesan.
                Potongan aplikasi <b>{{ \App\Models\Order::rupiah($order->potonganAplikasi()) }}</b>
                {{ $order->status === 'selesai' ? 'sudah diambil' : 'akan diambil' }} dari saldo ShopeePay kamu.
                @if ($order->pakaiVoucher())
                    <br>🎟️ Pemesan pakai voucher, jadi tunai yang diterima kurang <b>{{ \App\Models\Order::rupiah($order->diskon_voucher) }}</b>.
                    Tenang, kekurangannya <b>diganti Andong’s ke saldo</b> kamu saat order selesai.
                @endif
            @else
                {{ $order->metode_bayar === 'qris' ? '🔳' : '🟠' }} Pemesan sudah bayar lewat {{ $order->namaBayar() }}, <b>jangan tagih tunai</b>.
                <b>{{ \App\Models\Order::rupiah($order->masukKeSaldo()) }}</b>
                {{ $order->status === 'selesai' ? 'sudah masuk' : 'masuk' }} ke saldo kamu saat order selesai{{ $order->harga_makanan ? ' (termasuk talangan '.$order->sebutan('barang').')' : '' }}.
            @endif
        </div>
    </div>

    {{-- Pemesan & foto patokan --}}
    @include('driver._patokan', ['order' => $order])

    {{-- Tombol aksi --}}
    @if ($order->status === 'mencari')
        <div class="kartu kosong"><small class="pudar">Order ini sudah tidak ditugaskan ke kamu.</small></div>
    @elseif ($order->status === 'diterima' && $order->menungguGiliranAmbil())
        <div class="pesan teks-tengah">⏳ Pesanan ini diambil setelah pesanan sebelumnya. Lihat nomor urut di Rute gabungan.</div>
    @elseif ($order->status === 'dalam_perjalanan' && $order->masihAdaYangBelumDiambil())
        <div class="pesan teks-tengah">📦 Pesanan ini sudah diambil. Ambil pesanan lain dulu, baru antar semuanya sekali jalan.</div>
    @elseif ($order->status === 'diterima')
        {{-- Order masuk: langsung bisa berangkat. Chat pemesan opsional. --}}
        <div class="kartu">
            <form method="POST" action="{{ route('driver.order.lanjut', $order) }}">
                @csrf
                <button type="submit" class="tombol penuh" id="tombol-berangkat">
                    {{ $order->labelTombolLanjut() }}
                </button>
            </form>
            <p class="teks-tengah mt mb-0">
                <small class="pudar">Perlu tanya lokasi atau detail? Hubungi {{ $order->layanan === 'ride' ? 'penumpang' : 'pemesan' }} (opsional):</small>
            </p>
            <div class="mt">@include('driver._tombol-kontak', ['order' => $order])</div>
        </div>
    @elseif ($order->labelTombolLanjut())
        <form method="POST" action="{{ route('driver.order.lanjut', $order) }}"
              onsubmit="return confirm('{{ $order->labelTombolLanjut() }}?')">
            @csrf
            <button type="submit" class="tombol penuh">{{ $order->labelTombolLanjut() }}</button>
        </form>
    @elseif ($order->status === 'selesai')
        <div class="pesan sukses teks-tengah">Order selesai {{ $order->selesai_at?->translatedFormat('d M Y, H:i') }}</div>
        @if ($order->tip > 0)
            <div class="pesan sukses teks-tengah">💝 Tip dari pemesan {{ \App\Models\Order::rupiah($order->tip) }} sudah masuk ke saldo kamu.</div>
        @endif
        @if ($order->rating)
            <div class="kartu teks-tengah">
                <small class="pudar">Penilaian dari pemesan</small>
                <div class="bintang-tampil">{{ str_repeat('★', $order->rating) }}<span>{{ str_repeat('★', 5 - $order->rating) }}</span></div>
                @if ($order->ulasan) <div class="catatan mb-0">“{{ $order->ulasan }}”</div> @endif
            </div>
        @endif
    @elseif ($order->status === 'dibatalkan')
        <div class="pesan gagal teks-tengah">Order ini dibatalkan oleh pemesan{{ $order->dibatalkan_at ? ' pukul '.$order->dibatalkan_at->format('H:i') : '' }}.</div>
    @endif

    {{-- Mode demo: unggah foto dari konsumen --}}
    @if (config('hayu.mode_demo') && ! $order->dari_aplikasi && $order->driver_id === auth()->id() && ! in_array($order->status, ['selesai', 'dibatalkan']))
        @include('driver._unggah-demo', ['order' => $order])
    @endif

    {{-- Pembatalan order oleh driver --}}
    @if ($order->driver_id === auth()->id() && $order->bisaDibatalkanDriver())
        <details class="kartu batal-order" @if ($errors->has('alasan') || $errors->has('catatan')) open @endif>
            <summary>Batalkan order ini</summary>

            <form method="POST" action="{{ route('driver.order.batal', $order) }}"
                  onsubmit="return confirm('Yakin batalkan order ini? Order akan diberikan ke driver lain.')">
                @csrf
                <p class="pudar"><small>Pilih alasan pembatalan:</small></p>

                <div class="pilihan-alasan">
                    @foreach ($order->pilihanAlasanBatal() as $alasan)
                        <label class="alasan">
                            <input type="radio" name="alasan" value="{{ $alasan }}" @checked(old('alasan') === $alasan) required>
                            <span>{{ $alasan }}</span>
                        </label>
                    @endforeach
                </div>
                @error('alasan') <div class="error">{{ $message }}</div> @enderror

                <div class="kolom mt">
                    <label for="catatan">Keterangan tambahan <span class="pudar">(wajib kalau pilih "Lainnya")</span></label>
                    <textarea id="catatan" name="catatan" rows="2" maxlength="200"
                              placeholder="Contoh: ban bocor di Jl. Otista">{{ old('catatan') }}</textarea>
                    @error('catatan') <div class="error">{{ $message }}</div> @enderror
                </div>

                <button type="submit" class="tombol merah penuh">Batalkan Order</button>
            </form>
        </details>
    @elseif ($order->driver_id === auth()->id() && $order->status === 'dalam_perjalanan')
        <p class="teks-tengah mt"><small class="pudar">Order yang sudah dijemput / diambil tidak bisa dibatalkan.</small></p>
    @endif

    <p style="text-align:center; margin-top:14px">
        <a href="{{ route('bantuan', ['order' => $order->id]) }}" class="tautan-kecil">📣 Ada masalah dengan pesanan ini? Laporkan ke admin</a>
    </p>
@endsection

{{-- Pantau status: kalau pemesan membatalkan / order diambil driver lain, halaman dimuat ulang --}}
@if (in_array($order->status, ['mencari', 'diterima']))
    @push('script')
        <script>
            (function () {
                const awal = @json($order->status);
                setInterval(async function () {
                    try {
                        const res = await fetch(@json(route('driver.order.status', $order)), { headers: { Accept: 'application/json' } });
                        const beranda = @json(route('driver.dashboard'));
                        if (!res.ok) { location.href = beranda; return; }
                        const data = await res.json();
                        if (data.status === awal) return;
                        // Order yang masih dilihat-lihat ternyata diambil driver lain -> kembali ke beranda
                        if (awal === 'mencari') location.href = beranda; else location.reload();
                    } catch (e) { /* koneksi putus sebentar */ }
                }, 5000);
            })();
        </script>
    @endpush
@endif

@if (session('orderBaru'))
    @push('script')
        <script>
            // Bunyi "ting-ting" + getar saat order baru masuk (kalau browser mengizinkan)
            (function () {
                try { navigator.vibrate && navigator.vibrate([200, 100, 200]); } catch (e) {}
                try {
                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                    [0, 0.25].forEach(function (mulai) {
                        const osc = ctx.createOscillator(), gain = ctx.createGain();
                        osc.frequency.value = 880; osc.connect(gain); gain.connect(ctx.destination);
                        gain.gain.setValueAtTime(0.25, ctx.currentTime + mulai);
                        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + mulai + 0.2);
                        osc.start(ctx.currentTime + mulai); osc.stop(ctx.currentTime + mulai + 0.2);
                    });
                } catch (e) {}
                document.querySelector('.pesan.sukses')?.classList.add('order-baru');
            })();
        </script>
    @endpush
@endif
