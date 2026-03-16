-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Mar 13, 2026 at 06:56 AM
-- Server version: 8.0.43
-- PHP Version: 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `school_admission_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admissions`
--

DROP TABLE IF EXISTS `admissions`;
CREATE TABLE IF NOT EXISTS `admissions` (
  `admission_id` int NOT NULL AUTO_INCREMENT,
  `student_id` int DEFAULT NULL,
  `course_id` int DEFAULT NULL,
  `grade` varchar(50) DEFAULT NULL,
  `academic_year` varchar(20) DEFAULT NULL,
  `admission_date` date DEFAULT NULL,
  `date_of_leaving` date DEFAULT NULL,
  `reason_for_leaving` text,
  `dropout_last_date` date DEFAULT NULL,
  `stream` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`admission_id`),
  KEY `student_id` (`student_id`),
  KEY `course_id` (`course_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `admissions`
--

INSERT INTO `admissions` (`admission_id`, `student_id`, `course_id`, `grade`, `academic_year`, `admission_date`, `date_of_leaving`, `reason_for_leaving`, `dropout_last_date`, `stream`) VALUES
(2, 2, NULL, 'Grade 12', '2026/2027', '2026-03-11', NULL, NULL, NULL, 'Science Stream (Biology)'),
(4, 2, NULL, 'Grade 12', '2026/2027', '2026-03-13', NULL, NULL, NULL, 'Science Stream (Maths)');

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

DROP TABLE IF EXISTS `courses`;
CREATE TABLE IF NOT EXISTS `courses` (
  `course_id` int NOT NULL AUTO_INCREMENT,
  `grade` varchar(20) NOT NULL,
  `stream` varchar(80) DEFAULT NULL,
  `medium` enum('Tamil','Sinhala','English') DEFAULT 'Tamil',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`course_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
CREATE TABLE IF NOT EXISTS `payments` (
  `payment_id` int NOT NULL AUTO_INCREMENT,
  `admission_id` int DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `payment_date` date DEFAULT NULL,
  `payment_status` enum('Paid','Pending','Partial') DEFAULT NULL,
  `notes` text,
  PRIMARY KEY (`payment_id`),
  KEY `admission_id` (`admission_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`payment_id`, `admission_id`, `amount`, `payment_date`, `payment_status`, `notes`) VALUES
(1, 2, 50000.00, '2026-03-11', 'Partial', '');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

DROP TABLE IF EXISTS `students`;
CREATE TABLE IF NOT EXISTS `students` (
  `student_id` int NOT NULL AUTO_INCREMENT,
  `admission_no` varchar(20) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `name_with_initials` varchar(100) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `birth_certificate_no` varchar(50) DEFAULT NULL,
  `gender` enum('Male','Female','Other') DEFAULT NULL,
  `race` varchar(50) DEFAULT NULL,
  `religion` varchar(50) DEFAULT NULL,
  `guardian_name` varchar(100) DEFAULT NULL,
  `guardian_type` enum('Father','Mother','Guardian') DEFAULT NULL,
  `address` text,
  `contact_number` varchar(15) DEFAULT NULL,
  `whatsapp_no` varchar(15) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `doc_verified` enum('Pending','Verified','Rejected') DEFAULT 'Pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`student_id`),
  UNIQUE KEY `admission_no` (`admission_no`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`student_id`, `admission_no`, `full_name`, `name_with_initials`, `dob`, `birth_certificate_no`, `gender`, `race`, `religion`, `guardian_name`, `guardian_type`, `address`, `contact_number`, `whatsapp_no`, `email`, `doc_verified`, `created_at`) VALUES
(2, 'ADM-2026-0001', 'genga uma', 's.uma', '2003-10-15', '1111111111', 'Male', 'Tamil', 'Hinduism', 'genga', 'Guardian', 'jaffna', '0740500000', '0740509134', 'example@gmail.com', 'Verified', '2026-03-11 17:48:43');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Principal','Staff') NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `full_name`, `password`, `role`, `created_at`) VALUES
(1, 'principal', '', '$2y$10$1SGNijaB3GHpijEApIQeGOhw6a5dQquyF2DUb8oi2JcvdJ3uVcAeW', 'Principal', '2026-03-11 17:14:06'),
(2, 'staff1', '', '$2y$10$Yj0dGz4jOHt1n7Hp8fvAmOPQRFU6krIweprXLQT5YfY.mGXza6JiC', 'Staff', '2026-03-11 17:14:06');

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admissions`
--
ALTER TABLE `admissions`
  ADD CONSTRAINT `admissions_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`),
  ADD CONSTRAINT `admissions_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`course_id`) ON DELETE SET NULL;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`admission_id`) REFERENCES `admissions` (`admission_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
