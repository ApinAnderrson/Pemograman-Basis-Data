-- Jalankan file ini HANYA jika database smpdb sudah ada sebelumnya
-- (sebelum website Aruna digabung). Untuk instalasi baru cukup impor smpdb.sql.

-- Booking dari website tidak dibuat oleh user admin, jadi created_by boleh kosong.
ALTER TABLE `bookings` MODIFY `created_by` int(11) UNSIGNED DEFAULT NULL;

-- Layanan Aruna supaya muncul di form booking website.
-- Lewati bagian ini jika layanan sudah diisi sendiri lewat menu Layanan di admin.
INSERT INTO `categories` (`name`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
  ('Facial', 'Perawatan wajah', 1, NOW(), NOW()),
  ('Body & Nail', 'Perawatan tubuh dan kuku', 1, NOW(), NOW()),
  ('Paket', 'Paket spa Aruna', 1, NOW(), NOW());

INSERT INTO `services` (`name`, `category_id`, `duration_minutes`, `price`, `is_active`, `created_at`, `updated_at`) VALUES
  ('Hydra Facial', (SELECT id FROM categories WHERE name = 'Facial' LIMIT 1), 60, 599000, 1, NOW(), NOW()),
  ('Aromatherapy Massage', (SELECT id FROM categories WHERE name = 'Pijat' LIMIT 1), 90, 399000, 1, NOW(), NOW()),
  ('Gold Glow Treatment', (SELECT id FROM categories WHERE name = 'Facial' LIMIT 1), 90, 999000, 1, NOW(), NOW()),
  ('Manicure & Pedicure', (SELECT id FROM categories WHERE name = 'Body & Nail' LIMIT 1), 60, 299000, 1, NOW(), NOW()),
  ('Paket Essentials', (SELECT id FROM categories WHERE name = 'Paket' LIMIT 1), 120, 1299000, 1, NOW(), NOW()),
  ('Paket Renew & Relax', (SELECT id FROM categories WHERE name = 'Paket' LIMIT 1), 180, 2899000, 1, NOW(), NOW()),
  ('Paket Luxury Escape', (SELECT id FROM categories WHERE name = 'Paket' LIMIT 1), 240, 3999000, 1, NOW(), NOW());
