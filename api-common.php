<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/koneksi.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function api_reply(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function api_csrf_token(): string
{
    return (string) $_SESSION['csrf_token'];
}

function api_require_csrf(): void
{
    $providedToken = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if ($providedToken === '' || !hash_equals((string) $_SESSION['csrf_token'], $providedToken)) {
        api_reply(['error' => 'Sesi keamanan tidak valid. Muat ulang halaman lalu coba kembali.'], 419);
    }
}

function api_body(): array
{
    api_require_csrf();
    $raw = file_get_contents('php://input');
    $body = json_decode($raw === false ? '' : $raw, true);
    if (!is_array($body)) {
        api_reply(['error' => 'Format permintaan tidak valid.'], 400);
    }
    return $body;
}

function api_require_method(string $method): void
{
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== $method) {
        header('Allow: ' . $method);
        api_reply(['error' => 'Metode permintaan tidak didukung.'], 405);
    }
}

function api_require_user(?string $role = null): array
{
    global $koneksi;
    $user = $_SESSION['knightshop_user'] ?? null;
    if (!is_array($user) || empty($user['id']) || empty($user['role'])) {
        api_reply(['error' => 'Silakan masuk terlebih dahulu.'], 401);
    }
    $userId = (int) $user['id'];
    $statement = $koneksi->prepare(
        'SELECT role, is_active FROM users WHERE id = ? LIMIT 1'
    );
    $statement->bind_param('i', $userId);
    $statement->execute();
    $account = $statement->get_result()->fetch_assoc();
    $statement->close();
    if (!$account || (int) $account['is_active'] !== 1) {
        unset($_SESSION['knightshop_user']);
        api_reply(['error' => 'Akun tidak aktif atau sesi telah berakhir. Silakan masuk kembali.'], 401);
    }
    if (!in_array($account['role'], ['admin', 'customer'], true)) {
        unset($_SESSION['knightshop_user']);
        api_reply(['error' => 'Peran akun tidak valid. Silakan hubungi admin.'], 403);
    }
    $_SESSION['knightshop_user']['role'] = $account['role'];
    if ($role !== null && $account['role'] !== $role) {
        api_reply(['error' => 'Akses tidak diizinkan.'], 403);
    }
    return $_SESSION['knightshop_user'];
}

