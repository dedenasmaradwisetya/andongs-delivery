<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Keluhan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin: keluhan dari konsumen & driver, beri tanggapan dan ubah statusnya. */
class KeluhanController extends Controller
{
    public function index(Request $request)
    {
        $status = array_key_exists($request->query('status'), Keluhan::STATUS) ? $request->query('status') : null;
        $dari = in_array($request->query('dari'), ['konsumen', 'driver'], true) ? $request->query('dari') : null;

        return view('admin.keluhan.index', [
            'keluhan' => Keluhan::with(['pelapor', 'order'])
                ->when($status, fn ($q) => $q->where('status', $status))
                ->when($dari, fn ($q) => $q->whereHas('pelapor', fn ($p) => $p->where('role', $dari)))
                ->orderByRaw("case status when 'baru' then 0 when 'diproses' then 1 else 2 end")
                ->latest()->paginate(20)->withQueryString(),
            'jumlah' => Keluhan::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'status' => $status, 'dari' => $dari,
        ]);
    }

    public function show(Keluhan $keluhan)
    {
        $keluhan->load(['pelapor', 'order.driver', 'order.konsumen', 'admin']);

        return view('admin.keluhan.show', ['k' => $keluhan]);
    }

    public function update(Request $request, Keluhan $keluhan)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Keluhan::STATUS))],
            'tanggapan' => ['nullable', 'required_if:status,selesai', 'string', 'max:1000'],
        ], ['tanggapan.required_if' => 'Tulis tanggapan untuk pelapor sebelum menandai selesai.']);

        $keluhan->update([
            'status' => $data['status'],
            'tanggapan' => $data['tanggapan'] ?? $keluhan->tanggapan,
            'admin_id' => $request->user()->id,
            'ditanggapi_at' => filled($data['tanggapan'] ?? null) ? now() : $keluhan->ditanggapi_at,
        ]);

        return back()->with('sukses', 'Keluhan diperbarui. Pelapor bisa melihat tanggapanmu di menu Bantuan.');
    }
}
