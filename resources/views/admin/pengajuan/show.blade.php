@extends('layouts.admin')

@section('judul', 'Pengajuan '.$p->nomor())

@section('isi')
    <p><a href="{{ route('admin.pengajuan.index') }}" class="tautan-kecil">← Pengajuan Mitra Usaha</a></p>

    <div class="dua-panel">
        <div class="kartu">
            <div class="judul-kartu">
                <h2>{{ \App\Models\Restoran::JENIS[\App\Models\Restoran::jenisDari($p->kategori)]['ikon'] }} {{ $p->nama_usaha }}</h2>
                <span class="status-akun {{ $p->status === 'baru' ? 'menunggu' : ($p->status === 'disetujui' ? 'aktif' : 'nonaktif') }}">{{ $p->labelStatus() }}</span>
            </div>
            <dl class="daftar-info">
                <dt>Pemilik</dt><dd>{{ $p->nama_pemilik }}</dd>
                <dt>WhatsApp</dt><dd>{{ $p->whatsapp }}</dd>
                <dt>Akun</dt><dd>{{ $p->pemilik ? $p->pemilik->email : 'Tanpa akun' }}</dd>
                <dt>Alamat</dt><dd>{{ $p->alamat }}, Kec. {{ $p->kecamatan }}</dd>
                <dt>Jenis</dt><dd>{{ $p->kategori }}</dd>
                @if ($p->no_izin) <dt>Nomor izin</dt><dd>{{ $p->no_izin }}</dd> @endif
                <dt>Jam buka</dt><dd>{{ $p->jam_buka ?: '–' }}</dd>
                <dt>Dikirim</dt><dd>{{ $p->created_at->translatedFormat('d M Y, H:i') }}</dd>
                @if ($p->ditinjau_at)
                    <dt>Ditinjau</dt><dd>{{ $p->peninjau?->name }} · {{ $p->ditinjau_at->translatedFormat('d M Y, H:i') }}</dd>
                @endif
            </dl>
            @if ($p->lat !== null)
                <div class="kartu-judul">Lokasi dari pemilik</div>
                <div id="peta-pengajuan" class="peta-admin" style="height:240px"></div>
                @unless (\App\Support\WilayahSubang::berisi($p->lat, $p->lng))
                    <div class="pesan gagal mt">Lokasi ini di luar area layanan sekarang ({{ \App\Support\WilayahSubang::nama() }}). Boleh disetujui, tapi baru bisa dipesan kalau areanya diperluas.</div>
                @endunless
            @endif
            <div class="kartu-judul">Contoh menu / produk dari pemilik</div>
            <pre class="contoh-menu">{{ $p->contoh_menu }}</pre>
            @if ($p->catatan)
                <div class="kartu-judul">Catatan</div>
                <p>{{ $p->catatan }}</p>
            @endif
        </div>

        <div class="kartu">
            <div class="judul-kartu"><h2>✍️ Tindak lanjut</h2></div>
            <a href="https://wa.me/{{ $p->whatsappLink() }}?text={{ rawurlencode('Sampurasun '.$p->nama_pemilik.', ini admin Andong’s Delivery tentang pendaftaran '.$p->nama_usaha.' ('.$p->nomor().') di Beli Dong.') }}"
               target="_blank" rel="noopener" class="tombol garis penuh">💬 Hubungi pemilik lewat WhatsApp</a>

            @if ($p->status === 'baru')
                <ol class="kecil-pudar mt">
                    <li>Pastikan usahanya ada di Kabupaten Subang dan masih buka.</li>
                    @if ($p->kategori === 'Apotek') <li><b>Periksa nomor izin apotek</b> dan pastikan tidak menjual obat keras atau obat resep.</li> @endif
                    <li>Cocokkan barang dan harga dengan pemilik.</li>
                    <li>{{ $p->pemilik ? 'Setujui: pemilik bisa masuk dan mengisi daftar barangnya sendiri.' : 'Setujui untuk lanjut menandai lokasi dan mengisi menu.' }}</li>
                </ol>
                <form method="POST" action="{{ route('admin.pengajuan.setujui', $p) }}" class="mt">
                    @csrf
                    <button type="submit" class="tombol penuh">✅ {{ $p->pemilik ? 'Setujui usaha ini' : 'Setujui & tambahkan restoran' }}</button>
                </form>
                <form method="POST" action="{{ route('admin.pengajuan.tolak', $p) }}" class="form-admin mt">
                    @csrf
                    <div class="penuh">
                        <label for="alasan_tolak">Alasan menolak</label>
                        <input type="text" id="alasan_tolak" name="alasan_tolak" maxlength="200" value="{{ old('alasan_tolak') }}" placeholder="mis. Lokasi di luar Kabupaten Subang">
                    </div>
                    <div class="penuh"><button type="submit" class="tombol abu">Tolak pengajuan</button></div>
                </form>
            @elseif ($p->status === 'disetujui')
                @if ($p->restoran)
                    <p class="mt">Sudah tampil sebagai restoran <a href="{{ route('admin.restoran.show', $p->restoran) }}">{{ $p->restoran->nama }}</a>.</p>
                @else
                    <p class="mt kecil-pudar">Disetujui, tapi restorannya belum ditambahkan.</p>
                    <form method="POST" action="{{ route('admin.pengajuan.setujui', $p) }}">
                        @csrf
                        <button type="submit" class="tombol penuh">Lanjut tambahkan restoran</button>
                    </form>
                @endif
            @else
                <p class="mt">Ditolak: {{ $p->alasan_tolak }}</p>
            @endif
        </div>
    </div>
@endsection

@if ($p->lat !== null)
    @include('admin._leaflet')
    @push('script')
        <script>
            (function () {
                const el = document.getElementById('peta-pengajuan');
                if (!el || !window.L) return;
                const titik = [{{ $p->lat }}, {{ $p->lng }}];
                L.marker(titik, { icon: window.pinAdmin('🍽️', '#f08c00') }).addTo(window.petaAdmin(el, titik, 16));
            })();
        </script>
    @endpush
@endif
