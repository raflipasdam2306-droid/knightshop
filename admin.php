<?php
include 'koneksi.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin KNIGHTSHOP</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/admin.css?v=inventory-v2">
</head>
<body class="admin-body">
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <a class="admin-brand" href="admin.php"><span>♞</span> KNIGHTSHOP</a>
            <p class="admin-caption">MENU UTAMA</p>
            <nav class="admin-nav" aria-label="Navigasi admin">
                <button type="button" class="is-active" data-section="dashboard">
                    ▦ <span>Dashboard</span>
                </button>
                <button type="button" data-section="products">▣ <span>Produk</span></button>
                <button type="button" data-section="categories">▤ <span>Kategori</span></button>
                <button type="button" data-section="brands">◇ <span>Merek</span></button>
                <button type="button" data-section="inventory">▥ <span>Inventori</span></button>
                <button type="button" data-section="orders">▧ <span>Pesanan</span></button>
                <button type="button" data-section="customers">♙ <span>Pelanggan</span></button>
                <button type="button" data-section="reviews">✎ <span>Kritik &amp; Saran</span></button>
                <button type="button" data-section="promotions">✦ <span>Promo &amp; Banner</span></button>
                <button type="button" data-section="reports">▨ <span>Laporan</span></button>
                <button type="button" data-section="settings">⚙ <span>Pengaturan</span></button>
                <button type="button" data-section="activity">≡ <span>Log Aktivitas</span></button>
            </nav>
        </aside>
        <main class="admin-main">
            <header class="admin-topbar">
                <div>
                    <span class="admin-top-label">PANEL ADMIN</span>
                    <h1 id="adminPageTitle">Dashboard</h1>
                </div>
                <div class="admin-top-actions">
                    <a class="admin-store-link" href="index.php">← Kembali ke Web</a>
                    <a class="admin-store-link" href="profile.php" id="accountLink" hidden>Profil</a>
                    <button class="admin-logout" type="button" id="adminLogout">Keluar</button>
                    <div class="admin-profile">
                        <span class="admin-avatar">A</span>
                        <span id="adminName">Admin</span>
                    </div>
                </div>
            </header>
            <div class="admin-content" id="adminContent" aria-live="polite"></div>
        </main>
    </div>
    <script src="js/database.js"></script>
    <script src="js/data.js"></script>
    <script src="js/auth.js"></script>
    <script src="js/admin.js?v=inventory-layout"></script>
</body>
</html>
