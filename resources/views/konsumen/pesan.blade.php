@extends('layouts.konsumen')

@section('judul', $info['nama'])
@section('sapaan', $info['ikon'].' '.$info['nama'])
@section('judul-atas', match ($layanan) { 'food' => \Illuminate\Support\Str::before($resto['nama'], ','), 'send' => 'Badé ngirim ka mana?', default => 'Badé ka mana?' })
@section('kembali', $layanan === 'food' ? route('konsumen.pesan', 'food') : route('konsumen.dashboard'))

@php($rupiah = fn ($n) => \App\Models\Order::rupiah($n))

@section('isi')
    <form method="POST" action="{{ route('konsumen.pesan.simpan', $layanan) }}" enctype="multipart/form-data" id="form-pesan">
        @csrf

        {{-- Peta: ketuk untuk menandai titik --}}
        <div class="kartu kartu-peta">
            <div id="peta" class="peta" data-peta='@json($peta)'></div>
            <div class="peta-bawah">
                <div id="peta-info" class="peta-info">Pilih lokasi dari daftar, atau tandai sendiri di peta.</div>
            </div>
        </div>

        {{-- ================= Beli Dong: menu ================= --}}
        @if ($layanan === 'food')
            @php($sebut = \App\Models\Restoran::JENIS[$resto['jenis']])
            <input type="hidden" name="resto" value="{{ $resto['index'] }}">
            <input type="hidden" name="sidik" value="{{ \App\Support\DaftarRestoran::sidik($resto) }}">
            <div class="kartu">
                <div class="order-kepala">
                    <strong>{{ $sebut['ikon'] }} {{ ucfirst($sebut['item']) }}</strong>
                    <small class="pudar">{{ \Illuminate\Support\Str::after($resto['nama'], ', ') }}</small>
                </div>

                @foreach (array_keys($resto['menu']) as $i => $nama)
                    @php($harga = $resto['menu'][$nama])
                    @php($coret = $resto['harga_coret'][$nama] ?? null)
                    <div class="baris-menu">
                        <div>
                            <div class="nama-menu">{{ $nama }}</div>
                            <div class="harga-menu">
                                {{ $rupiah($harga) }}
                                @if ($coret)
                                    <s class="harga-coret">{{ $rupiah($coret) }}</s>
                                    <span class="lencana-diskon">Hemat {{ $rupiah($coret - $harga) }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="atur-jumlah" data-harga="{{ $harga }}" data-coret="{{ $coret ?? $harga }}">
                            <button type="button" class="kurang" aria-label="Kurangi {{ $nama }}">−</button>
                            <input type="number" name="jumlah[{{ $i }}]" value="{{ old('jumlah.'.$i, 0) }}" min="0" max="20"
                                   inputmode="numeric" aria-label="Jumlah {{ $nama }}">
                            <button type="button" class="tambah" aria-label="Tambah {{ $nama }}">+</button>
                        </div>
                    </div>
                @endforeach
                @if ($resto['jenis'] === 'apotek')
                    <small class="pudar" style="display:block; margin-top:8px">💊 Hanya obat bebas dan bebas terbatas. Baca aturan pakai di kemasan, dan tanyakan ke apoteker atau dokter kalau ragu. Obat resep tidak dilayani lewat aplikasi.</small>
                @endif
                @error('jumlah') <div class="error">{{ $message }}</div> @enderror
                @if (! empty($resto['sumber']))
                    <small class="pudar sumber-harga">💡 Harga sesuai {{ $resto['sumber'] }}.</small>
                @endif

                <div class="kolom mt mb-0">
                    <label for="catatan">Catatan untuk {{ $sebut['tempat'] }} / driver <span class="pudar">(opsional)</span></label>
                    <input type="text" id="catatan" name="catatan" value="{{ old('catatan') }}" maxlength="200"
                           placeholder="Contoh: {{ $sebut['catatan'] }}">
                </div>
            </div>

            <div class="kartu">
                @include('konsumen._pilih-lokasi', [
                    'jenis' => 'tujuan', 'judul' => 'Antar ke', 'titik' => $titik,
                    'contohPatokan' => 'Rumah cat hijau, pagar hitam, ada pohon mangga',
                ])
            </div>

        {{-- ================= Jemput Dong & Anter Dong: jemput + tujuan ================= --}}
        @else
            <div class="kartu">
                @include('konsumen._pilih-lokasi', [
                    'jenis' => 'jemput',
                    'judul' => $layanan === 'send' ? 'Ambil barang di' : 'Jemput di',
                    'titik' => $titik,
                    'contohPatokan' => $layanan === 'send' ? 'Toko kelontong "Barokah", pintu samping' : 'Depan gerbang, saya pakai jaket hijau',
                ])

                <div class="garis-titik"></div>

                @include('konsumen._pilih-lokasi', [
                    'jenis' => 'tujuan',
                    'judul' => $layanan === 'send' ? 'Kirim ke' : 'Tujuan',
                    'titik' => $titik,
                    'contohPatokan' => 'Rumah pojok, ada motor merah di teras',
                ])
            </div>

            @if ($layanan === 'send')
                <div class="kartu">
                    <div class="kolom">
                        <label for="barang">Barang yang dikirim</label>
                        <input type="text" id="barang" name="barang" value="{{ old('barang') }}" maxlength="200"
                               placeholder="Contoh: dokumen dalam map coklat" class="@error('barang') salah @enderror" required>
                        @error('barang') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="dua-kolom">
                        <div class="kolom mb-0">
                            <label for="nama_penerima">Nama penerima</label>
                            <input type="text" id="nama_penerima" name="nama_penerima" value="{{ old('nama_penerima') }}" maxlength="100"
                                   class="@error('nama_penerima') salah @enderror" required>
                            @error('nama_penerima') <div class="error">{{ $message }}</div> @enderror
                        </div>
                        <div class="kolom mb-0">
                            <label for="hp_penerima">HP penerima</label>
                            <input type="tel" id="hp_penerima" name="hp_penerima" value="{{ old('hp_penerima') }}" placeholder="08xxxxxxxxxx"
                                   class="@error('hp_penerima') salah @enderror" required>
                            @error('hp_penerima') <div class="error">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <small class="pudar">Maksimal barang seukuran kardus sedang yang muat di motor. Dilarang mengirim barang terlarang.</small>
                </div>
            @else
                <div class="kartu">
                    <div class="kolom mb-0">
                        <label for="catatan">Catatan untuk driver <span class="pudar">(opsional)</span></label>
                        <input type="text" id="catatan" name="catatan" value="{{ old('catatan') }}" maxlength="200"
                               placeholder="Contoh: bawa helm 1 lagi ya">
                    </div>
                </div>
            @endif
        @endif

        {{-- ================= Pembayaran & ringkasan ================= --}}
        <div class="kartu">
            <div class="kolom">
                <label>Bayar pakai</label>
                <div class="pilih-bayar">
                    <label class="opsi-bayar">
                        <input type="radio" name="metode_bayar" value="tunai" @checked(old('metode_bayar', 'tunai') === 'tunai')>
                        <span class="ikon-bayar">💵</span>
                        <span><b>Tunai</b><small>Bayar ke driver</small></span>
                    </label>
                    <label class="opsi-bayar spay">
                        <input type="radio" name="metode_bayar" value="shopeepay" @checked(old('metode_bayar') === 'shopeepay')>
                        <span class="ikon-bayar">🟠</span>
                        <span><b>ShopeePay</b><small>Simulasi</small></span>
                    </label>
                    <label class="opsi-bayar qris">
                        <input type="radio" name="metode_bayar" value="qris" @checked(old('metode_bayar') === 'qris')>
                        <span class="ikon-bayar">🔳</span>
                        <span><b>QRIS</b><small>Scan, simulasi</small></span>
                    </label>
                </div>
                @error('metode_bayar') <div class="error">{{ $message }}</div> @enderror
            </div>

            {{-- Voucher --}}
            <div class="kolom kolom-voucher">
                <label for="voucher">🎟️ Kode voucher <span class="pudar">(opsional)</span></label>
                <div class="baris-voucher">
                    <input type="text" id="voucher" name="voucher" value="{{ old('voucher') }}" maxlength="20"
                           placeholder="Contoh: {{ $layanan === 'food' ? 'ANDONGS' : ($layanan === 'ride' ? 'SISINGAAN' : 'NANASMADU') }}"
                           autocomplete="off" class="@error('voucher') salah @enderror">
                </div>
                <div class="pilihan-voucher">
                    @foreach (\App\Support\Voucher::untuk(! $resto || $resto['jenis'] === 'makan') as $kode => $v)
                        @if (in_array($layanan, $v['layanan'], true))
                            <button type="button" class="chip-voucher" data-kode="{{ $kode }}">
                                <b>{{ $kode }}</b> · {{ $v['judul'] }}{{ $v['min'] ? ' (min. '.$rupiah($v['min']).')' : '' }}
                            </button>
                        @endif
                    @endforeach
                </div>
                <small class="pesan-voucher" id="pesan-voucher" aria-live="polite"></small>
                @error('voucher') <div class="error">{{ $message }}</div> @enderror
            </div>

            <input type="hidden" name="jarak_jalan" value="{{ old('jarak_jalan') }}">
            <div class="ringkasan-bayar" id="ringkasan">
                <div class="info-baris"><span class="pudar">Jarak</span><span class="nilai" id="r-jarak">–</span></div>
                <div class="info-baris"><span class="pudar">Ongkos {{ $layanan === 'ride' ? 'perjalanan' : 'kirim' }}</span><span class="nilai" id="r-ongkos">–</span></div>
                <small class="pesan-voucher" id="info-gabung" hidden></small>
                @if ($layanan === 'food')
                    <div class="info-baris"><span class="pudar">Harga {{ $sebut['barang'] ?? 'makanan' }}</span><span class="nilai" id="r-makanan">Rp0</span></div>
                    <div class="info-baris baris-hemat" id="baris-hemat" hidden><span>🏷️ Hemat promo {{ $sebut['tempat'] ?? 'restoran' }}</span><span class="nilai" id="r-hemat"></span></div>
                @endif
                <div class="info-baris baris-hemat" id="baris-voucher" hidden><span>🎟️ Voucher <b id="r-kode-voucher"></b></span><span class="nilai" id="r-voucher"></span></div>
                <div class="info-baris total"><span>Total bayar</span>
                    <span class="nilai"><s class="harga-coret" id="r-total-awal" hidden></s> <span id="r-total">–</span></span>
                </div>
            </div>
            @php($tarif = \App\Models\Pengaturan::tarif())
            <small class="pudar">Tarif: {{ \App\Models\Order::rupiah($tarif['dasar']) }} untuk {{ str_replace('.', ',', $tarif['kmDasar']) }} km pertama, lalu {{ \App\Models\Order::rupiah($tarif['perKm']) }}/km. Jarak dihitung lewat jalan di peta.</small>
        </div>

        <button type="submit" class="tombol penuh tombol-pesan" id="tombol-pesan">
            {{ $info['ikon'] }} Pesan {{ $info['nama'] }}
        </button>
    </form>
@endsection

@push('head')
    <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
@endpush

@push('script')
    <script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
    <script src="{{ route('wilayah.batas') }}"></script>
    <script src="{{ asset('js/peta-konsumen.js') }}"></script>
    <script src="{{ asset('js/pesan-konsumen.js') }}"></script>
@endpush
