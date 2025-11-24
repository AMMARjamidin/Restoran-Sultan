# 🔧 CARA MEMPERBAIKI ERROR "Undefined array key"

## ❌ Error Yang Muncul:
```
Warning: Undefined array key "rating_avg" in ...
Warning: Undefined array key "total_review" in ...
```

## ✅ SOLUSI - Jalankan SQL Upgrade

### Langkah 1: Buka phpMyAdmin
1. Buka browser → http://localhost/phpmyadmin
2. Login dengan username & password MySQL Anda
3. Pilih database yang Anda gunakan (biasanya `kerja_projek` atau sesuai config.php)

### Langkah 2: Import/Jalankan SQL
1. Klik tab **SQL** di atas
2. Copy semua isi file `sql_upgrade_fitur_lengkap.sql`
3. Paste di text area SQL
4. Klik tombol **Go** di pojok kanan bawah
5. Tunggu sampai selesai (akan muncul pesan sukses)

### Langkah 3: Verifikasi
1. Klik tab **Structure** pada tabel `menu`
2. Pastikan kolom berikut sudah ada:
   - ✅ `status` (ENUM)
   - ✅ `diskon` (INT)
   - ✅ `rating_avg` (DECIMAL)
   - ✅ `total_review` (INT)

3. Cek juga tabel baru sudah dibuat:
   - ✅ `review`
   - ✅ `meja`
   - ✅ `log_aktivitas`
   - ✅ `promo`
   - ✅ `favorit`

### Langkah 4: Refresh Halaman
1. Refresh halaman web Anda (F5)
2. Error "Undefined array key" seharusnya HILANG! 🎉

---

## 🆘 Jika Masih Ada Error

### Error: "Column already exists"
Artinya kolom sudah ada, skip error ini. Lanjut ke query berikutnya.

### Error: "Table already exists"
Artinya tabel sudah dibuat, skip error ini. Aman!

### Error: "Trigger already exists"
Drop trigger dulu, lalu buat lagi:
```sql
DROP TRIGGER IF EXISTS update_rating_after_review;
DROP TRIGGER IF EXISTS update_rating_after_review_update;
DROP TRIGGER IF EXISTS update_rating_after_review_delete;
```
Kemudian jalankan ulang bagian CREATE TRIGGER dari sql_upgrade_fitur_lengkap.sql

---

## 📌 CATATAN PENTING

✅ **Code sudah diperbaiki** - Sekarang code sudah aman dan tidak akan error meski kolom belum ada  
✅ **Tapi fitur baru tidak akan berfungsi** sampai Anda jalankan SQL upgrade  
✅ **Backup dulu** database Anda sebelum jalankan SQL (opsional tapi recommended)

---

## 🎯 QUICK CHECK - Apakah Sudah Berhasil?

Setelah jalankan SQL, cek:

1. **Halaman Index** - Rating bintang muncul tanpa error ✅
2. **Admin Menu** - Kolom Status & Diskon muncul ✅
3. **Detail Menu** - Rating & review muncul ✅
4. **Admin Laporan** - Bisa diakses ✅

Jika semua ✅, berarti SUKSES! 🎉

---

## 📞 Masih Ada Masalah?

1. Cek `config.php` - Pastikan koneksi database benar
2. Cek permission - Pastikan MySQL user punya akses ALTER TABLE
3. Cek version - MySQL minimal versi 5.7
4. Restart MySQL service jika perlu

**Update:** <?= date('d F Y H:i') ?>
