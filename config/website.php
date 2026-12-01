<?php
/**
 * ============================================================
 *  DATA KONTEN WEBSITE (company profile di index.php)
 *  Ganti semua isi di file ini sesuai data spa klien.
 *  Pilihan layanan di form booking diambil dari tabel services
 *  di database (dikelola lewat admin > Layanan), bukan dari file ini.
 *  Semua yang di dalam [KURUNG SIKU] wajib diisi.
 * ============================================================
 */

$site = [
    'name'      => 'ARUNA',
    'tagline'   => 'BEAUTY & SPA',
    'title'     => 'Aruna Beauty & Spa — Rileks. Bersinar. Jadi Dirimu.',
    'desc'      => 'Perawatan kecantikan dan spa premium untuk menyegarkan tubuh, menenangkan pikiran, dan memancarkan kecantikan alamimu.',
    'whatsapp'  => '6281234567890',          // [NOMOR WA] format 62xxxx tanpa + dan spasi
    'email'     => 'halo@arunaspa.com',      // [EMAIL] tujuan notifikasi booking
    'address'   => '[Alamat lengkap spa]',
    'hours'     => 'Setiap hari 10.00 – 21.00', // [JAM BUKA]
    'instagram' => 'https://instagram.com/[USERNAME]',
    'tiktok'    => 'https://tiktok.com/@[USERNAME]',
    'promo'     => '[00]%',                   // besar diskon kunjungan pertama
];

$heroSlides = [
    ['img' => 'img-01.jpg', 'label' => 'Foto hero: klien rileks saat spa'],
    ['img' => 'img-02.jpg', 'label' => 'Foto hero: pijat punggung'],
    ['img' => 'img-03.jpg', 'label' => 'Foto hero: lilin & aromaterapi'],
];

$features = [
    ['icon' => 'lotus',    'title' => 'Terapis Ahli',        'desc' => 'Terlatih & bersertifikat'],
    ['icon' => 'leaf',     'title' => 'Produk Premium',      'desc' => '100% aman untuk kulit'],
    ['icon' => 'calendar', 'title' => 'Booking Mudah',       'desc' => 'Online & langsung di spa'],
    ['icon' => 'heart',    'title' => 'Suasana Menenangkan', 'desc' => 'Tenang · Bersih · Privat'],
];

// value = angka akhir counter, suffix = tambahan di belakang angka
$stats = [
    ['value' => 5,   'suffix' => 'K+', 'label' => 'Klien Bahagia'],   // [GANTI]
    ['value' => 10,  'suffix' => '+',  'label' => 'Terapis Ahli'],    // [GANTI]
    ['value' => 15,  'suffix' => '+',  'label' => 'Jenis Perawatan'], // [GANTI]
    ['value' => 100, 'suffix' => '%',  'label' => 'Kepuasan Klien'],  // [GANTI]
];

$services = [
    ['name' => 'Facial Treatment', 'desc' => 'Kulit sehat & bercahaya',  'img' => 'facial.jpg', 'label' => 'Foto facial'],
    ['name' => 'Massage Therapy',  'desc' => 'Rileks tubuh & pikiran',   'img' => 'massage.jpg', 'label' => 'Foto pijat'],
    ['name' => 'Body Treatment',   'desc' => 'Peremajaan kulit tubuh',   'img' => 'body.jpg', 'label' => 'Foto body scrub'],
    ['name' => 'Nail Care',        'desc' => 'Elegan & modern',          'img' => 'nail.jpg', 'label' => 'Foto nail care'],
];

// price dalam rupiah (angka saja), 0 = tampil "Rp [HARGA]"
$treatments = [
    ['name' => 'Hydra Facial',         'price' => 599000, 'desc' => 'Pembersihan mendalam & hidrasi', 'img' => 'treat-hydra.jpg'],
    ['name' => 'Aromatherapy Massage', 'price' => 399000, 'desc' => 'Lepas stres & relaksasi',        'img' => 'treat-aroma.jpg'],
    ['name' => 'Gold Glow Treatment',  'price' => 999000, 'desc' => 'Mencerahkan & meremajakan',      'img' => 'treat-gold.jpg'],
    ['name' => 'Manicure & Pedicure',  'price' => 299000, 'desc' => 'Perawatan kuku lengkap',         'img' => 'treat-mani.jpg'],
];

$whyUs = [
    ['icon' => 'leaf',    'title' => 'Perawatan Personal', 'desc' => 'Disesuaikan dengan jenis kulit & kebutuhanmu'],
    ['icon' => 'sparkle', 'title' => 'Produk Premium',     'desc' => 'Aman, alami, dan efektif'],
    ['icon' => 'shield',  'title' => 'Higienis & Aman',    'desc' => 'Ruang bersih dan nyaman'],
    ['icon' => 'lotus',   'title' => 'Suasana Relaksasi',  'desc' => 'Dirancang untuk ketenanganmu'],
];


$packages = [
    ['name' => 'Essentials',    'price' => 1299000, 'badge' => '',           'img' => 'pkg-essentials.jpg', 'items' => ['Signature Facial', 'Aroma Massage ([00] menit)', 'Complimentary Drink']],
    ['name' => 'Renew & Relax', 'price' => 2899000, 'badge' => 'Populer',    'img' => 'pkg-renew.jpg',      'items' => ['Full Body Massage', 'Facial Treatment', 'Foot Therapy', 'Herbal Tea']],
    ['name' => 'Luxury Escape', 'price' => 3999000, 'badge' => 'Best Value', 'img' => 'pkg-luxury.jpg',     'items' => ['Full Body Massage', 'Gold Facial', 'Manicure & Pedicure', 'Refreshments']],
];

// Artikel di section "Tips Kecantikan & Wellness"
$posts = [
    ['title' => '5 Manfaat Facial Rutin untuk Kulit Sehat',      'date' => '[Tanggal]', 'img' => 'blog-1.jpg', 'url' => '#'],
    ['title' => 'Aromaterapi: Cara Alami Melepas Stres',          'date' => '[Tanggal]', 'img' => 'blog-2.jpg', 'url' => '#'],
    ['title' => 'Merawat Kuku agar Tetap Sehat dan Cantik',       'date' => '[Tanggal]', 'img' => 'blog-3.jpg', 'url' => '#'],
];

// Testimoni cadangan. Jika di database sudah ada rating bintang 4-5 dengan komentar,
// testimoni diambil dari database (rating customer lewat QR di struk).
$defaultTestimonials = [
    ['name' => '[Nama Klien]', 'rating' => 5, 'text' => 'Terapisnya ramah dan profesional. Pulang dari Aruna rasanya badan jadi ringan lagi.'],
    ['name' => '[Nama Klien]', 'rating' => 5, 'text' => 'Tempatnya bersih dan tenang. Facial-nya bikin kulit terasa lebih lembap.'],
    ['name' => '[Nama Klien]', 'rating' => 5, 'text' => 'Booking lewat website gampang, langsung dikonfirmasi lewat WhatsApp.'],
];
