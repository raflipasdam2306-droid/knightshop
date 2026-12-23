<?php
require_once __DIR__ . '/api-common.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
        if (($_GET['action'] ?? '') === 'admin') {
            api_require_user('admin');
            $result = $koneksi->query(
                "SELECT r.id, p.name AS product_name, r.reviewer_name AS customer_name,
                        r.rating, r.comment, r.is_approved, r.created_at
                 FROM reviews AS r
                 INNER JOIN products AS p ON p.id = r.product_id
                 INNER JOIN users AS u ON u.id = r.user_id
                 ORDER BY r.created_at DESC, r.id DESC"
            );
            $reviews = [];
            while ($row = $result->fetch_assoc()) {
                $reviews[] = [
                    'id' => (int) $row['id'],
                    'productName' => $row['product_name'],
                    'customerName' => $row['customer_name'],
                    'rating' => (int) $row['rating'],
                    'comment' => (string) ($row['comment'] ?? ''),
                    'isApproved' => (bool) $row['is_approved'],
                    'createdAt' => $row['created_at'],
                ];
            }
            api_reply(['reviews' => $reviews]);
        }

        $productId = filter_var($_GET['product_id'] ?? null, FILTER_VALIDATE_INT);
        if ($productId === false || $productId < 1) {
            api_reply(['error' => 'Produk yang diminta tidak valid.'], 422);
        }
        $productStatement = $koneksi->prepare(
            'SELECT p.id
             FROM products AS p
             INNER JOIN categories AS c ON c.id = p.category_id
             WHERE p.id = ? AND p.is_active = 1 AND c.is_active = 1
             LIMIT 1'
        );
        $productStatement->bind_param('i', $productId);
        $productStatement->execute();
        $productExists = $productStatement->get_result()->fetch_assoc();
        $productStatement->close();
        if (!$productExists) {
            api_reply(['error' => 'Produk tidak ditemukan.'], 404);
        }

        $reviewStatement = $koneksi->prepare(
            'SELECT r.reviewer_name AS customer_name, r.rating, r.comment, r.created_at
             FROM reviews AS r
             INNER JOIN users AS u ON u.id = r.user_id
             WHERE r.product_id = ? AND r.is_approved = 1
             ORDER BY r.created_at DESC, r.id DESC
             LIMIT 100'
        );
        $reviewStatement->bind_param('i', $productId);
        $reviewStatement->execute();
        $result = $reviewStatement->get_result();
        $reviews = [];
        while ($row = $result->fetch_assoc()) {
            $reviews[] = [
                'customerName' => $row['customer_name'],
                'rating' => (int) $row['rating'],
                'comment' => (string) ($row['comment'] ?? ''),
                'createdAt' => $row['created_at'],
            ];
        }
        $reviewStatement->close();
        api_reply(['reviews' => $reviews]);
    }

    api_require_method('POST');
    $user = api_require_user('customer');
    $body = api_body();
    if (($body['action'] ?? '') !== 'submit') {
        api_reply(['error' => 'Aksi kritik dan saran tidak dikenal.'], 404);
    }

    $productId = filter_var($body['productId'] ?? null, FILTER_VALIDATE_INT);
    $rating = filter_var($body['rating'] ?? null, FILTER_VALIDATE_INT);
    $reviewerName = trim((string) ($body['displayName'] ?? ''));
    $comment = trim((string) ($body['comment'] ?? ''));
    if ($productId === false || $productId < 1 ||
        $rating === false || $rating < 1 || $rating > 5 ||
        $reviewerName === '' || mb_strlen($reviewerName) > 80 ||
        $comment === '' || mb_strlen($comment) > 1500) {
        api_reply(['error' => 'Isi nama pelanggan (maksimal 80 karakter), rating 1–5, dan kritik/saran maksimal 1.500 karakter.'], 422);
    }

    $productStatement = $koneksi->prepare(
        'SELECT p.id
         FROM products AS p
         INNER JOIN categories AS c ON c.id = p.category_id
         WHERE p.id = ? AND p.is_active = 1 AND c.is_active = 1
         LIMIT 1'
    );
    $productStatement->bind_param('i', $productId);
    $productStatement->execute();
    $productExists = $productStatement->get_result()->fetch_assoc();
    $productStatement->close();
    if (!$productExists) {
        api_reply(['error' => 'Produk tidak ditemukan atau tidak aktif.'], 404);
    }

    $userId = (int) $user['id'];
    $reviewStatement = $koneksi->prepare(
        'INSERT INTO reviews (user_id, product_id, reviewer_name, rating, comment, is_approved)
         VALUES (?, ?, ?, ?, ?, 1)'
    );
    $reviewStatement->bind_param('iisis', $userId, $productId, $reviewerName, $rating, $comment);
    $reviewStatement->execute();
    $reviewId = (int) $koneksi->insert_id;
    $reviewStatement->close();

    api_reply(['ok' => true, 'reviewId' => $reviewId], 201);
} catch (mysqli_sql_exception $error) {
    error_log('KnightShop reviews API: ' . $error->getMessage());
    api_reply(['error' => 'Kritik dan saran gagal diproses karena database bermasalah.'], 500);
}
