-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: Dec 10, 2026 at 06:10 PM
-- Server version: 11.5.2-MariaDB
-- PHP Version: 8.2.12

-- Safe, repeatable import for XAMPP / MariaDB 11.x
-- Existing rows are preserved. Duplicate primary/unique-key rows are skipped.
-- Existing tables are skipped (CREATE TABLE IF NOT EXISTS).
-- Existing triggers are replaced (DROP TRIGGER IF EXISTS + CREATE TRIGGER).

CREATE DATABASE IF NOT EXISTS `smart_library`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `smart_library`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET FOREIGN_KEY_CHECKS = 0;
START TRANSACTION;

--
-- Database: `smart_library`
--

-- --------------------------------------------------------

--
-- Table structure for table `academic_years`
--

CREATE TABLE IF NOT EXISTS `academic_years` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `year_label` varchar(20) NOT NULL,
  `start_year` year(4) NOT NULL,
  `end_year` year(4) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `is_current` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

--
-- Dumping data for table `academic_years`
--

INSERT IGNORE INTO `academic_years` (`id`, `year_label`, `start_year`, `end_year`, `status`, `is_current`, `created_at`, `updated_at`) VALUES
(1, '2024-2025', '2024', '2025', 'active', 0, '2026-09-23 13:25:26', '2026-09-23 13:25:26'),
(2, '2025-2026', '2025', '2026', 'active', 0, '2026-09-23 13:25:26', '2026-09-23 13:25:26'),
(3, '2026-2027', '2026', '2027', 'active', 1, '2026-09-23 13:25:26', '2026-09-23 13:37:17'),
(4, '2027-2028', '2027', '2028', 'active', 0, '2026-09-23 13:25:26', '2026-09-23 13:37:17'),
(5, '2028-2029', '2028', '2029', 'active', 0, '2026-09-23 13:25:26', '2026-09-23 13:25:26'),
(6, '2029-2030', '2029', '2030', 'active', 0, '2026-09-23 13:25:26', '2026-09-23 13:25:26'),
(7, '2030-2031', '2030', '2031', 'active', 0, '2026-09-23 13:25:26', '2026-09-23 13:25:26'),
(9, '2032-2033', '2032', '2033', 'active', 0, '2026-09-23 13:37:49', '2026-09-23 13:37:49');

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `request_method` varchar(10) DEFAULT NULL,
  `request_url` varchar(255) DEFAULT NULL,
  `status_code` int(11) DEFAULT NULL,
  `severity` enum('info','warning','error','critical') DEFAULT 'info',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

--
-- Dumping data for table `activity_logs`
--

INSERT IGNORE INTO `activity_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `request_method`, `request_url`, `status_code`, `severity`, `created_at`) VALUES
(620, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36 Edg/156.0.0.0', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-02 08:01:12'),
(621, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36 Edg/156.0.0.0', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-02 08:01:12'),
(622, 21, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-02 08:05:39'),
(623, 21, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-02 08:05:39'),
(624, 57, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-02 08:06:02'),
(625, 57, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-02 08:06:02'),
(626, 59, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36 Edg/156.0.0.0', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-02 08:06:49'),
(627, 59, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36 Edg/156.0.0.0', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-02 08:06:49'),
(628, 57, 'renew_book', 'Renewed book ID: 25 - New due: 2026-09-28', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'POST', '/smart-library-system/api/borrow/renew.php?id=154/renew', NULL, 'info', '2026-11-02 08:09:40'),
(629, 57, 'renew_book', 'Renewed book ID: 25 - New due: 2026-09-29', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'POST', '/smart-library-system/api/borrow/renew.php?id=154/renew', NULL, 'info', '2026-11-02 08:09:59'),
(630, 2, 'issue_book', 'Issued book to member ID: 43', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36 Edg/156.0.0.0', 'POST', '/smart-library-system/api/borrow/index.php', NULL, 'info', '2026-11-02 08:28:44'),
(631, 21, 'logout', 'User \'ဆရာမ မမ\' logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'GET', '/smart-library-system/views/auth/logout.php', NULL, 'info', '2026-11-02 08:29:08'),
(632, 56, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-02 08:30:21'),
(633, 56, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-02 08:30:21'),
(634, 56, 'renew_book', 'Renewed book ID: 25 - New due: 2026-11-04', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'POST', '/smart-library-system/api/borrow/renew.php?id=156', NULL, 'info', '2026-11-02 08:30:29'),
(635, 56, 'renew_book', 'Renewed book ID: 25 - New due: 2026-11-05', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'POST', '/smart-library-system/api/borrow/renew.php?id=156', NULL, 'info', '2026-11-02 08:30:46'),
(636, 2, 'return_book', 'Returned book ID: 25 - Condition: excellent', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36 Edg/156.0.0.0', 'POST', '/smart-library-system/api/borrow/index.php?id=156', NULL, 'info', '2026-11-02 08:39:39'),
(637, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36 Edg/156.0.0.0', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-03 04:36:04'),
(638, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36 Edg/156.0.0.0', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-03 04:36:04'),
(639, 21, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-03 04:36:25'),
(640, 21, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-03 04:36:25'),
(641, 2, 'logout', 'User \'Admin User\' logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36 Edg/156.0.0.0', 'GET', '/smart-library-system/views/auth/logout.php', NULL, 'info', '2026-11-03 04:38:37'),
(642, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36 Edg/156.0.0.0', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-03 04:41:10'),
(643, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36 Edg/156.0.0.0', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-03 04:41:10'),
(644, 2, 'return_book', 'Returned book ID: 25 - Condition: good', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36 Edg/156.0.0.0', 'POST', '/smart-library-system/api/borrow/index.php?id=154', NULL, 'info', '2026-11-03 04:44:46'),
(645, 2, 'return_book', 'Returned book ID: 30 - Condition: good', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36 Edg/156.0.0.0', 'POST', '/smart-library-system/api/borrow/index.php?id=155', NULL, 'info', '2026-11-03 04:45:04'),
(646, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-20 12:32:28'),
(647, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-20 12:32:28'),
(648, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-28 06:31:41'),
(649, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-28 06:31:41'),
(650, 2, 'logout', 'User \'Admin User\' logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'GET', '/smart-library-system/views/auth/logout.php', NULL, 'info', '2026-11-28 06:42:09'),
(651, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-28 06:55:12'),
(652, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-28 06:55:12'),
(653, 2, 'add_book', 'Added new book: book one', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/api/books/index.php', NULL, 'info', '2026-11-28 07:01:15'),
(654, 2, 'edit_book', 'Updated book: book one (ID: 32)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/api/books/index.php?id=32', NULL, 'info', '2026-11-28 07:02:08'),
(655, 2, 'issue_book', 'Issued book to member ID: 43', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/api/borrow/index.php', NULL, 'info', '2026-11-28 07:22:59'),
(656, 2, 'renew_book', 'Renewed book ID: 32 - New due: 2026-11-30', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/api/borrow/renew.php?id=157', NULL, 'info', '2026-11-28 07:23:53'),
(657, 59, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-28 07:25:28'),
(658, 59, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-28 07:25:28'),
(659, 59, 'logout', 'User \'student3\' logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'GET', '/smart-library-system/views/auth/logout.php', NULL, 'info', '2026-11-28 07:36:00'),
(660, 56, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-28 07:36:09'),
(661, 56, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-28 07:36:09'),
(662, 56, 'logout', 'User \'teacher2\' logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'GET', '/smart-library-system/views/auth/logout.php', NULL, 'info', '2026-11-28 07:36:14'),
(663, 56, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-28 07:37:43'),
(664, 56, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-28 07:37:43'),
(665, 56, 'renew_book', 'Renewed book ID: 32 - New due: 2026-12-01', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/api/borrow/renew.php?id=157', NULL, 'info', '2026-11-28 07:38:43'),
(666, 2, 'logout', 'User \'Admin User\' logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'GET', '/smart-library-system/views/auth/logout.php', NULL, 'info', '2026-11-28 07:46:22'),
(667, 3, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-28 07:46:36'),
(668, 3, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-28 07:46:36'),
(669, 3, 'logout', 'User \'Librarian User\' logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'GET', '/smart-library-system/views/auth/logout.php', NULL, 'info', '2026-11-28 07:47:52'),
(670, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-28 07:48:33'),
(671, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-28 07:48:33'),
(672, 61, 'register', 'New member registered (auto password)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/register.php', NULL, 'info', '2026-11-28 07:51:07'),
(673, 56, 'logout', 'User \'teacher2\' logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'GET', '/smart-library-system/views/auth/logout.php', NULL, 'info', '2026-11-28 07:54:46'),
(674, 61, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-28 07:54:53'),
(675, 61, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-28 07:54:53'),
(676, 2, 'clear_logs', 'Cleared 299 old log entries (older than 90 days)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/api/logs/clear-old.php', NULL, 'info', '2026-11-28 07:59:06'),
(677, 2, 'clear_logs', 'Cleared 0 old log entries (older than 365 days)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/api/logs/clear-old.php', NULL, 'info', '2026-11-28 07:59:25'),
(678, 2, 'clear_logs', 'Cleared 319 old log entries (older than 30 days)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/api/logs/clear-old.php', NULL, 'info', '2026-11-28 07:59:31'),
(679, 2, 'maintenance_on', 'Enabled maintenance mode', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/api/settings/maintenance.php', NULL, 'info', '2026-11-28 08:03:43'),
(680, 2, 'maintenance_off', 'Disabled maintenance mode', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/api/settings/maintenance.php', NULL, 'info', '2026-11-28 08:04:10'),
(681, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-28 16:56:24'),
(682, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-28 16:56:24'),
(683, 2, 'issue_book', 'Issued book to member ID: 43', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/api/borrow/index.php', NULL, 'info', '2026-11-28 17:41:06'),
(684, 61, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-28 18:23:13'),
(685, 61, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-28 18:23:13'),
(686, 2, 'issue_book', 'Issued book to member ID: 48', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/api/borrow/index.php', NULL, 'info', '2026-11-28 18:23:50'),
(687, 2, 'import_books', 'Imported 2 books, 0 failed', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/api/books/import.php', NULL, 'info', '2026-11-28 19:03:37'),
(688, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-29 14:25:14'),
(689, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-29 14:25:14'),
(690, 2, 'logout', 'User \'Admin User\' logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'GET', '/smart-library-system/views/auth/logout.php', NULL, 'info', '2026-11-29 14:44:47'),
(691, 1, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-29 14:44:55'),
(692, 1, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-29 14:44:55'),
(693, 3, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-30 04:30:01'),
(694, 3, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-11-30 04:30:01'),
(695, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-12-02 14:19:37'),
(696, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-12-02 14:19:37'),
(697, 61, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-12-02 15:18:41'),
(698, 61, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-12-02 15:18:41'),
(699, 61, 'logout', 'User \'student5\' logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'GET', '/smart-library-system/views/auth/logout.php', NULL, 'info', '2026-12-02 15:19:22'),
(700, 56, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-12-02 15:19:35'),
(701, 56, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-12-02 15:19:35'),
(702, 2, 'logout', 'User \'Admin User\' logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'GET', '/smart-library-system/views/auth/logout.php', NULL, 'info', '2026-12-02 16:40:52'),
(703, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-12-02 16:40:58'),
(704, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-12-02 16:40:58'),
(705, 2, 'logout', 'User \'Admin User\' logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'GET', '/smart-library-system/views/auth/logout.php', NULL, 'info', '2026-12-02 16:44:32'),
(706, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-12-02 16:44:40'),
(707, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-12-02 16:44:40'),
(708, 56, 'logout', 'User \'teacher2\' logged out', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'GET', '/smart-library-system/views/auth/logout.php', NULL, 'info', '2026-12-02 16:52:37'),
(709, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-12-02 16:52:48'),
(710, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-12-02 16:52:48'),
(711, 2, 'issue_book', 'Issued book to member ID: 48', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/api/borrow/index.php', NULL, 'info', '2026-12-02 17:08:19'),
(712, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-12-08 03:59:43'),
(713, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-12-08 03:59:43'),
(714, 62, 'register', 'New member registered (auto password)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/register.php', NULL, 'info', '2026-12-08 04:14:18'),
(715, 62, 'login', 'User logged in successfully', '192.168.137.251', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-12-08 04:17:01'),
(716, 62, 'login', 'User logged in successfully', '192.168.137.251', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-12-08 04:17:01'),
(717, 2, 'issue_book', 'Issued book to member ID: 49', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/api/borrow/index.php', NULL, 'info', '2026-12-08 04:19:56'),
(718, 62, 'renew_book', 'Renewed book ID: 25 - New due: 2026-12-14', '192.168.137.251', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'POST', '/smart-library-system/api/borrow/renew.php?id=161', NULL, 'info', '2026-12-08 04:20:43'),
(719, 62, 'renew_book', 'Renewed book ID: 25 - New due: 2026-12-17', '192.168.137.251', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'POST', '/smart-library-system/api/borrow/renew.php?id=161', NULL, 'info', '2026-12-08 04:20:51'),
(720, 2, 'return_book', 'Returned book ID: 25 - Condition: excellent', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/api/borrow/index.php?id=161', NULL, 'info', '2026-12-08 04:23:11'),
(721, 3, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-12-08 04:27:51'),
(722, 3, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-12-08 04:27:51'),
(723, 2, 'maintenance_on', 'Enabled maintenance mode', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/api/settings/maintenance.php', NULL, 'info', '2026-12-08 04:30:31'),
(724, 2, 'maintenance_off', 'Disabled maintenance mode', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/api/settings/maintenance.php', NULL, 'info', '2026-12-08 04:30:55'),
(725, 62, 'logout', 'User \'kk\' logged out', '192.168.137.251', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Mobile Safari/537.36', 'GET', '/smart-library-system/views/auth/logout.php', NULL, 'info', '2026-12-08 04:31:02'),
(726, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-12-10 17:07:05'),
(727, 2, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-12-10 17:07:05'),
(728, 3, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-12-10 17:08:12'),
(729, 3, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-12-10 17:08:12'),
(730, 59, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-12-10 17:08:47'),
(731, 59, 'login', 'User logged in successfully', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'POST', '/smart-library-system/views/auth/login.php', NULL, 'info', '2026-12-10 17:08:47');

-- --------------------------------------------------------

--
-- Table structure for table `ai_predictions`
--

CREATE TABLE IF NOT EXISTS `ai_predictions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL,
  `book_id` int(11) DEFAULT NULL,
  `prediction_type` enum('overdue_risk','inactive_risk','damaged_trend','purchase_recommendation','inventory_shortage') NOT NULL,
  `confidence_score` decimal(5,4) NOT NULL,
  `predicted_date` date DEFAULT NULL,
  `actual_occurred` tinyint(1) DEFAULT 0,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_recommendations`
--

CREATE TABLE IF NOT EXISTS `ai_recommendations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `score` decimal(5,4) NOT NULL,
  `recommendation_type` enum('collaborative','content_based','popular','recent','frequently_together','cold_start') NOT NULL,
  `is_clicked` tinyint(1) DEFAULT 0,
  `is_borrowed` tinyint(1) DEFAULT 0,
  `generated_date` date NOT NULL,
  `expires_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `authors`
--

CREATE TABLE IF NOT EXISTS `authors` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `biography` text DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `death_date` date DEFAULT NULL,
  `nationality` varchar(50) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

--
-- Dumping data for table `authors`
--

INSERT IGNORE INTO `authors` (`id`, `name`, `biography`, `birth_date`, `death_date`, `nationality`, `website`, `email`, `created_at`, `updated_at`) VALUES
(3, 'J.R.R. Tolkien', NULL, NULL, NULL, 'British', NULL, NULL, '2026-07-29 18:18:20', '2026-07-29 18:18:20'),
(5, 'Stephen King', NULL, NULL, NULL, 'American', NULL, NULL, '2026-07-29 18:18:20', '2026-07-29 18:18:20'),
(7, 'George R.R. Martin', NULL, NULL, NULL, 'American', NULL, NULL, '2026-07-29 18:19:29', '2026-07-29 18:19:29'),
(9, 'Agatha Christie', NULL, NULL, NULL, 'British', NULL, NULL, '2026-07-29 18:19:29', '2026-07-29 18:19:29'),
(11, 'မင်းညီသက်တံ့', 'ဟေး', NULL, NULL, 'မြန်မာ', NULL, NULL, '2026-08-28 14:40:38', '2026-08-28 14:40:38'),
(17, 'J.K. Rowling', NULL, NULL, NULL, NULL, NULL, NULL, '2026-11-28 19:03:37', '2026-11-28 19:03:37');

-- --------------------------------------------------------

--
-- Table structure for table `backup_logs`
--

CREATE TABLE IF NOT EXISTS `backup_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `backup_type` enum('database','files','full') NOT NULL,
  `filename` varchar(255) NOT NULL,
  `filesize` bigint(20) DEFAULT NULL,
  `status` enum('success','failed','running') DEFAULT 'running',
  `error_message` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `completed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `books`
--

CREATE TABLE IF NOT EXISTS `books` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `isbn` varchar(20) DEFAULT NULL,
  `barcode` varchar(50) DEFAULT NULL,
  `call_number` varchar(50) DEFAULT NULL,
  `edition` varchar(50) DEFAULT NULL,
  `volume` varchar(50) DEFAULT NULL,
  `language` varchar(50) DEFAULT 'English',
  `pages` int(11) DEFAULT NULL,
  `publication_year` year(4) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `cover_image` varchar(255) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `author_id` int(11) DEFAULT NULL,
  `publisher_id` int(11) DEFAULT NULL,
  `shelf_id` int(11) DEFAULT NULL,
  `rack_number` varchar(50) DEFAULT NULL,
  `total_copies` int(11) DEFAULT 1,
  `available_copies` int(11) DEFAULT 1,
  `borrowed_copies` int(11) DEFAULT 0,
  `reserved_copies` int(11) DEFAULT 0,
  `damaged_copies` int(11) DEFAULT 0,
  `lost_copies` int(11) DEFAULT 0,
  `status` enum('available','borrowed','reserved','maintenance','lost','damaged') DEFAULT 'available',
  `accession_number` varchar(50) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `purchase_date` date DEFAULT NULL,
  `condition_rating` int(11) DEFAULT 5,
  `views_count` int(11) DEFAULT 0,
  `borrow_count` int(11) DEFAULT 0,
  `rating_avg` decimal(3,2) DEFAULT 0.00,
  `is_reference` tinyint(1) DEFAULT 0,
  `is_rare` tinyint(1) DEFAULT 0,
  `keywords` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

--
-- Dumping data for table `books`
--

INSERT IGNORE INTO `books` (`id`, `title`, `subtitle`, `isbn`, `barcode`, `call_number`, `edition`, `volume`, `language`, `pages`, `publication_year`, `description`, `cover_image`, `category_id`, `author_id`, `publisher_id`, `shelf_id`, `rack_number`, `total_copies`, `available_copies`, `borrowed_copies`, `reserved_copies`, `damaged_copies`, `lost_copies`, `status`, `accession_number`, `price`, `purchase_date`, `condition_rating`, `views_count`, `borrow_count`, `rating_avg`, `is_reference`, `is_rare`, `keywords`, `created_at`, `updated_at`) VALUES
(12, 'The Fellowship of the Ring', NULL, NULL, 'BAR000004', 'FIC-TOL-001', '1st', NULL, 'English', 423, '1954', 'First volume of The Lord of the Rings', NULL, 1, 3, 3, 1, NULL, 4, 4, 0, 0, 0, 0, 'available', NULL, 24.99, NULL, 5, 2, 4, 0.00, 0, 0, NULL, '2026-07-29 18:19:29', '2026-09-23 14:32:37'),
(14, 'The Shining', NULL, '9780307743657', 'BAR000006', 'FIC-KIN-001', '1st', NULL, 'English', 447, '1977', 'Horror novel by Stephen King', NULL, 1, 5, 3, 1, NULL, 3, 3, 0, 0, 0, 0, 'available', NULL, 18.99, NULL, 5, 0, 1, 0.00, 0, 0, NULL, '2026-07-29 18:19:29', '2026-09-23 08:26:52'),
(17, 'sdfsdf', 'sdf', '9780747532700', 'BAR27989175080', '', '1st', '1', 'English', 300, '2026', '', 'uploads/books/book_6ab5f246853cc.png', 14, 11, 1, 2, '', 3, 3, 0, 0, 0, 0, 'available', 'ACC20267928', 5000.00, '2026-08-05', 5, 2, 2, 0.00, 0, 0, '', '2026-08-28 14:41:19', '2026-09-25 04:02:14'),
(22, 'hello', '', '4254856254512', 'BAR8184899', 'FIC-ROW-001', '3rd', '3', 'English', 223, '1997', 'The first novel in the Harry Potter series', 'uploads/books/6a91b347d0cf2.jpg', 14, 11, 1, NULL, 'A-01', 4, 4, 0, 0, 0, 0, 'available', 'ACC20262446', 90000.00, '2026-08-05', 5, 14, 17, 0.00, 0, 0, 'fantasy, magic, adventure', '2026-08-28 15:02:01', '2026-09-26 16:38:00'),
(25, 'မင်္ဂလာပါ', '', '9784334152253', 'BAR07506562459', '', 'ပထမအကြိမ်', 'Vol 1', 'Myanmar', 300, '2026', 'good book', 'uploads/books/book_6ab5ed04c5d57.jpeg', 15, 11, 13, 1, 'A-03', 3, 2, 1, 0, 0, 0, 'available', 'ACC20265295', 30000.00, '2026-09-10', 5, 2, 8, 0.00, 1, 1, 'fantasy, magic, adventure', '2026-09-25 03:39:48', '2026-12-08 04:23:10'),
(30, 'good book', '', '9780747532789', 'BAR3005502', '', '1', '1', 'English', 500, '2026', '', NULL, 17, 9, 9, 2, '123', 1, 1, 0, 0, 0, 0, 'available', 'ACC20267608', 50000.00, NULL, 5, 2, 1, 0.00, 0, 0, '', '2026-09-25 05:05:28', '2026-11-03 04:45:04'),
(32, 'book one', 'knowledge book', '9787390977884', 'BAR49035554385', '', 'ပထမအကြိမ်', 'Vol 1', 'English', 300, '2026', 'dhjhdfhdfhfhf', 'uploads/books/book_6b0a7c3b071e2.PNG', 14, 11, 7, 3, 'A-01', 3, 0, 3, 0, 0, 0, 'borrowed', 'ACC20261271', 5000.00, '2026-11-11', 4, 8, 0, 0.00, 0, 0, 'fantasy, magic, adventure', '2026-11-28 07:01:15', '2026-12-02 17:05:57'),
(33, 'Harry Potter and the Philosopher\'s Stone', '', '9780747532699', 'BAR000001', 'FIC-ROW-001', '1st', '1', 'English', 223, '1997', 'The first novel in the Harry Potter series', NULL, 1, 17, 1, NULL, 'A-01', 5, 5, 0, 0, 0, 0, 'available', 'ACC20261370', 19.99, '2024-01-15', 5, 0, 0, 0.00, 0, 0, 'fantasy, magic, adventure', '2026-11-28 19:03:37', '2026-11-28 19:03:37'),
(34, 'A Game of Thrones', '', '9780553103540', 'BAR000002', 'FIC-MAR-001', '1st', '1', 'English', 694, '1996', 'First novel in the A Song of Ice and Fire series', NULL, 1, 7, 1, NULL, 'B-02', 3, 3, 0, 0, 0, 0, 'available', 'ACC20265504', 29.99, '2024-01-15', 5, 1, 0, 0.00, 0, 0, 'fantasy, epic, medieval', '2026-11-28 19:03:37', '2026-12-02 17:03:59');

-- --------------------------------------------------------

--
-- Table structure for table `book_copies`
--

CREATE TABLE IF NOT EXISTS `book_copies` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `book_id` int(11) NOT NULL,
  `copy_number` varchar(20) NOT NULL,
  `barcode` varchar(50) DEFAULT NULL,
  `rfid_tag` varchar(50) DEFAULT NULL,
  `status` enum('available','borrowed','reserved','damaged','lost','in_repair') DEFAULT 'available',
  `condition_rating` int(11) DEFAULT 5,
  `purchase_date` date DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

--
-- Dumping data for table `book_copies`
--

INSERT IGNORE INTO `book_copies` (`id`, `book_id`, `copy_number`, `barcode`, `rfid_tag`, `status`, `condition_rating`, `purchase_date`, `price`, `location`, `notes`, `created_at`, `updated_at`) VALUES
(14, 12, 'COPY-001', 'BAR0001201', 'RFID0000001201', 'available', 5, '2026-07-30', 24.99, NULL, NULL, '2026-07-29 18:19:29', '2026-09-23 08:26:52'),
(15, 12, 'COPY-002', 'BAR0001202', 'RFID0000001202', 'available', 5, '2026-07-30', 24.99, NULL, NULL, '2026-07-29 18:19:29', '2026-09-23 08:26:52'),
(16, 12, 'COPY-003', 'BAR0001203', 'RFID0000001203', 'available', 5, '2026-07-30', 24.99, NULL, NULL, '2026-07-29 18:19:29', '2026-09-23 08:26:52'),
(17, 12, 'COPY-004', 'BAR0001204', 'RFID0000001204', 'available', 5, '2026-07-30', 24.99, NULL, NULL, '2026-07-29 18:19:29', '2026-09-23 08:26:52'),
(21, 14, 'COPY-001', 'BAR0001401', 'RFID0000001401', 'available', 5, '2026-07-30', 18.99, NULL, NULL, '2026-07-29 18:19:29', '2026-09-23 08:20:23'),
(22, 14, 'COPY-002', 'BAR0001402', 'RFID0000001402', 'available', 5, '2026-07-30', 18.99, NULL, NULL, '2026-07-29 18:19:29', '2026-09-23 08:26:52'),
(23, 14, 'COPY-003', 'BAR0001403', 'RFID0000001403', 'available', 5, '2026-07-30', 18.99, NULL, NULL, '2026-07-29 18:19:29', '2026-07-29 18:19:29'),
(24, 17, 'COPY-001', 'BAR5965691', 'RFID6227547488', 'available', 5, '2026-08-05', 5000.00, NULL, NULL, '2026-08-28 14:41:19', '2026-09-23 08:26:52'),
(25, 17, 'COPY-002', 'BAR0520886', 'RFID1622129296', 'available', 5, '2026-08-05', 5000.00, NULL, NULL, '2026-08-28 14:41:19', '2026-09-23 08:26:52'),
(26, 17, 'COPY-003', 'BAR5500803', 'RFID5084496377', 'available', 5, '2026-08-05', 5000.00, NULL, NULL, '2026-08-28 14:41:19', '2026-09-23 08:26:52'),
(35, 22, 'COPY-001', 'BAR3148479', 'RFID5550693350', 'available', 5, '2026-08-28', 80000.00, 'A-01', NULL, '2026-08-28 15:02:01', '2026-09-23 19:24:36'),
(36, 22, 'COPY-002', 'BAR8337009', 'RFID3338296329', 'available', 5, '2026-08-28', 80000.00, 'A-01', NULL, '2026-08-28 15:02:01', '2026-09-23 19:24:40'),
(37, 22, 'COPY-003', 'BAR1903370', 'RFID7093003856', 'available', 5, '2026-08-28', 80000.00, 'A-01', NULL, '2026-08-28 15:02:01', '2026-09-23 08:26:52'),
(39, 22, 'COPY-005', 'BAR0814636', 'RFID1618616411', 'available', 5, '2026-08-28', 80000.00, 'A-01', NULL, '2026-08-28 15:02:01', '2026-09-23 19:24:32'),
(41, 25, 'COPY-001', 'BAR2015412', 'RFID6529324332', 'available', 5, '2026-09-10', 30000.00, NULL, NULL, '2026-09-25 03:39:48', '2026-12-08 04:23:10'),
(42, 25, 'COPY-002', 'BAR3665274', 'RFID4385039513', 'borrowed', 5, '2026-09-10', 30000.00, NULL, NULL, '2026-09-25 03:39:48', '2026-12-02 17:08:19'),
(43, 25, 'COPY-003', 'BAR4112232', 'RFID1749016101', 'available', 5, '2026-09-10', 30000.00, NULL, NULL, '2026-09-25 03:39:48', '2026-11-03 04:44:46'),
(44, 30, 'COPY-001', 'BAR1438900', 'RFID0146983023', 'available', 5, '2026-09-25', 50000.00, NULL, NULL, '2026-09-25 05:05:28', '2026-11-03 04:45:04'),
(46, 32, 'COPY-001', 'BAR0137366', 'RFID0616003145', 'borrowed', 5, '2026-11-11', 5000.00, NULL, NULL, '2026-11-28 07:01:15', '2026-11-28 07:22:59'),
(47, 32, 'COPY-002', 'BAR5699326', 'RFID3094373488', 'borrowed', 5, '2026-11-11', 5000.00, NULL, NULL, '2026-11-28 07:01:15', '2026-11-28 17:41:06'),
(48, 32, 'COPY-003', 'BAR7230333', 'RFID4544704412', 'borrowed', 5, '2026-11-11', 5000.00, NULL, NULL, '2026-11-28 07:01:15', '2026-11-28 18:23:50'),
(49, 33, 'COPY-001', 'BAR000001-001', 'RFID6048252204', 'available', 5, '2024-01-15', 19.99, 'A-01', NULL, '2026-11-28 19:03:37', '2026-11-28 19:03:37'),
(50, 33, 'COPY-002', 'BAR000001-002', 'RFID3594773105', 'available', 5, '2024-01-15', 19.99, 'A-01', NULL, '2026-11-28 19:03:37', '2026-11-28 19:03:37'),
(51, 33, 'COPY-003', 'BAR000001-003', 'RFID0384426079', 'available', 5, '2024-01-15', 19.99, 'A-01', NULL, '2026-11-28 19:03:37', '2026-11-28 19:03:37'),
(52, 33, 'COPY-004', 'BAR000001-004', 'RFID6749972553', 'available', 5, '2024-01-15', 19.99, 'A-01', NULL, '2026-11-28 19:03:37', '2026-11-28 19:03:37'),
(53, 33, 'COPY-005', 'BAR000001-005', 'RFID6450766187', 'available', 5, '2024-01-15', 19.99, 'A-01', NULL, '2026-11-28 19:03:37', '2026-11-28 19:03:37'),
(54, 34, 'COPY-001', 'BAR000002-001', 'RFID7660543600', 'available', 5, '2024-01-15', 29.99, 'B-02', NULL, '2026-11-28 19:03:37', '2026-11-28 19:03:37'),
(55, 34, 'COPY-002', 'BAR000002-002', 'RFID9490657670', 'available', 5, '2024-01-15', 29.99, 'B-02', NULL, '2026-11-28 19:03:37', '2026-11-28 19:03:37'),
(56, 34, 'COPY-003', 'BAR000002-003', 'RFID2650131186', 'available', 5, '2024-01-15', 29.99, 'B-02', NULL, '2026-11-28 19:03:37', '2026-11-28 19:03:37');

-- --------------------------------------------------------

--
-- Triggers for `book_copies`
-- (DROP IF EXISTS to avoid "already exists" error, then CREATE)
--

DROP TRIGGER IF EXISTS `book_copies_after_update`;

DELIMITER $$
CREATE TRIGGER `book_copies_after_update` AFTER UPDATE ON `book_copies` FOR EACH ROW BEGIN
    UPDATE books
    SET
        total_copies = (SELECT COUNT(*) FROM book_copies WHERE book_id = NEW.book_id),
        available_copies = (SELECT COUNT(*) FROM book_copies WHERE book_id = NEW.book_id AND status = 'available'),
        borrowed_copies = (SELECT COUNT(*) FROM book_copies WHERE book_id = NEW.book_id AND status = 'borrowed'),
        reserved_copies = (SELECT COUNT(*) FROM book_copies WHERE book_id = NEW.book_id AND status = 'reserved'),
        damaged_copies = (SELECT COUNT(*) FROM book_copies WHERE book_id = NEW.book_id AND status IN ('damaged', 'in_repair')),
        lost_copies = (SELECT COUNT(*) FROM book_copies WHERE book_id = NEW.book_id AND status = 'lost')
    WHERE id = NEW.book_id;
END
$$
DELIMITER ;

DROP TRIGGER IF EXISTS `book_copies_after_delete`;

DELIMITER $$
CREATE TRIGGER `book_copies_after_delete` AFTER DELETE ON `book_copies` FOR EACH ROW BEGIN
    UPDATE books
    SET
        total_copies = (SELECT COUNT(*) FROM book_copies WHERE book_id = OLD.book_id),
        available_copies = (SELECT COUNT(*) FROM book_copies WHERE book_id = OLD.book_id AND status = 'available')
    WHERE id = OLD.book_id;
END
$$
DELIMITER ;

DROP TRIGGER IF EXISTS `book_copies_after_insert`;

DELIMITER $$
CREATE TRIGGER `book_copies_after_insert` AFTER INSERT ON `book_copies` FOR EACH ROW BEGIN
    UPDATE books
    SET
        total_copies = (SELECT COUNT(*) FROM book_copies WHERE book_id = NEW.book_id),
        available_copies = (SELECT COUNT(*) FROM book_copies WHERE book_id = NEW.book_id AND status = 'available')
    WHERE id = NEW.book_id;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `borrowings`
--

CREATE TABLE IF NOT EXISTS `borrowings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `book_copy_id` int(11) NOT NULL,
  `borrow_date` date NOT NULL,
  `due_date` date NOT NULL,
  `return_date` date DEFAULT NULL,
  `actual_return_date` date DEFAULT NULL,
  `status` enum('borrowed','returned','overdue','lost','damaged','renewed') DEFAULT 'borrowed',
  `renewal_count` int(11) DEFAULT 0,
  `fine_amount` decimal(10,2) DEFAULT 0.00,
  `paid_amount` decimal(10,2) DEFAULT 0.00,
  `is_paid` tinyint(1) DEFAULT 0,
  `issued_by` int(11) DEFAULT NULL,
  `returned_by` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `borrow_number` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

--
-- Dumping data for table `borrowings`
--

INSERT IGNORE INTO `borrowings` (`id`, `member_id`, `book_id`, `book_copy_id`, `borrow_date`, `due_date`, `return_date`, `actual_return_date`, `status`, `renewal_count`, `fine_amount`, `paid_amount`, `is_paid`, `issued_by`, `returned_by`, `notes`, `created_at`, `updated_at`, `borrow_number`) VALUES
(147, 21, 22, 39, '2026-09-24', '2026-09-25', '2026-09-24', '2026-09-24', 'returned', 0, 0.00, 0.00, 0, 2, 2, '', '2026-09-23 19:13:46', '2026-09-23 19:24:32', 'BRW20260002'),
(148, 21, 22, 36, '2026-09-24', '2026-09-25', '2026-09-24', '2026-09-24', 'returned', 0, 0.00, 0.00, 0, 2, 2, '', '2026-09-23 19:14:20', '2026-09-23 19:24:40', 'BRW20260003'),
(149, 44, 25, 41, '2026-09-25', '2026-09-28', '2026-09-25', '2026-09-25', 'returned', 2, 0.00, 0.00, 0, 2, 2, '', '2026-09-25 04:33:10', '2026-09-25 04:41:21', 'BRW20260004'),
(150, 44, 25, 41, '2026-09-25', '2026-09-27', '2026-09-26', '2026-09-26', 'returned', 1, 0.00, 0.00, 0, 2, 3, 'sdfsdf', '2026-09-25 04:42:12', '2026-09-26 16:13:59', 'BRW20260005'),
(151, 44, 25, 42, '2026-09-25', '2026-09-26', '2026-09-25', '2026-09-25', 'returned', 0, 0.00, 0.00, 0, 2, 2, '', '2026-09-25 05:04:15', '2026-09-25 05:09:10', 'BRW20260006'),
(153, 46, 25, 42, '2026-09-26', '2026-09-27', '2026-09-26', '2026-09-26', 'returned', 0, 0.00, 0.00, 0, 1, 1, 'dfd', '2026-09-26 11:14:55', '2026-09-26 16:42:14', 'BRW20260007'),
(154, 44, 25, 43, '2026-09-26', '2026-09-29', '2026-11-03', '2026-11-03', 'returned', 2, 34000.00, 0.00, 0, 1, 2, '', '2026-09-26 16:12:48', '2026-11-03 04:44:46', 'BRW20260008'),
(155, 46, 30, 44, '2026-09-26', '2026-09-27', '2026-11-03', '2026-11-03', 'returned', 0, 36000.00, 0.00, 0, 1, 2, '', '2026-09-26 16:35:10', '2026-11-03 04:45:04', 'BRW20260009'),
(156, 43, 25, 41, '2026-11-02', '2026-11-05', '2026-11-02', '2026-11-02', 'returned', 2, 0.00, 0.00, 0, 2, 2, 'dfsdf', '2026-11-02 08:28:44', '2026-11-02 08:39:39', 'BRW20260010'),
(157, 43, 32, 46, '2026-11-28', '2026-12-01', NULL, NULL, 'renewed', 2, 0.00, 0.00, 0, 2, NULL, '', '2026-11-28 07:22:59', '2026-11-28 07:38:43', 'BRW20260011'),
(158, 43, 32, 47, '2026-11-29', '2026-12-02', NULL, NULL, 'borrowed', 0, 0.00, 0.00, 0, 2, NULL, '', '2026-11-28 17:41:06', '2026-11-28 17:41:06', 'BRW20260012'),
(159, 48, 32, 48, '2026-11-29', '2026-12-02', NULL, NULL, 'borrowed', 0, 0.00, 0.00, 0, 2, NULL, '', '2026-11-28 18:23:50', '2026-11-28 18:23:50', 'BRW20260013'),
(160, 48, 25, 42, '2026-12-02', '2026-12-05', NULL, NULL, 'borrowed', 0, 0.00, 0.00, 0, 2, NULL, '', '2026-12-02 17:08:19', '2026-12-02 17:08:19', 'BRW20260014'),
(161, 49, 25, 41, '2026-12-08', '2026-12-17', '2026-12-08', '2026-12-08', 'returned', 2, 0.00, 0.00, 0, 2, 2, '', '2026-12-08 04:19:56', '2026-12-08 04:23:10', 'BRW20260015');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE IF NOT EXISTS `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

--
-- Dumping data for table `categories`
--

INSERT IGNORE INTO `categories` (`id`, `name`, `description`, `parent_id`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Fiction', 'Fictional books including novels, short stories, and poetry', NULL, 'active', '2026-07-29 18:18:20', '2026-07-29 18:18:20'),
(2, 'Non-Fiction', 'Factual books including biographies, history, and science', NULL, 'active', '2026-07-29 18:18:20', '2026-07-29 18:18:20'),
(3, 'Science', 'Scientific books covering physics, chemistry, biology, and more', NULL, 'active', '2026-07-29 18:18:20', '2026-07-29 18:18:20'),
(4, 'Technology', 'Books about computers, programming, and IT', NULL, 'active', '2026-07-29 18:18:20', '2026-07-29 18:18:20'),
(5, 'Mathematics', 'Mathematical books covering algebra, calculus, geometry, etc.', NULL, 'active', '2026-07-29 18:18:20', '2026-07-29 18:18:20'),
(6, 'History', 'Historical books about past events and civilizations', NULL, 'active', '2026-07-29 18:18:20', '2026-07-29 18:18:20'),
(14, 'သုတ', 'သုတစာပေ', NULL, 'active', '2026-08-28 14:13:13', '2026-08-28 14:13:13'),
(15, 'ရသ', 'ရသစာပေ', NULL, 'active', '2026-08-28 14:19:59', '2026-08-28 14:19:59'),
(17, 'computer', 'ict', NULL, 'active', '2026-09-01 09:44:58', '2026-09-01 09:44:58');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE IF NOT EXISTS `departments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(20) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

--
-- Dumping data for table `departments`
--

INSERT IGNORE INTO `departments` (`id`, `name`, `code`, `description`, `status`, `created_at`, `updated_at`) VALUES
(1, 'CEIT', 'CEIT', 'Computer Engineering and Information Technology', 'active', '2026-09-23 08:44:45', '2026-09-23 08:44:45'),
(10, 'Library', 'LIB', 'Library Department', 'active', '2026-09-23 08:44:45', '2026-09-23 08:44:45'),
(12, 'Rector Office', 'RECT', 'Rector Office', 'active', '2026-09-23 08:44:45', '2026-09-23 08:44:45'),
(13, 'Other', 'OTHER', 'Other Department', 'active', '2026-09-23 08:44:45', '2026-09-23 08:44:45'),
(14, 'Civil', 'Civil', '', 'active', '2026-09-23 08:53:11', '2026-09-23 08:53:11'),
(15, 'EC', 'EC', '', 'active', '2026-09-23 08:53:18', '2026-09-23 08:53:18'),
(16, 'EP', 'EP', '', 'active', '2026-09-23 08:53:23', '2026-09-23 08:53:23'),
(17, 'Mechanical', 'Mech', '', 'active', '2026-09-23 08:53:28', '2026-09-23 08:53:28'),
(18, 'MC', 'MC', '', 'active', '2026-09-23 08:53:31', '2026-09-23 08:53:31'),
(19, 'Academic Affair', 'AA', '', 'active', '2026-09-23 08:53:42', '2026-09-23 08:53:42'),
(20, 'Staff Affair', 'SA', '', 'active', '2026-09-23 08:54:08', '2026-09-23 08:54:08'),
(21, 'Finance', 'FE', '', 'active', '2026-09-23 08:54:27', '2026-09-23 08:54:27'),
(22, 'Estate', 'ES', '', 'active', '2026-09-23 08:54:37', '2026-09-23 08:54:37');

-- --------------------------------------------------------

--
-- Table structure for table `fines`
--

CREATE TABLE IF NOT EXISTS `fines` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL,
  `borrowing_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `status` enum('pending','paid','waived') DEFAULT 'pending',
  `paid_date` date DEFAULT NULL,
  `paid_by` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

--
-- Dumping data for table `fines`
--

INSERT IGNORE INTO `fines` (`id`, `member_id`, `borrowing_id`, `amount`, `reason`, `status`, `paid_date`, `paid_by`, `notes`, `created_at`, `updated_at`) VALUES
(1, 44, 154, 34000.00, 'Late return', 'pending', NULL, NULL, NULL, '2026-11-03 04:44:46', '2026-11-03 04:44:46'),
(2, 46, 155, 36000.00, 'Late return', 'pending', NULL, NULL, NULL, '2026-11-03 04:45:04', '2026-11-03 04:45:04');

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `attempt_time` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

--
-- Dumping data for table `login_attempts`
--

INSERT IGNORE INTO `login_attempts` (`id`, `username`, `ip_address`, `attempt_time`) VALUES
(4, 'admin@gmail.com', '::1', '2026-08-20 11:48:50'),
(13, 'teacher5', '::1', '2026-08-25 11:48:38'),
(20, 'student1', '::1', '2026-09-23 11:58:29'),
(21, 'student1', '::1', '2026-09-23 12:09:35'),
(29, 'student2', '::1', '2026-09-24 01:23:45'),
(33, 'testuser', '::1', '2026-09-26 17:06:11'),
(40, 'staff', '::1', '2026-11-02 14:35:56'),
(41, 'student1', '::1', '2026-11-02 14:36:38'),
(49, 'admin@smartlibrary.com', '::1', '2026-11-28 14:18:04'),
(50, 'admin@smartlibrary.com', '::1', '2026-11-28 14:18:07'),
(51, 'admin@smartlibrary.com', '::1', '2026-11-28 14:18:12');

-- --------------------------------------------------------

--
-- Table structure for table `members`
--

CREATE TABLE IF NOT EXISTS `members` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `membership_number` varchar(50) NOT NULL,
  `membership_type` enum('student','teacher','staff','guest') NOT NULL DEFAULT 'student',
  `join_date` date NOT NULL,
  `expiry_date` date DEFAULT NULL,
  `borrow_limit` int(11) DEFAULT 5,
  `current_borrowed` int(11) DEFAULT 0,
  `total_borrowed` int(11) DEFAULT 0,
  `total_fines` decimal(10,2) DEFAULT 0.00,
  `outstanding_fines` decimal(10,2) DEFAULT 0.00,
  `is_verified` tinyint(1) DEFAULT 0,
  `rfid_card_number` varchar(50) DEFAULT NULL,
  `emergency_contact` varchar(100) DEFAULT NULL,
  `emergency_phone` varchar(20) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

--
-- Dumping data for table `members`
--

INSERT IGNORE INTO `members` (`id`, `user_id`, `membership_number`, `membership_type`, `join_date`, `expiry_date`, `borrow_limit`, `current_borrowed`, `total_borrowed`, `total_fines`, `outstanding_fines`, `is_verified`, `rfid_card_number`, `emergency_contact`, `emergency_phone`, `notes`, `created_at`, `updated_at`) VALUES
(1, 1, 'MEM000001', 'staff', '2026-07-28', NULL, 10, 0, 0, 0.00, 0.00, 1, NULL, NULL, NULL, NULL, '2026-07-28 13:13:51', '2026-07-28 13:13:51'),
(2, 2, 'MEM000002', 'staff', '2026-07-28', '2027-07-28', 10, 0, 0, 0.00, 0.00, 1, NULL, NULL, NULL, NULL, '2026-07-28 13:16:11', '2026-07-28 13:16:11'),
(3, 3, 'MEM000003', 'staff', '2026-07-28', '2027-07-28', 10, 0, 0, 0.00, 0.00, 1, NULL, NULL, NULL, NULL, '2026-07-28 13:16:11', '2026-07-28 13:16:11'),
(21, 21, 'MEM000105', 'teacher', '2026-08-28', '2027-08-28', 10, 0, 4, 0.00, 0.00, 1, 'RFID4062476772', NULL, NULL, '', '2026-08-27 21:32:40', '2026-09-23 19:24:40'),
(43, 56, 'MEM225003', 'teacher', '2026-09-24', '2027-09-24', 10, 2, 3, 0.00, 0.00, 1, 'RFID3174476114', NULL, NULL, '', '2026-09-23 18:38:20', '2026-11-28 17:41:06'),
(44, 57, 'MEM708027', 'teacher', '2026-09-25', '2027-09-25', 10, 0, 4, 68000.00, 68000.00, 1, 'RFID1128688764', NULL, NULL, '', '2026-09-25 02:40:43', '2026-11-03 04:44:46'),
(46, 59, 'MEM168611', 'student', '2026-09-26', '2027-09-26', 5, 0, 2, 72000.00, 72000.00, 1, 'RFID8015070054', NULL, NULL, '', '2026-09-26 11:14:07', '2026-11-03 04:45:04'),
(48, 61, 'MEM968692', 'student', '2026-11-28', '2027-11-28', 5, 2, 2, 0.00, 0.00, 1, 'RFID6465928348', NULL, NULL, NULL, '2026-11-28 07:51:07', '2026-12-02 17:08:19'),
(49, 62, 'MEM931760', 'student', '2026-12-08', '2027-12-08', 5, 0, 1, 0.00, 0.00, 1, NULL, NULL, NULL, NULL, '2026-12-08 04:14:18', '2026-12-08 04:23:10');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `member_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','warning','success','error') DEFAULT 'info',
  `priority` enum('low','medium','high') DEFAULT 'medium',
  `is_read` tinyint(1) DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `sent_email` tinyint(1) DEFAULT 0,
  `sent_sms` tinyint(1) DEFAULT 0,
  `link` varchar(255) DEFAULT NULL,
  `icon` varchar(50) DEFAULT 'bell',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT IGNORE INTO `notifications` (`id`, `user_id`, `member_id`, `title`, `message`, `type`, `priority`, `is_read`, `read_at`, `sent_email`, `sent_sms`, `link`, `icon`, `created_at`) VALUES
(60, 57, NULL, 'Book Due Soon', 'Your book "မင်္ဂလာပါ" is due in 1 days.', 'warning', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-09-26 16:42:38'),
(62, 57, NULL, 'Overdue Book', 'Your book "မင်္ဂလာပါ" is 36 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-02 08:01:12'),
(64, 57, NULL, 'Overdue Book', 'Your book "မင်္ဂလာပါ" is 36 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-02 08:05:39'),
(66, 57, NULL, 'Overdue Book', 'Your book "မင်္ဂလာပါ" is 36 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-02 08:06:02'),
(68, 57, NULL, 'Overdue Book', 'Your book "မင်္ဂလာပါ" is 36 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-02 08:06:49'),
(70, 56, NULL, 'Book Issued', 'You have borrowed "မင်္ဂလာပါ". Due: 2026-11-03', 'info', 'medium', 1, '2026-11-28 14:11:52', 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-02 08:28:44'),
(71, 57, NULL, 'Overdue Book', 'Your book "မင်္ဂလာပါ" is 34 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-02 08:30:21'),
(72, 59, NULL, 'Overdue Book', 'Your book "good book" is 36 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-02 08:30:21'),
(73, 56, NULL, 'Book Due Soon', 'Your book "မင်္ဂလာပါ" is due in 1 days.', 'warning', 'medium', 1, '2026-11-28 14:11:52', 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-02 08:30:21'),
(74, 56, NULL, 'Book Returned', 'Book returned successfully.', 'success', 'medium', 1, '2026-12-02 22:13:13', 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-02 08:39:39'),
(75, 57, NULL, 'Overdue Book', 'Your book "မင်္ဂလာပါ" is 35 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-03 04:36:04'),
(76, 59, NULL, 'Overdue Book', 'Your book "good book" is 37 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-03 04:36:04'),
(77, 57, NULL, 'Overdue Book', 'Your book "မင်္ဂလာပါ" is 35 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-03 04:36:25'),
(78, 59, NULL, 'Overdue Book', 'Your book "good book" is 37 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-03 04:36:25'),
(79, 57, NULL, 'Overdue Book', 'Your book "မင်္ဂလာပါ" is 35 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-03 04:41:11'),
(80, 59, NULL, 'Overdue Book', 'Your book "good book" is 37 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-03 04:41:11'),
(81, 57, NULL, 'Book Returned', 'Book returned successfully. Fine: Ks 34,000.00', 'success', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-03 04:44:46'),
(82, 59, NULL, 'Book Returned', 'Book returned successfully. Fine: Ks 36,000.00', 'success', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-03 04:45:04'),
(83, 1, NULL, 'New Book Added', 'New book "book one" added by Admin User', 'info', 'medium', 1, '2026-11-29 21:15:06', 0, 0, '/views/books/view.php?id=32', 'bell', '2026-11-28 07:01:15'),
(84, 2, NULL, 'New Book Added', 'New book "book one" added by Admin User', 'info', 'medium', 1, '2026-11-28 13:32:51', 0, 0, '/views/books/view.php?id=32', 'bell', '2026-11-28 07:01:15'),
(85, 3, NULL, 'New Book Added', 'New book "book one" added by Admin User', 'info', 'medium', 1, '2026-11-30 11:02:09', 0, 0, '/views/books/view.php?id=32', 'bell', '2026-11-28 07:01:15'),
(86, 56, NULL, 'Book Issued', 'You have borrowed "book one". Due: 2026-11-29', 'info', 'medium', 1, '2026-12-02 22:13:04', 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-28 07:22:59'),
(87, 56, NULL, 'Book Issued', 'You have borrowed "book one". Due: 2026-12-02', 'info', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-28 17:41:06'),
(88, 56, NULL, 'Book Due Soon', 'Your book "book one" is due in 3 days.', 'warning', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-28 18:23:13'),
(89, 61, NULL, 'Book Issued', 'You have borrowed "book one". Due: 2026-12-02', 'info', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-28 18:23:50'),
(90, 56, NULL, 'Book Due Soon', 'Your book "book one" is due in 3 days.', 'warning', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-29 14:25:14'),
(91, 61, NULL, 'Book Due Soon', 'Your book "book one" is due in 3 days.', 'warning', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-29 14:25:14'),
(92, 56, NULL, 'Book Due Soon', 'Your book "book one" is due in 3 days.', 'warning', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-29 14:44:55'),
(93, 61, NULL, 'Book Due Soon', 'Your book "book one" is due in 3 days.', 'warning', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-29 14:44:55'),
(94, 56, NULL, 'Book Due Soon', 'Your book "book one" is due in 2 days.', 'warning', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-30 04:30:01'),
(95, 61, NULL, 'Book Due Soon', 'Your book "book one" is due in 2 days.', 'warning', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-11-30 04:30:01'),
(96, 56, NULL, 'Book Due Soon', 'Your book "book one" is due in 0 days.', 'warning', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-02 14:19:39'),
(97, 61, NULL, 'Book Due Soon', 'Your book "book one" is due in 0 days.', 'warning', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-02 14:19:39'),
(98, 56, NULL, 'Book Due Soon', 'Your book "book one" is due in 0 days.', 'warning', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-02 15:18:41'),
(99, 61, NULL, 'Book Due Soon', 'Your book "book one" is due in 0 days.', 'warning', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-02 15:18:41'),
(100, 56, NULL, 'Book Due Soon', 'Your book "book one" is due in 0 days.', 'warning', 'medium', 1, '2026-12-02 22:12:54', 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-02 15:19:35'),
(101, 61, NULL, 'Book Due Soon', 'Your book "book one" is due in 0 days.', 'warning', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-02 15:19:35'),
(102, 56, NULL, 'Book Due Soon', 'Your book "book one" is due in 0 days.', 'warning', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-02 16:40:58'),
(103, 61, NULL, 'Book Due Soon', 'Your book "book one" is due in 0 days.', 'warning', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-02 16:40:58'),
(104, 56, NULL, 'Book Due Soon', 'Your book "book one" is due in 0 days.', 'warning', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-02 16:44:40'),
(105, 61, NULL, 'Book Due Soon', 'Your book "book one" is due in 0 days.', 'warning', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-02 16:44:40'),
(106, 56, NULL, 'Book Due Soon', 'Your book "book one" is due in 0 days.', 'warning', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-02 16:52:48'),
(107, 61, NULL, 'Book Due Soon', 'Your book "book one" is due in 0 days.', 'warning', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-02 16:52:48'),
(108, 61, NULL, 'Book Issued', 'You have borrowed "မင်္ဂလာပါ". Due: 2026-12-05', 'info', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-02 17:08:19'),
(109, 56, NULL, 'Overdue Book', 'Your book "book one" is 6 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-08 03:59:43'),
(110, 61, NULL, 'Overdue Book', 'Your book "book one" is 6 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-08 03:59:43'),
(111, 61, NULL, 'Overdue Book', 'Your book "မင်္ဂလာပါ" is 3 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-08 03:59:43'),
(112, 56, NULL, 'Overdue Book', 'Your book "book one" is 6 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-08 04:17:01'),
(113, 61, NULL, 'Overdue Book', 'Your book "book one" is 6 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-08 04:17:01'),
(114, 61, NULL, 'Overdue Book', 'Your book "မင်္ဂလာပါ" is 3 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-08 04:17:01'),
(115, 62, NULL, 'Book Issued', 'You have borrowed "မင်္ဂလာပါ". Due: 2026-12-11', 'info', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-08 04:19:56'),
(116, 62, NULL, 'Book Returned', 'Book returned successfully.', 'success', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-08 04:23:11'),
(117, 56, NULL, 'Overdue Book', 'Your book "book one" is 6 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-08 04:27:51'),
(118, 61, NULL, 'Overdue Book', 'Your book "book one" is 6 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-08 04:27:51'),
(119, 61, NULL, 'Overdue Book', 'Your book "မင်္ဂလာပါ" is 3 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-08 04:27:51'),
(120, 56, NULL, 'Overdue Book', 'Your book "book one" is 8 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-10 17:07:05'),
(121, 61, NULL, 'Overdue Book', 'Your book "book one" is 8 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-10 17:07:05'),
(122, 61, NULL, 'Overdue Book', 'Your book "မင်္ဂလာပါ" is 5 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-10 17:07:05'),
(123, 56, NULL, 'Overdue Book', 'Your book "book one" is 8 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-10 17:08:12'),
(124, 61, NULL, 'Overdue Book', 'Your book "book one" is 8 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-10 17:08:12'),
(125, 61, NULL, 'Overdue Book', 'Your book "မင်္ဂလာပါ" is 5 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-10 17:08:12'),
(126, 56, NULL, 'Overdue Book', 'Your book "book one" is 8 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-10 17:08:47'),
(127, 61, NULL, 'Overdue Book', 'Your book "book one" is 8 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-10 17:08:47'),
(128, 61, NULL, 'Overdue Book', 'Your book "မင်္ဂလာပါ" is 5 days overdue. Please return it soon.', 'error', 'medium', 0, NULL, 0, 0, '/views/borrow/my_borrowings.php', 'bell', '2026-12-10 17:08:47');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `positions`
--

CREATE TABLE IF NOT EXISTS `positions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `for_role` enum('teacher','staff','both') DEFAULT 'both',
  `sort_order` int(11) DEFAULT 0,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `positions`
--

INSERT IGNORE INTO `positions` (`id`, `name`, `description`, `for_role`, `sort_order`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Lecturer', NULL, 'teacher', 1, 'active', '2026-09-23 18:41:15', '2026-09-23 18:41:15'),
(2, 'Assistant Professor', NULL, 'teacher', 2, 'active', '2026-09-23 18:41:15', '2026-09-23 18:41:15'),
(3, 'Associate Professor', NULL, 'teacher', 3, 'active', '2026-09-23 18:41:15', '2026-09-23 18:41:15'),
(4, 'Professor', NULL, 'teacher', 4, 'active', '2026-09-23 18:41:15', '2026-09-23 18:41:15'),
(5, 'Instructor', NULL, 'teacher', 5, 'active', '2026-09-23 18:41:15', '2026-09-23 18:41:15'),
(6, 'Senior Staff', NULL, 'staff', 6, 'active', '2026-09-23 18:41:15', '2026-09-23 18:41:15'),
(7, 'Staff', NULL, 'staff', 7, 'active', '2026-09-23 18:41:15', '2026-09-23 18:41:15'),
(8, 'Administrator', NULL, 'staff', 8, 'active', '2026-09-23 18:41:15', '2026-09-23 18:41:15'),
(9, 'Manager', NULL, 'staff', 9, 'active', '2026-09-23 18:41:15', '2026-09-23 18:41:15'),
(55, 'Clark', '', 'staff', 10, 'active', '2026-09-24 08:39:06', '2026-09-24 08:39:06'),
(59, 'worker', 'this is refer to workers.', 'staff', 15, 'active', '2026-11-28 08:09:59', '2026-11-28 08:09:59');

-- --------------------------------------------------------

--
-- Table structure for table `publishers`
--

CREATE TABLE IF NOT EXISTS `publishers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` text DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

--
-- Dumping data for table `publishers`
--

INSERT IGNORE INTO `publishers` (`id`, `name`, `address`, `phone`, `email`, `website`, `created_at`, `updated_at`) VALUES
(1, 'Bloomsbury Publishing', NULL, NULL, NULL, NULL, '2026-07-29 18:18:20', '2026-07-29 18:18:20'),
(3, 'HarperCollins', NULL, NULL, NULL, NULL, '2026-07-29 18:18:20', '2026-07-29 18:18:20'),
(7, 'Bantam Books', NULL, NULL, NULL, NULL, '2026-07-29 18:18:20', '2026-07-29 18:18:20'),
(9, 'Penguin Random House', NULL, NULL, NULL, NULL, '2026-07-29 18:18:20', '2026-07-29 18:18:20'),
(13, 'ကန်တော်ကြီး', NULL, NULL, NULL, NULL, '2026-08-28 14:20:25', '2026-08-28 14:20:25');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE IF NOT EXISTS `roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `permissions` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `shelves`
--

CREATE TABLE IF NOT EXISTS `shelves` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `capacity` int(11) DEFAULT 0,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role_id` int(11) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `position_id` int(11) DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `status` enum('active','inactive','suspended') DEFAULT 'active',
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_roles`
--

CREATE TABLE IF NOT EXISTS `user_roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `role_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_role` (`user_id`,`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE IF NOT EXISTS `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

--
-- Dumping data for table `settings`
--

INSERT IGNORE INTO `settings` (`id`, `setting_key`, `setting_value`, `description`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 'library_name', 'Smart Library System', 'Library name', 2, '2026-09-23 14:32:37', '2026-09-23 14:32:37'),
(2, 'library_email', 'library@smartlibrary.com', 'Library email', 2, '2026-09-23 14:32:37', '2026-09-23 14:32:37'),
(3, 'library_phone', '+95 123 456 789', 'Library phone', 2, '2026-09-23 14:32:37', '2026-09-23 14:32:37'),
(4, 'library_address', 'Yangon, Myanmar', 'Library address', 2, '2026-09-23 14:32:37', '2026-09-23 14:32:37'),
(5, 'loan_period_days', '14', 'Default loan period in days', 2, '2026-09-23 14:32:37', '2026-09-23 14:32:37'),
(6, 'max_renewals', '3', 'Maximum number of renewals', 2, '2026-09-23 14:32:37', '2026-09-23 14:32:37'),
(7, 'fine_per_day', '1000', 'Fine amount per day', 2, '2026-09-23 14:32:37', '2026-09-23 14:32:37'),
(8, 'maintenance_mode', '0', 'Maintenance mode (1 = enabled)', 2, '2026-09-23 14:32:37', '2026-09-23 14:32:37'),
(9, 'maintenance_message', 'System is under maintenance. Please check back later.', 'Message shown during maintenance', 2, '2026-09-23 14:32:37', '2026-09-23 14:32:37'),
(10, 'currency', 'Ks', 'Currency symbol', 2, '2026-09-23 14:32:37', '2026-09-23 14:32:37');

-- --------------------------------------------------------

--
-- Table structure for table `system_logs`
--

CREATE TABLE IF NOT EXISTS `system_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `log_type` varchar(50) NOT NULL,
  `message` text DEFAULT NULL,
  `data` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reservations`
--

CREATE TABLE IF NOT EXISTS `reservations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `reservation_date` date NOT NULL,
  `status` enum('pending','fulfilled','cancelled','expired') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

--
-- Add missing columns to existing tables if they don't exist
-- (Safe for repeated imports)
--

-- --------------------------------------------------------------------
-- Example: add `borrow_number` column to `borrowings` if missing
-- (Use only if your existing table was created BEFORE this dump)
-- --------------------------------------------------------------------
-- ALTER TABLE `borrowings` ADD COLUMN IF NOT EXISTS `borrow_number` varchar(20) DEFAULT NULL;

-- --------------------------------------------------------------------

-- Re-enable FK checks and commit all changes
SET FOREIGN_KEY_CHECKS = 1;
COMMIT;
