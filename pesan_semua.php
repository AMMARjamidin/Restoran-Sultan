<?php
session_start();
include 'config.php';

// Pastikan user sudah login
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// Inisialisasi keranjang jika belum ada
if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

// Proses pesanan jika ada data POST
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['jumlah'])) {
    $jumlah_array = $_POST['jumlah'];
    $level_pedas_post = isset($_POST['level_pedas']) ? $_POST['level_pedas'] : [];
    $level_manis_post = isset($_POST['level_manis']) ? $_POST['level_manis'] : [];
    $total_item_ditambahkan = 0;
    
    // Loop melalui semua menu yang dipilih
    foreach ($jumlah_array as $id_menu => $jumlah) {
        $id_menu = (int)$id_menu;
        $jumlah = (int)$jumlah;
        
        // Hanya proses jika jumlah > 0
        if ($jumlah > 0) {
            // Cek apakah menu ada di database
            $check_query = mysqli_query($conn, "SELECT kategori FROM menu WHERE id = $id_menu");
            
            if ($check_query && mysqli_num_rows($check_query) > 0) {
                $menu_row = mysqli_fetch_assoc($check_query);
                $kategori = $menu_row['kategori'];

                // siapkan struktur array untuk item di keranjang
                if (!isset($_SESSION['keranjang'][$id_menu]) || !is_array($_SESSION['keranjang'][$id_menu])) {
                    $existing_jumlah = isset($_SESSION['keranjang'][$id_menu]) && !is_array($_SESSION['keranjang'][$id_menu])
                        ? (int)$_SESSION['keranjang'][$id_menu]
                        : 0;
                    $_SESSION['keranjang'][$id_menu] = [
                        'jumlah' => $existing_jumlah,
                        'pedas' => null,
                        'manis' => null,
                    ];
                }

                // update jumlah
                $_SESSION['keranjang'][$id_menu]['jumlah'] += $jumlah;
                if ($_SESSION['keranjang'][$id_menu]['jumlah'] > 99) {
                    $_SESSION['keranjang'][$id_menu]['jumlah'] = 99;
                }

                // simpan level pedas/manis jika dikirim
                if ($kategori === 'makanan' && isset($level_pedas_post[$id_menu])) {
                    $_SESSION['keranjang'][$id_menu]['pedas'] = (int)$level_pedas_post[$id_menu];
                }
                if ($kategori === 'minuman' && isset($level_manis_post[$id_menu]) && $level_manis_post[$id_menu] !== '') {
                    $_SESSION['keranjang'][$id_menu]['manis'] = (int)$level_manis_post[$id_menu];
                }
                
                $total_item_ditambahkan++;
            }
        }
    }
    
    // Set pesan sukses
    if ($total_item_ditambahkan > 0) {
        $_SESSION['success_message'] = "Berhasil menambahkan $total_item_ditambahkan item ke keranjang!";
        header("Location: keranjang.php");
    } else {
        $_SESSION['error_message'] = "Tidak ada item yang dipilih. Silakan pilih menu terlebih dahulu.";
        header("Location: index.php");
    }
    exit;
}

// Jika tidak ada data POST, redirect ke index
header("Location: index.php");
exit;
?>
