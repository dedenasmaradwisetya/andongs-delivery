@extends('layouts.driver')

@section('judul', 'Chat '.$order->konsumen->name)
@section('judul-atas', 'Chat '.($order->layanan === 'ride' ? 'Penumpang' : 'Pemesan'))
@section('kembali', route('driver.order.show', $order))

@section('isi')
    {{-- Kepala chat: foto dan nama (nomor HP tidak ditampilkan) --}}
    <div class="kartu pemesan">
        @include('partials.avatar', ['user' => $order->konsumen, 'ukuran' => 46])
        <div class="pemesan-info">
            <strong>{{ $order->konsumen->name }}</strong><br>
            <small class="pudar">{{ $order->ikonLayanan() }} {{ $order->kode }} · {{ $order->labelStatus() }}</small>
        </div>
    </div>

    {{-- Kotak chat: daftar pesan (bisa di-scroll) + kolom kirim --}}
    <div class="kartu kotak-chat">
        <div id="daftar-chat" class="daftar-chat"
             data-ambil="{{ route('driver.chat.ambil', $order) }}"
             data-kirim="{{ route('driver.chat.kirim', $order) }}"
             data-terakhir="{{ $pesan->last()?->id ?? 0 }}">
            <div class="chat-info">🔒 Chat ini hanya untuk order {{ $order->kode }}. Nomor HP kedua pihak dirahasiakan; nomor yang diketik akan disamarkan.</div>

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
            <div class="kirim-chat teks-tengah pudar"><small>Order sudah {{ strtolower($order->labelStatus()) }}, chat ditutup.</small></div>
        @endif
    </div>
@endsection

@push('script')
    <script src="{{ asset('js/chat.js') }}"></script>
@endpush
