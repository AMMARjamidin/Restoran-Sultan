<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$menu_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Ambil data menu
$menu_query = mysqli_query($conn, "SELECT * FROM menu WHERE id = $menu_id");
if (mysqli_num_rows($menu_query) == 0) {
    $_SESSION['error_message'] = 'Menu tidak ditemukan!';
    header("Location: index.php");
    exit;
}
$menu = mysqli_fetch_assoc($menu_query);

// Cek apakah tabel review ada
$check_review_table = mysqli_query($conn, "SHOW TABLES LIKE 'review'");
$review_table_exists = mysqli_num_rows($check_review_table) > 0;

// Ambil semua review (jika tabel ada)
$reviews = null;
$has_reviewed = false;
if ($review_table_exists) {
    $reviews = mysqli_query($conn, "SELECT r.*, u.nama as nama_user FROM review r JOIN user u ON r.user_id = u.id WHERE r.menu_id = $menu_id ORDER BY r.tanggal DESC");
    
    // Cek apakah user sudah review
    $user_id = $_SESSION['user']['id'];
    $user_review = mysqli_query($conn, "SELECT * FROM review WHERE user_id = $user_id AND menu_id = $menu_id");
    $has_reviewed = mysqli_num_rows($user_review) > 0;
}

// Handle add to cart (dengan level pedas/manis)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['jumlah'])) {
    $jumlah = (int)$_POST['jumlah'];
    if ($jumlah > 0) {
        if (!isset($_SESSION['keranjang'])) {
            $_SESSION['keranjang'] = [];
        }

        // tentukan level pedas/manis yang dipilih user
        $level_pedas = null;
        $level_manis = null;
        if ($menu['kategori'] === 'makanan') {
            $level_pedas = isset($_POST['level_pedas']) ? (int)$_POST['level_pedas'] : null;
        } elseif ($menu['kategori'] === 'minuman') {
            $level_manis = isset($_POST['level_manis']) && $_POST['level_manis'] !== '' ? (int)$_POST['level_manis'] : null;
        }

        // siapkan struktur baru keranjang: per menu simpan jumlah + level
        if (!isset($_SESSION['keranjang'][$menu_id]) || !is_array($_SESSION['keranjang'][$menu_id])) {
            $existing_jumlah = isset($_SESSION['keranjang'][$menu_id]) && !is_array($_SESSION['keranjang'][$menu_id])
                ? (int)$_SESSION['keranjang'][$menu_id]
                : 0;
            $_SESSION['keranjang'][$menu_id] = [
                'jumlah' => $existing_jumlah,
                'pedas' => null,
                'manis' => null,
            ];
        }

        // update jumlah
        $_SESSION['keranjang'][$menu_id]['jumlah'] += $jumlah;
        if ($_SESSION['keranjang'][$menu_id]['jumlah'] > 99) {
            $_SESSION['keranjang'][$menu_id]['jumlah'] = 99;
        }

        // simpan level jika ada pilihan
        if ($level_pedas !== null) {
            $_SESSION['keranjang'][$menu_id]['pedas'] = $level_pedas;
        }
        if ($level_manis !== null) {
            $_SESSION['keranjang'][$menu_id]['manis'] = $level_manis;
        }

        $_SESSION['success_message'] = 'Menu berhasil ditambahkan ke keranjang!';
        header("Location: detail_menu.php?id=$menu_id");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($menu['nama']) ?> - Detail Menu</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f3f4f6;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 1000px;
            margin: 30px auto;
            padding: 0 20px;
        }
        .detail-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 30px;
        }
        .detail-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            padding: 30px;
        }
        .menu-image {
            width: 100%;
            height: 400px;
            object-fit: cover;
            border-radius: 12px;
        }
        .menu-info h1 {
            margin: 0 0 15px 0;
            color: #1f2937;
            font-size: 32px;
        }
        .kategori-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 15px;
        }
        .kategori-makanan { background: #fef3c7; color: #92400e; }
        .kategori-minuman { background: #dbeafe; color: #1e40af; }
        .kategori-dessert { background: #fce7f3; color: #9f1239; }
        .rating-display {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            font-size: 18px;
        }
        .stars {
            color: #fbbf24;
            font-size: 20px;
        }
        .price {
            font-size: 28px;
            color: #2b6cb0;
            font-weight: 700;
            margin-bottom: 20px;
        }
        .qty-control {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }
        .qty-control button {
            width: 40px;
            height: 40px;
            border: 2px solid #3b82f6;
            background: white;
            color: #3b82f6;
            border-radius: 8px;
            font-size: 18px;
            cursor: pointer;
            font-weight: 700;
        }
        .qty-control button:hover {
            background: #3b82f6;
            color: white;
        }
        .qty-control input {
            width: 80px;
            height: 40px;
            text-align: center;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
        }
        .btn {
            padding: 14px 24px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        .btn-primary {
            background: #3b82f6;
            color: white;
            width: 100%;
            margin-bottom: 10px;
        }
        .btn-primary:hover {
            background: #2563eb;
            transform: translateY(-2px);
        }
        .btn-secondary {
            background: #10b981;
            color: white;
            width: 100%;
        }
        .btn-secondary:hover {
            background: #059669;
        }
        .btn-back {
            background: #6b7280;
            color: white;
            margin-top: 10px;
            width: 100%;
            text-align: center;
        }
        .btn-back:hover {
            background: #4b5563;
        }
        .reviews-section {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .reviews-section h2 {
            color: #1f2937;
            margin-bottom: 20px;
        }
        .review-item {
            border-bottom: 1px solid #e5e7eb;
            padding: 20px 0;
        }
        .review-item:last-child {
            border-bottom: none;
        }
        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .review-header strong {
            color: #1f2937;
        }
        .review-stars {
            color: #fbbf24;
        }
        .review-date {
            color: #6b7280;
            font-size: 14px;
        }
        .review-comment {
            color: #4b5563;
            line-height: 1.6;
        }
        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #6ee7b7;
        }
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        @media (max-width: 768px) {
            .detail-content {
                grid-template-columns: 1fr;
            }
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
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-error">
                ❌ <?= htmlspecialchars($_SESSION['error_message']) ?>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
        
        <div class="detail-card">
            <div class="detail-content">
                <div>
                    <?php if (!empty($menu['foto'])): ?>
                        <img src="uploads/menu/<?= htmlspecialchars($menu['foto']) ?>" alt="<?= htmlspecialchars($menu['nama']) ?>" class="menu-image">
                    <?php else: ?>
                        <img src="https://via.placeholder.com/400/f0f0f0/999?text=No+Image" alt="No Image" class="menu-image">
                    <?php endif; ?>
                </div>
                
                <div class="menu-info">
                    <span class="kategori-badge kategori-<?= htmlspecialchars($menu['kategori']) ?>">
                        <?php
                        if($menu['kategori']=='makanan') echo '🍽️';
                        elseif($menu['kategori']=='minuman') echo '🥤';
                        else echo '🍰';
                        ?>
                        <?= htmlspecialchars($menu['kategori']) ?>
                    </span>
                    <?php
                    // Detail tingkat kepedasan untuk makanan
                    if ($menu['kategori']==='makanan' && isset($menu['pedas']) && (int)$menu['pedas'] > 0):
                        $level_pedas = (int)$menu['pedas'];
                        if ($level_pedas < 1) $level_pedas = 1;
                        if ($level_pedas > 3) $level_pedas = 3;
                        $label_pedas = 'Pedas';
                        if ($level_pedas === 1) {
                            $label_pedas = 'Pedas Ringan';
                        } elseif ($level_pedas === 2) {
                            $label_pedas = 'Pedas Sedang';
                        } elseif ($level_pedas === 3) {
                            $label_pedas = 'Pedas Ekstra';
                        }
                        $icon_pedas = str_repeat('🌶️', $level_pedas);
                    ?>
                        <div style="margin:8px 0 0 0;">
                            <span style="background:#fee2e2;color:#b91c1c;padding:6px 10px;border-radius:8px;font-weight:700;font-size:12px;display:inline-block;">
                                <?= $icon_pedas ?> <?= $label_pedas ?>
                            </span>
                        </div>
                    <?php
                    endif;

                    // Detail tingkat kemanisan untuk minuman (jika kolom tersedia)
                    if ($menu['kategori']==='minuman' && isset($menu['manis']) && $menu['manis'] !== ''):
                        $level_manis = (int)$menu['manis'];
                        if ($level_manis < 0) $level_manis = 0;
                        if ($level_manis > 3) $level_manis = 3;
                        $label_manis = 'Manis';
                        if ($level_manis === 0) {
                            $label_manis = 'Tidak Manis';
                        } elseif ($level_manis === 1) {
                            $label_manis = 'Manis Ringan';
                        } elseif ($level_manis === 2) {
                            $label_manis = 'Manis Sedang';
                        } elseif ($level_manis === 3) {
                            $label_manis = 'Manis Ekstra';
                        }
                        $icon_manis = $level_manis > 0 ? str_repeat('🍬', $level_manis) : '⚖️';
                    ?>
                        <div style="margin:8px 0 0 0;">
                            <span style="background:#e0f2fe;color:#1d4ed8;padding:6px 10px;border-radius:8px;font-weight:700;font-size:12px;display:inline-block;">
                                <?= $icon_manis ?> <?= $label_manis ?>
                            </span>
                        </div>
                    <?php endif; ?>
                    
                    <h1><?= htmlspecialchars($menu['nama']) ?></h1>
                    
                    <div class="rating-display">
                        <span class="stars">
                            <?php
                            $rating_avg = isset($menu['rating_avg']) ? $menu['rating_avg'] : 0;
                            $total_review = isset($menu['total_review']) ? $menu['total_review'] : 0;
                            $rating = (int)round($rating_avg);
                            for ($i = 1; $i <= 5; $i++) {
                                echo $i <= $rating ? '⭐' : '☆';
                            }
                            ?>
                        </span>
                        <span><?= number_format($rating_avg, 1) ?> (<?= $total_review ?> review)</span>
                    </div>
                    
                    <?php 
                    $harga = (int)$menu['harga'];
                    $harga_diskon = $harga;
                    if (isset($menu['diskon']) && (int)$menu['diskon'] > 0) {
                        $harga_diskon = (int) round($harga * (100 - (int)$menu['diskon']) / 100);
                    }
                    ?>
                    <div class="price">
                        <?php if (isset($menu['diskon']) && (int)$menu['diskon'] > 0): ?>
                            <span style="color:#9ca3af; font-size:16px; text-decoration: line-through; margin-right:8px;">Rp<?= number_format($harga, 0, ',', '.') ?></span>
                            Rp<?= number_format($harga_diskon, 0, ',', '.') ?>
                            <span style="background:#fef3c7;color:#92400e;padding:4px 8px;border-radius:8px;font-weight:700;font-size:12px;margin-left:8px;">🏷️ <?= (int)$menu['diskon'] ?>%</span>
                        <?php else: ?>
                            Rp<?= number_format($harga, 0, ',', '.') ?>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($menu['deskripsi'])): ?>
                        <div style="color:#4b5563; line-height:1.6; margin: 6px 0 10px 0;"><?= nl2br(htmlspecialchars($menu['deskripsi'])) ?></div>
                    <?php endif; ?>
                    
                    <?php if (!empty($menu['alergen'])): ?>
                        <div style="margin:8px 0;">
                            <span style="display:inline-block;background:#fee2e2;color:#991b1b;padding:6px 10px;border-radius:999px;font-weight:700;font-size:12px;">⚠️ Alergen: <?= htmlspecialchars($menu['alergen']) ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($menu['estimasi_siap_min']) && $menu['estimasi_siap_min'] !== null && $menu['estimasi_siap_min'] !== ''): ?>
                        <div style="margin:6px 0; color:#6b7280; font-weight:600;">⏱️ Estimasi siap: <?= (int)$menu['estimasi_siap_min'] ?> menit</div>
                    <?php endif; ?>
                    
                    <?php $is_habis = (isset($menu['status']) && in_array($menu['status'], ['habis','tidak_tersedia'])); ?>
                    <form method="POST">
                        <?php if ($menu['kategori']==='makanan'): ?>
                            <div style="margin:6px 0 10px 0;">
                                <label style="display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:4px;">Pilih Level Pedas</label>
                                <select name="level_pedas" style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid #d1d5db;font-size:14px;" <?= $is_habis ? 'disabled' : '' ?>>
                                    <option value="0">Ikuti Default Menu</option>
                                    <option value="1">Pedas Ringan 🌶️</option>
                                    <option value="2">Pedas Sedang 🌶️🌶️</option>
                                    <option value="3">Pedas Ekstra 🌶️🌶️🌶️</option>
                                </select>
                            </div>
                        <?php elseif ($menu['kategori']==='minuman'): ?>
                            <div style="margin:6px 0 10px 0;">
                                <label style="display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:4px;">Pilih Level Manis</label>
                                <select name="level_manis" style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid #d1d5db;font-size:14px;" <?= $is_habis ? 'disabled' : '' ?>>
                                    <option value="">Ikuti Default Menu</option>
                                    <option value="0">Tidak Manis ⚖️</option>
                                    <option value="1">Manis Ringan 🍬</option>
                                    <option value="2">Manis Sedang 🍬🍬</option>
                                    <option value="3">Manis Ekstra 🍬🍬🍬</option>
                                </select>
                            </div>
                        <?php endif; ?>
                        <div class="qty-control">
                            <button type="button" class="minus" <?= $is_habis ? 'disabled style="opacity:.5;cursor:not-allowed;"' : '' ?>>-</button>
                            <input type="number" name="jumlah" value="1" min="1" max="99" id="qty-input" <?= $is_habis ? 'disabled' : '' ?>>
                            <button type="button" class="plus" <?= $is_habis ? 'disabled style="opacity:.5;cursor:not-allowed;"' : '' ?>>+</button>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" <?= $is_habis ? 'disabled style="background:#9ca3af;cursor:not-allowed;"' : '' ?>>
                            <?= $is_habis ? '⛔ Tidak Tersedia' : '🛒 Tambah ke Keranjang' ?>
                        </button>
                    </form>
                    
                    <?php if ($review_table_exists): ?>
                    <a href="review_menu.php?menu_id=<?= $menu_id ?>" class="btn btn-secondary">
                        <?= $has_reviewed ? '✏️ Edit Review' : '⭐ Beri Review' ?>
                    </a>
                    <?php endif; ?>
                    
                    <a href="index.php" class="btn btn-back">← Kembali ke Menu</a>
                </div>
            </div>
        </div>
        
        <?php if ($review_table_exists): ?>
        <div class="reviews-section">
            <h2>📝 Review Pelanggan (<?= $reviews ? mysqli_num_rows($reviews) : 0 ?>)</h2>
            
            <?php if ($reviews && mysqli_num_rows($reviews) > 0): ?>
                <?php while ($review = mysqli_fetch_assoc($reviews)): ?>
                    <div class="review-item">
                        <div class="review-header">
                            <div>
                                <strong><?= htmlspecialchars($review['nama_user']) ?></strong>
                                <div class="review-stars">
                                    <?php for ($i = 1; $i <= 5; $i++) echo $i <= $review['rating'] ? '⭐' : '☆'; ?>
                                </div>
                            </div>
                            <div class="review-date">
                                <?= date('d M Y', strtotime($review['tanggal'])) ?>
                            </div>
                        </div>
                        <?php if (!empty($review['komentar'])): ?>
                            <div class="review-comment"><?= nl2br(htmlspecialchars($review['komentar'])) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="color: #6b7280;">Belum ada review. Jadilah yang pertama memberikan review!</p>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div style="padding:12px; background:#f3f4f6; border:1px dashed #e5e7eb; border-radius:10px; margin-top:16px; text-align:center; color:#6b7280; font-size:14px;">
            🛈 Fitur review belum aktif.
        </div>
        <?php endif; ?>
    </div>
    
    <script>
        const qtyInput = document.getElementById('qty-input');
        document.querySelector('.minus').addEventListener('click', () => {
            if (parseInt(qtyInput.value) > 1) {
                qtyInput.value = parseInt(qtyInput.value) - 1;
            }
        });
        document.querySelector('.plus').addEventListener('click', () => {
            if (parseInt(qtyInput.value) < 99) {
                qtyInput.value = parseInt(qtyInput.value) + 1;
            }
        });
    </script>
</body>
</html>
