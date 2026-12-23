<?php
include 'koneksi.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Produk - KNIGHTSHOP</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/product.css?v=editable-review-name">
    <link rel="stylesheet" href="css/responsive.css">
</head>
<body>
    <header class="header">
        <div class="container header-content">
            <a href="index.php" class="logo">♞ KNIGHTSHOP</a>
            <a href="product.php">← Kembali ke Produk</a>
            <a href="cart.php" class="cart">🛒 Keranjang <span id="cartCount">0</span></a>
            <a href="login.php" class="login" id="authLink">Masuk</a>
        </div>
    </header>
    <main class="container page">
        <div id="detailProduct"></div>
        <section id="productFeedback" class="feedback-section" aria-labelledby="feedbackTitle">
            <div class="feedback-section-heading">
                <span class="label">SUARA PELANGGAN</span>
                <h2 id="feedbackTitle">Ulasan, Kritik &amp; Saran</h2>
                <p>Bagikan penilaian dan saran agar produk serta layanan toko menjadi lebih baik.</p>
            </div>
            <div class="feedback-layout">
                <section class="feedback-panel" aria-labelledby="feedbackListTitle">
                    <h3 id="feedbackListTitle">Masukan pelanggan</h3>
                    <div id="feedbackList" aria-live="polite">
                        <p class="feedback-empty">Memuat masukan...</p>
                    </div>
                </section>
                <section class="feedback-panel feedback-form-panel" aria-labelledby="feedbackFormTitle">
                    <h3 id="feedbackFormTitle">Kirim kritik dan saran</h3>
                    <div id="feedbackFormContainer"></div>
                </section>
            </div>
        </section>
    </main>
    <script src="js/database.js"></script>
    <script src="js/data.js"></script>
    <script src="js/app.js"></script>
    <script src="js/auth.js"></script>
    <script src="js/reviews.js?v=editable-review-name"></script>
</body>
</html>
