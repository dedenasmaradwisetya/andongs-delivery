<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\TransaksiSaldo;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin: laporan periode (pesanan, layanan, driver terbaik, tempat ramai, jam sibuk)
 * dan unduh data ke CSV yang bisa dibuka di Excel.
 */
class LaporanController extends Controller
{
    public function index(Request $request)
    {
        [$dari, $sampai] = $this->periode($request);
        $order = Order::where('dari_aplikasi', true)->whereBetween('created_at', [$dari, $sampai]);
        $selesai = (clone $order)->where('status', 'selesai');

        $perHari = (clone $order)->get(['status', 'created_at', 'ongkos'])->groupBy(fn ($o) => $o->created_at->toDateString());
        $hari = collect();
        for ($t = $dari->copy(); $t->lte($sampai) && $hari->count() < 62; $t->addDay()) {
            $isi = $perHari->get($t->toDateString(), collect());
            $hari->push(['tanggal' => $t->copy(), 'jumlah' => $isi->count(), 'selesai' => $isi->where('status', 'selesai')->count()]);
        }

        return view('admin.laporan', [
            'dari' => $dari, 'sampai' => $sampai,
            'ringkasan' => [
                'pesanan' => (clone $order)->count(),
                'selesai' => (clone $selesai)->count(),
                'batal' => (clone $order)->where('status', 'dibatalkan')->count(),
                'ongkos' => (int) (clone $selesai)->sum('ongkos'),
                'komisi' => (int) round((clone $selesai)->sum('ongkos') * (1 - Order::BAGIAN_DRIVER)),
                'rating' => round((float) (clone $selesai)->whereNotNull('rating')->avg('rating'), 1),
                'konsumenBaru' => User::where('role', 'konsumen')->whereBetween('created_at', [$dari, $sampai])->count(),
                'driverBaru' => User::where('role', 'driver')->whereBetween('created_at', [$dari, $sampai])->count(),
                'konsumenAktif' => (clone $order)->distinct()->count('konsumen_id'),
            ],
            'perLayanan' => collect(Order::LAYANAN)->map(fn ($l, $kode) => $l + [
                'jumlah' => (clone $order)->where('layanan', $kode)->count(),
                'selesai' => (clone $selesai)->where('layanan', $kode)->count(),
                'ongkos' => (int) (clone $selesai)->where('layanan', $kode)->sum('ongkos'),
            ]),
            'hari' => $hari,
            'driverTerbaik' => User::where('role', 'driver')
                ->withCount(['orderSebagaiDriver as selesai' => fn ($q) => $q->where('status', 'selesai')->whereBetween('selesai_at', [$dari, $sampai])])
                ->withSum(['orderSebagaiDriver as ongkos' => fn ($q) => $q->where('status', 'selesai')->whereBetween('selesai_at', [$dari, $sampai])], 'ongkos')
                ->withAvg(['orderSebagaiDriver as rating' => fn ($q) => $q->whereNotNull('rating')->whereBetween('selesai_at', [$dari, $sampai])], 'rating')
                ->orderByDesc('selesai')->take(5)->get()->filter(fn ($u) => $u->selesai > 0),
            'tempatRamai' => (clone $order)->selectRaw('alamat_jemput, count(*) as jumlah')->groupBy('alamat_jemput')->orderByDesc('jumlah')->take(5)->get(),
            'jamSibuk' => (clone $order)->get(['created_at'])->groupBy(fn ($o) => (int) $o->created_at->format('G'))->map->count()->sortKeys(),
        ]);
    }

    /** Unduh CSV (pemisah titik koma, bisa langsung dibuka di Excel). */
    public function unduh(Request $request, string $jenis): StreamedResponse
    {
        [$dari, $sampai] = $this->periode($request);

        [$judul, $kepala, $baris] = match ($jenis) {
            'pesanan' => [
                'pesanan_'.$dari->format('Ymd').'-'.$sampai->format('Ymd'),
                ['Kode', 'Tanggal', 'Layanan', 'Status', 'Konsumen', 'Driver', 'Jemput', 'Tujuan', 'Jarak (km)', 'Ongkos', 'Harga makanan', 'Voucher', 'Diskon voucher', 'Total bayar', 'Bagian driver', 'Komisi aplikasi', 'Metode bayar', 'Rating'],
                Order::with(['konsumen', 'driver'])->where('dari_aplikasi', true)->whereBetween('created_at', [$dari, $sampai])->orderBy('created_at')->lazy()
                    ->map(fn (Order $o) => [
                        $o->kode, $o->created_at->format('Y-m-d H:i'), $o->namaLayanan(), $o->labelStatus(), $o->konsumen?->name, $o->driver?->name,
                        $o->alamat_jemput, $o->alamat_tujuan, str_replace('.', ',', (string) $o->jarak_km), $o->ongkos, $o->harga_makanan,
                        $o->kode_voucher, $o->diskon_voucher, $o->totalBayar(), $o->status === 'selesai' ? $o->pendapatanDriver() : 0,
                        $o->status === 'selesai' ? $o->potonganAplikasi() : 0, $o->namaBayar(), $o->rating,
                    ]),
            ],
            'driver' => [
                'driver_'.now()->format('Ymd'),
                ['Nama', 'Email', 'No HP', 'Merk motor', 'Plat', 'Status akun', 'Verifikasi', 'Saldo', 'Order selesai', 'Rating', 'Bergabung'],
                User::with('driver')->where('role', 'driver')
                    ->withCount(['orderSebagaiDriver as selesai' => fn ($q) => $q->where('status', 'selesai')])
                    ->withAvg(['orderSebagaiDriver as rating' => fn ($q) => $q->whereNotNull('rating')], 'rating')
                    ->orderBy('name')->lazy()
                    ->map(fn (User $u) => [
                        $u->name, $u->email, $u->no_hp, $u->driver?->merk_motor, $u->driver?->plat_nomor, $u->isAktif() ? 'Aktif' : 'Nonaktif',
                        $u->driver?->status_verifikasi, $u->driver?->saldo, $u->selesai, $u->rating ? round($u->rating, 1) : '', $u->created_at?->format('Y-m-d'),
                    ]),
            ],
            'konsumen' => [
                'konsumen_'.now()->format('Ymd'),
                ['Nama', 'Email', 'No HP', 'Status akun', 'Jumlah pesanan', 'Pesanan selesai', 'Bergabung'],
                User::where('role', 'konsumen')
                    ->withCount(['orderSebagaiKonsumen as jumlah', 'orderSebagaiKonsumen as selesai' => fn ($q) => $q->where('status', 'selesai')])
                    ->orderBy('name')->lazy()
                    ->map(fn (User $u) => [$u->name, $u->email, $u->no_hp, $u->isAktif() ? 'Aktif' : 'Nonaktif', $u->jumlah, $u->selesai, $u->created_at?->format('Y-m-d')]),
            ],
            'keuangan' => (function () use ($request) {
                $bulan = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('bulan')) ? Carbon::createFromFormat('Y-m-d', $request->query('bulan').'-01') : now();

                return [
                    'transaksi_saldo_'.$bulan->format('Y-m'),
                    ['Waktu', 'Driver', 'Jenis', 'Keterangan', 'Jumlah', 'Biaya', 'Saldo akhir', 'Status'],
                    TransaksiSaldo::with('user')->whereBetween('created_at', [$bulan->copy()->startOfMonth(), $bulan->copy()->endOfMonth()])
                        ->orderBy('created_at')->lazy()
                        ->map(fn (TransaksiSaldo $t) => [
                            $t->created_at->format('Y-m-d H:i'), $t->user?->name, $t->labelJenis(), $t->keterangan, $t->jumlah, $t->biaya, $t->saldo_akhir, $t->status,
                        ]),
                ];
            })(),
        };

        return response()->streamDownload(function () use ($kepala, $baris) {
            $keluar = fopen('php://output', 'w');
            fwrite($keluar, "\xEF\xBB\xBF"); // BOM: supaya huruf & simbol terbaca benar di Excel
            fputcsv($keluar, $kepala, ';');
            foreach ($baris as $b) {
                fputcsv($keluar, array_map(fn ($v) => $v ?? '', $b), ';');
            }
            fclose($keluar);
        }, 'andongs-delivery_'.$judul.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Periode laporan dari ?dari= & ?sampai= (bawaan: bulan ini). */
    private function periode(Request $request): array
    {
        $dari = $request->date('dari') ?? now()->startOfMonth();
        $sampai = $request->date('sampai') ?? now();
        if ($sampai->lt($dari)) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        return [Carbon::parse($dari)->startOfDay(), Carbon::parse($sampai)->endOfDay()];
    }
}
