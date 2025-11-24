<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$id_pesanan = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user']['id'];

// Ambil data pesanan
$query = mysqli_query($conn, "SELECT * FROM pesanan WHERE id_pesanan = $id_pesanan AND id_user = $user_id");

if (mysqli_num_rows($query) == 0) {
    die("Pesanan tidak ditemukan!");
}

$pesanan = mysqli_fetch_assoc($query);

// Generate QR Code data (format QRIS Indonesia)
// Format: BRI.MERCHANT_ID.AMOUNT.ORDER_ID
$merchant_id = "123456789"; // ID Merchant (contoh)
$amount = $pesanan['total'];
$order_id = str_pad($id_pesanan, 6, '0', STR_PAD_LEFT);

// QR Code content
$qr_content = "00020101021226670016COM.MERCHANT.WWW01189360050300000898740214$merchant_id\n5204581453033605802ID5913RESTO DIGITAL6007Jakarta61051234062070703$order_id\n5303360540{$amount}63047C3E";

// Untuk production, gunakan QR Code library seperti phpqrcode
// Sementara kita pakai API dari Google Charts (deprecated tapi masih bisa untuk demo)
$qr_url = "https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl=" . urlencode($qr_content) . "&choe=UTF-8";

// Atau gunakan API QR Server (lebih modern)
$qr_url_alt = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($qr_content);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code QRIS - Pesanan #<?= $id_pesanan ?></title>
    <link rel="stylesheet" href="styles.css">
    <style>
        body {
            background: #f3f4f6;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .qr-container {
            max-width: 500px;
            margin: 40px auto;
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            padding: 40px;
            text-align: center;
        }
        .qr-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 24px;
            border-radius: 12px;
            margin-bottom: 30px;
        }
        .qr-code {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin: 30px 0;
        }
        .amount {
            font-size: 48px;
            font-weight: 700;
            color: #1f2937;
            margin: 20px 0;
        }
        .instructions {
            background: #fef3c7;
            padding: 20px;
            border-radius: 8px;
            text-align: left;
            margin: 20px 0;
            border-left: 4px solid #f59e0b;
        }
        .instructions ol {
            margin: 12px 0;
            padding-left: 20px;
        }
        .instructions li {
            margin: 8px 0;
            color: #78350f;
        }
        .btn {
            display: inline-block;
            padding: 14px 28px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            margin: 8px;
            transition: all 0.3s;
        }
        .btn-primary {
            background: #3b82f6;
            color: white;
        }
        .btn-primary:hover {
            background: #2563eb;
            transform: translateY(-2px);
        }
        .btn-secondary {
            background: #6b7280;
            color: white;
        }
        .btn-secondary:hover {
            background: #4b5563;
        }
        .countdown {
            font-size: 18px;
            font-weight: 600;
            color: #dc2626;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="qr-container">
        <div class="qr-header">
            <h1 style="margin: 0; font-size: 24px;">📱 Pembayaran QRIS</h1>
            <p style="margin: 8px 0 0 0; opacity: 0.9;">Pesanan #<?= str_pad($id_pesanan, 6, '0', STR_PAD_LEFT) ?></p>
        </div>
        
        <div>
            <p style="color: #6b7280; margin-bottom: 12px;">Total Pembayaran:</p>
            <div class="amount">Rp<?= number_format($amount, 0, ',', '.') ?></div>
        </div>
        
        <div class="qr-code">
            <img src="<?= $qr_url_alt ?>" alt="QR Code QRIS" style="max-width: 100%; height: auto;">
            <p style="color: #6b7280; font-size: 14px; margin-top: 16px;">Scan QR Code dengan aplikasi pembayaran Anda</p>
        </div>
        
        <div class="instructions">
            <h3 style="margin: 0 0 12px 0; color: #92400e;">📋 Cara Pembayaran:</h3>
            <ol>
                <li>Buka aplikasi pembayaran (GoPay, OVO, Dana, dll)</li>
                <li>Pilih menu <strong>Scan QR / QRIS</strong></li>
                <li>Arahkan kamera ke QR Code di atas</li>
                <li>Periksa jumlah pembayaran</li>
                <li>Konfirmasi dan selesaikan pembayaran</li>
            </ol>
        </div>
        
        <div class="countdown">
            ⏱️ QR Code berlaku selama: <span id="timer">15:00</span>
        </div>
        
        <div style="margin-top: 30px;">
            <a href="riwayat.php" class="btn btn-primary">✓ Saya Sudah Bayar</a>
            <a href="pembayaran.php" class="btn btn-secondary">← Kembali</a>
        </div>
        
        <p style="color: #6b7280; font-size: 13px; margin-top: 30px;">
            💡 <strong>Tips:</strong> Screenshot QR Code ini jika ingin membayar nanti
        </p>
    </div>
    
    <script>
        // Countdown timer 15 menit
        let timeLeft = 15 * 60; // 15 minutes in seconds
        
        function updateTimer() {
            const minutes = Math.floor(timeLeft / 60);
            const seconds = timeLeft % 60;
            document.getElementById('timer').textContent = 
                `${minutes}:${seconds.toString().padStart(2, '0')}`;
            
            if (timeLeft > 0) {
                timeLeft--;
                setTimeout(updateTimer, 1000);
            } else {
                document.getElementById('timer').textContent = 'KADALUARSA';
                document.getElementById('timer').style.color = '#dc2626';
                alert('QR Code telah kadaluarsa. Silakan generate ulang.');
            }
        }
        
        updateTimer();
        
        // Auto check payment status every 10 seconds
        setInterval(() => {
            // TODO: Implement payment verification via AJAX
            console.log('Checking payment status...');
        }, 10000);
    </script>
</body>
</html>
