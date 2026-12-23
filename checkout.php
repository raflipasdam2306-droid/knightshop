<?php
include 'koneksi.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - KNIGHTSHOP</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/product.css">
    <link rel="stylesheet" href="css/responsive.css">
    <link rel="stylesheet" href="css/checkout.css">
</head>
<body>
    <header class="header">
        <div class="container header-content">
            <a href="index.php" class="logo">♞ KNIGHTSHOP</a>
            <a href="cart.php">← Kembali ke Keranjang</a>
            <a href="profile.php" id="accountLink" hidden>Akun Saya</a>
            <a href="login.php" class="login" id="authLink">Masuk</a>
        </div>
    </header>
    <main class="container page checkout-page">
        <div class="checkout-heading">
            <span class="checkout-eyebrow">CHECKOUT AMAN</span>
            <h1>Selesaikan pesananmu</h1>
            <p>Lengkapi detail pengiriman dan pilih cara pembayaran yang paling nyaman.</p>
        </div>
        <div class="checkout-grid">
            <form class="checkout-form" onsubmit="event.preventDefault(); placeOrder(); return false;">
                <section class="checkout-section" aria-labelledby="deliveryHeading">
                    <div class="checkout-section-heading">
                        <span class="checkout-step">1</span>
                        <div>
                            <h2 id="deliveryHeading">Informasi pengiriman</h2>
                            <p>Pastikan detail penerima dan alamat sudah benar.</p>
                        </div>
                    </div>
                    <label for="savedAddressSelect">Gunakan alamat tersimpan (opsional)</label>
                    <select id="savedAddressSelect">
                        <option value="">Isi alamat baru</option>
                    </select>
                    <p id="savedAddressStatus" class="payment-instructions" role="status" aria-live="polite"></p>
                    <div class="checkout-fields">
                        <div>
                            <label for="name">Nama penerima</label>
                            <input id="name" name="name" autocomplete="name" required>
                        </div>
                        <div>
                            <label for="phone">Nomor HP</label>
                            <input id="phone" name="phone" type="tel" autocomplete="tel" inputmode="tel" placeholder="08xxxxxxxxxx" required>
                        </div>
                        <div class="checkout-field-full">
                            <label for="address">Alamat lengkap</label>
                            <textarea id="address" name="address" rows="4" autocomplete="street-address" placeholder="Nama jalan, nomor rumah, kecamatan, kota, dan kode pos" required></textarea>
                        </div>
                    </div>
                </section>

                <section class="checkout-section" aria-labelledby="paymentHeading">
                    <div class="checkout-section-heading">
                        <span class="checkout-step">2</span>
                        <div>
                            <h2 id="paymentHeading">Pilih pembayaran</h2>
                            <p>Pilih pembayaran tunai atau metode nontunai.</p>
                        </div>
                    </div>
                    <fieldset class="payment-type-options">
                        <legend class="visually-hidden">Jenis pembayaran</legend>
                        <label class="payment-type-card">
                            <input type="radio" name="paymentType" value="cash" checked>
                            <span class="payment-type-icon" aria-hidden="true">💵</span>
                            <span class="payment-type-copy">
                                <strong>Tunai saat diterima</strong>
                                <small>Bayar langsung kepada kurir (COD)</small>
                            </span>
                        </label>
                        <label class="payment-type-card">
                            <input type="radio" name="paymentType" value="noncash">
                            <span class="payment-type-icon" aria-hidden="true">📱</span>
                            <span class="payment-type-copy">
                                <strong>Transfer / e-wallet</strong>
                                <small>Bank, QRIS, atau dompet digital</small>
                            </span>
                        </label>
                    </fieldset>

                    <div id="nonCashMethods" class="noncash-methods" hidden>
                        <label for="paymentMethod">Pilih bank asal atau dompet digital</label>
                        <select id="paymentMethod">
                            <optgroup label="Transfer bank">
                                <option value="Transfer Bank BCA">BCA</option>
                                <option value="Transfer Bank Mandiri">Mandiri</option>
                                <option value="Transfer Bank BNI">BNI</option>
                                <option value="Transfer Bank BRI">BRI</option>
                            </optgroup>
                            <optgroup label="E-wallet & pembayaran digital">
                                <option value="GoPay">GoPay</option>
                                <option value="ShopeePay">ShopeePay</option>
                                <option value="DANA">DANA</option>
                                <option value="OVO">OVO</option>
                                <option value="QRIS">QRIS</option>
                            </optgroup>
                        </select>
                    </div>
                    <p id="paymentInstructions" class="payment-instructions" role="status" aria-live="polite"></p>
                </section>

                <section class="checkout-section checkout-promo" aria-labelledby="promoHeading">
                    <div class="checkout-section-heading">
                        <span class="checkout-step">3</span>
                        <div>
                            <h2 id="promoHeading">Kode promo</h2>
                            <p>Punya kode promo? Masukkan di sini.</p>
                        </div>
                    </div>
                    <label for="voucherCode" class="visually-hidden">Kode promo</label>
                    <input id="voucherCode" name="voucherCode" placeholder="Contoh: KNIGHT100" autocomplete="off">
                    <p id="voucherMessage" class="voucher-message" role="status"></p>
                </section>

                <button type="button" id="checkoutOrderButton" onclick="placeOrder()">
                    Buat Pesanan
                </button>
                <p id="orderMessage" class="order-message" role="status" aria-live="polite"></p>
                <a id="orderHistoryLink" class="order-history-link" href="orders.php" hidden>Lihat histori belanja</a>
            </form>
            <aside id="checkoutSummary" class="checkout-summary" aria-label="Ringkasan pesanan"></aside>
        </div>
    </main>
    <script src="js/database.js"></script>
    <script src="js/data.js"></script>
    <script src="js/app.js"></script>
    <script src="js/auth.js"></script>
    <script src="js/checkout.js"></script>
</body>
</html>
