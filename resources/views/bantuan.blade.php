@extends($peran === 'driver' ? 'layouts.driver' : 'layouts.konsumen')

@section('judul', 'Bantuan')
@section('judul-atas', 'Bantuan & Keluhan')
@section('kembali', $peran === 'driver' ? route('driver.profil') : route('konsumen.profil'))

@section('isi')
    <div class="kartu">
        <div class="kartu-judul" style="margin-top:0">📣 Laporkan masalah</div>
        <p class="pudar" style="margin-top:0">Ada kendala? Ceritakan ke admin Andong’s Delivery, nanti kami tindak lanjuti.</p>

        <form method="POST" action="{{ route('bantuan.kirim') }}">
            @csrf
            <div class="kolom">
                <label for="kategori">Masalahnya tentang</label>
                <select id="kategori" name="kategori" required>
                    <option value="">— Pilih —</option>
                    @foreach ($kategori as $k)
                        <option value="{{ $k }}" @selected(old('kategori') === $k)>{{ $k }}</option>
                    @endforeach
                </select>
                @error('kategori') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="kolom">
                <label for="order_id">Pesanan terkait <span class="pudar">(opsional)</span></label>
                <select id="order_id" name="order_id">
                    <option value="">Tidak terkait pesanan</option>
                    @foreach ($pesananTerakhir as $o)
                        <option value="{{ $o->id }}" @selected((string) old('order_id', $order?->id) === (string) $o->id)>
                            {{ $o->ikonLayanan() }} {{ $o->kode }} · {{ $o->created_at->translatedFormat('d M') }} · {{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::before($o->alamat_tujuan, ','), 24) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="kolom">
                <label for="isi">Ceritakan masalahnya</label>
                <textarea id="isi" name="isi" rows="4" maxlength="1000" required
                          placeholder="{{ $peran === 'driver' ? 'mis. Pemesan tidak ada di titik jemput, sudah di-chat 3 kali tidak dibalas.' : 'mis. Driver datang terlambat 30 menit dan tidak memberi kabar.' }}">{{ old('isi') }}</textarea>
                @error('isi') <div class="error">{{ $message }}</div> @enderror
            </div>

            <button type="submit" class="tombol penuh">Kirim laporan</button>
        </form>
        <p class="pudar teks-tengah mb-0" style="margin-top:10px">Darurat? Hubungi WhatsApp admin
            <a href="https://wa.me/{{ config('hayu.usaha.whatsapp_link') }}" target="_blank" rel="noopener">{{ config('hayu.usaha.whatsapp') }}</a></p>
    </div>

    <h2 class="judul-bagian">Laporan saya</h2>
    @forelse ($keluhan as $k)
        <div class="kartu">
            <div class="baris-antara">
                <b>{{ $k->kategori }}</b>
                <small class="lencana {{ $k->status === 'selesai' ? 'ride' : ($k->status === 'diproses' ? 'food' : 'abu') }}">{{ $k->labelStatus() }}</small>
            </div>
            <small class="pudar">{{ $k->created_at->translatedFormat('d M Y, H:i') }}{{ $k->order ? ' · '.$k->order->kode : '' }}</small>
            <p style="white-space:pre-line; margin:8px 0">{{ $k->isi }}</p>
            @if ($k->tanggapan)
                <div class="tanggapan-bantuan">
                    <small><b>💬 Tanggapan admin</b> · {{ $k->ditanggapi_at?->translatedFormat('d M Y, H:i') }}</small>
                    <p style="white-space:pre-line; margin:4px 0 0">{{ $k->tanggapan }}</p>
                </div>
            @elseif ($k->status !== 'selesai')
                <small class="pudar">⏳ Menunggu tanggapan admin…</small>
            @endif
        </div>
    @empty
        <p class="pudar" style="text-align:center">Belum ada laporan. Semoga lancar terus! 🙏</p>
    @endforelse
@endsection
