-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 18, 2026 at 06:39 PM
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
-- Table structure for table `account_deactivation_requests`
--

CREATE TABLE `account_deactivation_requests` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `reason` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `requested_at` datetime NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` datetime DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `account_deactivation_requests`
--

INSERT INTO `account_deactivation_requests` (`id`, `customer_id`, `reason`, `status`, `requested_at`, `reviewed_at`, `reviewed_by`) VALUES
(1, 6, 'ayaw ko na beh', 'approved', '2026-09-11 01:47:45', '2026-09-11 01:48:20', 1);

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `user_type` varchar(20) NOT NULL DEFAULT 'admin',
  `icon` varchar(50) NOT NULL DEFAULT 'history',
  `title` varchar(100) NOT NULL,
  `details` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `user_type`, `icon`, `title`, `details`, `created_at`) VALUES
(400, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Cotton (colored)\" to inventory.', '2026-05-02 14:17:52'),
(401, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Cotton (colored)\" to inventory.', '2026-05-02 14:18:46'),
(402, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Cotton (colored)\" to inventory.', '2026-05-02 14:20:02'),
(403, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Cotton (ticket-120)\" to inventory.', '2026-05-02 14:21:37'),
(404, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Cotton (ticket-120)\" to inventory.', '2026-05-02 14:22:38'),
(405, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-05-02 14:29:28'),
(406, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-05-02 14:29:42'),
(407, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-05-02 14:30:02'),
(408, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-05-02 14:39:40'),
(409, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-05-02 14:40:08'),
(410, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Polyster\" to inventory.', '2026-05-02 14:43:12'),
(411, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Polyster\" inventory details.', '2026-05-02 14:44:23'),
(412, 1, 'admin', 'archive', 'Item Archived', 'Polyster was archived from inventory.', '2026-05-02 14:44:27'),
(413, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Nylon\" to inventory.', '2026-05-02 14:45:27'),
(414, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Nylon\" to inventory.', '2026-05-02 14:46:30'),
(415, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Nylon\" to inventory.', '2026-05-02 14:46:56'),
(416, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Nylon\" to inventory.', '2026-05-02 14:47:48'),
(417, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Nylon\" to inventory.', '2026-05-02 14:48:08'),
(418, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Nylon\" to inventory.', '2026-05-02 14:48:23'),
(419, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Nylon\" to inventory.', '2026-05-02 14:50:10'),
(420, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Nylon\" to inventory.', '2026-05-02 14:50:34'),
(421, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Zipper\" to inventory.', '2026-05-02 14:57:12'),
(422, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Needle\" to inventory.', '2026-05-02 14:58:43'),
(423, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Needle\" to inventory.', '2026-05-02 14:59:29'),
(424, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Nipper\" to inventory.', '2026-05-02 15:01:04'),
(425, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Nipper\" to inventory.', '2026-05-02 15:01:27'),
(426, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Juki Oil\" to inventory.', '2026-05-02 15:02:23'),
(427, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Juki Oil\" to inventory.', '2026-05-02 15:02:51'),
(428, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Juki Oil\" to inventory.', '2026-05-02 15:03:13'),
(429, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Juki Oil\" to inventory.', '2026-05-02 15:03:40'),
(430, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Polyester\" to inventory.', '2026-05-02 15:28:02'),
(431, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Polyester\" to inventory.', '2026-05-02 15:28:35'),
(432, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Polyester\" to inventory.', '2026-05-02 15:29:00'),
(433, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Polyester\" to inventory.', '2026-05-02 15:29:25'),
(434, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Polyester\" to inventory.', '2026-05-02 15:29:49'),
(435, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-05-02 15:38:06'),
(436, 1, 'admin', 'folder', 'Category Archived', 'Category \"Fabric\" was archived, hiding its products.', '2026-05-02 15:40:48'),
(437, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-02 15:45:17'),
(438, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-02 15:46:38'),
(439, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-02 15:51:51'),
(440, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-02 16:02:29'),
(441, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-02 16:03:44'),
(442, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-05-02 16:16:31'),
(443, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-05-02 16:16:51'),
(444, 2, 'staff', 'edit', 'Product Updated', 'Staff updated \"Cotton\" inventory details.', '2026-05-02 16:45:56'),
(445, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-05-12 11:58:11'),
(446, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-05-12 11:58:40'),
(447, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-05-12 16:07:02'),
(448, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-05-12 16:07:08'),
(449, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-05-12 16:07:14'),
(450, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-05-12 16:07:24'),
(451, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Juki Oil\" inventory details.', '2026-05-12 16:07:31'),
(452, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-05-12 16:07:36'),
(453, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Juki Oil\" inventory details.', '2026-05-12 16:07:40'),
(454, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Juki Oil\" inventory details.', '2026-05-12 16:07:45'),
(455, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Juki Oil\" inventory details.', '2026-05-12 16:07:51'),
(456, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Needle\" inventory details.', '2026-05-12 16:07:55'),
(457, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Needle\" inventory details.', '2026-05-12 16:08:06'),
(458, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nipper\" inventory details.', '2026-05-12 16:08:15'),
(459, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nipper\" inventory details.', '2026-05-12 16:08:21'),
(460, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nylon\" inventory details.', '2026-05-12 16:08:28'),
(461, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nylon\" inventory details.', '2026-05-12 16:08:35'),
(462, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nylon\" inventory details.', '2026-05-12 16:08:42'),
(463, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nylon\" inventory details.', '2026-05-12 16:08:49'),
(464, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nylon\" inventory details.', '2026-05-12 16:08:58'),
(465, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nylon\" inventory details.', '2026-05-12 16:09:05'),
(466, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nylon\" inventory details.', '2026-05-12 16:09:15'),
(467, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nylon\" inventory details.', '2026-05-12 16:09:25'),
(468, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Polyester\" inventory details.', '2026-05-12 16:09:30'),
(469, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Polyester\" inventory details.', '2026-05-12 16:09:36'),
(470, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Polyester\" inventory details.', '2026-05-12 16:09:43'),
(471, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Polyester\" inventory details.', '2026-05-12 16:09:49'),
(472, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Polyester\" inventory details.', '2026-05-12 16:09:55'),
(473, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Zipper\" inventory details.', '2026-05-12 16:10:02'),
(474, 1, 'admin', 'payments', 'Payment Refunded', 'Transaction #80 (Order #05-02-26-005) was refunded. Receipt: uploads/refunds/refund_80_1778573674.jpeg', '2026-05-12 16:14:34'),
(475, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-05-12 17:13:21'),
(476, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-05-12 17:13:49'),
(477, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-05-12 17:13:58'),
(478, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-05-12 17:17:46'),
(479, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 17:18:54'),
(480, 1, 'admin', 'payments', 'Payment Refunded', 'Transaction #81 (Order #05-12-26-001) was refunded. Receipt: uploads/refunds/refund_81_1778577635.jpeg', '2026-05-12 17:20:35'),
(481, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 17:22:35'),
(482, 1, 'admin', 'payments', 'Payment Refunded', 'Transaction #82 (Order #05-12-26-003) was refunded. Receipt: uploads/refunds/refund_82_1778577807.jpeg', '2026-05-12 17:23:27'),
(483, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 17:24:40'),
(484, 1, 'admin', 'info', 'Stock Deducted', '1x Cotton deducted from stock as replacement for damaged item in Order #05-12-26-005.', '2026-05-12 17:25:26'),
(485, 1, 'admin', 'warning', 'Item Returned Damaged', '1x Cotton from Order #05-12-26-005 was added to Damaged Inventory.', '2026-05-12 17:25:26'),
(486, 1, 'admin', 'info', 'Order Replacement', 'Replacement processed for Order #05-12-26-005 due to product damage.', '2026-05-12 17:25:26'),
(487, 1, 'admin', 'info', 'Stock Deducted', '1x Juki Oil deducted from stock as replacement for damaged item in Order #05-02-26-004.', '2026-05-12 17:29:20'),
(488, 1, 'admin', 'warning', 'Item Returned Damaged', '1x Cotton from Order #05-02-26-004 was added to Damaged Inventory.', '2026-05-12 17:29:20'),
(489, 1, 'admin', 'info', 'Order Replacement', 'Replacement processed for Order #05-02-26-004 due to product damage.', '2026-05-12 17:29:20'),
(490, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 17:30:44'),
(491, 1, 'admin', 'info', 'Stock Deducted', '1x Needle deducted from stock as replacement for damaged item in Order #05-12-26-007.', '2026-05-12 17:31:27'),
(492, 1, 'admin', 'warning', 'Item Returned Damaged', '1x Juki Oil from Order #05-12-26-007 was added to Damaged Inventory.', '2026-05-12 17:31:27'),
(493, 1, 'admin', 'info', 'Order Replacement', 'Replacement processed for Order #05-12-26-007 due to product damage.', '2026-05-12 17:31:27'),
(494, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 17:32:58'),
(495, 1, 'admin', 'info', 'Stock Deducted', '1x Needle deducted from stock as replacement for damaged item in Order #05-12-26-008.', '2026-05-12 17:33:28'),
(496, 1, 'admin', 'warning', 'Item Returned Damaged', '1x Juki Oil from Order #05-12-26-008 was added to Damaged Inventory.', '2026-05-12 17:33:28'),
(497, 1, 'admin', 'info', 'Order Replacement', 'Replacement processed for Order #05-12-26-008 due to product damage.', '2026-05-12 17:33:28'),
(498, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 17:35:41'),
(499, 1, 'admin', 'info', 'Stock Deducted', '1x Needle deducted from stock as replacement for damaged item in Order #05-12-26-001.', '2026-05-12 17:36:22'),
(500, 1, 'admin', 'warning', 'Item Returned Damaged', '1x Juki Oil from Order #05-12-26-001 was added to Damaged Inventory.', '2026-05-12 17:36:22'),
(501, 1, 'admin', 'info', 'Order Replacement', 'Replacement processed for Order #05-12-26-001 due to product damage.', '2026-05-12 17:36:22'),
(502, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 17:41:05'),
(503, 2, 'staff', 'orders', 'Order Status Updated', 'Order #87 is now being prepared.', '2026-05-12 17:45:23'),
(504, 2, 'staff', 'orders', 'Order Status Updated', 'Order #87 status: Ready for Pick-up.', '2026-05-12 17:46:12'),
(505, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-05-12 17:47:53'),
(506, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 09297837072 was marked verified and stock was deducted.', '2026-05-12 17:48:21'),
(507, 2, 'staff', 'orders', 'Order Status Updated', 'Order #88 is now being prepared.', '2026-05-12 17:48:37'),
(508, 2, 'staff', 'orders', 'Order Status Updated', 'Order #88 status: Out for Delivery.', '2026-05-12 17:48:38'),
(509, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #88.', '2026-05-12 17:49:05'),
(510, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 17:49:53'),
(511, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 17:52:03'),
(512, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 17:53:39'),
(513, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 17:57:02'),
(514, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 17:58:18'),
(515, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 18:03:32'),
(516, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 18:04:55'),
(517, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-05-12 18:38:41'),
(518, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Juki Oil\" inventory details.', '2026-05-12 18:38:50'),
(519, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Juki Oil\" inventory details.', '2026-05-12 18:38:59'),
(520, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Juki Oil\" inventory details.', '2026-05-12 18:39:08'),
(521, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Needle\" inventory details.', '2026-05-12 18:39:17'),
(522, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Needle\" inventory details.', '2026-05-12 18:39:29'),
(523, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nipper\" inventory details.', '2026-05-12 18:39:48'),
(524, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nipper\" inventory details.', '2026-05-12 18:40:30'),
(525, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nylon\" inventory details.', '2026-05-12 18:40:41'),
(526, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 19:38:02'),
(527, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-05-12 20:01:17'),
(528, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 345326356 was marked verified and stock was deducted.', '2026-05-12 20:02:17'),
(529, 2, 'staff', 'orders', 'Order Status Updated', 'Order #97 is now being prepared.', '2026-05-12 20:02:50'),
(530, 2, 'staff', 'orders', 'Order Status Updated', 'Order #97 status: Out for Delivery.', '2026-05-12 20:03:02'),
(531, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #97.', '2026-05-12 20:03:15'),
(532, 1, 'admin', 'info', 'Stock Deducted', '1x Nylon deducted from stock as replacement for damaged item in Order #05-12-26-001.', '2026-05-12 20:05:18'),
(533, 1, 'admin', 'warning', 'Item Returned Damaged', '1x Nipper from Order #05-12-26-001 was added to Damaged Inventory.', '2026-05-12 20:05:18'),
(534, 1, 'admin', 'info', 'Order Replacement', 'Replacement processed for Order #05-12-26-001 due to product damage.', '2026-05-12 20:05:18'),
(535, 2, 'staff', 'sell', 'Staff Sale', 'Order 05-12-26-003 processed by staff.', '2026-05-12 20:21:58'),
(536, 2, 'staff', 'sell', 'Staff Sale', 'Order 05-12-26-003 processed by staff.', '2026-05-12 20:21:58'),
(537, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 20:26:29'),
(538, 2, 'staff', 'sell', 'Staff Sale', 'Order 05-12-26-005 processed by staff.', '2026-05-12 20:27:35'),
(539, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 20:34:17'),
(540, 2, 'staff', 'sell', 'Staff Sale', 'Order 05-12-26-007 processed by staff.', '2026-05-12 20:35:12'),
(541, 2, 'staff', 'sell', 'Staff Sale', 'Order 05-12-26-007 processed by staff.', '2026-05-12 20:35:12'),
(542, 2, 'staff', 'sell', 'Staff Sale', 'Order 05-12-26-008 processed by staff. Total: ₱470.00', '2026-05-12 20:41:33'),
(543, 2, 'staff', 'sell', 'Staff Sale', 'Order 05-12-26-001 processed by staff. Total: ₱115.00', '2026-05-12 20:48:03'),
(544, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 20:50:07'),
(545, 2, 'staff', 'sell', 'Staff Sale', 'Order 05-12-26-003 processed by staff. Total: ₱90.00', '2026-05-12 20:57:21'),
(546, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 20:58:04'),
(547, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-05-12 20:59:56'),
(548, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 3453535 was marked verified and stock was deducted.', '2026-05-12 21:00:23'),
(549, 2, 'staff', 'orders', 'Order Status Updated', 'Order #110 is now being prepared.', '2026-05-12 21:01:38'),
(550, 2, 'staff', 'orders', 'Order Status Updated', 'Order #110 status: Out for Delivery.', '2026-05-12 21:01:50'),
(551, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #110.', '2026-05-12 21:02:02'),
(552, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 21:02:48'),
(553, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 21:08:02'),
(554, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 21:19:08'),
(555, 2, 'staff', 'sell', 'Staff Sale', 'Order 05-12-26-003 processed by staff. Total: ₱130.00', '2026-05-12 21:20:23'),
(556, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-05-12 21:21:49'),
(557, 1, 'admin', 'verified', 'Transaction Verified', 'Reference egsdfgdfg was marked verified and stock was deducted.', '2026-05-12 21:22:05'),
(558, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 21:32:12'),
(559, 2, 'staff', 'orders', 'Order Status Updated', 'Order #115 is now being prepared.', '2026-05-12 21:33:00'),
(560, 2, 'staff', 'orders', 'Order Status Updated', 'Order #115 status: Out for Delivery.', '2026-05-12 21:33:09'),
(561, 2, 'staff', 'sell', 'Staff Sale', 'Order 05-12-26-006 processed by staff. Total: ₱130.00', '2026-05-12 21:38:00'),
(562, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 21:38:56'),
(563, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #115.', '2026-05-12 21:39:29'),
(564, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-05-12 21:40:01'),
(565, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 3453453 was marked verified and stock was deducted.', '2026-05-12 21:40:25'),
(566, 2, 'staff', 'orders', 'Order Status Updated', 'Order #119 is now being prepared.', '2026-05-12 21:40:50'),
(567, 2, 'staff', 'orders', 'Order Status Updated', 'Order #119 status: Ready for Pick-up.', '2026-05-12 21:41:01'),
(568, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #119.', '2026-05-12 21:42:08'),
(569, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 21:43:01'),
(570, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 21:43:56'),
(571, 2, 'staff', 'sell', 'Staff Sale', 'Order 05-12-26-002 processed by staff. Total: ₱130.00', '2026-05-12 21:44:32'),
(572, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-05-12 21:46:52'),
(573, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 34534535 was marked verified and stock was deducted.', '2026-05-12 21:47:57'),
(574, 2, 'staff', 'orders', 'Order Status Updated', 'Order #123 is now being prepared.', '2026-05-12 21:48:29'),
(575, 2, 'staff', 'orders', 'Order Status Updated', 'Order #123 status: Ready for Pick-up.', '2026-05-12 21:48:37'),
(576, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #123.', '2026-05-12 21:48:52'),
(577, 3, 'customer', 'payments', 'Refund Requested', 'Customer requested a refund for transaction #123.', '2026-05-12 21:51:25'),
(578, 1, 'admin', 'payments', 'Payment Refunded', 'Transaction #123 (Order #05-12-2026-003) was refunded. Receipt: uploads/refunds/refund_123_1778593923.docx', '2026-05-12 21:52:03'),
(579, 2, 'staff', 'sell', 'Staff Sale', 'Order 05-12-26-004 processed by staff. Total: ₱90.00', '2026-05-12 21:57:22'),
(580, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-05-12 21:59:54'),
(581, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 453453453 was marked verified and stock was deducted.', '2026-05-12 22:00:06'),
(582, 2, 'staff', 'orders', 'Order Status Updated', 'Order #125 is now being prepared.', '2026-05-12 22:00:28'),
(583, 2, 'staff', 'orders', 'Order Status Updated', 'Order #125 status: Out for Delivery.', '2026-05-12 22:00:35'),
(584, 2, 'staff', 'sell', 'Staff Sale', 'Order 05-12-26-006 processed by staff. Total: ₱30.00', '2026-05-12 22:06:10'),
(585, 2, 'staff', 'sell', 'Staff Sale', 'Order 05-12-26-007 processed by staff. Total: ₱90.00', '2026-05-12 22:06:22'),
(586, 2, 'staff', 'sell', 'Staff Sale', 'Order 05-12-26-001 processed by staff. Total: ₱115.00', '2026-05-12 22:10:48'),
(587, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 22:11:33'),
(588, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-05-12 22:12:34'),
(589, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 34534535 was marked verified and stock was deducted.', '2026-05-12 22:13:16'),
(590, 2, 'staff', 'orders', 'Order Status Updated', 'Order #130 is now being prepared.', '2026-05-12 22:13:37'),
(591, 2, 'staff', 'orders', 'Order Status Updated', 'Order #130 status: Out for Delivery.', '2026-05-12 22:13:40'),
(592, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #130.', '2026-05-12 22:13:48'),
(593, 3, 'customer', 'payments', 'Refund Requested', 'Customer requested a refund for transaction #130.', '2026-05-12 22:14:12'),
(594, 1, 'admin', 'payments', 'Payment Refunded', 'Transaction #130 (Order #05-12-2026-003) was refunded. Receipt: uploads/refunds/refund_130_1778595318.jpeg', '2026-05-12 22:15:18'),
(595, 1, 'admin', 'info', 'Stock Deducted', '1x Zipper deducted from stock as replacement for damaged item in Order #05-12-2026-003.', '2026-05-12 22:23:31'),
(596, 1, 'admin', 'warning', 'Item Returned Damaged', '1x Zipper from Order #05-12-2026-003 was added to Damaged Inventory.', '2026-05-12 22:23:31'),
(597, 1, 'admin', 'info', 'Order Replacement', 'Replacement processed for Order #05-12-2026-003 due to product damage.', '2026-05-12 22:23:31'),
(598, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-05-12 22:24:49'),
(599, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 534353 was marked verified and stock was deducted.', '2026-05-12 22:24:59'),
(600, 2, 'staff', 'orders', 'Order Status Updated', 'Order #131 is now being prepared.', '2026-05-12 22:25:21'),
(601, 2, 'staff', 'orders', 'Order Status Updated', 'Order #131 status: Ready for Pick-up.', '2026-05-12 22:25:22'),
(602, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #131.', '2026-05-12 22:25:31'),
(603, 3, 'customer', 'payments', 'Refund Requested', 'Customer requested a refund for transaction #131.', '2026-05-12 22:25:45'),
(604, 1, 'admin', 'payments', 'Payment Refunded', 'Transaction #131 (Order #05-12-2026-004) was refunded. Receipt: uploads/refunds/refund_131_1778595996.jpeg', '2026-05-12 22:26:36'),
(605, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-05-12 22:28:22'),
(606, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 453634635 was marked verified and stock was deducted.', '2026-05-12 22:28:55'),
(607, 2, 'staff', 'orders', 'Order Status Updated', 'Order #132 is now being prepared.', '2026-05-12 22:29:06'),
(608, 2, 'staff', 'orders', 'Order Status Updated', 'Order #132 status: Ready for Pick-up.', '2026-05-12 22:29:08'),
(609, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #132.', '2026-05-12 22:29:18'),
(610, 3, 'customer', 'payments', 'Refund Requested', 'Customer requested a refund for transaction #132.', '2026-05-12 22:29:31'),
(611, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-05-12 22:40:43'),
(612, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 34533453 was marked verified and stock was deducted.', '2026-05-12 22:41:05'),
(613, 2, 'staff', 'orders', 'Order Status Updated', 'Order #133 is now being prepared.', '2026-05-12 22:41:17'),
(614, 2, 'staff', 'orders', 'Order Status Updated', 'Order #133 status: Ready for Pick-up.', '2026-05-12 22:41:18'),
(615, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #133.', '2026-05-12 22:41:24'),
(616, 3, 'customer', 'payments', 'Refund Requested', 'Customer requested a refund for transaction #133.', '2026-05-12 22:41:36'),
(617, 1, 'admin', 'info', 'Stock Deducted', '1x Needle deducted from stock as replacement for damaged item in Order #05-12-2026-001.', '2026-05-12 22:43:02'),
(618, 1, 'admin', 'warning', 'Item Returned Damaged', '1x Needle from Order #05-12-2026-001 was added to Damaged Inventory.', '2026-05-12 22:43:02'),
(619, 1, 'admin', 'info', 'Order Replacement', 'Replacement processed for Order #05-12-2026-001 due to product damage.', '2026-05-12 22:43:02'),
(620, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-05-12 22:44:00'),
(621, 1, 'admin', 'archive', 'Item Archived', 'Cotton was archived from inventory.', '2026-05-12 22:44:05'),
(622, 1, 'admin', 'settings_backup_restore', 'Product Restored', 'Cotton was restored to inventory.', '2026-05-12 22:44:15'),
(623, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-05-12 22:44:23'),
(624, 1, 'admin', 'payments', 'Payment Refunded', 'Transaction #133 (Order #05-12-2026-001) was refunded. Receipt: uploads/refunds/refund_133_1778597094.jpg', '2026-05-12 22:44:54'),
(625, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-05-12 22:52:38'),
(626, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 56346536356 was marked verified and stock was deducted.', '2026-05-12 22:52:58'),
(627, 2, 'staff', 'orders', 'Order Status Updated', 'Order #134 is now being prepared.', '2026-05-12 22:53:11'),
(628, 2, 'staff', 'orders', 'Order Status Updated', 'Order #134 status: Ready for Pick-up.', '2026-05-12 22:53:12'),
(629, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #134.', '2026-05-12 22:53:29'),
(630, 3, 'customer', 'payments', 'Refund Requested', 'Customer requested a refund for transaction #134.', '2026-05-12 22:53:40'),
(631, 1, 'admin', 'info', 'Stock Deducted', '1x Juki Oil deducted from stock as replacement for damaged item in Order #05-12-2026-002.', '2026-05-12 22:54:43'),
(632, 1, 'admin', 'warning', 'Item Returned Damaged', '1x Juki Oil from Order #05-12-2026-002 was added to Damaged Inventory.', '2026-05-12 22:54:43'),
(633, 1, 'admin', 'info', 'Order Replacement', 'Replacement processed for Order #05-12-2026-002 due to product damage.', '2026-05-12 22:54:43'),
(634, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-05-12 22:59:48'),
(635, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 345353534535 was marked verified and stock was deducted.', '2026-05-12 23:04:18'),
(636, 2, 'staff', 'orders', 'Order Status Updated', 'Order #135 is now being prepared.', '2026-05-12 23:04:36'),
(637, 2, 'staff', 'orders', 'Order Status Updated', 'Order #135 status: Ready for Pick-up.', '2026-05-12 23:04:36'),
(638, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #135.', '2026-05-12 23:04:46'),
(639, 3, 'customer', 'payments', 'Refund Requested', 'Customer requested a refund for transaction #135.', '2026-05-12 23:04:55'),
(640, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-05-12 23:06:33'),
(641, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 34535363 was marked verified and stock was deducted.', '2026-05-12 23:06:41'),
(642, 2, 'staff', 'orders', 'Order Status Updated', 'Order #136 is now being prepared.', '2026-05-12 23:06:46'),
(643, 2, 'staff', 'orders', 'Order Status Updated', 'Order #136 status: Ready for Pick-up.', '2026-05-12 23:06:47'),
(644, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #136.', '2026-05-12 23:06:55'),
(645, 3, 'customer', 'payments', 'Refund Requested', 'Customer requested a refund for transaction #136.', '2026-05-12 23:07:05'),
(646, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-05-12 23:08:20'),
(647, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 3453456346346 was marked verified and stock was deducted.', '2026-05-12 23:08:31'),
(648, 2, 'staff', 'orders', 'Order Status Updated', 'Order #137 is now being prepared.', '2026-05-12 23:08:45'),
(649, 2, 'staff', 'orders', 'Order Status Updated', 'Order #137 status: Ready for Pick-up.', '2026-05-12 23:08:46'),
(650, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #137.', '2026-05-12 23:09:25'),
(651, 3, 'customer', 'payments', 'Refund Requested', 'Customer requested a refund for transaction #137.', '2026-05-12 23:09:34'),
(652, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-05-12 23:12:54'),
(653, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 544564646 was marked verified and stock was deducted.', '2026-05-12 23:13:05'),
(654, 2, 'staff', 'orders', 'Order Status Updated', 'Order #138 is now being prepared.', '2026-05-12 23:13:11'),
(655, 2, 'staff', 'orders', 'Order Status Updated', 'Order #138 status: Ready for Pick-up.', '2026-05-12 23:13:12'),
(656, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #138.', '2026-05-12 23:13:19'),
(657, 3, 'customer', 'payments', 'Refund Requested', 'Customer requested a refund for transaction #138.', '2026-05-12 23:13:32'),
(658, 1, 'admin', 'info', 'Stock Deducted', '1x Nipper deducted from stock as replacement for damaged item in Order #05-12-2026-003.', '2026-05-12 23:14:31'),
(659, 1, 'admin', 'warning', 'Item Returned Damaged', '1x Nipper from Order #05-12-2026-003 was added to Damaged Inventory.', '2026-05-12 23:14:31'),
(660, 1, 'admin', 'info', 'Order Replacement', 'Replacement processed for Order #05-12-2026-003 due to product damage.', '2026-05-12 23:14:31'),
(661, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-05-12 23:24:02'),
(662, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 54654754646466757 was marked verified and stock was deducted.', '2026-05-12 23:24:23'),
(663, 2, 'staff', 'orders', 'Order Status Updated', 'Order #139 is now being prepared.', '2026-05-12 23:24:36'),
(664, 2, 'staff', 'orders', 'Order Status Updated', 'Order #139 status: Ready for Pick-up.', '2026-05-12 23:24:37'),
(665, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #139.', '2026-05-12 23:24:51'),
(666, 2, 'staff', 'sell', 'Staff Sale', 'Order 05-12-26-002 processed by staff. Total: ₱130.00', '2026-05-12 23:25:52'),
(667, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-12 23:26:33'),
(668, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Needle\" inventory details.', '2026-05-12 23:43:51'),
(669, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-05-12 23:43:57'),
(670, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Juki Oil\" inventory details.', '2026-05-12 23:44:09'),
(671, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Juki Oil\" inventory details.', '2026-05-12 23:44:19'),
(672, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Juki Oil\" inventory details.', '2026-05-12 23:44:26'),
(673, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Juki Oil\" inventory details.', '2026-05-12 23:44:32'),
(674, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Needle\" inventory details.', '2026-05-12 23:44:47'),
(675, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nipper\" inventory details.', '2026-05-12 23:45:04'),
(676, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nipper\" inventory details.', '2026-05-12 23:45:13'),
(677, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Zipper\" inventory details.', '2026-05-12 23:45:22'),
(678, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nylon\" inventory details.', '2026-05-12 23:45:45'),
(679, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Polyester\" inventory details.', '2026-05-12 23:46:17'),
(680, 1, 'admin', 'settings_backup_restore', 'Product Restored', 'Polyster was restored to inventory.', '2026-05-12 23:47:42'),
(681, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Polyster\" inventory details.', '2026-05-12 23:48:46'),
(682, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Polyster\" inventory details.', '2026-05-12 23:49:03'),
(683, 1, 'admin', 'archive', 'Item Archived', 'Polyster was archived from inventory.', '2026-05-12 23:49:34'),
(684, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-13 08:25:53'),
(685, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-05-13 08:33:32'),
(686, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 1234567890 was marked verified and stock was deducted.', '2026-05-13 08:34:05'),
(687, 2, 'staff', 'orders', 'Order Status Updated', 'Order #143 is now being prepared.', '2026-05-13 08:34:17'),
(688, 2, 'staff', 'orders', 'Order Status Updated', 'Order #143 status: Out for Delivery.', '2026-05-13 08:34:19'),
(689, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #143.', '2026-05-13 08:34:42'),
(690, 2, 'staff', 'sell', 'Staff Sale', 'Order 05-14-26-001 processed by staff. Total: ₱30.00', '2026-05-14 20:37:34'),
(691, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-05-15 13:07:17'),
(692, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-07-03 07:22:34'),
(693, 1, 'admin', 'rejected', 'Transaction Rejected', 'Reference 7041484549172 was rejected by admin.', '2026-07-03 07:42:01'),
(694, 10, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-07-04 09:11:02'),
(695, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 7041484549172 was marked verified and stock was deducted.', '2026-07-08 15:06:22'),
(696, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-07-08 15:08:53'),
(697, 1, 'admin', 'rejected', 'Transaction Rejected', 'Reference 7041484549172 was rejected by admin.', '2026-07-08 15:10:02'),
(698, 2, 'staff', 'orders', 'Order Status Updated', 'Order #147 is now being prepared.', '2026-07-08 15:10:49'),
(699, 2, 'staff', 'orders', 'Order Status Updated', 'Order #147 status: Ready for Pick-up.', '2026-07-08 15:10:57'),
(700, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-07-17 15:03:44'),
(701, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-07-17 15:03:54'),
(702, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-07-17 15:10:03'),
(703, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-07-17 15:10:13'),
(704, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-07-17 15:10:22'),
(705, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-07-17 15:10:33'),
(706, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-07-17 15:10:45'),
(707, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-07-17 15:10:52'),
(708, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-07-17 15:11:36'),
(709, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-07-17 15:11:46'),
(710, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-07-17 15:12:10'),
(711, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-07-17 15:12:18'),
(712, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-07-17 15:12:28'),
(713, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Needle\" inventory details.', '2026-07-17 15:23:21'),
(714, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Needle\" inventory details.', '2026-07-17 15:24:04'),
(715, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-07-17 15:24:49'),
(716, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Needle\" inventory details.', '2026-07-17 15:30:38'),
(717, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Needle\" inventory details.', '2026-07-17 15:30:56'),
(718, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 60 units to \"Needle\".', '2026-07-17 15:40:31'),
(719, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 50 units to \"Needle\".', '2026-07-17 15:40:51'),
(720, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 5 units to \"Cotton\" via Bulk Restock.', '2026-07-17 15:48:56'),
(721, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 45 units to \"Cotton\" via Bulk Restock.', '2026-07-17 15:48:56'),
(722, 1, 'admin', 'admin', 'Account Updated', 'Admin updated user details for #13 (BTS0001).', '2026-07-17 18:04:12'),
(723, 1, 'admin', 'admin', 'Password Reset', 'Admin generated a new password for #13 (BTS0001).', '2026-07-17 18:06:54'),
(724, 1, 'admin', 'admin', 'Account Updated', 'Admin updated user details for #13 (BTS0001).', '2026-07-17 18:06:54'),
(725, 13, 'staff', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-07-17 18:14:56'),
(726, 1, 'admin', 'admin', 'Password Reset', 'Admin generated a new password for #13 (BTS0001).', '2026-07-17 18:15:43'),
(727, 1, 'admin', 'admin', 'Account Updated', 'Admin updated user details for #13 (BTS0001).', '2026-07-17 18:15:43'),
(728, 1, 'admin', 'admin', 'Account Status Changed', 'Admin deactivated user account #13.', '2026-07-17 18:30:22'),
(729, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-07-17 18:54:26'),
(730, 1, 'admin', 'admin', 'Account Updated', 'Admin updated user details for #1 (admin).', '2026-07-18 21:24:26'),
(731, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-07-18 21:25:17'),
(732, 1, 'admin', 'category', 'Category Added', 'New category \"T-shirts\" was added in Settings.', '2026-07-18 21:34:59'),
(733, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-07-18 21:34:59'),
(734, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-07-18 21:35:05'),
(735, 1, 'admin', 'folder', 'Category Archived', 'Category \"T-shirts\" was archived, hiding its products.', '2026-07-18 21:35:39'),
(736, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-07-18 21:37:42'),
(737, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-07-18 21:37:54'),
(738, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-07-18 21:50:05'),
(739, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-07-18 21:50:26'),
(740, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-07-18 21:54:49'),
(741, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-07-18 21:57:58'),
(742, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-07-18 21:58:03'),
(743, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-07-18 22:03:15'),
(744, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-07-18 22:04:11'),
(745, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-07-18 22:13:35'),
(746, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 80430055326850 was marked verified and stock was deducted.', '2026-07-18 22:14:12'),
(747, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-07-18 22:41:58'),
(748, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Needle\" inventory details.', '2026-07-18 22:42:25'),
(749, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-07-18 22:46:44'),
(750, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Juki Oil\" inventory details.', '2026-07-18 22:46:55'),
(751, 2, 'staff', 'sell', 'Staff Sale', 'Order 07-18-26-003 processed by staff. Total: ₱450.00', '2026-07-18 23:00:47'),
(752, 2, 'staff', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-07-18 23:01:04'),
(753, 2, 'staff', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-07-18 23:01:19'),
(754, 2, 'staff', 'sell', 'Staff Sale', 'Order 07-19-26-001 processed by staff. Total: ₱90.00', '2026-07-19 23:28:10'),
(755, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-07-19 23:32:31'),
(756, 2, 'staff', 'sell', 'Staff Sale', 'Order 07-26-26-001 processed by staff. Total: ₱35.00', '2026-07-26 22:37:11'),
(757, 2, 'staff', 'orders', 'Order Status Updated', 'Order #152 is now being prepared.', '2026-07-26 22:38:38'),
(758, 2, 'staff', 'orders', 'Order Status Updated', 'Order #152 status: Ready for Pick-up.', '2026-07-26 22:38:40'),
(759, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #152.', '2026-07-26 22:39:06'),
(760, 1, 'admin', 'info', 'Stock Deducted', '1x Nylon deducted from stock as replacement for damaged item in Order #07-26-26-001.', '2026-07-30 16:52:42'),
(761, 1, 'admin', 'warning', 'Item Returned Damaged', '1x Nylon from Order #07-26-26-001 was added to Damaged Inventory.', '2026-07-30 16:52:42'),
(762, 1, 'admin', 'info', 'Order Replacement', 'Replacement processed for Order #07-26-26-001 due to product damage.', '2026-07-30 16:52:42'),
(763, 1, 'admin', 'info', 'Stock Deducted', '1x Needle deducted from stock as replacement for damaged item in Order #07-19-26-001.', '2026-07-30 16:54:10'),
(764, 1, 'admin', 'warning', 'Item Returned Damaged', '1x Needle from Order #07-19-26-001 was added to Damaged Inventory.', '2026-07-30 16:54:10'),
(765, 1, 'admin', 'info', 'Order Replacement', 'Replacement processed for Order #07-19-26-001 due to product damage.', '2026-07-30 16:54:10'),
(766, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-07-31 10:21:47'),
(767, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-07-31 10:31:23'),
(768, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Nylon\" to inventory.', '2026-08-01 15:59:49'),
(769, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Cotton\" to inventory.', '2026-08-01 16:05:48'),
(770, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-08-01 16:10:40'),
(771, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-08-01 16:10:44'),
(772, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-08-01 16:12:00'),
(773, 1, 'admin', 'payments', 'Payment Refunded', 'Transaction #159 (Order #08-01-26-001) was refunded. Receipt: uploads/refunds/refund_159_1785571961.webp', '2026-08-01 16:12:41'),
(774, 24, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-08-01 16:23:55'),
(775, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 7041484549172 was marked verified and stock was deducted.', '2026-08-01 16:24:43'),
(776, 2, 'staff', 'inventory_2', 'Product Restocked', 'Admin added 12 units to \"Juki Oil\" via Bulk Restock.', '2026-08-01 16:28:40'),
(777, 2, 'staff', 'orders', 'Order Status Updated', 'Order #160 is now being prepared.', '2026-08-01 16:41:03'),
(778, 2, 'staff', 'orders', 'Order Status Updated', 'Order #160 status: Ready for Pick-up.', '2026-08-01 16:41:20'),
(779, 24, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #160.', '2026-08-01 16:41:34'),
(780, 1, 'admin', 'admin', 'Password Reset', 'Admin manually reset password for user #25.', '2026-08-01 23:43:24'),
(781, 1, 'admin', 'admin', 'Account Status Changed', 'Admin deactivated user account #25.', '2026-08-01 23:44:25'),
(782, 1, 'admin', 'admin', 'Account Status Changed', 'Admin deactivated user account #26.', '2026-08-01 23:47:03'),
(783, 1, 'admin', 'admin', 'Account Status Changed', 'Admin deactivated user account #27.', '2026-08-01 23:48:22'),
(784, 1, 'admin', 'admin', 'Account Status Changed', 'Admin activated user account #27.', '2026-08-01 23:48:38'),
(785, 1, 'admin', 'admin', 'Password Reset', 'Admin manually reset password for user #29.', '2026-08-01 23:50:13'),
(786, 1, 'admin', 'admin', 'Password Reset', 'Admin manually reset password for user #29.', '2026-08-01 23:51:17'),
(787, 1, 'admin', 'admin', 'Account Status Changed', 'Admin deactivated user account #27.', '2026-08-01 23:53:05'),
(788, 1, 'admin', 'admin', 'Account Status Changed', 'Admin deactivated user account #28.', '2026-08-01 23:53:10'),
(789, 1, 'admin', 'admin', 'Account Status Changed', 'Admin deactivated user account #29.', '2026-08-01 23:53:14'),
(790, 30, 'admin', 'admin', 'Password Reset', 'Admin manually reset password for user #30.', '2026-08-01 23:54:57'),
(791, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-08-05 17:29:18'),
(792, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-08-05 17:30:07'),
(793, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-08-05 17:46:14'),
(794, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-09-11 01:01:33'),
(795, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-09-11 01:03:44'),
(796, 6, 'customer', 'person_off', 'Deactivation Request', 'Customer #6 (isabela park) submitted an account deactivation request.', '2026-09-11 01:47:45'),
(797, 1, 'admin', 'person_off', 'Account Deactivated by Request', 'Admin approved deactivation request for customer isabela park (#6).', '2026-09-11 01:48:20'),
(798, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-09-14 22:05:23'),
(799, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-09-14 22:12:21'),
(800, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-09-14 22:29:24'),
(801, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-09-15 21:35:48'),
(802, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-09-15 21:36:36'),
(803, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-09-15 21:57:12'),
(804, 1, 'admin', 'payments', 'Sale Confirmed', 'Current order was completed by system.', '2026-09-16 23:09:28'),
(805, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Needle\" to inventory.', '2026-09-17 22:42:39'),
(806, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Cotton\" to inventory.', '2026-09-17 22:45:12'),
(807, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Cotton\" to inventory.', '2026-09-17 22:47:15'),
(808, 35, 'admin', 'admin', 'Password Reset', 'Admin manually reset password for user #35.', '2026-09-18 03:54:19'),
(809, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-09-19 23:16:43'),
(810, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 7041484549172 was marked verified and stock was deducted.', '2026-09-19 23:17:18'),
(811, 2, 'staff', 'orders', 'Order Status Updated', 'Order #169 is now being prepared.', '2026-09-19 23:17:36'),
(812, 2, 'staff', 'orders', 'Order Status Updated', 'Order #169 status: Ready for Pick-up.', '2026-09-19 23:17:53');
INSERT INTO `activity_logs` (`id`, `user_id`, `user_type`, `icon`, `title`, `details`, `created_at`) VALUES
(813, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #169.', '2026-09-19 23:19:26'),
(814, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-09-19 23:22:12'),
(815, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 7041484549172 was marked verified and stock was deducted.', '2026-09-19 23:22:39'),
(816, 2, 'staff', 'orders', 'Order Status Updated', 'Order #170 is now being prepared.', '2026-09-19 23:23:14'),
(817, 2, 'staff', 'orders', 'Order Status Updated', 'Order #170 status: Out for Delivery.', '2026-09-19 23:23:30'),
(818, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #170.', '2026-09-19 23:24:11'),
(819, 2, 'staff', 'inventory_2', 'Product Added', 'Staff added \"Hotdog\" to inventory.', '2026-09-19 23:34:17'),
(820, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Hotdog\" inventory details.', '2026-09-19 23:35:04'),
(821, 1, 'admin', 'archive', 'Item Archived', 'Hotdog was archived from inventory.', '2026-09-19 23:35:21'),
(822, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-09-20 01:32:31'),
(823, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 7041484549172 was marked verified and stock was deducted.', '2026-09-20 01:33:29'),
(824, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Cotton\" to inventory.', '2026-09-22 16:11:49'),
(825, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-09-22 16:12:26'),
(826, 1, 'admin', 'archive', 'Item Archived', 'Cotton was archived from inventory.', '2026-09-22 16:12:32'),
(827, 1, 'admin', 'admin', 'Account Updated', 'Admin updated user details for #1 (admin).', '2026-09-22 17:06:32'),
(828, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-09-22 17:21:27'),
(829, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-09-22 17:22:30'),
(830, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-09-22 17:33:21'),
(831, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-09-22 17:40:02'),
(832, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-09-22 17:41:58'),
(833, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 7041484549172 was marked verified and stock was deducted.', '2026-09-22 17:42:27'),
(834, 2, 'staff', 'orders', 'Order Status Updated', 'Order #176 is now being prepared.', '2026-09-22 17:42:36'),
(835, 2, 'staff', 'orders', 'Order Status Updated', 'Order #176 status: Ready for Pick-up.', '2026-09-22 17:42:37'),
(836, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #176.', '2026-09-22 17:42:55'),
(837, 3, 'customer', 'payments', 'Refund Requested', 'Customer requested a refund for transaction #176.', '2026-09-22 17:44:05'),
(838, 3, 'customer', 'payments', 'Refund Requested', 'Customer requested a refund for transaction #176.', '2026-09-22 17:44:09'),
(839, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-09-22 18:58:33'),
(840, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-09-22 19:02:46'),
(841, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-09-22 19:03:33'),
(842, 2, 'staff', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-09-22 19:22:52'),
(843, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-09-22 19:23:50'),
(844, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-09-22 19:25:06'),
(845, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 09-23-26-001 completed by Renz Cruz Pogio.', '2026-09-24 01:13:49'),
(846, 36, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-09-24 21:10:20'),
(847, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 6045395869514 was marked verified and stock was deducted.', '2026-09-24 21:10:47'),
(848, 2, 'staff', 'orders', 'Order Status Updated', 'Order #178 is now being prepared.', '2026-09-24 21:14:06'),
(849, 2, 'staff', 'orders', 'Order Status Updated', 'Order #178 status: Out for Delivery.', '2026-09-24 21:15:12'),
(850, 36, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-09-24 21:16:16'),
(851, 1, 'admin', 'rejected', 'Transaction Rejected', 'Reference 6045395869514 was rejected by admin.', '2026-09-24 21:17:08'),
(852, 1, 'admin', 'rejected', 'Transaction Rejected', 'Reference 7041484549172 was rejected by admin.', '2026-09-24 21:18:47'),
(853, 1, 'admin', 'admin', 'Customer Auto-Banned', 'Customer ID 3 was automatically archived after hitting 3 rejected transactions.', '2026-09-24 21:18:51'),
(854, 36, 'customer', 'payments', 'Payment Resent', 'Customer resent payment for Order 09-24-2026-003 (Ref: 6045395869514)', '2026-09-24 21:19:37'),
(855, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 6045395869514 was marked verified and stock was deducted.', '2026-09-24 21:20:05'),
(856, 2, 'staff', 'orders', 'Order Status Updated', 'Order #179 is now being prepared.', '2026-09-24 21:20:28'),
(857, 2, 'staff', 'orders', 'Order Status Updated', 'Order #179 is now being prepared.', '2026-09-24 21:20:34'),
(858, 36, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #178.', '2026-09-24 21:20:37'),
(859, 2, 'staff', 'orders', 'Order Status Updated', 'Order #179 is now being prepared.', '2026-09-24 21:20:37'),
(860, 2, 'staff', 'orders', 'Order Status Updated', 'Order #179 status: Ready for Pick-up.', '2026-09-24 21:26:29'),
(861, 2, 'staff', 'orders', 'Order Status Updated', 'Order #179 status: Ready for Pick-up.', '2026-09-24 21:26:34'),
(862, 36, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-09-24 21:28:30'),
(863, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 6045395869514 was marked verified and stock was deducted.', '2026-09-24 21:28:56'),
(864, 2, 'staff', 'orders', 'Order Status Updated', 'Order #180 is now being prepared.', '2026-09-24 21:29:15'),
(865, 2, 'staff', 'orders', 'Order Status Updated', 'Order #180 status: Ready for Pick-up.', '2026-09-24 21:31:55'),
(866, 36, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-09-24 21:32:39'),
(867, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 6045395869514 was marked verified and stock was deducted.', '2026-09-24 21:41:50'),
(868, 36, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #180.', '2026-09-24 21:44:47'),
(869, 36, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #179.', '2026-09-24 21:51:16'),
(870, 36, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-09-24 21:52:07'),
(871, 36, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-09-24 21:56:35'),
(872, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 6045395869514 was marked verified and stock was deducted.', '2026-09-24 21:57:50'),
(873, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 6045395869514 was marked verified and stock was deducted.', '2026-09-24 21:58:07'),
(874, 2, 'staff', 'orders', 'Order Status Updated', 'Order #183 is now being prepared.', '2026-09-24 21:59:08'),
(875, 2, 'staff', 'orders', 'Order Status Updated', 'Order #181 is now being prepared.', '2026-09-24 21:59:14'),
(876, 2, 'staff', 'orders', 'Order Status Updated', 'Order #182 is now being prepared.', '2026-09-24 21:59:21'),
(877, 2, 'staff', 'orders', 'Order Status Updated', 'Order #181 status: Ready for Pick-up.', '2026-09-24 21:59:40'),
(878, 36, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #181.', '2026-09-24 21:59:50'),
(879, 2, 'staff', 'orders', 'Order Status Updated', 'Order #182 status: Ready for Pick-up.', '2026-09-24 22:00:05'),
(880, 1, 'admin', 'admin', 'Account Status Changed', 'Admin activated user account #3.', '2026-09-25 00:26:46'),
(881, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-09-25 00:27:47'),
(882, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-09-25 00:39:44'),
(883, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-09-29 00:57:40'),
(884, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-09-29 00:59:13'),
(885, 48, 'staff', 'sell', 'Staff Sale', 'Order 10-01-26-001 processed by staff. Total: ₱35.00', '2026-10-01 22:31:04'),
(886, 1, 'admin', 'admin', 'Account Updated', 'Admin updated user details for #40 (BTS0003).', '2026-10-01 22:43:00'),
(887, 1, 'admin', 'admin', 'Password Reset', 'Admin generated temporary password for user #48.', '2026-10-01 23:01:23'),
(888, 1, 'admin', 'admin', 'Account Status Changed', 'Admin deactivated user account #40.', '2026-10-01 23:03:46'),
(889, 1, 'admin', 'admin', 'Password Reset', 'Admin generated temporary password for user #49.', '2026-10-01 23:05:37'),
(890, 49, 'staff', 'sell', 'Staff Sale', 'Order 10-01-26-002 processed by staff. Total: ₱225.00', '2026-10-01 23:13:27'),
(891, 49, 'staff', 'sell', 'Staff Sale', 'Order 10-01-26-003 processed by staff. Total: ₱65.00', '2026-10-01 23:19:59'),
(892, 49, 'staff', 'sell', 'Staff Sale', 'Order 10-01-26-004 processed by staff. Total: ₱123.00', '2026-10-01 23:21:35'),
(893, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-01-26-005 completed by Renz Cruz Pogio.', '2026-10-01 23:22:54'),
(894, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-10-02 00:05:36'),
(895, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-10-06 23:29:04'),
(896, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-10-07 01:16:53'),
(897, 1, 'admin', 'verified', 'Transaction Verified', 'Reference G20250923184512678901 was marked verified and stock was deducted.', '2026-10-07 01:17:10'),
(898, 52, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-10-07 23:56:23'),
(899, 52, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-10-08 00:02:52'),
(900, 52, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-10-08 00:13:44'),
(901, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-08-26-001 completed by Renz Cruz Pogio.', '2026-10-09 00:30:00'),
(902, 1, 'admin', 'info', 'Stock Deducted', '1x Cotton deducted from stock as replacement for damaged item in Order #10-08-26-001.', '2026-10-09 00:31:53'),
(903, 1, 'admin', 'warning', 'Item Returned Damaged', '1x Cotton from Order #10-08-26-001 was added to Damaged Inventory.', '2026-10-09 00:31:53'),
(904, 1, 'admin', 'info', 'Order Replacement', 'Replacement processed for Order #10-08-26-001 due to product damage.', '2026-10-09 00:31:53'),
(905, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-09 23:36:58'),
(906, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-09 23:41:13'),
(907, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Nylon\" to inventory.', '2026-10-09 23:47:35'),
(908, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-12 13:00:36'),
(909, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-12-26-002 completed by Renz Cruz Pogio.', '2026-10-12 22:03:27'),
(910, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-12-26-003 completed by Renz Cruz Pogio.', '2026-10-12 22:10:18'),
(911, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-12-26-004 completed by Renz Cruz Pogio.', '2026-10-12 22:13:10'),
(912, 1, 'admin', 'assignment_late', 'Stock Deducted (Damaged)', '99x \"Juki Oil\" (ID: #112) deducted from available inventory due to damage (Crushed Packaging). Remaining stock: 100.', '2026-10-12 23:07:02'),
(913, 1, 'admin', 'info', 'Damaged Item Logged (Pre-Inventory)', 'Recorded 99x damaged newly delivered item: \"Juki Oil\" (Defective / Broken) from source: . Not deducted from active stock.', '2026-10-12 23:10:37'),
(914, 1, 'admin', 'assignment_late', 'Stock Deducted (Damaged)', '10x \"Juki Oil\" (ID: #112) deducted from available inventory due to damage (Crushed Packaging). Remaining stock: 90.', '2026-10-12 23:23:52'),
(915, 1, 'admin', 'warning', 'Stock Adjusted (Damage Correction)', 'Adjusted damaged stock for \"Juki Oil\" (ID: #112) from 10 to 9. Inventory available stock updated to 91.', '2026-10-12 23:27:13'),
(916, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-12-26-005 completed by Renz Cruz Pogio.', '2026-10-12 23:55:40'),
(917, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-12-26-006 completed by Renz Cruz Pogio.', '2026-10-12 23:56:15'),
(918, 1, 'admin', 'inventory', 'Price Updated', 'Price of \"Nylon\" updated from ₱12.00 to ₱38.00 by Renz Cruz Pogio.', '2026-10-13 00:22:56'),
(919, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-10-13 00:42:26'),
(920, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-10-13 00:44:15'),
(921, 2, 'staff', 'sell', 'Staff Sale', 'Order 10-12-26-001 processed by staff. Total: ₱35.00', '2026-10-13 00:51:12'),
(922, 2, 'staff', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-10-13 00:52:04'),
(923, 2, 'staff', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-10-13 00:52:07'),
(924, 2, 'staff', 'delete', 'Item Voided', 'Staff voided 3x Juki Oil (1/2 gallon) from current sale. Reason: Wrong item selected', '2026-10-13 01:29:57'),
(925, 2, 'staff', 'remove_shopping_cart', 'Sale Voided', 'Staff voided current sale (7 items, ₱245.00 - 4x Nipper, 3x Cotton). Reason: Customer cancelled order', '2026-10-13 01:33:53'),
(926, 2, 'staff', 'orders', 'Order Status Updated', 'Order #191 is now being prepared.', '2026-10-13 01:44:18'),
(927, 2, 'staff', 'orders', 'Order Status Updated', 'Order #183 status: Ready for Pick-up.', '2026-10-13 01:44:20'),
(928, 1, 'admin', 'verified', 'Transaction Verified', 'Reference OCRTEST20260001 was marked verified and stock was deducted.', '2026-10-13 02:05:53'),
(929, 1, 'admin', 'rejected', 'Transaction Rejected', 'Reference OCRTEST20260001 was rejected by admin.', '2026-10-13 02:06:12'),
(930, 1, 'admin', 'admin', 'Customer Auto-Banned', 'Customer ID 3 was automatically archived after hitting 3 rejected transactions.', '2026-10-13 02:06:12'),
(931, 1, 'admin', 'rejected', 'Transaction Rejected', 'Reference OCRTEST20260001 was rejected by admin.', '2026-10-13 02:06:20'),
(932, 1, 'admin', 'rejected', 'Transaction Rejected', 'Reference OCRTEST20260001 was rejected by admin.', '2026-10-13 02:06:34'),
(933, 1, 'admin', 'admin', 'Customer Auto-Banned', 'Customer ID 3 was automatically archived after hitting 3 rejected transactions.', '2026-10-13 02:06:34'),
(934, 1, 'admin', 'verified', 'Transaction Verified', 'Reference OCRTEST20260001 was marked verified and stock was deducted.', '2026-10-13 02:07:06'),
(935, 1, 'admin', 'info', 'Product Exchange', 'Exchanged 1x Nipper (Na) [big] for Nipper (Na) [small] in Order #10-12-26-001. Price Credit: -₱10.00', '2026-10-13 02:12:35'),
(936, 1, 'admin', 'info', 'Stock Deducted', '1x Nipper deducted from stock as replacement for damaged item in Order #10-12-26-001.', '2026-10-13 02:13:27'),
(937, 1, 'admin', 'warning', 'Item Returned Damaged', '1x Nipper from Order #10-12-26-001 was added to Damaged Inventory.', '2026-10-13 02:13:27'),
(938, 1, 'admin', 'info', 'Order Replacement', 'Replacement processed for Order #10-12-26-001 due to product damage.', '2026-10-13 02:13:27'),
(939, 2, 'staff', 'sell', 'Staff Sale', 'Order 10-12-26-002 processed by staff. Total: ₱35.00', '2026-10-13 02:18:01'),
(940, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 90 units to \"Cotton\" via Bulk Restock.', '2026-10-13 21:40:26'),
(941, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-13-26-003 completed by Renz Cruz Pogio.', '2026-10-13 21:46:53'),
(942, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 100 units to \"Cotton\".', '2026-10-13 21:48:24'),
(943, 2, 'staff', 'sell', 'Staff Sale', 'Order 10-13-26-004 processed by staff. Total: ₱525.00', '2026-10-13 21:51:58'),
(944, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 80 units to \"Cotton\".', '2026-10-13 21:53:29'),
(945, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 54 units to \"Cotton\".', '2026-10-13 21:56:50'),
(946, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-13-26-005 completed by Renz Cruz Pogio.', '2026-10-13 22:32:56'),
(947, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-13-26-006 completed by Renz Cruz Pogio.', '2026-10-13 22:38:17'),
(948, 1, 'admin', 'info', 'Stock Restored', 'Stock restored for Order #10-13-26-004 after non-damaged return.', '2026-10-13 23:21:21'),
(949, 1, 'admin', 'payments', 'Payment Refunded', 'Transaction #208 (Order #10-13-26-004) was refunded. Receipt: uploads/refunds/refund_208_1791904881.png', '2026-10-13 23:21:21'),
(950, 1, 'admin', 'verified', 'Transaction Verified', 'Reference OCRTEST20260001 was marked verified and stock was deducted.', '2026-10-13 23:26:32'),
(951, 1, 'admin', 'verified', 'Transaction Verified', 'Reference G20250923184512678901 was marked verified and stock was deducted.', '2026-10-13 23:27:00'),
(952, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 7041484549172 was marked verified and stock was deducted.', '2026-10-13 23:27:06'),
(953, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 7041484549172 was marked verified and stock was deducted.', '2026-10-13 23:29:17'),
(954, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 7041484549172 was marked verified and stock was deducted.', '2026-10-13 23:29:22'),
(955, 1, 'admin', 'rejected', 'Transaction Rejected', 'Reference 7041484549172 was rejected by admin.', '2026-10-13 23:29:48'),
(956, 1, 'admin', 'admin', 'Customer Auto-Banned', 'Customer ID 3 was automatically archived after hitting 3 rejected transactions.', '2026-10-13 23:29:48'),
(957, 1, 'admin', 'payments', 'Payment Refunded', 'Transaction #172 (Order #09-22-2026-001) was refunded. Receipt: uploads/refunds/refund_172_1791905490.png', '2026-10-13 23:31:30'),
(958, 1, 'admin', 'admin', 'Account Status Changed', 'Admin activated user account #3.', '2026-10-13 23:32:07'),
(959, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-13 23:34:52'),
(960, 1, 'admin', 'payments', 'Payment Refunded', 'Transaction #211 (Order #10-13-2026-007) was refunded. Receipt: uploads/refunds/refund_211_1791905802.png', '2026-10-13 23:36:42'),
(961, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-13 23:37:44'),
(962, 1, 'admin', 'info', 'Stock Not Restored', 'Order #10-13-2026-008 was pending verification (stock had not yet been deducted), so inventory was untouched.', '2026-10-13 23:44:57'),
(963, 1, 'admin', 'payments', 'Payment Refunded', 'Transaction #212 (Order #10-13-2026-008) was refunded. Receipt: uploads/refunds/refund_212_1791906296.png', '2026-10-13 23:44:57'),
(964, 1, 'admin', 'info', 'Stock Restored', 'Stock restored for Order #10-13-26-006 after non-damaged return.', '2026-10-13 23:47:06'),
(965, 1, 'admin', 'payments', 'Payment Refunded', 'Transaction #210 (Order #10-13-26-006) was refunded. Receipt: uploads/refunds/refund_210_1791906426.png', '2026-10-13 23:47:06'),
(966, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-13-26-009 completed by Renz Cruz Pogio.', '2026-10-13 23:47:34'),
(967, 1, 'admin', 'info', 'Stock Restored', 'Stock restored for Order #10-13-26-009 after non-damaged return.', '2026-10-13 23:48:28'),
(968, 1, 'admin', 'payments', 'Payment Refunded', 'Transaction #213 (Order #10-13-26-009) was refunded. Receipt: uploads/refunds/refund_213_1791906508.png', '2026-10-13 23:48:28'),
(969, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-13-26-010 completed by Renz Cruz Pogio.', '2026-10-13 23:49:02'),
(970, 1, 'admin', 'info', 'Product Exchange', 'Exchanged 3x Needle (Local) [pack] for Needle (Original) [pack] in Order #10-13-26-010. Price Top-up: ₱180.00', '2026-10-13 23:50:11'),
(971, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-13-26-001 completed by Renz Cruz Pogio.', '2026-10-14 00:22:19'),
(972, 1, 'admin', 'info', 'Product Exchange', 'Exchanged 1x Needle (Local) [pack] for Needle (Original) [pack] in Order #10-13-26-001. Net Price Difference: +₱60.00.', '2026-10-14 00:22:57'),
(973, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-13-26-002 completed by Renz Cruz Pogio.', '2026-10-14 00:54:20'),
(974, 1, 'admin', 'info', 'Product Exchange', 'Exchanged 1x Needle (Local) [pack] for Needle (Original) [pack] in Order #10-13-26-002. Net Price Difference: +₱60.00.', '2026-10-14 00:55:10'),
(975, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-13-26-003 completed by Renz Cruz Pogio.', '2026-10-14 01:03:46'),
(976, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-13-26-004 completed by Renz Cruz Pogio.', '2026-10-14 01:22:20'),
(977, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-14-26-001 completed by Renz Cruz Pogio.', '2026-10-14 01:37:17'),
(978, 1, 'admin', 'info', 'Stock Deducted', '1x Nipper deducted from stock as replacement for damaged item in Order #10-14-26-001.', '2026-10-14 01:43:03'),
(979, 1, 'admin', 'warning', 'Item Returned Damaged', '1x Nipper from Order #10-14-26-001 was added to Damaged Inventory (Reason: rusty).', '2026-10-14 01:43:03'),
(980, 1, 'admin', 'info', 'Order Replacement', 'Replacement for damage processed for Order #10-14-26-001. 1x Nipper → Nipper (Diff: ₱0.00)', '2026-10-14 01:43:03'),
(981, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Cotton\" to inventory.', '2026-10-14 02:29:17'),
(982, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-10-14 03:00:27'),
(983, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-10-14 03:01:07'),
(984, 1, 'admin', 'inventory', 'Price Updated', 'Price of \"Cotton\" updated from ₱100.00 to ₱30.00 by Renz Cruz Pogio.', '2026-10-14 03:05:38'),
(985, 1, 'admin', 'inventory', 'Price Updated', 'Price of \"Juki Oil\" updated from ₱85.00 to ₱75.00 by Renz Cruz Pogio.', '2026-10-14 03:06:08'),
(986, 1, 'admin', 'inventory', 'Price Updated', 'Price of \"Cotton\" updated from ₱130.00 to ₱129.91 by Renz Cruz Pogio.', '2026-10-14 03:06:08'),
(987, 1, 'admin', 'admin', 'Password Reset', 'Admin updated password for user #2 (staff).', '2026-10-14 15:50:53'),
(988, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-10-20 02:33:21'),
(989, 1, 'admin', 'archive', 'Item Archived', 'Cotton was archived from inventory.', '2026-10-20 02:33:43'),
(990, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Cotton\" to inventory.', '2026-10-20 02:34:26'),
(991, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-10-20 21:45:12'),
(992, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-10-20 21:45:40'),
(993, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-10-20 21:45:47'),
(994, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-20 22:04:31'),
(995, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-10-20 22:34:47'),
(996, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-10-20 22:34:58'),
(997, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-20 22:35:23'),
(998, 1, 'admin', 'verified', 'Transaction Verified', 'Reference GCA20261013A123456789 was marked verified and stock was deducted.', '2026-10-20 22:36:10'),
(999, 1, 'admin', 'verified', 'Transaction Verified', 'Reference GCA20261013A123456789 was marked verified and stock was deducted.', '2026-10-20 22:36:13'),
(1000, 1, 'admin', 'verified', 'Transaction Verified', 'Reference GCA20261013A123456789 was marked verified and stock was deducted.', '2026-10-20 22:36:24'),
(1001, 1, 'admin', 'admin', 'Password Reset', 'Admin updated password for user #2 (staff).', '2026-10-20 22:37:41'),
(1002, 2, 'staff', 'orders', 'Order Status Updated', 'Order #222 is now being prepared.', '2026-10-20 23:06:43'),
(1003, 2, 'staff', 'orders', 'Order Status Updated', 'Order #221 is now being prepared.', '2026-10-20 23:06:44'),
(1004, 2, 'staff', 'orders', 'Order Status Updated', 'Order #220 is now being prepared.', '2026-10-20 23:06:46'),
(1005, 2, 'staff', 'orders', 'Order Status Updated', 'Order #199 is now being prepared.', '2026-10-20 23:06:50'),
(1006, 2, 'staff', 'orders', 'Order Status Updated', 'Order #194 is now being prepared.', '2026-10-20 23:06:50'),
(1007, 2, 'staff', 'orders', 'Order Status Updated', 'Order #220 status: Ready for Pick-up.', '2026-10-20 23:06:57'),
(1008, 2, 'staff', 'orders', 'Order Status Updated', 'Order #221 status: Ready for Pick-up.', '2026-10-20 23:06:58'),
(1009, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #220.', '2026-10-20 23:07:18'),
(1010, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #221.', '2026-10-20 23:07:30'),
(1011, 3, 'customer', 'payments', 'Refund Requested', 'Customer requested a refund for transaction #220.', '2026-10-20 23:13:03'),
(1012, 1, 'admin', 'info', 'Stock Restored', 'Stock restored for Order #09-22-2026-005 after non-damaged return.', '2026-10-20 23:18:04'),
(1013, 1, 'admin', 'payments', 'Payment Refunded', 'Transaction #176 (Order #09-22-2026-005) was refunded. Receipt: uploads/refunds/refund_176_1792509484.png', '2026-10-20 23:18:04'),
(1014, 1, 'admin', 'info', 'Stock Deducted', '1x Cotton deducted from stock as replacement for damaged item in Order #10-20-26-001.', '2026-10-20 23:19:24'),
(1015, 1, 'admin', 'warning', 'Item Returned Damaged', '1x Cotton from Order #10-20-26-001 was added to Damaged Inventory (Reason: ).', '2026-10-20 23:19:24'),
(1016, 1, 'admin', 'info', 'Order Replacement', 'Replacement for damage processed for Order #10-20-26-001. 1x Cotton → Cotton (Diff: ₱0.00)', '2026-10-20 23:19:24'),
(1017, 2, 'staff', 'sell', 'Staff Sale', 'Order 10-20-26-004 processed by staff. Total: ₱35.00', '2026-10-20 23:59:41'),
(1018, 2, 'staff', 'sell', 'Staff Sale', 'Order 10-21-26-001 processed by staff. Total: ₱85.00', '2026-10-21 00:06:44'),
(1019, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-21-26-002 completed by Renz Cruz Pogio.', '2026-10-21 00:11:51'),
(1020, 2, 'staff', 'sell', 'Staff Sale', 'Order 10-21-26-003 processed by staff. Total: ₱380.00', '2026-10-21 00:35:56'),
(1021, 2, 'staff', 'sell', 'Staff Sale', 'Order 10-21-26-004 processed by staff. Total: ₱2,730.00', '2026-10-21 00:36:48'),
(1022, 2, 'staff', 'sell', 'Staff Sale', 'Order 10-21-26-005 processed by staff. Total: ₱85.00', '2026-10-21 00:51:47'),
(1023, 2, 'staff', 'sell', 'Staff Sale', 'Order 10-21-26-006 processed by staff. Total: ₱460.00', '2026-10-21 00:52:12'),
(1024, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-21-26-007 completed by Renz Cruz Pogio.', '2026-10-21 00:52:59'),
(1025, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-21 02:03:53'),
(1026, 1, 'admin', 'verified', 'Transaction Verified', 'Reference GCA20261013A123456789 was marked verified and stock was deducted.', '2026-10-21 02:04:27'),
(1027, 2, 'staff', 'orders', 'Order Status Updated', 'Order #231 is now being prepared.', '2026-10-21 02:04:53'),
(1028, 2, 'staff', 'orders', 'Order Status Updated', 'Order #231 status: Ready for Pick-up.', '2026-10-21 02:04:53'),
(1029, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #231.', '2026-10-21 02:04:59'),
(1030, 3, 'customer', 'support', 'Customer Damaged Item Replacement Request', 'Customer Customer submitted Damaged Item Replacement for Cotton (Order #10-21-26-008). Must be completed in store upon approval.', '2026-10-21 02:07:17'),
(1031, 1, 'admin', 'support', 'Customer Request Under Review', 'Renz Cruz Pogio updated Damaged Item Replacement request (#1) for Order #10-21-26-008 to Under Review.', '2026-10-21 02:08:48'),
(1032, 1, 'admin', 'support', 'Customer Request Under Review', 'Renz Cruz Pogio updated Damaged Item Replacement request (#1) for Order #10-21-26-008 to Under Review.', '2026-10-21 02:08:49'),
(1033, 1, 'admin', 'support', 'Customer Request Under Review', 'Renz Cruz Pogio updated Damaged Item Replacement request (#1) for Order #10-21-26-008 to Under Review.', '2026-10-21 02:08:50'),
(1034, 1, 'admin', 'support', 'Customer Request Under Review', 'Renz Cruz Pogio updated Damaged Item Replacement request (#1) for Order #10-21-26-008 to Under Review.', '2026-10-21 02:08:50'),
(1035, 1, 'admin', 'support', 'Customer Request Under Review', 'Renz Cruz Pogio updated Damaged Item Replacement request (#1) for Order #10-21-26-008 to Under Review.', '2026-10-21 02:08:50'),
(1036, 1, 'admin', 'support', 'Customer Request Under Review', 'Renz Cruz Pogio updated Damaged Item Replacement request (#1) for Order #10-21-26-008 to Under Review.', '2026-10-21 02:08:50'),
(1037, 1, 'admin', 'support', 'Customer Request Under Review', 'Renz Cruz Pogio updated Damaged Item Replacement request (#1) for Order #10-21-26-008 to Under Review.', '2026-10-21 02:08:50'),
(1038, 1, 'admin', 'support', 'Customer Request Approved', 'Renz Cruz Pogio updated Damaged Item Replacement request (#1) for Order #10-21-26-008 to Approved.', '2026-10-21 02:08:53'),
(1039, 1, 'admin', 'support', 'Customer Request Approved', 'Renz Cruz Pogio updated Damaged Item Replacement request (#1) for Order #10-21-26-008 to Approved.', '2026-10-21 02:08:53'),
(1040, 1, 'admin', 'support', 'Customer Request Approved', 'Renz Cruz Pogio updated Damaged Item Replacement request (#1) for Order #10-21-26-008 to Approved.', '2026-10-21 02:09:34'),
(1041, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-21 02:10:02'),
(1042, 1, 'admin', 'verified', 'Transaction Verified', 'Reference GCA20261013A123456789 was marked verified and stock was deducted.', '2026-10-21 02:10:10'),
(1043, 2, 'staff', 'orders', 'Order Status Updated', 'Order #232 is now being prepared.', '2026-10-21 02:10:36'),
(1044, 2, 'staff', 'orders', 'Order Status Updated', 'Order #232 status: Ready for Pick-up.', '2026-10-21 02:10:36'),
(1045, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #232.', '2026-10-21 02:10:53'),
(1046, 3, 'customer', 'support', 'Customer Size/Color Exchange Request', 'Customer Customer submitted Size/Color Exchange for Cotton (Order #10-21-26-009). Must be completed in store upon approval.', '2026-10-21 02:11:15'),
(1047, 1, 'admin', 'support', 'Customer Request Pending', 'Renz Cruz Pogio updated Size/Color Exchange request (#2) for Order #10-21-26-009 to Pending.', '2026-10-21 02:11:53'),
(1048, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-10-21 20:29:37'),
(1049, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-21 21:00:59'),
(1050, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-21 21:41:43'),
(1051, 1, 'admin', 'verified', 'Transaction Verified', 'Reference GPH7K2D9F3A1 was marked verified and stock was deducted.', '2026-10-21 21:41:51'),
(1052, 1, 'admin', 'verified', 'Transaction Verified', 'Reference GCA20261013A123456789 was marked verified and stock was deducted.', '2026-10-21 21:41:55'),
(1053, 1, 'admin', 'verified', 'Transaction Verified', 'Reference GPH7K2D9F3A1 was marked verified and stock was deducted.', '2026-10-21 21:42:02'),
(1054, 2, 'staff', 'orders', 'Order Status Updated', 'Order #233 is now being prepared.', '2026-10-21 21:44:16'),
(1055, 2, 'staff', 'orders', 'Order Status Updated', 'Order #234 is now being prepared.', '2026-10-21 21:44:17'),
(1056, 2, 'staff', 'orders', 'Order Status Updated', 'Order #235 is now being prepared.', '2026-10-21 21:44:31'),
(1057, 2, 'staff', 'orders', 'Order Status Updated', 'Order #233 status: Ready for Pick-up.', '2026-10-21 21:44:32'),
(1058, 2, 'staff', 'orders', 'Order Status Updated', 'Order #234 status: Ready for Pick-up.', '2026-10-21 21:44:33'),
(1059, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #233.', '2026-10-21 21:44:45'),
(1060, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #234.', '2026-10-21 21:44:49'),
(1061, 3, 'customer', 'support', 'Customer Size/Color Exchange Request', 'Customer Customer submitted Size/Color Exchange for Polyester (Order #10-21-26-010). Must be completed in store upon approval.', '2026-10-21 21:46:32'),
(1062, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-21 21:49:01'),
(1063, 1, 'admin', 'rejected', 'Transaction Rejected', 'Reference GCA20261013A123456789 was rejected by admin.', '2026-10-21 21:49:12'),
(1064, 1, 'admin', 'admin', 'Customer Auto-Banned', 'Customer ID 3 was automatically archived after hitting 3 rejected transactions.', '2026-10-21 21:49:12'),
(1065, 1, 'admin', 'admin', 'Account Status Changed', 'Admin activated user account #3.', '2026-10-21 21:50:03'),
(1066, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-21 21:50:33'),
(1067, 1, 'admin', 'info', 'Stock Not Restored', 'Order #10-21-26-014 was pending verification (stock had not yet been deducted), so inventory was untouched.', '2026-10-21 21:51:08'),
(1068, 1, 'admin', 'payments', 'Payment Refunded', 'Transaction #237 (Order #10-21-26-014) was refunded. Receipt: uploads/refunds/refund_237_1792590668.png', '2026-10-21 21:51:08'),
(1069, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-21 22:53:40'),
(1070, 1, 'admin', 'verified', 'Transaction Verified', 'Reference GPH7K2D9F3A1 was marked verified and stock was deducted.', '2026-10-21 22:54:11'),
(1071, 2, 'staff', 'orders', 'Order Status Updated', 'Order #238 is now being prepared.', '2026-10-21 22:59:58'),
(1072, 2, 'staff', 'orders', 'Order Status Updated', 'Order #238 status: Ready for Pick-up.', '2026-10-21 22:59:58'),
(1073, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #238.', '2026-10-21 23:00:47'),
(1074, 3, 'customer', 'support', 'Customer Size/Color Exchange Request', 'Customer Customer submitted Size/Color Exchange for Cotton (Order #10-21-26-015). Must be completed in store upon approval.', '2026-10-21 23:01:08'),
(1075, 1, 'admin', 'support', 'Customer Request Under Review', 'Renz Cruz Pogio updated Size/Color Exchange request (#4) for Order #10-21-26-015 to Under Review.', '2026-10-21 23:12:34'),
(1076, 1, 'admin', 'support', 'Customer Request Under Review', 'Renz Cruz Pogio updated Size/Color Exchange request (#4) for Order #10-21-26-015 to Under Review.', '2026-10-21 23:12:35'),
(1077, 1, 'admin', 'support', 'Customer Request Under Review', 'Renz Cruz Pogio updated Size/Color Exchange request (#4) for Order #10-21-26-015 to Under Review.', '2026-10-21 23:12:35'),
(1078, 1, 'admin', 'support', 'Customer Request Under Review', 'Renz Cruz Pogio updated Size/Color Exchange request (#4) for Order #10-21-26-015 to Under Review.', '2026-10-21 23:45:11'),
(1079, 1, 'admin', 'support', 'Customer Request Approved', 'Renz Cruz Pogio updated Size/Color Exchange request (#4) for Order #10-21-26-015 to Approved.', '2026-10-21 23:58:58'),
(1080, 1, 'admin', 'support', 'Customer Request Replacement Completed', 'Renz Cruz Pogio updated Size/Color Exchange request (#4) for Order #10-21-26-015 to Replacement Completed.', '2026-10-21 23:59:18'),
(1081, 3, 'customer', 'support', 'Customer Size/Color Exchange Request', 'Customer Customer submitted Size/Color Exchange for Cotton (Order #10-21-26-015). Must be completed in store upon approval.', '2026-10-21 23:59:56'),
(1082, 1, 'admin', 'support', 'Customer Request Under Review', 'Renz Cruz Pogio updated Size/Color Exchange request (#5) for Order #10-21-26-015 to Under Review.', '2026-10-22 00:00:29'),
(1083, 1, 'admin', 'support', 'Customer Request Replacement Completed', 'Renz Cruz Pogio updated Size/Color Exchange request (#5) for Order #10-21-26-015 to Replacement Completed.', '2026-10-22 00:00:43'),
(1084, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-22 00:01:46'),
(1085, 1, 'admin', 'verified', 'Transaction Verified', 'Reference GCA20261013A123456789 was marked verified and stock was deducted.', '2026-10-22 00:02:38'),
(1086, 2, 'staff', 'orders', 'Order Status Updated', 'Order #239 is now being prepared.', '2026-10-22 00:03:38'),
(1087, 2, 'staff', 'orders', 'Order Status Updated', 'Order #239 status: Ready for Pick-up.', '2026-10-22 00:03:39'),
(1088, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #239.', '2026-10-22 00:04:01'),
(1089, 3, 'customer', 'support', 'Customer Damaged Item Replacement Request', 'Customer Customer submitted Damaged Item Replacement for Cotton (Order #10-22-26-001). Must be completed in store upon approval.', '2026-10-22 00:04:53'),
(1090, 1, 'admin', 'support', 'Customer Request Under Review', 'Renz Cruz Pogio updated Damaged Item Replacement request (#6) for Order #10-22-26-001 to Under Review.', '2026-10-22 00:05:31'),
(1091, 1, 'admin', 'support', 'Customer Request Approved', 'Renz Cruz Pogio updated Damaged Item Replacement request (#6) for Order #10-22-26-001 to Approved.', '2026-10-22 00:06:14'),
(1092, 1, 'admin', 'info', 'Stock Deducted', '1x Cotton deducted from stock as replacement for damaged item in Order #10-22-26-001.', '2026-10-22 00:06:50'),
(1093, 1, 'admin', 'warning', 'Item Returned Damaged', '1x Cotton from Order #10-22-26-001 was added to Damaged Inventory (Reason: broken).', '2026-10-22 00:06:50'),
(1094, 1, 'admin', 'info', 'Order Replacement', 'Replacement for damage processed for Order #10-22-26-001. 1x Cotton → Cotton (Diff: ₱0.00)', '2026-10-22 00:06:50'),
(1095, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-22 00:07:48'),
(1096, 1, 'admin', 'verified', 'Transaction Verified', 'Reference GCA20261013A123456789 was marked verified and stock was deducted.', '2026-10-22 00:07:57'),
(1097, 2, 'staff', 'orders', 'Order Status Updated', 'Order #240 is now being prepared.', '2026-10-22 00:08:37'),
(1098, 2, 'staff', 'orders', 'Order Status Updated', 'Order #240 status: Ready for Pick-up.', '2026-10-22 00:08:37'),
(1099, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #240.', '2026-10-22 00:09:05'),
(1100, 3, 'customer', 'support', 'Customer Size/Color Exchange Request', 'Customer Customer submitted Size/Color Exchange for Cotton (Order #10-22-26-002). Must be completed in store upon approval.', '2026-10-22 00:10:31'),
(1101, 1, 'admin', 'support', 'Customer Request Replacement Completed', 'Renz Cruz Pogio updated Size/Color Exchange request (#7) for Order #10-22-26-002 to Replacement Completed.', '2026-10-22 00:16:26'),
(1102, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-22 00:50:59'),
(1103, 1, 'admin', 'verified', 'Transaction Verified', 'Reference GCA20261013A123456789 was marked verified and stock was deducted.', '2026-10-22 00:51:31'),
(1104, 2, 'staff', 'orders', 'Order Status Updated', 'Order #241 is now being prepared.', '2026-10-22 00:51:48'),
(1105, 2, 'staff', 'orders', 'Order Status Updated', 'Order #241 status: Ready for Pick-up.', '2026-10-22 00:51:48'),
(1106, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #241.', '2026-10-22 00:51:59'),
(1107, 3, 'customer', 'support', 'Customer Size/Color Exchange Request', 'Customer Customer submitted Size/Color Exchange for Cotton (Order #10-22-26-003). Must be completed in store upon approval.', '2026-10-22 00:52:27'),
(1108, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-22-26-004 completed by Renz Cruz Pogio.', '2026-10-22 00:53:32'),
(1109, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-22-26-005 completed by Renz Cruz Pogio.', '2026-10-22 00:53:43'),
(1110, 1, 'admin', 'info', 'Product Exchange', 'Exchanged 1x Cotton (Blue) [2500m] for Cotton (Red) [2500m] in Order #10-22-26-005. Net Price Difference: ₱0.00.', '2026-10-22 00:54:40'),
(1111, 1, 'admin', 'info', 'Stock Deducted', '1x Cotton deducted from stock as replacement for damaged item in Order #10-22-26-004.', '2026-10-22 00:55:21'),
(1112, 1, 'admin', 'warning', 'Item Returned Damaged', '1x Cotton from Order #10-22-26-004 was added to Damaged Inventory (Reason: defective).', '2026-10-22 00:55:21'),
(1113, 1, 'admin', 'info', 'Order Replacement', 'Replacement for damage processed for Order #10-22-26-004. 1x Cotton → Cotton (Diff: ₱0.00)', '2026-10-22 00:55:21'),
(1114, 1, 'admin', 'support', 'Customer Request Approved', 'Renz Cruz Pogio updated Size/Color Exchange request (#8) for Order #10-22-26-003 to Approved.', '2026-10-22 00:55:53'),
(1115, 1, 'admin', 'support', 'Customer Request Replacement Completed', 'Renz Cruz Pogio updated Size/Color Exchange request (#8) for Order #10-22-26-003 to Replacement Completed.', '2026-10-22 01:07:55'),
(1116, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 50 units to \"Cotton\".', '2026-10-22 01:08:19'),
(1117, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-22 01:08:42'),
(1118, 1, 'admin', 'verified', 'Transaction Verified', 'Reference GCA20261013A123456789 was marked verified and stock was deducted.', '2026-10-22 01:08:53'),
(1119, 2, 'staff', 'orders', 'Order Status Updated', 'Order #244 is now being prepared.', '2026-10-22 01:09:11'),
(1120, 2, 'staff', 'orders', 'Order Status Updated', 'Order #244 status: Ready for Pick-up.', '2026-10-22 01:09:11'),
(1121, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #244.', '2026-10-22 01:09:24'),
(1122, 3, 'customer', 'support', 'Customer Size/Color Exchange Request', 'Customer Customer submitted Size/Color Exchange for Cotton (Order #10-22-26-006). Must be completed in store upon approval.', '2026-10-22 01:17:31'),
(1123, 1, 'admin', 'support', 'Customer Request Approved', 'Renz Cruz Pogio updated Size/Color Exchange request (#9) for Order #10-22-26-006 to Approved.', '2026-10-22 01:18:03'),
(1124, 1, 'admin', 'support', 'Customer Request Replacement Completed', 'Renz Cruz Pogio updated Size/Color Exchange request (#9) for Order #10-22-26-006 to Replacement Completed.', '2026-10-22 01:18:26'),
(1125, NULL, 'admin', 'info', 'Product Exchange', 'Online exchange: Restocked 1 KG of Cotton (Blue) [2500m] and deducted 1 KG of Cotton (Maroon) [2500m] for Order #10-22-26-006.', '2026-10-22 01:30:24'),
(1126, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-22 01:32:07'),
(1127, 1, 'admin', 'verified', 'Transaction Verified', 'Reference GCA20261013A123456789 was marked verified and stock was deducted.', '2026-10-22 01:32:25'),
(1128, 2, 'staff', 'orders', 'Order Status Updated', 'Order #245 is now being prepared.', '2026-10-22 01:33:00'),
(1129, 2, 'staff', 'orders', 'Order Status Updated', 'Order #245 status: Ready for Pick-up.', '2026-10-22 01:33:00'),
(1130, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #245.', '2026-10-22 01:33:25'),
(1131, 3, 'customer', 'support', 'Customer Size/Color Exchange Request', 'Customer Customer submitted Size/Color Exchange for Cotton (Order #10-22-26-007). Must be completed in store upon approval.', '2026-10-22 01:33:39'),
(1132, 1, 'admin', 'support', 'Customer Request Approved', 'Renz Cruz Pogio updated Size/Color Exchange request (#10) for Order #10-22-26-007 to Approved.', '2026-10-22 01:34:53'),
(1133, 1, 'admin', 'info', 'Product Exchange', 'Online exchange: Restocked 1 KG of Cotton (Blue) [2500m] and deducted 1 KG of Cotton (Maroon) [2500m] for Order #10-22-26-007.', '2026-10-22 01:35:26'),
(1134, 1, 'admin', 'support', 'Customer Request Replacement Completed', 'Renz Cruz Pogio updated Size/Color Exchange request (#10) for Order #10-22-26-007 to Replacement Completed.', '2026-10-22 01:35:26'),
(1135, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-22 01:37:12'),
(1136, 1, 'admin', 'verified', 'Transaction Verified', 'Reference GCA20261013A123456789 was marked verified and stock was deducted.', '2026-10-22 01:37:19'),
(1137, 2, 'staff', 'orders', 'Order Status Updated', 'Order #246 is now being prepared.', '2026-10-22 01:37:41'),
(1138, 2, 'staff', 'orders', 'Order Status Updated', 'Order #246 status: Ready for Pick-up.', '2026-10-22 01:37:41'),
(1139, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #246.', '2026-10-22 01:37:46'),
(1140, 3, 'customer', 'support', 'Customer Damaged Item Replacement Request', 'Customer Customer submitted Damaged Item Replacement for Cotton (Order #10-22-26-008). Must be completed in store upon approval.', '2026-10-22 01:38:41'),
(1141, 1, 'admin', 'support', 'Customer Request Replacement Completed', 'Renz Cruz Pogio updated Damaged Item Replacement request (#11) for Order #10-22-26-008 to Replacement Completed.', '2026-10-22 01:39:38'),
(1142, 3, 'customer', 'support', 'Customer Damaged Item Replacement Request', 'Customer Customer submitted Damaged Item Replacement for Cotton (Order #10-22-26-006). Must be completed in store upon approval.', '2026-10-22 01:40:29'),
(1143, 1, 'admin', 'warning', 'Item Returned Damaged', 'Online replacement: Logged 1 KG of damaged Cotton (Blue) [2500m] from Order #10-22-26-006 into Damaged Inventory and deducted 1 KG replacement stock.', '2026-10-22 01:50:22'),
(1144, 1, 'admin', 'support', 'Customer Request Replacement Completed', 'Renz Cruz Pogio updated Damaged Item Replacement request (#12) for Order #10-22-26-006 to Replacement Completed.', '2026-10-22 01:50:22'),
(1145, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-22 01:50:41'),
(1146, 1, 'admin', 'verified', 'Transaction Verified', 'Reference GCA20261013A123456789 was marked verified and stock was deducted.', '2026-10-22 01:50:47'),
(1147, 2, 'staff', 'orders', 'Order Status Updated', 'Order #247 is now being prepared.', '2026-10-22 01:50:52'),
(1148, 2, 'staff', 'orders', 'Order Status Updated', 'Order #247 status: Ready for Pick-up.', '2026-10-22 01:50:52'),
(1149, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #247.', '2026-10-22 01:51:00'),
(1150, 3, 'customer', 'support', 'Customer Damaged Item Replacement Request', 'Customer Customer submitted Damaged Item Replacement for Cotton (Order #10-22-26-009). Must be completed in store upon approval.', '2026-10-22 01:51:25'),
(1151, 1, 'admin', 'warning', 'Item Returned Damaged', 'Online replacement: Logged 1 KG of damaged Cotton (Red) [2500m] from Order #10-22-26-009 into Damaged Inventory and deducted 1 KG replacement stock.', '2026-10-22 01:51:55'),
(1152, 1, 'admin', 'support', 'Customer Request Replacement Completed', 'Renz Cruz Pogio updated Damaged Item Replacement request (#13) for Order #10-22-26-009 to Replacement Completed.', '2026-10-22 01:51:55'),
(1153, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-22-26-010 completed by Renz Cruz Pogio.', '2026-10-22 02:23:41'),
(1154, 1, 'admin', 'info', 'Stock Deducted', '1x Juki Oil deducted from stock as replacement for damaged item in Order #10-22-26-010.', '2026-10-22 02:24:33'),
(1155, 1, 'admin', 'warning', 'Item Returned Damaged', '1x Juki Oil from Order #10-22-26-010 was added to Damaged Inventory (Reason: not sealed properly, damaged).', '2026-10-22 02:24:33'),
(1156, 1, 'admin', 'info', 'Order Replacement', 'Replacement for damage processed for Order #10-22-26-010. 1x Juki Oil → Juki Oil (Diff: ₱0.00)', '2026-10-22 02:24:33'),
(1157, 1, 'admin', 'info', 'Product Exchange', 'Exchanged 1x Juki Oil [1 liter] for Juki Oil [1/2 gallon] in Order #10-22-26-010. Net Price Difference: +₱120.00.', '2026-10-22 02:26:30'),
(1158, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-22 02:31:55'),
(1159, 1, 'admin', 'verified', 'Transaction Verified', 'Reference GCA20261022A123456789 was marked verified and stock was deducted.', '2026-10-22 02:32:04'),
(1160, 2, 'staff', 'orders', 'Order Status Updated', 'Order #249 is now being prepared.', '2026-10-22 02:32:33'),
(1161, 2, 'staff', 'orders', 'Order Status Updated', 'Order #249 status: Ready for Pick-up.', '2026-10-22 02:32:33'),
(1162, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #249.', '2026-10-22 02:32:41'),
(1163, 3, 'customer', 'support', 'Customer Size/Color Exchange Request', 'Customer Customer submitted Size/Color Exchange for Juki Oil (Order #10-22-26-011). Must be completed in store upon approval.', '2026-10-22 02:33:50'),
(1164, 1, 'admin', 'info', 'Product Exchange', 'Online exchange: Restocked 1 PCS of Juki Oil [1 liter] and deducted 1 PCS of Juki Oil [1/2 gallon] for Order #10-22-26-011.', '2026-10-22 02:34:03'),
(1165, 1, 'admin', 'support', 'Customer Request Replacement Completed', 'Renz Cruz Pogio updated Size/Color Exchange request (#14) for Order #10-22-26-011 to Replacement Completed.', '2026-10-22 02:34:03'),
(1166, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-22 02:36:24');
INSERT INTO `activity_logs` (`id`, `user_id`, `user_type`, `icon`, `title`, `details`, `created_at`) VALUES
(1167, 1, 'admin', 'verified', 'Transaction Verified', 'Reference GCA20261022A123456789 was marked verified and stock was deducted.', '2026-10-22 02:36:31'),
(1168, 2, 'staff', 'orders', 'Order Status Updated', 'Order #250 is now being prepared.', '2026-10-22 02:36:49'),
(1169, 2, 'staff', 'orders', 'Order Status Updated', 'Order #250 status: Ready for Pick-up.', '2026-10-22 02:36:49'),
(1170, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #250.', '2026-10-22 02:36:58'),
(1171, 3, 'customer', 'support', 'Customer Size/Color Exchange Request', 'Customer Customer submitted Size/Color Exchange for Juki Oil (Order #10-22-26-012). Must be completed in store upon approval.', '2026-10-22 02:37:22'),
(1172, 1, 'admin', 'info', 'Product Exchange', 'Online exchange: Restocked 1 PCS of Juki Oil [1 liter] and deducted 1 PCS of Juki Oil [1/2 gallon] for Order #10-22-26-012.', '2026-10-22 02:37:31'),
(1173, 1, 'admin', 'support', 'Customer Request Replacement Completed', 'Renz Cruz Pogio updated Size/Color Exchange request (#15) for Order #10-22-26-012 to Replacement Completed.', '2026-10-22 02:37:31'),
(1174, 3, 'customer', 'support', 'Customer Size/Color Exchange Request', 'Customer Customer submitted Size/Color Exchange for Juki Oil (Order #10-22-26-012). Must be completed in store upon approval.', '2026-10-22 02:41:33'),
(1175, 1, 'admin', 'info', 'Product Exchange', 'Online exchange: Restocked 1 PCS of Juki Oil [1 liter] and deducted 1 PCS of Juki Oil [1/2 gallon] for Order #10-22-26-012.', '2026-10-22 03:13:48'),
(1176, 1, 'admin', 'support', 'Replacement Completed', 'Renz Cruz Pogio marked Size/Color Exchange for Order #10-22-26-012 as Replacement Completed after physical in-store visit.', '2026-10-22 03:13:48'),
(1177, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-22 03:14:05'),
(1178, 1, 'admin', 'verified', 'Transaction Verified', 'Reference GCA20261022A123456789 was marked verified and stock was deducted.', '2026-10-22 03:14:13'),
(1179, 2, 'staff', 'orders', 'Order Status Updated', 'Order #251 is now being prepared.', '2026-10-22 03:14:40'),
(1180, 2, 'staff', 'orders', 'Order Status Updated', 'Order #251 status: Ready for Pick-up.', '2026-10-22 03:14:40'),
(1181, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #251.', '2026-10-22 03:14:47'),
(1182, 3, 'customer', 'support', 'Customer Size/Color Exchange Request', 'Customer Customer submitted Size/Color Exchange for Juki Oil (Order #10-22-26-013). Must be completed in store upon approval.', '2026-10-22 03:15:07'),
(1183, 1, 'admin', 'support', 'Customer Request Approved', 'Renz Cruz Pogio updated Size/Color Exchange request (#17) for Order #10-22-26-013 to Approved.', '2026-10-22 03:15:28'),
(1184, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-10-23 02:36:05'),
(1185, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-10-23 02:40:18'),
(1186, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-24 14:29:03'),
(1187, 1, 'admin', 'verified', 'Transaction Verified', 'Reference GCA20261022A123456789 was marked verified and stock was deducted.', '2026-10-24 14:29:34'),
(1188, 1, 'admin', 'admin', 'Password Reset', 'Admin updated password for user #48 (Lewis_ham1).', '2026-10-24 14:31:26'),
(1189, 48, 'staff', 'orders', 'Order Status Updated', 'Order #252 is now being prepared.', '2026-10-24 14:32:09'),
(1190, 48, 'staff', 'orders', 'Order Status Updated', 'Order #252 status: Ready for Pick-up.', '2026-10-24 14:32:09'),
(1191, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #252.', '2026-10-24 14:32:23'),
(1192, 3, 'customer', 'support', 'Customer Size/Color Exchange Request', 'Customer Customer submitted Size/Color Exchange for Juki Oil (Order #10-24-26-001). Must be completed in store upon approval.', '2026-10-24 14:33:08'),
(1193, 1, 'admin', 'support', 'Customer Request Approved', 'Renz Cruz Pogio updated Size/Color Exchange request (#18) for Order #10-24-26-001 to Approved.', '2026-10-24 14:58:22'),
(1194, 1, 'admin', 'verified', 'Exchange Payment Verified', 'Renz Cruz Pogio verified additional payment of ₱120.00 (Cash, Ref: REF-EX-58348E68) for exchange request #18 in Order #10-24-26-001.', '2026-10-24 14:58:44'),
(1195, 1, 'admin', 'info', 'Product Exchange', 'Online exchange: Restocked 1 PCS of Juki Oil [1 liter] and deducted 1 PCS of Juki Oil [1/2 gallon] for Order #10-24-26-001.', '2026-10-24 14:58:51'),
(1196, 1, 'admin', 'support', 'Customer Request Replacement Completed', 'Renz Cruz Pogio updated Size/Color Exchange request (#18) for Order #10-24-26-001 to Replacement Completed.', '2026-10-24 14:58:51'),
(1197, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-24 14:59:50'),
(1198, 1, 'admin', 'verified', 'Transaction Verified', 'Reference GCA20261022A123456789 was marked verified and stock was deducted.', '2026-10-24 15:00:08'),
(1199, 48, 'staff', 'orders', 'Order Status Updated', 'Order #253 is now being prepared.', '2026-10-24 15:00:18'),
(1200, 48, 'staff', 'orders', 'Order Status Updated', 'Order #253 status: Ready for Pick-up.', '2026-10-24 15:00:18'),
(1201, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #253.', '2026-10-24 15:00:29'),
(1202, 3, 'customer', 'support', 'Customer Size/Color Exchange Request', 'Customer Customer submitted Size/Color Exchange for Juki Oil (Order #10-24-26-002). Must be completed in store upon approval.', '2026-10-24 15:00:44'),
(1203, 1, 'admin', 'support', 'Customer Request Approved', 'Renz Cruz Pogio updated Size/Color Exchange request (#19) for Order #10-24-26-002 to Approved.', '2026-10-24 15:01:28'),
(1204, 1, 'admin', 'verified', 'Exchange Payment Verified', 'Renz Cruz Pogio verified additional payment of ₱220.00 (Cash, Ref: REF-EX-2A1571DD) for exchange request #19 in Order #10-24-26-002.', '2026-10-24 15:01:44'),
(1205, 1, 'admin', 'info', 'Product Exchange', 'Online exchange: Restocked 1 PCS of Juki Oil [1 liter] and deducted 1 PCS of Juki Oil [1 galon] for Order #10-24-26-002.', '2026-10-24 15:02:06'),
(1206, 1, 'admin', 'support', 'Customer Request Replacement Completed', 'Renz Cruz Pogio updated Size/Color Exchange request (#19) for Order #10-24-26-002 to Replacement Completed.', '2026-10-24 15:02:06'),
(1207, 1, 'admin', 'verified', 'Exchange Payment Verified', 'Renz Cruz Pogio verified additional payment of ₱120.00 (Cash, Ref: REF-EX-71F64463) for exchange request #17 in Order #10-22-26-013.', '2026-10-24 15:06:00'),
(1208, 1, 'admin', 'info', 'Product Exchange', 'Online exchange: Restocked 1 PCS of Juki Oil [1 liter] and deducted 1 PCS of Juki Oil [1/2 gallon] for Order #10-22-26-013.', '2026-10-24 15:06:03'),
(1209, 1, 'admin', 'support', 'Customer Request Replacement Completed', 'Renz Cruz Pogio updated Size/Color Exchange request (#17) for Order #10-22-26-013 to Replacement Completed.', '2026-10-24 15:06:03'),
(1210, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-24 15:06:27'),
(1211, 1, 'admin', 'verified', 'Transaction Verified', 'Reference GCA20261013A123456789 was marked verified and stock was deducted.', '2026-10-24 15:06:42'),
(1212, 48, 'staff', 'orders', 'Order Status Updated', 'Order #254 is now being prepared.', '2026-10-24 15:06:48'),
(1213, 48, 'staff', 'orders', 'Order Status Updated', 'Order #254 status: Ready for Pick-up.', '2026-10-24 15:06:49'),
(1214, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #254.', '2026-10-24 15:06:55'),
(1215, 3, 'customer', 'support', 'Customer Size/Color Exchange Request', 'Customer Customer submitted Size/Color Exchange for Cotton (Order #10-24-26-003). Must be completed in store upon approval.', '2026-10-24 15:07:21'),
(1216, 1, 'admin', 'info', 'Product Exchange', 'Online exchange: Restocked 1 KG of Cotton (Red) [2500m] and deducted 1 KG of Cotton (Maroon) [2500m] for Order #10-24-26-003.', '2026-10-24 15:07:49'),
(1217, 1, 'admin', 'support', 'Customer Request Replacement Completed', 'Renz Cruz Pogio updated Size/Color Exchange request (#20) for Order #10-24-26-003 to Replacement Completed.', '2026-10-24 15:07:49'),
(1218, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-10-24 15:09:03'),
(1219, 1, 'admin', 'verified', 'Transaction Verified', 'Reference GPH7K2D9F3A1 was marked verified and stock was deducted.', '2026-10-24 15:09:16'),
(1220, 48, 'staff', 'orders', 'Order Status Updated', 'Order #255 is now being prepared.', '2026-10-24 15:09:23'),
(1221, 48, 'staff', 'orders', 'Order Status Updated', 'Order #255 status: Ready for Pick-up.', '2026-10-24 15:09:25'),
(1222, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #255.', '2026-10-24 15:09:30'),
(1223, 48, 'staff', 'inventory_2', 'Product Added', 'Staff added \"Cotton\" to inventory.', '2026-10-24 15:19:11'),
(1224, 3, 'customer', 'support', 'Customer Damaged Item Replacement Request', 'Customer Customer submitted Damaged Item Replacement for Cotton (Order #10-24-26-004). Must be completed in store upon approval.', '2026-10-24 15:35:32'),
(1225, 1, 'admin', 'warning', 'Item Returned Damaged', 'Online replacement: Logged 1 KG of damaged Cotton (Red) [2500m] from Order #10-24-26-004 into Damaged Inventory and deducted 1 KG replacement stock.', '2026-10-24 15:36:36'),
(1226, 1, 'admin', 'support', 'Customer Request Replacement Completed', 'Renz Cruz Pogio updated Damaged Item Replacement request (#21) for Order #10-24-26-004 to Replacement Completed.', '2026-10-24 15:36:36'),
(1227, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Cotton\" to inventory.', '2026-10-24 15:59:51'),
(1228, 48, 'staff', 'sell', 'Staff Sale', 'Order 10-24-26-005 processed by staff. Total: ₱130.00', '2026-10-24 16:17:40'),
(1229, 1, 'admin', 'inventory_2', 'Bulk Product Add', 'admin bulk-added 2 variation(s) of \"Cotton\" to inventory.', '2026-10-24 16:33:33'),
(1230, 1, 'admin', 'inventory_2', 'Bulk Product Add', 'admin bulk-added 4 variation(s) of \"Nylon\" to inventory.', '2026-10-24 16:43:55'),
(1231, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nylon\" inventory details.', '2026-10-24 16:46:27'),
(1232, 1, 'admin', 'inventory_2', 'Bulk Product Add', 'admin bulk-added 1 variation(s) of \"Cotton\" to inventory.', '2026-10-24 16:49:34'),
(1233, 1, 'admin', 'archive', 'Item Archived', 'Cotton was archived from inventory.', '2026-10-24 16:50:17'),
(1234, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Cotton\" to inventory.', '2026-10-24 17:33:34'),
(1235, 1, 'admin', 'assignment_late', 'Stock Deducted (Damaged)', '9x \"Cotton\" (ID: #133) deducted from available inventory due to damage (Torn / Cut). Remaining stock: 40.', '2026-10-24 17:35:29'),
(1236, 1, 'admin', 'assignment_late', 'Stock Deducted (Damaged)', '8x \"Cotton\" (ID: #125) deducted from available inventory due to damage (Torn / Cut). Remaining stock: 80.', '2026-10-24 17:35:29'),
(1237, 1, 'admin', 'info', 'Damaged Item Logged (Pre-Inventory)', 'Recorded 1x damaged newly delivered item: \"Cotton\" (Torn / Cut) from source: . Not deducted from active stock.', '2026-10-24 17:37:12'),
(1238, 1, 'admin', 'info', 'Damaged Item Logged (Pre-Inventory)', 'Recorded 1x damaged newly delivered item: \"Cotton\" (Torn / Cut) from source: . Not deducted from active stock.', '2026-10-24 17:37:12'),
(1239, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-24-26-006 completed by Renz Cruz Pogio.', '2026-10-24 17:41:15'),
(1240, 1, 'admin', 'info', 'Stock Deducted', '1x Cotton deducted from stock as replacement for damaged item in Order #10-24-26-006.', '2026-10-24 17:42:14'),
(1241, 1, 'admin', 'warning', 'Item Returned Damaged', '1x Cotton from Order #10-24-26-006 was added to Damaged Inventory (Reason: damaged).', '2026-10-24 17:42:14'),
(1242, 1, 'admin', 'info', 'Order Replacement', 'Replacement for damage processed for Order #10-24-26-006. 1x Cotton → Cotton (Diff: ₱0.00)', '2026-10-24 17:42:14'),
(1243, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-24-26-007 completed by Renz Cruz Pogio.', '2026-10-24 17:43:37'),
(1244, 1, 'admin', 'info', 'Product Exchange', 'Exchanged 1x Cotton (Red) [2500m] for Cotton (Blue) [2500m] in Order #10-24-26-007. Net Price Difference: ₱0.00.', '2026-10-24 17:45:27'),
(1245, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-24-26-008 completed by Renz Cruz Pogio.', '2026-10-24 17:45:50'),
(1246, 1, 'admin', 'info', 'Product Exchange', 'Exchanged 1x Cotton (Yellow) [5000m] for Cotton (Pink) [3500m] in Order #10-24-26-008. Net Price Difference: -₱5.00.', '2026-10-24 17:46:23'),
(1247, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-24-26-009 completed by Renz Cruz Pogio.', '2026-10-24 17:47:18'),
(1248, 1, 'admin', 'info', 'Product Exchange', 'Exchanged 1x Cotton (Neon Orange) [2500m] for Cotton (Yellow) [5000m] in Order #10-24-26-009. Net Price Difference: +₱15.00.', '2026-10-24 17:48:05'),
(1249, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-24-26-010 completed by Renz Cruz Pogio.', '2026-10-24 18:23:41'),
(1250, 1, 'admin', 'info', 'Product Exchange', 'Exchanged 1x Juki Oil [1 liter] for Juki Oil [1/2 gallon] in Order #10-24-26-010. Net Price Difference: +₱120.00.', '2026-10-24 18:24:26'),
(1251, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-24-26-011 completed by Renz Cruz Pogio.', '2026-10-24 18:24:51'),
(1252, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-24-26-012 completed by Renz Cruz Pogio.', '2026-10-24 19:08:34'),
(1253, 1, 'admin', 'info', 'Product Exchange', 'Exchanged 1x Juki Oil [1 liter] for Juki Oil [1/2 gallon] in Order #10-24-26-012. Net Price Difference: +₱120.00.', '2026-10-24 19:09:14'),
(1254, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-24-26-013 completed by Renz Cruz Pogio.', '2026-10-24 19:13:44'),
(1255, 1, 'admin', 'info', 'Product Exchange', 'Exchanged 1x Juki Oil [1 liter] for Juki Oil [1/2 gallon] in Order #10-24-26-013. Net Price Difference: +₱120.00.', '2026-10-24 19:14:47'),
(1256, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-10-24 23:59:36'),
(1257, 1, 'admin', 'admin', 'Account Updated', 'Admin updated user details for #35 (BTA0007) including password.', '2026-10-25 00:28:27'),
(1258, 1, 'admin', 'admin', 'Account Updated', 'Admin updated user details for #35 (BTA0007) including password.', '2026-10-25 00:29:59'),
(1259, 35, 'admin', 'admin', 'Account Updated', 'Admin updated user details for #35 (BTA0007).', '2026-10-25 00:32:10'),
(1260, 35, 'admin', 'admin', 'Account Updated', 'Admin updated user details for #35 (BTA0007).', '2026-10-25 00:35:02'),
(1261, 35, 'admin', 'admin', 'Account Updated', 'Admin updated user details for #35 (BTA0007).', '2026-10-25 00:41:25'),
(1262, 35, 'admin', 'admin', 'Account Updated', 'Admin updated user details for #35 (BTA0007).', '2026-10-25 00:44:21'),
(1263, 35, 'admin', 'security', 'Backup Email Removed', 'Admin removed their backup recovery email.', '2026-10-25 00:45:13'),
(1264, 35, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-10-25 00:45:13'),
(1265, 54, 'admin', 'security', 'Backup Email Updated', 'Admin updated backup email to buenaomario@gmail.com (verification required).', '2026-10-25 00:52:34'),
(1266, 54, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-10-25 00:52:38'),
(1267, 54, 'admin', 'security', 'Backup Email Verified', 'Admin backup email (buenaomario@gmail.com) was successfully verified.', '2026-10-25 00:53:16'),
(1268, NULL, 'admin', 'security', 'Admin Account Recovered', 'Admin account (hehehe) was securely recovered via backup email.', '2026-10-25 00:54:50'),
(1269, 54, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-10-25 01:05:39'),
(1270, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-10-25 01:05:56'),
(1271, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-10-25 01:06:00'),
(1272, 54, 'admin', 'admin', 'Account Updated', 'Admin updated user details for #54 (hehehe).', '2026-10-25 01:08:09'),
(1273, 54, 'admin', 'admin', 'Account Updated', 'Admin updated user details for #54 (hehehe).', '2026-10-25 01:16:39'),
(1274, 54, 'admin', 'admin', 'Account Updated', 'Admin updated user details for #54 (hehehe).', '2026-10-25 01:16:50'),
(1275, 54, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Polyester\" to inventory.', '2026-10-25 01:31:09'),
(1276, 1, 'admin', 'admin', 'Password Reset', 'Admin updated password for user #49 (Kimi_ant12).', '2026-10-27 02:16:27'),
(1277, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-31-26-001 completed by Renz Cruz Pogio.', '2026-10-31 17:49:01'),
(1278, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 100 units to \"Cotton\".', '2026-10-31 18:58:36'),
(1279, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 100 units to \"Cotton\".', '2026-10-31 18:58:36'),
(1280, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 10-31-26-002 completed by Renz Cruz Pogio.', '2026-10-31 20:17:45'),
(1281, 1, 'admin', 'info', 'Stock Deducted', '1x Juki Oil deducted from stock as replacement for damaged item in Order #10-31-26-002.', '2026-10-31 20:18:23'),
(1282, 1, 'admin', 'warning', 'Item Returned Damaged', '1x Juki Oil from Order #10-31-26-002 was added to Damaged Inventory (Reason: Damage bottle).', '2026-10-31 20:18:23'),
(1283, 1, 'admin', 'info', 'Order Replacement', 'Replacement for damage processed for Order #10-31-26-002. 1x Juki Oil → Juki Oil (Diff: ₱0.00)', '2026-10-31 20:18:23'),
(1284, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-10-31 20:40:27'),
(1285, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-10-31 21:17:43'),
(1286, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 20 units to \"Cotton\".', '2026-10-31 21:22:59'),
(1287, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 20 units to \"Cotton\".', '2026-10-31 21:25:03'),
(1288, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 50 units to \"Cotton\".', '2026-10-31 21:39:59'),
(1289, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 100 units to \"Cotton\".', '2026-10-31 21:41:06'),
(1290, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 100 units to \"Cotton\".', '2026-10-31 21:41:06'),
(1291, 1, 'admin', 'admin', 'Password Reset', 'Admin updated password for user #49 (Kimi_ant12).', '2026-10-31 21:57:57'),
(1292, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 125 units to \"Cotton\".', '2026-10-31 22:07:25'),
(1293, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 125 units to \"Cotton\".', '2026-10-31 22:07:25'),
(1294, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 100 units to \"Nylon\".', '2026-10-31 22:27:19'),
(1295, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 100 units to \"Nylon\" via Bulk Restock.', '2026-10-31 22:28:58'),
(1296, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 99 units to \"Nylon\" via Bulk Restock.', '2026-10-31 22:28:58'),
(1297, 1, 'admin', 'category', 'Category Added', 'New category \"New Product\" was added in Settings.', '2026-10-31 22:31:05'),
(1298, 1, 'admin', 'label', 'Category Renamed', 'Category \"New Product\" was renamed to \"New Item\".', '2026-10-31 22:36:25'),
(1299, 1, 'admin', 'folder', 'Category Archived', 'Category \"New Item\" was archived, hiding its products.', '2026-10-31 22:36:28'),
(1300, 1, 'admin', 'category', 'Category Added', 'New category \"Garters\" was added in Settings.', '2026-10-31 22:36:55'),
(1301, 1, 'admin', 'folder', 'Category Archived', 'Category \"Garters\" was archived, hiding its products.', '2026-10-31 22:36:59'),
(1302, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-10-31 22:49:17'),
(1303, 49, 'staff', 'inventory_2', 'Product Restocked', 'Staff added 50 units to \"Nylon\".', '2026-11-01 00:16:05'),
(1304, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-11-01 00:47:04'),
(1305, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-11-01 00:48:05'),
(1306, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 11-02-26-001 completed by Renz Cruz Pogio.', '2026-11-02 14:04:19'),
(1307, 1, 'admin', 'info', 'Product Exchange', 'Exchanged 5x Cotton (Pink) [3500m] for Cotton (Yellow) [5000m] in Order #11-02-26-001. Net Price Difference: +₱25.00.', '2026-11-02 14:06:20'),
(1308, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 11-02-26-002 completed by Renz Cruz Pogio.', '2026-11-02 15:14:07'),
(1309, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 11-02-26-003 completed by Renz Cruz Pogio.', '2026-11-02 15:15:02'),
(1310, 1, 'admin', 'info', 'Product Exchange', 'Exchanged 1x Juki Oil [1 liter] for Juki Oil [1/2 gallon] in Order #11-02-26-003. Net Price Difference: +₱120.00. Top-up ₱120.00 collected via Cash.', '2026-11-02 15:15:44'),
(1311, 1, 'admin', 'payments', 'Exchange Top-up Payment', 'Additional exchange top-up of ₱120.00 collected via Cash for Order #11-02-26-003 (Transaction #272).', '2026-11-02 15:15:44'),
(1312, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 11-02-26-004 completed by Renz Cruz Pogio.', '2026-11-02 15:16:56'),
(1313, 1, 'admin', 'info', 'Product Exchange', 'Exchanged 1x Juki Oil [1/2 gallon] for Juki Oil [1 galon] in Order #11-02-26-004. Net Price Difference: +₱100.00. Top-up ₱100.00 collected via Cash.', '2026-11-02 15:17:28'),
(1314, 1, 'admin', 'payments', 'Exchange Top-up Payment', 'Additional exchange top-up of ₱100.00 collected via Cash for Order #11-02-26-004 (Transaction #273).', '2026-11-02 15:17:28'),
(1315, 1, 'admin', 'admin', 'Password Reset', 'Admin updated password for user #2 (staff).', '2026-11-02 15:31:59'),
(1316, 2, 'staff', 'sell', 'Staff Sale', 'Order 11-02-26-005 processed by staff. Total: ₱30.00', '2026-11-02 15:32:32'),
(1317, 55, 'staff', 'sell', 'Staff Sale', 'Order 11-02-26-006 processed by staff. Total: ₱380.00', '2026-11-02 16:01:49'),
(1318, 55, 'staff', 'sell', 'Staff Sale', 'Order 11-02-26-007 processed by staff. Total: ₱100.00', '2026-11-02 16:16:44'),
(1319, 2, 'staff', 'sell', 'Staff Sale', 'Order 11-02-26-008 processed by staff. Total: ₱130.00', '2026-11-02 16:17:23'),
(1320, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-11-02 16:41:55'),
(1321, 1, 'admin', 'verified', 'Transaction Verified', 'Reference GCA20261022A123456789 was marked verified and stock was deducted.', '2026-11-02 16:42:23'),
(1322, 55, 'staff', 'orders', 'Order Status Updated', 'Order #278 is now being prepared.', '2026-11-02 16:42:56'),
(1323, 55, 'staff', 'orders', 'Order Status Updated', 'Order #278 status: Out for Delivery.', '2026-11-02 16:42:57'),
(1324, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #278.', '2026-11-02 17:03:52'),
(1325, 55, 'staff', 'sell', 'Staff Sale', 'Order 11-02-26-010 processed by staff. Total: ₱245.00', '2026-11-02 17:08:55'),
(1326, 55, 'staff', 'sell', 'Staff Sale', 'Order 11-02-26-011 processed by staff. Total: ₱20.00', '2026-11-02 17:10:48'),
(1327, 55, 'staff', 'sell', 'Staff Sale', 'Order 11-02-26-012 processed by staff. Total: ₱350.00', '2026-11-02 17:30:39'),
(1328, 3, 'customer', 'support', 'Customer Size/Color Exchange Request', 'Customer Customer submitted Size/Color Exchange for Zipper (Order #11-02-26-009). Must be completed in store upon approval.', '2026-11-02 19:56:00'),
(1329, 3, 'customer', 'support', 'Customer Damaged Item Replacement Request', 'Customer Customer submitted Damaged Item Replacement for Cotton (Order #10-21-26-011). Must be completed in store upon approval.', '2026-11-02 20:02:03'),
(1330, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-11-02 20:04:04'),
(1331, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-11-02 20:16:10'),
(1332, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-11-02 20:28:05'),
(1333, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-11-02 20:36:19'),
(1334, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-11-02 20:38:08'),
(1335, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-11-02 20:43:53'),
(1336, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-11-02 21:01:01'),
(1337, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-11-02 21:33:32'),
(1338, 1, 'admin', 'admin', 'Password Reset', 'Admin updated password for user #54 (hehehe).', '2026-11-05 17:34:30'),
(1339, 1, 'admin', 'assignment_late', 'Damaged Record Linked', 'Linked 2 unit(s) of pre-recorded damaged item to newly created product \"Cotton\" (ID: #145).', '2026-11-05 19:32:56'),
(1340, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Cotton\" to inventory.', '2026-11-05 19:32:56'),
(1341, 1, 'admin', 'inventory_2', 'Bulk Product Add', 'admin bulk-added 1 variation(s) of \"Cotton\" to inventory.', '2026-11-05 19:34:35'),
(1342, 1, 'admin', 'backup', 'Manual Backup Executed', 'Admin Renz Cruz Pogio created a full CSV backup (Sales, Transactions, Inventory).', '2026-11-05 19:43:18'),
(1343, 1, 'admin', 'backup', 'Manual Backup Executed', 'Admin Renz Cruz Pogio created a full CSV backup (Sales, Transactions, Inventory).', '2026-11-05 20:18:15'),
(1344, 1, 'admin', 'download', 'Backup Downloaded', 'Admin downloaded backup_inventory_2026-11-05_201815.csv', '2026-11-05 20:19:30'),
(1345, 1, 'admin', 'inventory', 'Inventory Imported', 'Renz Cruz Pogio imported spreadsheet (stock_summary_report_2026-11-10.xls): 0 updated, 0 added.', '2026-11-10 04:24:19'),
(1346, 1, 'admin', 'inventory', 'Inventory Imported', 'Renz Cruz Pogio imported spreadsheet (stock_summary_report_2026-11-10.xlsx): 0 updated, 0 added.', '2026-11-10 04:26:57'),
(1347, 1, 'admin', 'inventory', 'Inventory Imported', 'Renz Cruz Pogio imported spreadsheet (stock_summary_report_2026-11-10.xlsx): 0 updated, 0 added.', '2026-11-10 04:34:26'),
(1348, 1, 'admin', 'inventory', 'Inventory Imported', 'Renz Cruz Pogio imported spreadsheet (stock_summary_report_2026-11-10.xls): 0 updated, 0 added.', '2026-11-10 04:38:08'),
(1349, 1, 'admin', 'inventory', 'Inventory Imported', 'Renz Cruz Pogio imported spreadsheet (stock_summary_report_2026-11-10.xls): 0 updated, 0 added.', '2026-11-10 04:51:30'),
(1350, 1, 'admin', 'inventory', 'Inventory Imported', 'Renz Cruz Pogio imported spreadsheet (stock_summary_report_2026-11-10.xls): 0 updated, 0 added.', '2026-11-10 04:59:22'),
(1351, 1, 'admin', 'inventory', 'Inventory Imported', 'Renz Cruz Pogio imported spreadsheet (inventory_2026-11-10_050531.xlsx): 0 updated, 0 added.', '2026-11-10 05:06:47'),
(1352, 1, 'admin', 'inventory', 'Inventory Imported', 'Renz Cruz Pogio imported spreadsheet (inventory_2026-11-10_050531.xlsx): 0 updated, 0 added.', '2026-11-10 05:24:44'),
(1353, 1, 'admin', 'inventory', 'Inventory Imported', 'Renz Cruz Pogio imported spreadsheet (inventory_2026-11-10_052512.xls): 0 updated, 0 added.', '2026-11-10 05:26:55'),
(1354, 1, 'admin', 'inventory', 'Inventory Imported', 'Renz Cruz Pogio imported spreadsheet (inventory_2026-11-10_053047.xls): 0 updated, 0 added.', '2026-11-10 05:31:08'),
(1355, 1, 'admin', 'inventory', 'Inventory Imported', 'Renz Cruz Pogio imported spreadsheet (inventory_2026-11-10_055139.xlsx): 0 updated, 0 added.', '2026-11-10 05:59:19'),
(1356, 1, 'admin', 'inventory', 'Inventory Imported', 'Renz Cruz Pogio imported spreadsheet (inventory_2026-11-10_055956.xlsx): 0 updated, 0 added.', '2026-11-10 06:01:09'),
(1357, 1, 'admin', 'inventory', 'Inventory Imported', 'Renz Cruz Pogio imported spreadsheet (inventory_2026-11-10_055956.csv): 50 updated, 0 added.', '2026-11-10 06:01:27'),
(1358, 1, 'admin', 'inventory', 'Inventory Imported', 'Renz Cruz Pogio imported spreadsheet (inventory_2026-11-10_060559.xlsx): 0 updated, 0 added.', '2026-11-10 06:06:45'),
(1359, 1, 'admin', 'inventory', 'Inventory Imported', 'Renz Cruz Pogio imported spreadsheet (inventory_2026-11-10_060559.xlsx): 0 updated, 0 added.', '2026-11-10 06:06:48'),
(1360, 1, 'admin', 'inventory', 'Inventory Imported', 'Renz Cruz Pogio imported spreadsheet (inventory_2026-11-10_060900.xlsx): 0 updated, 0 added.', '2026-11-10 06:10:12'),
(1361, 1, 'admin', 'inventory', 'Inventory Imported', 'Renz Cruz Pogio imported spreadsheet (inventory_2026-11-10_060900.xlsx): 0 updated, 0 added.', '2026-11-10 06:10:42'),
(1362, 1, 'admin', 'inventory', 'Inventory Imported', 'Renz Cruz Pogio imported spreadsheet (inventory_2026-11-10_060900.xlsx): 0 updated, 0 added.', '2026-11-10 06:14:41'),
(1363, 1, 'admin', 'inventory', 'Inventory Imported', 'Renz Cruz Pogio imported spreadsheet (inventory_2026-11-10_060900.xlsx): 0 updated, 0 added.', '2026-11-10 06:16:07'),
(1364, 1, 'admin', 'inventory', 'Inventory Imported', 'Renz Cruz Pogio imported spreadsheet (inventory_2026-11-10_060900.xlsx): 0 updated, 0 added.', '2026-11-10 06:39:00'),
(1365, 1, 'admin', 'inventory', 'Inventory Imported', 'Renz Cruz Pogio imported spreadsheet (inventory_2026-11-10_060900.xlsx): 0 updated, 0 added.', '2026-11-10 06:41:54'),
(1366, 1, 'admin', 'inventory', 'Inventory Imported', 'Renz Cruz Pogio imported spreadsheet (inventory_2026-11-10_064227.xls): 50 updated, 0 added.', '2026-11-10 06:43:23'),
(1367, 1, 'admin', 'inventory', 'Inventory Imported', 'Renz Cruz Pogio imported spreadsheet (inventory_2026-11-10_064227.xls): 50 updated, 0 added.', '2026-11-10 06:43:58'),
(1368, 1, 'admin', 'assignment_late', 'Stock Deducted (Damaged Excel Import)', 'Imported 7x damaged \"Needle\" (ID: #106) via Excel. Stock reduced from 127 to 120.', '2026-11-11 00:59:34'),
(1369, 1, 'admin', 'assignment_late', 'Stock Deducted (Damaged Excel Import)', 'Imported 3x damaged \"Needle\" (ID: #107) via Excel. Stock reduced from 73 to 70.', '2026-11-11 00:59:34'),
(1370, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-11-11 02:35:05'),
(1371, 1, 'admin', 'admin', 'Password Reset', 'Admin updated password for user #49 (Kimi_ant12).', '2026-11-11 02:55:28'),
(1372, 1, 'admin', 'admin', 'Password Reset', 'Admin updated password for user #49 (Kimi_ant12).', '2026-11-11 02:57:13'),
(1373, 1, 'admin', 'admin', 'Password Reset', 'Admin updated password for user #49 (Kimi_ant12).', '2026-11-11 03:01:49'),
(1374, 1, 'admin', 'admin', 'Password Reset', 'Admin updated password for user #49 (Kimi_ant12).', '2026-11-11 03:04:02'),
(1375, 1, 'admin', 'admin', 'Password Reset', 'Admin updated password for user #49 (Kimi_ant12).', '2026-11-11 03:06:59'),
(1376, 1, 'admin', 'admin', 'Password Reset', 'Admin updated password for user #49 (Kimi_ant12).', '2026-11-11 03:11:33'),
(1377, 1, 'admin', 'settings', 'Settings Updated', 'System preferences were updated.', '2026-11-11 22:54:19'),
(1378, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 11-12-26-001 completed by Renz Cruz Pogio.', '2026-11-12 00:16:13'),
(1379, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 100 units to \"Cotton\" via Bulk Restock.', '2026-11-12 00:18:07'),
(1380, 2, 'staff', 'sell', 'Staff Sale', 'Order 11-12-26-002 processed by staff. Total: ₱2,975.00', '2026-11-12 00:42:39'),
(1381, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-11-12 01:02:20'),
(1382, 1, 'admin', 'verified', 'Transaction Verified', 'Reference OCRTEST20260001 was marked verified and stock was deducted.', '2026-11-12 01:04:33'),
(1383, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-11-12 01:19:08'),
(1384, 1, 'admin', 'verified', 'Transaction Verified', 'Reference OCRTEST20260001 was marked verified and stock was deducted.', '2026-11-12 01:19:57'),
(1385, 2, 'staff', 'orders', 'Order Status Updated', 'Order #293 is now being prepared.', '2026-11-12 01:21:38'),
(1386, 2, 'staff', 'orders', 'Order Status Updated', 'Order #293 status: Out for Delivery.', '2026-11-12 01:21:40'),
(1387, 2, 'staff', 'orders', 'Order Status Updated', 'Order #292 is now being prepared.', '2026-11-12 01:22:53'),
(1388, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #293.', '2026-11-12 01:37:28'),
(1389, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 11-12-26-005 completed by Renz Cruz Pogio.', '2026-11-12 20:17:54'),
(1390, 2, 'staff', 'sell', 'Staff Sale', 'Order 11-12-26-006 processed by staff. Total: ₱1,040.00', '2026-11-12 21:25:46'),
(1391, 1, 'admin', 'gavel', 'Terms Updated', 'Lead Admin updated the system Terms & Conditions.', '2026-11-12 22:23:59'),
(1392, 1, 'admin', 'gavel', 'Terms Updated', 'Lead Admin updated the system Terms & Conditions.', '2026-11-12 22:26:22'),
(1393, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 11-14-26-001 completed by Renz Cruz Pogio.', '2026-11-14 22:01:12'),
(1394, 1, 'admin', 'inventory', 'Inventory Imported', 'Renz Cruz Pogio imported spreadsheet (inventory_11_14_2026.csv): 36 updated, 0 added.', '2026-11-14 22:04:57'),
(1395, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 11-14-26-002 completed by Renz Cruz Pogio.', '2026-11-14 23:14:30'),
(1396, 1, 'admin', 'assignment_late', 'Stock Deducted (Damaged)', '10x \"Zipper\" (ID: #105) deducted from available inventory due to damage (Defective / Broken). Remaining stock: 90.', '2026-11-14 23:17:37'),
(1397, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Polyester\" inventory details.', '2026-11-14 23:24:01'),
(1398, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-11-14 23:24:23'),
(1399, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-11-14 23:24:42'),
(1400, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nylon\" inventory details.', '2026-11-14 23:25:38'),
(1401, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nylon\" inventory details.', '2026-11-14 23:25:49'),
(1402, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nylon\" inventory details.', '2026-11-14 23:26:02'),
(1403, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nylon\" inventory details.', '2026-11-14 23:26:28'),
(1404, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nylon\" inventory details.', '2026-11-14 23:26:39'),
(1405, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nylon\" inventory details.', '2026-11-14 23:26:53'),
(1406, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nylon\" inventory details.', '2026-11-14 23:27:05'),
(1407, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nylon\" inventory details.', '2026-11-14 23:27:27'),
(1408, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-11-14 23:28:38'),
(1409, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Polyester\" inventory details.', '2026-11-14 23:28:51'),
(1410, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-11-14 23:33:19'),
(1411, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-11-14 23:34:11'),
(1412, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-11-14 23:35:00'),
(1413, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-11-14 23:35:40'),
(1414, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-11-14 23:36:07'),
(1415, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-11-14 23:36:58'),
(1416, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Cotton\" inventory details.', '2026-11-14 23:37:16'),
(1417, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Polyester\" inventory details.', '2026-11-14 23:38:59'),
(1418, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Polyester\" inventory details.', '2026-11-14 23:39:31'),
(1419, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Polyester\" inventory details.', '2026-11-14 23:40:06'),
(1420, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Polyester\" inventory details.', '2026-11-14 23:41:29'),
(1421, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Juki Oil\" inventory details.', '2026-11-14 23:44:57'),
(1422, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Juki Oil\" inventory details.', '2026-11-14 23:45:33'),
(1423, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Juki Oil\" inventory details.', '2026-11-14 23:45:46'),
(1424, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Juki Oil\" inventory details.', '2026-11-14 23:46:12'),
(1425, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Juki Oil\" inventory details.', '2026-11-14 23:46:55'),
(1426, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Juki Oil\" inventory details.', '2026-11-14 23:47:22'),
(1427, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nipper\" inventory details.', '2026-11-14 23:54:09'),
(1428, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Nipper\" inventory details.', '2026-11-14 23:54:29'),
(1429, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 11-15-26-001 completed by Renz Cruz Pogio.', '2026-11-15 03:39:30'),
(1430, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 1 units to \"Cotton\" via Bulk Restock.', '2026-11-15 03:56:12'),
(1431, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 11-15-26-002 completed by Renz Cruz Pogio.', '2026-11-15 03:56:39'),
(1432, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 100 units to \"Cotton\" via Bulk Restock.', '2026-11-15 03:57:34'),
(1433, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 11-17-26-001 completed by Renz Cruz Pogio.', '2026-11-17 19:25:11'),
(1434, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 11-17-26-002 completed by Renz Cruz Pogio.', '2026-11-17 19:26:48'),
(1435, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 11-17-26-003 completed by Renz Cruz Pogio.', '2026-11-17 19:29:22'),
(1436, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Needle\" inventory details.', '2026-11-17 19:42:43'),
(1437, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 11-17-26-004 completed by Renz Cruz Pogio.', '2026-11-17 19:50:28'),
(1438, 1, 'admin', 'inventory_2', 'Product Added', 'Admin added \"Zipper\" to inventory.', '2026-11-17 20:01:23'),
(1439, 1, 'admin', 'inventory_2', 'Product Restocked', 'Admin added 100 units to \"Zipper\".', '2026-11-17 20:02:05'),
(1440, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 11-17-26-005 completed by Renz Cruz Pogio.', '2026-11-17 20:27:28'),
(1441, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 11-17-26-006 completed by Renz Cruz Pogio.', '2026-11-17 20:28:49'),
(1442, 1, 'admin', 'info', 'Product Exchange', 'Exchanged 3x Cotton (Blue) [2500m] for Cotton (Red) [2500m] in Order #11-17-26-006 (Same-price exchange: ₱20.00).', '2026-11-17 20:29:49'),
(1443, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer checkout was completed by system.', '2026-11-17 21:17:22'),
(1444, 1, 'admin', 'verified', 'Transaction Verified', 'Reference 5013982746153 was marked verified and stock was deducted.', '2026-11-17 21:17:40'),
(1445, 2, 'staff', 'orders', 'Order Status Updated', 'Order #306 is now being prepared.', '2026-11-17 21:17:47'),
(1446, 2, 'staff', 'orders', 'Order Status Updated', 'Order #306 status: Ready for Pick-up.', '2026-11-17 21:17:47'),
(1447, 3, 'customer', 'orders', 'Order Received', 'Customer confirmed receipt of order #306.', '2026-11-17 21:18:00'),
(1448, 3, 'customer', 'support', 'Customer Size/Color Exchange Request', 'Customer Customer submitted Size/Color Exchange for Cotton (Order #11-17-26-007). Must be completed in store upon approval.', '2026-11-17 21:18:28'),
(1449, 1, 'admin', 'support', 'Customer Request Approved', 'Renz Cruz Pogio updated Size/Color Exchange request (#24) for Order #11-17-26-007 to Approved.', '2026-11-17 21:18:52'),
(1450, 3, 'customer', 'payments', 'Sale Confirmed', 'Customer buy-now checkout completed by system.', '2026-11-17 22:24:36'),
(1451, 1, 'admin', 'edit', 'Product Updated', 'Admin updated \"Needle\" inventory details.', '2026-11-18 16:17:00'),
(1452, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 11-19-26-001 completed by Renz Cruz Pogio.', '2026-11-19 00:29:36'),
(1453, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 11-19-26-002 completed by Renz Cruz Pogio.', '2026-11-19 00:46:45'),
(1454, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 11-19-26-003 completed by Renz Cruz Pogio.', '2026-11-19 00:56:50'),
(1455, 2, 'staff', 'sell', 'Staff Sale', 'Order 11-19-26-004 processed by staff. Total: ₱350.00', '2026-11-19 01:19:07'),
(1456, 1, 'admin', 'payments', 'Sale Confirmed', 'Order 11-19-26-005 completed by Renz Cruz Pogio.', '2026-11-19 01:20:29');

-- --------------------------------------------------------

--
-- Table structure for table `admin_recovery_tokens`
--

CREATE TABLE `admin_recovery_tokens` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token_hash` varchar(64) NOT NULL,
  `otp_code` varchar(10) NOT NULL,
  `backup_email` varchar(120) NOT NULL,
  `attempts` int(11) NOT NULL DEFAULT 0,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_recovery_tokens`
--

INSERT INTO `admin_recovery_tokens` (`id`, `user_id`, `token_hash`, `otp_code`, `backup_email`, `attempts`, `ip_address`, `user_agent`, `expires_at`, `used_at`, `created_at`) VALUES
(2, 54, '3d4f8a12d6b0142c6e2720050c4c4513fdc9d8e2c976c4b470f2170acd07ef5b', '888539', 'buenaomario@gmail.com', 0, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 01:08:39', '2026-10-25 00:54:41', '2026-10-25 00:53:39');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `event_type` varchar(100) NOT NULL,
  `action` text NOT NULL,
  `reason` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `event_type`, `action`, `reason`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-06 23:58:53'),
(2, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-07 00:09:21'),
(3, 1, 'FORCED_LOGOUT', 'Session terminated', 'Logged in from another device', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-07 00:09:24'),
(4, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-07 00:10:07'),
(5, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-07 00:29:36'),
(6, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-07 00:44:09'),
(7, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-07 01:09:53'),
(8, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-07 01:10:09'),
(9, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-07 01:16:01'),
(10, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-07 01:26:13'),
(11, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-07 01:26:29'),
(12, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-07 01:26:34'),
(13, 1, 'FORCED_LOGOUT', 'Session terminated', 'Logged in from another device', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-07 01:26:44'),
(14, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-07 01:27:02'),
(15, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-07 01:27:10'),
(16, 52, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-07 23:53:35'),
(17, 52, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-08 00:38:25'),
(18, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/154.0.0.0 Safari/537.36', '2026-10-08 00:38:32'),
(19, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-08 15:13:02'),
(20, 3, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 8787 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-08 17:47:04'),
(21, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-08 17:48:01'),
(22, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-08 18:27:48'),
(23, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-08 18:28:02'),
(24, 1, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 4895 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-08 21:13:02'),
(25, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-08 21:13:11'),
(26, 1, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 7502 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-09 00:11:09'),
(27, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-09 00:11:15'),
(28, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-09 00:18:22'),
(29, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-09 00:18:28'),
(30, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-09 00:18:50'),
(31, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-09 00:18:55'),
(32, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-09 23:32:04'),
(33, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-09 23:36:07'),
(34, 3, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 10:30:49'),
(35, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 10:31:48'),
(36, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 10:40:26'),
(37, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 12:31:29'),
(38, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 12:31:38'),
(39, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 12:35:57'),
(40, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 12:36:54'),
(41, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 13:06:32'),
(42, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 13:06:39'),
(43, 1, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 1830 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 13:48:41'),
(44, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 13:48:50'),
(45, 1, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 5807 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 15:52:58'),
(46, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 15:53:10'),
(47, 1, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 2183 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 16:29:57'),
(48, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 21:08:21'),
(49, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 21:09:24'),
(50, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 21:34:34'),
(51, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 21:35:29'),
(52, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-12 22:01:28'),
(53, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-13 00:44:29'),
(54, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-13 00:44:35'),
(55, 2, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 2165 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-13 01:28:19'),
(56, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-13 01:28:54'),
(57, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-13 01:33:25'),
(58, 2, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-13 01:45:37'),
(59, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-13 01:45:46'),
(60, 1, 'FORCED_LOGOUT', 'Session terminated', 'Logged in from another device', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-13 01:45:55'),
(61, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-13 02:17:28'),
(62, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-13 02:17:36'),
(63, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-13 02:17:44'),
(64, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-13 02:17:50'),
(65, 2, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-13 02:18:12'),
(66, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-13 21:09:09'),
(67, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-13 21:49:38'),
(68, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-13 23:32:10'),
(69, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-13 23:32:16'),
(70, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-13 23:35:04'),
(71, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-13 23:35:11'),
(72, 2, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 6276 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-13 23:37:08'),
(73, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-13 23:37:14'),
(74, 3, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 3051 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-14 00:28:39'),
(75, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-14 00:28:55'),
(76, 3, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 10420 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-14 03:22:35'),
(77, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-14 03:22:51'),
(78, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-14 03:38:48'),
(79, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-14 08:57:59'),
(80, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-14 09:52:38'),
(81, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-14 10:36:42'),
(82, 1, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 2846 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-14 10:39:22'),
(83, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-14 10:39:29'),
(84, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-14 10:39:43'),
(85, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-14 10:39:51'),
(86, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-14 15:34:02'),
(87, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-15 23:35:26'),
(88, 1, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 2534 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-16 00:37:41'),
(89, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-16 00:37:48'),
(90, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-16 00:39:29'),
(91, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-16 00:39:37'),
(92, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-16 00:59:26'),
(93, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-16 00:59:34'),
(94, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-16 01:00:18'),
(95, 2, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-16 01:00:43'),
(96, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-17 01:46:18'),
(97, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-17 01:52:01'),
(98, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 00:04:01'),
(99, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 00:04:33'),
(100, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 00:04:49'),
(101, 3, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 7850 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 02:18:37'),
(102, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 02:18:43'),
(103, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 02:35:35'),
(104, 3, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 2537 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 03:27:42'),
(105, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 03:27:50'),
(106, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 21:44:49'),
(107, 3, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 21:47:46'),
(108, 3, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 22:13:37'),
(109, 3, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 22:34:25'),
(110, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 22:36:38'),
(111, 2, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 22:38:05'),
(112, 2, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 22:38:13'),
(113, 2, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 22:40:47'),
(114, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 22:40:53'),
(115, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 23:06:27'),
(116, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 23:06:32'),
(117, 2, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 23:13:15'),
(118, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 23:13:24'),
(119, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 23:39:15'),
(120, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 23:44:32'),
(121, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 23:52:26'),
(122, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-20 23:52:35'),
(123, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 00:11:29'),
(124, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 00:11:35'),
(125, 1, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 2432 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 00:52:23'),
(126, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 00:52:42'),
(127, 2, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 00:53:42'),
(128, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 00:53:50'),
(129, 1, 'FORCED_LOGOUT', 'Session terminated', 'Logged in from another device', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 00:53:52'),
(130, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 00:55:55'),
(131, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 00:56:01'),
(132, 2, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 01:08:25'),
(133, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 01:08:34'),
(134, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 01:08:39'),
(135, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 01:08:48'),
(136, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 01:10:23'),
(137, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 01:10:28'),
(138, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 01:12:29'),
(139, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 01:12:39'),
(140, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 01:18:03'),
(141, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 01:18:20'),
(142, 1, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 2704 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 02:03:27'),
(143, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 02:03:35'),
(144, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 02:04:10'),
(145, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 02:04:44'),
(146, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 02:12:25'),
(147, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 20:19:43'),
(148, 3, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 20:20:03'),
(149, 1, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 2483 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 21:01:10'),
(150, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 21:01:16'),
(151, 3, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 2361 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 21:40:20'),
(152, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 21:40:44'),
(153, 2, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 21:44:06'),
(154, 3, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 21:50:15'),
(155, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 22:51:40'),
(156, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 22:51:59'),
(157, 3, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 3740 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 22:52:53'),
(158, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 22:52:59'),
(159, 2, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 22:59:33'),
(160, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 23:01:21'),
(161, 1, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 1938 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 23:44:53'),
(162, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 23:44:59'),
(163, 3, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 2649 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 23:45:17'),
(164, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-21 23:45:23'),
(165, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 00:02:45'),
(166, 2, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 00:03:21'),
(167, 2, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 00:03:41'),
(168, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 00:05:03'),
(169, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 00:08:26'),
(170, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 00:08:33'),
(171, 2, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 00:08:40'),
(172, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 00:08:52'),
(173, 1, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 2018 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 00:50:14'),
(174, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 00:50:26'),
(175, 3, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 2406 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 00:50:37'),
(176, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 00:50:45'),
(177, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 00:51:36'),
(178, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 00:51:42'),
(179, 2, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 00:52:31'),
(180, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 00:52:36'),
(181, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 01:08:58'),
(182, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 01:09:08'),
(183, 2, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 01:09:13'),
(184, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 01:09:19'),
(185, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 01:32:33'),
(186, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 01:32:55'),
(187, 2, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 01:33:02'),
(188, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 01:33:19'),
(189, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 01:37:38'),
(190, 3, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 1901 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 02:23:06'),
(191, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 02:29:52'),
(192, 2, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 02:32:29'),
(193, 2, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 2249 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 03:14:18'),
(194, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 03:14:36'),
(195, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-22 03:18:36'),
(196, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-23 00:41:35'),
(197, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-23 01:56:04'),
(198, 2, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-23 02:02:47'),
(199, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-23 02:25:34'),
(200, 2, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-23 03:15:13'),
(201, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-23 03:15:19'),
(202, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-23 03:25:39'),
(203, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-24 14:26:53'),
(204, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-24 14:28:06'),
(205, 48, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 3533 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-24 17:17:39'),
(206, 48, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-24 17:17:51'),
(207, 3, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 11856 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-24 18:54:28'),
(208, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-24 18:54:36'),
(209, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-24 19:15:34'),
(210, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-24 23:59:20'),
(212, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 00:16:40'),
(213, 1, 'ADMIN_RECOVERY_NO_BACKUP', 'Recovery attempted for Admin #1 but no verified backup email is configured.', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 00:24:56'),
(214, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 00:27:22'),
(215, 35, 'BACKUP_EMAIL_UPDATED', 'Backup email updated to buenaomario@gmail.com for user #35 by admin #35.', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 00:32:05'),
(216, 35, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 00:32:24'),
(217, 35, 'ADMIN_RECOVERY_NO_BACKUP', 'Recovery attempted for Admin #35 but no verified backup email is configured.', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 00:32:30'),
(218, 35, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 00:33:23'),
(219, 35, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 00:36:59'),
(220, 35, 'ADMIN_RECOVERY_NO_BACKUP', 'Recovery attempted for Admin #35 but no verified backup email is configured.', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 00:37:21'),
(221, 35, 'BACKUP_EMAIL_REMOVED', 'Backup email removed for user #35 by admin #1.', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 00:39:42'),
(222, 35, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 00:41:11'),
(223, 35, 'BACKUP_EMAIL_REMOVED', 'Administrator #35 removed their backup/recovery email.', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 00:45:13'),
(224, 35, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 00:48:09'),
(225, 1, 'ACCOUNT_CREATED', 'Created new admin account: hehehe (#BTA0007).', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 00:51:23'),
(226, 54, 'BACKUP_EMAIL_UPDATED', 'Administrator #54 set backup email to buenaomario@gmail.com (pending verification).', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 00:52:34'),
(227, 54, 'BACKUP_EMAIL_VERIFIED', 'Administrator #54 verified backup email: buenaomario@gmail.com.', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 00:53:16'),
(228, 54, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 00:53:29'),
(229, 54, 'ADMIN_RECOVERY_SENT', 'Recovery instructions dispatched to backup email: bue***@gmail.com', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 00:53:44'),
(230, 54, 'ADMIN_RECOVERY_COMPLETED', 'Admin #54 (hehehe) successfully recovered account. Primary email changed from \'buenaoromario4@gmail.com\' to \'buenaoromario4@gmail.com\'.', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 00:54:50'),
(231, 54, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 00:55:45'),
(232, 54, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 01:33:27'),
(233, 3, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 01:33:49');
INSERT INTO `audit_logs` (`id`, `user_id`, `event_type`, `action`, `reason`, `ip_address`, `user_agent`, `created_at`) VALUES
(234, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 01:34:13'),
(235, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 01:34:20'),
(236, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 01:46:21'),
(237, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 01:46:31'),
(238, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 01:46:35'),
(239, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 01:46:54'),
(240, 1, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 1867 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 01:47:04'),
(241, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-25 01:47:40'),
(242, 3, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-27 01:29:23'),
(243, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-27 01:29:41'),
(244, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-27 01:29:54'),
(245, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-27 01:31:10'),
(246, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-27 02:14:34'),
(247, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-27 02:15:37'),
(248, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-27 02:16:01'),
(249, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-27 02:16:35'),
(250, 49, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-27 02:17:44'),
(251, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-27 02:18:05'),
(252, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-27 02:27:08'),
(253, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-27 02:27:15'),
(254, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-27 02:36:54'),
(255, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36', '2026-10-27 02:37:03'),
(256, 3, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-10-27 19:40:54'),
(257, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-10-27 20:08:15'),
(258, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-10-27 20:08:37'),
(259, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-10-31 17:48:26'),
(260, 1, 'FORCED_LOGOUT', 'Session terminated', 'Logged in from another device', NULL, NULL, '2026-10-31 18:43:32'),
(261, 1, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 1893 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-10-31 21:15:58'),
(262, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-10-31 21:16:04'),
(263, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-10-31 22:37:30'),
(264, 1, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 4401 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-01 00:03:33'),
(265, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-01 00:07:15'),
(266, 49, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-01 00:10:10'),
(267, 49, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-01 00:19:19'),
(268, 3, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-01 00:19:32'),
(269, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 13:42:48'),
(270, 1, 'FORCED_LOGOUT', 'Session terminated', 'Logged in from another device', NULL, NULL, '2026-11-02 14:39:53'),
(271, 3, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 15:00:07'),
(272, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 15:31:24'),
(273, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 15:31:42'),
(274, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 15:32:03'),
(275, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 15:59:00'),
(276, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 15:59:08'),
(277, 1, 'ACCOUNT_CREATED', 'Created new staff account: Hulkenberg27 (#BTS0007).', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 16:00:52'),
(278, 2, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 16:01:03'),
(279, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 16:02:26'),
(280, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 16:02:35'),
(281, 55, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 16:04:50'),
(282, 55, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 16:05:03'),
(283, 2, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 16:23:25'),
(284, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 16:23:34'),
(285, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 16:40:52'),
(286, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 17:09:28'),
(287, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 17:30:29'),
(288, 55, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 17:32:13'),
(289, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 17:32:29'),
(290, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 18:00:54'),
(291, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 18:07:51'),
(292, 1, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 2427 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 18:11:38'),
(293, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 18:11:46'),
(294, 2, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 18:13:10'),
(295, 1, 'FORCED_LOGOUT', 'Session terminated', 'Logged in from another device', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 18:13:58'),
(296, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 18:14:05'),
(297, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 18:29:03'),
(298, 2, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 18:40:07'),
(299, 3, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 18:40:16'),
(300, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 18:43:52'),
(301, 3, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 18:44:04'),
(302, 3, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 1865 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 21:32:32'),
(303, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 21:32:39'),
(304, 3, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 7039 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 23:35:19'),
(305, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 23:35:55'),
(306, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-02 23:38:10'),
(307, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-03 00:29:46'),
(308, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-03 00:51:37'),
(309, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-03 00:52:18'),
(310, 3, 'FORCED_LOGOUT', 'Session terminated', 'Logged in from another device', NULL, NULL, '2026-11-03 02:04:46'),
(311, 3, 'FORCED_LOGOUT', 'Session terminated', 'Logged in from another device', NULL, NULL, '2026-11-03 02:05:04'),
(312, 3, 'FORCED_LOGOUT', 'Session terminated', 'Logged in from another device', NULL, NULL, '2026-11-03 02:05:24'),
(313, 3, 'FORCED_LOGOUT', 'Session terminated', 'Logged in from another device', NULL, NULL, '2026-11-03 02:05:42'),
(314, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-05 16:42:51'),
(315, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-05 16:43:25'),
(316, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-05 16:44:27'),
(317, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-05 16:54:25'),
(318, 3, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-05 16:55:07'),
(319, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-05 16:57:12'),
(320, 56, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-05 17:20:41'),
(321, 3, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 3537 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-05 17:54:09'),
(322, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-05 17:54:26'),
(323, 1, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 1841 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-05 18:17:14'),
(324, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-05 18:17:26'),
(325, 54, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 6297 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-05 19:31:43'),
(326, 1, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 4377 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-05 19:31:57'),
(327, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-05 19:32:05'),
(328, 3, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 8068 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-05 20:22:02'),
(329, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-05 20:22:10'),
(330, 1, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 4390 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-05 21:36:48'),
(331, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', '2026-11-05 21:37:28'),
(332, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-07 20:49:29'),
(333, 1, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 3521 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-07 22:02:21'),
(334, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-08 18:06:33'),
(335, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-10 02:59:35'),
(336, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-10 03:18:21'),
(337, 3, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-10 03:19:05'),
(338, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-10 03:27:42'),
(339, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-10 03:28:07'),
(340, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-10 03:29:49'),
(341, 3, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 2850 seconds', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-10 04:16:26'),
(342, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-10 06:44:31'),
(343, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-10 11:39:42'),
(344, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-10 11:39:49'),
(345, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-10 11:39:57'),
(346, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-10 20:53:54'),
(347, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-10 20:55:40'),
(348, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-10 21:10:22'),
(349, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-10 21:40:03'),
(350, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 00:28:10'),
(351, 1, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 588 seconds (limit 5 mins)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 02:44:53'),
(352, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 02:45:02'),
(353, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 02:45:10'),
(354, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 02:45:27'),
(355, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 02:45:35'),
(356, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 02:45:52'),
(357, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 02:47:25'),
(358, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 02:54:56'),
(359, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 02:55:34'),
(360, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 02:57:03'),
(361, 49, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 03:07:06'),
(362, 49, 'FORCE_PASSWORD_RESET', 'Staff reset temporary password successfully', 'First-time login force reset', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 03:12:08'),
(363, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 03:13:46'),
(364, 49, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 03:13:54'),
(365, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 22:29:46'),
(366, 1, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 1344 seconds (limit 5 mins)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 22:53:47'),
(367, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-11 22:54:01'),
(368, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 00:08:27'),
(369, 2, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 00:08:40'),
(370, 2, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 00:09:27'),
(371, 3, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 00:09:37'),
(372, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 00:13:45'),
(373, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 00:28:34'),
(374, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 00:28:42'),
(375, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 00:30:02'),
(376, 3, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 00:58:31'),
(377, 1, 'FORCED_LOGOUT', 'Session terminated', 'Logged in from another device', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 19:40:12'),
(378, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 19:40:24'),
(379, 2, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 19:45:55'),
(380, 2, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 5938 seconds (limit 60 mins)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 21:24:57'),
(381, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 21:25:13'),
(382, 1, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 4184 seconds (limit 60 mins)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 21:27:46'),
(383, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 21:27:57'),
(384, 2, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 21:28:55'),
(385, 3, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 21:30:32'),
(386, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 21:31:05'),
(387, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-12 21:31:12'),
(388, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-14 16:22:10'),
(389, 1, 'FORCED_LOGOUT', 'Session terminated', 'Logged in from another device', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-14 22:00:10'),
(390, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-14 22:00:26'),
(391, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-14 22:36:48'),
(392, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-14 22:36:54'),
(393, 2, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-14 22:37:19'),
(394, 3, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-14 22:37:41'),
(395, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-14 22:42:40'),
(396, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-14 22:57:55'),
(397, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-14 23:02:33'),
(398, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-14 23:03:06'),
(399, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-14 23:07:09'),
(400, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-14 23:07:16'),
(401, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-14 23:08:31'),
(402, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-14 23:10:44'),
(403, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-14 23:13:16'),
(404, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-14 23:13:22'),
(405, 2, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-14 23:13:28'),
(406, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-14 23:13:41'),
(407, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-14 23:13:50'),
(408, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-14 23:14:13'),
(409, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-15 00:02:58'),
(410, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-15 00:03:08'),
(411, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-15 00:43:04'),
(412, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-15 00:43:11'),
(413, 2, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-15 00:46:08'),
(414, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-15 03:27:20'),
(415, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-17 19:24:19'),
(416, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-17 20:56:19'),
(417, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-17 21:15:24'),
(418, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-17 21:15:29'),
(419, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-17 21:16:47'),
(420, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-17 21:46:46'),
(421, 3, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-17 21:46:55'),
(422, 3, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-17 22:26:02'),
(423, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-17 22:26:11'),
(424, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-17 22:36:16'),
(425, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-17 22:37:06'),
(426, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-17 22:37:12'),
(427, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-17 22:39:25'),
(428, 3, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-17 23:02:57'),
(429, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-18 14:20:29'),
(430, 1, 'SESSION_TIMEOUT', 'User session expired due to inactivity', 'Inactive for 3997 seconds (limit 60 mins)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-18 15:27:28'),
(431, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-18 15:27:35'),
(432, 3, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-18 15:41:42'),
(433, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-18 16:10:47'),
(434, 1, 'FORCED_LOGOUT', 'Session terminated', 'Logged in from another device', '::1', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1', '2026-11-18 16:10:54'),
(435, 2, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 00:27:59'),
(436, 2, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 00:29:02'),
(437, 1, 'LOGIN', 'User forced login', 'Terminated previous session', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 00:29:12'),
(438, 1, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 01:16:22'),
(439, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 01:16:36'),
(440, 2, 'LOGOUT', 'User logged out intentionally', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 01:20:08'),
(441, 1, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 01:20:14'),
(442, 2, 'LOGIN', 'User logged in successfully', 'Standard login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-19 01:21:17');

-- --------------------------------------------------------

--
-- Table structure for table `backups`
--

CREATE TABLE `backups` (
  `id` int(11) NOT NULL,
  `backup_type` enum('sales','transactions','inventory') NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_size` int(11) DEFAULT 0,
  `record_count` int(11) DEFAULT 0,
  `status` enum('Completed','Failed') NOT NULL DEFAULT 'Completed',
  `error_message` text DEFAULT NULL,
  `triggered_by` varchar(50) NOT NULL DEFAULT 'System Cron',
  `backup_date` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `backups`
--

INSERT INTO `backups` (`id`, `backup_type`, `file_name`, `file_path`, `file_size`, `record_count`, `status`, `error_message`, `triggered_by`, `backup_date`, `created_at`) VALUES
(4, 'sales', 'backup_sales_2026-11-05_201815.csv', 'C:\\Users\\ACER\\OneDrive\\xammp\\htdocs\\betty-threads\\backups\\backup_sales_2026-11-05_201815.csv', 23461, 200, 'Completed', NULL, 'Manual (Renz Cruz Pogio)', '2026-11-05 20:18:15', '2026-11-05 20:18:15'),
(5, 'transactions', 'backup_transactions_2026-11-05_201815.csv', 'C:\\Users\\ACER\\OneDrive\\xammp\\htdocs\\betty-threads\\backups\\backup_transactions_2026-11-05_201815.csv', 15163, 148, 'Completed', NULL, 'Manual (Renz Cruz Pogio)', '2026-11-05 20:18:15', '2026-11-05 20:18:15'),
(6, 'inventory', 'backup_inventory_2026-11-05_201815.csv', 'C:\\Users\\ACER\\OneDrive\\xammp\\htdocs\\betty-threads\\backups\\backup_inventory_2026-11-05_201815.csv', 5911, 50, 'Completed', NULL, 'Manual (Renz Cruz Pogio)', '2026-11-05 20:18:15', '2026-11-05 20:18:15'),
(7, 'sales', 'backup_sales_2026-11-07_204929.csv', 'C:\\Users\\ACER\\OneDrive\\xammp\\htdocs\\betty-threads\\backups\\backup_sales_2026-11-07_204929.csv', 23461, 200, 'Completed', NULL, 'Automated Weekly Schedule', '2026-11-07 20:49:29', '2026-11-07 20:49:29'),
(8, 'transactions', 'backup_transactions_2026-11-07_204929.csv', 'C:\\Users\\ACER\\OneDrive\\xammp\\htdocs\\betty-threads\\backups\\backup_transactions_2026-11-07_204929.csv', 15163, 148, 'Completed', NULL, 'Automated Weekly Schedule', '2026-11-07 20:49:29', '2026-11-07 20:49:29'),
(9, 'inventory', 'backup_inventory_2026-11-07_204929.csv', 'C:\\Users\\ACER\\OneDrive\\xammp\\htdocs\\betty-threads\\backups\\backup_inventory_2026-11-07_204929.csv', 5911, 50, 'Completed', NULL, 'Automated Weekly Schedule', '2026-11-07 20:49:29', '2026-11-07 20:49:29'),
(10, 'sales', 'backup_sales_2026-11-14_162210.csv', 'C:\\Users\\ACER\\OneDrive\\xammp\\htdocs\\betty-threads\\backups\\backup_sales_2026-11-14_162210.csv', 23592, 201, 'Completed', NULL, 'Automated Weekly Schedule', '2026-11-14 16:22:10', '2026-11-14 16:22:10'),
(11, 'transactions', 'backup_transactions_2026-11-14_162210.csv', 'C:\\Users\\ACER\\OneDrive\\xammp\\htdocs\\betty-threads\\backups\\backup_transactions_2026-11-14_162210.csv', 15771, 154, 'Completed', NULL, 'Automated Weekly Schedule', '2026-11-14 16:22:10', '2026-11-14 16:22:10'),
(12, 'inventory', 'backup_inventory_2026-11-14_162210.csv', 'C:\\Users\\ACER\\OneDrive\\xammp\\htdocs\\betty-threads\\backups\\backup_inventory_2026-11-14_162210.csv', 4294, 36, 'Completed', NULL, 'Automated Weekly Schedule', '2026-11-14 16:22:10', '2026-11-14 16:22:10');

-- --------------------------------------------------------

--
-- Table structure for table `backup_email_verifications`
--

CREATE TABLE `backup_email_verifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `backup_email` varchar(120) NOT NULL,
  `otp_code` varchar(10) NOT NULL,
  `attempts` int(11) NOT NULL DEFAULT 0,
  `expires_at` datetime NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `backup_email_verifications`
--

INSERT INTO `backup_email_verifications` (`id`, `user_id`, `backup_email`, `otp_code`, `attempts`, `expires_at`, `created_at`) VALUES
(2, 35, 'buenaomario@gmail.com', '908806', 0, '2026-10-25 00:47:05', '2026-10-25 00:32:05');

-- --------------------------------------------------------

--
-- Table structure for table `backup_schedule_logs`
--

CREATE TABLE `backup_schedule_logs` (
  `id` int(11) NOT NULL,
  `last_run_date` date NOT NULL,
  `status` varchar(50) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `backup_schedule_logs`
--

INSERT INTO `backup_schedule_logs` (`id`, `last_run_date`, `status`, `created_at`) VALUES
(1, '2026-11-07', 'Completed', '2026-11-07 20:49:29'),
(2, '2026-11-14', 'Completed', '2026-11-14 16:22:15');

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
(104, 52, 91, 2, 'Red', '2500m', '2026-10-07 16:13:59', '2026-10-07 16:38:03'),
(105, 52, 97, 3, 'Black', '2500m', '2026-10-07 16:14:05', '2026-10-07 16:37:44'),
(106, 52, 105, 3, 'Na', '1 kilo', '2026-10-07 16:14:10', '2026-10-07 16:37:48'),
(107, 52, 110, 1, '', '1 galon', '2026-10-07 16:29:13', '2026-10-07 16:29:13'),
(108, 52, 106, 1, 'Original', 'pack', '2026-10-07 16:29:37', '2026-10-07 16:29:37'),
(109, 52, 114, 1, 'Green', '2500m', '2026-10-07 16:29:43', '2026-10-07 16:29:43'),
(110, 52, 107, 1, 'Local', 'pack', '2026-10-07 16:29:52', '2026-10-07 16:29:52'),
(111, 52, 100, 1, 'White', '2500m', '2026-10-07 16:29:58', '2026-10-07 16:29:58'),
(112, 52, 111, 1, '', '1/2 gallon', '2026-10-07 16:30:04', '2026-10-07 16:30:04'),
(127, 3, 110, 1, '', '1 galon', '2026-11-02 10:50:09', '2026-11-02 12:15:48'),
(128, 3, 97, 1, 'Black', '2500m', '2026-11-02 11:55:27', '2026-11-17 13:16:55'),
(129, 3, 92, 1, 'Pink', '3500m', '2026-11-02 11:55:37', '2026-11-02 12:03:38');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_archived` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `created_at`, `is_archived`) VALUES
(1, 'Supplies', '2026-04-19 03:16:58', 0),
(2, 'Accessories', '2026-04-19 03:16:58', 0),
(3, 'Threads', '2026-04-19 03:16:58', 0),
(8, 'New Item', '2026-10-31 14:31:05', 1),
(9, 'Garters', '2026-10-31 14:36:55', 1);

-- --------------------------------------------------------

--
-- Table structure for table `chat_messages`
--

CREATE TABLE `chat_messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) DEFAULT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chat_messages`
--

INSERT INTO `chat_messages` (`id`, `sender_id`, `receiver_id`, `message`, `is_read`, `created_at`) VALUES
(1, 3, NULL, 'Pwede po mag ask about', 1, '2026-10-02 08:15:19'),
(2, 50, NULL, 'hi', 1, '2026-10-02 08:23:05'),
(3, 2, 50, 'hi', 1, '2026-10-02 08:24:38'),
(4, 1, 3, 'about saan?', 1, '2026-10-08 16:17:56'),
(5, 1, 3, 'ayaw ko nga hahahahaa', 1, '2026-10-08 16:18:05'),
(6, 3, NULL, 'hi', 1, '2026-10-20 14:41:03'),
(11, 1, 3, 'hi', 1, '2026-10-20 15:05:22'),
(12, 1, 3, 'hello', 1, '2026-10-20 15:05:30'),
(13, 1, 3, 'any inquiry?', 1, '2026-10-20 15:05:43'),
(14, 3, NULL, 'wala po', 1, '2026-10-20 15:05:56'),
(15, 3, NULL, 'thank you', 1, '2026-10-20 15:06:02'),
(16, 3, NULL, '!', 1, '2026-10-20 15:06:17'),
(17, 1, 3, 'efsfsef', 1, '2026-10-22 19:02:26'),
(18, 1, 3, 'sfsefsef', 1, '2026-10-22 19:02:35'),
(19, 1, 3, 'effa', 1, '2026-10-22 19:06:50'),
(20, 1, 3, 'wadawdwa', 1, '2026-10-22 19:12:51'),
(21, 1, 3, 'awdwadawd', 1, '2026-10-22 19:14:08'),
(22, 3, NULL, 'hi', 1, '2026-10-24 06:28:12'),
(23, 1, 3, 'h', 1, '2026-10-24 07:31:17'),
(24, 1, 3, 'hi', 1, '2026-10-31 12:39:33'),
(25, 1, 3, 'h', 1, '2026-10-31 16:09:34'),
(26, 3, NULL, 'hi', 1, '2026-10-31 16:21:08'),
(27, 3, NULL, 'hi', 1, '2026-11-14 16:23:07'),
(28, 3, NULL, 'hi', 1, '2026-11-18 07:41:49');

-- --------------------------------------------------------

--
-- Table structure for table `customer_addresses`
--

CREATE TABLE `customer_addresses` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `province` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `barangay` varchar(100) DEFAULT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `pin_location` varchar(255) DEFAULT NULL,
  `is_default` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer_addresses`
--

INSERT INTO `customer_addresses` (`id`, `customer_id`, `first_name`, `last_name`, `phone`, `address`, `province`, `city`, `barangay`, `postal_code`, `latitude`, `longitude`, `pin_location`, `is_default`, `created_at`, `updated_at`) VALUES
(1, 3, 'Customer', 'Betty', '09296289035', 'Blk 8 Lot 21 STI Orca', NULL, 'Rizal', NULL, '1940', NULL, NULL, NULL, 0, '2026-04-24 08:22:42', '2026-11-17 14:23:24'),
(2, 6, 'Bela', 'Park', '09295541548', 'blk 19 lot 21 Mercury st', NULL, 'Taytay', NULL, '1920', NULL, NULL, NULL, 1, '2026-04-24 09:40:14', '2026-04-24 09:40:14'),
(3, 3, 'Customer', 'Threads', '092962289035', '17 jupiter street santana subdivision', 'Rizal', 'Taytay', 'Dolores (Pob.)', '1920', 14.57134080, 121.13770060, '', 0, '2026-10-31 16:20:41', '2026-10-31 16:20:41'),
(4, 3, 'Donut', 'Park', '09876543245', 'Silver Street', 'Rizal', 'Taytay', 'Dolores (Pob.)', '1920', 14.57405160, 121.13197120, '', 1, '2026-11-17 14:23:24', '2026-11-17 14:23:24');

-- --------------------------------------------------------

--
-- Table structure for table `customer_notifications`
--

CREATE TABLE `customer_notifications` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('order','payment','refund','system') DEFAULT 'system',
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `sale_code` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer_notifications`
--

INSERT INTO `customer_notifications` (`id`, `customer_id`, `title`, `message`, `type`, `is_read`, `created_at`, `sale_code`) VALUES
(47, 3, 'Payment Verified!', 'Your payment for order #05-12-2026-003 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-05-12 09:48:21', '05-12-2026-003'),
(48, 3, 'Order Preparing', 'Your order #05-12-2026-003 is now being prepared by our team!', 'order', 1, '2026-05-12 09:48:37', '05-12-2026-003'),
(49, 3, 'Order Ready!', 'Your order #05-12-2026-003 is out for delivery! Please be ready to receive it.', 'order', 1, '2026-05-12 09:48:38', '05-12-2026-003'),
(50, 3, 'Payment Verified!', 'Your payment for order #05-12-2026-002 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-05-12 12:02:17', '05-12-2026-002'),
(51, 3, 'Order Preparing', 'Your order #05-12-2026-002 is now being prepared by our team!', 'order', 1, '2026-05-12 12:02:50', '05-12-2026-002'),
(52, 3, 'Order Ready!', 'Your order #05-12-2026-002 is out for delivery! Please be ready to receive it.', 'order', 1, '2026-05-12 12:03:02', '05-12-2026-002'),
(53, 3, 'Payment Verified!', 'Your payment for order #05-12-2026-005 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-05-12 13:00:23', '05-12-2026-005'),
(54, 3, 'Order Preparing', 'Your order #05-12-2026-005 is now being prepared by our team!', 'order', 1, '2026-05-12 13:01:38', '05-12-2026-005'),
(55, 3, 'Order Ready!', 'Your order #05-12-2026-005 is out for delivery! Please be ready to receive it.', 'order', 1, '2026-05-12 13:01:50', '05-12-2026-005'),
(56, 3, 'Payment Verified!', 'Your payment for order #05-12-2026-004 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-05-12 13:22:05', '05-12-2026-004'),
(57, 3, 'Order Preparing', 'Your order #05-12-2026-004 is now being prepared by our team!', 'order', 1, '2026-05-12 13:33:00', '05-12-2026-004'),
(58, 3, 'Order Ready!', 'Your order #05-12-2026-004 is out for delivery! Please be ready to receive it.', 'order', 1, '2026-05-12 13:33:09', '05-12-2026-004'),
(59, 3, 'Payment Verified!', 'Your payment for order #05-12-2026-008 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-05-12 13:40:25', '05-12-2026-008'),
(60, 3, 'Order Preparing', 'Your order #05-12-2026-008 is now being prepared by our team!', 'order', 1, '2026-05-12 13:40:50', '05-12-2026-008'),
(61, 3, 'Order Ready!', 'Your order #05-12-2026-008 is ready for pick-up! You can visit our store to claim it.', 'order', 1, '2026-05-12 13:41:01', '05-12-2026-008'),
(62, 3, 'Payment Verified!', 'Your payment for order #05-12-2026-003 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-05-12 13:47:57', '05-12-2026-003'),
(63, 3, 'Order Preparing', 'Your order #05-12-2026-003 is now being prepared by our team!', 'order', 1, '2026-05-12 13:48:29', '05-12-2026-003'),
(64, 3, 'Order Ready!', 'Your order #05-12-2026-003 is ready for pick-up! You can visit our store to claim it.', 'order', 1, '2026-05-12 13:48:37', '05-12-2026-003'),
(65, 3, 'Order Refunded', 'Your order #05-12-2026-003 has been cancelled and a refund of ₱440.00 has been issued via GCash.', 'refund', 1, '2026-05-12 13:52:03', '05-12-2026-003'),
(66, 3, 'Payment Verified!', 'Your payment for order #05-12-2026-005 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-05-12 14:00:06', '05-12-2026-005'),
(67, 3, 'Order Preparing', 'Your order #05-12-2026-005 is now being prepared by our team!', 'order', 1, '2026-05-12 14:00:28', '05-12-2026-005'),
(68, 3, 'Order Ready!', 'Your order #05-12-2026-005 is out for delivery! Please be ready to receive it.', 'order', 1, '2026-05-12 14:00:35', '05-12-2026-005'),
(69, 3, 'Payment Verified!', 'Your payment for order #05-12-2026-003 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-05-12 14:13:16', '05-12-2026-003'),
(70, 3, 'Order Preparing', 'Your order #05-12-2026-003 is now being prepared by our team!', 'order', 1, '2026-05-12 14:13:37', '05-12-2026-003'),
(71, 3, 'Order Ready!', 'Your order #05-12-2026-003 is out for delivery! Please be ready to receive it.', 'order', 1, '2026-05-12 14:13:40', '05-12-2026-003'),
(72, 3, 'Order Refunded', 'Your order #05-12-2026-003 has been cancelled and a refund of ₱130.00 has been issued via GCash.', 'refund', 1, '2026-05-12 14:15:18', '05-12-2026-003'),
(73, 3, 'Payment Verified!', 'Your payment for order #05-12-2026-004 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-05-12 14:24:59', '05-12-2026-004'),
(74, 3, 'Order Preparing', 'Your order #05-12-2026-004 is now being prepared by our team!', 'order', 1, '2026-05-12 14:25:21', '05-12-2026-004'),
(75, 3, 'Order Ready!', 'Your order #05-12-2026-004 is ready for pick-up! You can visit our store to claim it.', 'order', 1, '2026-05-12 14:25:22', '05-12-2026-004'),
(76, 3, 'Order Refunded', 'Your order #05-12-2026-004 has been cancelled and a refund of ₱650.00 has been issued via GCash.', 'refund', 1, '2026-05-12 14:26:36', '05-12-2026-004'),
(77, 3, 'Payment Verified!', 'Your payment for order #05-12-2026-005 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-05-12 14:28:55', '05-12-2026-005'),
(78, 3, 'Order Preparing', 'Your order #05-12-2026-005 is now being prepared by our team!', 'order', 1, '2026-05-12 14:29:06', '05-12-2026-005'),
(79, 3, 'Order Ready!', 'Your order #05-12-2026-005 is ready for pick-up! You can visit our store to claim it.', 'order', 1, '2026-05-12 14:29:08', '05-12-2026-005'),
(80, 3, 'Payment Verified!', 'Your payment for order #05-12-2026-001 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-05-12 14:41:05', '05-12-2026-001'),
(81, 3, 'Order Preparing', 'Your order #05-12-2026-001 is now being prepared by our team!', 'order', 1, '2026-05-12 14:41:17', '05-12-2026-001'),
(82, 3, 'Order Ready!', 'Your order #05-12-2026-001 is ready for pick-up! You can visit our store to claim it.', 'order', 1, '2026-05-12 14:41:18', '05-12-2026-001'),
(83, 3, 'Order Refunded', 'Your order #05-12-2026-001 has been cancelled and a refund of ₱90.00 has been issued via GCash.', 'refund', 1, '2026-05-12 14:44:54', '05-12-2026-001'),
(84, 3, 'Payment Verified!', 'Your payment for order #05-12-2026-002 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-05-12 14:52:58', '05-12-2026-002'),
(85, 3, 'Order Preparing', 'Your order #05-12-2026-002 is now being prepared by our team!', 'order', 1, '2026-05-12 14:53:11', '05-12-2026-002'),
(86, 3, 'Order Ready!', 'Your order #05-12-2026-002 is ready for pick-up! You can visit our store to claim it.', 'order', 1, '2026-05-12 14:53:12', '05-12-2026-002'),
(87, 3, 'Payment Verified!', 'Your payment for order #05-12-2026-003 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-05-12 15:04:18', '05-12-2026-003'),
(88, 3, 'Order Preparing', 'Your order #05-12-2026-003 is now being prepared by our team!', 'order', 1, '2026-05-12 15:04:36', '05-12-2026-003'),
(89, 3, 'Order Ready!', 'Your order #05-12-2026-003 is ready for pick-up! You can visit our store to claim it.', 'order', 1, '2026-05-12 15:04:36', '05-12-2026-003'),
(90, 3, 'Payment Verified!', 'Your payment for order #05-12-2026-001 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-05-12 15:06:41', '05-12-2026-001'),
(91, 3, 'Order Preparing', 'Your order #05-12-2026-001 is now being prepared by our team!', 'order', 1, '2026-05-12 15:06:46', '05-12-2026-001'),
(92, 3, 'Order Ready!', 'Your order #05-12-2026-001 is ready for pick-up! You can visit our store to claim it.', 'order', 1, '2026-05-12 15:06:47', '05-12-2026-001'),
(93, 3, 'Payment Verified!', 'Your payment for order #05-12-2026-002 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-05-12 15:08:31', '05-12-2026-002'),
(94, 3, 'Order Preparing', 'Your order #05-12-2026-002 is now being prepared by our team!', 'order', 1, '2026-05-12 15:08:45', '05-12-2026-002'),
(95, 3, 'Order Ready!', 'Your order #05-12-2026-002 is ready for pick-up! You can visit our store to claim it.', 'order', 1, '2026-05-12 15:08:46', '05-12-2026-002'),
(96, 3, 'Payment Verified!', 'Your payment for order #05-12-2026-003 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-05-12 15:13:05', '05-12-2026-003'),
(97, 3, 'Order Preparing', 'Your order #05-12-2026-003 is now being prepared by our team!', 'order', 1, '2026-05-12 15:13:11', '05-12-2026-003'),
(98, 3, 'Order Ready!', 'Your order #05-12-2026-003 is ready for pick-up! You can visit our store to claim it.', 'order', 1, '2026-05-12 15:13:12', '05-12-2026-003'),
(99, 3, 'Payment Verified!', 'Your payment for order #05-12-2026-001 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-05-12 15:24:23', '05-12-2026-001'),
(100, 3, 'Order Preparing', 'Your order #05-12-2026-001 is now being prepared by our team!', 'order', 1, '2026-05-12 15:24:36', '05-12-2026-001'),
(101, 3, 'Order Ready!', 'Your order #05-12-2026-001 is ready for pick-up! You can visit our store to claim it.', 'order', 1, '2026-05-12 15:24:37', '05-12-2026-001'),
(102, 3, 'Payment Verified!', 'Your payment for order #05-13-2026-002 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-05-13 00:34:05', '05-13-2026-002'),
(103, 3, 'Order Preparing', 'Your order #05-13-2026-002 is now being prepared by our team!', 'order', 1, '2026-05-13 00:34:17', '05-13-2026-002'),
(104, 3, 'Order Ready!', 'Your order #05-13-2026-002 is out for delivery! Please be ready to receive it.', 'order', 1, '2026-05-13 00:34:19', '05-13-2026-002'),
(105, 3, 'Payment Rejected', 'Your payment for order #07-03-2026-001 was rejected. Reason: rejected yan gago hahahahahha', 'payment', 1, '2026-07-02 23:42:01', '07-03-2026-001'),
(107, 3, 'Payment Rejected', 'Your payment for order #07-08-2026-001 was rejected. Reason: bobo mali gcash mo hahahahaha tanginamo', 'payment', 1, '2026-07-08 07:10:02', '07-08-2026-001'),
(110, 3, 'Payment Verified!', 'Your payment for order #07-18-2026-002 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-07-18 14:14:12', '07-18-2026-002'),
(111, 3, 'Order Preparing', 'Your order #07-18-2026-002 is now being prepared by our team!', 'order', 1, '2026-07-26 14:38:38', '07-18-2026-002'),
(112, 3, 'Order Ready!', 'Your order #07-18-2026-002 is ready for pick-up! You can visit our store to claim it.', 'order', 1, '2026-07-26 14:38:40', '07-18-2026-002'),
(114, 24, 'Payment Verified!', 'Your payment for order #08-01-2026-002 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-08-01 08:24:43', '08-01-2026-002'),
(115, 24, 'Order Preparing', 'Your order #08-01-2026-002 is now being prepared by our team!', 'order', 1, '2026-08-01 08:41:03', '08-01-2026-002'),
(116, 24, 'Order Ready!', 'Your order #08-01-2026-002 is ready for pick-up! You can visit our store to claim it.', 'order', 1, '2026-08-01 08:41:20', '08-01-2026-002'),
(117, 6, 'Account Deactivated', 'Your account deactivation request has been approved. Your account is now deactivated. Contact us if you wish to reactivate.', 'system', 0, '2026-09-10 17:48:20', NULL),
(118, 3, 'Payment Verified!', 'Your payment for order #09-19-2026-001 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-09-19 15:17:18', '09-19-2026-001'),
(119, 3, 'Order Preparing', 'Your order #09-19-2026-001 is now being prepared by our team!', 'order', 1, '2026-09-19 15:17:36', '09-19-2026-001'),
(120, 3, 'Order Ready!', 'Your order #09-19-2026-001 is ready for pick-up! You can visit our store to claim it.', 'order', 1, '2026-09-19 15:17:53', '09-19-2026-001'),
(121, 3, 'Payment Verified!', 'Your payment for order #09-19-2026-002 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-09-19 15:22:39', '09-19-2026-002'),
(122, 3, 'Order Preparing', 'Your order #09-19-2026-002 is now being prepared by our team!', 'order', 1, '2026-09-19 15:23:14', '09-19-2026-002'),
(123, 3, 'Order Ready!', 'Your order #09-19-2026-002 is out for delivery! Please be ready to receive it.', 'order', 1, '2026-09-19 15:23:30', '09-19-2026-002'),
(124, 3, 'Payment Verified!', 'Your payment for order #09-19-2026-001 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-09-19 17:33:29', '09-19-2026-001'),
(125, 3, 'Payment Verified!', 'Your payment for order #09-22-2026-005 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-09-22 09:42:27', '09-22-2026-005'),
(126, 3, 'Order Preparing', 'Your order #09-22-2026-005 is now being prepared by our team!', 'order', 1, '2026-09-22 09:42:36', '09-22-2026-005'),
(127, 3, 'Order Ready!', 'Your order #09-22-2026-005 is ready for pick-up! You can visit our store to claim it.', 'order', 1, '2026-09-22 09:42:37', '09-22-2026-005'),
(128, 36, 'Order Received', 'Thank you for your order (09-24-2026-002)! We have received your payment submission and will verify it shortly.', 'order', 1, '2026-09-24 13:10:25', '09-24-2026-002'),
(129, 36, 'Payment Verified!', 'Your payment for order #09-24-2026-002 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-09-24 13:10:47', '09-24-2026-002'),
(130, 36, 'Order Preparing', 'Your order #09-24-2026-002 is now being prepared by our team!', 'order', 1, '2026-09-24 13:14:06', '09-24-2026-002'),
(131, 36, 'Order Ready!', 'Your order #09-24-2026-002 is out for delivery! Please be ready to receive it.', 'order', 1, '2026-09-24 13:15:12', '09-24-2026-002'),
(132, 36, 'Order Received', 'Thank you for your order (09-24-2026-003)! We have received your payment submission and will verify it shortly.', 'order', 1, '2026-09-24 13:16:20', '09-24-2026-003'),
(133, 36, 'Payment Rejected', 'Your payment for order #09-24-2026-003 was rejected. Reason: wrong reference number', 'payment', 1, '2026-09-24 13:17:08', '09-24-2026-003'),
(134, 3, 'Payment Rejected', 'Your payment for order #09-22-2026-004 was rejected. Reason: reference number is wrong', 'payment', 1, '2026-09-24 13:18:47', '09-22-2026-004'),
(135, 36, 'Payment Verified!', 'Your payment for order #09-24-2026-003 has been verified. We\'re now preparing your items!', 'payment', 1, '2026-09-24 13:20:05', '09-24-2026-003'),
(136, 36, 'Order Preparing', 'Your order #09-24-2026-003 is now being prepared by our team!', 'order', 1, '2026-09-24 13:20:28', '09-24-2026-003'),
(137, 36, 'Order Preparing', 'Your order #09-24-2026-003 is now being prepared by our team!', 'order', 1, '2026-09-24 13:20:34', '09-24-2026-003'),
(138, 36, 'Order Preparing', 'Your order #09-24-2026-003 is now being prepared by our team!', 'order', 1, '2026-09-24 13:20:37', '09-24-2026-003'),
(139, 36, 'Order Ready!', 'Your order #09-24-2026-003 is ready for pick-up! You can visit our store to claim it.', 'order', 1, '2026-09-24 13:26:29', '09-24-2026-003'),
(140, 36, 'Order Ready!', 'Your order #09-24-2026-003 is ready for pick-up! You can visit our store to claim it.', 'order', 1, '2026-09-24 13:26:34', '09-24-2026-003'),
(141, 36, 'Order Received', 'Thank you for your order (09-24-2026-004)! We have received your payment submission and will verify it shortly.', 'order', 0, '2026-09-24 13:28:36', '09-24-2026-004'),
(142, 36, 'Payment Verified!', 'Your payment for order #09-24-2026-004 has been verified. We\'re now preparing your items!', 'payment', 0, '2026-09-24 13:28:56', '09-24-2026-004'),
(143, 36, 'Order Preparing', 'Your order #09-24-2026-004 is now being prepared by our team!', 'order', 0, '2026-09-24 13:29:15', '09-24-2026-004'),
(144, 36, 'Order Received', 'Thank you for your order (09-24-2026-005)! We have received your payment submission and will verify it shortly.', 'order', 0, '2026-09-24 13:32:45', '09-24-2026-005'),
(145, 36, 'Payment Verified!', 'Your payment for order #09-24-2026-005 has been verified. We\'re now preparing your items!', 'payment', 0, '2026-09-24 13:41:50', '09-24-2026-005'),
(146, 36, 'Order Received', 'Thank you for your order (09-24-2026-006)! We have received your payment submission and will verify it shortly.', 'order', 0, '2026-09-24 13:52:13', '09-24-2026-006'),
(147, 36, 'Order Received', 'Thank you for your order (09-24-2026-007)! We have received your payment submission and will verify it shortly.', 'order', 0, '2026-09-24 13:56:41', '09-24-2026-007'),
(148, 36, 'Payment Verified!', 'Your payment for order #09-24-2026-006 has been verified. We\'re now preparing your items!', 'payment', 0, '2026-09-24 13:57:50', '09-24-2026-006'),
(149, 36, 'Payment Verified!', 'Your payment for order #09-24-2026-007 has been verified. We\'re now preparing your items!', 'payment', 0, '2026-09-24 13:58:07', '09-24-2026-007'),
(150, 36, 'Order Preparing', 'Your order #09-24-2026-007 is now being prepared by our team!', 'order', 0, '2026-09-24 13:59:08', '09-24-2026-007'),
(151, 36, 'Order Preparing', 'Your order #09-24-2026-005 is now being prepared by our team!', 'order', 0, '2026-09-24 13:59:14', '09-24-2026-005'),
(152, 36, 'Order Preparing', 'Your order #09-24-2026-006 is now being prepared by our team!', 'order', 0, '2026-09-24 13:59:21', '09-24-2026-006'),
(153, 36, 'Order Ready!', 'Your order #09-24-2026-005 is ready for pick-up! You can visit our store to claim it.', 'order', 0, '2026-09-24 13:59:40', '09-24-2026-005'),
(154, 36, 'Order Ready!', 'Your order #09-24-2026-006 is ready for pick-up! You can visit our store to claim it.', 'order', 0, '2026-09-24 14:00:05', '09-24-2026-006'),
(155, 50, 'Support Reply', 'Betty Threads Support has replied to your message.', '', 0, '2026-10-02 08:24:38', NULL),
(156, 52, 'Order Received', 'Thank you for your order (10-07-2026-002)! We have received your payment submission and will verify it shortly.', 'order', 0, '2026-10-07 15:56:27', '10-07-2026-002'),
(157, 52, 'Order Received', 'Thank you for your order (10-07-2026-001)! We have received your payment submission and will verify it shortly.', 'order', 0, '2026-10-07 16:02:56', '10-07-2026-001'),
(158, 52, 'Order Received', 'Thank you for your order (10-07-2026-002)! We have received your payment submission and will verify it shortly.', 'order', 0, '2026-10-07 16:13:49', '10-07-2026-002'),
(159, 3, 'Support Reply', 'Betty Threads Support has replied to your message.', '', 1, '2026-10-08 16:17:56', NULL),
(160, 3, 'Support Reply', 'Betty Threads Support has replied to your message.', '', 1, '2026-10-08 16:18:05', NULL),
(161, 36, 'Order Ready!', 'Your order #09-24-2026-007 is ready for pick-up! You can visit our store to claim it.', 'order', 0, '2026-10-12 17:44:20', '09-24-2026-007'),
(162, 52, 'Payment Rejected', 'Your payment for order #10-07-2026-002 was rejected. Reason: Reject', 'payment', 0, '2026-10-12 18:06:20', '10-07-2026-002'),
(163, 52, 'Payment Verified!', 'Your payment for order #10-07-2026-001 has been verified. We\'re now preparing your items!', 'payment', 0, '2026-10-12 18:07:06', '10-07-2026-001'),
(165, 52, 'Payment Verified!', 'Your payment for order #10-07-2026-002 has been verified. We\'re now preparing your items!', 'payment', 0, '2026-10-13 15:26:32', '10-07-2026-002'),
(166, 3, 'Order Refunded', 'Your order #09-22-2026-001 has been cancelled and a refund of ₱174.00 has been issued via GCash.', 'refund', 1, '2026-10-13 15:31:30', '09-22-2026-001'),
(167, 3, 'Order Refunded', 'Your order #10-13-2026-007 has been cancelled and a refund of ₱20.00 has been issued via GCash.', 'refund', 1, '2026-10-13 15:36:42', '10-13-2026-007'),
(168, 3, 'Order Refunded', 'Your order #10-13-2026-008 has been cancelled and a refund of ₱20.00 has been issued via GCash.', 'refund', 1, '2026-10-13 15:44:57', '10-13-2026-008'),
(170, 52, 'Order Preparing', 'Your order #10-07-2026-001 is now being prepared by our team!', 'order', 0, '2026-10-20 15:06:50', '10-07-2026-001'),
(171, 3, 'Order Refunded', 'Your order #09-22-2026-005 has been cancelled and a refund of ₱35.00 has been issued via GCash.', 'refund', 1, '2026-10-20 15:18:04', '09-22-2026-005'),
(172, 3, 'Order Refunded', 'Your order #10-21-26-014 has been cancelled and a refund of ₱20.00 has been issued via GCash.', 'refund', 1, '2026-10-21 13:51:08', '10-21-26-014');

-- --------------------------------------------------------

--
-- Table structure for table `customer_requests`
--

CREATE TABLE `customer_requests` (
  `id` int(11) NOT NULL,
  `transaction_id` int(11) NOT NULL,
  `sale_code` varchar(50) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `request_type` enum('exchange','damage') NOT NULL,
  `sale_item_id` int(11) DEFAULT NULL,
  `damaged_quantity` int(10) UNSIGNED DEFAULT 1,
  `product_id` int(11) NOT NULL,
  `replacement_product_id` int(11) DEFAULT NULL,
  `requested_color` varchar(100) DEFAULT NULL,
  `requested_size` varchar(100) DEFAULT NULL,
  `original_price` decimal(10,2) DEFAULT 0.00,
  `replacement_price` decimal(10,2) DEFAULT 0.00,
  `price_difference` decimal(10,2) DEFAULT 0.00,
  `reason` text DEFAULT NULL,
  `damage_description` text DEFAULT NULL,
  `proof_images` text DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'Pending',
  `payment_status` varchar(30) DEFAULT 'None',
  `payment_proof` varchar(255) DEFAULT NULL,
  `payment_reference` varchar(100) DEFAULT NULL,
  `payment_date` datetime DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer_requests`
--

INSERT INTO `customer_requests` (`id`, `transaction_id`, `sale_code`, `customer_id`, `request_type`, `sale_item_id`, `damaged_quantity`, `product_id`, `replacement_product_id`, `requested_color`, `requested_size`, `original_price`, `replacement_price`, `price_difference`, `reason`, `damage_description`, `proof_images`, `status`, `payment_status`, `payment_proof`, `payment_reference`, `payment_date`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(1, 231, '10-21-26-008', 3, 'damage', 304, 1, 125, NULL, NULL, NULL, 0.00, 0.00, 0.00, NULL, 'Damage when open', 'uploads/damage_reports/dmg_1792519637_0_2290.jpg', 'Approved', 'None', NULL, NULL, NULL, '', 1, '2026-10-21 02:09:34', '2026-10-21 02:07:17'),
(2, 232, '10-21-26-009', 3, 'exchange', 305, 1, 133, NULL, 'Pink', '2500m', 20.00, 20.00, 0.00, 'Change needs', NULL, NULL, 'Pending', 'None', NULL, NULL, NULL, '', 1, '2026-10-21 02:11:53', '2026-10-21 02:11:15'),
(3, 233, '10-21-26-010', 3, 'exchange', 306, 1, 114, NULL, 'Blue', '2500m', 20.00, 20.00, 0.00, 'I want to change it to color blue', NULL, NULL, 'Pending', 'None', NULL, NULL, NULL, NULL, NULL, NULL, '2026-10-21 21:46:32'),
(4, 238, '10-21-26-015', 3, 'exchange', 311, 1, 133, NULL, 'Green', '2500m', 20.00, 20.00, 0.00, 'I want to change the color to Green', NULL, NULL, 'Replacement Completed', 'None', NULL, NULL, NULL, '', 1, '2026-10-21 23:59:18', '2026-10-21 23:01:08'),
(5, 238, '10-21-26-015', 3, 'exchange', 311, 1, 133, 91, 'Red', '2500m', 20.00, 20.00, 0.00, 'I want to change', NULL, NULL, 'Replacement Completed', 'None', NULL, NULL, NULL, 'Bring receipt and item in the store', 1, '2026-10-22 00:00:43', '2026-10-21 23:59:56'),
(6, 239, '10-22-26-001', 3, 'damage', 312, 1, 91, NULL, NULL, NULL, 0.00, 0.00, 0.00, NULL, 'defective', 'uploads/damage_reports/dmg_1792598693_0_6795.jpg', 'Approved', 'None', NULL, NULL, NULL, 'bring receipt and item', 1, '2026-10-22 00:06:14', '2026-10-22 00:04:53'),
(7, 240, '10-22-26-002', 3, 'exchange', 314, 1, 91, 133, 'blue', '2500m', 20.00, 20.00, 0.00, 'I want to change the threads', NULL, NULL, 'Replacement Completed', 'None', NULL, NULL, NULL, '', 1, '2026-10-22 00:16:26', '2026-10-22 00:10:31'),
(8, 241, '10-22-26-003', 3, 'exchange', 315, 1, 91, 133, 'Blue', '2500m', 20.00, 20.00, 0.00, 'Need to change to blue', NULL, NULL, 'Replacement Completed', 'None', NULL, NULL, NULL, 'Bring items and receipt to the store', 1, '2026-10-22 01:07:55', '2026-10-22 00:52:27'),
(9, 244, '10-22-26-006', 3, 'exchange', 320, 1, 133, 125, 'Maroon', '2500m', 20.00, 20.00, 0.00, 'Need to change color', NULL, NULL, 'Replacement Completed', 'None', NULL, NULL, NULL, 'bring the item and receipt', 1, '2026-10-22 01:18:26', '2026-10-22 01:17:31'),
(10, 245, '10-22-26-007', 3, 'exchange', 322, 1, 133, 125, 'Maroon', '2500m', 20.00, 20.00, 0.00, 'change', NULL, NULL, 'Replacement Completed', 'None', NULL, NULL, NULL, 'bring item and receipt', 1, '2026-10-22 01:35:26', '2026-10-22 01:33:39'),
(11, 246, '10-22-26-008', 3, 'damage', 324, 1, 91, NULL, NULL, NULL, 0.00, 0.00, 0.00, NULL, 'defective', 'uploads/damage_reports/dmg_1792604321_0_5913.jpg', 'Replacement Completed', 'None', NULL, NULL, NULL, '', 1, '2026-10-22 01:39:38', '2026-10-22 01:38:41'),
(12, 244, '10-22-26-006', 3, 'damage', 320, 1, 133, NULL, NULL, NULL, 0.00, 0.00, 0.00, NULL, 'Defective', 'uploads/damage_reports/dmg_1792604429_0_1061.jpg', 'Replacement Completed', 'None', NULL, NULL, NULL, '', 1, '2026-10-22 01:50:22', '2026-10-22 01:40:29'),
(13, 247, '10-22-26-009', 3, 'damage', 326, 1, 91, NULL, NULL, NULL, 0.00, 0.00, 0.00, NULL, 'defect', 'uploads/damage_reports/dmg_1792605085_0_9182.jpg', 'Replacement Completed', 'None', NULL, NULL, NULL, '', 1, '2026-10-22 01:51:55', '2026-10-22 01:51:25'),
(14, 249, '10-22-26-011', 3, 'exchange', 329, 1, 112, 111, '', '1/2 gallon', 130.00, 250.00, 120.00, 'Exchange size', NULL, NULL, 'Replacement Completed', 'Verified', NULL, NULL, NULL, '', 1, '2026-10-22 02:34:03', '2026-10-22 02:33:50'),
(15, 250, '10-22-26-012', 3, 'exchange', 330, 1, 112, 111, '', '1/2 gallon', 130.00, 250.00, 120.00, 'exchange size', NULL, NULL, 'Replacement Completed', 'Verified', NULL, NULL, NULL, '', 1, '2026-10-22 02:37:31', '2026-10-22 02:37:22'),
(16, 250, '10-22-26-012', 3, 'exchange', 330, 1, 112, 111, '', '1/2 gallon', 130.00, 250.00, 120.00, 'change', NULL, NULL, 'Replacement Completed', 'Pending', NULL, NULL, NULL, 'Replacement completed in-store.', 1, '2026-10-22 03:13:48', '2026-10-22 02:41:33'),
(17, 251, '10-22-26-013', 3, 'exchange', 331, 1, 112, 111, '', '1/2 gallon', 130.00, 250.00, 120.00, 'changing', NULL, NULL, 'Replacement Completed', 'Verified', NULL, 'REF-EX-71F64463', '2026-10-24 15:06:00', 'bring the item to the store along with the receipt', 1, '2026-10-24 15:06:03', '2026-10-22 03:15:07'),
(18, 252, '10-24-26-001', 3, 'exchange', 332, 1, 112, 111, '', '1/2 gallon', 130.00, 250.00, 120.00, 'Change Size. I misclicked the original oder and didn\'t notice', NULL, NULL, 'Replacement Completed', 'Verified', NULL, 'REF-EX-58348E68', '2026-10-24 14:58:44', 'Please bring the items and receipt to the store.', 1, '2026-10-24 14:58:51', '2026-10-24 14:33:08'),
(19, 253, '10-24-26-002', 3, 'exchange', 334, 1, 112, 110, '', '1 galon', 130.00, 350.00, 220.00, 'CHange', NULL, NULL, 'Replacement Completed', 'Verified', NULL, 'REF-EX-2A1571DD', '2026-10-24 15:01:44', 'Bring to the store', 1, '2026-10-24 15:02:06', '2026-10-24 15:00:44'),
(20, 254, '10-24-26-003', 3, 'exchange', 337, 1, 91, 125, 'Maroon', '2500m', 20.00, 20.00, 0.00, 'H', NULL, NULL, 'Replacement Completed', 'None', NULL, NULL, NULL, '', 1, '2026-10-24 15:07:49', '2026-10-24 15:07:21'),
(21, 255, '10-24-26-004', 3, 'damage', 338, 1, 91, NULL, NULL, NULL, 20.00, 20.00, 0.00, NULL, 'Damaged', 'uploads/damage_reports/dmg_1792827332_0_1218.jpg', 'Replacement Completed', 'None', NULL, NULL, NULL, '', 1, '2026-10-24 15:36:36', '2026-10-24 15:35:32'),
(22, 278, '11-02-26-009', 3, 'exchange', 368, NULL, 105, 105, 'Na', '1 kilo', 130.00, 130.00, 0.00, 'Change', NULL, NULL, 'Pending', 'None', NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-02 19:56:00'),
(23, 234, '10-21-26-011', 3, 'damage', 307, 1, 91, NULL, NULL, NULL, 20.00, 20.00, 0.00, NULL, 'fsfs', 'uploads/damage_reports/dmg_1793620923_0_4195.jpg', 'Pending', 'None', NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-02 20:02:03'),
(24, 306, '11-17-26-007', 3, 'exchange', 402, NULL, 91, 133, 'Blue', '2500m', 20.00, 20.00, 0.00, 'changed color', NULL, NULL, 'Approved', 'None', NULL, NULL, NULL, 'please bring', 1, '2026-11-17 21:18:52', '2026-11-17 21:18:28');

-- --------------------------------------------------------

--
-- Table structure for table `damaged_items`
--

CREATE TABLE `damaged_items` (
  `id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `item_name` varchar(255) NOT NULL,
  `original_price` decimal(10,2) NOT NULL,
  `sale_price` decimal(10,2) NOT NULL,
  `reason_damaged` text DEFAULT NULL,
  `item_condition` varchar(100) DEFAULT NULL,
  `stock` int(11) DEFAULT 1,
  `image_url` varchar(255) DEFAULT NULL,
  `status` enum('Available','Sold','Archived') DEFAULT 'Available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `source_transaction` varchar(255) DEFAULT 'Walk-in',
  `inventory_status` varchar(50) NOT NULL DEFAULT 'In Inventory',
  `category` varchar(100) DEFAULT NULL,
  `variation` varchar(100) DEFAULT NULL,
  `delivery_source` varchar(255) DEFAULT NULL,
  `replacement_product_id` int(11) DEFAULT NULL,
  `replacement_qty` int(11) DEFAULT NULL,
  `replacement_date` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `damaged_items`
--

INSERT INTO `damaged_items` (`id`, `product_id`, `item_name`, `original_price`, `sale_price`, `reason_damaged`, `item_condition`, `stock`, `image_url`, `status`, `created_at`, `source_transaction`, `inventory_status`, `category`, `variation`, `delivery_source`, `replacement_product_id`, `replacement_qty`, `replacement_date`) VALUES
(15, 97, 'Nylon', 35.00, 0.00, '', 'Returned', 1, 'uploads/products/product_1777704327_49a3989e2d8e4e1f.webp', 'Archived', '2026-07-30 08:52:42', 'Walk-in', 'In Inventory', NULL, NULL, NULL, NULL, NULL, NULL),
(16, 106, 'Needle', 90.00, 0.00, '', 'Returned', 1, 'uploads/products/product_1777705123_8cf1412cca3de6b7.jpg', 'Archived', '2026-07-30 08:54:10', 'Walk-in', 'In Inventory', NULL, NULL, NULL, NULL, NULL, NULL),
(17, 91, 'Cotton', 20.00, 0.00, 'broken thread', 'Returned', 1, 'uploads/products/product_1777702672_29d40f32e97620b3.webp', 'Available', '2026-10-08 16:31:53', '10-08-26-001', 'In Inventory', NULL, NULL, NULL, NULL, NULL, NULL),
(18, 108, 'Nipper', 25.00, 0.00, 'Rusty', 'Other', 90, 'uploads/products/product_1777705264_2ebc47bf949f2f56.jpg', 'Available', '2026-10-12 14:14:40', 'Walk-in', 'In Inventory', NULL, NULL, NULL, NULL, NULL, NULL),
(19, 112, 'Juki Oil', 130.00, 0.00, 'All 99 items have a defective seal', 'Crushed Packaging', 99, 'uploads/products/product_1777705393_3721f13d9b5ab338.jpg', 'Available', '2026-10-12 15:07:02', 'Walk-in', 'In Inventory', 'Supplies', '1 liter', '', NULL, NULL, NULL),
(20, NULL, 'Juki Oil', 0.00, 0.00, 'The newly delivered Juki Oil (Oct. 12, 2026) is still defective', 'Defective / Broken', 99, 'assets/img/cotton.png', 'Available', '2026-10-12 15:10:37', 'Walk-in', 'Not Yet in Inventory', 'Supplies', '1 Liter', '', NULL, NULL, NULL),
(21, 112, 'Juki Oil', 130.00, 0.00, '10pcs was found crushed in the inventory', 'Crushed Packaging', 9, 'uploads/products/product_1777705393_3721f13d9b5ab338.jpg', 'Available', '2026-10-12 15:23:52', 'Walk-in', 'In Inventory', 'Supplies', '1 liter', '', NULL, NULL, NULL),
(22, 108, 'Nipper', 25.00, 0.00, '1', 'Returned', 1, 'uploads/products/product_1777705264_2ebc47bf949f2f56.jpg', 'Available', '2026-10-12 18:13:27', '10-12-26-001', 'In Inventory', NULL, NULL, NULL, NULL, NULL, NULL),
(23, 109, 'Nipper', 35.00, 0.00, 'rusty', 'Returned Damaged', 1, 'uploads/products/product_1777705287_bc65e44ff653963e.jpg', 'Available', '2026-10-13 17:43:03', '10-14-26-001', 'In Inventory', 'Accessories', 'Na big', NULL, NULL, NULL, NULL),
(24, 91, 'Cotton', 20.00, 0.00, 'DEfective item', 'Defective / Broken', 1, 'uploads/products/product_1777702672_29d40f32e97620b3.webp', 'Available', '2026-10-20 15:19:24', '10-20-26-001', 'In Inventory', 'Threads', 'Red', '', NULL, NULL, NULL),
(25, 91, 'Cotton', 20.00, 0.00, 'broken', 'Returned Damaged', 1, 'uploads/products/product_1777702672_29d40f32e97620b3.webp', 'Available', '2026-10-21 16:06:50', '10-22-26-001', 'In Inventory', 'Threads', 'Red 2500m', NULL, NULL, NULL, NULL),
(26, 133, 'Cotton', 20.00, 0.00, 'defective', 'Returned Damaged', 1, 'uploads/products/product_1792434866_d49f12285e8190bb.jpg', 'Available', '2026-10-21 16:55:21', '10-22-26-004', 'In Inventory', 'Threads', 'Blue 2500m', NULL, NULL, NULL, NULL),
(27, 133, 'Cotton', 20.00, 0.00, 'Defective', 'Returned Damaged', 1, 'uploads/damage_reports/dmg_1792604429_0_1061.jpg', 'Available', '2026-10-21 17:50:22', '10-22-26-006', 'In Inventory', 'Threads', 'Blue 2500m', 'Online Customer Order', NULL, NULL, NULL),
(28, 91, 'Cotton', 20.00, 0.00, 'defect', 'Returned Damaged', 1, 'uploads/damage_reports/dmg_1792605085_0_9182.jpg', 'Available', '2026-10-21 17:51:55', '10-22-26-009', 'In Inventory', 'Threads', 'Red 2500m', 'Online Customer Order', NULL, NULL, NULL),
(29, 112, 'Juki Oil', 130.00, 0.00, 'not sealed properly, damaged', 'Returned Damaged', 1, 'uploads/products/product_1777705393_3721f13d9b5ab338.jpg', 'Available', '2026-10-21 18:24:33', '10-22-26-010', 'In Inventory', 'Supplies', '1 liter', NULL, NULL, NULL, NULL),
(30, 91, 'Cotton', 20.00, 0.00, 'Damaged', 'Returned Damaged', 1, 'uploads/damage_reports/dmg_1792827332_0_1218.jpg', 'Available', '2026-10-24 07:36:36', '10-24-26-004', 'In Inventory', 'Threads', 'Red 2500m', 'Online Customer Order', NULL, NULL, NULL),
(31, 133, 'Cotton', 20.00, 0.00, 'Damaged in the inventory checking', 'Torn / Cut', 9, 'uploads/products/product_1792434866_d49f12285e8190bb.jpg', 'Available', '2026-10-24 09:35:29', 'Walk-in', 'In Inventory', 'Threads', 'Blue / 2500m', '', NULL, NULL, NULL),
(32, 125, 'Cotton', 20.00, 0.00, 'Damaged in the inventory checking', 'Torn / Cut', 8, 'uploads/products/product_1785571548_d4a8a31471b3c3d8.webp', 'Available', '2026-10-24 09:35:29', 'Walk-in', 'In Inventory', 'Threads', 'Maroon / 2500m', '', NULL, NULL, NULL),
(33, 145, 'Cotton', 0.00, 0.00, 'Item is damaged when open the box delivery from the supplier', 'Torn / Cut', 1, 'assets/img/cotton.png', 'Available', '2026-10-24 09:37:12', 'Walk-in', 'Not Yet in Inventory', 'Threads', 'Celadon / 2500m', '', NULL, NULL, NULL),
(34, 145, 'Cotton', 0.00, 0.00, 'Item is damaged when open the box delivery from the supplier', 'Torn / Cut', 1, 'assets/img/cotton.png', 'Available', '2026-10-24 09:37:12', 'Walk-in', 'Not Yet in Inventory', 'Threads', 'Gray / 2500m', '', NULL, NULL, NULL),
(35, 91, 'Cotton', 20.00, 0.00, 'damaged', 'Returned Damaged', 1, 'uploads/products/product_1777702672_29d40f32e97620b3.webp', 'Available', '2026-10-24 09:42:14', '10-24-26-006', 'In Inventory', 'Threads', 'Red 2500m', NULL, NULL, NULL, NULL),
(36, 111, 'Juki Oil', 250.00, 0.00, 'Damage bottle', 'Returned Damaged', 1, 'uploads/products/product_1777705371_8230f0bfa3863ff5.jpg', 'Available', '2026-10-31 12:18:23', '10-31-26-002', 'In Inventory', 'Supplies', '1/2 gallon', NULL, 111, 1, '2026-10-31 20:18:23'),
(37, 106, 'Needle', 90.00, 0.00, 'Torn / Cut', 'Torn / Cut', 7, 'uploads/products/product_1777705123_8cf1412cca3de6b7.jpg', 'Available', '2026-11-10 16:59:34', 'Walk-in', 'In Inventory', 'Accessories', 'Original / pack', '', NULL, NULL, NULL),
(38, 107, 'Needle', 30.00, 0.00, 'Slight Stain', 'Slight Stain', 3, 'uploads/products/product_1777705169_e0f363f26d8c3858.jpg', 'Available', '2026-11-10 16:59:34', 'Walk-in', 'In Inventory', 'Accessories', 'Local / pack', '', NULL, NULL, NULL),
(39, 105, 'Zipper', 130.00, 0.00, 'Broken', 'Defective / Broken', 10, 'uploads/products/product_1777705032_bec70a1471eb5b7b.webp', 'Available', '2026-11-14 15:17:37', 'Walk-in', 'In Inventory', 'Accessories', 'Na / 1 kilo', '', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `faqs`
--

CREATE TABLE `faqs` (
  `id` int(11) NOT NULL,
  `question` varchar(255) NOT NULL,
  `answer` text NOT NULL,
  `icon` varchar(50) DEFAULT 'help',
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `faqs`
--

INSERT INTO `faqs` (`id`, `question`, `answer`, `icon`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'How do I place an order for custom apparel?', 'Simply click the <button type=\"button\" onclick=\"openAuthModal(\'login\')\" class=\"text-primary font-bold underline\">Buy Now</button> button to sign in or create your customer account. Once logged in, browse our product catalog, choose your customized options, and submit your order easily.', 'shopping_cart', 1, 1, '2026-09-23 17:04:01', '2026-09-23 17:04:01'),
(2, 'What payment options do you accept?', 'For walk-in customers, we accept both cash and Gcash.\r\nFor online customers, strictly Gcash payment.', 'payments', 2, 1, '2026-09-23 17:04:01', '2026-09-28 16:58:51'),
(3, 'How can I track my order status?', 'Log in to your account and open your Customer Dashboard to view live updates on your order from Pending to Completed.', 'search', 3, 1, '2026-09-23 17:04:01', '2026-09-23 17:04:01');

-- --------------------------------------------------------

--
-- Table structure for table `inventory_options`
--

CREATE TABLE `inventory_options` (
  `id` int(11) NOT NULL,
  `option_type` varchar(50) NOT NULL,
  `option_value` varchar(100) NOT NULL,
  `category_name` varchar(100) DEFAULT 'All Categories',
  `item_type` varchar(100) DEFAULT 'All',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventory_options`
--

INSERT INTO `inventory_options` (`id`, `option_type`, `option_value`, `category_name`, `item_type`, `created_at`) VALUES
(1, 'type', 'Cotton', 'Threads', 'Threads', '2026-09-13 14:22:29'),
(2, 'type', 'Polyester', 'Threads', 'Threads', '2026-09-13 14:22:29'),
(3, 'type', 'Nylon', 'Threads', 'Threads', '2026-09-13 14:22:29'),
(4, 'type', 'Denim/Jeans', 'Threads', 'Threads', '2026-09-13 14:22:29'),
(5, 'type', 'Shoe Thread', 'Threads', 'Threads', '2026-09-13 14:22:29'),
(6, 'type', 'Zipper', 'Accessories', 'Zipper', '2026-09-13 14:22:29'),
(7, 'type', 'Needle', 'Accessories', 'Needle', '2026-09-13 14:22:29'),
(8, 'type', 'Nipper', 'Accessories', 'Nipper', '2026-09-13 14:22:29'),
(9, 'type', 'Juki Oil', 'Supplies', 'Juki Oil', '2026-09-13 14:22:29'),
(10, 'color', 'Local', 'Accessories', 'Needle', '2026-09-13 14:22:29'),
(11, 'color', 'Original', 'Accessories', 'Needle', '2026-09-13 14:22:29'),
(12, 'color', 'Black', 'Threads', 'Threads', '2026-09-13 14:22:29'),
(13, 'color', 'White', 'Threads', 'Threads', '2026-09-13 14:22:29'),
(14, 'color', 'Red', 'Threads', 'Threads', '2026-09-13 14:22:29'),
(15, 'color', 'Pink', 'Threads', 'Threads', '2026-09-13 14:22:29'),
(16, 'color', 'Yellow', 'Threads', 'Threads', '2026-09-13 14:22:29'),
(17, 'color', 'Blue', 'Threads', 'Threads', '2026-09-13 14:22:29'),
(18, 'color', 'Green', 'Threads', 'Threads', '2026-09-13 14:22:29'),
(19, 'color', 'Orange', 'Threads', 'Threads', '2026-09-13 14:22:29'),
(20, 'color', 'Maroon', 'Threads', 'Threads', '2026-09-13 14:22:29'),
(21, 'color', 'Rainbow', 'Threads', 'Threads', '2026-09-13 14:22:29'),
(22, 'color', 'Colored', 'Threads', 'Threads', '2026-09-13 14:22:29'),
(23, 'color', 'Light', 'Threads', 'Threads', '2026-09-13 14:22:29'),
(24, 'color', 'Silver', 'Threads', 'Threads', '2026-09-13 14:22:29'),
(25, 'color', 'N/A', 'All Categories', 'All', '2026-09-13 14:22:29'),
(26, 'size', '2500m', 'Threads', 'Threads', '2026-09-13 14:22:29'),
(27, 'size', '3500m', 'Threads', 'Threads', '2026-09-13 14:22:29'),
(28, 'size', '5000m', 'Threads', 'Threads', '2026-09-13 14:22:29'),
(29, 'size', 'Jumbo', 'Threads', 'Cotton', '2026-09-13 14:22:29'),
(30, 'size', 'Jumbo', 'Threads', 'Polyester', '2026-09-13 14:22:29'),
(31, 'size', 'Ticket-120', 'Threads', 'Threads', '2026-09-13 14:22:29'),
(32, 'size', 'Ticket-50', 'Threads', 'Threads', '2026-09-13 14:22:29'),
(33, 'size', 'Ticket-30', 'Threads', 'Threads', '2026-09-13 14:22:29'),
(34, 'size', 'Small', 'Accessories', 'Nipper', '2026-09-13 14:22:29'),
(35, 'size', 'Medium', 'Accessories', 'Nipper', '2026-09-13 14:22:29'),
(36, 'size', 'Big', 'Accessories', 'Nipper', '2026-09-13 14:22:29'),
(37, 'size', 'Pack', 'Accessories', 'Needle', '2026-09-13 14:22:29'),
(38, 'size', '1 Kilo', 'Accessories', 'Zipper', '2026-09-13 14:22:29'),
(39, 'size', 'Kilo', 'Accessories', 'Zipper', '2026-09-13 14:22:29'),
(40, 'size', '1 Gallon', 'Supplies', 'Juki Oil', '2026-09-13 14:22:29'),
(41, 'size', '1/2 Gallon', 'Supplies', 'Juki Oil', '2026-09-13 14:22:29'),
(42, 'size', '1 Liter', 'Supplies', 'Juki Oil', '2026-09-13 14:22:29'),
(43, 'size', '1/2 Liter', 'Supplies', 'Juki Oil', '2026-09-13 14:22:29'),
(44, 'size', 'N/A', 'All Categories', 'All', '2026-09-13 14:22:29');

-- --------------------------------------------------------

--
-- Table structure for table `password_history`
--

CREATE TABLE `password_history` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `password_history`
--

INSERT INTO `password_history` (`id`, `user_id`, `password_hash`, `created_at`) VALUES
(1, 49, '$2y$10$E6FyMWjXvTtIYwQGxkEuL..mhimLEPbIUURio2eOWn8S4dN8BMSqe', '2026-11-11 02:55:28'),
(2, 49, '$2y$10$utpFvLuYQor2PxN5QZrFlu4SEwilnaGAtPU1OVaioxOewkErd5gmi', '2026-11-11 03:12:08');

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
  `max_stock` int(11) DEFAULT 100,
  `reorder_level` int(11) NOT NULL DEFAULT 10,
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `archive_reason` varchar(120) DEFAULT NULL,
  `archived_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `product_type` varchar(100) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `product_id_code`, `item_code`, `sku`, `name`, `category`, `color`, `size`, `details`, `image_url`, `price`, `cost_price`, `stock_quantity`, `max_stock`, `reorder_level`, `is_archived`, `archive_reason`, `archived_at`, `created_at`, `updated_at`, `product_type`) VALUES
(91, 'PROD-001', '001', 'SKU-A068B0CB', 'Cotton', 'Threads', 'Red', '2500m', '', 'uploads/products/product_1794670540_3ae8a6b4c4315ce5.jpg', 20.00, 10.00, 22, 100, 10, 0, NULL, NULL, '2026-05-02 06:17:52', '2026-11-18 17:20:29', ''),
(92, 'PROD-002', '002', 'SKU-B59BB1B2', 'Cotton', 'Threads', 'Pink', '3500m', '', 'uploads/products/product_1794669863_c7337559f3802917.jpg', 30.00, 5.00, 100, 100, 10, 0, NULL, NULL, '2026-05-02 06:18:46', '2026-11-14 15:24:23', ''),
(93, 'PROD-003', '003', 'SKU-90B1D6E8', 'Cotton', 'Threads', 'Yellow', '5000m', '', 'uploads/products/product_1794670500_4f9a94c6c9936028.jpg', 35.00, 5.00, 80, 100, 10, 0, NULL, NULL, '2026-05-02 06:20:02', '2026-11-17 12:27:28', ''),
(94, 'PROD-004', '004', 'SKU-58C4C71A', 'Cotton', 'Threads', 'Black', 'Jumbo', '', 'uploads/products/product_1794670118_3b6ddbaf1170022b.jpg', 130.00, 10.00, 100, 100, 10, 0, NULL, NULL, '2026-05-02 06:21:37', '2026-11-14 15:28:38', ''),
(95, 'PROD-005', '005', 'SKU-D50195EE', 'Cotton', 'Threads', 'White', 'Jumbo', '', 'uploads/products/product_1794670567_4daae8ac5a50dfc6.jpg', 130.00, 10.00, 100, 100, 10, 0, NULL, NULL, '2026-05-02 06:22:38', '2026-11-14 15:36:07', ''),
(97, 'PROD-007', '007', 'SKU-510C171B', 'Nylon', 'Threads', 'Black', '2500m', '', 'uploads/products/product_1794669938_48173bc98ba427c0.jpg', 35.00, 20.00, 100, 100, 10, 0, NULL, NULL, '2026-05-02 06:45:27', '2026-11-14 15:25:38', ''),
(98, 'PROD-008', '008', 'SKU-9C5C342E', 'Nylon', 'Threads', 'Black', '3500m', '', 'uploads/products/product_1794669949_0cf0aa077090179b.jpg', 58.00, 20.00, 41, 100, 10, 0, NULL, NULL, '2026-05-02 06:46:30', '2026-11-17 11:50:28', ''),
(99, 'PROD-009', '009', 'SKU-C8BBF98D', 'Nylon', 'Threads', 'Black', '5000m', '', 'uploads/products/product_1794669962_c4835e6e551ba477.jpg', 65.00, 20.00, 0, 100, 10, 0, NULL, NULL, '2026-05-02 06:46:56', '2026-11-17 11:29:22', ''),
(100, 'PROD-010', '010', 'SKU-5EA4E668', 'Nylon', 'Threads', 'White', '2500m', '', 'uploads/products/product_1794669999_38e96d23efa3997e.jpg', 35.00, 20.00, 100, 100, 10, 0, NULL, NULL, '2026-05-02 06:47:48', '2026-11-14 15:26:39', ''),
(101, 'PROD-011', '011', 'SKU-A6CB049C', 'Nylon', 'Threads', 'White', '3500m', '', 'uploads/products/product_1794669988_2a04754bd959ba46.jpg', 58.00, 20.00, 20, 100, 10, 0, NULL, NULL, '2026-05-02 06:48:08', '2026-11-17 11:50:28', ''),
(102, 'PROD-012', '012', 'SKU-FFC9767F', 'Nylon', 'Threads', 'White', '5000m', '', 'uploads/products/product_1794670013_9a747b7974ad2c28.jpg', 65.00, 20.00, 100, 100, 10, 0, NULL, NULL, '2026-05-02 06:48:23', '2026-11-14 15:26:53', ''),
(103, 'PROD-013', '013', 'SKU-469AC15A', 'Nylon', 'Threads', 'Blue', '2500m', '', 'uploads/products/product_1794670025_8071e0576bda7c6f.jpg', 38.00, 20.00, 100, 100, 10, 0, NULL, NULL, '2026-05-02 06:50:10', '2026-11-14 15:27:05', ''),
(104, 'PROD-014', '014', 'SKU-43EF6802', 'Nylon', 'Threads', 'Pink', '3500m', '', 'uploads/products/product_1794670047_4591a990c3a72723.jpg', 45.00, 20.00, 100, 100, 10, 0, NULL, NULL, '2026-05-02 06:50:34', '2026-11-14 15:27:27', ''),
(105, 'PROD-015', '015', 'SKU-7E120237', 'Zipper', 'Accessories', 'Na', '1 kilo', '', 'uploads/products/product_1777705032_bec70a1471eb5b7b.webp', 130.00, 10.00, 90, 100, 10, 0, NULL, NULL, '2026-05-02 06:57:12', '2026-11-14 15:17:37', ''),
(106, 'PROD-016', '016', 'SKU-D4C65403', 'Needle', 'Accessories', 'Original', 'Pack', '', 'uploads/products/product_1794989820_20aa4ce076c0c10c.jpg', 90.00, 25.00, 100, 100, 10, 0, NULL, NULL, '2026-05-02 06:58:43', '2026-11-18 08:17:00', ''),
(107, 'PROD-017', '017', 'SKU-36271FE8', 'Needle', 'Accessories', 'Local', 'Pack', '', 'uploads/products/product_1777705169_e0f363f26d8c3858.jpg', 30.00, 25.00, 20, 100, 10, 0, NULL, NULL, '2026-05-02 06:59:29', '2026-11-17 11:25:11', ''),
(108, 'PROD-018', '018', 'SKU-5688DD8D', 'Nipper', 'Accessories', 'Na', 'Small', '', 'uploads/products/product_1794671649_20691656eaca01d7.jpg', 25.00, 10.00, 99, 100, 10, 0, NULL, NULL, '2026-05-02 07:01:04', '2026-11-14 15:54:09', ''),
(109, 'PROD-019', '019', 'SKU-F81AF468', 'Nipper', 'Accessories', 'Na', 'Big', '', 'uploads/products/product_1794671669_0d4d48bfd7e57d32.jpg', 35.00, 10.00, 99, 100, 10, 0, NULL, NULL, '2026-05-02 07:01:27', '2026-11-14 15:54:29', ''),
(110, 'PROD-020', '020', 'SKU-06CBECB9', 'Juki Oil', 'Supplies', 'N/a', '1 Gallon', '', 'uploads/products/product_1794671097_b42134031d69fe31.jpg', 350.00, 50.00, 99, 100, 10, 0, NULL, NULL, '2026-05-02 07:02:23', '2026-11-18 17:19:07', ''),
(111, 'PROD-021', '021', 'SKU-A7F2C482', 'Juki Oil', 'Supplies', 'N/a', '1/2 Gallon', '', 'uploads/products/product_1794671172_55d05b391a45f7f1.jpg', 250.00, 35.00, 100, 100, 10, 0, NULL, NULL, '2026-05-02 07:02:51', '2026-11-14 15:46:12', ''),
(112, 'PROD-022', '022', 'SKU-A6CAE584', 'Juki Oil', 'Supplies', 'N/A', '1 liter', '', 'uploads/products/product_1794671215_d728d67433f562e2.jpg', 130.00, 25.00, 100, 100, 10, 0, NULL, NULL, '2026-05-02 07:03:13', '2026-11-14 15:46:55', ''),
(113, 'PROD-023', '023', 'SKU-2C6B3E79', 'Juki Oil', 'Supplies', 'N/A', '1/2 liter', '', 'uploads/products/product_1794671242_0fcf9553aa0d9293.jpg', 85.00, 25.00, 100, 100, 10, 0, NULL, NULL, '2026-05-02 07:03:40', '2026-11-14 15:47:22', ''),
(114, 'PROD-024', '024', 'SKU-C67998BF', 'Polyester', 'Threads', 'Green', '2500m', '', 'uploads/products/product_1794670771_466260eb041bd2f3.jpg', 58.00, 20.00, 95, 100, 10, 0, NULL, NULL, '2026-05-02 07:28:02', '2026-11-14 15:39:31', ''),
(115, 'PROD-025', '025', 'SKU-A99D3B8E', 'Polyester', 'Threads', 'Red', '3500m', '', 'uploads/products/product_1794670739_50a696e98dfe5ac2.jpg', 58.00, 20.00, 95, 100, 10, 0, NULL, NULL, '2026-05-02 07:28:35', '2026-11-14 15:38:59', ''),
(116, 'PROD-026', '026', 'SKU-B1046F6F', 'Polyester', 'Threads', 'Orange', '5000m', '', 'uploads/products/product_1794670806_76b0bd532f89873e.jpg', 58.00, 20.00, 95, 100, 10, 0, NULL, NULL, '2026-05-02 07:29:00', '2026-11-14 15:40:06', ''),
(117, 'PROD-027', '027', 'SKU-6A114C02', 'Polyester', 'Threads', 'White', 'Jumbo', '', 'uploads/products/product_1794669841_e1c0a7b9b9a7092f.jpg', 58.00, 20.00, 100, 100, 10, 0, NULL, NULL, '2026-05-02 07:29:25', '2026-11-14 15:24:01', ''),
(118, 'PROD-028', '028', 'SKU-BB8D3347', 'Polyester', 'Threads', 'Black', 'Jumbo', '', 'uploads/products/product_1794670889_672044b4785a73c6.jpg', 58.00, 20.00, 100, 100, 10, 0, NULL, NULL, '2026-05-02 07:29:49', '2026-11-14 15:41:29', ''),
(127, 'PROD-032', '032', 'SKU-E82DEAF6', 'Cotton', 'Threads', 'Orange', '2500m', '', 'uploads/products/product_1794669882_2f068a39c5ec5976.jpg', 58.00, 0.00, 100, 100, 10, 0, NULL, NULL, '2026-09-17 14:45:12', '2026-11-14 15:24:42', ''),
(129, 'PROD-00033', '034', 'SKU-7D44CE60', 'Hotdog', 'Accessories', 'Black', '1 Kilo', '', '', 58.00, 0.00, 100, 100, 10, 1, 'Discontinued', '2026-09-19 23:35:21', '2026-09-19 15:34:17', '2026-11-14 14:04:57', ''),
(130, 'PROD-034', '035', 'SKU-B3DA6AA3', 'Cotton', 'Accessories', 'Black', 'ryuftfutigugyi', '', '', 58.00, 0.00, 100, 100, 10, 1, 'Discontinued', '2026-09-22 16:12:32', '2026-09-22 08:11:49', '2026-11-14 14:04:57', ''),
(132, 'PROD-036', '037', 'SKU-89130DEF', 'Cotton', 'Threads', 'Violet', '2500m', '', '', 20.00, 0.00, 100, 100, 10, 1, 'Discontinued', '2026-10-20 02:33:43', '2026-10-13 18:29:17', '2026-11-14 14:04:57', ''),
(133, 'PROD-037', '038', 'SKU-AECB909D', 'Cotton', 'Threads', 'Blue', '2500m', '', 'uploads/products/product_1794670618_8ff2f8aec37a3188.jpg', 20.00, 0.00, 98, 100, 10, 0, NULL, NULL, '2026-10-19 18:34:26', '2026-11-17 12:29:49', ''),
(142, 'PROD-046', '047', 'SKU-CE1AC2B3', 'Cotton', 'Threads', 'White', '2500m', '', '', 20.00, 0.00, 100, 100, 10, 1, 'Discontinued', '2026-10-24 16:50:17', '2026-10-24 08:49:34', '2026-11-14 14:04:57', ''),
(146, 'PROD-050', '051', 'SKU-A6536C20', 'Cotton', 'Threads', 'Purple', '2500m', '', 'uploads/products/product_1794670636_a1f3c2ef81e41c4d.jpg', 20.00, 0.00, 100, 100, 10, 0, NULL, NULL, '2026-11-05 11:34:35', '2026-11-14 15:37:16', ''),
(147, 'PROD-051', '052', 'SKU-A37936DD', 'Zipper', 'Accessories', 'N/A', 'Big', '', 'uploads/products/product_1794916883_190178832fb9b07f.jpg', 10.00, 5.00, 100, 100, 10, 0, NULL, NULL, '2026-11-17 12:01:23', '2026-11-17 12:02:05', '');

-- --------------------------------------------------------

--
-- Table structure for table `restocking_history`
--

CREATE TABLE `restocking_history` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `previous_stock` int(11) NOT NULL,
  `quantity_added` int(11) NOT NULL,
  `updated_stock` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `user_type` varchar(50) NOT NULL DEFAULT 'admin',
  `recorded_by` varchar(120) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `restocking_history`
--

INSERT INTO `restocking_history` (`id`, `product_id`, `previous_stock`, `quantity_added`, `updated_stock`, `user_id`, `user_type`, `recorded_by`, `notes`, `created_at`) VALUES
(1, 133, 40, 50, 90, 1, 'admin', 'Renz Cruz Pogio', 'Single Restock', '2026-10-31 21:39:59'),
(2, 127, 50, 100, 150, 1, 'admin', 'Renz Cruz Pogio', 'Single Restock', '2026-10-31 21:41:06'),
(3, 127, 150, 100, 250, 1, 'admin', 'Renz Cruz Pogio', 'Single Restock', '2026-10-31 21:41:06'),
(4, 143, 45, 125, 170, 1, 'admin', 'Renz Cruz Pogio', 'Single Restock', '2026-10-31 22:07:25'),
(5, 143, 170, 125, 295, 1, 'admin', 'Renz Cruz Pogio', 'Single Restock', '2026-10-31 22:07:25'),
(6, 97, 6, 100, 106, 1, 'admin', 'Renz Cruz Pogio', 'Single Restock', '2026-10-31 22:27:19'),
(7, 100, 50, 100, 150, 1, 'admin', 'Renz Cruz Pogio', 'Bulk Restock', '2026-10-31 22:28:58'),
(8, 131, 1, 99, 100, 1, 'admin', 'Renz Cruz Pogio', 'Bulk Restock', '2026-10-31 22:28:58'),
(9, 141, 0, 50, 50, 49, 'staff', 'Kimi A Antonelli', 'Staff Restock', '2026-11-01 00:16:05'),
(10, 92, 5, 100, 105, 1, 'admin', 'Renz Cruz Pogio', 'Bulk Restock', '2026-11-12 00:18:07'),
(11, 91, 0, 1, 1, 1, 'admin', 'Renz Cruz Pogio', 'Bulk Restock', '2026-11-15 03:56:12'),
(12, 91, 0, 100, 100, 1, 'admin', 'Renz Cruz Pogio', 'Bulk Restock', '2026-11-15 03:57:34'),
(13, 147, 0, 100, 100, 1, 'admin', 'Renz Cruz Pogio', 'Single Restock', '2026-11-17 20:02:05');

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
  `sale_date` datetime NOT NULL,
  `selected_color` varchar(100) DEFAULT '',
  `selected_size` varchar(100) DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`id`, `sale_code`, `product_id`, `customer_id`, `customer_name`, `quantity`, `unit_price`, `total_amount`, `payment_method`, `status`, `sale_date`, `selected_color`, `selected_size`) VALUES
(166, '05-13-26-001', 98, NULL, 'Walk-in', 1, 58.00, 58.00, 'Cash', 'Completed', '2026-05-13 08:25:53', '', ''),
(167, '05-13-2026-002', 91, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Completed', '2026-05-13 08:33:32', '', ''),
(168, '05-14-26-001', 92, NULL, 'Walk-in Customer', 1, 30.00, 30.00, 'Cash', 'Completed', '2026-05-14 20:37:34', '', ''),
(169, '05-15-26-001', 91, NULL, 'Walk-in', 199, 20.00, 3980.00, 'Cash', 'Completed', '2026-05-15 13:07:17', '', ''),
(170, '07-03-2026-001', 92, 3, 'Customer', 1, 30.00, 30.00, 'GCash', 'Rejected', '2026-07-03 07:22:34', '', ''),
(171, '07-04-2026-001', 92, NULL, 'Mario', 199, 30.00, 5970.00, 'GCash', 'Completed', '2026-07-04 09:11:02', '', ''),
(172, '07-08-2026-001', 94, 3, 'Customer', 1, 130.00, 130.00, 'GCash', 'Rejected', '2026-07-08 15:08:53', '', ''),
(173, '07-17-26-001', 106, NULL, 'Walk-in', 60, 90.00, 5400.00, 'Cash', 'Completed', '2026-07-17 15:24:49', '', ''),
(174, '07-17-26-002', 98, NULL, 'Walk-in', 26, 58.00, 1508.00, 'Cash', 'Completed', '2026-07-17 18:54:26', '', ''),
(175, '07-18-26-001', 106, NULL, 'Walk-in', 2, 90.00, 180.00, 'Cash', 'Completed', '2026-07-18 21:25:17', '', ''),
(176, '07-18-2026-002', 106, 3, 'Customer', 10, 90.00, 900.00, 'GCash', 'Completed', '2026-07-18 22:13:35', '', ''),
(177, '07-18-26-003', 103, NULL, 'Walk-in Customer', 5, 38.00, 190.00, 'Cash', 'Completed', '2026-07-18 23:00:47', '', ''),
(178, '07-18-26-003', 105, NULL, 'Walk-in Customer', 2, 130.00, 260.00, 'Cash', 'Completed', '2026-07-18 23:00:47', '', ''),
(179, '07-19-26-001', 106, NULL, 'Walk-in Customer', 1, 90.00, 90.00, 'Cash', 'Completed', '2026-07-19 23:28:10', '', ''),
(180, '07-19-26-002', 91, NULL, 'Walk-in', 1, 20.00, 20.00, 'Cash', 'Completed', '2026-07-19 23:32:31', '', ''),
(181, '07-26-26-001', 97, NULL, 'Walk-in Customer', 1, 35.00, 35.00, 'Cash', 'Completed', '2026-07-26 22:37:11', '', ''),
(182, '07-31-26-001', 97, NULL, 'Walk-in', 1, 35.00, 35.00, 'Cash', 'Completed', '2026-07-31 10:21:47', '', ''),
(183, '07-31-26-002', 97, NULL, 'Walk-in', 1, 35.00, 35.00, 'Cash', 'Completed', '2026-07-31 10:31:22', '', ''),
(184, '08-01-26-001', 91, NULL, 'Walk-in', 49, 20.00, 980.00, 'Cash', 'Refunded', '2026-08-01 16:12:00', '', ''),
(186, '08-05-26-001', 97, NULL, 'Walk-in', 190, 35.00, 6650.00, 'Cash', 'Completed', '2026-08-05 17:29:18', '', ''),
(187, '08-05-26-002', 103, NULL, 'Walk-in', 150, 38.00, 5700.00, 'Cash', 'Completed', '2026-08-05 17:30:07', '', ''),
(188, '08-05-26-003', 100, NULL, 'Walk-in', 150, 35.00, 5250.00, 'Cash', 'Completed', '2026-08-05 17:46:14', '', ''),
(189, '09-14-26-001', 91, NULL, 'Walk-in', 1, 20.00, 20.00, 'Cash', 'Completed', '2026-09-14 22:05:23', '', ''),
(190, '09-14-26-002', 91, NULL, 'Walk-in', 1, 20.00, 20.00, 'Cash', 'Completed', '2026-09-14 22:12:21', '', ''),
(191, '09-14-26-003', 91, NULL, 'Walk-in', 1, 20.00, 20.00, 'Cash', 'Completed', '2026-09-14 22:29:24', '', ''),
(192, '09-14-26-003', 106, NULL, 'Walk-in', 1, 90.00, 90.00, 'Cash', 'Completed', '2026-09-14 22:29:24', '', ''),
(193, '09-14-26-003', 105, NULL, 'Walk-in', 1, 130.00, 130.00, 'Cash', 'Completed', '2026-09-14 22:29:24', '', ''),
(194, '09-14-26-003', 110, NULL, 'Walk-in', 1, 350.00, 350.00, 'Cash', 'Completed', '2026-09-14 22:29:24', '', ''),
(195, '09-15-26-001', 91, NULL, 'Walk-in', 1, 20.00, 20.00, 'Cash', 'Completed', '2026-09-15 21:57:12', '', ''),
(196, '09-16-26-001', 91, NULL, 'Walk-in', 1, 20.00, 20.00, 'Cash', 'Completed', '2026-09-16 23:09:28', '', ''),
(197, '09-19-2026-001', 91, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Completed', '2026-09-19 23:16:43', '', ''),
(198, '09-19-2026-002', 91, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Completed', '2026-09-19 23:22:12', '', ''),
(199, '09-19-2026-001', 92, 3, 'Customer', 14, 30.00, 420.00, 'GCash', 'Completed', '2026-09-20 01:32:31', '', ''),
(200, '09-22-2026-001', 101, 3, 'Customer', 3, 58.00, 174.00, 'GCash', 'Refunded', '2026-09-22 17:21:27', '', ''),
(201, '09-22-2026-002', 91, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Rejected', '2026-09-22 17:22:30', '', ''),
(202, '09-22-2026-003', 91, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Completed', '2026-09-22 17:33:21', '', ''),
(203, '09-22-2026-004', 91, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Rejected', '2026-09-22 17:40:02', '', ''),
(204, '09-22-2026-005', 93, 3, 'Customer', 1, 35.00, 35.00, 'GCash', 'Refunded', '2026-09-22 17:41:58', '', ''),
(205, '09-23-26-001', 107, NULL, 'Walk-in', 2, 30.00, 60.00, 'Cash', 'Completed', '2026-09-24 01:13:49', '', ''),
(206, '09-24-2026-002', 110, 36, 'Gojo Satoru', 1, 350.00, 350.00, 'GCash', 'Completed', '2026-09-24 21:10:20', '', ''),
(207, '09-24-2026-002', 108, 36, 'Gojo Satoru', 1, 25.00, 25.00, 'GCash', 'Completed', '2026-09-24 21:10:20', '', ''),
(208, '09-24-2026-002', 109, 36, 'Gojo Satoru', 1, 35.00, 35.00, 'GCash', 'Completed', '2026-09-24 21:10:20', '', ''),
(209, '09-24-2026-002', 105, 36, 'Gojo Satoru', 1, 130.00, 130.00, 'GCash', 'Completed', '2026-09-24 21:10:20', '', ''),
(210, '09-24-2026-002', 106, 36, 'Gojo Satoru', 1, 90.00, 90.00, 'GCash', 'Completed', '2026-09-24 21:10:20', '', ''),
(211, '09-24-2026-002', 99, 36, 'Gojo Satoru', 10, 65.00, 650.00, 'GCash', 'Completed', '2026-09-24 21:10:20', '', ''),
(212, '09-24-2026-003', 91, 36, 'Gojo Satoru', 1, 20.00, 20.00, 'GCash', 'Completed', '2026-09-24 21:16:16', '', ''),
(213, '09-24-2026-004', 111, 36, 'Gojo Satoru', 1, 250.00, 250.00, 'GCash', 'Completed', '2026-09-24 21:28:30', '', ''),
(214, '09-24-2026-005', 108, 36, 'Gojo Satoru', 9, 25.00, 225.00, 'GCash', 'Completed', '2026-09-24 21:32:39', '', ''),
(215, '09-24-2026-006', 103, 36, 'Gojo Satoru', 6, 38.00, 228.00, 'GCash', 'Completed', '2026-09-24 21:52:07', '', ''),
(216, '09-24-2026-007', 115, 36, 'Gojo Satoru', 1, 30.00, 30.00, 'GCash', 'Completed', '2026-09-24 21:56:35', '', ''),
(217, '09-24-2026-001', 92, 3, 'Customer', 1, 30.00, 30.00, 'GCash', 'Completed', '2026-09-25 00:27:47', '', ''),
(218, '09-24-2026-002', 106, 3, 'Customer', 1, 90.00, 90.00, 'GCash', 'Completed', '2026-09-25 00:39:44', '', ''),
(219, '10-01-26-001', 109, NULL, 'Walk-in Customer', 1, 35.00, 35.00, 'Cash', 'Completed', '2026-10-01 22:31:04', '', ''),
(220, '10-01-26-002', 115, NULL, 'Walk-in Customer', 2, 30.00, 60.00, 'Cash', 'Completed', '2026-10-01 23:13:27', '', ''),
(221, '10-01-26-002', 116, NULL, 'Walk-in Customer', 1, 35.00, 35.00, 'Cash', 'Completed', '2026-10-01 23:13:27', '', ''),
(222, '10-01-26-002', 117, NULL, 'Walk-in Customer', 1, 130.00, 130.00, 'Cash', 'Completed', '2026-10-01 23:13:27', '', ''),
(223, '10-01-26-003', 92, NULL, 'Walk-in Customer', 1, 30.00, 30.00, 'Cash', 'Completed', '2026-10-01 23:19:59', '', ''),
(224, '10-01-26-003', 93, NULL, 'Walk-in Customer', 1, 35.00, 35.00, 'Cash', 'Completed', '2026-10-01 23:19:59', '', ''),
(225, '10-01-26-004', 99, NULL, 'Walk-in Customer', 1, 65.00, 65.00, 'Cash', 'Completed', '2026-10-01 23:21:35', '', ''),
(226, '10-01-26-004', 98, NULL, 'Walk-in Customer', 1, 58.00, 58.00, 'Cash', 'Completed', '2026-10-01 23:21:35', '', ''),
(227, '10-01-26-005', 109, NULL, 'Walk-in', 1, 35.00, 35.00, 'Cash', 'Completed', '2026-10-01 23:22:54', '', ''),
(228, '10-06-2026-001', 105, 3, 'Customer', 1, 130.00, 130.00, 'GCash', 'Completed', '2026-10-06 23:29:04', '', ''),
(229, '10-06-2026-001', 105, 3, 'Customer', 1, 130.00, 130.00, 'GCash', 'Completed', '2026-10-07 01:16:53', '', ''),
(230, '10-07-2026-002', 91, 52, 'Dennis Park', 1, 20.00, 20.00, 'GCash', 'Completed', '2026-10-07 23:56:23', '', ''),
(231, '10-07-2026-001', 91, 52, 'Dennis Park', 1, 20.00, 20.00, 'GCash', 'Completed', '2026-10-08 00:02:52', '', ''),
(232, '10-07-2026-002', 91, 52, 'Dennis Park', 1, 20.00, 20.00, 'GCash', 'Completed', '2026-10-08 00:13:44', '', ''),
(233, '10-08-26-001', 91, NULL, 'Walk-in', 1, 20.00, 20.00, 'Cash', 'Completed', '2026-10-09 00:30:00', '', ''),
(234, '10-09-2026-002', 91, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Rejected', '2026-10-09 23:36:58', '', ''),
(235, '10-09-2026-003', 91, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Rejected', '2026-10-09 23:41:13', '', ''),
(236, '10-12-2026-001', 91, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Completed', '2026-10-12 13:00:36', '', ''),
(237, '10-12-26-002', 109, NULL, 'Walk-in', 1, 35.00, 35.00, 'Cash', 'Completed', '2026-10-12 22:03:27', '', ''),
(238, '10-12-26-003', 109, NULL, 'Walk-in', 1, 35.00, 35.00, 'Cash', 'Completed', '2026-10-12 22:10:18', '', ''),
(239, '10-12-26-004', 112, NULL, 'Walk-in', 1, 130.00, 130.00, 'Cash', 'Completed', '2026-10-12 22:13:10', '', ''),
(240, '10-12-26-005', 109, NULL, 'Walk-in', 1, 35.00, 35.00, 'Cash', 'Completed', '2026-10-12 23:55:40', '', ''),
(241, '10-12-26-005', 111, NULL, 'Walk-in', 1, 250.00, 250.00, 'Cash', 'Completed', '2026-10-12 23:55:40', '', ''),
(242, '10-12-26-006', 109, NULL, 'Walk-in', 5, 35.00, 175.00, 'GCash', 'Completed', '2026-10-12 23:56:15', '', ''),
(243, '10-12-26-001', 108, NULL, 'Walk-in Customer', 1, 25.00, 25.00, 'Cash', 'Completed', '2026-10-13 00:51:12', '', ''),
(244, '10-12-26-002', 109, NULL, 'Walk-in Customer', 1, 35.00, 35.00, 'Cash', 'Completed', '2026-10-13 02:18:01', '', ''),
(245, '10-13-26-003', 92, NULL, 'Walk-in', 100, 30.00, 3000.00, 'Cash', 'Completed', '2026-10-13 21:46:53', '', ''),
(246, '10-13-26-004', 109, NULL, 'Walk-in Customer', 15, 35.00, 525.00, 'Cash', 'Refunded', '2026-10-13 21:51:58', '', ''),
(247, '10-13-26-005', 92, NULL, 'Walk-in', 3, 30.00, 90.00, 'Cash', 'Completed', '2026-10-13 22:32:56', '', ''),
(248, '10-13-26-005', 111, NULL, 'Walk-in', 1, 250.00, 250.00, 'Cash', 'Completed', '2026-10-13 22:32:56', '', ''),
(249, '10-13-26-005', 109, NULL, 'Walk-in', 5, 35.00, 175.00, 'Cash', 'Completed', '2026-10-13 22:32:56', '', ''),
(250, '10-13-26-006', 111, NULL, 'Walk-in', 5, 250.00, 1250.00, 'Cash', 'Refunded', '2026-10-13 22:38:17', '', ''),
(251, '10-13-26-006', 112, NULL, 'Walk-in', 5, 130.00, 650.00, 'Cash', 'Refunded', '2026-10-13 22:38:17', '', ''),
(252, '10-13-2026-007', 91, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Refunded', '2026-10-13 23:34:52', '', ''),
(253, '10-13-2026-008', 91, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Refunded', '2026-10-13 23:37:44', '', ''),
(254, '10-13-26-009', 107, NULL, 'Walk-in', 8, 30.00, 240.00, 'Cash', 'Refunded', '2026-10-13 23:47:34', '', ''),
(255, '10-13-26-010', 106, NULL, 'Walk-in', 8, 90.00, 420.00, 'Cash', 'Completed', '2026-10-13 23:49:02', '', ''),
(256, '10-13-26-001', 107, NULL, 'Walk-in', 3, 30.00, 90.00, 'Cash', 'Completed', '2026-10-14 00:22:19', '', ''),
(257, '10-13-26-001', 106, NULL, 'Walk-in', 1, 90.00, 60.00, 'Cash', 'Completed', '2026-10-14 00:22:57', '', ''),
(258, '10-13-26-002', 107, NULL, 'Walk-in', 5, 30.00, 150.00, 'Cash', 'Completed', '2026-10-14 00:54:20', '', ''),
(259, '10-13-26-002', 107, NULL, 'Walk-in', 1, 30.00, 30.00, 'Cash', 'Completed', '2026-10-14 00:54:20', '', ''),
(260, '10-13-26-002', 106, NULL, 'Walk-in', 1, 90.00, 60.00, 'Cash', 'Completed', '2026-10-14 00:55:10', 'Original', 'pack'),
(261, '10-13-26-003', 109, NULL, 'Walk-in', 1, 35.00, 35.00, 'Cash', 'Completed', '2026-10-14 01:03:46', '', ''),
(262, '10-13-26-004', 109, NULL, 'Walk-in', 1, 35.00, 35.00, 'Cash', 'Completed', '2026-10-14 01:22:20', '', ''),
(263, '10-14-26-001', 109, NULL, 'Walk-in', 1, 35.00, 35.00, 'Cash', 'Completed', '2026-10-14 01:37:17', '', ''),
(271, '10-20-26-001', 91, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Completed', '2026-10-20 22:04:31', '', ''),
(273, '10-20-26-003', 133, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Completed', '2026-10-20 22:35:23', '', ''),
(275, '10-20-26-004', 109, NULL, 'Walk-in Customer', 1, 35.00, 35.00, 'Cash', 'Completed', '2026-10-20 23:59:41', '', ''),
(276, '10-21-26-001', 93, NULL, 'Walk-in Customer', 1, 35.00, 35.00, 'Cash', 'Completed', '2026-10-21 00:06:44', '', ''),
(277, '10-21-26-001', 92, NULL, 'Walk-in Customer', 1, 30.00, 30.00, 'Cash', 'Completed', '2026-10-21 00:06:44', '', ''),
(278, '10-21-26-001', 91, NULL, 'Walk-in Customer', 1, 20.00, 20.00, 'Cash', 'Completed', '2026-10-21 00:06:44', '', ''),
(279, '10-21-26-002', 107, NULL, 'Walk-in', 1, 30.00, 30.00, 'Cash', 'Completed', '2026-10-21 00:11:51', '', ''),
(280, '10-21-26-002', 111, NULL, 'Walk-in', 1, 250.00, 250.00, 'Cash', 'Completed', '2026-10-21 00:11:51', '', ''),
(281, '10-21-26-002', 92, NULL, 'Walk-in', 1, 30.00, 30.00, 'Cash', 'Completed', '2026-10-21 00:11:51', '', ''),
(282, '10-21-26-002', 93, NULL, 'Walk-in', 1, 35.00, 35.00, 'Cash', 'Completed', '2026-10-21 00:11:51', '', ''),
(283, '10-21-26-003', 111, NULL, 'Walk-in Customer', 1, 250.00, 250.00, 'Cash', 'Completed', '2026-10-21 00:35:56', '', ''),
(284, '10-21-26-003', 107, NULL, 'Walk-in Customer', 1, 30.00, 30.00, 'Cash', 'Completed', '2026-10-21 00:35:56', '', ''),
(285, '10-21-26-003', 109, NULL, 'Walk-in Customer', 1, 35.00, 35.00, 'Cash', 'Completed', '2026-10-21 00:35:56', '', ''),
(286, '10-21-26-003', 99, NULL, 'Walk-in Customer', 1, 65.00, 65.00, 'Cash', 'Completed', '2026-10-21 00:35:56', '', ''),
(287, '10-21-26-004', 111, NULL, 'Walk-in Customer', 3, 250.00, 750.00, 'Cash', 'Completed', '2026-10-21 00:36:48', '', ''),
(288, '10-21-26-004', 113, NULL, 'Walk-in Customer', 20, 75.00, 1500.00, 'Cash', 'Completed', '2026-10-21 00:36:48', '', ''),
(289, '10-21-26-004', 112, NULL, 'Walk-in Customer', 1, 130.00, 130.00, 'Cash', 'Completed', '2026-10-21 00:36:48', '', ''),
(290, '10-21-26-004', 110, NULL, 'Walk-in Customer', 1, 350.00, 350.00, 'Cash', 'Completed', '2026-10-21 00:36:48', '', ''),
(291, '10-21-26-005', 91, NULL, 'Walk-in Customer', 1, 20.00, 20.00, 'Cash', 'Completed', '2026-10-21 00:51:47', 'Red', '2500m'),
(292, '10-21-26-005', 92, NULL, 'Walk-in Customer', 1, 30.00, 30.00, 'Cash', 'Completed', '2026-10-21 00:51:47', 'Pink', '3500m'),
(293, '10-21-26-005', 93, NULL, 'Walk-in Customer', 1, 35.00, 35.00, 'Cash', 'Completed', '2026-10-21 00:51:47', 'Yellow', '5000m'),
(294, '10-21-26-006', 92, NULL, 'Walk-in Customer', 2, 30.00, 60.00, 'Cash', 'Completed', '2026-10-21 00:52:12', 'Pink', '3500m'),
(295, '10-21-26-006', 133, NULL, 'Walk-in Customer', 2, 20.00, 40.00, 'Cash', 'Completed', '2026-10-21 00:52:12', 'Blue', '2500m'),
(296, '10-21-26-006', 127, NULL, 'Walk-in Customer', 2, 30.00, 60.00, 'Cash', 'Completed', '2026-10-21 00:52:12', 'Orange', '2500m'),
(297, '10-21-26-006', 105, NULL, 'Walk-in Customer', 1, 130.00, 130.00, 'Cash', 'Completed', '2026-10-21 00:52:12', 'Na', '1 kilo'),
(298, '10-21-26-006', 116, NULL, 'Walk-in Customer', 2, 35.00, 70.00, 'Cash', 'Completed', '2026-10-21 00:52:12', 'Orange', '5000m'),
(299, '10-21-26-006', 115, NULL, 'Walk-in Customer', 2, 30.00, 60.00, 'Cash', 'Completed', '2026-10-21 00:52:12', 'Red', '3500m'),
(300, '10-21-26-006', 114, NULL, 'Walk-in Customer', 2, 20.00, 40.00, 'Cash', 'Completed', '2026-10-21 00:52:12', 'Green', '2500m'),
(301, '10-21-26-007', 111, NULL, 'Walk-in', 5, 250.00, 1250.00, 'Cash', 'Completed', '2026-10-21 00:52:59', '', ''),
(302, '10-21-26-007', 91, NULL, 'Walk-in', 3, 20.00, 60.00, 'Cash', 'Completed', '2026-10-21 00:52:59', '', ''),
(305, '10-21-26-009', 133, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Completed', '2026-10-21 02:10:02', '', ''),
(306, '10-21-26-010', 114, 3, 'Customer', 5, 20.00, 100.00, 'GCash', 'Completed', '2026-10-21 20:29:37', '', ''),
(307, '10-21-26-011', 91, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Completed', '2026-10-21 21:00:59', '', ''),
(309, '10-21-26-013', 91, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Rejected', '2026-10-21 21:49:01', '', ''),
(310, '10-21-26-014', 133, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Refunded', '2026-10-21 21:50:33', '', ''),
(311, '10-21-26-015', 133, 3, 'Customer', 5, 20.00, 100.00, 'GCash', 'Completed', '2026-10-21 22:53:40', '', ''),
(312, '10-22-26-001', 91, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Completed', '2026-10-22 00:01:46', '', ''),
(314, '10-22-26-002', 91, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Completed', '2026-10-22 00:07:48', '', ''),
(315, '10-22-26-003', 91, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Completed', '2026-10-22 00:50:59', '', ''),
(316, '10-22-26-004', 133, NULL, 'Walk-in', 1, 20.00, 20.00, 'Cash', 'Completed', '2026-10-22 00:53:32', '', ''),
(317, '10-22-26-005', 133, NULL, 'Walk-in', 1, 20.00, 20.00, 'Cash', 'Completed', '2026-10-22 00:53:43', '', ''),
(320, '10-22-26-006', 133, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Completed', '2026-10-22 01:08:42', '', ''),
(322, '10-22-26-007', 133, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Completed', '2026-10-22 01:32:07', '', ''),
(324, '10-22-26-008', 91, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Completed', '2026-10-22 01:37:12', '', ''),
(326, '10-22-26-009', 91, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Completed', '2026-10-22 01:50:41', '', ''),
(328, '10-22-26-010', 112, NULL, 'Walk-in', 1, 130.00, 130.00, 'Cash', 'Completed', '2026-10-22 02:23:41', '', ''),
(329, '10-22-26-011', 112, 3, 'Customer', 1, 130.00, 130.00, 'GCash', 'Completed', '2026-10-22 02:31:55', '', ''),
(330, '10-22-26-012', 112, 3, 'Customer', 1, 130.00, 130.00, 'GCash', 'Completed', '2026-10-22 02:36:24', '', ''),
(331, '10-22-26-013', 112, 3, 'Customer', 1, 130.00, 130.00, 'GCash', 'Completed', '2026-10-22 03:14:05', '', ''),
(332, '10-24-26-001', 112, 3, 'Customer', 1, 130.00, 130.00, 'GCash', 'Completed', '2026-10-24 14:29:03', '', ''),
(333, '10-24-26-001', 111, 3, 'Customer', 1, 120.00, 120.00, 'Cash', 'Completed', '2026-10-24 14:58:44', '', '1/2 gallon'),
(334, '10-24-26-002', 112, 3, 'Customer', 1, 130.00, 130.00, 'GCash', 'Completed', '2026-10-24 14:59:49', '', ''),
(335, '10-24-26-002', 110, 3, 'Customer', 1, 220.00, 220.00, 'Cash', 'Completed', '2026-10-24 15:01:44', '', '1 galon'),
(336, '10-22-26-013', 111, 3, 'Customer', 1, 120.00, 120.00, 'Cash', 'Completed', '2026-10-24 15:06:00', '', '1/2 gallon'),
(337, '10-24-26-003', 91, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Completed', '2026-10-24 15:06:27', '', ''),
(338, '10-24-26-004', 91, 3, 'Customer', 5, 20.00, 100.00, 'GCash', 'Completed', '2026-10-24 15:09:03', '', ''),
(339, '10-24-26-005', 117, NULL, 'Walk-in Customer', 1, 130.00, 130.00, 'Cash', 'Completed', '2026-10-24 16:17:40', 'White', 'Jumbo'),
(340, '10-24-26-006', 91, NULL, 'Walk-in', 2, 20.00, 40.00, 'Cash', 'Completed', '2026-10-24 17:41:15', '', ''),
(341, '10-24-26-007', 91, NULL, 'Walk-in', 2, 20.00, 40.00, 'Cash', 'Completed', '2026-10-24 17:43:37', '', ''),
(342, '10-24-26-008', 93, NULL, 'Walk-in', 6, 35.00, 210.00, 'Cash', 'Completed', '2026-10-24 17:45:50', '', ''),
(344, '10-24-26-010', 112, NULL, 'Walk-in', 1, 130.00, 130.00, 'Cash', 'Completed', '2026-10-24 18:23:41', '', ''),
(345, '10-24-26-011', 112, NULL, 'Walk-in', 1, 130.00, 130.00, 'Cash', 'Completed', '2026-10-24 18:24:51', '', ''),
(346, '10-24-26-012', 112, NULL, 'Walk-in', 1, 130.00, 130.00, 'Cash', 'Exchanged', '2026-10-24 19:08:34', '', ''),
(347, '10-24-26-012', 111, NULL, 'Walk-in', 1, 250.00, 250.00, 'Cash', 'Completed', '2026-10-24 19:09:14', '', '1/2 gallon'),
(348, '10-24-26-013', 112, NULL, 'Walk-in', 1, 130.00, 130.00, 'Cash', 'Exchanged', '2026-10-24 19:13:44', '', ''),
(349, '10-24-26-013', 111, NULL, 'Walk-in', 1, 250.00, 250.00, 'Cash', 'Completed', '2026-10-24 19:14:47', '', '1/2 gallon'),
(350, '10-31-26-001', 105, NULL, 'Walk-in', 1, 130.00, 130.00, 'Cash', 'Completed', '2026-10-31 17:49:01', '', ''),
(351, '10-31-26-002', 111, NULL, 'Walk-in', 1, 250.00, 250.00, 'Cash', 'Completed', '2026-10-31 20:17:45', '', ''),
(352, '10-31-26-003', 105, 3, 'Customer Betty', 1, 130.00, 130.00, 'GCash', 'Pending', '2026-10-31 22:49:17', '', ''),
(354, '11-01-26-002', 105, 3, 'Customer Threads', 1, 130.00, 130.00, 'GCash', 'Pending', '2026-11-01 00:48:05', '', ''),
(355, '11-02-26-001', 111, NULL, 'Walk-in', 5, 250.00, 1250.00, 'Cash', 'Completed', '2026-11-02 14:04:19', '', ''),
(356, '11-02-26-001', 92, NULL, 'Walk-in', 10, 30.00, 300.00, 'Cash', 'Exchanged', '2026-11-02 14:04:19', '', ''),
(357, '11-02-26-001', 93, NULL, 'Walk-in', 5, 35.00, 175.00, 'Cash', 'Completed', '2026-11-02 14:06:20', 'Yellow', '5000m'),
(358, '11-02-26-002', 91, NULL, 'Walk-in', 10, 20.00, 200.00, 'Cash', 'Completed', '2026-11-02 15:14:07', '', ''),
(359, '11-02-26-003', 112, NULL, 'Walk-in', 1, 130.00, 130.00, 'Cash', 'Exchanged', '2026-11-02 15:15:02', '', ''),
(360, '11-02-26-003', 111, NULL, 'Walk-in', 1, 250.00, 250.00, 'Cash', 'Completed', '2026-11-02 15:15:44', '', '1/2 gallon'),
(361, '11-02-26-004', 111, NULL, 'Walk-in', 1, 250.00, 250.00, 'Cash', 'Exchanged', '2026-11-02 15:16:56', '', ''),
(362, '11-02-26-004', 110, NULL, 'Walk-in', 1, 350.00, 350.00, 'Cash', 'Completed', '2026-11-02 15:17:28', '', '1 galon'),
(363, '11-02-26-005', 107, NULL, 'Walk-in Customer', 1, 30.00, 30.00, 'Cash', 'Completed', '2026-11-02 15:32:32', 'Local', 'pack'),
(364, '11-02-26-006', 111, NULL, 'Walk-in Customer', 1, 250.00, 250.00, 'Cash', 'Completed', '2026-11-02 16:01:49', '', '1/2 gallon'),
(365, '11-02-26-006', 112, NULL, 'Walk-in Customer', 1, 130.00, 130.00, 'Cash', 'Completed', '2026-11-02 16:01:49', '', '1 liter'),
(366, '11-02-26-007', 91, NULL, 'Walk-in Customer', 5, 20.00, 100.00, 'Cash', 'Completed', '2026-11-02 16:16:44', 'Red', '2500m'),
(367, '11-02-26-008', 105, NULL, 'Walk-in Customer', 1, 130.00, 130.00, 'Cash', 'Completed', '2026-11-02 16:17:23', 'Na', '1 kilo'),
(368, '11-02-26-009', 105, 3, 'Customer Threads', 1, 130.00, 130.00, 'GCash', 'Completed', '2026-11-02 16:41:55', '', ''),
(369, '11-02-26-010', 116, NULL, 'Walk-in Customer', 7, 35.00, 245.00, 'Cash', 'Completed', '2026-11-02 17:08:55', 'Orange', '5000m'),
(370, '11-02-26-011', 91, NULL, 'Walk-in Customer', 1, 20.00, 20.00, 'Cash', 'Completed', '2026-11-02 17:10:48', 'Red', '2500m'),
(371, '11-02-26-012', 111, NULL, 'Walk-in Customer', 1, 250.00, 250.00, 'Cash', 'Completed', '2026-11-02 17:30:39', '', '1/2 gallon'),
(372, '11-02-26-012', 91, NULL, 'Walk-in Customer', 5, 20.00, 100.00, 'Cash', 'Completed', '2026-11-02 17:30:39', 'Red', '2500m'),
(373, '11-02-26-013', 91, 3, 'Customer', 5, 20.00, 100.00, 'GCash', 'Pending', '2026-11-02 20:04:04', '', ''),
(374, '11-02-26-014', 105, 3, 'Customer', 1, 130.00, 130.00, 'GCash', 'Pending', '2026-11-02 20:16:10', '', ''),
(375, '11-02-26-015', 105, 3, 'Customer', 1, 130.00, 130.00, 'GCash', 'Pending', '2026-11-02 20:28:05', '', ''),
(376, '11-02-26-016', 112, 3, 'Customer', 1, 130.00, 130.00, 'GCash', 'Pending', '2026-11-02 20:36:19', '', ''),
(377, '11-02-26-017', 112, 3, 'Customer', 1, 130.00, 130.00, 'GCash', 'Pending', '2026-11-02 20:38:08', '', ''),
(378, '11-02-26-018', 112, 3, 'Customer', 1, 130.00, 130.00, 'GCash', 'Pending', '2026-11-02 20:43:53', '', ''),
(379, '11-02-26-019', 112, 3, 'Customer', 1, 130.00, 130.00, 'GCash', 'Pending', '2026-11-02 21:01:01', '', ''),
(380, '11-02-26-020', 112, 3, 'Customer', 1, 130.00, 130.00, 'GCash', 'Pending', '2026-11-02 21:33:32', '', ''),
(381, '11-12-26-001', 92, NULL, 'Walk-in', 100, 30.00, 3000.00, 'Cash', 'Completed', '2026-11-12 00:16:13', '', ''),
(382, '11-12-26-002', 93, NULL, 'Walk-in Customer', 85, 35.00, 2975.00, 'Cash', 'Completed', '2026-11-12 00:42:39', 'Yellow', '5000m'),
(383, '11-12-26-003', 91, 3, 'Customer Betty', 1, 20.00, 20.00, 'GCash', 'Completed', '2026-11-12 01:02:20', '', ''),
(384, '11-12-26-004', 91, 3, 'Customer Betty', 1, 20.00, 20.00, 'GCash', 'Completed', '2026-11-12 01:19:08', '', ''),
(385, '11-12-26-005', 109, NULL, 'Walk-in', 100, 35.00, 3500.00, 'Cash', 'Completed', '2026-11-12 20:17:54', '', ''),
(386, '11-12-26-005', 111, NULL, 'Walk-in', 180, 250.00, 45000.00, 'Cash', 'Completed', '2026-11-12 20:17:54', '', ''),
(387, '11-12-26-006', 112, NULL, 'Walk-in Customer', 8, 130.00, 1040.00, 'Cash', 'Completed', '2026-11-12 21:25:46', '', '1 liter'),
(388, '11-14-26-001', 110, NULL, 'Walk-in', 2, 350.00, 700.00, 'Cash', 'Completed', '2026-11-14 22:01:12', '', ''),
(389, '11-14-26-002', 115, NULL, 'Walk-in', 5, 58.00, 290.00, 'Cash', 'Completed', '2026-11-14 23:14:30', '', ''),
(390, '11-14-26-002', 114, NULL, 'Walk-in', 5, 58.00, 290.00, 'Cash', 'Completed', '2026-11-14 23:14:30', '', ''),
(391, '11-14-26-002', 116, NULL, 'Walk-in', 5, 58.00, 290.00, 'Cash', 'Completed', '2026-11-14 23:14:30', '', ''),
(392, '11-15-26-001', 91, NULL, 'Walk-in', 100, 20.00, 2000.00, 'Cash', 'Completed', '2026-11-15 03:39:30', '', ''),
(393, '11-15-26-002', 91, NULL, 'Walk-in', 1, 20.00, 20.00, 'Cash', 'Completed', '2026-11-15 03:56:39', '', ''),
(394, '11-17-26-001', 107, NULL, 'Walk-in', 80, 30.00, 2400.00, 'Cash', 'Completed', '2026-11-17 19:25:11', '', ''),
(395, '11-17-26-002', 91, NULL, 'Walk-in', 70, 20.00, 1400.00, 'Cash', 'Completed', '2026-11-17 19:26:48', '', ''),
(396, '11-17-26-003', 99, NULL, 'Walk-in', 100, 65.00, 6500.00, 'Cash', 'Completed', '2026-11-17 19:29:22', '', ''),
(397, '11-17-26-004', 98, NULL, 'Walk-in', 59, 58.00, 3422.00, 'Cash', 'Completed', '2026-11-17 19:50:28', '', ''),
(398, '11-17-26-004', 101, NULL, 'Walk-in', 80, 58.00, 4640.00, 'Cash', 'Completed', '2026-11-17 19:50:28', '', ''),
(399, '11-17-26-005', 93, NULL, 'Walk-in', 20, 35.00, 700.00, 'Cash', 'Completed', '2026-11-17 20:27:28', '', ''),
(400, '11-17-26-006', 133, NULL, 'Walk-in', 5, 20.00, 100.00, 'Cash', 'Exchanged', '2026-11-17 20:28:49', '', ''),
(401, '11-17-26-006', 91, NULL, 'Walk-in', 3, 20.00, 60.00, 'Cash', 'Completed', '2026-11-17 20:29:49', 'Red', '2500m'),
(402, '11-17-26-007', 91, 3, 'Customer', 1, 20.00, 20.00, 'GCash', 'Completed', '2026-11-17 21:17:22', '', ''),
(403, '11-17-26-008', 91, 3, 'Customer', 5, 20.00, 100.00, 'GCash', 'Pending', '2026-11-17 22:24:36', '', ''),
(404, '11-19-26-001', 91, NULL, 'Walk-in', 1, 20.00, 20.00, 'Cash', 'Completed', '2026-11-19 00:29:36', '', ''),
(405, '11-19-26-002', 91, NULL, 'Walk-in', 1, 20.00, 20.00, 'Cash', 'Completed', '2026-11-19 00:46:45', '', ''),
(406, '11-19-26-003', 91, NULL, 'Walk-in', 1, 20.00, 20.00, 'Cash', 'Completed', '2026-11-19 00:56:50', '', ''),
(407, '11-19-26-004', 110, NULL, 'Walk-in Customer', 1, 350.00, 350.00, 'Cash', 'Completed', '2026-11-19 01:19:07', 'N/a', '1 Gallon'),
(408, '11-19-26-005', 91, NULL, 'Walk-in', 1, 20.00, 20.00, 'Cash', 'Completed', '2026-11-19 01:20:29', '', '');

-- --------------------------------------------------------

--
-- Table structure for table `system_notifications`
--

CREATE TABLE `system_notifications` (
  `id` int(11) NOT NULL,
  `target_role` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) DEFAULT 'system',
  `related_id` varchar(50) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_notifications`
--

INSERT INTO `system_notifications` (`id`, `target_role`, `title`, `message`, `type`, `related_id`, `is_read`, `created_at`) VALUES
(40, 'staff', 'Order Preparation Required', 'Payment for Order 05-12-2026-003 has been verified. Please start preparing the order.', 'order', '05-12-2026-003', 1, '2026-05-12 09:48:21'),
(41, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 05-12-2026-003.', 'order', '05-12-2026-003', 1, '2026-05-12 09:49:05'),
(42, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 05-12-2026-002. Please verify.', 'payment', '05-12-2026-002', 1, '2026-05-12 12:01:17'),
(43, 'staff', 'Order Preparation Required', 'Payment for Order 05-12-2026-002 has been verified. Please start preparing the order.', 'order', '05-12-2026-002', 1, '2026-05-12 12:02:17'),
(44, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 05-12-2026-002.', 'order', '05-12-2026-002', 1, '2026-05-12 12:03:15'),
(45, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 05-12-2026-005. Please verify.', 'payment', '05-12-2026-005', 1, '2026-05-12 12:59:56'),
(46, 'staff', 'Order Preparation Required', 'Payment for Order 05-12-2026-005 has been verified. Please start preparing the order.', 'order', '05-12-2026-005', 1, '2026-05-12 13:00:23'),
(47, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 05-12-2026-005.', 'order', '05-12-2026-005', 1, '2026-05-12 13:02:02'),
(48, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 05-12-2026-004. Please verify.', 'payment', '05-12-2026-004', 1, '2026-05-12 13:21:49'),
(49, 'staff', 'Order Preparation Required', 'Payment for Order 05-12-2026-004 has been verified. Please start preparing the order.', 'order', '05-12-2026-004', 1, '2026-05-12 13:22:05'),
(50, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 05-12-2026-004.', 'order', '05-12-2026-004', 1, '2026-05-12 13:39:29'),
(51, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 05-12-2026-008. Please verify.', 'payment', '05-12-2026-008', 1, '2026-05-12 13:40:01'),
(52, 'staff', 'Order Preparation Required', 'Payment for Order 05-12-2026-008 has been verified. Please start preparing the order.', 'order', '05-12-2026-008', 1, '2026-05-12 13:40:25'),
(53, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 05-12-2026-008.', 'order', '05-12-2026-008', 1, '2026-05-12 13:42:08'),
(54, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 05-12-2026-003. Please verify.', 'payment', '05-12-2026-003', 1, '2026-05-12 13:46:52'),
(55, 'staff', 'Order Preparation Required', 'Payment for Order 05-12-2026-003 has been verified. Please start preparing the order.', 'order', '05-12-2026-003', 1, '2026-05-12 13:47:57'),
(56, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 05-12-2026-003.', 'order', '05-12-2026-003', 1, '2026-05-12 13:48:52'),
(57, 'admin', 'Refund Request Received', 'Customer Customer requested a refund for Order 05-12-2026-003.', 'payment', '05-12-2026-003', 1, '2026-05-12 13:51:25'),
(58, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 05-12-2026-005. Please verify.', 'payment', '05-12-2026-005', 1, '2026-05-12 13:59:54'),
(59, 'staff', 'Order Preparation Required', 'Payment for Order 05-12-2026-005 has been verified. Please start preparing the order.', 'order', '05-12-2026-005', 1, '2026-05-12 14:00:06'),
(60, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 05-12-2026-003. Please verify.', 'payment', '05-12-2026-003', 1, '2026-05-12 14:12:34'),
(61, 'staff', 'Order Preparation Required', 'Payment for Order 05-12-2026-003 has been verified. Please start preparing the order.', 'order', '05-12-2026-003', 1, '2026-05-12 14:13:16'),
(62, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 05-12-2026-003.', 'order', '05-12-2026-003', 1, '2026-05-12 14:13:48'),
(63, 'admin', 'Refund Request Received', 'Customer Customer requested a refund for Order 05-12-2026-003.', 'payment', '05-12-2026-003', 1, '2026-05-12 14:14:12'),
(64, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 05-12-2026-004. Please verify.', 'payment', '05-12-2026-004', 1, '2026-05-12 14:24:49'),
(65, 'staff', 'Order Preparation Required', 'Payment for Order 05-12-2026-004 has been verified. Please start preparing the order.', 'order', '05-12-2026-004', 1, '2026-05-12 14:24:59'),
(66, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 05-12-2026-004.', 'order', '05-12-2026-004', 1, '2026-05-12 14:25:31'),
(67, 'admin', 'Refund Request Received', 'Customer Customer requested a refund for Order 05-12-2026-004.', 'payment', '05-12-2026-004', 1, '2026-05-12 14:25:45'),
(68, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 05-12-2026-005. Please verify.', 'payment', '05-12-2026-005', 1, '2026-05-12 14:28:22'),
(69, 'staff', 'Order Preparation Required', 'Payment for Order 05-12-2026-005 has been verified. Please start preparing the order.', 'order', '05-12-2026-005', 1, '2026-05-12 14:28:55'),
(70, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 05-12-2026-005.', 'order', '05-12-2026-005', 1, '2026-05-12 14:29:18'),
(71, 'admin', 'Refund Request Received', 'Customer Customer requested a refund for Order 05-12-2026-005.', 'payment', '05-12-2026-005', 1, '2026-05-12 14:29:31'),
(72, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 05-12-2026-001. Please verify.', 'payment', '05-12-2026-001', 1, '2026-05-12 14:40:43'),
(73, 'staff', 'Order Preparation Required', 'Payment for Order 05-12-2026-001 has been verified. Please start preparing the order.', 'order', '05-12-2026-001', 1, '2026-05-12 14:41:05'),
(74, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 05-12-2026-001.', 'order', '05-12-2026-001', 1, '2026-05-12 14:41:24'),
(75, 'admin', 'Refund Request Received', 'Customer Customer requested a refund for Order 05-12-2026-001.', 'payment', '05-12-2026-001', 1, '2026-05-12 14:41:36'),
(76, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 05-12-2026-002. Please verify.', 'payment', '05-12-2026-002', 1, '2026-05-12 14:52:38'),
(77, 'staff', 'Order Preparation Required', 'Payment for Order 05-12-2026-002 has been verified. Please start preparing the order.', 'order', '05-12-2026-002', 1, '2026-05-12 14:52:58'),
(78, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 05-12-2026-002.', 'order', '05-12-2026-002', 1, '2026-05-12 14:53:29'),
(79, 'admin', 'Refund Request Received', 'Customer Customer requested a refund for Order 05-12-2026-002.', 'payment', '05-12-2026-002', 1, '2026-05-12 14:53:40'),
(80, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 05-12-2026-003. Please verify.', 'payment', '05-12-2026-003', 1, '2026-05-12 14:59:48'),
(81, 'staff', 'Order Preparation Required', 'Payment for Order 05-12-2026-003 has been verified. Please start preparing the order.', 'order', '05-12-2026-003', 1, '2026-05-12 15:04:18'),
(82, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 05-12-2026-003.', 'order', '05-12-2026-003', 1, '2026-05-12 15:04:46'),
(83, 'admin', 'Refund Request Received', 'Customer Customer requested a refund for Order 05-12-2026-003.', 'payment', '05-12-2026-003', 1, '2026-05-12 15:04:55'),
(84, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 05-12-2026-001. Please verify.', 'payment', '05-12-2026-001', 1, '2026-05-12 15:06:33'),
(85, 'staff', 'Order Preparation Required', 'Payment for Order 05-12-2026-001 has been verified. Please start preparing the order.', 'order', '05-12-2026-001', 1, '2026-05-12 15:06:41'),
(86, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 05-12-2026-001.', 'order', '05-12-2026-001', 1, '2026-05-12 15:06:55'),
(87, 'admin', 'Refund Request Received', 'Customer Customer requested a refund for Order 05-12-2026-001.', 'payment', '05-12-2026-001', 1, '2026-05-12 15:07:05'),
(88, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 05-12-2026-002. Please verify.', 'payment', '05-12-2026-002', 1, '2026-05-12 15:08:20'),
(89, 'staff', 'Order Preparation Required', 'Payment for Order 05-12-2026-002 has been verified. Please start preparing the order.', 'order', '05-12-2026-002', 1, '2026-05-12 15:08:31'),
(90, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 05-12-2026-002.', 'order', '05-12-2026-002', 1, '2026-05-12 15:09:25'),
(91, 'admin', 'Refund Request Received', 'Customer Customer requested a refund for Order 05-12-2026-002.', 'payment', '05-12-2026-002', 1, '2026-05-12 15:09:34'),
(92, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 05-12-2026-003. Please verify.', 'payment', '05-12-2026-003', 1, '2026-05-12 15:12:54'),
(93, 'staff', 'Order Preparation Required', 'Payment for Order 05-12-2026-003 has been verified. Please start preparing the order.', 'order', '05-12-2026-003', 1, '2026-05-12 15:13:05'),
(94, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 05-12-2026-003.', 'order', '05-12-2026-003', 1, '2026-05-12 15:13:19'),
(95, 'admin', 'Refund Request Received', 'Customer Customer requested a refund for Order 05-12-2026-003.', 'payment', '05-12-2026-003', 1, '2026-05-12 15:13:32'),
(96, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 05-12-2026-001. Please verify.', 'payment', '05-12-2026-001', 1, '2026-05-12 15:24:02'),
(97, 'staff', 'Order Preparation Required', 'Payment for Order 05-12-2026-001 has been verified. Please start preparing the order.', 'order', '05-12-2026-001', 1, '2026-05-12 15:24:23'),
(98, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 05-12-2026-001.', 'order', '05-12-2026-001', 1, '2026-05-12 15:24:51'),
(99, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 05-13-2026-002. Please verify.', 'payment', '05-13-2026-002', 1, '2026-05-13 00:33:32'),
(100, 'staff', 'Order Preparation Required', 'Payment for Order 05-13-2026-002 has been verified. Please start preparing the order.', 'order', '05-13-2026-002', 1, '2026-05-13 00:34:05'),
(101, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 05-13-2026-002.', 'order', '05-13-2026-002', 1, '2026-05-13 00:34:42'),
(102, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 07-03-2026-001. Please verify.', 'payment', '07-03-2026-001', 1, '2026-07-02 23:22:34'),
(103, 'admin', 'New Payment Verification', 'Customer Mario submitted payment for Order 07-04-2026-001. Please verify.', 'payment', '07-04-2026-001', 1, '2026-07-04 01:11:02'),
(104, 'staff', 'Order Preparation Required', 'Payment for Order 07-04-2026-001 has been verified. Please start preparing the order.', 'order', '07-04-2026-001', 1, '2026-07-08 07:06:22'),
(105, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 07-08-2026-001. Please verify.', 'payment', '07-08-2026-001', 1, '2026-07-08 07:08:53'),
(106, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 07-18-2026-002. Please verify.', 'payment', '07-18-2026-002', 1, '2026-07-18 14:13:35'),
(107, 'staff', 'Order Preparation Required', 'Payment for Order 07-18-2026-002 has been verified. Please start preparing the order.', 'order', '07-18-2026-002', 1, '2026-07-18 14:14:12'),
(108, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 07-18-2026-002.', 'order', '07-18-2026-002', 1, '2026-07-26 14:39:06'),
(109, 'admin', 'New Payment Verification', 'Customer Mario Buenaoro submitted payment for Order 08-01-2026-002. Please verify.', 'payment', '08-01-2026-002', 1, '2026-08-01 08:23:55'),
(110, 'staff', 'Order Preparation Required', 'Payment for Order 08-01-2026-002 has been verified. Please start preparing the order.', 'order', '08-01-2026-002', 1, '2026-08-01 08:24:43'),
(111, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 08-01-2026-002.', 'order', '08-01-2026-002', 1, '2026-08-01 08:41:34'),
(112, 'admin', 'Account Deactivation Request', 'isabela park has submitted a request to deactivate their account. Reason: ayaw ko na beh', 'account', '6', 1, '2026-09-10 17:47:45'),
(119, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 09-19-2026-001. Please verify.', 'payment', '09-19-2026-001', 1, '2026-09-19 15:16:43'),
(120, 'staff', 'New Payment Verification', 'Customer Customer submitted payment for Order 09-19-2026-001. Please verify.', 'payment', '09-19-2026-001', 1, '2026-09-19 15:16:43'),
(121, 'admin', 'Order Preparation Required', 'Payment for Order 09-19-2026-001 has been verified. Please start preparing the order.', 'order', '09-19-2026-001', 1, '2026-09-19 15:17:18'),
(122, 'staff', 'Order Preparation Required', 'Payment for Order 09-19-2026-001 has been verified. Please start preparing the order.', 'order', '09-19-2026-001', 1, '2026-09-19 15:17:18'),
(123, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 09-19-2026-001.', 'order', '09-19-2026-001', 1, '2026-09-19 15:19:26'),
(124, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 09-19-2026-001.', 'order', '09-19-2026-001', 1, '2026-09-19 15:19:26'),
(125, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 09-19-2026-002. Please verify.', 'payment', '09-19-2026-002', 1, '2026-09-19 15:22:12'),
(126, 'staff', 'New Payment Verification', 'Customer Customer submitted payment for Order 09-19-2026-002. Please verify.', 'payment', '09-19-2026-002', 1, '2026-09-19 15:22:12'),
(127, 'admin', 'Order Preparation Required', 'Payment for Order 09-19-2026-002 has been verified. Please start preparing the order.', 'order', '09-19-2026-002', 1, '2026-09-19 15:22:39'),
(128, 'staff', 'Order Preparation Required', 'Payment for Order 09-19-2026-002 has been verified. Please start preparing the order.', 'order', '09-19-2026-002', 1, '2026-09-19 15:22:39'),
(129, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 09-19-2026-002.', 'order', '09-19-2026-002', 1, '2026-09-19 15:24:11'),
(130, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 09-19-2026-002.', 'order', '09-19-2026-002', 1, '2026-09-19 15:24:11'),
(131, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 09-19-2026-001. Please verify.', 'payment', '09-19-2026-001', 1, '2026-09-19 17:32:31'),
(132, 'staff', 'New Payment Verification', 'Customer Customer submitted payment for Order 09-19-2026-001. Please verify.', 'payment', '09-19-2026-001', 1, '2026-09-19 17:32:31'),
(133, 'admin', 'Order Preparation Required', 'Payment for Order 09-19-2026-001 has been verified. Please start preparing the order.', 'order', '09-19-2026-001', 1, '2026-09-19 17:33:29'),
(134, 'staff', 'Order Preparation Required', 'Payment for Order 09-19-2026-001 has been verified. Please start preparing the order.', 'order', '09-19-2026-001', 1, '2026-09-19 17:33:29'),
(135, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 09-22-2026-001. Please verify.', 'payment', '09-22-2026-001', 1, '2026-09-22 09:21:27'),
(136, 'staff', 'New Payment Verification', 'Customer Customer submitted payment for Order 09-22-2026-001. Please verify.', 'payment', '09-22-2026-001', 1, '2026-09-22 09:21:27'),
(137, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 09-22-2026-002. Please verify.', 'payment', '09-22-2026-002', 1, '2026-09-22 09:22:30'),
(138, 'staff', 'New Payment Verification', 'Customer Customer submitted payment for Order 09-22-2026-002. Please verify.', 'payment', '09-22-2026-002', 1, '2026-09-22 09:22:30'),
(139, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 09-22-2026-003. Please verify.', 'payment', '09-22-2026-003', 1, '2026-09-22 09:33:21'),
(140, 'staff', 'New Payment Verification', 'Customer Customer submitted payment for Order 09-22-2026-003. Please verify.', 'payment', '09-22-2026-003', 1, '2026-09-22 09:33:21'),
(141, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 09-22-2026-004. Please verify.', 'payment', '09-22-2026-004', 1, '2026-09-22 09:40:02'),
(142, 'staff', 'New Payment Verification', 'Customer Customer submitted payment for Order 09-22-2026-004. Please verify.', 'payment', '09-22-2026-004', 1, '2026-09-22 09:40:02'),
(143, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 09-22-2026-005. Please verify.', 'payment', '09-22-2026-005', 1, '2026-09-22 09:41:58'),
(144, 'staff', 'New Payment Verification', 'Customer Customer submitted payment for Order 09-22-2026-005. Please verify.', 'payment', '09-22-2026-005', 1, '2026-09-22 09:41:58'),
(145, 'admin', 'Order Preparation Required', 'Payment for Order 09-22-2026-005 has been verified. Please start preparing the order.', 'order', '09-22-2026-005', 1, '2026-09-22 09:42:27'),
(146, 'staff', 'Order Preparation Required', 'Payment for Order 09-22-2026-005 has been verified. Please start preparing the order.', 'order', '09-22-2026-005', 1, '2026-09-22 09:42:27'),
(147, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 09-22-2026-005.', 'order', '09-22-2026-005', 1, '2026-09-22 09:42:55'),
(148, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 09-22-2026-005.', 'order', '09-22-2026-005', 1, '2026-09-22 09:42:55'),
(149, 'admin', 'Refund Request Received', 'Customer Customer requested a refund for Order 09-22-2026-005.', 'payment', '09-22-2026-005', 1, '2026-09-22 09:44:05'),
(150, 'admin', 'Refund Request Received', 'Customer Customer requested a refund for Order 09-22-2026-005.', 'payment', '09-22-2026-005', 1, '2026-09-22 09:44:09'),
(151, 'admin', 'New Payment Verification', 'Customer Gojo Satoru submitted payment for Order 09-24-2026-002. Please verify.', 'payment', '09-24-2026-002', 1, '2026-09-24 13:10:20'),
(152, 'staff', 'New Payment Verification', 'Customer Gojo Satoru submitted payment for Order 09-24-2026-002. Please verify.', 'payment', '09-24-2026-002', 1, '2026-09-24 13:10:20'),
(153, 'admin', 'Order Preparation Required', 'Payment for Order 09-24-2026-002 has been verified. Please start preparing the order.', 'order', '09-24-2026-002', 1, '2026-09-24 13:10:53'),
(154, 'staff', 'Order Preparation Required', 'Payment for Order 09-24-2026-002 has been verified. Please start preparing the order.', 'order', '09-24-2026-002', 1, '2026-09-24 13:10:53'),
(155, 'admin', 'New Payment Verification', 'Customer Gojo Satoru submitted payment for Order 09-24-2026-003. Please verify.', 'payment', '09-24-2026-003', 1, '2026-09-24 13:16:16'),
(156, 'staff', 'New Payment Verification', 'Customer Gojo Satoru submitted payment for Order 09-24-2026-003. Please verify.', 'payment', '09-24-2026-003', 1, '2026-09-24 13:16:16'),
(157, 'admin', 'Customer Flagged as Scammer', 'Customer ID 3 reached 3 rejected transactions and was automatically archived.', 'system', '3', 1, '2026-09-24 13:18:51'),
(158, 'admin', 'Order Preparation Required', 'Payment for Order 09-24-2026-003 has been verified. Please start preparing the order.', 'order', '09-24-2026-003', 1, '2026-09-24 13:20:10'),
(159, 'staff', 'Order Preparation Required', 'Payment for Order 09-24-2026-003 has been verified. Please start preparing the order.', 'order', '09-24-2026-003', 1, '2026-09-24 13:20:10'),
(160, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 09-24-2026-002.', 'order', '09-24-2026-002', 1, '2026-09-24 13:20:37'),
(161, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 09-24-2026-002.', 'order', '09-24-2026-002', 1, '2026-09-24 13:20:37'),
(162, 'admin', 'New Payment Verification', 'Customer Gojo Satoru submitted payment for Order 09-24-2026-004. Please verify.', 'payment', '09-24-2026-004', 1, '2026-09-24 13:28:30'),
(163, 'staff', 'New Payment Verification', 'Customer Gojo Satoru submitted payment for Order 09-24-2026-004. Please verify.', 'payment', '09-24-2026-004', 1, '2026-09-24 13:28:30'),
(164, 'admin', 'Order Preparation Required', 'Payment for Order 09-24-2026-004 has been verified. Please start preparing the order.', 'order', '09-24-2026-004', 1, '2026-09-24 13:28:56'),
(165, 'staff', 'Order Preparation Required', 'Payment for Order 09-24-2026-004 has been verified. Please start preparing the order.', 'order', '09-24-2026-004', 1, '2026-09-24 13:28:56'),
(166, 'admin', 'New Payment Verification', 'Customer Gojo Satoru submitted payment for Order 09-24-2026-005. Please verify.', 'payment', '09-24-2026-005', 1, '2026-09-24 13:32:39'),
(167, 'staff', 'New Payment Verification', 'Customer Gojo Satoru submitted payment for Order 09-24-2026-005. Please verify.', 'payment', '09-24-2026-005', 1, '2026-09-24 13:32:39'),
(168, 'admin', 'Order Preparation Required', 'Payment for Order 09-24-2026-005 has been verified. Please start preparing the order.', 'order', '09-24-2026-005', 1, '2026-09-24 13:41:56'),
(169, 'staff', 'Order Preparation Required', 'Payment for Order 09-24-2026-005 has been verified. Please start preparing the order.', 'order', '09-24-2026-005', 1, '2026-09-24 13:41:56'),
(170, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 09-24-2026-004.', 'order', '09-24-2026-004', 1, '2026-09-24 13:44:47'),
(171, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 09-24-2026-004.', 'order', '09-24-2026-004', 1, '2026-09-24 13:44:47'),
(172, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 09-24-2026-003.', 'order', '09-24-2026-003', 1, '2026-09-24 13:51:16'),
(173, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 09-24-2026-003.', 'order', '09-24-2026-003', 1, '2026-09-24 13:51:16'),
(174, 'admin', 'New Payment Verification', 'Customer Gojo Satoru submitted payment for Order 09-24-2026-006. Please verify.', 'payment', '09-24-2026-006', 1, '2026-09-24 13:52:07'),
(175, 'staff', 'New Payment Verification', 'Customer Gojo Satoru submitted payment for Order 09-24-2026-006. Please verify.', 'payment', '09-24-2026-006', 1, '2026-09-24 13:52:07'),
(176, 'admin', 'New Payment Verification', 'Customer Gojo Satoru submitted payment for Order 09-24-2026-007. Please verify.', 'payment', '09-24-2026-007', 1, '2026-09-24 13:56:35'),
(177, 'staff', 'New Payment Verification', 'Customer Gojo Satoru submitted payment for Order 09-24-2026-007. Please verify.', 'payment', '09-24-2026-007', 1, '2026-09-24 13:56:35'),
(178, 'admin', 'Order Preparation Required', 'Payment for Order 09-24-2026-006 has been verified. Please start preparing the order.', 'order', '09-24-2026-006', 1, '2026-09-24 13:57:57'),
(179, 'staff', 'Order Preparation Required', 'Payment for Order 09-24-2026-006 has been verified. Please start preparing the order.', 'order', '09-24-2026-006', 1, '2026-09-24 13:57:57'),
(180, 'admin', 'Order Preparation Required', 'Payment for Order 09-24-2026-007 has been verified. Please start preparing the order.', 'order', '09-24-2026-007', 1, '2026-09-24 13:58:13'),
(181, 'staff', 'Order Preparation Required', 'Payment for Order 09-24-2026-007 has been verified. Please start preparing the order.', 'order', '09-24-2026-007', 1, '2026-09-24 13:58:13'),
(182, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 09-24-2026-005.', 'order', '09-24-2026-005', 1, '2026-09-24 13:59:50'),
(183, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 09-24-2026-005.', 'order', '09-24-2026-005', 1, '2026-09-24 13:59:50'),
(184, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 09-24-2026-001. Please verify.', 'payment', '09-24-2026-001', 1, '2026-09-24 16:27:47'),
(185, 'staff', 'New Payment Verification', 'Customer Customer submitted payment for Order 09-24-2026-001. Please verify.', 'payment', '09-24-2026-001', 1, '2026-09-24 16:27:47'),
(186, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 09-24-2026-002. Please verify.', 'payment', '09-24-2026-002', 1, '2026-09-24 16:39:44'),
(187, 'all', 'New Support Message', 'Customer Customer sent a new message.', 'system', NULL, 1, '2026-10-02 08:15:19'),
(188, 'all', 'New Support Message', 'Customer rheycelj sent a new message.', 'system', NULL, 1, '2026-10-02 08:23:05'),
(189, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-06-2026-001. Please verify.', 'payment', '10-06-2026-001', 1, '2026-10-06 15:29:04'),
(190, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-06-2026-001. Please verify.', 'payment', '10-06-2026-001', 1, '2026-10-06 17:16:53'),
(191, 'admin', 'Order Preparation Required', 'Payment for Order 10-06-2026-001 has been verified. Please start preparing the order.', 'order', '10-06-2026-001', 1, '2026-10-06 17:17:10'),
(192, 'staff', 'Order Preparation Required', 'Payment for Order 10-06-2026-001 has been verified. Please start preparing the order.', 'order', '10-06-2026-001', 1, '2026-10-06 17:17:10'),
(193, 'admin', 'New Payment Verification', 'Customer Dennis Park submitted payment for Order 10-07-2026-002. Please verify.', 'payment', '10-07-2026-002', 1, '2026-10-07 15:56:23'),
(194, 'admin', 'New Payment Verification', 'Customer Dennis Park submitted payment for Order 10-07-2026-001. Please verify.', 'payment', '10-07-2026-001', 1, '2026-10-07 16:02:52'),
(195, 'admin', 'New Payment Verification', 'Customer Dennis Park submitted payment for Order 10-07-2026-002. Please verify.', 'payment', '10-07-2026-002', 1, '2026-10-07 16:13:44'),
(196, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-09-2026-002. Please verify.', 'payment', '10-09-2026-002', 1, '2026-10-09 15:36:58'),
(197, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-09-2026-003. Please verify.', 'payment', '10-09-2026-003', 1, '2026-10-09 15:41:13'),
(198, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-12-2026-001. Please verify.', 'payment', '10-12-2026-001', 1, '2026-10-12 05:00:36'),
(199, 'admin', 'Order Preparation Required', 'Payment for Order 10-12-2026-001 has been verified. Please start preparing the order.', 'order', '10-12-2026-001', 1, '2026-10-12 18:05:53'),
(200, 'staff', 'Order Preparation Required', 'Payment for Order 10-12-2026-001 has been verified. Please start preparing the order.', 'order', '10-12-2026-001', 1, '2026-10-12 18:05:53'),
(201, 'admin', 'Customer Flagged as Scammer', 'Customer ID 3 reached 3 rejected transactions and was automatically archived.', 'system', '3', 1, '2026-10-12 18:06:12'),
(202, 'admin', 'Customer Flagged as Scammer', 'Customer ID 3 reached 3 rejected transactions and was automatically archived.', 'system', '3', 1, '2026-10-12 18:06:34'),
(203, 'admin', 'Order Preparation Required', 'Payment for Order 10-07-2026-001 has been verified. Please start preparing the order.', 'order', '10-07-2026-001', 1, '2026-10-12 18:07:10'),
(204, 'staff', 'Order Preparation Required', 'Payment for Order 10-07-2026-001 has been verified. Please start preparing the order.', 'order', '10-07-2026-001', 1, '2026-10-12 18:07:10'),
(205, 'admin', 'Order Preparation Required', 'Payment for Order 10-07-2026-002 has been verified. Please start preparing the order.', 'order', '10-07-2026-002', 1, '2026-10-13 15:26:37'),
(206, 'staff', 'Order Preparation Required', 'Payment for Order 10-07-2026-002 has been verified. Please start preparing the order.', 'order', '10-07-2026-002', 1, '2026-10-13 15:26:37'),
(207, 'admin', 'Order Preparation Required', 'Payment for Order 10-06-2026-001 has been verified. Please start preparing the order.', 'order', '10-06-2026-001', 1, '2026-10-13 15:27:00'),
(208, 'staff', 'Order Preparation Required', 'Payment for Order 10-06-2026-001 has been verified. Please start preparing the order.', 'order', '10-06-2026-001', 1, '2026-10-13 15:27:00'),
(209, 'admin', 'Order Preparation Required', 'Payment for Order 09-24-2026-002 has been verified. Please start preparing the order.', 'order', '09-24-2026-002', 1, '2026-10-13 15:27:06'),
(210, 'staff', 'Order Preparation Required', 'Payment for Order 09-24-2026-002 has been verified. Please start preparing the order.', 'order', '09-24-2026-002', 1, '2026-10-13 15:27:06'),
(211, 'admin', 'Order Preparation Required', 'Payment for Order 09-24-2026-001 has been verified. Please start preparing the order.', 'order', '09-24-2026-001', 1, '2026-10-13 15:29:17'),
(212, 'staff', 'Order Preparation Required', 'Payment for Order 09-24-2026-001 has been verified. Please start preparing the order.', 'order', '09-24-2026-001', 1, '2026-10-13 15:29:17'),
(213, 'admin', 'Order Preparation Required', 'Payment for Order 09-22-2026-003 has been verified. Please start preparing the order.', 'order', '09-22-2026-003', 1, '2026-10-13 15:29:22'),
(214, 'staff', 'Order Preparation Required', 'Payment for Order 09-22-2026-003 has been verified. Please start preparing the order.', 'order', '09-22-2026-003', 1, '2026-10-13 15:29:22'),
(215, 'admin', 'Customer Flagged as Scammer', 'Customer ID 3 reached 3 rejected transactions and was automatically archived.', 'system', '3', 1, '2026-10-13 15:29:48'),
(216, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-13-2026-007. Please verify.', 'payment', '10-13-2026-007', 1, '2026-10-13 15:34:52'),
(217, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-13-2026-008. Please verify.', 'payment', '10-13-2026-008', 1, '2026-10-13 15:37:44'),
(218, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-20-26-001. Please verify.', 'payment', '10-20-26-001', 1, '2026-10-20 14:04:31'),
(219, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-20-26-002. Please verify.', 'payment', '10-20-26-002', 1, '2026-10-20 14:34:47'),
(220, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-20-26-003. Please verify.', 'payment', '10-20-26-003', 1, '2026-10-20 14:35:23'),
(221, 'admin', 'Order Preparation Required', 'Payment for Order 10-20-26-001 has been verified. Please start preparing the order.', 'order', '10-20-26-001', 1, '2026-10-20 14:36:10'),
(222, 'staff', 'Order Preparation Required', 'Payment for Order 10-20-26-001 has been verified. Please start preparing the order.', 'order', '10-20-26-001', 1, '2026-10-20 14:36:10'),
(223, 'admin', 'Order Preparation Required', 'Payment for Order 10-20-26-002 has been verified. Please start preparing the order.', 'order', '10-20-26-002', 1, '2026-10-20 14:36:13'),
(224, 'staff', 'Order Preparation Required', 'Payment for Order 10-20-26-002 has been verified. Please start preparing the order.', 'order', '10-20-26-002', 1, '2026-10-20 14:36:13'),
(225, 'admin', 'Order Preparation Required', 'Payment for Order 10-20-26-003 has been verified. Please start preparing the order.', 'order', '10-20-26-003', 1, '2026-10-20 14:36:24'),
(226, 'staff', 'Order Preparation Required', 'Payment for Order 10-20-26-003 has been verified. Please start preparing the order.', 'order', '10-20-26-003', 1, '2026-10-20 14:36:24'),
(227, 'all', 'New Support Message', 'Customer Customer sent a new message.', 'system', NULL, 0, '2026-10-20 14:41:03'),
(229, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 10-20-26-001.', 'order', '10-20-26-001', 1, '2026-10-20 15:07:18'),
(230, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 10-20-26-001.', 'order', '10-20-26-001', 1, '2026-10-20 15:07:18'),
(231, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 10-20-26-002.', 'order', '10-20-26-002', 1, '2026-10-20 15:07:30'),
(232, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 10-20-26-002.', 'order', '10-20-26-002', 1, '2026-10-20 15:07:30'),
(233, 'admin', 'Refund Request Received', 'Customer Customer requested a refund for Order 10-20-26-001.', 'payment', '10-20-26-001', 1, '2026-10-20 15:13:03'),
(234, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-21-26-008. Please verify.', 'payment', '10-21-26-008', 1, '2026-10-20 18:03:53'),
(235, 'admin', 'Order Preparation Required', 'Payment for Order 10-21-26-008 has been verified. Please start preparing the order.', 'order', '10-21-26-008', 1, '2026-10-20 18:04:27'),
(236, 'staff', 'Order Preparation Required', 'Payment for Order 10-21-26-008 has been verified. Please start preparing the order.', 'order', '10-21-26-008', 1, '2026-10-20 18:04:27'),
(237, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 10-21-26-008.', 'order', '10-21-26-008', 1, '2026-10-20 18:04:59'),
(238, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 10-21-26-008.', 'order', '10-21-26-008', 1, '2026-10-20 18:04:59'),
(239, 'admin', 'New Damaged Item Replacement Request', 'Customer Customer submitted a Damaged Item Replacement request for Order #10-21-26-008 (Cotton). Pending store review.', 'order', '10-21-26-008', 1, '2026-10-20 18:07:17'),
(240, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-21-26-009. Please verify.', 'payment', '10-21-26-009', 1, '2026-10-20 18:10:02'),
(241, 'admin', 'Order Preparation Required', 'Payment for Order 10-21-26-009 has been verified. Please start preparing the order.', 'order', '10-21-26-009', 1, '2026-10-20 18:10:10'),
(242, 'staff', 'Order Preparation Required', 'Payment for Order 10-21-26-009 has been verified. Please start preparing the order.', 'order', '10-21-26-009', 1, '2026-10-20 18:10:10'),
(243, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 10-21-26-009.', 'order', '10-21-26-009', 1, '2026-10-20 18:10:53'),
(244, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 10-21-26-009.', 'order', '10-21-26-009', 1, '2026-10-20 18:10:53'),
(245, 'admin', 'New Size/Color Exchange Request', 'Customer Customer submitted a Size/Color Exchange request for Order #10-21-26-009 (Cotton). Pending store review.', 'order', '10-21-26-009', 1, '2026-10-20 18:11:15'),
(246, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-21-26-010. Please verify.', 'payment', '10-21-26-010', 1, '2026-10-21 12:29:37'),
(247, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-21-26-011. Please verify.', 'payment', '10-21-26-011', 1, '2026-10-21 13:00:59'),
(248, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-21-26-012. Please verify.', 'payment', '10-21-26-012', 1, '2026-10-21 13:41:43'),
(249, 'admin', 'Order Preparation Required', 'Payment for Order 10-21-26-010 has been verified. Please start preparing the order.', 'order', '10-21-26-010', 1, '2026-10-21 13:41:51'),
(250, 'staff', 'Order Preparation Required', 'Payment for Order 10-21-26-010 has been verified. Please start preparing the order.', 'order', '10-21-26-010', 1, '2026-10-21 13:41:51'),
(251, 'admin', 'Order Preparation Required', 'Payment for Order 10-21-26-011 has been verified. Please start preparing the order.', 'order', '10-21-26-011', 1, '2026-10-21 13:41:55'),
(252, 'staff', 'Order Preparation Required', 'Payment for Order 10-21-26-011 has been verified. Please start preparing the order.', 'order', '10-21-26-011', 1, '2026-10-21 13:41:55'),
(253, 'admin', 'Order Preparation Required', 'Payment for Order 10-21-26-012 has been verified. Please start preparing the order.', 'order', '10-21-26-012', 1, '2026-10-21 13:42:02'),
(254, 'staff', 'Order Preparation Required', 'Payment for Order 10-21-26-012 has been verified. Please start preparing the order.', 'order', '10-21-26-012', 1, '2026-10-21 13:42:02'),
(255, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 10-21-26-010.', 'order', '10-21-26-010', 1, '2026-10-21 13:44:45'),
(256, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 10-21-26-010.', 'order', '10-21-26-010', 1, '2026-10-21 13:44:45'),
(257, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 10-21-26-011.', 'order', '10-21-26-011', 1, '2026-10-21 13:44:49'),
(258, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 10-21-26-011.', 'order', '10-21-26-011', 1, '2026-10-21 13:44:49'),
(259, 'admin', 'New Size/Color Exchange Request', 'Customer Customer submitted a Size/Color Exchange request for Order #10-21-26-010 (Polyester). Pending store review.', 'order', '10-21-26-010', 1, '2026-10-21 13:46:32'),
(260, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-21-26-013. Please verify.', 'payment', '10-21-26-013', 1, '2026-10-21 13:49:01'),
(261, 'admin', 'Customer Flagged as Scammer', 'Customer ID 3 reached 3 rejected transactions and was automatically archived.', 'system', '3', 1, '2026-10-21 13:49:12'),
(262, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-21-26-014. Please verify.', 'payment', '10-21-26-014', 1, '2026-10-21 13:50:33'),
(263, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-21-26-015. Please verify.', 'payment', '10-21-26-015', 1, '2026-10-21 14:53:40'),
(264, 'admin', 'Order Preparation Required', 'Payment for Order 10-21-26-015 has been verified. Please start preparing the order.', 'order', '10-21-26-015', 1, '2026-10-21 14:54:11'),
(265, 'staff', 'Order Preparation Required', 'Payment for Order 10-21-26-015 has been verified. Please start preparing the order.', 'order', '10-21-26-015', 1, '2026-10-21 14:54:11'),
(266, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 10-21-26-015.', 'order', '10-21-26-015', 1, '2026-10-21 15:00:47'),
(267, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 10-21-26-015.', 'order', '10-21-26-015', 1, '2026-10-21 15:00:47'),
(268, 'admin', 'New Size/Color Exchange Request', 'Customer Customer submitted a Size/Color Exchange request for Order #10-21-26-015 (Cotton). Pending store review.', 'order', '10-21-26-015', 1, '2026-10-21 15:01:08'),
(269, 'admin', 'New Size/Color Exchange Request', 'Customer Customer submitted a Size/Color Exchange request for Order #10-21-26-015 (Cotton). Pending store review.', 'order', '10-21-26-015', 1, '2026-10-21 15:59:56'),
(270, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-22-26-001. Please verify.', 'payment', '10-22-26-001', 1, '2026-10-21 16:01:46'),
(271, 'admin', 'Order Preparation Required', 'Payment for Order 10-22-26-001 has been verified. Please start preparing the order.', 'order', '10-22-26-001', 1, '2026-10-21 16:02:38'),
(272, 'staff', 'Order Preparation Required', 'Payment for Order 10-22-26-001 has been verified. Please start preparing the order.', 'order', '10-22-26-001', 1, '2026-10-21 16:02:38'),
(273, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 10-22-26-001.', 'order', '10-22-26-001', 1, '2026-10-21 16:04:01'),
(274, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 10-22-26-001.', 'order', '10-22-26-001', 1, '2026-10-21 16:04:01'),
(275, 'admin', 'New Damaged Item Replacement Request', 'Customer Customer submitted a Damaged Item Replacement request for Order #10-22-26-001 (Cotton). Pending store review.', 'order', '10-22-26-001', 1, '2026-10-21 16:04:53'),
(276, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-22-26-002. Please verify.', 'payment', '10-22-26-002', 1, '2026-10-21 16:07:48'),
(277, 'admin', 'Order Preparation Required', 'Payment for Order 10-22-26-002 has been verified. Please start preparing the order.', 'order', '10-22-26-002', 1, '2026-10-21 16:07:57'),
(278, 'staff', 'Order Preparation Required', 'Payment for Order 10-22-26-002 has been verified. Please start preparing the order.', 'order', '10-22-26-002', 1, '2026-10-21 16:07:57'),
(279, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 10-22-26-002.', 'order', '10-22-26-002', 1, '2026-10-21 16:09:05'),
(280, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 10-22-26-002.', 'order', '10-22-26-002', 1, '2026-10-21 16:09:05'),
(281, 'admin', 'New Size/Color Exchange Request', 'Customer Customer submitted a Size/Color Exchange request for Order #10-22-26-002 (Cotton). Pending store review.', 'order', '10-22-26-002', 1, '2026-10-21 16:10:31'),
(282, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-22-26-003. Please verify.', 'payment', '10-22-26-003', 1, '2026-10-21 16:50:59'),
(283, 'admin', 'Order Preparation Required', 'Payment for Order 10-22-26-003 has been verified. Please start preparing the order.', 'order', '10-22-26-003', 1, '2026-10-21 16:51:31'),
(284, 'staff', 'Order Preparation Required', 'Payment for Order 10-22-26-003 has been verified. Please start preparing the order.', 'order', '10-22-26-003', 1, '2026-10-21 16:51:31'),
(285, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 10-22-26-003.', 'order', '10-22-26-003', 1, '2026-10-21 16:51:59'),
(286, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 10-22-26-003.', 'order', '10-22-26-003', 1, '2026-10-21 16:51:59'),
(287, 'admin', 'New Size/Color Exchange Request', 'Customer Customer submitted a Size/Color Exchange request for Order #10-22-26-003 (Cotton). Pending store review.', 'order', '10-22-26-003', 1, '2026-10-21 16:52:27'),
(288, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-22-26-006. Please verify.', 'payment', '10-22-26-006', 1, '2026-10-21 17:08:42'),
(289, 'admin', 'Order Preparation Required', 'Payment for Order 10-22-26-006 has been verified. Please start preparing the order.', 'order', '10-22-26-006', 1, '2026-10-21 17:08:53'),
(290, 'staff', 'Order Preparation Required', 'Payment for Order 10-22-26-006 has been verified. Please start preparing the order.', 'order', '10-22-26-006', 1, '2026-10-21 17:08:53'),
(291, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 10-22-26-006.', 'order', '10-22-26-006', 1, '2026-10-21 17:09:24'),
(292, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 10-22-26-006.', 'order', '10-22-26-006', 1, '2026-10-21 17:09:24'),
(293, 'admin', 'New Size/Color Exchange Request', 'Customer Customer submitted a Size/Color Exchange request for Order #10-22-26-006 (Cotton). Pending store review.', 'order', '10-22-26-006', 1, '2026-10-21 17:17:31'),
(294, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-22-26-007. Please verify.', 'payment', '10-22-26-007', 1, '2026-10-21 17:32:07'),
(295, 'admin', 'Order Preparation Required', 'Payment for Order 10-22-26-007 has been verified. Please start preparing the order.', 'order', '10-22-26-007', 1, '2026-10-21 17:32:25'),
(296, 'staff', 'Order Preparation Required', 'Payment for Order 10-22-26-007 has been verified. Please start preparing the order.', 'order', '10-22-26-007', 1, '2026-10-21 17:32:25'),
(297, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 10-22-26-007.', 'order', '10-22-26-007', 1, '2026-10-21 17:33:25'),
(298, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 10-22-26-007.', 'order', '10-22-26-007', 1, '2026-10-21 17:33:25'),
(299, 'admin', 'New Size/Color Exchange Request', 'Customer Customer submitted a Size/Color Exchange request for Order #10-22-26-007 (Cotton). Pending store review.', 'order', '10-22-26-007', 1, '2026-10-21 17:33:39'),
(300, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-22-26-008. Please verify.', 'payment', '10-22-26-008', 1, '2026-10-21 17:37:12'),
(301, 'admin', 'Order Preparation Required', 'Payment for Order 10-22-26-008 has been verified. Please start preparing the order.', 'order', '10-22-26-008', 1, '2026-10-21 17:37:19'),
(302, 'staff', 'Order Preparation Required', 'Payment for Order 10-22-26-008 has been verified. Please start preparing the order.', 'order', '10-22-26-008', 1, '2026-10-21 17:37:19'),
(303, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 10-22-26-008.', 'order', '10-22-26-008', 1, '2026-10-21 17:37:46'),
(304, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 10-22-26-008.', 'order', '10-22-26-008', 1, '2026-10-21 17:37:46'),
(305, 'admin', 'New Damaged Item Replacement Request', 'Customer Customer submitted a Damaged Item Replacement request for Order #10-22-26-008 (Cotton). Pending store review.', 'order', '10-22-26-008', 1, '2026-10-21 17:38:41'),
(306, 'admin', 'New Damaged Item Replacement Request', 'Customer Customer submitted a Damaged Item Replacement request for Order #10-22-26-006 (Cotton). Pending store review.', 'order', '10-22-26-006', 1, '2026-10-21 17:40:29'),
(307, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-22-26-009. Please verify.', 'payment', '10-22-26-009', 1, '2026-10-21 17:50:41'),
(308, 'admin', 'Order Preparation Required', 'Payment for Order 10-22-26-009 has been verified. Please start preparing the order.', 'order', '10-22-26-009', 1, '2026-10-21 17:50:47'),
(309, 'staff', 'Order Preparation Required', 'Payment for Order 10-22-26-009 has been verified. Please start preparing the order.', 'order', '10-22-26-009', 1, '2026-10-21 17:50:47'),
(310, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 10-22-26-009.', 'order', '10-22-26-009', 1, '2026-10-21 17:51:00'),
(311, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 10-22-26-009.', 'order', '10-22-26-009', 1, '2026-10-21 17:51:00'),
(312, 'admin', 'New Damaged Item Replacement Request', 'Customer Customer submitted a Damaged Item Replacement request for Order #10-22-26-009 (Cotton). Pending store review.', 'order', '10-22-26-009', 1, '2026-10-21 17:51:25'),
(313, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-22-26-011. Please verify.', 'payment', '10-22-26-011', 1, '2026-10-21 18:31:55'),
(314, 'admin', 'Order Preparation Required', 'Payment for Order 10-22-26-011 has been verified. Please start preparing the order.', 'order', '10-22-26-011', 1, '2026-10-21 18:32:04'),
(315, 'staff', 'Order Preparation Required', 'Payment for Order 10-22-26-011 has been verified. Please start preparing the order.', 'order', '10-22-26-011', 1, '2026-10-21 18:32:04'),
(316, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 10-22-26-011.', 'order', '10-22-26-011', 1, '2026-10-21 18:32:41'),
(317, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 10-22-26-011.', 'order', '10-22-26-011', 1, '2026-10-21 18:32:41'),
(318, 'admin', 'New Size/Color Exchange Request', 'Customer Customer submitted a Size/Color Exchange request for Order #10-22-26-011 (Juki Oil). Pending store review.', 'order', '10-22-26-011', 1, '2026-10-21 18:33:50'),
(319, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-22-26-012. Please verify.', 'payment', '10-22-26-012', 1, '2026-10-21 18:36:24'),
(320, 'admin', 'Order Preparation Required', 'Payment for Order 10-22-26-012 has been verified. Please start preparing the order.', 'order', '10-22-26-012', 1, '2026-10-21 18:36:31'),
(321, 'staff', 'Order Preparation Required', 'Payment for Order 10-22-26-012 has been verified. Please start preparing the order.', 'order', '10-22-26-012', 1, '2026-10-21 18:36:31'),
(322, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 10-22-26-012.', 'order', '10-22-26-012', 1, '2026-10-21 18:36:58'),
(323, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 10-22-26-012.', 'order', '10-22-26-012', 1, '2026-10-21 18:36:58'),
(324, 'admin', 'New Size/Color Exchange Request', 'Customer Customer submitted a Size/Color Exchange request for Order #10-22-26-012 (Juki Oil). Pending store review.', 'order', '10-22-26-012', 1, '2026-10-21 18:37:22'),
(325, 'admin', 'New Size/Color Exchange Request', 'Customer Customer submitted a Size/Color Exchange request for Order #10-22-26-012 (Juki Oil). Pending store review.', 'order', '10-22-26-012', 1, '2026-10-21 18:41:33'),
(326, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-22-26-013. Please verify.', 'payment', '10-22-26-013', 1, '2026-10-21 19:14:05'),
(327, 'admin', 'Order Preparation Required', 'Payment for Order 10-22-26-013 has been verified. Please start preparing the order.', 'order', '10-22-26-013', 1, '2026-10-21 19:14:13'),
(328, 'staff', 'Order Preparation Required', 'Payment for Order 10-22-26-013 has been verified. Please start preparing the order.', 'order', '10-22-26-013', 1, '2026-10-21 19:14:13'),
(329, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 10-22-26-013.', 'order', '10-22-26-013', 1, '2026-10-21 19:14:47'),
(330, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 10-22-26-013.', 'order', '10-22-26-013', 1, '2026-10-21 19:14:47'),
(331, 'admin', 'New Size/Color Exchange Request', 'Customer Customer submitted a Size/Color Exchange request for Order #10-22-26-013 (Juki Oil). Pending store review.', 'order', '10-22-26-013', 1, '2026-10-21 19:15:07'),
(332, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-24-26-001. Please verify.', 'payment', '10-24-26-001', 1, '2026-10-24 06:29:03'),
(333, 'admin', 'Order Preparation Required', 'Payment for Order 10-24-26-001 has been verified. Please start preparing the order.', 'order', '10-24-26-001', 1, '2026-10-24 06:29:34'),
(334, 'staff', 'Order Preparation Required', 'Payment for Order 10-24-26-001 has been verified. Please start preparing the order.', 'order', '10-24-26-001', 1, '2026-10-24 06:29:34'),
(335, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 10-24-26-001.', 'order', '10-24-26-001', 1, '2026-10-24 06:32:23');
INSERT INTO `system_notifications` (`id`, `target_role`, `title`, `message`, `type`, `related_id`, `is_read`, `created_at`) VALUES
(336, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 10-24-26-001.', 'order', '10-24-26-001', 1, '2026-10-24 06:32:23'),
(337, 'admin', 'New Size/Color Exchange Request', 'Customer Customer submitted a Size/Color Exchange request for Order #10-24-26-001 (Juki Oil). Pending store review.', 'order', '10-24-26-001', 1, '2026-10-24 06:33:08'),
(338, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-24-26-002. Please verify.', 'payment', '10-24-26-002', 1, '2026-10-24 06:59:50'),
(339, 'admin', 'Order Preparation Required', 'Payment for Order 10-24-26-002 has been verified. Please start preparing the order.', 'order', '10-24-26-002', 1, '2026-10-24 07:00:08'),
(340, 'staff', 'Order Preparation Required', 'Payment for Order 10-24-26-002 has been verified. Please start preparing the order.', 'order', '10-24-26-002', 1, '2026-10-24 07:00:08'),
(341, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 10-24-26-002.', 'order', '10-24-26-002', 1, '2026-10-24 07:00:29'),
(342, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 10-24-26-002.', 'order', '10-24-26-002', 1, '2026-10-24 07:00:29'),
(343, 'admin', 'New Size/Color Exchange Request', 'Customer Customer submitted a Size/Color Exchange request for Order #10-24-26-002 (Juki Oil). Pending store review.', 'order', '10-24-26-002', 1, '2026-10-24 07:00:44'),
(344, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-24-26-003. Please verify.', 'payment', '10-24-26-003', 1, '2026-10-24 07:06:27'),
(345, 'admin', 'Order Preparation Required', 'Payment for Order 10-24-26-003 has been verified. Please start preparing the order.', 'order', '10-24-26-003', 1, '2026-10-24 07:06:42'),
(346, 'staff', 'Order Preparation Required', 'Payment for Order 10-24-26-003 has been verified. Please start preparing the order.', 'order', '10-24-26-003', 1, '2026-10-24 07:06:42'),
(347, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 10-24-26-003.', 'order', '10-24-26-003', 1, '2026-10-24 07:06:55'),
(348, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 10-24-26-003.', 'order', '10-24-26-003', 1, '2026-10-24 07:06:55'),
(349, 'admin', 'New Size/Color Exchange Request', 'Customer Customer submitted a Size/Color Exchange request for Order #10-24-26-003 (Cotton). Pending store review.', 'order', '10-24-26-003', 1, '2026-10-24 07:07:21'),
(350, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-24-26-004. Please verify.', 'payment', '10-24-26-004', 1, '2026-10-24 07:09:03'),
(351, 'admin', 'Order Preparation Required', 'Payment for Order 10-24-26-004 has been verified. Please start preparing the order.', 'order', '10-24-26-004', 1, '2026-10-24 07:09:16'),
(352, 'staff', 'Order Preparation Required', 'Payment for Order 10-24-26-004 has been verified. Please start preparing the order.', 'order', '10-24-26-004', 1, '2026-10-24 07:09:16'),
(353, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 10-24-26-004.', 'order', '10-24-26-004', 1, '2026-10-24 07:09:30'),
(354, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 10-24-26-004.', 'order', '10-24-26-004', 1, '2026-10-24 07:09:30'),
(355, 'admin', 'New Damaged Item Replacement Request', 'Customer Customer submitted a Damaged Item Replacement request for Order #10-24-26-004 (Cotton). Pending store review.', 'order', '10-24-26-004', 1, '2026-10-24 07:35:32'),
(356, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 10-31-26-003. Please verify.', 'payment', '10-31-26-003', 1, '2026-10-31 14:49:17'),
(357, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 11-01-26-001. Please verify.', 'payment', '11-01-26-001', 1, '2026-10-31 16:47:04'),
(358, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 11-01-26-002. Please verify.', 'payment', '11-01-26-002', 1, '2026-10-31 16:48:05'),
(359, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 11-02-26-009. Please verify.', 'payment', '11-02-26-009', 1, '2026-11-02 08:41:55'),
(360, 'admin', 'Order Preparation Required', 'Payment for Order 11-02-26-009 has been verified. Please start preparing the order.', 'order', '11-02-26-009', 1, '2026-11-02 08:42:23'),
(361, 'staff', 'Order Preparation Required', 'Payment for Order 11-02-26-009 has been verified. Please start preparing the order.', 'order', '11-02-26-009', 1, '2026-11-02 08:42:23'),
(362, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 11-02-26-009.', 'order', '11-02-26-009', 1, '2026-11-02 09:03:52'),
(363, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 11-02-26-009.', 'order', '11-02-26-009', 1, '2026-11-02 09:03:52'),
(364, 'admin', 'New Size/Color Exchange Request', 'Customer Customer submitted a Size/Color Exchange request for Order #11-02-26-009 (Zipper). Pending store review.', 'order', '11-02-26-009', 1, '2026-11-02 11:56:00'),
(365, 'admin', 'New Damaged Item Replacement Request', 'Customer Customer submitted a Damaged Item Replacement request for Order #10-21-26-011 (Cotton). Pending store review.', 'order', '10-21-26-011', 1, '2026-11-02 12:02:03'),
(366, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 11-02-26-013. Please verify.', 'payment', '11-02-26-013', 1, '2026-11-02 12:04:04'),
(367, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 11-02-26-014. Please verify.', 'payment', '11-02-26-014', 1, '2026-11-02 12:16:10'),
(368, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 11-02-26-015. Please verify.', 'payment', '11-02-26-015', 1, '2026-11-02 12:28:05'),
(369, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 11-02-26-016. Please verify.', 'payment', '11-02-26-016', 1, '2026-11-02 12:36:19'),
(370, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 11-02-26-017. Please verify.', 'payment', '11-02-26-017', 1, '2026-11-02 12:38:08'),
(371, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 11-02-26-018. Please verify.', 'payment', '11-02-26-018', 1, '2026-11-02 12:43:53'),
(372, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 11-02-26-019. Please verify.', 'payment', '11-02-26-019', 1, '2026-11-02 13:01:01'),
(373, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 11-02-26-020. Please verify.', 'payment', '11-02-26-020', 1, '2026-11-02 13:33:32'),
(374, 'all', 'Out of Stock Alert: Needle', 'Needle (Accessories • Item Code: 031) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '126', 1, '2026-11-09 19:43:25'),
(375, 'all', 'Out of Stock Alert: Nylon', 'Nylon (Threads • Color: Dark Mauve • Size: 2500m • Item Code: 043) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '138', 1, '2026-11-09 19:43:29'),
(376, 'all', 'Out of Stock Alert: Nylon', 'Nylon (Threads • Color: Dark Mauve • Size: 3500m • Item Code: 044) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '139', 1, '2026-11-09 19:43:33'),
(377, 'all', 'Out of Stock Alert: Nylon', 'Nylon (Threads • Color: Neon Green • Size: 2500m • Item Code: 045) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '140', 1, '2026-11-09 19:43:38'),
(378, 'all', 'Out of Stock Alert: Cotton', 'Cotton (Threads • Color: Indigo • Size: 2500m • Item Code: 050) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '145', 1, '2026-11-09 19:43:41'),
(379, 'all', 'Critical Stock Alert: Polyester', 'Polyester (Threads • Color: Rainbow • Size: 2500m • Item Code: 049) has reached CRITICAL STOCK level (12 of 100 units left • 12.0%). Please reorder soon.', 'stock_alert', '144', 1, '2026-11-09 19:43:45'),
(380, 'all', 'Critical Stock Alert: Nylon', 'Nylon (Threads • Color: Rainbow • Size: 2500m • Item Code: 029) has reached CRITICAL STOCK level (20 of 100 units left • 20.0%). Please reorder soon.', 'stock_alert', '122', 1, '2026-11-09 19:43:49'),
(381, 'all', 'Out of Stock Alert: Cotton', 'Cotton (Threads • Color: Pula • Size: 2500m • Item Code: 001) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '91', 1, '2026-11-09 22:43:19'),
(382, 'all', 'Out of Stock Alert: Needle', 'Needle (Accessories • Item Code: 031) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '126', 1, '2026-11-10 12:53:54'),
(383, 'all', 'Out of Stock Alert: Nylon', 'Nylon (Threads • Color: Dark Mauve • Size: 2500m • Item Code: 043) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '138', 1, '2026-11-10 12:53:59'),
(384, 'all', 'Out of Stock Alert: Nylon', 'Nylon (Threads • Color: Dark Mauve • Size: 3500m • Item Code: 044) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '139', 1, '2026-11-10 12:54:05'),
(385, 'all', 'Out of Stock Alert: Nylon', 'Nylon (Threads • Color: Neon Green • Size: 2500m • Item Code: 045) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '140', 1, '2026-11-10 12:54:10'),
(386, 'all', 'Out of Stock Alert: Cotton', 'Cotton (Threads • Color: Indigo • Size: 2500m • Item Code: 050) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '145', 1, '2026-11-10 12:54:15'),
(387, 'all', 'Critical Stock Alert: Polyester', 'Polyester (Threads • Color: Rainbow • Size: 2500m • Item Code: 049) has reached CRITICAL STOCK level (12 of 100 units left • 12.0%). Please reorder soon.', 'stock_alert', '144', 1, '2026-11-10 12:54:20'),
(388, 'all', 'Critical Stock Alert: Nylon', 'Nylon (Threads • Color: Rainbow • Size: 2500m • Item Code: 029) has reached CRITICAL STOCK level (20 of 100 units left • 20.0%). Please reorder soon.', 'stock_alert', '122', 1, '2026-11-10 12:54:24'),
(389, 'all', 'Out of Stock Alert: Needle', 'Needle (Accessories • Item Code: 031) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '126', 1, '2026-11-11 14:29:47'),
(390, 'all', 'Out of Stock Alert: Nylon', 'Nylon (Threads • Color: Dark Mauve • Size: 2500m • Item Code: 043) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '138', 1, '2026-11-11 14:29:53'),
(391, 'all', 'Out of Stock Alert: Nylon', 'Nylon (Threads • Color: Dark Mauve • Size: 3500m • Item Code: 044) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '139', 1, '2026-11-11 14:29:58'),
(392, 'all', 'Out of Stock Alert: Nylon', 'Nylon (Threads • Color: Neon Green • Size: 2500m • Item Code: 045) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '140', 1, '2026-11-11 14:30:04'),
(393, 'all', 'Out of Stock Alert: Cotton', 'Cotton (Threads • Color: Indigo • Size: 2500m • Item Code: 050) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '145', 1, '2026-11-11 14:30:12'),
(394, 'all', 'Critical Stock Alert: Polyester', 'Polyester (Threads • Color: Rainbow • Size: 2500m • Item Code: 049) has reached CRITICAL STOCK level (12 of 100 units left • 12.0%). Please reorder soon.', 'stock_alert', '144', 1, '2026-11-11 14:30:17'),
(395, 'all', 'Critical Stock Alert: Nylon', 'Nylon (Threads • Color: Rainbow • Size: 2500m • Item Code: 029) has reached CRITICAL STOCK level (20 of 100 units left • 20.0%). Please reorder soon.', 'stock_alert', '122', 1, '2026-11-11 14:30:21'),
(396, 'all', 'Critical Stock Alert: Cotton', 'Cotton (Threads • Color: Pink • Size: 3500m • Item Code: 002) has reached CRITICAL STOCK level (5 of 120 units left • 4.2%). Please reorder soon.', 'stock_alert', '92', 1, '2026-11-11 16:16:18'),
(397, 'all', 'Out of Stock Alert: Cotton', 'Cotton (Threads • Color: Yellow • Size: 5000m • Item Code: 003) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '93', 1, '2026-11-11 16:42:52'),
(398, 'all', 'Out of Stock Alert: Cotton', 'Cotton (Threads • Color: Yellow • Size: 5000m • Item Code: 003) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '93', 1, '2026-11-11 16:42:52'),
(399, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 11-12-26-003. Please verify.', 'payment', '11-12-26-003', 1, '2026-11-11 17:02:20'),
(400, 'admin', 'Order Preparation Required', 'Payment for Order 11-12-26-003 has been verified. Please start preparing the order.', 'order', '11-12-26-003', 1, '2026-11-11 17:04:33'),
(401, 'staff', 'Order Preparation Required', 'Payment for Order 11-12-26-003 has been verified. Please start preparing the order.', 'order', '11-12-26-003', 1, '2026-11-11 17:04:33'),
(402, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 11-12-26-004. Please verify.', 'payment', '11-12-26-004', 1, '2026-11-11 17:19:08'),
(403, 'admin', 'Order Preparation Required', 'Payment for Order 11-12-26-004 has been verified. Please start preparing the order.', 'order', '11-12-26-004', 1, '2026-11-11 17:19:57'),
(404, 'staff', 'Order Preparation Required', 'Payment for Order 11-12-26-004 has been verified. Please start preparing the order.', 'order', '11-12-26-004', 1, '2026-11-11 17:19:57'),
(405, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 11-12-26-004.', 'order', '11-12-26-004', 1, '2026-11-11 17:37:28'),
(406, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 11-12-26-004.', 'order', '11-12-26-004', 1, '2026-11-11 17:37:28'),
(407, 'admin', 'Out of Stock Alert: Cotton', 'Cotton (Threads • Color: Yellow • Size: 5000m • Item Code: 003) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '93', 1, '2026-11-12 11:40:24'),
(408, 'staff', 'Out of Stock Alert: Cotton', 'Cotton (Threads • Color: Yellow • Size: 5000m • Item Code: 003) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '93', 1, '2026-11-12 11:40:24'),
(409, 'admin', 'Out of Stock Alert: Needle', 'Needle (Accessories • Item Code: 031) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '126', 1, '2026-11-12 11:40:29'),
(410, 'staff', 'Out of Stock Alert: Needle', 'Needle (Accessories • Item Code: 031) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '126', 1, '2026-11-12 11:40:29'),
(411, 'admin', 'Out of Stock Alert: Nylon', 'Nylon (Threads • Color: Dark Mauve • Size: 2500m • Item Code: 043) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '138', 1, '2026-11-12 11:40:33'),
(412, 'staff', 'Out of Stock Alert: Nylon', 'Nylon (Threads • Color: Dark Mauve • Size: 2500m • Item Code: 043) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '138', 1, '2026-11-12 11:40:33'),
(413, 'admin', 'Out of Stock Alert: Nylon', 'Nylon (Threads • Color: Dark Mauve • Size: 3500m • Item Code: 044) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '139', 1, '2026-11-12 11:40:38'),
(414, 'staff', 'Out of Stock Alert: Nylon', 'Nylon (Threads • Color: Dark Mauve • Size: 3500m • Item Code: 044) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '139', 1, '2026-11-12 11:40:38'),
(415, 'admin', 'Out of Stock Alert: Nylon', 'Nylon (Threads • Color: Neon Green • Size: 2500m • Item Code: 045) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '140', 1, '2026-11-12 11:40:42'),
(416, 'staff', 'Out of Stock Alert: Nylon', 'Nylon (Threads • Color: Neon Green • Size: 2500m • Item Code: 045) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '140', 1, '2026-11-12 11:40:42'),
(417, 'admin', 'Out of Stock Alert: Cotton', 'Cotton (Threads • Color: Indigo • Size: 2500m • Item Code: 050) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '145', 1, '2026-11-12 11:40:46'),
(418, 'staff', 'Out of Stock Alert: Cotton', 'Cotton (Threads • Color: Indigo • Size: 2500m • Item Code: 050) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '145', 1, '2026-11-12 11:40:46'),
(419, 'admin', 'Critical Stock Alert: Polyester', 'Polyester (Threads • Color: Rainbow • Size: 2500m • Item Code: 049) has reached CRITICAL STOCK level (12 of 100 units left • 12.0%). Please reorder soon.', 'stock_alert', '144', 1, '2026-11-12 11:40:50'),
(420, 'staff', 'Critical Stock Alert: Polyester', 'Polyester (Threads • Color: Rainbow • Size: 2500m • Item Code: 049) has reached CRITICAL STOCK level (12 of 100 units left • 12.0%). Please reorder soon.', 'stock_alert', '144', 1, '2026-11-12 11:40:50'),
(421, 'admin', 'Critical Stock Alert: Nylon', 'Nylon (Threads • Color: Rainbow • Size: 2500m • Item Code: 029) has reached CRITICAL STOCK level (20 of 100 units left • 20.0%). Please reorder soon.', 'stock_alert', '122', 1, '2026-11-12 11:40:54'),
(422, 'staff', 'Critical Stock Alert: Nylon', 'Nylon (Threads • Color: Rainbow • Size: 2500m • Item Code: 029) has reached CRITICAL STOCK level (20 of 100 units left • 20.0%). Please reorder soon.', 'stock_alert', '122', 1, '2026-11-12 11:40:54'),
(423, 'admin', 'Out of Stock Alert: Juki Oil', 'Juki Oil (Supplies • Size: 1/2 gallon • Item Code: 021) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '111', 1, '2026-11-12 12:17:58'),
(424, 'staff', 'Out of Stock Alert: Juki Oil', 'Juki Oil (Supplies • Size: 1/2 gallon • Item Code: 021) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '111', 1, '2026-11-12 12:17:58'),
(425, 'admin', 'Out of Stock Alert: Cotton', 'Cotton (Threads • Color: Yellow • Size: 5000m • Item Code: 003) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '93', 1, '2026-11-14 08:22:15'),
(426, 'staff', 'Out of Stock Alert: Cotton', 'Cotton (Threads • Color: Yellow • Size: 5000m • Item Code: 003) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '93', 1, '2026-11-14 08:22:15'),
(427, 'admin', 'Out of Stock Alert: Juki Oil', 'Juki Oil (Supplies • Size: 1/2 gallon • Item Code: 021) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '111', 1, '2026-11-14 08:22:18'),
(428, 'staff', 'Out of Stock Alert: Juki Oil', 'Juki Oil (Supplies • Size: 1/2 gallon • Item Code: 021) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '111', 1, '2026-11-14 08:22:18'),
(429, 'admin', 'Out of Stock Alert: Needle', 'Needle (Accessories • Item Code: 031) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '126', 1, '2026-11-14 08:22:23'),
(430, 'staff', 'Out of Stock Alert: Needle', 'Needle (Accessories • Item Code: 031) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '126', 1, '2026-11-14 08:22:23'),
(431, 'admin', 'Out of Stock Alert: Cotton', 'Cotton (Threads • Color: Red • Size: 2500m • Item Code: 001) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '91', 1, '2026-11-14 19:39:34'),
(432, 'staff', 'Out of Stock Alert: Cotton', 'Cotton (Threads • Color: Red • Size: 2500m • Item Code: 001) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '91', 1, '2026-11-14 19:39:34'),
(433, 'admin', 'Critical Stock Alert: Cotton', 'Cotton (Threads • Color: Red • Size: 2500m • Item Code: 001) has reached CRITICAL STOCK level (1 of 100 units left • 1.0%). Please reorder soon.', 'stock_alert', '91', 1, '2026-11-14 19:56:17'),
(434, 'staff', 'Critical Stock Alert: Cotton', 'Cotton (Threads • Color: Red • Size: 2500m • Item Code: 001) has reached CRITICAL STOCK level (1 of 100 units left • 1.0%). Please reorder soon.', 'stock_alert', '91', 1, '2026-11-14 19:56:17'),
(435, 'admin', 'Out of Stock Alert: Cotton', 'Cotton (Threads • Color: Red • Size: 2500m • Item Code: 001) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '91', 1, '2026-11-14 19:56:42'),
(436, 'staff', 'Out of Stock Alert: Cotton', 'Cotton (Threads • Color: Red • Size: 2500m • Item Code: 001) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '91', 1, '2026-11-14 19:56:42'),
(437, 'admin', 'Critical Stock Alert: Needle', 'Needle (Accessories • Color: Local • Size: Pack • Item Code: 017) has reached CRITICAL STOCK level (20 of 100 units left • 20.0%). Please reorder soon.', 'stock_alert', '107', 1, '2026-11-17 11:25:19'),
(438, 'staff', 'Critical Stock Alert: Needle', 'Needle (Accessories • Color: Local • Size: Pack • Item Code: 017) has reached CRITICAL STOCK level (20 of 100 units left • 20.0%). Please reorder soon.', 'stock_alert', '107', 1, '2026-11-17 11:25:19'),
(439, 'admin', 'Out of Stock Alert: Nylon', 'Nylon (Threads • Color: Black • Size: 5000m • Item Code: 009) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '99', 1, '2026-11-17 11:29:28'),
(440, 'staff', 'Out of Stock Alert: Nylon', 'Nylon (Threads • Color: Black • Size: 5000m • Item Code: 009) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '99', 1, '2026-11-17 11:29:28'),
(441, 'admin', 'Low Stock Alert: Cotton', 'Cotton (Threads • Color: Red • Size: 2500m • Item Code: 001) has reached LOW STOCK level (30 of 100 units left • 30.0%). Consider restocking soon.', 'stock_alert', '91', 1, '2026-11-17 11:49:40'),
(442, 'staff', 'Low Stock Alert: Cotton', 'Cotton (Threads • Color: Red • Size: 2500m • Item Code: 001) has reached LOW STOCK level (30 of 100 units left • 30.0%). Consider restocking soon.', 'stock_alert', '91', 1, '2026-11-17 11:49:40'),
(443, 'admin', 'Low Stock Alert: Nylon', 'Nylon (Threads • Color: Black • Size: 3500m • Item Code: 008) has reached LOW STOCK level (41 of 100 units left • 41.0%). Consider restocking soon.', 'stock_alert', '98', 1, '2026-11-17 11:50:35'),
(444, 'staff', 'Low Stock Alert: Nylon', 'Nylon (Threads • Color: Black • Size: 3500m • Item Code: 008) has reached LOW STOCK level (41 of 100 units left • 41.0%). Consider restocking soon.', 'stock_alert', '98', 1, '2026-11-17 11:50:35'),
(445, 'admin', 'Critical Stock Alert: Nylon', 'Nylon (Threads • Color: White • Size: 3500m • Item Code: 011) has reached CRITICAL STOCK level (20 of 100 units left • 20.0%). Please reorder soon.', 'stock_alert', '101', 1, '2026-11-17 11:50:42'),
(446, 'staff', 'Critical Stock Alert: Nylon', 'Nylon (Threads • Color: White • Size: 3500m • Item Code: 011) has reached CRITICAL STOCK level (20 of 100 units left • 20.0%). Please reorder soon.', 'stock_alert', '101', 1, '2026-11-17 11:50:42'),
(447, 'admin', 'Out of Stock Alert: Zipper', 'Zipper (Accessories • Size: Big • Item Code: 052) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '147', 1, '2026-11-17 12:01:23'),
(448, 'staff', 'Out of Stock Alert: Zipper', 'Zipper (Accessories • Size: Big • Item Code: 052) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '147', 1, '2026-11-17 12:01:23'),
(449, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 11-17-26-007. Please verify.', 'payment', '11-17-26-007', 1, '2026-11-17 13:17:22'),
(450, 'admin', 'Order Preparation Required', 'Payment for Order 11-17-26-007 has been verified. Please start preparing the order.', 'order', '11-17-26-007', 1, '2026-11-17 13:17:40'),
(451, 'staff', 'Order Preparation Required', 'Payment for Order 11-17-26-007 has been verified. Please start preparing the order.', 'order', '11-17-26-007', 1, '2026-11-17 13:17:40'),
(452, 'admin', 'Order Completed', 'Customer has confirmed receipt of Order 11-17-26-007.', 'order', '11-17-26-007', 1, '2026-11-17 13:18:00'),
(453, 'staff', 'Order Completed', 'Customer has confirmed receipt of Order 11-17-26-007.', 'order', '11-17-26-007', 1, '2026-11-17 13:18:00'),
(454, 'admin', 'New Size/Color Exchange Request', 'Customer Customer submitted a Size/Color Exchange request for Order #11-17-26-007 (Cotton). Pending store review.', 'order', '11-17-26-007', 1, '2026-11-17 13:18:28'),
(455, 'admin', 'New Payment Verification', 'Customer Customer submitted payment for Order 11-17-26-008. Please verify.', 'payment', '11-17-26-008', 1, '2026-11-17 14:24:36'),
(456, 'admin', 'Out of Stock Alert: Nylon', 'Nylon (Threads • Color: Black • Size: 5000m • Item Code: 009) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '99', 1, '2026-11-18 06:20:29'),
(457, 'staff', 'Out of Stock Alert: Nylon', 'Nylon (Threads • Color: Black • Size: 5000m • Item Code: 009) is completely OUT OF STOCK (0 units left). Customer orders cannot be fulfilled until restocked.', 'stock_alert', '99', 1, '2026-11-18 06:20:29'),
(458, 'admin', 'Critical Stock Alert: Nylon', 'Nylon (Threads • Color: White • Size: 3500m • Item Code: 011) has reached CRITICAL STOCK level (20 of 100 units left • 20.0%). Please reorder soon.', 'stock_alert', '101', 1, '2026-11-18 06:20:32'),
(459, 'staff', 'Critical Stock Alert: Nylon', 'Nylon (Threads • Color: White • Size: 3500m • Item Code: 011) has reached CRITICAL STOCK level (20 of 100 units left • 20.0%). Please reorder soon.', 'stock_alert', '101', 1, '2026-11-18 06:20:32'),
(460, 'admin', 'Critical Stock Alert: Needle', 'Needle (Accessories • Color: Local • Size: Pack • Item Code: 017) has reached CRITICAL STOCK level (20 of 100 units left • 20.0%). Please reorder soon.', 'stock_alert', '107', 1, '2026-11-18 06:20:36'),
(461, 'staff', 'Critical Stock Alert: Needle', 'Needle (Accessories • Color: Local • Size: Pack • Item Code: 017) has reached CRITICAL STOCK level (20 of 100 units left • 20.0%). Please reorder soon.', 'stock_alert', '107', 1, '2026-11-18 06:20:36'),
(462, 'admin', 'Low Stock Alert: Cotton', 'Cotton (Threads • Color: Red • Size: 2500m • Item Code: 001) has reached LOW STOCK level (26 of 100 units left • 26.0%). Consider restocking soon.', 'stock_alert', '91', 1, '2026-11-18 06:20:40'),
(463, 'staff', 'Low Stock Alert: Cotton', 'Cotton (Threads • Color: Red • Size: 2500m • Item Code: 001) has reached LOW STOCK level (26 of 100 units left • 26.0%). Consider restocking soon.', 'stock_alert', '91', 1, '2026-11-18 06:20:40'),
(464, 'admin', 'Low Stock Alert: Nylon', 'Nylon (Threads • Color: Black • Size: 3500m • Item Code: 008) has reached LOW STOCK level (41 of 100 units left • 41.0%). Consider restocking soon.', 'stock_alert', '98', 1, '2026-11-18 06:20:43'),
(465, 'staff', 'Low Stock Alert: Nylon', 'Nylon (Threads • Color: Black • Size: 3500m • Item Code: 008) has reached LOW STOCK level (41 of 100 units left • 41.0%). Consider restocking soon.', 'stock_alert', '98', 1, '2026-11-18 06:20:43');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` mediumtext NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`) VALUES
(192, 'timezone', 'Asia/Manila'),
(193, 'theme', 'light'),
(194, 'language', 'Filipino'),
(195, 'email_alerts', '1'),
(196, 'stock_alerts', '1'),
(397, 'business_name', 'Betty Threads'),
(398, 'business_address', 'National Road, Barangay Muzon, T.R.'),
(399, 'business_email', 'adminbettythread@gmail.com'),
(400, 'business_phone', '09167783740'),
(401, 'business_description', 'Welcome to Betty Threads! We are your premier source for high-quality fabrics, sewing threads, and accessories. We pride ourselves on providing the best materials for all your tailoring and fashion design needs.'),
(626, 'admin_verification_password', 'Bettyadmin123'),
(714, 'session_timeout_minutes', '60');

-- --------------------------------------------------------

--
-- Table structure for table `terms_and_conditions`
--

CREATE TABLE `terms_and_conditions` (
  `id` int(11) NOT NULL,
  `content` longtext NOT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `terms_and_conditions`
--

INSERT INTO `terms_and_conditions` (`id`, `content`, `is_published`, `updated_by`, `updated_at`) VALUES
(1, '<p>Welcome to Betty Threads. By accessing our website or placing an order, you agree to comply with and be bound by the following Terms and Conditions. Please read them carefully before making a purchase.</p><h2>1. Acceptance of Terms </h2><p>By using this website, creating an account, or placing an order, you acknowledge that you have read, understood, and agreed to these Terms and Conditions.</p><h2>2. Products</h2><p>Betty Threads offers threads, fabrics, sewing materials, tailoring accessories, and other related products. While we strive to provide accurate product descriptions and images, actual colors and appearances may vary slightly due to screen settings, lighting, or manufacturer variations.</p><h2>3. Pricing</h2><ul><li>All prices are displayed in Philippine Pesos (PHP).</li><li>Prices are subject to change without prior notice.</li></ul><h2>4. Orders and Payment</h2><ul><li>Full payment is required before an order is processed or released.</li><li>Orders will only be confirmed after successful payment verification.</li><li>We reserve the right to cancel or reject any order due to payment issues, pricing errors, suspected fraudulent activity, or product unavailability.</li></ul><h2>5. Delivery</h2><ul><li>Deliveries are handled exclusively by third-party courier or delivery service providers selected by the customer or made available during checkout.</li><li>Delivery schedules depend on the courier\'s operations and service availability.</li><li>Once an order has been handed over to the courier, Betty Threads is not responsible for delays, failed deliveries, damaged packages during transit, lost parcels, or any other issues caused by the courier or delivery service.</li><li>Customers are responsible for providing complete and accurate delivery information.</li></ul><h2>6. Returns and Refunds</h2><p>Returns and refunds are accepted only under the following conditions:</p><ul><li>The wrong item was received.</li><li>The item is defective upon receipt.</li><li>The item received does not match the confirmed order.</li></ul><p>The following conditions also apply:</p><ul><li>Requests for returns or refunds must be made within 7 days from the date the order is received.</li><li>The product must be unused, in its original condition, and in its original packaging.</li><li>All returns, exchanges, and refund requests must be processed in person at the Betty Threads physical store. Requests made through delivery riders, courier services, or online channels will not be accommodated.</li><li>Customers must present the official receipt or proof of purchase when requesting a return or refund.</li><li>Refunds will only be issued after the returned item has been inspected and approved by Betty Threads.</li></ul><p>The following items are not eligible for return or refund:</p><ul><li>Products damaged due to misuse, mishandling, or improper storage by the customer.</li><li>Cut fabrics, customized products, or specially ordered items.</li><li>Products without proof of purchase.</li></ul><h2>7. User Accounts</h2><p>Customers are responsible for maintaining the confidentiality of their account credentials. Any activity performed using their account is their responsibility.</p><h2>8. Prohibited Use</h2><p>Users agree not to:</p><ul><li>Provide false or misleading information.</li><li>Attempt to gain unauthorized access to the website or its systems.</li><li>Use the website for unlawful or fraudulent purposes.</li><li>Interfere with or disrupt the operation or security of the website.</li></ul><h2>9. Intellectual Property</h2><p>All content on this website, including text, images, graphics, logos, product descriptions, and other materials, is the property of Betty Threads unless otherwise stated. Unauthorized reproduction, distribution, or commercial use of any content is prohibited.</p><h2>10. Limitation of Liability</h2><p>To the fullest extent permitted by law, Betty Threads shall not be liable for any indirect, incidental, or consequential damages arising from the use of our website, products, or third-party delivery services.</p><h2>11. Changes to the Terms</h2><p>Betty Threads reserves the right to update or modify these Terms and Conditions at any time without prior notice. Continued use of the website after changes have been posted constitutes acceptance of the revised Terms.</p><h2>12. Governing Law</h2><p>These Terms and Conditions shall be governed by and interpreted in accordance with the laws of the Republic of the Philippines.</p>', 1, 1, '2026-11-12 22:26:22');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `sale_id` int(11) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `customer_name` varchar(120) NOT NULL,
  `customer_phone` varchar(50) DEFAULT NULL,
  `reference_no` varchar(80) NOT NULL,
  `proof_path` varchar(255) DEFAULT NULL,
  `proof_label` varchar(120) DEFAULT 'View Attachment',
  `amount` decimal(10,2) NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'Pending',
  `rejection_reason` text DEFAULT NULL,
  `transaction_date` datetime NOT NULL,
  `refund_proof_path` varchar(255) DEFAULT NULL,
  `refund_reference_no` varchar(80) DEFAULT NULL,
  `shipping_method` enum('pickup','delivery') NOT NULL DEFAULT 'pickup',
  `delivery_address` text DEFAULT NULL,
  `province` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `barangay` varchar(100) DEFAULT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `seller_message` text DEFAULT NULL,
  `fulfillment_status` enum('Verified','Preparing','Ready','Completed') NOT NULL DEFAULT 'Verified',
  `replacement_type` varchar(50) DEFAULT NULL,
  `replacement_status` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `sale_id`, `customer_id`, `processed_by`, `customer_name`, `customer_phone`, `reference_no`, `proof_path`, `proof_label`, `amount`, `status`, `rejection_reason`, `transaction_date`, `refund_proof_path`, `refund_reference_no`, `shipping_method`, `delivery_address`, `province`, `city`, `barangay`, `postal_code`, `latitude`, `longitude`, `seller_message`, `fulfillment_status`, `replacement_type`, `replacement_status`) VALUES
(142, 166, NULL, NULL, 'Walk-in', NULL, 'REF-435AE85EC0', NULL, 'View Attachment', 58.00, 'Verified', NULL, '2026-05-13 08:25:53', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(143, 167, 3, NULL, 'Customer', NULL, '1234567890', 'uploads/payment_proofs/proof_1778632412_0_4973.png', NULL, 20.00, 'Verified', NULL, '2026-05-13 08:33:32', NULL, NULL, 'delivery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', NULL, NULL),
(144, 168, NULL, 2, 'Walk-in Customer', NULL, 'REF-BCFD3EC716', NULL, 'View Attachment', 30.00, 'Verified', NULL, '2026-05-14 20:37:34', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(145, 169, NULL, NULL, 'Walk-in', NULL, 'REF-C0E8361D0B', NULL, 'View Attachment', 3980.00, 'Verified', NULL, '2026-05-15 13:07:17', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(146, 170, 3, NULL, 'Customer', NULL, '7041484549172', 'uploads/payment_proofs/proof_1783034554_0_6413.jpg', NULL, 30.00, 'Rejected', 'rejected yan gago hahahahahha', '2026-07-03 07:22:34', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(147, 171, NULL, NULL, 'Mario', NULL, '7041484549172', 'uploads/payment_proofs/proof_1783127462_0_7479.jpg', NULL, 5970.00, 'Verified', NULL, '2026-07-04 09:11:02', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Ready', NULL, NULL),
(148, 172, 3, NULL, 'Customer', NULL, '7041484549172', 'uploads/payment_proofs/proof_1783494533_0_1120.jpg', NULL, 130.00, 'Rejected', 'bobo mali gcash mo hahahahaha tanginamo', '2026-07-08 15:08:53', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(149, 173, NULL, NULL, 'Walk-in', NULL, 'REF-7CF738E0F3', NULL, 'View Attachment', 5400.00, 'Verified', NULL, '2026-07-17 15:24:49', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(150, 174, NULL, NULL, 'Walk-in', NULL, 'REF-76D5B18182', NULL, 'View Attachment', 1508.00, 'Verified', NULL, '2026-07-17 18:54:26', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(151, 175, NULL, NULL, 'Walk-in', NULL, 'REF-450719736B', NULL, 'View Attachment', 180.00, 'Verified', NULL, '2026-07-18 21:25:17', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(152, 176, 3, NULL, 'Customer', NULL, '80430055326850', 'uploads/payment_proofs/proof_1784384015_0_9544.jpg', NULL, 900.00, 'Verified', NULL, '2026-07-18 22:13:35', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', NULL, NULL),
(153, 177, NULL, 2, 'Walk-in Customer', NULL, 'REF-CE5BC68122', NULL, 'View Attachment', 450.00, 'Verified', NULL, '2026-07-18 23:00:47', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(154, 179, NULL, 2, 'Walk-in Customer', NULL, 'REF-017444EEC3', NULL, 'View Attachment', 90.00, 'Verified', NULL, '2026-07-19 23:28:10', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(155, 180, NULL, NULL, 'Walk-in', NULL, 'REF-A54573B0FF', NULL, 'View Attachment', 20.00, 'Verified', NULL, '2026-07-19 23:32:31', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(156, 181, NULL, 2, 'Walk-in Customer', NULL, 'REF-0B98E4DB76', NULL, 'View Attachment', 35.00, 'Verified', NULL, '2026-07-26 22:37:11', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(157, 182, NULL, NULL, 'Walk-in', NULL, 'REF-B639EDE556', NULL, 'View Attachment', 35.00, 'Verified', NULL, '2026-07-31 10:21:47', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(158, 183, NULL, NULL, 'Walk-in', NULL, 'REF-B8E46036C3', NULL, 'View Attachment', 35.00, 'Verified', NULL, '2026-07-31 10:31:23', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(159, 184, NULL, NULL, 'Walk-in', NULL, 'REF-745F17D27A', NULL, 'View Attachment', 980.00, 'Refunded', 'Refunded by Admin. Receipt uploaded.', '2026-08-01 16:12:00', 'uploads/refunds/refund_159_1785571961.webp', NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(160, NULL, 24, NULL, 'Mario Buenaoro', NULL, '7041484549172', 'uploads/payment_proofs/proof_1785572635_0_9955.jpg', NULL, 40.00, 'Verified', NULL, '2026-08-01 16:23:55', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', NULL, NULL),
(161, 186, NULL, NULL, 'Walk-in', NULL, 'REF-1079DE51E4', NULL, 'View Attachment', 6650.00, 'Verified', NULL, '2026-08-05 17:29:18', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(162, 187, NULL, NULL, 'Walk-in', NULL, 'REF-EB0C7258C4', NULL, 'View Attachment', 5700.00, 'Verified', NULL, '2026-08-05 17:30:07', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(163, 188, NULL, NULL, 'Walk-in', NULL, 'REF-9C34AD3AE0', NULL, 'View Attachment', 5250.00, 'Verified', NULL, '2026-08-05 17:46:14', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(164, 189, NULL, NULL, 'Walk-in', NULL, 'REF-4D2489084F', NULL, 'View Attachment', 20.00, 'Verified', NULL, '2026-09-14 22:05:23', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(165, 190, NULL, NULL, 'Walk-in', NULL, 'REF-4D3A2F7049', NULL, 'View Attachment', 20.00, 'Verified', NULL, '2026-09-14 22:12:21', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(166, 191, NULL, NULL, 'Walk-in', NULL, 'REF-0E4A57EA4B', NULL, 'View Attachment', 590.00, 'Verified', NULL, '2026-09-14 22:29:24', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(167, 195, NULL, NULL, 'Walk-in', NULL, 'REF-07C794616F', NULL, 'View Attachment', 20.00, 'Verified', NULL, '2026-09-15 21:57:12', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(168, 196, NULL, NULL, 'Walk-in', NULL, 'REF-4B4881D3AC', NULL, 'View Attachment', 20.00, 'Verified', NULL, '2026-09-16 23:09:28', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(169, 197, 3, NULL, 'Customer', NULL, '7041484549172', 'uploads/payment_proofs/proof_1789831003_0_2326.jpg', NULL, 20.00, 'Verified', NULL, '2026-09-19 23:16:43', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', NULL, NULL),
(170, 198, 3, NULL, 'Customer', NULL, '7041484549172', 'uploads/payment_proofs/proof_1789831332_0_8127.jpg', NULL, 20.00, 'Verified', NULL, '2026-09-19 23:22:12', NULL, NULL, 'delivery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', NULL, NULL),
(171, 199, 3, NULL, 'Customer', NULL, '7041484549172', 'uploads/payment_proofs/proof_1789839151_0_9841.jpg', NULL, 420.00, 'Verified', NULL, '2026-09-20 01:32:31', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(172, 200, 3, NULL, 'Customer', NULL, '7041484549172', 'uploads/payment_proofs/proof_1790068887_0_7683.jpg', NULL, 174.00, 'Refunded', 'Refunded by Admin. Receipt uploaded.', '2026-09-22 17:21:27', 'uploads/refunds/refund_172_1791905490.png', NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(173, 201, 3, NULL, 'Customer', NULL, '7041484549172', 'uploads/payment_proofs/proof_1790068950_0_8769.jpg', NULL, 20.00, 'Rejected', 'Reference number cannot be found', '2026-09-22 17:22:30', NULL, NULL, 'delivery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(174, 202, 3, NULL, 'Customer', NULL, '7041484549172', 'uploads/payment_proofs/proof_1790069601_0_8224.jpg', NULL, 20.00, 'Verified', NULL, '2026-09-22 17:33:21', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(175, 203, 3, NULL, 'Customer', NULL, '7041484549172', 'uploads/payment_proofs/proof_1790070002_0_6538.jpg', NULL, 20.00, 'Rejected', 'reference number is wrong', '2026-09-22 17:40:02', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(176, 204, 3, NULL, 'Customer', NULL, '7041484549172', 'uploads/payment_proofs/proof_1790070118_0_3389.jpg', NULL, 35.00, 'Refunded', 'Refunded by Admin. Receipt uploaded.', '2026-09-22 17:41:58', 'uploads/refunds/refund_176_1792509484.png', '', 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', NULL, NULL),
(177, 205, NULL, NULL, 'Walk-in', NULL, 'REF-B70142B77E', NULL, 'View Attachment', 60.00, 'Verified', NULL, '2026-09-24 01:13:49', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(178, 206, 36, NULL, 'Gojo Satoru', NULL, '6045395869514', 'uploads/payment_proofs/proof_1790255420_0_6823.jpg', NULL, 1280.00, 'Verified', NULL, '2026-09-24 21:10:20', NULL, NULL, 'delivery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', NULL, NULL),
(179, 212, 36, NULL, 'Gojo Satoru', NULL, '6045395869514', 'uploads/payment_proofs/resend_1790255977_6700.jpg', NULL, 20.00, 'Verified', NULL, '2026-09-24 21:19:37', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', NULL, NULL),
(180, 213, 36, NULL, 'Gojo Satoru', NULL, '6045395869514', 'uploads/payment_proofs/proof_1790256510_0_1100.jpg', NULL, 250.00, 'Verified', NULL, '2026-09-24 21:28:30', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', NULL, NULL),
(181, 214, 36, NULL, 'Gojo Satoru', NULL, '6045395869514', 'uploads/payment_proofs/proof_1790256759_0_9006.jpg', NULL, 225.00, 'Verified', NULL, '2026-09-24 21:32:39', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', NULL, NULL),
(182, 215, 36, NULL, 'Gojo Satoru', NULL, '6045395869514', 'uploads/payment_proofs/proof_1790257927_0_3007.jpg', NULL, 228.00, 'Verified', NULL, '2026-09-24 21:52:07', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Ready', NULL, NULL),
(183, 216, 36, NULL, 'Gojo Satoru', NULL, '6045395869514', 'uploads/payment_proofs/proof_1790258195_0_2475.jpg', NULL, 30.00, 'Verified', NULL, '2026-09-24 21:56:35', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Ready', NULL, NULL),
(184, 217, 3, NULL, 'Customer', NULL, '7041484549172', 'uploads/payment_proofs/proof_1790267267_0_8476.jpg', NULL, 30.00, 'Verified', NULL, '2026-09-25 00:27:47', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(185, 218, 3, NULL, 'Customer', NULL, '7041484549172', 'uploads/payment_proofs/proof_1790267984_0_5450.jpg', NULL, 90.00, 'Verified', NULL, '2026-09-25 00:39:44', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(186, 219, NULL, 48, 'Walk-in Customer', NULL, 'REF-ED0D75DD6F', NULL, 'View Attachment', 35.00, 'Verified', NULL, '2026-10-01 22:31:04', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(187, 220, NULL, 49, 'Walk-in Customer', NULL, 'REF-D0E8E42CB2', NULL, 'View Attachment', 225.00, 'Verified', NULL, '2026-10-01 23:13:27', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(188, 223, NULL, 49, 'Walk-in Customer', NULL, 'REF-72E33CD3C1', NULL, 'View Attachment', 65.00, 'Verified', NULL, '2026-10-01 23:19:59', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(189, 225, NULL, 49, 'Walk-in Customer', NULL, 'REF-57A2953A95', NULL, 'View Attachment', 123.00, 'Verified', NULL, '2026-10-01 23:21:35', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(190, 227, NULL, NULL, 'Walk-in', NULL, 'REF-CB8B94D99C', NULL, 'View Attachment', 35.00, 'Verified', NULL, '2026-10-01 23:22:54', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(191, 228, 3, NULL, 'Customer', NULL, 'G20250923184512678901', 'uploads/payment_proofs/proof_1791300544_0_1698.png', NULL, 130.00, 'Verified', NULL, '2026-10-06 23:29:04', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Preparing', NULL, NULL),
(192, 229, 3, NULL, 'Customer', NULL, 'G20250923184512678901', 'uploads/payment_proofs/proof_1791307013_0_2513.png', NULL, 130.00, 'Verified', NULL, '2026-10-07 01:16:53', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(193, 230, 52, NULL, 'Dennis Park', NULL, 'OCRTEST20260001', 'uploads/payment_proofs/proof_1791388583_0_4898.png', NULL, 20.00, 'Verified', NULL, '2026-10-07 23:56:23', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(194, 231, 52, NULL, 'Dennis Park', NULL, 'OCRTEST20260001', 'uploads/payment_proofs/proof_1791388972_0_9135.png', NULL, 20.00, 'Verified', NULL, '2026-10-08 00:02:52', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Preparing', NULL, NULL),
(195, 232, 52, NULL, 'Dennis Park', NULL, 'OCRTEST20260001', 'uploads/payment_proofs/proof_1791389624_0_8792.png', NULL, 20.00, 'Rejected', 'Reject', '2026-10-08 00:13:44', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(196, 233, NULL, NULL, 'Walk-in', NULL, 'REF-39A5BDEF36', NULL, 'View Attachment', 20.00, 'Verified', NULL, '2026-10-09 00:30:00', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(197, 234, 3, NULL, 'Customer', NULL, 'OCRTEST20260001', 'uploads/payment_proofs/proof_1791560218_0_9722.jpg', 'proof_1791560218_0_9722.jpg', 20.00, 'Rejected', 'Wrong number', '2026-10-09 23:36:58', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(198, 235, 3, NULL, 'Customer', NULL, 'OCRTEST20260001', 'uploads/payment_proofs/proof_1791560473_0_5308.jpg', 'proof_1791560473_0_5308.jpg', 20.00, 'Rejected', 'Reference Number don\'t match', '2026-10-09 23:41:13', NULL, NULL, 'delivery', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(199, 236, 3, NULL, 'Customer', NULL, 'OCRTEST20260001', 'uploads/payment_proofs/proof_1791781236_0_5701.jpg', 'proof_1791781236_0_5701.jpg', 20.00, 'Verified', NULL, '2026-10-12 13:00:36', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Preparing', NULL, NULL),
(200, 237, NULL, NULL, 'Walk-in', NULL, 'REF-91C6A37868', NULL, 'View Attachment', 35.00, 'Verified', NULL, '2026-10-12 22:03:27', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(201, 238, NULL, NULL, 'Walk-in', NULL, 'REF-949DB40DBF', NULL, 'View Attachment', 35.00, 'Verified', NULL, '2026-10-12 22:10:18', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(202, 239, NULL, NULL, 'Walk-in', NULL, 'REF-1E019A5EB3', NULL, 'View Attachment', 130.00, 'Verified', NULL, '2026-10-12 22:13:10', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(203, 240, NULL, NULL, 'Walk-in', NULL, 'REF-2B57B9F9F7', NULL, 'View Attachment', 285.00, 'Verified', NULL, '2026-10-12 23:55:40', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(204, 242, NULL, NULL, 'Walk-in', NULL, '1232465467868634', NULL, 'View Attachment', 175.00, 'Verified', NULL, '2026-10-12 23:56:15', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(205, 243, NULL, 2, 'Walk-in Customer', NULL, 'REF-CBDA20C8A5', NULL, 'View Attachment', 25.00, 'Verified', NULL, '2026-10-13 00:51:12', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(206, 244, NULL, 2, 'Walk-in Customer', NULL, 'REF-A66B43369B', NULL, 'View Attachment', 35.00, 'Verified', NULL, '2026-10-13 02:18:01', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(207, 245, NULL, NULL, 'Walk-in', NULL, 'REF-6901534A57', NULL, 'View Attachment', 3000.00, 'Verified', NULL, '2026-10-13 21:46:53', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(208, 246, NULL, 2, 'Walk-in Customer', NULL, 'REF-16BDAB5254', NULL, 'View Attachment', 525.00, 'Refunded', 'Refunded by Admin. Receipt uploaded.', '2026-10-13 21:51:58', 'uploads/refunds/refund_208_1791904881.png', NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(209, 247, NULL, NULL, 'Walk-in', NULL, 'REF-B5807B3416', NULL, 'View Attachment', 515.00, 'Verified', NULL, '2026-10-13 22:32:56', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(210, 250, NULL, NULL, 'Walk-in', NULL, 'REF-1BB6771414', NULL, 'View Attachment', 1900.00, 'Refunded', 'Refunded by Admin. Receipt uploaded.', '2026-10-13 22:38:17', 'uploads/refunds/refund_210_1791906426.png', NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(211, 252, 3, NULL, 'Customer', NULL, 'GCA20261013A123456789', 'uploads/payment_proofs/proof_1791905692_0_7880.png', 'proof_1791905692_0_7880.png', 20.00, 'Refunded', 'Refunded by Admin. Receipt uploaded.', '2026-10-13 23:34:52', 'uploads/refunds/refund_211_1791905802.png', NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(212, 253, 3, NULL, 'Customer', NULL, 'GCA20261013A123456789', 'uploads/payment_proofs/proof_1791905864_0_3108.png', 'proof_1791905864_0_3108.png', 20.00, 'Refunded', 'Refunded by Admin. Receipt uploaded.', '2026-10-13 23:37:44', 'uploads/refunds/refund_212_1791906296.png', NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(213, 254, NULL, NULL, 'Walk-in', NULL, 'REF-EDDF6FAFAD', NULL, 'View Attachment', 240.00, 'Refunded', 'Refunded by Admin. Receipt uploaded.', '2026-10-13 23:47:34', 'uploads/refunds/refund_213_1791906508.png', NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(214, 255, NULL, NULL, 'Walk-in', NULL, 'REF-2763D8F2B9', NULL, 'View Attachment', 420.00, 'Verified', NULL, '2026-10-13 23:49:02', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(215, 256, NULL, NULL, 'Walk-in', NULL, 'REF-EEE83225B7', NULL, 'View Attachment', 150.00, 'Verified', NULL, '2026-10-14 00:22:19', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(216, 258, NULL, NULL, 'Walk-in', NULL, 'REF-83E7F5A087', NULL, 'View Attachment', 240.00, 'Verified', NULL, '2026-10-14 00:54:20', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(217, 261, NULL, NULL, 'Walk-in', NULL, 'REF-27E966287E', NULL, 'View Attachment', 35.00, 'Verified', NULL, '2026-10-14 01:03:46', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(218, 262, NULL, NULL, 'Walk-in', NULL, 'REF-D84B2FF528', NULL, 'View Attachment', 35.00, 'Verified', NULL, '2026-10-14 01:22:20', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(219, 263, NULL, NULL, 'Walk-in', NULL, 'REF-3404340FF8', NULL, 'View Attachment', 35.00, 'Verified', NULL, '2026-10-14 01:37:17', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(220, 271, 3, NULL, 'Customer', '09296289035', 'GCA20261013A123456789', 'uploads/payment_proofs/proof_1792505071_0_8289.png', 'proof_1792505071_0_8289.png', 20.00, 'Refund Requested', 'DEFECTIVE', '2026-10-20 22:04:31', 'uploads/refund_proofs/req_refund_1792509183_0_5439.jpg', '', 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', NULL, NULL),
(221, NULL, 3, NULL, 'Customer', '09296289035', 'GCA20261013A123456789', 'uploads/payment_proofs/proof_1792506887_0_1869.png', NULL, 20.00, 'Verified', NULL, '2026-10-20 22:34:47', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', NULL, NULL),
(222, 273, 3, NULL, 'Customer', '09296289035', 'GCA20261013A123456789', 'uploads/payment_proofs/proof_1792506923_0_1417.png', 'proof_1792506923_0_1417.png', 20.00, 'Verified', NULL, '2026-10-20 22:35:23', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Preparing', NULL, NULL),
(223, 275, NULL, 2, 'Walk-in Customer', NULL, 'REF-D0379DF04E', NULL, 'View Attachment', 35.00, 'Verified', NULL, '2026-10-20 23:59:41', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(224, 276, NULL, 2, 'Walk-in Customer', NULL, 'REF-CF7F7C577E', NULL, 'View Attachment', 85.00, 'Verified', NULL, '2026-10-21 00:06:44', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(225, 279, NULL, NULL, 'Walk-in', NULL, 'REF-DE427CB943', NULL, 'View Attachment', 345.00, 'Verified', NULL, '2026-10-21 00:11:51', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(226, 283, NULL, 2, 'Walk-in Customer', NULL, 'REF-D23080E338', NULL, 'View Attachment', 380.00, 'Verified', NULL, '2026-10-21 00:35:56', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(227, 287, NULL, 2, 'Walk-in Customer', NULL, 'REF-025A86A7E0', NULL, 'View Attachment', 2730.00, 'Verified', NULL, '2026-10-21 00:36:48', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(228, 291, NULL, 2, 'Walk-in Customer', NULL, 'REF-9F0DADCE8F', NULL, 'View Attachment', 85.00, 'Verified', NULL, '2026-10-21 00:51:47', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(229, 294, NULL, 2, 'Walk-in Customer', NULL, 'REF-AA50491E6D', NULL, 'View Attachment', 460.00, 'Verified', NULL, '2026-10-21 00:52:12', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(230, 301, NULL, NULL, 'Walk-in', NULL, 'REF-9EFE955C3F', NULL, 'View Attachment', 1699.73, 'Verified', NULL, '2026-10-21 00:52:59', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(231, NULL, 3, NULL, 'Customer', '09296289035', 'GCA20261013A123456789', 'uploads/payment_proofs/proof_1792519433_0_5802.png', 'proof_1792519433_0_5802.png', 20.00, 'Verified', NULL, '2026-10-21 02:03:53', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', NULL, NULL),
(232, 305, 3, NULL, 'Customer', '09296289035', 'GCA20261013A123456789', 'uploads/payment_proofs/proof_1792519802_0_5999.png', 'proof_1792519802_0_5999.png', 20.00, 'Verified', NULL, '2026-10-21 02:10:02', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', NULL, NULL),
(233, 306, 3, NULL, 'Customer', '09296289035', 'GPH7K2D9F3A1', 'uploads/payment_proofs/proof_1792585777_0_5953.png', NULL, 100.00, 'Verified', NULL, '2026-10-21 20:29:37', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', NULL, NULL),
(234, 307, 3, NULL, 'Customer', '09296289035', 'GCA20261013A123456789', 'uploads/payment_proofs/proof_1792587659_6375.png', '', 20.00, 'Verified', NULL, '2026-10-21 21:00:59', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', 'damage', 'Awaiting In-Store Replacement'),
(235, NULL, 3, NULL, 'Customer', '09296289035', 'GPH7K2D9F3A1', 'uploads/payment_proofs/proof_1792590103_2429.png', '', 100.00, 'Verified', NULL, '2026-10-21 21:41:43', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Preparing', NULL, NULL),
(236, 309, 3, NULL, 'Customer', '09296289035', 'GCA20261013A123456789', 'uploads/payment_proofs/proof_1792590541_9384.png', '', 20.00, 'Rejected', 'wrong numbers', '2026-10-21 21:49:01', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(237, 310, 3, NULL, 'Customer', '09296289035', 'GCA20261013A123456789', 'uploads/payment_proofs/proof_1792590633_6827.png', '', 20.00, 'Refunded', 'Refunded by Admin. Receipt uploaded.', '2026-10-21 21:50:33', 'uploads/refunds/refund_237_1792590668.png', NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(238, 311, 3, NULL, 'Customer', '09296289035', 'GPH7K2D9F3A1', 'uploads/payment_proofs/proof_1792594419_6750.png', '', 100.00, 'Verified', NULL, '2026-10-21 22:53:40', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', 'exchange', 'Replacement Completed'),
(239, 312, 3, NULL, 'Customer', '09296289035', 'GCA20261013A123456789', 'uploads/payment_proofs/proof_1792598506_7978.png', '', 20.00, 'Verified', NULL, '2026-10-22 00:01:46', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', 'damage', 'Replacement Completed'),
(240, 314, 3, NULL, 'Customer', '09296289035', 'GCA20261013A123456789', 'uploads/payment_proofs/proof_1792598868_6757.png', '', 20.00, 'Verified', NULL, '2026-10-22 00:07:48', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', 'exchange', 'Replacement Completed'),
(241, 315, 3, NULL, 'Customer', '09296289035', 'GCA20261013A123456789', 'uploads/payment_proofs/proof_1792601459_6285.png', '', 20.00, 'Verified', NULL, '2026-10-22 00:50:59', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', 'exchange', 'Replacement Completed'),
(242, 316, NULL, NULL, 'Walk-in', NULL, 'REF-9A4927CB00', NULL, 'View Attachment', 20.00, 'Verified', NULL, '2026-10-22 00:53:32', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', 'damage', 'Replacement Completed'),
(243, 317, NULL, NULL, 'Walk-in', NULL, 'REF-C40FB7B99D', NULL, 'View Attachment', 20.00, 'Verified', NULL, '2026-10-22 00:53:43', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', 'exchange', 'Replacement Completed'),
(244, 320, 3, NULL, 'Customer', '09296289035', 'GCA20261013A123456789', 'uploads/payment_proofs/proof_1792602522_8388.png', '', 20.00, 'Verified', NULL, '2026-10-22 01:08:42', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', 'damage', 'Replacement Completed'),
(245, 322, 3, NULL, 'Customer', '09296289035', 'GCA20261013A123456789', 'uploads/payment_proofs/proof_1792603927_6907.png', '', 20.00, 'Verified', NULL, '2026-10-22 01:32:07', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', 'exchange', 'Replacement Completed'),
(246, 324, 3, NULL, 'Customer', '09296289035', 'GCA20261013A123456789', 'uploads/payment_proofs/proof_1792604232_7467.png', '', 20.00, 'Verified', NULL, '2026-10-22 01:37:12', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', 'damage', 'Replacement Completed'),
(247, 326, 3, NULL, 'Customer', '09296289035', 'GCA20261013A123456789', 'uploads/payment_proofs/proof_1792605041_2553.png', '', 20.00, 'Verified', NULL, '2026-10-22 01:50:41', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', 'damage', 'Replacement Completed'),
(248, 328, NULL, NULL, 'Walk-in', NULL, 'REF-311ED8293D', NULL, 'View Attachment', 250.00, 'Verified', NULL, '2026-10-22 02:23:41', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', 'damage', 'Replacement Completed'),
(249, 329, 3, NULL, 'Customer', '09296289035', 'GCA20261022A123456789', 'uploads/payment_proofs/proof_1792607515_6687.png', '', 130.00, 'Verified', NULL, '2026-10-22 02:31:55', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', 'exchange', 'Replacement Completed'),
(250, 330, 3, NULL, 'Customer', '09296289035', 'GCA20261022A123456789', 'uploads/payment_proofs/proof_1792607784_3060.png', '', 130.00, 'Verified', NULL, '2026-10-22 02:36:24', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', 'exchange', 'Replacement Completed'),
(251, 331, 3, NULL, 'Customer', '09296289035', 'GCA20261022A123456789', 'uploads/payment_proofs/proof_1792610045_9244.png', '', 130.00, 'Verified', NULL, '2026-10-22 03:14:05', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', 'exchange', 'Replacement Completed'),
(252, 332, 3, NULL, 'Customer', '09296289035', 'GCA20261022A123456789', 'uploads/payment_proofs/proof_1792823343_1663.png', '', 130.00, 'Verified', NULL, '2026-10-24 14:29:03', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', 'exchange', 'Replacement Completed'),
(253, 334, 3, NULL, 'Customer', '09296289035', 'GCA20261022A123456789', 'uploads/payment_proofs/proof_1792825189_8152.png', '', 130.00, 'Verified', NULL, '2026-10-24 14:59:50', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', 'exchange', 'Replacement Completed'),
(254, 337, 3, NULL, 'Customer', '09296289035', 'GCA20261013A123456789', 'uploads/payment_proofs/proof_1792825587_1066.png', '', 20.00, 'Verified', NULL, '2026-10-24 15:06:27', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', 'exchange', 'Replacement Completed'),
(255, 338, 3, NULL, 'Customer', '09296289035', 'GPH7K2D9F3A1', 'uploads/payment_proofs/proof_1792825743_3555.png', '', 100.00, 'Verified', NULL, '2026-10-24 15:09:03', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', 'damage', 'Replacement Completed'),
(256, 339, NULL, 48, 'Walk-in Customer', NULL, 'REF-40CFB45291', NULL, 'View Attachment', 130.00, 'Verified', NULL, '2026-10-24 16:17:40', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(257, 340, NULL, NULL, 'Walk-in', NULL, 'REF-3010FE73F3', NULL, 'View Attachment', 40.00, 'Verified', NULL, '2026-10-24 17:41:15', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', 'damage', 'Replacement Completed'),
(258, 341, NULL, NULL, 'Walk-in', NULL, 'REF-53C57A69A8', NULL, 'View Attachment', 40.00, 'Verified', NULL, '2026-10-24 17:43:37', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', 'exchange', 'Replacement Completed'),
(259, 342, NULL, NULL, 'Walk-in', NULL, 'REF-E8AD61BB8E', NULL, 'View Attachment', 205.00, 'Verified', NULL, '2026-10-24 17:45:50', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', 'exchange', 'Replacement Completed'),
(260, NULL, NULL, NULL, 'Walk-in', NULL, 'REF-4A47B1E27E', NULL, 'View Attachment', 135.00, 'Verified', NULL, '2026-10-24 17:47:18', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', 'exchange', 'Replacement Completed'),
(261, 344, NULL, NULL, 'Walk-in', NULL, 'REF-4D72254DEA', NULL, 'View Attachment', 250.00, 'Verified', NULL, '2026-10-24 18:23:41', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', 'exchange', 'Replacement Completed'),
(262, 345, NULL, NULL, 'Walk-in', NULL, 'REF-F76A4182C3', NULL, 'View Attachment', 130.00, 'Verified', NULL, '2026-10-24 18:24:51', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(263, 346, NULL, NULL, 'Walk-in', NULL, 'REF-346DCD7CD4', NULL, 'View Attachment', 250.00, 'Verified', NULL, '2026-10-24 19:08:34', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', 'exchange', 'Replacement Completed'),
(264, 348, NULL, NULL, 'Walk-in', NULL, 'REF-D373F04C55', NULL, 'View Attachment', 250.00, 'Verified', NULL, '2026-10-24 19:13:44', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', 'exchange', 'Replacement Completed'),
(265, 350, NULL, NULL, 'Walk-in', NULL, 'REF-3AD6E585F1', NULL, 'View Attachment', 130.00, 'Verified', NULL, '2026-10-31 17:49:01', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(266, 351, NULL, NULL, 'Walk-in', NULL, 'REF-3D324E7511', NULL, 'View Attachment', 250.00, 'Verified', NULL, '2026-10-31 20:17:45', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', 'damage', 'Replacement Completed'),
(267, 352, 3, NULL, 'Customer Betty', '09296289035', 'GCA20261022A123456789', 'uploads/payment_proofs/proof_1793458157_1584.png', NULL, 130.00, 'Pending', NULL, '2026-10-31 22:49:17', NULL, NULL, 'delivery', 'E. Rodriguez Sr. Avenue', 'Metro Manila (NCR)', 'Quezon City', 'Bagong Silangan', '1113', 14.61781820, 121.00235330, NULL, 'Verified', NULL, NULL),
(268, NULL, 3, NULL, 'Customer Betty', '09296289035', 'GPH7K2D9F3A1', 'uploads/payment_proofs/proof_1793465224_8211.png', NULL, 100.00, 'Pending', NULL, '2026-11-01 00:47:04', NULL, NULL, 'delivery', 'Blk 8 Lot 21 STI Orca', NULL, 'Rizal', NULL, '1940', NULL, NULL, NULL, 'Verified', NULL, NULL),
(269, 354, 3, NULL, 'Customer Threads', '09296289035', 'GCA20261022A123456789', 'uploads/payment_proofs/proof_1793465285_5270.png', '', 130.00, 'Pending', NULL, '2026-11-01 00:48:05', NULL, NULL, 'delivery', '17 jupiter street santana subdivision', 'Rizal', 'Taytay', 'Dolores (Pob.)', '1920', 14.57134080, 121.13770060, NULL, 'Verified', NULL, NULL),
(270, 355, NULL, NULL, 'Walk-in', NULL, 'REF-D594B1A963', NULL, 'View Attachment', 1575.00, 'Verified', NULL, '2026-11-02 14:04:19', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', 'exchange', 'Replacement Completed'),
(271, 358, NULL, NULL, 'Walk-in', NULL, 'REF-1E1B247C22', NULL, 'View Attachment', 200.00, 'Verified', NULL, '2026-11-02 15:14:07', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(272, 359, NULL, NULL, 'Walk-in', NULL, 'REF-66FCC88236', NULL, 'View Attachment', 250.00, 'Verified', NULL, '2026-11-02 15:15:02', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', 'exchange', 'Replacement Completed'),
(273, 361, NULL, NULL, 'Walk-in', NULL, 'REF-067DCB78D6', NULL, 'View Attachment', 350.00, 'Verified', NULL, '2026-11-02 15:16:56', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', 'exchange', 'Replacement Completed'),
(274, 363, NULL, 2, 'Walk-in Customer', NULL, 'REF-847FA23749', NULL, 'View Attachment', 30.00, 'Verified', NULL, '2026-11-02 15:32:32', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(275, 364, NULL, 55, 'Walk-in Customer', NULL, 'REF-76860942E9', NULL, 'View Attachment', 380.00, 'Verified', NULL, '2026-11-02 16:01:49', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(276, 366, NULL, 55, 'Walk-in Customer', NULL, 'REF-F37234323E', NULL, 'View Attachment', 100.00, 'Verified', NULL, '2026-11-02 16:16:44', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(277, 367, NULL, 2, 'Walk-in Customer', NULL, 'REF-920D492A99', NULL, 'View Attachment', 130.00, 'Verified', NULL, '2026-11-02 16:17:23', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(278, 368, 3, NULL, 'Customer Threads', '09296289035', 'GCA20261022A123456789', 'uploads/payment_proofs/proof_1793608915_1302.png', NULL, 130.00, 'Verified', NULL, '2026-11-02 16:41:55', NULL, NULL, 'delivery', '17 jupiter street santana subdivision', 'Rizal', 'Taytay', 'Dolores (Pob.)', '1920', 14.57134080, 121.13770060, NULL, 'Completed', 'exchange', 'Awaiting In-Store Exchange'),
(279, 369, NULL, 55, 'Walk-in Customer', NULL, 'REF-A2BF84305C', NULL, 'View Attachment', 245.00, 'Verified', NULL, '2026-11-02 17:08:55', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(280, 370, NULL, 55, 'Walk-in Customer', NULL, 'REF-F9688F7A67', NULL, 'View Attachment', 20.00, 'Verified', NULL, '2026-11-02 17:10:48', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(281, 371, NULL, 55, 'Walk-in Customer', NULL, 'REF-3B4F2411FB', NULL, 'View Attachment', 350.00, 'Verified', NULL, '2026-11-02 17:30:39', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(282, 373, 3, NULL, 'Customer', '09786543422', 'GPH7K2D9F3A1', 'uploads/payment_proofs/proof_1793621044_4168.png', '', 100.00, 'Pending', NULL, '2026-11-02 20:04:04', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(283, 374, 3, NULL, 'Customer', '09876543234', 'GCA20261022A123456789', 'uploads/payment_proofs/proof_1793621770_4960.png', NULL, 130.00, 'Pending', NULL, '2026-11-02 20:16:10', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(284, 375, 3, NULL, 'Customer', '09897654323', 'GCA20261022A123456789', 'uploads/payment_proofs/proof_1793622485_2123.png', NULL, 130.00, 'Pending', NULL, '2026-11-02 20:28:05', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(285, 376, 3, NULL, 'Customer', '00987653424', 'GCA20261022A123456789', 'uploads/payment_proofs/proof_1793622979_4658.png', NULL, 130.00, 'Pending', NULL, '2026-11-02 20:36:19', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(286, 377, 3, NULL, 'Customer', '09876543213', 'GCA20261022A123456789', 'uploads/payment_proofs/proof_1793623088_9698.png', NULL, 130.00, 'Pending', NULL, '2026-11-02 20:38:08', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(287, 378, 3, NULL, 'Customer', '09876543234', 'GCA20261022A123456789', 'uploads/payment_proofs/proof_1793623433_5254.png', NULL, 130.00, 'Pending', NULL, '2026-11-02 20:43:53', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(288, 379, 3, NULL, 'Customer', '09876543234', 'GCA20261022A123456789', 'uploads/payment_proofs/proof_1793624461_4197.png', '', 130.00, 'Pending', NULL, '2026-11-02 21:01:01', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(289, 380, 3, NULL, 'Customer', '09876543213', 'GCA20261022A123456789', 'uploads/payment_proofs/proof_1793626412_9549.png', NULL, 130.00, 'Pending', NULL, '2026-11-02 21:33:32', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(290, 381, NULL, NULL, 'Walk-in', NULL, 'REF-B07BB704DC', NULL, 'View Attachment', 3000.00, 'Verified', NULL, '2026-11-12 00:16:13', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(291, 382, NULL, 2, 'Walk-in Customer', NULL, 'REF-817A2AD92B', NULL, 'View Attachment', 2975.00, 'Verified', NULL, '2026-11-12 00:42:39', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(292, 383, 3, NULL, 'Customer Betty', '09296289035', 'OCRTEST20260001', 'uploads/payment_proofs/proof_1794416540_5453.jpg', NULL, 20.00, 'Verified', NULL, '2026-11-12 01:02:20', NULL, NULL, 'delivery', 'Blk 8 Lot 21 STI Orca', NULL, 'Rizal', NULL, '1940', NULL, NULL, NULL, 'Preparing', NULL, NULL),
(293, 384, 3, NULL, 'Customer Betty', '09296289035', 'OCRTEST20260001', 'uploads/payment_proofs/proof_1794417548_2326.jpg', '', 20.00, 'Verified', NULL, '2026-11-12 01:19:08', NULL, NULL, 'delivery', 'Blk 8 Lot 21 STI Orca', NULL, 'Rizal', NULL, '1940', NULL, NULL, NULL, 'Completed', NULL, NULL),
(294, 385, NULL, NULL, 'Walk-in', NULL, 'REF-082AD6DAE4', NULL, 'View Attachment', 48500.00, 'Verified', NULL, '2026-11-12 20:17:54', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(295, 387, NULL, 2, 'Walk-in Customer', NULL, 'REF-5C0703CFB8', NULL, 'View Attachment', 1040.00, 'Verified', NULL, '2026-11-12 21:25:46', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(296, 388, NULL, NULL, 'Walk-in', NULL, 'REF-2C77A0D5BD', NULL, 'View Attachment', 700.00, 'Verified', NULL, '2026-11-14 22:01:12', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(297, 389, NULL, NULL, 'Walk-in', NULL, 'REF-ACBC620981', NULL, 'View Attachment', 870.00, 'Verified', NULL, '2026-11-14 23:14:30', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(298, 392, NULL, NULL, 'Walk-in', NULL, 'REF-A95D44F871', NULL, 'View Attachment', 2000.00, 'Verified', NULL, '2026-11-15 03:39:30', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(299, 393, NULL, NULL, 'Walk-in', NULL, 'REF-53DBE285AF', NULL, 'View Attachment', 20.00, 'Verified', NULL, '2026-11-15 03:56:39', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(300, 394, NULL, NULL, 'Walk-in', NULL, 'REF-381957CD58', NULL, 'View Attachment', 2400.00, 'Verified', NULL, '2026-11-17 19:25:11', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(301, 395, NULL, NULL, 'Walk-in', NULL, 'REF-E3DE692C11', NULL, 'View Attachment', 1400.00, 'Verified', NULL, '2026-11-17 19:26:48', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(302, 396, NULL, NULL, 'Walk-in', NULL, 'REF-51E1E8D3C2', NULL, 'View Attachment', 6500.00, 'Verified', NULL, '2026-11-17 19:29:22', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(303, 397, NULL, NULL, 'Walk-in', NULL, 'REF-1F8FF3C1EA', NULL, 'View Attachment', 8062.00, 'Verified', NULL, '2026-11-17 19:50:28', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(304, 399, NULL, NULL, 'Walk-in', NULL, 'REF-F0F12AD280', NULL, 'View Attachment', 700.00, 'Verified', NULL, '2026-11-17 20:27:28', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(305, 400, NULL, NULL, 'Walk-in', NULL, 'REF-782A1D6900', NULL, 'View Attachment', 100.00, 'Verified', NULL, '2026-11-17 20:28:49', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', 'exchange', 'Replacement Completed'),
(306, 402, 3, NULL, 'Customer', '09876531263', '5013982746153', 'uploads/payment_proofs/proof_1794921442_1853.jpg', NULL, 20.00, 'Verified', NULL, '2026-11-17 21:17:22', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Completed', 'exchange', 'Awaiting In-Store Exchange'),
(307, 403, 3, NULL, 'Customer', '09876543245', '5013982759284', 'uploads/payment_proofs/proof_1794925476_2505.jpg', '', 100.00, 'Pending', NULL, '2026-11-17 22:24:36', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(308, 404, NULL, NULL, 'Walk-in', NULL, 'REF-D78FCB36DE', NULL, 'View Attachment', 20.00, 'Verified', NULL, '2026-11-19 00:29:36', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(309, 405, NULL, NULL, 'Walk-in', NULL, 'REF-144B435486', NULL, 'View Attachment', 20.00, 'Verified', NULL, '2026-11-19 00:46:45', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(310, 406, NULL, NULL, 'Walk-in', NULL, 'REF-15849E584D', NULL, 'View Attachment', 20.00, 'Verified', NULL, '2026-11-19 00:56:50', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(311, 407, NULL, 2, 'Walk-in Customer', NULL, 'REF-4C079BD508', NULL, 'View Attachment', 350.00, 'Verified', NULL, '2026-11-19 01:19:07', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL),
(312, 408, NULL, NULL, 'Walk-in', NULL, 'REF-C96F0CB5DB', NULL, 'View Attachment', 20.00, 'Verified', NULL, '2026-11-19 01:20:29', NULL, NULL, 'pickup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Verified', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `system_id` varchar(50) DEFAULT NULL,
  `full_name` varchar(100) NOT NULL,
  `username` varchar(80) NOT NULL,
  `email` varchar(120) DEFAULT NULL,
  `backup_email` varchar(120) DEFAULT NULL,
  `backup_email_verified` tinyint(1) NOT NULL DEFAULT 0,
  `backup_email_verified_at` datetime DEFAULT NULL,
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
  `terms_accepted_at` datetime DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `birthday` date DEFAULT NULL,
  `last_name` varchar(60) NOT NULL DEFAULT '',
  `first_name` varchar(60) NOT NULL DEFAULT '',
  `middle_name` varchar(60) DEFAULT NULL,
  `plain_password` varchar(255) DEFAULT NULL,
  `failed_login_attempts` int(11) DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `force_password_reset` tinyint(1) NOT NULL DEFAULT 0,
  `session_token` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `system_id`, `full_name`, `username`, `email`, `backup_email`, `backup_email_verified`, `backup_email_verified_at`, `phone`, `address`, `password_hash`, `user_type`, `role`, `avatar_url`, `created_at`, `email_notifications`, `order_notifications`, `promo_notifications`, `terms_accepted`, `terms_accepted_at`, `is_active`, `birthday`, `last_name`, `first_name`, `middle_name`, `plain_password`, `failed_login_attempts`, `locked_until`, `force_password_reset`, `session_token`) VALUES
(1, NULL, 'Renz Cruz Pogio', 'admin', 'adminbettythread@gmail.com', NULL, 0, NULL, '995 267 8391', 'Angono, Rizal', '$2y$10$X2tU5l4oEWZUtN0ywQVHE.KejpkVR/CA1gP.kbs6H069EJAfTj98O', 'admin', 'Lead Curator', 'uploads/avatars/avatar_1_1777707485.jpg', '2026-04-09 12:30:11', 1, 1, 0, 0, NULL, 1, '1985-07-18', 'Pogio', 'Renz', 'Cruz', NULL, 0, NULL, 0, 'b9aec7184c08276a39738100659a8c44a3e09f87b8418d0859bcf3751cf6d1d0'),
(2, NULL, 'marksilog', 'staff', 'staff@bettythreads.com', NULL, 0, NULL, NULL, NULL, '$2y$10$kBJAoMSHS1ofslqlNu0M8uwmo63Co453bXsa/QeJ0rXwKnsLTj63y', 'staff', 'staff', 'uploads/avatars/avatar_2_1776568725.jpg', '2026-04-09 12:30:11', 1, 1, 0, 0, NULL, 1, NULL, '', '', NULL, NULL, 0, NULL, 0, 'be2e74b0d8b53ccceebe7dd26f7436b4c6ec87fe1a797a3f6c0711b65c4efa06'),
(3, NULL, 'Customer', 'customer', 'namsehee27@gmail.com', NULL, 0, NULL, '09876543245', 'taytay', '$2y$10$Ko3uqk.GW/peGDk/l1ZYkem/5D0EF1WONl0fTAxfRmQrMGDV0o9bW', 'customer', 'Customer', 'uploads/avatars/customer_3_1777019290.jpg', '2026-04-10 12:30:11', 0, 0, 0, 1, '2026-04-19 15:41:50', 1, NULL, '', '', NULL, NULL, 0, NULL, 0, '5a679533230a4ac7a9b0d91b0c52bdb716ced6d25c54382cc44beaaa5e884a3b'),
(6, NULL, 'isabela park', 'bela', 'park@gmail.com', NULL, 0, NULL, NULL, NULL, '$2y$10$67xebyZkiz6YXtCjejxU6.p9.jIEi60oZmpxCXAFWmwLIVFuKtKIK', 'customer', 'Customer', NULL, '2026-04-16 10:20:40', 1, 1, 0, 1, '2026-04-19 15:59:16', 0, NULL, '', '', NULL, NULL, 0, NULL, 0, NULL),
(7, NULL, 'rheycel', 'kim', 'kim@gmail.com', NULL, 0, NULL, NULL, NULL, '$2y$10$0pkQEuj3Er0OA1jChMIPNOrCeGCuqnQWiMUKrjPddqH2E2h7RYl4C', 'customer', 'Customer', NULL, '2026-04-16 10:22:59', 1, 1, 0, 1, '2026-04-28 13:51:56', 1, NULL, '', '', NULL, NULL, 0, NULL, 0, NULL),
(8, NULL, 'staff2', 'staff2', 'staff2@gmail.com', NULL, 0, NULL, NULL, NULL, '$2y$10$4.xVTTYevDTVBiKXpOf.9.JKrQWoJkmq2jwsckAU6gr5.F3U5uGHW', 'customer', 'Customer', NULL, '2026-05-12 03:49:09', 1, 1, 0, 1, '2026-05-12 11:50:07', 1, NULL, '', '', NULL, NULL, 0, NULL, 0, NULL),
(13, 'BTS0001', 'Mario Mane Vienna', 'BTS0001', 'vienna.bts0001@bettythreads.com', NULL, 0, NULL, '995 648 7236', '13 Beverly Hills Taytay Rizal', '$2y$10$BpAdy/oOGFJZps4VmonM.uFpvsC5uDxbnHbmARXndgWH3hQ/mS9iy', 'staff', 'staff', 'uploads/avatars/avatar_13_1784283296.jpg', '2026-07-17 09:44:07', 1, 1, 0, 0, NULL, 0, '1992-06-17', 'Vienna', 'Mario', 'Mane', 'n*NM5HOt0eY8', 0, NULL, 0, NULL),
(21, NULL, 'Jamiel Gualberto', 'jamielgualberto', 'jamielgualberto@gmail.com', NULL, 0, NULL, NULL, NULL, '$2y$10$pOgx9iKc/8VL9WVp4nkUAu0RFN19FO7MGwkFZH3P2sUnl50kAd5kW', 'customer', 'Customer', NULL, '2026-07-30 07:58:31', 1, 1, 0, 0, NULL, 1, NULL, '', '', NULL, NULL, 0, NULL, 0, NULL),
(22, NULL, 'Jamiel Gualberto', 'gualbertojamiel44', 'gualbertojamiel44@gmail.com', NULL, 0, NULL, NULL, NULL, '$2y$10$FVZj8Hb19Mi1lkbwbQYiNeegtYfFDQU4vyDwaLE47g08lhDDi14HK', 'customer', 'Customer', NULL, '2026-07-30 08:40:45', 1, 1, 0, 0, NULL, 1, NULL, '', '', NULL, NULL, 0, NULL, 0, NULL),
(24, NULL, 'Mario Buenaoro', 'buenaoromario53', 'buenaoromario53@gmail.com', NULL, 0, NULL, NULL, NULL, '$2y$10$uEJaZpilOHdZRJlriK1VqubKR/juhQL5G4loruB7oZmK7EJ0N8ZWa', 'customer', 'Customer', NULL, '2026-07-31 02:18:30', 1, 1, 0, 1, '2026-07-31 10:18:37', 1, NULL, '', '', NULL, NULL, 0, NULL, 0, NULL),
(25, 'BTA0001', 'Mario Dela Cruz Buenaoro', 'BTA0001', 'buenaoro.bta0001@bettythreads.com', NULL, 0, NULL, '+636378965456', 'Blk 2 lot 14 Sunshine fiesta subd.', '$2y$10$JojkliFTUdU10hAQZj9EYez2UHsUlPEQQkzVL.SFzTLAWm2qT/k.y', 'admin', 'admin', NULL, '2026-08-01 15:41:49', 1, 1, 0, 0, NULL, 0, '2004-09-02', 'Buenaoro', 'Mario', 'Dela Cruz', 'Qu7$CfE7%mpk', 0, NULL, 0, NULL),
(26, 'BTA0002', 'Mario Dela Cruz Buenaoro', 'BTA0002', 'buenaoro.bta0002@bettythreads.com', NULL, 0, NULL, '+636378965456', 'Blk 2 lot 14 Sunshine fiesta subd.', '$2y$10$qVHQ7AYX5MOIXke1Qag3uun88DIjS2xyI6yR.63DZQgL5mVfr3qym', 'admin', 'admin', NULL, '2026-08-01 15:42:35', 1, 1, 0, 0, NULL, 0, '2004-09-02', 'Buenaoro', 'Mario', 'Dela Cruz', 'Mb8@#L#dNF%w', 0, NULL, 0, NULL),
(27, 'BTA0003', 'Mario Buenaoro', 'BTA0003', 'buenaoro.bta0003@bettythreads.com', NULL, 0, NULL, '', 'Blk 2 lot 14 Sunshine fiesta subd.', '$2y$10$cxjexce2spsXdtjd9kr5p.6G.JjncAThJdNhiUpFvaUeTPgmqTEQi', 'admin', 'admin', NULL, '2026-08-01 15:44:43', 1, 1, 0, 0, NULL, 0, '2026-08-01', 'Buenaoro', 'Mario', '', 'Cg7&TMjgMK2u', 0, NULL, 0, NULL),
(28, 'BTA0004', 'Mario Buenaoro', 'BTA0004', 'buenaoro.bta0004@bettythreads.com', NULL, 0, NULL, '+639457587556', 'Blk 2 lot 14 Sunshine fiesta subd.', '$2y$10$Dwu3eJj7EeiXbacdCP0lH.L2Gm33TteLs7DscvdQ9Js/9NTspw8Fq', 'admin', 'admin', NULL, '2026-08-01 15:46:52', 1, 1, 0, 0, NULL, 0, '2026-08-01', 'Buenaoro', 'Mario', '', 'Fa2$tf3vVz%m', 0, NULL, 0, NULL),
(29, 'BTA0005', 'Mario Buenaoro', 'BTA0005', 'buenaoro.bta0005@bettythreads.com', NULL, 0, NULL, '+639564545656', 'Blk 2 lot 14 Sunshine fiesta subd.', '$2y$10$aTwCqytLctJXUen.MnoXVO3yidThL3ubFrJ0u/Ou2/iPVK9xLzI9u', 'admin', 'admin', NULL, '2026-08-01 15:49:50', 1, 1, 0, 0, NULL, 0, '2026-08-01', 'Buenaoro', 'Mario', '', 'Ve3&MF@HLprY', 0, NULL, 0, NULL),
(32, NULL, 'mario', 'mario', 'caprojects699@gmail.com', NULL, 0, NULL, NULL, NULL, '$2y$10$OQWVOnrLDJ.graupO5AtBOMgb5JorIjNOjKjrNv7jbliVf4QP8Eui', 'customer', 'Customer', NULL, '2026-09-10 18:24:08', 1, 1, 0, 1, '2026-09-11 02:24:24', 1, NULL, '', '', NULL, NULL, 0, NULL, 0, NULL),
(36, NULL, 'Gojo Satoru', 'aikayumeko4', 'aikayumeko4@gmail.com', NULL, 0, NULL, NULL, NULL, '$2y$10$Msk27n2IYUh8WspHgJh5QeJ779EfQ61nSF7eQLJf4T/nQWtM6k5zq', 'customer', 'Customer', NULL, '2026-09-24 12:45:37', 0, 1, 0, 1, '2026-09-24 20:47:09', 1, NULL, '', '', NULL, NULL, 0, NULL, 0, NULL),
(38, NULL, 'Lyca Maligaya', 'lyca1102', 'minkigives@gmail.com', NULL, 0, NULL, NULL, NULL, '$2y$10$BuN0Z5D7MEo.oJC6NRwetO.Cc/0NsrvR.gsOAnzEUkR/qjDXXQ4FK', 'customer', 'Customer', NULL, '2026-09-28 16:35:45', 1, 1, 0, 1, '2026-09-29 00:37:40', 1, NULL, '', '', NULL, NULL, 0, NULL, 0, NULL),
(40, 'BTS0003', 'Max E. Vestappen', 'BTS0003', NULL, NULL, 0, NULL, '993 367 2819', 'Taytay Rizal', '$2y$10$pCQz9ysu9yDTz69i3AJBe.1vGUShuhEJrVFWCALxGs5ojhDl1W4ki', 'staff', 'Staff', NULL, '2026-10-01 13:53:03', 1, 1, 0, 0, NULL, 0, '1997-09-30', 'Vestappen', 'Max', 'E.', NULL, 0, NULL, 1, NULL),
(48, 'BTS0004', 'Lewis S Hamilton', 'Lewis_ham1', NULL, NULL, 0, NULL, '', '', '$2y$10$rAz0B25IFH5FgHxVabwlPurZE8e3He/.g4tK155hFX1baok5Ozc1u', 'staff', 'Staff', NULL, '2026-10-01 14:29:21', 1, 1, 0, 0, NULL, 1, '1985-01-07', 'Hamilton', 'Lewis', 'S', NULL, 0, NULL, 0, 'de9d6002c791edfcd9c057d5ee99bca555d847c15fae55424d97f209dfaa08bc'),
(49, 'BTS0005', 'Kimi A Antonelli', 'Kimi_ant12', NULL, NULL, 0, NULL, '+639984626636', 'Golden City Taytay Rizal', '$2y$10$NfAicIuv1HTMEfynj1G7rekKzOEvilxQqsVvBzOJzaK2GimlUZvzW', 'staff', 'Staff', NULL, '2026-10-01 15:05:17', 1, 1, 0, 0, NULL, 1, '1999-08-05', 'Antonelli', 'Kimi', 'A', NULL, 0, NULL, 0, NULL),
(50, NULL, 'rheycelj', 'rey', 'reyciel639@gmail.com', NULL, 0, NULL, NULL, NULL, '$2y$10$.Ka5UoUp7g0FSjZ9ZcFZH.PY1hvzAbVbjl.LvD8oqqQ1XUfoJJ3y6', 'customer', 'Customer', NULL, '2026-10-02 08:22:04', 1, 1, 0, 1, '2026-10-02 16:22:52', 1, NULL, '', '', NULL, NULL, 0, NULL, 0, NULL),
(51, NULL, 'Charles Leclerc', 'leclerc16', 'randombotla@gmail.com', NULL, 0, NULL, NULL, NULL, '$2y$10$Y7Z6p9Hauz8d4NOK5pZTX.5vXgm186Bm6DZDNur2zDfo2AIfpYsJ6', 'customer', 'Customer', NULL, '2026-10-06 14:30:38', 1, 1, 0, 1, '2026-10-06 22:37:19', 1, NULL, '', '', NULL, NULL, 0, NULL, 0, NULL),
(52, NULL, 'Dennis Park', 'dennispark1', 'parkisabella94@gmail.com', NULL, 0, NULL, NULL, NULL, '$2y$10$f2nS3UICHEZH0MhfvV/vDeG88Cjtc3vzOKcrDz9VDI7GupBOy9lRq', 'customer', 'Customer', NULL, '2026-10-07 15:53:10', 1, 1, 0, 1, '2026-10-07 23:53:40', 1, NULL, '', '', NULL, NULL, 0, NULL, 0, NULL),
(54, 'BTA0007', 'Mario Buenaoro', 'hehehe', 'buenaoromario4@gmail.com', 'buenaomario@gmail.com', 1, NULL, '987 654 3212', 'Blk 2 lot 14 Sunshine fiesta subd.', '$2y$12$yJS489KppbUqs58v7HHBvunqQ6YjxWIOqiq2XzpB0g4ajf/KM3mwK', 'admin', 'admin', NULL, '2026-10-24 16:51:23', 1, 1, 0, 0, NULL, 1, '2004-03-03', 'Buenaoro', 'Mario', '', NULL, 0, NULL, 0, NULL),
(55, 'BTS0007', 'Nico M. Hulkenberg', 'Hulkenberg27', NULL, NULL, 0, NULL, '+639976532234', 'Villa Taytay Rizal', '$2y$10$FnLvW.yntd06ft5uf5I5wer6hHp95nO8qKXJ4aa05IrWU.EuO2XLW', 'staff', 'Staff', NULL, '2026-11-02 08:00:52', 1, 1, 0, 0, NULL, 1, '1990-11-15', 'Hulkenberg', 'Nico', 'M.', NULL, 0, NULL, 0, NULL),
(56, NULL, 'mario buenaoro', 'akotomamamo', 'buenaomario@gmail.com', NULL, 0, NULL, NULL, NULL, '$2y$12$/NUnAdg2lDRfQxFfiLRT6eLRYcQqRjgXUtKRRB0V2UaJZc7zV8HSO', 'customer', 'Customer', NULL, '2026-11-05 09:20:18', 1, 1, 0, 1, '2026-11-05 17:20:52', 1, NULL, '', '', NULL, NULL, 0, NULL, 0, '7a2b72a593779091dc65f8475d49cac163ebedeb88d0f496e5e58abbcc576da3');

-- --------------------------------------------------------

--
-- Table structure for table `user_sessions`
--

CREATE TABLE `user_sessions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `session_id` varchar(128) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text NOT NULL,
  `last_activity` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `account_deactivation_requests`
--
ALTER TABLE `account_deactivation_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_customer_id` (`customer_id`);

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `admin_recovery_tokens`
--
ALTER TABLE `admin_recovery_tokens`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_token_hash` (`token_hash`),
  ADD KEY `idx_expires` (`expires_at`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `backups`
--
ALTER TABLE `backups`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_backup_date` (`backup_date`),
  ADD KEY `idx_type` (`backup_type`);

--
-- Indexes for table `backup_email_verifications`
--
ALTER TABLE `backup_email_verifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_expires` (`expires_at`);

--
-- Indexes for table `backup_schedule_logs`
--
ALTER TABLE `backup_schedule_logs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_last_run` (`last_run_date`);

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
-- Indexes for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`);

--
-- Indexes for table `customer_addresses`
--
ALTER TABLE `customer_addresses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `customer_notifications`
--
ALTER TABLE `customer_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `customer_requests`
--
ALTER TABLE `customer_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_customer` (`customer_id`),
  ADD KEY `idx_transaction` (`transaction_id`),
  ADD KEY `idx_sale_code` (`sale_code`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `damaged_items`
--
ALTER TABLE `damaged_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `faqs`
--
ALTER TABLE `faqs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `inventory_options`
--
ALTER TABLE `inventory_options`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `password_history`
--
ALTER TABLE `password_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_created` (`user_id`,`created_at`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_id_code` (`product_id_code`),
  ADD UNIQUE KEY `item_code` (`item_code`),
  ADD UNIQUE KEY `sku` (`sku`);

--
-- Indexes for table `restocking_history`
--
ALTER TABLE `restocking_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_product_id` (`product_id`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_sales_product` (`product_id`),
  ADD KEY `idx_sales_customer_id` (`customer_id`);

--
-- Indexes for table `system_notifications`
--
ALTER TABLE `system_notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`),
  ADD UNIQUE KEY `setting_key_2` (`setting_key`);

--
-- Indexes for table `terms_and_conditions`
--
ALTER TABLE `terms_and_conditions`
  ADD PRIMARY KEY (`id`);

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
-- Indexes for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `account_deactivation_requests`
--
ALTER TABLE `account_deactivation_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1457;

--
-- AUTO_INCREMENT for table `admin_recovery_tokens`
--
ALTER TABLE `admin_recovery_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=443;

--
-- AUTO_INCREMENT for table `backups`
--
ALTER TABLE `backups`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `backup_email_verifications`
--
ALTER TABLE `backup_email_verifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `backup_schedule_logs`
--
ALTER TABLE `backup_schedule_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=137;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `chat_messages`
--
ALTER TABLE `chat_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `customer_addresses`
--
ALTER TABLE `customer_addresses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `customer_notifications`
--
ALTER TABLE `customer_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=173;

--
-- AUTO_INCREMENT for table `customer_requests`
--
ALTER TABLE `customer_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `damaged_items`
--
ALTER TABLE `damaged_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `faqs`
--
ALTER TABLE `faqs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `inventory_options`
--
ALTER TABLE `inventory_options`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT for table `password_history`
--
ALTER TABLE `password_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=148;

--
-- AUTO_INCREMENT for table `restocking_history`
--
ALTER TABLE `restocking_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=409;

--
-- AUTO_INCREMENT for table `system_notifications`
--
ALTER TABLE `system_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=466;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=733;

--
-- AUTO_INCREMENT for table `terms_and_conditions`
--
ALTER TABLE `terms_and_conditions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=313;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- AUTO_INCREMENT for table `user_sessions`
--
ALTER TABLE `user_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `account_deactivation_requests`
--
ALTER TABLE `account_deactivation_requests`
  ADD CONSTRAINT `fk_deact_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `fk_cart_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cart_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD CONSTRAINT `chat_messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chat_messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `customer_addresses`
--
ALTER TABLE `customer_addresses`
  ADD CONSTRAINT `customer_addresses_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `customer_notifications`
--
ALTER TABLE `customer_notifications`
  ADD CONSTRAINT `customer_notifications_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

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
