@extends('layouts.admin')

@section('judul', $user->name)
@section('judul-atas', '🛵 '.$user->name)

@php($rp = fn ($n) => \App\Models\Order::rupiah($n))

@section('isi')
    <p><a href="{{ route('admin.driver.index') }}" class="tautan-kecil">← Data Driver</a></p>

    <div class="dua-panel">
        <div>
            <div class="kartu">
                <div class="profil-admin">
                    @include('partials.avatar', ['user' => $user, 'ukuran' => 64])
                    <div style="flex:1">
                        <h2>{{ $user->name }}</h2>
                        <div class="aksi-baris mt" style="margin-top:6px">
                            @if (! $user->isAktif()) <span class="status-akun nonaktif">Nonaktif</span>
                            @elseif ($profil->isOnline()) <span class="status-akun online">● On Bid{{ $sedangAntar ? ' · sedang antar' : '' }}</span>
                            @else <span class="status-akun abu">Off Bid</span> @endif
                            <span class="status-akun {{ $profil->terverifikasi() ? 'aktif' : ($profil->ditolak() ? 'nonaktif' : 'menunggu') }}">Verifikasi: {{ $profil->status_verifikasi }}</span>
                        </div>
                    </div>
                    <a href="{{ route('admin.driver.edit', $user) }}" class="tombol garis kecil">✏️ Ubah data</a>
                </div>
                <dl class="daftar-info mt">
                    <dt>Email</dt><dd>{{ $user->email }}</dd>
                    <dt>No. HP</dt><dd>{{ $user->no_hp }}</dd>
                    <dt>Motor</dt><dd>{{ $profil->merk_motor }} ({{ $profil->jenis_motor }}) · {{ $profil->plat_nomor }}</dd>
                    <dt>ShopeePay</dt><dd>{{ $profil->shopeepay_hp ?: 'Belum terhubung' }}</dd>
                    <dt>Bergabung</dt><dd>{{ $user->created_at?->translatedFormat('d F Y') }}</dd>
                    <dt>Posisi terakhir</dt><dd>{{ $profil->punyaPosisiGps() ? number_format($profil->lat, 5).', '.number_format($profil->lng, 5).' ('.$profil->posisi_at->diffForHumans().')' : 'Tidak diketahui' }}</dd>
                </dl>
            </div>

            <div class="grid-angka">
                <div class="kotak-angka"><small>Order selesai</small><b>{{ $statistik['selesai'] }}</b></div>
                <div class="kotak-angka kuning"><small>Rating</small><b>{{ $statistik['rating'] ? '⭐ '.number_format($statistik['rating'], 1, ',', '') : '–' }}</b><span class="ket">{{ $statistik['jumlahRating'] }} ulasan</span></div>
                <div class="kotak-angka biru"><small>Total pendapatan</small><b>{{ $rp($statistik['pendapatan']) }}</b><span class="ket">80% ongkos</span></div>
                <div class="kotak-angka {{ $statistik['batal'] ? 'oranye' : '' }}"><small>Order dibatalkan driver</small><b>{{ $statistik['batal'] }}</b></div>
                <div class="kotak-angka {{ $statistik['keluhan'] ? 'merah' : '' }}"><small>Keluhan tentang driver</small><b>{{ $statistik['keluhan'] }}</b></div>
            </div>

            <div class="kartu">
                <div class="judul-kartu"><h2>🧾 10 order terakhir</h2><a href="{{ route('admin.pesanan.index', ['q' => $user->name]) }}" class="tautan-kecil">Semua →</a></div>
                <div class="bungkus-tabel">
                    <table class="tabel-admin">
                        <thead><tr><th>Kode</th><th>Layanan</th><th>Pemesan</th><th>Status</th><th class="angka">Ongkos</th><th>Waktu</th></tr></thead>
                        <tbody>
                            @forelse ($orders as $o)
                                <tr>
                                    <td><a href="{{ route('admin.pesanan.show', $o) }}" class="tautan-tabel">{{ $o->kode }}</a></td>
                                    <td>{{ $o->ikonLayanan() }} {{ $o->namaLayanan() }}</td>
                                    <td>{{ $o->konsumen?->name }}</td>
                                    <td>{{ $o->labelStatus() }}</td>
                                    <td class="angka">{{ $rp($o->ongkos) }}</td>
                                    <td class="ringkas kecil-pudar">{{ $o->created_at->translatedFormat('d M, H:i') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="pudar">Belum ada order.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div>
            @include('admin._status-akun', ['user' => $user, 'rute' => 'driver'])

            <div class="kartu">
                <div class="judul-kartu"><h2>🪪 Dokumen</h2><a href="{{ route('admin.verifikasi.index', ['tab' => $profil->status_verifikasi]) }}" class="tautan-kecil">Verifikasi →</a></div>
                <div class="dokumen-grid">
                    @foreach (\App\Models\Driver::DOKUMEN as $kolom => $label)
                        <div class="dokumen">
                            @if ($profil->urlDokumen($kolom))
                                <a href="{{ $profil->urlDokumen($kolom) }}" target="_blank" rel="noopener"><img src="{{ $profil->urlDokumen($kolom) }}" alt="{{ $label }}"></a>
                            @else
                                <div class="dokumen-kosong">Belum ada</div>
                            @endif
                            <small>{{ $label }}</small>
                        </div>
                    @endforeach
                </div>
                @if ($profil->catatan_verifikasi) <div class="pesan gagal mb-0">Alasan ditolak: {{ $profil->catatan_verifikasi }}</div> @endif
            </div>

            <div class="kartu">
                <div class="judul-kartu"><h2>💳 Saldo ShopeePay</h2><b>{{ $rp($profil->saldo) }}</b></div>
                @forelse ($user->rekening as $r)
                    <small class="pudar d-block">🏦 {{ $r->label() }} a.n. {{ $r->atas_nama }}{{ $r->utama ? ' · utama' : '' }}</small><br>
                @empty
                    <small class="pudar">Belum ada rekening penarikan.</small>
                @endforelse
                <table class="tabel-admin mt">
                    @foreach ($transaksi as $t)
                        <tr>
                            <td><small>{{ $t->ikon() }} {{ $t->keterangan }}</small><br><small class="kecil-pudar">{{ $t->created_at->translatedFormat('d M Y, H:i') }}</small></td>
                            <td class="angka" style="color: {{ $t->masuk() ? 'var(--hijau-tua)' : 'var(--merah)' }}">{{ $t->jumlahBertanda() }}</td>
                        </tr>
                    @endforeach
                </table>
                <details class="lipat-admin mt">
                    <summary>Koreksi saldo</summary>
                    <form method="POST" action="{{ route('admin.driver.saldo', $user) }}" class="form-admin mt">
                        @csrf
                        <div><label for="jumlah">Jumlah (Rp)</label><input type="number" id="jumlah" name="jumlah" step="500" required placeholder="mis. 5000 atau -2000"></div>
                        <div><label for="ket">Keterangan</label><input type="text" id="ket" name="keterangan" maxlength="150" required placeholder="mis. pengembalian potongan ganda"></div>
                        <div class="penuh"><small>Angka positif menambah saldo, negatif mengurangi. Selalu tercatat di riwayat transaksi driver.</small></div>
                        <div class="penuh"><button type="submit" class="tombol abu kecil">Simpan koreksi</button></div>
                    </form>
                </details>
            </div>
        </div>
    </div>
@endsection
