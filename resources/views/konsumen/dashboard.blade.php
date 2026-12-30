@extends('layouts.konsumen')

@section('judul', 'Beranda')
@section('sub-atas', 'Badé ka mana dinten ieu? (Mau ke mana hari ini?)')

@section('isi')
    <div class="beranda-grid">
        {{-- ================= Kolom utama ================= --}}
        <div class="kolom-utama">
            {{-- Pilih layanan + kotak "mau ke mana" --}}
            <div class="kartu">
                <a href="{{ route('konsumen.pesan', 'ride') }}" class="kotak-cari-palsu">
                    <span>🔎</span> Mau ke mana? Ketik tujuanmu…
                </a>
                <div class="layanan-pilih">
                    @foreach (\App\Models\Order::LAYANAN as $kode => $layanan)
                        <a href="{{ route('konsumen.pesan', $kode) }}" class="item item-{{ $kode }}">
                            <span class="ikon">{{ $layanan['ikon'] }}</span>
                            <span class="judul">{{ $layanan['nama'] }}</span>
                            <span class="ket">{{ $layanan['keterangan'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Pesanan yang sedang berjalan --}}
            @if ($orderBerjalan->isNotEmpty())
                <div class="kartu-judul">Pesanan berjalan ({{ $orderBerjalan->count() }})</div>
                @foreach ($orderBerjalan as $order)
                    @include('konsumen._kartu-pesanan', ['order' => $order])
                @endforeach

                @push('script')
                    <script>
                        // Perbarui beranda supaya status pesanan selalu terbaru
                        setTimeout(() => location.reload(), 10000);
                    </script>
                @endpush
            @endif

            {{-- Minta penilaian untuk pesanan yang baru selesai --}}
            @foreach ($belumDinilai as $order)
                <a href="{{ route('konsumen.order.show', $order) }}#nilai" class="kartu ajak-nilai">
                    <span class="ikon-besar-kecil">⭐</span>
                    <span>
                        <strong>Kumaha perjalananmu bersama {{ $order->driver->name }}?</strong><br>
                        <small class="pudar">{{ $order->ikonLayanan() }} {{ $order->namaLayanan() }} · {{ $order->selesai_at?->diffForHumans() }}. Ketuk untuk beri bintang.</small>
                    </span>
                    <span class="panah">›</span>
                </a>
            @endforeach

            {{-- Tujuan populer: satu ketukan langsung ke Jemput Dong dengan tujuan terisi --}}
            @if (! empty($tujuanPopuler))
                <div class="judul-bagian-beranda">
                    <span>📍 Tujuan populer di Subang</span>
                </div>
                <div class="geser-tujuan">
                    @foreach ($tujuanPopuler as $i => $t)
                        <a href="{{ route('konsumen.pesan', ['layanan' => 'ride', 'tujuan' => $i]) }}" class="kartu-tujuan">
                            <span class="ikon-tujuan">{{ \App\Support\IkonTempat::untuk($t['nama']) }}</span>
                            <b>{{ \Illuminate\Support\Str::before($t['nama'], ',') }}</b>
                            <small>Antar ke sini →</small>
                        </a>
                    @endforeach
                </div>
            @endif

            {{-- Restoran pilihan Beli Dong --}}
            @if (! empty($restoranPilihan))
                <div class="judul-bagian-beranda">
                    <span>🛍️ Lapar atau mau belanja? Beli Dong</span>
                    <a href="{{ route('konsumen.pesan', 'food') }}">Lihat semua</a>
                </div>
                <div class="grid-resto">
                    @foreach ($restoranPilihan as $i => $resto)
                        @php($namaPendek = \Illuminate\Support\Str::before($resto['nama'], ','))
                        <a href="{{ route('konsumen.pesan', ['layanan' => 'food', 'resto' => $i]) }}" class="kartu kartu-resto-mini">
                            @include('partials.logo-resto', ['nama' => $namaPendek])
                            <span class="isi-resto">
                                <strong>{{ $namaPendek }}</strong>
                                <small class="pudar">{{ implode(' · ', array_slice(array_keys($resto['menu']), 0, 2)) }}</small>
                                <small class="teks-hijau">Mulai {{ \App\Models\Order::rupiah(min($resto['menu'])) }}
                                    @unless (empty($resto['harga_coret'])) <span class="lencana-diskon">🏷️ Promo</span> @endunless
                                </small>
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- ================= Kolom samping (di HP pindah ke bawah) ================= --}}
        <div class="kolom-samping">
            {{-- Angka singkat --}}
            <div class="kartu statistik-beranda">
                <div><b>{{ $driverSiap }}</b><small>driver siap antar sekarang</small></div>
                <div><b>{{ count($restoranPilihan) }}{{ count($restoranPilihan) >= 6 ? '+' : '' }}</b><small>mitra usaha di Beli Dong</small></div>
                <div><b>{{ $jumlahSelesai }}</b><small>pesananmu yang selesai</small></div>
            </div>

            {{-- Promo / voucher --}}
            @if (! empty($voucher))
                <div class="judul-bagian-beranda"><span>🎟️ Promo buat kamu</span></div>
                <div class="daftar-promo">
                    @foreach ($voucher as $kode => $v)
                        <div class="kartu kartu-promo-voucher">
                            <div>
                                <b>{{ $v['judul'] }}</b>
                                <small class="pudar">
                                    Untuk {{ collect($v['layanan'])->map(fn ($l) => \App\Models\Order::LAYANAN[$l]['nama'] ?? $l)->implode(', ') }}@if ($v['min'] > 0), min. {{ \App\Models\Order::rupiah($v['min']) }}@endif
                                </small>
                            </div>
                            <button type="button" class="kode-voucher" data-kode="{{ $kode }}" title="Salin kode">{{ $kode }}</button>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Riwayat singkat --}}
            @if ($pesananTerakhir->isNotEmpty())
                <div class="judul-bagian-beranda">
                    <span>🧾 Pesanan terakhir</span>
                    <a href="{{ route('konsumen.pesanan', ['tab' => 'selesai']) }}">Semua</a>
                </div>
                <div class="kartu daftar-terakhir">
                    @foreach ($pesananTerakhir as $o)
                        <div class="baris-terakhir">
                            <span class="ikon-terakhir">{{ $o->ikonLayanan() }}</span>
                            <span class="isi-terakhir">
                                <b>{{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::before($o->alamat_tujuan, ','), 30) }}</b>
                                <small class="pudar">{{ $o->namaLayanan() }} · {{ $o->selesai_at?->translatedFormat('d M') }}</small>
                            </span>
                            <a href="{{ route('konsumen.pesan', $o->layanan) }}" class="tautan-kecil">Pesan lagi</a>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Info singkat --}}
            <div class="judul-bagian-beranda"><span>Naha kedah Andong’s? (Kenapa Andong’s?)</span></div>
            <div class="kartu">
                <div class="info-keunggulan">
                    <div><span>📍</span><b>Urang Subang</b><small>Driver warga lokal yang hafal jalan, ti Jalancagak dugi ka Pamanukan.</small></div>
                    <div><span>💸</span><b>Tarif jelas</b><small>Ongkos tampil sebelum memesan, dihitung dari jarak.</small></div>
                    <div><span>💬</span><b>Chat driver</b><small>Kabari patokan langsung dari aplikasi.</small></div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script>
        // Ketuk kode voucher: salin ke clipboard
        document.querySelectorAll('.kode-voucher').forEach(function (tombol) {
            tombol.addEventListener('click', function () {
                const kode = tombol.dataset.kode;
                (navigator.clipboard ? navigator.clipboard.writeText(kode) : Promise.reject()).then(function () {
                    tombol.textContent = 'Tersalin ✓';
                }).catch(function () {
                    tombol.textContent = kode;
                }).finally(function () {
                    setTimeout(function () { tombol.textContent = kode; }, 1500);
                });
            });
        });
    </script>
@endpush
