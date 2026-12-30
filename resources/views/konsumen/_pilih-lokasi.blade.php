{{-- Pilih satu titik lokasi (jemput / tujuan). Variabel: $jenis ('jemput'|'tujuan'), $judul, $titik, $contohPatokan --}}
@php($awal = $jenis === 'tujuan' ? ($tujuanAwal ?? null) : null)
<div class="pilih-lokasi" data-jenis="{{ $jenis }}">
    <div class="kolom">
        <label for="cari-{{ $jenis }}">
            <span class="titik-warna {{ $jenis }}"></span>{{ $judul }}
        </label>

        {{-- Cukup ketik nama tempat, tidak perlu menandai peta --}}
        <div class="cari-tempat-bungkus">
            <input type="search" id="cari-{{ $jenis }}" class="cari-tempat" autocomplete="off" enterkeyhint="search"
                   placeholder="🔎 Ketik tempat, mis. SMA 1, Pasar Pagaden" aria-describedby="bantu-cari-{{ $jenis }}">
            <ul class="saran-tempat" role="listbox" hidden></ul>
        </div>
        <small class="pudar" id="bantu-cari-{{ $jenis }}">Ketik nama sekolah, pasar, kantor, atau jalan, lalu ketuk salah satu hasilnya.</small>

        <div class="atau-daftar">atau pilih dari daftar</div>
        <select id="pilih-{{ $jenis }}" class="pilih-preset @error('alamat_'.$jenis) salah @enderror" aria-label="Pilih tempat dari daftar">
            <option value="">— Pilih tempat —</option>
            @foreach ($titik as $i => $t)
                <option value="{{ $i }}" data-lat="{{ $t['lat'] }}" data-lng="{{ $t['lng'] }}" data-nama="{{ $t['nama'] }}"
                    @selected(old('alamat_'.$jenis, $awal['nama'] ?? null) === $t['nama'])>{{ $t['nama'] }}</option>
            @endforeach
            <option value="peta">📍 Tandai sendiri di peta…</option>
        </select>

        <input type="text" name="alamat_{{ $jenis }}" class="isi-alamat mt" value="{{ old('alamat_'.$jenis, $awal['nama'] ?? null) }}"
               placeholder="Alamat akan terisi otomatis" maxlength="255" @if (! old('alamat_'.$jenis)) hidden @endif>
        <input type="hidden" name="{{ $jenis }}_lat" class="isi-lat" value="{{ old($jenis.'_lat', $awal['lat'] ?? null) }}">
        <input type="hidden" name="{{ $jenis }}_lng" class="isi-lng" value="{{ old($jenis.'_lng', $awal['lng'] ?? null) }}">
        <div class="petunjuk-peta" hidden>👆 Ketuk peta di atas untuk menandai {{ $jenis === 'jemput' ? 'titik jemput' : 'tujuan' }}. Penanda bisa digeser.</div>

        @error('alamat_'.$jenis) <div class="error">{{ $message }}</div> @enderror
        @error($jenis.'_lat') <div class="error">{{ $message }}</div> @enderror
    </div>

    <details class="patokan-isian" @if (old('patokan_'.$jenis)) open @endif>
        <summary>📸 Tambah patokan & foto <span class="pudar">(opsional)</span></summary>
        <div class="kolom mt">
            <label for="patokan_{{ $jenis }}">Patokan</label>
            <input type="text" id="patokan_{{ $jenis }}" name="patokan_{{ $jenis }}" value="{{ old('patokan_'.$jenis) }}"
                   maxlength="150" placeholder="{{ $contohPatokan }}">
            @error('patokan_'.$jenis) <div class="error">{{ $message }}</div> @enderror
        </div>
        <div class="kolom mb-0">
            <label for="foto_{{ $jenis }}">Foto lokasi</label>
            <input type="file" id="foto_{{ $jenis }}" name="foto_{{ $jenis }}" accept="image/*">
            <small class="pudar">Foto pagar rumah / gedung supaya driver tidak nyasar. Maks 4 MB.</small>
            @error('foto_'.$jenis) <div class="error">{{ $message }}</div> @enderror
        </div>
    </details>
</div>
