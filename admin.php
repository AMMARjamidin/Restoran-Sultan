<?php
session_start();
include 'config.php';

// Pastikan admin sudah login
if (!isset($_SESSION['admin'])) {
    header("Location: admin/login.php");
    exit;
}

// Ambil data semua riwayat pesanan
$query = "SELECT r.*, u.nama as nama_user 
          FROM riwayat r 
          JOIN user u ON r.user_id = u.id 
          ORDER BY r.tanggal DESC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Riwayat Pesanan - Admin</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h2 { margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        table, th, td { border: 1px solid #ccc; }
        th, td { padding: 10px; text-align: center; }
        th { background: #f2f2f2; }
        .topbar { margin-bottom: 20px; }
    </style>
</head>
<body>

<div class="topbar">
    <h2>📜 Riwayat Pesanan (Admin)</h2>
    <a href="dashboard.php">🏠 Dashboard</a> | 
    <a href="menu.php">🍔 Kelola Menu</a> | 
    <a href="logout.php">🚪 Logout</a>
</div>
<hr>

<?php
if (mysqli_num_rows($result) > 0) {
    echo "<table>";
    echo "<tr>
            <th>User</th>
            <th>Nama Menu</th>
            <th>Jumlah</th>
            <th>Harga</th>
            <th>Total</th>
            <th>Tanggal</th>
          </tr>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>" . $row['nama_user'] . "</td>";
        echo "<td>" . $row['nama_menu'] . "</td>";
        echo "<td>" . $row['jumlah'] . "</td>";
        echo "<td>Rp " . number_format($row['harga'], 0, ',', '.') . "</td>";
        echo "<td>Rp " . number_format($row['total'], 0, ',', '.') . "</td>";
        echo "<td>" . $row['tanggal'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>Belum ada pesanan masuk.</p>";
}
?>

</body>
</html>
