<?php
require_once __DIR__ . '/api-common.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function payment_storage_directory(): string
{
    $configured = getenv('KNIGHTSHOP_PRIVATE_UPLOAD_DIR');
    $directory = $configured !== false && $configured !== ''
        ? $configured
        : dirname(__DIR__) . DIRECTORY_SEPARATOR . 'knightshop-private' .
            DIRECTORY_SEPARATOR . 'payment-proofs';
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Folder penyimpanan bukti pembayaran tidak dapat dibuat.');
    }
    if (!is_writable($directory)) {
        throw new RuntimeException('Folder penyimpanan bukti pembayaran tidak dapat ditulis.');
    }
    return $directory;
}

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
        api_require_method('GET');
        if (($_GET['action'] ?? '') !== 'proof') {
            api_reply(['error' => 'Aksi bukti pembayaran tidak dikenal.'], 404);
        }
        $user = api_require_user();
        $orderNumber = trim((string) ($_GET['order'] ?? ''));
        if ($orderNumber === '' || mb_strlen($orderNumber) > 40) {
            api_reply(['error' => 'Nomor pesanan tidak valid.'], 422);
        }
        $statement = $koneksi->prepare(
            'SELECT p.proof_image, o.user_id
             FROM payments AS p
             INNER JOIN orders AS o ON o.id = p.order_id
             WHERE o.order_number = ? LIMIT 1'
        );
        $statement->bind_param('s', $orderNumber);
        $statement->execute();
        $payment = $statement->get_result()->fetch_assoc();
        $statement->close();
        if (!$payment || ($user['role'] !== 'admin' && (int) $payment['user_id'] !== (int) $user['id'])) {
            api_reply(['error' => 'Bukti pembayaran tidak ditemukan.'], 404);
        }
        $fileName = (string) ($payment['proof_image'] ?? '');
        if (!preg_match('/^[a-f0-9]{32}\.(?:jpg|png|webp|pdf)$/', $fileName)) {
            api_reply(['error' => 'Bukti pembayaran belum tersedia.'], 404);
        }
        $filePath = payment_storage_directory() . DIRECTORY_SEPARATOR . $fileName;
        if (!is_file($filePath)) {
            api_reply(['error' => 'File bukti pembayaran tidak ditemukan.'], 404);
        }
        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $fileInfo->file($filePath);
        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
        ];
        if (!isset($allowedTypes[$mimeType]) || !str_ends_with($fileName, '.' . $allowedTypes[$mimeType])) {
            api_reply(['error' => 'Format bukti pembayaran tidak valid.'], 415);
        }
        header('Content-Type: ' . $mimeType);
        header('Content-Disposition: inline; filename="bukti-' . rawurlencode($orderNumber) . '.' . $allowedTypes[$mimeType] . '"');
        header('Content-Length: ' . (string) filesize($filePath));
        readfile($filePath);
        exit;
    }

    api_require_method('POST');
    $user = api_require_user('customer');
    api_require_csrf();
    $orderNumber = trim((string) ($_POST['order'] ?? ''));
    $upload = $_FILES['proof'] ?? null;
    if ($orderNumber === '' || mb_strlen($orderNumber) > 40 || !is_array($upload)) {
        api_reply(['error' => 'Nomor pesanan atau file bukti pembayaran tidak valid.'], 422);
    }
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
        !isset($upload['tmp_name'], $upload['size']) ||
        (int) $upload['size'] < 1 || (int) $upload['size'] > 5 * 1024 * 1024 ||
        !is_uploaded_file($upload['tmp_name'])) {
        api_reply(['error' => 'Pilih file bukti pembayaran maksimal 5 MB.'], 422);
    }
    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $fileInfo->file($upload['tmp_name']);
    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];
    if (!isset($allowedTypes[$mimeType])) {
        api_reply(['error' => 'Bukti harus berupa gambar JPG, PNG, WebP, atau dokumen PDF.'], 415);
    }

    $customerId = (int) $user['id'];
    $storedFilePath = null;
    $koneksi->begin_transaction();
    try {
        $statement = $koneksi->prepare(
            'SELECT o.id, o.status, p.id AS payment_id, p.method,
                    p.status AS payment_status, p.proof_image
             FROM orders AS o
             INNER JOIN payments AS p ON p.order_id = o.id
             WHERE o.order_number = ? AND o.user_id = ? LIMIT 1 FOR UPDATE'
        );
        $statement->bind_param('si', $orderNumber, $customerId);
        $statement->execute();
        $order = $statement->get_result()->fetch_assoc();
        $statement->close();
        if (!$order) {
            throw new DomainException('Pesanan tidak ditemukan.', 404);
        }
        if ($order['status'] !== 'pending' ||
            $order['method'] === 'Tunai (COD)' ||
            !in_array($order['payment_status'], ['unpaid', 'rejected'], true)) {
            throw new DomainException('Bukti pembayaran tidak dapat diunggah untuk pesanan ini.', 409);
        }

        $previousFileName = (string) ($order['proof_image'] ?? '');
        $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];
        $storedFilePath = payment_storage_directory() . DIRECTORY_SEPARATOR . $fileName;
        if (!move_uploaded_file($upload['tmp_name'], $storedFilePath)) {
            throw new RuntimeException('File bukti pembayaran gagal disimpan.');
        }
        $paymentId = (int) $order['payment_id'];
        $update = $koneksi->prepare(
            "UPDATE payments
             SET proof_image = ?, status = 'waiting_verification', paid_at = NOW()
             WHERE id = ?"
        );
        $update->bind_param('si', $fileName, $paymentId);
        $update->execute();
        $update->close();
        $koneksi->commit();
        if ($previousFileName !== '' && $previousFileName !== $fileName &&
            preg_match('/^[a-f0-9]{32}\.(?:jpg|png|webp|pdf)$/', $previousFileName)) {
            $previousFile = payment_storage_directory() . DIRECTORY_SEPARATOR . $previousFileName;
            if (is_file($previousFile) && !unlink($previousFile)) {
                error_log('KnightShop payment API: failed to remove a replaced proof file.');
            }
        }
    } catch (Throwable $error) {
        $koneksi->rollback();
        if ($storedFilePath !== null && is_file($storedFilePath) && !unlink($storedFilePath)) {
            error_log('KnightShop payment API: failed to remove an uncommitted proof file.');
        }
        throw $error;
    }

    api_reply(['ok' => true, 'status' => 'waiting_verification'], 201);
} catch (DomainException $error) {
    api_reply(['error' => $error->getMessage()], $error->getCode() ?: 400);
} catch (mysqli_sql_exception $error) {
    error_log('KnightShop payment API: ' . $error->getMessage());
    api_reply(['error' => 'Bukti pembayaran gagal disimpan karena database bermasalah.'], 500);
} catch (Throwable $error) {
    error_log('KnightShop payment API: ' . $error->getMessage());
    api_reply(['error' => 'Bukti pembayaran tidak dapat diproses.'], 500);
}
