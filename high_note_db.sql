-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 10, 2026 at 09:26 AM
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
-- Database: `high_note_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `carts`
--

CREATE TABLE `carts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `slug` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image_url`, `is_active`, `sort_order`, `created_at`) VALUES
(1, 'Gitar', 'gitar', NULL, NULL, 1, 1, '2026-02-26 17:08:22'),
(2, 'Drum', 'drum', NULL, NULL, 1, 2, '2026-02-26 17:08:22'),
(3, 'Keyboard', 'keyboard', NULL, NULL, 1, 3, '2026-02-26 17:08:22'),
(4, 'Mikrofon', 'mikrofon', NULL, NULL, 1, 4, '2026-02-26 17:08:22'),
(5, 'Aksesoris', 'aksesoris', NULL, NULL, 1, 5, '2026-02-26 17:08:22'),
(6, 'Bass', 'bass', NULL, NULL, 1, 6, '2026-02-26 17:08:22'),
(7, 'Piano', 'piano', NULL, NULL, 1, 7, '2026-02-26 17:08:22'),
(8, 'Tiup', 'tiup', NULL, NULL, 1, 8, '2026-02-26 17:08:22'),
(9, 'Gesek', 'gesek', NULL, NULL, 1, 9, '2026-02-26 17:08:22'),
(10, 'Perkusi', 'perkusi', NULL, NULL, 1, 10, '2026-02-26 17:08:22');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `order_number` varchar(50) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `shipping_cost` decimal(12,2) DEFAULT 0.00,
  `grand_total` decimal(12,2) GENERATED ALWAYS AS (`total_amount` + `shipping_cost`) STORED,
  `status` enum('pending','paid','processing','shipped','delivered','cancelled','refunded') DEFAULT 'pending',
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_proof` varchar(500) DEFAULT NULL,
  `shipping_address` text NOT NULL,
  `shipping_city` varchar(100) DEFAULT NULL,
  `shipping_province` varchar(100) DEFAULT NULL,
  `shipping_postal_code` varchar(10) DEFAULT NULL,
  `phone` varchar(20) NOT NULL,
  `notes` text DEFAULT NULL,
  `tracking_number` varchar(100) DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `shipped_at` timestamp NULL DEFAULT NULL,
  `delivered_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancelled_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_name` varchar(200) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) GENERATED ALWAYS AS (`quantity` * `price`) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Triggers `order_items`
--
DELIMITER $$
CREATE TRIGGER `after_order_item_insert` AFTER INSERT ON `order_items` FOR EACH ROW BEGIN
    UPDATE products 
    SET stock = stock - NEW.quantity 
    WHERE id = NEW.product_id;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `before_order_item_insert` BEFORE INSERT ON `order_items` FOR EACH ROW BEGIN
    DECLARE current_stock INT;
    
    IF NEW.quantity <= 0 THEN
        SIGNAL SQLSTATE '45000' 
        SET MESSAGE_TEXT = 'Quantity must be greater than 0';
    END IF;
    
    SELECT stock INTO current_stock 
    FROM products 
    WHERE id = NEW.product_id;
    
    IF current_stock < NEW.quantity THEN
        SIGNAL SQLSTATE '45000' 
        SET MESSAGE_TEXT = 'Stok tidak mencukupi';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `brand` varchar(100) DEFAULT NULL,
  `model` varchar(100) DEFAULT NULL,
  `slug` varchar(200) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `condition` enum('baru','bekas') DEFAULT 'baru',
  `description` text DEFAULT NULL,
  `specifications` text DEFAULT NULL,
  `short_description` varchar(500) DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `additional_images` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`additional_images`)),
  `stock` int(11) DEFAULT 0,
  `weight` decimal(8,2) DEFAULT 0.00,
  `is_featured` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `seller_id` int(11) DEFAULT NULL,
  `views` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `brand`, `model`, `slug`, `category_id`, `price`, `condition`, `description`, `specifications`, `short_description`, `image_url`, `additional_images`, `stock`, `weight`, `is_featured`, `is_active`, `seller_id`, `views`, `created_at`, `updated_at`) VALUES
(1, 'Yamaha C40 Classical Guitar', 'Yamaha', 'C40', 'yamaha-c40-classical-guitar', 1, 1250000.00, 'baru', 'Gitar klasik Yamaha C40 adalah pilihan terbaik untuk pemula yang ingin belajar gitar klasik. Dengan kualitas suara yang jernih dan hangat, gitar ini sangat nyaman dimainkan.', '{\"body\":\"Classical Guitar\",\"top\":\"Solid Spruce\",\"back_sides\":\"Mahogany\",\"neck\":\"Nato\",\"fingerboard\":\"Rosewood\",\"strings\":\"Nylon\",\"scale\":\"650mm\"}', NULL, 'uploads/products/product_1.jpg', NULL, 10, 0.00, 1, 1, NULL, 0, '2026-02-26 17:15:11', '2026-04-09 07:34:15'),
(2, 'Roland TD-1K V-Drums', 'Roland', 'TD-1K', 'roland-td-1k-v-drums', 2, 7500000.00, 'baru', 'Roland TD-1K adalah electronic drum set yang sempurna untuk latihan di rumah. Dilengkapi dengan mesh head pada snare drum yang memberikan sensasi bermain seperti drum akustik.', '{\"pads\":\"4 tom pads + 3 cymbal pads\",\"kick\":\"Kick pedal with pad\",\"sounds\":\"Over 100 drum sounds\",\"kits\":\"15 preset kits\",\"metronome\":\"Yes\",\"recording\":\"Yes\"}', NULL, 'https://images.unsplash.com/photo-1519892300165-cb5542fb47c7?w=400', NULL, 5, 0.00, 1, 1, NULL, 0, '2026-02-26 17:15:11', '2026-04-09 07:34:15'),
(3, 'Yamaha PSR-E373 Keyboard', 'Yamaha', 'PSR-E373', 'yamaha-psr-e373-keyboard', 3, 2350000.00, 'baru', 'Yamaha PSR-E373 adalah keyboard portabel dengan 61 tombol touch-sensitive. Sangat cocok untuk belajar musik atau bermain di panggung dengan berbagai fitur pembelajaran yang lengkap.', '{\"keys\":\"61 touch-sensitive\",\"polyphony\":\"48 notes\",\"sounds\":\"622 voices\",\"styles\":\"205 styles\",\"effects\":\"38 types\",\"recording\":\"6 tracks\"}', NULL, 'uploads/products/product_3.jpg', NULL, 8, 0.00, 1, 1, NULL, 0, '2026-02-26 17:15:11', '2026-04-09 07:34:15'),
(4, 'Shure SM58-LC Microphone', 'Shure', 'SM58-LC', 'shure-sm58-lc-microphone', 4, 1250000.00, 'baru', 'Dynamic vocal microphone professional, standar industri untuk pertunjukan live', '{\r\n    \"type\": \"Dynamic Microphone\",\r\n    \"polar_pattern\": \"Cardioid\",\r\n    \"frequency_response\": \"50 Hz - 15 kHz\",\r\n    \"impedance\": \"150 Ohms\",\r\n    \"connector\": \"XLR\",\r\n    \"sensitivity\": \"-54.5 dBV/Pa\",\r\n    \"weight\": \"330 gram\",\r\n    \"accessories\": \"Microphone clip, carrying pouch\"\r\n}', NULL, 'uploads/products/product_4.jpg', NULL, 15, 0.00, 1, 1, NULL, 0, '2026-02-26 17:15:11', '2026-04-10 03:48:41'),
(5, 'Fender Squier Affinity Stratocaster', 'Fender Squier', 'Affinity Stratocaster', 'fender-squier-affinity-stratocaster', 1, 4250000.00, 'bekas', 'Gitar elektrik Fender condition 90%, suara mantap untuk rekaman dan latihan', '{\r\n    \"body\": \"Basswood\",\r\n    \"neck\": \"Maple - C Shape\",\r\n    \"fingerboard\": \"Laurel\",\r\n    \"frets\": \"21 Medium Jumbo\",\r\n    \"scale_length\": \"25.5 inches (648 mm)\",\r\n    \"pickups\": \"SSS (Single-Single-Single)\",\r\n    \"controls\": \"Volume, Tone, Tone, 5-way switch\",\r\n    \"bridge\": \"6-Saddle Vintage-Style Synchronized Tremolo\",\r\n    \"hardware\": \"Chrome\",\r\n    \"strings\": \"Fender USA 250L, NPS (.009-.042 Gauges)\"\r\n}', NULL, 'https://images.unsplash.com/photo-1564186763535-ebb21ef5277f?w=400', NULL, 2, 0.00, 0, 1, NULL, 0, '2026-02-26 17:15:11', '2026-04-10 03:48:41'),
(6, 'Yamaha HPH-100 Headphone', 'Yamaha', 'HPH-100', 'yamaha-hph-100-headphone', 5, 450000.00, 'baru', 'Headphone monitoring studio dengan kualitas suara akurat', '{\r\n    \"type\": \"Closed-back Dynamic\",\r\n    \"driver_unit\": \"40mm\",\r\n    \"frequency_response\": \"20 Hz - 20 kHz\",\r\n    \"impedance\": \"47 Ohms\",\r\n    \"sensitivity\": \"100 dB/mW\",\r\n    \"maximum_input\": \"1000 mW\",\r\n    \"cable_length\": \"3 meters\",\r\n    \"plug_type\": \"3.5mm stereo with 6.3mm adapter\",\r\n    \"weight\": \"215 gram (without cable)\",\r\n    \"features\": \"Soft padded headband, Rotatable ear cups\"\r\n}', NULL, 'https://images.unsplash.com/photo-1585298723682-7115561c51b7?w=400', NULL, 20, 0.00, 0, 1, NULL, 0, '2026-02-26 17:15:11', '2026-04-10 03:48:41'),
(7, 'Ibanez GSR200 Bass', 'Ibanez', 'GSR200', 'ibanez-gsr200-bass', 6, 3500000.00, 'baru', 'Bass elektrik Ibanez GSR200, cocok untuk pemula dan intermediate', '{\r\n    \"body\": \"Agathis\",\r\n    \"neck\": \"GSR4 Maple\",\r\n    \"fingerboard\": \"Jatoba\",\r\n    \"frets\": \"22 Medium\",\r\n    \"scale_length\": \"34 inches (864 mm)\",\r\n    \"pickups\": \"Dynamix P neck pickup, Dynamix J bridge pickup\",\r\n    \"controls\": \"Volume, Balance, Bass Boost/Cut, Treble Boost/Cut\",\r\n    \"bridge\": \"B10 bridge (19mm string spacing)\",\r\n    \"hardware\": \"Black\",\r\n    \"strings\": \".045/.065/.085/.105 gauges\"\r\n}', NULL, 'uploads/products/product_7.jpg', NULL, 7, 0.00, 1, 1, NULL, 0, '2026-02-26 17:15:11', '2026-04-10 03:48:41'),
(8, 'Roland FP-30X Digital Piano', 'Roland', 'FP-30X', 'roland-fp-30x-digital-piano', 7, 8500000.00, 'baru', 'Digital piano dengan 88 weighted keys, suara grand piano yang autentik', '{\r\n    \"keys\": \"88 keys (PHA-4 Standard Keyboard: with Escapement and Ivory Feel)\",\r\n    \"touch_sensitivity\": \"5 types, fixed touch\",\r\n    \"sound_generator\": \"SuperNATURAL Piano\",\r\n    \"max_polyphony\": \"256 voices\",\r\n    \"sounds\": \"56 tones\",\r\n    \"ambience\": \"0-10 (6 types)\",\r\n    \"metronome\": \"Yes (adjustable tempo, time signature)\",\r\n    \"recording\": \"Standard MIDI Files (1 track, approx. 30,000 notes)\",\r\n    \"bluetooth\": \"Bluetooth version 4.2 (MIDI, Audio)\",\r\n    \"speakers\": \"12 cm x 2 (11W + 11W)\",\r\n    \"power_supply\": \"DC 12V (AC adaptor)\",\r\n    \"power_consumption\": \"8W\",\r\n    \"dimensions\": \"1300 x 284 x 151 mm (with music rest)\",\r\n    \"weight\": \"14.8 kg\",\r\n    \"accessories\": \"AC adaptor, Damper pedal, Music rest\"\r\n}', NULL, 'https://images.unsplash.com/photo-1520523839897-bd0b52f945a0?w=400', NULL, 3, 0.00, 1, 1, NULL, 0, '2026-02-26 17:15:11', '2026-04-10 03:48:41');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `rating` int(11) NOT NULL,
  `title` varchar(200) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `is_verified_purchase` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Triggers `reviews`
--
DELIMITER $$
CREATE TRIGGER `before_review_insert` BEFORE INSERT ON `reviews` FOR EACH ROW BEGIN
    IF NEW.rating < 1 OR NEW.rating > 5 THEN
        SIGNAL SQLSTATE '45000' 
        SET MESSAGE_TEXT = 'Rating must be between 1 and 5';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `role` enum('user','admin') DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `phone`, `address`, `role`, `created_at`) VALUES
(1, 'admin', 'admin@highnote.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', NULL, NULL, 'admin', '2026-02-26 17:15:11'),
(2, 'john_doe', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Doe', '081234567890', 'Jl. Merdeka No. 1, Jakarta', 'user', '2026-02-26 17:15:11'),
(27, 'test', 'test@gmail.com', '$2y$10$tKuujZMpt8M7uTALgIDNBuSmXayG0yCyP9EYdHLFyROSy.iocgyPC', 'test', '081234567', 'Jl. Washington DC', 'user', '2026-02-26 17:24:43'),
(68, 'test1', 'test1@gmail.com', '$2y$10$dLKV9C4zl3Dp83x4T8ycNOqQagoX/uh6GoekrrG1ZNEf1AvVysRXK', 'test1 test', '1243456789', 'testing ', 'user', '2026-04-06 02:30:58');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_products_with_category`
-- (See below for the actual view)
--
CREATE TABLE `v_products_with_category` (
`id` int(11)
,`name` varchar(200)
,`slug` varchar(200)
,`category_id` int(11)
,`price` decimal(12,2)
,`condition` enum('baru','bekas')
,`description` text
,`short_description` varchar(500)
,`image_url` varchar(500)
,`additional_images` longtext
,`stock` int(11)
,`weight` decimal(8,2)
,`is_featured` tinyint(1)
,`is_active` tinyint(1)
,`seller_id` int(11)
,`views` int(11)
,`created_at` timestamp
,`updated_at` timestamp
,`category_name` varchar(50)
,`category_slug` varchar(50)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_sales_stats`
-- (See below for the actual view)
--
CREATE TABLE `v_sales_stats` (
`product_id` int(11)
,`product_name` varchar(200)
,`total_orders` bigint(21)
,`total_sold` decimal(32,0)
,`avg_rating` decimal(14,4)
,`total_reviews` bigint(21)
);

-- --------------------------------------------------------

--
-- Table structure for table `wishlists`
--

CREATE TABLE `wishlists` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure for view `v_products_with_category`
--
DROP TABLE IF EXISTS `v_products_with_category`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_products_with_category`  AS SELECT `p`.`id` AS `id`, `p`.`name` AS `name`, `p`.`slug` AS `slug`, `p`.`category_id` AS `category_id`, `p`.`price` AS `price`, `p`.`condition` AS `condition`, `p`.`description` AS `description`, `p`.`short_description` AS `short_description`, `p`.`image_url` AS `image_url`, `p`.`additional_images` AS `additional_images`, `p`.`stock` AS `stock`, `p`.`weight` AS `weight`, `p`.`is_featured` AS `is_featured`, `p`.`is_active` AS `is_active`, `p`.`seller_id` AS `seller_id`, `p`.`views` AS `views`, `p`.`created_at` AS `created_at`, `p`.`updated_at` AS `updated_at`, `c`.`name` AS `category_name`, `c`.`slug` AS `category_slug` FROM (`products` `p` left join `categories` `c` on(`p`.`category_id` = `c`.`id`)) WHERE `p`.`is_active` = 1 ;

-- --------------------------------------------------------

--
-- Structure for view `v_sales_stats`
--
DROP TABLE IF EXISTS `v_sales_stats`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_sales_stats`  AS SELECT `p`.`id` AS `product_id`, `p`.`name` AS `product_name`, count(`oi`.`id`) AS `total_orders`, coalesce(sum(`oi`.`quantity`),0) AS `total_sold`, avg(`r`.`rating`) AS `avg_rating`, count(distinct `r`.`id`) AS `total_reviews` FROM ((`products` `p` left join `order_items` `oi` on(`p`.`id` = `oi`.`product_id`)) left join `reviews` `r` on(`p`.`id` = `r`.`product_id`)) GROUP BY `p`.`id`, `p`.`name` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `carts`
--
ALTER TABLE `carts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_cart_item` (`user_id`,`product_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `idx_user` (`user_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `idx_slug` (`slug`),
  ADD KEY `idx_is_active` (`is_active`),
  ADD KEY `idx_sort_order` (`sort_order`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_order_number` (`order_number`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_paid_at` (`paid_at`),
  ADD KEY `idx_orders_user_status` (`user_id`,`status`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order` (`order_id`),
  ADD KEY `idx_order_items_product` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `idx_category` (`category_id`),
  ADD KEY `idx_seller` (`seller_id`),
  ADD KEY `idx_price` (`price`),
  ADD KEY `idx_condition` (`condition`),
  ADD KEY `idx_is_featured` (`is_featured`),
  ADD KEY `idx_is_active` (`is_active`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_products_condition` (`condition`),
  ADD KEY `idx_products_stock` (`stock`);
ALTER TABLE `products` ADD FULLTEXT KEY `idx_search` (`name`,`description`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_review` (`product_id`,`user_id`,`order_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `idx_product` (`product_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_rating` (`rating`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `wishlists`
--
ALTER TABLE `wishlists`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_wishlist` (`user_id`,`product_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `idx_user` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `carts`
--
ALTER TABLE `carts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=103;

--
-- AUTO_INCREMENT for table `wishlists`
--
ALTER TABLE `wishlists`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `carts`
--
ALTER TABLE `carts`
  ADD CONSTRAINT `carts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `carts_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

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
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `products_ibfk_2` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_3` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `wishlists`
--
ALTER TABLE `wishlists`
  ADD CONSTRAINT `wishlists_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wishlists_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
