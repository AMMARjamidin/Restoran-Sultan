# 🍽️ Kategori Menu - Website Pemesanan Makanan

## Kategori yang Tersedia

### 1. 🍽️ Makanan
Menu makanan utama seperti:
- Nasi Goreng
- Mie Goreng
- Ayam Bakar
- Sate
- Bakso
- dll.

### 2. 🥤 Minuman
Menu minuman seperti:
- Es Teh
- Es Jeruk
- Jus Buah
- Kopi
- Teh Hangat
- Air Mineral
- dll.

### 3. 🍰 Dessert (BARU!)
Menu penutup / hidangan manis seperti:
- Kue
- Puding
- Ice Cream
- Pancake
- Brownies
- Donat
- Pie
- Cookies
- dll.

---

## Cara Menambahkan Menu Dessert

### Di Admin Panel:
1. Login ke admin panel
2. Buka **Kelola Menu**
3. Isi form:
   - **Nama Menu**: Contoh "Ice Cream Vanilla"
   - **Harga**: Contoh "15000"
   - **Kategori**: Pilih "🍰 Dessert"
   - **Foto**: Upload foto dessert (opsional)
4. Klik **➕ Tambah**

### Di Halaman User:
1. Klik tab **🍰 Dessert** di navbar
2. Akan tampil semua menu dengan kategori dessert
3. User bisa tambah ke keranjang dan pesan

---

## Navbar Structure

```
[Semua] [🍽️ Makanan] [🥤 Minuman] [🍰 Dessert] [Keranjang] [Riwayat] [Logout]
```

---

## Filter & Search

- **Filter by kategori**: Klik salah satu kategori di navbar
- **Search**: Ketik nama menu di search bar
- **Kombinasi**: Filter kategori + search (contoh: cari "vanilla" di kategori Dessert)

---

## Database Structure

Tabel `menu`:
```
+----------+--------------+
| Field    | Type         |
+----------+--------------+
| id       | int(11)      |
| nama     | varchar(255) |
| harga    | int(11)      |
| kategori | varchar(50)  | <- 'makanan', 'minuman', 'dessert'
| foto     | varchar(255) |
+----------+--------------+
```

---

## Update Log

**2025-11-10:**
- ✅ Tambah kategori Dessert
- ✅ Update navbar dengan emoji
- ✅ Update form admin
- ✅ Update filter di index.php

---

Enjoy! 🎉
