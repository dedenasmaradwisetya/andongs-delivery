@extends('layouts.tamu')

@php($usaha = config('hayu.usaha'))

@section('judul', 'Daftarkan Usaha')

@section('isi')
    <div class="kartu">
        <a href="{{ route('info.mitra') }}" class="tautan-kembali">← Gabung Jadi Mitra</a>
        <h2>🏪 Daftarkan usahamu</h2>
        <p class="pudar">Punya rumah makan, warung kelontong, apotek, atau toko di Kabupaten Subang? Daftarkan supaya tampil di <b>Beli Dong</b>.
            Gratis. Kamu dapat akun sendiri untuk mengatur barang, harga, dan buka/tutup. Driver kami yang datang memesan dan membayar di tempat.</p>

        <ol class="langkah-daftar">
            <li><b>Isi formulir</b> dan buat akun di bawah ini.</li>
            <li><b>Admin memeriksa</b> data dan lokasimu, bila perlu lewat WhatsApp.</li>
            <li><b>Masuk dan isi barang beserta harganya</b> setelah disetujui. Usahamu tampil di Beli Dong.</li>
        </ol>

        <form method="POST" action="{{ route('info.daftar-resto.kirim') }}" novalidate>
            @csrf
            <div class="kolom">
                <label for="nama_usaha">Nama usaha</label>
                <input type="text" id="nama_usaha" name="nama_usaha" value="{{ old('nama_usaha') }}" maxlength="100" required
                       placeholder="mis. Sate Maranggi Bu Eem, Warung Berkah" class="@error('nama_usaha') salah @enderror">
                @error('nama_usaha') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="kolom">
                <label for="nama_pemilik">Nama pemilik</label>
                <input type="text" id="nama_pemilik" name="nama_pemilik" value="{{ old('nama_pemilik') }}" maxlength="100" required
                       class="@error('nama_pemilik') salah @enderror">
                @error('nama_pemilik') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="kolom">
                <label for="whatsapp">Nomor WhatsApp</label>
                <input type="tel" id="whatsapp" name="whatsapp" value="{{ old('whatsapp') }}" required inputmode="numeric"
                       placeholder="08xxxxxxxxxx" class="@error('whatsapp') salah @enderror">
                @error('whatsapp') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="kolom">
                <label for="alamat">Alamat</label>
                <input type="text" id="alamat" name="alamat" value="{{ old('alamat') }}" maxlength="200" required
                       placeholder="Nama jalan, desa, patokan" class="@error('alamat') salah @enderror">
                @error('alamat') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="kolom">
                <label>Lokasi di peta</label>
                @include('admin._pilih-titik', ['lat' => old('lat'), 'lng' => old('lng'), 'seKabupaten' => true])
            </div>
            <div class="dua-kolom-form">
                <div class="kolom">
                    <label for="kecamatan">Kecamatan</label>
                    <select id="kecamatan" name="kecamatan" required class="@error('kecamatan') salah @enderror">
                        <option value="">Pilih kecamatan</option>
                        @foreach (\App\Models\PengajuanRestoran::KECAMATAN as $kec)
                            <option value="{{ $kec }}" @selected(old('kecamatan') === $kec)>{{ $kec }}</option>
                        @endforeach
                    </select>
                    @error('kecamatan') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="kolom">
                    <label for="kategori">Jenis usaha</label>
                    <select id="kategori" name="kategori" required>
                            @foreach (\App\Models\Restoran::JENIS as $kodeJenis => $j)
                                <optgroup label="{{ $j['ikon'] }} {{ $j['nama'] }}">
                                    @foreach (array_filter(\App\Models\Restoran::KATEGORI, fn ($k) => \App\Models\Restoran::jenisDari($k) === $kodeJenis) as $k)
                                        <option value="{{ $k }}" @selected(old('kategori', 'Aneka makanan') === $k)>{{ $k }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                    </select>
                </div>
            </div>
            <div class="kolom" id="kolom-izin" @unless (old('kategori') === 'Apotek') hidden @endunless>
                <label for="no_izin">Nomor izin apotek (SIA / NIB)</label>
                <input type="text" id="no_izin" name="no_izin" value="{{ old('no_izin') }}" maxlength="60" class="@error('no_izin') salah @enderror">
                <small class="pudar">Diperiksa admin. Hanya obat bebas dan bebas terbatas yang boleh dijual, tanpa obat resep.</small>
                @error('no_izin') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="kolom">
                <label for="jam_buka">Jam buka <span class="pudar">(opsional)</span></label>
                <input type="text" id="jam_buka" name="jam_buka" value="{{ old('jam_buka') }}" maxlength="30" placeholder="mis. 08.00 - 21.00">
            </div>
            <div class="kolom">
                <label for="contoh_menu">Contoh menu atau produk dan harganya</label>
                <textarea id="contoh_menu" name="contoh_menu" rows="4" maxlength="1000" required
                          placeholder="Satu barang per baris, mis.&#10;Sate maranggi 10 tusuk - 30.000&#10;Beras 5 kg - 75.000"
                          class="@error('contoh_menu') salah @enderror">{{ old('contoh_menu') }}</textarea>
                @error('contoh_menu') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="kolom">
                <label for="catatan">Catatan <span class="pudar">(opsional)</span></label>
                <textarea id="catatan" name="catatan" rows="2" maxlength="300" placeholder="mis. Tutup setiap Jumat">{{ old('catatan') }}</textarea>
            </div>
            <div class="kartu-judul">🔐 Akun untuk masuk</div>
            <div class="kolom">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="100" required autocomplete="email" class="@error('email') salah @enderror">
                @error('email') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="kolom">
                <label for="password">Password</label>
                <div class="kolom-sandi">
                    <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password" class="@error('password') salah @enderror">
                    @include('partials.tombol-mata')
                </div>
                @error('password') <div class="error">{{ $message }}</div> @else <small class="pudar">Minimal 8 huruf atau angka.</small> @enderror
            </div>
            <div class="kolom">
                <label for="password_confirmation">Ulangi password</label>
                <div class="kolom-sandi">
                    <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
                    @include('partials.tombol-mata')
                </div>
            </div>
            <label class="centang @error('setuju') salah @enderror">
                <input type="checkbox" name="setuju" value="1" @checked(old('setuju'))>
                <span>Data ini benar dan saya bersedia dihubungi admin Andong’s Delivery lewat WhatsApp.</span>
            </label>
            @error('setuju') <div class="error">{{ $message }}</div> @enderror

            <button type="submit" class="tombol penuh" style="margin-top:14px">Kirim Pendaftaran</button>
        </form>

        <p class="teks-tengah mb-0" style="margin-top:12px">Sudah punya akun? <a href="{{ route('login', ['peran' => 'resto']) }}">Masuk Mitra Usaha</a></p>
        <p class="pudar teks-tengah mb-0" style="margin-top:8px">Ada pertanyaan? WhatsApp
            <a href="https://wa.me/{{ $usaha['whatsapp_link'] }}?text={{ rawurlencode('Sampurasun, saya ingin tanya cara mendaftarkan usaha di Beli Dong.') }}" target="_blank" rel="noopener">{{ $usaha['whatsapp'] }}</a>.</p>
    </div>

    @include('info._tautan')
@endsection

@push('script')
    <script>
        // Nomor izin hanya ditanyakan untuk apotek
        (function () {
            const kategori = document.getElementById('kategori'), izin = document.getElementById('kolom-izin');
            const atur = () => { izin.hidden = kategori.value !== 'Apotek'; };
            kategori.addEventListener('change', atur);
            atur();
        })();
    </script>
@endpush

@push('head')
    <style>
        /* Peta & hasil pencarian memakai komponen halaman admin */
        .peta-admin { border-radius: 12px; overflow: hidden; z-index: 0; }
        .hasil-cari-admin { max-height: 220px; overflow-y: auto; }
        .hasil-cari-admin .baris-ringkas { display: block; width: 100%; padding: 8px 4px; background: none; border: 0; border-bottom: 1px solid var(--garis); text-align: left; font: inherit; color: inherit; cursor: pointer; }
        .hasil-cari-admin .baris-ringkas b, .hasil-cari-admin .baris-ringkas small { display: block; }
    </style>
@endpush
