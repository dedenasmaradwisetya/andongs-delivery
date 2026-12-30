<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\RekeningDriver;
use App\Support\Dompet;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Dompet driver: saldo ShopeePay, rekening tujuan, tarik saldo, riwayat transaksi.
 * MODE DEMO: belum ada uang sungguhan yang berpindah.
 */
class DompetController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $transaksi = $user->transaksiSaldo();

        return view('driver.dompet', [
            'profil' => $user->driver,
            'daftarRekening' => $user->rekening,
            'riwayat' => (clone $transaksi)->with('rekening')->latest()->latest('id')->paginate(10),
            'masukBulanIni' => (int) (clone $transaksi)->where('jumlah', '>', 0)
                ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('jumlah'),
            'keluarBulanIni' => (int) abs((int) (clone $transaksi)->where('jumlah', '<', 0)
                ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('jumlah')),
            'punyaOrderAktif' => Order::where('driver_id', $user->id)->aktif()->exists(),
        ]);
    }

    /** Hubungkan / ganti nomor ShopeePay. */
    public function hubungkanShopeePay(Request $request)
    {
        $data = $request->validate([
            'shopeepay_hp' => ['required', 'string', 'regex:/^08[0-9]{8,12}$/'],
        ], [
            'shopeepay_hp.regex' => 'Nomor ShopeePay harus diawali 08 dan berisi 10-14 angka.',
        ]);

        $request->user()->driver->update(['shopeepay_hp' => $data['shopeepay_hp']]);

        return back()->with('sukses', 'ShopeePay '.$request->user()->driver->shopeePaySamar().' berhasil dihubungkan.');
    }

    /** Isi saldo dari ShopeePay (MODE DEMO). */
    public function isiDemo(Request $request)
    {
        abort_unless(config('hayu.mode_demo'), 404);

        $profil = $request->user()->driver;
        if (! $profil->shopeePayTerhubung()) {
            return back()->with('gagal', 'Hubungkan ShopeePay dulu.');
        }

        $data = $request->validate([
            'jumlah' => ['required', 'integer', Rule::in(config('dompet.nominal_isi'))],
        ]);

        Dompet::isi($request->user()->id, (int) $data['jumlah']);

        return back()->with('sukses', 'Saldo bertambah '.Order::rupiah($data['jumlah']).' (simulasi isi dari ShopeePay).');
    }

    public function simpanRekening(Request $request)
    {
        $user = $request->user();

        if ($user->rekening()->count() >= config('dompet.maks_rekening')) {
            return back()->with('gagal', 'Maksimal '.config('dompet.maks_rekening').' rekening. Hapus salah satu dulu.');
        }

        $semua = array_merge(config('dompet.penyedia.bank'), config('dompet.penyedia.ewallet'));
        $data = $request->validate([
            'penyedia' => ['required', Rule::in($semua)],
            'nomor' => ['required', 'string', 'max:30'],
            'atas_nama' => ['required', 'string', 'max:100'],
        ], [], [
            'penyedia' => 'bank / e-wallet',
            'nomor' => 'nomor rekening',
            'atas_nama' => 'nama pemilik',
        ]);

        $jenis = in_array($data['penyedia'], config('dompet.penyedia.ewallet')) ? 'ewallet' : 'bank';
        $nomor = preg_replace('/[\s\-.]/', '', $data['nomor']);

        // E-wallet pakai nomor HP, bank pakai nomor rekening (angka saja)
        $aturan = $jenis === 'ewallet' ? '/^08[0-9]{8,12}$/' : '/^[0-9]{6,20}$/';
        if (! preg_match($aturan, $nomor)) {
            return back()->withInput()->withErrors([
                'nomor' => $jenis === 'ewallet'
                    ? 'Nomor '.$data['penyedia'].' harus nomor HP (diawali 08, 10-14 angka).'
                    : 'Nomor rekening harus berupa 6-20 angka.',
            ]);
        }

        if ($user->rekening()->where('penyedia', $data['penyedia'])->where('nomor', $nomor)->exists()) {
            return back()->withInput()->withErrors(['nomor' => 'Rekening ini sudah terdaftar.']);
        }

        $rekening = $user->rekening()->create([
            'jenis' => $jenis,
            'penyedia' => $data['penyedia'],
            'nomor' => $nomor,
            'atas_nama' => strtoupper($data['atas_nama']),
            'utama' => ! $user->rekening()->exists(),
        ]);

        return redirect()->route('driver.dompet')->with('sukses', $rekening->label().' berhasil ditambahkan.');
    }

    public function jadikanUtama(Request $request, RekeningDriver $rekening)
    {
        abort_unless($rekening->user_id === $request->user()->id, 403);

        $request->user()->rekening()->update(['utama' => false]);
        $rekening->update(['utama' => true]);

        return back()->with('sukses', $rekening->label().' jadi rekening utama.');
    }

    public function hapusRekening(Request $request, RekeningDriver $rekening)
    {
        abort_unless($rekening->user_id === $request->user()->id, 403);

        $label = $rekening->label();
        $wasUtama = $rekening->utama;
        $rekening->delete();

        // Kalau yang dihapus rekening utama, jadikan rekening lain sebagai utama
        if ($wasUtama) {
            $request->user()->rekening()->first()?->update(['utama' => true]);
        }

        return back()->with('sukses', $label.' dihapus.');
    }

    /** Tarik saldo ke rekening yang didaftarkan. */
    public function tarik(Request $request)
    {
        $user = $request->user();
        $profil = $user->driver;

        if (Order::where('driver_id', $user->id)->aktif()->exists()) {
            return back()->with('gagal', 'Selesaikan order yang sedang berjalan dulu sebelum menarik saldo.');
        }

        $data = $request->validate([
            'rekening_id' => ['required', Rule::exists('rekening_driver', 'id')->where('user_id', $user->id)],
            'jumlah' => ['required', 'integer', 'min:'.config('dompet.tarik_minimal')],
            'password' => ['required', 'current_password'],
        ], [
            'rekening_id.required' => 'Pilih rekening tujuan.',
            'jumlah.min' => 'Minimal tarik saldo '.Order::rupiah(config('dompet.tarik_minimal')).'.',
            'password.current_password' => 'Password salah.',
        ], [
            'jumlah' => 'nominal',
        ]);

        $rekening = RekeningDriver::findOrFail($data['rekening_id']);
        $total = (int) $data['jumlah'] + $rekening->biayaTarik();

        if ($total > $profil->saldo) {
            return back()->withInput($request->except('password'))->withErrors([
                'jumlah' => 'Saldo tidak cukup. Nominal + biaya admin ('.Order::rupiah($total).') melebihi saldo '.Order::rupiah($profil->saldo).'.',
            ]);
        }

        try {
            Dompet::tarik($rekening, (int) $data['jumlah']);
        } catch (RuntimeException $e) {
            return back()->with('gagal', 'Saldo tidak cukup.');
        }

        return redirect()->route('driver.dompet')
            ->with('sukses', Order::rupiah($data['jumlah']).' berhasil ditarik ke '.$rekening->label().' (simulasi).');
    }
}
