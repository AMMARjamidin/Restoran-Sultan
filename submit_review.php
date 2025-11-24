<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user'])) {
    $_SESSION['error_message'] = 'Login dulu!';
    header("Location: login.php");
    exit;
}

$menu_id = intval($_POST['menu_id'] ?? 0);
$pesanan_id = intval($_POST['pesanan_id'] ?? 0);
$rating = intval($_POST['rating'] ?? 0);
$comment = mysqli_real_escape_string($conn, $_POST['comment'] ?? '');

if ($rating < 1 || $rating > 5) {
    $_SESSION['error_message'] = 'Rating tidak valid!';
    header("Location: riwayat.php");
    exit;
}

// Check table exists
$check = mysqli_query($conn, "SHOW TABLES LIKE 'reviews'");
if (mysqli_num_rows($check) == 0) {
    $_SESSION['error_message'] = 'Fitur review belum tersedia. Jalankan setup dulu.';
    header("Location: riwayat.php");
    exit;
}

$user_id = $_SESSION['user']['id'];

// Insert review
$sql = "INSERT INTO reviews (menu_id, user_id, pesanan_id, rating, comment, status) 
        VALUES ($menu_id, $user_id, $pesanan_id, $rating, '$comment', 'approved')";

if (mysqli_query($conn, $sql)) {
    // Update menu rating
    $calc = mysqli_fetch_assoc(mysqli_query($conn, "SELECT AVG(rating) as avg, COUNT(*) as total FROM reviews WHERE menu_id = $menu_id AND status = 'approved'"));
    mysqli_query($conn, "UPDATE menu SET rating_avg = {$calc['avg']}, total_review = {$calc['total']} WHERE id = $menu_id");
    
    $_SESSION['success_message'] = 'Review berhasil dikirim!';
} else {
    $_SESSION['error_message'] = 'Gagal mengirim review!';
}

header("Location: riwayat.php");
exit;
