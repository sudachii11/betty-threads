-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 19, 2026 at 12:21 PM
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
-- Database: `betty_threads`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `icon` varchar(50) NOT NULL DEFAULT 'history',
  `title` varchar(100) NOT NULL,
  `details` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `icon`, `title`, `details`, `created_at`) VALUES
(194, 'settings', 'Settings Updated', 'System preferences were updated.', '2026-04-19 17:05:19'),
(195, 'inventory_2', 'Product Added', 'Admin added \"cotton\" to inventory.', '2026-04-19 17:15:52'),
(196, 'inventory_2', 'Product Added', 'Admin added \"cotton\" to inventory.', '2026-04-19 17:16:59'),
(197, 'inventory_2', 'Product Added', 'Admin added \"cotton\" to inventory.', '2026-04-19 17:17:50'),
(198, 'inventory_2', 'Product Added', 'Admin added \"cotton\" to inventory.', '2026-04-19 17:19:43'),
(199, 'inventory_2', 'Product Added', 'Admin added \"cotton\" to inventory.', '2026-04-19 17:20:24'),
(200, 'inventory_2', 'Product Added', 'Admin added \"polyester\" to inventory.', '2026-04-19 17:23:57'),
(201, 'inventory_2', 'Product Added', 'Admin added \"polyester\" to inventory.', '2026-04-19 17:24:45'),
(202, 'inventory_2', 'Product Added', 'Admin added \"polyester\" to inventory.', '2026-04-19 17:25:32'),
(203, 'inventory_2', 'Product Added', 'Admin added \"polyester\" to inventory.', '2026-04-19 17:26:18'),
(204, 'inventory_2', 'Product Added', 'Admin added \"polyester\" to inventory.', '2026-04-19 17:26:49'),
(205, 'inventory_2', 'Product Added', 'Admin added \"nylon\" to inventory.', '2026-04-19 17:29:38'),
(206, 'inventory_2', 'Product Added', 'Admin added \"nylon\" to inventory.', '2026-04-19 17:30:48'),
(207, 'inventory_2', 'Product Added', 'Admin added \"nylon\" to inventory.', '2026-04-19 17:33:55'),
(208, 'inventory_2', 'Product Added', 'Admin added \"nylon\" to inventory.', '2026-04-19 17:34:26'),
(209, 'inventory_2', 'Product Added', 'Admin added \"nylon\" to inventory.', '2026-04-19 17:35:11'),
(210, 'inventory_2', 'Product Added', 'Admin added \"nylon\" to inventory.', '2026-04-19 17:35:50'),
(211, 'inventory_2', 'Product Added', 'Admin added \"nylon\" to inventory.', '2026-04-19 17:36:50'),
(212, 'inventory_2', 'Product Added', 'Admin added \"nylon\" to inventory.', '2026-04-19 17:37:12'),
(213, 'inventory_2', 'Product Added', 'Admin added \"Denim/Jeans\" to inventory.', '2026-04-19 17:45:54'),
(214, 'inventory_2', 'Product Added', 'Admin added \"shoe thread\" to inventory.', '2026-04-19 17:48:28'),
(215, 'inventory_2', 'Product Added', 'Admin added \"zipper\" to inventory.', '2026-04-19 17:52:15'),
(216, 'inventory_2', 'Product Added', 'Admin added \"karayom\" to inventory.', '2026-04-19 17:55:13'),
(217, 'inventory_2', 'Product Added', 'Admin added \"nipper\" to inventory.', '2026-04-19 17:57:43'),
(218, 'inventory_2', 'Product Added', 'Admin added \"nipper\" to inventory.', '2026-04-19 17:58:29'),
(219, 'inventory_2', 'Product Added', 'Admin added \"juki oil\" to inventory.', '2026-04-19 18:00:21'),
(220, 'inventory_2', 'Product Added', 'Admin added \"juki oil\" to inventory.', '2026-04-19 18:00:52'),
(221, 'inventory_2', 'Product Added', 'Admin added \"juki oil\" to inventory.', '2026-04-19 18:01:39'),
(222, 'inventory_2', 'Product Added', 'Admin added \"juki oil\" to inventory.', '2026-04-19 18:02:33'),
(223, 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-04-19 18:04:00'),
(224, 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-04-19 18:08:43');

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

CREATE TABLE `cart_items` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `qty` int(11) NOT NULL DEFAULT 1,
  `selected_color` varchar(80) NOT NULL DEFAULT '',
  `selected_size` varchar(80) NOT NULL DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart_items`
--

INSERT INTO `cart_items` (`id`, `customer_id`, `product_id`, `qty`, `selected_color`, `selected_size`, `created_at`, `updated_at`) VALUES
(6, 6, 58, 2, 'green', 'ticket-120', '2026-04-19 10:07:17', '2026-04-19 10:07:17');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `created_at`) VALUES
(1, 'supplies', '2026-04-19 03:16:58'),
(2, 'accessories', '2026-04-19 03:16:58'),
(3, 'threads', '2026-04-19 03:16:58');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `product_id_code` varchar(40) NOT NULL,
  `item_code` varchar(40) NOT NULL,
  `sku` varchar(50) NOT NULL,
  `name` varchar(150) NOT NULL,
  `category` varchar(80) NOT NULL,
  `color` varchar(80) NOT NULL,
  `size` varchar(80) NOT NULL,
  `details` varchar(255) DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `cost_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `stock_quantity` int(11) NOT NULL DEFAULT 0,
  `reorder_level` int(11) NOT NULL DEFAULT 10,
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `archive_reason` varchar(120) DEFAULT NULL,
  `archived_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `product_id_code`, `item_code`, `sku`, `name`, `category`, `color`, `size`, `details`, `image_url`, `price`, `stock_quantity`, `reorder_level`, `is_archived`, `archive_reason`, `archived_at`, `created_at`, `updated_at`) VALUES
(53, 'PROD-001', '001', 'SKU-E966FBFE', 'cotton', 'Threads', 'colored', '2500m', '', 'uploads/products/product_1776590152_a60d1440a3c439c1.jpg', 20.00, 17, 10, 0, NULL, NULL, '2026-04-19 09:15:52', '2026-04-19 10:08:43'),
(54, 'PROD-002', '002', 'SKU-23EE03D2', 'cotton', 'Threads', 'colored', '3500m', '', 'uploads/products/product_1776590219_95c5fa79556cba7e.jpg', 30.00, 25, 10, 0, NULL, NULL, '2026-04-19 09:16:59', '2026-04-19 09:16:59'),
(55, 'PROD-003', '003', 'SKU-AEDFEEF8', 'cotton', 'Threads', 'colored', '5000m', '', 'uploads/products/product_1776590270_cb097e383c40917b.jpg', 35.00, 15, 10, 0, NULL, NULL, '2026-04-19 09:17:50', '2026-04-19 09:17:50'),
(56, 'PROD-004', '004', 'SKU-D611E119', 'cotton', 'Threads', 'black', 'jumbo(ticket-120)', '', 'uploads/products/product_1776590383_35eeb4f4875c93e6.jpg', 130.00, 28, 10, 0, NULL, NULL, '2026-04-19 09:19:43', '2026-04-19 10:04:00'),
(57, 'PROD-005', '005', 'SKU-6D2C21D8', 'cotton', 'Threads', 'white', 'jumbo(ticket-120)', '', 'uploads/products/product_1776590424_8be8207ef500578b.jpg', 130.00, 30, 10, 0, NULL, NULL, '2026-04-19 09:20:24', '2026-04-19 09:20:24'),
(58, 'PROD-006', '006', 'SKU-CFEC5472', 'polyester', 'Threads', 'white', 'ticket-120', '', 'uploads/products/product_1776590637_0114b36d6cc7e0bf.jpg', 130.00, 30, 10, 0, NULL, NULL, '2026-04-19 09:23:57', '2026-04-19 09:23:57'),
(59, 'PROD-007', '007', 'SKU-BAC1C85C', 'polyester', 'Threads', 'black', 'ticket-120', '', 'uploads/products/product_1776590684_e4cbd15c369c8f32.jpg', 130.00, 30, 10, 0, NULL, NULL, '2026-04-19 09:24:44', '2026-04-19 09:24:44'),
(60, 'PROD-008', '008', 'SKU-861F521F', 'polyester', 'Threads', 'green', 'ticket-120', '', 'uploads/products/product_1776590732_15f4cab04bffa752.jpg', 130.00, 30, 10, 0, NULL, NULL, '2026-04-19 09:25:32', '2026-04-19 09:25:32'),
(61, 'PROD-009', '009', 'SKU-EF963CD3', 'polyester', 'Threads', 'light', 'ticket-120', '', 'uploads/products/product_1776590778_5848bbefcebfbd82.jpg', 130.00, 30, 10, 0, NULL, NULL, '2026-04-19 09:26:18', '2026-04-19 09:26:18'),
(62, 'PROD-010', '010', 'SKU-DFEAF9CD', 'polyester', 'Threads', 'silver', 'ticket-120', '', 'uploads/products/product_1776590809_7196ac7d28d3f74d.jpg', 130.00, 20, 10, 0, NULL, NULL, '2026-04-19 09:26:49', '2026-04-19 09:26:49'),
(63, 'PROD-011', '011', 'SKU-6222F7D5', 'nylon', 'Threads', 'white', '2500m', '', 'uploads/products/product_1776590978_85453a185dde7edb.jpg', 35.00, 20, 10, 0, NULL, NULL, '2026-04-19 09:29:38', '2026-04-19 09:29:38'),
(64, 'PROD-012', '012', 'SKU-DB375557', 'nylon', 'Threads', 'white', '3500m', '', 'uploads/products/product_1776591048_6e14395925cc8ad2.jpg', 58.00, 20, 10, 0, NULL, NULL, '2026-04-19 09:30:48', '2026-04-19 09:30:48'),
(65, 'PROD-013', '013', 'SKU-7FB7B8C8', 'nylon', 'Threads', 'white', '5000m', '', 'uploads/products/product_1776591235_887f90bf323a8ef2.jpg', 65.00, 20, 10, 0, NULL, NULL, '2026-04-19 09:33:55', '2026-04-19 09:33:55'),
(66, 'PROD-014', '014', 'SKU-E06552F1', 'nylon', 'Threads', 'black', '5000m', '', 'uploads/products/product_1776591266_7fb7b62321101c83.jpg', 65.00, 20, 10, 0, NULL, NULL, '2026-04-19 09:34:26', '2026-04-19 09:34:26'),
(67, 'PROD-015', '015', 'SKU-731F99AA', 'nylon', 'Threads', 'black', '3500m', '', 'uploads/products/product_1776591311_3a10b80cc865e686.jpg', 58.00, 20, 10, 0, NULL, NULL, '2026-04-19 09:35:11', '2026-04-19 09:35:11'),
(68, 'PROD-016', '016', 'SKU-76D22CA9', 'nylon', 'Threads', 'black', '2500m', '', 'uploads/products/product_1776591350_bffd4e28b5120f6e.jpg', 35.00, 20, 10, 0, NULL, NULL, '2026-04-19 09:35:50', '2026-04-19 09:35:50'),
(69, 'PROD-017', '017', 'SKU-B31DBD41', 'nylon', 'Threads', 'colored', '2500m', '', 'uploads/products/product_1776591410_f5ac0dc062e8c9b2.jpg', 38.00, 20, 10, 0, NULL, NULL, '2026-04-19 09:36:50', '2026-04-19 09:36:50'),
(70, 'PROD-018', '018', 'SKU-AD1A010D', 'nylon', 'Threads', 'colored', '3500m', '', 'uploads/products/product_1776591432_932697f516a4ffd8.jpg', 45.00, 25, 10, 0, NULL, NULL, '2026-04-19 09:37:12', '2026-04-19 09:37:12'),
(71, 'PROD-019', '019', 'SKU-38C99615', 'Denim/Jeans', 'Threads', 'colored', 'ticket-50', '', 'uploads/products/product_1776591954_f016d7baf2da434f.jpg', 0.00, 0, 10, 0, NULL, NULL, '2026-04-19 09:45:54', '2026-04-19 09:45:54'),
(72, 'PROD-020', '020', 'SKU-F9B9BAE9', 'shoe thread', 'Threads', 'colored', 'ticket-30', '', 'uploads/products/product_1776592108_39679b4baece8741.webp', 55.00, 20, 10, 0, NULL, NULL, '2026-04-19 09:48:28', '2026-04-19 09:48:28'),
(73, 'PROD-021', '021', 'SKU-04F67D29', 'zipper', 'Accessories', 'undecided', '3inch', '', 'uploads/products/product_1776592335_3fbf3bef2b16678a.webp', 55.00, 60, 10, 0, NULL, NULL, '2026-04-19 09:52:15', '2026-04-19 09:52:15'),
(74, 'PROD-022', '022', 'SKU-F7C3B5A0', 'karayom', 'Accessories', 'undecided', 'medium', '', 'uploads/products/product_1776592513_6871d8467a07851d.jpg', 90.00, 60, 10, 0, NULL, NULL, '2026-04-19 09:55:13', '2026-04-19 09:55:13'),
(75, 'PROD-023', '023', 'SKU-585495AD', 'nipper', 'Accessories', 'undecided', 'small', '', 'uploads/products/product_1776592663_05bfb12c54274984.jpg', 25.00, 60, 10, 0, NULL, NULL, '2026-04-19 09:57:43', '2026-04-19 09:57:43'),
(76, 'PROD-024', '024', 'SKU-C459678B', 'nipper', 'Accessories', 'undecided', 'big', '', 'uploads/products/product_1776592709_f2fe44151a96a91a.jpg', 35.00, 30, 10, 0, NULL, NULL, '2026-04-19 09:58:29', '2026-04-19 09:58:29'),
(77, 'PROD-025', '025', 'SKU-98DA6863', 'juki oil', 'Supplies', '', '1 galon', '', 'uploads/products/product_1776592821_cb7bffcfcdddfac3.jpg', 350.00, 30, 10, 0, NULL, NULL, '2026-04-19 10:00:21', '2026-04-19 10:00:21'),
(78, 'PROD-026', '026', 'SKU-21C3BE8C', 'juki oil', 'Supplies', '', '1/2 gallon', '', 'uploads/products/product_1776592852_fd2fa3290c4a1030.jpg', 250.00, 20, 10, 0, NULL, NULL, '2026-04-19 10:00:52', '2026-04-19 10:00:52'),
(79, 'PROD-027', '027', 'SKU-863ADB1B', 'juki oil', 'Supplies', '', '1 liter', '', 'uploads/products/product_1776592899_074962b5a8fe164d.jpg', 130.00, 25, 10, 0, NULL, NULL, '2026-04-19 10:01:39', '2026-04-19 10:01:39'),
(80, 'PROD-028', '028', 'SKU-F70BDB6A', 'juki oil', 'Supplies', '', '1/2 liter', '', 'uploads/products/product_1776592953_cc956f994149b278.jpg', 85.00, 25, 10, 0, NULL, NULL, '2026-04-19 10:02:33', '2026-04-19 10:02:33');

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` int(11) NOT NULL,
  `sale_code` varchar(50) NOT NULL,
  `product_id` int(11) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `customer_name` varchar(120) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(40) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'Completed',
  `sale_date` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`id`, `sale_code`, `product_id`, `customer_id`, `customer_name`, `quantity`, `unit_price`, `total_amount`, `payment_method`, `status`, `sale_date`) VALUES
(37, '04-19-26-001', 56, NULL, 'Walk-in', 2, 130.00, 260.00, 'Cash', 'Completed', '2026-04-19 18:04:00'),
(38, '04-19-2026-002', 53, 3, 'Customer', 3, 20.00, 60.00, 'GCash', 'Completed', '2026-04-19 18:08:43');

-- --------------------------------------------------------

--
-- Table structure for table `restocking_history`
--

CREATE TABLE IF NOT EXISTS `restocking_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `previous_stock` int(11) NOT NULL,
  `quantity_added` int(11) NOT NULL,
  `updated_stock` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `user_type` varchar(50) NOT NULL DEFAULT 'admin',
  `recorded_by` varchar(120) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_product_id` (`product_id`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`) VALUES
(192, 'timezone', 'Asia/Manila'),
(193, 'theme', 'light'),
(194, 'language', 'English'),
(195, 'email_alerts', '0'),
(196, 'stock_alerts', '1');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `sale_id` int(11) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `customer_name` varchar(120) NOT NULL,
  `reference_no` varchar(80) NOT NULL,
  `proof_path` varchar(255) DEFAULT NULL,
  `proof_label` varchar(120) DEFAULT 'View Attachment',
  `amount` decimal(10,2) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'Pending',
  `transaction_date` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `sale_id`, `customer_id`, `customer_name`, `reference_no`, `proof_path`, `proof_label`, `amount`, `status`, `transaction_date`) VALUES
(37, 37, NULL, 'Walk-in', 'REF-5F4DA027D3', NULL, 'View Attachment', 260.00, 'Verified', '2026-04-19 18:04:00'),
(38, 38, 3, 'Customer', 'No. 1001 543 610110.', 'uploads/payment_proofs/proof_1776593323_2429.jpg', 'View Attachment', 60.00, 'Pending', '2026-04-19 18:08:43');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `username` varchar(80) NOT NULL,
  `email` varchar(120) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `user_type` varchar(20) NOT NULL DEFAULT 'staff',
  `role` varchar(60) NOT NULL,
  `avatar_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `email_notifications` tinyint(1) NOT NULL DEFAULT 1,
  `order_notifications` tinyint(1) NOT NULL DEFAULT 1,
  `promo_notifications` tinyint(1) NOT NULL DEFAULT 0,
  `terms_accepted` tinyint(1) NOT NULL DEFAULT 0,
  `terms_accepted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `username`, `email`, `phone`, `address`, `password_hash`, `user_type`, `role`, `avatar_url`, `created_at`, `email_notifications`, `order_notifications`, `promo_notifications`, `terms_accepted`, `terms_accepted_at`) VALUES
(1, 'Mark pogiii', 'admin', 'admin@admin.com', NULL, NULL, '$2y$10$PJRpoXcIvjf7v5ZeOsJsGe00F0Q/SoSPUYLUG3F8imB87HXRG.HA6', 'admin', 'Lead Curator', 'uploads/avatars/avatar_1_1776340291.gif', '2026-04-09 12:30:11', 1, 1, 0, 0, NULL),
(2, 'marksilog', 'staff', 'staff@bettythreads.com', NULL, NULL, '$2y$10$mquFpqz9bbOdnNuM6s7r6.jZYHcBHYwKJ91oKqVlJuNZo8Az8hkba', 'staff', 'staff', 'uploads/avatars/avatar_2_1776568725.jpg', '2026-04-09 12:30:11', 1, 1, 0, 0, NULL),
(3, 'Customer', 'customer', 'customer@bettythreads.com', '', 'taytay', '$2y$10$ACtlR4m73Vxu7j798KXXlOYSPCTYxA5ZsTHuMyQkvWXZqU/55T3w.', 'customer', 'Customer', 'https://via.placeholder.com/120x120/10b981/ffffff?text=CU', '2026-04-10 12:30:11', 0, 0, 0, 1, '2026-04-19 15:41:50'),
(6, 'isabela park', 'bela', 'park@gmail.com', NULL, NULL, '$2y$10$67xebyZkiz6YXtCjejxU6.p9.jIEi60oZmpxCXAFWmwLIVFuKtKIK', 'customer', 'Customer', NULL, '2026-04-16 10:20:40', 1, 1, 0, 1, '2026-04-19 15:59:16'),
(7, 'rheycel', 'kim', 'kim@gmail.com', NULL, NULL, '$2y$10$0pkQEuj3Er0OA1jChMIPNOrCeGCuqnQWiMUKrjPddqH2E2h7RYl4C', 'customer', 'Customer', NULL, '2026-04-16 10:22:59', 1, 1, 0, 0, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_customer_product_variant` (`customer_id`,`product_id`,`selected_color`,`selected_size`),
  ADD KEY `idx_cart_customer_id` (`customer_id`),
  ADD KEY `idx_cart_product_id` (`product_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_id_code` (`product_id_code`),
  ADD UNIQUE KEY `item_code` (`item_code`),
  ADD UNIQUE KEY `sku` (`sku`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sale_code` (`sale_code`),
  ADD KEY `fk_sales_product` (`product_id`),
  ADD KEY `idx_sales_customer_id` (`customer_id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`),
  ADD UNIQUE KEY `setting_key_2` (`setting_key`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_transactions_sale` (`sale_id`),
  ADD KEY `idx_transactions_customer_id` (`customer_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=225;

--
-- AUTO_INCREMENT for table `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=81;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=262;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `fk_cart_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cart_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `fk_sales_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sales_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `fk_transactions_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transactions_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
