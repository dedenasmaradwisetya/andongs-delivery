<?php

return [
    /*
    | Mode demo: tombol simulasi (isi saldo, unggah foto contoh, balasan chat otomatis)
    | dan kotak akun demo di halaman login.
    | Terpisah dari APP_DEBUG, jadi bisa dimatikan tanpa mematikan pesan error, atau sebaliknya.
    | Atur di .env:  HAYU_MODE_DEMO=true / false   (kalau tidak diisi, ikut APP_DEBUG)
    */
    'mode_demo' => (bool) env('HAYU_MODE_DEMO', env('APP_DEBUG', false)),

    // Posisi driver (GPS, digeser manual, atau titik antar order terakhir)
    // dianggap masih berlaku selama sekian menit. Setelah itu kembali ke titik pangkalan.
    'posisi_berlaku_menit' => 180,

    // Jarak maksimal driver ke titik jemput supaya order bisa masuk (km, jarak lurus).
    // Lebih jauh dari ini: konsumen menunggu / diberi tahu belum ada driver di sekitar.
    'radius_jemput_km' => 5,

    // Jumlah pesanan yang boleh berjalan bersamaan per pelanggan, dihitung per layanan.
    // ride = Jemput Dong, food = Beli Dong, send = Anter Dong. 1 = harus selesai
    // (atau dibatalkan) dulu sebelum memesan lagi; 2 = boleh dobel (mis. beda resto).
    'maks_order_aktif' => ['ride' => 1, 'food' => 2, 'send' => 2],

    // Syarat pesanan kedua (layanan sama) supaya SEARAH dengan pesanan pertama dan driver tidak bolak-balik.
    // Jarak garis lurus: titik ambil (restoran) berdekatan, tujuan berdekatan, dan arah perjalanan mirip.
    'gabung_order' => [
        'maks_jarak_jemput_km' => 1.5,
        'maks_jarak_tujuan_km' => 1.5,
        'maks_selisih_arah_derajat' => 60,

        // Tarif pesanan kedua (searah, pemesan sama): dihitung sebagai SATU rute (ambil 1 -> ambil 2 -> tujuan)
        // ditambah biaya titik ambil tambahan ini (waktu menunggu di restoran kedua). Pesanan kedua tidak
        // pernah lebih mahal dari tarif normalnya, dan pesanan pertama tetap tarif normal.
        'biaya_titik_tambahan' => 3000,
    ],

    // Tip untuk driver setelah pesanan selesai (Rp). 100% masuk saldo driver, tanpa potongan 20%.
    'tip' => ['pilihan' => [2000, 5000, 10000], 'min' => 1000, 'maks' => 100000],

    // Saldo minimal driver (Rp) supaya bisa mendapat order. Di bawah ini order tidak ditugaskan,
    // jadi driver perlu isi saldo dulu di menu Dompet.
    'saldo_minimal_order' => 10000,

    // Konsumen diberi notifikasi "driver sudah dekat" saat jarak driver ke titik temu sekian meter
    'jarak_notif_dekat_m' => 300,
    // ... dan "driver sudah tiba" saat jaraknya sekian meter
    'jarak_notif_tiba_m' => 60,

    /*
    | Voucher potongan saat checkout (didanai Andong’s, bukan dipotong dari pendapatan driver).
    | jenis: 'makanan' = potong harga makanan, 'ongkos' = potong ongkos kirim / perjalanan
    | persen: potongan persen (0 kalau nominal), nominal: potongan rupiah tetap
    | maks: potongan maksimal, min: minimal belanja (makanan untuk 'makanan', ongkos untuk 'ongkos')
    | layanan: layanan yang boleh pakai voucher ini
    */
    'voucher' => [
        'ANDONGS' => [
            'judul' => 'Diskon 20% makanan, maks. Rp15.000',
            'jenis' => 'makanan', 'persen' => 20, 'nominal' => 0, 'maks' => 15000, 'min' => 40000,
            'layanan' => ['food'],
        ],
        'NANASMADU' => [
            'judul' => 'Potongan ongkir Rp5.000',
            'jenis' => 'ongkos', 'persen' => 0, 'nominal' => 5000, 'maks' => 5000, 'min' => 10000,
            'layanan' => ['ride', 'food', 'send'],
        ],
        'SISINGAAN' => [
            'judul' => 'Jemput Dong hemat 50%, maks. Rp8.000',
            'jenis' => 'ongkos', 'persen' => 50, 'nominal' => 0, 'maks' => 8000, 'min' => 0,
            'layanan' => ['ride'],
        ],
    ],

    /*
    | Profil usaha Andong’s Delivery: dipakai halaman Tentang Kami, Kontak, Gabung Jadi Mitra,
    | Syarat & Ketentuan, dan Kebijakan Privasi.
    | Andong’s Delivery: jasa antar-jemput, belanja, dan makan di Subang sejak 2019 (pemilik: Mulatio Adji Sasono).
    */
    'usaha' => [
        'nama' => 'Andong’s Delivery',
        'status' => 'Rintisan usaha ojek online lokal yang sedang disiapkan untuk beroperasi di Kabupaten Subang.',
        'wilayah' => 'Seluruh Kabupaten Subang, Jawa Barat',
        'whatsapp' => '0858-6042-0232',
        'whatsapp_link' => '6285860420232',
        'email' => 'dedenasmaradwisetya@gmail.com',
        'alamat' => 'Jl. KH Muhyiddin No.13, Cigadung, Subang',
        'visi' => 'Menjadi layanan antar-jemput, pesan makanan, dan kirim barang andalan warga Kabupaten Subang.',
        'misi' => [
            'Menghubungkan warga dengan driver terdekat secara cepat, tanpa harus ke pangkalan atau menelepon.',
            'Memberi tarif yang jelas dan sama untuk semua, dihitung dari jarak tempuh.',
            'Membuka penghasilan tambahan bagi warga Subang yang punya motor sebagai mitra driver.',
            'Membantu rumah makan, warung, dan toko lokal menjangkau lebih banyak pembeli lewat Beli Dong.',
        ],
    ],
];
