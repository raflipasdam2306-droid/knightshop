<?php
include 'koneksi.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Histori Belanja - KNIGHTSHOP</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/product.css">
    <link rel="stylesheet" href="css/responsive.css">
</head>
<body>
    <header class="header">
        <div class="container header-content">
            <a href="index.php" class="logo">♞ KNIGHTSHOP</a>
            <a href="product.php">← Belanja Lagi</a>
            <a href="profile.php" id="accountLink" hidden>Akun Saya</a>
            <a href="login.php" class="login" id="authLink">Masuk</a>
        </div>
    </header>
    <main class="container page">
        <div class="page-title">
            <h1>Histori Belanja</h1>
        </div>
        <div id="orderHistory"></div>
    </main>
    <script src="js/database.js"></script>
    <script src="js/data.js"></script>
    <script src="js/app.js"></script>
    <script src="js/auth.js"></script>
    <script src="js/orders.js"></script>
</body>
</html>
