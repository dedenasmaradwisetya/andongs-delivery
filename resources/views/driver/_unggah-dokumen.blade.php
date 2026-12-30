{{-- Input foto SIM, STNK, KTP. Variabel opsional: $profil (untuk menampilkan foto yang sudah ada) --}}
<div class="kolom">
    <label>{{ isset($profil) && $profil->{'foto_sim'} ? 'Ketuk foto yang mau diganti' : 'Dokumen untuk verifikasi' }} <span class="kecil-abu">(foto jelas, maks. 4 MB)</span></label>
    <div class="dokumen-grid mb-0">
        @foreach (\App\Models\Driver::DOKUMEN as $kolom => $label)
            <label class="dokumen unggah-dokumen" for="{{ $kolom }}">
                @if (isset($profil) && $profil->urlDokumen($kolom))
                    <img src="{{ $profil->urlDokumen($kolom) }}" alt="{{ $label }}" id="pratinjau-{{ $kolom }}">
                @else
                    <div class="dokumen-kosong" id="pratinjau-{{ $kolom }}">📷 Pilih foto</div>
                @endif
                <small>{{ $label }}</small>
                <input type="file" id="{{ $kolom }}" name="{{ $kolom }}" accept="image/jpeg,image/png,image/webp" hidden
                       @unless (isset($profil) && $profil->{$kolom}) required @endunless>
            </label>
            @error($kolom) <div class="error" style="grid-column: 1 / -1">{{ $message }}</div> @enderror
        @endforeach
    </div>
    <small class="pudar">🔒 Hanya kamu dan admin Andong’s yang bisa melihat dokumen ini.</small>
</div>

<script>
// Pratinjau foto dokumen sebelum dikirim
document.querySelectorAll('.unggah-dokumen input[type=file]').forEach(function (input) {
    input.addEventListener('change', function () {
        const file = input.files[0];
        if (!file) return;
        const lama = document.getElementById('pratinjau-' + input.id);
        const img = document.createElement('img');
        img.id = lama.id;
        img.alt = 'Pratinjau';
        img.src = URL.createObjectURL(file);
        lama.replaceWith(img);
    });
});
</script>
