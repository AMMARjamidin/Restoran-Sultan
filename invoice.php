<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user']['id'];
$id_pesanan = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Ambil data pesanan
$query = mysqli_query($conn, "
    SELECT p.*, u.nama as nama_user, u.email 
    FROM pesanan p 
    JOIN user u ON p.id_user = u.id 
    WHERE p.id_pesanan = $id_pesanan AND p.id_user = $user_id
");

if (mysqli_num_rows($query) == 0) {
    die("Pesanan tidak ditemukan!");
}

$pesanan = mysqli_fetch_assoc($query);

// Ambil detail menu
$detail_query = mysqli_query($conn, "
    SELECT dp.*, m.nama, m.harga 
    FROM detail_pesanan dp 
    JOIN menu m ON dp.menu_id = m.id 
    WHERE dp.pesanan_id = $id_pesanan
");

$invoice_number = "INV-" . date('Y') . "-" . str_pad($id_pesanan, 6, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?= $invoice_number ?></title>
    <style>
        @media print {
            body {
                margin: 0;
                padding: 20px;
            }
            .no-print {
                display: none !important;
            }
            .invoice-container {
                box-shadow: none !important;
                border: 1px solid #e5e7eb;
            }
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f3f4f6;
            margin: 0;
            padding: 20px;
        }
        
        .invoice-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 40px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            border-radius: 8px;
        }
        
        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 3px solid #3b82f6;
        }
        
        .company-info h1 {
            margin: 0 0 8px 0;
            color: #1f2937;
            font-size: 32px;
        }
        
        .company-info p {
            margin: 4px 0;
            color: #6b7280;
        }
        
        .invoice-details {
            text-align: right;
        }
        
        .invoice-number {
            font-size: 24px;
            font-weight: 700;
            color: #3b82f6;
            margin: 0 0 8px 0;
        }
        
        .invoice-date {
            color: #6b7280;
        }
        
        .billing-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }
        
        .info-section h3 {
            margin: 0 0 12px 0;
            color: #1f2937;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .info-section p {
            margin: 4px 0;
            color: #374151;
        }
        
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 30px 0;
        }
        
        .items-table thead {
            background: #f3f4f6;
        }
        
        .items-table th {
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #1f2937;
            border-bottom: 2px solid #e5e7eb;
        }
        
        .items-table td {
            padding: 12px;
            border-bottom: 1px solid #e5e7eb;
            color: #374151;
        }
        
        .items-table th:last-child,
        .items-table td:last-child {
            text-align: right;
        }
        
        .totals {
            margin-top: 30px;
            display: flex;
            justify-content: flex-end;
        }
        
        .totals-table {
            width: 300px;
        }
        
        .totals-table tr {
            border-bottom: 1px solid #e5e7eb;
        }
        
        .totals-table td {
            padding: 12px;
        }
        
        .totals-table td:first-child {
            color: #6b7280;
        }
        
        .totals-table td:last-child {
            text-align: right;
            font-weight: 600;
            color: #1f2937;
        }
        
        .totals-table .grand-total {
            background: #3b82f6;
            color: white;
            font-size: 20px;
        }
        
        .totals-table .grand-total td {
            padding: 16px;
        }
        
        .footer {
            margin-top: 60px;
            padding-top: 20px;
            border-top: 2px solid #e5e7eb;
            text-align: center;
            color: #6b7280;
            font-size: 14px;
        }
        
        .status-badge {
            display: inline-block;
            padding: 6px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }
        
        .status-selesai {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-diproses {
            background: #fef3c7;
            color: #92400e;
        }
        
        .status-baru {
            background: #dbeafe;
            color: #1e40af;
        }
        
        .btn-print {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 14px 28px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            margin: 8px;
        }
        
        .btn-print:hover {
            background: #2563eb;
        }
        
        .btn-download {
            background: #10b981;
            color: white;
            border: none;
            padding: 14px 28px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            margin: 8px;
        }
        
        .btn-download:hover {
            background: #059669;
        }
        
        .btn-back {
            background: #6b7280;
            color: white;
            text-decoration: none;
            padding: 14px 28px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            display: inline-block;
            margin: 8px;
        }
        
        .btn-back:hover {
            background: #4b5563;
        }
    </style>
</head>
<body>
    <div class="no-print" style="text-align: center; margin-bottom: 20px;">
        <button onclick="window.print()" class="btn-print">🖨️ Print Invoice</button>
        <button onclick="downloadPDF()" class="btn-download">📥 Download PDF</button>
        <a href="riwayat.php" class="btn-back">← Kembali</a>
    </div>
    
    <div class="invoice-container" id="invoice">
        <div class="invoice-header">
            <div class="company-info">
                <h1>🍴 RESTO DIGITAL</h1>
                <p>Jl. Contoh No. 123, Jakarta</p>
                <p>Telp: (021) 1234-5678</p>
                <p>Email: info@restodigital.com</p>
            </div>
            <div class="invoice-details">
                <div class="invoice-number"><?= $invoice_number ?></div>
                <div class="invoice-date">
                    Tanggal: <?= date('d F Y', strtotime($pesanan['tanggal'])) ?>
                </div>
                <div style="margin-top: 12px;">
                    <span class="status-badge status-<?= strtolower($pesanan['status']) ?>">
                        <?= $pesanan['status'] ?>
                    </span>
                </div>
            </div>
        </div>
        
        <div class="billing-info">
            <div class="info-section">
                <h3>Bill To:</h3>
                <p><strong><?= htmlspecialchars($pesanan['nama_user']) ?></strong></p>
                <p><?= htmlspecialchars($pesanan['email']) ?></p>
                <p>Meja: <?= $pesanan['no_meja'] ?></p>
            </div>
            <div class="info-section">
                <h3>Payment Info:</h3>
                <p>Metode: <strong><?= $pesanan['metode_pembayaran'] ?></strong></p>
                <p>Pesanan ID: #<?= str_pad($id_pesanan, 6, '0', STR_PAD_LEFT) ?></p>
                <p>Waktu: <?= date('H:i:s', strtotime($pesanan['tanggal'])) ?></p>
            </div>
        </div>
        
        <table class="items-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th style="text-align: center;">Qty</th>
                    <th style="text-align: right;">Harga</th>
                    <th style="text-align: right;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $subtotal_keseluruhan = 0;
                while ($item = mysqli_fetch_assoc($detail_query)): 
                    $subtotal = $item['harga'] * $item['jumlah'];
                    $subtotal_keseluruhan += $subtotal;
                ?>
                    <tr>
                        <td><?= htmlspecialchars($item['nama']) ?></td>
                        <td style="text-align: center;"><?= $item['jumlah'] ?></td>
                        <td style="text-align: right;">Rp<?= number_format($item['harga'], 0, ',', '.') ?></td>
                        <td style="text-align: right;">Rp<?= number_format($subtotal, 0, ',', '.') ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        
        <div class="totals">
            <table class="totals-table">
                <tr>
                    <td>Subtotal:</td>
                    <td>Rp<?= number_format($subtotal_keseluruhan, 0, ',', '.') ?></td>
                </tr>
                <tr>
                    <td>Pajak (0%):</td>
                    <td>Rp0</td>
                </tr>
                <tr class="grand-total">
                    <td>TOTAL:</td>
                    <td>Rp<?= number_format($pesanan['total'], 0, ',', '.') ?></td>
                </tr>
            </table>
        </div>
        
        <div class="footer">
            <p><strong>Terima kasih atas pesanan Anda!</strong></p>
            <p>Selamat menikmati makanan Anda 🍽️</p>
            <p style="margin-top: 20px; font-size: 12px;">
                Invoice ini digenerate secara otomatis pada <?= date('d F Y H:i:s') ?>
            </p>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script>
        function downloadPDF() {
            const element = document.getElementById('invoice');
            const opt = {
                margin: 10,
                filename: '<?= $invoice_number ?>.pdf',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2 },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };
            
            html2pdf().set(opt).from(element).save();
        }
    </script>
</body>
</html>
