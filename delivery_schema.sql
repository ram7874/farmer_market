-- Delivery Management System - Database Schema Updates
-- Run this in phpMyAdmin for farmers_market database

-- 1. Update orders table: Add farmer_id, delivery_id, expand status enum
ALTER TABLE `orders` 
ADD COLUMN `farmer_id` INT(11) NULL AFTER `user_id`,
ADD COLUMN `delivery_id` INT(11) NULL AFTER `farmer_id`,
ADD COLUMN `product_id` INT(11) NULL AFTER `delivery_id`;  -- For simple tracking

-- Update status enum to support full workflow
ALTER TABLE `orders` MODIFY COLUMN `status` ENUM(
    'Pending',      -- New order, waiting farmer
    'Accepted',     -- Farmer accepted
    'Rejected',     -- Farmer rejected  
    'Picked',       -- Delivery picked from farmer
    'Out_for_Delivery',  -- On the way
    'Delivered'     -- Completed
) DEFAULT 'Pending';

-- Add indexes and foreign keys
ALTER TABLE `orders` 
ADD INDEX `idx_farmer_id` (`farmer_id`),
ADD INDEX `idx_delivery_id` (`delivery_id`),
ADD INDEX `idx_status` (`status`),
ADD FOREIGN KEY (`farmer_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
ADD FOREIGN KEY (`delivery_id`) REFERENCES `deliveries`(`id`) ON DELETE SET NULL;

-- 2. Create deliveries table
CREATE TABLE `deliveries` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `order_id` INT(11) NOT NULL,
    `delivery_boy_name` VARCHAR(100) NOT NULL,
    `contact` VARCHAR(20) NOT NULL,
    `status` ENUM('assigned', 'picked', 'out_for_delivery', 'delivered', 'cancelled') DEFAULT 'assigned',
    `assigned_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    PRIMARY KEY (`id`),
    KEY `idx_order_id` (`order_id`),
    KEY `idx_status` (`status`),
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Sample data for testing (optional)
-- INSERT INTO deliveries (order_id, delivery_boy_name, contact) VALUES (1, 'John Doe', '9876543210');

-- 3. Add third-party partner support (REQUIRED for task)
ALTER TABLE `deliveries` 
ADD COLUMN `partner_name` ENUM('Dunzo', 'Shadowfax', 'Delhivery') NULL AFTER `contact`,
ADD INDEX `idx_partner` (`partner_name`);

-- Verify changes
-- SELECT * FROM orders LIMIT 5;
-- DESCRIBE orders;
-- DESCRIBE deliveries;

-- Note: Existing orders will have farmer_id/delivery_id NULL. 
-- Update manually or via script if needed:
-- UPDATE orders o JOIN order_items oi ON o.id=oi.order_id JOIN products p ON oi.product_id=p.id SET o.farmer_id=p.user_id WHERE o.farmer_id IS NULL LIMIT 1;
