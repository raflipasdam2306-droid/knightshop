<?php
require_once __DIR__ . '/api-common.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    if (($_GET['action'] ?? '') !== 'session') {
        api_reply(['error' => 'Aksi tidak dikenal.'], 404);
    }
    $sessionUser = $_SESSION['knightshop_user'] ?? null;
    if (is_array($sessionUser) && !empty($sessionUser['id'])) {
        $sessionUserId = (int) $sessionUser['id'];
        $sessionCheck = $koneksi->prepare(
            'SELECT name, email, role, is_active FROM users WHERE id = ? LIMIT 1'
        );
        $sessionCheck->bind_param('i', $sessionUserId);
        $sessionCheck->execute();
        $account = $sessionCheck->get_result()->fetch_assoc();
        $sessionCheck->close();
        if (!$account || (int) $account['is_active'] !== 1 ||
            !in_array($account['role'], ['admin', 'customer'], true)) {
            unset($_SESSION['knightshop_user']);
            $sessionUser = null;
        } else {
            $sessionUser = [
                'id' => $sessionUserId,
                'name' => $account['name'],
                'email' => $account['email'],
                'role' => $account['role'],
            ];
            $_SESSION['knightshop_user'] = $sessionUser;
        }
    } else {
        $sessionUser = null;
    }
    api_reply(['user' => $sessionUser, 'csrfToken' => api_csrf_token()]);
}

api_require_method('POST');
$body = api_body();
$action = $body['action'] ?? '';

try {
    if ($action === 'logout') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => 'Lax',
            ]);
        }
        session_destroy();
        api_reply(['ok' => true]);
    }

    if ($action === 'login') {
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        $password = (string) ($body['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            api_reply(['error' => 'Masukkan email dan kata sandi yang valid.'], 422);
        }

        $attemptKey = hash(
            'sha256',
            $email . "\0" . (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown')
        );
        $koneksi->query(
            'DELETE FROM login_attempts
             WHERE updated_at < DATE_SUB(NOW(), INTERVAL 1 DAY) LIMIT 1000'
        );
        $koneksi->begin_transaction();
        $attemptInsert = $koneksi->prepare(
            'INSERT IGNORE INTO login_attempts (attempt_key) VALUES (?)'
        );
        $attemptInsert->bind_param('s', $attemptKey);
        $attemptInsert->execute();
        $attemptInsert->close();

        $attemptStatement = $koneksi->prepare(
            'SELECT failed_attempts, locked_until,
                    updated_at < DATE_SUB(NOW(), INTERVAL 15 MINUTE) AS window_expired
             FROM login_attempts WHERE attempt_key = ? FOR UPDATE'
        );
        $attemptStatement->bind_param('s', $attemptKey);
        $attemptStatement->execute();
        $attempt = $attemptStatement->get_result()->fetch_assoc();
        $attemptStatement->close();
        if ($attempt && !empty($attempt['locked_until']) &&
            strtotime($attempt['locked_until']) > time()) {
            $koneksi->rollback();
            api_reply(['error' => 'Terlalu banyak percobaan masuk. Coba lagi dalam 15 menit.'], 429);
        }
        $failedAttempts = $attempt && (int) $attempt['window_expired'] === 0
            ? (int) $attempt['failed_attempts']
            : 0;

        $statement = $koneksi->prepare(
            'SELECT id, name, email, password, role, is_active FROM users WHERE email = ? LIMIT 1'
        );
        $statement->bind_param('s', $email);
        $statement->execute();
        $user = $statement->get_result()->fetch_assoc();
        $statement->close();

        if (!$user || (int) $user['is_active'] !== 1 || !password_verify($password, $user['password'])) {
            $failedAttempts++;
            $lockedUntil = $failedAttempts >= 5 ? date('Y-m-d H:i:s', time() + 900) : null;
            $updateAttempts = $koneksi->prepare(
                'UPDATE login_attempts
                 SET failed_attempts = ?, locked_until = ?, updated_at = NOW()
                 WHERE attempt_key = ?'
            );
            $updateAttempts->bind_param('iss', $failedAttempts, $lockedUntil, $attemptKey);
            $updateAttempts->execute();
            $updateAttempts->close();
            $koneksi->commit();
            api_reply(
                ['error' => $failedAttempts >= 5
                    ? 'Terlalu banyak percobaan masuk. Coba lagi dalam 15 menit.'
                    : 'Email atau kata sandi tidak sesuai.'],
                $failedAttempts >= 5 ? 429 : 401
            );
        }

        $clearAttempts = $koneksi->prepare('DELETE FROM login_attempts WHERE attempt_key = ?');
        $clearAttempts->bind_param('s', $attemptKey);
        $clearAttempts->execute();
        $clearAttempts->close();
        $koneksi->commit();

        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $sessionUser = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        $_SESSION['knightshop_user'] = $sessionUser;
        api_reply(['user' => $sessionUser, 'csrfToken' => api_csrf_token()]);
    }

    if ($action === 'register') {
        $name = trim((string) ($body['name'] ?? ''));
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        $password = (string) ($body['password'] ?? '');
        if ($name === '' || mb_strlen($name) > 100) {
            api_reply(['error' => 'Nama wajib diisi dan maksimal 100 karakter.'], 422);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
            api_reply(['error' => 'Masukkan alamat email yang valid.'], 422);
        }
        if (strlen($password) < 8) {
            api_reply(['error' => 'Kata sandi harus memiliki minimal 8 karakter.'], 422);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $statement = $koneksi->prepare(
            "INSERT INTO users (name, email, password, role, is_active) VALUES (?, ?, ?, 'customer', 1)"
        );
        $statement->bind_param('sss', $name, $email, $hash);
        try {
            $statement->execute();
        } catch (mysqli_sql_exception $error) {
            if ((int) $error->getCode() === 1062) {
                api_reply(['error' => 'Email tersebut sudah terdaftar. Silakan masuk.'], 409);
            }
            throw $error;
        }
        $userId = (int) $koneksi->insert_id;
        $statement->close();

        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $sessionUser = [
            'id' => $userId,
            'name' => $name,
            'email' => $email,
            'role' => 'customer',
        ];
        $_SESSION['knightshop_user'] = $sessionUser;
        api_reply(['user' => $sessionUser, 'csrfToken' => api_csrf_token()], 201);
    }
} catch (mysqli_sql_exception $error) {
    error_log('KnightShop auth API: ' . $error->getMessage());
    api_reply(['error' => 'Autentikasi gagal karena database bermasalah.'], 500);
}

api_reply(['error' => 'Aksi tidak dikenal.'], 404);
