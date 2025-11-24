<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user']['id'];
$menu_id = isset($_GET['menu_id']) ? (int)$_GET['menu_id'] : 0;

// Cek apakah menu ada
$menu_query = mysqli_query($conn, "SELECT * FROM menu WHERE id = $menu_id");
if (mysqli_num_rows($menu_query) == 0) {
    $_SESSION['error_message'] = 'Menu tidak ditemukan!';
    header("Location: index.php");
    exit;
}
$menu = mysqli_fetch_assoc($menu_query);

// Cek apakah tabel review ada
$check_review_table = mysqli_query($conn, "SHOW TABLES LIKE 'review'");
if (mysqli_num_rows($check_review_table) == 0) {
    $_SESSION['error_message'] = 'Fitur review belum aktif. Silakan jalankan SQL upgrade terlebih dahulu.';
    header("Location: detail_menu.php?id=$menu_id");
    exit;
}

// Cek apakah user sudah pernah review
$check_review = mysqli_query($conn, "SELECT * FROM review WHERE user_id = $user_id AND menu_id = $menu_id");
$existing_review = mysqli_fetch_assoc($check_review);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $rating = (int)$_POST['rating'];
    $komentar = mysqli_real_escape_string($conn, trim($_POST['komentar']));
    
    if ($rating < 1 || $rating > 5) {
        $_SESSION['error_message'] = 'Rating harus antara 1-5 bintang!';
    } else {
        if ($existing_review) {
            // Update review
            $update = mysqli_query($conn, "UPDATE review SET rating = $rating, komentar = '$komentar' WHERE id = {$existing_review['id']}");
            if ($update) {
                $_SESSION['success_message'] = 'Review berhasil diperbarui!';
            } else {
                $_SESSION['error_message'] = 'Gagal memperbarui review!';
            }
        } else {
            // Insert review baru
            $insert = mysqli_query($conn, "INSERT INTO review (menu_id, user_id, rating, komentar) VALUES ($menu_id, $user_id, $rating, '$komentar')");
            if ($insert) {
                $_SESSION['success_message'] = 'Review berhasil ditambahkan!';
            } else {
                $_SESSION['error_message'] = 'Gagal menambahkan review!';
            }
        }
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
    <title>Review Menu</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f3f4f6;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        h1 {
            color: #1f2937;
            margin-bottom: 10px;
        }
        .menu-info {
            background: #f9fafb;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .menu-info h3 {
            margin: 0 0 5px 0;
            color: #2b6cb0;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #374151;
        }
        .rating-input {
            display: flex;
            gap: 10px;
            flex-direction: row-reverse;
            justify-content: flex-end;
            font-size: 32px;
        }
        .rating-input input {
            display: none;
        }
        .rating-input label {
            cursor: pointer;
            color: #d1d5db;
            transition: all 0.2s;
        }
        .rating-input input:checked ~ label,
        .rating-input label:hover,
        .rating-input label:hover ~ label {
            color: #fbbf24;
        }
        textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            resize: vertical;
            min-height: 120px;
        }
        textarea:focus {
            outline: none;
            border-color: #3b82f6;
        }
        .btn {
            padding: 12px 24px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary {
            background: #3b82f6;
            color: white;
        }
        .btn-primary:hover {
            background: #2563eb;
        }
        .btn-secondary {
            background: #6b7280;
            color: white;
            margin-left: 10px;
        }
        .btn-secondary:hover {
            background: #4b5563;
        }
        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><?= $existing_review ? '✏️ Edit Review' : '⭐ Beri Review' ?></h1>
        
        <div class="menu-info">
            <h3><?= htmlspecialchars($menu['nama']) ?></h3>
            <p>Rp<?= number_format($menu['harga'], 0, ',', '.') ?></p>
        </div>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-error">
                ❌ <?= htmlspecialchars($_SESSION['error_message']) ?>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Rating</label>
                <div class="rating-input">
                    <input type="radio" name="rating" value="5" id="star5" <?= ($existing_review && $existing_review['rating'] == 5) ? 'checked' : '' ?> required>
                    <label for="star5">⭐</label>
                    <input type="radio" name="rating" value="4" id="star4" <?= ($existing_review && $existing_review['rating'] == 4) ? 'checked' : '' ?>>
                    <label for="star4">⭐</label>
                    <input type="radio" name="rating" value="3" id="star3" <?= ($existing_review && $existing_review['rating'] == 3) ? 'checked' : '' ?>>
                    <label for="star3">⭐</label>
                    <input type="radio" name="rating" value="2" id="star2" <?= ($existing_review && $existing_review['rating'] == 2) ? 'checked' : '' ?>>
                    <label for="star2">⭐</label>
                    <input type="radio" name="rating" value="1" id="star1" <?= ($existing_review && $existing_review['rating'] == 1) ? 'checked' : '' ?>>
                    <label for="star1">⭐</label>
                </div>
            </div>
            
            <div class="form-group">
                <label>Komentar (Opsional)</label>
                <textarea name="komentar" placeholder="Ceritakan pengalaman Anda dengan menu ini..."><?= $existing_review ? htmlspecialchars($existing_review['komentar']) : '' ?></textarea>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <?= $existing_review ? '✅ Perbarui Review' : '⭐ Kirim Review' ?>
            </button>
            <a href="detail_menu.php?id=<?= $menu_id ?>" class="btn btn-secondary">← Kembali</a>
        </form>
    </div>
</body>
</html>
