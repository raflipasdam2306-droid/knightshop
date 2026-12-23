<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akun Saya - KNIGHTSHOP</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/responsive.css">
    <link rel="stylesheet" href="css/profile.css">
</head>
<body>
    <header class="header">
        <div class="container header-content">
            <a href="index.php" class="logo">♞ KNIGHTSHOP</a>
            <a href="orders.php">Histori Belanja</a>
            <a href="login.php" class="login" id="authLink">Masuk</a>
        </div>
    </header>
    <main class="container profile-page">
        <div class="page-title">
            <span class="label">AKUN KNIGHTSHOP</span>
            <h1>Profil &amp; alamat</h1>
            <p>Kelola informasi akun dan alamat pengiriman Anda.</p>
        </div>
        <p id="profileStatus" class="profile-status" role="status" aria-live="polite"></p>
        <div class="profile-grid">
            <section class="profile-card" aria-labelledby="profileHeading">
                <h2 id="profileHeading">Informasi profil</h2>
                <form id="profileForm" class="profile-form">
                    <label>Nama lengkap<input name="name" maxlength="100" autocomplete="name" required></label>
                    <label>Email<input name="email" type="email" maxlength="120" autocomplete="email" required></label>
                    <label>Nomor HP<input name="phone" type="tel" maxlength="25" autocomplete="tel"></label>
                    <button type="submit">Simpan Profil</button>
                </form>
            </section>
            <section class="profile-card" aria-labelledby="passwordHeading">
                <h2 id="passwordHeading">Ubah kata sandi</h2>
                <form id="passwordForm" class="profile-form">
                    <label>Kata sandi saat ini<input name="currentPassword" type="password" autocomplete="current-password" required></label>
                    <label>Kata sandi baru<input name="newPassword" type="password" minlength="8" autocomplete="new-password" required></label>
                    <label>Ulangi kata sandi baru<input name="confirmPassword" type="password" minlength="8" autocomplete="new-password" required></label>
                    <button type="submit">Ubah Kata Sandi</button>
                </form>
            </section>
        </div>
        <section class="profile-card profile-addresses" id="addressSection" aria-labelledby="addressHeading">
            <div class="profile-card-heading">
                <div>
                    <h2 id="addressHeading">Alamat pengiriman</h2>
                    <p>Simpan alamat agar checkout berikutnya lebih cepat.</p>
                </div>
            </div>
            <div id="addressList" class="address-list" aria-live="polite"></div>
            <form id="addressForm" class="profile-form address-form">
                <h3 id="addressFormHeading">Tambah alamat</h3>
                <input type="hidden" name="id">
                <div class="address-fields">
                    <label>Label alamat<input name="label" maxlength="50" value="Rumah" required></label>
                    <label>Nama penerima<input name="recipientName" maxlength="100" autocomplete="shipping name" required></label>
                    <label>Nomor HP<input name="phone" type="tel" maxlength="25" autocomplete="shipping tel" required></label>
                    <label>Kota/Kabupaten<input name="city" maxlength="100" autocomplete="shipping address-level2" required></label>
                    <label>Provinsi<input name="province" maxlength="100" autocomplete="shipping address-level1" required></label>
                    <label>Kode pos<input name="postalCode" maxlength="15" autocomplete="shipping postal-code" required></label>
                    <label class="address-field-wide">Alamat lengkap<textarea name="addressLine" rows="3" maxlength="2000" autocomplete="shipping street-address" required></textarea></label>
                </div>
                <label class="address-default"><input name="isDefault" type="checkbox"> Jadikan alamat utama</label>
                <div class="profile-form-actions">
                    <button type="submit">Simpan Alamat</button>
                    <button type="button" class="profile-button-secondary" id="cancelAddressEdit" hidden>Batal</button>
                </div>
            </form>
        </section>
    </main>
    <script src="js/database.js"></script>
    <script src="js/auth.js"></script>
    <script src="js/profile.js"></script>
</body>
</html>
