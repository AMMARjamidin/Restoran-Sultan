<?php
session_start();
include 'config.php';

if (isset($_GET['id'])) {
    $id_menu = (int)$_GET['id'];

    if (!isset($_SESSION['keranjang'])) {
        $_SESSION['keranjang'] = [];
    }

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

    $_SESSION['keranjang'][$id_menu]['jumlah'] = min(($_SESSION['keranjang'][$id_menu]['jumlah'] ?? 0) + 1, 99);

    header("Location: keranjang.php");
    exit;
} else {
    echo "Tidak ada menu yang dipilih.";
}
?>
