-- ============================================================================
-- SendIn — Skema & Data Awal MariaDB (sendin_web.sql)
-- Untuk 12 halaman web SendIn (Portal Pembeli, Kurir, Admin UMKM).
-- Idempoten: aman dijalankan berulang kali, termasuk di database lama
-- (bagian "MIGRASI" menambah kolom delivery_note dan merapikan data lama).
-- ============================================================================
-- AKUN DEMO (password semua akun demo: demo123):
--   Demo Pembeli    : rina.wijaya@email.com
--   Demo Kurir      : budi.kurir@sendin.id
--   Demo Admin UMKM : admin@sendin.id
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';

-- 1. Pengguna (pembeli, kurir mitra, admin)
CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  phone VARCHAR(30) NOT NULL DEFAULT '',
  role ENUM('pembeli', 'kurir', 'admin') NOT NULL DEFAULT 'pembeli',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Kurir mitra & armada
CREATE TABLE IF NOT EXISTS couriers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  vehicle_name VARCHAR(100) NOT NULL,
  plate_number VARCHAR(30) NOT NULL,
  capacity_kg DECIMAL(6,2) NOT NULL DEFAULT 20.00,
  area VARCHAR(100) NOT NULL,
  lat DECIMAL(10,7) NOT NULL DEFAULT -7.7700000,
  lng DECIMAL(10,7) NOT NULL DEFAULT 110.3750000,
  is_online TINYINT(1) NOT NULL DEFAULT 1,
  status ENUM('tersedia', 'mengantar', 'nonaktif') NOT NULL DEFAULT 'tersedia',
  CONSTRAINT fk_couriers_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY uq_couriers_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Produk katalog UMKM
CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  store_name VARCHAR(120) NOT NULL,
  store_address VARCHAR(255) NOT NULL,
  store_lat DECIMAL(10,7) NOT NULL DEFAULT -7.7926000,
  store_lng DECIMAL(10,7) NOT NULL DEFAULT 110.3658000,
  category VARCHAR(60) NOT NULL,
  name VARCHAR(160) NOT NULL,
  description TEXT NULL,
  price INT UNSIGNED NOT NULL,
  weight_grams INT UNSIGNED NOT NULL DEFAULT 300,
  stock INT UNSIGNED NOT NULL DEFAULT 10,
  rating DECIMAL(2,1) NOT NULL DEFAULT 4.8,
  image_file VARCHAR(160) NOT NULL DEFAULT 'kopi-robusta.jpeg',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Parameter rumus tarif otomatis
CREATE TABLE IF NOT EXISTS tariff_rules (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  base_fee INT UNSIGNED NOT NULL DEFAULT 4300,
  per_km_fee INT UNSIGNED NOT NULL DEFAULT 2000,
  per_kg_fee INT UNSIGNED NOT NULL DEFAULT 1000,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Pesanan & pengiriman (bukti terima berupa FOTO saja; tanpa payment gateway/COD)
--    delivery_note = catatan lokasi dari pembeli, pod_note = catatan serah terima dari kurir
CREATE TABLE IF NOT EXISTS orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resi_code VARCHAR(40) NOT NULL UNIQUE,
  buyer_id INT UNSIGNED NOT NULL,
  courier_id INT UNSIGNED NULL,
  product_id INT UNSIGNED NOT NULL,
  qty INT UNSIGNED NOT NULL DEFAULT 1,
  weight_grams INT UNSIGNED NOT NULL,
  distance_km DECIMAL(6,2) NOT NULL DEFAULT 4.20,
  shipping_fee INT UNSIGNED NOT NULL,
  total_amount INT UNSIGNED NOT NULL,
  recipient_name VARCHAR(120) NOT NULL,
  recipient_phone VARCHAR(30) NOT NULL,
  delivery_address VARCHAR(255) NOT NULL,
  delivery_lat DECIMAL(10,7) NOT NULL DEFAULT -7.7595000,
  delivery_lng DECIMAL(10,7) NOT NULL DEFAULT 110.3765000,
  delivery_note VARCHAR(255) NULL DEFAULT NULL,
  status ENUM('menunggu', 'dijemput', 'menuju_alamat', 'selesai', 'dibatalkan', 'gagal') NOT NULL DEFAULT 'menunggu',
  eta_text VARCHAR(100) NOT NULL DEFAULT 'Hari ini, ± 25 – 35 menit',
  pod_photo_path VARCHAR(255) NULL DEFAULT NULL,
  pod_note VARCHAR(255) NULL DEFAULT NULL,
  pod_at DATETIME NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_buyer FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_orders_courier FOREIGN KEY (courier_id) REFERENCES couriers(id) ON DELETE SET NULL,
  CONSTRAINT fk_orders_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
  INDEX idx_orders_status (status),
  INDEX idx_orders_buyer (buyer_id),
  INDEX idx_orders_courier (courier_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Riwayat timeline status pengiriman
CREATE TABLE IF NOT EXISTS order_timeline (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  status_label VARCHAR(160) NOT NULL,
  description VARCHAR(255) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_timeline_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  INDEX idx_timeline_order (order_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- MIGRASI (aman untuk database baru maupun lama)
-- ============================================================================

-- Kolom catatan lokasi pembeli (terpisah dari catatan bukti terima kurir)
ALTER TABLE orders ADD COLUMN IF NOT EXISTS delivery_note VARCHAR(255) NULL DEFAULT NULL AFTER delivery_lng;

-- Pesanan aktif di database lama menyimpan catatan lokasi di pod_note: pindahkan ke delivery_note
UPDATE orders SET delivery_note = pod_note, pod_note = NULL
 WHERE delivery_note IS NULL AND pod_note IS NOT NULL
   AND status IN ('menunggu', 'dijemput', 'menuju_alamat');

-- Produk Lilin Aromaterapi (ID 6) dihapus dari katalog selama belum punya riwayat pesanan
DELETE FROM products
 WHERE id = 6 AND name = 'Lilin Aromaterapi Kayu Manis'
   AND NOT EXISTS (SELECT 1 FROM orders o WHERE o.product_id = 6);

-- ============================================================================
-- DATA AWAL (INSERT IGNORE: tidak menimpa data yang sudah ada)
-- ============================================================================

-- Pengguna (password demo123, hash bcrypt)
INSERT IGNORE INTO users (id, name, email, password_hash, phone, role) VALUES
  (1,  'Rina Wijaya',   'rina.wijaya@email.com', '$2y$10$RFXvcFhNEfPxTv3Ec.RYVuvZAmLdDnzH/NceNVYBKrBnszwSvHqx.', '0812-3456-7890', 'pembeli'),
  (2,  'Budi Santoso',  'budi.kurir@sendin.id',  '$2y$10$wcMy9qhB0hLaUMS12YyLiOtB.PiyaH1od0nSgg2YeDjSgY55lx59C', '0812-9000-1101', 'kurir'),
  (3,  'Admin SendIn',  'admin@sendin.id',       '$2y$10$tt.7VY/K8YSQBp4adUhWEOhLWrw/jZJK/3Uc/pnzE67xFMsbOhVle', '0811-2650-0001', 'admin'),
  (4,  'Dimas Pratama', 'dimas@email.com',       '$2y$10$RFXvcFhNEfPxTv3Ec.RYVuvZAmLdDnzH/NceNVYBKrBnszwSvHqx.', '0813-2244-9900', 'pembeli'),
  (5,  'Nadia Kusuma',  'nadia@email.com',       '$2y$10$RFXvcFhNEfPxTv3Ec.RYVuvZAmLdDnzH/NceNVYBKrBnszwSvHqx.', '0857-1122-3344', 'pembeli'),
  (6,  'Joko Kurir',    'joko.kurir@sendin.id',  '$2y$10$wcMy9qhB0hLaUMS12YyLiOtB.PiyaH1od0nSgg2YeDjSgY55lx59C', '0812-9000-1102', 'kurir'),
  (7,  'Bagas Kurir',   'bagas.kurir@sendin.id', '$2y$10$wcMy9qhB0hLaUMS12YyLiOtB.PiyaH1od0nSgg2YeDjSgY55lx59C', '0812-9000-1103', 'kurir'),
  (8,  'Tono Kurir',    'tono.kurir@sendin.id',  '$2y$10$wcMy9qhB0hLaUMS12YyLiOtB.PiyaH1od0nSgg2YeDjSgY55lx59C', '0812-9000-1104', 'kurir'),
  (9,  'Dian Kurir',    'dian.kurir@sendin.id',  '$2y$10$wcMy9qhB0hLaUMS12YyLiOtB.PiyaH1od0nSgg2YeDjSgY55lx59C', '0812-9000-1105', 'kurir'),
  (10, 'Rizal Kurir',   'rizal.kurir@sendin.id', '$2y$10$wcMy9qhB0hLaUMS12YyLiOtB.PiyaH1od0nSgg2YeDjSgY55lx59C', '0812-9000-1106', 'kurir');

-- Kurir mitra (6 armada DIY)
INSERT IGNORE INTO couriers (id, user_id, vehicle_name, plate_number, capacity_kg, area, lat, lng, is_online, status) VALUES
  (1, 2,  'Honda Vario',   'AB 4123 XY',  20.00, 'Sleman Selatan',  -7.7755000, 110.3712000, 1, 'mengantar'),
  (2, 6,  'Motor Matic',   'AB 3180 KL',  20.00, 'Sleman Utara',    -7.7310000, 110.3910000, 1, 'tersedia'),
  (3, 7,  'Motor Bebek',   'AB 2910 KD',  25.00, 'Kota Yogyakarta', -7.7895000, 110.3690000, 1, 'mengantar'),
  (4, 8,  'Motor Box',     'AB 5512 MN',  40.00, 'Kota Yogyakarta', -7.7980000, 110.3740000, 1, 'tersedia'),
  (5, 9,  'Motor Matic',   'AB 6021 PR',  20.00, 'Bantul',          -7.8450000, 110.3610000, 0, 'nonaktif'),
  (6, 10, 'Mobil Pick Up', 'AB 8820 XY', 300.00, 'Sleman Barat',    -7.7620000, 110.3480000, 1, 'tersedia');

-- Produk UMKM (5 produk dengan foto .jpeg)
INSERT IGNORE INTO products (id, store_name, store_address, store_lat, store_lng, category, name, description, price, weight_grams, stock, rating, image_file, is_active) VALUES
  (1, 'Kopi Raka',     'Jl. Jakal Km 9, Sleman',       -7.7215000, 110.3982000, 'Kuliner',   'Kopi Robusta Nusantara 250g', 'Kopi robusta sangrai medium asli lereng Merapi, dikemas vakum 250g siap kirim cepat dari gerai UMKM.', 45000, 300, 24, 4.9, 'kopi-robusta.jpeg', 1),
  (2, 'Andi Footwear', 'Jl. Malioboro 40, Yogyakarta', -7.7926000, 110.3658000, 'Fashion',   'Sepatu Batik Lokal',          'Sepatu kanvas motif batik vulkanisir buatan pengrajin lokal Yogyakarta. Sol karet anti-selip, insole empuk untuk aktivitas harian.', 249000, 800, 12, 4.8, 'sepatu-batik.jpeg', 1),
  (3, 'Dewi Craft',    'Jl. Parangtritis 8, Bantul',   -7.8265000, 110.3652000, 'Kerajinan', 'Tas Rajut Handmade Jogja',    'Tas rajut tangan benang nilon premium karya pengrajin UMKM Bantul, kuat dan cocok untuk gaya kasual maupun santai.', 135000, 400, 18, 4.9, 'tas-rajut.jpeg', 1),
  (4, 'Dapur Budi',    'Jl. Kaliurang Km 5, Sleman',   -7.7525000, 110.3822000, 'Kuliner',   'Sambal Cumi Rumahan 200ml',   'Sambal cumi asin rumahan pedas gurih dimasak segar setiap pagi tanpa pengawet, botol kaca segel rapat.', 32000, 250, 40, 4.9, 'sambal-cumi.jpeg', 1),
  (5, 'Andi Batik',    'Jl. Malioboro 40, Yogyakarta', -7.7926000, 110.3658000, 'Fashion',   'Outer Batik Casual',          'Outer batik cap motif kontemporer berbahan katun primisima adem, nyaman dipakai kuliah maupun kerja.', 175000, 350, 9, 4.8, 'outer-batik.jpeg', 1);

-- Tarif otomatis (dasar 0–2 km Rp4.300, per km Rp2.000, per kg Rp1.000)
INSERT IGNORE INTO tariff_rules (id, base_fee, per_km_fee, per_kg_fee) VALUES (1, 4300, 2000, 1000);

-- Contoh pesanan
INSERT IGNORE INTO orders (
  id, resi_code, buyer_id, courier_id, product_id, qty, weight_grams, distance_km,
  shipping_fee, total_amount, recipient_name, recipient_phone, delivery_address,
  delivery_lat, delivery_lng, delivery_note, status, eta_text, pod_photo_path, pod_note, pod_at, created_at
) VALUES
  (1, 'SND-20261211-0042', 1, 1, 2, 1, 800, 4.20, 9500, 258500,
   'Rina Wijaya', '0812-3456-7890', 'Jl. Pogung Baru No. 10, Sinduadi, Mlati, Sleman',
   -7.7595000, 110.3765000, 'Rumah pagar hijau sebelah warung kelontong', 'menuju_alamat', 'Hari ini, 14:30 – 15:00', NULL, NULL, NULL, '2026-12-11 13:02:00'),
  (2, 'SND-20261211-0045', 4, 2, 1, 2, 600, 2.80, 7000, 97000,
   'Dimas Pratama', '0813-2244-9900', 'Jl. Seturan No. 22, Depok, Sleman',
   -7.7685000, 110.4095000, 'Kos putra gerbang hitam', 'menunggu', 'Hari ini, 15:10 – 15:35', NULL, NULL, NULL, '2026-12-11 13:49:00'),
  (3, 'SND-20261211-0039', 5, 3, 5, 1, 350, 4.60, 10000, 185000,
   'Nadia Kusuma', '0857-1122-3344', 'Jl. Magelang Km 5, Sleman',
   -7.7488000, 110.3612000, 'Titip di resepsionis kantor', 'dijemput', 'Hari ini, 14:55 – 15:20', NULL, NULL, NULL, '2026-12-11 13:18:00'),
  (4, 'SND-20261209-0018', 1, 3, 3, 1, 400, 4.00, 9000, 144000,
   'Rina Wijaya', '0812-3456-7890', 'Jl. Demangan Baru No. 4, Sleman',
   -7.7812000, 110.3915000, 'Rumah teras depan, pagar putih', 'selesai', 'Selesai tepat waktu', NULL, 'Diterima langsung oleh penerima di teras rumah', '2026-12-09 14:42:00', '2026-12-09 13:50:00');

-- Riwayat timeline
INSERT IGNORE INTO order_timeline (id, order_id, status_label, description, created_at) VALUES
  (1,  1, 'Pesanan dibuat oleh pembeli',                     'Tarif otomatis Rp9.500 dikonfirmasi untuk 4,2 km (0,8 kg)',    '2026-12-11 13:02:00'),
  (2,  1, 'Kurir terdekat ditugaskan otomatis',              'Sistem SendIn memilih kurir terdekat (Budi Santoso • 1,1 km)', '2026-12-11 13:05:00'),
  (3,  1, 'Paket dijemput dari Andi Footwear',               'Jl. Malioboro 40 • Paket terverifikasi sesuai berat 800g',     '2026-12-11 13:20:00'),
  (4,  1, 'Kurir Budi Santoso sedang menuju alamat Anda',    'Honda Vario AB 4123 XY • Estimasi tiba 14 menit lagi',         '2026-12-11 13:45:00'),
  (5,  2, 'Pesanan dibuat oleh pembeli',                     'Tarif otomatis Rp7.000 dikonfirmasi untuk 2,8 km (0,6 kg)',    '2026-12-11 13:49:00'),
  (6,  2, 'Kurir terdekat (Joko Kurir) ditugaskan otomatis', 'Menuju gerai UMKM Kopi Raka (Jl. Jakal Km 9)',                 '2026-12-11 13:50:00'),
  (7,  3, 'Kurir terdekat ditugaskan otomatis',              'Bagas Kurir menerima tugas penjemputan otomatis',              '2026-12-11 13:18:00'),
  (8,  3, 'Paket dijemput dari Andi Batik',                  'Jl. Malioboro 40 • Berat terverifikasi 350g',                  '2026-12-11 13:35:00'),
  (9,  4, 'Paket dijemput dari Dewi Craft',                  'Jl. Parangtritis 8 • 400g',                                    '2026-12-09 13:55:00'),
  (10, 4, 'Kurir Bagas menuju alamat Anda',                  'Motor Bebek AB 2910 KD',                                       '2026-12-09 14:15:00'),
  (11, 4, 'Pesanan tiba & foto bukti terima diunggah',       'Diterima langsung di teras rumah (Foto Saja, Tanpa TTD)',      '2026-12-09 14:42:00');
