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

| Path | Isi |
| --- | --- |
| `public/index.php` | Titik masuk untuk tampilan, routing API, dan pemeriksaan hak akses |
| `app/routes.php` | Daftar endpoint dan peran yang diizinkan |
| `app/Controllers/Api/` | Logika tiap fitur |
| `app/Models/` | Akses data dan aturan tiap tabel |
| `app/Core/` | PDO, request dan response, serta validasi |
| `app/Views/spa.php` dan `public/assets/` | Tampilan dan JavaScript |
| `database/smpdb.sql` | Skema dan data contoh |

Apache bisa diarahkan langsung ke `public/` untuk konfigurasi virtual host. Untuk pengembangan dengan PHP CLI, jalankan `php -S localhost:8000 -t public` dari folder project.

Ekspor PDF dan XLSX menggunakan Dompdf dan PhpSpreadsheet yang sudah disertakan. Tidak perlu menjalankan Composer. Aktifkan ekstensi `pdo_mysql`, `mbstring`, `gd`, `zip`, dan ekstensi XML jika belum tersedia. Ekstensi `curl` diperlukan saat reCAPTCHA diaktifkan. Tampilan memakai CDN untuk Tailwind, Chart.js, QRCode.js, dan Tom Select.

Pembayaran booking dengan beberapa layanan menjumlahkan harga semua layanan yang tercantum pada booking.

QR rating memakai alamat aplikasi saat kode dibuat. Agar pelanggan bisa membukanya dari ponsel, buka aplikasi melalui alamat yang juga bisa diakses ponsel dan buat QR dari halaman booking tersebut.
