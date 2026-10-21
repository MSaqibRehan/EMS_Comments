-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 10, 2025 at 05:22 PM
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
-- Database: `ems_comments`
--

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

CREATE TABLE `classes` (
  `id` int(11) NOT NULL,
  `title` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`id`, `title`) VALUES
(1, 'Class 1'),
(2, 'Class 2'),
(3, 'Class 3'),
(4, 'Class 4'),
(5, 'Class 5'),
(6, 'Class 6'),
(7, 'Class 7'),
(8, 'Class 8'),
(9, 'Class 9'),
(10, 'Class 10');

-- --------------------------------------------------------

--
-- Table structure for table `comments`
--

CREATE TABLE `comments` (
  `id` int(11) NOT NULL,
  `month_entry_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) DEFAULT NULL,
  `subject_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `comments`
--

INSERT INTO `comments` (`id`, `month_entry_id`, `class_id`, `section_id`, `subject_id`, `teacher_id`, `student_id`, `comment`, `created_at`, `updated_at`) VALUES
(1, 1, 8, NULL, 4, 3, 1, 'A truly exceptional student. Demonstrates a profound understanding of the subject matter and consistently exceeds expectations.', '2025-10-07 18:19:22', '2025-12-09 17:51:19'),
(2, 1, 8, NULL, 4, 3, 2, 'Met all core requirements and shows potential for higher achievement with continued effort. sadasdsa', '2025-10-07 18:19:23', '2025-12-09 17:51:29'),
(3, 1, 8, NULL, 4, 3, 3, 'dfgfgasdsadssssssssssssssssssssssssssssss', '2025-10-07 18:19:24', '2025-12-09 17:51:42'),
(4, 1, 8, NULL, 1, 3, 1, 'Outstanding work this month. Shows high levels of effort and engagement in all activities.', '2025-10-07 18:19:45', '2025-10-08 18:32:46'),
(5, 1, 8, NULL, 1, 3, 2, 'dfgdf', '2025-10-07 18:19:46', NULL),
(6, 1, 8, NULL, 1, 3, 3, 'gdfgdfg', '2025-10-07 18:19:47', NULL),
(7, 1, 8, NULL, 6, 3, 1, 'sdfd', '2025-10-07 18:19:52', NULL),
(8, 1, 8, NULL, 6, 3, 2, 'sdfdsf', '2025-10-07 18:19:53', NULL),
(9, 1, 8, NULL, 6, 3, 3, 'sddsf', '2025-10-07 18:19:54', NULL),
(10, 1, 8, NULL, 2, 3, 1, 'm', '2025-10-07 18:20:00', NULL),
(11, 1, 8, NULL, 2, 3, 2, 'm', '2025-10-07 18:20:01', NULL),
(12, 1, 8, NULL, 2, 3, 3, 'm', '2025-10-07 18:20:01', NULL),
(13, 1, 8, 6, 4, 3, 2, 'A truly exceptional student. Demonstrates a profound understanding of the subject matter and consistently exceeds expectations.', '2025-11-30 16:41:40', '2025-11-30 16:44:16'),
(14, 1, 6, NULL, 4, 3, 4, 'asdasdad', '2025-12-09 17:56:06', NULL),
(15, 2, 8, NULL, 10, 3, 1, 'A truly exceptional student. Demonstrates a profound understanding of the subject matter and consistently exceeds expectations.', '2025-12-10 00:54:23', NULL),
(16, 2, 8, NULL, 10, 3, 2, 'qwertyuio', '2025-12-10 00:54:49', NULL),
(17, 2, 8, NULL, 10, 3, 3, 'Performance is satisfactory, but there are areas that require more attention. Needs to focus on improving consistency.', '2025-12-10 00:54:56', NULL),
(18, 2, 8, NULL, 11, 3, 1, 'test', '2025-12-10 01:43:44', NULL),
(19, 2, 8, NULL, 4, 4, 1, 'A truly exceptional student. Demonstrates a profound understanding of the subject matter and consistently exceeds expectations.', '2025-12-10 02:36:23', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `month_entries`
--

CREATE TABLE `month_entries` (
  `id` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `month` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_active` enum('Y','N') DEFAULT 'Y'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `month_entries`
--

INSERT INTO `month_entries` (`id`, `year`, `month`, `title`, `created_by`, `created_at`, `is_active`) VALUES
(1, 2025, 10, 'September 2025', 1, '2025-10-07 21:17:01', 'N'),
(2, 2025, 11, 'November 2025', 2, '2025-12-10 04:48:14', 'Y');

-- --------------------------------------------------------

--
-- Table structure for table `sections`
--

CREATE TABLE `sections` (
  `id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `title` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sections`
--

INSERT INTO `sections` (`id`, `class_id`, `title`) VALUES
(1, 1, 'Apple'),
(2, 1, 'Orange'),
(3, 1, 'Peaches'),
(4, 8, 'BM'),
(5, 8, 'BE'),
(6, 8, 'Girls'),
(7, 8, 'Boys'),
(8, 2, 'Apples'),
(9, 2, 'Orange'),
(10, 2, 'Peaches');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `gr_no` varchar(50) DEFAULT NULL,
  `roll_no` varchar(20) DEFAULT NULL,
  `name` varchar(200) NOT NULL,
  `father_name` varchar(100) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `doa` date DEFAULT NULL,
  `house` varchar(50) DEFAULT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) DEFAULT NULL,
  `gender` enum('M','F') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `gr_no`, `roll_no`, `name`, `father_name`, `dob`, `doa`, `house`, `class_id`, `section_id`, `gender`, `created_at`) VALUES
(1, NULL, '1', 'Ahmed', NULL, NULL, NULL, NULL, 8, 4, 'M', '2025-10-07 21:09:26'),
(2, NULL, '2', 'Sam', NULL, NULL, NULL, NULL, 8, 6, 'F', '2025-10-07 21:09:26'),
(3, NULL, '3', 'Bilal', NULL, NULL, NULL, NULL, 8, 5, 'M', '2025-10-07 21:09:26'),
(4, '234', '333', 'asdasd', 'asdsad', '2025-12-09', '2025-12-08', 'Shah Lateef', 6, 7, NULL, '2025-12-09 21:39:25'),
(5, '234', '333', 'asdasd', 'asdsad', '2025-12-09', '2025-12-08', 'Shah Lateef', 6, 7, NULL, '2025-12-09 21:40:10'),
(6, '234', '333', 'asdasd', 'asdsad', '2025-12-09', '2025-12-08', 'Shah Lateef', 6, 7, NULL, '2025-12-09 21:40:13'),
(7, '234', '333', 'asdasd', 'asdsad', '2025-12-09', '2025-12-08', 'Shah Lateef', 6, 7, NULL, '2025-12-09 21:42:01'),
(8, '22', '22', 'asd', 'Muhammad Latif Butt', '2025-12-02', '2025-12-04', 'Shahbaz', 10, 7, NULL, '2025-12-09 21:42:22'),
(9, '123', '567', 'Ali', 'Ahmed', '2007-06-13', '2020-02-19', 'Shah Lateef', 2, 8, NULL, '2025-12-10 06:28:31');

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

CREATE TABLE `subjects` (
  `id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`id`, `title`) VALUES
(1, 'English'),
(2, 'Math'),
(3, 'Science'),
(4, 'Computer'),
(5, 'Pakistan Studies'),
(6, 'Islamiyat'),
(7, 'Urdu'),
(8, 'Sindhi'),
(9, 'Physics'),
(10, 'Chemistry'),
(11, 'Biology');

-- --------------------------------------------------------

--
-- Table structure for table `teacher_assignments`
--

CREATE TABLE `teacher_assignments` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `section_id` int(11) DEFAULT NULL,
  `subject_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `f_name` varchar(255) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('superadmin','admin','teacher') NOT NULL,
  `status` tinyint(4) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `f_name`, `email`, `password`, `role`, `status`, `created_at`) VALUES
(1, 'Super Admin', '', 'superadmin@school.local', '$2y$10$pHw1svOYknJJDrC/sMk2HO2rOU8np7Ccc/tSq6mRv2XPg2AfHeZW6', 'superadmin', 1, '2025-10-07 21:09:26'),
(2, 'Admin HOD', '', 'admin@ems', '$2y$10$pHw1svOYknJJDrC/sMk2HO2rOU8np7Ccc/tSq6mRv2XPg2AfHeZW6', 'admin', 1, '2025-10-07 21:09:26'),
(3, 'Ali Teacher', '', 'ali@school.local', '$2y$10$pHw1svOYknJJDrC/sMk2HO2rOU8np7Ccc/tSq6mRv2XPg2AfHeZW6', 'teacher', 1, '2025-10-07 21:09:26'),
(4, 'Saqib Rehan', 'Afzal Rehan', 'saqibrehan587@gmail.com', '$2y$10$qAeemA8QheHUeKSL/dfQxO6pWqm.fKqsHMh2w/jZfeTWfS8RayJuG', 'teacher', 0, '2025-12-10 06:22:52'),
(5, 'qwe', 'qwe', 'qwe@admin.com', '$2y$10$QlWoT0sxPj/zLOJ1UyaWFu.CdRI7iJmHTLSkLUUn3UDApTy8a2dE.', 'teacher', 1, '2025-12-10 07:24:15');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `comments`
--
ALTER TABLE `comments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ux_unique` (`month_entry_id`,`class_id`,`section_id`,`subject_id`,`student_id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `section_id` (`section_id`),
  ADD KEY `subject_id` (`subject_id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `month_entries`
--
ALTER TABLE `month_entries`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ux_month` (`year`,`month`);

--
-- Indexes for table `sections`
--
ALTER TABLE `sections`
  ADD PRIMARY KEY (`id`),
  ADD KEY `class_id` (`class_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `section_id` (`section_id`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `teacher_assignments`
--
ALTER TABLE `teacher_assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `section_id` (`section_id`),
  ADD KEY `subject_id` (`subject_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `classes`
--
ALTER TABLE `classes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `comments`
--
ALTER TABLE `comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `month_entries`
--
ALTER TABLE `month_entries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `sections`
--
ALTER TABLE `sections`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `teacher_assignments`
--
ALTER TABLE `teacher_assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `comments`
--
ALTER TABLE `comments`
  ADD CONSTRAINT `comments_ibfk_1` FOREIGN KEY (`month_entry_id`) REFERENCES `month_entries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comments_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comments_ibfk_3` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `comments_ibfk_4` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comments_ibfk_5` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comments_ibfk_6` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `sections`
--
ALTER TABLE `sections`
  ADD CONSTRAINT `sections_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `students_ibfk_2` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `teacher_assignments`
--
ALTER TABLE `teacher_assignments`
  ADD CONSTRAINT `teacher_assignments_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `teacher_assignments_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `teacher_assignments_ibfk_3` FOREIGN KEY (`section_id`) REFERENCES `sections` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `teacher_assignments_ibfk_4` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
