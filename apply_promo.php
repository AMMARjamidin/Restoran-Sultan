<?php
session_start();
include 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['success' => false, 'message' => 'User tidak login']);
    exit;
}

$kode = strtoupper(trim($_POST['kode'] ?? ''));
$total = floatval($_POST['total'] ?? 0);

if (empty($kode) || $total <= 0) {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
    exit;
}

// Cek apakah tabel promo ada
$check_table = mysqli_query($conn, "SHOW TABLES LIKE 'promo'");
if (mysqli_num_rows($check_table) == 0) {
    echo json_encode(['success' => false, 'message' => 'Fitur promo belum tersedia']);
    exit;
}

// Cari promo
$query = mysqli_query($conn, "SELECT * FROM promo WHERE kode = '$kode' AND aktif = 1");

if (mysqli_num_rows($query) == 0) {
    echo json_encode(['success' => false, 'message' => 'Kode promo tidak valid atau sudah tidak aktif']);
    exit;
}

$promo = mysqli_fetch_assoc($query);

// Cek tanggal
$today = date('Y-m-d');
if ($today < $promo['tanggal_mulai'] || $today > $promo['tanggal_selesai']) {
    echo json_encode(['success' => false, 'message' => 'Promo sudah tidak berlaku']);
    exit;
}

// Cek minimum pembelian
if ($total < $promo['min_pembelian']) {
    echo json_encode([
        'success' => false, 
        'message' => 'Minimum pembelian Rp' . number_format($promo['min_pembelian'], 0, ',', '.')
    ]);
    exit;
}

// Cek limit penggunaan
if ($promo['limit_penggunaan'] > 0 && $promo['total_digunakan'] >= $promo['limit_penggunaan']) {
    echo json_encode(['success' => false, 'message' => 'Promo sudah mencapai batas penggunaan']);
    exit;
}

// Hitung diskon
$diskon = 0;
if ($promo['tipe'] == 'percentage') {
    $diskon = $total * ($promo['nilai'] / 100);
    // Apply max diskon jika ada
    if ($promo['max_diskon'] > 0 && $diskon > $promo['max_diskon']) {
        $diskon = $promo['max_diskon'];
    }
} else {
    $diskon = $promo['nilai'];
}

// Pastikan diskon tidak melebihi total
if ($diskon > $total) {
    $diskon = $total;
}

$total_setelah_diskon = $total - $diskon;

// Simpan promo ke session
$_SESSION['applied_promo'] = [
    'id' => $promo['id'],
    'kode' => $promo['kode'],
    'nama' => $promo['nama'],
    'diskon' => $diskon,
    'total_sebelum' => $total,
    'total_setelah' => $total_setelah_diskon
];

echo json_encode([
    'success' => true,
    'message' => 'Promo berhasil diterapkan!',
    'promo_nama' => $promo['nama'],
    'diskon' => $diskon,
    'total_sebelum' => $total,
    'total_setelah' => $total_setelah_diskon,
    'diskon_formatted' => 'Rp' . number_format($diskon, 0, ',', '.'),
    'total_formatted' => 'Rp' . number_format($total_setelah_diskon, 0, ',', '.')
]);
