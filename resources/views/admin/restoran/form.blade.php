@extends('layouts.admin')

@php($baru = ! $r->exists)
@section('judul', $baru ? 'Tambah Usaha' : 'Ubah '.$r->nama)

@section('isi')
    <p><a href="{{ $baru ? route('admin.restoran.index') : route('admin.restoran.show', $r) }}" class="tautan-kecil">← Kembali</a></p>
    <form method="POST" action="{{ $baru ? route('admin.restoran.store') : route('admin.restoran.update', $r) }}">
        @csrf
        @unless ($baru) @method('PUT') @endunless
        @if (! empty($pengajuan))
            <input type="hidden" name="pengajuan_id" value="{{ $pengajuan->id }}">
            <div class="kartu catatan-pengajuan">
                <div class="judul-kartu"><h2>📝 Dari pengajuan {{ $pengajuan->nomor() }}</h2></div>
                <p class="kecil-pudar">Pemilik: {{ $pengajuan->nama_pemilik }} · WA {{ $pengajuan->whatsapp }}. Contoh menu yang dikirim pemilik
                    (masukkan di langkah berikutnya setelah harga dipastikan):</p>
                <pre class="contoh-menu">{{ $pengajuan->contoh_menu }}</pre>
            </div>
        @endif
        <div class="dua-sama">
            <div class="kartu">
                <div class="judul-kartu"><h2>🏪 Data usaha</h2></div>
                <div class="form-admin">
                    <div class="penuh">
                        <label for="nama">Nama usaha</label>
                        <input type="text" id="nama" name="nama" value="{{ old('nama', $r->nama) }}" required maxlength="100" placeholder="mis. Bakso Pa Kumis">
                    </div>
                    <div class="penuh">
                        <label for="alamat">Alamat singkat</label>
                        <input type="text" id="alamat" name="alamat" value="{{ old('alamat', $r->alamat) }}" maxlength="150" placeholder="mis. Jl. Otto Iskandardinata No. 12, Karanganyar">
                    </div>
                    <div>
                        <label for="kategori">Kategori</label>
                        <select id="kategori" name="kategori">
                            @foreach (\App\Models\Restoran::JENIS as $kodeJenis => $j)
                                <optgroup label="{{ $j['ikon'] }} {{ $j['nama'] }}">
                                    @foreach (array_filter(\App\Models\Restoran::KATEGORI, fn ($k) => \App\Models\Restoran::jenisDari($k) === $kodeJenis) as $k)
                                        <option value="{{ $k }}" @selected(old('kategori', $r->kategori) === $k)>{{ $k }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="jam_buka">Jam buka <span class="pudar">(opsional)</span></label>
                        <input type="text" id="jam_buka" name="jam_buka" value="{{ old('jam_buka', $r->jam_buka) }}" maxlength="30" placeholder="mis. 08.00 - 21.00">
                    </div>
                    <div class="penuh">
                        <label for="sumber">Sumber harga <span class="pudar">(opsional)</span></label>
                        <input type="text" id="sumber" name="sumber" value="{{ old('sumber', $r->sumber) }}" maxlength="120" placeholder="mis. Menu di toko (29 Nov 2026), GrabFood">
                    </div>
                    <div class="penuh">
                        <button type="submit" class="tombol">{{ $baru ? 'Simpan & lanjut isi barang' : 'Simpan perubahan' }}</button>
                    </div>
                </div>
                @if ($baru)
                    <p class="kecil-pudar mt">Setelah disimpan, kamu langsung diarahkan ke halaman untuk menambah barang & harga.</p>
                @endif
            </div>
            <div class="kartu">
                <div class="judul-kartu"><h2>📍 Lokasi usaha</h2></div>
                @include('admin._pilih-titik', ['lat' => old('lat', $r->lat), 'lng' => old('lng', $r->lng), 'isiNama' => 'nama', 'isiAlamat' => 'alamat'])
            </div>
        </div>
    </form>
@endsection
