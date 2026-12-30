@extends('layouts.driver')

@section('judul', 'Dompet')
@section('judul-atas', 'Dompet')

@php($rp = fn ($n) => \App\Models\Order::rupiah($n))

@section('isi')
    {{-- ================= SALDO SHOPEEPAY ================= --}}
    <div class="kartu-saldo">
        <div class="saldo-atas">
            <span class="logo-spay">S</span>
            <div>
                <div class="saldo-label">Saldo ShopeePay</div>
                <div class="saldo-hp">
                    @if ($profil->shopeePayTerhubung())
                        Terhubung · {{ $profil->shopeePaySamar() }}
                    @else
                        Belum terhubung
                    @endif
                </div>
            </div>
        </div>
        <div class="saldo-angka">{{ $rp($profil->saldo) }}</div>
        <div class="saldo-bulan">
            <span>Masuk bulan ini <b>{{ $rp($masukBulanIni) }}</b></span>
            <span>Keluar <b>{{ $rp($keluarBulanIni) }}</b></span>
        </div>

        @if ($profil->shopeePayTerhubung())
            <div class="dua-kolom mt">
                <a href="#tarik" class="tombol tombol-putih kecil" onclick="document.getElementById('tarik').open = true">🏦 Tarik Saldo</a>
                @if (config('hayu.mode_demo'))
                    <a href="#isi" class="tombol tombol-putih-garis kecil" onclick="document.getElementById('isi').open = true">➕ Isi Saldo</a>
                @endif
            </div>
        @endif
    </div>

    @if ($profil->shopeePayTerhubung() && $profil->saldo < config('hayu.saldo_minimal_order'))
        <div class="pesan gagal">⚠️ Saldo di bawah batas minimal <b>{{ $rp(config('hayu.saldo_minimal_order')) }}</b>. Kamu belum bisa mendapat order sampai saldo diisi.</div>
    @endif
    @if ($profil->shopeePayTerhubung() && $profil->saldoMenipis())
        <div class="pesan gagal">⚠️ Saldo menipis. Order <b>tunai</b> tidak bisa diterima kalau saldo kurang dari potongan 20% ongkosnya.</div>
    @endif

    {{-- ================= HUBUNGKAN SHOPEEPAY ================= --}}
    @if (! $profil->shopeePayTerhubung())
        <div class="kartu">
            <div class="kartu-judul">🟠 Hubungkan ShopeePay</div>
            <p class="pudar"><small>Saldo ShopeePay jadi modal kamu. Potongan biaya order tunai diambil langsung dari saldo ini.
                Kamu harus menghubungkan ShopeePay sebelum bisa On Bid.</small></p>
            <form method="POST" action="{{ route('driver.dompet.shopeepay') }}">
                @csrf @method('PUT')
                <div class="kolom">
                    <label for="shopeepay_hp">Nomor HP akun ShopeePay</label>
                    <input type="tel" id="shopeepay_hp" name="shopeepay_hp" inputmode="numeric"
                           value="{{ old('shopeepay_hp', auth()->user()->no_hp) }}" class="@error('shopeepay_hp') salah @enderror" required>
                    @error('shopeepay_hp') <div class="error">{{ $message }}</div> @enderror
                </div>
                <button type="submit" class="tombol penuh tombol-spay">Hubungkan ShopeePay</button>
            </form>
        </div>
    @endif

    {{-- ================= CARA KERJA ================= --}}
    <details class="kartu lipat">
        <summary>ℹ️ Cara kerja saldo</summary>
        <div class="cara-kerja">
            <div><span class="lencana">💵 Tunai</span> Pemesan bayar tunai ke kamu. <b>Potongan 20%</b> dari ongkos langsung <b>diambil dari saldo</b> saat order selesai.</div>
            <div><span class="lencana spay">🟠 ShopeePay</span> Pemesan bayar lewat aplikasi. <b>Pendapatanmu (80% ongkos)</b> masuk ke saldo. Untuk Beli Dong, uang talangan makanan ikut dikembalikan.</div>
            <div><span class="lencana">✅ Minimal</span> Saldo harus minimal <b>{{ $rp(config('hayu.saldo_minimal_order')) }}</b> supaya kamu bisa mendapat order.</div>
            <div><span class="lencana abu">🏦 Tarik</span> Saldo bisa ditarik ke rekening bank / e-wallet milikmu. Minimal {{ $rp(config('dompet.tarik_minimal')) }}.</div>
        </div>
    </details>

    {{-- ================= ISI SALDO (DEMO) ================= --}}
    @if (config('hayu.mode_demo') && $profil->shopeePayTerhubung())
        <details class="kartu lipat" id="isi">
            <summary>➕ Isi saldo dari ShopeePay <span class="kecil-abu">(simulasi)</span></summary>
            <p class="pudar"><small>Mode demo: saldo bertambah tanpa uang sungguhan.</small></p>
            <div class="pilih-nominal">
                @foreach (config('dompet.nominal_isi') as $nominal)
                    <form method="POST" action="{{ route('driver.dompet.isi') }}">
                        @csrf
                        <input type="hidden" name="jumlah" value="{{ $nominal }}">
                        <button type="submit" class="tombol garis kecil penuh">{{ $rp($nominal) }}</button>
                    </form>
                @endforeach
            </div>
        </details>
    @endif

    {{-- ================= TARIK SALDO ================= --}}
    @if ($profil->shopeePayTerhubung())
        <details class="kartu lipat" id="tarik" @if ($errors->hasAny(['rekening_id', 'jumlah', 'password'])) open @endif>
            <summary>🏦 Tarik saldo ke rekening</summary>

            @if ($daftarRekening->isEmpty())
                <p class="pudar"><small>Tambahkan rekening bank / e-wallet dulu di bagian <b>Rekening Tujuan</b> di bawah.</small></p>
            @elseif ($punyaOrderAktif)
                <p class="pudar"><small>Selesaikan order yang sedang berjalan dulu sebelum menarik saldo.</small></p>
            @else
                <form method="POST" action="{{ route('driver.dompet.tarik') }}" id="form-tarik">
                    @csrf
                    <div class="kolom">
                        <label>Ke rekening</label>
                        @foreach ($daftarRekening as $rek)
                            <label class="pilih-rekening">
                                <input type="radio" name="rekening_id" value="{{ $rek->id }}" data-biaya="{{ $rek->biayaTarik() }}"
                                       @checked((int) old('rekening_id', $daftarRekening->firstWhere('utama', true)?->id) === $rek->id)>
                                <span class="logo-rek {{ $rek->jenis }}">{{ mb_substr($rek->penyedia, 0, 2) }}</span>
                                <span class="isi-rek">
                                    <b>{{ $rek->label() }}</b>
                                    <small class="pudar">{{ $rek->atas_nama }} · biaya {{ $rek->biayaTarik() ? $rp($rek->biayaTarik()) : 'gratis' }}</small>
                                </span>
                            </label>
                        @endforeach
                        @error('rekening_id') <div class="error">{{ $message }}</div> @enderror
                    </div>

                    <div class="kolom">
                        <label for="jumlah">Nominal</label>
                        <input type="number" id="jumlah" name="jumlah" inputmode="numeric" min="{{ config('dompet.tarik_minimal') }}" step="1000"
                               value="{{ old('jumlah') }}" placeholder="Min. {{ $rp(config('dompet.tarik_minimal')) }}"
                               class="@error('jumlah') salah @enderror" required>
                        <div class="pilih-nominal kecil mt">
                            @foreach ([20000, 50000, 100000] as $n)
                                <button type="button" class="tombol abu kecil" data-nominal="{{ $n }}">{{ $rp($n) }}</button>
                            @endforeach
                            <button type="button" class="tombol abu kecil" data-nominal="semua">Semua</button>
                        </div>
                        @error('jumlah') <div class="error">{{ $message }}</div> @enderror
                    </div>

                    <div class="ringkas-tarik" id="ringkas-tarik" data-saldo="{{ $profil->saldo }}">
                        <div class="info-baris"><span class="pudar">Nominal</span><span class="nilai" id="tarik-nominal">-</span></div>
                        <div class="info-baris"><span class="pudar">Biaya admin</span><span class="nilai" id="tarik-biaya">-</span></div>
                        <div class="info-baris"><span class="pudar">Saldo berkurang</span><span class="nilai" id="tarik-total">-</span></div>
                        <div class="info-baris"><span class="pudar">Sisa saldo</span><span class="nilai" id="tarik-sisa">-</span></div>
                    </div>

                    <div class="kolom">
                        <label for="password-tarik">Password akun (untuk konfirmasi)</label>
                        <div class="kolom-sandi">
                            <input type="password" id="password-tarik" name="password" autocomplete="current-password"
                                   class="@error('password') salah @enderror" required>
                            @include('partials.tombol-mata')
                        </div>
                        @error('password') <div class="error">{{ $message }}</div> @enderror
                    </div>

                    <button type="submit" class="tombol penuh">Tarik Saldo</button>
                    <p class="pudar mt"><small>Mode demo: penarikan langsung dianggap berhasil, belum ada transfer sungguhan.</small></p>
                </form>
            @endif
        </details>
    @endif

    {{-- ================= REKENING TUJUAN ================= --}}
    <div class="kartu">
        <div class="kartu-judul">💳 Rekening Tujuan</div>

        @forelse ($daftarRekening as $rek)
            <div class="baris-rekening">
                <span class="logo-rek {{ $rek->jenis }}">{{ mb_substr($rek->penyedia, 0, 2) }}</span>
                <div class="isi-rek">
                    <span><b>{{ $rek->penyedia }}</b> @if ($rek->utama)<span class="lencana mini">Utama</span>@endif</span>
                    <small class="pudar">{{ $rek->nomorSamar() }} · {{ $rek->atas_nama }}</small>
                </div>
                <div class="aksi-rek">
                    @unless ($rek->utama)
                        <form method="POST" action="{{ route('driver.dompet.rekening.utama', $rek) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="tautan-kecil">Jadikan utama</button>
                        </form>
                    @endunless
                    <form method="POST" action="{{ route('driver.dompet.rekening.hapus', $rek) }}"
                          onsubmit="return confirm('Hapus {{ $rek->label() }}?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="tautan-kecil merah">Hapus</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="pudar"><small>Belum ada rekening. Tambahkan rekening bank atau e-wallet untuk menarik pendapatan.</small></p>
        @endforelse

        @if ($daftarRekening->count() < config('dompet.maks_rekening'))
            <details class="tambah-rekening" @if ($errors->hasAny(['penyedia', 'nomor', 'atas_nama'])) open @endif>
                <summary class="tombol garis kecil">+ Tambah rekening</summary>
                <form method="POST" action="{{ route('driver.dompet.rekening') }}" class="mt">
                    @csrf
                    <div class="kolom">
                        <label for="penyedia">Bank / E-wallet</label>
                        <select id="penyedia" name="penyedia" class="@error('penyedia') salah @enderror" required>
                            <option value="">— Pilih —</option>
                            <optgroup label="Bank">
                                @foreach (config('dompet.penyedia.bank') as $p)
                                    <option value="{{ $p }}" @selected(old('penyedia') === $p)>{{ $p }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="E-wallet">
                                @foreach (config('dompet.penyedia.ewallet') as $p)
                                    <option value="{{ $p }}" data-ewallet="1" @selected(old('penyedia') === $p)>{{ $p }}</option>
                                @endforeach
                            </optgroup>
                        </select>
                        @error('penyedia') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="kolom">
                        <label for="nomor" id="label-nomor">Nomor rekening</label>
                        <input type="text" id="nomor" name="nomor" inputmode="numeric" value="{{ old('nomor') }}"
                               class="@error('nomor') salah @enderror" required>
                        @error('nomor') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <div class="kolom">
                        <label for="atas_nama">Nama pemilik rekening</label>
                        <input type="text" id="atas_nama" name="atas_nama" value="{{ old('atas_nama', auth()->user()->name) }}"
                               class="@error('atas_nama') salah @enderror" required>
                        @error('atas_nama') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <button type="submit" class="tombol penuh">Simpan Rekening</button>
                </form>
            </details>
        @endif

        @if ($profil->shopeePayTerhubung())
            <details class="tambah-rekening">
                <summary class="tautan-kecil">Ganti nomor ShopeePay</summary>
                <form method="POST" action="{{ route('driver.dompet.shopeepay') }}" class="mt">
                    @csrf @method('PUT')
                    <div class="kolom">
                        <label for="shopeepay_hp_ganti">Nomor HP akun ShopeePay</label>
                        <input type="tel" id="shopeepay_hp_ganti" name="shopeepay_hp" inputmode="numeric" value="{{ $profil->shopeepay_hp }}" required>
                        @error('shopeepay_hp') <div class="error">{{ $message }}</div> @enderror
                    </div>
                    <button type="submit" class="tombol garis kecil">Simpan</button>
                </form>
            </details>
        @endif
    </div>

    {{-- ================= RIWAYAT TRANSAKSI ================= --}}
    <div class="kartu-judul" style="margin: 18px 0 6px">🧾 Riwayat Transaksi</div>

    @php($tanggalSebelumnya = null)
    @forelse ($riwayat as $t)
        @if ($t->created_at->toDateString() !== $tanggalSebelumnya)
            @php($tanggalSebelumnya = $t->created_at->toDateString())
            @include('driver._label-tanggal', ['tanggal' => $t->created_at])
        @endif
        <div class="baris-transaksi">
            <span class="ikon-transaksi {{ $t->masuk() ? 'masuk' : 'keluar' }}">{{ $t->ikon() }}</span>
            <div class="isi-transaksi">
                <b>{{ $t->labelJenis() }}</b>
                <small class="pudar">
                    @if ($t->order_id)
                        <a href="{{ route('driver.order.show', $t->order_id) }}">{{ $t->keterangan }}</a>
                    @else
                        {{ $t->keterangan }}
                    @endif
                    @if ($t->biaya) · biaya {{ $rp($t->biaya) }} @endif
                </small>
                <small class="pudar">{{ $t->created_at->format('H:i') }} · saldo {{ $rp($t->saldo_akhir) }}</small>
            </div>
            <span class="jumlah-transaksi {{ $t->masuk() ? 'masuk' : 'keluar' }}">{{ $t->jumlahBertanda() }}</span>
        </div>
    @empty
        <div class="kartu kosong"><small class="pudar">Belum ada transaksi.</small></div>
    @endforelse

    @include('driver._halaman', ['data' => $riwayat])
@endsection

@push('script')
<script>
(function () {
    const rupiah = n => 'Rp' + Math.max(0, n).toLocaleString('id-ID');

    // ---- Ringkasan tarik saldo ----
    const form = document.getElementById('form-tarik');
    if (form) {
        const ringkas = document.getElementById('ringkas-tarik');
        const saldo = parseInt(ringkas.dataset.saldo, 10);
        const input = document.getElementById('jumlah');
        const biayaTerpilih = () => {
            const r = form.querySelector('input[name="rekening_id"]:checked');
            return r ? parseInt(r.dataset.biaya, 10) : 0;
        };
        const hitung = () => {
            const nominal = parseInt(input.value || '0', 10);
            const biaya = biayaTerpilih();
            const total = nominal + biaya;
            document.getElementById('tarik-nominal').textContent = rupiah(nominal);
            document.getElementById('tarik-biaya').textContent = biaya ? rupiah(biaya) : 'Gratis';
            document.getElementById('tarik-total').textContent = rupiah(total);
            const sisa = document.getElementById('tarik-sisa');
            sisa.textContent = total > saldo ? 'Saldo tidak cukup' : rupiah(saldo - total);
            sisa.classList.toggle('teks-merah', total > saldo);
        };
        form.querySelectorAll('[data-nominal]').forEach(b => b.addEventListener('click', () => {
            input.value = b.dataset.nominal === 'semua'
                ? Math.max(0, Math.floor((saldo - biayaTerpilih()) / 1000) * 1000)
                : b.dataset.nominal;
            hitung();
        }));
        input.addEventListener('input', hitung);
        form.addEventListener('change', hitung);
        hitung();
    }

    // ---- Tombol mata password ----
    document.querySelectorAll('.lihat-sandi').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            const input = tombol.parentElement.querySelector('input');
            const lihat = input.type === 'password';
            input.type = lihat ? 'text' : 'password';
            tombol.classList.toggle('terbuka', lihat);
        });
    });

    // ---- Label nomor: rekening (bank) atau nomor HP (e-wallet) ----
    const pilih = document.getElementById('penyedia');
    if (pilih) {
        const atur = () => {
            const ewallet = pilih.selectedOptions[0]?.dataset.ewallet === '1';
            document.getElementById('label-nomor').textContent = ewallet ? 'Nomor HP ' + pilih.value : 'Nomor rekening';
            document.getElementById('nomor').placeholder = ewallet ? '08xxxxxxxxxx' : 'Contoh: 1234567890';
        };
        pilih.addEventListener('change', atur);
        atur();
    }
})();
</script>
@endpush
