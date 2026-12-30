<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Pengaturan;
use App\Models\VoucherPromo;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin: tarif ongkos & voucher promo (tanpa perlu mengubah kode). */
class TarifController extends Controller
{
    public function index()
    {
        $tarif = Pengaturan::tarif();

        return view('admin.tarif', [
            'tarif' => $tarif,
            // Contoh ongkos untuk beberapa jarak, supaya admin langsung lihat dampaknya
            'contoh' => collect([1, 2, 3, 5, 8, 12])->mapWithKeys(fn ($km) => [$km => Order::hitungOngkos($km)]),
            'voucher' => VoucherPromo::orderByDesc('aktif')->orderBy('kode')->get(),
        ]);
    }

    public function simpanTarif(Request $request)
    {
        $data = $request->validate([
            'tarif_dasar' => ['required', 'integer', 'between:1000,100000'],
            'tarif_km_dasar' => ['required', 'numeric', 'between:0,20'],
            'tarif_per_km' => ['required', 'integer', 'between:500,50000'],
        ]);

        foreach ($data as $kunci => $nilai) {
            Pengaturan::simpan($kunci, $nilai);
        }

        return back()->with('sukses', 'Tarif disimpan. Berlaku untuk pesanan baru (pesanan lama tidak berubah).');
    }

    public function simpanVoucher(Request $request)
    {
        $data = $this->validasiVoucher($request);
        VoucherPromo::create($data);

        return back()->with('sukses', 'Voucher '.$data['kode'].' ditambahkan.');
    }

    public function ubahVoucher(Request $request, VoucherPromo $voucher)
    {
        // Tombol cepat aktif / nonaktif
        if ($request->has('ubah_aktif')) {
            $voucher->update(['aktif' => ! $voucher->aktif]);

            return back()->with('sukses', 'Voucher '.$voucher->kode.($voucher->aktif ? ' diaktifkan.' : ' dinonaktifkan.'));
        }

        $voucher->update($this->validasiVoucher($request, $voucher));

        return back()->with('sukses', 'Voucher '.$voucher->kode.' disimpan.');
    }

    private function validasiVoucher(Request $request, ?VoucherPromo $voucher = null): array
    {
        $request->merge(['kode' => strtoupper(preg_replace('/\s+/', '', (string) $request->input('kode')))]);

        $data = $request->validate([
            'kode' => ['required', 'alpha_num', 'max:20', Rule::unique('voucher', 'kode')->ignore($voucher?->id)],
            'judul' => ['required', 'string', 'max:100'],
            'jenis' => ['required', Rule::in(['makanan', 'ongkos'])],
            'persen' => ['nullable', 'integer', 'between:0,100'],
            'nominal' => ['nullable', 'integer', 'between:0,1000000'],
            'maks' => ['nullable', 'integer', 'between:0,1000000'],
            'min' => ['nullable', 'integer', 'between:0,10000000'],
            'layanan' => ['required', 'array', 'min:1'],
            'layanan.*' => [Rule::in(array_keys(Order::LAYANAN))],
            'berlaku_sampai' => ['nullable', 'date'],
        ], ['layanan.required' => 'Pilih minimal satu layanan.']);

        if (empty($data['persen']) && empty($data['nominal'])) {
            back()->withErrors(['persen' => 'Isi persen atau nominal potongan.'])->withInput()->throwResponse();
        }
        if ($data['jenis'] === 'makanan' && ! in_array('food', $data['layanan'], true)) {
            back()->withErrors(['jenis' => 'Potongan harga makanan hanya untuk layanan Hayu Food.'])->withInput()->throwResponse();
        }

        return [
            'kode' => $data['kode'], 'judul' => $data['judul'], 'jenis' => $data['jenis'],
            'persen' => (int) ($data['persen'] ?? 0), 'nominal' => (int) ($data['nominal'] ?? 0),
            'maks' => (int) ($data['maks'] ?? 0), 'min' => (int) ($data['min'] ?? 0),
            'layanan' => implode(',', $data['layanan']), 'berlaku_sampai' => $data['berlaku_sampai'] ?? null,
            'aktif' => $voucher?->aktif ?? true,
        ];
    }
}
