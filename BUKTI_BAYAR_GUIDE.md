# 📸 FITUR BUKTI PEMBAYARAN

## 🎯 CARA KERJA

### **UNTUK USER:**

1. **Setelah Checkout** dengan metode **Transfer** atau **QRIS**
2. Buka **Riwayat Pesanan**
3. Pada pesanan yang belum upload bukti, klik tombol **"📤 Upload Bukti"**
4. Pilih foto bukti transfer (JPG/PNG, max 5MB)
5. Klik **Upload Bukti**
6. Admin akan menerima notifikasi

**Status di Riwayat:**
- Belum upload: Tombol "📤 Upload Bukti" muncul
- Sudah upload: Muncul tanda "✓ Bukti Terupload" (hijau)

---

### **UNTUK ADMIN:**

1. **Buka Admin Panel → Kelola Pesanan**
2. Lihat kolom **"Bukti Bayar"**
   - Jika user belum upload: "Belum upload" (abu-abu)
   - Jika sudah upload: Tombol "📸 Lihat Bukti" (hijau)
3. **Klik tombol "📸 Lihat Bukti"** untuk membuka modal popup
4. Modal akan menampilkan foto bukti transfer
5. Admin bisa:
   - Zoom gambar di modal
   - Klik "🔍 Buka di Tab Baru" untuk melihat full size
   - Tutup dengan tombol "Tutup" atau tombol ESC

---

## 📁 FILE STRUKTUR

```
kerja_projek/
├── uploads/
│   └── bukti_bayar/               [Folder penyimpanan]
│       └── bukti_123_1699999999.jpg
├── upload_bukti_bayar.php         [User upload]
├── riwayat.php                    [User: tombol upload]
└── admin/
    └── pesanan.php                [Admin: lihat bukti]
```

---

## 🔧 FITUR TEKNIS

### **Defensive Programming:**
- Auto-check apakah kolom `bukti_bayar` ada di database
- Jika kolom belum ada, fitur tetap berjalan (upload file ke folder)
- Tidak akan error meskipun database belum di-upgrade

### **Security:**
- File type validation (hanya JPG, PNG)
- File size limit (5MB)
- Unique filename dengan timestamp
- Path validation sebelum tampilkan gambar

### **UX:**
- Modal popup smooth animation
- Keyboard shortcut (ESC untuk close)
- Click outside to close
- Responsive design
- Loading state saat upload

---

## 📊 DATABASE (Optional)

Jika ingin menyimpan referensi di database, jalankan SQL ini:

```sql
ALTER TABLE pesanan 
ADD COLUMN bukti_bayar VARCHAR(255) NULL 
AFTER metode_pembayaran;
```

**Note:** Aplikasi tetap berfungsi tanpa SQL di atas!

---

## ✅ TESTING

### Test sebagai User:
1. Checkout dengan metode "Transfer" atau "QRIS"
2. Buka Riwayat → Klik "📤 Upload Bukti"
3. Upload foto → Pastikan muncul "✓ Bukti Terupload"

### Test sebagai Admin:
1. Buka Kelola Pesanan
2. Cari pesanan yang sudah upload bukti
3. Klik "📸 Lihat Bukti" → Modal muncul
4. Test tombol "🔍 Buka di Tab Baru"
5. Test close dengan ESC atau klik outside

---

## 🎨 UI PREVIEW

**Admin View:**
```
┌─────────────────────────────────────────────────┐
│ Pesanan | User | Meja | Total | Status | Bukti  │
├─────────────────────────────────────────────────┤
│ #123    | John | 5    | 50K   | Baru   | 📸 Lihat│  ← Klik ini
│ #124    | Jane | 3    | 30K   | Baru   | Belum   │
└─────────────────────────────────────────────────┘
```

**Modal Popup:**
```
┌───────────────────────────────────────┐
│ 📸 Bukti Pembayaran - Pesanan #123  ×│
├───────────────────────────────────────┤
│                                       │
│         [Gambar Bukti Transfer]       │
│                                       │
│  🔍 Buka di Tab Baru  │  Tutup       │
└───────────────────────────────────────┘
```

---

## 🚀 NEXT IMPROVEMENTS (Optional)

- [ ] Email notification ke admin saat user upload bukti
- [ ] Verifikasi/approval system untuk admin
- [ ] Compress image sebelum upload
- [ ] Multiple file upload
- [ ] OCR untuk auto-detect amount

---

## 💡 TROUBLESHOOTING

**Tombol "Upload Bukti" tidak muncul?**
- Pastikan metode pembayaran = "Transfer" atau "QRIS"
- Pastikan status pesanan belum "Selesai"

**Admin tidak bisa lihat bukti?**
- Pastikan file ada di folder `uploads/bukti_bayar/`
- Cek permission folder (chmod 777)

**Upload gagal?**
- Cek ukuran file (max 5MB)
- Cek format file (hanya JPG, PNG)
- Pastikan folder `uploads/bukti_bayar/` ada dan writable

---

**Status:** ✅ READY TO USE!

**Last Update:** 11 November 2025
