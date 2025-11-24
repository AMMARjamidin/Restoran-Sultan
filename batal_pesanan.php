<?php
session_start();
include 'config.php';

// Pastikan user sudah login
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user']['id'];

// Handle GET request untuk batal pesanan
if (isset($_GET['id'])) {
    $id_pesanan = (int)$_GET['id'];
    
    // Validasi: Pastikan pesanan milik user ini
    $check_query = mysqli_query($conn, "SELECT status FROM pesanan WHERE id_pesanan = $id_pesanan AND id_user = $user_id");
    
    if (!$check_query || mysqli_num_rows($check_query) == 0) {
        $_SESSION['error_message'] = 'Pesanan tidak ditemukan atau bukan milik Anda';
        header("Location: riwayat.php");
        exit;
    }
    
    $pesanan = mysqli_fetch_assoc($check_query);
    
    // Hanya bisa dibatalkan jika status masih "Baru"
    if ($pesanan['status'] !== 'Baru') {
        $_SESSION['error_message'] = 'Pesanan hanya bisa dibatalkan jika status masih "Baru"';
        header("Location: riwayat.php");
        exit;
    }
    
    // Mulai transaksi untuk memastikan data konsisten
    mysqli_begin_transaction($conn);
    
    try {
        // Hapus detail pesanan terlebih dahulu (foreign key constraint)
        $stmt_detail = mysqli_prepare($conn, "DELETE FROM detail_pesanan WHERE pesanan_id = ?");
        if ($stmt_detail) {
            mysqli_stmt_bind_param($stmt_detail, 'i', $id_pesanan);
            mysqli_stmt_execute($stmt_detail);
            mysqli_stmt_close($stmt_detail);
        }
        
        // Hapus pesanan
        $stmt_pesanan = mysqli_prepare($conn, "DELETE FROM pesanan WHERE id_pesanan = ? AND id_user = ?");
        if ($stmt_pesanan) {
            mysqli_stmt_bind_param($stmt_pesanan, 'ii', $id_pesanan, $user_id);
            
            if (mysqli_stmt_execute($stmt_pesanan)) {
                mysqli_commit($conn);
                $_SESSION['success_message'] = "Pesanan #$id_pesanan berhasil dibatalkan";
            } else {
                mysqli_rollback($conn);
                $_SESSION['error_message'] = 'Gagal membatalkan pesanan: ' . mysqli_stmt_error($stmt_pesanan);
            }
            
            mysqli_stmt_close($stmt_pesanan);
        } else {
            mysqli_rollback($conn);
            $_SESSION['error_message'] = 'Gagal mempersiapkan query';
        }
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error_message'] = 'Error: ' . $e->getMessage();
    }
    
    // Redirect kembali
    header("Location: riwayat.php");
    exit;
}

// Jika parameter tidak lengkap
$_SESSION['error_message'] = 'ID pesanan tidak ditemukan';
header("Location: riwayat.php");
exit;
?>
