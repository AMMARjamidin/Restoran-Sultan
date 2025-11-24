<?php
session_start();
include 'config.php';

// Pastikan user login
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$id_user = $_SESSION['user']['id'];

// Cek apakah kolom bukti_bayar ada
$check_column = mysqli_query($conn, "SHOW COLUMNS FROM pesanan LIKE 'bukti_bayar'");
$has_bukti_column = mysqli_num_rows($check_column) > 0;

// Ambil data pesanan user
$query = "SELECT * FROM pesanan WHERE id_user='$id_user' ORDER BY tanggal DESC";
$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pesanan</title>
    <link rel="stylesheet" href="riwayat.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container">
        <h2>📜 Riwayat Pesanan</h2>
        
        <?php if (isset($_SESSION['success_message'])): ?>
            <div style="background:#d1fae5;color:#065f46;padding:12px;border-radius:8px;margin-bottom:16px;border:1px solid #6ee7b7;">
                ✅ <?= htmlspecialchars($_SESSION['success_message']) ?>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div style="background:#fee2e2;color:#991b1b;padding:12px;border-radius:8px;margin-bottom:16px;border:1px solid #fca5a5;">
                ❌ <?= htmlspecialchars($_SESSION['error_message']) ?>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>No Meja</th>
                    <th>Total</th>
                    <th>Metode Pembayaran</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = 1;
                if (mysqli_num_rows($result) > 0) {
                    while ($row = mysqli_fetch_assoc($result)) {
                        $row_id = $row['id_pesanan'];
                        echo "<tr>
                                <td>".$no++."</td>
                                <td>".$row['tanggal']."</td>
                                <td>".$row['no_meja']."</td>
                                <td>Rp ".number_format($row['total'], 0, ',', '.')."</td>
                                <td>".$row['metode_pembayaran']."</td>
                                <td><span class='status-badge status-".$row['status']."'>".$row['status']."</span></td>
                                <td>
                                    <button class='btn-detail' onclick='toggleDetail(".$row_id.")'>👁️ Lihat</button>";
                        
                        // Tambahkan tombol batal jika status masih Baru
                        if ($row['status'] == 'Baru') {
                            echo " <a href='batal_pesanan.php?id=".$row_id."' class='btn-cancel' onclick='return confirm(\"Yakin ingin membatalkan pesanan ini?\")'>❌ Batal</a>";
                        }
                        
                        // Tombol upload bukti bayar untuk metode transfer/QRIS
                        $bukti_bayar = $has_bukti_column && isset($row['bukti_bayar']) ? $row['bukti_bayar'] : '';
                        if (($row['metode_pembayaran'] == 'QRIS' || $row['metode_pembayaran'] == 'Transfer') && empty($bukti_bayar) && $row['status'] != 'Selesai') {
                            echo " <a href='upload_bukti_bayar.php?id=".$row_id."' class='btn-upload'>📤 Upload Bukti</a>";
                        } elseif (!empty($bukti_bayar)) {
                            echo " <span style='color: #10b981; font-size: 12px; font-weight: 600;'>✓ Bukti Terupload</span>";
                        }
                        
                        // Tombol re-order untuk pesanan selesai
                        if ($row['status'] == 'Selesai') {
                            echo " <a href='re_order.php?id=".$row_id."' class='btn-reorder'>🔄 Pesan Lagi</a>";
                        }
                        
                        echo "</td>
                              </tr>";
                        
                        // Baris detail yang bisa di-expand
                        echo "<tr class='detail-row' id='detail-".$row_id."' >
                                <td colspan='7' class='detail-content'>";

                        // Catatan pesanan jika ada
                        if (!empty($row['catatan'])) {
                            echo "<div style='background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:10px;margin-bottom:10px;'>
                                    <div style='color:#6b7280;font-size:12px;'>📝 Catatan</div>
                                    <div style='font-weight:600;font-size:13px;white-space:pre-wrap;'>".nl2br(htmlspecialchars($row['catatan']))."</div>
                                  </div>";
                        }
                        
                        // Query detail pesanan
                        $detail_query = "SELECT dp.jumlah, m.nama, m.harga 
                                         FROM detail_pesanan dp 
                                         JOIN menu m ON dp.menu_id = m.id 
                                         WHERE dp.pesanan_id = '".$row_id."'";
                        $detail_result = mysqli_query($conn, $detail_query);
                        
                        if ($detail_result && mysqli_num_rows($detail_result) > 0) {
                            echo "<strong style='color:#059669; font-size:14px; display:block; margin-bottom:8px;'>🍽️ Detail Pesanan:</strong>";
                            echo "<table class='detail-table'>
                                    <tr>
                                        <th style='text-align:left;'>Item Menu</th>
                                        <th style='text-align:center;'>Jumlah</th>
                                        <th style='text-align:right;'>Harga</th>
                                        <th style='text-align:right;'>Subtotal</th>
                                    </tr>";
                            
                            while ($detail = mysqli_fetch_assoc($detail_result)) {
                                $subtotal = $detail['harga'] * $detail['jumlah'];
                                echo "<tr>
                                        <td style='text-align:left;'>".htmlspecialchars($detail['nama'])."</td>
                                        <td style='text-align:center; font-weight:600;'>".(int)$detail['jumlah']."x</td>
                                        <td style='text-align:right;'>Rp ".number_format($detail['harga'], 0, ',', '.')."</td>
                                        <td style='text-align:right; font-weight:600; color:#059669;'>Rp ".number_format($subtotal, 0, ',', '.')."</td>
                                      </tr>";
                            }
                            
                            echo "</table>";
                        } else {
                            echo "<p>Tidak ada detail pesanan.</p>";
                        }
                        
                        echo "</td></tr>";
                    }
                } else {
                    echo "<tr><td colspan='7'>Belum ada pesanan.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>

    <script>
    function toggleDetail(id) {
        var detailRow = document.getElementById('detail-' + id);
        if (detailRow.classList.contains('show')) {
            detailRow.classList.remove('show');
        } else {
            detailRow.classList.add('show');
        }
    }
    </script>
</body>
</html>
