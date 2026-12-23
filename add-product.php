<?php
require_once __DIR__ . '/koneksi.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Produk - KNIGHTSHOP</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/product.css">
    <link rel="stylesheet" href="css/responsive.css">
    <link rel="stylesheet" href="css/add-product.css">
</head>
<body>
    <header class="header">
        <div class="container header-content">
            <a href="index.php" class="logo">♞ KNIGHTSHOP</a>
            <a href="product.php">← Kembali ke Produk</a>
            <a href="login.php" class="login" id="authLink">Masuk</a>
        </div>
        <nav class="navbar">
            <div class="container">
                <a href="index.php">Beranda</a>
                <a href="product.php">Produk</a>
                <a href="add-product.php" aria-current="page">Tambah Produk</a>
                <a href="cart.php">Keranjang</a>
            </div>
        </nav>
    </header>
    <main class="container page">
        <div class="page-title">
            <div>
                <span class="label">KELOLA KATALOG</span>
                <h1>Tambah Produk Baru</h1>
                <p>Isi informasi barang dan pilih kategori yang sesuai.</p>
            </div>
        </div>
        <form id="addProductForm" class="add-product-form">
            <label for="productName">Nama produk</label>
            <input id="productName" name="name" type="text" maxlength="100" required>

            <label for="productCategory">Kategori</label>
            <select id="productCategory" name="category" required></select>

            <div class="add-product-grid">
                <div>
                    <label for="productPrice">Harga (Rupiah)</label>
                    <input id="productPrice" name="price" type="number" min="1" step="1" required>
                </div>
                <div>
                    <label for="productStock">Jumlah stok</label>
                    <input id="productStock" name="stock" type="number" min="1" max="9999" step="1" required>
                </div>
                <div>
                    <label for="productSize">Ukuran</label>
                    <input id="productSize" name="size" maxlength="20" placeholder="Contoh: 40" required>
                </div>
                <div>
                    <label for="productColor">Warna</label>
                    <input id="productColor" name="color" maxlength="50" placeholder="Contoh: Hitam" required>
                </div>
            </div>

            <label for="productImage">URL gambar (opsional)</label>
            <input id="productImage" name="image" type="url" placeholder="https://contoh.com/foto-produk.jpg">
            <small>Kosongkan jika ingin memakai gambar placeholder.</small>

            <label for="productDescription">Deskripsi produk</label>
            <textarea id="productDescription" name="description" rows="4" maxlength="500" required></textarea>
            <button type="submit">Simpan Produk</button>
            <p id="addProductMessage" class="add-product-message" role="status" aria-live="polite"></p>
        </form>
    </main>
    <script src="js/database.js"></script>
    <script src="js/data.js"></script>
    <script src="js/add-product.js"></script>
    <script src="js/auth.js"></script>
</body>
</html>
