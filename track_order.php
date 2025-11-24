<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user']['id'];
$id_pesanan = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Ambil data pesanan
$query = mysqli_query($conn, "
    SELECT p.*, u.nama as nama_user 
    FROM pesanan p 
    JOIN user u ON p.id_user = u.id 
    WHERE p.id_pesanan = $id_pesanan AND p.id_user = $user_id
");

if (mysqli_num_rows($query) == 0) {
    die("Pesanan tidak ditemukan!");
}

$pesanan = mysqli_fetch_assoc($query);

// Status tracking steps
$steps = [
    ['status' => 'Baru', 'icon' => '📝', 'label' => 'Pesanan Diterima', 'desc' => 'Pesanan Anda telah diterima'],
    ['status' => 'Diproses', 'icon' => '👨‍🍳', 'label' => 'Sedang Dimasak', 'desc' => 'Chef sedang menyiapkan makanan Anda'],
    ['status' => 'Siap', 'icon' => '✅', 'label' => 'Siap Disajikan', 'desc' => 'Pesanan siap untuk disajikan'],
    ['status' => 'Selesai', 'icon' => '🎉', 'label' => 'Selesai', 'desc' => 'Selamat menikmati!'],
];

$current_step = 0;
foreach ($steps as $index => $step) {
    if ($step['status'] == $pesanan['status']) {
        $current_step = $index;
        break;
    }
}

// Ambil detail menu
$detail_query = mysqli_query($conn, "
    SELECT dp.*, m.nama, m.harga 
    FROM detail_pesanan dp 
    JOIN menu m ON dp.menu_id = m.id 
    WHERE dp.pesanan_id = $id_pesanan
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Pesanan #<?= $id_pesanan ?></title>
    <link rel="stylesheet" href="styles.css">
    <style>
        body {
            background: #f3f4f6;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .container {
            max-width: 800px;
            margin: 30px auto;
            padding: 0 20px;
        }
        .tracking-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 24px;
        }
        .tracking-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .order-number {
            font-size: 32px;
            font-weight: 700;
            margin: 10px 0;
        }
        .timeline {
            padding: 40px 30px;
        }
        .timeline-step {
            display: flex;
            gap: 20px;
            position: relative;
            padding-bottom: 40px;
        }
        .timeline-step:last-child {
            padding-bottom: 0;
        }
        .timeline-step::before {
            content: '';
            position: absolute;
            left: 29px;
            top: 60px;
            bottom: 0;
            width: 2px;
            background: #e5e7eb;
        }
        .timeline-step:last-child::before {
            display: none;
        }
        .timeline-step.active::before {
            background: #3b82f6;
        }
        .step-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            flex-shrink: 0;
            position: relative;
            z-index: 1;
            border: 4px solid white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .timeline-step.completed .step-icon {
            background: #10b981;
        }
        .timeline-step.active .step-icon {
            background: #3b82f6;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { transform: scale(1); box-shadow: 0 2px 8px rgba(59, 130, 246, 0.4); }
            50% { transform: scale(1.05); box-shadow: 0 4px 16px rgba(59, 130, 246, 0.6); }
        }
        .step-content {
            flex: 1;
            padding-top: 8px;
        }
        .step-label {
            font-size: 20px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 4px;
        }
        .step-desc {
            color: #6b7280;
            font-size: 14px;
        }
        .timeline-step.active .step-label {
            color: #3b82f6;
        }
        .timeline-step.completed .step-label {
            color: #10b981;
        }
        .order-details {
            padding: 30px;
            border-top: 2px solid #f3f4f6;
        }
        .detail-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e5e7eb;
        }
        .detail-item:last-child {
            border-bottom: none;
        }
        .btn-back {
            display: inline-block;
            background: #3b82f6;
            color: white;
            padding: 14px 28px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-back:hover {
            background: #2563eb;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }
        .refresh-notice {
            background: #fef3c7;
            padding: 16px;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 20px;
            border-left: 4px solid #f59e0b;
            font-size: 14px;
            color: #92400e;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container">
        <div class="refresh-notice">
            🔄 Halaman akan refresh otomatis setiap 30 detik · Terakhir update: <?= date('H:i:s') ?>
        </div>
        
        <div class="tracking-card">
            <div class="tracking-header">
                <h1 style="margin: 0; font-size: 24px;">📦 Track Pesanan Anda</h1>
                <div class="order-number">#<?= str_pad($id_pesanan, 6, '0', STR_PAD_LEFT) ?></div>
                <p style="opacity: 0.9; margin: 0;">Meja <?= $pesanan['no_meja'] ?> · <?= date('d M Y, H:i', strtotime($pesanan['tanggal'])) ?></p>
            </div>
            
            <div class="timeline">
                <?php foreach ($steps as $index => $step): 
                    $is_completed = $index < $current_step;
                    $is_active = $index == $current_step;
                    $class = $is_completed ? 'completed' : ($is_active ? 'active' : '');
                ?>
                    <div class="timeline-step <?= $class ?>">
                        <div class="step-icon"><?= $step['icon'] ?></div>
                        <div class="step-content">
                            <div class="step-label"><?= $step['label'] ?></div>
                            <div class="step-desc"><?= $step['desc'] ?></div>
                            <?php if ($is_active): ?>
                                <div style="margin-top: 8px; padding: 8px 12px; background: #dbeafe; color: #1e40af; border-radius: 6px; display: inline-block; font-size: 13px; font-weight: 600;">
                                    ⏱️ Status Saat Ini
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="order-details">
                <h3 style="margin: 0 0 20px 0; color: #1f2937;">📋 Detail Pesanan</h3>
                <?php while ($item = mysqli_fetch_assoc($detail_query)): ?>
                    <div class="detail-item">
                        <div>
                            <strong><?= htmlspecialchars($item['nama']) ?></strong>
                            <span style="color: #6b7280;"> x<?= $item['jumlah'] ?></span>
                        </div>
                        <div style="font-weight: 700; color: #1f2937;">
                            Rp<?= number_format($item['harga'] * $item['jumlah'], 0, ',', '.') ?>
                        </div>
                    </div>
                <?php endwhile; ?>
                
                <div class="detail-item" style="font-size: 20px; font-weight: 700; color: #1f2937; padding-top: 20px; margin-top: 20px; border-top: 2px solid #e5e7eb;">
                    <div>TOTAL</div>
                    <div style="color: #3b82f6;">Rp<?= number_format($pesanan['total'], 0, ',', '.') ?></div>
                </div>
            </div>
        </div>
        
        <div style="text-align: center;">
            <a href="riwayat.php" class="btn-back">← Kembali ke Riwayat</a>
        </div>
    </div>
    
    <script>
        // Auto refresh setiap 30 detik
        setTimeout(() => {
            location.reload();
        }, 30000);
    </script>
</body>
</html>
