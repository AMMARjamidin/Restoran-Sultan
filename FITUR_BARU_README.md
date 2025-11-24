# 🎉 FITUR BARU - SISTEM PEMESANAN MAKANAN

Dokumen ini berisi semua fitur baru yang telah ditambahkan ke sistem pemesanan makanan.

---

## 📋 DAFTAR ISI
1. [Setup Database](#setup-database)
2. [Fitur Admin](#fitur-admin)
3. [Fitur User](#fitur-user)
4. [Cara Penggunaan](#cara-penggunaan)

---

## 🔧 SETUP DATABASE

### Langkah 1: Jalankan SQL Upgrade
1. Buka phpMyAdmin
2. Pilih database Anda
3. Import atau jalankan file: `sql_upgrade_fitur_lengkap.sql`
4. Pastikan semua tabel dan kolom berhasil dibuat

### Tabel Baru yang Ditambahkan:
- ✅ `review` - Untuk rating & review menu
- ✅ `meja` - Manajemen status meja
- ✅ `log_aktivitas` - Log aktivitas admin
- ✅ `promo` - Voucher & promo
- ✅ `favorit` - Menu favorit user

### Kolom Baru pada Tabel Existing:
- **menu**: `status`, `diskon`, `rating_avg`, `total_review`
- **user**: `foto`, `no_telepon`, `poin`
- **pesanan**: `catatan`, `bukti_bayar`, `estimasi_selesai`, `promo_id`, `diskon_promo`

---

## 👨‍💼 FITUR ADMIN

### 1. ✅ Status & Diskon Menu
📍 **Lokasi:** `admin/menu.php`, `admin/edit_menu.php`

**Fitur:**
- Toggle status menu (Tersedia/Habis/Tidak Tersedia) langsung dari tabel
- Set diskon per menu (0-100%)
- Harga otomatis terpotong diskon
- Visual badge untuk status dan diskon

**Cara Pakai:**
1. Buka **Kelola Menu**
2. Klik dropdown status untuk mengubah ketersediaan
3. Edit menu untuk set diskon

---

### 2. 📊 Laporan Penjualan
📍 **Lokasi:** `admin/laporan.php`

**Fitur:**
- Filter periode: Hari ini, Minggu ini, Bulan ini, Tahun ini, Custom
- Statistik lengkap: Total pesanan, pendapatan, rata-rata transaksi
- Menu terlaris dengan jumlah terjual
- Breakdown per kategori, status, metode pembayaran
- **Export ke Excel** (CSV)
- **Export ke PDF** (Print-friendly HTML)

**Cara Pakai:**
1. Buka **Laporan** dari sidebar
2. Pilih periode
3. Klik **Export Excel** atau **Export PDF**

---

### 3. 🔄 Auto-Refresh Pesanan
📍 **Lokasi:** `admin/pesanan.php`

**Fitur:**
- Auto-refresh setiap 30 detik
- Countdown timer
- Toggle on/off
- Sound notification (opsional, bisa diaktifkan)

**Cara Pakai:**
1. Buka **Kelola Pesanan**
2. Checkbox **Auto Refresh** otomatis aktif
3. Uncheck untuk menonaktifkan

---

### 4. 🔒 Ganti Password Admin
📍 **Lokasi:** `admin/ganti_password.php`

**Fitur:**
- Ganti password dengan validasi password lama
- Minimal 6 karakter
- Konfirmasi password

---

### 5. ⭐ Lihat Rating Menu
📍 **Lokasi:** `admin/menu.php`

**Fitur:**
- Tampilan rating rata-rata per menu
- Total review
- Sorting by rating

---

## 👤 FITUR USER

### 1. ⭐ Rating & Review Menu
📍 **Lokasi:** `detail_menu.php`, `review_menu.php`

**Fitur:**
- Beri rating 1-5 bintang
- Tulis komentar review
- Lihat semua review pelanggan
- Edit review yang sudah diberikan
- Rating otomatis terupdate di menu

**Cara Pakai:**
1. Buka detail menu
2. Klik **Beri Review** atau **Edit Review**
3. Pilih bintang dan tulis komentar
4. Submit

---

### 2. 👁️ Detail Menu
📍 **Lokasi:** `detail_menu.php`

**Fitur:**
- Halaman khusus untuk setiap menu
- Gambar besar, harga, rating
- Semua review pelanggan
- Tambah ke keranjang langsung
- Link ke review

**Cara Pakai:**
1. Di halaman menu, klik **Lihat Detail**
2. Baca review & info lengkap
3. Tambah ke keranjang

---

### 3. 📝 Catatan Pesanan
📍 **Lokasi:** `pembayaran.php`

**Fitur:**
- Tambahkan catatan khusus saat checkout
- Contoh: "Pedas level 5", "Tanpa bawang", "Minta sendok extra"
- Admin bisa lihat catatan

**Cara Pakai:**
1. Saat checkout, isi textarea **Catatan Pesanan**
2. Lanjutkan pembayaran

---

### 4. 📤 Upload Bukti Pembayaran
📍 **Lokasi:** `upload_bukti_bayar.php`

**Fitur:**
- Upload bukti transfer untuk QRIS/Transfer
- Format: JPG, JPEG, PNG
- Max 5MB
- Preview file sebelum upload

**Cara Pakai:**
1. Buka **Riwayat Pesanan**
2. Klik **Upload Bukti** pada pesanan yang belum dibayar
3. Pilih file dan upload

---

### 5. 🔄 Re-order (Pesan Lagi)
📍 **Lokasi:** `re_order.php`

**Fitur:**
- Pesan ulang dari riwayat dengan 1 klik
- Semua item otomatis masuk keranjang
- Cocok untuk pesanan favorit

**Cara Pakai:**
1. Buka **Riwayat Pesanan**
2. Pada pesanan selesai, klik **Pesan Lagi**
3. Item masuk ke keranjang

---

### 6. 🔍 Filter & Sort Menu
📍 **Lokasi:** `index.php`

**Fitur:**
- Filter harga (Min-Max)
- Sort by:
  - Harga Termurah
  - Harga Termahal
  - Rating Tertinggi
  - Terpopuler (banyak review)
- Pencarian tetap bisa dikombinasikan

**Cara Pakai:**
1. Klik **Filter & Urutkan**
2. Set harga min/max
3. Pilih urutan
4. Klik **Terapkan Filter**

---

### 7. 🔒 Ganti Password User
📍 **Lokasi:** `ganti_password.php`

**Fitur:**
- Ganti password dari halaman profile
- Validasi password lama
- Minimal 6 karakter

**Cara Pakai:**
1. Buka **Profile**
2. Klik **Ganti Password**
3. Isi form dan submit

---

## 🎯 CARA PENGGUNAAN

### Setup Pertama Kali

1. **Import Database:**
   ```sql
   -- Jalankan file sql_upgrade_fitur_lengkap.sql di phpMyAdmin
   ```

2. **Cek Folder Upload:**
   Pastikan folder ini ada dan writable:
   - `uploads/menu/` - Foto menu
   - `uploads/bukti_bayar/` - Bukti pembayaran

3. **Test Fitur Admin:**
   - Login sebagai admin
   - Buka semua menu sidebar
   - Coba toggle status menu
   - Lihat laporan

4. **Test Fitur User:**
   - Login sebagai user
   - Beri review pada menu
   - Coba filter & sort
   - Upload bukti bayar

---

## 🆕 FITUR TAMBAHAN YANG TERSEDIA

### Tabel Promo (Sudah Ada, Tinggal Integrate)
```php
// Sudah ada di database, tinggal buat halaman admin kelola promo
// Dan halaman user input kode promo saat checkout
```

### Tabel Favorit (Sudah Ada, Tinggal Integrate)
```php
// User bisa save menu favorit
// Tinggal buat tombol ❤️ di detail menu
```

### Tabel Log Aktivitas (Sudah Ada, Tinggal Integrate)
```php
// Semua aktivitas admin tercatat
// Bisa dibuat halaman "Log Aktivitas Admin"
```

---

## 📌 TIPS & TRIK

### Untuk Admin:
1. **Auto Refresh** di pesanan sangat berguna saat jam ramai
2. **Laporan** export ke Excel untuk analisis di spreadsheet
3. **Status Menu** cepat ubah jika stok habis
4. **Diskon** bisa dipakai untuk promo kilat

### Untuk User:
1. **Filter Harga** hemat waktu cari menu sesuai budget
2. **Re-order** praktis untuk pesanan rutin
3. **Review** bantu pelanggan lain pilih menu
4. **Detail Menu** lihat review sebelum pesan

---

## 🐛 TROUBLESHOOTING

### Database Error
```
Jalankan ulang sql_upgrade_fitur_lengkap.sql
Pastikan tidak ada error saat import
```

### Folder Upload Permission
```bash
# Di Windows (Laragon)
Tidak perlu chmod, otomatis writable

# Di Linux/Mac
chmod 777 uploads/menu
chmod 777 uploads/bukti_bayar
```

### Rating Tidak Muncul
```
Cek trigger database sudah jalan
Pastikan ada review di tabel review
```

---

## 📞 KONTAK & SUPPORT

Jika ada masalah atau pertanyaan:
1. Cek dokumentasi ini dulu
2. Cek file SQL apakah sudah dijalankan
3. Cek folder uploads permission

---

## ✨ FITUR YANG BISA DITAMBAH NANTI

- [ ] Notifikasi Browser Push
- [ ] Chat pelanggan dengan admin
- [ ] Loyalty Program & Poin Reward
- [ ] Multiple Address untuk delivery
- [ ] Invoice PDF auto-generate
- [ ] Email notification
- [ ] QR Code scanner untuk meja
- [ ] Dashboard analytics dengan chart

---

**Selamat Menggunakan! 🎉**

Update: <?= date('d F Y') ?>
Version: 2.0 - Complete Feature Set
