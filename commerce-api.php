<?php
require_once __DIR__ . '/api-common.php';

function commerce_method(string $method): void
{
    api_require_method($method);
}

function commerce_cart(mysqli $connection, int $userId): array
{
    $statement = $connection->prepare(
        'SELECT p.id, c.variant_id, c.quantity, v.size, v.color,
                COALESCE(NULLIF(v.price, 0), p.base_price) AS price, v.stock
         FROM carts AS c
         INNER JOIN product_variants AS v ON v.id = c.variant_id
         INNER JOIN products AS p ON p.id = v.product_id
         WHERE c.user_id = ?
         ORDER BY p.id, v.size, v.color'
    );
    $statement->bind_param('i', $userId);
    $statement->execute();
    $result = $statement->get_result();
    $items = [];
    while ($row = $result->fetch_assoc()) {
        $items[] = [
            'id' => (int) $row['id'],
            'variantId' => (int) $row['variant_id'],
            'quantity' => (int) $row['quantity'],
            'size' => $row['size'],
            'color' => $row['color'],
            'price' => (float) $row['price'],
            'stock' => (int) $row['stock'],
        ];
    }
    $statement->close();
    return $items;
}

function commerce_save_cart(mysqli $connection, int $userId, array $items, bool $merge): array
{
    if (count($items) > 100) {
        throw new DomainException('Keranjang memuat terlalu banyak produk.', 422);
    }
    $connection->begin_transaction();
    try {
        $requestedVariants = [];
        $variantProducts = [];
        $legacyProducts = [];
        if ($merge) {
            $existing = commerce_cart($connection, $userId);
            foreach ($existing as $item) {
                $requestedVariants[$item['variantId']] = $item['quantity'];
                $variantProducts[$item['variantId']] = $item['id'];
            }
        }
        foreach ($items as $item) {
            if (!is_array($item) || !isset($item['id'], $item['quantity']) ||
                filter_var($item['id'], FILTER_VALIDATE_INT) === false ||
                filter_var($item['quantity'], FILTER_VALIDATE_INT) === false) {
                throw new DomainException('Format salah satu produk di keranjang tidak valid.', 422);
            }
            $productId = (int) $item['id'];
            $quantity = (int) $item['quantity'];
            if ($productId < 1 || $quantity < 1 || $quantity > 99) {
                throw new DomainException('Jumlah produk di keranjang tidak valid.', 422);
            }
            $variantId = filter_var($item['variantId'] ?? null, FILTER_VALIDATE_INT);
            if ($variantId !== false && $variantId !== null) {
                if ($variantId < 1) {
                    throw new DomainException('Varian produk di keranjang tidak valid.', 422);
                }
                $requestedVariants[$variantId] = ($requestedVariants[$variantId] ?? 0) + $quantity;
                $variantProducts[$variantId] = $productId;
                if ($requestedVariants[$variantId] > 99) {
                    throw new DomainException('Jumlah setiap varian maksimal 99.', 422);
                }
                continue;
            }
            $legacyProducts[$productId] = ($legacyProducts[$productId] ?? 0) + $quantity;
            if ($legacyProducts[$productId] > 99) {
                throw new DomainException('Jumlah setiap produk maksimal 99.', 422);
            }
        }

        $variantLookup = $connection->prepare(
            'SELECT p.id AS product_id, v.stock
             FROM product_variants AS v
             INNER JOIN products AS p ON p.id = v.product_id
             WHERE v.id = ? AND p.is_active = 1 FOR UPDATE'
        );
        foreach ($requestedVariants as $variantId => $quantity) {
            $variantLookup->bind_param('i', $variantId);
            $variantLookup->execute();
            $variant = $variantLookup->get_result()->fetch_assoc();
            if (!$variant || (int) $variant['product_id'] !== (int) ($variantProducts[$variantId] ?? 0) ||
                $quantity > (int) $variant['stock']) {
                throw new DomainException('Salah satu varian tidak tersedia atau stoknya tidak mencukupi.', 409);
            }
        }

        $productVariants = $connection->prepare(
            'SELECT v.id, v.stock
             FROM product_variants AS v
             INNER JOIN products AS p ON p.id = v.product_id
             WHERE p.id = ? AND p.is_active = 1
             ORDER BY v.id FOR UPDATE'
        );
        foreach ($legacyProducts as $productId => $quantity) {
            $productVariants->bind_param('i', $productId);
            $productVariants->execute();
            $variants = $productVariants->get_result()->fetch_all(MYSQLI_ASSOC);
            $remaining = $quantity;
            foreach ($variants as $variant) {
                $variantId = (int) $variant['id'];
                $available = (int) $variant['stock'] - ($requestedVariants[$variantId] ?? 0);
                $allocated = min($remaining, max(0, $available));
                if ($allocated < 1) continue;
                $requestedVariants[$variantId] = ($requestedVariants[$variantId] ?? 0) + $allocated;
                $variantProducts[$variantId] = $productId;
                if ($requestedVariants[$variantId] > 99) {
                    throw new DomainException('Jumlah setiap varian maksimal 99.', 422);
                }
                $remaining -= $allocated;
                if ($remaining === 0) break;
            }
            if ($remaining > 0) {
                throw new DomainException('Jumlah produk melebihi stok yang tersedia.', 409);
            }
        }
        $productVariants->close();
        $variantLookup->close();
        if (count($requestedVariants) > 100) {
            throw new DomainException('Keranjang memuat terlalu banyak varian.', 422);
        }

        $deleteStatement = $connection->prepare('DELETE FROM carts WHERE user_id = ?');
        $deleteStatement->bind_param('i', $userId);
        $deleteStatement->execute();
        $deleteStatement->close();
        $insertStatement = $connection->prepare(
            'INSERT INTO carts (user_id, variant_id, quantity) VALUES (?, ?, ?)'
        );
        foreach ($requestedVariants as $variantId => $quantity) {
            $insertStatement->bind_param('iii', $userId, $variantId, $quantity);
            $insertStatement->execute();
        }
        $insertStatement->close();
        $connection->commit();
        return commerce_cart($connection, $userId);
    } catch (Throwable $error) {
        $connection->rollback();
        throw $error;
    }
}

function commerce_order_status(string $status): string
{
    $labels = [
        'pending' => 'Menunggu konfirmasi',
        'paid' => 'Dibayar',
        'processing' => 'Diproses',
        'packed' => 'Dikemas',
        'shipped' => 'Dikirim',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
        'failed' => 'Gagal',
    ];
    return $labels[$status] ?? 'Status tidak diketahui';
}

function commerce_record_status(
    mysqli $connection,
    int $orderId,
    ?int $userId,
    string $status,
    string $note
): void {
    $statement = $connection->prepare(
        'INSERT INTO order_status_histories (order_id, user_id, status, note) VALUES (?, ?, ?, ?)'
    );
    $statement->bind_param('iiss', $orderId, $userId, $status, $note);
    $statement->execute();
    $statement->close();
}

function commerce_log_activity(
    mysqli $connection,
    int $userId,
    string $action,
    string $description
): void {
    $ipAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $statement = $connection->prepare(
        'INSERT INTO activity_logs (user_id, action, description, ip_address)
         VALUES (?, ?, ?, ?)'
    );
    $statement->bind_param('isss', $userId, $action, $description, $ipAddress);
    $statement->execute();
    $statement->close();
}

function commerce_restore_stock(mysqli $connection, int $orderId, int $userId, string $note): void
{
    $itemsStatement = $connection->prepare(
        'SELECT variant_id, quantity FROM order_items WHERE order_id = ?'
    );
    $itemsStatement->bind_param('i', $orderId);
    $itemsStatement->execute();
    $itemsResult = $itemsStatement->get_result();
    $stockQuery = $connection->prepare(
        'SELECT stock FROM product_variants WHERE id = ? FOR UPDATE'
    );
    $stockUpdate = $connection->prepare(
        'UPDATE product_variants SET stock = stock + ? WHERE id = ?'
    );
    $inventoryLog = $connection->prepare(
        "INSERT INTO inventory_logs
            (variant_id, user_id, type, quantity, stock_before, stock_after, note)
         VALUES (?, ?, 'in', ?, ?, ?, ?)"
    );
    while ($item = $itemsResult->fetch_assoc()) {
        $variantId = (int) $item['variant_id'];
        $quantity = (int) $item['quantity'];
        $stockQuery->bind_param('i', $variantId);
        $stockQuery->execute();
        $stockRow = $stockQuery->get_result()->fetch_assoc();
        if (!$stockRow) {
            throw new DomainException('Varian pesanan tidak ditemukan untuk pemulihan stok.', 409);
        }
        $stockBefore = (int) $stockRow['stock'];
        $stockAfter = $stockBefore + $quantity;
        $stockUpdate->bind_param('ii', $quantity, $variantId);
        $stockUpdate->execute();
        $inventoryLog->bind_param(
            'iiiiis',
            $variantId,
            $userId,
            $quantity,
            $stockBefore,
            $stockAfter,
            $note
        );
        $inventoryLog->execute();
    }
    $itemsStatement->close();
    $stockQuery->close();
    $stockUpdate->close();
    $inventoryLog->close();
}

function commerce_set_shipment_status(
    mysqli $connection,
    int $orderId,
    string $status
): void {
    $statement = $connection->prepare(
        'SELECT id FROM shipments WHERE order_id = ? ORDER BY id LIMIT 1 FOR UPDATE'
    );
    $statement->bind_param('i', $orderId);
    $statement->execute();
    $shipment = $statement->get_result()->fetch_assoc();
    $statement->close();

    if ($shipment) {
        $shipmentId = (int) $shipment['id'];
        $statement = $connection->prepare(
            "UPDATE shipments SET status = ?,
             shipped_at = IF(? = 'shipped', COALESCE(shipped_at, NOW()), shipped_at),
             delivered_at = IF(? = 'delivered', COALESCE(delivered_at, NOW()), delivered_at)
             WHERE id = ?"
        );
        $statement->bind_param('sssi', $status, $status, $status, $shipmentId);
    } else {
        $statement = $connection->prepare(
            "INSERT INTO shipments (order_id, courier, status, shipped_at, delivered_at)
             VALUES (?, 'JNE', ?, IF(? = 'shipped', NOW(), NULL), IF(? = 'delivered', NOW(), NULL))"
        );
        $statement->bind_param('isss', $orderId, $status, $status, $status);
    }
    $statement->execute();
    $statement->close();
}

function commerce_get_orders(mysqli $connection, array $user): array
{
    if ($user['role'] === 'admin') {
        $statement = $connection->prepare(
            'SELECT o.*, u.name AS customer_name, u.email AS customer_email,
                    p.method AS payment_method, p.status AS payment_status, p.proof_image,
                    s.courier, s.tracking_number, s.status AS shipment_status
             FROM orders AS o
             INNER JOIN users AS u ON u.id = o.user_id
             LEFT JOIN payments AS p ON p.order_id = o.id
             LEFT JOIN shipments AS s ON s.order_id = o.id
             ORDER BY o.created_at DESC, o.id DESC'
        );
    } else {
        $statement = $connection->prepare(
            'SELECT o.*, u.name AS customer_name, u.email AS customer_email,
                    p.method AS payment_method, p.status AS payment_status, p.proof_image,
                    s.courier, s.tracking_number, s.status AS shipment_status
             FROM orders AS o
             INNER JOIN users AS u ON u.id = o.user_id
             LEFT JOIN payments AS p ON p.order_id = o.id
             LEFT JOIN shipments AS s ON s.order_id = o.id
             WHERE o.user_id = ?
             ORDER BY o.created_at DESC, o.id DESC'
        );
        $userId = (int) $user['id'];
        $statement->bind_param('i', $userId);
    }
    $statement->execute();
    $result = $statement->get_result();
    $orders = [];
    $itemsStatement = $connection->prepare(
        'SELECT product_id, product_name, variant_info, quantity, price
         FROM order_items WHERE order_id = ? ORDER BY id'
    );
    $historyStatement = $connection->prepare(
        'SELECT status, note, created_at FROM order_status_histories
         WHERE order_id = ? ORDER BY id'
    );
    while ($row = $result->fetch_assoc()) {
        $orderId = (int) $row['id'];
        $itemsStatement->bind_param('i', $orderId);
        $itemsStatement->execute();
        $itemsResult = $itemsStatement->get_result();
        $items = [];
        while ($item = $itemsResult->fetch_assoc()) {
            $items[] = [
                'id' => (int) $item['product_id'],
                'name' => $item['product_name'],
                'variant' => $item['variant_info'],
                'quantity' => (int) $item['quantity'],
                'price' => (float) $item['price'],
            ];
        }
        $historyStatement->bind_param('i', $orderId);
        $historyStatement->execute();
        $historyResult = $historyStatement->get_result();
        $statusHistory = [];
        while ($history = $historyResult->fetch_assoc()) {
            $statusHistory[] = [
                'status' => commerce_order_status($history['status']),
                'note' => (string) ($history['note'] ?? ''),
                'createdAt' => date(DATE_ATOM, strtotime($history['created_at'])),
            ];
        }
        $voucherCode = '';
        if (preg_match('/(?:^|; )Voucher: ([A-Z0-9]+)(?:;|$)/', (string) $row['notes'], $matches)) {
            $voucherCode = $matches[1];
        }
        $orders[] = [
            'id' => $row['order_number'],
            'createdAt' => date(DATE_ATOM, strtotime($row['created_at'])),
            'customer' => [
                'name' => $row['recipient_name'],
                'email' => $row['customer_email'],
                'phone' => $row['recipient_phone'],
                'address' => $row['shipping_address'],
            ],
            'items' => $items,
            'subtotal' => (float) $row['subtotal'],
            'discount' => (float) $row['discount_amount'],
            'total' => (float) $row['total_amount'],
            'voucherCode' => $voucherCode,
            'payment' => $row['payment_method'] ?? 'Tidak diketahui',
            'paymentStatus' => $row['payment_status'] ?? 'unpaid',
            'hasPaymentProof' => !empty($row['proof_image']),
            'paymentProofUrl' => $user['role'] === 'admin' && !empty($row['proof_image'])
                ? 'payment-api.php?action=proof&order=' . rawurlencode($row['order_number'])
                : '',
            'shipment' => [
                'courier' => $row['courier'] ?? '',
                'trackingNumber' => $row['tracking_number'] ?? '',
                'status' => $row['shipment_status'] ?? 'pending',
            ],
            'status' => commerce_order_status($row['status']),
            'canCancel' => $user['role'] === 'customer' && $row['status'] === 'pending',
            'canConfirmDelivery' => $user['role'] === 'customer' && $row['status'] === 'shipped',
            'statusHistory' => $statusHistory,
        ];
    }
    $historyStatement->close();
    $itemsStatement->close();
    $statement->close();
    return $orders;
}

function commerce_discount(string $code, float $subtotal): array
{
    $promotions = [
        'KNIGHT100' => ['percent', 0.10, 100000, 300000, false],
        'HEMAT50' => ['fixed', 50000, 0, 500000, false],
        'NEWUSER15' => ['percent', 0.15, 75000, 250000, false],
        'BELANJA20' => ['percent', 0.20, 150000, 1000000, false],
        'WEEKEND10' => ['percent', 0.10, 50000, 200000, false],
        'FLASH25' => ['fixed', 25000, 0, 150000, false],
        'FLASH1111' => ['percent', 0.25, 150000, 250000, true],
    ];
    if ($code === '') {
        return ['amount' => 0.0, 'code' => ''];
    }
    if (!isset($promotions[$code])) {
        throw new DomainException('Kode promo tidak valid.', 422);
    }
    [$type, $value, $maximum, $minimum, $eventOnly] = $promotions[$code];
    if ($eventOnly && date('m-d') !== '11-11') {
        throw new DomainException('Voucher FLASH1111 hanya berlaku pada 11 November.', 422);
    }
    if ($subtotal < $minimum) {
        return ['amount' => 0.0, 'code' => $code];
    }
    $amount = $type === 'fixed' ? $value : min((float) floor($subtotal * $value), (float) $maximum);
    return ['amount' => $amount, 'code' => $code];
}

function commerce_create_order(mysqli $connection, array $user, array $body): array
{
    $name = trim((string) ($body['name'] ?? ''));
    $phone = preg_replace('/[\s()-]/', '', (string) ($body['phone'] ?? ''));
    $address = trim((string) ($body['address'] ?? ''));
    $payment = (string) ($body['payment'] ?? '');
    $allowedPayments = [
        'Tunai (COD)', 'Transfer Bank BCA', 'Transfer Bank Mandiri', 'Transfer Bank BNI',
        'Transfer Bank BRI', 'GoPay', 'ShopeePay', 'DANA', 'OVO', 'QRIS',
    ];
    if ($name === '' || mb_strlen($name) > 100 || $address === '' || mb_strlen($address) > 10000) {
        throw new DomainException('Nama penerima dan alamat lengkap wajib diisi.', 422);
    }
    if (!preg_match('/^(?:\+62|62|0)8[1-9][0-9]{7,11}$/', $phone) || strlen($phone) > 25) {
        throw new DomainException('Nomor HP Indonesia tidak valid.', 422);
    }
    if (!in_array($payment, $allowedPayments, true)) {
        throw new DomainException('Metode pembayaran tidak valid.', 422);
    }
    $voucherCode = strtoupper(trim((string) ($body['voucherCode'] ?? '')));
    $userId = (int) $user['id'];

    $connection->begin_transaction();
    try {
        $cartStatement = $connection->prepare(
            'SELECT c.variant_id, c.quantity, v.product_id, v.price AS variant_price,
                    v.stock, v.size, v.color, p.name, p.base_price
             FROM carts AS c
             INNER JOIN product_variants AS v ON v.id = c.variant_id
             INNER JOIN products AS p ON p.id = v.product_id
             WHERE c.user_id = ? AND p.is_active = 1
             ORDER BY c.id
             FOR UPDATE'
        );
        $cartStatement->bind_param('i', $userId);
        $cartStatement->execute();
        $result = $cartStatement->get_result();
        $items = [];
        $subtotal = 0.0;
        while ($row = $result->fetch_assoc()) {
            $quantity = (int) $row['quantity'];
            $stock = (int) $row['stock'];
            if ($quantity < 1 || $quantity > $stock) {
                throw new DomainException('Stok produk berubah. Periksa kembali keranjang Anda.', 409);
            }
            $price = (float) $row['variant_price'] > 0
                ? (float) $row['variant_price']
                : (float) $row['base_price'];
            $items[] = [
                'productId' => (int) $row['product_id'],
                'variantId' => (int) $row['variant_id'],
                'name' => $row['name'],
                'variantInfo' => 'Ukuran ' . $row['size'] . ' / ' . $row['color'],
                'quantity' => $quantity,
                'stock' => $stock,
                'price' => $price,
                'subtotal' => $price * $quantity,
            ];
            $subtotal += $price * $quantity;
        }
        $cartStatement->close();
        if (!$items) {
            throw new DomainException('Keranjang masih kosong.', 409);
        }

        $discount = commerce_discount($voucherCode, $subtotal);
        $shippingStatement = $connection->prepare(
            "SELECT setting_value FROM settings WHERE setting_key = 'flat_shipping_cost' LIMIT 1"
        );
        $shippingStatement->execute();
        $shippingSetting = $shippingStatement->get_result()->fetch_assoc();
        $shippingStatement->close();
        $shipping = $shippingSetting
            ? filter_var($shippingSetting['setting_value'], FILTER_VALIDATE_FLOAT)
            : 0.0;
        if ($shipping === false || $shipping < 0) {
            throw new DomainException('Biaya pengiriman toko belum dikonfigurasi dengan benar.', 500);
        }
        $total = max(0.0, $subtotal - $discount['amount'] + $shipping);
        $orderNumber = 'KS-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $notes = $discount['code'] === '' ? null : 'Voucher: ' . $discount['code'];
        $orderStatement = $connection->prepare(
            "INSERT INTO orders
                (order_number, user_id, recipient_name, recipient_phone, shipping_address,
                 subtotal, discount_amount, shipping_cost, total_amount, status, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)"
        );
        $orderStatement->bind_param(
            'sisssdddds',
            $orderNumber,
            $userId,
            $name,
            $phone,
            $address,
            $subtotal,
            $discount['amount'],
            $shipping,
            $total,
            $notes
        );
        $orderStatement->execute();
        $orderId = (int) $connection->insert_id;
        $orderStatement->close();
        commerce_record_status($connection, $orderId, $userId, 'pending', 'Pesanan dibuat pelanggan.');

        $itemStatement = $connection->prepare(
            'INSERT INTO order_items
                (order_id, product_id, variant_id, product_name, variant_info, price, quantity, subtotal)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stockStatement = $connection->prepare(
            'UPDATE product_variants SET stock = stock - ? WHERE id = ? AND stock >= ?'
        );
        $inventoryStatement = $connection->prepare(
            "INSERT INTO inventory_logs
                (variant_id, user_id, type, quantity, stock_before, stock_after, note)
             VALUES (?, ?, 'out', ?, ?, ?, ?)"
        );
        foreach ($items as $item) {
            $itemSubtotal = $item['subtotal'];
            $itemStatement->bind_param(
                'iiissdid',
                $orderId,
                $item['productId'],
                $item['variantId'],
                $item['name'],
                $item['variantInfo'],
                $item['price'],
                $item['quantity'],
                $itemSubtotal
            );
            $itemStatement->execute();
            $stockStatement->bind_param('iii', $item['quantity'], $item['variantId'], $item['quantity']);
            $stockStatement->execute();
            if ($stockStatement->affected_rows !== 1) {
                throw new DomainException('Stok produk baru saja berubah. Silakan coba kembali.', 409);
            }
            $stockAfter = $item['stock'] - $item['quantity'];
            $note = 'Pesanan ' . $orderNumber;
            $inventoryStatement->bind_param(
                'iiiiis',
                $item['variantId'],
                $userId,
                $item['quantity'],
                $item['stock'],
                $stockAfter,
                $note
            );
            $inventoryStatement->execute();
        }
        $itemStatement->close();
        $stockStatement->close();
        $inventoryStatement->close();

        $paymentStatement = $connection->prepare(
            "INSERT INTO payments (order_id, method, amount, status) VALUES (?, ?, ?, 'unpaid')"
        );
        $paymentStatement->bind_param('isd', $orderId, $payment, $total);
        $paymentStatement->execute();
        $paymentStatement->close();

        $deleteCart = $connection->prepare('DELETE FROM carts WHERE user_id = ?');
        $deleteCart->bind_param('i', $userId);
        $deleteCart->execute();
        $deleteCart->close();
        $connection->commit();

        return [
            'id' => $orderNumber,
            'createdAt' => date(DATE_ATOM),
            'customer' => [
                'name' => $name,
                'email' => $user['email'],
                'phone' => $phone,
                'address' => $address,
            ],
            'items' => array_map(static function (array $item): array {
                return [
                    'id' => $item['productId'],
                    'name' => $item['name'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                ];
            }, $items),
            'subtotal' => $subtotal,
            'discount' => $discount['amount'],
            'total' => $total,
            'voucherCode' => $discount['code'],
            'payment' => $payment,
            'status' => 'Menunggu konfirmasi',
        ];
    } catch (Throwable $error) {
        $connection->rollback();
        throw $error;
    }
}

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
        $action = (string) ($_GET['action'] ?? '');
        if ($action === 'cart') {
            $user = api_require_user('customer');
            api_reply(['items' => commerce_cart($koneksi, (int) $user['id'])]);
        }
        if ($action === 'orders') {
            $user = api_require_user();
            api_reply(['orders' => commerce_get_orders($koneksi, $user)]);
        }
        if ($action === 'checkout-options') {
            api_require_user('customer');
            $statement = $koneksi->prepare(
                "SELECT setting_key, setting_value FROM settings
                 WHERE setting_key IN
                    ('flat_shipping_cost', 'bank_name', 'bank_account_number', 'bank_account_name')"
            );
            $statement->execute();
            $result = $statement->get_result();
            $settings = [];
            while ($setting = $result->fetch_assoc()) {
                $settings[$setting['setting_key']] = $setting['setting_value'];
            }
            $statement->close();
            $shippingCost = filter_var($settings['flat_shipping_cost'] ?? '0', FILTER_VALIDATE_FLOAT);
            if ($shippingCost === false || $shippingCost < 0) {
                throw new RuntimeException('Biaya pengiriman toko belum dikonfigurasi dengan benar.');
            }
            api_reply([
                'shippingCost' => (float) $shippingCost,
                'bankName' => (string) ($settings['bank_name'] ?? ''),
                'bankAccountNumber' => (string) ($settings['bank_account_number'] ?? ''),
                'bankAccountName' => (string) ($settings['bank_account_name'] ?? ''),
            ]);
        }
        if ($action === 'brands') {
            api_require_user('admin');
            $result = $koneksi->query(
                'SELECT id, name FROM brands WHERE is_active = 1 ORDER BY name'
            );
            api_reply(['brands' => $result->fetch_all(MYSQLI_ASSOC)]);
        }
        if ($action === 'categories') {
            api_require_user('admin');
            $result = $koneksi->query(
                'SELECT c.id, c.name, c.slug, c.is_active, COUNT(p.id) AS product_count
                 FROM categories AS c
                 LEFT JOIN products AS p ON p.category_id = c.id
                 GROUP BY c.id, c.name, c.slug, c.is_active
                 ORDER BY c.name'
            );
            $categories = [];
            while ($row = $result->fetch_assoc()) {
                $categories[] = [
                    'id' => (int) $row['id'],
                    'name' => $row['name'],
                    'slug' => $row['slug'],
                    'isActive' => (bool) $row['is_active'],
                    'productCount' => (int) $row['product_count'],
                ];
            }
            api_reply(['categories' => $categories]);
        }
        if ($action === 'customers') {
            api_require_user('admin');
            $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
            if ($page === false || $page < 1) {
                api_reply(['error' => 'Nomor halaman pelanggan tidak valid.'], 422);
            }
            $page = min($page, 100000);
            $perPage = 50;
            $offset = ($page - 1) * $perPage;
            $countResult = $koneksi->query("SELECT COUNT(*) AS total FROM users WHERE role = 'customer'");
            $total = (int) $countResult->fetch_assoc()['total'];
            $statement = $koneksi->prepare(
                "SELECT id, name, email, phone, is_active, created_at
                 FROM users WHERE role = 'customer'
                 ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?"
            );
            $statement->bind_param('ii', $perPage, $offset);
            $statement->execute();
            $result = $statement->get_result();
            $customers = [];
            while ($row = $result->fetch_assoc()) {
                $customers[] = [
                    'id' => (int) $row['id'],
                    'name' => $row['name'],
                    'email' => $row['email'],
                    'phone' => $row['phone'] ?? '',
                    'isActive' => (bool) $row['is_active'],
                    'createdAt' => $row['created_at'],
                ];
            }
            $statement->close();
            api_reply([
                'customers' => $customers,
                'page' => $page,
                'perPage' => $perPage,
                'total' => $total,
            ]);
        }
        if ($action === 'inventory') {
            api_require_user('admin');
            $result = $koneksi->query(
                'SELECT v.id, v.sku, v.size, v.color, v.price, v.stock, p.name AS product_name
                 FROM product_variants AS v
                 INNER JOIN products AS p ON p.id = v.product_id
                 ORDER BY p.name, v.size, v.color, v.id'
            );
            $variants = [];
            while ($row = $result->fetch_assoc()) {
                $variants[] = [
                    'id' => (int) $row['id'],
                    'sku' => $row['sku'],
                    'productName' => $row['product_name'],
                    'size' => $row['size'],
                    'color' => $row['color'],
                    'price' => (float) $row['price'],
                    'stock' => (int) $row['stock'],
                ];
            }
            api_reply(['variants' => $variants]);
        }
        if ($action === 'activity') {
            api_require_user('admin');
            $result = $koneksi->query(
                'SELECT a.action, a.description, a.ip_address, a.created_at, u.name AS user_name
                 FROM activity_logs AS a
                 LEFT JOIN users AS u ON u.id = a.user_id
                 ORDER BY a.created_at DESC, a.id DESC LIMIT 100'
            );
            api_reply(['logs' => $result->fetch_all(MYSQLI_ASSOC)]);
        }
        if ($action === 'settings') {
            api_require_user('admin');
            $result = $koneksi->query(
                'SELECT setting_key, setting_value FROM settings ORDER BY setting_key'
            );
            $settings = [];
            while ($row = $result->fetch_assoc()) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
            api_reply(['settings' => $settings]);
        }
        api_reply(['error' => 'Aksi tidak dikenal.'], 404);
    }

    commerce_method('POST');
    $user = api_require_user();
    $body = api_body();
    $action = (string) ($body['action'] ?? '');

    if ($action === 'cart') {
        api_require_user('customer');
        if (!isset($body['items']) || !is_array($body['items'])) {
            api_reply(['error' => 'Daftar keranjang tidak valid.'], 422);
        }
        $items = commerce_save_cart(
            $koneksi,
            (int) $user['id'],
            $body['items'],
            !empty($body['merge'])
        );
        api_reply(['items' => $items]);
    }
    if ($action === 'order') {
        api_require_user('customer');
        api_reply(['order' => commerce_create_order($koneksi, $user, $body)], 201);
    }
    if ($action === 'customer-order-status') {
        api_require_user('customer');
        $orderNumber = trim((string) ($body['id'] ?? ''));
        $requestedAction = (string) ($body['statusAction'] ?? '');
        if ($orderNumber === '' || !in_array($requestedAction, ['cancel', 'confirm-delivery'], true)) {
            api_reply(['error' => 'Pesanan atau aksi status tidak valid.'], 422);
        }
        $targetStatus = $requestedAction === 'cancel' ? 'cancelled' : 'completed';
        $customerId = (int) $user['id'];
        $koneksi->begin_transaction();
        try {
            $findOrder = $koneksi->prepare(
                'SELECT id, status FROM orders
                 WHERE order_number = ? AND user_id = ? LIMIT 1 FOR UPDATE'
            );
            $findOrder->bind_param('si', $orderNumber, $customerId);
            $findOrder->execute();
            $orderRow = $findOrder->get_result()->fetch_assoc();
            $findOrder->close();
            if (!$orderRow) {
                throw new DomainException('Pesanan tidak ditemukan.', 404);
            }
            if (($requestedAction === 'cancel' && $orderRow['status'] !== 'pending') ||
                ($requestedAction === 'confirm-delivery' && $orderRow['status'] !== 'shipped')) {
                throw new DomainException('Status pesanan sudah berubah dan aksi ini tidak dapat dilakukan.', 409);
            }
            $orderId = (int) $orderRow['id'];
            if ($requestedAction === 'cancel') {
                commerce_restore_stock(
                    $koneksi,
                    $orderId,
                    $customerId,
                    'Pembatalan pesanan oleh pelanggan ' . $orderNumber
                );
                $rejectPayment = $koneksi->prepare(
                    "UPDATE payments SET status = 'rejected'
                     WHERE order_id = ? AND status <> 'verified'"
                );
                $rejectPayment->bind_param('i', $orderId);
                $rejectPayment->execute();
                $rejectPayment->close();
            } else {
                $shipmentUpdate = $koneksi->prepare(
                    "UPDATE shipments SET status = 'delivered', delivered_at = COALESCE(delivered_at, NOW())
                     WHERE order_id = ?"
                );
                $shipmentUpdate->bind_param('i', $orderId);
                $shipmentUpdate->execute();
                $shipmentUpdate->close();
            }
            $updateOrder = $koneksi->prepare('UPDATE orders SET status = ? WHERE id = ?');
            $updateOrder->bind_param('si', $targetStatus, $orderId);
            $updateOrder->execute();
            $updateOrder->close();
            $note = $requestedAction === 'cancel'
                ? 'Pesanan dibatalkan oleh pelanggan.'
                : 'Pelanggan mengonfirmasi barang telah diterima.';
            commerce_record_status($koneksi, $orderId, $customerId, $targetStatus, $note);
            $koneksi->commit();
        } catch (Throwable $error) {
            $koneksi->rollback();
            throw $error;
        }
        api_reply(['ok' => true, 'status' => commerce_order_status($targetStatus)]);
    }
    if ($action === 'shipment-update') {
        api_require_user('admin');
        $orderNumber = trim((string) ($body['order'] ?? ''));
        $courier = trim((string) ($body['courier'] ?? ''));
        $trackingNumber = trim((string) ($body['trackingNumber'] ?? ''));
        if ($orderNumber === '' || mb_strlen($orderNumber) > 40 ||
            $courier === '' || mb_strlen($courier) > 50 ||
            $trackingNumber === '' || mb_strlen($trackingNumber) > 100) {
            api_reply(['error' => 'Nomor pesanan, jasa kirim, dan nomor resi wajib diisi dengan benar.'], 422);
        }
        $koneksi->begin_transaction();
        try {
            $findOrder = $koneksi->prepare(
                'SELECT id, status FROM orders WHERE order_number = ? LIMIT 1 FOR UPDATE'
            );
            $findOrder->bind_param('s', $orderNumber);
            $findOrder->execute();
            $order = $findOrder->get_result()->fetch_assoc();
            $findOrder->close();
            if (!$order) {
                throw new DomainException('Pesanan tidak ditemukan.', 404);
            }
            if (!in_array($order['status'], ['packed', 'shipped'], true)) {
                throw new DomainException('Pesanan harus dikemas atau dikirim sebelum nomor resi dicatat.', 409);
            }
            $orderId = (int) $order['id'];
            $shipmentStatus = $order['status'] === 'shipped' ? 'shipped' : 'packed';
            $findShipment = $koneksi->prepare(
                'SELECT id FROM shipments WHERE order_id = ? ORDER BY id LIMIT 1 FOR UPDATE'
            );
            $findShipment->bind_param('i', $orderId);
            $findShipment->execute();
            $shipment = $findShipment->get_result()->fetch_assoc();
            $findShipment->close();
            if ($shipment) {
                $shipmentId = (int) $shipment['id'];
                $updateShipment = $koneksi->prepare(
                    "UPDATE shipments SET courier = ?, tracking_number = ?, status = ?,
                     shipped_at = IF(? = 'shipped', COALESCE(shipped_at, NOW()), shipped_at)
                     WHERE id = ?"
                );
                $updateShipment->bind_param(
                    'ssssi',
                    $courier,
                    $trackingNumber,
                    $shipmentStatus,
                    $shipmentStatus,
                    $shipmentId
                );
            } else {
                $updateShipment = $koneksi->prepare(
                    "INSERT INTO shipments (order_id, courier, tracking_number, status, shipped_at)
                     VALUES (?, ?, ?, ?, IF(? = 'shipped', NOW(), NULL))"
                );
                $updateShipment->bind_param(
                    'issss',
                    $orderId,
                    $courier,
                    $trackingNumber,
                    $shipmentStatus,
                    $shipmentStatus
                );
            }
            $updateShipment->execute();
            $updateShipment->close();
            commerce_log_activity(
                $koneksi,
                (int) $user['id'],
                'shipment.update',
                'Memperbarui jasa kirim dan resi pesanan ' . $orderNumber . '.'
            );
            $koneksi->commit();
        } catch (Throwable $error) {
            $koneksi->rollback();
            throw $error;
        }
        api_reply([
            'ok' => true,
            'shipment' => [
                'courier' => $courier,
                'trackingNumber' => $trackingNumber,
                'status' => $shipmentStatus,
            ],
        ]);
    }
    if ($action === 'order-status') {
        api_require_user('admin');
        $statuses = [
            'Menunggu konfirmasi' => 'pending',
            'Dibayar' => 'paid',
            'Diproses' => 'processing',
            'Dikemas' => 'packed',
            'Dikirim' => 'shipped',
            'Selesai' => 'completed',
            'Dibatalkan' => 'cancelled',
            'Gagal' => 'failed',
        ];
        $orderNumber = trim((string) ($body['id'] ?? ''));
        $statusLabel = (string) ($body['status'] ?? '');
        if ($orderNumber === '' || !isset($statuses[$statusLabel])) {
            api_reply(['error' => 'Pesanan atau status tidak valid.'], 422);
        }
        $status = $statuses[$statusLabel];
        $koneksi->begin_transaction();
        try {
            $findOrder = $koneksi->prepare(
                'SELECT id, status FROM orders WHERE order_number = ? LIMIT 1 FOR UPDATE'
            );
            $findOrder->bind_param('s', $orderNumber);
            $findOrder->execute();
            $orderRow = $findOrder->get_result()->fetch_assoc();
            $findOrder->close();
            if (!$orderRow) {
                throw new DomainException('Pesanan tidak ditemukan.', 404);
            }
            $orderId = (int) $orderRow['id'];
            $currentStatus = (string) $orderRow['status'];
            $allowedTransitions = [
                'pending' => ['paid', 'processing', 'cancelled', 'failed'],
                    'paid' => ['processing'],
                'processing' => ['packed', 'shipped', 'failed'],
                'packed' => ['shipped', 'failed'],
                    'shipped' => ['completed'],
                'completed' => [],
                'cancelled' => [],
                'failed' => [],
            ];
            if ($currentStatus === $status) {
                $koneksi->commit();
                api_reply(['ok' => true]);
            }
            if (!in_array($status, $allowedTransitions[$currentStatus] ?? [], true)) {
                throw new DomainException('Perubahan status pesanan tersebut tidak diizinkan.', 409);
            }
            if (in_array($status, ['cancelled', 'failed'], true)) {
                commerce_restore_stock(
                    $koneksi,
                    $orderId,
                    (int) $user['id'],
                    ($status === 'cancelled' ? 'Pembatalan' : 'Kegagalan') .
                        ' pesanan oleh admin ' . $orderNumber
                );
                $rejectPayment = $koneksi->prepare(
                    "UPDATE payments SET status = 'rejected'
                     WHERE order_id = ? AND status <> 'verified'"
                );
                $rejectPayment->bind_param('i', $orderId);
                $rejectPayment->execute();
                $rejectPayment->close();
            }
            if ($status === 'failed') {
                $paymentReject = $koneksi->prepare(
                    "UPDATE payments SET status = 'rejected' WHERE order_id = ? AND status <> 'verified'"
                );
                $paymentReject->bind_param('i', $orderId);
                $paymentReject->execute();
                $paymentReject->close();
            }
            if ($status === 'paid') {
                $paymentCheck = $koneksi->prepare(
                    'SELECT method, status FROM payments WHERE order_id = ? LIMIT 1 FOR UPDATE'
                );
                $paymentCheck->bind_param('i', $orderId);
                $paymentCheck->execute();
                $paymentRow = $paymentCheck->get_result()->fetch_assoc();
                $paymentCheck->close();
                if (!$paymentRow || ($paymentRow['method'] !== 'Tunai (COD)' &&
                    !in_array($paymentRow['status'], ['waiting_verification', 'verified'], true))) {
                    throw new DomainException('Pelanggan belum mengunggah bukti pembayaran untuk diverifikasi.', 409);
                }
                $paymentUpdate = $koneksi->prepare(
                    "UPDATE payments
                     SET status = 'verified', paid_at = COALESCE(paid_at, NOW()), verified_by = ?
                     WHERE order_id = ?"
                );
                $adminId = (int) $user['id'];
                $paymentUpdate->bind_param('ii', $adminId, $orderId);
                $paymentUpdate->execute();
                $paymentUpdate->close();
            }
            $statement = $koneksi->prepare('UPDATE orders SET status = ? WHERE id = ?');
            $statement->bind_param('si', $status, $orderId);
            $statement->execute();
            $statement->close();
            if (in_array($status, ['packed', 'shipped', 'completed'], true)) {
                $shipmentStatus = $status === 'completed'
                    ? 'delivered'
                    : ($status === 'packed' ? 'packed' : 'shipped');
                commerce_set_shipment_status($koneksi, $orderId, $shipmentStatus);
            }
            $adminId = (int) $user['id'];
            commerce_record_status(
                $koneksi,
                $orderId,
                $adminId,
                $status,
                'Status diperbarui admin dari ' . commerce_order_status($currentStatus) .
                    ' menjadi ' . commerce_order_status($status) . '.'
            );
            commerce_log_activity(
                $koneksi,
                $adminId,
                'order.status',
                'Mengubah status pesanan ' . $orderNumber . ' menjadi ' . commerce_order_status($status) . '.'
            );
            $koneksi->commit();
        } catch (Throwable $error) {
            $koneksi->rollback();
            throw $error;
        }
        api_reply(['ok' => true]);
    }
    if ($action === 'category') {
        api_require_user('admin');
        $name = trim((string) ($body['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 100) {
            api_reply(['error' => 'Nama kategori wajib diisi dan maksimal 100 karakter.'], 422);
        }
        $slugBase = strtolower((string) iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name));
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $slugBase), '-');
        if ($slug === '') {
            api_reply(['error' => 'Nama kategori tidak dapat dijadikan slug.'], 422);
        }
        $statement = $koneksi->prepare(
            'INSERT INTO categories (name, slug, is_active) VALUES (?, ?, 1)'
        );
        $statement->bind_param('ss', $name, $slug);
        try {
            $statement->execute();
        } catch (mysqli_sql_exception $error) {
            if ((int) $error->getCode() === 1062) {
                api_reply(['error' => 'Kategori tersebut sudah terdaftar.'], 409);
            }
            throw $error;
        }
        $statement->close();
        commerce_log_activity($koneksi, (int) $user['id'], 'category.create', 'Menambahkan kategori ' . $name . '.');
        api_reply(['ok' => true], 201);
    }
    if ($action === 'category-delete') {
        api_require_user('admin');
        $categoryId = filter_var($body['id'] ?? null, FILTER_VALIDATE_INT);
        if ($categoryId === false || $categoryId < 1) {
            api_reply(['error' => 'Kategori tidak valid.'], 422);
        }
        $statement = $koneksi->prepare(
            'UPDATE categories SET is_active = 0 WHERE id = ? AND is_active = 1'
        );
        $statement->bind_param('i', $categoryId);
        $statement->execute();
        $updated = $statement->affected_rows > 0;
        $statement->close();
        if (!$updated) {
            api_reply(['error' => 'Kategori tidak ditemukan atau sudah dinonaktifkan.'], 404);
        }
        commerce_log_activity(
            $koneksi,
            (int) $user['id'],
            'category.disable',
            'Menonaktifkan kategori #' . $categoryId . '.'
        );
        api_reply(['ok' => true]);
    }
    if ($action === 'product-disable') {
        api_require_user('admin');
        $productId = filter_var($body['id'] ?? null, FILTER_VALIDATE_INT);
        if ($productId === false || $productId < 1) {
            api_reply(['error' => 'Produk tidak valid.'], 422);
        }
        $statement = $koneksi->prepare(
            'UPDATE products SET is_active = 0 WHERE id = ? AND is_active = 1'
        );
        $statement->bind_param('i', $productId);
        $statement->execute();
        $updated = $statement->affected_rows > 0;
        $statement->close();
        if (!$updated) {
            api_reply(['error' => 'Produk tidak ditemukan atau sudah dinonaktifkan.'], 404);
        }
        commerce_log_activity(
            $koneksi,
            (int) $user['id'],
            'product.disable',
            'Menonaktifkan produk #' . $productId . '.'
        );
        api_reply(['ok' => true]);
    }
    if ($action === 'customer-status') {
        api_require_user('admin');
        $customerId = filter_var($body['id'] ?? null, FILTER_VALIDATE_INT);
        if ($customerId === false || $customerId < 1 || !is_bool($body['isActive'] ?? null)) {
            api_reply(['error' => 'Pelanggan atau status akun tidak valid.'], 422);
        }
        $active = $body['isActive'] ? 1 : 0;
        $statement = $koneksi->prepare(
            "UPDATE users SET is_active = ? WHERE id = ? AND role = 'customer'"
        );
        $statement->bind_param('ii', $active, $customerId);
        $statement->execute();
        $updated = $statement->affected_rows > 0;
        $statement->close();
        if (!$updated) {
            $findCustomer = $koneksi->prepare(
                "SELECT id, is_active FROM users WHERE id = ? AND role = 'customer' LIMIT 1"
            );
            $findCustomer->bind_param('i', $customerId);
            $findCustomer->execute();
            $customer = $findCustomer->get_result()->fetch_assoc();
            $findCustomer->close();
            if (!$customer) {
                api_reply(['error' => 'Pelanggan tidak ditemukan.'], 404);
            }
        }
        commerce_log_activity(
            $koneksi,
            (int) $user['id'],
            'customer.status',
            'Mengubah status akun pelanggan #' . $customerId . ' menjadi ' .
                ($active ? 'aktif.' : 'nonaktif.')
        );
        api_reply(['ok' => true, 'isActive' => (bool) $active]);
    }
    if ($action === 'inventory-adjust') {
        api_require_user('admin');
        $variantId = filter_var($body['variantId'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($body['quantity'] ?? null, FILTER_VALIDATE_INT);
        $type = (string) ($body['type'] ?? '');
        $note = trim((string) ($body['note'] ?? ''));
        if ($variantId === false || $variantId < 1 ||
            $quantity === false || $quantity < 1 || $quantity > 99999 ||
            !in_array($type, ['in', 'out'], true) ||
            $note === '' || mb_strlen($note) > 255) {
            api_reply(['error' => 'Varian, jumlah, jenis perubahan, dan catatan stok harus valid.'], 422);
        }
        $koneksi->begin_transaction();
        try {
            $findVariant = $koneksi->prepare(
                'SELECT stock FROM product_variants WHERE id = ? FOR UPDATE'
            );
            $findVariant->bind_param('i', $variantId);
            $findVariant->execute();
            $variant = $findVariant->get_result()->fetch_assoc();
            $findVariant->close();
            if (!$variant) {
                throw new DomainException('Varian produk tidak ditemukan.', 404);
            }
            $before = (int) $variant['stock'];
            $after = $type === 'in' ? $before + $quantity : $before - $quantity;
            if ($after < 0 || $after > 999999) {
                throw new DomainException('Jumlah stok keluar melebihi stok tersedia.', 409);
            }
            $updateStock = $koneksi->prepare('UPDATE product_variants SET stock = ? WHERE id = ?');
            $updateStock->bind_param('ii', $after, $variantId);
            $updateStock->execute();
            $updateStock->close();
            $adminId = (int) $user['id'];
            $log = $koneksi->prepare(
                'INSERT INTO inventory_logs
                 (variant_id, user_id, type, quantity, stock_before, stock_after, note)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $log->bind_param('iisiiis', $variantId, $adminId, $type, $quantity, $before, $after, $note);
            $log->execute();
            $log->close();
            commerce_log_activity(
                $koneksi,
                $adminId,
                'inventory.' . $type,
                'Perubahan stok varian #' . $variantId . ': ' . $before . ' menjadi ' . $after . '.'
            );
            $koneksi->commit();
        } catch (Throwable $error) {
            $koneksi->rollback();
            throw $error;
        }
        api_reply(['ok' => true, 'stock' => $after]);
    }
    if ($action === 'variant-create') {
        api_require_user('admin');
        $productId = filter_var($body['productId'] ?? null, FILTER_VALIDATE_INT);
        $size = trim((string) ($body['size'] ?? ''));
        $color = trim((string) ($body['color'] ?? ''));
        $price = filter_var($body['price'] ?? null, FILTER_VALIDATE_INT);
        $stock = filter_var($body['stock'] ?? null, FILTER_VALIDATE_INT);
        if ($productId === false || $productId < 1 ||
            $size === '' || mb_strlen($size) > 20 ||
            $color === '' || mb_strlen($color) > 50 ||
            $price === false || $price < 1 ||
            $stock === false || $stock < 0 || $stock > 999999) {
            api_reply(['error' => 'Produk, ukuran, warna, harga, atau stok varian tidak valid.'], 422);
        }
        $koneksi->begin_transaction();
        try {
            $productStatement = $koneksi->prepare(
                'SELECT sku FROM products WHERE id = ? AND is_active = 1 FOR UPDATE'
            );
            $productStatement->bind_param('i', $productId);
            $productStatement->execute();
            $product = $productStatement->get_result()->fetch_assoc();
            $productStatement->close();
            if (!$product) {
                throw new DomainException('Produk tidak ditemukan atau tidak aktif.', 404);
            }
            $existingVariant = $koneksi->prepare(
                'SELECT id FROM product_variants
                 WHERE product_id = ? AND size = ? AND color = ? LIMIT 1'
            );
            $existingVariant->bind_param('iss', $productId, $size, $color);
            $existingVariant->execute();
            $duplicate = $existingVariant->get_result()->fetch_assoc();
            $existingVariant->close();
            if ($duplicate) {
                throw new DomainException('Varian ukuran dan warna tersebut sudah tersedia.', 409);
            }
            $sku = 'KS-V' . $productId . '-' . strtoupper(bin2hex(random_bytes(5)));
            $insertVariant = $koneksi->prepare(
                'INSERT INTO product_variants (product_id, size, color, sku, price, stock)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $insertVariant->bind_param('isssdi', $productId, $size, $color, $sku, $price, $stock);
            $insertVariant->execute();
            $variantId = (int) $koneksi->insert_id;
            $insertVariant->close();
            if ($stock > 0) {
                $adminId = (int) $user['id'];
                $note = 'Stok awal varian ukuran ' . $size . ' / ' . $color;
                $inventoryLog = $koneksi->prepare(
                    "INSERT INTO inventory_logs
                     (variant_id, user_id, type, quantity, stock_before, stock_after, note)
                     VALUES (?, ?, 'in', ?, 0, ?, ?)"
                );
                $inventoryLog->bind_param('iiiis', $variantId, $adminId, $stock, $stock, $note);
                $inventoryLog->execute();
                $inventoryLog->close();
            }
            commerce_log_activity(
                $koneksi,
                (int) $user['id'],
                'variant.create',
                'Menambahkan varian ' . $size . ' / ' . $color . ' untuk produk #' . $productId . '.'
            );
            $koneksi->commit();
        } catch (Throwable $error) {
            $koneksi->rollback();
            throw $error;
        }
        api_reply([
            'variant' => [
                'id' => $variantId,
                'sku' => $sku,
                'productId' => $productId,
                'size' => $size,
                'color' => $color,
                'price' => $price,
                'stock' => $stock,
            ],
        ], 201);
    }
    if ($action === 'brand') {
        api_require_user('admin');
        $name = trim((string) ($body['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 100) {
            api_reply(['error' => 'Nama merek wajib diisi dan maksimal 100 karakter.'], 422);
        }
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
        if ($slug === '') {
            api_reply(['error' => 'Nama merek tidak dapat dijadikan slug.'], 422);
        }
        $statement = $koneksi->prepare('INSERT INTO brands (name, slug, is_active) VALUES (?, ?, 1)');
        $statement->bind_param('ss', $name, $slug);
        try {
            $statement->execute();
        } catch (mysqli_sql_exception $error) {
            if ((int) $error->getCode() === 1062) {
                api_reply(['error' => 'Merek tersebut sudah terdaftar.'], 409);
            }
            throw $error;
        }
        $statement->close();
        commerce_log_activity($koneksi, (int) $user['id'], 'brand.create', 'Menambahkan merek ' . $name . '.');
        api_reply(['ok' => true], 201);
    }
    if ($action === 'brand-delete') {
        api_require_user('admin');
        $brandId = filter_var($body['id'] ?? null, FILTER_VALIDATE_INT);
        if ($brandId === false || $brandId < 1) {
            api_reply(['error' => 'Merek tidak valid.'], 422);
        }
        $statement = $koneksi->prepare('UPDATE brands SET is_active = 0 WHERE id = ? AND is_active = 1');
        $statement->bind_param('i', $brandId);
        $statement->execute();
        $updated = $statement->affected_rows > 0;
        $statement->close();
        if (!$updated) {
            api_reply(['error' => 'Merek tidak ditemukan atau sudah dihapus.'], 404);
        }
        commerce_log_activity(
            $koneksi,
            (int) $user['id'],
            'brand.disable',
            'Menonaktifkan merek #' . $brandId . '.'
        );
        api_reply(['ok' => true]);
    }
    if ($action === 'settings') {
        api_require_user('admin');
        $storeName = trim((string) ($body['storeName'] ?? ''));
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        $shippingCost = filter_var($body['shippingCost'] ?? null, FILTER_VALIDATE_INT);
        $bankName = trim((string) ($body['bankName'] ?? ''));
        $bankAccountNumber = trim((string) ($body['bankAccountNumber'] ?? ''));
        $bankAccountName = trim((string) ($body['bankAccountName'] ?? ''));
        if ($storeName === '' || mb_strlen($storeName) > 100 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120 ||
            $shippingCost === false || $shippingCost < 0 || $shippingCost > 10000000 ||
            $bankName === '' || mb_strlen($bankName) > 80 ||
            !preg_match('/^[A-Za-z0-9 -]{4,64}$/', $bankAccountNumber) ||
            $bankAccountName === '' || mb_strlen($bankAccountName) > 100) {
            api_reply(['error' => 'Informasi toko, ongkos kirim, atau rekening pembayaran tidak valid.'], 422);
        }
        $koneksi->begin_transaction();
        try {
            $statement = $koneksi->prepare(
                'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
            );
            $settingsToSave = [
                'store_name' => $storeName,
                'store_email' => $email,
                'flat_shipping_cost' => (string) $shippingCost,
                'bank_name' => $bankName,
                'bank_account_number' => $bankAccountNumber,
                'bank_account_name' => $bankAccountName,
            ];
            foreach ($settingsToSave as $key => $value) {
                $statement->bind_param('ss', $key, $value);
                $statement->execute();
            }
            $statement->close();
            commerce_log_activity(
                $koneksi,
                (int) $user['id'],
                'settings.update',
                'Memperbarui informasi toko, ongkos kirim, dan rekening pembayaran.'
            );
            $koneksi->commit();
        } catch (Throwable $error) {
            $koneksi->rollback();
            throw $error;
        }
        api_reply(['ok' => true]);
    }

    api_reply(['error' => 'Aksi tidak dikenal.'], 404);
} catch (DomainException $error) {
    api_reply(['error' => $error->getMessage()], $error->getCode() ?: 400);
} catch (mysqli_sql_exception $error) {
    error_log('KnightShop commerce API: ' . $error->getMessage());
    api_reply(['error' => 'Permintaan gagal karena database bermasalah.'], 500);
} catch (Throwable $error) {
    error_log('KnightShop commerce API: ' . $error->getMessage());
    api_reply(['error' => 'Permintaan tidak dapat diproses.'], 500);
}
