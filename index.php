<?php
// Halaman depan: company profile Aruna Beauty & Spa.
// Form booking di bawah dikirim ke booking.php dan langsung masuk ke database sistem spa.
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/config/website.php';
require_once __DIR__ . '/includes/website_helpers.php';

$waLink = 'https://wa.me/' . $site['whatsapp'];

// Pilihan layanan untuk form booking, dikelompokkan per kategori
$bookingServices = fetch_all(
    'SELECT services.id, services.name, services.duration_minutes, services.price, categories.name AS category_name
     FROM services
     LEFT JOIN categories ON categories.id = services.category_id
     WHERE services.deleted_at IS NULL AND services.is_active = 1
     ORDER BY categories.name, services.name'
);
$serviceGroups = [];
foreach ($bookingServices as $service) {
    $serviceGroups[$service['category_name'] ?? 'Lainnya'][] = $service;
}

// Testimoni dari rating customer (bintang 4-5 yang ada komentarnya)
$testimonials = fetch_all(
    'SELECT customers.name, ratings.rating, ratings.comment AS text
     FROM ratings
     LEFT JOIN customers ON customers.id = ratings.customer_id
     WHERE ratings.rating >= 4 AND ratings.comment IS NOT NULL AND ratings.comment != \'\'
     ORDER BY ratings.rated_at DESC
     LIMIT 3'
);
if (count($testimonials) < 3) {
    $testimonials = array_merge($testimonials, array_slice($defaultTestimonials, 0, 3 - count($testimonials)));
}

$bookingStatus = get_param('booking');
?>
<!doctype html>
<html lang="id" class="scroll-smooth">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($site['title']) ?></title>
  <meta name="description" content="<?= e($site['desc']) ?>">

  <!-- Penanda JS aktif (dipakai CSS animasi) -->
  <script>document.documentElement.classList.add('js');</script>

  <!-- Font -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;1,400;1,500&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">

  <!-- Tailwind (CDN untuk development — lihat README untuk versi production) -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            cream:    '#F7F2EC',
            sand:     '#EFE6DA',
            linen:    '#F1E9DF',
            clay:     '#8B5E3C',
            cocoa:    '#4A3426',
            espresso: '#2A211C',
            muted:    '#6B5D53',
            line:     '#DCCDBB',
          },
          fontFamily: {
            serif: ['"Playfair Display"', 'Georgia', 'serif'],
            sans:  ['"DM Sans"', 'system-ui', 'sans-serif'],
          },
          boxShadow: { soft: '0 18px 40px rgba(74,52,38,.12)' },
        },
      },
    };
  </script>
  <link rel="stylesheet" href="assets/css/animations.css">
</head>
<body class="bg-cream font-sans text-espresso antialiased overflow-x-hidden">

<!-- ================= TOP BAR ================= -->
<div class="hero-in bg-espresso text-[#EFE6DA] text-xs tracking-wider" data-from="down">
  <div class="max-w-7xl mx-auto px-5 md:px-8 flex flex-wrap items-center justify-between gap-3 min-h-10">
    <span>SELF CARE HARI INI, HIDUP LEBIH CERAH ESOK HARI</span>
    <a href="#booking" class="inline-flex items-center gap-1.5 py-2 hover:text-white">BOOKING SEKARANG <?= icon('arrow', 'w-3.5 h-3.5') ?></a>
  </div>
</div>

<!-- ================= NAVBAR ================= -->
<header id="navbar" class="sticky top-0 z-40 bg-cream/90 backdrop-blur transition-shadow">
  <div class="hero-in max-w-7xl mx-auto px-5 md:px-8 flex items-center justify-between gap-6 h-20" data-from="down" data-delay="100">
    <a href="#beranda" class="flex flex-col leading-none">
      <span class="font-serif text-[28px] tracking-wider"><?= e($site['name']) ?></span>
      <span class="text-[10px] tracking-[.32em] text-muted mt-1"><?= e($site['tagline']) ?></span>
    </a>

    <nav aria-label="Menu utama" class="hidden lg:flex gap-8 text-sm">
      <?php foreach (['beranda' => 'Beranda', 'layanan' => 'Layanan', 'paket' => 'Paket', 'tentang' => 'Tentang', 'kontak' => 'Kontak'] as $id => $label): ?>
        <a href="#<?= $id ?>" data-nav="<?= $id ?>" class="nav-link py-3 border-b-[1.5px] border-transparent hover:text-clay transition-colors"><?= $label ?></a>
      <?php endforeach; ?>
    </nav>

    <div class="flex items-center gap-1.5">
      <button class="hidden sm:inline-flex w-11 h-11 items-center justify-center rounded-full hover:bg-sand" aria-label="Cari"><?= icon('search') ?></button>
      <a href="admin/login.php" class="hidden sm:inline-flex w-11 h-11 items-center justify-center rounded-full hover:bg-sand" aria-label="Login staff" title="Login staff"><?= icon('user') ?></a>
      <a href="#booking" class="hidden sm:inline-flex items-center gap-2.5 bg-espresso text-cream px-5 h-11 rounded-lg text-sm font-medium hover:bg-cocoa hover:-translate-y-0.5 transition">
        <?= icon('calendar', 'w-4 h-4') ?> Book Now
      </a>
      <button id="menuBtn" class="lg:hidden inline-flex w-11 h-11 items-center justify-center rounded-full hover:bg-sand" aria-label="Buka menu" aria-expanded="false" aria-controls="mobileMenu"><?= icon('menu', 'w-6 h-6') ?></button>
    </div>
  </div>

  <!-- Menu mobile -->
  <nav id="mobileMenu" aria-label="Menu mobile" class="lg:hidden hidden border-t border-line bg-cream">
    <div class="px-5 py-4 flex flex-col">
      <?php foreach (['beranda' => 'Beranda', 'layanan' => 'Layanan', 'paket' => 'Paket', 'tentang' => 'Tentang', 'kontak' => 'Kontak'] as $id => $label): ?>
        <a href="#<?= $id ?>" class="py-3 border-b border-line/60"><?= $label ?></a>
      <?php endforeach; ?>
      <a href="#booking" class="mt-4 inline-flex justify-center items-center gap-2 bg-espresso text-cream h-12 rounded-lg font-medium">Book Now</a>
    </div>
  </nav>
</header>

<main>

<!-- ================= HERO ================= -->
<section id="beranda" class="pt-6 pb-20">
  <div class="max-w-7xl mx-auto px-5 md:px-8 grid lg:grid-cols-2 gap-14 items-center">
    <div>
      <p class="hero-in text-xs tracking-[.18em] uppercase text-clay" data-from="up" data-delay="200">Beauty · Wellness · Self Care</p>
      <h1 class="hero-in font-serif text-[52px] sm:text-7xl xl:text-[88px] leading-[1.02] mt-5" data-from="up" data-delay="350">
        Rileks.<br>Bersinar.<br><em class="text-clay">Jadi Dirimu.</em>
      </h1>
      <p class="hero-in text-muted text-[17px] leading-relaxed max-w-md mt-6" data-from="up" data-delay="550"><?= e($site['desc']) ?></p>

      <div class="hero-in flex flex-wrap items-center gap-5 mt-8" data-from="up" data-delay="700">
        <a href="#booking" class="inline-flex items-center gap-2.5 bg-espresso text-cream px-6 h-12 rounded-lg text-sm font-medium hover:bg-cocoa hover:-translate-y-0.5 transition">
          Book Appointment <?= icon('arrow', 'w-4 h-4') ?>
        </a>
        <a href="#cerita" class="inline-flex items-center gap-3 text-sm font-medium group">
          <span class="w-11 h-11 rounded-full border border-espresso inline-flex items-center justify-center group-hover:bg-espresso group-hover:text-cream transition"><?= icon('play', 'w-3.5 h-3.5') ?></span>
          Tonton Cerita Kami
        </a>
      </div>

      <div class="hero-in flex items-center gap-3.5 mt-11" data-from="up" data-delay="850">
        <div class="flex">
          <span class="w-11 h-11 rounded-full bg-[#D9C3AB] border-[3px] border-cream"></span>
          <span class="w-11 h-11 rounded-full bg-[#C4A88C] border-[3px] border-cream -ml-3"></span>
          <span class="w-11 h-11 rounded-full bg-[#A98A6E] border-[3px] border-cream -ml-3"></span>
        </div>
        <div>
          <div class="font-serif text-2xl font-semibold"><?= $stats[0]['value'] . e($stats[0]['suffix']) ?></div>
          <div class="text-muted text-sm">Klien Bahagia</div>
        </div>
      </div>
    </div>

    <!-- Slider hero -->
    <div class="flex gap-5 items-stretch">
      <div class="relative flex-1 min-w-0">
        <div class="hero-in relative h-[460px] sm:h-[560px] rounded-t-[300px] rounded-b-3xl overflow-hidden" data-from="arch" data-delay="300">
          <?php foreach ($heroSlides as $i => $s): ?>
            <div class="hero-slide absolute inset-0 <?= $i === 0 ? 'active' : '' ?>" data-slide="<?= $i ?>">
              <?= img($s['img'], $s['label'], '', ['#D9C3AB', '#CBB197', '#BFA285'][$i % 3]) ?>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="hero-in absolute -left-4 sm:-left-7 bottom-9" data-from="zoom" data-delay="1050">
          <div class="animate-float flex items-center gap-3.5 bg-white px-4 py-3.5 rounded-2xl shadow-soft">
            <span class="w-10 h-10 rounded-full bg-linen text-clay inline-flex items-center justify-center"><?= icon('leaf') ?></span>
            <span class="text-xs font-semibold tracking-wider leading-snug">NATURAL &amp;<br>SKIN SAFE</span>
          </div>
        </div>
      </div>

      <div class="hidden md:flex flex-col items-center gap-3.5 w-[76px]">
        <div class="hero-in text-center mb-1.5" data-from="right" data-delay="600">
          <div id="slideNum" class="font-serif text-2xl">01</div>
          <div class="text-muted text-xs">/ <?= str_pad((string) count($heroSlides), 2, '0', STR_PAD_LEFT) ?></div>
        </div>
        <?php foreach ($heroSlides as $i => $s): ?>
          <button class="hero-in thumb w-[76px] h-[76px] rounded-xl overflow-hidden ring-2 ring-offset-2 ring-offset-cream transition <?= $i === 0 ? 'ring-clay' : 'ring-transparent' ?>"
                  data-from="right" data-delay="<?= 700 + $i * 100 ?>" data-go="<?= $i ?>" aria-label="Tampilkan slide <?= $i + 1 ?>">
            <?= img($s['img'], '', '', ['#D9C3AB', '#CBB197', '#BFA285'][$i % 3]) ?>
          </button>
        <?php endforeach; ?>
        <button id="nextSlide" class="hero-in w-11 h-11 rounded-full border border-line inline-flex items-center justify-center hover:bg-espresso hover:text-cream transition"
                data-from="right" data-delay="1000" aria-label="Slide berikutnya"><?= icon('plus', 'w-4 h-4') ?></button>
      </div>
    </div>
  </div>
</section>

<!-- ================= FEATURE STRIP ================= -->
<section class="bg-sand">
  <div class="max-w-7xl mx-auto px-5 md:px-8 py-7 grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
    <?php foreach ($features as $i => $f): ?>
      <div class="flex items-center gap-3.5" data-animate="fade-up" data-delay="<?= $i * 120 ?>">
        <span class="text-clay"><?= icon($f['icon'], 'w-8 h-8') ?></span>
        <div><div class="font-semibold text-sm"><?= e($f['title']) ?></div><div class="text-muted text-xs"><?= e($f['desc']) ?></div></div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- ================= ABOUT ================= -->
<section id="tentang" class="py-24">
  <div class="max-w-7xl mx-auto px-5 md:px-8 grid md:grid-cols-2 lg:grid-cols-3 gap-12 items-center">
    <div class="h-[400px] rounded-2xl overflow-hidden" data-animate="fade-left"><?= img('interior-01.jpg', 'Foto interior spa', '', '#DCC8B2') ?></div>
    <div data-animate="fade-up" data-delay="120">
      <p class="text-xs tracking-[.18em] uppercase text-clay">Tentang Kami</p>
      <h2 class="font-serif text-4xl leading-tight mt-3.5">Lebih dari Sekadar<br><em class="text-clay">Pengalaman Spa</em></h2>
      <p class="text-muted leading-relaxed mt-5 mb-7">Di Aruna, kami percaya kecantikan adalah bentuk merawat diri. Terapis ahli, produk premium, dan suasana yang tenang kami hadirkan agar kamu tampil baik, merasa baik, dan menjadi versi dirimu yang paling percaya diri.</p>
      <a href="#layanan" class="inline-flex items-center gap-2.5 bg-espresso text-cream px-6 h-12 rounded-lg text-sm font-medium hover:bg-cocoa transition">Selengkapnya <?= icon('arrow', 'w-4 h-4') ?></a>
    </div>
    <div class="grid grid-cols-2 gap-x-6 gap-y-7 md:col-span-2 lg:col-span-1 lg:border-l border-line lg:pl-8" data-animate="fade-right" data-delay="240">
      <?php foreach ($stats as $s): ?>
        <div>
          <div class="font-serif text-[38px]"><span data-count="<?= (int) $s['value'] ?>">0</span><?= e($s['suffix']) ?></div>
          <div class="text-muted text-sm mt-1"><?= e($s['label']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ================= SERVICES ================= -->
<section id="layanan" class="pb-24">
  <div class="max-w-7xl mx-auto px-5 md:px-8">
    <div class="flex flex-wrap items-end justify-between gap-4 mb-8" data-animate="fade-up">
      <div><h2 class="font-serif text-4xl">Jelajahi Layanan Kami</h2><p class="text-muted mt-2">Kecantikan. Relaksasi. Peremajaan.</p></div>
      <a href="#layanan" class="inline-flex items-center gap-1.5 text-sm hover:text-clay">Lihat Semua <?= icon('arrow', 'w-3.5 h-3.5') ?></a>
    </div>
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
      <?php foreach ($services as $i => $s): ?>
        <article class="group bg-white rounded-2xl overflow-hidden hover:-translate-y-1.5 hover:shadow-soft transition duration-300" data-animate="fade-up" data-delay="<?= $i * 120 ?>">
          <div class="h-60 overflow-hidden"><div class="h-full group-hover:scale-105 transition duration-700"><?= img($s['img'], $s['label'], '', ['#E2CFBA', '#D6BEA4', '#CDB296', '#E0CAB3'][$i % 4]) ?></div></div>
          <div class="p-5 flex items-center justify-between gap-3">
            <div><h3 class="font-semibold"><?= e($s['name']) ?></h3><p class="text-muted text-sm mt-1"><?= e($s['desc']) ?></p></div>
            <a href="#booking" data-service="<?= e($s['name']) ?>" class="w-11 h-11 shrink-0 rounded-full border border-line inline-flex items-center justify-center group-hover:bg-espresso group-hover:text-cream transition" aria-label="Booking <?= e($s['name']) ?>"><?= icon('arrow', 'w-4 h-4') ?></a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ================= VIDEO BANNER ================= -->
<section id="cerita" class="pb-24">
  <div class="max-w-7xl mx-auto px-5 md:px-8">
    <div class="rounded-3xl overflow-hidden bg-cocoa text-cream grid md:grid-cols-2 min-h-[380px]" data-animate="zoom">
      <div class="p-10 md:p-14 flex flex-col justify-center">
        <h2 class="font-serif text-4xl md:text-5xl leading-tight">Lebih Tenang,<br>Lebih Bersinar</h2>
        <p class="text-[#E3D5C4] leading-relaxed max-w-sm mt-4 mb-7">Masuki dunia relaksasi dan peremajaan, dirancang agar kamu tampil dan merasa terbaik setiap hari.</p>
        <div><a href="#booking" class="inline-flex items-center gap-2.5 bg-white text-espresso px-6 h-12 rounded-lg text-sm font-medium hover:-translate-y-0.5 transition">Book Your Session <?= icon('arrow', 'w-4 h-4') ?></a></div>
      </div>
      <div class="relative min-h-[300px]">
        <?= img('banner-video.jpg', 'Foto/video suasana spa', '', '#6B4E3A') ?>
        <!-- Ganti href dengan link YouTube/Instagram video brand -->
        <a href="#" class="animate-pulse-ring absolute inset-0 m-auto w-[76px] h-[76px] rounded-full bg-white text-espresso inline-flex items-center justify-center" aria-label="Putar video"><?= icon('play', 'w-6 h-6') ?></a>
        <div class="absolute right-8 top-1/2 -translate-y-1/2 flex flex-col gap-3.5 text-xs tracking-[.3em] text-[#F1E7DB] text-right"><span>RELAX</span><span>RENEW</span><span>REFRESH</span></div>
      </div>
    </div>
  </div>
</section>

<!-- ================= POPULAR TREATMENTS ================= -->
<section class="pb-24">
  <div class="max-w-7xl mx-auto px-5 md:px-8">
    <div class="flex flex-wrap items-end justify-between gap-4 mb-8" data-animate="fade-up">
      <div><h2 class="font-serif text-4xl">Perawatan Terpopuler</h2><p class="text-muted mt-2">Disukai klien kami. Terbukti hasilnya.</p></div>
      <a href="#layanan" class="inline-flex items-center gap-1.5 text-sm hover:text-clay">Lihat Semua <?= icon('arrow', 'w-3.5 h-3.5') ?></a>
    </div>
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
      <?php foreach ($treatments as $i => $t): ?>
        <article class="group bg-white rounded-2xl overflow-hidden hover:-translate-y-1.5 hover:shadow-soft transition duration-300" data-animate="fade-up" data-delay="<?= $i * 120 ?>">
          <div class="h-48 overflow-hidden"><div class="h-full group-hover:scale-105 transition duration-700"><?= img($t['img'], 'Foto ' . $t['name'], '', ['#E4D2BE', '#D8C0A6', '#CFB59A', '#E0CBB5'][$i % 4]) ?></div></div>
          <div class="p-5">
            <h3 class="font-semibold"><?= e($t['name']) ?></h3>
            <div class="flex items-center justify-between gap-2 mt-2.5">
              <span class="font-serif text-xl text-clay"><?= harga($t['price']) ?></span>
              <a href="#booking" data-service="<?= e($t['name']) ?>" class="w-11 h-11 rounded-full border border-line inline-flex items-center justify-center group-hover:bg-espresso group-hover:text-cream transition" aria-label="Booking <?= e($t['name']) ?>"><?= icon('arrow', 'w-4 h-4') ?></a>
            </div>
            <p class="text-muted text-xs mt-1.5"><?= e($t['desc']) ?></p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ================= NATURAL CARE ================= -->
<section class="pb-24">
  <div class="max-w-7xl mx-auto px-5 md:px-8 grid md:grid-cols-2 gap-5">
    <div class="min-h-[320px] rounded-3xl overflow-hidden" data-animate="fade-left"><?= img('natural.jpg', 'Foto close-up wajah dengan daun', '', '#D3BBA0') ?></div>
    <div class="rounded-3xl bg-[#EADCCB] p-10 md:p-12 flex flex-col justify-center" data-animate="fade-right" data-delay="120">
      <h2 class="font-serif text-3xl md:text-4xl leading-tight tracking-wide">NATURAL CARE<br>REAL RESULTS</h2>
      <p class="text-muted leading-relaxed mt-4 mb-6 max-w-sm">Kami menggunakan produk premium yang ramah kulit untuk hasil yang terlihat dan tahan lama.</p>
      <div><a href="#paket" class="inline-flex items-center gap-2.5 bg-espresso text-cream px-6 h-12 rounded-lg text-sm font-medium hover:bg-cocoa transition">Lihat Produk Kami <?= icon('arrow', 'w-4 h-4') ?></a></div>
      <div class="flex flex-wrap gap-5 mt-8 text-sm text-cocoa">
        <span class="inline-flex items-center gap-2"><?= icon('shield', 'w-[18px] h-[18px]') ?>Paraben Free</span>
        <span class="inline-flex items-center gap-2"><?= icon('heart', 'w-[18px] h-[18px]') ?>Cruelty Free</span>
        <span class="inline-flex items-center gap-2"><?= icon('leaf', 'w-[18px] h-[18px]') ?>Dermatologist Tested</span>
      </div>
    </div>
  </div>
</section>

<!-- ================= WHY US ================= -->
<section class="pb-24">
  <div class="max-w-7xl mx-auto px-5 md:px-8">
    <div class="mb-8" data-animate="fade-up"><h2 class="font-serif text-4xl">Kenapa Memilih Aruna?</h2><p class="text-muted mt-2">Karena kamu layak mendapatkan yang terbaik.</p></div>
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
      <?php foreach ($whyUs as $i => $w): ?>
        <div class="bg-linen rounded-2xl p-6 flex gap-4 items-start hover:-translate-y-1.5 hover:shadow-soft transition duration-300" data-animate="fade-up" data-delay="<?= $i * 120 ?>">
          <span class="w-12 h-12 shrink-0 rounded-xl bg-white text-clay inline-flex items-center justify-center"><?= icon($w['icon'], 'w-6 h-6') ?></span>
          <div><h3 class="font-semibold text-[15px]"><?= e($w['title']) ?></h3><p class="text-muted text-sm leading-snug mt-1.5"><?= e($w['desc']) ?></p></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ================= SPECIAL OFFER ================= -->
<section class="pb-24">
  <div class="max-w-7xl mx-auto px-5 md:px-8">
    <div class="rounded-3xl overflow-hidden bg-[#5A4030] text-cream grid md:grid-cols-2 min-h-[340px]" data-animate="zoom">
      <div class="p-10 md:p-14 flex flex-col justify-center">
        <p class="text-sm tracking-[.14em] text-[#E3D5C4]">PENAWARAN SPESIAL</p>
        <h2 class="font-serif text-4xl md:text-5xl leading-tight mt-3">Diskon <?= e($site['promo']) ?><br>Kunjungan Pertama</h2>
        <p class="text-[#E3D5C4] leading-relaxed mt-4 mb-7 max-w-sm">Rasakan perawatan kecantikan dan spa premium dengan harga spesial.</p>
        <div><a href="#booking" class="inline-flex items-center gap-2.5 bg-white text-espresso px-6 h-12 rounded-lg text-sm font-medium hover:-translate-y-0.5 transition">Klaim Promo <?= icon('arrow', 'w-4 h-4') ?></a></div>
      </div>
      <div class="min-h-[280px]"><?= img('promo.jpg', 'Foto klien berbaring saat pijat', '', '#7A5A44') ?></div>
    </div>
  </div>
</section>

<!-- ================= TESTIMONIALS ================= -->
<section class="pb-24">
  <div class="max-w-7xl mx-auto px-5 md:px-8">
    <div class="mb-8" data-animate="fade-up"><h2 class="font-serif text-4xl">Kata Klien Kami</h2><p class="text-muted mt-2">Orang nyata. Hasil nyata.</p></div>
    <div class="grid md:grid-cols-3 gap-6">
      <?php foreach ($testimonials as $i => $t): ?>
        <figure class="bg-white rounded-2xl p-7 flex flex-col gap-5" data-animate="fade-up" data-delay="<?= $i * 120 ?>">
          <blockquote class="text-cocoa leading-relaxed">“<?= e($t['text']) ?>”</blockquote>
          <figcaption class="flex items-center gap-3 mt-auto">
            <span class="w-11 h-11 rounded-full bg-[#D9C3AB]"></span>
            <span>
              <span class="block font-semibold text-sm"><?= e($t['name']) ?></span>
              <span class="text-clay text-sm tracking-[2px]" aria-label="Rating <?= (int) $t['rating'] ?> dari 5"><?= str_repeat('★', (int) $t['rating']) ?></span>
            </span>
          </figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ================= PACKAGES ================= -->
<section id="paket" class="pb-24">
  <div class="max-w-7xl mx-auto px-5 md:px-8">
    <div class="mb-8" data-animate="fade-up"><h2 class="font-serif text-4xl">Paket Spa Kami</h2><p class="text-muted mt-2">Pengalaman pilihan untuk relaksasi maksimal.</p></div>
    <div class="grid md:grid-cols-3 gap-6">
      <?php foreach ($packages as $i => $p): ?>
        <article class="group relative bg-white rounded-2xl overflow-hidden flex flex-col hover:-translate-y-1.5 hover:shadow-soft transition duration-300" data-animate="fade-up" data-delay="<?= $i * 120 ?>">
          <?php if ($p['badge']): ?>
            <span class="absolute top-3.5 z-10 text-xs font-semibold px-3 py-1.5 rounded-full <?= $i === 2 ? 'right-3.5 bg-espresso text-cream' : 'left-3.5 bg-white text-espresso' ?>"><?= e($p['badge']) ?></span>
          <?php endif; ?>
          <div class="h-52 overflow-hidden"><div class="h-full group-hover:scale-105 transition duration-700"><?= img($p['img'], 'Foto paket ' . $p['name'], '', ['#E2CFBA', '#D6BEA4', '#CDB296'][$i % 3]) ?></div></div>
          <div class="p-6 flex flex-col flex-1">
            <h3 class="font-semibold text-lg"><?= e($p['name']) ?></h3>
            <div class="font-serif text-3xl mt-1.5"><?= harga($p['price']) ?></div>
            <ul class="text-muted text-sm leading-8 list-disc pl-5 mt-4 mb-6">
              <?php foreach ($p['items'] as $it): ?><li><?= e($it) ?></li><?php endforeach; ?>
            </ul>
            <a href="#booking" data-service="Paket <?= e($p['name']) ?>" class="mt-auto inline-flex justify-center items-center gap-2.5 bg-espresso text-cream h-12 rounded-lg text-sm font-medium hover:bg-cocoa transition">Book Now <?= icon('arrow', 'w-4 h-4') ?></a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ================= BOOKING ================= -->
<section id="booking" class="pb-24 scroll-mt-24">
  <div class="max-w-7xl mx-auto px-5 md:px-8">
    <div class="rounded-3xl overflow-hidden bg-[#3D2B20] text-cream grid lg:grid-cols-2" data-animate="zoom">
      <div class="p-10 md:p-14 flex flex-col justify-center">
        <h2 class="font-serif text-4xl md:text-[46px] leading-tight">Self Care Bukan Kemewahan,<br><em>Tapi Kebutuhan.</em></h2>
        <p class="text-[#E3D5C4] mt-4">Ambil jeda. Kamu layak mendapatkannya. Isi form di samping, tim kami akan konfirmasi via WhatsApp.</p>
        <p class="text-[#E3D5C4] text-sm mt-6"><?= e($site['hours']) ?></p>
      </div>

      <form id="bookingForm" action="booking.php" method="post" class="bg-cream text-espresso m-3 lg:m-4 rounded-2xl p-7 md:p-9 grid sm:grid-cols-2 gap-4" novalidate>
        <?= csrf_field() ?>
        <!-- honeypot anti-spam: biarkan kosong -->
        <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">

        <label class="flex flex-col gap-1.5 text-sm font-medium sm:col-span-2">Nama lengkap
          <input name="name" required maxlength="80" class="h-12 rounded-lg border border-line bg-white px-4 font-normal focus:outline-none focus:ring-2 focus:ring-clay" placeholder="Nama kamu">
        </label>
        <label class="flex flex-col gap-1.5 text-sm font-medium">No. WhatsApp
          <input name="phone" required inputmode="tel" maxlength="20" class="h-12 rounded-lg border border-line bg-white px-4 font-normal focus:outline-none focus:ring-2 focus:ring-clay" placeholder="08xxxxxxxxxx">
        </label>
        <label class="flex flex-col gap-1.5 text-sm font-medium">Layanan
          <select name="service_id" id="serviceSelect" required class="h-12 rounded-lg border border-line bg-white px-3 font-normal focus:outline-none focus:ring-2 focus:ring-clay">
            <option value="">Pilih layanan</option>
            <?php foreach ($serviceGroups as $category => $items): ?>
              <optgroup label="<?= e($category) ?>">
                <?php foreach ($items as $service): ?>
                  <option value="<?= $service['id'] ?>"><?= e($service['name']) ?></option>
                <?php endforeach; ?>
              </optgroup>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="flex flex-col gap-1.5 text-sm font-medium">Tanggal
          <input type="date" name="date" required min="<?= date('Y-m-d') ?>" class="h-12 rounded-lg border border-line bg-white px-4 font-normal focus:outline-none focus:ring-2 focus:ring-clay">
        </label>
        <label class="flex flex-col gap-1.5 text-sm font-medium">Jam
          <input type="time" name="time" required min="10:00" max="20:00" class="h-12 rounded-lg border border-line bg-white px-4 font-normal focus:outline-none focus:ring-2 focus:ring-clay">
        </label>
        <label class="flex flex-col gap-1.5 text-sm font-medium sm:col-span-2">Catatan (opsional)
          <textarea name="note" rows="3" maxlength="500" class="rounded-lg border border-line bg-white px-4 py-3 font-normal focus:outline-none focus:ring-2 focus:ring-clay" placeholder="Misal: kulit sensitif, ingin terapis perempuan"></textarea>
        </label>

        <?php if ($bookingStatus === 'success'): ?>
          <div id="formMsg" class="sm:col-span-2 text-sm rounded-lg px-4 py-3 bg-[#E4EFE2] text-[#2F5A2B]" role="status">Booking terkirim! Tim kami akan menghubungi kamu lewat WhatsApp.</div>
        <?php elseif ($bookingStatus === 'error'): ?>
          <div id="formMsg" class="sm:col-span-2 text-sm rounded-lg px-4 py-3 bg-[#F6E1DC] text-[#8A2E1F]" role="status">Booking gagal dikirim. Periksa kembali isian form.</div>
        <?php else: ?>
          <div id="formMsg" class="sm:col-span-2 text-sm hidden" role="status" aria-live="polite"></div>
        <?php endif; ?>

        <button type="submit" class="sm:col-span-2 inline-flex justify-center items-center gap-2.5 bg-espresso text-cream h-12 rounded-lg font-medium hover:bg-cocoa transition disabled:opacity-60">
          <span class="btn-label">Kirim Booking</span> <?= icon('arrow', 'w-4 h-4') ?>
        </button>
      </form>
    </div>
  </div>
</section>

<!-- ================= BLOG ================= -->
<section id="blog" class="pb-24">
  <div class="max-w-7xl mx-auto px-5 md:px-8">
    <div class="mb-8" data-animate="fade-up"><h2 class="font-serif text-4xl">Tips Kecantikan &amp; Wellness</h2><p class="text-muted mt-2">Inspirasi untuk dirimu yang lebih sehat dan bahagia.</p></div>
    <div class="grid md:grid-cols-3 gap-6">
      <?php foreach ($posts as $i => $p): ?>
        <a href="<?= e($p['url']) ?>" class="group block bg-white rounded-2xl overflow-hidden hover:-translate-y-1.5 hover:shadow-soft transition duration-300" data-animate="fade-up" data-delay="<?= $i * 120 ?>">
          <div class="h-52 overflow-hidden"><div class="h-full group-hover:scale-105 transition duration-700"><?= img($p['img'], 'Foto artikel', '', ['#E4D2BE', '#D8C0A6', '#E0CBB5'][$i % 3]) ?></div></div>
          <div class="p-5"><h3 class="font-semibold leading-snug group-hover:text-clay transition-colors"><?= e($p['title']) ?></h3><p class="text-muted text-xs mt-2"><?= e($p['date']) ?></p></div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

</main>

<!-- ================= FOOTER ================= -->
<footer id="kontak" class="bg-sand pt-16 pb-7">
  <div class="max-w-7xl mx-auto px-5 md:px-8">
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-10" data-animate="fade-up">
      <div>
        <div class="font-serif text-[26px] tracking-wider"><?= e($site['name']) ?></div>
        <div class="text-[10px] tracking-[.32em] text-muted mt-1"><?= e($site['tagline']) ?></div>
        <p class="text-muted text-sm leading-relaxed my-4">Beauty. Wellness. Self Care.<br>Karena dirimu yang bahagia adalah dirimu yang paling cantik.</p>
        <p class="text-muted text-sm leading-relaxed mb-4"><?= e($site['address']) ?><br><?= e($site['hours']) ?></p>
        <div class="flex gap-1.5">
          <a href="<?= e($site['instagram']) ?>" target="_blank" rel="noopener" class="w-11 h-11 rounded-full border border-line inline-flex items-center justify-center hover:bg-espresso hover:text-cream transition" aria-label="Instagram"><?= icon('instagram', 'w-[18px] h-[18px]') ?></a>
          <a href="<?= e($site['tiktok']) ?>" target="_blank" rel="noopener" class="w-11 h-11 rounded-full border border-line inline-flex items-center justify-center hover:bg-espresso hover:text-cream transition" aria-label="TikTok"><?= icon('tiktok', 'w-[18px] h-[18px]') ?></a>
          <a href="<?= e($waLink) ?>" target="_blank" rel="noopener" class="w-11 h-11 rounded-full border border-line inline-flex items-center justify-center hover:bg-espresso hover:text-cream transition" aria-label="WhatsApp"><?= icon('whatsapp', 'w-[18px] h-[18px]') ?></a>
        </div>
      </div>
      <?php
      $footerCols = [
          'Layanan'    => ['Facial Treatment' => '#layanan', 'Massage Therapy' => '#layanan', 'Body Treatment' => '#layanan', 'Nail Care' => '#layanan', 'Paket' => '#paket'],
          'Perusahaan' => ['Tentang Kami' => '#tentang', 'Tim Kami' => '#tentang', 'Blog' => '#blog', 'Kontak' => '#kontak', 'Karier' => '#kontak'],
          'Bantuan'    => ['FAQ' => '#kontak', 'Booking' => '#booking', 'Pembatalan' => '#kontak', 'Kebijakan Privasi' => '#kontak', 'Syarat Layanan' => '#kontak'],
      ];
      foreach ($footerCols as $title => $links): ?>
        <nav aria-label="<?= e($title) ?>">
          <h4 class="font-semibold text-sm mb-3.5"><?= e($title) ?></h4>
          <ul class="text-sm">
            <?php foreach ($links as $label => $href): ?><li><a href="<?= $href ?>" class="block py-1.5 hover:text-clay transition-colors"><?= e($label) ?></a></li><?php endforeach; ?>
          </ul>
        </nav>
      <?php endforeach; ?>
    </div>
    <div class="flex flex-wrap justify-between gap-3 border-t border-line mt-12 pt-6 text-xs text-muted">
      <span>© <?= date('Y') ?> <?= e(ucfirst(strtolower($site['name']))) ?> Beauty &amp; Spa. All rights reserved.</span>
      <span class="tracking-[.14em] text-espresso">A BRIGHTER YOU, EVERYDAY.</span>
    </div>
  </div>
</footer>

<!-- Tombol WhatsApp melayang -->
<a href="<?= e($waLink) ?>" target="_blank" rel="noopener" class="fixed right-5 bottom-5 z-40 w-14 h-14 rounded-full bg-espresso text-cream inline-flex items-center justify-center shadow-soft hover:bg-cocoa transition" aria-label="Chat WhatsApp"><?= icon('whatsapp', 'w-6 h-6') ?></a>

<script src="assets/js/main.js"></script>
</body>
</html>
