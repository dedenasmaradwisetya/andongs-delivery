@extends('layouts.driver')

@section('judul', 'Profil')
@section('judul-atas', 'Profil')

{{-- Ikon gear di pojok kanan atas: buka pengaturan identitas --}}
@section('aksi-atas')
    <a href="{{ route('driver.profil.pengaturan') }}" class="tombol-gear" title="Pengaturan akun">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="3"/>
            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
        </svg>
        <span>Pengaturan</span>
    </a>
@endsection

@section('isi')
    {{-- Kartu identitas: foto, nama, rating --}}
    <div class="kartu kartu-profil">
        @include('partials.avatar', ['user' => $user, 'ukuran' => 72])
        <span class="isi-profil">
            <span class="nama-profil">{{ $user->name }}</span>
            <span class="rating-profil">
                @if ($rating)
                    <span class="bintang">★</span> {{ number_format($rating, 2) }}
                    <small class="pudar">({{ $jumlahRating }} ulasan)</small>
                @else
                    <span class="bintang abu">★</span> <small class="pudar">Belum ada rating</small>
                @endif
            </span>
            <small class="pudar">{{ $profil->merk_motor }} · {{ $profil->plat_nomor }}</small>
        </span>
    </div>

    {{-- Statistik (geser ke samping) --}}
    <div class="geser-statistik">
        <div class="kartu kartu-stat">
            <div class="judul-stat">Harian</div>
            <div class="angka-stat">◌ {{ $penyelesaianHarian ?? 100 }}%</div>
            <div class="label-stat">Penyelesaian</div>
        </div>
        <div class="kartu kartu-stat">
            <div class="judul-stat">7 Hari</div>
            <div class="angka-stat">◌ {{ $penyelesaianMingguan ?? 100 }}%</div>
            <div class="label-stat">Penyelesaian</div>
        </div>
        <div class="kartu kartu-stat">
            <div class="judul-stat">Total</div>
            <div class="angka-stat">🛵 {{ $totalSelesai }}</div>
            <div class="label-stat">Order selesai</div>
        </div>
    </div>
    <p class="keterangan-stat"><small class="pudar">Penyelesaian = order selesai dibanding order yang kamu batalkan.</small></p>

    {{-- Akun saya --}}
    <h2 class="judul-bagian">Akun saya</h2>
    <div class="menu-ikon">
        <a href="{{ route('driver.dompet') }}"><span class="bulat-ikon">👛</span>Dompet</a>
        <a href="{{ route('driver.riwayat') }}"><span class="bulat-ikon">💰</span>Pendapatan</a>
        <a href="{{ route('driver.riwayat', ['tab' => 'batal']) }}"><span class="bulat-ikon">🚫</span>Pembatalan</a>
        <a href="{{ route('bantuan') }}"><span class="bulat-ikon">📣</span>Bantuan</a>
    </div>

    {{-- Hanya di Andong’s --}}
    <h2 class="judul-bagian">Khas Subang 🍍</h2>
    <div class="geser-promo">
        <a href="{{ route('driver.dompet') }}" class="kartu-promo promo-spay">
            <span class="emoji-promo">🟠</span>
            <strong>Modal pakai ShopeePay</strong>
            <span>Potongan order tunai langsung dari saldo. Lihat dompet →</span>
        </a>
        <a href="{{ route('driver.dashboard') }}" class="kartu-promo promo-subang">
            <span class="emoji-promo">🗺️</span>
            <strong>Khusus Kabupaten Subang</strong>
            <span>Ti Subang, kanggo Subang. Order masuk otomatis dari warga sekitarmu →</span>
        </a>
        <div class="kartu-promo promo-nanas">
            <span class="emoji-promo">🍍</span>
            <strong>Kota Nanas Madu</strong>
            <span>Kenalkan Nanas Madu, Sisingaan, dan Ciater ke penumpang dari luar Subang.</span>
        </div>
    </div>

    {{-- Ulasan terbaru dari konsumen --}}
    @if ($ulasanTerbaru->isNotEmpty())
        <h2 class="judul-bagian">Ulasan terbaru</h2>
        @foreach ($ulasanTerbaru as $o)
            <div class="kartu ulasan">
                <div class="baris-ulasan">
                    <strong>{{ $o->konsumen->name }}</strong>
                    <span class="bintang">{{ str_repeat('★', $o->rating) }}<span class="abu">{{ str_repeat('★', 5 - $o->rating) }}</span></span>
                </div>
                @if ($o->ulasan) <div>“{{ $o->ulasan }}”</div> @endif
                <small class="pudar">{{ $o->namaLayanan() }} · {{ $o->selesai_at?->translatedFormat('d M Y') }}</small>
            </div>
        @endforeach
    @endif

    <p class="teks-tengah mt"><small class="pudar">Mitra Driver urang Subang sejak {{ $user->created_at->translatedFormat('d F Y') }}</small></p>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="tombol abu penuh">Keluar</button>
    </form>
@endsection
