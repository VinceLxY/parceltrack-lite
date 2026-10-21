-- ParcelTrack Lite starter kit database (based on the EazySurvey sample app)
-- All personal data has been replaced with FAKE sample records.
-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: May 21, 2023 at 06:45 PM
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
-- Database: `survey_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `answers`
--

CREATE TABLE `answers` (
  `id` int(11) NOT NULL,
  `survey_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `answer` text NOT NULL,
  `question_id` int(11) NOT NULL,
  `date_created` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `answers`
--

-- (sample data replaced, see end of file)

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `category` varchar(255) NOT NULL,
  `description` mediumtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `category`, `description`, `created_at`) VALUES
(5, 'Assessment-Quizzes ', 'Assessment-Quizzes ', '2023-02-23 14:56:26'),
(6, 'Education Templates ', 'Templates for Education', '2023-02-23 14:56:52'),
(7, 'Technology Usability Templates', 'Templates for Technology', '2023-02-23 14:57:19'),
(8, 'User Testing Templates ', 'Templates for User Testing', '2023-02-23 14:58:02'),
(9, 'Healthcare Templates', 'Templates for Healtcare', '2023-02-23 14:58:29'),
(10, 'Business Templates', 'Templates for Business', '2023-02-23 14:58:52'),
(11, 'Marketing Templates', 'Templates for Marketing', '2023-02-23 14:59:24');

-- --------------------------------------------------------

--
-- Table structure for table `contact`
--

CREATE TABLE `contact` (
  `ID` int(11) NOT NULL,
  `Name` varchar(255) NOT NULL,
  `Email` varchar(255) NOT NULL,
  `Message` varchar(2555) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact`
--

-- (sample data replaced, see end of file)

-- --------------------------------------------------------

--
-- Table structure for table `page`
--

CREATE TABLE `page` (
  `ID` int(11) NOT NULL,
  `PageType` varchar(200) DEFAULT NULL,
  `PageTitle` mediumtext DEFAULT NULL,
  `PageDescription` mediumtext DEFAULT NULL,
  `Email` varchar(200) DEFAULT NULL,
  `MobileNumber` bigint(20) DEFAULT NULL,
  `UpdationDate` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `page`
--

INSERT INTO `page` (`ID`, `PageType`, `PageTitle`, `PageDescription`, `Email`, `MobileNumber`, `UpdationDate`) VALUES
(1, 'aboutus', 'About Us', '<div style=\"text-align: start;\"><font color=\"#7b8898\"><span style=\"font-size: 15px; background-color: rgb(255, 255, 255);\">Welcome to our survey management system! We are a team of experienced software developers who have created a platform designed to simplify the process of conducting and analyzing surveys.\n\nOur goal is to provide a user-friendly interface that makes it easy for organizations of all sizes to gather valuable insights from their customers, employees, or any other target audience. Our system allows you to design custom surveys, distribute them via various channels, and collect responses in real-time.\n\nOur team is dedicated to ensuring that our platform meets the highest standards of security and data privacy. We take the protection of your data seriously and have implemented robust measures to ensure that your information is always safe.\n\nWhether you\'re conducting market research, customer satisfaction surveys, or employee engagement surveys, our platform has the tools you need to get the job done. We are committed to providing exceptional customer service and support to ensure that your survey experience is as smooth and hassle-free as possible.\n\nThank you for choosing our survey management system. We look forward to helping you achieve your survey goals!</span></font></div>', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `questions`
--

CREATE TABLE `questions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `question` text NOT NULL,
  `frm_option` text NOT NULL,
  `instruction` varchar(255) NOT NULL,
  `type` varchar(50) NOT NULL,
  `order_by` int(11) NOT NULL,
  `survey_id` int(11) NOT NULL,
  `date_created` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `questions`
--

-- (sample data replaced, see end of file)

-- --------------------------------------------------------

--
-- Table structure for table `survey_set`
--

CREATE TABLE `survey_set` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `category` varchar(255) NOT NULL,
  `user_id` int(11) NOT NULL,
  `respondent` varchar(255) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `date_created` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `survey_set`
--

-- (sample data replaced, see end of file)

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `fullname` varchar(200) NOT NULL,
  `contact` varchar(100) NOT NULL,
  `address` text NOT NULL,
  `email` varchar(200) NOT NULL,
  `password` text NOT NULL,
  `type` tinyint(1) NOT NULL DEFAULT 3 COMMENT '1=Admin,2 = Researcher, 3= Respondent',
  `date_created` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

-- (sample data replaced, see end of file)

--
-- Indexes for dumped tables
--

--
-- Indexes for table `answers`
--
ALTER TABLE `answers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `contact`
--
ALTER TABLE `contact`
  ADD PRIMARY KEY (`ID`);

--
-- Indexes for table `page`
--
ALTER TABLE `page`
  ADD PRIMARY KEY (`ID`);

--
-- Indexes for table `questions`
--
ALTER TABLE `questions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `survey_set`
--
ALTER TABLE `survey_set`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `answers`
--
ALTER TABLE `answers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `contact`
--
ALTER TABLE `contact`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `page`
--
ALTER TABLE `page`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `questions`
--
ALTER TABLE `questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `survey_set`
--
ALTER TABLE `survey_set`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=59;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

-- --------------------------------------------------------
-- FAKE sample data for the starter kit (no real people).
-- Demo logins (passwords are stored with MD5 on purpose: replacing MD5 with
-- password_hash() is one of the fixes students must make):
--   admin@example.com  / Admin@2026   (type 1 = Admin)
--   seller@example.com / Seller@2026  (type 2 = Researcher, becomes Seller)
--   rider@example.com  / Rider@2026   (type 3 = Respondent, becomes Rider)
-- --------------------------------------------------------

INSERT INTO `users` (`id`, `fullname`, `contact`, `address`, `email`, `password`, `type`, `date_created`) VALUES
(1, 'Demo Administrator', '010-000 0001', '1 Jalan Contoh, 06000 Jitra, Kedah', 'admin@example.com', 'ce5dec5f7d5cda41bd625bd6a23bb9aa', 1, '2026-01-05 09:00:00'),
(2, 'Demo Seller', '010-000 0002', '2 Jalan Contoh, 06000 Jitra, Kedah', 'seller@example.com', 'f57ad828bf92e401c0551c0397ec2881', 2, '2026-01-05 09:05:00'),
(3, 'Demo Rider', '010-000 0003', '3 Jalan Contoh, 06000 Jitra, Kedah', 'rider@example.com', '1861c9ddf32248012daa3bf826d8a988', 3, '2026-01-05 09:10:00');

INSERT INTO `survey_set` (`id`, `title`, `description`, `category`, `user_id`, `respondent`, `start_date`, `end_date`, `date_created`) VALUES
(1, 'Sample Survey', 'Sample record created by the seller account.', 'Business Templates', 2, '3', '2026-01-05', '2026-12-31', '2026-01-05 10:00:00');

INSERT INTO `questions` (`id`, `user_id`, `question`, `frm_option`, `instruction`, `type`, `order_by`, `survey_id`, `date_created`) VALUES
(1, 0, 'Sample question using radio buttons', '{"cKWLY":"Option 1","esNuP":"Option 2","dAWTD":"Option 3"}', '', 'radio_opt', 1, 1, '2026-01-05 10:05:00'),
(2, 0, 'Sample question using checkboxes', '{"qCMGO":"Label 1","JNmhW":"Label 2","zZpTE":"Label 3"}', '', 'check_opt', 2, 1, '2026-01-05 10:06:00'),
(3, 0, 'Sample text question', '', '', 'textfield_s', 3, 1, '2026-01-05 10:07:00');

INSERT INTO `answers` (`id`, `survey_id`, `user_id`, `answer`, `question_id`, `date_created`) VALUES
(1, 1, 3, 'cKWLY', 1, '2026-01-06 08:00:00'),
(2, 1, 3, '[qCMGO],[zZpTE]', 2, '2026-01-06 08:00:00'),
(3, 1, 3, 'Sample answer text', 3, '2026-01-06 08:00:00');

INSERT INTO `contact` (`ID`, `Name`, `Email`, `Message`, `created_at`) VALUES
(1, 'Demo Visitor', 'visitor@example.com', 'Sample contact message.', '2026-01-06 09:00:00');

INSERT INTO `page` (`ID`, `PageType`, `PageTitle`, `PageDescription`, `Email`, `MobileNumber`, `UpdationDate`) VALUES
(2, 'contactus', 'Contact Us', 'Sample address, Jitra, Kedah', 'contact@example.com', 100000000, '2026-01-05');

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
