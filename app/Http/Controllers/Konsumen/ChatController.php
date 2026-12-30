<?php

namespace App\Http\Controllers\Konsumen;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PesanChat;
use Illuminate\Http\Request;

/**
 * Chat konsumen <-> driver di dalam satu pesanan.
 * Memakai tabel & JavaScript yang sama dengan chat driver (public/js/chat.js).
 */
class ChatController extends Controller
{
    /** Pesan cepat yang bisa diketuk konsumen. */
    public const PESAN_CEPAT = [
        'ride' => ['Halo Kang, saya tunggu ya', 'Saya sudah di titik jemput', 'Posisi Akang sudah di mana?', 'Saya pakai baju hitam', 'Mohon hati-hati di jalan 🙏'],
        'food' => ['Halo Kang, terima kasih sudah ambil pesanan', 'Kalau menunya habis, ganti yang mirip aja', 'Tolong minta sambal lebih ya', 'Antar sampai depan pintu ya', 'Saya sudah di depan rumah'],
        'send' => ['Halo Kang, barangnya sudah siap', 'Barangnya mudah pecah, hati-hati ya', 'Penerimanya sudah saya kabari', 'Posisi Akang sudah di mana?', 'Terima kasih Kang 🙏'],
    ];

    public function index(Request $request, Order $order)
    {
        $this->pastikanBoleh($request, $order);

        $order->load('driver.driver');
        $this->tandaiDibaca($order, $request->user()->id);

        return view('konsumen.chat', [
            'order' => $order,
            'pesan' => $order->pesanChat()->where('created_at', '<=', now())->oldest('id')->get(),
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
            ->where('created_at', '<=', now())
            ->oldest('id')
            ->get();

        $this->tandaiDibaca($order, $userId);

        return response()->json([
            'pesan' => $baru->map->untukJson($userId)->values(),
            'dibaca' => $order->pesanChat()->where('pengirim_id', $userId)->where('dibaca_at', '<=', now())->pluck('id'),
            'sedangMengetik' => false,
        ]);
    }

    public function kirim(Request $request, Order $order)
    {
        $this->pastikanBoleh($request, $order);
        abort_unless($order->bisaChat(), 422, 'Chat sudah ditutup.');

        $data = $request->validate([
            'isi' => ['required', 'string', 'max:500'],
        ]);

        $pesan = $order->pesanChat()->create([
            'pengirim_id' => $request->user()->id,
            'isi' => PesanChat::samarkanNomor(trim($data['isi'])),
        ]);

        return response()->json(['pesan' => $pesan->untukJson($request->user()->id)]);
    }

    // ---------------------------------------------------------------

    /** Hanya pemilik pesanan, dan hanya kalau sudah ada driver. */
    private function pastikanBoleh(Request $request, Order $order): void
    {
        abort_unless($order->konsumen_id === $request->user()->id && $order->driver_id, 403);
    }

    private function tandaiDibaca(Order $order, int $userId): void
    {
        $order->pesanChat()
            ->where('pengirim_id', '!=', $userId)
            ->whereNull('dibaca_at')
            ->where('created_at', '<=', now())
            ->update(['dibaca_at' => now()]);
    }
}
