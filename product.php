<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produk - KNIGHTSHOP</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/product.css">
    <link rel="stylesheet" href="css/responsive.css">
</head>
<body>
    <header class="header">
        <div class="container header-content">
            <a href="index.php" class="logo">♞ KNIGHTSHOP</a>
            <form class="search-box" action="product.php" method="get">
                <input type="text" id="searchInput" name="search" placeholder="Cari produk...">
                <button type="submit">Cari</button>
            </form>
            <a href="cart.php" class="cart">🛒 Keranjang <span id="cartCount">0</span></a>
            <a href="profile.php" id="accountLink" hidden>Akun Saya</a>
            <a href="login.php" class="login" id="authLink">Masuk</a>
        </div>
        <nav class="navbar">
            <div class="container">
                <a href="index.php">Beranda</a>
                <a href="product.php">Produk</a>
                <a href="add-product.php">Tambah Produk</a>
                <a href="cart.php">Keranjang</a>
                <a href="checkout.php">Pembayaran</a>
            </div>
        </nav>
    </header>
    <main class="container page">
        <div class="page-title">
            <div>
                <span class="label">CATALOG</span>
                <h1>Semua Produk</h1>
                <p>Temukan produk favoritmu.</p>
            </div>
            <select id="sortSelect" onchange="renderProducts()">
                <option value="rating-low" selected>Rating Terendah</option>
                <option value="featured">Produk Unggulan</option>
                <option value="cheap">Harga Terendah</option>
                <option value="expensive">Harga Tertinggi</option>
                <option value="rating">Rating Tertinggi</option>
            </select>
        </div>
        <div class="shop">
            <aside class="filter">
                <h3>Filter</h3>
                <label for="categoryFilter">Kategori</label>
                <select id="categoryFilter" onchange="renderProducts()">
                    <option value="all">Semua</option>
                    <option value="Sneakers">Sneakers</option>
                    <option value="Running">Running</option>
                    <option value="Formal">Formal</option>
                    <option value="Boots">Boots</option>
                </select>
                <button onclick="filterPrice(500000)">Di bawah Rp500.000</button>
                <button onclick="filterPrice(1000000)">Di bawah Rp1.000.000</button>
                <button type="button" onclick="resetFilter()">Reset Filter</button>
            </aside>
            <p id="catalogStatus" class="empty-state" role="status" aria-live="polite" hidden></p>
            <section id="productList" class="product-grid"></section>
        </div>
    </main>
    <script src="js/database.js"></script>
    <script src="js/data.js"></script>
    <script src="js/app.js"></script>
    <script src="js/product.js"></script>
    <script src="js/auth.js"></script>
</body>
</html>
