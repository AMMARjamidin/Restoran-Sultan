<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user']['id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['foto'])) {
    $foto = $_FILES['foto'];
    
    // Validasi file
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    if (!in_array($foto['type'], $allowed_types)) {
        $error = "Format file tidak didukung. Gunakan JPG, PNG, atau GIF.";
    } elseif ($foto['size'] > $max_size) {
        $error = "Ukuran file terlalu besar. Maksimal 5MB.";
    } elseif ($foto['error'] !== UPLOAD_ERR_OK) {
        $error = "Terjadi kesalahan saat upload file.";
    } else {
        // Buat folder jika belum ada
        $upload_dir = 'uploads/profile/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        // Generate nama file unik
        $extension = pathinfo($foto['name'], PATHINFO_EXTENSION);
        $filename = 'user_' . $user_id . '_' . time() . '.' . $extension;
        $filepath = $upload_dir . $filename;
        
        // Hapus foto lama jika ada
        $old_foto_query = mysqli_query($conn, "SELECT foto FROM user WHERE id = $user_id");
        $old_foto = mysqli_fetch_assoc($old_foto_query)['foto'];
        if ($old_foto && file_exists('uploads/profile/' . $old_foto)) {
            unlink('uploads/profile/' . $old_foto);
        }
        
        // Upload file
        if (move_uploaded_file($foto['tmp_name'], $filepath)) {
            // Update database
            $stmt = mysqli_prepare($conn, "UPDATE user SET foto = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'si', $filename, $user_id);
            
            if (mysqli_stmt_execute($stmt)) {
                // Update session
                $_SESSION['user']['foto'] = $filename;
                $_SESSION['success_message'] = "Foto profile berhasil diupload!";
                header("Location: profile.php");
                exit;
            } else {
                $error = "Gagal menyimpan ke database.";
                unlink($filepath); // Hapus file yang sudah diupload
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = "Gagal mengupload file.";
        }
    }
}

// Ambil data user
$query = mysqli_query($conn, "SELECT * FROM user WHERE id = $user_id");
$user = mysqli_fetch_assoc($query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Foto Profile</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .upload-container {
            max-width: 600px;
            margin: 40px auto;
            padding: 30px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .current-photo {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .current-photo img {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #3b82f6;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .current-photo .no-photo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 60px;
            font-weight: 700;
            border: 4px solid #3b82f6;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .upload-area {
            border: 3px dashed #d1d5db;
            border-radius: 12px;
            padding: 40px;
            text-align: center;
            margin: 20px 0;
            transition: all 0.3s;
            cursor: pointer;
        }
        
        .upload-area:hover {
            border-color: #3b82f6;
            background: #f0f9ff;
        }
        
        .upload-area.dragover {
            border-color: #3b82f6;
            background: #dbeafe;
        }
        
        .upload-icon {
            font-size: 48px;
            margin-bottom: 10px;
        }
        
        input[type="file"] {
            display: none;
        }
        
        .preview-container {
            margin: 20px 0;
            text-align: center;
        }
        
        .preview-img {
            max-width: 200px;
            max-height: 200px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .btn-group {
            display: flex;
            gap: 12px;
            margin-top: 20px;
        }
        
        .btn {
            flex: 1;
            padding: 14px 24px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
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
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn-secondary:hover {
            background: #4b5563;
        }
        
        .alert {
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        
        .file-info {
            font-size: 13px;
            color: #6b7280;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="upload-container">
        <h1 style="text-align: center; margin-bottom: 10px;">📸 Upload Foto Profile</h1>
        <p style="text-align: center; color: #6b7280; margin-bottom: 30px;">Pilih foto terbaik untuk profile Anda</p>
        
        <?php if ($error): ?>
            <div class="alert alert-error">❌ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <div class="current-photo">
            <h3 style="margin-bottom: 15px; color: #374151;">Foto Saat Ini</h3>
            <?php if (!empty($user['foto']) && file_exists('uploads/profile/' . $user['foto'])): ?>
                <img src="uploads/profile/<?= htmlspecialchars($user['foto']) ?>" alt="Profile">
            <?php else: ?>
                <div class="no-photo">
                    <?= strtoupper(substr($user['nama'], 0, 1)) ?>
                </div>
            <?php endif; ?>
        </div>
        
        <form method="POST" enctype="multipart/form-data" id="uploadForm">
            <div class="upload-area" id="uploadArea" onclick="document.getElementById('fileInput').click()">
                <div class="upload-icon">📤</div>
                <h3 style="margin: 10px 0; color: #374151;">Klik atau Drag & Drop</h3>
                <p style="color: #6b7280;">untuk memilih foto baru</p>
                <p class="file-info">JPG, PNG, atau GIF (Max 5MB)</p>
            </div>
            
            <input type="file" 
                   id="fileInput" 
                   name="foto" 
                   accept="image/jpeg,image/jpg,image/png,image/gif" 
                   onchange="previewImage(this)">
            
            <div class="preview-container" id="previewContainer" style="display: none;">
                <h4 style="margin-bottom: 10px; color: #374151;">Preview:</h4>
                <img id="previewImg" class="preview-img" alt="Preview">
            </div>
            
            <div class="btn-group">
                <button type="submit" class="btn btn-primary">💾 Upload Foto</button>
                <a href="profile.php" class="btn btn-secondary">← Batal</a>
            </div>
        </form>
    </div>
    
    <script>
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('fileInput');
        
        // Drag and drop
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            uploadArea.addEventListener(eventName, preventDefaults, false);
        });
        
        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }
        
        ['dragenter', 'dragover'].forEach(eventName => {
            uploadArea.addEventListener(eventName, () => {
                uploadArea.classList.add('dragover');
            });
        });
        
        ['dragleave', 'drop'].forEach(eventName => {
            uploadArea.addEventListener(eventName, () => {
                uploadArea.classList.remove('dragover');
            });
        });
        
        uploadArea.addEventListener('drop', (e) => {
            const dt = e.dataTransfer;
            const files = dt.files;
            fileInput.files = files;
            previewImage(fileInput);
        });
        
        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    document.getElementById('previewImg').src = e.target.result;
                    document.getElementById('previewContainer').style.display = 'block';
                };
                
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>
