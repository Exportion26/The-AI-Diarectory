-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 14, 2025 at 08:53 AM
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
-- Database: `ai`
--

-- --------------------------------------------------------

--
-- Table structure for table `member`
--

CREATE TABLE `member` (
  `UserID` int(4) UNSIGNED NOT NULL,
  `Username` varchar(30) NOT NULL,
  `Password` varchar(40) NOT NULL,
  `Name` varchar(100) NOT NULL,
  `Surname` varchar(100) NOT NULL,
  `Date` varchar(30) NOT NULL,
  `Email` varchar(40) NOT NULL,
  `profile_image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `member`
--

INSERT INTO `member` (`UserID`, `Username`, `Password`, `Name`, `Surname`, `Date`, `Email`, `profile_image`) VALUES
(1, 'Leena', '1234', 'Leena', 'Srijandon', '2004-08-26', 'leenalovecat1@gmail.com', 'uploads/Leena_1763100935.jpg'),
(2, 'Mint', '1234', 'Mint', 'Mint', '2025-11-14', 'Mint1@gmail.com', NULL),
(3, 'Apple', '1234', 'Apple', 'Apple', '2025-11-13', 'Apple1@gmail.com', NULL),
(4, 'Nam', '1234', 'Nam', 'Nam', '2025-11-11', 'Nam1@gmail.com', NULL),
(5, 'Por', '1234', 'Thanatorn', 'Kwanchuay', '2005-07-11', 'Thanatorn@gmail.com', NULL),
(6, 'Somsri', '1234', 'Somsri', 'Somsri', '2025-11-10', 'somsri1@gmail.com', 'uploads/Somsri_1763101062.jpg'),
(9, 'A', '1234', 'AAA', 'B', '2025-11-13', 'A@gmail.com', 'uploads/A_1763104535.jpg');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `member`
--
ALTER TABLE `member`
  ADD PRIMARY KEY (`UserID`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `member`
--
ALTER TABLE `member`
  MODIFY `UserID` int(4) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
