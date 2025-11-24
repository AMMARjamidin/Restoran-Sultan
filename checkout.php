<?php
session_start();
include 'config.php';

// pastikan user sudah login
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// kalau keranjang kosong
if (!isset($_SESSION['keranjang']) || count($_SESSION['keranjang']) == 0) {
    echo "Keranjang kosong, silakan pilih menu dulu.";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_user = $_SESSION['user']['id'];
    $no_meja = $_POST['no_meja'];
    $tanggal = date("Y-m-d H:i:s");

    // simpan ke tabel pesanan
    mysqli_query($conn, "INSERT INTO pesanan (id_user, tanggal, no_meja) VALUES ('$id_user', '$tanggal', '$no_meja')");
    $id_pesanan = mysqli_insert_id($conn);

    // simpan detail pesanan
    foreach ($_SESSION['keranjang'] as $id_menu => $item) {
        $jumlah = is_array($item) ? (int)($item['jumlah'] ?? 0) : (int)$item;
        if ($jumlah <= 0) continue;
        mysqli_query($conn, "INSERT INTO detail_pesanan (id_pesanan, id_menu, jumlah) 
                             VALUES ('$id_pesanan', '$id_menu', '$jumlah')");
    }

    // kosongkan keranjang
    unset($_SESSION['keranjang']);

    // redirect ke riwayat
    header("Location: riwayat.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Checkout</title>
</head>
<body>
    <h2>Checkout</h2>
    <form method="POST">
        <label>Nomor Meja:</label>
        <input type="number" name="no_meja" required>
        <button type="submit">Selesaikan Pesanan</button>
    </form>
</body>
</html>
