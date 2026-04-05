-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 17, 2025 at 04:29 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `halfday`
--

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `date` date NOT NULL,
  `clock_in` time DEFAULT NULL,
  `clock_out` time DEFAULT NULL,
  `status` enum('Present','Absent','Late') NOT NULL DEFAULT 'Absent',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `username`, `date`, `clock_in`, `clock_out`, `status`, `created_at`, `updated_at`) VALUES
(7, 'KEVIN', '2025-06-17', '10:02:59', '10:03:24', 'Present', '2025-06-17 02:02:59', '2025-06-17 02:03:24');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `booking_date` date NOT NULL,
  `booking_time` time NOT NULL,
  `party_size` int(11) NOT NULL,
  `special_requests` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` varchar(20) NOT NULL DEFAULT 'pending'
) ;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `customer_name`, `email`, `phone`, `booking_date`, `booking_time`, `party_size`, `special_requests`, `created_at`, `status`) VALUES
(3, 'Filda', 'filda@email.com', '0132622318', '2025-06-13', '13:15:00', 3, 'no dairy', '2025-06-13 04:13:21', 'completed'),
(4, 'anis athirah', 'anis@email.com', '0124637289', '2025-06-14', '17:27:00', 2, '', '2025-06-13 12:27:36', 'cancelled'),
(7, 'Danial Imran', 'Danial@email.com', '0145458640', '2025-06-17', '14:00:00', 5, 'Please prepare a high chair for toddler', '2025-06-15 21:22:39', 'completed'),
(8, 'Adriana', 'adr@email.com', '0198273691', '2025-06-17', '17:00:00', 6, '', '2025-06-16 07:42:58', 'pending'),
(9, 'EVAN', 'evan@email.com', '018627832762378', '2025-06-17', '14:00:00', 3, '', '2025-06-16 13:40:58', 'cancelled'),
(10, 'EVAN', 'evan@email.com', '018627832762378', '2025-06-17', '14:00:00', 3, '', '2025-06-16 14:48:33', 'pending'),
(11, 'HAMIDI', 'ustaz@email.com', '015262562', '2025-06-17', '15:00:00', 2, 'turn on romantic music', '2025-06-17 01:28:17', 'pending'),
(12, 'HAMIDI', 'ustaz@email.com', '015262562', '2025-06-17', '15:00:00', 2, 'turn on romantic music', '2025-06-17 01:29:47', 'cancelled'),
(13, 'ALI BIN ABU', 'ali@email.com', '0105736203', '2025-06-17', '13:00:00', 3, 'NO DAIRY', '2025-06-17 02:01:19', 'pending');

-- --------------------------------------------------------

--
-- Table structure for table `booking_settings`
--

CREATE TABLE `booking_settings` (
  `id` int(11) NOT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0=closed, 1=open',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `booking_settings`
--

INSERT INTO `booking_settings` (`id`, `is_available`, `updated_at`) VALUES
(1, 1, '2025-06-17 02:02:18');

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `gender` enum('Male','Female','Other') DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('staff','admin') NOT NULL DEFAULT 'staff'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`id`, `name`, `email`, `phone`, `image`, `gender`, `age`, `username`, `password`, `role`) VALUES
(11, 'KEVIN LEE', 'kevin@email.com', '0198354628', 'employee_1750107877_73575983.jpeg', 'Male', 34, 'KEVIN', '123456', 'staff'),
(13, 'JARED WANG', 'jared@email.com', '0132424242', 'employee_1750123576_0baaa99c.jpeg', 'Male', 24, 'JARED', '123456', 'staff');

-- --------------------------------------------------------

--
-- Table structure for table `inventory_records`
--

CREATE TABLE `inventory_records` (
  `id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `action` enum('add','edit','delete') NOT NULL,
  `quantity_change` int(11) NOT NULL,
  `previous_stock` int(11) NOT NULL,
  `new_stock` int(11) NOT NULL,
  `changed_by` int(11) NOT NULL,
  `changed_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventory_records`
--

INSERT INTO `inventory_records` (`id`, `item_id`, `action`, `quantity_change`, `previous_stock`, `new_stock`, `changed_by`, `changed_at`) VALUES
(12, 24, 'add', 3, 0, 3, 1, '2025-06-16 17:06:16'),
(13, 25, 'add', 6, 0, 6, 1, '2025-06-16 17:07:08'),
(14, 26, 'add', 10, 0, 10, 1, '2025-06-16 17:07:59'),
(18, 25, 'edit', -5, 6, 1, 10, '2025-06-17 09:20:38'),
(19, 26, 'edit', -9, 10, 1, 10, '2025-06-17 09:21:11'),
(20, 30, 'add', 6, 0, 6, 10, '2025-06-17 09:24:55'),
(25, 32, 'add', 10, 0, 10, 10, '2025-06-17 09:58:33');

-- --------------------------------------------------------

--
-- Table structure for table `items`
--

CREATE TABLE `items` (
  `id` int(11) NOT NULL,
  `image` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `current_stock` int(11) NOT NULL,
  `min_stock` int(11) NOT NULL,
  `category` varchar(255) NOT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `expiration_date` date DEFAULT NULL,
  `notified` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `items`
--

INSERT INTO `items` (`id`, `image`, `name`, `price`, `current_stock`, `min_stock`, `category`, `supplier_id`, `expiration_date`, `notified`) VALUES
(24, 'uploads/684fde8810d5d5.34526286.jpg', 'Arabica Coffee Beans / 1KG', 60.00, 3, 1, 'beverage', 17, '2025-12-10', 0),
(25, 'uploads/684fdebcd1f554.45065603.jpg', 'Brown Sugar (Gula Merah) / 1KG', 3.50, 1, 2, 'ingredients', 17, '2025-11-15', 0),
(26, 'uploads/684fdeef676f97.86979413.jpg', 'Anchor Butter / Block', 9.90, 1, 3, 'ingredients', 17, '2025-07-23', 0),
(30, 'uploads/6850c3e7dd2433.53497942.jpeg', 'Mozarella Cheese / packet', 5.60, 6, 3, 'ingredients', 25, '2025-10-29', 0),
(32, 'uploads/6850cbc9a164c3.95224048.png', 'Santan', 4.00, 10, 5, 'ingredients', 25, '2025-07-12', 0);

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `contact_info` varchar(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`id`, `name`, `contact_info`) VALUES
(17, 'Beans Depot KL', '0312345678'),
(25, 'Bake With Yen', '627672162');

-- --------------------------------------------------------

--
-- Table structure for table `supplier_items`
--

CREATE TABLE `supplier_items` (
  `supplier_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `supplier_items`
--

INSERT INTO `supplier_items` (`supplier_id`, `item_id`) VALUES
(25, 30);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_attendance` (`username`,`date`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `booking_settings`
--
ALTER TABLE `booking_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_username` (`username`);

--
-- Indexes for table `inventory_records`
--
ALTER TABLE `inventory_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `changed_by` (`changed_by`),
  ADD KEY `inventory_records_ibfk_1` (`item_id`);

--
-- Indexes for table `items`
--
ALTER TABLE `items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `supplier_id` (`supplier_id`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `supplier_items`
--
ALTER TABLE `supplier_items`
  ADD PRIMARY KEY (`supplier_id`,`item_id`),
  ADD KEY `item_id` (`item_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `booking_settings`
--
ALTER TABLE `booking_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `inventory_records`
--
ALTER TABLE `inventory_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `items`
--
ALTER TABLE `items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `fk_attendance_username` FOREIGN KEY (`username`) REFERENCES `employees` (`username`) ON DELETE CASCADE;

--
-- Constraints for table `inventory_records`
--
ALTER TABLE `inventory_records`
  ADD CONSTRAINT `inventory_records_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `items`
--
ALTER TABLE `items`
  ADD CONSTRAINT `items_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `supplier_items`
--
ALTER TABLE `supplier_items`
  ADD CONSTRAINT `supplier_items_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `supplier_items_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
