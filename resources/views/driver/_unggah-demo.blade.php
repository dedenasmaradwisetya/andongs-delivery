{{-- MODE DEMO: unggah foto seolah-olah dari konsumen (nanti pindah ke halaman konsumen). Variabel: $order --}}
<details class="kartu unggah-demo" @if ($errors->hasAny(['foto_konsumen', 'foto_jemput', 'foto_tujuan', 'patokan_jemput', 'patokan_tujuan'])) open @endif>
    <summary>🧪 Mode demo: unggah foto dari konsumen</summary>
    <p class="pudar"><small>Halaman konsumen belum dibuat, jadi foto bisa diunggah dari sini untuk keperluan presentasi.</small></p>

    <form method="POST" action="{{ route('driver.order.foto-demo', $order) }}" enctype="multipart/form-data">
        @csrf

        <div class="kolom">
            <label for="foto_konsumen">Foto profil {{ $order->layanan === 'ride' ? 'penumpang' : 'pemesan' }}</label>
            <input type="file" id="foto_konsumen" name="foto_konsumen" accept="image/*">
            @error('foto_konsumen') <div class="error">{{ $message }}</div> @enderror
        </div>

        @if ($order->layanan !== 'food')
            <div class="kolom">
                <label for="foto_jemput">Foto patokan {{ $order->layanan === 'ride' ? 'titik jemput' : 'lokasi ambil barang' }}</label>
                <input type="file" id="foto_jemput" name="foto_jemput" accept="image/*">
                @error('foto_jemput') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="kolom">
                <label for="patokan_jemput">Keterangan patokan jemput</label>
                <input type="text" id="patokan_jemput" name="patokan_jemput" maxlength="150"
                       value="{{ old('patokan_jemput', $order->patokan_jemput) }}">
                @error('patokan_jemput') <div class="error">{{ $message }}</div> @enderror
            </div>
        @endif

        @if ($order->layanan !== 'ride')
            <div class="kolom">
                <label for="foto_tujuan">Foto rumah / jalan tujuan</label>
                <input type="file" id="foto_tujuan" name="foto_tujuan" accept="image/*">
                @error('foto_tujuan') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="kolom">
                <label for="patokan_tujuan">Keterangan patokan tujuan</label>
                <input type="text" id="patokan_tujuan" name="patokan_tujuan" maxlength="150"
                       value="{{ old('patokan_tujuan', $order->patokan_tujuan) }}">
                @error('patokan_tujuan') <div class="error">{{ $message }}</div> @enderror
            </div>
        @endif

        <p class="pudar mb-0"><small>Format JPG/PNG/WEBP, maksimal 4 MB per foto.</small></p>
        <button type="submit" class="tombol oranye penuh mt">Unggah</button>
    </form>
</details>
