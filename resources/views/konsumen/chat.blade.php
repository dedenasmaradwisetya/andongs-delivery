@extends('layouts.konsumen')

@section('judul', 'Chat '.$order->driver->name)
@section('sapaan', $order->ikonLayanan().' '.$order->kode)
@section('judul-atas', 'Chat Driver')
@section('kembali', route('konsumen.order.show', $order))

@section('isi')
    {{-- Kepala chat: foto, nama, plat (nomor HP tidak ditampilkan) --}}
    <div class="kartu pemesan">
        @include('partials.avatar', ['user' => $order->driver, 'ukuran' => 46])
        <div class="pemesan-info">
            <strong>{{ $order->driver->name }}</strong><br>
            <small class="pudar">{{ $order->driver->driver?->merk_motor }} · {{ $order->driver->driver?->plat_nomor }} · {{ $order->labelStatusKonsumen() }}</small>
        </div>
    </div>

    {{-- Kotak chat (memakai public/js/chat.js yang sama dengan driver) --}}
    <div class="kartu kotak-chat">
        <div id="daftar-chat" class="daftar-chat"
             data-ambil="{{ route('konsumen.chat.ambil', $order) }}"
             data-kirim="{{ route('konsumen.chat.kirim', $order) }}"
             data-terakhir="{{ $pesan->last()?->id ?? 0 }}">
            <div class="chat-info">🔒 Chat ini hanya untuk pesanan {{ $order->kode }}. Jangan bagikan PIN, OTP, atau data pribadi. Nomor HP yang diketik akan disamarkan.</div>

            @foreach ($pesan as $p)
                @php($saya = $p->pengirim_id === auth()->id())
                <div class="gelembung {{ $saya ? 'saya' : 'dia' }}" data-id="{{ $p->id }}">
                    <div class="teks-chat">{{ $p->isi }}</div>
                    <div class="waktu">{{ $p->created_at->format('H:i') }}@if ($saya)<span class="tanda-baca {{ $p->dibaca_at && $p->dibaca_at->isPast() ? 'dibaca' : '' }}">✓✓</span>@endif</div>
                </div>
            @endforeach

            <div id="sedang-mengetik" class="gelembung dia mengetik" hidden><span></span><span></span><span></span></div>
        </div>

        @if ($bisaKirim)
            <div class="kirim-chat">
                <div class="pesan-cepat">
                    @foreach ($pesanCepat as $cepat)
                        <button type="button" class="chip" data-isi="{{ $cepat }}">{{ $cepat }}</button>
                    @endforeach
                </div>
                <form id="form-chat" class="baris-kirim" autocomplete="off">
                    <input type="text" id="isi-chat" maxlength="500" placeholder="Tulis pesan…" required>
                    <button type="submit" class="tombol" aria-label="Kirim">➤</button>
                </form>
            </div>
        @else
            <div class="kirim-chat teks-tengah pudar"><small>Pesanan sudah {{ strtolower($order->labelStatus()) }}, chat ditutup.</small></div>
        @endif
    </div>
@endsection

@push('script')
    <script src="{{ asset('js/chat.js') }}"></script>
@endpush
