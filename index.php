<?php
session_start();
include 'config.php';

// pastikan user sudah login
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// ambil kategori & kata kunci pencarian
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$kategori = isset($_GET['kategori']) ? $_GET['kategori'] : 'semua';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'default';
$harga_min = isset($_GET['harga_min']) ? (int)$_GET['harga_min'] : 0;
$harga_max = isset($_GET['harga_max']) ? (int)$_GET['harga_max'] : 0;

// Hitung total item di keranjang (mendukung struktur baru)
$total_items_keranjang = 0;
if(isset($_SESSION['keranjang']) && !empty($_SESSION['keranjang'])){
    foreach($_SESSION['keranjang'] as $item){
        if (is_array($item)) {
            $total_items_keranjang += isset($item['jumlah']) ? (int)$item['jumlah'] : 0;
        } else {
            $total_items_keranjang += (int)$item;
        }
    }
}

// bangun query dinamis sesuai kategori & kata kunci
$conditions = [];
// cek kolom deskripsi untuk pencarian
$has_desc_col = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM menu LIKE 'deskripsi'")) > 0;
if ($kategori == 'makanan') {
    $conditions[] = "kategori='makanan'";
} elseif ($kategori == 'minuman') {
    $conditions[] = "kategori='minuman'";
} elseif ($kategori == 'dessert') {
    $conditions[] = "kategori='dessert'";
}
if ($q !== '') {
    $safe_q = mysqli_real_escape_string($conn, $q);
    if ($has_desc_col) {
        $conditions[] = "(nama LIKE '%$safe_q%' OR deskripsi LIKE '%$safe_q%')";
    } else {
        $conditions[] = "nama LIKE '%$safe_q%'";
    }
}
if ($harga_min > 0) {
    $conditions[] = "harga >= $harga_min";
}
if ($harga_max > 0) {
    $conditions[] = "harga <= $harga_max";
}

// Cek apakah kolom rating_avg ada
$check_rating = mysqli_query($conn, "SHOW COLUMNS FROM menu LIKE 'rating_avg'");
$has_rating_col = mysqli_num_rows($check_rating) > 0;

$sql = "SELECT * FROM menu";
if (count($conditions) > 0) {
    $sql .= " WHERE " . implode(' AND ', $conditions);
}

// Tambah sorting
switch ($sort) {
    case 'harga_asc':
        $sql .= " ORDER BY harga ASC";
        break;
    case 'harga_desc':
        $sql .= " ORDER BY harga DESC";
        break;
    case 'rating':
        if ($has_rating_col) {
            $sql .= " ORDER BY rating_avg DESC, total_review DESC";
        } else {
            $sql .= " ORDER BY id DESC";
        }
        break;
    case 'populer':
        if ($has_rating_col) {
            $sql .= " ORDER BY total_review DESC";
        } else {
            $sql .= " ORDER BY id DESC";
        }
        break;
    default:
        $sql .= " ORDER BY id DESC";
}

$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Menu</title>
    <link rel="stylesheet" href="riwayat.css">
</head>
<body>
    <?php include 'navbar.php'; ?>

<?php if(isset($_SESSION['cart_notification'])): ?>
    <div class="toast" id="toast">
        <span class="toast-icon">✅</span>
        <span class="toast-message"><?= htmlspecialchars($_SESSION['cart_notification']) ?></span>
        <button class="toast-close" onclick="closeToast()">×</button>
    </div>
    <?php unset($_SESSION['cart_notification']); ?>
<?php endif; ?>

<header>🍴 Restoran Bintang 5</header>

<div class="container">
    <div class="kategori-tabs">
        <a href="index.php" class="kategori-tab <?= $kategori=='semua' ? 'active' : '' ?>">Semua</a>
        <a href="index.php?kategori=makanan" class="kategori-tab <?= $kategori=='makanan' ? 'active' : '' ?>">Makanan</a>
        <a href="index.php?kategori=minuman" class="kategori-tab <?= $kategori=='minuman' ? 'active' : '' ?>">Minuman</a>
        <a href="index.php?kategori=dessert" class="kategori-tab <?= $kategori=='dessert' ? 'active' : '' ?>">Dessert</a>
    </div>

    <h2>🍔 Daftar Menu <?= ucfirst($kategori) ?></h2>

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

    <!-- Advanced Filter Section -->
    <div style="background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); margin-bottom: 24px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
            <h3 style="margin: 0; color: #1f2937;">🔍 Cari & Filter Menu</h3>
            <button type="button" onclick="toggleFilters()" style="background: #e5e7eb; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-weight: 600;">
                <span id="filterToggleText">Tampilkan Filter</span> <span id="filterToggleIcon">▼</span>
            </button>
        </div>
        
        <form method="GET" action="index.php" style="display: flex; flex-direction: column; gap: 16px;">
            <input type="hidden" name="kategori" value="<?= htmlspecialchars($kategori) ?>">
            
            <!-- Search Bar -->
            <div style="display: flex; gap: 8px;">
                <input type="text" name="q" placeholder="🔎 Cari nama menu..." 
                       value="<?= htmlspecialchars($q) ?>"
                       style="flex: 1; padding: 12px 16px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 15px;">
                <button type="submit" style="background: #3b82f6; color: white; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer;">
                    Cari
                </button>
            </div>
            
            <!-- Advanced Filters (Hidden by default) -->
            <div id="advancedFilters" style="display: none; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; padding-top: 16px; border-top: 2px dashed #e5e7eb;">
                <!-- Sort -->
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #374151;">📊 Urutkan:</label>
                    <select name="sort" style="width: 100%; padding: 10px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 14px;">
                        <option value="default" <?= $sort=='default'?'selected':'' ?>>Terbaru</option>
                        <option value="harga_asc" <?= $sort=='harga_asc'?'selected':'' ?>>Harga Termurah</option>
                        <option value="harga_desc" <?= $sort=='harga_desc'?'selected':'' ?>>Harga Termahal</option>
                        <option value="rating" <?= $sort=='rating'?'selected':'' ?>>Rating Tertinggi</option>
                        <option value="populer" <?= $sort=='populer'?'selected':'' ?>>Paling Populer</option>
                    </select>
                </div>
                
                <!-- Harga Min -->
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #374151;">💰 Harga Min:</label>
                    <input type="number" name="harga_min" value="<?= $harga_min ?>" 
                           placeholder="Rp 0" min="0" step="1000"
                           style="width: 100%; padding: 10px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 14px;">
                </div>
                
                <!-- Harga Max -->
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #374151;">💰 Harga Max:</label>
                    <input type="number" name="harga_max" value="<?= $harga_max ?>" 
                           placeholder="Tanpa batas" min="0" step="1000"
                           style="width: 100%; padding: 10px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 14px;">
                </div>
                
                <!-- Filter Actions -->
                <div style="display: flex; gap: 8px; align-items: flex-end;">
                    <button type="submit" style="flex: 1; background: #10b981; color: white; border: none; padding: 10px; border-radius: 8px; font-weight: 600; cursor: pointer;">
                        ✓ Terapkan
                    </button>
                    <a href="index.php?kategori=<?= htmlspecialchars($kategori) ?>" 
                       style="flex: 1; background: #6b7280; color: white; text-decoration: none; display: flex; align-items: center; justify-content: center; padding: 10px; border-radius: 8px; font-weight: 600;">
                        ↺ Reset
                    </a>
                    <?php if ($q !== '' || $harga_min > 0 || $harga_max > 0 || $sort != 'default'): ?>
            <a class="clear-btn" href="index.php<?= $kategori!='semua'?('?kategori='.urlencode($kategori)) : '' ?>">Reset</a>
        <?php endif; ?>
                </div>
            </div>
        </form>
        
        <!-- Active Filters Display -->
        <?php if ($q !== '' || $harga_min > 0 || $harga_max > 0 || $sort != 'default'): ?>
        <div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid #e5e7eb;">
            <span style="font-weight: 600; color: #6b7280; font-size: 13px;">Filter Aktif:</span>
            <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px;">
                <?php if ($q !== ''): ?>
                    <span style="background: #dbeafe; color: #1e40af; padding: 6px 12px; border-radius: 20px; font-size: 13px; font-weight: 600;">
                        🔎 "<?= htmlspecialchars($q) ?>"
                    </span>
                <?php endif; ?>
                <?php if ($sort != 'default'): ?>
                    <span style="background: #fef3c7; color: #92400e; padding: 6px 12px; border-radius: 20px; font-size: 13px; font-weight: 600;">
                        📊 <?= ucfirst(str_replace('_', ' ', $sort)) ?>
                    </span>
                <?php endif; ?>
                <?php if ($harga_min > 0 || $harga_max > 0): ?>
                    <span style="background: #d1fae5; color: #065f46; padding: 6px 12px; border-radius: 20px; font-size: 13px; font-weight: 600;">
                        💰 Rp<?= number_format($harga_min) ?> - <?= $harga_max > 0 ? 'Rp'.number_format($harga_max) : '∞' ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
    function toggleFilters() {
        const filters = document.getElementById('advancedFilters');
        const text = document.getElementById('filterToggleText');
        const icon = document.getElementById('filterToggleIcon');
        
        if (filters.style.display === 'none') {
            filters.style.display = 'grid';
            text.textContent = 'Sembunyikan Filter';
            icon.textContent = '▲';
        } else {
            filters.style.display = 'none';
            text.textContent = 'Tampilkan Filter';
            icon.textContent = '▼';
        }
    }
    
    // Auto-show filters if any filter is active
    <?php if ($harga_min > 0 || $harga_max > 0 || $sort != 'default'): ?>
        toggleFilters();
    <?php endif; ?>
    </script>

    <!-- Filter & Sort -->
    <details style="margin:16px auto; max-width:420px;">
        <summary style="cursor:pointer; padding:10px; background:#f3f4f6; border-radius:8px; font-weight:600; color:#374151;">🔍 Filter & Urutkan</summary>
        <form method="GET" style="background:#f9fafb; padding:15px; border-radius:8px; margin-top:8px;">
            <input type="hidden" name="kategori" value="<?= htmlspecialchars($kategori) ?>">
            <input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>">
            
            <div style="margin-bottom:12px;">
                <label style="display:block; font-size:13px; font-weight:600; color:#374151; margin-bottom:4px;">Harga Min</label>
                <input type="number" name="harga_min" value="<?= $harga_min > 0 ? $harga_min : '' ?>" placeholder="0" style="width:100%; padding:8px; border:1px solid #ddd; border-radius:6px; font-size:14px;">
            </div>
            
            <div style="margin-bottom:12px;">
                <label style="display:block; font-size:13px; font-weight:600; color:#374151; margin-bottom:4px;">Harga Max</label>
                <input type="number" name="harga_max" value="<?= $harga_max > 0 ? $harga_max : '' ?>" placeholder="1000000" style="width:100%; padding:8px; border:1px solid #ddd; border-radius:6px; font-size:14px;">
            </div>
            
            <div style="margin-bottom:12px;">
                <label style="display:block; font-size:13px; font-weight:600; color:#374151; margin-bottom:4px;">Urutkan</label>
                <select name="sort" style="width:100%; padding:8px; border:1px solid #ddd; border-radius:6px; font-size:14px;">
                    <option value="default" <?= $sort=='default'?'selected':'' ?>>Default</option>
                    <option value="harga_asc" <?= $sort=='harga_asc'?'selected':'' ?>>Harga Termurah</option>
                    <option value="harga_desc" <?= $sort=='harga_desc'?'selected':'' ?>>Harga Termahal</option>
                    <option value="rating" <?= $sort=='rating'?'selected':'' ?>>Rating Tertinggi</option>
                    <option value="populer" <?= $sort=='populer'?'selected':'' ?>>Terpopuler</option>
                </select>
            </div>
            
            <button type="submit" style="width:100%; padding:10px; background:#3b82f6; color:#fff; border:none; border-radius:6px; font-weight:600; cursor:pointer;">✅ Terapkan Filter</button>
        </form>
    </details>

    <form method="POST" action="pesan_semua.php">
        <div class="menu-list">
            <?php if(mysqli_num_rows($result) > 0):
                while($row = mysqli_fetch_assoc($result)): ?>
                <div class="card">
                    <div class="card-img-wrapper">
                        <?php if (!empty($row['foto'])): ?>
                            <img src="uploads/menu/<?= htmlspecialchars($row['foto']) ?>" alt="<?= htmlspecialchars($row['nama']) ?>">
                        <?php else: ?>
                            <img src="https://via.placeholder.com/300x240/f0f0f0/999?text=Tidak+Ada+Foto" alt="No Image">
                        <?php endif; ?>
                        <span class="kategori-badge kategori-<?= htmlspecialchars($row['kategori']) ?>">
                            <?php if($row['kategori']=='makanan') echo '🍽️'; elseif($row['kategori']=='minuman') echo '🥤'; else echo '🍰'; ?>
                            <?= htmlspecialchars($row['kategori']) ?>
                        </span>
                        
                        <?php 
                        // Multi badges - top left
                        $badges = [];
                        if (isset($row['is_new']) && $row['is_new']) $badges[] = ['🆕', '#3b82f6', 'NEW'];
                        if (isset($row['is_bestseller']) && $row['is_bestseller']) $badges[] = ['🔥', '#ef4444', 'BEST'];
                        if (isset($row['is_promo']) && $row['is_promo']) $badges[] = ['💰', '#f59e0b', 'PROMO'];
                        
                        $badge_top = 8;
                        foreach ($badges as $badge): ?>
                            <span style="position:absolute;top:<?= $badge_top ?>px;left:8px;background:<?= $badge[1] ?>;color:white;padding:4px 8px;border-radius:12px;font-size:10px;font-weight:700;box-shadow:0 2px 4px rgba(0,0,0,0.2);">
                                <?= $badge[0] ?> <?= $badge[2] ?>
                            </span>
                        <?php 
                            $badge_top += 28;
                        endforeach; 
                        
                        // Status/Stock badges
                        if (isset($row['status']) && in_array($row['status'], ['habis','tidak_tersedia'])): ?>
                            <span style="position:absolute;bottom:8px;right:8px;background:#6b7280;color:white;padding:6px 12px;border-radius:8px;font-size:12px;font-weight:700;">
                                <?= $row['status']==='habis' ? '⛔ HABIS' : '❌ TIDAK TERSEDIA' ?>
                            </span>
                        <?php endif; 
                        // Stock badge
                        if (isset($row['track_stock']) && $row['track_stock'] && isset($row['stock'])):
                            $stock = $row['stock'];
                            if ($stock == 0): ?>
                                <span style="position:absolute;bottom:8px;left:8px;background:#ef4444;color:white;padding:6px 12px;border-radius:8px;font-size:12px;font-weight:700;">
                                    ❌ HABIS
                                </span>
                            <?php elseif ($stock <= 5): ?>
                                <span style="position:absolute;bottom:8px;left:8px;background:#f59e0b;color:white;padding:6px 12px;border-radius:8px;font-size:12px;font-weight:700;">
                                    ⚠️ Sisa <?= $stock ?>
                                </span>
                            <?php endif; 
                        endif; ?>
                    </div>
                    <div class="card-body">
                        <h3><?= htmlspecialchars($row['nama']) ?></h3>
                        <div style="color:#fbbf24; font-size:14px; margin:4px 0;">
                            <?php
                            $rating_avg = isset($row['rating_avg']) ? $row['rating_avg'] : 0;
                            $total_review = isset($row['total_review']) ? $row['total_review'] : 0;
                            $rating = (int)round($rating_avg);
                            for ($i = 1; $i <= 5; $i++) {
                                echo $i <= $rating ? '⭐' : '☆';
                            }
                            ?>
                            <span style="color:#6b7280; font-size:12px;">(<?= $total_review ?>)</span>
                        </div>
                        <?php
                        // Tingkat kepedasan makanan
                        if ($row['kategori'] === 'makanan' && isset($row['pedas']) && (int)$row['pedas'] > 0) {
                            $level_pedas = (int)$row['pedas'];
                            if ($level_pedas < 1) $level_pedas = 1;
                            if ($level_pedas > 3) $level_pedas = 3;
                            $label_pedas = 'Pedas';
                            if ($level_pedas === 1) {
                                $label_pedas = 'Pedas Ringan';
                            } elseif ($level_pedas === 2) {
                                $label_pedas = 'Pedas Sedang';
                            } elseif ($level_pedas === 3) {
                                $label_pedas = 'Pedas Ekstra';
                            }
                            $icon_pedas = str_repeat('🌶️', $level_pedas);
                        ?>
                            <div style="margin:6px 0;">
                                <span style="background:#fee2e2;color:#b91c1c;padding:4px 8px;border-radius:6px;font-weight:700;font-size:12px;">
                                    <?= $icon_pedas ?> <?= $label_pedas ?>
                                </span>
                            </div>
                        <?php
                        }

                        // Tingkat kemanisan minuman (opsional, jika kolom tersedia)
                        if ($row['kategori'] === 'minuman' && isset($row['manis']) && $row['manis'] !== '') {
                            $level_manis = (int)$row['manis'];
                            if ($level_manis < 0) $level_manis = 0;
                            if ($level_manis > 3) $level_manis = 3;
                            $label_manis = 'Manis';
                            if ($level_manis === 0) {
                                $label_manis = 'Tidak Manis';
                            } elseif ($level_manis === 1) {
                                $label_manis = 'Manis Ringan';
                            } elseif ($level_manis === 2) {
                                $label_manis = 'Manis Sedang';
                            } elseif ($level_manis === 3) {
                                $label_manis = 'Manis Ekstra';
                            }
                            $icon_manis = $level_manis > 0 ? str_repeat('🍬', $level_manis) : '⚖️';
                        ?>
                            <div style="margin:4px 0;">
                                <span style="background:#e0f2fe;color:#1d4ed8;padding:4px 8px;border-radius:6px;font-weight:700;font-size:12px;">
                                    <?= $icon_manis ?> <?= $label_manis ?>
                                </span>
                            </div>
                        <?php }
                        ?>

                        <p style="color:#2b6cb0; font-weight:700; font-size:18px;">Rp <?= number_format($row['harga'],0,',','.') ?></p>

                        <!-- pilihan level pedas/manis & input jumlah -->
                        <?php if ($row['kategori'] === 'makanan'): ?>
                            <div style="margin:4px 0 8px 0;">
                                <select name="level_pedas[<?= $row['id'] ?>]" style="width:100%;padding:6px 8px;border-radius:6px;border:1px solid #e5e7eb;font-size:12px;">
                                    <option value="0">Level Pedas: Ikuti Default</option>
                                    <option value="1">Pedas Ringan 🌶️</option>
                                    <option value="2">Pedas Sedang 🌶️🌶️</option>
                                    <option value="3">Pedas Ekstra 🌶️🌶️🌶️</option>
                                </select>
                            </div>
                        <?php elseif ($row['kategori'] === 'minuman'): ?>
                            <div style="margin:4px 0 8px 0;">
                                <select name="level_manis[<?= $row['id'] ?>]" style="width:100%;padding:6px 8px;border-radius:6px;border:1px solid #e5e7eb;font-size:12px;">
                                    <option value="">Level Manis: Ikuti Default</option>
                                    <option value="0">Tidak Manis ⚖️</option>
                                    <option value="1">Manis Ringan 🍬</option>
                                    <option value="2">Manis Sedang 🍬🍬</option>
                                    <option value="3">Manis Ekstra 🍬🍬🍬</option>
                                </select>
                            </div>
                        <?php endif; ?>

                        <div class="qty-control">
                            <button type="button" class="btn-qty minus">-</button>
                            <input type="number" name="jumlah[<?= $row['id'] ?>]" value="0" min="0">
                            <button type="button" class="btn-qty plus">+</button>
                        </div>
                        <a href="detail_menu.php?id=<?= $row['id'] ?>" style="display:block; text-align:center; margin-top:8px; color:#3b82f6; text-decoration:none; font-size:13px; font-weight:600;">👁️ Lihat Detail</a>
                    </div>
                </div>
            <?php endwhile; ?>
            <?php else: ?>
            <p>Belum ada menu tersedia.</p>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn-PESAN">🛒 Pesan Semua</button>
    </form>
</div>

<script>
document.querySelectorAll('.qty-control').forEach(control=>{
    let input = control.querySelector('input');
    control.querySelector('.minus').addEventListener('click',()=>{
        if(parseInt(input.value) > 0) input.value = parseInt(input.value)-1;
    });
    control.querySelector('.plus').addEventListener('click',()=>{
        input.value = parseInt(input.value)+1;
    });
});

// Toast notification auto close
const toast = document.getElementById('toast');
if(toast){
    setTimeout(() => {
        toast.classList.add('hide');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

function closeToast(){
    const toast = document.getElementById('toast');
    if(toast){
        toast.classList.add('hide');
        setTimeout(() => toast.remove(), 300);
    }
}
</script>

</body>
</html>
