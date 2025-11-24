<?php
session_start();
include 'config.php';

// Cek apakah sudah login
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// Ambil daftar nomor meja unik
$query = "SELECT DISTINCT no_meja FROM pesanan ORDER BY no_meja ASC";
$result = mysqli_query($conn, $query);

// Cek error query
if (!$result) {
    die("Query gagal: " . mysqli_error($conn));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Nomor Meja</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { font-family: Arial, sans-serif; background: #f8f8f8; padding: 20px; }
        h2 { color: #333; }
        table { border-collapse: collapse; width: 50%; background: #fff; box-shadow: 0 0 5px #ccc; }
        th, td { border: 1px solid #ccc; padding: 10px; text-align: center; }
        th { background: #eee; }
        a { text-decoration: none; color: blue; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <h2>📋 Daftar Nomor Meja yang Sedang Pesan</h2>
    <table>
        <tr>
            <th>No</th>
            <th>Nomor Meja</th>
            <th>Aksi</th>
        </tr>
        <?php
        $no = 1;
        if (mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
                echo "<tr>
                        <td>{$no}</td>
                        <td>Meja {$row['no_meja']}</td>
                        <td><a href='detail_meja.php?meja={$row['no_meja']}'>Lihat Pesanan</a></td>
                      </tr>";
                $no++;
            }
        } else {
            echo "<tr><td colspan='3'>Belum ada pesanan</td></tr>";
        }
        ?>
    </table>
</body>
</html>
