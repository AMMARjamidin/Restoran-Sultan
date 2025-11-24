-- =============================================
-- SQL UPGRADE: Fitur Lengkap Admin & User
-- Jalankan script ini di phpMyAdmin atau MySQL
-- =============================================

-- 1. Tambah kolom untuk MENU (status, diskon, rating)
ALTER TABLE `menu` 
ADD COLUMN `status` ENUM('tersedia', 'habis', 'tidak_tersedia') DEFAULT 'tersedia' AFTER `foto`,
ADD COLUMN `diskon` INT DEFAULT 0 COMMENT 'Diskon dalam persen (0-100)' AFTER `status`,
ADD COLUMN `rating_avg` DECIMAL(3,2) DEFAULT 0.00 AFTER `diskon`,
ADD COLUMN `total_review` INT DEFAULT 0 AFTER `rating_avg`;

-- 2. Tabel REVIEW untuk rating & review menu
CREATE TABLE IF NOT EXISTS `review` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `menu_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `rating` INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
  `komentar` TEXT,
  `tanggal` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`menu_id`) REFERENCES `menu`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `user`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_user_menu` (`user_id`, `menu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Tambah kolom untuk USER (foto profile, poin)
ALTER TABLE `user` 
ADD COLUMN `foto` VARCHAR(255) NULL AFTER `password`,
ADD COLUMN `no_telepon` VARCHAR(20) NULL AFTER `foto`,
ADD COLUMN `poin` INT DEFAULT 0 AFTER `no_telepon`;

-- 4. Tambah kolom untuk PESANAN (catatan, bukti bayar, estimasi)
ALTER TABLE `pesanan` 
ADD COLUMN `catatan` TEXT NULL AFTER `status`,
ADD COLUMN `bukti_bayar` VARCHAR(255) NULL AFTER `catatan`,
ADD COLUMN `estimasi_selesai` DATETIME NULL AFTER `bukti_bayar`;

-- 5. Tabel MEJA untuk manajemen meja
CREATE TABLE IF NOT EXISTS `meja` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `no_meja` INT NOT NULL UNIQUE,
  `kapasitas` INT DEFAULT 4,
  `status` ENUM('tersedia', 'terisi', 'reserved') DEFAULT 'tersedia',
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default meja (1-20)
INSERT INTO `meja` (`no_meja`, `kapasitas`, `status`) VALUES
(1, 4, 'tersedia'), (2, 4, 'tersedia'), (3, 4, 'tersedia'), (4, 4, 'tersedia'), (5, 4, 'tersedia'),
(6, 6, 'tersedia'), (7, 6, 'tersedia'), (8, 6, 'tersedia'), (9, 2, 'tersedia'), (10, 2, 'tersedia'),
(11, 4, 'tersedia'), (12, 4, 'tersedia'), (13, 4, 'tersedia'), (14, 4, 'tersedia'), (15, 4, 'tersedia'),
(16, 6, 'tersedia'), (17, 6, 'tersedia'), (18, 2, 'tersedia'), (19, 2, 'tersedia'), (20, 8, 'tersedia');

-- 6. Tabel LOG AKTIVITAS admin
CREATE TABLE IF NOT EXISTS `log_aktivitas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `admin_id` INT NOT NULL,
  `aktivitas` VARCHAR(255) NOT NULL,
  `detail` TEXT,
  `tanggal` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`admin_id`) REFERENCES `admin`(`id`) ON DELETE CASCADE,
  INDEX `idx_tanggal` (`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Tabel PROMO/VOUCHER
CREATE TABLE IF NOT EXISTS `promo` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kode` VARCHAR(50) UNIQUE NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `tipe` ENUM('persen', 'nominal') DEFAULT 'persen',
  `nilai` INT NOT NULL,
  `min_belanja` INT DEFAULT 0,
  `max_diskon` INT DEFAULT 0,
  `tanggal_mulai` DATE NOT NULL,
  `tanggal_selesai` DATE NOT NULL,
  `kuota` INT DEFAULT NULL,
  `terpakai` INT DEFAULT 0,
  `status` ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert contoh promo
INSERT INTO `promo` (`kode`, `nama`, `tipe`, `nilai`, `min_belanja`, `max_diskon`, `tanggal_mulai`, `tanggal_selesai`, `kuota`) VALUES
('WELCOME10', 'Diskon Welcome 10%', 'persen', 10, 50000, 20000, '2025-01-01', '2025-12-31', 100),
('HEMAT20K', 'Diskon Rp 20.000', 'nominal', 20000, 100000, 20000, '2025-01-01', '2025-12-31', 50);

-- 8. Tabel FAVORIT menu user
CREATE TABLE IF NOT EXISTS `favorit` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `menu_id` INT NOT NULL,
  `tanggal` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `user`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`menu_id`) REFERENCES `menu`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_user_menu_fav` (`user_id`, `menu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. Tambah kolom promo_id di pesanan
ALTER TABLE `pesanan` 
ADD COLUMN `promo_id` INT NULL AFTER `estimasi_selesai`,
ADD COLUMN `diskon_promo` INT DEFAULT 0 AFTER `promo_id`,
ADD FOREIGN KEY (`promo_id`) REFERENCES `promo`(`id`) ON DELETE SET NULL;

-- 10. Trigger untuk update rating menu
DELIMITER $$
CREATE TRIGGER `update_rating_after_review` AFTER INSERT ON `review`
FOR EACH ROW
BEGIN
    UPDATE `menu` 
    SET 
        `rating_avg` = (SELECT AVG(rating) FROM `review` WHERE menu_id = NEW.menu_id),
        `total_review` = (SELECT COUNT(*) FROM `review` WHERE menu_id = NEW.menu_id)
    WHERE `id` = NEW.menu_id;
END$$

CREATE TRIGGER `update_rating_after_review_update` AFTER UPDATE ON `review`
FOR EACH ROW
BEGIN
    UPDATE `menu` 
    SET 
        `rating_avg` = (SELECT AVG(rating) FROM `review` WHERE menu_id = NEW.menu_id),
        `total_review` = (SELECT COUNT(*) FROM `review` WHERE menu_id = NEW.menu_id)
    WHERE `id` = NEW.menu_id;
END$$

CREATE TRIGGER `update_rating_after_review_delete` AFTER DELETE ON `review`
FOR EACH ROW
BEGIN
    UPDATE `menu` 
    SET 
        `rating_avg` = (SELECT COALESCE(AVG(rating), 0) FROM `review` WHERE menu_id = OLD.menu_id),
        `total_review` = (SELECT COUNT(*) FROM `review` WHERE menu_id = OLD.menu_id)
    WHERE `id` = OLD.menu_id;
END$$
DELIMITER ;

-- =============================================
-- SELESAI! Database sudah diupgrade
-- =============================================
