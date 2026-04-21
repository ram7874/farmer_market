-- 4. Create deliveries table (run after 3)
CREATE TABLE `deliveries` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `order_id` INT(11) NOT NULL,
  `partner_name` ENUM('Dunzo', 'Shadowfax', 'Delhivery') NULL,
  `delivery_boy_name` VARCHAR(100) NOT NULL,
  `contact` VARCHAR(20) NOT NULL,
  `status` ENUM('assigned', 'picked', 'out_for_delivery', 'delivered', 'cancelled') DEFAULT 'assigned',
  `assigned_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order_id` (`order_id`),
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

