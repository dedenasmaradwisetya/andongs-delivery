@extends('layouts.admin')

@section('judul', 'Tarif & Promo')

@php($rp = fn ($n) => \App\Models\Order::rupiah($n))

@section('isi')
    <div class="dua-sama">
        <div class="kartu">
            <div class="judul-kartu"><h2>💵 Tarif ongkos</h2></div>
            <form method="POST" action="{{ route('admin.tarif.simpan') }}" class="form-admin">
                @csrf
                @method('PUT')
                <div>
                    <label for="tarif_dasar">Tarif dasar (Rp)</label>
                    <input type="number" id="tarif_dasar" name="tarif_dasar" value="{{ old('tarif_dasar', $tarif['dasar']) }}" step="500" min="1000" required>
                </div>
                <div>
                    <label for="tarif_km_dasar">Sudah termasuk (km)</label>
                    <input type="number" id="tarif_km_dasar" name="tarif_km_dasar" value="{{ old('tarif_km_dasar', $tarif['kmDasar']) }}" step="0.5" min="0" required>
                </div>
                <div>
                    <label for="tarif_per_km">Per km berikutnya (Rp)</label>
                    <input type="number" id="tarif_per_km" name="tarif_per_km" value="{{ old('tarif_per_km', $tarif['perKm']) }}" step="100" min="500" required>
                </div>
                <div class="penuh"><small>Ongkos dibulatkan ke atas per Rp500. Driver mendapat 80%, aplikasi 20%. Berlaku untuk semua layanan (Ride, Food, Send) pada pesanan baru.</small></div>
                <div class="penuh"><button type="submit" class="tombol">Simpan tarif</button></div>
            </form>
            <table class="tabel-admin mt">
                <thead><tr><th>Contoh jarak</th><th class="angka">Ongkos</th><th class="angka">Driver (80%)</th></tr></thead>
                @foreach ($contoh as $km => $ongkos)
                    <tr><td>{{ $km }} km</td><td class="angka">{{ $rp($ongkos) }}</td><td class="angka">{{ $rp(round($ongkos * \App\Models\Order::BAGIAN_DRIVER)) }}</td></tr>
                @endforeach
            </table>
        </div>

        <div class="kartu">
            <div class="judul-kartu"><h2>🎟️ Tambah voucher</h2></div>
            @include('admin._form-voucher', ['v' => null])
        </div>
    </div>

    <div class="kartu">
        <div class="judul-kartu"><h2>🎟️ Daftar voucher</h2><small class="pudar">Potongan voucher ditanggung Andong’s, pendapatan driver tetap dari ongkos penuh.</small></div>
        <div class="bungkus-tabel">
            <table class="tabel-admin">
                <thead><tr><th>Kode</th><th>Potongan</th><th>Layanan</th><th class="angka">Min.</th><th>Berlaku s.d.</th><th class="angka">Dipakai</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($voucher as $v)
                        <tr>
                            <td><b>{{ $v->kode }}</b><br><small class="kecil-pudar">{{ $v->judul }}</small></td>
                            <td class="ringkas">{{ $v->persen ? $v->persen.'%' : $rp($v->nominal) }} {{ $v->jenis === 'makanan' ? 'makanan' : 'ongkos' }}{{ $v->maks ? ', maks '.$rp($v->maks) : '' }}</td>
                            <td class="ringkas">@foreach ($v->daftarLayanan() as $l) {{ \App\Models\Order::LAYANAN[$l]['ikon'] ?? '' }} @endforeach</td>
                            <td class="angka">{{ $v->min ? $rp($v->min) : '–' }}</td>
                            <td class="ringkas">{{ $v->berlaku_sampai?->translatedFormat('d M Y') ?? 'Tanpa batas' }}</td>
                            <td class="angka">{{ $v->jumlahDipakai() }}×</td>
                            <td><span class="status-akun {{ $v->masihBerlaku() ? 'aktif' : 'abu' }}">{{ $v->masihBerlaku() ? 'Aktif' : ($v->aktif ? 'Kedaluwarsa' : 'Nonaktif') }}</span></td>
                            <td class="ringkas">
                                <form method="POST" action="{{ route('admin.tarif.voucher.ubah', $v) }}" style="display:inline">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="ubah_aktif" value="1">
                                    <button type="submit" class="tombol abu kecil">{{ $v->aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                </form>
                                <details class="lipat-admin" style="display:inline-block">
                                    <summary class="tombol garis kecil" style="list-style:none">Ubah</summary>
                                    <div class="kartu" style="position:absolute; right:30px; z-index:50; width:min(560px, 90vw)">
                                        @include('admin._form-voucher', ['v' => $v])
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="pudar">Belum ada voucher.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
