-- ============================================
-- SQL UPGRADE: SECURITY & ACCESS CONTROL
-- Versi: 2.0
-- Tanggal: 14 November 2025
-- ============================================

-- 1. UPGRADE TABEL ADMIN
-- ============================================

-- Tambah kolom role untuk pembagian akses
ALTER TABLE admin 
ADD COLUMN IF NOT EXISTS role ENUM('super_admin', 'admin', 'kasir', 'kitchen') 
DEFAULT 'admin' 
AFTER password;

-- Tambah kolom tracking dan security
ALTER TABLE admin 
ADD COLUMN IF NOT EXISTS status ENUM('active', 'inactive', 'suspended') 
DEFAULT 'active' 
AFTER role;

ALTER TABLE admin 
ADD COLUMN IF NOT EXISTS last_login DATETIME NULL 
AFTER status;

ALTER TABLE admin 
ADD COLUMN IF NOT EXISTS last_activity DATETIME NULL 
AFTER last_login;

ALTER TABLE admin 
ADD COLUMN IF NOT EXISTS password_changed_at DATETIME NULL 
AFTER last_activity;

ALTER TABLE admin 
ADD COLUMN IF NOT EXISTS created_by INT NULL 
COMMENT 'ID admin yang membuat akun ini' 
AFTER password_changed_at;

ALTER TABLE admin 
ADD COLUMN IF NOT EXISTS created_at DATETIME DEFAULT CURRENT_TIMESTAMP 
AFTER created_by;

ALTER TABLE admin 
ADD COLUMN IF NOT EXISTS ip_address VARCHAR(50) NULL 
COMMENT 'Last login IP' 
AFTER created_at;

-- Tambah kolom untuk 2FA (optional, bisa diaktifkan nanti)
ALTER TABLE admin 
ADD COLUMN IF NOT EXISTS two_factor_enabled TINYINT(1) DEFAULT 0 
AFTER ip_address;

ALTER TABLE admin 
ADD COLUMN IF NOT EXISTS two_factor_secret VARCHAR(255) NULL 
AFTER two_factor_enabled;

-- Set admin pertama sebagai super_admin
UPDATE admin SET role = 'super_admin' WHERE id = 1;
UPDATE admin SET password_changed_at = NOW() WHERE password_changed_at IS NULL;

-- ============================================
-- 2. UPGRADE TABEL USER
-- ============================================

-- Tambah kolom status user
ALTER TABLE user 
ADD COLUMN IF NOT EXISTS status ENUM('active', 'suspended', 'banned') 
DEFAULT 'active' 
AFTER password;

-- Tambah kolom tipe user (regular, vip, corporate)
ALTER TABLE user 
ADD COLUMN IF NOT EXISTS user_type ENUM('regular', 'vip', 'corporate') 
DEFAULT 'regular' 
AFTER status;

-- Tambah kolom tracking
ALTER TABLE user 
ADD COLUMN IF NOT EXISTS last_login DATETIME NULL 
AFTER user_type;

ALTER TABLE user 
ADD COLUMN IF NOT EXISTS created_at DATETIME DEFAULT CURRENT_TIMESTAMP 
AFTER last_login;

ALTER TABLE user 
ADD COLUMN IF NOT EXISTS updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP 
AFTER created_at;

-- ============================================
-- 3. BUAT TABEL ADMIN_SESSIONS
-- ============================================

CREATE TABLE IF NOT EXISTS admin_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    session_id VARCHAR(255) NOT NULL,
    ip_address VARCHAR(50),
    user_agent TEXT,
    login_time DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_activity DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active TINYINT(1) DEFAULT 1,
    logout_time DATETIME NULL,
    FOREIGN KEY (admin_id) REFERENCES admin(id) ON DELETE CASCADE,
    INDEX idx_session (session_id),
    INDEX idx_admin_active (admin_id, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Track admin login sessions';

-- ============================================
-- 4. BUAT TABEL LOGIN_ATTEMPTS (Anti Brute Force)
-- ============================================

CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    ip_address VARCHAR(50) NOT NULL,
    attempt_time DATETIME DEFAULT CURRENT_TIMESTAMP,
    success TINYINT(1) DEFAULT 0,
    user_type ENUM('admin', 'user') NOT NULL,
    INDEX idx_email_time (email, attempt_time),
    INDEX idx_ip_time (ip_address, attempt_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Track login attempts for security';

-- ============================================
-- 5. UPGRADE LOG_AKTIVITAS
-- ============================================

-- Tambah kolom tambahan untuk detail logging
ALTER TABLE log_aktivitas 
ADD COLUMN IF NOT EXISTS ip_address VARCHAR(50) NULL 
AFTER detail;

ALTER TABLE log_aktivitas 
ADD COLUMN IF NOT EXISTS user_agent TEXT NULL 
AFTER ip_address;

ALTER TABLE log_aktivitas 
ADD COLUMN IF NOT EXISTS affected_table VARCHAR(100) NULL 
COMMENT 'Tabel yang diubah' 
AFTER user_agent;

ALTER TABLE log_aktivitas 
ADD COLUMN IF NOT EXISTS affected_id INT NULL 
COMMENT 'ID record yang diubah' 
AFTER affected_table;

-- Tambah index untuk performa
ALTER TABLE log_aktivitas 
ADD INDEX IF NOT EXISTS idx_admin_tanggal (admin_id, tanggal);

ALTER TABLE log_aktivitas 
ADD INDEX IF NOT EXISTS idx_tanggal (tanggal);

-- ============================================
-- 6. BUAT TABEL PERMISSIONS (untuk RBAC)
-- ============================================

CREATE TABLE IF NOT EXISTS permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL COMMENT 'Nama permission, e.g., manage_menu',
    display_name VARCHAR(200) NOT NULL COMMENT 'Nama untuk ditampilkan',
    description TEXT,
    category VARCHAR(50) COMMENT 'Kategori: menu, orders, users, reports, settings',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Daftar semua permissions';

-- ============================================
-- 7. BUAT TABEL ROLE_PERMISSIONS
-- ============================================

CREATE TABLE IF NOT EXISTS role_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role ENUM('super_admin', 'admin', 'kasir', 'kitchen') NOT NULL,
    permission_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE,
    UNIQUE KEY unique_role_permission (role, permission_id),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Mapping role ke permissions';

-- ============================================
-- 8. INSERT DEFAULT PERMISSIONS
-- ============================================

INSERT INTO permissions (name, display_name, description, category) VALUES
-- Dashboard
('view_dashboard', 'Lihat Dashboard', 'Akses ke halaman dashboard', 'dashboard'),

-- Menu Management
('view_menu', 'Lihat Menu', 'Melihat daftar menu', 'menu'),
('create_menu', 'Tambah Menu', 'Menambah menu baru', 'menu'),
('edit_menu', 'Edit Menu', 'Mengubah data menu', 'menu'),
('delete_menu', 'Hapus Menu', 'Menghapus menu', 'menu'),
('manage_stock', 'Kelola Stock', 'Mengelola stock menu', 'menu'),

-- Order Management
('view_orders', 'Lihat Pesanan', 'Melihat daftar pesanan', 'orders'),
('edit_orders', 'Edit Pesanan', 'Mengubah status pesanan', 'orders'),
('delete_orders', 'Hapus Pesanan', 'Menghapus pesanan', 'orders'),
('print_orders', 'Print Struk', 'Mencetak struk pesanan', 'orders'),
('view_table_orders', 'Lihat Pesanan per Meja', 'Melihat pesanan berdasarkan meja', 'orders'),

-- User Management
('view_users', 'Lihat User Customer', 'Melihat daftar user customer', 'users'),
('edit_users', 'Edit User Customer', 'Mengubah data user customer', 'users'),
('delete_users', 'Hapus User Customer', 'Menghapus user customer', 'users'),

-- Admin Management (Super Admin only)
('view_admins', 'Lihat Admin', 'Melihat daftar admin', 'admins'),
('create_admins', 'Tambah Admin', 'Menambah admin baru', 'admins'),
('edit_admins', 'Edit Admin', 'Mengubah data admin', 'admins'),
('delete_admins', 'Hapus Admin', 'Menghapus admin', 'admins'),

-- Reports
('view_reports', 'Lihat Laporan', 'Melihat laporan penjualan', 'reports'),
('export_reports', 'Export Laporan', 'Export laporan ke Excel/PDF', 'reports'),

-- Promo Management
('view_promo', 'Lihat Promo', 'Melihat daftar promo', 'promo'),
('create_promo', 'Tambah Promo', 'Menambah promo baru', 'promo'),
('edit_promo', 'Edit Promo', 'Mengubah data promo', 'promo'),
('delete_promo', 'Hapus Promo', 'Menghapus promo', 'promo'),

-- Settings & Logs
('view_activity_log', 'Lihat Activity Log', 'Melihat log aktivitas admin', 'settings'),
('change_password', 'Ganti Password', 'Mengubah password sendiri', 'settings'),
('system_settings', 'Pengaturan Sistem', 'Akses ke pengaturan sistem', 'settings')
ON DUPLICATE KEY UPDATE display_name=VALUES(display_name);

-- ============================================
-- 9. SET DEFAULT ROLE PERMISSIONS
-- ============================================

-- SUPER ADMIN: Full Access
INSERT INTO role_permissions (role, permission_id)
SELECT 'super_admin', id FROM permissions
ON DUPLICATE KEY UPDATE role=VALUES(role);

-- ADMIN: Semua kecuali kelola admin
INSERT INTO role_permissions (role, permission_id)
SELECT 'admin', id FROM permissions 
WHERE category NOT IN ('admins')
ON DUPLICATE KEY UPDATE role=VALUES(role);

-- KASIR: Hanya orders, view menu, view reports
INSERT INTO role_permissions (role, permission_id)
SELECT 'kasir', id FROM permissions 
WHERE category IN ('orders', 'reports') 
   OR name IN ('view_dashboard', 'view_menu', 'change_password', 'print_orders')
ON DUPLICATE KEY UPDATE role=VALUES(role);

-- KITCHEN: Hanya view & update orders
INSERT INTO role_permissions (role, permission_id)
SELECT 'kitchen', id FROM permissions 
WHERE name IN ('view_dashboard', 'view_orders', 'edit_orders', 'view_table_orders', 'view_menu', 'change_password')
ON DUPLICATE KEY UPDATE role=VALUES(role);

-- ============================================
-- 10. BUAT TABEL USER_ACTIVITY_LOG
-- ============================================

CREATE TABLE IF NOT EXISTS user_activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    aktivitas VARCHAR(200) NOT NULL COMMENT 'Login, Logout, Order, dll',
    detail TEXT,
    ip_address VARCHAR(50),
    user_agent TEXT,
    tanggal DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE SET NULL,
    INDEX idx_user_tanggal (user_id, tanggal),
    INDEX idx_tanggal (tanggal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Log aktivitas user customer';

-- ============================================
-- 11. BUAT VIEW UNTUK ADMIN PERMISSIONS
-- ============================================

CREATE OR REPLACE VIEW v_admin_permissions AS
SELECT 
    a.id as admin_id,
    a.nama,
    a.email,
    a.role,
    a.status,
    p.name as permission_name,
    p.display_name,
    p.category
FROM admin a
LEFT JOIN role_permissions rp ON a.role = rp.role
LEFT JOIN permissions p ON rp.permission_id = p.id
WHERE a.status = 'active';

-- ============================================
-- 12. CLEANUP OLD SESSIONS (Stored Procedure)
-- ============================================

DELIMITER $$

DROP PROCEDURE IF EXISTS cleanup_old_sessions$$
CREATE PROCEDURE cleanup_old_sessions()
BEGIN
    -- Hapus session yang sudah 7 hari tidak aktif
    DELETE FROM admin_sessions 
    WHERE last_activity < DATE_SUB(NOW(), INTERVAL 7 DAY);
    
    -- Hapus login attempts yang sudah 24 jam
    DELETE FROM login_attempts 
    WHERE attempt_time < DATE_SUB(NOW(), INTERVAL 24 HOUR);
END$$

DELIMITER ;

-- ============================================
-- 13. CREATE EVENT AUTO CLEANUP (Optional)
-- ============================================

-- SET GLOBAL event_scheduler = ON;

-- CREATE EVENT IF NOT EXISTS auto_cleanup_sessions
-- ON SCHEDULE EVERY 1 DAY
-- STARTS CURRENT_TIMESTAMP
-- DO CALL cleanup_old_sessions();

-- ============================================
-- VERIFICATION QUERIES
-- ============================================

-- Check admin roles
SELECT id, nama, email, role, status, last_login FROM admin;

-- Check permissions count
SELECT 
    role, 
    COUNT(*) as total_permissions 
FROM role_permissions 
GROUP BY role;

-- Check if log table is ready
DESCRIBE log_aktivitas;

-- ============================================
-- SUMMARY
-- ============================================

SELECT '✅ SQL Upgrade Complete!' as Status;
SELECT COUNT(*) as 'Total Permissions' FROM permissions;
SELECT COUNT(*) as 'Total Admin' FROM admin;
SELECT COUNT(*) as 'Total Users' FROM user;

-- Show admin roles
SELECT 
    role,
    COUNT(*) as jumlah,
    GROUP_CONCAT(nama SEPARATOR ', ') as nama_admin
FROM admin
GROUP BY role;
