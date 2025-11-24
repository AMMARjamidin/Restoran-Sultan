-- SQL untuk menambahkan kolom bukti_bayar ke tabel pesanan
-- Jalankan query ini di phpMyAdmin atau MySQL client

ALTER TABLE pesanan 
ADD COLUMN bukti_bayar VARCHAR(255) NULL 
AFTER metode_pembayaran;

-- Setelah query ini dijalankan:
-- 1. File upload akan tersimpan referensinya di database
-- 2. Admin bisa melihat bukti bayar yang diupload user
-- 3. Kolom akan berisi nama file (contoh: bukti_123_1699999999.jpg)

-- CATATAN:
-- Jika query sudah pernah dijalankan dan error "Duplicate column name 'bukti_bayar'",
-- berarti kolom sudah ada dan tidak perlu dijalankan lagi.
