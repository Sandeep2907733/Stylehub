-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 04, 2026 at 12:23 PM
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
-- Database: `stylehub`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(180) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `last_login` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `name`, `email`, `password`, `created_at`, `last_login`) VALUES
(1, 'Super Admin', 'admin@stylehub.com', 'admin@12345', '2026-05-09 06:20:22', NULL),
(2, 'Adit Ranjan bora', 'adi123@gmail.com', '$2y$12$CLK/lvXb7XBYJ5SVs8HxQe/T/lxSNbJdw0piyM8MviH85E1ITQKM6', '2026-05-09 13:11:55', '2026-05-09 13:12:23'),
(3, 'Sandeep Das', 'dass34171@gmail.com', '$2y$12$qodk7bY0NE8ooXHnMjJ5geH9zQ1Pr75sjpgMn9Gi8L8mRdZIE1X..', '2026-05-24 15:48:23', '2026-05-24 15:48:31'),
(4, 'Sandeep Das', 's@gmail.com', '$2y$12$1JXh9yi.4fjIKf8gExkoneraOxMHHyDCRELCsPHqAPRFL6OYOQ.D.', '2026-05-26 13:18:03', '2026-05-26 13:18:13');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `slug` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`) VALUES
(1, 'Men', 'men'),
(2, 'Women', 'women'),
(3, 'Kids', 'kids');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `total` decimal(10,2) DEFAULT NULL,
  `status` enum('pending','confirmed','shipped','delivered','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `razorpay_payment_id` varchar(100) DEFAULT NULL,
  `razorpay_order_id` varchar(100) DEFAULT NULL,
  `payment_method` varchar(20) DEFAULT 'online'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `name`, `email`, `phone`, `address`, `total`, `status`, `created_at`, `razorpay_payment_id`, `razorpay_order_id`, `payment_method`) VALUES
(4, 3, 'ABhinandan Sharma', 'sharma123@gmail.com', '9678554336', 'Dibrugarh', 1599.00, 'delivered', '2026-05-06 16:44:34', NULL, NULL, 'online'),
(5, 4, 'Anhinav', 'abhinav@gmail.com', '7856852036', 'Sibsagar', 2499.00, 'delivered', '2026-05-07 17:07:37', NULL, NULL, 'online');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `size` varchar(10) DEFAULT NULL,
  `quantity` int(11) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `size`, `quantity`, `price`) VALUES
(1, 4, 7, 'M', 1, 1599.00),
(2, 5, 2, 'M', 1, 2499.00);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `original_price` decimal(10,2) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `stock` int(11) DEFAULT 0,
  `sizes` varchar(100) DEFAULT 'XS,S,M,L,XL,XXL',
  `is_featured` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `description`, `price`, `original_price`, `category_id`, `image`, `stock`, `sizes`, `is_featured`, `created_at`) VALUES
(1, 'Premium Slim Fit Shirt', 'Crafted from 100% Egyptian cotton with a modern slim cut.', 1299.00, 1999.00, 1, 'https://images.unsplash.com/photo-1603252109303-2751441dd157?w=600', 50, 'XS,S,M,L,XL,XXL', 1, '2026-04-19 14:36:27'),
(2, 'Classic Denim Jacket', 'Timeless denim jacket with subtle wash and brass buttons.', 2499.00, 3499.00, 1, 'https://images.unsplash.com/photo-1576871337622-98d48d1cf531?w=600', 29, 'XS,S,M,L,XL,XXL', 1, '2026-04-19 14:36:27'),
(3, 'Relaxed Chino Pants', 'Weekend-ready chinos in a relaxed tapered fit.', 1799.00, 2499.00, 1, 'https://images.unsplash.com/photo-1594938298603-c8148c4b4c8e?w=600', 40, 'XS,S,M,L,XL,XXL', 0, '2026-04-19 14:36:27'),
(4, 'Graphic Print Tee', 'Bold art-inspired print on heavyweight premium cotton.', 799.00, 1199.00, 1, 'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?w=600', 80, 'XS,S,M,L,XL,XXL', 0, '2026-04-19 14:36:27'),
(5, 'Floral Midi Dress', 'Romantic floral print in breathable georgette fabric.', 1999.00, 2999.00, 2, 'https://images.unsplash.com/photo-1572804013309-59a88b7e92f1?w=600', 23, 'XS,S,M,L,XL,XXL', 1, '2026-04-19 14:36:27'),
(6, 'Structured Blazer', 'Power dressing redefined. Clean lines, premium wool blend.', 3499.00, 4999.00, 2, 'https://images.unsplash.com/photo-1580913428735-bd3c269d6a82?w=600', 18, 'XS,S,M,L,XL,XXL', 1, '2026-04-19 14:36:27'),
(7, 'High Waist Jeans', 'Classic high-rise jeans with a flattering straight leg.', 1599.00, 2199.00, 2, 'https://images.unsplash.com/photo-1541099649105-f69ad21f3246?w=600', 43, 'XS,S,M,L,XL,XXL', 0, '2026-04-19 14:36:27'),
(8, 'Linen Crop Top', 'Effortlessly chic linen crop in natural earthy tones.', 899.00, 1299.00, 2, 'https://images.unsplash.com/photo-1434389677669-e08b4cac3105?w=600', 60, 'XS,S,M,L,XL,XXL', 0, '2026-04-19 14:36:27'),
(9, 'Kids Denim Overall', 'Playful and durable denim overalls for active kids.', 999.00, 1499.00, 3, 'https://images.unsplash.com/photo-1518831959646-742c3a14ebf7?w=600', 35, 'XS,S,M,L,XL,XXL', 1, '2026-04-19 14:36:27'),
(10, 'Kids Graphic Hoodie', 'Cozy fleece hoodie with fun character print.', 799.00, 1199.00, 3, 'https://images.unsplash.com/photo-1519278409-1f56fdda7fe5?w=600', 50, 'XS,S,M,L,XL,XXL', 1, '2026-04-19 14:36:27'),
(11, 'Kids Floral Frock', 'Sweet floral dress perfect for every occasion.', 699.00, 999.00, 3, 'https://images.unsplash.com/photo-1519457431-44ccd64a579b?w=600', 40, 'XS,S,M,L,XL,XXL', 0, '2026-04-19 14:36:27'),
(12, 'Kids Cargo Shorts', 'Functional cargo shorts with multiple pockets.', 599.00, 899.00, 3, 'https://images.unsplash.com/photo-1503944583220-79d8926ad5e2?w=600', 55, 'XS,S,M,L,XL,XXL', 0, '2026-04-19 14:36:27');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('customer','admin') DEFAULT 'customer',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `created_at`) VALUES
(3, 'ABhinandan Sharma', 'sharma123@gmail.com', '$2y$10$C0/p/2RCbCM/I.hN8vR4t.sLcwJj0tTKubPbj/JjyE4lUTXBEHSMS', 'customer', '2026-05-06 16:41:56'),
(4, 'Anhinav', 'abhinav@gmail.com', '$2y$10$Ke3L1w/.ZvQwwNjEhbBcL.KnqeTZPZtodIco/eEoiqr15gkdakdMe', 'customer', '2026-05-07 16:54:00');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
