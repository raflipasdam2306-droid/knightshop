CREATE TABLE IF NOT EXISTS `login_attempts` (
  `attempt_key` char(64) NOT NULL,
  `failed_attempts` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
    ON UPDATE current_timestamp(),
  PRIMARY KEY (`attempt_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
  ('bank_name', 'Bank BCA'),
  ('bank_account_number', '1234567890'),
  ('bank_account_name', 'PT Toko Online Sepatu'),
  ('flat_shipping_cost', '20000')
ON DUPLICATE KEY UPDATE `setting_key` = VALUES(`setting_key`);

ALTER TABLE `orders`
  MODIFY `status` enum('pending','paid','processing','packed','shipped','completed','cancelled','failed')
    NOT NULL DEFAULT 'pending';

CREATE TABLE IF NOT EXISTS `order_status_histories` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `status` enum('pending','paid','processing','packed','shipped','completed','cancelled','failed') NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_order_status_history_order` (`order_id`),
  KEY `idx_order_status_history_user` (`user_id`),
  CONSTRAINT `fk_order_status_history_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_order_status_history_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `order_status_histories` (`order_id`, `status`, `note`, `created_at`)
SELECT o.`id`, o.`status`, 'Status terakhir sebelum pembaruan skema', o.`created_at`
FROM `orders` AS o
WHERE NOT EXISTS (
  SELECT 1 FROM `order_status_histories` AS h WHERE h.`order_id` = o.`id`
);
