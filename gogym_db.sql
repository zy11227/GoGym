-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 19, 2026 at 01:14 PM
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
-- Database: `gogym_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`) VALUES
(1, 'Supplements', 'Protein powders, vitamins, and energy boosters.'),
(2, 'Virtual Programs', 'Online fitness coaching, workout videos, and e-books.'),
(3, 'Gym Equipment', 'Dumbbells, yoga mats, and resistance bands for home workouts.'),
(4, 'Apparel', 'Comfortable and breathable workout clothes.'),
(5, 'Memberships', 'Digital gym passes and VIP access subscriptions.');

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

CREATE TABLE `classes` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `category` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `max_capacity` int(11) NOT NULL DEFAULT 20
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`id`, `name`, `category`, `description`, `max_capacity`) VALUES
(1, 'HIIT Blast', 'HIIT', 'High-intensity interval training.', 1),
(2, 'Power Yoga', 'Yoga', 'Build strength and flexibility.', 20),
(3, 'Zumba Party', 'Zumba', 'Dance your calories away!', 25),
(4, 'Body Pump', 'Strength', 'Barbell workout for full body.', 15),
(5, 'Spin Class', 'Cardio', 'High energy indoor cycling.', 20),
(6, '123131312', 'Zumba', 'd12', 99);

-- --------------------------------------------------------

--
-- Table structure for table `class_bookings`
--

CREATE TABLE `class_bookings` (
  `id` int(11) NOT NULL,
  `schedule_id` int(11) NOT NULL,
  `class_date` date NOT NULL,
  `member_id` int(11) NOT NULL,
  `booking_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` varchar(20) DEFAULT 'Booked'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `class_bookings`
--

INSERT INTO `class_bookings` (`id`, `schedule_id`, `class_date`, `member_id`, `booking_time`, `status`) VALUES
(1, 45, '0000-00-00', 7, '2026-03-27 19:25:55', 'Booked'),
(2, 46, '0000-00-00', 7, '2026-03-27 19:26:02', 'Booked'),
(7, 65, '2026-03-28', 8, '2026-03-27 20:10:20', 'Booked'),
(8, 66, '2026-03-28', 8, '2026-03-27 20:10:22', 'Booked'),
(12, 60, '2026-04-03', 8, '2026-03-29 13:17:47', 'Booked'),
(14, 40, '2026-03-30', 8, '2026-03-29 17:12:02', 'Booked'),
(15, 55, '2026-04-02', 7, '2026-04-01 16:03:21', 'Booked'),
(18, 58, '2026-04-02', 7, '2026-04-01 21:40:26', 'Booked'),
(38, 46, '2026-04-14', 7, '2026-04-13 09:55:10', 'Booked'),
(43, 60, '2026-04-24', 8, '2026-04-17 20:19:59', 'Booked'),
(45, 46, '2026-04-21', 13, '2026-04-19 10:55:56', 'Booked');

-- --------------------------------------------------------

--
-- Table structure for table `class_schedules`
--

CREATE TABLE `class_schedules` (
  `id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `club_id` int(11) NOT NULL DEFAULT 1,
  `instructor_id` int(11) NOT NULL,
  `day_of_week` varchar(10) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `class_schedules`
--

INSERT INTO `class_schedules` (`id`, `class_id`, `club_id`, `instructor_id`, `day_of_week`, `start_time`, `end_time`) VALUES
(40, 1, 1, 1, 'MON', '08:00:00', '10:00:00'),
(41, 2, 1, 2, 'MON', '10:00:00', '11:00:00'),
(42, 5, 1, 5, 'MON', '12:30:00', '13:30:00'),
(43, 4, 1, 4, 'MON', '17:30:00', '18:30:00'),
(44, 3, 1, 3, 'MON', '19:00:00', '20:00:00'),
(45, 4, 1, 4, 'TUE', '07:30:00', '08:30:00'),
(46, 1, 1, 1, 'TUE', '09:00:00', '10:00:00'),
(47, 2, 1, 2, 'TUE', '12:00:00', '13:00:00'),
(48, 3, 1, 3, 'TUE', '18:00:00', '19:00:00'),
(49, 5, 1, 5, 'TUE', '20:00:00', '21:00:00'),
(50, 2, 1, 2, 'WED', '08:00:00', '09:00:00'),
(51, 5, 1, 5, 'WED', '10:30:00', '11:30:00'),
(52, 1, 1, 1, 'WED', '13:00:00', '14:00:00'),
(53, 3, 1, 3, 'WED', '17:30:00', '18:30:00'),
(54, 4, 1, 4, 'WED', '19:30:00', '20:30:00'),
(55, 5, 1, 5, 'THU', '07:00:00', '08:00:00'),
(56, 2, 1, 2, 'THU', '09:30:00', '10:30:00'),
(57, 4, 1, 4, 'THU', '12:30:00', '13:30:00'),
(58, 1, 1, 1, 'THU', '18:00:00', '19:00:00'),
(59, 3, 1, 3, 'THU', '19:30:00', '20:30:00'),
(60, 1, 1, 1, 'FRI', '08:00:00', '09:00:00'),
(61, 3, 1, 3, 'FRI', '10:00:00', '11:00:00'),
(62, 2, 1, 2, 'FRI', '12:00:00', '13:00:00'),
(63, 4, 1, 4, 'FRI', '17:00:00', '18:00:00'),
(64, 5, 1, 5, 'FRI', '18:30:00', '19:30:00'),
(65, 2, 1, 2, 'SAT', '08:30:00', '09:30:00'),
(66, 1, 1, 1, 'SAT', '10:00:00', '11:00:00'),
(67, 5, 1, 5, 'SAT', '11:30:00', '12:30:00'),
(68, 4, 1, 4, 'SAT', '14:00:00', '15:00:00'),
(69, 3, 1, 3, 'SAT', '16:00:00', '17:00:00'),
(70, 3, 1, 3, 'SUN', '09:00:00', '10:00:00'),
(71, 2, 1, 2, 'SUN', '10:30:00', '11:30:00'),
(72, 1, 1, 1, 'SUN', '13:00:00', '14:00:00'),
(73, 5, 1, 5, 'SUN', '15:00:00', '16:00:00'),
(74, 4, 1, 4, 'SUN', '17:00:00', '18:00:00'),
(75, 3, 1, 4, 'WED', '00:08:00', '01:08:00'),
(77, 5, 1, 5, 'MON', '09:45:00', '10:15:00');

-- --------------------------------------------------------

--
-- Table structure for table `class_waitlist`
--

CREATE TABLE `class_waitlist` (
  `id` int(11) NOT NULL,
  `schedule_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `class_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `clubs`
--

CREATE TABLE `clubs` (
  `id` int(11) NOT NULL,
  `club_name` varchar(100) NOT NULL,
  `location_address` varchar(255) NOT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `google_maps_url` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `clubs`
--

INSERT INTO `clubs` (`id`, `club_name`, `location_address`, `image_url`, `google_maps_url`, `is_active`, `created_at`) VALUES
(1, 'GoGym Setapak', 'No. 12, Jalan Setapak Indah, Taman Setapak Indah, 53000 Kuala Lumpur', 'https://images.unsplash.com/photo-1534438327276-14e5300c3a48?w=800', 'https://maps.google.com/?q=GoGym+Setapak+Kuala+Lumpur', 1, '2026-04-13 10:05:09'),
(2, 'GoGym Chow Kit', 'No. 88, Jalan Chow Kit, 50350 Kuala Lumpur', 'https://images.unsplash.com/photo-1593079831268-3381b0db4a77?w=800', 'https://maps.google.com/?q=GoGym+Chow+Kit+Kuala+Lumpur', 1, '2026-04-13 10:05:27');

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `publish_date` datetime DEFAULT current_timestamp(),
  `event_date` datetime NOT NULL,
  `location` varchar(100) NOT NULL,
  `max_participants` int(11) DEFAULT 30
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`id`, `title`, `description`, `publish_date`, `event_date`, `location`, `max_participants`) VALUES
(4, 'Summer HIIT Challenge', 'Join us for a 90-minute intensive high-intensity interval training session. Burn calories, push your limits, and win exclusive gym merchandise!', '2026-04-11 19:28:26', '2026-04-18 19:28:26', '', 30),
(5, 'Yoga & Mindfulness Retreat', 'A relaxing weekend morning dedicated to finding your inner peace. Perfect for stress relief and improving flexibility. Open to all fitness levels.', '2026-04-12 19:28:26', '2026-04-23 19:28:26', '', 30),
(6, 'Powerlifting Masterclass', 'Learn the correct forms and techniques for deadlifts, squats, and bench presses from our certified powerlifting coaches. Limited spots available!', '2026-04-13 19:28:00', '2026-04-28 19:28:00', '', 30),
(12, 'Gugugaga', '123', '2026-04-19 01:45:00', '2026-04-19 06:45:00', '', 30),
(13, 'we', 'eq', '2026-04-22 01:53:00', '2026-05-03 01:52:00', '', 30);

-- --------------------------------------------------------

--
-- Table structure for table `event_registrations`
--

CREATE TABLE `event_registrations` (
  `id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `registration_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `event_registrations`
--

INSERT INTO `event_registrations` (`id`, `event_id`, `member_id`, `registration_date`) VALUES
(1, 1, 4, '2026-03-25 19:40:35'),
(2, 2, 4, '2026-03-25 19:40:37'),
(3, 3, 4, '2026-03-25 19:40:38'),
(4, 1, 8, '2026-03-27 20:10:53'),
(5, 2, 8, '2026-03-27 20:10:57'),
(6, 2, 7, '2026-04-01 16:03:26'),
(9, 5, 9, '2026-04-18 18:10:22'),
(10, 12, 9, '2026-04-18 18:10:26'),
(13, 6, 9, '2026-04-18 18:10:31'),
(19, 12, 8, '2026-04-18 18:11:05'),
(22, 5, 8, '2026-04-18 18:11:09'),
(23, 6, 8, '2026-04-18 18:11:10'),
(35, 19, 8, '2026-04-18 18:47:55'),
(38, 6, 13, '2026-04-19 10:55:00');

-- --------------------------------------------------------

--
-- Table structure for table `faqs`
--

CREATE TABLE `faqs` (
  `id` int(11) NOT NULL,
  `question` varchar(255) NOT NULL,
  `answer` text NOT NULL,
  `display_order` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `faqs`
--

INSERT INTO `faqs` (`id`, `question`, `answer`, `display_order`) VALUES
(1, 'CAN I ACCESS ALL CLUBS WITH ONE MEMBERSHIP?', 'Yes! If you are an <span style=\"color:#8e44ad;\">ELITE</span> or <span style=\"color:#8e44ad;\">VIP</span> member, you get \"Access Granted\" to all GoGym locations across the country.', 1),
(2, 'HOW DO I CANCEL MY MEMBERSHIP?', 'You can cancel by visiting your home club and speaking with our staff 30 days before your next billing cycle.', 2);

-- --------------------------------------------------------

--
-- Table structure for table `instructors`
--

CREATE TABLE `instructors` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `specialty` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `instructors`
--

INSERT INTO `instructors` (`id`, `name`, `specialty`) VALUES
(1, 'Marcus', 'HIIT, Strength'),
(2, 'Elena', 'Yoga, Pilates'),
(3, 'Maria', 'Zumba, Dance'),
(4, 'Sarah', 'Strength'),
(5, 'David', 'Cardio'),
(8, 'MALAO', 'HIIT, 12s12s'),
(9, 'Test', 'Yoga');

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `id` int(11) NOT NULL,
  `payment_id` int(11) NOT NULL,
  `invoice_number` varchar(50) NOT NULL,
  `generated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `invoices`
--

INSERT INTO `invoices` (`id`, `payment_id`, `invoice_number`, `generated_at`) VALUES
(1, 1, 'INV-20260415-0001', '2026-04-15 21:07:47'),
(2, 2, 'INV-20260415-0002', '2026-04-15 21:56:22'),
(3, 3, 'INV-20260416-0003', '2026-04-15 22:04:10'),
(4, 4, 'INV-20260416-0004', '2026-04-15 22:04:11'),
(5, 5, 'INV-20260416-0005', '2026-04-15 22:04:13'),
(6, 6, 'INV-20260416-0006', '2026-04-15 22:04:15'),
(7, 7, 'INV-20260416-0007', '2026-04-15 22:08:14'),
(8, 8, 'INV-20260416-0008', '2026-04-15 22:08:19'),
(9, 9, 'INV-20260416-0009', '2026-04-15 22:55:55'),
(10, 10, 'INV-20260416-0010', '2026-04-15 22:56:11'),
(11, 11, 'INV-20260416-0011', '2026-04-15 23:08:10'),
(12, 12, 'INV-20260416-0012', '2026-04-15 23:08:25'),
(13, 13, 'INV-20260416-0013', '2026-04-15 23:16:42'),
(14, 14, 'INV-20260416-0014', '2026-04-15 23:24:59'),
(15, 15, 'INV-20260416-0015', '2026-04-15 23:25:49'),
(16, 16, 'INV-20260416-0016', '2026-04-15 23:32:51'),
(17, 17, 'INV-20260416-0017', '2026-04-15 23:58:39'),
(18, 18, 'INV-20260416-0018', '2026-04-16 00:16:46'),
(19, 19, 'INV-20260416-0019', '2026-04-16 00:16:52'),
(20, 20, 'INV-20260416-0020', '2026-04-16 00:19:35'),
(21, 21, 'INV-20260416-0021', '2026-04-16 05:53:03'),
(22, 22, 'INV-20260416-0022', '2026-04-16 05:54:24'),
(23, 23, 'INV-20260416-0023', '2026-04-16 05:55:41'),
(24, 24, 'INV-20260416-0024', '2026-04-16 06:29:23'),
(25, 25, 'INV-20260416-0025', '2026-04-16 06:32:19'),
(26, 26, 'INV-20260416-0026', '2026-04-16 06:33:12'),
(27, 27, 'INV-20260416-0027', '2026-04-16 06:45:23'),
(28, 28, 'INV-20260416-0028', '2026-04-16 06:56:58'),
(29, 29, 'INV-20260416-0029', '2026-04-16 07:29:38'),
(30, 30, 'INV-20260416-0030', '2026-04-16 08:19:38'),
(31, 31, 'INV-20260416-0031', '2026-04-16 08:26:34'),
(32, 32, 'INV-20260416-0032', '2026-04-16 08:46:54'),
(33, 33, 'INV-20260416-0033', '2026-04-16 09:00:30'),
(34, 34, 'INV-20260416-0034', '2026-04-16 09:59:22'),
(35, 35, 'INV-20260416-0035', '2026-04-16 10:14:54'),
(36, 36, 'INV-20260417-0036', '2026-04-16 18:09:29'),
(37, 37, 'INV-20260417-0037', '2026-04-16 18:10:00'),
(38, 38, 'INV-20260417-0038', '2026-04-16 18:11:06'),
(39, 39, 'INV-20260417-0039', '2026-04-16 18:22:15'),
(40, 40, 'INV-20260417-0040', '2026-04-16 18:47:34'),
(41, 41, 'INV-20260417-0041', '2026-04-16 19:06:27'),
(42, 42, 'INV-20260417-0042', '2026-04-16 19:11:17'),
(43, 43, 'INV-20260417-0043', '2026-04-16 19:19:19'),
(44, 44, 'INV-20260417-0044', '2026-04-17 00:18:19'),
(45, 45, 'INV-20260417-0045', '2026-04-17 00:18:40'),
(46, 46, 'INV-20260417-0046', '2026-04-17 00:19:45'),
(47, 47, 'INV-20260417-0047', '2026-04-17 00:20:21'),
(48, 48, 'INV-20260417-0048', '2026-04-17 00:27:02'),
(49, 49, 'INV-20260417-0049', '2026-04-17 01:39:19'),
(50, 50, 'INV-20260417-0050', '2026-04-17 01:52:44'),
(51, 51, 'INV-20260417-0051', '2026-04-17 02:02:52'),
(52, 52, 'INV-20260417-0052', '2026-04-17 03:44:36'),
(53, 53, 'INV-20260417-0053', '2026-04-17 03:44:54'),
(54, 54, 'INV-20260417-0054', '2026-04-17 03:46:31'),
(55, 55, 'INV-20260417-0055', '2026-04-17 08:08:45'),
(56, 56, 'INV-20260417-0056', '2026-04-17 08:32:57'),
(57, 57, 'INV-20260417-0057', '2026-04-17 09:26:29'),
(58, 58, 'INV-20260417-0058', '2026-04-17 09:49:11'),
(59, 59, 'INV-20260417-0059', '2026-04-17 09:53:38'),
(60, 60, 'INV-20260417-0060', '2026-04-17 09:58:43'),
(61, 61, 'INV-20260417-0061', '2026-04-17 10:05:57'),
(62, 62, 'INV-20260417-0062', '2026-04-17 10:15:28'),
(63, 63, 'INV-20260418-0063', '2026-04-17 19:57:54'),
(64, 64, 'INV-20260418-0064', '2026-04-17 19:58:42'),
(65, 65, 'INV-20260418-0065', '2026-04-17 20:17:19'),
(66, 66, 'INV-20260418-0066', '2026-04-18 14:21:28'),
(67, 67, 'INV-20260418-0067', '2026-04-18 14:22:57'),
(68, 68, 'INV-20260418-0068', '2026-04-18 14:51:27'),
(69, 69, 'INV-20260419-0069', '2026-04-19 10:49:26'),
(70, 70, 'INV-20260419-0070', '2026-04-19 10:52:20'),
(71, 71, 'INV-20260419-0071', '2026-04-19 10:54:30'),
(72, 72, 'INV-20260419-0072', '2026-04-19 10:54:52'),
(73, 73, 'INV-20260419-0073', '2026-04-19 10:55:24'),
(74, 74, 'INV-20260419-0074', '2026-04-19 10:57:53'),
(75, 75, 'INV-20260419-0075', '2026-04-19 11:01:49'),
(76, 76, 'INV-20260419-0076', '2026-04-19 11:03:33'),
(77, 77, 'INV-20260419-0077', '2026-04-19 11:04:59'),
(78, 78, 'INV-20260419-0078', '2026-04-19 11:07:10'),
(79, 79, 'INV-20260419-0079', '2026-04-19 11:10:48');

-- --------------------------------------------------------

--
-- Table structure for table `members`
--

CREATE TABLE `members` (
  `id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'member',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `phone_number` varchar(11) DEFAULT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `birthday` date DEFAULT NULL,
  `address` text DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `failed_login_attempts` int(11) DEFAULT 0,
  `lockout_time` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `members`
--

INSERT INTO `members` (`id`, `email`, `password`, `role`, `created_at`, `phone_number`, `gender`, `birthday`, `address`, `name`, `failed_login_attempts`, `lockout_time`) VALUES
(3, 'chinsc-wp22@student.tarc.edu.my', '$2y$10$mMrYMHo3R0U2hMmK2uz7BOhlgpIAVRzbVHKuCZZ8l36uQxmcqUvTe', 'member', '2026-03-18 12:06:28', '018-2750886', 'Female', '2026-03-01', '222', 'SZE CHING CHIN', 0, NULL),
(4, 'limjj-wp22@student.tarc.edu.my', '$2y$10$QqpF9sMD/Pk007o3C5F6iOYyLghaQ9zTyiOM.ebmh7YkcE5KFe9Iy', 'member', '2026-03-25 14:44:39', '0163482827', 'Male', '2004-10-30', 'ni baba jia', 'Jack Lim', 0, NULL),
(7, '1ggym@gmail.com', '$2y$10$QqpF9sMD/Pk007o3C5F6iOYyLghaQ9zTyiOM.ebmh7YkcE5KFe9Iy', 'member', '2026-03-27 18:45:48', '0111111111', 'Male', '2000-01-01', 'Test Address 1', 'One Month Tester', 0, NULL),
(8, '12ggym@gmail.com', '$2y$10$QqpF9sMD/Pk007o3C5F6iOYyLghaQ9zTyiOM.ebmh7YkcE5KFe9Iy', 'member', '2026-03-27 18:45:48', '0122222222', 'Female', '1995-12-12', 'Test Address 2', 'VIP Yearly Tester', 0, NULL),
(9, 'admin@gogym.com', '$2y$10$QqpF9sMD/Pk007o3C5F6iOYyLghaQ9zTyiOM.ebmh7YkcE5KFe9Iy', 'admin', '2026-03-29 17:46:59', '0100000000', NULL, NULL, NULL, 'System Administrator', 0, NULL),
(11, 'jiali4324@gmail.com', '$2y$10$z5bOeN3tFAXI1h4fpGVCiepd6EFxY.X8HjKdVsr9BoRrC/WhOGGAm', 'member', '2026-04-13 13:04:38', '01136761619', 'Male', '2004-09-19', 'hello my name is limjiali', 'LIM JIA LI', 0, NULL),
(12, '123@gogym.com', '$2y$10$PSD0mmz2atyl9v.sh5a2M.3uhgZThfhBSbTpx4RkrMlTGTBn55wHG', 'member', '2026-04-17 00:47:01', '01212121212', 'Male', '2002-11-11', 'asdaqdaasdsadasdasdasd', 'a', 0, NULL),
(13, '12gym@gmail.com', '$2y$10$Y91TEjkKbsN//mnAgqj24.IoZPwUkH4wxACdD.LmHlYRu29J9AVXm', 'member', '2026-04-19 10:53:56', '2827282728', 'Male', '2026-04-01', '1111111111111111111111111111111', '林颉', 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `memberships`
--

CREATE TABLE `memberships` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `plan_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `expiry_date` date NOT NULL,
  `status` enum('Active','Expired','Pending','Upcoming') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `memberships`
--

INSERT INTO `memberships` (`id`, `member_id`, `plan_id`, `start_date`, `expiry_date`, `status`, `created_at`) VALUES
(1, 7, 2, '2026-04-17', '2026-07-16', 'Active', '2026-04-16 18:09:29'),
(2, 7, 4, '2026-07-17', '2027-07-16', 'Active', '2026-04-16 18:10:00'),
(3, 7, 1, '2027-07-17', '2027-08-16', 'Active', '2026-04-16 18:11:06'),
(4, 12, 4, '2026-04-17', '2027-04-16', 'Pending', '2026-04-17 01:39:18'),
(5, 12, 4, '2026-04-17', '2027-04-16', 'Pending', '2026-04-17 01:39:44'),
(6, 12, 4, '2026-04-17', '2027-04-16', 'Pending', '2026-04-17 01:40:09'),
(7, 12, 4, '2026-04-17', '2027-04-16', 'Pending', '2026-04-17 01:40:28'),
(8, 12, 4, '2026-04-17', '2027-04-16', 'Pending', '2026-04-17 02:14:49'),
(9, 12, 4, '2026-04-17', '2027-04-16', 'Pending', '2026-04-17 02:16:58'),
(10, 12, 4, '2026-04-17', '2027-04-16', 'Pending', '2026-04-17 02:17:25'),
(11, 12, 4, '2026-04-17', '2027-04-16', 'Pending', '2026-04-17 03:42:06'),
(12, 12, 4, '2026-04-17', '2027-04-16', 'Active', '2026-04-17 03:44:36'),
(13, 12, 4, '2027-04-17', '2028-04-16', 'Active', '2026-04-17 03:44:54'),
(14, 7, 1, '2027-08-17', '2027-09-16', 'Active', '2026-04-17 03:46:31'),
(15, 8, 4, '2026-04-18', '2027-04-17', 'Active', '2026-04-17 20:17:19'),
(16, 8, 4, '2027-04-18', '2028-04-17', 'Active', '2026-04-19 10:52:20'),
(17, 13, 1, '2026-04-19', '2026-05-18', 'Active', '2026-04-19 10:54:30'),
(18, 13, 4, '2026-05-19', '2027-05-18', 'Active', '2026-04-19 10:54:52');

-- --------------------------------------------------------

--
-- Table structure for table `membership_plans`
--

CREATE TABLE `membership_plans` (
  `id` int(11) NOT NULL,
  `plan_name` varchar(50) DEFAULT NULL,
  `duration_months` int(11) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `membership_plans`
--

INSERT INTO `membership_plans` (`id`, `plan_name`, `duration_months`, `price`) VALUES
(1, '1 Month Basic', 1, 180.00),
(2, '3 Months Pro', 3, 490.00),
(3, '6 Months Elite', 6, 900.00),
(4, '12 Months VIP', 12, 1560.00);

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('Pending','Paid','Cancelled') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `shipping_status` varchar(50) DEFAULT 'Processing',
  `estimated_delivery` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `member_id`, `total_amount`, `status`, `created_at`, `shipping_status`, `estimated_delivery`) VALUES
(1, 7, 259.00, 'Pending', '2026-04-15 20:23:13', 'Delivered', '2026-04-10'),
(2, 7, 259.00, 'Pending', '2026-04-15 20:25:33', 'Delivered', '2026-04-10'),
(3, 7, 259.00, 'Paid', '2026-04-15 21:07:47', 'Delivered', '2026-04-10'),
(4, 7, 259.00, 'Paid', '2026-04-15 21:56:22', 'Delivered', '2026-04-10'),
(27, 7, 129.00, 'Paid', '2026-04-16 00:16:46', 'Delivered', '2026-04-10'),
(28, 7, 129.00, 'Paid', '2026-04-16 00:16:52', 'Delivered', '2026-04-10'),
(29, 7, 129.00, 'Paid', '2026-04-16 00:19:34', 'Delivered', '2026-04-10'),
(30, 7, 129.00, 'Paid', '2026-04-16 05:54:24', 'Delivered', '2026-04-10'),
(31, 7, 129.00, 'Paid', '2026-04-16 05:55:41', 'Delivered', '2026-04-10'),
(32, 7, 129.00, 'Paid', '2026-04-16 06:32:19', 'Delivered', '2026-04-10'),
(33, 7, 145.00, 'Paid', '2026-04-16 06:33:12', 'Delivered', '2026-04-10'),
(34, 7, 129.00, 'Paid', '2026-04-16 06:45:23', 'Delivered', '2026-04-10'),
(35, 7, 129.00, 'Paid', '2026-04-16 09:00:30', 'Delivered', '2026-04-10'),
(36, 7, 259.00, 'Paid', '2026-04-16 09:59:22', 'Delivered', '2026-04-10'),
(37, 4, 499.00, 'Paid', '2026-04-16 10:14:54', 'Delivered', '2026-04-10'),
(38, 7, 145.00, 'Paid', '2026-04-16 19:06:27', 'Delivered', '2026-04-10'),
(39, 7, 129.00, 'Paid', '2026-04-17 00:18:19', 'Delivered', '2026-04-10'),
(40, 7, 499.00, 'Paid', '2026-04-17 00:18:40', 'Delivered', '2026-04-10'),
(41, 7, 259.00, 'Paid', '2026-04-17 00:19:45', 'Delivered', '2026-04-10'),
(42, 7, 145.00, 'Paid', '2026-04-17 00:20:21', 'Delivered', '2026-04-10'),
(43, 7, 259.00, 'Paid', '2026-04-17 00:27:02', 'Delivered', '2026-04-10'),
(44, 12, 145.00, 'Paid', '2026-04-17 02:02:52', 'Delivered', '2026-04-10'),
(46, 11, 274.00, 'Paid', '2026-04-17 09:49:11', 'Processing', '2026-04-20'),
(48, 11, 644.00, 'Paid', '2026-04-17 09:58:43', 'Processing', '2026-04-20'),
(49, 11, 290.00, 'Paid', '2026-04-17 10:05:57', 'Processing', '2026-04-20'),
(50, 11, 160.00, 'Paid', '2026-04-17 10:15:28', 'Shipped', '2026-04-20'),
(51, 7, 447.00, 'Paid', '2026-04-17 19:58:42', 'Processing', '2026-04-21'),
(52, 11, 100.00, 'Paid', '2026-04-18 14:21:28', 'Delivered', '2026-04-21'),
(54, 11, 499.00, 'Paid', '2026-04-18 14:51:27', 'Shipped', '2026-04-21'),
(55, 8, 144.00, 'Paid', '2026-04-19 10:49:26', 'Delivered', '2026-04-22'),
(56, 13, 777.00, 'Paid', '2026-04-19 10:57:53', 'Shipped', '2026-04-22'),
(57, 8, 480.00, 'Paid', '2026-04-19 11:01:49', 'Shipped', '2026-04-22'),
(58, 8, 1500.00, 'Paid', '2026-04-19 11:03:33', 'Shipped', '2026-04-22'),
(59, 8, 5988.00, 'Paid', '2026-04-19 11:04:59', 'Shipped', '2026-04-22'),
(60, 8, 3300.00, 'Paid', '2026-04-19 11:07:10', 'Processing', '2026-04-22');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `quantity`, `price`) VALUES
(1, 46, 3, 1, 145.00),
(2, 46, 2, 1, 129.00),
(4, 48, 3, 1, 145.00),
(5, 48, 5, 1, 499.00),
(6, 49, 3, 2, 145.00),
(7, 50, 3, 1, 145.00),
(8, 51, 2, 2, 129.00),
(9, 51, 6, 1, 189.00),
(10, 52, 9, 1, 85.00),
(12, 54, 5, 1, 499.00),
(13, 55, 2, 1, 129.00),
(14, 56, 1, 3, 259.00),
(15, 57, 12, 10, 48.00),
(16, 58, 8, 20, 75.00),
(17, 59, 5, 12, 499.00),
(18, 60, 10, 20, 165.00);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `reference_type` enum('Membership','Training','Retail') NOT NULL,
  `reference_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('Pending','Completed','Failed','Refunded') DEFAULT 'Pending',
  `payment_method` varchar(50) DEFAULT NULL,
  `encrypted_token` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `member_id`, `reference_type`, `reference_id`, `amount`, `status`, `payment_method`, `encrypted_token`, `created_at`) VALUES
(1, 7, 'Retail', 3, 259.00, 'Completed', 'Credit Card', 'WHhMblhOUHJLWFhGbnM0WXZaUVgxMGY2enBRbnRaZXo0Rm85REw5L2VVcz06OotJcO08erC8VAtztcZEZJc=', '2026-04-15 21:07:47'),
(2, 7, 'Retail', 4, 259.00, 'Completed', 'Credit Card', 'SUs0NEhHVWdkZ2VaTWRNYjFXNzVIcWxGMThlejVDa1VvM3ZKOHZlM0pKTT06Om2x/MvP6epQQDJHjOO6lW8=', '2026-04-15 21:56:22'),
(3, 7, 'Membership', 1, 180.00, 'Completed', 'Credit Card', 'cCsyS1UxYzdpcFkwaHZja0NNSEZNRGx6ZGVENkhzeisvSVFZS1NLQ3R6dz06OtZT+BJfOJ75hyYiC4aGKNE=', '2026-04-15 22:04:10'),
(4, 7, 'Membership', 1, 180.00, 'Completed', 'Credit Card', 'KzFWaWJ3bE1ZajBjS3B3UktRYktIVHFELytIcW1MaWsrU3lac0JyWTA2bz06Om4b8LH10mNfkATtDykOC1s=', '2026-04-15 22:04:11'),
(5, 7, 'Membership', 1, 180.00, 'Completed', 'Credit Card', 'bmlESlRVam51V3RoNXZLS1V3OFpZUlhQTDFtZ0xBNlpYb1J5ZmpBbDk2cz06OgvE38KKuuQyfeRqCLsKPMQ=', '2026-04-15 22:04:13'),
(6, 7, 'Membership', 1, 180.00, 'Completed', 'Credit Card', 'N1lkM28xaWY3N0tUNk9GWTV2UGQ0bmxvNHZNTUNacW9yWWRBMTYzVGxqOD06OnuBxZyZwkPu0vJXeyj3+Ec=', '2026-04-15 22:04:15'),
(7, 7, 'Membership', 1, 180.00, 'Completed', 'Credit Card', 'OG1ETHoycldpdWROWkRqYkRkRHlwOXdJOCtNNXNLdEI3azNWUWRZTm1qST06OmWdyLfe+fzmLHNBkih4CDI=', '2026-04-15 22:08:14'),
(8, 7, 'Membership', 1, 180.00, 'Completed', 'Credit Card', 'cUZWNVhJakwyMWtRU3pGQi92UnNXMXc2WkYzODYwZGdHNkxVYURVNDlhVT06Oj1C/PUGYXhJ5ctMn5pI+vo=', '2026-04-15 22:08:19'),
(9, 7, 'Membership', 4, 1560.00, 'Completed', 'Credit Card', 'bzkyZkM2UkFGTDVpSlo0ZzhVYlZuQWVVaWFKSzcwYkdpOVNiR0ZmQVpNST06OjcTL+yGPZ+ZIp3mOCfGf3Q=', '2026-04-15 22:55:55'),
(10, 7, 'Membership', 4, 1560.00, 'Completed', 'Credit Card', 'M09RbFpPckpSL3J2Y2JWajFPQWlKNG5LMlh0OGR4dWZKZGV4NWpYeFJzYz06OpyFqo9n1ezNqYJiLNRtT2w=', '2026-04-15 22:56:11'),
(11, 7, 'Membership', 4, 1560.00, 'Completed', 'Credit Card', 'NmtoR3ZEQkx2dWpKL05yTnFJRnNIeHg4WEd6YzZuV2t1MTlianFHVE5Raz06OrcfazuIAQndjta7v5+WnAc=', '2026-04-15 23:08:10'),
(12, 7, 'Membership', 1, 180.00, 'Completed', 'Touch n Go eWallet', 'ODFQQ2t2VlZYQ1B6NHBQS0NxbkNqWUJncmozZDRmYkpJbTBNL3NjWXhyYz06OkQuiZzKlbeF+I8ipNfE5v0=', '2026-04-15 23:08:25'),
(13, 7, 'Membership', 1, 180.00, 'Completed', 'Credit Card', 'OVBXQ3BWaXlrQzJXbzFKMzBZeGQzdWZ2Rm44aFVZWDVwNUd3TG1nWThxZz06Omkg178yvLzk4+DVJt+zBRc=', '2026-04-15 23:16:42'),
(14, 7, 'Membership', 1, 180.00, 'Completed', 'Touch n Go eWallet', 'MnJQdzAvRWZlTElIZnlsUXd6cHlmcG9QY21FMGttbjl0Qk9TdXZiaWk1WT06OkmsmPfr78leW09J6b/ThrA=', '2026-04-15 23:24:59'),
(15, 7, 'Membership', 4, 1560.00, 'Completed', 'FPX Online Banking', 'YWx6WVJDV1pCaFBtUkhxWWI3RlY1ZWo5b2FuZVNTWWZ2bThTUDVxWnhIRT06Oq9cPSgVmvVqC3f0ZLdoSZg=', '2026-04-15 23:25:49'),
(16, 7, 'Membership', 4, 1560.00, 'Completed', 'Credit Card', 'RjlQMlkyRnpLRENZMGZ2cUdSK3pPd1ZidkxhOHZBdFc3eXhocjhKbXlsVT06OlaiYG9pIKgRVQ1xAftwtvg=', '2026-04-15 23:32:51'),
(17, 7, 'Membership', 4, 1560.00, 'Completed', 'Touch n Go eWallet', 'Y3BzNWszQStNVUtnRHRYeHJhYlRkZEhoa2YwL3o3dEMwVzhGT0FLeUNVWT06OhkLRwg9tKZpm9fOhxMa8JA=', '2026-04-15 23:58:39'),
(18, 7, 'Retail', 27, 129.00, 'Completed', 'Credit Card', 'MCtONm9zNzErMFBISHZxZWdMSk44OEE4a1lyeGE1QzlObERBYnpudVRQQT06OmwOngka3ke1b4z8WpXptGQ=', '2026-04-16 00:16:46'),
(19, 7, 'Retail', 28, 129.00, 'Completed', 'Credit Card', 'U2xsajBXT2VOTXlLZTBzNi9iWmJuOFcwamFDYXE2a0lTVThXM1pUaXNOcz06OnAhcx5GLqZBQEHLV//I94I=', '2026-04-16 00:16:52'),
(20, 7, 'Retail', 29, 129.00, 'Completed', 'Credit Card', 'WkltSXlrUjIxNjFiTDIyald3ZkE3MWlaaldwUFcwL3ZhV216a2xmMkVkYz06Otm8OHSZvcTiXPT2UGmN+8g=', '2026-04-16 00:19:35'),
(21, 7, 'Membership', 4, 1560.00, 'Completed', 'Credit Card', 'MWlBdE5sUSt4ejZtUGYvN1g1dFlUNUJxM1dKalNOTTBkVjhGamcyMCt0ND06OpQl/k9COmKecFRUgBKXNgQ=', '2026-04-16 05:53:03'),
(22, 7, 'Retail', 30, 129.00, 'Completed', 'Touch n Go eWallet', 'U3RJb3pvVU5KTHVjQUZwVkhzZzFLSmp6NUlGL1duUFA1bHBOTlNGRWs0Yz06OgO7MBcjFIQ0oXFXgf3vRYY=', '2026-04-16 05:54:24'),
(23, 7, 'Retail', 31, 129.00, 'Completed', 'FPX Online Banking', 'ajhkVlN0NGZKQUp6cHQwWGpha0YyTUt1OG93VWlaeEVDZTZxY3M3TTE1MD06Oqv62zOH1DVjijx9zIYHfSM=', '2026-04-16 05:55:41'),
(24, 7, 'Membership', 4, 1560.00, 'Completed', 'Credit Card', 'NFhOdW9yZ1ExOXRZYitiNTMxbG5rZ1hwdHZEZzFKTlJrQVNIZS8yUFRzVT06OvPvfvK6POk4jPSsqppDrBI=', '2026-04-16 06:29:23'),
(25, 7, 'Retail', 32, 129.00, 'Completed', 'Credit Card', 'aWlkRXVIeG10cGt4bWE5TTVoQWRmOURaRTVrQUpnTk9mNEdYZCtKSlhjZz06OttC0HL7UEVTWvjJSj9TWSQ=', '2026-04-16 06:32:19'),
(26, 7, 'Retail', 33, 145.00, 'Completed', 'Credit Card', 'b1EyUVVtMU4zbGd3QUloSDBlUFpiVVh2eFZXeHB6cVU2Z0hTSUV0c3ArYz06OvWklBBndtBuCR2be0i0nJk=', '2026-04-16 06:33:12'),
(27, 7, 'Retail', 34, 129.00, 'Completed', 'Credit Card', 'eDNPWkEzMmN5dWFhUGkzQmhoNWkzWS92OXBCbzhuMDNrSlEwOWhKT0pJaz06Oh9TeCCBVWn1g6LWb7u0Aac=', '2026-04-16 06:45:23'),
(28, 7, 'Training', 41, 150.00, 'Completed', 'Credit Card', 'NXg5cllFNk1tNU5ia3A0enN1VEpxYUFUNjhGMXZpUjFTeVY2VjVwbWFVMD06Og4P7fKbbxY+biygTSVOC6c=', '2026-04-16 06:56:58'),
(29, 7, 'Training', 42, 150.00, 'Completed', 'FPX Online Banking', 'bEsvbDEzczlEZERJSnp4UC9zZWR5TlNNU1Qya3pIaW9xOXZ1b1pSYk1qTT06OshAemJ0xVpRhoCsK1lQsCc=', '2026-04-16 07:29:38'),
(30, 7, 'Training', 43, 150.00, 'Completed', 'FPX Online Banking', 'c3hiblFmRjNEOERVWERiakZ4ZzBHWnU1UWozaXZqUUZvZy9QaHZCMWtMTT06Or9a3HSL8ad7Cpjb9/gY3fA=', '2026-04-16 08:19:38'),
(31, 7, 'Training', 44, 100.00, 'Completed', 'FPX Online Banking', 'OTltMVNtaFZGVnRWMkZ6Y1dzZHNaVW9BTEhsaVVoTlc3dFlTaHFiNm5LZz06OvCcOwa0zmKCIrwO/uRSohA=', '2026-04-16 08:26:34'),
(32, 7, 'Membership', 4, 1560.00, 'Completed', 'Touch n Go eWallet', 'L2s3TDNXT3V6VDdTbThiU2thQ0FnRlp4Q05vQ3M5UWp3eXo5R3dEZUtiST06Ot9+BIuPLmr8bLn8yK3ts14=', '2026-04-16 08:46:54'),
(33, 7, 'Retail', 35, 129.00, 'Completed', 'Touch n Go eWallet', 'K3VDUXY2WHNQQUo0SjJFSExkbEo2RDdra2x1bkc1aEpCOERyVWtaOXFzUT06Or0S9sXziefUQbjgK+OkiaU=', '2026-04-16 09:00:30'),
(34, 7, 'Retail', 36, 259.00, 'Completed', 'FPX Online Banking', 'WDBZUTlxS3VHY1FaUDJ4akFsSGtYbzdiai9GaFZGVWRpUVRHV2JwdnI5Yz06Ovo67ODdrm6+p1QnhnRm3Yk=', '2026-04-16 09:59:22'),
(35, 4, 'Retail', 37, 499.00, 'Completed', 'Credit Card', 'cy9sWXBaY085STBiYkJMWENYM2RONjdVc1Zab1RvRjBaRXZpanZhOUNkZz06OuHLS3EjGpH3+hqfAeaBCBE=', '2026-04-16 10:14:54'),
(36, 7, 'Membership', 2, 490.00, 'Completed', 'Touch n Go eWallet', 'bnpBTStLaGFwZ3FjTFFKM29pYVpsTy9MOTlONmh2WWc3ZGJzS09BM21PVT06OqwQCHSISyDlrGYU3TYfffs=', '2026-04-16 18:09:29'),
(37, 7, 'Membership', 4, 1560.00, 'Completed', 'Touch n Go eWallet', 'aVFOQzN0a3VuU1pNRUJvT1NHMnFjbWlGOHRLWEl0b3B6MEpmUUNtVi9TOD06OmPDwSYMTkI80WzPYvXjxgk=', '2026-04-16 18:10:00'),
(38, 7, 'Membership', 1, 180.00, 'Completed', 'Touch n Go eWallet', 'RkdNNCtrMXp3d0U5SzlNOVlFdXgyM2tNOUtyTCtpUTR3SzNHS0x1MnlzOD06Ol7uFs8LQKaFR8e0dX9Y+KI=', '2026-04-16 18:11:06'),
(39, 7, 'Training', 46, 100.00, 'Completed', 'Touch n Go eWallet', 'TThZamVFWTFQNk5obTRVRC8vTzROMFlVdTVGeFNxWE1OdkJIcjZqUUZlZz06OmuWOhVUO16oxq7DFpEBoHM=', '2026-04-16 18:22:15'),
(40, 7, 'Training', 47, 100.00, 'Completed', 'Touch n Go eWallet', 'T2IveG5JeUhSRzFDMlkvVThzYk5HTGpHSWdRWEJZaXp1R0g4ZWpNMkNsZz06OlrTl9n67LZicM2oP47oHuc=', '2026-04-16 18:47:34'),
(41, 7, 'Retail', 38, 145.00, 'Completed', 'Touch n Go eWallet', 'R044Tm8vM3k0bzBaM21UVERXV0U3OVVEcGE3UE9SU1JtY09Fb1FzUCszTT06OnsNfyAlP4ZOgkHoNQLH7zM=', '2026-04-16 19:06:27'),
(42, 7, 'Training', 48, 100.00, 'Completed', 'Touch n Go eWallet', 'dXphVFVIVXlES3ZLNVdYWkkva1JsVHpDT2kwV2Q0a09EU2FLWkxzYUhKdz06OlvVSsvNE/9iE5uYtGPfGdk=', '2026-04-16 19:11:17'),
(43, 7, 'Training', 49, 100.00, 'Completed', 'Touch n Go eWallet', 'M1NuVjg3MGVHY2R3L0FsbG1keXdZZzZiWjZqS2RlbHI4M3I2OXM3bTBnND06OqikSSr1C/M8nFULcOGwN7k=', '2026-04-16 19:19:19'),
(44, 7, 'Retail', 39, 129.00, 'Completed', 'Touch n Go eWallet', 'MnNkRnlScmV4d0tlV0NyN2hwdkM3VWVSSmZvOTZZbzBoSGxxUjdmSzhqdz06OrNNjzw3IWYvd8pIz/6+Azw=', '2026-04-17 00:18:19'),
(45, 7, 'Retail', 40, 499.00, 'Completed', 'FPX Online Banking', 'cEVHTFBIRUtuNmFmY3FFQks5Snppbm5IMWlGOWZkUmdTT0pQWERiNlMzdz06Ok2JKSGrJpt6EtAWSMmgX/Y=', '2026-04-17 00:18:40'),
(46, 7, 'Retail', 41, 259.00, 'Completed', 'Credit Card', 'NWw0TkltTHE4SjhwNncrTis1RTVTYnZEb2FVa1ZoMFhWVGxDUkVtZHhVOD06Oq9JOLDaUkfArdYQbv5UaEk=', '2026-04-17 00:19:45'),
(47, 7, 'Retail', 42, 145.00, 'Completed', 'Credit Card', 'R0xUK0xoQjhqTkZpSWM0T2NmZm9qRkN6d0cwNUdvVG1lcDRKbWwvdWlqbz06Ohw3QLRCJg9IAQDmcpAIokk=', '2026-04-17 00:20:21'),
(48, 7, 'Retail', 43, 259.00, 'Completed', 'Credit Card', 'bVA5M1MzeWFsMEFCa3lScFRsQlZmbkd2ZmZ4K2lBaVVJYm1WUHd5aURuaz06Op11jCPgbDNgzIHfjq1Ubus=', '2026-04-17 00:27:02'),
(49, 12, 'Membership', 4, 1560.00, 'Completed', 'FPX Online Banking', 'NjhSY2hFdkZGdENwRVFBWjRscHV3MHFOYXByM0RPOUFhd0J1Y1lwd1c2QT06Ora3vrdFnt7+pyMhiGdu/Eg=', '2026-04-17 01:39:19'),
(50, 7, 'Training', 50, 100.00, 'Completed', 'Credit Card', 'cGZjZHgrT21UcHExM0cvZ1NwZkdzczhGczB5ekJLK2VySndzTEVKeWZsWT06OhHGu8efJELlIO7WF0nuD24=', '2026-04-17 01:52:44'),
(51, 12, 'Retail', 44, 145.00, 'Completed', 'Touch n Go eWallet', 'cnB0emJ0R1YySUZGK1RzUjdpUkIrOTRmNkxXa25YVGVLSGZqZHdKMWkzND06OiZ4DgGrKLOzuYUDkJ+layE=', '2026-04-17 02:02:52'),
(52, 12, 'Membership', 12, 1560.00, 'Completed', 'Touch n Go eWallet', 'eTZySFNlelFMTDVIYmZ4T2NSbHIyMlJQVmFWY2tycVA0M1d6c3VKK2V4QT06OljqMaNP54C8kmJLpCXGP5c=', '2026-04-17 03:44:36'),
(53, 12, 'Membership', 13, 1560.00, 'Completed', 'Touch n Go eWallet', 'WGE2NE1IRmpBVnVlS3pQM3RIOXVqVW9LcVB6NWJUOCtBT1F3STk5U0J5WT06Oh8iPNyecbK69XexxmnD0Fo=', '2026-04-17 03:44:54'),
(54, 7, 'Membership', 14, 180.00, 'Completed', 'Credit Card', 'eHozWFY2V3U0RURtMGVucEhzbzdkaFprelZCRTVMazBqdmVvaGZ3bEFtND06OsYisdmIxDBA6rcHMqieZXU=', '2026-04-17 03:46:31'),
(55, 7, 'Training', 52, 100.00, 'Completed', 'FPX Online Banking', 'N2tXV3U4ZjUxalkzZGoxcVE2THF6bVB4UXk5cnhldVJTSUxEUVRRVGdwaz06OuMZoSNa5HuxojSZ6IjbywI=', '2026-04-17 08:08:45'),
(56, 7, 'Training', 53, 100.00, 'Completed', 'FPX Online Banking', 'V2dIWHU3eEZEb3NqQmxBNk5qci9NVlhrSjZiQmtaZElmMFlZbS9uNVl0RT06OgKMcxh+gFRitlXtDdrdOu4=', '2026-04-17 08:32:57'),
(57, 11, 'Retail', 45, 499.00, 'Completed', 'Touch n Go eWallet', 'MjhWOVltSEFPTmN1SmFOVC9Wb2xQTUhOTzkrRE5XdVgvQXAwTHRlekZUbz06On2KISOF3KFx2Mehcjvrg8I=', '2026-04-17 09:26:29'),
(58, 11, 'Retail', 46, 274.00, 'Completed', 'Touch n Go eWallet', 'dyszc0tJUWNlTjdQWExCeUU5a3FONnRNNUJZdmw1d3pyL0xWdlF1aUsvdz06OqKQVkNT/98sXG44LOY0ecg=', '2026-04-17 09:49:11'),
(59, 11, 'Retail', 47, 160.00, 'Completed', 'Touch n Go eWallet', 'MHJTS2NqajM1a1JJTmJwcnZlb2p3VHlXblI4N2RCQ0VibUVxbldsVXlrUT06OujEWXv6MA6QD6Ua6AiK2OI=', '2026-04-17 09:53:38'),
(60, 11, 'Retail', 48, 644.00, 'Completed', 'Touch n Go eWallet', 'NmgxOEd1aEpvS24zU0JobEk0TEJPSTk3RGM3Z29qaFpTajZmWUI0NVNwYz06OifP8yJQ6Yu7RIGSKPyhAPQ=', '2026-04-17 09:58:43'),
(61, 11, 'Retail', 49, 290.00, 'Completed', 'Touch n Go eWallet', 'Qy9pK3R5dU9Kd29UZ2RXd3NVSXYwbElFUitNVHVGOS9iNk1mNngzNE0zUT06Ot//jMXmKEYzC5lEAdswx4o=', '2026-04-17 10:05:57'),
(62, 11, 'Retail', 50, 160.00, 'Completed', 'Touch n Go eWallet', 'WXlKZWpFd3BpSHRMMDhNMDlMVnhaTm9oRkVIZldFMkJaekJ5QVFPR1ExRT06Ok3I3AKnyhOA3H3u5N5a7rs=', '2026-04-17 10:15:28'),
(63, 7, 'Training', 54, 100.00, 'Completed', 'Touch n Go eWallet', 'VURpUnBVZXlQVnVZcmduMndBVWptVE1lWUVWVWY0VnkvVmxGZ2pQbE9DND06OrDMzTeQq1LgKRkjBxjWSiI=', '2026-04-17 19:57:54'),
(64, 7, 'Retail', 51, 447.00, 'Completed', 'FPX Online Banking', 'RXZRd1pQMUpuYVZVRDMyQUhnZ2Y3NXVCZzltbUVxNndoV0VIZTEycFhiMD06OkcRoBY/0waZ6rvG96+gNv4=', '2026-04-17 19:58:42'),
(65, 8, 'Membership', 15, 1560.00, 'Completed', 'FPX Online Banking', 'bEJwTXEzZDZ3aE1YcUtDdm43cFFZemRNSldWSENTY3gzTkoremNQczVpQT06OtrjmgUaZWwE0bqf3luFnvM=', '2026-04-17 20:17:19'),
(66, 11, 'Retail', 52, 100.00, 'Completed', 'Touch n Go eWallet', 'S2UyREJTVlVjMitaNWlNM0sxWHo3SThvMUp2eWVkWnBWcFN4NHZQdWVrTT06Oo2VtUZ2r8zQ23QwwQsw1yE=', '2026-04-18 14:21:28'),
(67, 11, 'Retail', 53, 1036.00, 'Completed', 'Touch n Go eWallet', 'U3hpZlYycXA0RG1LbEwrZEE1NWlhTTRmcFhvYUFibk9tU0dJYmsyYmJxWT06OuGDyXWWGP62Fb2zu+KjXbg=', '2026-04-18 14:22:57'),
(68, 11, 'Retail', 54, 499.00, 'Completed', 'FPX Online Banking', 'RXhtZWtVd2R3R1ROWDBnSFllQlYvVnNYSS9vZHBJc0NZMlVIRjNIY1Z6bz06OhJJxqGiPLEdP3NlxQy43ZM=', '2026-04-18 14:51:27'),
(69, 8, 'Retail', 55, 144.00, 'Completed', 'FPX Online Banking', 'cFhmZmNBQXpKTDJHZ1JJbnd2RTBLSlRSU09SYmNTcWJ6RDd4S1pNUGpUcz06Orcg1eW4oTy331rDP6Z6loQ=', '2026-04-19 10:49:26'),
(70, 8, 'Membership', 16, 1560.00, 'Completed', 'FPX Online Banking', 'L2FIYmYzMy93Yis3WmxNSyswN3c4M2pHcHk2VHp4VWlYRCtnWnlpVGFSUT06Oq/58iH/w0MuK/HSwvh2m1M=', '2026-04-19 10:52:20'),
(71, 13, 'Membership', 17, 180.00, 'Completed', 'Credit Card', 'TkI3ekNseFZPM0cvUkZGSHl0WlFXdkdpbTUvT1l1UndDSms4d0haVCtSTT06OrQ09F0Ag24xoHmAw6dnm9A=', '2026-04-19 10:54:30'),
(72, 13, 'Membership', 18, 1560.00, 'Completed', 'FPX Online Banking', 'M04yZ3hOekhxbXVGdnZ3SnhIa0NodHFEMjR1L1gzK1I2Z0JJRmRhUlNwRT06Om6ymeVW7eHZXE1N3rwT2J4=', '2026-04-19 10:54:52'),
(73, 13, 'Training', 57, 100.00, 'Completed', 'FPX Online Banking', 'aHN2eWRrMXZtYlFpWGhNOHF5M2xkUGFYekVxdks0bWlURHhyTG9DUFlnVT06OmD/deP91F0bqM64PzDnfp0=', '2026-04-19 10:55:24'),
(74, 13, 'Retail', 56, 777.00, 'Completed', 'Credit Card', 'dG9hNXY2eGptSFFxWjVMOHUyMkM4ZlMyejZwU2M4OVJrbWJXV1BXR1hkUT06OrWBVf1zEtNWA7fL63oHXjU=', '2026-04-19 10:57:53'),
(75, 8, 'Retail', 57, 480.00, 'Completed', 'FPX Online Banking', 'R1JQUTVob3pUR1BVaWxGeUdSY3FQTEZCTm1JQ3U2V2dDcXpJZjZDTEZlQT06OnOd0JczUuGB5ln+rxKXQ00=', '2026-04-19 11:01:49'),
(76, 8, 'Retail', 58, 1500.00, 'Completed', 'FPX Online Banking', 'QjVFanN4UHVjK3Y2ZFk5UUJNQUE2eEtyREY2WW5kRUFMSkdPd0Z2cTYvaz06Oi+FZlVKgkiKAV+hKtfwJw8=', '2026-04-19 11:03:33'),
(77, 8, 'Retail', 59, 5988.00, 'Completed', 'FPX Online Banking', 'YnFwd1E5SlpFNGh3UXFrYm5BM0JXRmt3WHg4UUVzbGhCL2ZxdnU5eWMrUT06OsjEjT+TqtNZeEeGXRUgnhE=', '2026-04-19 11:04:59'),
(78, 8, 'Retail', 60, 3300.00, 'Completed', 'Credit Card', 'eUZVUjVKZDdtMGRYNVZ5N2MyN0w1eGFLNFh0dE8xSnY3K2dvS0t3L1NrRT06OmRxvA12uHoJgqH+N2ILbug=', '2026-04-19 11:07:10'),
(79, 7, 'Training', 58, 100.00, 'Completed', 'FPX Online Banking', 'WHFpaE42TlRvci92citWWHJIdnJUSWpLZ3YvYXRDenBHYjBkalZhS2h4RT06Om8X7OUjkbzaclsDUV9/waI=', '2026-04-19 11:10:48');

-- --------------------------------------------------------

--
-- Table structure for table `personal_training_sessions`
--

CREATE TABLE `personal_training_sessions` (
  `id` int(11) NOT NULL,
  `instructor_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `session_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `session_status` enum('Scheduled','Completed','Cancelled','Pending Cancellation','Pending Payment') DEFAULT 'Scheduled',
  `payment_status` enum('Pending','Paid','Refunded') DEFAULT 'Pending',
  `booking_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `personal_training_sessions`
--

INSERT INTO `personal_training_sessions` (`id`, `instructor_id`, `member_id`, `session_date`, `start_time`, `end_time`, `session_status`, `payment_status`, `booking_time`, `created_at`) VALUES
(33, 5, 8, '2026-04-13', '07:00:00', '08:00:00', 'Cancelled', 'Paid', '2026-04-12 17:55:35', '2026-04-12 17:55:35'),
(34, 5, 7, '2026-04-13', '08:00:00', '09:00:00', 'Scheduled', 'Paid', '2026-04-12 17:56:18', '2026-04-12 17:56:18'),
(35, 1, 8, '2026-04-29', '14:00:00', '15:00:00', 'Scheduled', 'Paid', '2026-04-13 10:21:48', '2026-04-13 10:21:48'),
(36, 5, 8, '2026-04-15', '18:00:00', '19:00:00', 'Scheduled', 'Paid', '2026-04-13 10:21:59', '2026-04-13 10:21:59'),
(37, 5, 8, '2026-04-15', '15:00:00', '16:00:00', 'Scheduled', 'Paid', '2026-04-13 10:23:28', '2026-04-13 10:23:28'),
(38, 5, 7, '2026-04-20', '07:00:00', '08:00:00', 'Pending Payment', 'Pending', '2026-04-16 05:55:57', '2026-04-16 05:55:57'),
(39, 5, 7, '2026-04-22', '17:00:00', '18:00:00', 'Pending Cancellation', 'Paid', '2026-04-16 06:29:42', '2026-04-16 06:29:42'),
(40, 2, 7, '2026-04-20', '15:00:00', '16:00:00', 'Pending Payment', 'Pending', '2026-04-16 06:37:47', '2026-04-16 06:37:47'),
(41, 5, 7, '2026-04-20', '15:00:00', '16:00:00', 'Pending Cancellation', 'Paid', '2026-04-16 06:46:08', '2026-04-16 06:46:08'),
(42, 5, 7, '2026-04-20', '16:00:00', '17:00:00', 'Pending Cancellation', 'Paid', '2026-04-16 07:27:51', '2026-04-16 07:27:51'),
(43, 5, 7, '2026-04-20', '17:00:00', '18:00:00', 'Pending Payment', 'Pending', '2026-04-16 08:19:19', '2026-04-16 08:19:19'),
(44, 2, 7, '2026-04-20', '11:00:00', '12:00:00', 'Pending Cancellation', 'Paid', '2026-04-16 08:26:06', '2026-04-16 08:26:06'),
(45, 2, 7, '2026-04-20', '13:00:00', '14:00:00', 'Pending Payment', 'Pending', '2026-04-16 08:28:52', '2026-04-16 08:28:52'),
(46, 5, 7, '2026-04-27', '17:00:00', '18:00:00', 'Scheduled', 'Paid', '2026-04-16 18:16:23', '2026-04-16 18:16:23'),
(47, 2, 7, '2026-05-04', '15:00:00', '16:00:00', 'Scheduled', 'Paid', '2026-04-16 18:47:12', '2026-04-16 18:47:12'),
(48, 2, 7, '2026-04-27', '16:00:00', '17:00:00', 'Scheduled', 'Paid', '2026-04-16 19:11:08', '2026-04-16 19:11:08'),
(49, 2, 7, '2026-04-20', '17:00:00', '18:00:00', 'Pending Cancellation', 'Paid', '2026-04-16 19:19:05', '2026-04-16 19:19:05'),
(50, 5, 7, '2026-04-20', '14:00:00', '15:00:00', 'Pending Payment', 'Paid', '2026-04-17 01:52:08', '2026-04-17 01:52:08'),
(51, 2, 7, '2026-04-20', '09:00:00', '10:00:00', 'Pending Payment', 'Pending', '2026-04-17 01:53:17', '2026-04-17 01:53:17'),
(52, 2, 7, '2026-04-20', '08:00:00', '09:00:00', 'Pending Payment', 'Paid', '2026-04-17 08:08:29', '2026-04-17 08:08:29'),
(53, 2, 7, '2026-04-20', '12:00:00', '13:00:00', 'Scheduled', 'Paid', '2026-04-17 08:32:42', '2026-04-17 08:32:42'),
(54, 5, 7, '2026-04-29', '17:00:00', '18:00:00', 'Scheduled', 'Paid', '2026-04-17 19:57:36', '2026-04-17 19:57:36'),
(55, 5, 8, '2026-04-29', '08:00:00', '09:00:00', 'Scheduled', 'Paid', '2026-04-17 20:18:27', '2026-04-17 20:18:27'),
(56, 5, 8, '2026-04-29', '13:00:00', '14:00:00', 'Scheduled', 'Paid', '2026-04-17 20:18:58', '2026-04-17 20:18:58'),
(57, 5, 13, '2026-04-29', '09:00:00', '10:00:00', 'Cancelled', 'Refunded', '2026-04-19 10:55:14', '2026-04-19 10:55:14'),
(58, 5, 7, '2026-04-29', '09:00:00', '10:00:00', 'Scheduled', 'Paid', '2026-04-19 11:10:32', '2026-04-19 11:10:32');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `product_type` varchar(50) NOT NULL DEFAULT 'physical',
  `stock_quantity` int(11) NOT NULL,
  `image_url` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `gallery_images` text DEFAULT NULL,
  `status` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `price`, `product_type`, `stock_quantity`, `image_url`, `description`, `gallery_images`, `status`) VALUES
(1, 'Premium Whey Isolate', 259.00, 'physical', 50, 'https://www.sporter.com/media/catalog/product/1/1/118597-new-7.jpg', 'High-quality premium whey protein isolate designed for ultra-fast absorption, muscle recovery, and lean muscle growth. Contains 25g of pure protein per serving with zero added sugar.', 'https://shop.biotechusa.com/cdn/shop/files/IWZ_vanilla_600x600_1816g.png?v=1764769382,https://drmohammedmahmoud.com/cdn/shop/files/removal.ai__tmp-646a52ad418bc.png?v=1686073230', 1),
(2, 'Creatine Monohydrate', 129.00, 'physical', 40, 'https://www.sporter.com/media/catalog/product/1/0/100214-new.jpg', '100% pure micronized creatine monohydrate. Proven to increase physical performance, strength, and power during successive bursts of short-term, high-intensity exercise.', 'https://famousnutrition.com/cdn/shop/files/Front-FamousNutrition-Creatine-Unflavoured.webp?v=1729650234&width=2000,https://www.sixstarpro.com/cdn/shop/files/ss-100-creatine-unflavored.jpg?v=1767820698', 1),
(3, 'Pre-Workout Energy Mix', 145.00, 'physical', 35, 'https://m.media-amazon.com/images/I/71-fztDcjJL._AC_UF1000,1000_QL80_.jpg', 'An explosive pre-workout formulated to deliver intense energy, laser focus, and skin-tearing pumps. Features a clinical dose of Caffeine and Beta-Alanine.', 'https://m.media-amazon.com/images/I/71c4R1I0QfL.jpg,https://img3.hkrtcdn.com/20766/prd_2076512-bGREEN-PreWorkout-Energy-Mix-by-MuscleBlaze-0.55-lb-Raspberry-Lemon_o.jpg', 1),
(4, 'Stainless Steel Shaker', 55.00, 'physical', 100, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcS9TrY0IkWi2sHZKdmM6bACv0fD684tZHqcCg&s', 'Durable 700ml stainless steel shaker bottle. Features a leak-proof lid and a built-in wire whisk for perfectly smooth protein shakes every time. Odor-resistant and BPA-free.', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQKOB1_M1BhH7xZoc6VntaamNWCgz0X60I-HQ&s,https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTJn4QZ-Vi58xL58c8usYoCCmS1nVgqU1vrMw&s', 1),
(5, 'Professional Hex Dumbbells', 499.00, 'physical', 12, 'https://images.unsplash.com/photo-1638536532686-d610adfc8e5c?q=80&w=800&auto=format&fit=crop', 'Heavy-duty professional hex dumbbells. Ergonomic knurled steel handles provide a secure grip, while the premium rubber coating protects your floors and reduces noise.', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQ4_RUiNSv06yQjUohLCaw9oBJ8Q8YsQsl5Kg&s,https://www.cockatooindia.com/cdn/shop/files/hex.jpg?v=1758274582', 1),
(6, 'Cast Iron Kettlebell', 189.00, 'physical', 25, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT2EFDZpgGWZ601wUcG5rrFeQ6ZgEvQlRZs0w&s', 'Solid cast iron kettlebell with a protective powder-coated finish. Designed with a wide, flat base and a comfortable handle for swings, snatches, and goblet squats.', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSsRK4w4AUeWmLB713241nfrOtf18BYsjsDmA&s,https://tfpfitness.com.au/cdn/shop/products/CastironKettlebells.png?v=1640524843', 1),
(7, 'High-Density Yoga Mat', 135.00, 'physical', 30, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRkpgd-LnD4UatOU0bGhR7O9bHhUlDgd3-iGw&s', 'Extra-thick, high-density yoga mat. Provides excellent cushioning for your joints during floor exercises. Features a textured, non-slip surface for superior traction.', 'https://img2.tradewheel.com/uploads/images/products/2/0/0419226001682742568-23fitgear-high-densi-300-.jpeg.webp,https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTY8ytdEtSob2QpZ_SuliPZbpj_G80FZxR3-Q&s', 1),
(8, 'Resistance Bands Set', 75.00, 'physical', 60, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRFVn0MR23AQTMv8r9rUmHRkFbI3rnDkZ_PMg&s', 'Complete set of 5 premium latex resistance bands with varying tension levels. Perfect for home workouts, physical therapy, stretching, and strength training.', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcR2du5kHOX8uc-_lSss8G_bp7PK6Af-SH4_pw&ss,https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT0vV4VVYdPHrUyZCzuVa1Q0hyeKfn0cjNAGw&s', 1),
(9, 'Deep Tissue Foam Roller', 85.00, 'physical', 45, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT5_xPVEay-MQ0sxdK4iAioEWEkMLySrnUq-Q&s', 'High-density EVA deep tissue foam roller. Engineered to massage tight muscles, relieve soreness, and improve flexibility and blood circulation before or after workouts.', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQTrEsNmNYf1Qmg90OmxJTONUxD-92zaRN_cg&s,https://i.ebayimg.com/images/g/CdIAAOSww~Rj~M8R/s-l1200.jpg', 1),
(10, 'Leather Lifting Belt', 165.00, 'physical', 20, 'https://images.unsplash.com/photo-1620188467120-5042ed1eb5da?q=80&w=800&auto=format&fit=crop', 'Genuine leather weightlifting belt. Designed to contour to your body, providing essential core stability and lower back support during heavy deadlifts and squats.', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT_cc-z_wPgNSidk1PcmqpYslWR2MgtrShR3Q&s,https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRhOQfMuRB0d1w5cHn5qjkYe4wdgS7Dr5SSTA&s', 1),
(11, 'Adjustable Weight Bench', 320.00, 'physical', 15, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQkFTcwsJE9LAHp3ih2FFawy_nglWBby_JDiA&s', 'Versatile and heavy-duty adjustable weight bench. Features multiple incline, decline, and flat positions to target various muscle groups. Built with high-density foam padding for maximum comfort.', 'https://ak1.ostkcdn.com/images/products/is/images/direct/27826534c8a05955bfaa6aed987187dbe687dc0a/Adjustable-Weight-Bench-350lbs-4-in-1-Foldable-Workout-Bench-Set-with-Barbell-Rack-%26-Leg-Developer-Preacher-Curl-Rack.jpg?impolicy=medium,https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcR7H3tIajORReBypXl1U2sJwd-g9_T-aLhYxQ&s', 1),
(12, 'Anti-Burst Yoga Ball', 48.00, 'physical', 10, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSfcBoQQHxwSi0vS_c8UPMUpP9T1WtR5wbf2g&s', 'Professional-grade anti-burst yoga ball. Perfect for improving core strength, balance, and flexibility. Includes a quick-inflation pump and can safely support up to 300kg of static weight.', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSLwbCO2yWriK46aPoEncknxYcBeBIiKEq8Fw&s,https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSn1gJDryBbFEjKeUysAfX8AatmGTQCyxht4A&s', 1);

-- --------------------------------------------------------

--
-- Table structure for table `profiles`
--

CREATE TABLE `profiles` (
  `id` int(11) NOT NULL,
  `member_id` int(11) DEFAULT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `emergency_contact` varchar(100) DEFAULT NULL,
  `fitness_goals` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `trainer_availability`
--

CREATE TABLE `trainer_availability` (
  `id` int(11) NOT NULL,
  `instructor_id` int(11) NOT NULL,
  `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `trainer_availability`
--

INSERT INTO `trainer_availability` (`id`, `instructor_id`, `day_of_week`, `start_time`, `end_time`) VALUES
(1, 1, 'Monday', '09:00:00', '17:00:00'),
(2, 1, 'Wednesday', '09:00:00', '17:00:00'),
(12, 5, 'Monday', '07:00:00', '19:00:00'),
(15, 5, 'Wednesday', '07:00:00', '19:00:00'),
(16, 2, 'Monday', '07:00:00', '19:00:00');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `class_bookings`
--
ALTER TABLE `class_bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_date_booking` (`schedule_id`,`member_id`,`class_date`),
  ADD KEY `member_id` (`member_id`);

--
-- Indexes for table `class_schedules`
--
ALTER TABLE `class_schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `fk_class_instructor` (`instructor_id`);

--
-- Indexes for table `class_waitlist`
--
ALTER TABLE `class_waitlist`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_waitlist` (`schedule_id`,`member_id`,`class_date`);

--
-- Indexes for table `clubs`
--
ALTER TABLE `clubs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `event_registrations`
--
ALTER TABLE `event_registrations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `event_id` (`event_id`,`member_id`);

--
-- Indexes for table `faqs`
--
ALTER TABLE `faqs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `instructors`
--
ALTER TABLE `instructors`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_number` (`invoice_number`),
  ADD KEY `payment_id` (`payment_id`);

--
-- Indexes for table `members`
--
ALTER TABLE `members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `memberships`
--
ALTER TABLE `memberships`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_member_id` (`member_id`);

--
-- Indexes for table `membership_plans`
--
ALTER TABLE `membership_plans`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `member_id` (`member_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `member_id` (`member_id`);

--
-- Indexes for table `personal_training_sessions`
--
ALTER TABLE `personal_training_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `instructor_id` (`instructor_id`),
  ADD KEY `member_id` (`member_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `profiles`
--
ALTER TABLE `profiles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `member_id` (`member_id`);

--
-- Indexes for table `trainer_availability`
--
ALTER TABLE `trainer_availability`
  ADD PRIMARY KEY (`id`),
  ADD KEY `instructor_id` (`instructor_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `classes`
--
ALTER TABLE `classes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `class_bookings`
--
ALTER TABLE `class_bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `class_schedules`
--
ALTER TABLE `class_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=78;

--
-- AUTO_INCREMENT for table `class_waitlist`
--
ALTER TABLE `class_waitlist`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `clubs`
--
ALTER TABLE `clubs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `event_registrations`
--
ALTER TABLE `event_registrations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `faqs`
--
ALTER TABLE `faqs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `instructors`
--
ALTER TABLE `instructors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=80;

--
-- AUTO_INCREMENT for table `members`
--
ALTER TABLE `members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `memberships`
--
ALTER TABLE `memberships`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `membership_plans`
--
ALTER TABLE `membership_plans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=61;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=80;

--
-- AUTO_INCREMENT for table `personal_training_sessions`
--
ALTER TABLE `personal_training_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=59;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `profiles`
--
ALTER TABLE `profiles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `trainer_availability`
--
ALTER TABLE `trainer_availability`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `class_bookings`
--
ALTER TABLE `class_bookings`
  ADD CONSTRAINT `class_bookings_ibfk_1` FOREIGN KEY (`schedule_id`) REFERENCES `class_schedules` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `class_bookings_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `class_schedules`
--
ALTER TABLE `class_schedules`
  ADD CONSTRAINT `class_schedules_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_class_instructor` FOREIGN KEY (`instructor_id`) REFERENCES `instructors` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `invoices`
--
ALTER TABLE `invoices`
  ADD CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `personal_training_sessions`
--
ALTER TABLE `personal_training_sessions`
  ADD CONSTRAINT `personal_training_sessions_ibfk_1` FOREIGN KEY (`instructor_id`) REFERENCES `instructors` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `personal_training_sessions_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `profiles`
--
ALTER TABLE `profiles`
  ADD CONSTRAINT `profiles_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `trainer_availability`
--
ALTER TABLE `trainer_availability`
  ADD CONSTRAINT `trainer_availability_ibfk_1` FOREIGN KEY (`instructor_id`) REFERENCES `instructors` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
