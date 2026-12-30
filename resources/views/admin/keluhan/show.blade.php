@extends('layouts.admin')

@section('judul', 'Keluhan #'.$k->id)

@section('isi')
    <p><a href="{{ route('admin.keluhan.index') }}" class="tautan-kecil">← Keluhan</a></p>

    <div class="dua-panel">
        <div class="kartu">
            <div class="judul-kartu">
                <h2>{{ $k->kategori }}</h2>
                <span class="status-akun {{ $k->status === 'baru' ? 'nonaktif' : ($k->status === 'diproses' ? 'menunggu' : 'aktif') }}">{{ $k->labelStatus() }}</span>
            </div>
            <dl class="daftar-info">
                <dt>Pelapor</dt>
                <dd>
                    {{ $k->pelapor?->role === 'driver' ? '🛵 Driver' : '🙋 Konsumen' }}:
                    @if ($k->pelapor)
                        <a href="{{ route('admin.'.($k->pelapor->role === 'driver' ? 'driver' : 'konsumen').'.show', $k->pelapor) }}">{{ $k->pelapor->name }}</a> · {{ $k->pelapor->no_hp }}
                    @endif
                </dd>
                <dt>Dikirim</dt><dd>{{ $k->created_at->translatedFormat('d M Y, H:i') }}</dd>
                @if ($k->order)
                    <dt>Pesanan</dt>
                    <dd><a href="{{ route('admin.pesanan.show', $k->order) }}">{{ $k->order->kode }}</a> · {{ $k->order->ikonLayanan() }} {{ $k->order->namaLayanan() }} · {{ $k->order->labelStatus() }}</dd>
                    <dt>Driver</dt><dd>{{ $k->order->driver?->name ?? '–' }}</dd>
                    <dt>Konsumen</dt><dd>{{ $k->order->konsumen?->name ?? '–' }}</dd>
                @endif
            </dl>
            <div class="isi-keluhan">{{ $k->isi }}</div>

            @if ($k->tanggapan)
                <small class="pudar">Tanggapan {{ $k->admin?->name }} · {{ $k->ditanggapi_at?->translatedFormat('d M Y, H:i') }}</small>
                <div class="tanggapan-admin">{{ $k->tanggapan }}</div>
            @endif
        </div>

        <div class="kartu">
            <div class="judul-kartu"><h2>✍️ Tindak lanjut</h2></div>
            <form method="POST" action="{{ route('admin.keluhan.update', $k) }}" class="form-admin">
                @csrf
                @method('PUT')
                <div class="penuh">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        @foreach (\App\Models\Keluhan::STATUS as $kode => $s)
                            <option value="{{ $kode }}" @selected(old('status', $k->status === 'baru' ? 'diproses' : $k->status) === $kode)>{{ $s['ikon'] }} {{ $s['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="penuh">
                    <label for="tanggapan">Tanggapan untuk pelapor</label>
                    <textarea id="tanggapan" name="tanggapan" rows="5" maxlength="1000" placeholder="mis. Hampura atas ketidaknyamanannya. Kami sudah menegur driver dan mengembalikan ongkos ke saldo...">{{ old('tanggapan', $k->tanggapan) }}</textarea>
                    <small>Tanggapan terlihat oleh pelapor di menu Bantuan.</small>
                </div>
                <div class="penuh"><button type="submit" class="tombol">Simpan</button></div>
            </form>
            @if ($k->order?->driver && $k->pelapor?->role === 'konsumen')
                <p class="kecil-pudar mt">Perlu tindakan ke driver? Buka <a href="{{ route('admin.driver.show', $k->order->driver) }}">data driver</a> untuk koreksi saldo atau menonaktifkan akun.</p>
            @endif
        </div>
    </div>
@endsection
