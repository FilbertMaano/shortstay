-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Nov 02, 2025 at 03:36 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `short_stay`
--
CREATE DATABASE IF NOT EXISTS `short_stay` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `short_stay`;

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_host_report` (IN `sort_by` VARCHAR(64), IN `order_by` VARCHAR(4))   BEGIN
    DECLARE sql_query TEXT;
    DECLARE order_column VARCHAR(64);
    
    SET order_column = CASE sort_by
        WHEN 'host_id' THEN 'h.host_id'
        WHEN 'host_name' THEN 'host_name'
        WHEN 'total_properties' THEN 'total_properties'
        WHEN 'total_bookings' THEN 'total_bookings'
        WHEN 'total_revenue' THEN 'total_revenue'
        WHEN 'avg_rating' THEN 'avg_rating'
        ELSE 'h.host_id'
    END;
    
    SET sql_query = CONCAT(
        'SELECT 
            h.host_id,
            CONCAT(h.first_name, " ", h.last_name) AS host_name,
            COUNT(DISTINCT p.property_id) AS total_properties,
            COALESCE(SUM(b.total_bookings), 0) AS total_bookings,
            COALESCE(SUM(b.total_revenue), 0) AS total_revenue,
            ROUND(AVG(r.avg_rating), 2) AS avg_rating
        FROM host h
        LEFT JOIN property p ON h.host_id = p.host_id
        LEFT JOIN (
            SELECT property_id,
                   SUM(total_price) AS total_revenue,
                   COUNT(booking_id) AS total_bookings
            FROM booking
            GROUP BY property_id
        ) b ON p.property_id = b.property_id
        LEFT JOIN (
            SELECT property_id,
                   AVG(rating) AS avg_rating
            FROM review
            GROUP BY property_id
        ) r ON p.property_id = r.property_id
        GROUP BY h.host_id, h.first_name, h.last_name
        ORDER BY ', order_column, ' ', order_by
    );
    
    PREPARE stmt FROM sql_query;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_monthly_revenue` ()   BEGIN
    SELECT 
        DATE_FORMAT(check_in_date, '%Y-%m') AS `year_month`, 
        SUM(total_price) AS total_revenue
    FROM booking
    WHERE check_in_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(check_in_date, '%Y-%m')
    ORDER BY `year_month`;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_property_report` (IN `host_id` INT, IN `sort_by` VARCHAR(64), IN `order_by` VARCHAR(4))   BEGIN
    DECLARE sql_query TEXT;
    DECLARE where_clause TEXT;
    DECLARE order_column VARCHAR(64);

    IF host_id IS NULL THEN
        SET where_clause = '1=1';
    ELSE
        SET where_clause = CONCAT('p.host_id = ', host_id);
    END IF;

    SET order_column = CASE sort_by
        WHEN 'property_id' THEN 'p.property_id'
        WHEN 'title' THEN 'p.title'
        WHEN 'location' THEN 'p.location'
        WHEN 'total_revenue' THEN 'total_revenue'
        WHEN 'total_bookings' THEN 'total_bookings'
        WHEN 'avg_rating' THEN 'avg_rating'
        ELSE 'p.property_id'
    END;

    SET sql_query = CONCAT(
        'SELECT p.property_id,
                p.title,
                p.location,
                COALESCE(b.total_revenue, 0) AS total_revenue,
                COALESCE(b.total_bookings, 0) AS total_bookings,
                COALESCE(r.avg_rating, 0) AS avg_rating
         FROM property p
         LEFT JOIN (
            SELECT property_id,
                   SUM(total_price) AS total_revenue,
                   COUNT(booking_id) AS total_bookings
            FROM booking
            GROUP BY property_id
         ) b ON p.property_id = b.property_id
         LEFT JOIN (
            SELECT property_id,
                   ROUND(AVG(rating), 2) AS avg_rating
            FROM review
            GROUP BY property_id
         ) r ON p.property_id = r.property_id
         WHERE ', where_clause, '
         ORDER BY ', order_column, ' ', order_by, ';'
    );

    PREPARE stmt FROM sql_query;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `admin_id` int(11) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`admin_id`, `email`, `password`) VALUES
(1, 'admin1@gmail.com', '$2y$10$I6usynRiE2axeSZUv1inteXtE4se33ZruelH6YwtWptXeCNjuxBeK');

-- --------------------------------------------------------

--
-- Table structure for table `booking`
--

CREATE TABLE `booking` (
  `booking_id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `guest_id` int(11) NOT NULL,
  `check_in_date` date NOT NULL,
  `check_out_date` date NOT NULL,
  `number_of_guest` tinyint(4) NOT NULL,
  `total_price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `booking`
--

INSERT INTO `booking` (`booking_id`, `property_id`, `guest_id`, `check_in_date`, `check_out_date`, `number_of_guest`, `total_price`) VALUES
(1, 1, 1, '2025-10-05', '2025-10-07', 2, 273.00),
(2, 1, 1, '2025-10-20', '2025-10-22', 2, 273.00),
(3, 1, 1, '2025-11-18', '2025-11-20', 2, 273.00),
(4, 1, 2, '2025-10-12', '2025-10-14', 2, 273.00),
(5, 1, 3, '2025-10-25', '2025-10-27', 2, 273.00),
(6, 1, 4, '2025-11-05', '2025-11-07', 1, 136.50),
(7, 1, 5, '2025-11-13', '2025-11-15', 2, 273.00),
(8, 1, 6, '2025-11-22', '2025-11-24', 2, 273.00),
(9, 2, 1, '2025-11-08', '2025-11-10', 2, 240.00),
(10, 2, 7, '2025-10-15', '2025-10-17', 2, 240.00),
(11, 15, 1, '2025-11-12', '2025-11-14', 1, 190.00),
(12, 15, 2, '2025-10-18', '2025-10-20', 1, 190.00),
(13, 15, 3, '2025-10-22', '2025-10-24', 1, 190.00),
(14, 3, 4, '2025-10-08', '2025-10-10', 1, 90.00),
(15, 4, 5, '2025-10-26', '2025-10-28', 3, 414.00),
(16, 5, 6, '2025-10-01', '2025-10-03', 1, 221.00),
(17, 7, 7, '2025-10-14', '2025-10-17', 4, 1140.00),
(18, 8, 2, '2025-10-19', '2025-10-21', 3, 660.00),
(19, 9, 3, '2025-10-23', '2025-10-25', 2, 350.00),
(20, 10, 4, '2025-10-06', '2025-10-08', 1, 300.00),
(21, 11, 5, '2025-10-28', '2025-10-29', 2, 420.00),
(22, 6, 6, '2025-11-03', '2025-11-05', 2, 320.00),
(23, 12, 7, '2025-11-06', '2025-11-08', 2, 290.00),
(24, 13, 2, '2025-11-15', '2025-11-17', 1, 110.00),
(25, 14, 3, '2025-11-19', '2025-11-21', 2, 260.00);

-- --------------------------------------------------------

--
-- Table structure for table `guest`
--

CREATE TABLE `guest` (
  `guest_id` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `guest`
--

INSERT INTO `guest` (`guest_id`, `first_name`, `last_name`, `email`, `phone_number`, `password`) VALUES
(1, 'Ayen', 'Dural', 'guest1@gmail.com', '0412345678', '$2y$10$lCMUcurUo5.q1bbO7bNRIegB2wxyehiqrPFlkonlv4DgLJMa3pwK2'),
(2, 'Sarah', 'Williams', 'guest2@gmail.com', '0423456789', '$2y$10$lCMUcurUo5.q1bbO7bNRIegB2wxyehiqrPFlkonlv4DgLJMa3pwK2'),
(3, 'James', 'Nguyen', 'guest3@gmail.com', '0434567890', '$2y$10$lCMUcurUo5.q1bbO7bNRIegB2wxyehiqrPFlkonlv4DgLJMa3pwK2'),
(4, 'Emma', 'Rodriguez', 'guest4@gmail.com', '0445678901', '$2y$10$lCMUcurUo5.q1bbO7bNRIegB2wxyehiqrPFlkonlv4DgLJMa3pwK2'),
(5, 'Liam', 'Patel', 'guest5@gmail.com', '0456789012', '$2y$10$lCMUcurUo5.q1bbO7bNRIegB2wxyehiqrPFlkonlv4DgLJMa3pwK2'),
(6, 'Olivia', 'Kim', 'guest6@gmail.com', '0467890123', '$2y$10$lCMUcurUo5.q1bbO7bNRIegB2wxyehiqrPFlkonlv4DgLJMa3pwK2'),
(7, 'Noah', 'Brown', 'guest7@gmail.com', '0478901234', '$2y$10$lCMUcurUo5.q1bbO7bNRIegB2wxyehiqrPFlkonlv4DgLJMa3pwK2');

-- --------------------------------------------------------

--
-- Table structure for table `host`
--

CREATE TABLE `host` (
  `host_id` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `host`
--

INSERT INTO `host` (`host_id`, `first_name`, `last_name`, `email`, `phone_number`, `password`) VALUES
(1, 'Jini', 'Austria', 'host1@gmail.com', '0467123456', '$2y$10$xnRMZL7MCH55BXbGAznbDOTnrz7084/BhdbkajrvFcsZeJZwCiw/m'),
(2, 'Annette', 'Negal', 'host2@gmail.com', '0478123987', '$2y$10$xnRMZL7MCH55BXbGAznbDOTnrz7084/BhdbkajrvFcsZeJZwCiw/m'),
(3, 'Alanson', 'Caro', 'host3@gmail.com', '0489234567', '$2y$10$xnRMZL7MCH55BXbGAznbDOTnrz7084/BhdbkajrvFcsZeJZwCiw/m'),
(4, 'Cate', 'Saunier', 'host4@gmail.com', '0490123456', '$2y$10$xnRMZL7MCH55BXbGAznbDOTnrz7084/BhdbkajrvFcsZeJZwCiw/m'),
(5, 'Erma', 'Colloff', 'host5@gmail.com', '0410234567', '$2y$10$xnRMZL7MCH55BXbGAznbDOTnrz7084/BhdbkajrvFcsZeJZwCiw/m');

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `payment_id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `payment_method` enum('Credit Card','PayPal','Mobile Pay') NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('confirmed','failed') DEFAULT 'confirmed'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment`
--

INSERT INTO `payment` (`payment_id`, `booking_id`, `payment_method`, `amount`, `status`) VALUES
(1, 1, 'Credit Card', 273.00, 'confirmed'),
(2, 2, 'PayPal', 273.00, 'confirmed'),
(3, 3, 'Mobile Pay', 273.00, 'confirmed'),
(4, 4, 'Credit Card', 273.00, 'confirmed'),
(5, 5, 'PayPal', 273.00, 'confirmed'),
(6, 6, 'Credit Card', 136.50, 'confirmed'),
(7, 7, 'Mobile Pay', 273.00, 'confirmed'),
(8, 8, 'Credit Card', 273.00, 'confirmed'),
(9, 9, 'PayPal', 240.00, 'confirmed'),
(10, 10, 'Credit Card', 240.00, 'confirmed'),
(11, 11, 'Mobile Pay', 190.00, 'confirmed'),
(12, 12, 'Credit Card', 190.00, 'confirmed'),
(13, 13, 'PayPal', 190.00, 'confirmed'),
(14, 14, 'Credit Card', 90.00, 'confirmed'),
(15, 15, 'Mobile Pay', 414.00, 'confirmed'),
(16, 16, 'Credit Card', 221.00, 'confirmed'),
(17, 17, 'PayPal', 1140.00, 'confirmed'),
(18, 18, 'Credit Card', 660.00, 'confirmed'),
(19, 19, 'Mobile Pay', 350.00, 'confirmed'),
(20, 20, 'Credit Card', 300.00, 'confirmed'),
(21, 21, 'PayPal', 420.00, 'confirmed'),
(22, 22, 'Credit Card', 320.00, 'confirmed'),
(23, 23, 'Mobile Pay', 290.00, 'confirmed'),
(24, 24, 'Credit Card', 110.00, 'confirmed'),
(25, 25, 'PayPal', 260.00, 'confirmed');

-- --------------------------------------------------------

--
-- Table structure for table `property`
--

CREATE TABLE `property` (
  `property_id` int(11) NOT NULL,
  `host_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `location` varchar(255) NOT NULL,
  `number_of_bedroom` tinyint(4) NOT NULL,
  `number_of_bathroom` tinyint(4) NOT NULL,
  `maximum_number_of_guest` tinyint(4) NOT NULL,
  `price_per_night` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `property`
--

INSERT INTO `property` (`property_id`, `host_id`, `title`, `location`, `number_of_bedroom`, `number_of_bathroom`, `maximum_number_of_guest`, `price_per_night`) VALUES
(1, 1, 'Charming Apartment in Carlton', '12/180 Lygon Street, Carlton VIC 3053', 1, 1, 2, 136.50),
(2, 1, 'Cozy Rental Unit in Hawthorn', '5/42 Power Street, Hawthorn VIC 3122', 1, 1, 2, 120.00),
(3, 1, 'Single Room in Braybrook', '23 South Road, Braybrook VIC 3019', 1, 1, 1, 45.00),
(4, 1, 'Entire Condo in South Melbourne', '301/88 Park Street, South Melbourne VIC 3205', 2, 1, 3, 138.00),
(5, 1, 'Comfortable Bedroom in South Melbourne', '12/150 Albert Road, South Melbourne VIC 3205', 1, 1, 1, 110.50),
(6, 2, 'Modern Loft in Richmond', '12/200 Swan St, Richmond VIC 3121', 1, 1, 2, 160.00),
(7, 2, 'Luxury CBD Penthouse', '1201/568 Collins St, Melbourne VIC 3000', 2, 2, 4, 380.00),
(8, 2, 'Rooftop Apartment in Richmond', '88/150 Hoddle St, Richmond VIC 3121', 2, 1, 3, 220.00),
(9, 3, 'Industrial Studio in Richmond', '45/300 Church St, Richmond VIC 3121', 1, 1, 2, 175.00),
(10, 3, 'Compact Studio in CBD', '512/181 Exhibition St, Melbourne VIC 3000', 1, 1, 1, 150.00),
(11, 3, 'Executive Suite in CBD', '88/442 Elizabeth St, Melbourne VIC 3000', 1, 1, 2, 210.00),
(12, 4, 'Garden Flat in South Melbourne', '22/45 York St, South Melbourne VIC 3205', 1, 1, 2, 145.00),
(13, 4, 'Budget Room in Footscray', '120 Barkly St, Footscray VIC 3011', 1, 1, 1, 55.00),
(14, 4, 'Sunny Flat in Prahran', '8 Greville St, Prahran VIC 3181', 1, 1, 2, 130.00),
(15, 5, 'Beachside Room in St Kilda', '78 Acland St, St Kilda VIC 3182', 1, 1, 1, 95.00);

-- --------------------------------------------------------

--
-- Table structure for table `review`
--

CREATE TABLE `review` (
  `review_id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `guest_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL CHECK (`rating` between 1 and 5),
  `comment` text DEFAULT NULL,
  `date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `review`
--

INSERT INTO `review` (`review_id`, `property_id`, `guest_id`, `rating`, `comment`, `date`) VALUES
(1, 1, 1, 5, 'Perfect location in Carlton! Super clean and cozy.', '2025-10-07'),
(2, 1, 1, 4, 'Loved it, great communication with host. Will book again!', '2025-10-22'),
(3, 1, 2, 5, 'Amazing stay! Central and quiet. Highly recommend.', '2025-10-14'),
(4, 1, 3, 4, 'Great apartment, very comfortable. Minor noise from street.', '2025-10-27'),
(5, 2, 7, 5, 'Cozy and modern. Host was very responsive.', '2025-10-17'),
(6, 15, 2, 4, 'Clean room, good value. Close to beach!', '2025-10-20'),
(7, 15, 3, 5, 'Excellent stay. Host left beach towels, super thoughtful!', '2025-10-24'),
(8, 3, 4, 4, 'Affordable and clean. Great for budget travelers.', '2025-10-10'),
(9, 4, 5, 5, 'Spacious condo, perfect for family. Loved the balcony!', '2025-10-28'),
(10, 5, 6, 3, 'Basic room, but clean. WiFi was slow at times.', '2025-10-03'),
(11, 7, 7, 5, 'Luxury at its finest! Pool and gym were amazing.', '2025-10-17'),
(12, 8, 2, 4, 'Rooftop access was a highlight. Great city views.', '2025-10-21'),
(13, 11, 5, 5, 'Quiet and central. Perfect work-from-here setup.', '2025-10-29');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `booking`
--
ALTER TABLE `booking`
  ADD PRIMARY KEY (`booking_id`),
  ADD KEY `property_id` (`property_id`),
  ADD KEY `idx_guest` (`guest_id`),
  ADD KEY `idx_dates` (`check_in_date`,`check_out_date`);

--
-- Indexes for table `guest`
--
ALTER TABLE `guest`
  ADD PRIMARY KEY (`guest_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`);

--
-- Indexes for table `host`
--
ALTER TABLE `host`
  ADD PRIMARY KEY (`host_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`payment_id`),
  ADD UNIQUE KEY `uq_booking` (`booking_id`);

--
-- Indexes for table `property`
--
ALTER TABLE `property`
  ADD PRIMARY KEY (`property_id`),
  ADD KEY `idx_host` (`host_id`),
  ADD KEY `idx_location` (`location`),
  ADD KEY `idx_price` (`price_per_night`);
ALTER TABLE `property` ADD FULLTEXT KEY `title` (`title`,`location`);

--
-- Indexes for table `review`
--
ALTER TABLE `review`
  ADD PRIMARY KEY (`review_id`),
  ADD KEY `property_id` (`property_id`),
  ADD KEY `idx_rating` (`rating`),
  ADD KEY `review_ibfk_2` (`guest_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `booking`
--
ALTER TABLE `booking`
  MODIFY `booking_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `guest`
--
ALTER TABLE `guest`
  MODIFY `guest_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `host`
--
ALTER TABLE `host`
  MODIFY `host_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `payment`
--
ALTER TABLE `payment`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `property`
--
ALTER TABLE `property`
  MODIFY `property_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `review`
--
ALTER TABLE `review`
  MODIFY `review_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `booking`
--
ALTER TABLE `booking`
  ADD CONSTRAINT `booking_ibfk_1` FOREIGN KEY (`property_id`) REFERENCES `property` (`property_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `booking_ibfk_2` FOREIGN KEY (`guest_id`) REFERENCES `guest` (`guest_id`);

--
-- Constraints for table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `booking` (`booking_id`) ON DELETE CASCADE;

--
-- Constraints for table `property`
--
ALTER TABLE `property`
  ADD CONSTRAINT `property_ibfk_1` FOREIGN KEY (`host_id`) REFERENCES `host` (`host_id`);

--
-- Constraints for table `review`
--
ALTER TABLE `review`
  ADD CONSTRAINT `review_ibfk_1` FOREIGN KEY (`property_id`) REFERENCES `property` (`property_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `review_ibfk_2` FOREIGN KEY (`guest_id`) REFERENCES `guest` (`guest_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
