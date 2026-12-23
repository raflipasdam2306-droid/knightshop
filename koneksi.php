<?php
$host = getenv('KNIGHTSHOP_DB_HOST') ?: '127.0.0.1';
$user = getenv('KNIGHTSHOP_DB_USER') ?: 'root';
$pass = getenv('KNIGHTSHOP_DB_PASSWORD');
$pass = $pass === false ? '' : $pass;
$db = getenv('KNIGHTSHOP_DB_NAME') ?: 'knightshop';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = mysqli_connect($host, $user, $pass, $db);
    mysqli_set_charset($koneksi, "utf8mb4");
} catch (mysqli_sql_exception $e) {
    error_log("KnightShop MySQL connection failed: " . $e->getMessage());
    http_response_code(500);
    $message = "Koneksi MySQL gagal. Periksa konfigurasi database di hosting.";
    if (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
        exit;
    }
    die($message);
}
?>