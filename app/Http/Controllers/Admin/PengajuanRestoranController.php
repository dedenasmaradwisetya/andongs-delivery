<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PengajuanRestoran;
use App\Models\Restoran;
use App\Notifications\RestoDitinjau;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Admin: pengajuan mitra usaha dari formulir publik.
 * Alur: Baru -> admin cek data, titik peta, dan WhatsApp -> Setujui (restoran dibuat atas nama pemilik,
 * pemilik lalu mengisi menunya sendiri) / Tolak (dengan alasan).
 */
class PengajuanRestoranController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'baru');
        if (! array_key_exists($status, PengajuanRestoran::LABEL_STATUS) && $status !== 'semua') {
            $status = 'baru';
        }

        return view('admin.pengajuan.index', [
            'status' => $status,
            'jumlah' => PengajuanRestoran::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            'pengajuan' => PengajuanRestoran::when($status !== 'semua', fn ($q) => $q->where('status', $status))
                ->latest()->get(),
        ]);
    }

    public function show(PengajuanRestoran $pengajuan)
    {
        return view('admin.pengajuan.show', ['p' => $pengajuan->load('restoran', 'peninjau')]);
    }

    /** Setujui: restoran langsung dibuat untuk akun pemilik. Pengajuan lama tanpa akun: lanjut ke formulir Tambah Restoran. */
    public function setujui(Request $request, PengajuanRestoran $pengajuan)
    {
        abort_if($pengajuan->status === 'ditolak', 422, 'Pengajuan ini sudah ditolak.');

        $pemilik = $pengajuan->pemilik;
        if (! $pengajuan->restoran_id && $pemilik && $pengajuan->lat !== null && $pengajuan->lng !== null) {
            $restoran = DB::transaction(function () use ($request, $pengajuan, $pemilik) {
                $restoran = Restoran::create([
                    'nama' => $pengajuan->nama_usaha,
                    'alamat' => \Illuminate\Support\Str::limit($pengajuan->alamat.', '.$pengajuan->kecamatan, 150, ''),
                    'kategori' => $pengajuan->kategori,
                    'jam_buka' => $pengajuan->jam_buka,
                    'lat' => $pengajuan->lat, 'lng' => $pengajuan->lng,
                    'sumber' => 'daftar harga pemilik',
                    'aktif' => true, 'pemilik_id' => $pemilik->id, 'dibuat_oleh' => $request->user()->id,
                ]);
                $pengajuan->update(['status' => 'disetujui', 'restoran_id' => $restoran->id, 'ditinjau_oleh' => $request->user()->id, 'ditinjau_at' => now()]);

                return $restoran;
            });
            $this->kabari($pengajuan);

            return redirect()->route('admin.restoran.show', $restoran)
                ->with('sukses', $restoran->nama.' disetujui. Pemiliknya sekarang bisa masuk dan mengisi daftar barang dan harganya sendiri.');
        }

        if ($pengajuan->status === 'baru') {
            $pengajuan->update(['status' => 'disetujui', 'ditinjau_oleh' => $request->user()->id, 'ditinjau_at' => now()]);
        }

        if ($pengajuan->restoran_id) {
            return redirect()->route('admin.restoran.show', $pengajuan->restoran_id);
        }

        return redirect()->route('admin.restoran.create', ['pengajuan' => $pengajuan->id])
            ->with('sukses', 'Pengajuan '.$pengajuan->nomor().' disetujui. Tandai lokasinya di peta, simpan, lalu isi menunya.');
    }

    public function tolak(Request $request, PengajuanRestoran $pengajuan)
    {
        abort_unless($pengajuan->status === 'baru', 422, 'Pengajuan ini sudah ditinjau.');

        $data = $request->validate(['alasan_tolak' => ['required', 'string', 'max:200']], [
            'alasan_tolak.required' => 'Tuliskan alasan penolakan, nanti disampaikan ke pemilik.',
        ]);

        $pengajuan->update($data + ['status' => 'ditolak', 'ditinjau_oleh' => $request->user()->id, 'ditinjau_at' => now()]);

        $this->kabari($pengajuan, $data['alasan_tolak']);

        return redirect()->route('admin.pengajuan.show', $pengajuan)
            ->with('sukses', 'Pengajuan '.$pengajuan->nomor().' ditolak. Kabari pemiliknya lewat tombol WhatsApp.');
    }

    /** Email ke pemilik. Gagal kirim tidak membatalkan keputusan admin. */
    private function kabari(PengajuanRestoran $pengajuan, ?string $alasan = null): void
    {
        try {
            $pengajuan->pemilik?->notify(new RestoDitinjau($pengajuan->nama_usaha, $alasan));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
