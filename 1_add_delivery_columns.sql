-- 1. Add columns to orders table (run first)
ALTER TABLE `orders` ADD COLUMN `farmer_id` INT(11) NULL AFTER `user_id`;

