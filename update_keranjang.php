<?php
session_start();
include 'config.php';

// pastikan user sudah login
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// Handle update jumlah keranjang
if (isset($_POST['id_menu']) && isset($_POST['action'])) {
    $id_menu = (int)$_POST['id_menu'];
    $action = $_POST['action'];
    
    // Pastikan item ada di keranjang
    if (isset($_SESSION['keranjang'][$id_menu])) {
        // normalisasi struktur
        if (!is_array($_SESSION['keranjang'][$id_menu])) {
            $_SESSION['keranjang'][$id_menu] = [
                'jumlah' => (int)$_SESSION['keranjang'][$id_menu],
                'pedas' => null,
                'manis' => null,
            ];
        }
        $jumlah_sekarang = (int)($_SESSION['keranjang'][$id_menu]['jumlah'] ?? 0);
        
        if ($action == 'tambah') {
            // Tambah 1
            $_SESSION['keranjang'][$id_menu]['jumlah'] = min($jumlah_sekarang + 1, 99);
        } elseif ($action == 'kurang') {
            // Kurang 1, minimum 1
            if ($jumlah_sekarang > 1) {
                $_SESSION['keranjang'][$id_menu]['jumlah'] = $jumlah_sekarang - 1;
            }
        } elseif ($action == 'update' && isset($_POST['jumlah'])) {
            // Update manual dari input
            $jumlah_baru = (int)$_POST['jumlah'];
            if ($jumlah_baru > 0 && $jumlah_baru <= 99) {
                $_SESSION['keranjang'][$id_menu]['jumlah'] = $jumlah_baru;
            } elseif ($jumlah_baru <= 0) {
                // Hapus jika 0
                unset($_SESSION['keranjang'][$id_menu]);
            }
        }
    }
}

// Legacy support untuk old format
if (isset($_POST['id']) && isset($_POST['jumlah'])) {
    $id = $_POST['id'];
    $jumlah = intval($_POST['jumlah']);
    
    // update jumlah item di keranjang
    if ($jumlah > 0) {
        if (!isset($_SESSION['keranjang'][$id]) || !is_array($_SESSION['keranjang'][$id])) {
            $_SESSION['keranjang'][$id] = [
                'jumlah' => 0,
                'pedas' => null,
                'manis' => null,
            ];
        }
        $_SESSION['keranjang'][$id]['jumlah'] = $jumlah;
    } else {
        // kalau jumlah 0 atau kurang, hapus dari keranjang
        unset($_SESSION['keranjang'][$id]);
    }
}

header("Location: keranjang.php");
exit;
?>
