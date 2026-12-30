<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Order;
use App\Models\TransaksiSaldo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Admin: keuangan aplikasi per bulan (komisi, voucher, saldo driver, penarikan).
 * MODE DEMO: saldo ShopeePay masih tiruan, belum ada uang sungguhan.
 */
class KeuanganController extends Controller
{
    public function index(Request $request)
    {
        $bulan = $this->bulan($request->query('bulan'));
        $awal = $bulan->copy()->startOfMonth();
        $akhir = $bulan->copy()->endOfMonth();
        $jenis = array_key_exists($request->query('jenis'), TransaksiSaldo::JENIS) ? $request->query('jenis') : null;

        $selesai = Order::where('status', 'selesai')->whereBetween('selesai_at', [$awal, $akhir]);
        $ongkos = (clone $selesai)->sum('ongkos');
        $komisi = (int) round($ongkos * (1 - Order::BAGIAN_DRIVER));
        $voucher = (int) (clone $selesai)->sum('diskon_voucher');

        $transaksi = TransaksiSaldo::whereBetween('created_at', [$awal, $akhir]);

        return view('admin.keuangan', [
            'bulan' => $bulan,
            'pilihanBulan' => collect(range(0, 11))->map(fn ($i) => now()->startOfMonth()->subMonths($i)),
            'jenis' => $jenis,
            'ringkasan' => [
                'order' => (clone $selesai)->count(),
                'ongkos' => (int) $ongkos,
                'komisi' => $komisi,
                'voucher' => $voucher,
                'bersih' => $komisi - $voucher,
                'bagianDriver' => (int) $ongkos - $komisi,
                'makanan' => (int) (clone $selesai)->sum('harga_makanan'),
                'tunai' => (clone $selesai)->where('metode_bayar', 'tunai')->count(),
                'shopeepay' => (clone $selesai)->where('metode_bayar', 'shopeepay')->count(),
                'qris' => (clone $selesai)->where('metode_bayar', 'qris')->count(),
            ],
            'perJenis' => (clone $transaksi)->selectRaw('jenis, count(*) as jumlah, sum(jumlah) as total')->groupBy('jenis')->get()->keyBy('jenis'),
            'saldoDriver' => [
                'total' => (int) Driver::sum('saldo'),
                'menipis' => Driver::with('user')->whereNotNull('shopeepay_hp')->get()->filter->saldoMenipis()->values(),
            ],
            'daftar' => (clone $transaksi)->with('user')
                ->when($jenis, fn ($q) => $q->where('jenis', $jenis))
                ->latest()->paginate(20)->withQueryString(),
        ]);
    }

    private function bulan(?string $nilai): Carbon
    {
        try {
            return $nilai && preg_match('/^\d{4}-\d{2}$/', $nilai) ? Carbon::createFromFormat('Y-m-d', $nilai.'-01')->startOfMonth() : now()->startOfMonth();
        } catch (\Throwable) {
            return now()->startOfMonth();
        }
    }
}
