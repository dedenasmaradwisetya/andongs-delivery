<?php

namespace App\Http\Controllers;

use App\Models\Keluhan;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Bantuan & keluhan untuk konsumen dan driver: kirim laporan, lihat tanggapan admin.
 */
class KeluhanController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Laporan tentang pesanan tertentu (dibuka dari halaman pesanan)
        $order = $request->filled('order') ? $this->orderMilik($user, (int) $request->query('order')) : null;

        return view('bantuan', [
            'peran' => $user->role,
            'kategori' => Keluhan::KATEGORI[$user->role],
            'order' => $order,
            'pesananTerakhir' => $this->pesananSaya($user)->latest()->take(10)->get(),
            'keluhan' => $user->keluhan()->with('order')->latest()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'kategori' => ['required', Rule::in(Keluhan::KATEGORI[$user->role])],
            'order_id' => ['nullable', 'integer'],
            'isi' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'isi.min' => 'Ceritakan masalahnya sedikit lebih jelas (minimal 10 huruf).',
        ]);

        $order = filled($data['order_id'] ?? null) ? $this->orderMilik($user, (int) $data['order_id']) : null;

        // Cegah kiriman ganda (mis. tombol tertekan dua kali)
        $ganda = $user->keluhan()->where('isi', $data['isi'])->where('created_at', '>=', now()->subMinutes(5))->exists();
        if (! $ganda) {
            $user->keluhan()->create([
                'kategori' => $data['kategori'], 'order_id' => $order?->id, 'isi' => $data['isi'], 'status' => 'baru',
            ]);
        }

        return redirect()->route('bantuan')->with('sukses', 'Hatur nuhun, laporanmu sudah diterima admin. Tanggapannya muncul di halaman ini.');
    }

    private function pesananSaya($user)
    {
        return $user->role === 'driver'
            ? Order::where('driver_id', $user->id)
            : Order::where('konsumen_id', $user->id);
    }

    private function orderMilik($user, int $id): Order
    {
        return $this->pesananSaya($user)->findOrFail($id);
    }
}
