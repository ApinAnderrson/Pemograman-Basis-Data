<?php
/**
 * ============================================================
 *  DATA KONTEN WEBSITE (company profile di index.php)
 *  Ganti isi file ini sesuai data bengkel.
 *  Pilihan layanan di form order diambil dari tabel services
 *  di database (dikelola lewat admin > Layanan), bukan dari file ini.
 *  Semua yang di dalam [KURUNG SIKU] wajib diisi.
 *  Foto ditaruh di assets/img/ dengan nama file sesuai di bawah.
 *  Selama foto belum ada, website menampilkan kotak placeholder.
 * ============================================================
 */

$site = [
    'name'      => 'GARASI MINI RC',              // nama bengkel (sama dengan APP_NAME di includes/init.php)
    'tagline'   => 'BENGKEL MOBIL-MOBILAN',
    'title'     => 'Garasi Mini RC — Bengkel Servis Mobil-Mobilan RC, Tamiya & Diecast',
    'desc'      => 'Mobil RC mati, dinamo lemah, gear aus, atau body baret? Mekanik kami perbaiki sampai ngebut lagi. Servis RC, Tamiya, sampai restorasi diecast.',
    'whatsapp'  => '6281234567890',              // [NOMOR WA] format 62xxxx tanpa + dan spasi
    'email'     => 'halo@garasiminirc.com',      // [EMAIL] tujuan notifikasi order
    'address'   => '[Alamat lengkap bengkel]',
    'hours'     => 'Senin – Sabtu 10.00 – 20.00', // [JAM BUKA]
    'instagram' => 'https://instagram.com/[USERNAME]',
    'tiktok'    => 'https://tiktok.com/@[USERNAME]',
    'promo'     => '[00]%',                       // diskon servis pertama
];

$heroSlides = [
    ['img' => 'hero-1.jpg', 'label' => 'Foto hero: mobil RC di meja servis'],
    ['img' => 'hero-2.jpg', 'label' => 'Foto hero: mekanik memperbaiki dinamo'],
    ['img' => 'hero-3.jpg', 'label' => 'Foto hero: deretan Tamiya siap balap'],
];

$features = [
    ['icon' => 'wrench',   'title' => 'Mekanik Berpengalaman', 'desc' => 'Paham RC, Tamiya & diecast'],
    ['icon' => 'gear',     'title' => 'Sparepart Lengkap',     'desc' => 'Dinamo, gear, bearing, baterai'],
    ['icon' => 'calendar', 'title' => 'Order Mudah',           'desc' => 'Online lewat website & WhatsApp'],
    ['icon' => 'shield',   'title' => 'Garansi Servis',        'desc' => 'Garansi 7 hari untuk pengerjaan'],
];

// value = angka akhir counter, suffix = tambahan di belakang angka
$stats = [
    ['value' => 2,   'suffix' => 'K+', 'label' => 'Unit Diperbaiki'], // [GANTI]
    ['value' => 5,   'suffix' => '+',  'label' => 'Mekanik'],         // [GANTI]
    ['value' => 12,  'suffix' => '+',  'label' => 'Jenis Servis'],    // [GANTI]
    ['value' => 98,  'suffix' => '%',  'label' => 'Pelanggan Puas'],  // [GANTI]
];

// Kartu kategori servis (tombol order memilih layanan dengan nama yang sama di form)
$services = [
    ['name' => 'Servis Elektronik RC',     'desc' => 'ESC, receiver, servo, kabel',  'img' => 'kategori-rc.jpg',      'label' => 'Foto RC dibongkar'],
    ['name' => 'Ganti Dinamo',             'desc' => 'Dinamo lemah atau mati',       'img' => 'kategori-dinamo.jpg',  'label' => 'Foto dinamo'],
    ['name' => 'Setting Tamiya Speed',     'desc' => 'Tamiya & Mini 4WD siap balap', 'img' => 'kategori-tamiya.jpg',  'label' => 'Foto Tamiya'],
    ['name' => 'Cat Ulang Body',           'desc' => 'Body baret jadi kinclong',     'img' => 'kategori-body.jpg',    'label' => 'Foto body dicat'],
];

// price dalam rupiah (angka saja), 0 = tampil "Rp [HARGA]"
$popularServices = [
    ['name' => 'Cek & Diagnosa',          'price' => 25000,  'desc' => 'Cari tahu kerusakan sebelum diperbaiki', 'img' => 'servis-diagnosa.jpg'],
    ['name' => 'Ganti Gear & Bearing',    'price' => 60000,  'desc' => 'Mobil kembali jalan halus',              'img' => 'servis-gear.jpg'],
    ['name' => 'Perbaikan Chassis Tamiya', 'price' => 55000, 'desc' => 'Chassis retak atau patah',               'img' => 'servis-chassis.jpg'],
    ['name' => 'Restorasi Diecast',       'price' => 200000, 'desc' => 'Diecast lama tampil seperti baru',       'img' => 'servis-diecast.jpg'],
];

$whyUs = [
    ['icon' => 'wrench', 'title' => 'Diagnosa Jujur',     'desc' => 'Kami jelaskan kerusakan dan biaya sebelum dikerjakan'],
    ['icon' => 'gear',   'title' => 'Part Original',      'desc' => 'Sparepart asli atau kualitas setara'],
    ['icon' => 'bolt',   'title' => 'Cepat Selesai',      'desc' => 'Servis ringan bisa ditunggu hari itu juga'],
    ['icon' => 'shield', 'title' => 'Bergaransi',         'desc' => 'Ada masalah lagi? Kami cek ulang gratis'],
];

$packages = [
    ['name' => 'Balap Tamiya',      'price' => 90000,  'badge' => '',           'img' => 'paket-tamiya.jpg',   'items' => ['Setting speed & gear ratio', 'Tuning dinamo', 'Cek chassis & roller']],
    ['name' => 'Servis Lengkap RC', 'price' => 175000, 'badge' => 'Populer',    'img' => 'paket-rc.jpg',       'items' => ['Diagnosa menyeluruh', 'Servis elektronik', 'Ganti bearing', 'Bersih total']],
    ['name' => 'Restorasi Total',   'price' => 350000, 'badge' => 'Best Value', 'img' => 'paket-restorasi.jpg', 'items' => ['Perbaikan mesin & gear', 'Servis elektronik', 'Cat ulang body', 'Garansi 14 hari']],
];

// Artikel di section "Tips Perawatan"
$posts = [
    ['title' => '5 Tanda Dinamo Mobil RC Harus Diganti',          'date' => '[Tanggal]', 'img' => 'blog-1.jpg', 'url' => '#'],
    ['title' => 'Cara Merawat Baterai Li-Po Supaya Awet',         'date' => '[Tanggal]', 'img' => 'blog-2.jpg', 'url' => '#'],
    ['title' => 'Setting Tamiya untuk Lintasan Banyak Tikungan',  'date' => '[Tanggal]', 'img' => 'blog-3.jpg', 'url' => '#'],
];

// Testimoni cadangan. Jika di database sudah ada rating bintang 4-5 dengan komentar,
// testimoni diambil dari database (rating customer lewat QR di struk).
$defaultTestimonials = [
    ['name' => '[Nama Pelanggan]', 'rating' => 5, 'text' => 'RC anak saya mati total, ternyata cuma ESC-nya. Dijelaskan dulu biayanya, dua jam sudah jalan lagi.'],
    ['name' => '[Nama Pelanggan]', 'rating' => 5, 'text' => 'Setting Tamiya di sini mantap, langsung naik podium di lomba minggu ini.'],
    ['name' => '[Nama Pelanggan]', 'rating' => 5, 'text' => 'Diecast peninggalan ayah direstorasi rapi banget. Order lewat website juga gampang.'],
];
