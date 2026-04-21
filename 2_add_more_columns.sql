-- 2. Add remaining columns (run after 1)
ALTER TABLE `orders` ADD COLUMN `delivery_id` INT(11) NULL AFTER `farmer_id`;
ALTER TABLE `orders` ADD COLUMN `product_id` INT(11) NULL AFTER `delivery_id`;

