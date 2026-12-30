@extends('layouts.driver')

@section('judul', 'Beranda')

@section('isi')
    {{-- Saklar On Bid / Off Bid --}}
    <div class="kartu">
        <div class="saklar">
            <div>
                <div class="status {{ $profil->isOnline() ? 'on' : 'off' }}">
                    <span class="titik {{ $profil->isOnline() ? 'on' : '' }}"></span>
                    {{ $profil->isOnline() ? 'Kamu sedang On Bid' : 'Kamu sedang Off Bid' }}
                </div>
                <small>{{ $profil->isOnline() ? 'Siap narik, order masuk otomatis' : 'Hayu, nyalakan On Bid untuk mulai narik' }}</small>
            </div>
            <form method="POST" action="{{ route('driver.status') }}">
                @csrf
                <button type="submit" class="tombol {{ $profil->isOnline() ? 'abu' : '' }}">
                    {{ $profil->isOnline() ? 'Off Bid' : 'On Bid' }}
                </button>
            </form>
        </div>
    </div>

    {{-- Status verifikasi dokumen (driver baru) --}}
    @unless ($profil->terverifikasi())
        <a href="{{ route('driver.profil.pengaturan') }}#dokumen" class="kartu kartu-verifikasi-driver {{ $profil->ditolak() ? 'ditolak' : '' }}" style="display:block;color:inherit;text-decoration:none">
            @if ($profil->ditolak())
                <strong>❌ Dokumen ditolak admin</strong><br>
                <small>{{ $profil->catatan_verifikasi }}</small><br>
                <small class="pudar">Ketuk untuk unggah ulang SIM / STNK / KTP ›</small>
            @else
                <strong>⏳ Akun sedang diverifikasi</strong><br>
                <small class="pudar">Admin memeriksa SIM, STNK, dan KTP-mu. Antosan sakedap, nya. On Bid aktif setelah disetujui.</small>
            @endif
        </a>
    @endunless

    {{-- Saldo ShopeePay --}}
    <a href="{{ route('driver.dompet') }}" class="kartu saldo-ringkas {{ $profil->shopeePayTerhubung() && $profil->saldoMenipis() ? 'menipis' : '' }}">
        <span class="logo-spay">S</span>
        <span class="isi-saldo-ringkas">
            <small>Saldo ShopeePay</small>
            @if ($profil->shopeePayTerhubung())
                <b>{{ \App\Models\Order::rupiah($profil->saldo) }}</b>
                @if ($profil->saldoMenipis()) <small class="teks-merah">Saldo menipis, isi dulu agar bisa ambil order tunai</small> @endif
            @else
                <b class="teks-merah">Belum terhubung</b>
            @endif
        </span>
        <span class="panah">›</span>
    </a>

    {{-- Peta navigasi --}}
    @include('driver._peta', ['peta' => $peta])
    @if ($profil->isOnline())
        <p class="status-gps {{ $profil->punyaPosisiGps() ? 'aktif' : '' }}">
            <span id="status-gps">{{ $profil->punyaPosisiGps() ? '📍 Order terdekat dihitung dari posisimu sekarang.' : '📍 Menunggu izin lokasi… sementara memakai titik pangkalan.' }}</span>
            <button type="button" id="pakai-gps-lagi" class="tautan-kecil" hidden>Pakai GPS lagi</button>
        </p>
    @endif

    @include('driver._wilayah-order')

    {{-- Ringkasan hari ini --}}
    <div class="kartu statistik">
        <div>
            <div class="label">Pendapatan hari ini</div>
            <div class="angka">{{ \App\Models\Order::rupiah($pendapatanHariIni) }}</div>
        </div>
        <div class="garis-pisah">
            <div class="label">Order selesai hari ini</div>
            <div class="angka">{{ $jumlahHariIni }}</div>
        </div>
    </div>

    {{-- Order yang sedang berjalan --}}
    @if ($orderAktif)
        @include('driver._ruta-gabungan', ['order' => $orderAktif])
        <div class="kartu-judul">Order sedang berjalan</div>
        <div class="kartu" style="border: 2px solid var(--hijau)">
            <div class="order-kepala">
                <span class="lencana {{ $orderAktif->layanan }}">{{ $orderAktif->ikonLayanan() }} {{ $orderAktif->namaLayanan() }}</span>
                <strong>{{ $orderAktif->labelStatus() }}</strong>
            </div>
            <div class="rute">
                <div class="titik-rute">
                    <div class="label-rute">{{ $orderAktif->labelJemput() }}</div>
                    <div class="alamat">{{ $orderAktif->alamat_jemput }}</div>
                </div>
                <div class="titik-rute tujuan">
                    <div class="label-rute">Tujuan</div>
                    <div class="alamat">{{ $orderAktif->alamat_tujuan }}</div>
                </div>
            </div>
            <div class="baris-pemesan mb-0" style="margin-bottom: 10px">
                @include('partials.avatar', ['user' => $orderAktif->konsumen, 'ukuran' => 28])
                <strong>{{ $orderAktif->konsumen->name }}</strong>
            </div>
            @include('driver._tombol-kontak', ['order' => $orderAktif])
            <a href="{{ route('driver.order.show', $orderAktif) }}" class="tombol penuh mt">Lanjutkan Order →</a>
        </div>

    {{-- Menunggu order masuk otomatis --}}
    @elseif ($profil->isOnline())
        <div class="kartu cari-order" id="cari-order" data-url="{{ route('driver.order.masuk') }}">
            <div class="radar"><span></span><span></span><span class="tengah">🛵</span></div>
            <strong>Milarian orderan&hellip;</strong>
            <small>(Mencari order untukmu)</small>
            <small class="pudar">Begitu ada konsumen memesan, order terdekat langsung masuk ke akunmu.</small>
            <div class="pesan gagal mt" id="alasan-kosong" @unless ($alasanKosong) hidden @endunless>⚠️ <span>{{ $alasanKosong }}</span></div>
        </div>


        @push('script')
            <script>
                // Cek order masuk tiap 5 detik; kalau ada, langsung buka halaman order
                (function () {
                    const kotak = document.getElementById('cari-order');
                    const alasan = document.getElementById('alasan-kosong');
                    async function cek() {
                        try {
                            const r = await fetch(kotak.dataset.url, { headers: { 'Accept': 'application/json' } });
                            if (r.ok) {
                                const data = await r.json();
                                if (data.url) { location.href = data.url; return; }
                                alasan.hidden = !data.alasan;
                                if (data.alasan) alasan.querySelector('span').textContent = data.alasan;
                            }
                        } catch (e) { /* jaringan putus sebentar, coba lagi */ }
                        setTimeout(cek, 5000);
                    }
                    setTimeout(cek, 5000);
                })();
            </script>
        @endpush

    @else
        <div class="kartu kosong">
            <div class="ikon-besar">😴</div>
            Nuju istirahat? (Sedang istirahat?)<br>Tekan <strong>On Bid</strong>, order akan masuk otomatis.
        </div>
    @endif
@endsection
