@extends('layouts.konsumen')

@section('judul', 'Pesanan '.$order->kode)
@section('sapaan', $order->ikonLayanan().' '.$order->namaLayanan())
@section('judul-atas', $order->labelStatusKonsumen())
@section('sub-atas', $order->kode)
@section('kembali', route('konsumen.pesanan'))

@php($rupiah = fn ($n) => \App\Models\Order::rupiah($n))
@php($berjalan = in_array($order->status, ['mencari', 'diterima', 'menuju_jemput', 'dalam_perjalanan']))
@php($profilDriver = $order->driver?->driver)

@section('isi')
    {{-- Bayar QRIS dulu (MODE SIMULASI), baru dicarikan driver --}}
    @if ($order->menungguBayar())
        <div class="kartu kartu-qris">
            <div class="kepala-qris"><b>QRIS</b><span>Andong’s Delivery</span></div>
            <p class="pudar mb-0">Scan dengan aplikasi bank atau dompet digital apa pun.</p>
            <div class="kode-qr" id="kode-qr" data-isi="{{ $order->isiQris() }}" role="img" aria-label="Kode QRIS pesanan {{ $order->kode }}"></div>
            <div class="total-qris">{{ $rupiah($order->totalBayar()) }}</div>
            <small class="pudar">Pesanan {{ $order->kode }} · driver dicarikan setelah pembayaran berhasil</small>
            <form method="POST" action="{{ route('konsumen.order.bayar-qris', $order) }}" class="mt">
                @csrf
                <button type="submit" class="tombol penuh">✅ Saya sudah bayar</button>
            </form>
            <p class="catatan-simulasi mb-0">Mode simulasi: kode QR ini tidak menarik uang sungguhan. Tombol di atas menggantikan konfirmasi dari bank.</p>
        </div>
    @endif

    {{-- Mencari driver --}}
    @if ($order->status === 'mencari' && ! $order->menungguBayar())
        <div class="kartu mencari-driver">
            <div class="radar"><span></span><span></span><span>🛵</span></div>
            <strong>Mencari driver terdekat…</strong>
            <small class="pudar">Pesananmu sudah dikirim ke driver yang sedang On Bid di sekitar {{ \Illuminate\Support\Str::before($order->alamat_jemput, ',') }}.</small>
            <div class="info-sekitar" id="info-sekitar" aria-live="polite">Memeriksa driver dalam radius {{ config('hayu.radius_jemput_km') }} km&hellip;</div>
        </div>
    @endif

    {{-- Pengingat: driver sudah dekat / sudah tiba --}}
    @if ($berjalan)
        <div class="kartu notif-dekat" id="notif-dekat" role="alert" hidden>
            <span class="ikon-notif">🛵</span>
            <span><strong id="notif-judul"></strong><br><small id="notif-isi"></small></span>
        </div>
        @unless ($order->menungguBayar())
            <button type="button" class="tombol garis penuh tombol-izin-notif" id="izin-notif" hidden>
                🔔 Ingatkan saya saat driver sudah dekat
            </button>
        @endunless
    @endif

    {{-- Peta rute --}}
    @if ($order->punyaKoordinat() && $order->status !== 'dibatalkan')
        <div class="kartu kartu-peta">
            <div id="peta" class="peta {{ in_array($order->status, ['menuju_jemput', 'dalam_perjalanan']) ? 'peta-besar' : '' }}" data-peta='@json($peta)'></div>
            <div class="peta-bawah">
                <div id="peta-info" class="peta-info">
                    {{ in_array($order->status, ['menuju_jemput', 'dalam_perjalanan']) ? 'Memuat posisi driver…' : '🟢 '.$order->labelJemput().' → 🟠 Tujuan' }}
                </div>
            </div>
        </div>
    @endif

    {{-- Kartu driver --}}
    @if ($order->driver)
        <div class="kartu">
            <div class="pemesan">
                @include('partials.avatar', ['user' => $order->driver, 'ukuran' => 54])
                <div class="pemesan-info">
                    <small class="pudar">Driver kamu</small>
                    <div><strong>{{ $order->driver->name }}</strong>
                        @if ($rating = $order->driver->ratingDriver()) <span class="rating-kecil">★ {{ number_format($rating, 1, ',', '') }}</span> @endif
                    </div>
                    @if ($profilDriver)
                        <small>{{ $profilDriver->merk_motor }} · <b class="plat">{{ $profilDriver->plat_nomor }}</b></small>
                    @endif
                </div>
            </div>
            @if ($order->bisaChat())
                @php($chatBaru = $order->jumlahChatBelumDibacaKonsumen())
                <div class="aksi-kontak mt">
                    <a href="{{ route('konsumen.chat', $order) }}" class="tombol kecil">
                        💬 Chat
                        <span class="badge-chat" id="badge-chat" @if (! $chatBaru) hidden @endif>{{ $chatBaru }}</span>
                    </a>
                </div>
            @elseif ($order->pesanChat()->exists())
                <a href="{{ route('konsumen.chat', $order) }}" class="tautan-kecil mt" style="display: inline-block">Lihat riwayat chat →</a>
            @endif
            @if ($order->layanan === 'ride' && $berjalan)
                <p class="mb-0 mt"><small class="pudar">🔍 Cocokkan plat nomor sebelum naik motor.</small></p>
            @endif
        </div>
    @endif

    {{-- Detail pesanan --}}
    <div class="kartu">
        @if ($order->status !== 'dibatalkan')
            @php($posisi = array_search($order->status, \App\Models\Order::ALUR_STATUS))
            <div class="langkah">
                <div class="sudah">Dipesan</div>
                <div class="{{ $posisi >= 1 ? 'sudah' : '' }}">Dapat driver</div>
                <div class="{{ $posisi >= 2 ? 'sudah' : '' }}">Berangkat</div>
                <div class="{{ $posisi >= 3 ? 'sudah' : '' }}">{{ $order->layanan === 'ride' ? 'Dijemput' : 'Diantar' }}</div>
                <div class="{{ $posisi >= 4 ? 'sudah' : '' }}">Selesai</div>
            </div>
        @endif

        <div class="rute">
            <div class="titik-rute">
                <div class="label-rute">{{ $order->labelJemput() }}</div>
                <div class="alamat">{{ $order->alamat_jemput }}</div>
                @if ($order->patokan_jemput) <small class="pudar">Patokan: {{ $order->patokan_jemput }}</small> @endif
            </div>
            <div class="titik-rute tujuan">
                <div class="label-rute">Tujuan</div>
                <div class="alamat">{{ $order->alamat_tujuan }}</div>
                @if ($order->patokan_tujuan) <small class="pudar">Patokan: {{ $order->patokan_tujuan }}</small> @endif
            </div>
        </div>

        @if ($order->detail)
            <div class="label-rute pudar"><small>{{ $order->labelDetail() }}</small></div>
            <div class="catatan">{{ $order->detail }}</div>
        @endif

        @if ($order->layanan === 'send')
            <div class="info-baris"><span class="pudar">Penerima</span><span class="nilai">{{ $order->nama_penerima }} · {{ $order->hp_penerima }}</span></div>
        @endif
        <div class="info-baris"><span class="pudar">Jarak</span><span class="nilai">{{ $order->jarak_km }} km</span></div>
        <div class="info-baris"><span class="pudar">Ongkos</span><span class="nilai">{{ $rupiah($order->ongkos) }}</span></div>
        @if ($order->layanan === 'food')
            <div class="info-baris"><span class="pudar">Harga {{ $order->sebutan('barang') }}</span><span class="nilai">{{ $rupiah($order->harga_makanan) }}</span></div>
            @if ($order->hemat_promo)
                <div class="info-baris baris-hemat"><span>🏷️ Sudah hemat promo {{ $order->sebutan('tempat') }}</span><span class="nilai">{{ $rupiah($order->hemat_promo) }}</span></div>
            @endif
        @endif
        @if ($order->pakaiVoucher())
            <div class="info-baris baris-hemat"><span>🎟️ Voucher <b>{{ $order->kode_voucher }}</b></span><span class="nilai">−{{ $rupiah($order->diskon_voucher) }}</span></div>
        @endif
        <div class="info-baris total"><span>Total</span><span class="nilai order-harga">
            @if ($order->pakaiVoucher() || $order->hemat_promo)
                <s class="harga-coret">{{ $rupiah($order->totalSebelumVoucher() + $order->hemat_promo) }}</s>
            @endif
            {{ $rupiah($order->totalBayar()) }}</span></div>
        <div class="info-baris"><span class="pudar">Pembayaran</span><span class="nilai"><span class="lencana {{ $order->isTunai() ? '' : 'spay' }}">{{ $order->labelBayar() }}</span></span></div>

        @if ($berjalan)
            <div class="info-uang {{ $order->isTunai() ? '' : 'spay' }}">
                @if ($order->isTunai())
                    💵 Siapkan uang tunai <b>{{ $rupiah($order->totalBayar()) }}</b>, bayar ke driver saat {{ $order->layanan === 'ride' ? 'sampai tujuan' : 'pesanan diterima' }}.
                @elseif ($order->metode_bayar === 'qris')
                    @if ($order->dibayar_at)
                        🔳 Lunas lewat QRIS pukul {{ $order->dibayar_at->format('H:i') }} (simulasi). <b>Tidak perlu bayar tunai</b> ke driver.
                    @else
                        🔳 Belum dibayar. Scan kode QRIS di atas untuk melanjutkan.
                    @endif
                @else
                    🟠 Dibayar lewat ShopeePay (simulasi). <b>Tidak perlu bayar tunai</b> ke driver.
                @endif
            </div>
        @endif
    </div>

    {{-- Foto patokan yang dikirim --}}
    @if ($order->urlFotoJemput() || $order->urlFotoTujuan())
        <div class="kartu">
            <div class="kartu-judul" style="margin-top: 0">📸 Foto patokan yang kamu kirim</div>
            <div class="dua-kolom">
                @if ($order->urlFotoJemput())
                    <img src="{{ $order->urlFotoJemput() }}" alt="Foto patokan jemput" class="foto-patokan" loading="lazy">
                @endif
                @if ($order->urlFotoTujuan())
                    <img src="{{ $order->urlFotoTujuan() }}" alt="Foto patokan tujuan" class="foto-patokan" loading="lazy">
                @endif
            </div>
        </div>
    @endif

    {{-- Selesai: beri penilaian --}}
    @if ($order->status === 'selesai')
        <div class="pesan sukses teks-tengah">✅ Hatur nuhun! Pesanan réngsé (selesai) {{ $order->selesai_at?->translatedFormat('d M Y, H:i') }}</div>

        @php($sedangUbah = $order->rating && (request()->boolean('ubah') || $errors->has('rating')))

        @if ($order->bisaDinilai() || $sedangUbah)
            {{-- Form beri / ubah penilaian --}}
            <form method="POST" class="kartu teks-tengah" id="nilai"
                  action="{{ $sedangUbah ? route('konsumen.order.nilai.ubah', $order) : route('konsumen.order.nilai', $order) }}">
                @csrf
                @if ($sedangUbah) @method('PUT') @endif
                <strong>{{ $sedangUbah ? 'Ubah penilaian' : 'Beri bintang' }} untuk {{ $order->driver->name }}</strong>
                <div class="pilih-bintang">
                    @for ($b = 5; $b >= 1; $b--)
                        <input type="radio" id="bintang-{{ $b }}" name="rating" value="{{ $b }}" @checked((int) old('rating', $order->rating) === $b)>
                        <label for="bintang-{{ $b }}" title="{{ $b }} bintang">★</label>
                    @endfor
                </div>
                @error('rating') <div class="error">{{ $message }}</div> @enderror
                <div class="kolom">
                    <input type="text" name="ulasan" value="{{ old('ulasan', $order->ulasan) }}" maxlength="300" placeholder="Tulis ulasan (opsional): ramah, hati-hati, tepat waktu…">
                    @error('ulasan') <div class="error">{{ $message }}</div> @enderror
                </div>
                @if ($sedangUbah)
                    <div class="dua-kolom">
                        <a href="{{ route('konsumen.order.show', $order) }}#nilai" class="tombol abu">Batal</a>
                        <button type="submit" class="tombol">Simpan</button>
                    </div>
                @else
                    <button type="submit" class="tombol penuh">Kirim Penilaian</button>
                @endif
            </form>
        @elseif ($order->rating)
            {{-- Penilaian yang sudah dikirim + tombol ubah / hapus --}}
            <div class="kartu teks-tengah" id="nilai">
                <small class="pudar">Penilaianmu</small>
                <div class="bintang-tampil">{{ str_repeat('★', $order->rating) }}<span>{{ str_repeat('★', 5 - $order->rating) }}</span></div>
                @if ($order->ulasan) <div class="catatan">“{{ $order->ulasan }}”</div> @endif
                <div class="aksi-ulasan">
                    <a href="{{ route('konsumen.order.show', ['order' => $order, 'ubah' => 1]) }}#nilai" class="tombol garis kecil">✏️ Edit</a>
                    <form method="POST" action="{{ route('konsumen.order.nilai.hapus', $order) }}"
                          onsubmit="return confirm('Hapus bintang dan ulasan untuk pesanan ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="tombol merah kecil">🗑️ Hapus</button>
                    </form>
                </div>
            </div>
        @endif

        @if ($order->driver_id)
            @if ($order->bisaDiberiTip())
                {{-- Tip untuk driver (sekali, 100% untuk driver) --}}
                @php($pilihanTip = config('hayu.tip.pilihan', [2000, 5000, 10000]))
                <form method="POST" action="{{ route('konsumen.order.tip', $order) }}" class="kartu teks-tengah" id="tip">
                    <style>#tip input[type=radio]:checked + .chip-voucher { background: var(--hijau); color: #fff; border-color: var(--hijau); }</style>
                    @csrf
                    <strong>💝 Beri tip untuk {{ $order->driver->name }}</strong>
                    <p class="pudar" style="margin:4px 0 10px"><small>Opsional. 100% untuk driver, tanpa potongan aplikasi.</small></p>
                    <div style="display:flex; gap:8px; justify-content:center; flex-wrap:wrap; margin-bottom:10px">
                        @foreach ($pilihanTip as $n)
                            <label style="cursor:pointer">
                                <input type="radio" name="tip" value="{{ $n }}" @checked((int) old('tip') === $n) style="position:absolute; opacity:0">
                                <span class="chip-voucher" style="display:inline-block; padding:8px 14px"><b>{{ \App\Models\Order::rupiah($n) }}</b></span>
                            </label>
                        @endforeach
                    </div>
                    <div class="kolom">
                        <input type="number" name="tip_lain" value="{{ old('tip_lain') }}" min="{{ config('hayu.tip.min', 1000) }}" max="{{ config('hayu.tip.maks', 100000) }}" step="500" inputmode="numeric" placeholder="Atau nominal lain (Rp)">
                        @error('nominal') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <button type="submit" class="tombol penuh">Kirim Tip</button>
                </form>
            @elseif ($order->tip > 0)
                <div class="kartu teks-tengah" id="tip">
                    <small class="pudar">Tip untuk driver</small>
                    <div><strong>💝 {{ \App\Models\Order::rupiah($order->tip) }}</strong></div>
                    <small class="pudar">Terkirim {{ $order->tip_at?->translatedFormat('d M Y, H:i') }}</small>
                </div>
            @endif
        @endif

        <a href="{{ route('konsumen.pesan', $order->layanan) }}" class="tombol garis penuh">🔁 Pesan {{ $order->namaLayanan() }} lagi</a>
    @elseif ($order->status === 'dibatalkan')
        <div class="pesan gagal teks-tengah">Pesanan dibatalkan{{ $order->dibatalkan_at ? ' pukul '.$order->dibatalkan_at->format('H:i') : '' }}.</div>
        <a href="{{ route('konsumen.pesan', $order->layanan) }}" class="tombol penuh">Pesan Lagi</a>
    @endif

    {{-- Batalkan pesanan --}}
    @if ($order->bisaDibatalkanKonsumen())
        <form method="POST" action="{{ route('konsumen.order.batal', $order) }}" class="mt"
              onsubmit="return confirm('Yakin batalkan pesanan ini?')">
            @csrf
            <button type="submit" class="tombol abu penuh">Batalkan Pesanan</button>
        </form>
        <p class="teks-tengah mt"><small class="pudar">Pesanan bisa dibatalkan selama driver belum berangkat.</small></p>
    @endif

    <p style="text-align:center; margin-top:14px">
        <a href="{{ route('bantuan', ['order' => $order->id]) }}" class="tautan-kecil">📣 Ada masalah dengan pesanan ini? Laporkan ke admin</a>
    </p>
@endsection

@if ($order->punyaKoordinat() && $order->status !== 'dibatalkan')
    @push('head')
        <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
    @endpush
    @push('script')
        <script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
        <script src="{{ route('wilayah.batas') }}"></script>
        <script src="{{ asset('js/peta-konsumen.js') }}"></script>
        <script>
            (function () {
                const el = document.getElementById('peta');
                if (el && window.L) window.lacakHayu = window.HayuPeta.lacak(el, JSON.parse(el.dataset.peta), document.getElementById('peta-info'));
            })();
        </script>
    @endpush
@endif

@if ($order->menungguBayar())
    @push('script')
        <script src="{{ asset('js/qrcode.js') }}"></script>
        <script>
            (function () {
                const el = document.getElementById('kode-qr');
                if (!el || typeof qrcode !== 'function') return;
                const qr = qrcode(0, 'M');
                qr.addData(el.dataset.isi);
                qr.make();
                el.innerHTML = qr.createSvgTag({ cellSize: 6, margin: 2, scalable: true });
            })();
        </script>
    @endpush
@endif

{{-- Pantau status: kalau driver menerima / berangkat / selesai, halaman dimuat ulang --}}
@if ($berjalan)
    @push('script')
        <script>
            (function () {
                const awal = @json(['status' => $order->status, 'driver' => $order->driver_id]);
                const atur = {!! json_encode([
                    'radius' => config('hayu.radius_jemput_km'),
                    'dekat' => config('hayu.jarak_notif_dekat_m'),
                    'tiba' => config('hayu.jarak_notif_tiba_m'),
                    'layanan' => $order->layanan,
                    'kode' => $order->kode,
                    'driver' => $order->driver ? \Illuminate\Support\Str::before($order->driver->name, ' ') : null,
                    'plat' => $profilDriver?->plat_nomor,
                ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
                const badge = document.getElementById('badge-chat');
                const infoSekitar = document.getElementById('info-sekitar');
                const kartuNotif = document.getElementById('notif-dekat');
                const tombolIzin = document.getElementById('izin-notif');

                // ---------- Izin notifikasi browser (muncul walau tab lain sedang dibuka) ----------
                const bisaNotif = 'Notification' in window;
                if (tombolIzin && bisaNotif && Notification.permission === 'default' && (awal.status === 'diterima' || awal.status === 'menuju_jemput' || awal.status === 'mencari' || (atur.layanan === 'food' && awal.status !== 'selesai'))) {
                    tombolIzin.hidden = false;
                    tombolIzin.addEventListener('click', function () {
                        Notification.requestPermission().then(function () { tombolIzin.hidden = true; });
                    });
                }

                function bunyi() {
                    try {
                        const ctx = new (window.AudioContext || window.webkitAudioContext)();
                        [0, 0.25].forEach(function (jeda) {
                            const o = ctx.createOscillator(), g = ctx.createGain();
                            o.frequency.value = 880; o.connect(g); g.connect(ctx.destination);
                            g.gain.setValueAtTime(0.2, ctx.currentTime + jeda);
                            g.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + jeda + 0.2);
                            o.start(ctx.currentTime + jeda); o.stop(ctx.currentTime + jeda + 0.2);
                        });
                    } catch (e) {}
                }

                // Tampilkan pengingat sekali saja per pesanan (tidak berulang saat halaman dimuat ulang)
                function ingatkan(jenis, judul, isi) {
                    const kunci = 'hayu_notif_' + atur.kode + '_' + jenis;
                    try { if (localStorage.getItem(kunci)) { tampil(judul, isi); return; } localStorage.setItem(kunci, '1'); } catch (e) {}
                    tampil(judul, isi);
                    bunyi();
                    if (navigator.vibrate) navigator.vibrate([200, 100, 200]);
                    if (bisaNotif && Notification.permission === 'granted') {
                        try { new Notification('Andong’s Delivery · ' + judul, { body: isi, tag: kunci }); } catch (e) {}
                    }
                }
                function tampil(judul, isi) {
                    if (!kartuNotif) return;
                    document.getElementById('notif-judul').textContent = judul;
                    document.getElementById('notif-isi').textContent = isi;
                    kartuNotif.hidden = false;
                }

                function olahJarak(m) {
                    const siapa = atur.driver ? 'Driver ' + atur.driver : 'Driver';
                    const plat = atur.plat ? ' (' + atur.plat + ')' : '';
                    if (atur.layanan === 'food') {
                        if (m <= atur.tiba) ingatkan('tiba', 'Pesananmu sudah sampai! {{ $order->sebutan('ikon') }}', siapa + plat + ' sudah di lokasi antar. Hayu ambil pesananmu.');
                        else if (m <= atur.dekat) ingatkan('dekat', 'Pesananmu hampir sampai', siapa + ' ±' + m + ' m lagi. Siap-siap terima pesanan, nya.');
                    } else if (m <= atur.tiba) {
                        ingatkan('tiba', 'Driver sudah tiba 📍', siapa + plat + ' sudah di lokasi jemput. Cocokkan plat nomornya, nya.');
                    } else if (m <= atur.dekat) {
                        ingatkan('dekat', 'Driver sudah dekat!', siapa + plat + ' ±' + m + ' m lagi. Siap-siap di lokasi ' + (atur.layanan === 'send' ? 'ambil barang' : 'jemput') + ', nya.');
                    }
                }

                async function cek() {
                    try {
                        const res = await fetch(@json(route('konsumen.order.status', $order)), { headers: { Accept: 'application/json' } });
                        if (!res.ok) return;
                        const data = await res.json();
                        if (data.status !== awal.status || data.driver !== awal.driver) { location.reload(); return; }
                        if (badge) { badge.textContent = data.chatBaru; badge.hidden = !data.chatBaru; }

                        // Masih mencari driver: ada driver dalam radius jemput atau tidak?
                        if (infoSekitar && data.sekitar) {
                            infoSekitar.classList.toggle('kosong', !data.sekitar.jumlah);
                            infoSekitar.innerHTML = data.sekitar.jumlah
                                ? '🛵 <b>' + data.sekitar.jumlah + ' driver</b> dalam ' + atur.radius + ' km · terdekat ±' + data.sekitar.menit + ' menit'
                                : '⏳ Belum ada driver dalam radius ' + atur.radius + ' km dari lokasi jemput. Mohon tunggu sebentar, pesanan tetap dicarikan otomatis.';
                        }

                        // Driver di jalan: motor di peta mengikuti posisi asli + pengingat saat sudah dekat
                        if (data.posisiDriver) {
                            if (window.lacakHayu) window.lacakHayu.posisiAsli(data.posisiDriver.lat, data.posisiDriver.lng, data.jarakTemu);
                            if (typeof data.jarakTemu === 'number') olahJarak(data.jarakTemu);
                        }
                    } catch (e) { /* koneksi putus sebentar */ }
                }
                cek();
                setInterval(cek, 4000);
            })();
        </script>
    @endpush
@endif
