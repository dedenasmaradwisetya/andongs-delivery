@extends('layouts.resto')

@section('judul', ucfirst($r->sebutan('item')))
@section('sub-atas', $r->menu->where('tersedia', true)->count().' dari '.$r->menu->count().' '.$r->sebutan('item').' tersedia')

@section('isi')
    @php($gagalDi = $errors->any() ? old('menu_id') : null)

    @if (\App\Models\Restoran::jenisDari($r->kategori) === 'apotek')
        <div class="pesan gagal">💊 Hanya obat bebas (lingkaran hijau), bebas terbatas (lingkaran biru), vitamin, dan alat kesehatan. Obat keras dan obat resep tidak boleh dijual di sini.</div>
    @endif

    <details class="kartu" @if ($r->menu->isEmpty() || $gagalDi === 'baru') open @endif>
        <summary style="cursor:pointer"><strong>➕ Tambah {{ $r->sebutan('item') }}</strong></summary>
        <form method="POST" action="{{ route('resto.menu.tambah') }}" class="mt">
            @csrf
            <input type="hidden" name="menu_id" value="baru">
            @include('resto._form-menu', ['m' => null, 'ulang' => $gagalDi === 'baru'])
            <button type="submit" class="tombol penuh">Tambah {{ $r->sebutan('item') }}</button>
        </form>
    </details>

    @forelse ($r->menu as $m)
        <div class="kartu">
            <div class="order-kepala">
                <strong style="{{ $m->tersedia ? '' : 'opacity:.55' }}">{{ $m->nama }}</strong>
                @unless ($m->tersedia) <span class="lencana abu">Habis</span> @endunless
            </div>
            <div style="margin:4px 0 10px">
                <b class="teks-hijau">{{ \App\Models\Order::rupiah($m->harga) }}</b>
                @if ($m->diskonPersen()) <s class="pudar">{{ \App\Models\Order::rupiah($m->harga_coret) }}</s> <span class="lencana-diskon">-{{ $m->diskonPersen() }}%</span> @endif
            </div>
            <form method="POST" action="{{ route('resto.menu.ubah', $m) }}">
                @csrf @method('PUT')
                <input type="hidden" name="ubah_tersedia" value="1">
                <button type="submit" class="tombol {{ $m->tersedia ? 'abu' : '' }} kecil">{{ $m->tersedia ? 'Tandai habis' : 'Tersedia lagi' }}</button>
            </form>
            <details class="mt" @if ($gagalDi === (string) $m->id) open @endif>
                <summary class="tautan-kecil" style="cursor:pointer">✏️ Ubah atau hapus</summary>
                <form method="POST" action="{{ route('resto.menu.ubah', $m) }}" class="mt">
                    @csrf @method('PUT')
                    <input type="hidden" name="menu_id" value="{{ $m->id }}">
                    @include('resto._form-menu', ['m' => $m, 'ulang' => $gagalDi === (string) $m->id])
                    <button type="submit" class="tombol penuh">Simpan</button>
                </form>
                <form method="POST" action="{{ route('resto.menu.hapus', $m) }}" class="mt" onsubmit="return confirm('Hapus dari daftar?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="tombol abu penuh">🗑️ Hapus</button>
                </form>
            </details>
        </div>
    @empty
        <div class="kartu kosong"><div class="ikon-besar">📋</div>Daftarnya masih kosong. Tambahkan {{ $r->sebutan('item') }} pertamamu supaya usahamu tampil di Beli Dong.</div>
    @endforelse
@endsection
