<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Keluhan;
use App\Models\Order;
use App\Models\PembatalanOrder;
use Illuminate\Http\Request;

/**
 * Admin: semua pesanan (cari & saring), detail, dan membatalkan pesanan yang macet.
 */
class PesananController extends Controller
{
    public const STATUS = [
        'semua' => 'Semua status',
        'berjalan' => 'Sedang berjalan',
        'mencari' => 'Mencari driver',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    public const BERJALAN = ['mencari', 'diterima', 'menuju_jemput', 'dalam_perjalanan'];

    public function index(Request $request)
    {
        $status = array_key_exists($request->query('status'), self::STATUS) ? $request->query('status') : 'semua';
        $layanan = array_key_exists($request->query('layanan'), Order::LAYANAN) ? $request->query('layanan') : null;
        $tanggal = $request->date('tanggal');
        $q = trim((string) $request->query('q'));

        $query = Order::query()
            ->when($status === 'berjalan', fn ($w) => $w->whereIn('status', self::BERJALAN))
            ->when(in_array($status, ['mencari', 'selesai', 'dibatalkan'], true), fn ($w) => $w->where('status', $status))
            ->when($layanan, fn ($w) => $w->where('layanan', $layanan))
            ->when($tanggal, fn ($w) => $w->whereDate('created_at', $tanggal))
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w
                ->where('kode', 'like', "%{$q}%")
                ->orWhere('alamat_jemput', 'like', "%{$q}%")->orWhere('alamat_tujuan', 'like', "%{$q}%")
                ->orWhereHas('konsumen', fn ($k) => $k->where('name', 'like', "%{$q}%"))
                ->orWhereHas('driver', fn ($d) => $d->where('name', 'like', "%{$q}%"))));

        return view('admin.pesanan.index', [
            'orders' => (clone $query)->with(['konsumen', 'driver'])->latest()->paginate(20)->withQueryString(),
            'jumlahOngkos' => (clone $query)->where('status', 'selesai')->sum('ongkos'),
            'jumlahSelesai' => (clone $query)->where('status', 'selesai')->count(),
            'status' => $status, 'layanan' => $layanan, 'tanggal' => $tanggal?->toDateString(), 'q' => $q,
        ]);
    }

    public function show(Order $order)
    {
        $order->load(['konsumen', 'driver.driver']);

        return view('admin.pesanan.show', [
            'order' => $order,
            'pembatalan' => PembatalanOrder::with('driver')->where('order_id', $order->id)->latest()->get(),
            'keluhan' => Keluhan::with('pelapor')->where('order_id', $order->id)->latest()->get(),
            'jumlahChat' => $order->pesanChat()->count(),
            'bisaDibatalkan' => in_array($order->status, self::BERJALAN, true),
            'peta' => $order->punyaKoordinat() ? [
                'jemput' => [$order->jemput_lat, $order->jemput_lng],
                'tujuan' => [$order->tujuan_lat, $order->tujuan_lng],
            ] : null,
        ]);
    }

    /** Batalkan pesanan yang macet (mis. driver tidak bergerak / tidak bisa dihubungi). */
    public function batal(Request $request, Order $order)
    {
        $data = $request->validate(['catatan' => ['required', 'string', 'max:200']], [
            'catatan.required' => 'Tulis alasan admin membatalkan pesanan ini.',
        ]);

        $berhasil = Order::whereKey($order->id)->whereIn('status', self::BERJALAN)->update([
            'status' => 'dibatalkan',
            'dibatalkan_at' => now(),
            'dibatalkan_oleh' => 'admin',
            'catatan_admin' => $data['catatan'],
        ]);

        if (! $berhasil) {
            return back()->with('gagal', 'Pesanan ini sudah selesai / dibatalkan, tidak bisa dibatalkan lagi.');
        }

        return back()->with('sukses', 'Pesanan '.$order->kode.' dibatalkan admin. Driver bebas menerima order lain.');
    }
}
