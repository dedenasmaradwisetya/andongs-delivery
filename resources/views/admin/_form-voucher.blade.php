{{-- Form tambah / ubah voucher. Variabel: $v (VoucherPromo atau null) --}}
@php($id = $v ? 'v'.$v->id : 'baru')
@php($lama = fn ($kolom, $bawaan = null) => $v ? $v->{$kolom} : old($kolom, $bawaan))
<form method="POST" action="{{ $v ? route('admin.tarif.voucher.ubah', $v) : route('admin.tarif.voucher') }}" class="form-admin">
    @csrf
    @if ($v) @method('PUT') @endif
    <div>
        <label for="kode-{{ $id }}">Kode</label>
        <input type="text" id="kode-{{ $id }}" name="kode" value="{{ $lama('kode') }}" maxlength="20" required placeholder="mis. TANGKUBAN" style="text-transform:uppercase">
    </div>
    <div>
        <label for="judul-{{ $id }}">Keterangan singkat</label>
        <input type="text" id="judul-{{ $id }}" name="judul" value="{{ $lama('judul') }}" maxlength="100" required placeholder="mis. Diskon 10% ongkos">
    </div>
    <div>
        <label for="jenis-{{ $id }}">Memotong</label>
        <select id="jenis-{{ $id }}" name="jenis">
            <option value="ongkos" @selected($lama('jenis', 'ongkos') === 'ongkos')>Ongkos kirim / perjalanan</option>
            <option value="makanan" @selected($lama('jenis') === 'makanan')>Harga makanan (Beli Dong)</option>
        </select>
    </div>
    <div>
        <label>Layanan</label>
        <div class="centang">
            @php($pilih = $v ? $v->daftarLayanan() : old('layanan', ['ride', 'food', 'send']))
            @foreach (\App\Models\Order::LAYANAN as $kode => $l)
                <label><input type="checkbox" name="layanan[]" value="{{ $kode }}" @checked(in_array($kode, $pilih, true))> {{ $l['ikon'] }} {{ \Illuminate\Support\Str::after($l['nama'], 'Andong’s ') }}</label>
            @endforeach
        </div>
    </div>
    <div>
        <label for="persen-{{ $id }}">Potongan persen (%)</label>
        <input type="number" id="persen-{{ $id }}" name="persen" value="{{ $lama('persen') ?: '' }}" min="0" max="100" placeholder="mis. 20">
    </div>
    <div>
        <label for="nominal-{{ $id }}">atau potongan nominal (Rp)</label>
        <input type="number" id="nominal-{{ $id }}" name="nominal" value="{{ $lama('nominal') ?: '' }}" min="0" step="500" placeholder="mis. 5000">
    </div>
    <div>
        <label for="maks-{{ $id }}">Maksimal potongan (Rp)</label>
        <input type="number" id="maks-{{ $id }}" name="maks" value="{{ $lama('maks') ?: '' }}" min="0" step="500" placeholder="kosong = tanpa batas">
    </div>
    <div>
        <label for="min-{{ $id }}">Minimal belanja / ongkos (Rp)</label>
        <input type="number" id="min-{{ $id }}" name="min" value="{{ $lama('min') ?: '' }}" min="0" step="500" placeholder="kosong = tanpa minimal">
    </div>
    <div class="penuh">
        <label for="sampai-{{ $id }}">Berlaku sampai <span class="pudar">(opsional)</span></label>
        <input type="date" id="sampai-{{ $id }}" name="berlaku_sampai" value="{{ $v ? $v->berlaku_sampai?->toDateString() : old('berlaku_sampai') }}">
    </div>
    <div class="penuh"><button type="submit" class="tombol kecil">{{ $v ? 'Simpan voucher' : 'Tambah voucher' }}</button></div>
</form>
