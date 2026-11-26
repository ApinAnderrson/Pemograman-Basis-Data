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

Project ini memakai PHP native tanpa framework. Setiap fitur punya satu file PHP di folder `api/` yang menerima request dari JavaScript dan mengembalikan JSON.

```
index.php              Halaman utama (HTML) aplikasi
config.php             Pengaturan koneksi database
api/                   Satu file PHP untuk setiap fitur
  auth.php             Login, logout, ganti password
  bookings.php         Booking, check in, check out, status
  customers.php        Data pelanggan dan riwayatnya
  services.php         Layanan spa
  categories.php       Kategori layanan
  rooms.php            Ruangan
  therapists.php       Data therapist
  therapist_schedules.php  Jadwal kerja therapist
  therapist_leaves.php Cuti therapist
  therapist.php        Portal therapist (jadwal, booking, rating, performa saya)
  transactions.php     Pembayaran dan transaksi manual
  ratings.php          Rating, termasuk form rating publik lewat QR
  dashboard.php        Ringkasan dashboard owner
  reports.php          Laporan revenue, transaksi, kinerja therapist
  export.php           Export laporan ke PDF dan Excel
  users.php            Akun user
  notifications.php    Notifikasi
  audit_logs.php       Riwayat aktivitas
  settings.php         Pengaturan reCAPTCHA dan pajak
includes/
  init.php             Di-include oleh semua file api/
  koneksi.php          Koneksi PDO ke MySQL
  functions.php        Fungsi bantu (query, response JSON, audit log, notifikasi)
  validation.php       Validasi input form
  auth.php             Session dan cek hak akses
  queries.php          Query booking dan transaksi yang dipakai di beberapa file
assets/
  css/                 Style tambahan
  js/                  JavaScript (api.js, router.js, components/, pages/)
  img/                 Gambar
database/smpdb.sql     Skema dan data contoh
vendor/                Dompdf dan PhpSpreadsheet untuk export
```

Di JavaScript, `api.get('/bookings/5')` otomatis memanggil `api/bookings.php?id=5`, dan `api.post('/bookings/5/checkin')` memanggil `api/bookings.php?id=5&action=checkin`.

Untuk pengembangan dengan PHP CLI, jalankan `php -S localhost:8000` dari folder project.

Ekspor PDF dan XLSX menggunakan Dompdf dan PhpSpreadsheet yang sudah disertakan. Tidak perlu menjalankan Composer. Aktifkan ekstensi `pdo_mysql`, `mbstring`, `gd`, `zip`, dan ekstensi XML jika belum tersedia. Ekstensi `curl` diperlukan saat reCAPTCHA diaktifkan. Tampilan memakai CDN untuk Tailwind, Chart.js, QRCode.js, dan Tom Select.

Pembayaran booking dengan beberapa layanan menjumlahkan harga semua layanan yang tercantum pada booking.

QR rating memakai alamat aplikasi saat kode dibuat. Agar pelanggan bisa membukanya dari ponsel, buka aplikasi melalui alamat yang juga bisa diakses ponsel dan buat QR dari halaman booking tersebut.
