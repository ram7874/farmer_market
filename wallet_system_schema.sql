-- Wallet System Database Schema for Farmers Market
-- Run this SQL to create required tables

-- Wallets table: stores wallet balance for each farmer
CREATE TABLE IF NOT EXISTS `wallets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `balance` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_earnings` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_withdrawn` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_wallet` (`user_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Wallet transactions table: stores credit/debit history
CREATE TABLE IF NOT EXISTS `wallet_transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `type` enum('credit','debit') NOT NULL,
  `description` text DEFAULT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user_transactions` (`user_id`),
  KEY `idx_transaction_type` (`type`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Update withdrawals table to include Razorpay payout fields
ALTER TABLE `withdrawals` 
ADD COLUMN IF NOT EXISTS `razorpay_contact_id` varchar(100) DEFAULT NULL AFTER `cvv`,
ADD COLUMN IF NOT EXISTS `razorpay_fund_account_id` varchar(100) DEFAULT NULL AFTER `razorpay_contact_id`,
ADD COLUMN IF NOT EXISTS `razorpay_payout_id` varchar(100) DEFAULT NULL AFTER `razorpay_fund_account_id`,
ADD COLUMN IF NOT EXISTS `razorpay_response` text DEFAULT NULL AFTER `razorpay_payout_id`,
ADD COLUMN IF NOT EXISTS `payout_status` enum('pending','processing','completed','failed','reversed') DEFAULT 'pending' AFTER `razorpay_response`,
ADD COLUMN IF NOT EXISTS `processed_at` timestamp NULL DEFAULT NULL AFTER `payout_status`,
ADD COLUMN IF NOT EXISTS `admin_note` text DEFAULT NULL AFTER `processed_at`;

-- Create index for faster queries
ALTER TABLE `withdrawals` ADD INDEX IF NOT EXISTS `idx_withdrawal_status` (`status`);
ALTER TABLE `withdrawals` ADD INDEX IF NOT EXISTS `idx_withdrawal_user` (`user_id`);
