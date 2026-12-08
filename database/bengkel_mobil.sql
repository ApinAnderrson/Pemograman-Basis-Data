-- Database Sistem Bengkel Mobil (Prima Motor) untuk instalasi baru.
-- Buat database kosong (misalnya bengkel_mobil) di phpMyAdmin, pilih, lalu impor file ini.
SET NAMES utf8mb4;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

CREATE TABLE `audit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(11) UNSIGNED DEFAULT NULL,
  `user_name` varchar(100) DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `table_name` varchar(100) NOT NULL,
  `record_id` int(11) UNSIGNED DEFAULT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_values`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `orders` (
  `id` int(11) UNSIGNED NOT NULL,
  `order_code` varchar(20) NOT NULL,
  `customer_id` int(11) UNSIGNED NOT NULL,
  `mechanic_id` int(11) UNSIGNED DEFAULT NULL,
  `workbench_id` int(11) UNSIGNED DEFAULT NULL,
  `service_id` int(11) UNSIGNED DEFAULT NULL,
  `unit_name` varchar(150) DEFAULT NULL COMMENT 'Kendaraan yang diservis: merk, tipe, tahun',
  `plate_number` varchar(15) DEFAULT NULL COMMENT 'Plat nomor kendaraan, misal B 1234 ABC',
  `status` enum('pending','confirmed','in_progress','awaiting_payment','completed','cancelled','no_show') DEFAULT 'pending',
  `order_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time DEFAULT NULL,
  `source` enum('walk_in','whatsapp','phone','online') NOT NULL DEFAULT 'walk_in',
  `notes` text DEFAULT NULL,
  `checked_in_at` datetime DEFAULT NULL,
  `checked_out_at` datetime DEFAULT NULL,
  `created_by` int(11) UNSIGNED DEFAULT NULL,
  `updated_by` int(11) UNSIGNED DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `order_services` (
  `id` int(11) UNSIGNED NOT NULL,
  `order_id` int(11) UNSIGNED NOT NULL,
  `service_id` int(11) UNSIGNED NOT NULL,
  `created_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `categories` (
  `id` int(11) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `customers` (
  `id` int(11) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `total_visits` int(11) UNSIGNED NOT NULL DEFAULT 0,
  `loyalty_points` int(11) UNSIGNED NOT NULL DEFAULT 0,
  `is_member` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `notifications` (
  `id` int(11) UNSIGNED NOT NULL,
  `user_id` int(11) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `type` enum('order','schedule','payment','system','rating') NOT NULL DEFAULT 'system',
  `reference_id` int(11) UNSIGNED DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `ratings` (
  `id` int(11) UNSIGNED NOT NULL,
  `order_id` int(11) UNSIGNED NOT NULL,
  `customer_id` int(11) UNSIGNED NOT NULL,
  `mechanic_id` int(11) UNSIGNED NOT NULL,
  `rating` tinyint(1) UNSIGNED NOT NULL,
  `comment` text DEFAULT NULL,
  `rated_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `workbenches` (
  `id` int(11) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `services` (
  `id` int(11) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `category_id` int(11) UNSIGNED NOT NULL,
  `description` text DEFAULT NULL,
  `duration_minutes` int(11) UNSIGNED NOT NULL DEFAULT 60,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `settings` (
  `id` int(11) UNSIGNED NOT NULL,
  `key` varchar(100) NOT NULL,
  `value` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `mechanics` (
  `id` int(11) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `specialty` varchar(200) DEFAULT NULL,
  `commission_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `status` enum('active','inactive','on_leave') NOT NULL DEFAULT 'active',
  `avatar_path` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `mechanic_leaves` (
  `id` int(11) UNSIGNED NOT NULL,
  `mechanic_id` int(11) UNSIGNED NOT NULL,
  `leave_date` date NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `created_by` int(11) UNSIGNED NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `mechanic_schedules` (
  `id` int(11) UNSIGNED NOT NULL,
  `mechanic_id` int(11) UNSIGNED NOT NULL,
  `day_of_week` tinyint(1) UNSIGNED NOT NULL COMMENT '0=Sunday, 1=Monday...6=Saturday',
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `transactions` (
  `id` int(11) UNSIGNED NOT NULL,
  `transaction_code` varchar(20) NOT NULL,
  `order_id` int(11) UNSIGNED DEFAULT NULL,
  `customer_id` int(11) UNSIGNED NOT NULL,
  `staff_id` int(11) UNSIGNED NOT NULL,
  `mechanic_id` int(11) UNSIGNED DEFAULT NULL,
  `service_id` int(11) UNSIGNED NOT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(12,2) DEFAULT NULL,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `payment_method` enum('cash','transfer','qris','card','other') NOT NULL DEFAULT 'cash',
  `payment_status` enum('paid','unpaid','refunded') NOT NULL DEFAULT 'unpaid',
  `commission_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `net_revenue` decimal(12,2) NOT NULL DEFAULT 0.00,
  `paid_at` datetime DEFAULT NULL,
  `created_by` int(11) UNSIGNED NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `users` (
  `id` int(11) UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('owner','staff','mechanic') NOT NULL DEFAULT 'staff',
  `mechanic_id` int(11) UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `action` (`action`),
  ADD KEY `table_name` (`table_name`),
  ADD KEY `created_at` (`created_at`);

ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_code` (`order_code`),
  ADD KEY `orders_created_by_foreign` (`created_by`),
  ADD KEY `orders_updated_by_foreign` (`updated_by`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `mechanic_id` (`mechanic_id`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `status` (`status`),
  ADD KEY `order_date` (`order_date`),
  ADD KEY `source` (`source`),
  ADD KEY `plate_number` (`plate_number`);

ALTER TABLE `order_services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_services_service_id_foreign` (`service_id`),
  ADD KEY `order_id_service_id` (`order_id`,`service_id`);

ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `phone` (`phone`),
  ADD KEY `name` (`name`),
  ADD KEY `is_member` (`is_member`);

ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `is_read` (`is_read`),
  ADD KEY `type` (`type`);

ALTER TABLE `ratings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_id` (`order_id`),
  ADD KEY `ratings_customer_id_foreign` (`customer_id`),
  ADD KEY `mechanic_id` (`mechanic_id`),
  ADD KEY `rating` (`rating`);

ALTER TABLE `workbenches`
  ADD PRIMARY KEY (`id`),
  ADD KEY `status` (`status`);

ALTER TABLE `services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `is_active` (`is_active`);

ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `key` (`key`);

ALTER TABLE `mechanics`
  ADD PRIMARY KEY (`id`),
  ADD KEY `status` (`status`),
  ADD KEY `name` (`name`);

ALTER TABLE `mechanic_leaves`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `mechanic_id_leave_date` (`mechanic_id`,`leave_date`),
  ADD KEY `mechanic_leaves_created_by_foreign` (`created_by`),
  ADD KEY `mechanic_id` (`mechanic_id`),
  ADD KEY `leave_date` (`leave_date`);

ALTER TABLE `mechanic_schedules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `mechanic_id_day_of_week` (`mechanic_id`,`day_of_week`),
  ADD KEY `mechanic_id` (`mechanic_id`),
  ADD KEY `day_of_week` (`day_of_week`);

ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `transaction_code` (`transaction_code`),
  ADD KEY `transactions_service_id_foreign` (`service_id`),
  ADD KEY `transactions_created_by_foreign` (`created_by`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `staff_id` (`staff_id`),
  ADD KEY `mechanic_id` (`mechanic_id`),
  ADD KEY `payment_status` (`payment_status`);

ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `users_mechanic_id_foreign` (`mechanic_id`),
  ADD KEY `role` (`role`),
  ADD KEY `is_active` (`is_active`);

ALTER TABLE `audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `orders`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `order_services`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `categories`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `customers`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `notifications`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `ratings`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `workbenches`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `services`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `settings`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `mechanics`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `mechanic_leaves`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `mechanic_schedules`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `transactions`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `users`
  MODIFY `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `orders`
  ADD CONSTRAINT `orders_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `orders_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `orders_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`),
  ADD CONSTRAINT `orders_mechanic_id_foreign` FOREIGN KEY (`mechanic_id`) REFERENCES `mechanics` (`id`) ON DELETE SET NULL ON UPDATE SET NULL,
  ADD CONSTRAINT `orders_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE SET NULL;

ALTER TABLE `order_services`
  ADD CONSTRAINT `order_services_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `order_services_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`);

ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `ratings`
  ADD CONSTRAINT `ratings_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `ratings_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `ratings_mechanic_id_foreign` FOREIGN KEY (`mechanic_id`) REFERENCES `mechanics` (`id`);

ALTER TABLE `services`
  ADD CONSTRAINT `services_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

ALTER TABLE `mechanic_leaves`
  ADD CONSTRAINT `mechanic_leaves_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `mechanic_leaves_mechanic_id_foreign` FOREIGN KEY (`mechanic_id`) REFERENCES `mechanics` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `mechanic_schedules`
  ADD CONSTRAINT `mechanic_schedules_mechanic_id_foreign` FOREIGN KEY (`mechanic_id`) REFERENCES `mechanics` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `transactions_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `transactions_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`),
  ADD CONSTRAINT `transactions_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `transactions_mechanic_id_foreign` FOREIGN KEY (`mechanic_id`) REFERENCES `mechanics` (`id`) ON DELETE SET NULL ON UPDATE SET NULL;

ALTER TABLE `users`
  ADD CONSTRAINT `users_mechanic_id_foreign` FOREIGN KEY (`mechanic_id`) REFERENCES `mechanics` (`id`) ON DELETE SET NULL ON UPDATE SET NULL;

-- Data contoh (demo).
INSERT INTO `settings` (`key`, `value`) VALUES
  ('recaptcha_enabled', '0'), ('recaptcha_site_key', ''), ('recaptcha_secret_key', ''),
  ('tax_enabled', '0'), ('tax_rate', '0'), ('tax_label', 'Pajak'), ('default_commission_rate', '0');
INSERT INTO `categories` (`id`, `name`, `description`, `is_active`) VALUES
  (1, 'Servis Berkala', 'Ganti oli, servis rutin, dan tune up', 1),
  (2, 'Mesin & Kelistrikan', 'Diagnosa mesin, aki, dan sistem kelistrikan', 1),
  (3, 'Kaki-kaki & Rem', 'Rem, suspensi, spooring, dan balancing', 1),
  (4, 'AC Mobil', 'Servis dan perbaikan AC', 1),
  (5, 'Body & Cat', 'Ketok, dempul, dan cat ulang', 1),
  (6, 'Paket', 'Paket servis hemat', 1);
INSERT INTO `services` (`id`, `name`, `category_id`, `description`, `duration_minutes`, `price`, `is_active`) VALUES
  (1, 'Ganti Oli Mesin', 1, 'Ganti oli dan filter oli (jasa, belum termasuk oli)', 30, 50000.00, 1),
  (2, 'Servis Berkala 10.000 km', 1, 'Cek dan setel 30 titik sesuai jadwal servis pabrik', 120, 350000.00, 1),
  (3, 'Tune Up Mesin', 1, 'Bersihkan throttle body, injektor, busi, dan filter udara', 90, 300000.00, 1),
  (4, 'Scan & Diagnosa OBD', 2, 'Cek kerusakan dengan scanner dan lampu check engine', 30, 100000.00, 1),
  (5, 'Perbaikan Kelistrikan & Aki', 2, 'Cek aki, alternator, starter, dan kabel', 60, 150000.00, 1),
  (6, 'Ganti Kampas Rem', 3, 'Ganti kampas rem depan atau belakang (jasa)', 60, 120000.00, 1),
  (7, 'Spooring & Balancing', 3, 'Atur sudut roda dan balancing 4 ban', 60, 200000.00, 1),
  (8, 'Servis Kaki-kaki', 3, 'Cek dan ganti shockbreaker, tie rod, ball joint (jasa)', 180, 350000.00, 1),
  (9, 'Servis AC Mobil', 4, 'Cuci evaporator, cek kebocoran, isi freon', 120, 350000.00, 1),
  (10, 'Ketok & Dempul Penyok', 5, 'Perbaikan penyok ringan per panel', 240, 400000.00, 1),
  (11, 'Cat Ulang per Panel', 5, 'Cat ulang satu panel body, warna disamakan', 300, 750000.00, 1),
  (12, 'Paket Servis Lengkap', 6, 'Servis berkala, tune up, cek kaki-kaki, dan scan OBD', 240, 750000.00, 1),
  (13, 'Paket Mudik Aman', 6, 'Ganti oli, cek rem, aki, ban, dan AC sebelum perjalanan jauh', 150, 450000.00, 1),
  (14, 'Paket AC Dingin', 6, 'Servis AC lengkap plus ganti filter kabin', 150, 450000.00, 1);
INSERT INTO `workbenches` (`id`, `name`, `status`) VALUES
  (1, 'Stall 1 - Servis Cepat', 'active'),
  (2, 'Stall 2 - Lift Mesin & Kaki-kaki', 'active'),
  (3, 'Stall 3 - Spooring & Balancing', 'active'),
  (4, 'Ruang Cat', 'active');
INSERT INTO `mechanics` (`id`, `name`, `phone`, `specialty`, `commission_rate`, `status`) VALUES
  (1, 'Mekanik Demo', '081200000001', 'Mesin, kelistrikan, AC', 20.00, 'active');
INSERT INTO `customers` (`id`, `name`, `phone`, `is_member`) VALUES (1, 'Pelanggan Demo', '081200000002', 0);
INSERT INTO `users` (`username`, `email`, `password`, `full_name`, `role`, `mechanic_id`, `is_active`) VALUES
  ('owner', 'owner@bengkel.example', '$2y$10$oO0b3SONBzGoduagjsnohOf3tKCbMuRFjDXICUpsM15BPTUE4XsiK', 'Owner Demo', 'owner', NULL, 1),
  ('staff', 'staff@bengkel.example', '$2y$10$kowgTpBLZeJTogH2nrD2ouCAFBccVBjlxGqrQyeruRfGAQKs4IhK6', 'Staff Demo', 'staff', NULL, 1),
  ('mekanik', 'mekanik@bengkel.example', '$2y$10$jJwtJN9ukxzPgouIbM1BMek6t8n6c7q8GOC.o2e/lPpyCG7hbHi36', 'Mekanik Demo', 'mechanic', 1, 1);
