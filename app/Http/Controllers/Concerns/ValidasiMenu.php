<?php

namespace App\Http\Controllers\Concerns;

use App\Models\MenuRestoran;
use App\Models\Restoran;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Aturan isi menu restoran, dipakai admin dan pemilik resto. */
trait ValidasiMenu
{
    private function validasiMenu(Request $request, Restoran $restoran, ?MenuRestoran $menu = null): array
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100',
                Rule::unique('menu_restoran', 'nama')->where('restoran_id', $restoran->id)->ignore($menu?->id)],
            'harga' => ['required', 'integer', 'between:500,5000000'],
            'harga_coret' => ['nullable', 'integer', 'gt:harga', 'max:5000000'],
        ], [
            'nama.unique' => 'Nama itu sudah ada di daftar.',
            'harga_coret.gt' => 'Harga coret (harga normal) harus lebih besar dari harga jual.',
        ]);

        return ['nama' => trim($data['nama']), 'harga' => (int) $data['harga'], 'harga_coret' => $data['harga_coret'] ?? null];
    }
}
