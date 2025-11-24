<?php
// navbar.php - Navbar konsisten untuk user
if (!isset($_SESSION['user'])) {
    // Jika belum login, redirect ke login
    header("Location: login.php");
    exit;
}

// Hitung total item di keranjang (mendukung struktur baru)
$total_items_keranjang = 0;
if (isset($_SESSION['keranjang']) && !empty($_SESSION['keranjang'])) {
    foreach ($_SESSION['keranjang'] as $item) {
        if (is_array($item)) {
            $total_items_keranjang += isset($item['jumlah']) ? (int)$item['jumlah'] : 0;
        } else {
            $total_items_keranjang += (int)$item;
        }
    }
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<style>
    .navbar {
        background: linear-gradient(135deg, #064e3b 0%, #047857 100%);
        padding: 0;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        position: sticky;
        top: 0;
        z-index: 1000;
    }
    .navbar-container {
        max-width: 1200px;
        margin: 0 auto;
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 8px 20px;
    }
    .navbar-menu {
        display: flex;
        list-style: none;
        margin: 0;
        padding: 0;
        gap: 5px;
    }
    .navbar-menu li {
        margin: 0;
    }
    .navbar-menu a {
        color: white;
        text-decoration: none;
        padding: 10px 20px;
        display: block;
        transition: background 0.3s;
        border-radius: 4px;
        font-weight: 500;
    }
    .navbar-menu a:hover,
    .navbar-menu a.active {
        background: rgba(255,255,255,0.2);
    }
    .navbar-menu .cart-badge {
        position: relative;
    }
    .navbar-menu .cart-badge a {
        position: relative;
        padding-right: 28px; /* ruang untuk badge di kanan */
    }
    .navbar-menu .cart-badge .badge {
        position: absolute;
        top: 6px;
        right: 10px;
        background: #ef4444;
        color: white;
        border-radius: 999px;
        padding: 1px 6px;
        font-size: 11px;
        font-weight: bold;
        min-width: 16px;
        text-align: center;
        line-height: 1.4;
    }
    .user-menu {
        position: relative;
    }
    .user-menu-toggle {
        background: rgba(255,255,255,0.15);
        border: 1px solid rgba(255,255,255,0.3);
        padding: 8px 16px;
        border-radius: 20px;
        cursor: pointer;
        color: white;
        font-weight: 600;
    }
    .user-menu-toggle:hover {
        background: rgba(255,255,255,0.25);
    }
    .user-dropdown {
        display: none;
        position: absolute;
        right: 0;
        top: 100%;
        background: white;
        min-width: 200px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        border-radius: 8px;
        margin-top: 10px;
        overflow: hidden;
    }
    .user-dropdown.show {
        display: block;
    }
    .user-dropdown a {
        display: block;
        padding: 12px 20px;
        color: #374151;
        text-decoration: none;
        transition: background 0.2s;
    }
    .user-dropdown a:hover {
        background: #f3f4f6;
    }
    .user-dropdown .divider {
        height: 1px;
        background: #e5e7eb;
        margin: 4px 0;
    }
</style>

<nav class="navbar">
    <div class="navbar-container">
        <ul class="navbar-menu">
            <li><a href="index.php" class="<?= $current_page == 'index.php' ? 'active' : '' ?>">🏠 Menu</a></li>
            <li class="cart-badge">
                <a href="keranjang.php" class="<?= $current_page == 'keranjang.php' ? 'active' : '' ?>">
                    🛒 Keranjang
                    <?php if ($total_items_keranjang > 0): ?>
                        <span class="badge"><?= $total_items_keranjang ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li><a href="riwayat.php" class="<?= $current_page == 'riwayat.php' ? 'active' : '' ?>">📜 Riwayat</a></li>
        </ul>

        <div class="user-menu">
            <div class="user-menu-toggle" onclick="toggleUserMenu()">
                👤 <?= htmlspecialchars($_SESSION['user']['nama']) ?> ▼
            </div>
            <div class="user-dropdown" id="userDropdown">
                <a href="profile.php">👤 Profil Saya</a>
                <div class="divider"></div>
                <a href="logout.php" style="color: #ef4444;">🚪 Logout</a>
            </div>
        </div>
    </div>
</nav>

<script>
function toggleUserMenu() {
    const dropdown = document.getElementById('userDropdown');
    dropdown.classList.toggle('show');
}

// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
    const userMenu = document.querySelector('.user-menu');
    if (!userMenu.contains(event.target)) {
        document.getElementById('userDropdown').classList.remove('show');
    }
});
</script>
