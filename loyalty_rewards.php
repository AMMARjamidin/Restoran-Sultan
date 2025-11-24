<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user']['id'];

// Ambil data user
$user_query = mysqli_query($conn, "SELECT * FROM user WHERE id = $user_id");
$user = mysqli_fetch_assoc($user_query);
$current_points = $user['poin'] ?? 0;

// Riwayat transaksi poin
$history_query = mysqli_query($conn, "
    SELECT p.id_pesanan, p.tanggal, p.total, p.status,
           FLOOR(p.total / 10000) as poin_didapat
    FROM pesanan p
    WHERE p.id_user = $user_id AND p.status = 'Selesai'
    ORDER BY p.tanggal DESC
    LIMIT 20
");

// Katalog rewards
$rewards = [
    ['id' => 1, 'nama' => 'Diskon 10%', 'poin' => 50, 'icon' => '🎫', 'deskripsi' => 'Diskon 10% untuk pembelian berikutnya'],
    ['id' => 2, 'nama' => 'Diskon 20%', 'poin' => 100, 'icon' => '🎟️', 'deskripsi' => 'Diskon 20% untuk pembelian berikutnya'],
    ['id' => 3, 'nama' => 'Gratis Menu', 'poin' => 150, 'icon' => '🍽️', 'deskripsi' => 'Gratis 1 menu pilihan (max Rp50.000)'],
    ['id' => 4, 'nama' => 'Diskon 50%', 'poin' => 250, 'icon' => '🏆', 'deskripsi' => 'Diskon 50% untuk pembelian berikutnya'],
    ['id' => 5, 'nama' => 'Gratis Ongkir', 'poin' => 30, 'icon' => '🚚', 'deskripsi' => 'Gratis biaya pengiriman'],
    ['id' => 6, 'nama' => 'Member VIP', 'poin' => 500, 'icon' => '👑', 'deskripsi' => 'Status VIP selama 1 bulan'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loyalty Rewards</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        body {
            background: #f3f4f6;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        .points-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px;
            border-radius: 16px;
            text-align: center;
            margin-bottom: 30px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.15);
        }
        .points-value {
            font-size: 72px;
            font-weight: 700;
            margin: 20px 0;
        }
        .rewards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        .reward-card {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        .reward-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.12);
            border-color: #3b82f6;
        }
        .reward-card.locked {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .reward-icon {
            font-size: 48px;
            margin-bottom: 12px;
        }
        .reward-name {
            font-size: 20px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 8px;
        }
        .reward-desc {
            color: #6b7280;
            font-size: 14px;
            margin-bottom: 16px;
        }
        .reward-cost {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 16px;
            border-top: 2px solid #e5e7eb;
        }
        .cost-value {
            font-size: 24px;
            font-weight: 700;
            color: #3b82f6;
        }
        .btn-redeem {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-redeem:hover {
            background: #2563eb;
        }
        .btn-redeem:disabled {
            background: #d1d5db;
            cursor: not-allowed;
        }
        .history-section {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        .history-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px;
            border-bottom: 1px solid #e5e7eb;
        }
        .history-item:last-child {
            border-bottom: none;
        }
        .points-earned {
            color: #10b981;
            font-weight: 700;
            font-size: 18px;
        }
        .how-it-works {
            background: #fef3c7;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 30px;
            border-left: 4px solid #f59e0b;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container">
        <div class="points-banner">
            <h1 style="margin: 0; font-size: 32px;">🎁 Loyalty Rewards</h1>
            <p style="opacity: 0.9; margin: 8px 0;">Poin Anda Saat Ini</p>
            <div class="points-value"><?= number_format($current_points, 0, ',', '.') ?></div>
            <p style="opacity: 0.8; font-size: 14px;">Kumpulkan poin & tukar dengan hadiah menarik!</p>
        </div>

        <div class="how-it-works">
            <h3 style="margin: 0 0 12px 0; color: #92400e;">💡 Cara Kerja:</h3>
            <ul style="margin: 0; padding-left: 20px; color: #78350f;">
                <li>Dapatkan <strong>1 poin</strong> untuk setiap <strong>Rp10.000</strong> belanja</li>
                <li>Poin otomatis masuk setelah pesanan selesai</li>
                <li>Tukar poin dengan reward yang tersedia</li>
                <li>Reward dapat digunakan untuk pesanan berikutnya</li>
            </ul>
        </div>

        <h2 style="margin-bottom: 20px; color: #1f2937;">🏆 Tukar Poin</h2>
        <div class="rewards-grid">
            <?php foreach ($rewards as $reward): 
                $can_redeem = $current_points >= $reward['poin'];
            ?>
                <div class="reward-card <?= !$can_redeem ? 'locked' : '' ?>">
                    <div class="reward-icon"><?= $reward['icon'] ?></div>
                    <div class="reward-name"><?= $reward['nama'] ?></div>
                    <div class="reward-desc"><?= $reward['deskripsi'] ?></div>
                    <div class="reward-cost">
                        <span class="cost-value">⭐ <?= $reward['poin'] ?></span>
                        <button class="btn-redeem" 
                                <?= !$can_redeem ? 'disabled' : '' ?>
                                onclick="redeemReward(<?= $reward['id'] ?>, '<?= $reward['nama'] ?>', <?= $reward['poin'] ?>)">
                            <?= $can_redeem ? 'Tukar' : 'Terkunci' ?>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="history-section">
            <h2 style="margin: 0 0 20px 0; color: #1f2937;">📜 Riwayat Poin</h2>
            <?php if (mysqli_num_rows($history_query) > 0): ?>
                <?php while ($h = mysqli_fetch_assoc($history_query)): ?>
                    <div class="history-item">
                        <div>
                            <strong style="color: #1f2937;">Pesanan #<?= $h['id_pesanan'] ?></strong>
                            <p style="margin: 4px 0; font-size: 14px; color: #6b7280;">
                                <?= date('d M Y, H:i', strtotime($h['tanggal'])) ?> · 
                                Rp<?= number_format($h['total'], 0, ',', '.') ?>
                            </p>
                        </div>
                        <div class="points-earned">+<?= $h['poin_didapat'] ?> poin</div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="text-align: center; color: #6b7280; padding: 40px 0;">
                    Belum ada riwayat poin. Yuk belanja untuk mendapat poin!
                </p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        async function redeemReward(id, nama, poin) {
            if (!confirm(`Tukar ${poin} poin dengan "${nama}"?\n\nReward akan ditambahkan ke akun Anda.`)) return;
            try {
                const form = new FormData();
                form.append('reward_id', id);
                form.append('reward_name', nama);
                form.append('cost_points', poin);
                const res = await fetch('loyalty_redeem.php', { method: 'POST', body: form });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    alert('Gagal menukar reward: ' + (data.message || 'Unknown error'));
                    return;
                }
                alert('🎉 Selamat!\n\nReward "' + nama + '" berhasil ditukar!');
                // Update poin pada banner tanpa reload penuh
                const pv = document.querySelector('.points-value');
                if (pv && data.poin !== undefined) pv.textContent = new Intl.NumberFormat('id-ID').format(data.poin);
                // Disable tombol reward yang baru ditebus
                const btns = document.querySelectorAll(`button[onclick^="redeemReward(${id},"]`);
                btns.forEach(b=>{ b.disabled = true; b.textContent='Terkunci'; });
            } catch (e) {
                alert('Terjadi kesalahan jaringan. Coba lagi.');
            }
        }
    </script>
</body>
</html>
