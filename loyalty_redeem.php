<?php
session_start();
header('Content-Type: application/json');
include 'config.php';
require_once __DIR__ . '/admin/security_functions.php';

if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = (int)$_SESSION['user']['id'];
$reward_id = isset($_POST['reward_id']) ? (int)$_POST['reward_id'] : 0;
$reward_name = isset($_POST['reward_name']) ? trim($_POST['reward_name']) : '';
$cost_points = isset($_POST['cost_points']) ? (int)$_POST['cost_points'] : 0;

if ($reward_id <= 0 || $cost_points <= 0 || $reward_name === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Invalid request']);
    exit;
}

// Ensure poin column exists on user table
ensureColumnExists($conn, 'user', 'poin', '`poin` INT NOT NULL DEFAULT 0');

// Load user points fresh
$u = mysqli_fetch_assoc(mysqli_query($conn, "SELECT poin FROM user WHERE id=$user_id"));
$current_points = (int)($u['poin'] ?? 0);
if ($current_points < $cost_points) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Poin tidak cukup']);
    exit;
}

// Ensure user_rewards table exists
ensureTableExists($conn, 'user_rewards', "CREATE TABLE IF NOT EXISTS user_rewards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    reward_id INT NOT NULL,
    reward_name VARCHAR(100) NOT NULL,
    cost_points INT NOT NULL,
    status ENUM('available','used') NOT NULL DEFAULT 'available',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    used_at DATETIME NULL,
    pesanan_id_used INT NULL,
    INDEX idx_user_status (user_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

mysqli_begin_transaction($conn);
try {
    // Deduct points
    $new_points = $current_points - $cost_points;
    if (!mysqli_query($conn, "UPDATE user SET poin=$new_points WHERE id=$user_id")) {
        throw new Exception('Gagal update poin');
    }

    // Insert user_reward available
    $stmt = mysqli_prepare($conn, "INSERT INTO user_rewards (user_id, reward_id, reward_name, cost_points, status) VALUES (?, ?, ?, ?, 'available')");
    mysqli_stmt_bind_param($stmt, 'iisi', $user_id, $reward_id, $reward_name, $cost_points);
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Gagal membuat reward');
    }
    mysqli_stmt_close($stmt);

    mysqli_commit($conn);
    echo json_encode(['ok' => true, 'message' => 'Reward berhasil ditukar', 'poin' => $new_points]);
} catch (Throwable $e) {
    mysqli_rollback($conn);
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Gagal menukar reward']);
}
