@extends('layouts.admin')

@section('judul', $r->nama)
@section('judul-atas', $r->sebutan('ikon').' '.$r->nama)

@php($rp = fn ($n) => \App\Models\Order::rupiah($n))

@section('isi')
    <p><a href="{{ route('admin.restoran.index') }}" class="tautan-kecil">← Mitra Usaha</a></p>

    <div class="dua-panel">
        <div>
            {{-- Daftar menu --}}
            <div class="kartu">
                <div class="judul-kartu"><h2>📋 {{ ucfirst($r->sebutan('item')) }} & harga</h2><small class="pudar">{{ $r->menu->where('tersedia', true)->count() }} tersedia dari {{ $r->menu->count() }}</small></div>
                @if ($r->menu->isEmpty())
                    <div class="pesan gagal">Usaha ini belum punya {{ $r->sebutan('item') }}, jadi <b>belum tampil</b> di aplikasi konsumen. Tambahkan di bawah.</div>
                @endif
                <div class="bungkus-tabel">
                    <table class="tabel-admin">
                        <thead><tr><th>{{ ucfirst($r->sebutan('item')) }}</th><th class="angka">Harga</th><th class="angka">Harga normal</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($r->menu as $m)
                                <tr style="{{ $m->tersedia ? '' : 'opacity:.55' }}">
                                    <td><b>{{ $m->nama }}</b>
                                        @if ($m->diskonPersen()) <span class="lencana-diskon">-{{ $m->diskonPersen() }}%</span> @endif
                                        @unless ($m->tersedia) <span class="status-akun abu">Habis</span> @endunless</td>
                                    <td class="angka">{{ $rp($m->harga) }}</td>
                                    <td class="angka">@if ($m->harga_coret)<s class="kecil-pudar">{{ $rp($m->harga_coret) }}</s>@else – @endif</td>
                                    <td class="ringkas">
                                        <form method="POST" action="{{ route('admin.restoran.menu.ubah', [$r, $m]) }}" style="display:inline">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="ubah_tersedia" value="1">
                                            <button type="submit" class="tombol abu kecil">{{ $m->tersedia ? 'Tandai habis' : 'Tersedia' }}</button>
                                        </form>
                                        <details class="lipat-admin" style="display:inline-block">
                                            <summary class="tombol garis kecil" style="list-style:none">Ubah</summary>
                                            <div class="kartu" style="position:absolute; right:30px; z-index:50; width:min(460px, 90vw)">
                                                <form method="POST" action="{{ route('admin.restoran.menu.ubah', [$r, $m]) }}" class="form-admin">
                                                    @csrf @method('PUT')
                                                    <div class="penuh"><label>Nama menu</label><input type="text" name="nama" value="{{ $m->nama }}" required maxlength="100"></div>
                                                    <div><label>Harga (Rp)</label><input type="number" name="harga" value="{{ $m->harga }}" required min="500" step="100"></div>
                                                    <div><label>Harga normal (Rp)</label><input type="number" name="harga_coret" value="{{ $m->harga_coret }}" min="0" step="100" placeholder="kalau ada promo"></div>
                                                    <div class="penuh"><button type="submit" class="tombol kecil">Simpan</button></div>
                                                </form>
                                                <form method="POST" action="{{ route('admin.restoran.menu.hapus', [$r, $m]) }}" onsubmit="return confirm('Hapus menu {{ addslashes($m->nama) }}?')" class="mt">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="tombol merah kecil">Hapus menu</button>
                                                </form>
                                            </div>
                                        </details>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Tambah menu --}}
            <div class="kartu" id="tambah-menu">
                <div class="judul-kartu"><h2>➕ Tambah {{ $r->sebutan('item') }}</h2></div>
                <form method="POST" action="{{ route('admin.restoran.menu.tambah', $r) }}" class="form-admin">
                    @csrf
                    <div class="penuh">
                        <label for="menu-nama">Nama {{ $r->sebutan('item') }}</label>
                        <input type="text" id="menu-nama" name="nama" value="{{ old('nama') }}" required maxlength="100" placeholder="mis. {{ $r->sebutan('contoh') }}" autofocus>
                        @error('nama') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label for="menu-harga">Harga jual (Rp)</label>
                        <input type="number" id="menu-harga" name="harga" value="{{ old('harga') }}" required min="500" step="100" placeholder="mis. 18000">
                        @error('harga') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label for="menu-coret">Harga normal <span class="pudar">(opsional)</span></label>
                        <input type="number" id="menu-coret" name="harga_coret" value="{{ old('harga_coret') }}" min="0" step="100" placeholder="isi kalau sedang promo">
                        @error('harga_coret') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="penuh"><small>Kalau sedang promo, isi <b>harga normal</b>. Di aplikasi konsumen tampil harga coret & label diskon, seperti di GrabFood.</small></div>
                    <div class="penuh"><button type="submit" class="tombol">Tambah {{ $r->sebutan('item') }}</button></div>
                </form>
            </div>
        </div>

        <div>
            <div class="kartu">
                <div class="judul-kartu">
                    <h2>{{ $r->nama }}</h2>
                    @if (! $r->aktif) <span class="status-akun abu">Tutup</span>
                    @elseif (! $r->buka) <span class="status-akun abu">Ditutup pemilik</span>
                    @elseif ($r->menu->where('tersedia', true)->isEmpty()) <span class="status-akun menunggu">Belum tampil</span>
                    @else <span class="status-akun aktif">Tampil di aplikasi</span> @endif
                </div>
                <dl class="daftar-info">
                    <dt>Pemilik</dt><dd>{{ $r->pemilik ? $r->pemilik->name.' · '.$r->pemilik->no_hp.' · '.$r->pemilik->email : 'Dikelola admin' }}</dd>
                    <dt>Alamat</dt><dd>{{ $r->alamat ?: '–' }}</dd>
                    <dt>Kategori</dt><dd>{{ $r->kategori }}</dd>
                    <dt>Jam buka</dt><dd>{{ $r->jam_buka ?: '–' }}</dd>
                    <dt>Sumber harga</dt><dd>{{ $r->sumber ?: 'Diinput admin' }}</dd>
                    <dt>Titik</dt><dd>{{ number_format($r->lat, 5) }}, {{ number_format($r->lng, 5) }}</dd>
                    <dt>Pesanan</dt><dd>{{ $pesanan }} pesanan · penjualan {{ $rp($penjualan) }}</dd>
                </dl>
                <div class="aksi-baris mt">
                    <a href="{{ route('admin.restoran.edit', $r) }}" class="tombol garis kecil">✏️ Ubah data & lokasi</a>
                    <form method="POST" action="{{ route('admin.restoran.status', $r) }}">
                        @csrf
                        <button type="submit" class="tombol {{ $r->aktif ? 'abu' : '' }} kecil">{{ $r->aktif ? '⏸️ Tutup sementara' : '▶️ Buka kembali' }}</button>
                    </form>
                </div>
            </div>
            <div class="kartu">
                <div id="peta-resto" class="peta-admin" style="height:240px"></div>
            </div>
        </div>
    </div>
@endsection

@include('admin._leaflet')
@push('script')
    <script>
        (function () {
            const el = document.getElementById('peta-resto');
            if (!el || !window.L) return;
            const titik = [{{ $r->lat }}, {{ $r->lng }}];
            const peta = window.petaAdmin(el, titik, 16);
            L.marker(titik, { icon: window.pinAdmin('🍽️', '#f08c00') }).addTo(peta);
        })();
    </script>
@endpush
