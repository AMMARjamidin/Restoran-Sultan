<?php
session_start();
include 'config.php';

// pastikan user sudah login
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// kalau keranjang kosong
if (!isset($_SESSION['keranjang']) || count($_SESSION['keranjang']) == 0) {
    $keranjang_kosong = true;
} else {
    $keranjang_kosong = false;
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja</title>
    <link rel="stylesheet" href="riwayat.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

    <div class="container">
        <h2>🛒 Keranjang Belanja</h2>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div style="background:#d1fae5;color:#065f46;padding:12px;border-radius:8px;margin-bottom:16px;border:1px solid #6ee7b7;">
                ✅ <?= htmlspecialchars($_SESSION['success_message']) ?>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div style="background:#fee2e2;color:#991b1b;padding:12px;border-radius:8px;margin-bottom:16px;border:1px solid #fca5a5;">
                ❌ <?= htmlspecialchars($_SESSION['error_message']) ?>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <?php if ($keranjang_kosong): ?>
            <p style="text-align:center; color:#666; padding:30px;">
                Keranjang Anda masih kosong. <a href="index.php">Kembali ke Menu</a>
            </p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th>Harga</th>
                        <th>Jumlah</th>
                        <th>Subtotal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $total = 0;
                    foreach ($_SESSION['keranjang'] as $id_menu => $item):
                        $result = mysqli_query($conn, "SELECT * FROM menu WHERE id = $id_menu");
                        $menu = mysqli_fetch_assoc($result);
                        if ($menu):
                            $jumlah = is_array($item) ? (int)($item['jumlah'] ?? 0) : (int)$item;
                            if ($jumlah <= 0) continue;
                            $subtotal = $menu['harga'] * $jumlah;
                            $total += $subtotal;
                    ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($menu['nama']) ?>
                            <?php
                            // tampilkan level pedas/manis yang dipilih
                            if (is_array($item)) {
                                $label_extra = '';
                                if ($menu['kategori'] === 'makanan' && isset($item['pedas']) && $item['pedas'] !== null) {
                                    $lvl = (int)$item['pedas'];
                                    if ($lvl > 0) {
                                        if ($lvl === 1) $label_extra = 'Pedas Ringan';
                                        elseif ($lvl === 2) $label_extra = 'Pedas Sedang';
                                        elseif ($lvl === 3) $label_extra = 'Pedas Ekstra';
                                    }
                                } elseif ($menu['kategori'] === 'minuman' && isset($item['manis']) && $item['manis'] !== null) {
                                    $lvl = (int)$item['manis'];
                                    if ($lvl === 0) $label_extra = 'Tidak Manis';
                                    elseif ($lvl === 1) $label_extra = 'Manis Ringan';
                                    elseif ($lvl === 2) $label_extra = 'Manis Sedang';
                                    elseif ($lvl === 3) $label_extra = 'Manis Ekstra';
                                }
                                if ($label_extra !== '') {
                                    echo '<div style="font-size:12px;color:#6b7280;">(' . htmlspecialchars($label_extra) . ')</div>';
                                }
                            }
                            ?>
                        </td>
                        <td>Rp <?= number_format($menu['harga'], 0, ',', '.') ?></td>
                        <td>
                            <form method="POST" action="update_keranjang.php" style="display: flex; align-items: center; gap: 5px; justify-content: center;">
                                <input type="hidden" name="id_menu" value="<?= $id_menu ?>">
                                <button type="submit" name="action" value="kurang" style="padding: 5px 10px; background: #ef4444; color: white; border: none; border-radius: 4px; cursor: pointer;">-</button>
                                <input type="number" name="jumlah" value="<?= $jumlah ?>" min="1" max="99" style="width: 60px; text-align: center; padding: 5px; border: 1px solid #ddd; border-radius: 4px;">
                                <button type="submit" name="action" value="tambah" style="padding: 5px 10px; background: #10b981; color: white; border: none; border-radius: 4px; cursor: pointer;">+</button>
                                <button type="submit" name="action" value="update" style="padding: 5px 10px; background: #3b82f6; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 11px;">✓</button>
                            </form>
                        </td>
                        <td>Rp <?= number_format($subtotal, 0, ',', '.') ?></td>
                        <td>
                            <a href="hapus.keranjang.php?id=<?= $id_menu ?>" 
                               onclick="return confirm('Hapus item ini dari keranjang?')"
                               style="color: #ef4444; text-decoration: none; font-weight: 600;">
                                🗑️ Hapus
                            </a>
                        </td>
                    </tr>
                    <?php
                        endif;
                    endforeach;
                    ?>
                    <?php 
                    // Cek promo yang diterapkan
                    $diskon = 0;
                    $total_setelah_diskon = $total;
                    $promo_applied = $_SESSION['applied_promo'] ?? null;
                    
                    if ($promo_applied && $promo_applied['total_sebelum'] == $total) {
                        $diskon = $promo_applied['diskon'];
                        $total_setelah_diskon = $promo_applied['total_setelah'];
                    } else {
                        // Reset promo jika total berubah
                        unset($_SESSION['applied_promo']);
                        $promo_applied = null;
                    }
                    ?>
                    
                    <tr>
                        <td colspan="3" style="text-align:right; font-weight:bold; background:#f9fafb;">Subtotal:</td>
                        <td style="font-weight:bold; background:#f9fafb;">Rp <?= number_format($total, 0, ',', '.') ?></td>
                        <td style="background:#f9fafb;"></td>
                    </tr>
                    
                    <?php if ($diskon > 0): ?>
                    <tr>
                        <td colspan="3" style="text-align:right; background:#d1fae5; color:#065f46;">
                            <strong>🎁 Diskon (<?= htmlspecialchars($promo_applied['nama']) ?>):</strong>
                        </td>
                        <td style="background:#d1fae5; color:#065f46; font-weight:bold;">
                            - Rp <?= number_format($diskon, 0, ',', '.') ?>
                        </td>
                        <td style="background:#d1fae5;">
                            <button onclick="removePromo()" style="background:#ef4444;color:white;border:none;padding:4px 8px;border-radius:4px;cursor:pointer;font-size:11px;">
                                ✕
                            </button>
                        </td>
                    </tr>
                    <?php endif; ?>
                    
                    <tr>
                        <td colspan="3" style="text-align:right; font-weight:bold; font-size:18px; background:#3b82f6; color:white;">TOTAL:</td>
                        <td style="font-weight:bold; font-size:18px; background:#3b82f6; color:white;" id="totalBayar">
                            Rp <?= number_format($total_setelah_diskon, 0, ',', '.') ?>
                        </td>
                        <td style="background:#3b82f6;"></td>
                    </tr>
                </tbody>
            </table>

            <!-- Promo Code Input -->
            <div style="background: white; padding: 20px; border-radius: 12px; margin: 20px 0; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                <h3 style="margin: 0 0 12px 0; color: #1f2937;">🎁 Punya Kode Promo?</h3>
                <div style="display: flex; gap: 8px; align-items: flex-start;">
                    <div style="flex: 1;">
                        <input type="text" 
                               id="promoCode" 
                               placeholder="Masukkan kode promo" 
                               style="width: 100%; padding: 12px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 14px; text-transform: uppercase;"
                               value="<?= htmlspecialchars($promo_applied['kode'] ?? '') ?>">
                        <div id="promoMessage" style="margin-top: 8px; font-size: 13px;"></div>
                    </div>
                    <button onclick="applyPromo()" 
                            id="btnApplyPromo"
                            style="padding: 12px 24px; background: #f59e0b; color: white; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; white-space: nowrap;">
                        Terapkan
                    </button>
                </div>
            </div>

            <div style="text-align: center; margin-top: 20px;">
                <a href="pembayaran.php" style="display: inline-block; padding: 14px 40px; background: #10b981; color: white; text-decoration: none; border-radius: 8px; font-weight: 600; font-size: 16px;">
                    Lanjut ke Pembayaran →
                </a>
            </div>

            <a href="index.php">← Kembali ke Menu</a>
        <?php endif; ?>
    </div>
    
    <script>
    const totalSebelumDiskon = <?= $total ?>;
    
    function applyPromo() {
        const kode = document.getElementById('promoCode').value.trim().toUpperCase();
        const btnApply = document.getElementById('btnApplyPromo');
        const msgDiv = document.getElementById('promoMessage');
        
        if (!kode) {
            showMessage('Masukkan kode promo', 'error');
            return;
        }
        
        btnApply.disabled = true;
        btnApply.textContent = 'Memproses...';
        
        fetch('apply_promo.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'kode=' + encodeURIComponent(kode) + '&total=' + totalSebelumDiskon
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showMessage('✓ ' + data.message, 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                showMessage('✗ ' + data.message, 'error');
            }
        })
        .catch(error => {
            showMessage('Terjadi kesalahan', 'error');
        })
        .finally(() => {
            btnApply.disabled = false;
            btnApply.textContent = 'Terapkan';
        });
    }
    
    function removePromo() {
        if (confirm('Hapus promo yang diterapkan?')) {
            fetch('remove_promo.php', {method: 'POST'})
            .then(() => location.reload());
        }
    }
    
    function showMessage(message, type) {
        const msgDiv = document.getElementById('promoMessage');
        msgDiv.textContent = message;
        msgDiv.style.color = type === 'success' ? '#065f46' : '#991b1b';
        msgDiv.style.background = type === 'success' ? '#d1fae5' : '#fee2e2';
        msgDiv.style.padding = '8px 12px';
        msgDiv.style.borderRadius = '6px';
        msgDiv.style.fontWeight = '600';
    }
    
    // Enter key to apply
    document.getElementById('promoCode').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            applyPromo();
        }
    });
    </script>
</body>
</html>
