-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 29, 2026 at 01:42 PM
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
-- Database: `peso_balayan`
--

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `content` text NOT NULL,
  `author_id` int(10) UNSIGNED DEFAULT NULL,
  `is_published` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`id`, `title`, `content`, `author_id`, `is_published`, `created_at`) VALUES
(1, 'Job Fair 2025 – Balayan', 'A job fair will be held at Balayan Municipal Hall. All registered applicants are encouraged to attend.', NULL, 1, '2026-04-16 15:00:20'),
(3, 'Celebrating 90th Anniversary', 'Hello, Balayalenos! tara at sabay-sabay nating i-celebrate ang ika-90th anniversary ng BGC', 1, 1, '2026-04-16 17:34:23'),
(4, 'PESO Registration Drive', 'All unemployed residents of Balayan are invited to register at the PESO office for free employment assistance.', 1, 1, '2026-04-17 03:05:16');

-- --------------------------------------------------------

--
-- Table structure for table `applicants`
--

CREATE TABLE `applicants` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` varchar(300) DEFAULT NULL,
  `municipality` varchar(100) DEFAULT NULL,
  `education_level` enum('Elementary','High School','Vocational/Tech','College Level','Bachelor Degree','Master Degree','Doctorate') NOT NULL,
  `course` varchar(150) DEFAULT NULL,
  `skills` text DEFAULT NULL,
  `experience_yrs` tinyint(3) UNSIGNED DEFAULT 0,
  `is_employed` tinyint(1) DEFAULT 0,
  `registered_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `cv_path` varchar(255) DEFAULT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `applicants`
--

INSERT INTO `applicants` (`id`, `full_name`, `email`, `phone`, `address`, `municipality`, `education_level`, `course`, `skills`, `experience_yrs`, `is_employed`, `registered_at`, `cv_path`, `create_at`) VALUES
(53, 'Aldwin John Cabanes', 'aldwnjohncabanes@gmail.com', '09616516583', 'Bilaran, Nasugbu, Batangas', 'Balayan, Batangas', 'Bachelor Degree', 'BS Computer Science', 'Graphic designer,  Programming,  Excel', 1, 0, '2026-04-29 10:39:32', NULL, '2026-04-29 10:39:32');

-- --------------------------------------------------------

--
-- Table structure for table `applicants_feedback`
--

CREATE TABLE `applicants_feedback` (
  `id` int(10) UNSIGNED NOT NULL,
  `referral_id` int(10) UNSIGNED NOT NULL,
  `token` varchar(128) NOT NULL,
  `type` enum('referred','declined','hired','match','profile') NOT NULL DEFAULT 'referred',
  `response` text DEFAULT NULL,
  `responded_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `action` varchar(300) NOT NULL,
  `module` varchar(100) DEFAULT NULL,
  `ip_address` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `module`, `ip_address`, `created_at`) VALUES
(478, 1, 'User logged in successfully', 'Auth', '::1', '2026-04-22 10:56:12'),
(479, 1, 'User logged out', 'Auth', '::1', '2026-04-22 10:58:20'),
(480, 1, 'User logged in successfully', 'Auth', '::1', '2026-04-22 11:05:47'),
(481, 1, 'Toggled active status for user ID 23', 'User Management', '::1', '2026-04-22 11:06:22'),
(482, 1, 'Deleted user account ID 23', 'User Management', '::1', '2026-04-22 11:06:27'),
(483, 1, 'User logged out', 'Auth', '::1', '2026-04-22 11:09:01'),
(484, 1, 'User logged in successfully', 'Auth', '::1', '2026-04-23 09:50:36'),
(485, 1, 'Added applicant: Aj Cabanes', 'Applicants', '::1', '2026-04-23 09:51:20'),
(486, 1, 'User logged in successfully', 'Auth', '::1', '2026-04-24 04:13:50'),
(487, 1, 'Deleted user account ID 24', 'User Management', '::1', '2026-04-24 04:15:32'),
(488, NULL, 'User logged in successfully', 'Auth', '::1', '2026-04-24 04:29:59'),
(489, 1, 'User logged in successfully', 'Auth', '::1', '2026-04-27 14:43:53'),
(490, 1, 'Matching engine run — 0 high matches found, 0 emails sent', 'Matching', '::1', '2026-04-27 15:22:20'),
(491, 1, 'Added applicant: Arlyn Dimayuga', 'Applicants', '::1', '2026-04-27 15:25:10'),
(492, 1, 'Deleted applicant ID 27', 'Applicants Registry', '::1', '2026-04-27 15:25:29'),
(493, 1, 'Added applicant: Dwinie', 'Applicants', '::1', '2026-04-27 15:27:17'),
(494, 1, 'User logged in successfully', 'Auth', '::1', '2026-04-28 04:24:37'),
(495, 1, 'User logged in successfully', 'Auth', '::1', '2026-04-28 05:39:13'),
(496, 1, 'Matching engine run — 0 high matches found, 0 emails sent', 'Matching', '::1', '2026-04-28 05:39:22'),
(497, 1, 'Added applicant: Nyx', 'Applicants', '::1', '2026-04-28 05:42:55'),
(498, 1, 'Deleted applicant ID 28', 'Applicants Registry', '::1', '2026-04-28 05:43:02'),
(499, 1, 'Added applicant: Dwinie', 'Applicants', '::1', '2026-04-28 05:44:27'),
(500, 1, 'Matching engine run — 0 high matches found, 0 emails sent', 'Matching', '::1', '2026-04-28 05:44:32'),
(501, 1, 'Referral ID 20 status updated to hired', 'Matching', '::1', '2026-04-28 05:46:20'),
(502, 1, 'Referral ID 21 status updated to hired', 'Matching', '::1', '2026-04-28 06:15:27'),
(503, 1, 'Referral ID 22 status updated to declined', 'Matching', '::1', '2026-04-28 06:15:57'),
(504, 1, 'Decline notification sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-28 06:28:56'),
(505, 1, 'Referral ID 22 status updated to declined', 'Matching', '::1', '2026-04-28 06:28:56'),
(506, 1, 'Hired email sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-28 06:29:09'),
(507, 1, 'Referral ID 23 status updated to hired', 'Matching', '::1', '2026-04-28 06:29:09'),
(508, 1, 'Decline notification sent to aldwnjohncabanes@gmail.com', 'Matching', '::1', '2026-04-28 06:29:46'),
(509, 1, 'Referral ID 19 status updated to declined', 'Matching', '::1', '2026-04-28 06:29:46'),
(510, 1, 'Deleted applicant ID 26', 'Applicants Registry', '::1', '2026-04-28 06:34:19'),
(511, 1, 'Added applicant: Mariztella Andrea Arellano', 'Applicants', '::1', '2026-04-28 06:36:09'),
(512, 1, 'Hired email sent to mariztellaarellano@gmail.com', 'Matching', '::1', '2026-04-28 07:02:11'),
(513, 1, 'Referral ID 24 status updated to hired', 'Matching', '::1', '2026-04-28 07:02:11'),
(514, 1, 'Added applicant: Ryan Ramirez', 'Applicants', '::1', '2026-04-28 07:05:36'),
(515, 1, 'Added applicant: Ryan Ramirez', 'Applicants', '::1', '2026-04-28 07:17:44'),
(516, 1, 'Added applicant: Hasima Manding', 'Applicants', '::1', '2026-04-28 07:18:55'),
(517, 1, 'Added applicant: Kevin Krause', 'Applicants', '::1', '2026-04-28 07:20:27'),
(518, 1, 'Added applicant: Nina Shanelle Pinarubia', 'Applicants', '::1', '2026-04-28 07:22:29'),
(519, 1, 'Hired email sent to inyasyanel15@gmail.com', 'Matching', '::1', '2026-04-28 07:23:01'),
(520, 1, 'Referral ID 41 status updated to hired', 'Matching', '::1', '2026-04-28 07:23:01'),
(521, 1, 'Decline notification sent to kebingeroloa@gmail.com', 'Matching', '::1', '2026-04-28 07:23:32'),
(522, 1, 'Referral ID 36 status updated to declined', 'Matching', '::1', '2026-04-28 07:23:32'),
(523, 1, 'Referred notification sent to qdidato@gmail.com', 'Matching', '::1', '2026-04-28 07:24:14'),
(524, 1, 'Referral ID 31 status updated to referred', 'Matching', '::1', '2026-04-28 07:24:14'),
(525, 1, 'Hired email sent to ramirezryanjerome12@gmail.com', 'Matching', '::1', '2026-04-28 07:24:26'),
(526, 1, 'Referral ID 28 status updated to hired', 'Matching', '::1', '2026-04-28 07:24:26'),
(527, 1, 'Hired email sent to ramirezryanjerome12@gmail.com', 'Matching', '::1', '2026-04-28 07:24:38'),
(528, 1, 'Referral ID 27 status updated to hired', 'Matching', '::1', '2026-04-28 07:24:38'),
(529, 1, 'Hired email sent to ramirezryanjerome12@gmail.com', 'Matching', '::1', '2026-04-28 07:24:58'),
(530, 1, 'Referral ID 27 status updated to hired', 'Matching', '::1', '2026-04-28 07:24:58'),
(531, 1, 'Deleted user account ID 22', 'User Management', '::1', '2026-04-28 07:47:29'),
(532, 1, 'Deleted user account ID 22', 'User Management', '::1', '2026-04-28 07:48:40'),
(533, 1, 'Toggled active status for user ID 25', 'User Management', '::1', '2026-04-28 07:48:42'),
(534, 25, 'User logged in successfully', 'Auth', '::1', '2026-04-28 07:48:45'),
(535, 1, 'Added applicant: Mariztella Andrea Arellano', 'Applicants', '::1', '2026-04-28 08:19:54'),
(536, 1, 'Referred notification sent to mariztellaarellano@gmail.com', 'Matching', '::1', '2026-04-28 08:20:10'),
(537, 1, 'Referral ID 45 status updated to referred', 'Matching', '::1', '2026-04-28 08:20:10'),
(538, 25, 'Created job vacancy: Warehouse Custodian', 'Job Vacancies', '::1', '2026-04-28 08:30:17'),
(539, 25, 'Deleted job vacancy ID 8', 'Job Vacancies', '::1', '2026-04-28 08:31:02'),
(540, 1, 'Referred notification sent to mariztellaarellano@gmail.com', 'Matching', '::1', '2026-04-28 09:19:42'),
(541, 1, 'Referral ID 45 status updated to referred', 'Matching', '::1', '2026-04-28 09:19:42'),
(542, 25, 'Hired email sent to qdidato@gmail.com', 'Matching', '::1', '2026-04-28 10:12:17'),
(543, 25, 'Referral ID 33 status updated to hired', 'Matching', '::1', '2026-04-28 10:12:17'),
(544, 25, 'Hired email sent to qdidato@gmail.com', 'Matching', '::1', '2026-04-28 10:12:23'),
(545, 25, 'Referral ID 33 status updated to hired', 'Matching', '::1', '2026-04-28 10:12:23'),
(546, 25, 'Deleted applicant ID 29', 'Applicants Registry', '::1', '2026-04-28 10:13:14'),
(547, 25, 'Deleted applicant ID 29', 'Applicants Registry', '::1', '2026-04-28 10:17:20'),
(548, 25, 'Deleted applicant ID 30', 'Applicants Registry', '::1', '2026-04-28 10:28:22'),
(549, 25, 'Added applicant: Aldwin John Cabanes', 'Applicants', '::1', '2026-04-28 10:30:39'),
(550, 25, 'Added applicant: Aldwin John Cabanes', 'Applicants', '::1', '2026-04-28 10:32:52'),
(551, 25, 'Deleted applicant ID 38', 'Applicants Registry', '::1', '2026-04-28 10:33:12'),
(552, 25, 'Referred notification sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-28 10:33:31'),
(553, 25, 'Referral ID 52 status updated to referred', 'Matching', '::1', '2026-04-28 10:33:31'),
(554, 25, 'Decline notification sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-28 10:33:41'),
(555, 25, 'Referral ID 53 status updated to declined', 'Matching', '::1', '2026-04-28 10:33:41'),
(556, 25, 'Hired email sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-28 10:33:50'),
(557, 25, 'Referral ID 50 status updated to hired', 'Matching', '::1', '2026-04-28 10:33:50'),
(558, 1, 'Added new employer: Brenton International Venture Mfg. Corp', 'Employer Verification', '::1', '2026-04-28 10:39:38'),
(559, 25, 'Added new employer: Arvin International Marketing Inc.', 'Employer Verification', '::1', '2026-04-28 10:41:01'),
(560, 1, 'Added new employer: Brenton International Venture Mfg. Corp', 'Employer Verification', '::1', '2026-04-28 10:41:30'),
(561, 1, 'Employer ID 7 — status set to approved', 'Employer Verification', '::1', '2026-04-28 10:41:35'),
(562, 1, 'Employer ID 6 — status set to approved', 'Employer Verification', '::1', '2026-04-28 10:41:39'),
(563, 1, 'Employer ID 5 — status set to approved', 'Employer Verification', '::1', '2026-04-28 10:41:42'),
(564, 1, 'Created job vacancy: Warehouse Staff/ Forklift Operator', 'Job Vacancies', '::1', '2026-04-28 10:43:51'),
(565, 1, 'Created job vacancy: Operation Assistant - Reliever', 'Job Vacancies', '::1', '2026-04-28 10:45:23'),
(566, 1, 'Updated job vacancy ID 9: Warehouse Staff/ Forklift Operator', 'Job Vacancies', '::1', '2026-04-28 10:46:38'),
(567, 1, 'Updated job vacancy ID 10: Operation Assistant - Reliever', 'Job Vacancies', '::1', '2026-04-28 10:48:11'),
(568, 25, 'User logged out', 'Auth', '::1', '2026-04-28 11:18:08'),
(569, 1, 'Hired email sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-28 12:27:33'),
(570, 1, 'Referral ID 51 status updated to hired', 'Matching', '::1', '2026-04-28 12:27:33'),
(571, 1, 'Decline notification sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-28 12:27:40'),
(572, 1, 'Referral ID 49 status updated to declined', 'Matching', '::1', '2026-04-28 12:27:40'),
(573, 1, 'Toggled employment status for applicant ID 39', 'Applicants Registry', '::1', '2026-04-28 12:30:12'),
(574, 1, 'Toggled employment status for applicant ID 39', 'Applicants Registry', '::1', '2026-04-28 12:30:16'),
(575, 1, 'Matching engine run — 1 high matches found, 1 emails sent', 'Matching', '::1', '2026-04-28 14:00:49'),
(576, 1, 'Added applicant: Aj Cabanes', 'Applicants', '::1', '2026-04-28 14:03:37'),
(577, 1, 'Added applicant: Aldwin John Cabanes', 'Applicants', '::1', '2026-04-28 19:03:50'),
(578, 1, 'Hired email sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-28 19:05:23'),
(579, 1, 'Referral ID 55 status updated to hired', 'Matching', '::1', '2026-04-28 19:05:23'),
(580, 1, 'Decline notification sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-28 19:05:52'),
(581, 1, 'Referral ID 65 status updated to declined', 'Matching', '::1', '2026-04-28 19:05:52'),
(582, 1, 'Referred notification sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-28 19:06:09'),
(583, 1, 'Referral ID 66 status updated to referred', 'Matching', '::1', '2026-04-28 19:06:09'),
(584, 1, 'Hired email sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-28 19:13:02'),
(585, 1, 'Referral ID 58 status updated to hired', 'Matching', '::1', '2026-04-28 19:13:02'),
(586, 1, 'Hired email sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-28 19:13:09'),
(587, 1, 'Referral ID 58 status updated to hired', 'Matching', '::1', '2026-04-28 19:13:09'),
(588, 1, 'Hired email sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-28 19:19:53'),
(589, 1, 'Referral ID 67 status updated to hired', 'Matching', '::1', '2026-04-28 19:19:53'),
(590, 1, 'Hired email sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-28 19:25:55'),
(591, 1, 'Referral ID 67 status updated to hired', 'Matching', '::1', '2026-04-28 19:25:55'),
(592, 1, 'Hired email sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-28 19:26:06'),
(593, 1, 'Referral ID 61 status updated to hired', 'Matching', '::1', '2026-04-28 19:26:06'),
(594, 1, 'Referred notification sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-28 19:26:13'),
(595, 1, 'Referral ID 62 status updated to referred', 'Matching', '::1', '2026-04-28 19:26:13'),
(596, 1, 'Decline notification sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-28 19:26:23'),
(597, 1, 'Referral ID 63 status updated to declined', 'Matching', '::1', '2026-04-28 19:26:23'),
(598, 25, 'User logged in successfully', 'Auth', '::1', '2026-04-28 19:59:16'),
(599, 25, 'Hired email sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-28 20:07:59'),
(600, 25, 'Referral ID 64 status updated to hired', 'Matching', '::1', '2026-04-28 20:07:59'),
(601, 25, 'Matching engine run — 0 high matches found, 0 emails sent', 'Matching', '::1', '2026-04-28 20:08:48'),
(602, 25, 'Hired email sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-28 20:09:04'),
(603, 25, 'Referral ID 57 status updated to hired', 'Matching', '::1', '2026-04-28 20:09:04'),
(604, 25, 'Referred notification sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-28 20:09:16'),
(605, 25, 'Referral ID 54 status updated to referred', 'Matching', '::1', '2026-04-28 20:09:17'),
(606, 25, 'Decline notification sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-28 20:09:25'),
(607, 25, 'Referral ID 59 status updated to declined', 'Matching', '::1', '2026-04-28 20:09:25'),
(608, 25, 'Hired email sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-28 20:14:41'),
(609, 25, 'Referral ID 60 status updated to hired', 'Matching', '::1', '2026-04-28 20:14:41'),
(610, 25, 'Hired email sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-28 20:14:52'),
(611, 25, 'Referral ID 60 status updated to hired', 'Matching', '::1', '2026-04-28 20:14:52'),
(612, 25, 'Decline notification sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-28 20:15:50'),
(613, 25, 'Referral ID 56 status updated to declined', 'Matching', '::1', '2026-04-28 20:15:50'),
(614, 25, 'Deleted applicant ID 41', 'Applicants Registry', '::1', '2026-04-28 20:16:18'),
(615, 25, 'Deleted applicant ID 40', 'Applicants Registry', '::1', '2026-04-28 20:16:21'),
(616, 25, 'Added applicant: Mariztella Andrea M. Arellano', 'Applicants', '::1', '2026-04-28 20:20:06'),
(617, 25, 'Added applicant: Don Andrei Lagrisola', 'Applicants', '::1', '2026-04-28 20:22:05'),
(618, 25, 'Added applicant: Aldwin John Cabanes', 'Applicants', '::1', '2026-04-28 20:23:20'),
(619, 25, 'Referred notification sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-28 20:23:40'),
(620, 25, 'Referral ID 78 status updated to referred', 'Matching', '::1', '2026-04-28 20:23:40'),
(621, 25, 'Referred notification sent to donlagrisola07@gmail.com', 'Matching', '::1', '2026-04-28 20:23:46'),
(622, 25, 'Referral ID 72 status updated to referred', 'Matching', '::1', '2026-04-28 20:23:46'),
(623, 25, 'Decline notification sent to mariztellaarellano@gmail.com', 'Matching', '::1', '2026-04-28 20:24:01'),
(624, 25, 'Referral ID 71 status updated to declined', 'Matching', '::1', '2026-04-28 20:24:01'),
(625, 1, 'Added new employer: Brenton International Venture Mfg. Corp', 'Employer Verification', '::1', '2026-04-28 20:37:37'),
(626, 1, 'Added new employer: Arvin International Marketing Inc.', 'Employer Verification', '::1', '2026-04-28 20:40:27'),
(627, 1, 'Matching engine run — 0 high matches found, 0 emails sent', 'Matching', '::1', '2026-04-28 20:41:29'),
(628, 1, 'Matching engine run — 0 high matches found, 0 emails sent', 'Matching', '::1', '2026-04-28 20:43:57'),
(629, 1, 'Added applicant: Aj Cabanes', 'Applicants', '::1', '2026-04-28 20:45:15'),
(630, 1, 'Hired email sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-28 20:45:31'),
(631, 1, 'Referral ID 84 status updated to hired', 'Matching', '::1', '2026-04-28 20:45:31'),
(632, 1, 'Hired email sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-28 21:27:59'),
(633, 1, 'Referral ID 84 status updated to hired', 'Matching', '::1', '2026-04-28 21:27:59'),
(634, 1, 'Hired email sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-28 21:28:47'),
(635, 1, 'Referral ID 80 status updated to hired', 'Matching', '::1', '2026-04-28 21:28:47'),
(636, 1, 'Hired email sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-28 21:30:59'),
(637, 1, 'Referral ID 85 status updated to hired', 'Matching', '::1', '2026-04-28 21:30:59'),
(638, 1, 'Decline notification sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-28 21:31:04'),
(639, 1, 'Referral ID 85 status updated to declined', 'Matching', '::1', '2026-04-28 21:31:04'),
(640, 1, 'Referred notification sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-28 21:31:16'),
(641, 1, 'Referral ID 81 status updated to referred', 'Matching', '::1', '2026-04-28 21:31:16'),
(642, 1, 'Decline notification sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-28 21:31:22'),
(643, 1, 'Referral ID 86 status updated to declined', 'Matching', '::1', '2026-04-28 21:31:22'),
(644, 1, 'User logged in successfully', 'Auth', '::1', '2026-04-29 05:52:57'),
(645, 25, 'User logged in successfully', 'Auth', '::1', '2026-04-29 06:02:02'),
(646, 25, 'Deleted applicant ID 45', 'Applicants Registry', '::1', '2026-04-29 06:46:29'),
(647, 25, 'Deleted applicant ID 44', 'Applicants Registry', '::1', '2026-04-29 06:46:33'),
(648, 25, 'Deleted applicant ID 43', 'Applicants Registry', '::1', '2026-04-29 06:46:38'),
(649, 25, 'Deleted applicant ID 42', 'Applicants Registry', '::1', '2026-04-29 06:46:41'),
(650, 25, 'User logged out', 'Auth', '::1', '2026-04-29 06:49:21'),
(651, 25, 'User logged in successfully', 'Auth', '::1', '2026-04-29 06:59:28'),
(652, 1, 'Matching engine run — 0 high matches found, 0 emails sent', 'Matching', '::1', '2026-04-29 06:59:38'),
(653, 1, 'Added applicant: Jessa May A. Cabanes', 'Applicants', '::1', '2026-04-29 07:01:48'),
(654, 1, 'Hired email sent to katedwine10@gmail.com', 'Matching', '::1', '2026-04-29 07:02:53'),
(655, 1, 'Referral ID 88 status updated to hired', 'Matching', '::1', '2026-04-29 07:02:53'),
(656, 1, 'Added applicant: Aj Cabanes', 'Applicants', '::1', '2026-04-29 07:04:44'),
(657, 1, 'Referred notification sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-29 07:05:24'),
(658, 1, 'Referral ID 91 status updated to referred', 'Matching', '::1', '2026-04-29 07:05:24'),
(659, 1, 'Deleted applicant ID 46', 'Applicants Registry', '::1', '2026-04-29 07:06:47'),
(660, 1, 'Added applicant: Katherine Kim A. Cabanes', 'Applicants', '::1', '2026-04-29 07:10:54'),
(661, 1, 'Referred notification sent to katherinekimcabanes51@gmail.com', 'Matching', '::1', '2026-04-29 07:23:19'),
(662, 1, 'Referral ID 96 status updated to referred', 'Matching', '::1', '2026-04-29 07:23:19'),
(663, 1, 'Hired email sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-29 07:25:31'),
(664, 1, 'Referral ID 93 status updated to hired', 'Matching', '::1', '2026-04-29 07:25:31'),
(665, 25, 'Hired email sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-29 08:18:36'),
(666, 25, 'Referral ID 92 status updated to hired', 'Matching', '::1', '2026-04-29 08:18:36'),
(667, 1, 'Hired email sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-29 08:24:30'),
(668, 1, 'Referral ID 93 status updated to hired', 'Matching', '::1', '2026-04-29 08:24:30'),
(669, 1, 'Hired email sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-29 08:24:49'),
(670, 1, 'Referral ID 94 status updated to hired', 'Matching', '::1', '2026-04-29 08:24:49'),
(671, 1, 'Referred notification sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-29 08:24:57'),
(672, 1, 'Referral ID 95 status updated to referred', 'Matching', '::1', '2026-04-29 08:24:57'),
(673, 1, 'Decline notification sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-29 08:25:03'),
(674, 1, 'Referral ID 95 status updated to declined', 'Matching', '::1', '2026-04-29 08:25:03'),
(675, 1, 'Matching engine run — 0 high matches found, 0 emails sent', 'Matching', '::1', '2026-04-29 08:26:15'),
(676, 1, 'Deleted applicant ID 48', 'Applicants Registry', '::1', '2026-04-29 08:26:22'),
(677, 1, 'Deleted applicant ID 47', 'Applicants Registry', '::1', '2026-04-29 08:26:26'),
(678, 1, 'Added applicant: Aj Cabanes', 'Applicants', '::1', '2026-04-29 08:26:56'),
(679, 1, 'Referred notification sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-29 08:27:17'),
(680, 1, 'Referral ID 98 status updated to referred', 'Matching', '::1', '2026-04-29 08:27:17'),
(681, 1, 'Referred notification sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-29 08:29:07'),
(682, 1, 'Referral ID 97 status updated to referred', 'Matching', '::1', '2026-04-29 08:29:07'),
(683, 1, 'Decline notification sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-29 08:31:31'),
(684, 1, 'Referral ID 100 status updated to declined', 'Matching', '::1', '2026-04-29 08:31:31'),
(685, 1, 'Hired email sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-29 08:33:44'),
(686, 1, 'Referral ID 101 status updated to hired', 'Matching', '::1', '2026-04-29 08:33:44'),
(687, 1, 'Referred notification sent to ajcabanes092005@gmail.com', 'Matching', '::1', '2026-04-29 08:33:49'),
(688, 1, 'Referral ID 99 status updated to referred', 'Matching', '::1', '2026-04-29 08:33:49'),
(689, 1, 'Deleted applicant ID 49', 'Applicants Registry', '::1', '2026-04-29 08:35:21'),
(690, 1, 'Added applicant: Katherine Kim A. Cabanes', 'Applicants', '::1', '2026-04-29 08:36:09'),
(691, 1, 'Referred notification sent to katherinekimcabanes51@gmail.com', 'Matching', '::1', '2026-04-29 08:36:23'),
(692, 1, 'Referral ID 102 status updated to referred', 'Matching', '::1', '2026-04-29 08:36:23'),
(693, 1, 'Added applicant: Aldwin John Cabanes', 'Applicants', '::1', '2026-04-29 08:38:25'),
(694, 1, 'Hired email sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-29 08:38:39'),
(695, 1, 'Referral ID 104 status updated to hired', 'Matching', '::1', '2026-04-29 08:38:39'),
(696, 1, 'Deleted applicant ID 50', 'Applicants Registry', '::1', '2026-04-29 08:41:14'),
(697, 1, 'Added applicant: Katherine Kim A. Cabanes', 'Applicants', '::1', '2026-04-29 08:43:32'),
(698, 1, 'Hired email sent to katherinekimcabanes51@gmail.com', 'Matching', '::1', '2026-04-29 08:43:52'),
(699, 1, 'Referral ID 108 status updated to hired', 'Matching', '::1', '2026-04-29 08:43:52'),
(700, 1, 'Hired email sent to katherinekimcabanes51@gmail.com', 'Matching', '::1', '2026-04-29 09:02:39'),
(701, 1, 'Referral ID 108 status updated to hired', 'Matching', '::1', '2026-04-29 09:02:39'),
(702, 1, 'Hired email sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-29 09:02:50'),
(703, 1, 'Referral ID 107 status updated to hired', 'Matching', '::1', '2026-04-29 09:02:50'),
(704, 1, 'Hired email sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-29 09:43:35'),
(705, 1, 'Referral ID 107 status updated to hired', 'Matching', '::1', '2026-04-29 09:43:35'),
(706, 1, 'Hired email sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-29 09:43:51'),
(707, 1, 'Referral ID 103 status updated to hired', 'Matching', '::1', '2026-04-29 09:43:51'),
(708, 1, 'Hired email sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-29 09:43:58'),
(709, 1, 'Referral ID 103 status updated to hired', 'Matching', '::1', '2026-04-29 09:43:58'),
(710, 1, 'Hired email sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-29 09:52:48'),
(711, 1, 'Referral ID 105 status updated to hired', 'Matching', '::1', '2026-04-29 09:52:48'),
(712, 25, 'Referral ID 92 status updated to hired', 'Matching', '::1', '2026-04-29 09:53:50'),
(713, 1, 'Hired email sent to aldwinjohncabanes0905@gmail.com', 'Matching', '::1', '2026-04-29 09:57:39'),
(714, 1, 'Referral ID 105 status updated to hired', 'Matching', '::1', '2026-04-29 09:57:39'),
(715, 25, 'Deleted applicant ID 52', 'Applicants Registry', '::1', '2026-04-29 09:58:11'),
(716, 25, 'Deleted applicant ID 51', 'Applicants Registry', '::1', '2026-04-29 09:58:15'),
(717, 1, 'Added applicant: Aldwin John Cabanes', 'Applicants', '::1', '2026-04-29 10:39:32'),
(718, 1, 'Matching engine run — 0 high matches found, 0 emails sent', 'Matching', '::1', '2026-04-29 10:53:03'),
(719, 1, 'User logged out', 'Auth', '::1', '2026-04-29 10:58:57'),
(720, 1, 'User logged in successfully', 'Auth', '::1', '2026-04-29 11:01:02'),
(721, 1, 'User logged out', 'Auth', '::1', '2026-04-29 11:41:24'),
(722, 1, 'User logged in successfully', 'Auth', '::1', '2026-04-29 11:41:46');

-- --------------------------------------------------------

--
-- Table structure for table `email_logs`
--

CREATE TABLE `email_logs` (
  `id` int(11) NOT NULL,
  `recipient_email` varchar(255) NOT NULL,
  `email_type` varchar(100) NOT NULL COMMENT 'job_match, hired, employer_verification, etc.',
  `subject` text DEFAULT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('sent','failed','bounced') DEFAULT 'sent'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `email_logs`
--

INSERT INTO `email_logs` (`id`, `recipient_email`, `email_type`, `subject`, `sent_at`, `status`) VALUES
(1, 'aldwinjohncabanes0905@gmail.com', 'system', 'Congratulations! You\'ve Been Hired', '2026-04-28 06:15:27', 'failed'),
(2, 'aldwinjohncabanes0905@gmail.com', 'system', 'Application Status Update', '2026-04-28 06:15:57', 'failed'),
(3, 'aldwinjohncabanes0905@gmail.com', 'system', 'Application Status Update', '2026-04-28 06:28:56', 'sent'),
(4, 'aldwinjohncabanes0905@gmail.com', 'system', 'Congratulations! You\'ve Been Hired', '2026-04-28 06:29:09', 'sent'),
(5, 'aldwnjohncabanes@gmail.com', 'system', 'Application Status Update', '2026-04-28 06:29:46', 'sent'),
(6, 'mariztellaarellano@gmail.com', 'system', 'Congratulations! You\'ve Been Hired', '2026-04-28 07:02:11', 'sent');

-- --------------------------------------------------------

--
-- Table structure for table `employers`
--

CREATE TABLE `employers` (
  `id` int(10) UNSIGNED NOT NULL,
  `company_name` varchar(200) NOT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` varchar(300) DEFAULT NULL,
  `industry` varchar(100) DEFAULT NULL,
  `verification_status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `verified_at` timestamp NULL DEFAULT NULL,
  `verified_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `employers`
--

INSERT INTO `employers` (`id`, `company_name`, `contact_person`, `email`, `phone`, `address`, `industry`, `verification_status`, `verified_at`, `verified_by`, `created_at`) VALUES
(1, 'Balayan Municipal Government', 'Maria Santos', 'hr@balayan.gov.ph', '09171234567', 'Balayan, Batangas', 'Government', 'approved', NULL, NULL, '2026-04-16 15:00:19'),
(2, 'BatangasPort Authority', 'Jose Reyes', 'jobs@bpa.ph', '09281234567', 'Batangas City', 'Logistics', 'approved', '2026-04-17 09:31:02', 1, '2026-04-16 15:00:19'),
(3, 'LGU Balayan Health Office', 'Dr. Ana Cruz', 'health@balayan.gov.ph', '09391234567', 'Balayan, Batangas', 'Healthcare', 'approved', NULL, NULL, '2026-04-16 15:00:19'),
(4, 'Batangas Sugar Central', 'Ramon Dela Cruz', 'hr@bsc.com.ph', '09451234567', 'Batangas', 'Agriculture', 'approved', '2026-04-17 09:31:04', 1, '2026-04-16 15:00:19'),
(8, 'Brenton International Venture Mfg. Corp', 'Aldwin John Cabanes', 'brentoncorp@gmail.com', '0987654321', 'Balayan 4213 O4A', 'Manufacturing', 'pending', NULL, NULL, '2026-04-28 20:37:37'),
(9, 'Arvin International Marketing Inc.', 'Dao Meng Su', 'arvinmarketing@gmail.com', '09616516583', 'Calaca 4212 O4A', 'Food & Beverage', 'pending', NULL, NULL, '2026-04-28 20:40:27');

-- --------------------------------------------------------

--
-- Table structure for table `job_vacancies`
--

CREATE TABLE `job_vacancies` (
  `id` int(10) UNSIGNED NOT NULL,
  `employer_id` int(10) UNSIGNED NOT NULL,
  `job_title` varchar(150) NOT NULL,
  `positions_open` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `salary_min` decimal(10,2) DEFAULT NULL,
  `salary_max` decimal(10,2) DEFAULT NULL,
  `location` varchar(200) DEFAULT NULL,
  `education_req` varchar(200) DEFAULT NULL,
  `skills_required` text DEFAULT NULL,
  `experience_yrs` tinyint(3) UNSIGNED DEFAULT 0,
  `status` enum('open','closed') DEFAULT 'open',
  `posted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `job_vacancies`
--

INSERT INTO `job_vacancies` (`id`, `employer_id`, `job_title`, `positions_open`, `salary_min`, `salary_max`, `location`, `education_req`, `skills_required`, `experience_yrs`, `status`, `posted_at`) VALUES
(2, 1, 'Data Encoder', 3, 14000.00, 18000.00, 'Balayan, Batangas', 'College Level', 'Typing,MS Excel,Data Entry', 0, 'open', '2026-04-16 15:00:19'),
(3, 3, 'Nurse I', 2, 22000.00, 30000.00, 'Balayan, Batangas', 'Bachelor Degree', 'Nursing,First Aid,Patient Care', 2, 'open', '2026-04-16 15:00:19'),
(4, 2, 'Logistics Coordinator', 1, 20000.00, 28000.00, 'Batangas City', 'Bachelor Degree', 'Logistics,Coordination,Inventory', 1, 'open', '2026-04-16 15:00:19'),
(5, 4, 'Farm Supervisor', 1, 17000.00, 22000.00, 'Batangas', 'Vocational/Tech', 'Agriculture,Supervision,Safety', 3, 'open', '2026-04-16 15:00:19'),
(7, 3, 'Metro Balayan', 5, 12000.00, 35000.00, 'Caloocan, Balayan, Batangas', 'Bachelor Degree', 'First aid, Patient care, Nursing', 5, 'open', '2026-04-20 11:35:44');

-- --------------------------------------------------------

--
-- Table structure for table `referrals_matching`
--

CREATE TABLE `referrals_matching` (
  `id` int(10) UNSIGNED NOT NULL,
  `applicant_id` int(10) UNSIGNED NOT NULL,
  `job_id` int(10) UNSIGNED NOT NULL,
  `match_score` decimal(5,2) NOT NULL DEFAULT 0.00,
  `matched_skills` text DEFAULT NULL,
  `status` enum('pending','referred','hired','declined') DEFAULT 'pending',
  `matched_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `referrals_matching`
--

INSERT INTO `referrals_matching` (`id`, `applicant_id`, `job_id`, `match_score`, `matched_skills`, `status`, `matched_at`) VALUES
(113, 53, 2, 60.00, '—', 'pending', '2026-04-29 10:39:32'),
(114, 53, 3, 52.00, '—', 'pending', '2026-04-29 10:39:32'),
(115, 53, 4, 58.00, '—', 'pending', '2026-04-29 10:39:32'),
(116, 53, 5, 52.00, '—', 'pending', '2026-04-29 10:39:32'),
(117, 53, 7, 46.00, '—', 'pending', '2026-04-29 10:39:32');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'admin',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Super Administrator', 'superadmin@peso-balayan.gov.ph', '$2y$12$42s8Hh656l4gRw7KHgjVkOPwlDCNw59vMW/3E3BYJurqbL5RLZhe2', 'super_admin', 1, '2026-04-16 16:18:21', '2026-04-18 16:07:43'),
(25, 'Aldwin John Cabanes', 'aldwinjohncabanes0905@gmail.com', '$2y$12$qO/mIRbtePLhm4FZLTPa/OwJGw8eEI5nxGzFi45MklhFaBlM9p622', 'staff', 1, '2026-04-28 07:48:24', '2026-04-28 07:48:42');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `author_id` (`author_id`);

--
-- Indexes for table `applicants`
--
ALTER TABLE `applicants`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_is_employed` (`is_employed`),
  ADD KEY `idx_education_level` (`education_level`),
  ADD KEY `idx_experience_yrs` (`experience_yrs`),
  ADD KEY `idx_skills` (`skills`(100)),
  ADD KEY `idx_matching` (`is_employed`,`education_level`,`experience_yrs`),
  ADD KEY `idx_cv_path` (`cv_path`);

--
-- Indexes for table `applicants_feedback`
--
ALTER TABLE `applicants_feedback`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD UNIQUE KEY `uq_referral` (`referral_id`),
  ADD KEY `idx_token` (`token`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `email_logs`
--
ALTER TABLE `email_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_recipient` (`recipient_email`),
  ADD KEY `idx_type` (`email_type`),
  ADD KEY `idx_sent_at` (`sent_at`);

--
-- Indexes for table `employers`
--
ALTER TABLE `employers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `verified_by` (`verified_by`);

--
-- Indexes for table `job_vacancies`
--
ALTER TABLE `job_vacancies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_employer_id` (`employer_id`),
  ADD KEY `idx_education_req` (`education_req`),
  ADD KEY `idx_experience_yrs` (`experience_yrs`),
  ADD KEY `idx_skills_required` (`skills_required`(150)),
  ADD KEY `idx_open_jobs` (`status`,`education_req`,`experience_yrs`);

--
-- Indexes for table `referrals_matching`
--
ALTER TABLE `referrals_matching`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_pair` (`applicant_id`,`job_id`),
  ADD KEY `job_id` (`job_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `email_2` (`email`),
  ADD KEY `idx_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `applicants`
--
ALTER TABLE `applicants`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT for table `applicants_feedback`
--
ALTER TABLE `applicants_feedback`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=723;

--
-- AUTO_INCREMENT for table `email_logs`
--
ALTER TABLE `email_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `employers`
--
ALTER TABLE `employers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `job_vacancies`
--
ALTER TABLE `job_vacancies`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `referrals_matching`
--
ALTER TABLE `referrals_matching`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=118;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `applicants_feedback`
--
ALTER TABLE `applicants_feedback`
  ADD CONSTRAINT `fk_af_referral` FOREIGN KEY (`referral_id`) REFERENCES `referrals_matching` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `employers`
--
ALTER TABLE `employers`
  ADD CONSTRAINT `employers_ibfk_1` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `job_vacancies`
--
ALTER TABLE `job_vacancies`
  ADD CONSTRAINT `job_vacancies_ibfk_1` FOREIGN KEY (`employer_id`) REFERENCES `employers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `referrals_matching`
--
ALTER TABLE `referrals_matching`
  ADD CONSTRAINT `referrals_matching_ibfk_1` FOREIGN KEY (`applicant_id`) REFERENCES `applicants` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `referrals_matching_ibfk_2` FOREIGN KEY (`job_id`) REFERENCES `job_vacancies` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
