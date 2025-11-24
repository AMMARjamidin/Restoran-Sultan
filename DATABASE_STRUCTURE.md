# 📊 STRUKTUR DATABASE - SISTEM PEMESANAN MAKANAN

## 📋 TABEL EXISTING (LAMA)

### 1. **user**
Kolom:
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `nama` (VARCHAR)
- `email` (VARCHAR, UNIQUE)
- `password` (VARCHAR)
- **NEW:** `foto` (VARCHAR, NULL)
- **NEW:** `no_telepon` (VARCHAR, NULL)
- **NEW:** `poin` (INT, DEFAULT 0)

### 2. **admin**
Kolom:
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `nama` (VARCHAR)
- `email` (VARCHAR, UNIQUE)
- `password` (VARCHAR)

### 3. **menu**
Kolom:
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `nama` (VARCHAR)
- `harga` (INT)
- `kategori` (VARCHAR) - makanan/minuman/dessert
- `foto` (VARCHAR, NULL)
- **NEW:** `status` (ENUM: tersedia/habis/tidak_tersedia)
- **NEW:** `diskon` (INT, 0-100%)
- **NEW:** `rating_avg` (DECIMAL 3,2)
- **NEW:** `total_review` (INT)

### 4. **pesanan**
⚠️ **PENTING:** Kolom user menggunakan `id_user` (BUKAN `user_id`)

Kolom:
- `id_pesanan` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `id_user` (INT) ⚠️ **BUKAN user_id**
- `tanggal` (DATETIME)
- `no_meja` (INT)
- `total` (INT)
- `status` (VARCHAR) - Baru/Diproses/Siap/Selesai/Batal
- `metode_pembayaran` (VARCHAR) - Cash/QRIS
- **NEW:** `catatan` (TEXT, NULL)
- **NEW:** `bukti_bayar` (VARCHAR, NULL)
- **NEW:** `estimasi_selesai` (DATETIME, NULL)
- **NEW:** `promo_id` (INT, NULL)
- **NEW:** `diskon_promo` (INT)

Foreign Key:
- `id_user` → `user(id)`

### 5. **detail_pesanan**
Kolom:
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `pesanan_id` (INT)
- `menu_id` (INT)
- `jumlah` (INT)

Foreign Keys:
- `pesanan_id` → `pesanan(id_pesanan)`
- `menu_id` → `menu(id)`

---

## 🆕 TABEL BARU (SETELAH SQL UPGRADE)

### 6. **review**
⚠️ **PENTING:** Kolom user menggunakan `user_id` (BUKAN `id_user`)

Kolom:
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `menu_id` (INT)
- `user_id` (INT) ⚠️ **BUKAN id_user**
- `rating` (INT, 1-5)
- `komentar` (TEXT)
- `tanggal` (DATETIME)

Foreign Keys:
- `menu_id` → `menu(id)` ON DELETE CASCADE
- `user_id` → `user(id)` ON DELETE CASCADE

Unique:
- `user_id` + `menu_id` (1 user 1 review per menu)

### 7. **meja**
Kolom:
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `no_meja` (INT, UNIQUE)
- `kapasitas` (INT, DEFAULT 4)
- `status` (ENUM: tersedia/terisi/reserved)
- `updated_at` (DATETIME)

### 8. **log_aktivitas**
Kolom:
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `admin_id` (INT)
- `aktivitas` (VARCHAR)
- `detail` (TEXT)
- `tanggal` (DATETIME)

Foreign Key:
- `admin_id` → `admin(id)` ON DELETE CASCADE

### 9. **promo**
Kolom:
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `kode` (VARCHAR, UNIQUE)
- `nama` (VARCHAR)
- `tipe` (ENUM: persen/nominal)
- `nilai` (INT)
- `min_belanja` (INT)
- `max_diskon` (INT)
- `tanggal_mulai` (DATE)
- `tanggal_selesai` (DATE)
- `kuota` (INT, NULL)
- `terpakai` (INT, DEFAULT 0)
- `status` (ENUM: aktif/nonaktif)
- `created_at` (DATETIME)

### 10. **favorit**
⚠️ **PENTING:** Kolom user menggunakan `user_id` (BUKAN `id_user`)

Kolom:
- `id` (INT, PRIMARY KEY, AUTO_INCREMENT)
- `user_id` (INT) ⚠️ **BUKAN id_user**
- `menu_id` (INT)
- `tanggal` (DATETIME)

Foreign Keys:
- `user_id` → `user(id)` ON DELETE CASCADE
- `menu_id` → `menu(id)` ON DELETE CASCADE

Unique:
- `user_id` + `menu_id`

---

## ⚠️ CATATAN PENTING - NAMA KOLOM USER

### Tabel dengan `id_user` (Tabel Lama):
- ✅ `pesanan.id_user`
- ✅ `detail_pesanan` (tidak ada kolom user langsung)

### Tabel dengan `user_id` (Tabel Baru):
- ✅ `review.user_id`
- ✅ `favorit.user_id`
- ✅ `log_aktivitas` (tidak ada kolom user, pakai admin_id)

### Cara JOIN yang Benar:

```sql
-- BENAR untuk pesanan
SELECT p.*, u.nama 
FROM pesanan p 
JOIN user u ON p.id_user = u.id

-- BENAR untuk review
SELECT r.*, u.nama 
FROM review r 
JOIN user u ON r.user_id = u.id

-- BENAR untuk favorit
SELECT f.*, u.nama 
FROM favorit f 
JOIN user u ON f.user_id = u.id
```

---

## 🎯 TRIGGERS

### Auto Update Rating Menu
Saat INSERT/UPDATE/DELETE review:
- Update `menu.rating_avg` = AVG(rating)
- Update `menu.total_review` = COUNT(*)

Triggers:
- `update_rating_after_review` (AFTER INSERT)
- `update_rating_after_review_update` (AFTER UPDATE)
- `update_rating_after_review_delete` (AFTER DELETE)

---

## 📝 INDEXES

- `user(email)` - UNIQUE
- `admin(email)` - UNIQUE
- `menu(kategori)` - INDEX
- `pesanan(id_user, status, tanggal)` - INDEX
- `review(user_id, menu_id)` - UNIQUE
- `favorit(user_id, menu_id)` - UNIQUE
- `log_aktivitas(tanggal)` - INDEX

---

**Update:** <?= date('d F Y H:i') ?>
**Database:** pemesanan_makanan
