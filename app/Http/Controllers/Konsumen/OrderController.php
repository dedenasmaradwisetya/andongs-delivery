<?php

namespace App\Http\Controllers\Konsumen;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Order;
use App\Support\DriverSekitar;
use App\Support\Dompet;
use App\Support\Penugasan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Konsumen melacak, membatalkan, dan menilai pesanannya.
 */
class OrderController extends Controller
{
    /** Halaman lacak pesanan. */
    public function show(Request $request, Order $order)
    {
        $this->pastikanMilik($request, $order);

        $order->load('driver.driver');

        return view('konsumen.order', [
            'order' => $order,
            'peta' => [
                'mode' => 'lacak',
                'order' => [
                    'layanan' => $order->layanan,
                    'status' => $order->status,
                    'label_jemput' => $order->labelJemput(),
                    'jemput' => ['lat' => $order->jemput_lat, 'lng' => $order->jemput_lng, 'nama' => $order->alamat_jemput],
                    'tujuan' => ['lat' => $order->tujuan_lat, 'lng' => $order->tujuan_lng, 'nama' => $order->alamat_tujuan],
                ],
                'ikonMotor' => $order->driver ? Driver::svgMotor($order->driver->driver?->jenis_motor) : null,
                'pangkalan' => config('lokasi.pangkalan'),
                // Waktu status terakhir berubah (untuk perkiraan posisi driver di peta)
                'mulai' => ($order->status === 'menuju_jemput' ? ($order->berangkat_at ?? $order->updated_at) : $order->updated_at)?->getTimestampMs(),
            ],
        ]);
    }

    /**
     * Status terbaru (dipanggil JavaScript tiap 4 detik).
     * Kalau status berubah, halaman dimuat ulang.
     */
    public function status(Request $request, Order $order)
    {
        $this->pastikanMilik($request, $order);

        $hasil = [
            'status' => $order->status,
            'driver' => $order->driver_id,
            'chatBaru' => $order->jumlahChatBelumDibacaKonsumen(),
        ];

        // Masih mencari: berapa driver On Bid dalam radius jemput (maks. 5 km)?
        if ($order->status === 'mencari' && ! $order->menungguBayar() && $order->punyaKoordinat()) {
            $sekitar = DriverSekitar::cari((float) $order->jemput_lat, (float) $order->jemput_lng);
            $hasil['sekitar'] = ['jumlah' => $sekitar['jumlah'], 'menit' => $sekitar['terdekat_menit']];
        }

        // Driver di jalan: posisi asli driver + jarak ke titik temu konsumen (untuk notifikasi "driver sudah dekat")
        $titikTemu = $this->titikTemu($order);
        $profil = $order->driver?->driver;
        if ($titikTemu && $profil?->punyaPosisiGps()) {
            $hasil['posisiDriver'] = ['lat' => round((float) $profil->lat, 5), 'lng' => round((float) $profil->lng, 5)];
            $hasil['jarakTemu'] = (int) round(Penugasan::jarakKm((float) $profil->lat, (float) $profil->lng, $titikTemu[0], $titikTemu[1]) * 1000);
        }

        return response()->json($hasil);
    }

    /**
     * Titik tempat konsumen menunggu driver:
     * Ride & Send = titik jemput (saat driver menuju jemput), Food = alamat antar (saat makanan diantar).
     *
     * @return array{0: float, 1: float}|null
     */
    private function titikTemu(Order $order): ?array
    {
        if (! $order->punyaKoordinat()) {
            return null;
        }
        if ($order->layanan === 'food') {
            return $order->status === 'dalam_perjalanan' ? [(float) $order->tujuan_lat, (float) $order->tujuan_lng] : null;
        }

        return $order->status === 'menuju_jemput' ? [(float) $order->jemput_lat, (float) $order->jemput_lng] : null;
    }

    /**
     * Bayar QRIS (MODE SIMULASI): menandai pesanan sudah dibayar,
     * lalu pesanan mulai dicarikan driver. Belum ada uang sungguhan yang berpindah.
     */
    public function bayarQris(Request $request, Order $order)
    {
        $this->pastikanMilik($request, $order);

        $berhasil = Order::whereKey($order->id)
            ->where('metode_bayar', 'qris')->whereNull('dibayar_at')->where('status', 'mencari')
            ->update(['dibayar_at' => now()]);

        if (! $berhasil) {
            return back()->with('gagal', 'Pesanan ini sudah dibayar atau tidak lagi menunggu pembayaran.');
        }

        return back()->with('sukses', 'Pembayaran QRIS '.Order::rupiah($order->totalBayar()).' berhasil (simulasi). Sekarang kami carikan driver terdekat.');
    }

    /** Konsumen membatalkan pesanan (hanya sebelum driver berangkat). */
    public function batal(Request $request, Order $order)
    {
        $this->pastikanMilik($request, $order);

        // Update hanya berhasil kalau status masih boleh dibatalkan,
        // supaya tidak bentrok dengan driver yang menekan "Berangkat" di saat yang sama.
        $berhasil = Order::whereKey($order->id)
            ->whereIn('status', ['mencari', 'diterima'])
            ->update(['status' => 'dibatalkan', 'dibatalkan_at' => now()]);

        if (! $berhasil) {
            return back()->with('gagal', 'Pesanan tidak bisa dibatalkan karena driver sudah berangkat.');
        }

        $pesan = 'Pesanan '.$order->kode.' dibatalkan.';
        if ($order->metode_bayar === 'qris' && $order->dibayar_at) {
            $pesan .= ' Pembayaran QRIS '.Order::rupiah($order->totalBayar()).' dikembalikan (simulasi).';
        }

        return redirect()->route('konsumen.dashboard')->with('sukses', $pesan);
    }

    /** Beri bintang & ulasan untuk driver setelah pesanan selesai. */
    public function nilai(Request $request, Order $order)
    {
        $this->pastikanMilik($request, $order);

        if (! $order->bisaDinilai()) {
            return back()->with('gagal', 'Pesanan ini sudah dinilai atau belum selesai.');
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'ulasan' => ['nullable', 'string', 'max:300'],
        ], [
            'rating.required' => 'Pilih jumlah bintang dulu.',
        ]);

        $order->update($data);

        return back()->with('sukses', 'Terima kasih atas penilaianmu!');
    }

    /** Beri tip untuk driver setelah pesanan selesai (sekali saja, 100% untuk driver). */
    public function tip(Request $request, Order $order)
    {
        $this->pastikanMilik($request, $order);

        if (! $order->bisaDiberiTip()) {
            return back()->with('gagal', 'Tip untuk pesanan ini sudah diberikan atau pesanan belum selesai.');
        }

        $batas = config('hayu.tip', []);
        $min = (int) ($batas['min'] ?? 1000);
        $maks = (int) ($batas['maks'] ?? 100000);

        // Pilihan cepat (radio) atau nominal lain yang diketik
        $nominal = $request->filled('tip_lain') ? $request->input('tip_lain') : $request->input('tip');
        $request->merge(['nominal' => $nominal]);
        $data = $request->validate([
            'nominal' => ['required', 'integer', 'min:'.$min, 'max:'.$maks],
        ], [
            'nominal.required' => 'Pilih atau isi nominal tip dulu.',
            'nominal.integer' => 'Nominal tip harus berupa angka.',
            'nominal.min' => 'Tip minimal '.Order::rupiah($min).'.',
            'nominal.max' => 'Tip maksimal '.Order::rupiah($maks).'.',
        ]);
        $nominal = (int) $data['nominal'];

        // Tip dicatat sekali: update bersyarat supaya klik dobel tidak menambah dua kali
        $berhasil = DB::transaction(function () use ($order, $nominal) {
            $diubah = Order::whereKey($order->id)->where('tip', 0)->where('status', 'selesai')
                ->update(['tip' => $nominal, 'tip_at' => now()]);
            if (! $diubah) {
                return false;
            }
            Dompet::tip($order, $nominal);

            return true;
        });

        if (! $berhasil) {
            return back()->with('gagal', 'Tip untuk pesanan ini sudah diberikan.');
        }

        return redirect()->route('konsumen.order.show', $order)->withFragment('tip')
            ->with('sukses', 'Terima kasih! Tip '.Order::rupiah($nominal).' sudah dikirim ke '.$order->driver->name.' (simulasi ShopeePay).');
    }

    /** Ubah bintang & ulasan yang sudah dikirim. */
    public function ubahNilai(Request $request, Order $order)
    {
        $this->pastikanMilik($request, $order);
        abort_unless($order->status === 'selesai' && $order->rating, 404);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'ulasan' => ['nullable', 'string', 'max:300'],
        ], [
            'rating.required' => 'Pilih jumlah bintang dulu.',
        ]);

        $order->update($data);

        return redirect()->route('konsumen.order.show', $order)->withFragment('nilai')
            ->with('sukses', 'Penilaian berhasil diubah.');
    }

    /** Hapus bintang & ulasan (bisa memberi penilaian baru lagi). */
    public function hapusNilai(Request $request, Order $order)
    {
        $this->pastikanMilik($request, $order);
        abort_unless($order->status === 'selesai' && $order->rating, 404);

        $order->update(['rating' => null, 'ulasan' => null]);

        return redirect()->route('konsumen.order.show', $order)
            ->with('sukses', 'Penilaian dihapus. Kamu bisa memberi penilaian baru kapan saja.');
    }

        private function pastikanMilik(Request $request, Order $order): void
    {
        abort_unless($order->konsumen_id === $request->user()->id, 403);
    }
}
