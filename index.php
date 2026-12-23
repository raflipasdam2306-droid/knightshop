<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KNIGHTSHOP - Marketplace</title>
    <link rel="stylesheet" href="css/style.css?v=website-loader">
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/product.css">
    <link rel="stylesheet" href="css/responsive.css">
</head>
<body class="page-loading">
    <div class="page-loader" id="pageLoader" role="status" aria-live="polite">
        <div class="page-loader__panel">
            <div class="page-loader__topline">
                <span class="page-loader__brand">
                    <span class="page-loader__brand-mark" aria-hidden="true">♞</span>
                    KNIGHTSHOP
                </span>
                <span class="page-loader__badge">TOKO ONLINE</span>
            </div>
            <div class="page-loader__spinner" aria-hidden="true"></div>
            <p class="page-loader__eyebrow">SEDANG MENYIAPKAN TOKO</p>
            <p class="page-loader__title">Memuat <strong>KNIGHTSHOP</strong></p>
            <p class="page-loader__message">Mohon tunggu, halaman dan katalog produk sedang disiapkan.</p>
            <div class="page-loader__progress">
                <span>PROGRES WEBSITE</span>
                <strong id="loaderProgressValue">0%</strong>
            </div>
            <div
                class="page-loader__track"
                id="loaderProgressTrack"
                role="progressbar"
                aria-label="Progres pemuatan"
                aria-valuemin="0"
                aria-valuemax="100"
                aria-valuenow="0"
            ><span id="loaderProgressBar"></span></div>
            <div class="page-loader__footer">
                <span>Memuat halaman &amp; katalog produk</span>
                <span class="page-loader__dots" aria-hidden="true"><i></i><i></i><i></i></span>
            </div>
        </div>
    </div>
    <noscript><style>#pageLoader { display: none; } body.page-loading { overflow: auto; }</style></noscript>
    <header class="header">
        <div class="container header-content">
            <a href="index.php" class="logo">♞ KNIGHTSHOP</a>
            <form class="search-box" action="product.php" method="get">
                <img src="assets/icons/search.svg" alt="">
                <input type="text" id="searchInput" name="search" placeholder="Cari produk di KNIGHTSHOP...">
                <button type="submit">Cari</button>
            </form>
            <a href="cart.php" class="cart">
                <img src="assets/icons/cart.svg" alt="">
                Keranjang <span id="cartCount">0</span>
            </a>
            <a href="login.php" class="login" id="authLink">Masuk</a>
        </div>
        <nav class="navbar">
            <div class="container">
                <a href="index.php">Beranda</a>
                <a href="product.php">Produk</a>
                <a href="admin.php" id="adminDashboardLink" hidden>Admin</a>
                <a href="add-product.php">Tambah Produk</a>
                <a href="#kategori">Kategori</a>
                <a href="#promo">Promo</a>
                <a href="cart.php">Keranjang</a>
                <a href="checkout.php">Pembayaran</a>
                <a href="orders.php">Histori Belanja</a>
                <a href="profile.php" id="accountLink" hidden>Akun Saya</a>
            </div>
        </nav>
    </header>
    <main>
        <section class="container flash-voucher-top" aria-label="Voucher promo 11.11">
            <div class="flash-voucher-date" aria-hidden="true">
                <span>SALE</span>
                <strong>11.11</strong>
            </div>
            <div class="flash-voucher-info">
                <span class="flash-voucher-label">PROMO KHUSUS 11 NOVEMBER</span>
                <h2>Diskon 25% untuk belanja pilihanmu!</h2>
                <p>
                    Potongan hingga Rp150.000, minimal belanja Rp250.000.
                    Kode: <strong>FLASH1111</strong>
                </p>
            </div>
            <div class="flash-voucher-action">
                <div class="flash-voucher-countdown">
                    <span id="promoCountdownLabel">Memuat waktu promo...</span>
                    <strong id="promoCountdown">00 hari 00:00:00</strong>
                </div>
                <button
                    type="button"
                    class="flash-voucher-button"
                    id="claim1111Button"
                    onclick="claimVoucher('FLASH1111')"
                    disabled
                >
                    Segera Hadir
                </button>
            </div>
        </section>
        <section class="hero container">
            <div class="hero-text">
                <span class="label">SELAMAT DATANG DI KNIGHTSHOP</span>
                <h1>Belanja pintar, <span>pilihan tanpa batas.</span></h1>
                <p>Temukan berbagai produk berkualitas dengan harga terbaik hanya di KNIGHTSHOP.</p>
                <a href="product.php" class="btn">Belanja Sekarang</a>
            </div>
            <div class="hero-logo">
                <div class="knight">♞</div>
                <p>KNIGHTSHOP</p>
            </div>
        </section>
        <section id="kategori" class="container section">
            <div class="section-title">
                <h2>Kategori Pilihan</h2>
                <p>Pilih kategori produk yang kamu inginkan.</p>
            </div>
            <div class="category-grid">
                <a href="product.php?category=Sneakers" class="category">
                <span>👟</span>
                <h3>Sneakers</h3>
                </a>
                <a href="product.php?category=Running" class="category">
                <span>🏃</span>
                <h3>Running</h3>
                </a>
                <a href="product.php?category=Formal" class="category">
                <span>👞</span>
                <h3>Formal</h3>
                </a>
                <a href="product.php?category=Boots" class="category">
                <span>🥾</span>
                <h3>Boots</h3>
                </a>
            </div>
        </section>
        <section id="promo" class="container section promo-section">
            <div class="section-title">
                <h2>Promo Spesial KNIGHTSHOP</h2>
                <p>Pilih satu kode promo untuk digunakan saat pembayaran.</p>
            </div>
            <div class="promo-grid">
                <article class="promo-card">
                    <span class="promo-tag">HEMAT 10%</span>
                    <h3>KNIGHT100</h3>
                    <p>Diskon 10% hingga Rp100.000 untuk belanja minimal Rp300.000.</p>
                    <button type="button" class="btn-white" onclick="claimVoucher('KNIGHT100')">Klaim promo</button>
                </article>
                <article class="promo-card">
                    <span class="promo-tag">POTONGAN LANGSUNG</span>
                    <h3>HEMAT50</h3>
                    <p>Potongan Rp50.000 untuk belanja minimal Rp500.000.</p>
                    <button type="button" class="btn-white" onclick="claimVoucher('HEMAT50')">Klaim promo</button>
                </article>
                <article class="promo-card">
                    <span class="promo-tag">HEMAT 15%</span>
                    <h3>NEWUSER15</h3>
                    <p>Diskon 15% hingga Rp75.000 untuk belanja minimal Rp250.000.</p>
                    <button type="button" class="btn-white" onclick="claimVoucher('NEWUSER15')">Klaim promo</button>
                </article>
                <article class="promo-card">
                    <span class="promo-tag">BELANJA BESAR</span>
                    <h3>BELANJA20</h3>
                    <p>Diskon 20% hingga Rp150.000 untuk belanja minimal Rp1.000.000.</p>
                    <button type="button" class="btn-white" onclick="claimVoucher('BELANJA20')">Klaim promo</button>
                </article>
                <article class="promo-card">
                    <span class="promo-tag">HEMAT 10%</span>
                    <h3>WEEKEND10</h3>
                    <p>Diskon 10% hingga Rp50.000 untuk belanja minimal Rp200.000.</p>
                    <button type="button" class="btn-white" onclick="claimVoucher('WEEKEND10')">Klaim promo</button>
                </article>
                <article class="promo-card">
                    <span class="promo-tag">FLASH DEAL</span>
                    <h3>FLASH25</h3>
                    <p>Potongan Rp25.000 untuk belanja minimal Rp150.000.</p>
                    <button type="button" class="btn-white" onclick="claimVoucher('FLASH25')">Klaim promo</button>
                </article>
            </div>
        </section>
        <section class="container section">
            <div class="section-title product-heading">
                <div>
                    <h2>Semua Produk</h2>
                    <p>Jelajahi seluruh produk aktif dari berbagai kategori KNIGHTSHOP.</p>
                </div>
                <a href="product.php">Cari &amp; Filter Produk →</a>
            </div>
            <p id="catalogStatus" class="empty-state" role="status" aria-live="polite" hidden></p>
            <div id="homeProducts" class="product-grid"></div>
        </section>
    </main>
    <footer class="footer">
        <div class="container">
            <h2>♞ KNIGHTSHOP</h2>
            <p>Marketplace sederhana dengan tampilan modern.</p>
            <p>© 2026 KNIGHTSHOP</p>
        </div>
    </footer>
    <script src="js/database.js"></script>
    <script src="js/data.js"></script>
    <script src="js/app.js"></script>
    <script src="js/auth.js"></script>
    <script src="js/page-loader.js"></script>
</body>
</html>
