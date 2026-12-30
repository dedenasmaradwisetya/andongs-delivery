{{-- Driver memilih kecamatan tempat ia mau menerima order. Variabel: $wilayahPilihan, $daftarKecamatan, $namaWilayah, $pilihanBentrok --}}
<style>
    .wo-daftar { display: flex; flex-wrap: wrap; gap: 8px; margin: 10px 0 14px; }
    .wo-daftar label { cursor: pointer; }
    .wo-daftar input { position: absolute; opacity: 0; pointer-events: none; }
    .wo-daftar span { display: inline-block; padding: 7px 13px; border: 1.5px solid var(--garis); border-radius: 999px; font-size: 15px; background: var(--kartu); color: var(--teks); }
    .wo-daftar input:checked + span { background: var(--hijau); border-color: var(--hijau); color: #fff; font-weight: 700; }
    .wo-daftar input:focus-visible + span { outline: 3px solid var(--biru); outline-offset: 2px; }
    .wo-kartu > summary { cursor: pointer; list-style: none; display: flex; justify-content: space-between; align-items: center; gap: 10px; }
    .wo-kartu > summary::-webkit-details-marker { display: none; }
    .wo-kartu > summary small { display: block; }
    .wo-tombol { display: flex; gap: 8px; }
    .wo-tombol .tombol { flex: 1; }
</style>
<details class="kartu wo-kartu" id="wilayah-order" @if ($errors->has('wilayah.*')) open @endif>
    <summary>
        <span>
            <strong>🗺️ Wilayah order</strong>
            <small>{{ $wilayahPilihan ? implode(', ', $wilayahPilihan) : 'Semua area layanan ('.$namaWilayah.')' }}</small>
        </span>
        <span class="tautan-kecil">Ubah</span>
    </summary>

    <form method="POST" action="{{ route('driver.wilayah-order') }}" class="mt">
        @csrf
        @method('PUT')
        <small>Ketuk kecamatan yang mau kamu layani. Kamu hanya menerima order yang titik jemput <b>dan</b> tujuannya di wilayah hijau.</small>
        <div class="wo-daftar">
            @foreach ($daftarKecamatan as $k)
                <label><input type="checkbox" name="wilayah[]" value="{{ $k }}" @checked(in_array($k, $wilayahPilihan, true))><span>{{ $k }}</span></label>
            @endforeach
        </div>
        @error('wilayah.*') <div class="error">{{ $message }}</div> @enderror
        <div class="wo-tombol">
            <button type="submit" class="tombol" id="wo-simpan">Simpan</button>
            <button type="button" class="tombol abu" id="wo-semua">Semua area</button>
        </div>
        <small class="pudar" style="display:block; margin-top:10px">Makin sempit wilayahnya, makin sedikit order yang masuk.</small>
    </form>
</details>
@if ($pilihanBentrok)
    <div class="pesan gagal">⚠️ Admin sedang membatasi layanan ke <b>{{ $namaWilayah }}</b>, tapi kecamatan itu tidak ada di pilihanmu. Tambahkan supaya dapat order.</div>
@endif

@push('script')
    <script>
        (function () {
            const kotak = document.getElementById('wilayah-order');
            const cek = Array.from(kotak.querySelectorAll('input[type=checkbox]'));
            const kabari = () => document.dispatchEvent(new CustomEvent('wilayah-order', { detail: cek.filter((c) => c.checked).map((c) => c.value) }));
            cek.forEach((c) => c.addEventListener('change', kabari));
            document.getElementById('wo-semua').onclick = function () {
                cek.forEach((c) => { c.checked = false; });
                kabari();
                kotak.querySelector('form').submit();
            };
        })();
    </script>
@endpush
