<?php
/**
 * ============================================================
 *  DATA KONTEN WEBSITE (company profile di index.php)
 *  Ganti isi file ini sesuai data bengkel.
 *  Pilihan layanan di form booking diambil dari tabel services
 *  di database (dikelola lewat admin > Layanan), bukan dari file ini.
 *  Semua yang di dalam [KURUNG SIKU] wajib diisi.
 *  Foto ditaruh di assets/img/ dengan nama file sesuai di bawah.
 *  Selama foto belum ada, website menampilkan kotak placeholder.
 *
 *  Kartu "Layanan Kami" dan "Servis Terpopuler" ada langsung di index.php.
 * ============================================================
 */

$site = [
    'name'      => 'PRIMA MOTOR',               // nama bengkel (samakan dengan APP_NAME di includes/init.php)
    'tagline'   => 'BENGKEL & SERVIS MOBIL',
    'title'     => 'Prima Motor — Bengkel Servis Mobil Terpercaya',
    'desc'      => 'Servis berkala, tune up, rem, kaki-kaki, AC, kelistrikan, sampai ketok magic dan cat. Dikerjakan mekanik berpengalaman dengan harga jujur.',
    'whatsapp'  => '6281234567890',             // [NOMOR WA] format 62xxxx tanpa + dan spasi
    'email'     => 'halo@primamotor.com',       // [EMAIL] tujuan notifikasi booking
    'address'   => '[Alamat lengkap bengkel]',
    'hours'     => 'Senin – Sabtu 08.00 – 17.00', // [JAM BUKA]
    'instagram' => 'https://instagram.com/[USERNAME]',
    'tiktok'    => 'https://tiktok.com/@[USERNAME]',
    'promo'     => '[00]%',                      // diskon servis pertama
];

$heroSlides = [
    ['img' => 'hero-1.jpg', 'label' => 'Foto hero: mobil di atas lift bengkel'],
    ['img' => 'hero-2.jpg', 'label' => 'Foto hero: mekanik memeriksa mesin'],
    ['img' => 'hero-3.jpg', 'label' => 'Foto hero: area servis bengkel'],
];

$features = [
    ['icon' => 'wrench',   'title' => 'Mekanik Berpengalaman', 'desc' => 'Semua merk mobil'],
    ['icon' => 'gear',     'title' => 'Sparepart Original',    'desc' => 'Atau kualitas setara, ada garansi'],
    ['icon' => 'calendar', 'title' => 'Booking Online',        'desc' => 'Datang sesuai jadwal, tanpa antre'],
    ['icon' => 'shield',   'title' => 'Garansi Servis',        'desc' => 'Garansi 30 hari / 1.000 km'],
];

// value = angka akhir counter, suffix = tambahan di belakang angka
$stats = [
    ['value' => 5,   'suffix' => 'K+', 'label' => 'Mobil Diservis'],  // [GANTI]
    ['value' => 8,   'suffix' => '+',  'label' => 'Mekanik'],         // [GANTI]
    ['value' => 10,  'suffix' => '+',  'label' => 'Tahun Pengalaman'], // [GANTI]
    ['value' => 98,  'suffix' => '%',  'label' => 'Pelanggan Puas'],  // [GANTI]
];

$whyUs = [
    ['icon' => 'wrench', 'title' => 'Diagnosa Jujur',   'desc' => 'Kerusakan dan biaya dijelaskan dulu sebelum dikerjakan'],
    ['icon' => 'gear',   'title' => 'Part Bergaransi',  'desc' => 'Sparepart original atau OEM, ada garansinya'],
    ['icon' => 'bolt',   'title' => 'Cepat & Tepat',    'desc' => 'Servis ringan bisa ditunggu, ada ruang tunggu nyaman'],
    ['icon' => 'shield', 'title' => 'Garansi Servis',   'desc' => 'Ada keluhan setelah servis? Kami cek ulang gratis'],
];

$packages = [
    ['name' => 'Mudik Aman',     'price' => 450000, 'badge' => '',           'img' => 'paket-mudik.jpg',   'items' => ['Ganti oli & filter oli', 'Cek rem, aki, dan ban', 'Cek AC & lampu', 'Scan OBD']],
    ['name' => 'Servis Lengkap', 'price' => 750000, 'badge' => 'Populer',    'img' => 'paket-lengkap.jpg', 'items' => ['Servis berkala', 'Tune up mesin', 'Cek kaki-kaki', 'Scan OBD']],
    ['name' => 'AC Dingin',      'price' => 450000, 'badge' => 'Best Value', 'img' => 'paket-ac.jpg',      'items' => ['Cuci evaporator', 'Cek kebocoran & isi freon', 'Ganti filter kabin', 'Garansi 30 hari']],
];

// Artikel di section "Tips Perawatan"
$posts = [
    ['title' => 'Kapan Oli Mesin Mobil Harus Diganti?',        'date' => '[Tanggal]', 'img' => 'blog-1.jpg', 'url' => '#'],
    ['title' => '5 Tanda Kampas Rem Mobil Sudah Tipis',        'date' => '[Tanggal]', 'img' => 'blog-2.jpg', 'url' => '#'],
    ['title' => 'AC Mobil Tidak Dingin? Ini Penyebabnya',      'date' => '[Tanggal]', 'img' => 'blog-3.jpg', 'url' => '#'],
];

// Testimoni cadangan. Jika di database sudah ada rating bintang 4-5 dengan komentar,
// testimoni diambil dari database (rating customer lewat QR di struk).
$defaultTestimonials = [
    ['name' => '[Nama Pelanggan]', 'rating' => 5, 'text' => 'Mobil sempat brebet, ternyata busi dan koil. Dijelaskan dulu biayanya, sore sudah bisa dibawa pulang.'],
    ['name' => '[Nama Pelanggan]', 'rating' => 5, 'text' => 'Booking online dulu, datang langsung dikerjakan tanpa antre. AC mobil sekarang dingin lagi.'],
    ['name' => '[Nama Pelanggan]', 'rating' => 5, 'text' => 'Spooring dan ganti kampas rem, setir jadi lurus dan rem pakem. Harga masuk akal.'],
];
