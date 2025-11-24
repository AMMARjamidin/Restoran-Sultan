<?php
session_start();
if(!isset($_SESSION['qris_bayar'])){
    header("Location: index.php");
    exit;
}

$pesanan_id = $_SESSION['qris_bayar'];
unset($_SESSION['qris_bayar']); // hanya sekali tampil
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>QRIS Pembayaran</title>
    <link rel="stylesheet" href="riwayat.css">
    <link rel="stylesheet" href="qris.css">
</head>
<body>
<?php include 'navbar.php'; ?>

<div class="container">
    <h2>Scan QRIS untuk Bayar</h2>
    
    <!-- Foto QRIS -->
    <img src="Qris barcode.jpg" alt="QRIS" class="qr-code">
    
    <p>Setelah scan, klik tombol untuk lanjut ke Riwayat Pesanan</p>
    <a href="riwayat.php" class="btn">✅ Lanjut ke Riwayat</a>
</div>
</body>
</html>
