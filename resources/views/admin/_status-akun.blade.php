{{-- Kartu aksi akun: nonaktifkan / aktifkan, reset password & hapus permanen. Variabel: $user, $rute ('driver' | 'konsumen') --}}
<div class="kartu">
    <div class="judul-kartu"><h2>🔐 Akun</h2></div>
    @if ($user->isAktif())
        <p class="mb-0"><span class="status-akun aktif">Aktif</span> <small class="pudar">bisa login & memakai aplikasi</small></p>
        <details class="lipat-admin mt">
            <summary>Nonaktifkan akun (suspend)</summary>
            <form method="POST" action="{{ route('admin.'.$rute.'.status', $user) }}" class="form-admin mt">
                @csrf
                <input type="hidden" name="aksi" value="nonaktifkan">
                <div class="penuh">
                    <label for="alasan">Alasan</label>
                    <input type="text" id="alasan" name="alasan" maxlength="200" required
                           placeholder="{{ $rute === 'driver' ? 'mis. banyak keluhan pelanggan, dokumen palsu' : 'mis. order fiktif berulang' }}">
                    <small>Akun tidak bisa login, tapi data & riwayatnya tetap tersimpan. Bisa diaktifkan lagi kapan saja.</small>
                </div>
                <div class="penuh"><button type="submit" class="tombol merah kecil">Nonaktifkan akun</button></div>
            </form>
        </details>
    @else
        <p class="mb-0"><span class="status-akun nonaktif">Nonaktif</span>
            <small class="pudar">sejak {{ $user->dinonaktifkan_at?->translatedFormat('d M Y, H:i') }}</small></p>
        @if ($user->alasan_nonaktif) <p class="isi-keluhan">Alasan: {{ $user->alasan_nonaktif }}</p> @endif
        <form method="POST" action="{{ route('admin.'.$rute.'.status', $user) }}">
            @csrf
            <input type="hidden" name="aksi" value="aktifkan">
            <button type="submit" class="tombol kecil">Aktifkan kembali</button>
        </form>
    @endif

    <details class="lipat-admin mt">
        <summary>Reset password</summary>
        <form method="POST" action="{{ route('admin.'.$rute.'.password', $user) }}" class="form-admin mt">
            @csrf
            <div><label for="pw">Password baru</label><input type="password" id="pw" name="password" minlength="8" required autocomplete="new-password"></div>
            <div><label for="pw2">Ulangi password</label><input type="password" id="pw2" name="password_confirmation" minlength="8" required autocomplete="new-password"></div>
            <div class="penuh"><small>Password lama tidak bisa dilihat siapa pun (tersimpan terenkripsi). Beri tahu pemilik akun password barunya.</small></div>
            <div class="penuh"><button type="submit" class="tombol abu kecil">Simpan password baru</button></div>
        </form>
    </details>

    <details class="lipat-admin mt">
        <summary style="color:#c0392b">🗑️ Hapus akun permanen</summary>
        <form method="POST" action="{{ route('admin.'.$rute.'.hapus', $user) }}" class="form-admin mt"
              onsubmit="return confirm('Hapus akun {{ e($user->name) }} secara permanen? Tindakan ini tidak bisa dibatalkan.');">
            @csrf
            @method('DELETE')
            <div class="penuh">
                <small>
                    @if ($rute === 'driver')
                        Akun, dokumen (SIM/STNK/KTP), rekening, dan riwayat saldo driver ini dihapus. Pesanan lamanya tetap ada tanpa nama driver.
                        Tidak bisa dihapus selagi mengantar order. Saldo tidak ikut hilang dan tidak perlu dikembalikan: saldo berada di akun ShopeePay milik driver sendiri.
                    @else
                        Akun beserta seluruh pesanan, chat, dan keluhan milik konsumen ini ikut terhapus dan memengaruhi laporan.
                        Tidak bisa dihapus selagi ada pesanan berjalan.
                    @endif
                    Kalau hanya ingin memblokir, pakai “Nonaktifkan akun” supaya riwayat tetap aman.
                </small>
            </div>
            @php $daftarAlasan = $rute === 'driver' ? \App\Http\Controllers\Admin\DriverController::ALASAN_HAPUS : \App\Http\Controllers\Admin\KonsumenController::ALASAN_HAPUS; @endphp
            <div class="penuh">
                <label for="alasan-hapus">Alasan menghapus akun</label>
                <select id="alasan-hapus" name="alasan" required
                        onchange="document.getElementById('alasan-lain-wrap').style.display = this.value === 'Lainnya' ? '' : 'none'">
                    <option value="">— Pilih alasan —</option>
                    @foreach ($daftarAlasan as $pilihan)
                        <option value="{{ $pilihan }}" @selected(old('alasan') === $pilihan)>{{ $pilihan }}</option>
                    @endforeach
                </select>
                @error('alasan') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="penuh" id="alasan-lain-wrap" style="{{ old('alasan') === 'Lainnya' ? '' : 'display:none' }}">
                <label for="alasan-lain">Tulis alasannya</label>
                <input type="text" id="alasan-lain" name="alasan_lain" maxlength="200" value="{{ old('alasan_lain') }}" placeholder="Jelaskan singkat alasannya">
                @error('alasan_lain') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="penuh">
                <label for="konfirmasi">Ketik <b>HAPUS</b> untuk memastikan</label>
                <input type="text" id="konfirmasi" name="konfirmasi" autocomplete="off" required placeholder="HAPUS">
                @error('konfirmasi') <div class="error">{{ $message }}</div> @enderror
            </div>
            <div class="penuh"><button type="submit" class="tombol merah kecil">Hapus permanen</button></div>
        </form>
    </details>
</div>
