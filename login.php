<?php
include 'koneksi.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - KNIGHTSHOP</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/responsive.css">
    <link rel="stylesheet" href="css/auth.css?v=password-toggle">
</head>
<body>
    <header class="header">
        <div class="container header-content">
            <a href="index.php" class="logo">♞ KNIGHTSHOP</a>
            <a href="index.php">← Kembali ke Beranda</a>
            <a href="login.php" class="login" id="authLink">Masuk</a>
        </div>
    </header>
    <main class="auth-page container">
        <section class="auth-card" aria-labelledby="authTitle">
            <span class="label">AKUN KNIGHTSHOP</span>
            <h1 id="authTitle">Selamat datang kembali</h1>
            <p id="authDescription" class="auth-description">Masuk untuk melanjutkan belanja.</p>

            <form id="loginForm" class="auth-form">
                <label for="loginEmail">Email</label>
                <input id="loginEmail" name="email" type="email" autocomplete="username" required>
                <label for="loginPassword">Kata sandi</label>
                <div class="password-field">
                    <input id="loginPassword" name="password" type="password" autocomplete="current-password" required>
                    <button
                        class="password-toggle"
                        type="button"
                        aria-label="Tampilkan kata sandi"
                        aria-controls="loginPassword"
                        aria-pressed="false"
                    >
                        <svg class="password-toggle__show" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6S2 12 2 12Z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <svg class="password-toggle__hide" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="m3 3 18 18"></path>
                            <path d="M10.6 6.2A10.7 10.7 0 0 1 12 6c6.4 0 10 6 10 6a13.7 13.7 0 0 1-3.1 3.8"></path>
                            <path d="M6.6 6.6C3.7 8.3 2 12 2 12s3.6 6 10 6a10.5 10.5 0 0 0 4.2-.8"></path>
                            <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"></path>
                        </svg>
                    </button>
                </div>
                <button class="full" type="submit">Masuk</button>
            </form>

            <form id="registerForm" class="auth-form" hidden>
                <label for="registerName">Nama lengkap</label>
                <input id="registerName" name="name" type="text" maxlength="80" required>
                <label for="registerEmail">Email</label>
                <input id="registerEmail" name="email" type="email" autocomplete="username" required>
                <label for="registerPassword">Kata sandi (minimal 8 karakter)</label>
                <div class="password-field">
                    <input id="registerPassword" name="password" type="password" minlength="8" autocomplete="new-password" required>
                    <button
                        class="password-toggle"
                        type="button"
                        aria-label="Tampilkan kata sandi"
                        aria-controls="registerPassword"
                        aria-pressed="false"
                    >
                        <svg class="password-toggle__show" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6S2 12 2 12Z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                        <svg class="password-toggle__hide" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="m3 3 18 18"></path>
                            <path d="M10.6 6.2A10.7 10.7 0 0 1 12 6c6.4 0 10 6 10 6a13.7 13.7 0 0 1-3.1 3.8"></path>
                            <path d="M6.6 6.6C3.7 8.3 2 12 2 12s3.6 6 10 6a10.5 10.5 0 0 0 4.2-.8"></path>
                            <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"></path>
                        </svg>
                    </button>
                </div>
                <button class="full" type="submit">Buat Akun</button>
            </form>

            <p class="auth-switch">
                <span id="switchPrompt">Belum punya akun?</span>
                <button type="button" id="switchAuthMode">Daftar</button>
            </p>
            <p id="authMessage" class="auth-message" role="status" aria-live="polite"></p>
            <aside class="auth-notice">
                <strong>Akun demo</strong><br>
                Admin: admin@tokosepatu.com / password<br>
                Pelanggan: pelanggan@tokosepatu.com / password
            </aside>
            <p class="auth-notice">
                Akun tersimpan di database MySQL. Gunakan email dan kata sandi yang tercantum di atas untuk masuk.
            </p>
        </section>
    </main>
    <script src="js/database.js"></script>
    <script src="js/auth.js?v=password-toggle"></script>
</body>
</html>
