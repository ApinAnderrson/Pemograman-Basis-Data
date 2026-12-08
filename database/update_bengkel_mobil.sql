-- Jalankan file ini HANYA jika kamu sudah mengimpor database bengkel_rc (versi mobil-mobilan)
-- dan ingin tetap memakai data yang sudah ada. Untuk instalasi baru cukup impor bengkel_mobil.sql.
-- Setelah menjalankan file ini, ubah nama database di config/database.php menjadi 'bengkel_rc'
-- (atau ganti nama database-nya menjadi bengkel_mobil).

ALTER TABLE `orders`
  ADD `plate_number` varchar(15) DEFAULT NULL COMMENT 'Plat nomor kendaraan, misal B 1234 ABC' AFTER `unit_name`,
  ADD KEY `plate_number` (`plate_number`);

-- Layanan, kategori, dan stall mobil-mobilan tidak dihapus otomatis.
-- Ubah atau nonaktifkan lewat panel admin (menu Layanan, Kategori, dan Stall Servis).
