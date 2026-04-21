# Delivery System - Quick Fix & Test Guide

## 1. Run SQL (phpMyAdmin → SQL tab → ONE AT A TIME)

```
1. ALTER TABLE `orders` ADD COLUMN `farmer_id` INT(11) NULL AFTER `user_id`;
2. ALTER TABLE `orders` ADD COLUMN `delivery_id` INT(11) NULL AFTER `farmer_id`;
3. ALTER TABLE `orders` ADD COLUMN `product_id` INT(11) NULL AFTER `delivery_id`;
4. ALTER TABLE `orders` MODIFY COLUMN `status` ENUM('Pending','Accepted','Rejected','Out_for_Delivery','Delivered') DEFAULT 'Pending';
5. CREATE TABLE `deliveries` (`id` INT AUTO_INCREMENT PRIMARY KEY, `order_id` INT, `partner_name` ENUM('Dunzo','Shadowfax','Delhivery'), `delivery_boy_name` VARCHAR(100), `contact` VARCHAR(20), `status` ENUM('assigned','picked','delivered') DEFAULT 'assigned');
```

## 2. Create test Accepted order
```
UPDATE orders SET status = 'Accepted', farmer_id = 5 WHERE id = [YOUR_ORDER_ID];
```

## 3. Test assign
admin-orders.php → Accepted order → Assign Delivery → Fill form → Submit

## 4. Check result
```
SELECT * FROM deliveries ORDER BY id DESC LIMIT 1;
SELECT * FROM orders WHERE id = [ORDER_ID];
```

## Debug assign button missing:
```
SELECT status FROM orders LIMIT 5;
-- Need status = 'Accepted'
```

**Expected:** Assign button → Modal → Submit → Status changes + delivery record
