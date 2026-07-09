-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 09, 2026 at 07:02 PM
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
-- Database: `budget_management`
--

-- --------------------------------------------------------

--
-- Table structure for table `budget_records`
--

CREATE TABLE `budget_records` (
  `id` int(11) NOT NULL,
  `county` varchar(100) NOT NULL,
  `financial_year` varchar(20) NOT NULL,
  `sector` varchar(150) NOT NULL,
  `budget_allocation` decimal(15,2) NOT NULL,
  `actual_expenditure` decimal(15,2) NOT NULL,
  `revenue` decimal(15,2) NOT NULL,
  `public_debt` decimal(15,2) NOT NULL,
  `variance` decimal(15,2) GENERATED ALWAYS AS (`budget_allocation` - `actual_expenditure`) STORED,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `budget_records`
--

INSERT INTO `budget_records` (`id`, `county`, `financial_year`, `sector`, `budget_allocation`, `actual_expenditure`, `revenue`, `public_debt`, `created_at`, `updated_at`) VALUES
(1, 'Nairobi', '2025/2026', 'Education', 1500000.00, 1250000.00, 2000000.00, 500000.00, '2026-07-09 16:48:23', '2026-07-09 16:48:23'),
(2, 'Mombasa', '2025/2026', 'Health', 1200000.00, 1100000.00, 1800000.00, 300000.00, '2026-07-09 16:48:23', '2026-07-09 16:48:23'),
(3, 'Kisumu', '2025/2026', 'Infrastructure', 2000000.00, 1650000.00, 2500000.00, 750000.00, '2026-07-09 16:48:23', '2026-07-09 16:48:23'),
(4, 'Nakuru', '2024/2025', 'Agriculture', 800000.00, 750000.00, 1200000.00, 200000.00, '2026-07-09 16:48:23', '2026-07-09 16:48:23'),
(5, 'Eldoret', '2024/2025', 'Education', 900000.00, 850000.00, 1400000.00, 250000.00, '2026-07-09 16:48:23', '2026-07-09 16:48:23'),
(6, 'Kitui', '2025/2026', 'ict', 234000.00, 20000.00, 180000.00, 650000.00, '2026-07-09 16:57:28', '2026-07-09 16:57:28'),
(7, 'Kitui', '2025/2026', 'ict', 234000.00, 20000.00, 180000.00, 650000.00, '2026-07-09 16:58:35', '2026-07-09 16:58:35');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `budget_records`
--
ALTER TABLE `budget_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_county` (`county`),
  ADD KEY `idx_year` (`financial_year`),
  ADD KEY `idx_sector` (`sector`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `budget_records`
--
ALTER TABLE `budget_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
