<?php
session_start();
include 'config.php';
require_once __DIR__ . '/admin/security_functions.php';

// Pastikan user sudah login
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// Kalau keranjang kosong
if (!isset($_SESSION['keranjang']) || count($_SESSION['keranjang']) == 0) {
    header("Location: index.php");
    exit;
}

// Hitung total dari keranjang
$total = 0;
$items = [];
foreach ($_SESSION['keranjang'] as $id_menu => $item) {
    $result = mysqli_query($conn, "SELECT * FROM menu WHERE id = $id_menu");
    $menu = mysqli_fetch_assoc($result);
    if ($menu) {
        $jumlah = is_array($item) ? (int)($item['jumlah'] ?? 0) : (int)$item;
        if ($jumlah <= 0) continue;
        $subtotal = $menu['harga'] * $jumlah;
        $total += $subtotal;
        $items[] = [
            'id' => $id_menu,
            'nama' => $menu['nama'],
            'harga' => $menu['harga'],
            'jumlah' => $jumlah,
            'subtotal' => $subtotal
        ];
    }
}

// Proses pembayaran
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_user = $_SESSION['user']['id'];
    $no_meja = isset($_POST['no_meja']) ? (int)$_POST['no_meja'] : 0;
    $metode_pembayaran = isset($_POST['metode_pembayaran']) ? $_POST['metode_pembayaran'] : 'Cash';
    $catatan = isset($_POST['catatan']) ? trim($_POST['catatan']) : null;
    $tanggal = date("Y-m-d H:i:s");
    // Konfigurasi service & pajak (dapat dipindah ke config)
    $SERVICE_RATE = 0.10; // 10%
    $TAX_RATE = 0.11;     // 11%
    
    // Validasi user exists
    $check_user = mysqli_query($conn, "SELECT id FROM user WHERE id = $id_user");
    if (mysqli_num_rows($check_user) == 0) {
        $error = "User tidak ditemukan! Silakan login ulang.";
    } elseif ($no_meja <= 0) {
        $error = "Nomor meja harus diisi!";
    } elseif (!in_array($metode_pembayaran, ['Cash', 'QRIS'])) {
        $error = "Metode pembayaran tidak valid!";
    } else {
        // Mulai transaksi
        mysqli_begin_transaction($conn);
        
        try {
            // Pastikan kolom catatan ada jika ingin disimpan
            ensureColumnExists($conn, 'pesanan', 'catatan', '`catatan` TEXT NULL');
            // Kolom untuk service, pajak, dan subtotal
            ensureColumnExists($conn, 'pesanan', 'subtotal', '`subtotal` INT NOT NULL DEFAULT 0');
            ensureColumnExists($conn, 'pesanan', 'service_charge', '`service_charge` INT NOT NULL DEFAULT 0');
            ensureColumnExists($conn, 'pesanan', 'tax_amount', '`tax_amount` INT NOT NULL DEFAULT 0');

            // Hitung service dan pajak
            $subtotal = (int)$total;
            $service_charge = (int) round($subtotal * $SERVICE_RATE);
            $tax_base = $subtotal + $service_charge;
            $tax_amount = (int) round($tax_base * $TAX_RATE);
            $grand_total = $subtotal + $service_charge + $tax_amount;

            // Pastikan kolom catatan ada jika ingin disimpan
            $has_catatan_col = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM pesanan LIKE 'catatan'")) > 0;
            
            // Simpan ke tabel pesanan
            if ($has_catatan_col) {
                $stmt = mysqli_prepare($conn, "INSERT INTO pesanan (id_user, tanggal, no_meja, subtotal, service_charge, tax_amount, total, metode_pembayaran, catatan, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Baru')");
                if (!$stmt) { throw new Exception("Prepare statement failed: " . mysqli_error($conn)); }
                mysqli_stmt_bind_param($stmt, 'isiiiiiss', $id_user, $tanggal, $no_meja, $subtotal, $service_charge, $tax_amount, $grand_total, $metode_pembayaran, $catatan);
            } else {
                $stmt = mysqli_prepare($conn, "INSERT INTO pesanan (id_user, tanggal, no_meja, subtotal, service_charge, tax_amount, total, metode_pembayaran, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Baru')");
                if (!$stmt) { throw new Exception("Prepare statement failed: " . mysqli_error($conn)); }
                mysqli_stmt_bind_param($stmt, 'isiiiisi', $id_user, $tanggal, $no_meja, $subtotal, $service_charge, $tax_amount, $grand_total, $metode_pembayaran);
            }
            
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Execute failed: " . mysqli_stmt_error($stmt));
            }
            
            $id_pesanan = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);
            
            // Simpan detail pesanan
            $stmt_detail = mysqli_prepare($conn, "INSERT INTO detail_pesanan (pesanan_id, menu_id, jumlah) VALUES (?, ?, ?)");
            foreach ($_SESSION['keranjang'] as $id_menu => $item) {
                $jumlah = is_array($item) ? (int)($item['jumlah'] ?? 0) : (int)$item;
                if ($jumlah <= 0) continue;
                mysqli_stmt_bind_param($stmt_detail, 'iii', $id_pesanan, $id_menu, $jumlah);
                mysqli_stmt_execute($stmt_detail);
            }
            mysqli_stmt_close($stmt_detail);
            
            // Commit transaksi
            mysqli_commit($conn);
            
            // Kosongkan keranjang
            unset($_SESSION['keranjang']);
            
            // Redirect berdasarkan metode pembayaran
            if ($metode_pembayaran == 'QRIS') {
                $_SESSION['qris_bayar'] = $id_pesanan;
                header("Location: qris.php");
            } else {
                header("Location: riwayat.php");
            }
            exit;
            
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = "Gagal memproses pesanan: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran</title>
    <link rel="stylesheet" href="riwayat.css">
    <style>
        .payment-container {
            max-width: 800px;
            margin: 30px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h2 {
            color: #1f2937;
            margin-bottom: 24px;
            text-align: center;
        }
        .order-summary {
            background: #f9fafb;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 24px;
        }
        .order-summary h3 {
            margin: 0 0 16px 0;
            color: #374151;
            font-size: 18px;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
        }
        .summary-table th,
        .summary-table td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        .summary-table th {
            background: #f3f4f6;
            font-weight: 600;
            color: #374151;
        }
        .summary-table .total-row {
            font-weight: bold;
            font-size: 18px;
            color: #059669;
        }
        .payment-form {
            margin-top: 24px;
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
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 16px;
        }
        .payment-methods {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-top: 12px;
        }
        .payment-method {
            border: 2px solid #e5e7eb;
            padding: 20px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
        }
        .payment-method:hover {
            border-color: #3b82f6;
            background: #eff6ff;
        }
        .payment-method input[type="radio"] {
            width: auto;
            margin-bottom: 8px;
        }
        .payment-method.selected {
            border-color: #3b82f6;
            background: #eff6ff;
        }
        .payment-method .icon {
            font-size: 48px;
            margin-bottom: 8px;
        }
        .payment-method .name {
            font-weight: 600;
            color: #1f2937;
        }
        .btn-submit {
            width: 100%;
            padding: 14px;
            background: #10b981;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }
        .btn-submit:hover {
            background: #059669;
        }
        .btn-back {
            display: block;
            text-align: center;
            margin-top: 16px;
            color: #6b7280;
            text-decoration: none;
        }
        .btn-back:hover {
            color: #374151;
        }
        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 16px;
            text-align: center;
        }
        /* Table number grid */
        .table-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(80px, 1fr));
            gap: 12px;
        }
        .table-btn {
            border: 2px solid #e5e7eb;
            background: #f9fafb;
            color: #374151;
            border-radius: 10px;
            padding: 10px 0;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .table-btn:hover { border-color: #9ca3af; background: #f3f4f6; }
        .table-btn.selected { border-color: #3b82f6; background: #eff6ff; color: #1e40af; }
        .table-btn .icon { display:block; font-size:16px; color:#7f1d1d; margin-bottom:4px; }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="payment-container">
        <h2>💳 Pembayaran</h2>

        <?php if (isset($error)): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="order-summary">
            <h3>📋 Ringkasan Pesanan</h3>
            <table class="summary-table">
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th style="text-align: center;">Jumlah</th>
                        <th style="text-align: right;">Harga</th>
                        <th style="text-align: right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['nama']) ?></td>
                        <td style="text-align: center;"><?= $item['jumlah'] ?>x</td>
                        <td style="text-align: right;">Rp<?= number_format($item['harga'], 0, ',', '.') ?></td>
                        <td style="text-align: right;">Rp<?= number_format($item['subtotal'], 0, ',', '.') ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr class="total-row">
                        <td colspan="3" style="text-align: right;">Total:</td>
                        <td style="text-align: right;">Rp<?= number_format($total, 0, ',', '.') ?></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <form method="POST" class="payment-form" id="paymentForm">
            <div class="form-group">
                <label for="no_meja">🪑 Pilih Nomor Meja</label>
                <div class="table-grid" id="tableGrid">
                    <?php for ($i = 1; $i <= 20; $i++): ?>
                        <button type="button" class="table-btn" data-meja="<?= $i ?>">
                            <span class="icon">🪑</span>
                            <?= $i ?>
                        </button>
                    <?php endfor; ?>
                </div>
                <input type="hidden" id="no_meja" name="no_meja" value="">
            </div>

            <div class="form-group">
                <label>💰 Metode Pembayaran:</label>
                <div class="payment-methods">
                    <label class="payment-method" onclick="selectPayment('Cash', this)">
                        <input type="radio" name="metode_pembayaran" value="Cash" required>
                        <div class="icon">💵</div>
                        <div class="name">Cash</div>
                        <div style="color: #6b7280; font-size: 14px; margin-top: 4px;">Bayar di tempat</div>
                    </label>
                    <label class="payment-method" onclick="selectPayment('QRIS', this)">
                        <input type="radio" name="metode_pembayaran" value="QRIS" required>
                        <div class="icon">📱</div>
                        <div class="name">QRIS</div>
                        <div style="color: #6b7280; font-size: 14px; margin-top: 4px;">Scan untuk bayar</div>
                    </label>
                </div>
            </div>

            <div class="form-group">
                <label for="catatan">📝 Catatan untuk dapur (opsional)</label>
                <textarea id="catatan" name="catatan" placeholder="Misal: tanpa gula, saus terpisah" rows="3" style="width:100%;padding:12px;border:1px solid #d1d5db;border-radius:8px;"></textarea>
            </div>

            <button type="submit" class="btn-submit">✅ Konfirmasi Pesanan</button>
            <a href="keranjang.php" class="btn-back">← Kembali ke Keranjang</a>
        </form>
    </div>

    <script>
        function selectPayment(method, element) {
            // Remove selected class from all methods
            document.querySelectorAll('.payment-method').forEach(pm => {
                pm.classList.remove('selected');
            });
            // Add selected class to clicked method
            element.classList.add('selected');
            // Ensure radio is checked
            const radio = element.querySelector('input[type="radio"]');
            if (radio) radio.checked = true;
        }

        // Table selection behavior
        const tableGrid = document.getElementById('tableGrid');
        const mejaInput = document.getElementById('no_meja');
        if (tableGrid) {
            tableGrid.addEventListener('click', (e) => {
                const btn = e.target.closest('.table-btn');
                if (!btn) return;
                const val = btn.getAttribute('data-meja');
                // toggle selection state
                document.querySelectorAll('.table-btn').forEach(b => b.classList.remove('selected'));
                btn.classList.add('selected');
                mejaInput.value = val;
            });
        }

        // Validate submit requires a selected table
        const paymentForm = document.getElementById('paymentForm');
        if (paymentForm) {
            paymentForm.addEventListener('submit', (e) => {
                if (!mejaInput.value) {
                    e.preventDefault();
                    alert('Silakan pilih nomor meja terlebih dahulu.');
                }
            });
        }
    </script>
</body>
</html>
