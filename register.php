<?php
include 'config.php';
session_start();

if (!isset($_SESSION['csrf_reg'])) {
    $_SESSION['csrf_reg'] = bin2hex(random_bytes(32));
}

$ensureColumnExists = function($conn, $table, $column, $definitionWithName) {
    $table = mysqli_real_escape_string($conn, $table);
    $column = mysqli_real_escape_string($conn, $column);
    $check = @mysqli_query($conn, "SHOW COLUMNS FROM `$table` LIKE '$column'");
    if ($check && mysqli_num_rows($check) > 0) {
        return true;
    }
    @mysqli_query($conn, "ALTER TABLE `$table` ADD COLUMN $definitionWithName");
    return true;
};

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_reg'], $_POST['csrf_token'])) {
        $message = 'Sesi tidak valid. Silakan refresh halaman.';
    } else {
        $role_type = $_POST['role_type'] ?? 'user';
        $nama = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password_raw = $_POST['password'] ?? '';
        $password = password_hash($password_raw, PASSWORD_DEFAULT);
        
        if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password_raw) < 6) {
            $message = 'Input tidak valid. Pastikan email benar dan password minimal 6 karakter.';
        } else {
            if ($role_type === 'admin') {
                $ensureColumnExists($conn, 'admin', 'role', "`role` ENUM('super_admin','admin','kasir','kitchen') NOT NULL DEFAULT 'admin'");
                $ensureColumnExists($conn, 'admin', 'status', "`status` ENUM('active','inactive') NOT NULL DEFAULT 'active'");
                $cek = mysqli_prepare($conn, "SELECT id FROM admin WHERE email = ? LIMIT 1");
                mysqli_stmt_bind_param($cek, 's', $email);
                mysqli_stmt_execute($cek);
                $res = mysqli_stmt_get_result($cek);
                $exists = ($res && mysqli_num_rows($res) > 0);
                mysqli_stmt_close($cek);
                if ($exists) {
                    $message = 'Email sudah terdaftar sebagai admin!';
                } else {
                    $stmt = mysqli_prepare($conn, "INSERT INTO admin (nama, email, password, role, status) VALUES (?,?,?,?,?)");
                    if ($stmt) {
                        $role = 'admin';
                        $status = 'active';
                        mysqli_stmt_bind_param($stmt, 'sssss', $nama, $email, $password, $role, $status);
                        if (mysqli_stmt_execute($stmt)) {
                            echo "<script>alert('Registrasi Admin berhasil! Silahkan login sebagai Admin.'); window.location='admin/login.php';</script>";
                            exit;
                        } else {
                            $message = 'Gagal registrasi admin.';
                        }
                        mysqli_stmt_close($stmt);
                    } else {
                        $message = 'Gagal menyiapkan query.';
                    }
                }
            } else {
                $cek = mysqli_prepare($conn, "SELECT id FROM user WHERE email = ? LIMIT 1");
                mysqli_stmt_bind_param($cek, 's', $email);
                mysqli_stmt_execute($cek);
                $res = mysqli_stmt_get_result($cek);
                $exists = ($res && mysqli_num_rows($res) > 0);
                mysqli_stmt_close($cek);
                if ($exists) {
                    $message = 'Email sudah terdaftar!';
                } else {
                    $stmt = mysqli_prepare($conn, "INSERT INTO user (nama, email, password) VALUES (?,?,?)");
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'sss', $nama, $email, $password);
                        if (mysqli_stmt_execute($stmt)) {
                            echo "<script>alert('Registrasi berhasil! Silahkan login.'); window.location='login.php';</script>";
                            exit;
                        } else {
                            $message = 'Gagal registrasi user.';
                        }
                        mysqli_stmt_close($stmt);
                    } else {
                        $message = 'Gagal menyiapkan query.';
                    }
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
    <title>Register</title>
    <link rel="stylesheet" href="registerr.css">
    <style>
        .tabs { display:flex; gap:10px; margin-bottom:18px; }
        .tab-btn { flex:1; padding:12px; border-radius:10px; border:2px solid #007bff; color:#007bff; background:#fff; cursor:pointer; font-weight:700; }
        .tab-btn.active { background:#007bff; color:#fff; box-shadow:0 6px 16px rgba(0,123,255,0.35); }
        .hint { font-size:12px; color:#6b7280; margin-top:-8px; margin-bottom:12px; }
    </style>
    <script>
        function setRole(role){
            document.getElementById('role_type').value = role;
            document.getElementById('tab-user').classList.toggle('active', role==='user');
            document.getElementById('tab-admin').classList.toggle('active', role==='admin');
            document.getElementById('title').innerText = role==='admin' ? 'Register Admin' : 'Register User';
        }
        window.addEventListener('DOMContentLoaded',()=>{
            setRole(document.getElementById('role_type').value || 'user');
        });
    </script>
    </head>
<body>
    <form method="POST">
        <div class="tabs">
            <button type="button" id="tab-user" class="tab-btn" onclick="setRole('user')">User</button>
            <button type="button" id="tab-admin" class="tab-btn" onclick="setRole('admin')">Admin</button>
        </div>
        <h2 id="title">Register</h2>
        <?php if ($message): ?>
            <div style="background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;padding:10px;border-radius:10px;margin-bottom:10px;">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>
        <input type="hidden" name="role_type" id="role_type" value="<?= isset($_POST['role_type']) ? htmlspecialchars($_POST['role_type']) : 'user' ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_reg'], ENT_QUOTES, 'UTF-8') ?>">
        <input type="text" name="nama" placeholder="Nama Lengkap" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password (min 6)" required>
        <div class="hint">Pilih tab <strong>User</strong> untuk pelanggan, atau <strong>Admin</strong> untuk staf (role default: Administrator).</div>
        <button type="submit" name="register">Daftar</button>
        <a href="login.php">Sudah punya akun? Login disini</a>
    </form>
</body>
</html>
