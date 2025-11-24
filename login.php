<?php
include 'config.php';
session_start();
require_once __DIR__ . '/admin/security_functions.php';

$error = '';
$role_type = isset($_POST['role_type']) ? $_POST['role_type'] : 'user';
if (isset($_POST['login'])) {
    validateCSRF();
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role_type = $_POST['role_type'] === 'admin' ? 'admin' : 'user';

    if ($role_type === 'admin') {
        $stmt = $conn->prepare("SELECT * FROM admin WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $admin = $result->fetch_assoc();
        if ($admin && password_verify($password, $admin['password'])) {
            $status = strtolower((string)($admin['status'] ?? 'active'));
            if ($status !== 'active') {
                $error = 'Akun admin non-aktif. Hubungi Super Admin.';
                recordLoginAttempt($conn, $email, false, 'admin');
            } else {
                clearLoginAttempts($conn, $email, 'admin');
                initAdminSession($admin, $conn);
                logActivity($conn, 'Login', 'Berhasil login');
                header("Location: admin/dashboard.php");
                exit;
            }
        } else {
            $error = 'Email atau password salah!';
            recordLoginAttempt($conn, $email, false, 'admin');
        }
    } else {
        $stmt = $conn->prepare("SELECT * FROM user WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        if ($user && password_verify($password, $user['password'])) {
            if (isset($user['status']) && $user['status'] !== 'active') {
                $error = 'Akun Anda tidak aktif. Hubungi admin.';
                logUserActivity($conn, $user['id'], 'Login Gagal', 'Akun tidak aktif');
            } else {
                $_SESSION['user'] = $user;
                logUserActivity($conn, $user['id'], 'Login', 'Berhasil login');
                header("Location: index.php");
                exit;
            }
        } else {
            $error = 'Email atau password salah!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <link rel="stylesheet" href="login.css">
</head>
<body>
    <form method="POST">
        <div class="tabs">
            <button type="button" id="tab-user" class="tab-btn">User</button>
            <button type="button" id="tab-admin" class="tab-btn">Admin</button>
        </div>
        <h2>Login</h2>
        <?php if (!empty($error)): ?>
            <div class="alert-error">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>
        <input type="hidden" name="role_type" id="role_type" value="<?= htmlspecialchars($role_type, ENT_QUOTES, 'UTF-8') ?>">
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <?= getCSRFInput(); ?>
        <button type="submit" name="login">Login</button>
        <a href="register.php">Belum punya akun? Daftar disini</a>
    </form>
    <script>
        const roleInput = document.getElementById('role_type');
        const tabUser = document.getElementById('tab-user');
        const tabAdmin = document.getElementById('tab-admin');
        function setRole(role){
            roleInput.value = role;
            tabUser.classList.toggle('active', role==='user');
            tabAdmin.classList.toggle('active', role==='admin');
        }
        tabUser.addEventListener('click', ()=> setRole('user'));
        tabAdmin.addEventListener('click', ()=> setRole('admin'));
        setRole(roleInput.value || 'user');
    </script>
</body>
</html>
