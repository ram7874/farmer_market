-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 17, 2026 at 02:22 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `farmers_market`
--

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`id`, `user_id`, `product_id`, `quantity`, `created_at`, `updated_at`) VALUES
(1, 5, 1, 5, '2025-08-19 12:29:49', '2025-08-19 13:55:49'),
(9, 7, 1, 1, '2025-08-19 15:53:20', '2025-08-19 15:53:20'),
(19, 11, 97, 23, '2025-08-21 16:29:18', '2025-08-21 16:29:45');

-- --------------------------------------------------------

--
-- Table structure for table `cart_sessions`
--

CREATE TABLE `cart_sessions` (
  `id` int(11) NOT NULL,
  `session_id` varchar(255) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart_sessions`
--

INSERT INTO `cart_sessions` (`id`, `session_id`, `product_id`, `quantity`, `created_at`, `updated_at`) VALUES
(1, 'qjreh4jn6bdfv5vgvbfvftmjdd', 1, 1, '2025-08-19 12:13:06', '2025-08-19 12:13:06'),
(5, 'qjreh4jn6bdfv5vgvbfvftmjdd', 1, 1, '2025-08-19 12:28:22', '2025-08-19 12:28:22'),
(8, 'q27dstsildq1n6k0ds3m3s56j0', 1, 1, '2025-08-21 04:05:51', '2025-08-21 04:05:51'),
(9, 'thbjs1gafl7mp5bvt0dd8f703e', 97, 1, '2025-08-21 05:12:21', '2025-08-21 05:12:21'),
(10, 'thbjs1gafl7mp5bvt0dd8f703e', 97, 1, '2025-08-21 05:12:23', '2025-08-21 05:12:23'),
(11, 'thbjs1gafl7mp5bvt0dd8f703e', 97, 1, '2025-08-21 05:12:27', '2025-08-21 05:12:27'),
(12, 'thbjs1gafl7mp5bvt0dd8f703e', 97, 1, '2025-08-21 05:33:42', '2025-08-21 05:33:42'),
(13, 'thbjs1gafl7mp5bvt0dd8f703e', 97, 1, '2025-08-21 05:33:43', '2025-08-21 05:33:43'),
(15, 'om1oc45n7rou7ne25alphalekg', 97, 1, '2025-08-22 03:59:25', '2025-08-22 03:59:25'),
(16, 'd6ht5ls7tcid8orbu39nvqlsq7', 97, 1, '2025-08-22 04:37:39', '2025-08-22 04:37:39'),
(18, 'bhoji01s0tav3mbum37gjlntm4', 97, 1, '2025-08-22 05:10:53', '2025-08-22 05:10:53'),
(20, '51pveggfu1kqj2k0ervp7hp46f', 97, 1, '2025-08-23 12:20:27', '2025-08-23 12:20:27'),
(21, '51pveggfu1kqj2k0ervp7hp46f', 97, 1, '2025-08-23 12:20:34', '2025-08-23 12:20:34'),
(23, 'j1aiu22ar7e9vlb70l8phs1kes', 300, 1, '2025-08-27 10:56:53', '2025-08-27 10:56:53'),
(25, 'lhl6ocssbhfle20d3f1vosdrcv', 318, 1, '2025-08-28 12:28:39', '2025-08-28 12:28:39'),
(26, 'lhl6ocssbhfle20d3f1vosdrcv', 300, 1, '2025-08-28 12:28:46', '2025-08-28 12:28:46'),
(27, 'b3kmigfo647d4rvb18rjko89h6', 300, 1, '2025-09-24 14:50:58', '2025-09-24 14:50:58'),
(28, 'etkqmgmtc873abuek4b0m2d88g', 1, 1, '2025-09-26 16:08:57', '2025-09-26 16:08:57'),
(29, '6htlf9u39432p5rnspqpkrjt4j', 1, 1, '2025-09-26 16:08:58', '2025-09-26 16:08:58'),
(30, '6gjvm2ijggvba046dcrn2t72qj', 1, 1, '2025-09-26 16:08:58', '2025-09-26 16:08:58'),
(31, '7p2ol0rpenjqu0lgqrd8rbhdsb', 1, 1, '2025-09-26 16:08:58', '2025-09-26 16:08:58'),
(32, 'u618k4hcptosrusq76gnsg8m4t', 1, 1, '2025-09-26 16:09:01', '2025-09-26 16:09:01'),
(33, 'eudnqphg22nv3bbj5fkqajvvsn', 1, 1, '2025-09-26 16:09:01', '2025-09-26 16:09:01'),
(34, 'r4eit896730ihf9b2l9lrrl68k', 1, 1, '2025-09-26 16:09:01', '2025-09-26 16:09:01'),
(35, 'ilc3q0smuipuv3809ku7ds0ler', 1, 1, '2025-09-26 16:09:01', '2025-09-26 16:09:01'),
(38, 'mc2dm4p4q6u2rgio9d5coqr2h4', 316, 1, '2025-10-21 11:17:18', '2025-10-21 11:17:18'),
(39, 'okhe2m7ajbsecoc9jjp018nplb', 316, 1, '2025-11-06 11:56:07', '2025-11-06 11:56:07'),
(40, 'q3r83je5eo2mdeugde746abqjk', 301, 1, '2026-01-15 15:31:31', '2026-01-15 15:31:31');

-- --------------------------------------------------------

--
-- Table structure for table `chat_messages`
--

CREATE TABLE `chat_messages` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `response` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `coupons`
--

CREATE TABLE `coupons` (
  `id` int(11) NOT NULL,
  `coupon_code` varchar(50) NOT NULL,
  `discount_type` enum('percentage','fixed') NOT NULL DEFAULT 'percentage',
  `discount_value` decimal(10,2) NOT NULL,
  `min_order_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `expiry_date` date NOT NULL,
  `max_uses` int(11) NOT NULL DEFAULT 0,
  `used_count` int(11) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `coupons`
--

INSERT INTO `coupons` (`id`, `coupon_code`, `discount_type`, `discount_value`, `min_order_amount`, `expiry_date`, `max_uses`, `used_count`, `status`, `created_at`) VALUES
(1, 'WELCOME10', 'percentage', 10.00, 200.00, '2026-03-26', 100, 0, 'active', '2026-03-09 16:06:13'),
(2, 'SAVE50', 'fixed', 50.00, 500.00, '2026-04-25', 50, 0, 'active', '2026-03-09 16:06:13'),
(3, 'FIRSTORDER', 'percentage', 15.00, 100.00, '2026-06-30', 200, 0, 'active', '2026-03-09 16:06:13');

-- --------------------------------------------------------

--
-- Table structure for table `coupon_usage`
--

CREATE TABLE `coupon_usage` (
  `id` int(11) NOT NULL,
  `coupon_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `discount_amount` decimal(10,2) NOT NULL,
  `used_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `deliveries`
--

CREATE TABLE `deliveries` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `partner_name` enum('Dunzo','Shadowfax','Delhivery') DEFAULT NULL,
  `delivery_boy_name` varchar(100) NOT NULL,
  `contact` varchar(20) NOT NULL,
  `status` enum('assigned','picked','out_for_delivery','delivered','cancelled') DEFAULT 'assigned',
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `deliveries`
--

INSERT INTO `deliveries` (`id`, `order_id`, `partner_name`, `delivery_boy_name`, `contact`, `status`, `assigned_at`, `updated_at`) VALUES
(1, 65, 'Dunzo', 'ram', '7898523695', 'assigned', '2026-04-17 11:20:55', '2026-04-17 11:20:55'),
(2, 67, 'Shadowfax', 'praful', '7897445874', 'assigned', '2026-04-17 11:39:50', '2026-04-17 11:40:09'),
(3, 68, 'Shadowfax', 'praful', '07285866714', 'assigned', '2026-04-17 11:48:28', '2026-04-17 11:48:28');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` int(1) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `feedback`
--

INSERT INTO `feedback` (`id`, `user_id`, `rating`, `message`, `created_at`) VALUES
(1, 12, 5, 'nice website', '2026-03-09 11:00:12');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `order_number` varchar(20) NOT NULL,
  `user_id` int(11) NOT NULL,
  `farmer_id` int(11) DEFAULT NULL,
  `delivery_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `NAME` varchar(50) NOT NULL,
  `EMAIL` varchar(50) NOT NULL,
  `PHONE` varchar(50) NOT NULL,
  `address` text NOT NULL,
  `CITY` varchar(50) NOT NULL,
  `state` varchar(100) NOT NULL,
  `ZIP` varchar(20) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `SUBTOTAL` decimal(50,0) NOT NULL,
  `shipping` decimal(10,2) NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `payment_details` varchar(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `order_number`, `user_id`, `farmer_id`, `delivery_id`, `product_id`, `status`, `created_at`, `updated_at`, `NAME`, `EMAIL`, `PHONE`, `address`, `CITY`, `state`, `ZIP`, `payment_method`, `SUBTOTAL`, `shipping`, `total`, `payment_details`) VALUES
(31, 'ORD-20260110-23BB46', 50, NULL, NULL, NULL, 'Accepted', '2026-01-10 11:30:58', '2026-04-17 11:48:49', 'Gupta Ram', 'ramgupta7874@gmail.com', '07285866714', '11,jingna nagar, navagam', 'Surat', 'GUJARAT', '394210', '0', 60, 50.00, 110.00, ''),
(33, 'ORD-20260224-663C20', 8, NULL, NULL, NULL, 'Accepted', '2026-02-24 11:26:14', '2026-04-17 12:18:42', 'Gupta Ram', 'ramgupta7874@gmail.com', '7285866714', '11,jingna nagar, navagam', 'Surat', 'GUJARAT', '394210', 'cod', 60, 50.00, 110.00, '0'),
(65, 'ORD-20260405-F9C7BE', 50, NULL, NULL, NULL, 'Out for Delivery', '2026-04-05 10:42:07', '2026-04-17 12:18:27', 'naresh', 'naresh@gmail.com', '2589631563', 'dindoli', 'Surat', 'GUJARAT', '394210', 'cod', 115, 50.00, 165.00, 'Cash on Delivery'),
(66, 'ORD-20260413-F21996', 50, 5, NULL, NULL, 'Accepted', '2026-04-13 11:03:59', '2026-04-17 12:17:57', 'naresh', 'naresh@gmail.com', '2589631563', 'dindoli', 'Surat', 'GUJARAT', '394210', 'cod', 110, 50.00, 160.00, '0'),
(67, 'ORD-20260417-91BA05', 50, 5, NULL, NULL, 'Out for Delivery', '2026-04-17 09:41:29', '2026-04-17 12:18:58', 'naresh', 'naresh@gmail.com', '2589631563', 'dindoli', 'Surat', 'Gujarat', '394210', 'razorpay', 195, 50.00, 245.00, '0'),
(68, 'ORD-20260417-116C78', 50, 5, NULL, NULL, 'Delivered', '2026-04-17 09:43:45', '2026-04-17 11:54:36', 'naresh', 'naresh@gmail.com', '2589631563', 'dindoli', 'Surat', 'Gujarat', '394210', 'razorpay', 195, 50.00, 245.00, '0'),
(69, 'ORD-20260417-D25481', 50, 5, NULL, NULL, 'Pending', '2026-04-17 09:50:53', '2026-04-17 11:30:41', 'naresh', 'naresh@gmail.com', '2589631563', 'dindoli', 'Surat', 'Gujarat', '394210', 'razorpay', 195, 50.00, 245.00, '{\"razorpay_payment_id\":\"pay_SeW63JXuygfr2r\",\"razorpay_order_id\":\"order_SeW5uWqK7bDKEd\",\"payment_id\":14}');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `quantity`, `price`, `subtotal`) VALUES
(43, 31, 340, 1.00, 60.00, 60.00),
(46, 33, 340, 1.00, 60.00, 60.00),
(81, 65, 340, 1.00, 60.00, 60.00),
(82, 65, 345, 1.00, 55.00, 55.00),
(83, 66, 345, 2.00, 55.00, 110.00),
(84, 67, 348, 3.00, 65.00, 195.00),
(85, 68, 348, 3.00, 65.00, 195.00),
(86, 69, 348, 3.00, 65.00, 195.00);

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_otp`
--

CREATE TABLE `password_reset_otp` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `otp_code` varchar(6) NOT NULL,
  `otp_type` enum('email','sms') DEFAULT 'email',
  `expires_at` datetime NOT NULL,
  `attempts` int(11) DEFAULT 0,
  `verified` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `password_reset_otp`
--

INSERT INTO `password_reset_otp` (`id`, `user_id`, `otp_code`, `otp_type`, `expires_at`, `attempts`, `verified`, `created_at`) VALUES
(15, 8, '159760', 'email', '2026-03-28 13:20:32', 0, 0, '2026-03-28 12:15:32'),
(16, 15, '323129', 'email', '2026-03-29 08:46:19', 0, 0, '2026-03-29 06:41:19'),
(19, 51, '194110', 'email', '2026-04-17 12:16:36', 0, 0, '2026-04-17 10:11:36');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `razorpay_payment_id` varchar(100) DEFAULT NULL,
  `razorpay_order_id` varchar(100) DEFAULT NULL,
  `razorpay_signature` varchar(255) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(10) DEFAULT 'INR',
  `status` enum('pending','success','failed') DEFAULT 'pending',
  `payment_method` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `order_id`, `user_id`, `razorpay_payment_id`, `razorpay_order_id`, `razorpay_signature`, `amount`, `currency`, `status`, `payment_method`, `created_at`, `updated_at`) VALUES
(1, 37, 12, 'pay_SKkxSHhB0cqb2G', 'order_SKkxBrlhnEWUcd', '1794819c329e113b6dce86581c8e05548af65d4b60e30000f4c06d82e46548f7', 110.00, 'INR', 'success', NULL, '2026-02-26 11:23:31', '2026-02-26 11:23:31'),
(2, 38, 12, 'pay_SKl5oyPfIhFONy', 'order_SKl4yXj1hRPcoq', 'fd81c6ef8fb576248cf7b4b39c72a4f3a30c6d7e89fcba44d0fe160f98f604b4', 110.00, 'INR', 'success', NULL, '2026-02-26 11:31:31', '2026-02-26 11:31:31'),
(3, 40, 12, 'pay_SKlCgghWGlcgTu', 'order_SKlBXLBjsuhOo3', '65bdc2be20a9b6f180d00ccd8a2fd032e148ce6a6e32009c73fa339b14e231a1', 170.00, 'INR', 'success', NULL, '2026-02-26 11:38:01', '2026-02-26 11:38:01'),
(4, 43, 12, 'pay_SPWOjGYAaREpDc', 'order_SPWMtUz8csBy4E', 'f83fcd9ff553199dfb603d96e6247a784e3a129d2c905397efed053f76578abe', 230.00, 'INR', 'success', NULL, '2026-03-10 12:23:57', '2026-03-10 12:23:57'),
(5, 44, 12, 'pay_SPXPSjpO2zGDiu', 'order_SPXICwqRVMTMfE', '84aa69739f77fc145ef584a432a21324541aa8301478133a1bf54f7719b68b8b', 110.00, 'INR', 'success', NULL, '2026-03-10 13:23:19', '2026-03-10 13:23:19'),
(6, 50, 12, 'pay_SRmGG1KfAUFman', 'order_SRmFzzBWvZO4Pk', 'd5913edf37e1e84b556aac785655467592b92baddf4311affe92abbfd1c3d573', 170.00, 'INR', 'success', NULL, '2026-03-16 05:13:07', '2026-03-16 05:13:07'),
(7, 52, 12, 'pay_SSB1tq8nSFqfcX', 'order_SSB1JUCG1qFiSj', 'fd49cb206e8c86fc96208633bd6d502c20be72d9e4eba5669e36860cfac803c7', 110.00, 'INR', 'success', NULL, '2026-03-17 05:26:52', '2026-03-17 05:26:52'),
(8, 53, 12, 'pay_SSB4FhmRF3tIY5', 'order_SSB45V6IwOyrpn', '4579ee154529a342bcb8dd46dbefad1cde8d6f224491c4deb216709cf466b1c2', 1010.00, 'INR', 'success', NULL, '2026-03-17 05:29:05', '2026-03-17 05:29:05'),
(9, 55, 12, 'pay_SSF7FWINr0HmSy', 'order_SSF4iwzN9gpbgY', '03d8a2417901fb3fbb8516a79a2d5e00c42c227891572b43fa524f769c339fdf', 110.00, 'INR', 'success', NULL, '2026-03-17 09:26:44', '2026-03-17 09:26:44'),
(10, 59, 12, 'pay_SSNJymVshmPzek', 'order_SSNJhhexKmVpEn', '05fe961c3663432959ef3c31523199af4ad57ef7d23250ec31b4f295ad515e56', 230.00, 'INR', 'success', NULL, '2026-03-17 17:28:14', '2026-03-17 17:28:14'),
(11, 62, 12, 'pay_SUd7w8ecfGBHFX', 'order_SUd7JQUD18fKfO', 'cb5f13f10c1c5e20f3c4d7e0efcd96a78ed17b1b8a2d8a01ade521e3d040220a', 110.00, 'INR', 'success', NULL, '2026-03-23 10:13:58', '2026-03-23 10:13:58'),
(12, 63, 12, 'pay_SVKBnTCzbxwVb3', 'order_SVK6nBLOCtSMAz', '06734f00bbef59001d0fce610c1d4b293fc5a42002acc6ea4c67c6f32189f25b', 170.00, 'INR', 'success', NULL, '2026-03-25 04:21:26', '2026-03-25 04:21:26'),
(13, 64, 12, 'pay_SZQYKLkLYzEq6c', 'order_SZQX6vlrNJwuU6', '0965da93c77ac3fa3215ff6a077ee8a53d3b3f1a5190351f357f43dffbd32e9e', 600.00, 'INR', 'success', NULL, '2026-04-04 13:10:56', '2026-04-04 13:10:56'),
(14, 69, 50, 'pay_SeW63JXuygfr2r', 'order_SeW5uWqK7bDKEd', 'e9578ec968d77c2af56b70d8e3ae7e9954190ec1a0f81e6ae71cc4b1ea3415c9', 245.00, 'INR', 'success', NULL, '2026-04-17 09:51:18', '2026-04-17 09:51:18');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `category` enum('vegetables','fruits') NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` decimal(10,2) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `status` enum('active','inactive','blocked') DEFAULT 'active',
  `featured` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `category`, `price`, `stock`, `description`, `image`, `user_id`, `status`, `featured`, `created_at`, `updated_at`) VALUES
(1, 'Fresh Tomatoes', 'vegetables', 25.00, 100.00, 'Fresh organic tomatoes from local farm', 'https://images.unsplash.com/photo-1546094096-0df4bcaaa337?ixlib=rb-4.0.3', 1, 'active', 1, '2025-08-18 12:40:00', '2025-08-18 12:40:00'),
(97, 'Fresh Banana', 'fruits', 40.00, 100.00, 'Fresh ripe bananas, naturally sweet and perfect for snacking or smoothies', 'image/banana.jpg', 8, 'active', 1, '2025-08-21 04:37:38', '2025-08-28 17:05:05'),
(300, 'Pineapple', 'fruits', 120.00, 12.00, 'Sweet and juicy pineapple, great for fresh eating or cooking', 'assets/images/pineapple.jpg', 1, 'active', 0, '2025-08-27 10:20:31', '2026-03-17 09:16:46'),
(301, 'Cherry', 'fruits', 250.00, 14.00, 'Sweet cherries with deep red color and excellent flavor', 'assets/images/cherry.jpg', 1, 'active', 0, '2025-08-27 10:20:31', '2025-11-27 08:52:17'),
(302, 'Peach', 'fruits', 90.00, 36.00, 'Juicy peaches with sweet, fragrant flesh', 'assets/images/peach.jpg', 1, 'active', 0, '2025-08-27 10:20:31', '2025-11-26 12:13:33'),
(303, 'Pear', 'fruits', 80.00, 34.00, 'Crisp and sweet pears, perfect for snacking', 'assets/images/pear.jpg', 1, 'active', 0, '2025-08-27 10:20:31', '2025-11-26 12:13:33'),
(304, 'Kiwi', 'fruits', 150.00, 17.00, 'Tropical kiwi fruit with sweet-tart flavor', 'assets/images/kiwi.jpg', 1, 'active', 0, '2025-08-27 10:20:31', '2025-11-27 04:38:13'),
(305, 'Plum', 'fruits', 70.00, 44.00, 'Sweet and juicy plums with deep purple skin', 'assets/images/plum.jpg', 1, 'active', 0, '2025-08-27 10:20:31', '2025-11-25 11:31:47'),
(306, 'Avocado', 'fruits', 200.00, 24.00, 'Creamy avocados, perfect for guacamole and salads', 'assets/images/avocado.jpg', 1, 'active', 0, '2025-08-27 10:20:31', '2025-11-25 11:31:47'),
(307, 'Lemon', 'fruits', 60.00, 60.00, 'Fresh lemons with tangy flavor, great for cooking and drinks', 'assets/images/lemon.jpg', 1, 'active', 0, '2025-08-27 10:20:31', '2025-08-27 10:20:31'),
(308, 'Blueberry', 'fruits', 220.00, 15.00, 'Sweet blueberries packed with antioxidants', 'assets/images/blueberry.jpg', 1, 'active', 1, '2025-08-27 10:20:31', '2025-08-27 10:20:31'),
(309, 'Broccoli', 'vegetables', 40.00, 30.00, 'Fresh broccoli florets, rich in vitamins and minerals', 'assets/images/broccoli.jpg', 1, 'active', 0, '2025-08-27 10:20:31', '2025-10-02 10:08:33'),
(310, 'Cabbage', 'vegetables', 25.00, 20.00, 'Crisp cabbage, perfect for salads and cooking', 'assets/images/cabbage.jpg', 1, 'active', 0, '2025-08-27 10:20:31', '2025-10-02 10:08:33'),
(311, 'Bell Pepper', 'vegetables', 35.00, 44.00, 'Colorful bell peppers, sweet and crunchy', 'assets/images/bell-pepper.jpg', 1, 'active', 0, '2025-08-27 10:20:31', '2025-11-16 04:19:16'),
(312, 'Garlic', 'vegetables', 20.00, 100.00, 'Fresh garlic cloves with strong flavor', 'assets/images/garlic.jpg', 1, 'active', 0, '2025-08-27 10:20:31', '2025-08-27 10:20:31'),
(313, 'Ginger', 'vegetables', 30.00, 80.00, 'Fresh ginger root with spicy aroma', 'assets/images/ginger.jpg', 1, 'active', 0, '2025-08-27 10:20:31', '2025-08-27 10:20:31'),
(314, 'Peas', 'vegetables', 45.00, 35.00, 'Sweet green peas, perfect for various dishes', 'assets/images/peas.jpg', 1, 'active', 0, '2025-08-27 10:20:31', '2025-08-27 10:20:31'),
(315, 'Corn', 'vegetables', 15.00, 60.00, 'Sweet corn on the cob, great for grilling', 'assets/images/corn.jpg', 1, 'active', 0, '2025-08-27 10:20:31', '2025-08-27 10:20:31'),
(316, 'Beetroot', 'vegetables', 35.00, 30.00, 'Fresh beetroot with earthy flavor and vibrant color', 'assets/images/beetroot.jpg', 1, 'active', 0, '2025-08-27 10:20:31', '2025-08-27 10:20:31'),
(317, 'Radish', 'vegetables', 20.00, 55.00, 'Crisp radishes with peppery flavor', 'assets/images/radish.jpg', 1, 'active', 0, '2025-08-27 10:20:31', '2025-08-27 10:20:31'),
(318, 'Pumpkin', 'vegetables', 50.00, 25.00, 'Sweet pumpkin, perfect for soups and pies', 'assets/images/pumpkin.jpg', 1, 'active', 1, '2025-08-27 10:20:31', '2025-08-27 10:20:31'),
(340, 'banana', 'fruits', 60.00, 585.00, 'fresh', 'image/banana.jpg', 5, 'blocked', 1, '2025-11-26 15:57:23', '2026-04-17 11:29:39'),
(345, 'banana', 'fruits', 55.00, 555.00, 'fresh', 'assets/images/69d1f2e49e019.jpg', 5, 'active', 0, '2026-04-03 18:51:42', '2026-04-05 11:49:48'),
(346, 'apple', 'fruits', 120.00, 555.00, 'fresh', 'assets/images/69d00c660f2ba.jpg', 5, '', 0, '2026-04-03 18:52:22', '2026-04-05 12:09:05'),
(348, 'pineapple', 'fruits', 65.00, 2000.00, 'fresh', 'uploads/products/product_69e1ff5bb4d43.jpg', 5, 'active', 0, '2026-04-17 09:37:31', '2026-04-17 09:37:59');

-- --------------------------------------------------------

--
-- Table structure for table `product_reviews`
--

CREATE TABLE `product_reviews` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` int(1) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `review` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_reviews`
--

INSERT INTO `product_reviews` (`id`, `product_id`, `user_id`, `rating`, `review`, `created_at`) VALUES
(1, 340, 12, 5, '', '2026-03-17 15:32:46');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(4) DEFAULT NULL CHECK (`rating` between 1 and 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `user_type` enum('farmer','vendor') NOT NULL,
  `is_blocked` tinyint(1) DEFAULT 0,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `username`, `email`, `password`, `user_type`, `is_blocked`, `phone`, `address`, `created_at`, `updated_at`) VALUES
(1, 'Ramesh Kumar', 'ramesh', 'ramesh@farmersmarket.com', '$2y$10$mL7cLUgWfQMPEUVuXTrI..7yl0iQ2cr7S8hjGE2LkPaap/DqsUy0a', 'farmer', 0, '9876543210', 'Village Road, Punjab', '2025-08-18 12:40:00', '2026-03-16 18:16:01'),
(5, 'ram', 'more', 'ram9426233865@gmail.com', '$2y$10$AUfe.iqqEqE9OdK.2XCMkuPC9HMsmuoZx1jz/qPjghX5bQEndRGHi', 'farmer', 0, '9426233865', '11', '2025-08-19 04:55:28', '2026-04-05 11:46:30'),
(7, 'Gupta Ram', 'ram', 'ram@gmail.com', '$2y$10$NmnefFl3vaRujTWsJG7HOe386etuIy1FPjUZrJivAO7gCC9LRd2Fm', '', 0, '7285866714', '11,jingna nagar, navagam', '2025-08-19 14:31:52', '2025-08-23 13:30:55'),
(8, 'Gupta Ram', 'ramgupta7874', 'ramgupta7874@gmail.com', '$2y$10$pvYXUHEJD7.aqstdEHKE/uQFqjPbzfEURaUEb39hZ2MyT143JKEgW', 'vendor', 0, '7285866714', '11,jingna nagar, navagam', '2025-08-20 03:54:42', '2026-02-24 11:19:24'),
(11, 'raj', 'raj', 'raj@email.com', '$2y$10$PtBaOzWgry1WSM6PQLRZMutjyEK5Jls2dtTecaCRTsZwc.cKZvYv.', 'vendor', 0, '4586796578', 'om nagar dindoli', '2025-08-21 10:27:06', '2025-08-23 13:30:55'),
(13, 'puja', 'puja', 'puja@gmail.com', '$2y$10$iZhrbHcl6c5Cq7aB3Or7Lep5IpjDKgn4fSnV8C2EFNOoTgtnQgBcG', 'farmer', 0, '7845963215', 'vesu', '2025-08-21 11:36:13', '2025-08-23 13:30:55'),
(14, 'ravi', 'ravi', 'ravi@gmail.com', '$2y$10$o.by0YBNWPbonaz9XULKsexbeMxvbcud6K9BE4EiIZW.JbFgdAy7.', '', 0, '2589637412', 'fyfy', '2025-08-21 12:31:25', '2025-08-23 13:30:55'),
(15, 'ravi kute', 'ravikute42', 'ravikute42@gmail.com', '$2y$10$Ci2itdXx1L4tbR8JeH/b6efFQ8wtNS1.qsXFj/QrWBTFmo82rnBb6', 'vendor', 0, '9879914554', 'f104 utsav residency\r\nflower garden', '2025-08-25 12:27:40', '2025-08-25 12:27:40'),
(16, 'Rajesh Kumar', 'farmer1', 'rajesh@gmail.com', '$2y$10$3nfW/QX1AmoEbkbbeTE9gOZE5eSnRZlYzOrnz0m.HpzTqyDrD3HIC', 'farmer', 0, '9876543210', 'Village Green Farm, Haryana', '2025-08-25 13:47:52', '2026-02-25 10:00:09'),
(17, 'Sunita Devi', 'farmer2', 'sunita@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'farmer', 0, '9876543211', 'Organic Valley Farm, Punjab', '2025-08-25 13:47:52', '2025-08-25 13:47:52'),
(18, 'Arjun Singh', 'farmer3', 'arju@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'farmer', 0, '9876543212', 'Fresh Harvest Farm, Maharashtra', '2025-08-25 13:47:52', '2025-08-25 13:47:52'),
(39, 'Gupta Ram', 'rrrr', 'ramgupta78@gmail.com', '$2y$10$6EDqe7TvFcC9rZWQzujZ3Odxo8jxvavfcBnHqTv.3thD1kRot4rFu', 'vendor', 0, '7285866714', '11,jingna nagar, navagam', '2025-08-28 11:26:51', '2025-08-28 11:26:51'),
(41, 'raja yadav', 'raja', 'raja@gmail.com', '$2y$10$gl1up9K5KzI1186uimDXnOTgnNd3CCkAM6Wm55Vn3cz0ppWJUWGKC', 'farmer', 1, '7532589852', 'vesu', '2025-08-29 11:10:57', '2026-04-05 10:48:48'),
(44, 'Gupta Ram', 'ravindrakute5', 'ramga7874@gmail.com', '8989', 'vendor', 0, '5285866714', '11,jingna nagar, navaga', '2025-09-27 07:23:58', '2025-11-27 08:38:27'),
(50, 'naresh', 'naresh', 'naresh@gmail.com', '$2y$10$BoMhjmpvlIro6Al8CVkFzek5z20tr/yPxcICHR38b7YGs.pj.oAaq', 'vendor', 0, '2589631563', 'dindoli', '2026-01-10 11:30:25', '2026-04-05 11:51:43'),
(51, 'praful', 'praful', 'rustichaven015@gmail.com', '$2y$10$G3MSoDvbYPqR56vfyP/KN.v72IxFxS1fD6Jzqy8Vf1V8Mz88I1rBG', 'farmer', 0, '9558053034', '0', '2026-04-17 10:03:38', '2026-04-17 10:10:39'),
(52, 'radha', 'radha', 'ram4@gmail.com', '$2y$10$ecdsScSO5.xfblmrctthveD20fl.0d90UwYQuFWfYOWwvYwGc3fKO', 'farmer', 0, '8525866714', '11,jingna nagar, navagam', '2026-04-17 10:09:42', '2026-04-17 10:09:42');

-- --------------------------------------------------------

--
-- Table structure for table `wallets`
--

CREATE TABLE `wallets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `balance` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_earnings` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_withdrawn` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wallets`
--

INSERT INTO `wallets` (`id`, `user_id`, `balance`, `total_earnings`, `total_withdrawn`, `created_at`, `updated_at`) VALUES
(1, 5, 996.00, 1296.00, 300.00, '2026-03-08 10:38:18', '2026-04-17 11:31:19'),
(88, 1, 0.00, 0.00, 0.00, '2026-03-16 18:16:34', '2026-03-16 18:16:34');

-- --------------------------------------------------------

--
-- Table structure for table `wallet_transactions`
--

CREATE TABLE `wallet_transactions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `type` enum('credit','debit') NOT NULL,
  `description` text DEFAULT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `wallet_transactions`
--

INSERT INTO `wallet_transactions` (`id`, `user_id`, `amount`, `type`, `description`, `reference_id`, `reference_type`, `created_at`) VALUES
(1, 5, 54.00, 'credit', 'Order #41 earnings (90%)', 41, 'order', '2026-03-08 11:03:26'),
(2, 5, 216.00, 'credit', 'Order #42 earnings (90%)', 42, 'order', '2026-03-09 11:51:10'),
(3, 5, 100.00, 'debit', 'Withdrawal request #3', 3, 'withdrawal', '2026-03-09 11:51:48'),
(4, 5, 540.00, 'credit', 'Order #64 earnings (90%)', 64, 'order', '2026-04-05 05:28:24'),
(5, 5, 100.00, 'debit', 'Withdrawal request #4', 4, 'withdrawal', '2026-04-05 10:54:58'),
(6, 5, 100.00, 'debit', 'Withdrawal request #5', 5, 'withdrawal', '2026-04-05 10:56:54'),
(7, 5, 99.00, 'credit', 'Order #66 earnings (90%)', 66, 'order', '2026-04-13 11:10:44'),
(8, 5, 54.00, 'credit', 'Order #33 earnings (90%)', 33, 'order', '2026-04-17 10:20:02'),
(9, 5, 175.50, 'credit', 'Order #68 earnings (90%)', 68, 'order', '2026-04-17 10:57:41'),
(10, 5, 103.50, 'credit', 'Order #65 earnings (90%)', 65, 'order', '2026-04-17 11:24:23'),
(11, 5, 54.00, 'credit', 'Order #31 earnings (90%)', 31, 'order', '2026-04-17 11:31:19');

-- --------------------------------------------------------

--
-- Table structure for table `withdrawals`
--

CREATE TABLE `withdrawals` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `method` varchar(50) NOT NULL,
  `details` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `upi_id` varchar(255) DEFAULT NULL,
  `account_number` varchar(255) DEFAULT NULL,
  `ifsc` varchar(20) DEFAULT NULL,
  `account_holder` varchar(255) DEFAULT NULL,
  `bank_name` varchar(255) DEFAULT NULL,
  `card_number` varchar(255) DEFAULT NULL,
  `expiry` varchar(10) DEFAULT NULL,
  `cvv` varchar(4) DEFAULT NULL,
  `razorpay_contact_id` varchar(100) DEFAULT NULL,
  `razorpay_fund_account_id` varchar(100) DEFAULT NULL,
  `razorpay_payout_id` varchar(100) DEFAULT NULL,
  `razorpay_response` text DEFAULT NULL,
  `payout_status` enum('pending','processing','completed','failed','reversed') DEFAULT 'pending',
  `processed_at` timestamp NULL DEFAULT NULL,
  `admin_note` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `withdrawals`
--

INSERT INTO `withdrawals` (`id`, `user_id`, `amount`, `method`, `details`, `status`, `created_at`, `upi_id`, `account_number`, `ifsc`, `account_holder`, `bank_name`, `card_number`, `expiry`, `cvv`, `razorpay_contact_id`, `razorpay_fund_account_id`, `razorpay_payout_id`, `razorpay_response`, `payout_status`, `processed_at`, `admin_note`) VALUES
(1, 5, 70.00, 'bank_transfer', 'jbkkjb', 'approved', '2025-10-02 09:25:31', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'pending', NULL, NULL),
(2, 5, 2.00, 'upi', '446555454', 'approved', '2025-10-02 09:27:13', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'pending', NULL, NULL),
(3, 5, 100.00, 'upi', 'UPI: more@paytm', 'approved', '2026-03-09 11:51:48', 'more@paytm', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'pending', NULL, NULL),
(4, 5, 100.00, 'upi', 'UPI: more@paytm', 'rejected', '2026-04-05 10:54:58', 'more@paytm', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'pending', NULL, NULL),
(5, 5, 100.00, 'upi', 'UPI: more@paytm', 'pending', '2026-04-05 10:56:54', 'more@paytm', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'pending', NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_product` (`user_id`,`product_id`),
  ADD KEY `idx_cart_user` (`user_id`),
  ADD KEY `idx_cart_product` (`product_id`);

--
-- Indexes for table `cart_sessions`
--
ALTER TABLE `cart_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_session` (`session_id`),
  ADD KEY `idx_cart_session_product` (`product_id`);

--
-- Indexes for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `coupons`
--
ALTER TABLE `coupons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `coupon_code` (`coupon_code`),
  ADD KEY `idx_coupon_code` (`coupon_code`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_expiry_date` (`expiry_date`);

--
-- Indexes for table `coupon_usage`
--
ALTER TABLE `coupon_usage`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_coupon_order` (`coupon_id`,`order_id`),
  ADD KEY `idx_coupon_id` (`coupon_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_order_id` (`order_id`);

--
-- Indexes for table `deliveries`
--
ALTER TABLE `deliveries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_id` (`order_id`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `password_reset_otp`
--
ALTER TABLE `password_reset_otp`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_otp_code` (`otp_code`),
  ADD KEY `idx_expires_at` (`expires_at`),
  ADD KEY `idx_otp_user_expires` (`user_id`,`expires_at`),
  ADD KEY `idx_otp_created` (`created_at`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_id` (`order_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_razorpay_order_id` (`razorpay_order_id`),
  ADD KEY `idx_razorpay_payment_id` (`razorpay_payment_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_featured` (`featured`);

--
-- Indexes for table `product_reviews`
--
ALTER TABLE `product_reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_product_user` (`product_id`,`user_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_review` (`product_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `idx_user_type` (`user_type`);

--
-- Indexes for table `wallets`
--
ALTER TABLE `wallets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_wallet` (`user_id`);

--
-- Indexes for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_transactions` (`user_id`),
  ADD KEY `idx_transaction_type` (`type`);

--
-- Indexes for table `withdrawals`
--
ALTER TABLE `withdrawals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_withdrawal_status` (`status`),
  ADD KEY `idx_withdrawal_user` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=117;

--
-- AUTO_INCREMENT for table `cart_sessions`
--
ALTER TABLE `cart_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `chat_messages`
--
ALTER TABLE `chat_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `coupons`
--
ALTER TABLE `coupons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `coupon_usage`
--
ALTER TABLE `coupon_usage`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `deliveries`
--
ALTER TABLE `deliveries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=70;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=87;

--
-- AUTO_INCREMENT for table `password_reset_otp`
--
ALTER TABLE `password_reset_otp`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=349;

--
-- AUTO_INCREMENT for table `product_reviews`
--
ALTER TABLE `product_reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

--
-- AUTO_INCREMENT for table `wallets`
--
ALTER TABLE `wallets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=150;

--
-- AUTO_INCREMENT for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `withdrawals`
--
ALTER TABLE `withdrawals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `cart_sessions`
--
ALTER TABLE `cart_sessions`
  ADD CONSTRAINT `cart_sessions_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `coupon_usage`
--
ALTER TABLE `coupon_usage`
  ADD CONSTRAINT `coupon_usage_ibfk_1` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `coupon_usage_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `coupon_usage_ibfk_3` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `deliveries`
--
ALTER TABLE `deliveries`
  ADD CONSTRAINT `deliveries_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `password_reset_otp`
--
ALTER TABLE `password_reset_otp`
  ADD CONSTRAINT `password_reset_otp_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `wallets`
--
ALTER TABLE `wallets`
  ADD CONSTRAINT `wallets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  ADD CONSTRAINT `wallet_transactions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `withdrawals`
--
ALTER TABLE `withdrawals`
  ADD CONSTRAINT `withdrawals_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
