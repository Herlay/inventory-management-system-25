-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 13, 2025 at 05:09 PM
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
-- Database: `inventory_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `created_at`) VALUES
(5, 'Engines', '2025-09-04 17:44:25'),
(6, 'HP', '2025-09-04 17:51:08'),
(7, 'samsung', '2025-09-04 17:53:08'),
(9, 'Headphone', '2025-09-06 14:24:54');

-- --------------------------------------------------------

--
-- Table structure for table `credit_payments`
--

CREATE TABLE `credit_payments` (
  `id` int(11) NOT NULL,
  `credit_id` int(11) NOT NULL,
  `paid_amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `payment_date` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `credit_payments`
--

INSERT INTO `credit_payments` (`id`, `credit_id`, `paid_amount`, `payment_method`, `payment_date`) VALUES
(1, 9, 200000.00, 'Cash', '2025-09-11 17:54:12'),
(2, 8, 9000.00, 'Cash', '2025-09-11 17:57:13'),
(3, 9, 40000.00, 'Cash', '2025-09-11 17:57:30'),
(4, 9, 3000.00, 'Cash', '2025-09-11 17:58:19'),
(5, 9, 1000.00, 'Bank Transfer', '2025-09-11 18:02:09'),
(6, 9, 200.00, 'Cash', '2025-09-12 10:55:22'),
(7, 9, 910.00, 'Bank Transfer', '2025-09-12 10:55:41'),
(8, 7, 500.00, 'Cash', '2025-09-12 11:02:36'),
(9, 7, 700.00, 'Bank Transfer', '2025-09-12 11:03:58'),
(10, 10, 5000.00, 'Cash', '2025-09-12 11:14:55'),
(11, 11, 100000.00, 'Cash', '2025-09-12 14:29:23'),
(12, 11, 10000.00, 'Cash', '2025-09-12 14:29:33'),
(13, 3, 1500.00, 'Bank Transfer', '2025-09-12 14:38:12'),
(14, 11, 10000.00, 'Cash', '2025-09-12 14:55:04'),
(15, 12, 9000.00, 'Other', '2025-09-13 08:37:39'),
(16, 13, 30.00, 'Bank Transfer', '2025-09-13 10:20:27'),
(17, 13, 20.00, 'Cash', '2025-09-13 10:21:20'),
(18, 12, 10000.00, 'Cash', '2025-09-13 12:34:25'),
(19, 12, 70000.00, 'Cash', '2025-09-13 12:34:32'),
(20, 14, 500.00, 'Cash', '2025-09-13 13:10:37');

-- --------------------------------------------------------

--
-- Table structure for table `credit_sales`
--

CREATE TABLE `credit_sales` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `transaction_id` varchar(20) NOT NULL,
  `customer_name` varchar(255) NOT NULL,
  `customer_phone` varchar(20) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `amount_paid` decimal(10,2) DEFAULT 0.00,
  `status` varchar(20) DEFAULT 'not_paid'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `credit_sales`
--

INSERT INTO `credit_sales` (`id`, `user_id`, `transaction_id`, `customer_name`, `customer_phone`, `total_amount`, `created_at`, `amount_paid`, `status`) VALUES
(12, 0, 'CRD-250912-012', 'Akeem Olamilekan Jimoh', '32848932', 89000.00, '2025-09-12 14:54:23', 89000.00, 'not_paid'),
(13, 0, 'CRD-250913-013', 'Asake', '32889289', 50.00, '2025-09-13 10:18:59', 50.00, 'not_paid'),
(14, 0, 'CRD-250913-014', 'Akeem Olamilekan Jimoh', '32848932', 1500.00, '2025-09-13 13:10:18', 500.00, 'not_paid'),
(15, 0, 'CRD-250913-015', 'Shola', '1232', 500.00, '2025-09-13 13:13:17', 0.00, 'not_paid'),
(16, 0, 'CRD-250913-016', 'Tayo', '438993', 900.00, '2025-09-13 14:37:54', 0.00, 'not_paid'),
(17, 0, 'CRD-250913-017', 'Bola', '32929', 2400.00, '2025-09-13 14:47:57', 0.00, 'not_paid'),
(18, 0, 'CRD-250913-018', 'alabi', '23992', 500.00, '2025-09-13 14:51:18', 0.00, 'not_paid'),
(19, 0, 'CRD-250913-019', 'Debby', '389823', 2800.00, '2025-09-13 14:54:45', 0.00, 'not_paid'),
(20, 0, 'CRD-250913-020', 'Bimbo', '8928923', 2500.00, '2025-09-13 15:01:33', 0.00, 'not_paid'),
(21, 0, 'CRD-250913-021', 'Tayo', '3298892', 500.00, '2025-09-13 15:01:52', 0.00, 'not_paid'),
(22, 1, 'CRD-250913-022', 'Akeem Olamilekan Jimoh', '32848932', 500.00, '2025-09-13 15:12:19', 0.00, 'not_paid'),
(23, 2, 'CRD-250913-023', 'Akeem Olamilekan Jimoh', '32848932', 400.00, '2025-09-13 15:59:35', 0.00, 'not_paid');

-- --------------------------------------------------------

--
-- Table structure for table `credit_sale_items`
--

CREATE TABLE `credit_sale_items` (
  `id` int(11) NOT NULL,
  `credit_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `credit_sale_items`
--

INSERT INTO `credit_sale_items` (`id`, `credit_id`, `product_id`, `product_name`, `unit_price`, `quantity`, `total`, `created_at`) VALUES
(1, 1, 15, 'Charger', 600.00, 5, 3000.00, '2025-09-11 14:52:08'),
(2, 2, 15, 'Charger', 600.00, 5, 3000.00, '2025-09-11 14:56:02'),
(3, 3, 15, 'Charger', 600.00, 3, 1800.00, '2025-09-11 14:58:06'),
(4, 4, 15, 'Charger', 600.00, 3, 1800.00, '2025-09-11 14:58:37'),
(5, 5, 15, 'Charger', 600.00, 1, 600.00, '2025-09-11 14:59:58'),
(6, 6, 15, 'Charger', 600.00, 1, 600.00, '2025-09-11 15:03:12'),
(7, 7, 15, 'Charger', 600.00, 2, 1200.00, '2025-09-11 15:25:19'),
(8, 8, 16, 'Fan', 9000.00, 1, 9000.00, '2025-09-11 17:26:27'),
(9, 9, 16, 'Fan', 9000.00, 5, 45000.00, '2025-09-11 17:27:16'),
(10, 9, 19, 'Laptop', 40000.00, 5, 200000.00, '2025-09-11 17:27:16'),
(11, 10, 16, 'Fan', 9000.00, 1, 9000.00, '2025-09-12 11:07:02'),
(12, 11, 19, 'Laptop', 40000.00, 3, 120000.00, '2025-09-12 11:07:20'),
(13, 12, 16, 'Fan', 9000.00, 1, 9000.00, '2025-09-12 14:54:23'),
(14, 12, 19, 'Laptop', 40000.00, 2, 80000.00, '2025-09-12 14:54:23'),
(15, 13, 24, 'maggi', 10.00, 5, 50.00, '2025-09-13 10:18:59'),
(16, 14, 28, 'Biscuit', 500.00, 3, 1500.00, '2025-09-13 13:10:18'),
(17, 15, 28, 'Biscuit', 500.00, 1, 500.00, '2025-09-13 13:13:17'),
(18, 16, 28, 'Biscuit', 500.00, 1, 500.00, '2025-09-13 14:37:54'),
(19, 16, 29, 'Shola', 400.00, 1, 400.00, '2025-09-13 14:37:54'),
(20, 17, 29, 'Shola', 400.00, 1, 400.00, '2025-09-13 14:47:57'),
(21, 17, 28, 'Biscuit', 500.00, 4, 2000.00, '2025-09-13 14:47:57'),
(22, 18, 28, 'Biscuit', 500.00, 1, 500.00, '2025-09-13 14:51:18'),
(23, 19, 28, 'Biscuit', 500.00, 4, 2000.00, '2025-09-13 14:54:45'),
(24, 19, 29, 'Shola', 400.00, 2, 800.00, '2025-09-13 14:54:45'),
(25, 20, 28, 'Biscuit', 500.00, 5, 2500.00, '2025-09-13 15:01:33'),
(26, 21, 28, 'Biscuit', 500.00, 1, 500.00, '2025-09-13 15:01:52'),
(27, 22, 28, 'Biscuit', 500.00, 1, 500.00, '2025-09-13 15:12:19'),
(28, 23, 29, 'Shola', 400.00, 1, 400.00, '2025-09-13 15:59:35');

-- --------------------------------------------------------

--
-- Table structure for table `deposits`
--

CREATE TABLE `deposits` (
  `id` int(11) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `deposit_amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `deposit_date` datetime NOT NULL DEFAULT current_timestamp(),
  `notes` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `deposits`
--

INSERT INTO `deposits` (`id`, `customer_name`, `phone`, `deposit_amount`, `payment_method`, `deposit_date`, `notes`, `created_at`) VALUES
(1, 'dammy', '09042898819', 20000.00, 'Bank Transfer', '2025-09-04 11:33:44', 'Vehicle Engine', '2025-09-04 11:33:44'),
(2, 'Ayo', '28918912', 10000.00, 'Bank Transfer', '2025-09-04 12:21:24', 'Fuel', '2025-09-04 12:21:24'),
(3, 'Interface', '38243787823', 300.00, 'Cash', '2025-09-06 14:40:13', 'Rav 4', '2025-09-06 14:40:13'),
(5, 'Ojp', '32982', 4000.00, 'Card', '2025-09-06 14:43:46', 'Benz', '2025-09-06 14:43:46'),
(6, 'Toke', '93289', 3292.00, 'Bank Transfer', '2025-09-13 10:18:09', 'nfdsnl', '2025-09-13 10:18:09');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `category` varchar(100) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `unit` varchar(50) DEFAULT NULL,
  `cost_price` decimal(10,2) NOT NULL,
  `selling_price` decimal(10,2) NOT NULL,
  `supplier` varchar(255) DEFAULT NULL,
  `date_added` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `category`, `quantity`, `unit`, `cost_price`, `selling_price`, `supplier`, `date_added`) VALUES
(28, 'Biscuit', 'HP', 3, 'Sets', 200.00, 500.00, 'Interface', '2025-09-13 11:48:50'),
(29, 'Shola', 'Headphone', 1, 'Pair', 200.00, 400.00, 'SHPlus', '2025-09-13 11:49:08');

-- --------------------------------------------------------

--
-- Table structure for table `quotations`
--

CREATE TABLE `quotations` (
  `id` int(11) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_phone` varchar(20) DEFAULT NULL,
  `total` decimal(10,2) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `quotations`
--

INSERT INTO `quotations` (`id`, `customer_name`, `customer_phone`, `total`, `created_at`) VALUES
(14, 'Interface', '092919', 800.00, '2025-09-13 15:24:06');

-- --------------------------------------------------------

--
-- Table structure for table `quotation_items`
--

CREATE TABLE `quotation_items` (
  `id` int(11) NOT NULL,
  `quotation_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `total` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `quotation_items`
--

INSERT INTO `quotation_items` (`id`, `quotation_id`, `product_id`, `quantity`, `price`, `total`) VALUES
(17, 14, 29, 2, 400.00, 800.00);

-- --------------------------------------------------------

--
-- Table structure for table `refunds`
--

CREATE TABLE `refunds` (
  `id` int(11) NOT NULL,
  `sale_item_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `refunds`
--

INSERT INTO `refunds` (`id`, `sale_item_id`, `quantity`, `created_at`) VALUES
(1, 111, 15, '2025-09-12 16:55:25'),
(2, 112, 5, '2025-09-12 16:55:41'),
(3, 113, 11, '2025-09-12 16:58:22'),
(4, 114, 11, '2025-09-12 17:01:57'),
(5, 115, 18, '2025-09-13 08:39:15'),
(6, 116, 18, '2025-09-13 08:40:59'),
(7, 117, 3, '2025-09-13 08:41:08'),
(8, 118, 19, '2025-09-13 08:41:29'),
(9, 119, 3, '2025-09-13 08:49:28'),
(10, 120, 20, '2025-09-13 09:26:21'),
(11, 119, 2, '2025-09-13 10:07:13'),
(12, 122, 5, '2025-09-13 10:10:09'),
(13, 125, 4, '2025-09-13 13:38:47'),
(14, 129, 2, '2025-09-13 15:28:26'),
(15, 130, 1, '2025-09-13 16:00:35');

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` int(10) UNSIGNED NOT NULL,
  `transaction_id` varchar(50) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity_sold` int(11) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `sale_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `sold_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `total` decimal(10,2) DEFAULT 0.00,
  `customer_name` varchar(255) NOT NULL,
  `customer_address` text DEFAULT NULL,
  `customer_phone` varchar(20) DEFAULT NULL,
  `payment_method` enum('Cash','Transfer','Card') NOT NULL DEFAULT 'Cash'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`id`, `transaction_id`, `user_id`, `product_id`, `quantity_sold`, `total_price`, `sale_date`, `sold_by`, `created_at`, `total`, `customer_name`, `customer_address`, `customer_phone`, `payment_method`) VALUES
(28, NULL, 1, 0, 0, 0.00, '2025-08-30 23:37:11', 1, '2025-08-31 00:37:11', 80.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '293832', 'Cash'),
(29, NULL, 2, 0, 0, 0.00, '2025-08-30 23:46:32', 2, '2025-08-31 00:46:32', 1000.00, 'Olayinka Arinola Jacob', 'No 2b. Opposite Goldac Academy Secondary School, Asadam, Ilorin, Kwara State', '797979', 'Cash'),
(30, NULL, 1, 0, 0, 0.00, '2025-08-30 23:48:00', 1, '2025-08-31 00:48:00', 150000.00, 'Olayinka Arinola Jacob', 'No 2b. Opposite Goldac Academy Secondary School, Asadam, Ilorin, Kwara State', '3131', 'Cash'),
(32, NULL, 2, 0, 0, 0.00, '2025-09-01 15:00:27', 2, '2025-09-01 16:00:27', 10000.00, 'Olayinka Arinola Jacob', 'No 2b. Opposite Goldac Academy Secondary School, Asadam, Ilorin, Kwara State', '38243428', 'Cash'),
(33, NULL, 2, 0, 0, 0.00, '2025-09-01 15:01:42', 2, '2025-09-01 16:01:42', 3000.00, 'Olayinka Arinola Jacob', 'No 2b. Opposite Goldac Academy Secondary School, Asadam, Ilorin, Kwara State', '85835', 'Cash'),
(34, NULL, 2, 0, 0, 0.00, '2025-09-01 15:04:45', 2, '2025-09-01 16:04:45', 200.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '3288329', 'Cash'),
(35, NULL, 2, 0, 0, 0.00, '2025-09-01 15:06:07', 2, '2025-09-01 16:06:07', 750.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '32848932', 'Cash'),
(36, NULL, 2, 0, 0, 0.00, '2025-09-01 15:09:48', 2, '2025-09-01 16:09:48', 600000.00, 'Olayinka Arinola Jacob`', 'No 2b. Opposite Goldac Academy Secondary School, Asadam, Ilorin, Kwara State', '288932', 'Cash'),
(37, NULL, 2, 0, 0, 0.00, '2025-09-01 15:11:41', 2, '2025-09-01 16:11:41', 1800000.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '328388342', 'Cash'),
(38, NULL, 2, 0, 0, 0.00, '2025-09-01 15:13:55', 2, '2025-09-01 16:13:55', 2400000.00, 'Olayinka Arinola Jacob', 'No 2b. Opposite Goldac Academy Secondary School, Asadam, Ilorin, Kwara State', '382848923', 'Cash'),
(39, NULL, 2, 0, 0, 0.00, '2025-09-01 15:16:03', 2, '2025-09-01 16:16:03', 3000000.00, 'Olayinka Arinola Jacob', 'No 2b. Opposite Goldac Academy Secondary School, Asadam, Ilorin, Kwara State', '23878723874', 'Cash'),
(40, NULL, 2, 0, 0, 0.00, '2025-09-01 15:42:26', 2, '2025-09-01 16:42:26', 1000.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '327783', 'Cash'),
(41, NULL, 2, 0, 0, 0.00, '2025-09-01 16:33:11', 2, '2025-09-01 17:33:11', 2400000.00, 'Olayinka Arinola Jacob', 'No 2b. Opposite Goldac Academy Secondary School, Asadam, Ilorin, Kwara State', '328989342', 'Cash'),
(42, NULL, 2, 0, 0, 0.00, '2025-09-01 16:35:28', 2, '2025-09-01 17:35:28', 500.00, 'Olayinka Arinola Jacob', 'No 2b. Opposite Goldac Academy Secondary School, Asadam, Ilorin, Kwara State', '6776', 'Cash'),
(43, NULL, 1, 0, 0, 0.00, '2025-09-01 16:39:30', 1, '2025-09-01 17:39:30', 50.00, 'Olayinka Arinola Jacob', 'No 2b. Opposite Goldac Academy Secondary School, Asadam, Ilorin, Kwara State', '756', 'Cash'),
(44, NULL, 2, 0, 0, 0.00, '2025-09-01 16:57:18', 2, '2025-09-01 17:57:18', 600000.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '675', 'Cash'),
(45, NULL, 2, 0, 0, 0.00, '2025-09-01 23:07:13', 2, '2025-09-02 00:07:13', 300.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '7728', 'Cash'),
(46, NULL, 2, 0, 0, 0.00, '2025-09-01 23:21:31', 2, '2025-09-02 00:21:31', 1800000.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '377832', 'Cash'),
(47, NULL, 2, 0, 0, 0.00, '2025-09-01 23:35:21', 2, '2025-09-02 00:35:21', 600000.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '32848932', 'Cash'),
(50, NULL, 2, 0, 0, 0.00, '2025-09-01 23:50:06', 2, '2025-09-02 00:50:06', 600000.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '32848932', 'Cash'),
(51, NULL, 2, 0, 0, 0.00, '2025-09-01 23:51:44', 2, '2025-09-02 00:51:44', 50.00, 'Olayinka Arinola Jacob', 'No 2b. Opposite Goldac Academy Secondary School, Asadam, Ilorin, Kwara State', '32848932', 'Cash'),
(52, NULL, 2, 0, 0, 0.00, '2025-09-02 00:39:08', 2, '2025-09-02 01:39:08', 600000.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '32848932', 'Cash'),
(53, NULL, 2, 0, 0, 0.00, '2025-09-02 00:45:08', 2, '2025-09-02 01:45:08', 600000.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '717', 'Cash'),
(54, NULL, 2, 0, 0, 0.00, '2025-09-02 01:08:27', 2, '2025-09-02 02:08:27', 50.00, 'Olayinka Arinola Jacob', 'No 2b. Opposite Goldac Academy Secondary School, Asadam, Ilorin, Kwara State', '32848932', 'Cash'),
(55, NULL, 2, 0, 0, 0.00, '2025-09-02 01:12:54', 2, '2025-09-02 02:12:54', 50.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '32848932', 'Cash'),
(56, NULL, 2, 0, 0, 0.00, '2025-09-02 01:16:43', 2, '2025-09-02 02:16:43', 600.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '32848932', 'Cash'),
(57, NULL, 2, 0, 0, 0.00, '2025-09-02 01:30:23', 0, '2025-09-02 02:30:23', 1200.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '32848932', 'Cash'),
(58, NULL, 2, 0, 0, 0.00, '2025-09-02 01:39:23', 0, '2025-09-02 02:39:23', 500.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '32848932', 'Cash'),
(61, NULL, 2, 0, 0, 0.00, '2025-09-02 01:57:12', 2, '2025-09-02 02:57:12', 5000.00, 'Olayinka Arinola Jacob', 'No 2b. Opposite Goldac Academy Secondary School, Asadam, Ilorin, Kwara State', '32848932', 'Cash'),
(62, NULL, 2, 0, 0, 0.00, '2025-09-02 07:58:21', 2, '2025-09-02 08:58:21', 5000.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '32848932', 'Cash'),
(63, NULL, 2, 0, 0, 0.00, '2025-09-02 08:25:06', 2, '2025-09-02 09:25:06', 5000.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '32848932', 'Cash'),
(64, NULL, 3, 0, 0, 0.00, '2025-09-02 15:25:04', 3, '2025-09-02 16:25:04', 35000.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '32848932', 'Cash'),
(65, NULL, 3, 0, 0, 0.00, '2025-09-02 17:42:05', 3, '2025-09-02 18:42:05', 96000.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '3287732', 'Cash'),
(66, NULL, 3, 0, 0, 0.00, '2025-09-02 18:54:18', 3, '2025-09-02 19:54:18', 500.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '32848932', 'Cash'),
(67, NULL, 1, 0, 0, 0.00, '2025-09-02 19:07:06', 1, '2025-09-02 20:07:06', 2500.00, 'Olayinka Arinola Jacob', 'No 2b. Opposite Goldac Academy Secondary School, Asadam, Ilorin, Kwara State', '32848932', 'Cash'),
(68, NULL, 3, 0, 0, 0.00, '2025-09-03 10:24:41', 3, '2025-09-03 11:24:41', 20000.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '56', 'Cash'),
(73, NULL, 3, 0, 0, 0.00, '2025-09-03 11:49:10', NULL, '2025-09-03 12:49:10', 9000.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(74, NULL, 3, 0, 0, 0.00, '2025-09-03 11:51:04', NULL, '2025-09-03 12:51:04', 9000.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(75, NULL, 3, 0, 0, 0.00, '2025-09-03 11:57:45', NULL, '2025-09-03 12:57:45', 9000.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(76, NULL, 3, 0, 0, 0.00, '2025-09-03 11:58:56', NULL, '2025-09-03 12:58:56', 1100.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(77, NULL, 3, 0, 0, 0.00, '2025-09-03 11:59:22', NULL, '2025-09-03 12:59:22', 4000.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '32848932', 'Cash'),
(78, NULL, 3, 0, 0, 0.00, '2025-09-03 12:05:15', NULL, '2025-09-03 13:05:15', 9000.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(79, NULL, 3, 0, 0, 0.00, '2025-09-04 16:56:03', NULL, '2025-09-04 17:56:03', 40000.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(80, NULL, 8, 0, 0, 0.00, '2025-09-06 13:44:39', NULL, '2025-09-06 14:44:39', 3000.00, 'Akeem Olamilekan Jimoh', 'Nill', 'Nill', 'Cash'),
(81, NULL, 3, 0, 0, 0.00, '2025-09-09 11:17:46', NULL, '2025-09-09 12:17:46', 500.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(82, NULL, 3, 0, 0, 0.00, '2025-09-09 11:18:06', NULL, '2025-09-09 12:18:06', 9900.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(83, NULL, 3, 0, 0, 0.00, '2025-09-09 12:07:57', NULL, '2025-09-09 13:07:57', 803.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(84, NULL, 3, 0, 0, 0.00, '2025-09-09 13:06:54', NULL, '2025-09-09 14:06:54', 500.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(85, NULL, 3, 0, 0, 0.00, '2025-09-09 16:44:34', NULL, '2025-09-09 17:44:34', 4000.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(86, NULL, 3, 0, 0, 0.00, '2025-09-09 16:46:41', NULL, '2025-09-09 17:46:41', 3600.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '3289289', 'Cash'),
(87, NULL, 3, 0, 0, 0.00, '2025-09-09 16:48:22', NULL, '2025-09-09 17:48:22', 4500.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '9321932', 'Cash'),
(88, NULL, 3, 0, 0, 0.00, '2025-09-09 17:02:32', NULL, '2025-09-09 18:02:32', 4000.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(89, NULL, 3, 0, 0, 0.00, '2025-09-09 19:49:40', NULL, '2025-09-09 20:49:40', 500.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(90, NULL, 3, 0, 0, 0.00, '2025-09-09 22:55:26', NULL, '2025-09-09 23:55:26', 3000.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(91, NULL, 3, 0, 0, 0.00, '2025-09-10 17:04:46', NULL, '2025-09-10 18:04:46', 4000.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(92, 'TXN-20250910-58082F12', 3, 0, 0, 0.00, '2025-09-10 17:12:51', NULL, '2025-09-10 18:12:51', 12000.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(93, 'TXN-20250910-D546B5C9', 3, 0, 0, 0.00, '2025-09-10 17:13:55', NULL, '2025-09-10 18:13:55', 18000.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(94, 'TXN-20250910-541AE731', 3, 0, 0, 0.00, '2025-09-10 17:17:47', NULL, '2025-09-10 18:17:47', 1800.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(95, 'TXN-20250910-0095', 3, 0, 0, 0.00, '2025-09-10 17:21:32', NULL, '2025-09-10 18:21:32', 1500.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(96, 'TXN-20250911-0096', 3, 0, 0, 0.00, '2025-09-11 08:49:13', NULL, '2025-09-11 09:49:13', 59703.00, 'Akeem Olamilekan Jimoh', 'No. 49 NUT Shopping Complex, Asadam, Ilorin, Kwara State.', '32848932', 'Cash'),
(97, 'TXN-20250911-0097', 3, 0, 0, 0.00, '2025-09-11 10:50:42', NULL, '2025-09-11 11:50:42', 40000.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(98, 'TXN-20250911-0098', 3, 0, 0, 0.00, '2025-09-11 10:51:24', NULL, '2025-09-11 11:51:24', 8000.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(99, 'TXN-20250911-0099', 3, 0, 0, 0.00, '2025-09-11 10:51:40', NULL, '2025-09-11 11:51:40', 40000.00, 'Nill', 'Nill', 'Nill', 'Transfer'),
(100, 'TXN-20250911-0100', 3, 0, 0, 0.00, '2025-09-11 11:56:08', NULL, '2025-09-11 12:56:08', 81800.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(101, 'TXN-20250911-0101', 3, 0, 0, 0.00, '2025-09-11 12:01:58', NULL, '2025-09-11 13:01:58', 3200.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(102, 'TXN-20250911-0102', 3, 0, 0, 0.00, '2025-09-11 12:17:33', NULL, '2025-09-11 13:17:33', 9000.00, 'Nill', 'Nill', 'Nill', 'Transfer'),
(103, 'TXN-20250912-0103', 3, 0, 0, 0.00, '2025-09-12 13:56:52', NULL, '2025-09-12 14:56:52', 10500.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(104, 'TXN-20250912-0104', 3, 0, 0, 0.00, '2025-09-12 14:43:55', NULL, '2025-09-12 15:43:55', 9.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(105, 'TXN-20250912-0105', 3, 0, 0, 0.00, '2025-09-12 15:53:54', NULL, '2025-09-12 16:53:54', 6000.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(106, 'TXN-20250912-0106', 3, 0, 0, 0.00, '2025-09-12 15:55:05', NULL, '2025-09-12 16:55:05', 112500.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(107, 'TXN-20250912-0107', 3, 0, 0, 0.00, '2025-09-12 16:00:51', NULL, '2025-09-12 17:00:51', 99000.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(108, 'TXN-20250912-0108', 3, 0, 0, 0.00, '2025-09-12 16:12:23', NULL, '2025-09-12 17:12:23', 9000.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(109, 'TXN-20250913-0109', 3, 0, 0, 0.00, '2025-09-13 07:40:19', NULL, '2025-09-13 08:40:19', 18509.00, 'Nill', 'Nill', 'Nill', 'Transfer'),
(110, 'TXN-20250913-0110', 3, 0, 0, 0.00, '2025-09-13 07:48:18', NULL, '2025-09-13 08:48:18', 2500.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(111, 'TXN-20250913-0111', 3, 0, 0, 0.00, '2025-09-13 08:25:15', NULL, '2025-09-13 09:25:15', 6000.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(112, 'TXN-20250913-0112', 3, 0, 0, 0.00, '2025-09-13 08:26:53', NULL, '2025-09-13 09:26:53', 50.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(113, 'TXN-20250913-0113', 3, 0, 0, 0.00, '2025-09-13 09:09:07', NULL, '2025-09-13 10:09:07', 50.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(114, 'TXN-20250913-0114', 3, 0, 0, 0.00, '2025-09-13 11:35:17', NULL, '2025-09-13 12:35:17', 2500.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(115, 'TXN-20250913-0115', 2, 0, 0, 0.00, '2025-09-13 12:12:12', NULL, '2025-09-13 13:12:12', 500.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(116, 'TXN-20250913-0116', 1, 0, 0, 0.00, '2025-09-13 12:38:08', NULL, '2025-09-13 13:38:08', 3000.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(117, 'TXN-20250913-0117', 1, 0, 0, 0.00, '2025-09-13 13:08:00', NULL, '2025-09-13 14:08:00', 400.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(118, 'TXN-20250913-0118', 1, 0, 0, 0.00, '2025-09-13 13:11:13', NULL, '2025-09-13 14:11:13', 400.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(119, 'TXN-20250913-0119', 1, 0, 0, 0.00, '2025-09-13 13:15:12', NULL, '2025-09-13 14:15:12', 800.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(120, 'TXN-20250913-0120', 1, 0, 0, 0.00, '2025-09-13 13:17:05', NULL, '2025-09-13 14:17:05', 800.00, 'Nill', 'Nill', 'Nill', 'Cash'),
(121, 'TXN-20250913-0121', 2, 0, 0, 0.00, '2025-09-13 15:00:09', NULL, '2025-09-13 16:00:09', 500.00, 'Nill', 'Nill', 'Nill', 'Cash');

-- --------------------------------------------------------

--
-- Stand-in structure for view `sales_report`
-- (See below for the actual view)
--
CREATE TABLE `sales_report` (
`sale_id` int(10) unsigned
,`sale_date` timestamp
,`product_id` int(11)
,`product_name` varchar(255)
,`quantity_sold` int(11)
,`cost_price` decimal(10,2)
,`selling_price` decimal(10,2)
,`total_price` decimal(20,2)
,`customer_name` varchar(255)
,`customer_phone` varchar(20)
,`sold_by` varchar(100)
,`created_at` datetime
);

-- --------------------------------------------------------

--
-- Table structure for table `sale_items`
--

CREATE TABLE `sale_items` (
  `id` int(11) NOT NULL,
  `sale_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `selling_price` decimal(10,2) NOT NULL,
  `cost_price` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sale_items`
--

INSERT INTO `sale_items` (`id`, `sale_id`, `product_id`, `quantity`, `selling_price`, `cost_price`) VALUES
(28, 26, 5, 3, 50000.00, 0.00),
(29, 27, 4, 4, 20.00, 0.00),
(30, 28, 4, 4, 20.00, 0.00),
(31, 29, 2, 5, 200.00, 0.00),
(32, 30, 5, 3, 50000.00, 0.00),
(33, 32, 9, 20, 500.00, 0.00),
(34, 33, 8, 5, 600.00, 0.00),
(35, 34, 4, 4, 50.00, 0.00),
(36, 35, 4, 15, 50.00, 0.00),
(37, 36, 5, 1, 600000.00, 0.00),
(38, 37, 5, 3, 600000.00, 0.00),
(39, 38, 5, 4, 600000.00, 0.00),
(40, 39, 5, 5, 600000.00, 0.00),
(41, 40, 7, 2, 500.00, 0.00),
(42, 41, 5, 4, 600000.00, 0.00),
(43, 42, 7, 1, 500.00, 0.00),
(44, 43, 4, 1, 50.00, 0.00),
(45, 44, 5, 1, 600000.00, 0.00),
(46, 45, 4, 6, 50.00, 0.00),
(47, 46, 5, 3, 600000.00, 0.00),
(48, 47, 5, 1, 600000.00, 0.00),
(49, 50, 5, 1, 600000.00, 50000.00),
(50, 51, 4, 1, 50.00, 20.00),
(51, 52, 5, 1, 600000.00, 50000.00),
(52, 53, 5, 1, 600000.00, 50000.00),
(53, 54, 4, 1, 50.00, 20.00),
(54, 55, 4, 1, 50.00, 20.00),
(55, 56, 8, 1, 600.00, 4000.00),
(56, 57, 8, 2, 600.00, 4000.00),
(57, 58, 7, 1, 500.00, 300.00),
(58, 61, 6, 1, 5000.00, 4000.00),
(59, 62, 6, 1, 5000.00, 4000.00),
(60, 63, 6, 1, 5000.00, 4000.00),
(61, 64, 6, 7, 5000.00, 4000.00),
(62, 65, 6, 19, 5000.00, 4000.00),
(63, 65, 10, 2, 500.00, 200.00),
(64, 66, 10, 1, 500.00, 200.00),
(65, 67, 10, 5, 500.00, 200.00),
(66, 68, 6, 4, 5000.00, 4000.00),
(67, 73, 16, 1, 9000.00, 0.00),
(68, 74, 16, 1, 9000.00, 0.00),
(69, 75, 16, 1, 9000.00, 0.00),
(70, 76, 10, 1, 500.00, 0.00),
(71, 76, 15, 1, 600.00, 0.00),
(72, 77, 13, 1, 4000.00, 0.00),
(73, 78, 16, 1, 9000.00, 0.00),
(74, 79, 19, 1, 40000.00, 0.00),
(75, 80, 15, 5, 600.00, 0.00),
(76, 81, 14, 1, 500.00, 0.00),
(77, 82, 20, 1, 900.00, 0.00),
(78, 82, 16, 1, 9000.00, 0.00),
(79, 83, 22, 1, 3.00, 0.00),
(80, 83, 21, 1, 800.00, 0.00),
(81, 84, 10, 1, 500.00, 0.00),
(82, 85, 13, 1, 4000.00, 0.00),
(83, 86, 20, 4, 900.00, 0.00),
(84, 87, 20, 5, 900.00, 0.00),
(85, 88, 13, 1, 4000.00, 0.00),
(86, 89, 14, 1, 500.00, 0.00),
(87, 90, 15, 5, 600.00, 0.00),
(88, 91, 13, 1, 4000.00, 0.00),
(89, 92, 13, 3, 4000.00, 0.00),
(90, 93, 16, 2, 9000.00, 0.00),
(91, 94, 20, 2, 900.00, 0.00),
(92, 95, 14, 0, 500.00, 0.00),
(93, 96, 15, 2, 600.00, 0.00),
(94, 96, 16, 2, 9000.00, 0.00),
(95, 96, 22, 0, 3.00, 0.00),
(96, 96, 10, 1, 500.00, 0.00),
(97, 96, 19, 1, 40000.00, 0.00),
(98, 97, 19, 1, 40000.00, 0.00),
(99, 98, 13, 2, 4000.00, 0.00),
(100, 99, 19, 1, 40000.00, 0.00),
(101, 100, 15, 3, 600.00, 0.00),
(102, 100, 13, 20, 4000.00, 0.00),
(103, 101, 21, 4, 800.00, 0.00),
(104, 102, 16, 1, 9000.00, 0.00),
(105, 103, 15, 1, 600.00, 0.00),
(106, 103, 20, 1, 900.00, 0.00),
(107, 103, 16, 1, 9000.00, 0.00),
(108, 104, 22, 0, 3.00, 0.00),
(109, 105, 20, 4, 900.00, 0.00),
(110, 105, 15, 4, 600.00, 0.00),
(111, 106, 15, 15, 600.00, 0.00),
(112, 106, 20, 5, 900.00, 0.00),
(113, 106, 16, 0, 9000.00, 0.00),
(114, 107, 16, 11, 9000.00, 0.00),
(115, 108, 14, 18, 500.00, 0.00),
(116, 109, 14, 18, 500.00, 0.00),
(117, 109, 22, 3, 3.00, 0.00),
(118, 109, 10, 19, 500.00, 0.00),
(119, 110, 14, 5, 500.00, 0.00),
(120, 111, 25, 20, 300.00, 0.00),
(121, 112, 24, 5, 10.00, 0.00),
(122, 113, 24, 5, 10.00, 0.00),
(123, 114, 28, 5, 500.00, 0.00),
(124, 115, 28, 1, 500.00, 0.00),
(125, 116, 30, 5, 600.00, 0.00),
(126, 117, 29, 1, 400.00, 0.00),
(127, 118, 29, 1, 400.00, 0.00),
(128, 119, 29, 2, 400.00, 0.00),
(129, 120, 29, 2, 400.00, 0.00),
(130, 121, 28, 1, 500.00, 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `company_name` varchar(255) NOT NULL,
  `company_logo` varchar(255) DEFAULT NULL,
  `company_address` varchar(255) DEFAULT NULL,
  `company_phone` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `company_name`, `company_logo`, `company_address`, `company_phone`) VALUES
(1, 'Val Autoh', 'uploads/1757763250_istockphoto-1034249292-612x612-removebg-preview.png', 'NUT Shop, Asadam', '08028704414');

-- --------------------------------------------------------

--
-- Table structure for table `stock_log`
--

CREATE TABLE `stock_log` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `change_type` enum('increase','decrease') NOT NULL,
  `quantity_changed` int(11) NOT NULL,
  `date` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stock_log`
--

INSERT INTO `stock_log` (`id`, `product_id`, `change_type`, `quantity_changed`, `date`) VALUES
(1, 28, 'increase', 5, '2025-09-13 13:32:24'),
(2, 28, 'increase', 5, '2025-09-13 13:32:39');

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`id`, `name`, `created_at`) VALUES
(1, 'Yale', '2025-09-13 13:35:53');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','sales') NOT NULL DEFAULT 'sales',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `created_at`) VALUES
(1, 'admin', '$2y$10$qOMBnfVZxdTJCkMrFAjC5.07ddlrKXgiYsvOgd3jubzpgbDqMMS/i', 'admin', '0000-00-00 00:00:00'),
(2, 'sales', '$2y$10$7fSxvk4ZBuv1vyG9R7WqQeX8qM2kLo/ujb29gx8SbzXLmL2cTauEW', 'sales', '2025-09-13 13:11:45');

-- --------------------------------------------------------

--
-- Structure for view `sales_report`
--
DROP TABLE IF EXISTS `sales_report`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `sales_report`  AS SELECT `s`.`id` AS `sale_id`, `s`.`sale_date` AS `sale_date`, `si`.`product_id` AS `product_id`, `p`.`name` AS `product_name`, `si`.`quantity` AS `quantity_sold`, `si`.`cost_price` AS `cost_price`, `si`.`selling_price` AS `selling_price`, `si`.`selling_price`* `si`.`quantity` AS `total_price`, `s`.`customer_name` AS `customer_name`, `s`.`customer_phone` AS `customer_phone`, `u`.`username` AS `sold_by`, `s`.`created_at` AS `created_at` FROM (((`sales` `s` join `sale_items` `si` on(`si`.`sale_id` = `s`.`id`)) join `products` `p` on(`p`.`id` = `si`.`product_id`)) left join `users` `u` on(`s`.`user_id` = `u`.`id`)) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `credit_payments`
--
ALTER TABLE `credit_payments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `credit_sales`
--
ALTER TABLE `credit_sales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `transaction_id` (`transaction_id`);

--
-- Indexes for table `credit_sale_items`
--
ALTER TABLE `credit_sale_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `deposits`
--
ALTER TABLE `deposits`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `quotations`
--
ALTER TABLE `quotations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `quotation_items`
--
ALTER TABLE `quotation_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `refunds`
--
ALTER TABLE `refunds`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `transaction_id` (`transaction_id`);

--
-- Indexes for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `stock_log`
--
ALTER TABLE `stock_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `name` (`name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `credit_payments`
--
ALTER TABLE `credit_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `credit_sales`
--
ALTER TABLE `credit_sales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `credit_sale_items`
--
ALTER TABLE `credit_sale_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `deposits`
--
ALTER TABLE `deposits`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `quotations`
--
ALTER TABLE `quotations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `quotation_items`
--
ALTER TABLE `quotation_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `refunds`
--
ALTER TABLE `refunds`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=122;

--
-- AUTO_INCREMENT for table `sale_items`
--
ALTER TABLE `sale_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=131;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `stock_log`
--
ALTER TABLE `stock_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
