# ⚡ QUICK FIX - BUKTI BAYAR BELUM MUNCUL

## 🚀 SOLUSI TERCEPAT (2 LANGKAH)

### **STEP 1: Auto Setup Database**
1. Login sebagai **Admin**
2. Buka: `http://localhost/kerja_projek/admin/setup_bukti_bayar.php`
3. Klik tombol yang muncul
4. ✅ SELESAI!

### **STEP 2: Refresh & Test**
1. Buka: `admin/pesanan.php`
2. Cek kolom "Bukti Bayar"
3. Jika user sudah upload, akan muncul tombol **"📸 Lihat Bukti"**

---

## 🔍 CEK STATUS & DEBUG

### **Cek Status Lengkap:**
Buka: `http://localhost/kerja_projek/admin/debug_bukti_bayar.php`

**Akan menampilkan:**
- ✓ Status kolom database
- ✓ Status folder upload
- ✓ List semua file yang sudah diupload
- ✓ Data pesanan dengan bukti bayar
- ✓ Pesanan Transfer/QRIS yang belum upload

---

## 🎯 AKSES CEPAT DI ADMIN PANEL

Di halaman **Kelola Pesanan**, klik tombol:
- **🔍 Debug Bukti** → Lihat status lengkap
- **🔧 Setup** → Auto-create kolom database

---

## 📋 TROUBLESHOOTING

### **Masalah: Tombol belum muncul setelah setup**
✅ **Solusi:**
1. Clear cache browser (Ctrl+F5)
2. Refresh halaman pesanan
3. Pastikan user sudah upload bukti (cek di Debug)

### **Masalah: File tidak ada di folder**
✅ **Solusi:**
1. User perlu upload ulang dari Riwayat Pesanan
2. Pastikan folder `uploads/bukti_bayar/` writable (777)

### **Masalah: Error SQL duplicate column**
✅ **Solusi:**
- Artinya kolom sudah ada, skip setup
- Langsung cek di Debug apakah ada data

---

## ✅ CHECKLIST

Setelah semua fix, pastikan:
- [x] Kolom `bukti_bayar` ada di database
- [x] Folder `uploads/bukti_bayar/` ada & writable
- [x] User bisa upload bukti dari Riwayat
- [x] Admin bisa klik "📸 Lihat Bukti"
- [x] Modal popup muncul dengan gambar

---

## 💡 CARA KERJA SISTEM

```
USER                                    ADMIN
  │                                       │
  ├─ Checkout (Transfer/QRIS)            │
  │                                       │
  ├─ Riwayat → Klik "📤 Upload"          │
  │                                       │
  ├─ Pilih foto → Upload ───────────────►│
  │                                       │
  │  File saved:                          │
  │  uploads/bukti_bayar/                 │
  │  bukti_123_1699999999.jpg            │
  │                                       │
  │                                       ├─ Pesanan → Kolom "Bukti Bayar"
  │                                       │
  │                                       ├─ Klik "📸 Lihat Bukti"
  │                                       │
  │                                       ├─ Modal popup tampil gambar
  │                                       │
  │                                       ├─ Verifikasi ✓
  │                                       │
  │◄──── Update Status "Diproses" ───────┤
  │                                       │
```

---

## 🎊 STATUS SEKARANG

✅ **Fitur sudah diperbaiki dengan:**
1. Auto-create kolom database
2. Fallback detection file di folder
3. Debug tool untuk troubleshoot
4. Setup tool untuk quick fix
5. Defensive coding (no error jika kolom belum ada)

**SEMUA SIAP PAKAI!**

---

## 📱 QUICK LINKS

- Setup: `admin/setup_bukti_bayar.php`
- Debug: `admin/debug_bukti_bayar.php`
- Pesanan: `admin/pesanan.php`

---

**Last Update:** 11 November 2025 23:46
