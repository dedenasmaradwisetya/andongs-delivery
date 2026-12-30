{{-- Pemesan + foto & keterangan patokan. Variabel: $order --}}
@php($sudahDiterima = $order->driver_id === auth()->id())

<div class="kartu">
    <div class="pemesan">
        @include('partials.avatar', ['user' => $order->konsumen, 'ukuran' => 54])
        <div class="pemesan-info">
            <small class="pudar">{{ $order->layanan === 'ride' ? 'Penumpang' : 'Pemesan' }}</small>
            <div><strong>{{ $order->konsumen->name }}</strong></div>
        </div>
    </div>
    @if ($sudahDiterima && $order->status !== 'diterima')
        @include('driver._tombol-kontak', ['order' => $order])
    @endif
    @if ($order->layanan === 'ride' && $order->konsumen->urlFoto())
        <p class="mb-0 mt"><small class="pudar">Cocokkan wajah penumpang dengan foto di atas saat menjemput.</small></p>
    @endif
</div>

@if ($order->punyaPatokan())
    <div class="kartu">
        <div class="kartu-judul" style="margin-top: 0">📸 Patokan dari {{ $order->layanan === 'ride' ? 'penumpang' : 'pemesan' }}</div>

        @foreach ([
            ['judul' => $order->layanan === 'ride' ? 'Titik jemput' : ($order->layanan === 'send' ? 'Lokasi ambil barang' : ucfirst($order->sebutan('tempat'))),
             'teks' => $order->patokan_jemput, 'foto' => $order->urlFotoJemput(), 'kelas' => 'jemput'],
            ['judul' => $order->layanan === 'ride' ? 'Tujuan' : 'Rumah / lokasi antar',
             'teks' => $order->patokan_tujuan, 'foto' => $order->urlFotoTujuan(), 'kelas' => 'tujuan'],
        ] as $p)
            @if ($p['teks'] || $p['foto'])
                <div class="patokan patokan-{{ $p['kelas'] }}">
                    <div class="patokan-judul">{{ $p['kelas'] === 'jemput' ? '🟢' : '🟠' }} {{ $p['judul'] }}</div>
                    @if ($p['foto'])
                        <img src="{{ $p['foto'] }}" alt="Foto patokan {{ strtolower($p['judul']) }}"
                             class="foto-patokan foto-perbesar" data-judul="{{ $p['judul'] }}" loading="lazy">
                    @endif
                    @if ($p['teks'])
                        <div class="patokan-teks">“{{ $p['teks'] }}”</div>
                    @endif
                </div>
            @endif
        @endforeach
        <small class="pudar">Ketuk foto untuk memperbesar.</small>
    </div>
@endif

{{-- Jendela untuk memperbesar foto --}}
@once
    <dialog id="dialog-foto" class="dialog-foto">
        <form method="dialog"><button class="tutup-foto" aria-label="Tutup">✕</button></form>
        <img id="dialog-foto-img" src="" alt="">
        <div id="dialog-foto-judul" class="dialog-foto-judul"></div>
    </dialog>
    @push('script')
        <script>
            // Klik foto -> tampil besar
            document.querySelectorAll('.foto-perbesar').forEach(function (foto) {
                foto.addEventListener('click', function () {
                    const dialog = document.getElementById('dialog-foto');
                    document.getElementById('dialog-foto-img').src = foto.src;
                    document.getElementById('dialog-foto-judul').textContent = foto.dataset.judul || '';
                    dialog.showModal();
                });
            });
            // Klik di luar foto juga menutup
            document.getElementById('dialog-foto')?.addEventListener('click', function (e) {
                if (e.target === this) this.close();
            });
        </script>
    @endpush
@endonce
