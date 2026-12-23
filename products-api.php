<?php
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    require_once __DIR__ . '/api-common.php';
    api_require_user('admin');
    $body = api_body();
    $name = trim((string) ($body['name'] ?? ''));
    $category = trim((string) ($body['category'] ?? ''));
    $description = trim((string) ($body['description'] ?? ''));
    $image = trim((string) ($body['image'] ?? 'assets/products/image-unavailable.svg'));
    $size = trim((string) ($body['size'] ?? 'Umum'));
    $color = trim((string) ($body['color'] ?? 'Default'));
    $price = filter_var($body['price'] ?? null, FILTER_VALIDATE_INT);
    $stock = filter_var($body['stock'] ?? null, FILTER_VALIDATE_INT);

    if ($name === '' || mb_strlen($name) > 150 || $description === '' ||
        mb_strlen($description) > 500 || $category === '' ||
        $size === '' || mb_strlen($size) > 20 || $color === '' || mb_strlen($color) > 50 ||
        $price === false || $price < 1 || $stock === false || $stock < 1 || $stock > 9999 ||
        $image === '' || mb_strlen($image) > 255) {
        api_reply(['error' => 'Periksa kembali nama, kategori, harga, stok, gambar, dan deskripsi produk.'], 422);
    }
    $imageUrl = filter_var($image, FILTER_VALIDATE_URL);
    $imageScheme = parse_url($image, PHP_URL_SCHEME);
    $validRelativeImage = $imageScheme === null &&
        preg_match('#^[a-zA-Z0-9_-][a-zA-Z0-9_./-]*$#', $image) &&
        strpos($image, '..') === false;
    if (($imageScheme !== null && (!$imageUrl ||
            !in_array(strtolower((string) $imageScheme), ['http', 'https'], true))) ||
        ($imageScheme === null && !$validRelativeImage)) {
        api_reply(['error' => 'URL atau lokasi gambar tidak valid.'], 422);
    }

    $transactionStarted = false;
    try {
        $categoryStatement = $koneksi->prepare(
            'SELECT id FROM categories WHERE name = ? AND is_active = 1 LIMIT 1'
        );
        $categoryStatement->bind_param('s', $category);
        $categoryStatement->execute();
        $categoryRow = $categoryStatement->get_result()->fetch_assoc();
        $categoryStatement->close();
        if (!$categoryRow) {
            api_reply(['error' => 'Kategori tidak ditemukan atau tidak aktif.'], 422);
        }

        $brandResult = $koneksi->query('SELECT id FROM brands WHERE is_active = 1 ORDER BY id LIMIT 1');
        $brandRow = $brandResult->fetch_assoc();
        if (!$brandRow) {
            api_reply(['error' => 'Tambahkan minimal satu merek sebelum membuat produk.'], 409);
        }

        $slugBase = strtolower((string) iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name));
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $slugBase), '-');
        if ($slug === '') {
            $slug = 'produk';
        }
        $slug .= '-' . bin2hex(random_bytes(3));
        $sku = 'KS-' . strtoupper(bin2hex(random_bytes(5)));
        $koneksi->begin_transaction();
        $transactionStarted = true;
        $productStatement = $koneksi->prepare(
            'INSERT INTO products
                (category_id, brand_id, name, slug, sku, description, base_price, thumbnail, is_featured, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, 1)'
        );
        $categoryId = (int) $categoryRow['id'];
        $brandId = (int) $brandRow['id'];
        $productStatement->bind_param(
            'iissssds',
            $categoryId,
            $brandId,
            $name,
            $slug,
            $sku,
            $description,
            $price,
            $image
        );
        $productStatement->execute();
        $productId = (int) $koneksi->insert_id;
        $productStatement->close();

        $variantStatement = $koneksi->prepare(
            'INSERT INTO product_variants (product_id, size, color, sku, price, stock)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $variantStatement->bind_param('isssdi', $productId, $size, $color, $sku, $price, $stock);
        $variantStatement->execute();
        $variantId = (int) $koneksi->insert_id;
        $variantStatement->close();
        $inventoryStatement = $koneksi->prepare(
            "INSERT INTO inventory_logs
                (variant_id, user_id, type, quantity, stock_before, stock_after, note)
             VALUES (?, ?, 'in', ?, 0, ?, 'Stok awal produk')"
        );
        $adminId = (int) $_SESSION['knightshop_user']['id'];
        $inventoryStatement->bind_param('iiii', $variantId, $adminId, $stock, $stock);
        $inventoryStatement->execute();
        $inventoryStatement->close();
        $koneksi->commit();
        api_reply([
            'product' => [
                'id' => $productId,
                'name' => $name,
                'category' => $category,
                'price' => $price,
                'rating' => 0,
                'ratingSource' => 'none',
                'reviewCount' => 0,
                'isFeatured' => false,
                'stock' => $stock,
                'variants' => [[
                    'id' => $variantId,
                    'size' => $size,
                    'color' => $color,
                    'price' => $price,
                    'stock' => $stock,
                ]],
                'image' => $image,
                'description' => $description,
            ],
        ], 201);
    } catch (mysqli_sql_exception $error) {
        if ($transactionStarted) {
            $koneksi->rollback();
        }
        error_log('KnightShop product API: ' . $error->getMessage());
        api_reply(['error' => 'Produk gagal disimpan ke database.'], 500);
    } catch (Throwable $error) {
        if ($transactionStarted) {
            $koneksi->rollback();
        }
        error_log('KnightShop product API: ' . $error->getMessage());
        api_reply(['error' => 'Produk gagal disimpan ke database.'], 500);
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET, POST');
    http_response_code(405);
    echo json_encode(['error' => 'Metode permintaan tidak didukung.'], JSON_UNESCAPED_UNICODE);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    require_once __DIR__ . '/koneksi.php';

    $demoRatingSelect = 'NULL AS demo_rating';
    $demoRatingTable = mysqli_query(
        $koneksi,
        "SELECT 1
         FROM information_schema.tables
         WHERE table_schema = DATABASE()
           AND table_name = 'demo_product_ratings'
         LIMIT 1"
    );
    if (mysqli_num_rows($demoRatingTable) > 0) {
        $demoRatingSelect = '(SELECT d.rating
             FROM demo_product_ratings AS d
             WHERE d.product_id = p.id) AS demo_rating';
    }

    $sql = "
        SELECT
            p.id,
            p.name,
            c.name AS category,
            p.base_price AS price,
            p.is_featured AS is_featured,
            (SELECT AVG(r.rating)
             FROM reviews AS r
             WHERE r.product_id = p.id AND r.is_approved = 1) AS customer_rating,
            (SELECT COUNT(*)
             FROM reviews AS r
             WHERE r.product_id = p.id AND r.is_approved = 1) AS review_count,
            {$demoRatingSelect},
            COALESCE(
                (SELECT SUM(v.stock)
                 FROM product_variants AS v
                 WHERE v.product_id = p.id),
                0
            ) AS stock,
            COALESCE(
                NULLIF(p.thumbnail, ''),
                (SELECT i.image_path
                 FROM product_images AS i
                 WHERE i.product_id = p.id
                 ORDER BY i.sort_order, i.id
                 LIMIT 1),
                'assets/products/image-unavailable.svg'
            ) AS image,
            COALESCE(p.description, '') AS description
        FROM products AS p
        INNER JOIN categories AS c ON c.id = p.category_id
        WHERE p.is_active = 1 AND c.is_active = 1
        ORDER BY p.is_featured DESC, p.id ASC
    ";

    $result = mysqli_query($koneksi, $sql);
    $products = [];
    $variantStatement = $koneksi->prepare(
        'SELECT id, size, color, price, stock
         FROM product_variants WHERE product_id = ? ORDER BY size, color, id'
    );
    $imageCredits = [
        'assets/products/canvas-vans.jpg' => [
            'Ilustrasi: Verducho (CC BY-SA 4.0)',
            'https://commons.wikimedia.org/wiki/File:Vans%2BNeoplasticismo.jpg',
        ],
        'assets/products/sneaker-knit.jpg' => ['Unsplash', 'https://unsplash.com/'],
        'assets/products/sneaker-court.jpg' => ['Unsplash', 'https://unsplash.com/'],
        'assets/products/boot-leather.jpg' => ['Unsplash', 'https://unsplash.com/'],
        'assets/products/sneakers.jpg' => ['Unsplash', 'https://unsplash.com/'],
        'assets/products/running-red.jpg' => ['Unsplash', 'https://unsplash.com/'],
        'assets/products/running-black.jpg' => ['Unsplash', 'https://unsplash.com/'],
        'assets/products/formal-oxford.jpg' => ['Unsplash', 'https://unsplash.com/'],
        'assets/products/formal-acorn.jpg' => [
            'ASuitableWardrobe (CC BY 3.0)',
            'https://commons.wikimedia.org/wiki/File:Acorn_captoes_side.JPG',
        ],
        'assets/products/formal-wholecut.png' => [
            'Maximilian Kremer (CC BY 4.0)',
            'https://commons.wikimedia.org/wiki/File:Black_Wholecut_Oxfords.png',
        ],
        'assets/products/boot-hiking.jpg' => ['Unsplash', 'https://unsplash.com/'],
        'assets/products/boot-tie.jpg' => ['Unsplash', 'https://unsplash.com/'],
        'assets/products/boot-cc0.jpg' => [
            'W. Carter (CC0)',
            'https://commons.wikimedia.org/wiki/File:Boots_of_a_man.jpg',
        ],
        'assets/products/commons-sneaker-01.jpg' => [
            'Aklar1 (CC BY-SA 4.0)',
            'https://commons.wikimedia.org/wiki/File:-01_sneakers.jpg',
        ],
        'assets/products/commons-sneaker-02.jpg' => [
            'Smithsonian Institute (CC0)',
            'https://commons.wikimedia.org/wiki/File:1985_Air_Jordan_1s.jpg',
        ],
        'assets/products/commons-sneaker-03.jpg' => [
            'Sherwin (CC BY-SA 4.0)',
            'https://commons.wikimedia.org/wiki/File:A_pair_of_Lee_Cooper_sneakers.jpg',
        ],
        'assets/products/commons-sneaker-04.jpg' => [
            'Zac allan (CC BY 2.0)',
            'https://commons.wikimedia.org/wiki/File:Adidas_Tamai_women_training_shoes.jpg',
        ],
        'assets/products/commons-sneaker-05.jpg' => [
            'Julia P (CC BY-SA 2.0)',
            'https://commons.wikimedia.org/wiki/File:Adidas_trainers_-_Flickr_-_autumn_bliss.jpg',
        ],
        'assets/products/commons-sneaker-06.jpg' => [
            'Clariter1990 (CC0)',
            'https://commons.wikimedia.org/wiki/File:Ash_and_orange_sneakers.jpg',
        ],
        'assets/products/commons-sneaker-07.jpg' => [
            'LeDroider (CC0)',
            'https://commons.wikimedia.org/wiki/File:Adidas_Campus_00s.jpg',
        ],
        'assets/products/commons-running-01.jpg' => [
            'Petar Milošević (CC BY-SA 4.0)',
            'https://commons.wikimedia.org/wiki/File:Brooks_Ghost_14_GTX.jpg',
        ],
        'assets/products/commons-running-02.jpg' => [
            'Mimimccraney (CC0)',
            'https://commons.wikimedia.org/wiki/File:Hoka_Running_Shoe.jpg',
        ],
        'assets/products/commons-running-03.jpg' => [
            'Tiia Monto (CC BY-SA 4.0)',
            'https://commons.wikimedia.org/wiki/File:Merrell_All_Out_Crush_Light.jpg',
        ],
        'assets/products/commons-running-04.png' => [
            'Tiia Monto (CC BY-SA 4.0)',
            'https://commons.wikimedia.org/wiki/File:Merrell_Vapor_Glove_3_shoes.png',
        ],
        'assets/products/commons-running-05.jpg' => [
            'Petar Milošević (CC BY-SA 4.0)',
            'https://commons.wikimedia.org/wiki/File:Mizuno_Wave_Ibuki_2.jpg',
        ],
        'assets/products/commons-running-06.jpg' => [
            'slgckgc (CC BY 2.0)',
            'https://commons.wikimedia.org/wiki/File:New_Balance_1225_Running_Shoes.jpg',
        ],
        'assets/products/commons-running-07.jpg' => [
            'Aw1805 (CC BY-SA 4.0)',
            'https://commons.wikimedia.org/wiki/File:On_Cloud_Running_Shoes.jpg',
        ],
        'assets/products/commons-formal-01.jpg' => [
            'Andy Li (CC0)',
            'https://commons.wikimedia.org/wiki/File:Calzoleria_Toscana_shoes.jpg',
        ],
        'assets/products/commons-formal-02.jpg' => [
            'Daniel Case (CC BY-SA 2.5)',
            'https://commons.wikimedia.org/wiki/File:Dress_shoes.jpg',
        ],
        'assets/products/commons-formal-03.png' => [
            'Tim Keding (CC BY-SA 3.0)',
            'https://commons.wikimedia.org/wiki/File:Loafer_Schuh.png',
        ],
        'assets/products/commons-formal-04.jpg' => [
            'Robert Sheie (CC BY 2.0)',
            'https://commons.wikimedia.org/wiki/File:Presidio_Loafer.jpg',
        ],
        'assets/products/commons-formal-05.jpg' => [
            'Cici water (CC BY-SA 4.0)',
            'https://commons.wikimedia.org/wiki/File:Pair_of_Black_Dress_Shoes1.jpg',
        ],
        'assets/products/commons-formal-06.jpg' => [
            'Cici water (CC BY-SA 4.0)',
            'https://commons.wikimedia.org/wiki/File:Pair_of_Red_Dress_Shoes1.jpg',
        ],
        'assets/products/commons-formal-07.jpg' => [
            'Normal Phobic (CC BY-SA 2.5)',
            'https://commons.wikimedia.org/wiki/File:A_pair_of_Blue_branded_black_loafers.JPG',
        ],
        'assets/products/commons-boot-01.jpg' => [
            'Free open sources aholaS (CC BY 4.0)',
            'https://commons.wikimedia.org/wiki/File:78_chelsea_boots.jpg',
        ],
        'assets/products/commons-boot-02.jpg' => [
            'Goose Green Photography (CC0)',
            'https://commons.wikimedia.org/wiki/File:A_knot_on_a_winter_boot.jpg',
        ],
        'assets/products/commons-boot-03.jpg' => [
            'Robbie Sproule (CC BY 2.0)',
            'https://commons.wikimedia.org/wiki/File:Boot_(32790039166).jpg',
        ],
        'assets/products/commons-boot-04.jpg' => [
            'Grreeshhma (CC BY-SA 4.0)',
            'https://commons.wikimedia.org/wiki/File:Boots(casual_boots).jpg',
        ],
        'assets/products/commons-boot-05.jpeg' => [
            'Mishimishimishi (Public domain)',
            'https://commons.wikimedia.org/wiki/File:Doc_Martens_Boots_-_Coralie_-_from_2013.jpeg',
        ],
        'assets/products/commons-boot-06.jpg' => [
            'Armémuseum (CC BY 4.0)',
            'https://commons.wikimedia.org/wiki/File:AM.016329_k%C3%A4nga_fm1954.jpg',
        ],
    ];

    while ($row = mysqli_fetch_assoc($result)) {
        $imageCredit = $imageCredits[$row['image']] ?? null;
        $customerRating = $row['customer_rating'] === null ? null : (float) $row['customer_rating'];
        $demoRating = $row['demo_rating'] === null ? null : (float) $row['demo_rating'];
        $productId = (int) $row['id'];
        $variantStatement->bind_param('i', $productId);
        $variantStatement->execute();
        $variantResult = $variantStatement->get_result();
        $variants = [];
        while ($variant = $variantResult->fetch_assoc()) {
            $variants[] = [
                'id' => (int) $variant['id'],
                'size' => $variant['size'],
                'color' => $variant['color'],
                'price' => (float) $variant['price'],
                'stock' => (int) $variant['stock'],
            ];
        }
        $products[] = [
            'id' => $productId,
            'name' => $row['name'],
            'category' => $row['category'],
            'price' => (float) $row['price'],
            'rating' => $customerRating ?? $demoRating ?? 0,
            'ratingSource' => $customerRating !== null ? 'customer' : ($demoRating !== null ? 'demo' : 'none'),
            'reviewCount' => (int) $row['review_count'],
            'isFeatured' => (bool) $row['is_featured'],
            'stock' => (int) $row['stock'],
            'variants' => $variants,
            'image' => $row['image'],
            'description' => $row['description'],
            'imageCredit' => $imageCredit[0] ?? '',
            'imageSource' => $imageCredit[1] ?? '',
        ];
    }
    $variantStatement->close();

    echo json_encode($products, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (mysqli_sql_exception $error) {
    error_log('KnightShop product API: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode([
        'error' => 'Katalog gagal dimuat. Periksa koneksi MySQL dan pastikan skema knightshop.sql sudah diimpor.',
    ], JSON_UNESCAPED_UNICODE);
}
