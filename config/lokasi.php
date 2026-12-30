<?php

/*
|--------------------------------------------------------------------------
| Koordinat lokasi untuk peta driver
|--------------------------------------------------------------------------
|
| Koordinat diambil dari label tempat di peta OpenStreetMap.
| Resto di Jl. Otto Iskandardinata ditaruh di ruas jalan yang benar,
| posisi nomor rumahnya perkiraan.
|
| Cara menambah / mengoreksi lokasi:
|   1. Buka Google Maps, cari tempatnya
|   2. Klik kanan tepat di titik tempat itu -> klik angka koordinat
|      (otomatis tersalin, contoh: -6.5652, 107.7663)
|   3. Tempel ke 'lat' (angka pertama) dan 'lng' (angka kedua) di bawah
|   4. Jalankan: php artisan migrate:fresh --seed
|
*/

return [

    // Posisi awal driver (pangkalan): simpang Jl. Otto Iskandardinata - Jl. Letjen Suprapto
    'pangkalan' => ['nama' => 'Pangkalan driver', 'lat' => -6.56861, 'lng' => 107.76189],

    // Lokasi jemput / tujuan (Hayu Ride & Hayu Send)
    'titik' => [
        ['nama' => 'Universitas Subang, Jl. R.A. Kartini KM 3', 'lat' => -6.5772543, 'lng' => 107.7831548],
        ['nama' => 'Alun-alun Subang, Jl. RA Wangsa Ghofarana No. 2, Karanganyar', 'lat' => -6.571001, 'lng' => 107.761717],
        ['nama' => 'RSUD Subang, Jl. Brigjen Katamso No. 37', 'lat' => -6.557128, 'lng' => 107.747206],
        ['nama' => 'Kantor Pos Subang, Jl. Jend. Achmad Yani No. 36, Cigadung', 'lat' => -6.5707433, 'lng' => 107.7587435],
        ['nama' => 'Masjid Agung Subang, Alun-alun Subang', 'lat' => -6.57055, 'lng' => 107.76090],
        ['nama' => 'Museum Kota Subang (Gedung Wisma Karya)', 'lat' => -6.5710076, 'lng' => 107.7594779],
        ['nama' => 'Rumah Dinas Bupati Subang, Jl. Dewi Sartika', 'lat' => -6.57077, 'lng' => 107.76286],
        ['nama' => 'Pasar Pujasera Subang, Jl. Letjen Suprapto', 'lat' => -6.56854, 'lng' => 107.75846],
        ['nama' => 'RS PTPN VIII Subang, Jl. Otto Iskandardinata No. 38', 'lat' => -6.56816, 'lng' => 107.76205],
        ['nama' => 'Yogya Grand Subang, Jl. Otto Iskandardinata No. 75-77', 'lat' => -6.56302, 'lng' => 107.76631],
        ['nama' => 'Sirkuit Gery Mang Kota Subang', 'lat' => -6.5474538, 'lng' => 107.7710293],
        ['nama' => 'Prikitiew Land Subang', 'lat' => -6.4900136, 'lng' => 107.7406434],
        // Tambahan dari OpenStreetMap (dicek 28 Nov 2026)
        ['nama' => 'SMAN 1 Subang, Jl. Arif Rachman Hakim, Dangdeur', 'lat' => -6.55534, 'lng' => 107.75167],
        ['nama' => 'MAN 1 Subang, Jl. Arif Rachman Hakim', 'lat' => -6.55475, 'lng' => 107.75884],
        ['nama' => 'Terminal Subang, Jl. Perumnas Raya, Sukamelang', 'lat' => -6.55016, 'lng' => 107.76921],
        ['nama' => 'Pasar Pagaden, Jl. Pagaden - Stasiun', 'lat' => -6.45689, 'lng' => 107.81794],
        ['nama' => 'SMAN 1 Pagaden, Jl. Kamarung - Tanjung', 'lat' => -6.46280, 'lng' => 107.81913],
        ['nama' => 'SMAN 1 Pamanukan, Jl. Raya Karawang - Subang', 'lat' => -6.28666, 'lng' => 107.80918],
    ],

    // Restoran (Hayu Food).
    // 'menu'        = harga yang dibayar (sudah termasuk promo restoran)
    // 'harga_coret' = harga normal sebelum promo (ditampilkan dicoret), hanya untuk menu yang sedang promo
    // 'sumber'      = dari mana harga diambil
    // KFC, Richeese & Kopi Kenangan: harga online GrabFood cabang Subang, dicek 28 Nov 2026.
    // Harga & promo di aplikasi Grab bisa berubah sewaktu-waktu.
    'restoran' => [
        [
            'nama' => "McDonald's Subang, Jl. Otto Iskandardinata No. 70, Karanganyar",
            'lat' => -6.56500, 'lng' => 107.76550,
            'menu' => ['PaNas 1' => 34500, 'Big Mac' => 37000, 'McNuggets' => 22000],
        ],
        [
            'nama' => 'Mie Gacoan Otista, Jl. Otto Iskandardinata No. 106, Karanganyar',
            'lat' => -6.5629542, 'lng' => 107.7677482,
            'menu' => ['Mie Gacoan Level 2' => 10000, 'Mie Suit' => 10000, 'Udang Keju' => 9100, 'Pangsit Goreng' => 10000],
        ],
        [
            'nama' => 'Richeese Factory Subang, Jl. Otto Iskandardinata No. 78, Soklat',
            'lat' => -6.56400, 'lng' => 107.76660,
            'sumber' => 'GrabFood Richeese Factory - Subang (28 Nov 2026)',
            'menu' => [
                'Combo Complete A - Fire Chicken' => 51364,
                'Combo Complete A - Flying Chicken' => 46363,
                'Combo 2 Complete A - Fire Chicken' => 70909,
                'Duo Combo 2 Fire Chicken' => 86363,
                'Family Deals Fire Chicken' => 174546,
                'Combo Spicy Honey Butter Chicken' => 46818,
                'Spicy Honey Butter Friend Fries Regular' => 25455,
            ],
            'harga_coret' => [
                'Combo Complete A - Fire Chicken' => 59091,
                'Combo Complete A - Flying Chicken' => 53636,
                'Combo 2 Complete A - Fire Chicken' => 81818,
                'Duo Combo 2 Fire Chicken' => 143636,
                'Family Deals Fire Chicken' => 218182,
            ],
        ],
        [
            'nama' => 'HokBen Grand Yogya Subang, Jl. Otto Iskandardinata No. 104',
            'lat' => -6.56290, 'lng' => 107.76640,
            'menu' => ['Bento Special 1' => 56000, 'Simple Set Chicken Teriyaki 2' => 39500],
        ],
        [
            'nama' => 'Kopi Kenangan Ruko Otista, Jl. Otto Iskandardinata No. 19',
            'lat' => -6.56800, 'lng' => 107.76251,
            'sumber' => 'GrabFood Kopi Kenangan - Letjend Suprapto Subang (28 Nov 2026)',
            'menu' => [
                'Kopi Kenangan Mantan' => 22000,
                'Kopi Susu Black Aren' => 23000,
                'Caramel Macchiato' => 30000,
                'Matcha Latte' => 27000,
                'Buy 1 Get 1 Caramel Macchiato (Large)' => 65000,
                '2 Kopi Susu Black Aren + 1 Americano' => 48000,
                '2 Sweet Toasts' => 35000,
            ],
            'harga_coret' => [
                'Buy 1 Get 1 Caramel Macchiato (Large)' => 80000,
                '2 Kopi Susu Black Aren + 1 Americano' => 59000,
                '2 Sweet Toasts' => 42000,
            ],
        ],

        [
            'nama' => 'KFC Kota Subang',
            'lat' => -6.5631454, 'lng' => 107.7675561,
            'sumber' => 'GrabFood KFC - Subang (28 Nov 2026), saat dicek tidak ada promo menu',
            'menu' => [
                'Super Besar 1 (1 Ayam + Nasi + Coca-Cola)' => 42500,
                'Super Besar 2 (2 Ayam + Nasi + Coca-Cola)' => 55500,
                'LDR Package (1 Ayam + Nasi + Coke Zero)' => 30000,
                'Crispy Burger' => 19000,
                'Twisty' => 19500,
                'Spaghetti Supreme' => 24000,
                'French Fries Reguler' => 23500,
                'Mocha Float' => 19500,
            ],
        ],

        // ---- McD, Mie Gacoan, HokBen & resto lokal: cabang Subang-nya belum ditemukan di GrabFood web,
        //      jadi MENU & HARGA MASIH PERKIRAAN. Ganti sesuai harga di aplikasi Grab / daftar menu resto. ----
        // Silakan ganti nama menu & harganya sesuai daftar menu asli di resto.
        [
            'nama' => "Emado's Subang",
            'lat' => -6.5596525, 'lng' => 107.7728487,
            'menu' => ['Shawarma Ayam' => 25000, 'Nasi Mandhi Ayam' => 35000],
        ],
        [
            'nama' => 'Seafood Muphus Subang',
            'lat' => -6.5426064, 'lng' => 107.7793845,
            'menu' => ['Kerang Saus Padang' => 35000, 'Udang Saus Tiram' => 45000, 'Nasi Putih' => 6000],
        ],
        [
            'nama' => "D'King Cafe & Resto",
            'lat' => -6.5606179, 'lng' => 107.7649688,
            'menu' => ['Nasi Goreng Spesial' => 25000, 'Es Kopi Susu' => 18000],
        ],
        [
            'nama' => 'Rosin Resto Subang Rest Area',
            'lat' => -6.5344103, 'lng' => 107.7845791,
            'menu' => ['Nasi Rames Ayam' => 28000, 'Es Teh Manis' => 6000],
        ],
        [
            'nama' => 'RM Saung Empang',
            'lat' => -6.5256453, 'lng' => 107.7909393,
            'menu' => ['Nasi Timbel Ayam Goreng' => 28000, 'Gurame Bakar' => 55000, 'Es Kelapa Muda' => 12000],
        ],
    ],
];
