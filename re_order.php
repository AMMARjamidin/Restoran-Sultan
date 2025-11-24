<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user']['id'];
$pesanan_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Cek apakah pesanan milik user ini
$check = mysqli_query($conn, "SELECT * FROM pesanan WHERE id_pesanan = $pesanan_id AND id_user = $user_id");
if (mysqli_num_rows($check) == 0) {
    $_SESSION['error_message'] = 'Pesanan tidak ditemukan!';
    header("Location: riwayat.php");
    exit;
}

// Ambil detail pesanan
$detail_query = "SELECT dp.menu_id, dp.jumlah FROM detail_pesanan dp WHERE dp.pesanan_id = $pesanan_id";
$detail_result = mysqli_query($conn, $detail_query);

if ($detail_result && mysqli_num_rows($detail_result) > 0) {
    // Inisialisasi keranjang jika belum ada
    if (!isset($_SESSION['keranjang'])) {
        $_SESSION['keranjang'] = [];
    }
    
    // Tambahkan semua item dari pesanan lama ke keranjang
    $total_items = 0;
    while ($item = mysqli_fetch_assoc($detail_result)) {
        $menu_id = $item['menu_id'];
        $jumlah = $item['jumlah'];
        
        // Cek apakah menu masih ada
        $menu_check = mysqli_query($conn, "SELECT id FROM menu WHERE id = $menu_id");
        if (mysqli_num_rows($menu_check) > 0) {
            if (!isset($_SESSION['keranjang'][$menu_id]) || !is_array($_SESSION['keranjang'][$menu_id])) {
                $existing_jumlah = isset($_SESSION['keranjang'][$menu_id]) && !is_array($_SESSION['keranjang'][$menu_id])
                    ? (int)$_SESSION['keranjang'][$menu_id]
                    : 0;
                $_SESSION['keranjang'][$menu_id] = [
                    'jumlah' => $existing_jumlah,
                    'pedas' => null,
                    'manis' => null,
                ];
            }
            $_SESSION['keranjang'][$menu_id]['jumlah'] += $jumlah;
            
            // Batasi maksimal 99
            if ($_SESSION['keranjang'][$menu_id]['jumlah'] > 99) {
                $_SESSION['keranjang'][$menu_id]['jumlah'] = 99;
            }
            
            $total_items++;
        }
    }
    
    if ($total_items > 0) {
        $_SESSION['success_message'] = "Berhasil menambahkan $total_items item ke keranjang!";
    } else {
        $_SESSION['error_message'] = "Menu dari pesanan tersebut sudah tidak tersedia!";
    }
} else {
    $_SESSION['error_message'] = 'Tidak ada detail pesanan!';
}

header("Location: keranjang.php");
exit;
?>
