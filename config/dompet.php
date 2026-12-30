<?php

/*
 * Aturan dompet driver (MODE DEMO / SIMULASI).
 * Belum terhubung ke ShopeePay atau bank sungguhan. Angka biaya di bawah
 * hanya CONTOH untuk presentasi, bukan tarif resmi; silakan diubah.
 */
return [
    // Tarik saldo minimal
    'tarik_minimal' => 10000,

    // Biaya admin penarikan (contoh)
    'biaya_tarik' => [
        'bank' => 2500,
        'ewallet' => 1000,
    ],

    // Di bawah angka ini, beranda menampilkan peringatan "saldo menipis"
    'saldo_menipis' => 10000,

    // Maksimal rekening tujuan per driver
    'maks_rekening' => 5,

    // Pilihan tujuan penarikan
    'penyedia' => [
        'bank' => ['SeaBank', 'BCA', 'BRI', 'BNI', 'Mandiri', 'BSI', 'BJB', 'CIMB Niaga', 'Permata', 'Danamon', 'Bank Jago', 'blu by BCA Digital'],
        'ewallet' => ['DANA', 'OVO', 'GoPay', 'LinkAja'],
    ],

    // Nominal cepat untuk isi saldo (simulasi)
    'nominal_isi' => [20000, 50000, 100000, 200000],
];
