<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user']['id'];
$pesanan_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Cek apakah pesanan milik user ini
$check = mysqli_query($conn, "SELECT * FROM pesanan WHERE id_pesanan = $pesanan_id AND id_user = $user_id");
if (mysqli_num_rows($check) == 0) {
    $_SESSION['error_message'] = 'Pesanan tidak ditemukan!';
    header("Location: riwayat.php");
    exit;
}
$pesanan = mysqli_fetch_assoc($check);

// Proses upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['bukti_bayar'])) {
    $file = $_FILES['bukti_bayar'];
    
    // Validasi
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    if (!in_array($file['type'], $allowed_types)) {
        $error = 'Format file harus JPG, JPEG, atau PNG!';
    } elseif ($file['size'] > $max_size) {
        $error = 'Ukuran file maksimal 5MB!';
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Gagal mengupload file!';
    } else {
        // Buat folder jika belum ada
        $upload_dir = 'uploads/bukti_bayar/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        // Generate nama file unik
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'bukti_' . $pesanan_id . '_' . time() . '.' . $extension;
        $upload_path = $upload_dir . $filename;
        
        // Upload file
        if (move_uploaded_file($file['tmp_name'], $upload_path)) {
            // Cek apakah kolom bukti_bayar ada di tabel pesanan
            $check_column = mysqli_query($conn, "SHOW COLUMNS FROM pesanan LIKE 'bukti_bayar'");
            $has_column = mysqli_num_rows($check_column) > 0;
            
            if ($has_column) {
                // Hapus file lama jika ada
                if (isset($pesanan['bukti_bayar']) && !empty($pesanan['bukti_bayar']) && file_exists($upload_dir . $pesanan['bukti_bayar'])) {
                    unlink($upload_dir . $pesanan['bukti_bayar']);
                }
                
                // Update database
                $update = mysqli_query($conn, "UPDATE pesanan SET bukti_bayar = '$filename' WHERE id_pesanan = $pesanan_id");
                
                if ($update) {
                    $_SESSION['success_message'] = 'Bukti pembayaran berhasil diupload!';
                    header("Location: riwayat.php");
                    exit;
                } else {
                    $error = 'Gagal menyimpan ke database!';
                }
            } else {
                // Kolom belum ada, tapi file sudah terupload
                $_SESSION['success_message'] = 'File berhasil diupload! (Catatan: Database belum di-upgrade untuk menyimpan referensi file)';
                header("Location: riwayat.php");
                exit;
            }
        } else {
            $error = 'Gagal memindahkan file!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Bukti Pembayaran</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            max-width: 500px;
            width: 100%;
        }
        h1 {
            text-align: center;
            color: #1f2937;
            margin-bottom: 10px;
        }
        .info-box {
            background: #f9fafb;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .info-box p {
            margin: 5px 0;
            color: #374151;
        }
        .info-box strong {
            color: #1f2937;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #374151;
            font-weight: 600;
        }
        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
            width: 100%;
        }
        .file-input-wrapper input[type="file"] {
            position: absolute;
            left: -9999px;
        }
        .file-input-label {
            display: block;
            padding: 40px 20px;
            border: 2px dashed #d1d5db;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: #f9fafb;
        }
        .file-input-label:hover {
            border-color: #3b82f6;
            background: #eff6ff;
        }
        .file-input-label.has-file {
            border-color: #10b981;
            background: #d1fae5;
        }
        .file-icon {
            font-size: 48px;
            margin-bottom: 10px;
        }
        .file-text {
            color: #6b7280;
            font-size: 14px;
        }
        .file-name {
            margin-top: 10px;
            color: #059669;
            font-weight: 600;
        }
        .btn {
            width: 100%;
            padding: 14px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all 0.3s;
        }
        .btn-primary {
            background: #3b82f6;
            color: white;
            margin-bottom: 10px;
        }
        .btn-primary:hover {
            background: #2563eb;
        }
        .btn-primary:disabled {
            background: #9ca3af;
            cursor: not-allowed;
        }
        .btn-secondary {
            background: #6b7280;
            color: white;
            text-decoration: none;
            display: block;
            text-align: center;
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
        .notes {
            background: #fef3c7;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            color: #92400e;
        }
        .notes ul {
            margin: 8px 0;
            padding-left: 20px;
        }
        .notes li {
            margin: 4px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📤 Upload Bukti Pembayaran</h1>
        
        <div class="info-box">
            <p><strong>Pesanan #<?= $pesanan_id ?></strong></p>
            <p>Total: <strong style="color:#059669;">Rp<?= number_format($pesanan['total'], 0, ',', '.') ?></strong></p>
            <p>Metode: <?= htmlspecialchars($pesanan['metode_pembayaran']) ?></p>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <div class="notes">
            <strong>⚠️ Perhatian:</strong>
            <ul>
                <li>Format: JPG, JPEG, atau PNG</li>
                <li>Ukuran maksimal: 5MB</li>
                <li>Pastikan bukti transfer terlihat jelas</li>
            </ul>
        </div>
        
        <form method="POST" enctype="multipart/form-data" id="uploadForm">
            <div class="form-group">
                <label>Pilih File Bukti Pembayaran:</label>
                <div class="file-input-wrapper">
                    <input type="file" name="bukti_bayar" id="bukti_bayar" accept="image/jpeg,image/jpg,image/png" required onchange="previewFile()">
                    <label for="bukti_bayar" class="file-input-label" id="fileLabel">
                        <div class="file-icon">📷</div>
                        <div class="file-text">Klik untuk pilih file atau drag & drop</div>
                        <div class="file-name" id="fileName"></div>
                    </label>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary" id="submitBtn" disabled>📤 Upload Bukti</button>
            <a href="riwayat.php" class="btn btn-secondary">← Kembali</a>
        </form>
    </div>
    
    <script>
        function previewFile() {
            const input = document.getElementById('bukti_bayar');
            const label = document.getElementById('fileLabel');
            const fileName = document.getElementById('fileName');
            const submitBtn = document.getElementById('submitBtn');
            
            if (input.files && input.files[0]) {
                const file = input.files[0];
                fileName.textContent = '📄 ' + file.name;
                label.classList.add('has-file');
                submitBtn.disabled = false;
            }
        }
    </script>
</body>
</html>
