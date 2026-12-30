<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Order;
use App\Models\PembatalanOrder;
use App\Support\Dompet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Aksi driver terhadap order: lihat detail dan update status.
 * (Order masuk otomatis lewat App\Support\Penugasan, driver tidak memilih order.)
 */
class OrderController extends Controller
{
    public function show(Request $request, Order $order)
    {
        // Driver hanya boleh melihat order miliknya, atau order yang pernah ia batalkan (riwayat)
        abort_unless($this->bolehLihat($request, $order), 403);

        $order->load('konsumen');

        // Peta navigasi hanya untuk order yang sedang dikerjakan driver ini
        $peta = null;
        if ($order->driver_id === $request->user()->id
            && in_array($order->status, ['diterima', 'menuju_jemput', 'dalam_perjalanan'])
            && $order->punyaKoordinat()) {
            $peta = [
                'mode' => 'aktif',
                'pangkalan' => $request->user()->driver->posisi(),
                'ikonMotor' => Driver::svgMotor($request->user()->driver?->jenis_motor),
                'order' => $order->untukPeta(),
                'orderMasuk' => [],
                // Posisi motor dikirim ke server selama navigasi (konsumen melihat driver mendekat)
                'urlPosisi' => route('driver.posisi'),
            ];
        }

        return view('driver.order', compact('order', 'peta'));
    }

    /** Status terbaru order (untuk tahu kalau pemesan membatalkan). */
    public function status(Request $request, Order $order)
    {
        abort_unless($this->bolehLihat($request, $order), 403);

        return response()->json(['status' => $order->status, 'driver' => $order->driver_id]);
    }

    private function bolehLihat(Request $request, Order $order): bool
    {
        return $order->driver_id === $request->user()->id
            || $order->pembatalan()->where('driver_id', $request->user()->id)->exists();
    }

    /** Maju ke status berikutnya: diterima -> menuju_jemput -> dalam_perjalanan -> selesai. */
    public function lanjut(Request $request, Order $order)
    {
        abort_unless($order->driver_id === $request->user()->id, 403);

        $statusBaru = $order->statusBerikutnya();

        if (! $statusBaru || $order->status === 'mencari') {
            return back()->with('gagal', 'Status order ini tidak bisa diubah lagi.');
        }

        // Berangkat bisa langsung, tidak wajib Chat pemesan dulu

        // Order gabungan (2 order searah, pemesan sama): ambil berurutan, antar sekali jalan
        if ($statusBaru === 'menuju_jemput' && $order->menungguGiliranAmbil()) {
            return back()->with('gagal', 'Ambil dulu pesanan di tempat sebelumnya. Pesanan ini menyusul setelah itu.');
        }
        if ($statusBaru === 'selesai' && $order->masihAdaYangBelumDiambil()) {
            return back()->with('gagal', 'Masih ada pesanan lain yang belum diambil. Ambil semuanya dulu, baru antar sekali jalan.');
        }

        // Order lain yang ikut selesai bersamaan (tujuan sama), dihitung sebelum status order ini berubah
        $ikut = $statusBaru === 'selesai'
            ? $order->saudaraGabungan()->filter(fn ($o) => $o->status === 'dalam_perjalanan' && $order->tujuanSama($o))
            : collect();

        $order->status = $statusBaru;

        if ($statusBaru === 'menuju_jemput') {
            $order->berangkat_at = now();
        }

        if ($statusBaru === 'selesai') {
            $order->selesai_at = now();
        }

        // Simpan status + potong / tambah saldo dalam 1 transaksi database
        try {
            DB::transaction(function () use ($order, $statusBaru, $ikut) {
                $order->save();
                if ($statusBaru === 'selesai') {
                    Dompet::prosesOrderSelesai($order);

                    foreach ($ikut as $o) {
                        $o->update(['status' => 'selesai', 'selesai_at' => now()]);
                        Dompet::prosesOrderSelesai($o);
                    }

                    // Posisi driver sekarang = titik antar order ini, order berikutnya dicari dari sini
                    if ($order->tujuan_lat && $order->tujuan_lng) {
                        $order->driver->driver?->update([
                            'lat' => $order->tujuan_lat, 'lng' => $order->tujuan_lng, 'posisi_at' => now(),
                        ]);
                    }
                }
            });
        } catch (\RuntimeException $e) {
            return back()->with('gagal', 'Saldo ShopeePay tidak cukup untuk potongan '.Order::rupiah($order->potonganAplikasi())
                .'. Isi saldo dulu di menu Dompet, lalu tekan Selesai lagi.');
        }

        if ($statusBaru === 'dalam_perjalanan') {
            // Sudah diambil: kalau ada pesanan gabungan yang belum diambil, langsung lanjut ke sana
            $berikut = $order->saudaraGabungan()->firstWhere('status', 'diterima');
            if ($berikut) {
                $berikut->update(['status' => 'menuju_jemput', 'berangkat_at' => now()]);

                return redirect()->route('driver.order.show', $berikut)
                    ->with('sukses', $order->kode.' sudah diambil. Lanjut ambil pesanan berikutnya ('.$berikut->kode.') di '.$berikut->labelJemput().'.');
            }
            if ($order->saudaraGabungan()->isNotEmpty()) {
                return back()->with('sukses', 'Semua pesanan sudah diambil. Langsung berangkat ke tujuan, sekali jalan!');
            }
        }

        if ($statusBaru === 'selesai') {
            $pesan = $order->isTunai()
                ? 'Hatur nuhun, order réngsé (selesai)! Terima tunai '.Order::rupiah($order->totalBayar()).' dari pemesan. Potongan '
                    .Order::rupiah($order->potonganAplikasi()).' diambil dari saldo ShopeePay.'
                : 'Hatur nuhun, order réngsé (selesai)! '.Order::rupiah($order->masukKeSaldo()).' masuk ke saldo ShopeePay kamu.';

            if ($ikut->isNotEmpty()) {
                $pesan .= ' (+'.$ikut->count().' pesanan gabungan ke tujuan yang sama ikut selesai.)';
            }

            return redirect()->route('driver.dashboard')->with('sukses', $pesan)->with('jedaGps', true);
        }

        return back()->with('sukses', 'Status diperbarui: '.$order->labelStatus().'. Sing salamet di jalan! (Hati-hati di jalan)');
    }

    /** Driver membatalkan order (hanya sebelum jemput / ambil barang). */
    public function batal(Request $request, Order $order)
    {
        $user = $request->user();
        abort_unless($order->driver_id === $user->id, 403);

        if (! $order->bisaDibatalkanDriver()) {
            return back()->with('gagal', 'Order yang sudah dijemput / diambil tidak bisa dibatalkan.');
        }

        $data = $request->validate([
            'alasan' => ['required', Rule::in($order->pilihanAlasanBatal())],
            'catatan' => ['nullable', 'string', 'max:200', 'required_if:alasan,'.Order::ALASAN_LAINNYA],
        ], [
            'alasan.required' => 'Pilih salah satu alasan pembatalan.',
            'catatan.required_if' => 'Tuliskan alasanmu kalau memilih "Lainnya".',
        ]);

        DB::transaction(function () use ($order, $user, $data) {
            // 1. Catat alasan pembatalan
            PembatalanOrder::create([
                'order_id' => $order->id,
                'driver_id' => $user->id,
                'alasan' => $data['alasan'],
                'catatan' => $data['catatan'] ?? null,
            ]);

            // 2. Kembalikan order supaya dicarikan driver lain
            $order->update([
                'driver_id' => null,
                'status' => 'mencari',
                'diterima_at' => null,
                'dikonfirmasi_at' => null,
                'berangkat_at' => null,
            ]);
        });

        return redirect()->route('driver.dashboard')
            ->with('sukses', 'Order '.$order->kode.' dibatalkan. Order dikembalikan untuk dicarikan driver lain.');
    }

    /**
     * MODE DEMO: unggah foto seolah-olah dikirim konsumen.
     * Nanti dipindah ke halaman konsumen saat halaman itu dibuat.
     */
    public function unggahFotoDemo(Request $request, Order $order)
    {
        abort_unless(config('hayu.mode_demo'), 404);
        abort_unless($order->driver_id === $request->user()->id, 403);

        $data = $request->validate([
            'foto_konsumen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'foto_jemput' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'foto_tujuan' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'patokan_jemput' => ['nullable', 'string', 'max:150'],
            'patokan_tujuan' => ['nullable', 'string', 'max:150'],
        ]);

        if ($request->hasFile('foto_konsumen')) {
            $order->konsumen->update(['foto' => $request->file('foto_konsumen')->store('foto/profil', 'local')]);
        }

        foreach (['foto_jemput', 'foto_tujuan'] as $kolom) {
            if ($request->hasFile($kolom)) {
                $order->{$kolom} = $request->file($kolom)->store('foto/patokan', 'local');
            }
        }

        foreach (['patokan_jemput', 'patokan_tujuan'] as $kolom) {
            if (filled($data[$kolom] ?? null)) {
                $order->{$kolom} = $data[$kolom];
            }
        }

        $order->save();

        return back()->with('sukses', 'Foto & patokan berhasil diunggah (mode demo).');
    }
}
