@extends('layouts.konsumen')

@section('judul', 'Beli Dong')
@section('sapaan', 'Beli Dong 🛍️')
@section('judul-atas', 'Hoyong meser naon? (Mau beli apa?)')
@section('kembali', route('konsumen.dashboard'))

@section('isi')
    <div class="kartu">
        <div class="kolom mb-0">
            <label for="cari-resto">Cari toko, menu, atau produk</label>
            <input type="search" id="cari-resto" placeholder="Contoh: ayam, beras, plester" autocomplete="off">
        </div>
        {{-- Saringan jenis usaha: hanya jenis yang memang ada --}}
        @php($adaJenis = collect($restoran)->pluck('jenis')->unique())
        @if ($adaJenis->count() > 1)
            <div class="saring-jenis" role="group" aria-label="Jenis usaha">
                <button type="button" class="aktif" data-jenis="" aria-pressed="true">Semua</button>
                @foreach (\App\Models\Restoran::JENIS as $kode => $j)
                    @if ($adaJenis->contains($kode))
                        <button type="button" data-jenis="{{ $kode }}" aria-pressed="false">{{ $j['ikon'] }} {{ $j['nama'] }}</button>
                    @endif
                @endforeach
            </div>
        @endif
    </div>

    <div id="daftar-resto">
        {{-- Restoran di luar area layanan tetap tampil di urutan bawah, tapi tidak bisa dipilih --}}
        @foreach (collect($restoran)->sortBy(fn ($r) => \App\Support\DaftarRestoran::dalamArea($r) ? 0 : 1) as $i => $resto)
            @php($bisa = \App\Support\DaftarRestoran::dalamArea($resto))
            @php($namaPendek = \Illuminate\Support\Str::before($resto['nama'], ','))
            @php($termurah = min($resto['menu']))
            <a @if ($bisa) href="{{ route('konsumen.pesan', ['layanan' => 'food', 'resto' => $i]) }}" @else aria-disabled="true" style="opacity:.55; cursor:not-allowed" @endif class="kartu kartu-resto"
               data-jenis="{{ $resto['jenis'] }}" data-cari="{{ strtolower($resto['nama'].' '.implode(' ', array_keys($resto['menu']))) }}">
                @include('partials.logo-resto', ['nama' => $namaPendek])
                <span class="isi-resto">
                    <strong>{{ $namaPendek }}</strong>
                    <small class="pudar">{{ \Illuminate\Support\Str::after($resto['nama'], ', ') !== $resto['nama'] ? \Illuminate\Support\Str::after($resto['nama'], ', ') : 'Subang' }}</small>
                    <small>{{ implode(' · ', array_slice(array_keys($resto['menu']), 0, 3)) }}</small>
                    @unless ($bisa) <small class="teks-merah">Di luar area layanan ({{ \App\Support\WilayahSubang::nama() }})</small> @endunless
                    <small class="teks-hijau">Mulai {{ \App\Models\Order::rupiah($termurah) }}
                        @unless (empty($resto['harga_coret'])) <span class="lencana-diskon">🏷️ Ada promo</span> @endunless
                    </small>
                </span>
                @if ($bisa) <span class="panah">›</span> @endif
            </a>
        @endforeach
    </div>

    <div id="resto-kosong" class="kartu kosong" hidden>
        <div class="ikon-besar">🍽️</div>
        Tidak ditemukan. Coba kata lain.
    </div>
@endsection

@push('script')
    <script>
        // Saring restoran sesuai kata pencarian
        (function () {
            const input = document.getElementById('cari-resto');
            const kartu = document.querySelectorAll('.kartu-resto');
            const kosong = document.getElementById('resto-kosong');
            const chip = document.querySelectorAll('.saring-jenis button');
            let jenis = '';
            function saring() {
                const kata = input.value.trim().toLowerCase();
                let ada = 0;
                kartu.forEach(function (k) {
                    const cocok = (!kata || k.dataset.cari.includes(kata)) && (!jenis || k.dataset.jenis === jenis);
                    k.hidden = !cocok;
                    if (cocok) ada++;
                });
                kosong.hidden = ada > 0;
            }
            input.addEventListener('input', saring);
            chip.forEach((b) => b.addEventListener('click', function () {
                jenis = b.dataset.jenis;
                chip.forEach((c) => { c.classList.toggle('aktif', c === b); c.setAttribute('aria-pressed', c === b); });
                saring();
            }));
        })();
    </script>
@endpush

@push('head')
    <style>
        .saring-jenis { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
        .saring-jenis button { padding: 7px 13px; border: 1.5px solid var(--garis); border-radius: 999px; background: var(--kartu); color: var(--teks); font: inherit; font-size: 15px; cursor: pointer; }
        .saring-jenis button.aktif { background: var(--hijau); border-color: var(--hijau); color: #fff; font-weight: 700; }
        .kartu-resto[hidden] { display: none; }
    </style>
@endpush
