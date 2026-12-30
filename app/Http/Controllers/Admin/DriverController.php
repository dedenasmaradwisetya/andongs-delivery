<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Order;
use App\Models\User;
use App\Support\Dompet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

/**
 * Admin: data mitra driver (lihat, tambah, ubah, nonaktifkan, reset password, koreksi saldo).
 * Akun bermasalah sebaiknya dinonaktifkan dulu (riwayat tetap utuh); hapus permanen hanya kalau memang perlu.
 */
class DriverController extends Controller
{
    /** Pilihan alasan hapus akun (juga dipakai tampilan admin). */
    public const ALASAN_HAPUS = [
        'Dokumen palsu atau tidak sesuai',
        'Banyak keluhan dari pelanggan',
        'Melanggar aturan (tarif, tip, atau order di luar aplikasi)',
        'Akun ganda / duplikat',
        'Tidak aktif lagi atau berhenti jadi driver',
        'Permintaan sendiri dari pemilik akun',
        'Lainnya',
    ];

    public const FILTER = [
        'semua' => 'Semua', 'online' => 'On Bid', 'offline' => 'Off Bid',
        'menunggu' => 'Menunggu verifikasi', 'ditolak' => 'Dokumen ditolak', 'nonaktif' => 'Nonaktif',
    ];

    public function index(Request $request)
    {
        $status = array_key_exists($request->query('status'), self::FILTER) ? $request->query('status') : 'semua';
        $q = trim((string) $request->query('q'));

        $drivers = User::where('role', 'driver')
            ->with('driver')
            ->withCount(['orderSebagaiDriver as order_selesai' => fn ($o) => $o->where('status', 'selesai')])
            ->withAvg(['orderSebagaiDriver as rata_rating' => fn ($o) => $o->whereNotNull('rating')], 'rating')
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w
                ->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('no_hp', 'like', "%{$q}%")
                ->orWhereHas('driver', fn ($d) => $d->where('plat_nomor', 'like', "%{$q}%")->orWhere('merk_motor', 'like', "%{$q}%"))))
            ->when($status === 'nonaktif', fn ($w) => $w->where('aktif', false))
            ->when(in_array($status, ['online', 'offline'], true), fn ($w) => $w->where('aktif', true)->whereHas('driver', fn ($d) => $d->where('status', $status)))
            ->when(in_array($status, ['menunggu', 'ditolak'], true), fn ($w) => $w->whereHas('driver', fn ($d) => $d->where('status_verifikasi', $status)))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.driver.index', ['drivers' => $drivers, 'status' => $status, 'q' => $q]);
    }

    public function show(User $user)
    {
        $this->pastikanDriver($user);
        $user->load(['driver', 'rekening']);

        $order = Order::where('driver_id', $user->id);

        return view('admin.driver.show', [
            'user' => $user,
            'profil' => $user->driver,
            'statistik' => [
                'selesai' => (clone $order)->where('status', 'selesai')->count(),
                'pendapatan' => (int) round((clone $order)->where('status', 'selesai')->sum('ongkos') * Order::BAGIAN_DRIVER),
                'rating' => $user->ratingDriver(),
                'jumlahRating' => (clone $order)->whereNotNull('rating')->count(),
                'batal' => \App\Models\PembatalanOrder::where('driver_id', $user->id)->count(),
                'keluhan' => \App\Models\Keluhan::whereHas('order', fn ($o) => $o->where('driver_id', $user->id))->count(),
            ],
            'orders' => (clone $order)->with('konsumen')->latest()->take(10)->get(),
            'transaksi' => $user->transaksiSaldo()->latest()->take(10)->get(),
            'sedangAntar' => (clone $order)->aktif()->exists(),
        ]);
    }

    public function create()
    {
        return view('admin.driver.form', ['user' => new User, 'profil' => new Driver]);
    }

    /** Admin menambah driver langsung (dokumen sudah diperiksa admin, jadi langsung terverifikasi). */
    public function store(Request $request)
    {
        $data = $request->validate($this->aturan() + [
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'], 'email' => $data['email'], 'no_hp' => $data['no_hp'],
                'role' => 'driver', 'password' => $data['password'],
            ]);
            $user->driver()->create([
                'plat_nomor' => strtoupper($data['plat_nomor']),
                'merk_motor' => $data['merk_motor'],
                'jenis_motor' => Driver::tebakJenis($data['merk_motor']),
                'shopeepay_hp' => $data['shopeepay_hp'] ?? null,
                'status' => 'offline',
                'status_verifikasi' => 'disetujui',
                'diverifikasi_at' => now(),
            ]);

            return $user;
        });

        return redirect()->route('admin.driver.show', $user)->with('sukses', 'Driver '.$user->name.' ditambahkan dan langsung terverifikasi.');
    }

    public function edit(User $user)
    {
        $this->pastikanDriver($user);

        return view('admin.driver.form', ['user' => $user, 'profil' => $user->driver]);
    }

    public function update(Request $request, User $user)
    {
        $this->pastikanDriver($user);
        $data = $request->validate($this->aturan($user));

        DB::transaction(function () use ($user, $data) {
            $user->update(['name' => $data['name'], 'email' => $data['email'], 'no_hp' => $data['no_hp']]);
            $user->driver->update([
                'plat_nomor' => strtoupper($data['plat_nomor']),
                'merk_motor' => $data['merk_motor'],
                'jenis_motor' => Driver::tebakJenis($data['merk_motor']),
                'shopeepay_hp' => $data['shopeepay_hp'] ?? null,
            ]);
        });

        return redirect()->route('admin.driver.show', $user)->with('sukses', 'Data driver '.$user->name.' disimpan.');
    }

    /** Nonaktifkan (suspend) atau aktifkan kembali akun driver. */
    public function ubahStatus(Request $request, User $user)
    {
        $this->pastikanDriver($user);
        $data = $request->validate([
            'aksi' => ['required', Rule::in(['nonaktifkan', 'aktifkan'])],
            'alasan' => ['nullable', 'required_if:aksi,nonaktifkan', 'string', 'max:200'],
        ], ['alasan.required_if' => 'Tulis alasan menonaktifkan akun ini.']);

        if ($data['aksi'] === 'nonaktifkan') {
            if (Order::where('driver_id', $user->id)->aktif()->exists()) {
                return back()->with('gagal', 'Driver ini sedang mengantar order. Tunggu ordernya selesai atau batalkan dulu di menu Pesanan.');
            }
            $user->update(['aktif' => false, 'alasan_nonaktif' => $data['alasan'], 'dinonaktifkan_at' => now()]);
            $user->driver?->update(['status' => 'offline']);

            return back()->with('sukses', 'Akun '.$user->name.' dinonaktifkan. Driver tidak bisa login & tidak menerima order.');
        }

        $user->update(['aktif' => true, 'alasan_nonaktif' => null, 'dinonaktifkan_at' => null]);

        return back()->with('sukses', 'Akun '.$user->name.' aktif kembali.');
    }

    public function resetPassword(Request $request, User $user)
    {
        $this->pastikanDriver($user);
        $data = $request->validate(['password' => ['required', 'confirmed', Password::min(8)]]);
        $user->update(['password' => $data['password']]);

        return back()->with('sukses', 'Password '.$user->name.' sudah diganti. Beri tahu driver password barunya.');
    }

    /** Koreksi saldo (mis. pengembalian dana atau salah potong), selalu tercatat di riwayat transaksi. */
    public function koreksiSaldo(Request $request, User $user)
    {
        $this->pastikanDriver($user);
        $data = $request->validate([
            'jumlah' => ['required', 'integer', 'not_in:0', 'between:-5000000,5000000'],
            'keterangan' => ['required', 'string', 'max:150'],
        ]);

        try {
            Dompet::mutasi($user->id, $data['jumlah'] > 0 ? 'isi' : 'potongan', (int) $data['jumlah'],
                'Koreksi admin: '.$data['keterangan']);
        } catch (RuntimeException $e) {
            return back()->with('gagal', 'Saldo driver tidak cukup untuk dikurangi sebesar itu.');
        }

        return back()->with('sukses', 'Saldo '.$user->name.' dikoreksi '.($data['jumlah'] > 0 ? '+' : '−').Order::rupiah(abs($data['jumlah'])).'.');
    }

    /**
     * Hapus akun driver PERMANEN (untuk akun bermasalah).
     * Dokumen (SIM/STNK/KTP), rekening, riwayat saldo, dan riwayat pembatalannya ikut terhapus.
     * Order yang pernah dikerjakan tetap ada (kolom driver menjadi kosong) supaya data konsumen utuh.
     * Ditolak kalau masih mengantar order. Saldo tidak perlu dikembalikan admin: saldo berada di akun
     * ShopeePay milik driver sendiri, jadi uangnya tetap menjadi hak driver.
     */
    public function hapus(Request $request, User $user)
    {
        $this->pastikanDriver($user);
        $data = $request->validate([
            'alasan' => ['required', Rule::in(self::ALASAN_HAPUS)],
            'alasan_lain' => ['nullable', 'required_if:alasan,Lainnya', 'string', 'max:200'],
            'konfirmasi' => ['required', 'in:HAPUS'],
        ], [
            'alasan.required' => 'Pilih alasan penghapusan akun.',
            'alasan.in' => 'Pilih alasan penghapusan akun dari daftar.',
            'alasan_lain.required_if' => 'Tulis alasan penghapusan akun.',
            'konfirmasi.in' => 'Ketik HAPUS (huruf besar) untuk memastikan.',
            'konfirmasi.required' => 'Ketik HAPUS (huruf besar) untuk memastikan.',
        ]);
        $alasan = $data['alasan'] === 'Lainnya' ? trim($data['alasan_lain']) : $data['alasan'];

        if (Order::where('driver_id', $user->id)->aktif()->exists()) {
            return back()->with('gagal', 'Driver ini sedang mengantar order. Tunggu selesai atau batalkan dulu di menu Pesanan.');
        }
        $nama = $user->name;
        $foto = $user->foto;
        $id = $user->id;
        Log::info('Admin menghapus akun driver', ['admin_id' => $request->user()->id, 'user_id' => $id, 'nama' => $nama, 'email' => $user->email, 'alasan' => $alasan]);
        DB::transaction(fn () => $user->delete());

        // Hapus berkas pribadi (dokumen & foto profil)
        Storage::disk('local')->deleteDirectory('foto/dokumen/'.$id);
        if ($foto) {
            Storage::disk('local')->delete($foto);
        }

        return redirect()->route('admin.driver.index')->with('sukses', 'Akun driver '.$nama.' dihapus permanen. Alasan: '.$alasan.'. Saldo ShopeePay-nya tetap milik driver.');
    }

    private function aturan(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user?->id)],
            'no_hp' => ['required', 'string', 'regex:/^08[0-9]{8,12}$/', Rule::unique('users', 'no_hp')->ignore($user?->id)],
            'plat_nomor' => ['required', 'string', 'max:15'],
            'merk_motor' => ['required', 'string', 'max:50'],
            'shopeepay_hp' => ['nullable', 'string', 'regex:/^08[0-9]{8,12}$/'],
        ];
    }

    private function pastikanDriver(User $user): void
    {
        abort_unless($user->role === 'driver' && $user->driver, 404);
    }
}
