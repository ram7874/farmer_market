-- 3. Update status ENUM (run after 2)
ALTER TABLE `orders` MODIFY COLUMN `status` ENUM(
  'Pending', 'Accepted', 'Rejected', 'Out_for_Delivery', 'Delivered'
) DEFAULT 'Pending';

