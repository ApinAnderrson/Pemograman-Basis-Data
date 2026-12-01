# Aruna Beauty & Spa · Website + Sistem Monitoring Spa

Satu project PHP native (PHP 8.2+, PDO MySQL/MariaDB, Tailwind CSS) yang berisi dua bagian:

- **Website / company profile** (`index.php`) untuk pengunjung. Form booking di website langsung masuk ke database sistem spa.
- **Panel admin** (`admin/`) untuk Owner, Staff, dan Terapis: booking, customer, layanan, terapis, transaksi, laporan.

## Instalasi di XAMPP

1. Ekstrak folder project ke `C:\xampp\htdocs\`, misalnya `C:\xampp\htdocs\aruna-spa`.
2. Dari XAMPP Control Panel, jalankan **Apache** dan **MySQL**.
3. Buka [phpMyAdmin](http://localhost/phpmyadmin/), buat database kosong bernama `smpdb`, lalu impor `database/smpdb.sql`.
4. Sesuaikan `config/database.php` jika pengaturan MySQL berbeda (host, port, nama database, user, password).
5. Buka website di `http://localhost/aruna-spa/` dan panel admin di `http://localhost/aruna-spa/admin/` (atau klik ikon orang di navbar website).

| Peran | Username demo | Password demo |
| --- | --- | --- |
| Owner | `owner` | `owner123` |
| Staff | `staff` | `staff123` |
| Therapist | `therapist` | `therapist123` |

Akun di tabel berlaku untuk database demo. reCAPTCHA dinonaktifkan pada database demo.

## Menggunakan database lama

Jika database `smpdb` sudah ada dari sebelum website digabung, jalankan `database/update_booking_website.sql` sekali. File ini membuat kolom `bookings.created_by` boleh kosong (booking dari website tidak dibuat oleh user admin) dan menambahkan layanan Aruna. Untuk instalasi baru cukup impor `smpdb.sql`.

## Alur booking dari website

1. Pengunjung mengisi form di section **Booking** (nama, nomor WhatsApp, layanan, tanggal, jam, catatan).
2. `booking.php` memeriksa isian, lalu menyimpan ke database:
   - customer dicari berdasarkan nomor WhatsApp (`0812...`, `62812...`, dan `+62812...` dianggap sama); kalau belum ada, customer baru dibuat;
   - booking baru dibuat dengan status **Pending**, sumber **Website**, dan jam selesai dihitung dari durasi layanan;
   - semua Owner dan Staff mendapat notifikasi **Booking Online Baru**.
3. Pengunjung diarahkan ke WhatsApp admin dengan pesan berisi kode booking.
4. Di panel admin, staff membuka booking tersebut, memilih terapis dan ruangan lewat **Edit**, lalu menekan **Confirm**. Booking tidak bisa dikonfirmasi atau di-check-in sebelum terapis dipilih.

Pilihan layanan di form website diambil dari tabel `services` (menu **Layanan** di admin). Nama layanan yang sama dengan kartu di website (misalnya `Hydra Facial`, `Paket Essentials`) otomatis terpilih saat pengunjung menekan tombol booking di kartu tersebut. Isi lain di website (teks, harga di kartu, foto, nomor WhatsApp) diubah di `config/website.php`. Testimoni diambil dari rating bintang 4-5 yang ada komentarnya, dengan testimoni di `config/website.php` sebagai cadangan.

## Struktur project

```
index.php                 Website / company profile Aruna
booking.php               Menerima form booking website -> simpan ke database
rating.php                Form rating customer (dari QR code di struk, tanpa login)

admin/                    Panel admin sistem spa
  index.php               Arahkan ke login atau dashboard sesuai peran
  login.php, logout.php, change_password.php
  dashboard.php
  bookings.php, booking_form.php, booking_detail.php, booking_print.php
  customers.php, customer_form.php, customer_detail.php
  services.php, service_form.php, categories.php, category_form.php
  rooms.php, room_form.php
  therapists.php, therapist_form.php, therapist_detail.php, therapist_schedule.php
  transactions.php, transaction_detail.php, transaction_manual.php
  users.php, user_form.php
  report_revenue.php, report_transactions.php, report_therapist.php, export.php
  audit_logs.php, settings.php, notifications.php
  my_schedule.php, my_bookings.php, my_ratings.php, my_performance.php   (portal terapis)
  layout/                 header.php, menu.php, footer.php untuk halaman admin

config/
  database.php            Koneksi MySQL
  website.php             Konten website (nama brand, WA, harga di kartu, paket, artikel)
includes/
  init.php                Di-include di baris pertama setiap halaman
  koneksi.php             Koneksi PDO
  functions.php           Fungsi bantu (query, redirect, pesan flash, CSRF, format rupiah/tanggal)
  validation.php          Validasi input form
  auth.php                Session dan cek hak akses
  queries.php             Query booking dan transaksi yang dipakai di beberapa halaman
  website_helpers.php     Ikon SVG dan foto/placeholder untuk website
assets/
  css/custom.css          Style panel admin
  css/animations.css      Animasi website
  js/main.js              Animasi, slider, menu mobile, dan kirim form booking website
  img/, videos/           Foto dan video
database/
  smpdb.sql               Skema dan data contoh
  update_booking_website.sql   Update untuk database lama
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

Pembayaran booking dengan beberapa layanan menjumlahkan harga semua layanan yang tercantum pada booking.

QR rating memakai alamat aplikasi saat kode dibuat. Agar pelanggan bisa membukanya dari ponsel, buka aplikasi melalui alamat yang juga bisa diakses ponsel dan buat QR dari halaman booking tersebut.
