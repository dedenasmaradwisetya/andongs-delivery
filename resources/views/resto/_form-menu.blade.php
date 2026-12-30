{{-- Isian menu. Variabel: $m (MenuRestoran atau null), $ulang (isi kembali old() setelah gagal) --}}
@php($id = $m?->id ?? 'baru')
<div class="kolom">
    <label for="nama-{{ $id }}">Nama {{ $r->sebutan('item') }}</label>
    <input type="text" id="nama-{{ $id }}" name="nama" value="{{ $ulang ? old('nama') : $m?->nama }}" maxlength="100" required placeholder="mis. {{ $r->sebutan('contoh') }}">
    @if ($ulang) @error('nama') <div class="error">{{ $message }}</div> @enderror @endif
</div>
<div class="dua-kolom-form">
    <div class="kolom">
        <label for="harga-{{ $id }}">Harga jual (Rp)</label>
        <input type="number" id="harga-{{ $id }}" name="harga" value="{{ $ulang ? old('harga') : $m?->harga }}" min="500" step="any" required inputmode="numeric" placeholder="18000">
        @if ($ulang) @error('harga') <div class="error">{{ $message }}</div> @enderror @endif
    </div>
    <div class="kolom">
        <label for="coret-{{ $id }}">Harga normal <span class="pudar">(opsional)</span></label>
        <input type="number" id="coret-{{ $id }}" name="harga_coret" value="{{ $ulang ? old('harga_coret') : $m?->harga_coret }}" min="0" step="any" inputmode="numeric" placeholder="isi kalau promo">
        @if ($ulang) @error('harga_coret') <div class="error">{{ $message }}</div> @enderror @endif
    </div>
</div>
