<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PesanChat;
use Illuminate\Http\Request;

/**
 * Chat driver <-> konsumen di dalam satu order.
 * Halaman memeriksa pesan baru tiap 3 detik (polling).
 */
class ChatController extends Controller
{
    /** Pesan cepat yang bisa diketuk driver. */
    public const PESAN_CEPAT = [
        'ride' => ['Halo, order sudah saya terima. Saya segera berangkat ya', 'Saya sudah di titik jemput', 'Saya OTW, sebentar lagi sampai', 'Mohon tunggu sebentar ya', 'Posisi Akang/Teteh di sebelah mana?'],
        'food' => ['Halo, pesanan sudah saya terima. Saya segera ke resto ya', 'Pesanan sedang disiapkan resto', 'Makanan sudah saya ambil, OTW', 'Saya sudah di depan rumah', 'Menu yang dipesan habis, mau diganti apa?'],
        'send' => ['Halo, order kirim barang sudah saya terima. Saya segera berangkat ya', 'Saya OTW ke lokasi ambil barang', 'Barang sudah saya ambil, OTW', 'Saya sudah di lokasi tujuan', 'Penerimanya ada di rumah?'],
    ];

    public function index(Request $request, Order $order)
    {
        $this->pastikanBoleh($request, $order);

        $order->load('konsumen');
        $this->tandaiDibaca($order, $request->user()->id);

        $pesan = $order->pesanChat()->where('created_at', '<=', now())->oldest('id')->get();

        return view('driver.chat', [
            'order' => $order,
            'pesan' => $pesan,
            'pesanCepat' => self::PESAN_CEPAT[$order->layanan],
            'bisaKirim' => $order->bisaChat(),
        ]);
    }

    /** Ambil pesan baru (dipanggil JavaScript tiap 3 detik). */
    public function ambil(Request $request, Order $order)
    {
        $this->pastikanBoleh($request, $order);
        $userId = $request->user()->id;

        $baru = $order->pesanChat()
            ->where('id', '>', (int) $request->query('setelah', 0))
            ->where('created_at', '<=', now()) // balasan demo baru muncul setelah "diketik"
            ->oldest('id')
            ->get();

        $this->tandaiDibaca($order, $userId);

        // Pesan saya yang sudah dibaca konsumen (untuk centang biru)
        $dibaca = $order->pesanChat()->where('pengirim_id', $userId)->where('dibaca_at', '<=', now())->pluck('id');

        return response()->json([
            'pesan' => $baru->map->untukJson($userId)->values(),
            'dibaca' => $dibaca,
            'sedangMengetik' => $order->pesanChat()->where('created_at', '>', now())->exists(),
        ]);
    }

    public function kirim(Request $request, Order $order)
    {
        $this->pastikanBoleh($request, $order);
        abort_unless($order->bisaChat(), 422, 'Chat sudah ditutup karena order selesai.');

        $data = $request->validate([
            'isi' => ['required', 'string', 'max:500'],
        ]);

        $pesan = $order->pesanChat()->create([
            'pengirim_id' => $request->user()->id,
            'isi' => PesanChat::samarkanNomor(trim($data['isi'])),
        ]);

        // Mengirim chat = sudah menghubungi pemesan (syarat sebelum berangkat)
        if ($order->status === 'diterima' && ! $order->sudahKonfirmasi()) {
            $order->update(['dikonfirmasi_at' => now()]);
        }

        // MODE DEMO: konsumen membalas otomatis beberapa detik kemudian.
        // Hanya untuk order contoh; order asli dari aplikasi konsumen dibalas oleh konsumennya sendiri.
        if (config('hayu.mode_demo') && ! $order->dari_aplikasi) {
            $this->balasanDemo($order, $pesan->isi);
        }

        return response()->json(['pesan' => $pesan->untukJson($request->user()->id)]);
    }

    // ---------------------------------------------------------------

    private function pastikanBoleh(Request $request, Order $order): void
    {
        abort_unless($order->driver_id === $request->user()->id, 403);
    }

    private function tandaiDibaca(Order $order, int $userId): void
    {
        $order->pesanChat()
            ->where('pengirim_id', '!=', $userId)
            ->whereNull('dibaca_at')
            ->where('created_at', '<=', now())
            ->update(['dibaca_at' => now()]);
    }

    /**
     * Balasan otomatis konsumen untuk order contoh (tombol Simulasi order).
     * Pesan dibuat dengan waktu beberapa detik ke depan, jadi baru muncul
     * setelah jeda, seolah-olah konsumen sedang mengetik.
     */
    private function balasanDemo(Order $order, string $isiDriver): void
    {
        // Pesan driver langsung "dibaca" konsumen setelah 2 detik
        $order->pesanChat()->where('pengirim_id', $order->driver_id)->whereNull('dibaca_at')
            ->update(['dibaca_at' => now()->addSeconds(2)]);

        $teks = mb_strtolower($isiDriver);
        $balasan = match (true) {
            str_contains($teks, 'habis') || str_contains($teks, 'ganti') => 'Waduh, diganti menu yang mirip aja Kang, nanti saya ganti uangnya 🙏',
            str_contains($teks, 'sebelah mana') || str_contains($teks, 'posisi') => 'Saya di depan, pakai baju hitam, dekat tiang listrik ya Kang',
            str_contains($teks, 'sudah di') || str_contains($teks, 'depan') => 'Oke Kang, saya keluar sekarang 🙏',
            str_contains($teks, 'penerima') => 'Ada Kang, langsung kasih ke yang di rumah aja ya',
            str_contains($teks, 'tunggu') => 'Siap, saya tunggu ya Kang',
            str_contains($teks, 'terima') || str_contains($teks, 'berangkat') => 'Oke Kang, ditunggu ya. Hati-hati di jalan 🙏',
            str_contains($teks, 'otw') || str_contains($teks, 'ambil') => 'Siap, hati-hati di jalan ya Kang 👍',
            default => collect(['Baik Kang, terima kasih 🙏', 'Oke siap, ditunggu ya', 'Iya Kang, siap'])->random(),
        };

        $pesan = new PesanChat([
            'order_id' => $order->id,
            'pengirim_id' => $order->konsumen_id,
            'isi' => $balasan,
        ]);
        $muncul = now()->addSeconds(mt_rand(3, 5));
        $pesan->created_at = $muncul;
        $pesan->updated_at = $muncul;
        $pesan->save();
    }
}
