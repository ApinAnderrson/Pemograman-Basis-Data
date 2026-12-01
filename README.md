# Sistem Monitoring Spa · PHP Native

Aplikasi menggunakan PHP 8.2+, PDO MySQL, session PHP, dan MySQL/MariaDB. Tampilan HTML, CSS, dan JavaScript serta menu Owner, Staff, dan Therapist mengikuti project awal.

## Instalasi di XAMPP

1. Ekstrak folder `spa-php-native` ke `C:\xampp\htdocs\`.
2. Dari XAMPP Control Panel, jalankan **Apache** dan **MySQL**.
3. Buka [phpMyAdmin](http://localhost/phpmyadmin/). Untuk instalasi demo, buat database kosong bernama `smpdb`, pilih database tersebut, lalu impor `database/smpdb.sql`.
4. Buka `config.php` jika pengaturan MySQL berbeda. Defaultnya `127.0.0.1:3306`, database `smpdb`, user `root`, dan password kosong. Jika MySQL kamu memakai port `3307`, ubah nilai port di file ini.
5. Buka [Sistem Monitoring Spa](http://localhost/spa-php-native/).

| Peran | Username demo | Password demo |
| --- | --- | --- |
| Owner | `owner` | `owner123` |
| Staff | `staff` | `staff123` |
| Therapist | `therapist` | `therapist123` |

Akun di tabel berlaku untuk database demo. Gunakan akun demo di komputer lokal. reCAPTCHA dinonaktifkan pada database demo.

## Menggunakan database lama

Arahkan `config.php` ke database spa lama yang sudah berisi tabel aplikasi. Akun, password, dan data lama dibaca dari database tersebut. Kalau kamu punya file SQL lama, impor file itu ke database kosong yang terpisah. Gunakan `database/smpdb.sql` hanya untuk instalasi demo baru.

## Struktur project

Project ini memakai PHP native tanpa framework. Setiap halaman adalah satu file PHP yang berisi HTML dengan Tailwind CSS. Data diambil langsung dengan query PDO di bagian atas file, dan form dikirim dengan `<form method="post">` ke halaman yang sama. JavaScript hanya dipakai sedikit di tag `<script>` (grafik Chart.js, hitung kembalian, QR code di struk).

```
index.php                 Arahkan ke login atau dashboard sesuai peran
login.php, logout.php     Masuk dan keluar
change_password.php       Ganti password
dashboard.php             Dashboard owner

bookings.php              Daftar booking
booking_form.php          Tambah / edit booking
booking_detail.php        Detail booking, check-in, check-out, ubah status
booking_print.php         Struk booking untuk printer thermal

customers.php, customer_form.php, customer_detail.php
services.php, service_form.php
categories.php, category_form.php
rooms.php, room_form.php
therapists.php, therapist_form.php, therapist_detail.php, therapist_schedule.php
transactions.php, transaction_detail.php
transaction_manual.php    Pembayaran booking atau transaksi manual
users.php, user_form.php

report_revenue.php, report_transactions.php, report_therapist.php
export.php                Export laporan ke PDF dan Excel
audit_logs.php, settings.php, notifications.php

my_schedule.php, my_bookings.php, my_ratings.php, my_performance.php   Portal terapis
rating.php                Form rating untuk customer (dari QR code di struk, tanpa login)

layout/
  header.php              <head>, sidebar, dan header (di-include di setiap halaman)
  menu.php                Menu sidebar sesuai peran
  footer.php              Penutup halaman
includes/
  init.php                Di-include di baris pertama setiap halaman
  koneksi.php             Koneksi PDO ke MySQL
  functions.php           Fungsi bantu (query, redirect, pesan flash, format rupiah/tanggal)
  validation.php          Validasi input form
  auth.php                Session dan cek hak akses
  queries.php             Query booking dan transaksi yang dipakai di beberapa halaman
assets/css, assets/img    Style tambahan dan gambar
database/smpdb.sql        Skema dan data contoh
vendor/                   Dompdf dan PhpSpreadsheet untuk export
```

Setiap halaman mengikuti pola yang sama:

```php
<?php
require_once __DIR__ . '/includes/init.php';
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

Ekspor PDF dan XLSX menggunakan Dompdf dan PhpSpreadsheet yang sudah disertakan. Tidak perlu menjalankan Composer. Aktifkan ekstensi `pdo_mysql`, `mbstring`, `gd`, `zip`, dan ekstensi XML jika belum tersedia. Ekstensi `curl` diperlukan saat reCAPTCHA diaktifkan. Tampilan memakai CDN untuk Tailwind, Chart.js, dan QRCode.js.

Pembayaran booking dengan beberapa layanan menjumlahkan harga semua layanan yang tercantum pada booking.

QR rating memakai alamat aplikasi saat kode dibuat. Agar pelanggan bisa membukanya dari ponsel, buka aplikasi melalui alamat yang juga bisa diakses ponsel dan buat QR dari halaman booking tersebut.
