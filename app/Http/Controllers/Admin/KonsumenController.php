<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Admin: data konsumen / pelanggan (lihat, tambah, ubah, nonaktifkan, reset password, hapus permanen).
 */
class KonsumenController extends Controller
{
    /** Pilihan alasan hapus akun (juga dipakai tampilan admin). */
    public const ALASAN_HAPUS = [
        'Akun ganda / duplikat',
        'Order fiktif atau main-main berulang',
        'Perilaku tidak sopan atau melecehkan driver',
        'Penipuan atau penyalahgunaan promo',
        'Permintaan sendiri dari pemilik akun',
        'Lainnya',
    ];

    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['semua', 'aktif', 'nonaktif', 'baru'], true) ? $request->query('status') : 'semua';
        $q = trim((string) $request->query('q'));

        $konsumen = User::where('role', 'konsumen')
            ->withCount([
                'orderSebagaiKonsumen as jumlah_order',
                'orderSebagaiKonsumen as order_selesai' => fn ($o) => $o->where('status', 'selesai'),
            ])
            ->withMax('orderSebagaiKonsumen as order_terakhir', 'created_at')
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w
                ->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('no_hp', 'like', "%{$q}%")))
            ->when($status === 'aktif', fn ($w) => $w->where('aktif', true))
            ->when($status === 'nonaktif', fn ($w) => $w->where('aktif', false))
            ->when($status === 'baru', fn ($w) => $w->where('created_at', '>=', now()->subDays(7)))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.konsumen.index', ['konsumen' => $konsumen, 'status' => $status, 'q' => $q]);
    }

    public function show(User $user)
    {
        $this->pastikanKonsumen($user);
        $order = Order::where('konsumen_id', $user->id);

        return view('admin.konsumen.show', [
            'user' => $user,
            'statistik' => [
                'total' => (clone $order)->count(),
                'selesai' => (clone $order)->where('status', 'selesai')->count(),
                'batal' => (clone $order)->where('status', 'dibatalkan')->count(),
                'belanja' => (int) (clone $order)->where('status', 'selesai')->get()->sum(fn ($o) => $o->totalBayar()),
            ],
            'orders' => (clone $order)->with('driver')->latest()->take(10)->get(),
            'keluhan' => $user->keluhan()->latest()->take(5)->get(),
        ]);
    }

    public function create()
    {
        return view('admin.konsumen.form', ['user' => new User]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->aturan() + ['password' => ['required', 'confirmed', Password::min(8)]]);
        $user = User::create($data + ['role' => 'konsumen']);

        return redirect()->route('admin.konsumen.show', $user)->with('sukses', 'Konsumen '.$user->name.' ditambahkan.');
    }

    public function edit(User $user)
    {
        $this->pastikanKonsumen($user);

        return view('admin.konsumen.form', ['user' => $user]);
    }

    public function update(Request $request, User $user)
    {
        $this->pastikanKonsumen($user);
        $user->update($request->validate($this->aturan($user)));

        return redirect()->route('admin.konsumen.show', $user)->with('sukses', 'Data '.$user->name.' disimpan.');
    }

    public function ubahStatus(Request $request, User $user)
    {
        $this->pastikanKonsumen($user);
        $data = $request->validate([
            'aksi' => ['required', Rule::in(['nonaktifkan', 'aktifkan'])],
            'alasan' => ['nullable', 'required_if:aksi,nonaktifkan', 'string', 'max:200'],
        ], ['alasan.required_if' => 'Tulis alasan menonaktifkan akun ini.']);

        if ($data['aksi'] === 'nonaktifkan') {
            // Pesanan yang masih mencari driver ikut dibatalkan
            Order::where('konsumen_id', $user->id)->where('status', 'mencari')->update([
                'status' => 'dibatalkan', 'dibatalkan_at' => now(), 'dibatalkan_oleh' => 'admin',
                'catatan_admin' => 'Akun pemesan dinonaktifkan',
            ]);
            $user->update(['aktif' => false, 'alasan_nonaktif' => $data['alasan'], 'dinonaktifkan_at' => now()]);

            return back()->with('sukses', 'Akun '.$user->name.' dinonaktifkan. Konsumen tidak bisa login & memesan.');
        }

        $user->update(['aktif' => true, 'alasan_nonaktif' => null, 'dinonaktifkan_at' => null]);

        return back()->with('sukses', 'Akun '.$user->name.' aktif kembali.');
    }

    public function resetPassword(Request $request, User $user)
    {
        $this->pastikanKonsumen($user);
        $data = $request->validate(['password' => ['required', 'confirmed', Password::min(8)]]);
        $user->update(['password' => $data['password']]);

        return back()->with('sukses', 'Password '.$user->name.' sudah diganti. Beri tahu konsumen password barunya.');
    }

    /**
     * Hapus akun konsumen PERMANEN (untuk akun bermasalah).
     * Pesanan, chat, dan keluhan milik konsumen ini ikut terhapus. Kalau hanya ingin
     * memblokir tapi riwayat tetap ada, pakai "Nonaktifkan akun".
     */
    public function hapus(Request $request, User $user)
    {
        $this->pastikanKonsumen($user);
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

        if (Order::where('konsumen_id', $user->id)->aktif()->exists()) {
            return back()->with('gagal', 'Konsumen ini masih punya pesanan yang berjalan. Batalkan dulu di menu Pesanan, lalu hapus.');
        }

        $nama = $user->name;
        $foto = $user->foto;
        Log::info('Admin menghapus akun konsumen', ['admin_id' => $request->user()->id, 'user_id' => $user->id, 'nama' => $nama, 'email' => $user->email, 'alasan' => $alasan]);
        $user->delete();
        if ($foto) {
            Storage::disk('local')->delete($foto);
        }

        return redirect()->route('admin.konsumen.index')->with('sukses', 'Akun konsumen '.$nama.' dihapus permanen. Alasan: '.$alasan.'.');
    }

    private function aturan(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user?->id)],
            'no_hp' => ['required', 'string', 'regex:/^08[0-9]{8,12}$/', Rule::unique('users', 'no_hp')->ignore($user?->id)],
        ];
    }

    private function pastikanKonsumen(User $user): void
    {
        abort_unless($user->role === 'konsumen', 404);
    }
}
