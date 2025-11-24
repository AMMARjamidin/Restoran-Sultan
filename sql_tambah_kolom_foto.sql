-- ======================================
-- QUERY UNTUK MENAMBAH KOLOM FOTO
-- Database: pemesanan_makanan
-- Tabel: menu
-- ======================================

-- 1. Tambah kolom foto ke tabel menu
ALTER TABLE menu 
ADD COLUMN foto VARCHAR(255) NULL 
AFTER kategori;

-- 2. Verifikasi kolom sudah ditambahkan
DESCRIBE menu;

-- 3. (Opsional) Set default value NULL untuk data existing
UPDATE menu SET foto = NULL WHERE foto IS NULL;

-- 4. (Opsional) Contoh insert data dengan foto
-- INSERT INTO menu (nama, harga, kategori, foto) 
-- VALUES ('Nasi Goreng', 25000, 'makanan', 'nasigoreng.jpg');

-- 5. (Opsional) Contoh update foto untuk menu existing
-- UPDATE menu SET foto = 'nasigoreng.jpg' WHERE id = 1;

-- ======================================
-- QUERY SELESAI
-- ======================================
-- Setelah menjalankan query ini:
-- 1. Refresh halaman admin/menu.php
-- 2. Upload foto menu baru
-- 3. Cek hasilnya di halaman user (index.php)
-- ======================================
