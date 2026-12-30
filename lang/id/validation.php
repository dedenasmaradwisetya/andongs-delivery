<?php

// Pesan error validasi dalam Bahasa Indonesia (dipakai karena APP_LOCALE=id)
return [
    'required' => ':Attribute wajib diisi.',
    'email' => ':Attribute harus berupa alamat email yang benar.',
    'unique' => ':Attribute sudah terdaftar.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'string' => ':Attribute harus berupa teks.',
    'regex' => 'Format :attribute tidak valid.',
    'integer' => ':Attribute harus berupa angka.',
    'numeric' => ':Attribute harus berupa angka.',
    'in' => ':Attribute yang dipilih tidak valid.',
    'image' => ':Attribute harus berupa gambar.',
    'mimes' => ':Attribute harus berformat: :values.',
    'uploaded' => ':Attribute gagal diunggah (mungkin ukurannya terlalu besar).',
    'max' => [
        'string' => ':Attribute maksimal :max karakter.',
        'numeric' => ':Attribute maksimal :max.',
        'file' => ':Attribute maksimal :max KB.',
    ],
    'min' => [
        'string' => ':Attribute minimal :min karakter.',
        'numeric' => ':Attribute minimal :min.',
    ],

    'attributes' => [
        'name' => 'nama',
        'email' => 'email',
        'password' => 'password',
        'no_hp' => 'nomor HP',
        'plat_nomor' => 'plat nomor',
        'merk_motor' => 'merk motor',
        'foto_konsumen' => 'foto konsumen',
        'foto_jemput' => 'foto patokan jemput',
        'foto_tujuan' => 'foto patokan tujuan',
        'patokan_jemput' => 'keterangan patokan jemput',
        'patokan_tujuan' => 'keterangan patokan tujuan',
    ],
];
