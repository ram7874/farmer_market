-- Feedback Table for Farmers Market Website
-- Run this SQL to create the feedback table

CREATE TABLE IF NOT EXISTS `feedback` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `rating` int(1) NOT NULL CHECK (`rating` >= 1 AND `rating` <= 5),
  `message` text,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Add foreign key constraint (uncomment if needed)
-- ALTER TABLE `feedback`
-- ADD CONSTRAINT `feedback_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

-- Sample feedback data (optional - for testing)
-- INSERT INTO `feedback` (`user_id`, `rating`, `message`) VALUES
-- (1, 5, 'Great marketplace for fresh produce!'),
-- (2, 4, 'Good service, would recommend'),
-- (3, 5, 'Excellent quality fruits and vegetables');
