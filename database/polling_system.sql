-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 09, 2025 at 02:52 PM
-- Server version: 10.6.7-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `polling_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_trail`
--

CREATE TABLE `audit_trail` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `table_name` varchar(50) NOT NULL,
  `record_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `ballot_boxes`
--

CREATE TABLE `ballot_boxes` (
  `id` int(11) NOT NULL,
  `box_number` varchar(50) NOT NULL,
  `status` enum('secured','unsecured') DEFAULT 'secured',
  `sealed_by` varchar(100) DEFAULT NULL,
  `sealed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `candidates`
--

CREATE TABLE `candidates` (
  `id` int(11) NOT NULL,
  `position` varchar(100) NOT NULL,
  `name1` varchar(100) NOT NULL,
  `picture1` varchar(255) NOT NULL,
  `department` varchar(100) NOT NULL,
  `position_on_ballot` varchar(50) NOT NULL,
  `matricNo` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `vote_count` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `verified` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `candidates`
--

INSERT INTO `candidates` (`id`, `position`, `name1`, `picture1`, `department`, `position_on_ballot`, `matricNo`, `created_at`, `vote_count`, `is_active`, `updated_at`, `verified`) VALUES
(44, 'President', 'Sedu John Paul', '../assets/images/candidates/690f8db503b2b_3d98b7bc6955-morfydd-lod.jpg.webp', 'Computer Science', '01', 'BTIT440044', '2025-11-08 18:36:37', 0, 1, '2025-11-08 18:38:08', 1),
(45, 'President', 'Usman Bala', '../assets/images/candidates/690f8dcfc01a4_6e0b6f2a4c3319d24fca939ba4be9e1f.png', 'Computer Science', '05', 'BTIT440043', '2025-11-08 18:37:03', 0, 1, '2025-11-08 18:38:12', 1),
(46, 'Women Commissioner ', 'Aisha Balogun', '../assets/images/candidates/690f8de581790_5eb6d2ba18feb526a51f7f020510161a.png', 'Accounting', '04', 'DIT210045', '2025-11-08 18:37:25', 0, 1, '2025-11-08 18:38:13', 1),
(47, 'Women Commissioner ', 'Victoria Martins', '../assets/images/candidates/690f8e0566a54_65dc286e3875b1754696a2f1d2a1b761.png', 'Nursing', '15', 'BIT24999', '2025-11-08 18:37:57', 0, 1, '2025-11-08 18:38:15', 1);

-- --------------------------------------------------------

--
-- Table structure for table `elections`
--

CREATE TABLE `elections` (
  `id` int(11) NOT NULL,
  `election_type` enum('SRC','DEPARTMENT') NOT NULL DEFAULT 'SRC',
  `department` varchar(100) DEFAULT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','closed','pending') DEFAULT 'pending',
  `results_published` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `elections`
--

INSERT INTO `elections` (`id`, `election_type`, `department`, `starts_at`, `ends_at`, `is_active`, `created_at`, `status`, `results_published`) VALUES
(1, 'SRC', NULL, '2025-11-03 15:33:34', '2025-11-04 15:33:34', 0, '2025-11-03 15:33:34', 'pending', 0),
(2, 'SRC', NULL, '2025-11-07 14:07:09', '2025-11-08 14:07:09', 0, '2025-11-07 14:07:09', 'pending', 0),
(3, 'SRC', NULL, '2025-11-08 15:52:03', '2025-11-09 15:52:03', 0, '2025-11-08 15:52:03', 'pending', 0),
(4, 'SRC', NULL, '2025-11-08 15:52:23', '2025-11-09 15:52:23', 0, '2025-11-08 15:52:23', 'pending', 0),
(5, 'SRC', NULL, '2025-11-08 18:38:24', '2025-11-09 18:38:24', 0, '2025-11-08 18:38:24', 'pending', 0),
(6, 'SRC', NULL, '2025-11-08 18:38:40', '2025-11-09 18:38:40', 0, '2025-11-08 18:38:40', 'pending', 0),
(7, 'SRC', NULL, '2025-11-08 18:39:01', '2025-11-09 18:39:01', 1, '2025-11-08 18:39:01', 'pending', 0);

-- --------------------------------------------------------

--
-- Table structure for table `election_results`
--

CREATE TABLE `election_results` (
  `id` int(11) NOT NULL,
  `election_id` int(11) NOT NULL,
  `position` varchar(100) NOT NULL,
  `winner_candidate_id` int(11) NOT NULL,
  `winner_name` varchar(100) NOT NULL,
  `winner_department` varchar(100) DEFAULT NULL,
  `winner_ballotNo` varchar(50) DEFAULT NULL,
  `vote_count` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `email_logs`
--

CREATE TABLE `email_logs` (
  `id` int(11) NOT NULL,
  `recipient` varchar(255) NOT NULL,
  `subject` varchar(500) NOT NULL,
  `type` varchar(50) NOT NULL,
  `success` tinyint(1) DEFAULT 1,
  `error_message` text DEFAULT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `email_logs`
--

INSERT INTO `email_logs` (`id`, `recipient`, `subject`, `type`, `success`, `error_message`, `sent_at`) VALUES
(1, 'emmanuelawesome464@gmail.com', 'Verify Your Email - TaTU Student Elections', 'verification', 1, NULL, '2025-10-30 19:06:46'),
(2, 'emmanuelawesome464@gmail.com', 'Voting Started - SRC Election', 'voting', 1, NULL, '2025-11-03 15:33:41'),
(3, 'emmanuelawesome464@gmail.com', 'Voting Started - SRC Election', 'voting', 1, NULL, '2025-11-07 14:07:13'),
(4, 'emmanuelawesome464@gmail.com', 'Voting Started - SRC Election', 'voting', 1, NULL, '2025-11-08 15:52:23'),
(5, 'emmanuelawesome464@gmail.com', 'Voting Started - SRC Election', 'voting', 1, NULL, '2025-11-08 15:52:26'),
(6, 'emmanuelawesome464@gmail.com', 'Voting Started - SRC Election', 'voting', 1, NULL, '2025-11-08 18:38:39'),
(7, 'emmanuelawesome464@gmail.com', 'Voting Started - SRC Election', 'voting', 1, NULL, '2025-11-08 18:38:45'),
(8, 'emmanuelawesome464@gmail.com', 'Voting Started - SRC Election', 'voting', 1, NULL, '2025-11-08 18:39:05');

-- --------------------------------------------------------

--
-- Table structure for table `file_uploads`
--

CREATE TABLE `file_uploads` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `stored_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_size` int(11) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `file_hash` varchar(64) NOT NULL,
  `is_verified` tinyint(1) DEFAULT 0,
  `scan_result` varchar(50) DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `historical_results`
--

CREATE TABLE `historical_results` (
  `id` int(11) NOT NULL,
  `election_name` varchar(255) NOT NULL,
  `date` date NOT NULL,
  `position` varchar(255) NOT NULL,
  `winner` varchar(255) NOT NULL,
  `votes` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `imported_students`
--

CREATE TABLE `imported_students` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `department` varchar(100) NOT NULL,
  `matricNo` varchar(50) NOT NULL,
  `imported_by` int(11) NOT NULL,
  `import_time` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `imported_students_staging`
--

CREATE TABLE `imported_students_staging` (
  `id` int(11) NOT NULL,
  `import_id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `matricNo` varchar(50) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `year_of_study` int(11) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `status` enum('pending','validated','error') DEFAULT 'pending',
  `error_message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `type` enum('info','success','warning','error') DEFAULT 'info',
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `is_global` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `positions`
--

CREATE TABLE `positions` (
  `id` int(11) NOT NULL,
  `election_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `max_candidates` int(11) DEFAULT 10,
  `display_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `positions`
--

INSERT INTO `positions` (`id`, `election_id`, `name`, `description`, `max_candidates`, `display_order`, `is_active`, `created_at`) VALUES
(1, NULL, 'President', 'Student Representative Council President', 5, 1, 1, '2025-11-08 15:20:10'),
(2, NULL, 'Vice President', 'Student Representative Council Vice President', 5, 2, 1, '2025-11-08 15:20:10'),
(3, NULL, 'Secretary', 'Student Representative Council Secretary', 5, 3, 1, '2025-11-08 15:20:10'),
(4, NULL, 'Treasurer', 'Student Representative Council Treasurer', 5, 4, 1, '2025-11-08 15:20:10'),
(5, NULL, 'Women\'s Commissioner', 'Women\'s Affairs Commissioner', 5, 5, 1, '2025-11-08 15:20:10'),
(6, NULL, 'Organizer', 'Student Activities Organizer', 5, 6, 1, '2025-11-08 15:20:10'),
(7, NULL, 'President', 'Student Representative Council President', 5, 1, 1, '2025-11-08 15:22:04'),
(8, NULL, 'Vice President', 'Student Representative Council Vice President', 5, 2, 1, '2025-11-08 15:22:04'),
(9, NULL, 'Secretary', 'Student Representative Council Secretary', 5, 3, 1, '2025-11-08 15:22:04'),
(10, NULL, 'Treasurer', 'Student Representative Council Treasurer', 5, 4, 1, '2025-11-08 15:22:04'),
(11, NULL, 'Women\'s Commissioner', 'Women\'s Affairs Commissioner', 5, 5, 1, '2025-11-08 15:22:04'),
(12, NULL, 'Organizer', 'Student Activities Organizer', 5, 6, 1, '2025-11-08 15:22:04'),
(13, NULL, 'Women Commissioner ', NULL, 10, 999, 1, '2025-11-08 15:22:04');

-- --------------------------------------------------------

--
-- Table structure for table `remember_tokens`
--

CREATE TABLE `remember_tokens` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(128) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `remember_tokens`
--

INSERT INTO `remember_tokens` (`id`, `user_id`, `token`, `expires_at`, `created_at`) VALUES
(1, 1, '2b93f7bebe94189bdd57563489bfd549', '2025-11-28 22:56:29', '2025-10-29 21:56:29'),
(2, 1, '821b6360420a49dc14ce404c7a34d4ac', '2025-11-28 22:58:38', '2025-10-29 21:58:38');

-- --------------------------------------------------------

--
-- Table structure for table `sensitive_documents`
--

CREATE TABLE `sensitive_documents` (
  `id` int(11) NOT NULL,
  `doc_name` varchar(100) NOT NULL,
  `status` enum('secured','unsecured') DEFAULT 'secured',
  `stored_by` varchar(100) DEFAULT NULL,
  `stored_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `strong_room_logs`
--

CREATE TABLE `strong_room_logs` (
  `id` int(11) NOT NULL,
  `event` varchar(255) NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  `user` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `students_import`
--

CREATE TABLE `students_import` (
  `id` int(11) NOT NULL,
  `imported_by` int(11) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `import_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `total_records` int(11) DEFAULT 0,
  `success_count` int(11) DEFAULT 0,
  `error_count` int(11) DEFAULT 0,
  `error_log` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `created_at`, `updated_at`) VALUES
(1, 'site_name', 'TTU Student Elections', '2025-08-07 01:12:10', '2025-08-07 01:12:10'),
(2, 'results_public', '1', '2025-08-07 01:12:10', '2025-08-07 01:12:10'),
(3, 'voting_enabled', '1', '2025-08-07 01:12:10', '2025-08-07 01:12:10');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','student') DEFAULT 'student',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `matricNo` varchar(50) DEFAULT NULL,
  `blockchain_address` varchar(100) DEFAULT NULL,
  `user_picture` varchar(255) DEFAULT NULL,
  `id_card_front` varchar(255) DEFAULT NULL,
  `id_card_back` varchar(255) DEFAULT NULL,
  `is_verified` tinyint(1) DEFAULT 0,
  `verification_token` varchar(64) DEFAULT NULL,
  `last_login` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `webauthn_credentials` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`webauthn_credentials`)),
  `webauthn_enabled` tinyint(1) DEFAULT 0,
  `department` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `created_at`, `matricNo`, `blockchain_address`, `user_picture`, `id_card_front`, `id_card_back`, `is_verified`, `verification_token`, `last_login`, `is_active`, `webauthn_credentials`, `webauthn_enabled`, `department`) VALUES
(1, 'Emmanuel Samuel, Dzameza Esther', 'emmanuelesther@gmail.com', '$2y$10$0UaDOta1OAdjBLlXwc/dUe7slVW3480v4cekPkEPD0jQuCnWvnDBa', 'admin', '2025-06-17 20:33:43', NULL, '0xbabf90cb8ad605c89e3297ceaa8a4f2cc179b97e', NULL, NULL, NULL, 0, NULL, '2025-11-09 13:33:31', 1, NULL, 0, NULL),
(9, 'Emmanuel Samuel Obinna', 'emmanuelawesome464@gmail.com', '$2y$10$S5SidA6sZwLil0zUrFFWgeZuAA.P6wXeTHFa1X4xHBoQnCBkl6F3e', 'student', '2025-10-30 19:06:39', 'BTIT210023', '0x251b0ace14dc3196bcee299254010d9cd98b4c51', '../assets/images/users/6903b73f39fbc_3d98b7bc6955-morfydd-lod.jpg.webp', '../assets/images/users/6903b73f3a295_IMG_20251030_180911_578.jpg', '../assets/images/users/6903b73f3a588_IMG_20251030_180919_218.jpg', 1, NULL, '2025-11-09 12:46:23', 1, NULL, 0, 'Computer Science');

-- --------------------------------------------------------

--
-- Table structure for table `votes`
--

CREATE TABLE `votes` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `candidate_id` int(11) NOT NULL,
  `tx_hash` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `position_id` int(11) DEFAULT NULL,
  `block_number` bigint(20) DEFAULT NULL,
  `position_cached` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE candidates
    ADD COLUMN scope VARCHAR(20) NOT NULL DEFAULT 'SRC';

-- Ensure existing rows have a scope value
UPDATE candidates SET scope = 'SRC' WHERE scope IS NULL OR scope = '';

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_trail`
--
ALTER TABLE `audit_trail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `ballot_boxes`
--
ALTER TABLE `ballot_boxes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `candidates`
--
ALTER TABLE `candidates`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `elections`
--
ALTER TABLE `elections`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `election_results`
--
ALTER TABLE `election_results`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `email_logs`
--
ALTER TABLE `email_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_recipient` (`recipient`),
  ADD KEY `idx_type` (`type`),
  ADD KEY `idx_sent_at` (`sent_at`);

--
-- Indexes for table `file_uploads`
--
ALTER TABLE `file_uploads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `historical_results`
--
ALTER TABLE `historical_results`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `imported_students`
--
ALTER TABLE `imported_students`
  ADD PRIMARY KEY (`id`),
  ADD KEY `imported_by` (`imported_by`);

--
-- Indexes for table `imported_students_staging`
--
ALTER TABLE `imported_students_staging`
  ADD PRIMARY KEY (`id`),
  ADD KEY `import_id` (`import_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `positions`
--
ALTER TABLE `positions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `sensitive_documents`
--
ALTER TABLE `sensitive_documents`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `strong_room_logs`
--
ALTER TABLE `strong_room_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `students_import`
--
ALTER TABLE `students_import`
  ADD PRIMARY KEY (`id`),
  ADD KEY `imported_by` (`imported_by`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `idx_users_matricNo` (`matricNo`),
  ADD UNIQUE KEY `idx_users_blockchain` (`blockchain_address`);

--
-- Indexes for table `votes`
--
ALTER TABLE `votes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ux_votes_user_position` (`user_id`,`position_cached`),
  ADD KEY `votes_ibfk_2` (`candidate_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_trail`
--
ALTER TABLE `audit_trail`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ballot_boxes`
--
ALTER TABLE `ballot_boxes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `candidates`
--
ALTER TABLE `candidates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `elections`
--
ALTER TABLE `elections`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `election_results`
--
ALTER TABLE `election_results`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `email_logs`
--
ALTER TABLE `email_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `file_uploads`
--
ALTER TABLE `file_uploads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `historical_results`
--
ALTER TABLE `historical_results`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `imported_students`
--
ALTER TABLE `imported_students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `imported_students_staging`
--
ALTER TABLE `imported_students_staging`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `positions`
--
ALTER TABLE `positions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `sensitive_documents`
--
ALTER TABLE `sensitive_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `strong_room_logs`
--
ALTER TABLE `strong_room_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `students_import`
--
ALTER TABLE `students_import`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `votes`
--
ALTER TABLE `votes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_trail`
--
ALTER TABLE `audit_trail`
  ADD CONSTRAINT `audit_trail_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `file_uploads`
--
ALTER TABLE `file_uploads`
  ADD CONSTRAINT `file_uploads_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `imported_students`
--
ALTER TABLE `imported_students`
  ADD CONSTRAINT `imported_students_ibfk_1` FOREIGN KEY (`imported_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `imported_students_staging`
--
ALTER TABLE `imported_students_staging`
  ADD CONSTRAINT `imported_students_staging_ibfk_1` FOREIGN KEY (`import_id`) REFERENCES `students_import` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  ADD CONSTRAINT `remember_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `students_import`
--
ALTER TABLE `students_import`
  ADD CONSTRAINT `students_import_ibfk_1` FOREIGN KEY (`imported_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `votes`
--
ALTER TABLE `votes`
  ADD CONSTRAINT `votes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `votes_ibfk_2` FOREIGN KEY (`candidate_id`) REFERENCES `candidates` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
