# Garasi Mini RC · Bengkel Mobil-Mobilan (Website + Sistem Bengkel)

Satu project PHP native (PHP 8.2+, PDO MySQL/MariaDB, Tailwind CSS) untuk bengkel servis mobil-mobilan (RC, Tamiya/Mini 4WD, diecast), berisi dua bagian:

- **Website / company profile** (`index.php`) untuk pelanggan. Form order servis di website langsung masuk ke database sistem bengkel.
- **Panel admin** (`admin/`) untuk Owner, Staff, dan Mekanik: order servis, customer, layanan, mekanik, meja kerja, transaksi, laporan.

## Instalasi di XAMPP

1. Ekstrak folder project ke `C:\xampp\htdocs\`, misalnya `C:\xampp\htdocs\bengkel-rc`.
2. Dari XAMPP Control Panel, jalankan **Apache** dan **MySQL**.
3. Buka [phpMyAdmin](http://localhost/phpmyadmin/), buat database kosong bernama `bengkel_rc`, lalu impor `database/bengkel_rc.sql`.
4. Sesuaikan `config/database.php` jika pengaturan MySQL berbeda (host, port, nama database, user, password). Default XAMPP: port `3306`, user `root`, password kosong.
5. Buka website di `http://localhost/bengkel-rc/` dan panel admin di `http://localhost/bengkel-rc/admin/` (atau klik ikon orang di navbar website).

| Peran | Username demo | Password demo |
| --- | --- | --- |
| Owner | `owner` | `owner123` |
| Staff | `staff` | `staff123` |
| Mekanik | `mekanik` | `mekanik123` |

Nama bengkel diatur di `includes/init.php` (`APP_NAME`) dan `config/website.php`.

## Istilah di aplikasi

| Di aplikasi | Tabel database | Keterangan |
| --- | --- | --- |
| Order servis | `orders`, `order_services` | Satu order = satu unit mobil-mobilan yang diservis (kolom `unit_name`) |
| Mekanik | `mechanics`, `mechanic_schedules` | Orang yang mengerjakan servis, punya akun login peran `mechanic` |
| Meja kerja | `workbenches` | Tempat unit dikerjakan (meja elektronik, meja cat, dll.) |
| Layanan | `services`, `categories` | Jenis servis beserta durasi dan harga |

Alur status order: **Menunggu** → **Dikonfirmasi** (unit diterima di bengkel) → **Dikerjakan** (mekanik mulai) → **Menunggu Bayar** (selesai dikerjakan) → **Selesai** (sudah dibayar dan diambil).

## Alur order dari website

1. Pelanggan mengisi form di section **Order** (nama, nomor WhatsApp, unit mobil-mobilan, layanan, tanggal, jam, keluhan).
2. `order.php` memeriksa isian, lalu menyimpan ke database:
   - customer dicari berdasarkan nomor WhatsApp (`0812...`, `62812...`, dan `+62812...` dianggap sama); kalau belum ada, customer baru dibuat;
   - order baru dibuat dengan status **Menunggu**, sumber **Website**, dan jam selesai dihitung dari durasi layanan;
   - semua Owner dan Staff mendapat notifikasi **Order Online Baru**.
3. Pelanggan diarahkan ke WhatsApp bengkel dengan pesan berisi kode order.
4. Di panel admin, staff membuka order tersebut, memilih mekanik dan meja kerja lewat **Edit**, lalu menekan **Konfirmasi**. Order tidak bisa dikonfirmasi atau diterima unitnya sebelum mekanik dipilih.

Pilihan layanan di form website diambil dari tabel `services` (menu **Layanan** di admin). Kartu di website yang namanya sama dengan layanan (misalnya `Ganti Dinamo`, `Cek & Diagnosa`) otomatis memilih layanan itu saat tombol order di kartu ditekan. Isi lain di website (teks, harga di kartu, nomor WhatsApp) diubah di `config/website.php`. Foto ditaruh di `assets/img/` dengan nama file yang tertulis di `config/website.php`; selama foto belum ada, website menampilkan kotak placeholder berisi keterangan foto yang dibutuhkan. Testimoni diambil dari rating bintang 4-5 yang ada komentarnya.

## Struktur project

```
index.php                 Website / company profile bengkel
order.php                 Menerima form order website -> simpan ke database
rating.php                Form rating customer (dari QR code di struk, tanpa login)

admin/                    Panel admin sistem bengkel
  index.php               Arahkan ke login atau dashboard sesuai peran
  login.php, logout.php, change_password.php
  dashboard.php
  orders.php, order_form.php, order_detail.php, order_print.php
  customers.php, customer_form.php, customer_detail.php
  services.php, service_form.php, categories.php, category_form.php
  workbenches.php, workbench_form.php
  mechanics.php, mechanic_form.php, mechanic_detail.php, mechanic_schedule.php
  transactions.php, transaction_detail.php, transaction_manual.php
  users.php, user_form.php
  report_revenue.php, report_transactions.php, report_mechanic.php, export.php
  audit_logs.php, settings.php, notifications.php
  my_schedule.php, my_orders.php, my_ratings.php, my_performance.php   (portal mekanik)
  layout/                 header.php, menu.php, footer.php untuk halaman admin

config/
  database.php            Koneksi MySQL
  website.php             Konten website (nama, WA, harga di kartu, paket, artikel)
includes/
  init.php                Di-include di baris pertama setiap halaman (nama bengkel: APP_NAME)
  koneksi.php             Koneksi PDO
  functions.php           Fungsi bantu (query, redirect, pesan flash, CSRF, format rupiah/tanggal)
  validation.php          Validasi input form
  auth.php                Session dan cek hak akses
  queries.php             Query order dan transaksi yang dipakai di beberapa halaman
  website_helpers.php     Ikon SVG dan foto/placeholder untuk website
assets/
  css/custom.css          Style panel admin
  css/animations.css      Animasi website
  js/main.js              Animasi, slider, menu mobile, dan kirim form order website
  img/                    Foto website
database/
  bengkel_rc.sql          Skema dan data contoh
vendor/                   Dompdf dan PhpSpreadsheet untuk export
```

Setiap halaman admin mengikuti pola yang sama:

```php
<?php
require_once __DIR__ . '/../includes/init.php';
require_login(['owner']);          // cek login dan peran

if (is_post()) { ... }             // proses form, lalu redirect

$data = fetch_all('SELECT ...');   // ambil data untuk ditampilkan

$title = 'Judul Halaman';
require __DIR__ . '/layout/header.php';
?>
<!-- HTML + Tailwind -->
<?php require __DIR__ . '/layout/footer.php'; ?>
```

Untuk pengembangan dengan PHP CLI, jalankan `php -S localhost:8000` dari folder project.

Ekspor PDF dan XLSX menggunakan Dompdf dan PhpSpreadsheet yang sudah disertakan. Tidak perlu menjalankan Composer. Aktifkan ekstensi `pdo_mysql`, `mbstring`, `gd`, `zip`, dan ekstensi XML jika belum tersedia. Ekstensi `curl` diperlukan saat reCAPTCHA diaktifkan. Tampilan memakai CDN untuk Tailwind, Google Fonts, Chart.js, dan QRCode.js.

Pembayaran order dengan beberapa layanan menjumlahkan harga semua layanan yang tercantum pada order.

QR rating memakai alamat aplikasi saat kode dibuat. Agar pelanggan bisa membukanya dari ponsel, buka aplikasi melalui alamat yang juga bisa diakses ponsel dan buat QR dari halaman order tersebut.
