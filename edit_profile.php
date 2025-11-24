<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user']['id'];

// Ambil data user
$query = mysqli_query($conn, "SELECT * FROM user WHERE id = $user_id");
$user = mysqli_fetch_assoc($query);

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Proses update profil
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    $nama = isset($_POST['nama']) ? trim($_POST['nama']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password_lama = isset($_POST['password_lama']) ? trim($_POST['password_lama']) : '';
    $password_baru = isset($_POST['password_baru']) ? trim($_POST['password_baru']) : '';
    $password_konfirmasi = isset($_POST['password_konfirmasi']) ? trim($_POST['password_konfirmasi']) : '';

    // Validasi
    if ($nama === '' || $email === '') {
        $error = "Nama dan email harus diisi";
    } else {
        // Cek apakah email sudah digunakan user lain
        $check_email = mysqli_query($conn, "SELECT id FROM user WHERE email = '$email' AND id != $user_id");
        if (mysqli_num_rows($check_email) > 0) {
            $error = "Email sudah digunakan oleh user lain";
        } else {
            // Jika ingin ganti password
            if ($password_baru !== '') {
                // Validasi password lama
                if (!password_verify($password_lama, $user['password'])) {
                    $error = "Password lama tidak sesuai";
                } elseif ($password_baru !== $password_konfirmasi) {
                    $error = "Konfirmasi password baru tidak sesuai";
                } elseif (strlen($password_baru) < 6) {
                    $error = "Password baru minimal 6 karakter";
                } else {
                    // Update dengan password baru
                    $hashed_password = password_hash($password_baru, PASSWORD_DEFAULT);
                    $stmt = mysqli_prepare($conn, "UPDATE user SET nama = ?, email = ?, password = ? WHERE id = ?");
                    mysqli_stmt_bind_param($stmt, 'sssi', $nama, $email, $hashed_password, $user_id);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        mysqli_stmt_close($stmt);
                        
                        // Update session
                        $_SESSION['user']['nama'] = $nama;
                        $_SESSION['user']['email'] = $email;
                        $_SESSION['success_message'] = "Profil dan password berhasil diupdate";
                        header("Location: profile.php");
                        exit;
                    } else {
                        $error = "Gagal mengupdate profil";
                    }
                }
            } else {
                // Update tanpa password
                $stmt = mysqli_prepare($conn, "UPDATE user SET nama = ?, email = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, 'ssi', $nama, $email, $user_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    
                    // Update session
                    $_SESSION['user']['nama'] = $nama;
                    $_SESSION['user']['email'] = $email;
                    $_SESSION['success_message'] = "Profil berhasil diupdate";
                    header("Location: profile.php");
                    exit;
                } else {
                    $error = "Gagal mengupdate profil";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f3f4f6;
        }
        .container {
            max-width: 600px;
            margin: 30px auto;
            padding: 0 20px;
        }
        .form-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 30px;
        }
        h1 {
            margin: 0 0 24px 0;
            color: #1f2937;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #374151;
        }
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            box-sizing: border-box;
        }
        .form-group input:focus {
            outline: none;
            border-color: #3b82f6;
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
            font-size: 14px;
        }
        .btn-primary {
            background: #3b82f6;
            color: white;
            margin-right: 10px;
        }
        .btn-primary:hover {
            background: #2563eb;
        }
        .btn-secondary {
            background: #6b7280;
            color: white;
        }
        .btn-secondary:hover {
            background: #4b5563;
        }
        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 16px;
        }
        .info {
            background: #dbeafe;
            color: #1e40af;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 16px;
            font-size: 13px;
        }
        .divider {
            height: 2px;
            background: #e5e7eb;
            margin: 24px 0;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container">
        <div class="form-card">
            <h1>✏️ Edit Profil</h1>

            <?php if (isset($error)): ?>
                <div class="error">❌ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label for="nama">Nama Lengkap *</label>
                    <input type="text" id="nama" name="nama" value="<?= htmlspecialchars($user['nama']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>

                <div class="divider"></div>

                <div class="info">
                    🔒 <strong>Ganti Password</strong> (opsional)<br>
                    Kosongkan field di bawah jika tidak ingin mengubah password
                </div>

                <div class="form-group">
                    <label for="password_lama">Password Lama</label>
                    <input type="password" id="password_lama" name="password_lama" placeholder="Masukkan password lama">
                </div>

                <div class="form-group">
                    <label for="password_baru">Password Baru</label>
                    <input type="password" id="password_baru" name="password_baru" placeholder="Minimal 6 karakter">
                </div>

                <div class="form-group">
                    <label for="password_konfirmasi">Konfirmasi Password Baru</label>
                    <input type="password" id="password_konfirmasi" name="password_konfirmasi" placeholder="Ketik ulang password baru">
                </div>

                <div style="margin-top: 24px;">
                    <button type="submit" name="update" class="btn btn-primary">💾 Simpan Perubahan</button>
                    <a href="profile.php" class="btn btn-secondary">❌ Batal</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
