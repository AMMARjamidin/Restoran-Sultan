<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user']['id'];

// Ambil data user terbaru dari database
$query = mysqli_query($conn, "SELECT * FROM user WHERE id = $user_id");
$user = mysqli_fetch_assoc($query);

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Update session dengan data terbaru
$_SESSION['user'] = $user;

// Statistik user
$total_pesanan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pesanan WHERE id_user = $user_id"))['total'];
$total_belanja = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total), 0) as total FROM pesanan WHERE id_user = $user_id AND status = 'Selesai'"))['total'];
$pesanan_aktif = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pesanan WHERE id_user = $user_id AND status != 'Selesai'"))['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya</title>
    <link rel="stylesheet" href="riwayat.css">
    <style>
        body {
            margin: 0;
            font-family: 'Poppins', Arial, sans-serif;
            background: #065f46; /* hijau tua agar seragam dengan halaman lain */
        }
        .container {
            max-width: 1000px;
            margin: 20px auto;
            padding: 20px;
        }
        .profile-card {
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            padding: 24px 26px;
            margin-bottom: 24px;
        }
        .profile-header {
            display: flex;
            align-items: center;
            gap: 24px;
            padding-bottom: 24px;
            border-bottom: 2px solid #e5e7eb;
        }
        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            color: white;
            position: relative;
            overflow: hidden;
            border: 4px solid #e5e7eb;
        }
        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .upload-badge {
            position: absolute;
            bottom: 0;
            right: 0;
            background: #3b82f6;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 3px solid white;
            cursor: pointer;
            transition: all 0.3s;
        }
        .upload-badge:hover {
            background: #2563eb;
            transform: scale(1.1);
        }
        .profile-info h1 {
            margin: 0 0 8px 0;
            color: #1f2937;
        }
        .profile-info p {
            margin: 4px 0;
            color: #6b7280;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-top: 24px;
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            border-radius: 10px;
            color: white;
            text-align: center;
        }
        .stat-card.green {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        }
        .stat-card.orange {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        }
        .stat-card h3 {
            margin: 0 0 8px 0;
            font-size: 14px;
            opacity: 0.9;
        }
        .stat-card .value {
            font-size: 32px;
            font-weight: bold;
            margin: 0;
        }
        .profile-actions {
            display: flex;
            gap: 12px;
            margin-top: 24px;
        }
        .btn {
            padding: 12px 24px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            display: inline-block;
            cursor: pointer;
            border: none;
            transition: all 0.3s;
        }
        .btn-primary {
            background: #10b981;
            color: #ffffff;
        }
        .btn-primary:hover {
            background: #059669;
        }
        .btn-secondary {
            background: #3b82f6;
            color: #ffffff;
        }
        .btn-secondary:hover {
            background: #2563eb;
        }
        .info-table {
            width: 100%;
            margin-top: 24px;
        }
        .info-table tr {
            border-bottom: 1px solid #e5e7eb;
        }
        .info-table td {
            padding: 12px 0;
        }
        .info-table td:first-child {
            color: #6b7280;
            font-weight: 600;
            width: 150px;
        }
        .info-table td:last-child {
            color: #1f2937;
        }
        .alert {
            padding: 12px 16px;
            margin-bottom: 16px;
            border-radius: 8px;
        }
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #6ee7b7;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container">
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success">
                ✅ <?= htmlspecialchars($_SESSION['success_message']) ?>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <div class="profile-card">
            <div class="profile-header">
                <div class="profile-avatar">
                    <?php if (!empty($user['foto']) && file_exists('uploads/profile/' . $user['foto'])): ?>
                        <img src="uploads/profile/<?= htmlspecialchars($user['foto']) ?>?v=<?= time() ?>" alt="Profile">
                    <?php else: ?>
                        <?= mb_substr($user['nama'], 0, 1) ?>
                    <?php endif; ?>
                    <a href="upload_foto_profile.php" class="upload-badge" title="Upload Foto">📷</a>
                </div>
                <div class="profile-info">
                    <h1><?= htmlspecialchars($user['nama']) ?></h1>
                    <p>✉️ <?= htmlspecialchars($user['email']) ?></p>
                    <p>📅 Bergabung sejak <?= date('d F Y', strtotime($user['created_at'] ?? 'now')) ?></p>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Pesanan</h3>
                    <div class="value"><?= $total_pesanan ?></div>
                </div>
                <div class="stat-card green">
                    <h3>Total Belanja</h3>
                    <div class="value">Rp<?= number_format($total_belanja, 0, ',', '.') ?></div>
                </div>
                <div class="stat-card orange">
                    <h3>Pesanan Aktif</h3>
                    <div class="value"><?= $pesanan_aktif ?></div>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                    <h3>Loyalty Poin</h3>
                    <div class="value">⭐ <?= number_format($user['poin'] ?? 0, 0, ',', '.') ?></div>
                </div>
            </div>

            <table class="info-table">
                <tr>
                    <td>Nama Lengkap</td>
                    <td><?= htmlspecialchars($user['nama']) ?></td>
                </tr>
                <tr>
                    <td>Email</td>
                    <td><?= htmlspecialchars($user['email']) ?></td>
                </tr>
                <tr>
                    <td>Status Akun</td>
                    <td><span style="color: #10b981; font-weight: 600;">✓ Aktif</span></td>
                </tr>
            </table>

            <div class="profile-actions">
                <a href="edit_profile.php" class="btn btn-primary">✏️ Edit Profil</a>
                <a href="ganti_password.php" class="btn btn-secondary">🔒 Ganti Password</a>
                <a href="riwayat.php" class="btn btn-secondary">📜 Lihat Riwayat Pesanan</a>
                <a href="loyalty_rewards.php" class="btn btn-secondary" style="background: #f59e0b;">🎁 Loyalty Rewards</a>
            </div>
        </div>
    </div>
</body>
</html>
