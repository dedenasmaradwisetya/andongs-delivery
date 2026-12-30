<?php
// D1A252000_Deden Asmara Dwi Setya - aturan bisnis Andong’s Delivery
return [
    // Kode layanan Hayu -> layanan Andong’s
    'kode' => ['ride' => 'JEMPUT_DONG', 'food' => 'MAKAN_DONG', 'send' => 'ANTER_DONG', 'belanja' => 'BELANJA_DONG'],

    // Tarif (sama dengan tabel pengaturan di aplikasi Andong’s)
    'tarif' => [
        'tarif_dasar' => 11000, 'batas_jarak_dasar_km' => 5, 'tarif_tambah_per_km' => 1000,
        'biaya_toko_tambahan' => 2000, 'biaya_hujan' => 3000, 'biaya_hujan_luar' => 5000,
        'biaya_overload' => 5000, 'biaya_pembayaran' => 10000, 'batas_belanja' => 300000,
        'biaya_tunggu' => 5000, 'biaya_belanja_banyak' => 5000, 'item_swalayan' => 5, 'item_pasar' => 3,
        'biaya_toko_tutup' => 1000, 'batas_tempat_ongkir_ganda' => 5,
        'pusat_lat' => -6.5714, 'pusat_lng' => 107.7587, 'radius_subkot_km' => 6,
        'biaya_luar_jam' => 5000, 'jam_buka' => '08:00:00', 'jam_tutup' => '22:00:00',
        'persen_bagi_hasil' => 10,
    ],

    // Saldo mitra minimal supaya bisa menerima order (Siap)
    'saldo_minimal' => 20000,
    // Mitra tanpa tombol Siap selama sekian hari = putus
    'batas_absen_hari' => 3,
];
