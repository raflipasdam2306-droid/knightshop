-- Import this file after selecting the database used by the KNIGHTSHOP app in phpMyAdmin.
CREATE TABLE IF NOT EXISTS `demo_product_ratings` (
    `product_id` int(10) UNSIGNED NOT NULL,
    `rating` decimal(2,1) NOT NULL,
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`product_id`),
    CONSTRAINT `fk_demo_product_ratings_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
    CONSTRAINT `chk_demo_product_ratings_rating` CHECK (`rating` >= 1.0 AND `rating` <= 5.0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;

INSERT INTO `brands` (`name`, `slug`, `logo`, `is_active`)
VALUES ('Knight Essentials', 'knight-essentials', NULL, 1)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `is_active` = 1;

INSERT INTO `products`
    (`category_id`, `brand_id`, `name`, `slug`, `sku`, `description`, `base_price`, `thumbnail`, `is_featured`, `is_active`)
VALUES
    (1, (SELECT `id` FROM `brands` WHERE `slug` = 'nike'), 'Nike Courtline Retro Mid', 'nike-courtline-retro-mid', 'NK-CRT-MID-01', 'Sneaker high-top bergaya retro dengan bantalan empuk untuk kegiatan sehari-hari.', 475000, 'assets/products/sneaker-court.jpg', 1, 1),
    (1, (SELECT `id` FROM `brands` WHERE `slug` = 'nike'), 'Nike Knit Air Everyday', 'nike-knit-air-everyday', 'NK-KNT-AIR-01', 'Sneaker ringan berbahan knit dengan sirkulasi udara nyaman.', 629000, 'assets/products/sneaker-knit.jpg', 1, 1),
    (1, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Streetcourt Sneaker Collection', 'streetcourt-sneaker-collection', 'KE-STREET-01', 'Sneaker kasual serbaguna dengan desain streetwear untuk penggunaan harian.', 549000, 'assets/products/commons-sneaker-01.jpg', 0, 1),
    (2, (SELECT `id` FROM `brands` WHERE `slug` = 'nike'), 'Nike Tempo Sprint Red', 'nike-tempo-sprint-red', 'NK-TEMPO-RED-01', 'Sepatu lari ringan dengan bantalan responsif untuk latihan jarak pendek dan menengah.', 899000, 'assets/products/commons-running-01.jpg', 1, 1),
    (2, (SELECT `id` FROM `brands` WHERE `slug` = 'nike'), 'Nike Air Road Cushion', 'nike-air-road-cushion', 'NK-AIR-ROAD-01', 'Sepatu road running dengan sol empuk dan upper berpori untuk latihan rutin.', 1099000, 'assets/products/commons-running-02.jpg', 1, 1),
    (3, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Oxford Captoe Brown', 'oxford-captoe-brown', 'KE-OXF-CAP-01', 'Sepatu oxford kulit warna cokelat dengan detail cap-toe untuk acara formal.', 729000, 'assets/products/formal-acorn.jpg', 1, 1),
    (3, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Oxford Wholecut Black', 'oxford-wholecut-black', 'KE-OXF-WHL-01', 'Sepatu wholecut hitam berpenampilan rapi untuk kerja dan acara resmi.', 1299000, 'assets/products/formal-wholecut.png', 1, 1),
    (3, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Oxford Classic Leather', 'oxford-classic-leather', 'KE-OXF-CLS-01', 'Sepatu formal kulit klasik dengan warna cokelat gelap dan sol kokoh.', 899000, 'assets/products/formal-oxford.jpg', 0, 1),
    (4, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Trail Hiker Boot', 'trail-hiker-boot', 'KE-TRAIL-BOOT-01', 'Boot outdoor dengan konstruksi kokoh untuk perjalanan dan aktivitas luar ruang.', 999000, 'assets/products/boot-hiking.jpg', 1, 1),
    (4, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Leather Lace-up Boot', 'leather-lace-up-boot', 'KE-LACE-BOOT-01', 'Boot kulit bertali dengan tampilan kasual dan sol tebal yang stabil.', 1199000, 'assets/products/boot-tie.jpg', 1, 1),
    (4, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Combat Boot Black', 'combat-boot-black', 'KE-COMBAT-BLK-01', 'Boot hitam bergaya combat dengan material kuat untuk pemakaian harian.', 1299000, 'assets/products/boot-cc0.jpg', 0, 1),
    (1, (SELECT `id` FROM `brands` WHERE `slug` = 'nike'), 'Nike City Court Low', 'nike-city-court-low', 'NK-CITY-LOW-01', 'Sneaker low-top bergaya court dengan bantalan nyaman untuk aktivitas harian.', 499000, 'assets/products/commons-sneaker-02.jpg', 1, 1),
    (1, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Knight Knit Street', 'knight-knit-street', 'KE-KNIT-STREET-01', 'Sneaker knit ringan dengan tampilan modern untuk jalan-jalan dan kegiatan santai.', 579000, 'assets/products/commons-sneaker-03.jpg', 1, 1),
    (2, (SELECT `id` FROM `brands` WHERE `slug` = 'nike'), 'Nike RoadFlex Runner', 'nike-roadflex-runner', 'NK-ROADFLEX-01', 'Sepatu lari dengan upper berpori dan bantalan empuk untuk latihan rutin.', 999000, 'assets/products/commons-running-03.jpg', 1, 1),
    (2, (SELECT `id` FROM `brands` WHERE `slug` = 'nike'), 'Nike Tempo Air Run', 'nike-tempo-air-run', 'NK-TEMPO-AIR-01', 'Sepatu lari ringan dengan desain sporty untuk latihan jarak pendek dan menengah.', 949000, 'assets/products/commons-running-04.png', 1, 1),
    (3, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Oxford Heritage Brown', 'oxford-heritage-brown', 'KE-OXF-HER-01', 'Oxford cokelat klasik dengan detail rapi untuk kerja maupun acara formal.', 799000, 'assets/products/commons-formal-01.jpg', 1, 1),
    (3, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Oxford Executive Black', 'oxford-executive-black', 'KE-OXF-EXE-01', 'Oxford hitam berpenampilan elegan dengan siluet ramping untuk acara resmi.', 1399000, 'assets/products/commons-formal-02.jpg', 1, 1),
    (4, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'TrailGuard Outdoor Boot', 'trailguard-outdoor-boot', 'KE-TRAILGUARD-01', 'Boot outdoor bertali dengan sol kokoh untuk perjalanan dan aktivitas luar ruang.', 1099000, 'assets/products/commons-boot-01.jpg', 1, 1),
    (4, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Urban Trek Lace Boot', 'urban-trek-lace-boot', 'KE-URBAN-TREK-01', 'Boot kasual bertali dengan desain serbaguna dan sol tebal yang stabil.', 1249000, 'assets/products/commons-boot-06.jpg', 1, 1),
    (1, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Knight UrbanFlex Sneaker', 'knight-urbanflex-sneaker', 'KE-URBANFLEX-01', 'Sneaker ringan dengan desain urban dan bantalan empuk untuk kegiatan sehari-hari.', 479000, 'assets/products/commons-sneaker-07.jpg', 1, 1),
    (1, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Knight Court Street', 'knight-court-street', 'KE-COURT-STREET-01', 'Sneaker gaya court dengan tampilan kasual yang mudah dipadukan.', 549000, 'assets/products/commons-sneaker-04.jpg', 1, 1),
    (2, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Knight RunActive Lite', 'knight-runactive-lite', 'KE-RUNACTIVE-01', 'Sepatu lari ringan dengan upper berpori untuk latihan rutin dan jogging.', 899000, 'assets/products/commons-running-05.jpg', 1, 1),
    (2, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Knight PaceCloud Runner', 'knight-pacecloud-runner', 'KE-PACECLOUD-01', 'Sepatu lari dengan bantalan empuk dan sol stabil untuk jarak menengah.', 1099000, 'assets/products/commons-running-06.jpg', 1, 1),
    (3, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Knight Office Derby', 'knight-office-derby', 'KE-OFFICE-DERBY-01', 'Sepatu derby klasik untuk kerja, acara resmi, dan penampilan harian yang rapi.', 849000, 'assets/products/commons-formal-07.jpg', 1, 1),
    (3, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Knight Oxford Luxe', 'knight-oxford-luxe', 'KE-OXFORD-LUXE-01', 'Oxford hitam dengan siluet elegan untuk acara formal dan kebutuhan kantor.', 1499000, 'assets/products/commons-formal-04.jpg', 1, 1),
    (4, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Knight TrailGuard Pro', 'knight-trailguard-pro', 'KE-TRAILGUARD-PRO-01', 'Boot hiking bertali dengan konstruksi kokoh untuk aktivitas luar ruang.', 1099000, 'assets/products/commons-boot-03.jpg', 1, 1),
    (4, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Knight Chelsea Heritage', 'knight-chelsea-heritage', 'KE-CHELSEA-HER-01', 'Boot kulit bergaya heritage dengan desain serbaguna untuk tampilan kasual.', 1349000, 'assets/products/commons-boot-04.jpg', 1, 1),
    (1, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Knight Heritage High-Top', 'knight-heritage-high-top', 'KE-HERITAGE-HIGHTOP-01', 'Sneaker high-top bergaya klasik dengan bantalan nyaman untuk aktivitas harian.', 619000, 'assets/products/commons-sneaker-05.jpg', 1, 1),
    (1, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Knight Everyday Mesh Sneaker', 'knight-everyday-mesh-sneaker', 'KE-EVERYDAY-MESH-01', 'Sneaker mesh ringan dengan sirkulasi udara baik untuk dipakai sepanjang hari.', 519000, 'assets/products/commons-sneaker-06.jpg', 1, 1),
    (2, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Knight Endurance Trail Runner', 'knight-endurance-trail-runner', 'KE-ENDURANCE-TRAIL-01', 'Sepatu trail running dengan sol bergrip untuk latihan dan jalur luar ruang.', 1249000, 'assets/products/commons-running-07.jpg', 1, 1),
    (2, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Knight SprintLite Race', 'knight-sprintlite-race', 'KE-SPRINTLITE-RACE-01', 'Sepatu lari ringan dengan bantalan responsif untuk latihan cepat dan lomba.', 1159000, 'assets/products/running-black.jpg', 1, 1),
    (3, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Knight Derby Cap-Toe', 'knight-derby-cap-toe', 'KE-DERBY-CAPTOE-01', 'Sepatu derby cap-toe bergaya klasik untuk kerja dan acara resmi.', 1099000, 'assets/products/commons-formal-05.jpg', 1, 1),
    (3, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Knight Executive Wholecut', 'knight-executive-wholecut', 'KE-EXEC-WHOLECUT-01', 'Sepatu wholecut hitam berpenampilan minimalis untuk acara formal.', 1799000, 'assets/products/commons-formal-06.jpg', 1, 1),
    (4, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Knight Alpine Trek Boot', 'knight-alpine-trek-boot', 'KE-ALPINE-TREK-01', 'Boot hiking bertali dengan sol tebal untuk perjalanan dan aktivitas outdoor.', 1399000, 'assets/products/boot-leather.jpg', 1, 1),
    (4, (SELECT `id` FROM `brands` WHERE `slug` = 'knight-essentials'), 'Knight Ranger Combat Boot', 'knight-ranger-combat-boot', 'KE-RANGER-COMBAT-01', 'Boot combat bertali dengan tampilan tegas untuk penggunaan kasual.', 1499000, 'assets/products/commons-boot-05.jpeg', 1, 1)
ON DUPLICATE KEY UPDATE
    `category_id` = VALUES(`category_id`),
    `brand_id` = VALUES(`brand_id`),
    `name` = VALUES(`name`),
    `sku` = VALUES(`sku`),
    `description` = VALUES(`description`),
    `base_price` = VALUES(`base_price`),
    `thumbnail` = VALUES(`thumbnail`),
    `is_featured` = VALUES(`is_featured`),
    `is_active` = VALUES(`is_active`);

UPDATE `products`
SET `thumbnail` = 'assets/products/canvas-vans.jpg'
WHERE `slug` = 'ventela-public-low-black-natural';

UPDATE `products`
SET `thumbnail` = 'assets/products/running-red.jpg'
WHERE `slug` = 'nike-air-zoom-pegasus-40';

INSERT INTO `product_variants` (`product_id`, `size`, `color`, `sku`, `price`, `stock`)
VALUES
    ((SELECT `id` FROM `products` WHERE `slug` = 'nike-courtline-retro-mid'), '40', 'Hitam Merah', 'NK-CRT-MID-40', 475000, 14),
    ((SELECT `id` FROM `products` WHERE `slug` = 'nike-knit-air-everyday'), '40', 'Putih Oranye', 'NK-KNT-AIR-40', 629000, 18),
    ((SELECT `id` FROM `products` WHERE `slug` = 'streetcourt-sneaker-collection'), '40', 'Hitam Putih', 'KE-STREET-40', 549000, 12),
    ((SELECT `id` FROM `products` WHERE `slug` = 'nike-tempo-sprint-red'), '41', 'Merah', 'NK-TEMPO-RED-41', 899000, 16),
    ((SELECT `id` FROM `products` WHERE `slug` = 'nike-air-road-cushion'), '41', 'Putih Hitam', 'NK-AIR-ROAD-41', 1099000, 11),
    ((SELECT `id` FROM `products` WHERE `slug` = 'oxford-captoe-brown'), '42', 'Cokelat', 'KE-OXF-CAP-42', 729000, 9),
    ((SELECT `id` FROM `products` WHERE `slug` = 'oxford-wholecut-black'), '42', 'Hitam', 'KE-OXF-WHL-42', 1299000, 7),
    ((SELECT `id` FROM `products` WHERE `slug` = 'oxford-classic-leather'), '42', 'Cokelat Gelap', 'KE-OXF-CLS-42', 899000, 10),
    ((SELECT `id` FROM `products` WHERE `slug` = 'trail-hiker-boot'), '42', 'Cokelat', 'KE-TRAIL-42', 999000, 8),
    ((SELECT `id` FROM `products` WHERE `slug` = 'leather-lace-up-boot'), '42', 'Cokelat Tua', 'KE-LACE-42', 1199000, 6),
    ((SELECT `id` FROM `products` WHERE `slug` = 'combat-boot-black'), '42', 'Hitam', 'KE-COMBAT-42', 1299000, 5),
    ((SELECT `id` FROM `products` WHERE `slug` = 'nike-city-court-low'), '40', 'Putih Hitam', 'NK-CITY-LOW-40', 499000, 15),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-knit-street'), '40', 'Putih Abu-abu', 'KE-KNIT-STREET-40', 579000, 13),
    ((SELECT `id` FROM `products` WHERE `slug` = 'nike-roadflex-runner'), '41', 'Hitam Putih', 'NK-ROADFLEX-41', 999000, 12),
    ((SELECT `id` FROM `products` WHERE `slug` = 'nike-tempo-air-run'), '41', 'Merah Putih', 'NK-TEMPO-AIR-41', 949000, 14),
    ((SELECT `id` FROM `products` WHERE `slug` = 'oxford-heritage-brown'), '42', 'Cokelat', 'KE-OXF-HER-42', 799000, 9),
    ((SELECT `id` FROM `products` WHERE `slug` = 'oxford-executive-black'), '42', 'Hitam', 'KE-OXF-EXE-42', 1399000, 7),
    ((SELECT `id` FROM `products` WHERE `slug` = 'trailguard-outdoor-boot'), '42', 'Cokelat', 'KE-TRAILGUARD-42', 1099000, 8),
    ((SELECT `id` FROM `products` WHERE `slug` = 'urban-trek-lace-boot'), '42', 'Cokelat Tua', 'KE-URBAN-TREK-42', 1249000, 6),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-urbanflex-sneaker'), '40', 'Putih Abu-abu', 'KE-URBANFLEX-40', 479000, 18),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-court-street'), '41', 'Hitam Putih', 'KE-COURT-STREET-41', 549000, 15),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-runactive-lite'), '41', 'Merah Putih', 'KE-RUNACTIVE-41', 899000, 14),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-pacecloud-runner'), '42', 'Hitam', 'KE-PACECLOUD-42', 1099000, 12),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-office-derby'), '42', 'Cokelat', 'KE-OFFICE-DERBY-42', 849000, 10),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-oxford-luxe'), '42', 'Hitam', 'KE-OXFORD-LUXE-42', 1499000, 8),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-trailguard-pro'), '43', 'Cokelat', 'KE-TRAILGUARD-PRO-43', 1099000, 9),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-chelsea-heritage'), '42', 'Cokelat Tua', 'KE-CHELSEA-HER-42', 1349000, 7),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-heritage-high-top'), '41', 'Hitam Putih', 'KE-HERITAGE-HIGHTOP-41', 619000, 11),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-everyday-mesh-sneaker'), '40', 'Abu-abu', 'KE-EVERYDAY-MESH-40', 519000, 17),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-endurance-trail-runner'), '42', 'Hitam', 'KE-ENDURANCE-TRAIL-42', 1249000, 9),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-sprintlite-race'), '41', 'Merah Hitam', 'KE-SPRINTLITE-RACE-41', 1159000, 12),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-derby-cap-toe'), '42', 'Cokelat', 'KE-DERBY-CAPTOE-42', 1099000, 8),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-executive-wholecut'), '42', 'Hitam', 'KE-EXEC-WHOLECUT-42', 1799000, 6),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-alpine-trek-boot'), '43', 'Cokelat', 'KE-ALPINE-TREK-43', 1399000, 8),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-ranger-combat-boot'), '42', 'Hitam', 'KE-RANGER-COMBAT-42', 1499000, 7)
ON DUPLICATE KEY UPDATE
    `product_id` = VALUES(`product_id`),
    `size` = VALUES(`size`),
    `color` = VALUES(`color`),
    `price` = VALUES(`price`),
    `stock` = VALUES(`stock`);

INSERT INTO `demo_product_ratings` (`product_id`, `rating`)
VALUES
    ((SELECT `id` FROM `products` WHERE `slug` = 'ventela-public-low-black-natural'), 4.7),
    ((SELECT `id` FROM `products` WHERE `slug` = 'nike-air-zoom-pegasus-40'), 4.9),
    ((SELECT `id` FROM `products` WHERE `slug` = 'nike-courtline-retro-mid'), 4.8),
    ((SELECT `id` FROM `products` WHERE `slug` = 'nike-knit-air-everyday'), 4.6),
    ((SELECT `id` FROM `products` WHERE `slug` = 'streetcourt-sneaker-collection'), 4.5),
    ((SELECT `id` FROM `products` WHERE `slug` = 'nike-tempo-sprint-red'), 4.7),
    ((SELECT `id` FROM `products` WHERE `slug` = 'nike-air-road-cushion'), 4.8),
    ((SELECT `id` FROM `products` WHERE `slug` = 'oxford-captoe-brown'), 4.7),
    ((SELECT `id` FROM `products` WHERE `slug` = 'oxford-wholecut-black'), 4.9),
    ((SELECT `id` FROM `products` WHERE `slug` = 'oxford-classic-leather'), 4.6),
    ((SELECT `id` FROM `products` WHERE `slug` = 'trail-hiker-boot'), 4.8),
    ((SELECT `id` FROM `products` WHERE `slug` = 'leather-lace-up-boot'), 4.7),
    ((SELECT `id` FROM `products` WHERE `slug` = 'combat-boot-black'), 4.6),
    ((SELECT `id` FROM `products` WHERE `slug` = 'nike-city-court-low'), 4.8),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-knit-street'), 4.5),
    ((SELECT `id` FROM `products` WHERE `slug` = 'nike-roadflex-runner'), 4.9),
    ((SELECT `id` FROM `products` WHERE `slug` = 'nike-tempo-air-run'), 4.7),
    ((SELECT `id` FROM `products` WHERE `slug` = 'oxford-heritage-brown'), 4.8),
    ((SELECT `id` FROM `products` WHERE `slug` = 'oxford-executive-black'), 4.9),
    ((SELECT `id` FROM `products` WHERE `slug` = 'trailguard-outdoor-boot'), 4.9),
    ((SELECT `id` FROM `products` WHERE `slug` = 'urban-trek-lace-boot'), 4.7),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-urbanflex-sneaker'), 4.2),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-court-street'), 4.4),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-runactive-lite'), 4.3),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-pacecloud-runner'), 4.7),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-office-derby'), 4.5),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-oxford-luxe'), 4.8),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-trailguard-pro'), 4.6),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-chelsea-heritage'), 4.9),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-heritage-high-top'), 4.5),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-everyday-mesh-sneaker'), 4.6),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-endurance-trail-runner'), 4.7),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-sprintlite-race'), 4.4),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-derby-cap-toe'), 4.3),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-executive-wholecut'), 4.8),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-alpine-trek-boot'), 4.6),
    ((SELECT `id` FROM `products` WHERE `slug` = 'knight-ranger-combat-boot'), 4.2)
ON DUPLICATE KEY UPDATE `rating` = VALUES(`rating`);

COMMIT;
