-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
-- Host: 127.0.0.1
-- Generation Time: Mar 15, 2024 at 12:00 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- ============================================
-- CREATE DATABASE
-- ============================================
DROP DATABASE IF EXISTS `cams_db`;
CREATE DATABASE IF NOT EXISTS `cams_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `cams_db`;

-- ============================================
-- TABLE STRUCTURES
-- ============================================

-- Table structure for table `users`
CREATE TABLE `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `user_type` enum('student','supervisor','admin') NOT NULL DEFAULT 'student',
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `course` varchar(100) DEFAULT NULL,
  `registration_number` varchar(50) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT 'default.png',
  `status` enum('active','inactive','pending','suspended') DEFAULT 'active',
  `email_verified` tinyint(1) DEFAULT 0,
  `remember_token` varchar(255) DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `user_type` (`user_type`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table structure for table `students`
CREATE TABLE `students` (
  `student_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `student_number` varchar(50) NOT NULL,
  `year_of_study` int(11) DEFAULT NULL,
  `semester` varchar(20) DEFAULT NULL,
  `expected_completion` date DEFAULT NULL,
  `supervisor_id` int(11) DEFAULT NULL,
  `attachment_status` enum('not_applied','pending','approved','rejected','ongoing','completed','terminated') DEFAULT 'not_applied',
  `application_date` date DEFAULT NULL,
  `approval_date` date DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`student_id`),
  UNIQUE KEY `user_id` (`user_id`),
  UNIQUE KEY `student_number` (`student_number`),
  KEY `supervisor_id` (`supervisor_id`),
  KEY `attachment_status` (`attachment_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table structure for table `supervisors`
CREATE TABLE `supervisors` (
  `supervisor_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `staff_id` varchar(50) NOT NULL,
  `department` varchar(100) NOT NULL,
  `designation` varchar(100) DEFAULT NULL,
  `max_students` int(11) DEFAULT 5,
  `current_students` int(11) DEFAULT 0,
  `specialization` text DEFAULT NULL,
  `availability` enum('available','limited','full','unavailable') DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`supervisor_id`),
  UNIQUE KEY `user_id` (`user_id`),
  UNIQUE KEY `staff_id` (`staff_id`),
  KEY `availability` (`availability`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table structure for table `applications`
CREATE TABLE `applications` (
  `application_id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `organization_name` varchar(200) NOT NULL,
  `organization_address` text NOT NULL,
  `organization_contact` varchar(100) NOT NULL,
  `supervisor_name` varchar(100) DEFAULT NULL,
  `supervisor_email` varchar(100) DEFAULT NULL,
  `supervisor_phone` varchar(20) DEFAULT NULL,
  `attachment_duration` int(11) DEFAULT 3,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `learning_objectives` text NOT NULL,
  `application_letter` varchar(255) DEFAULT NULL,
  `cv` varchar(255) DEFAULT NULL,
  `insurance` varchar(255) DEFAULT NULL,
  `status` enum('pending','under_review','approved','rejected','requires_revision') DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`application_id`),
  KEY `student_id` (`student_id`),
  KEY `status` (`status`),
  KEY `reviewed_by` (`reviewed_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table structure for table `attendance`
CREATE TABLE `attendance` (
  `attendance_id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `check_in` time DEFAULT NULL,
  `check_out` time DEFAULT NULL,
  `hours_worked` decimal(4,2) DEFAULT 0.00,
  `task_description` text DEFAULT NULL,
  `skills_learned` text DEFAULT NULL,
  `challenges_faced` text DEFAULT NULL,
  `achievements` text DEFAULT NULL,
  `supervisor_verification` enum('pending','verified','disputed') DEFAULT 'pending',
  `supervisor_feedback` text DEFAULT NULL,
  `supervisor_id` int(11) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`attendance_id`),
  KEY `student_id` (`student_id`),
  KEY `date` (`date`),
  KEY `supervisor_verification` (`supervisor_verification`),
  KEY `supervisor_id` (`supervisor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table structure for table `evaluations`
CREATE TABLE `evaluations` (
  `evaluation_id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `supervisor_id` int(11) NOT NULL,
  `evaluation_type` enum('midterm','final','weekly','monthly') NOT NULL,
  `evaluation_date` date NOT NULL,
  `technical_skills` int(11) DEFAULT 0,
  `communication_skills` int(11) DEFAULT 0,
  `professionalism` int(11) DEFAULT 0,
  `initiative` int(11) DEFAULT 0,
  `teamwork` int(11) DEFAULT 0,
  `problem_solving` int(11) DEFAULT 0,
  `punctuality` int(11) DEFAULT 0,
  `total_score` decimal(5,2) DEFAULT 0.00,
  `grade` varchar(5) DEFAULT NULL,
  `strengths` text DEFAULT NULL,
  `areas_for_improvement` text DEFAULT NULL,
  `supervisor_comments` text DEFAULT NULL,
  `student_comments` text DEFAULT NULL,
  `recommendations` text DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`evaluation_id`),
  KEY `student_id` (`student_id`),
  KEY `supervisor_id` (`supervisor_id`),
  KEY `evaluation_type` (`evaluation_type`),
  KEY `evaluation_date` (`evaluation_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table structure for table `documents`
CREATE TABLE `documents` (
  `document_id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `document_type` enum('logbook','report','certificate','other','letter','cv','insurance') NOT NULL,
  `document_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_size` int(11) DEFAULT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `comments` text DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`document_id`),
  KEY `student_id` (`student_id`),
  KEY `document_type` (`document_type`),
  KEY `status` (`status`),
  KEY `reviewed_by` (`reviewed_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table structure for table `assignments`
CREATE TABLE `assignments` (
  `assignment_id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `supervisor_id` int(11) NOT NULL,
  `assigned_by` int(11) NOT NULL,
  `assignment_date` date NOT NULL,
  `status` enum('active','completed','terminated','transferred') DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`assignment_id`),
  KEY `student_id` (`student_id`),
  KEY `supervisor_id` (`supervisor_id`),
  KEY `assigned_by` (`assigned_by`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table structure for table `tasks`
CREATE TABLE `tasks` (
  `task_id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `supervisor_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `priority` enum('low','medium','high','urgent') DEFAULT 'medium',
  `status` enum('pending','in_progress','completed','overdue','cancelled') DEFAULT 'pending',
  `assigned_date` date NOT NULL,
  `due_date` date DEFAULT NULL,
  `completed_date` date DEFAULT NULL,
  `supervisor_feedback` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`task_id`),
  KEY `student_id` (`student_id`),
  KEY `supervisor_id` (`supervisor_id`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table structure for table `skills`
CREATE TABLE `skills` (
  `skill_id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `skill_name` varchar(100) NOT NULL,
  `proficiency_level` enum('beginner','intermediate','advanced','expert') DEFAULT 'beginner',
  `acquired_from` varchar(255) DEFAULT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`skill_id`),
  KEY `student_id` (`student_id`),
  KEY `verified_by` (`verified_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table structure for table `feedback`
CREATE TABLE `feedback` (
  `feedback_id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `supervisor_id` int(11) NOT NULL,
  `type` enum('student_to_supervisor','supervisor_to_student','system_feedback') NOT NULL,
  `rating` int(11) DEFAULT NULL,
  `comments` text NOT NULL,
  `suggestions` text DEFAULT NULL,
  `is_public` tinyint(1) DEFAULT 0,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`feedback_id`),
  KEY `student_id` (`student_id`),
  KEY `supervisor_id` (`supervisor_id`),
  KEY `type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table structure for table `notifications`
CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','success','warning','error','system','reminder') DEFAULT 'info',
  `is_read` tinyint(1) DEFAULT 0,
  `related_id` int(11) DEFAULT NULL,
  `related_type` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`notification_id`),
  KEY `user_id` (`user_id`),
  KEY `is_read` (`is_read`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table structure for table `messages`
CREATE TABLE `messages` (
  `message_id` int(11) NOT NULL AUTO_INCREMENT,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `attachment` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`message_id`),
  KEY `sender_id` (`sender_id`),
  KEY `receiver_id` (`receiver_id`),
  KEY `is_read` (`is_read`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table structure for table `system_settings`
CREATE TABLE `system_settings` (
  `setting_id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `setting_type` enum('string','integer','boolean','json') DEFAULT 'string',
  `category` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_id`),
  UNIQUE KEY `setting_key` (`setting_key`),
  KEY `category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table structure for table `logs`
CREATE TABLE `logs` (
  `log_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `user_id` (`user_id`),
  KEY `action` (`action`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table structure for table `reminders`
CREATE TABLE `reminders` (
  `reminder_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `reminder_date` date NOT NULL,
  `reminder_time` time DEFAULT NULL,
  `is_completed` tinyint(1) DEFAULT 0,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`reminder_id`),
  KEY `user_id` (`user_id`),
  KEY `reminder_date` (`reminder_date`),
  KEY `is_completed` (`is_completed`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================
-- INSERT DEFAULT USERS (Admins & Supervisors)
-- ============================================

-- Admins (2 admins) - Email format: admin@kca.ac.ke
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(1, 'admin1', 'admin@kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'System', 'Administrator', '+254712345678', 'Administration', 'default.png', 'active', 1, NOW()),
(2, 'admin2', 'jane.doe@kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Jane', 'Doe', '+254712345679', 'ICT Department', 'default.png', 'active', 1, NOW());

-- Supervisors (5 supervisors) - Email format: supervisor@kca.ac.ke
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(3, 'john.kamau', 'john.kamau@kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'supervisor', 'Dr. John', 'Kamau', '+254722111222', 'Computer Science', 'default.png', 'active', 1, NOW()),
(4, 'mary.mwangi', 'mary.mwangi@kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'supervisor', 'Prof. Mary', 'Mwangi', '+254722333444', 'Business Administration', 'default.png', 'active', 1, NOW()),
(5, 'peter.ochieng', 'peter.ochieng@kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'supervisor', 'Dr. Peter', 'Ochieng', '+254722555666', 'Engineering', 'default.png', 'active', 1, NOW()),
(6, 'sarah.atieno', 'sarah.atieno@kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'supervisor', 'Dr. Sarah', 'Atieno', '+254722777888', 'Health Sciences', 'default.png', 'active', 1, NOW()),
(7, 'james.kiprono', 'james.kiprono@kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'supervisor', 'Dr. James', 'Kiprono', '+254722999000', 'Education', 'default.png', 'active', 1, NOW());

-- Supervisor details
INSERT INTO `supervisors` (`supervisor_id`, `user_id`, `staff_id`, `department`, `designation`, `max_students`, `current_students`, `specialization`, `availability`) VALUES
(1, 3, 'CS001', 'Computer Science', 'Senior Lecturer', 5, 0, 'Software Engineering, Database Systems, Web Development', 'available'),
(2, 4, 'BA002', 'Business Administration', 'Associate Professor', 5, 0, 'Project Management, Entrepreneurship, Marketing', 'available'),
(3, 5, 'EN003', 'Engineering', 'Lecturer', 5, 0, 'Civil Engineering, Structural Design, Construction Management', 'available'),
(4, 6, 'HS004', 'Health Sciences', 'Senior Lecturer', 5, 0, 'Public Health, Epidemiology, Healthcare Management', 'available'),
(5, 7, 'ED005', 'Education', 'Professor', 5, 0, 'Curriculum Development, Educational Technology, Teacher Training', 'available');

-- ============================================
-- INSERT STUDENTS (23 students)
-- Email format: @students.kca.ac.ke
-- ============================================

-- Student 1: Owen Oyaro (Tour Guide)
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(8, 'owen.oyaro', 'owen.oyaro@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Owen', 'Oyaro', '+254705433431', 'Tourism', 'Tour Guide Level 5', 'PCKTTI/ADM/ILO/TG/L5/2025/001', 'default.png', 'active', 1, NOW());

-- Student 2: Mary Akinyi (Marketing)
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(9, 'mary.akinyi', 'mary.akinyi@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Mary', 'Akinyi', '+254712345678', 'Business', 'BBA - Marketing', 'BUS/2025/001', 'default.png', 'active', 1, NOW());

-- Student 3: James Kariuki (Computer Science)
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(10, 'james.kariuki', 'james.kariuki@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'James', 'Kariuki', '+254723456789', 'ICT', 'BSc. Computer Science', 'CS/2025/002', 'default.png', 'active', 1, NOW());

-- Student 4: Sarah Wanjiku (Human Resource)
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(11, 'sarah.wanjiku', 'sarah.wanjiku@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Sarah', 'Wanjiku', '+254734567890', 'Business', 'BBA - Human Resource', 'HR/2025/003', 'default.png', 'active', 1, NOW());

-- Student 5: David Odhiambo (Civil Engineering)
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(12, 'david.odhiambo', 'david.odhiambo@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'David', 'Odhiambo', '+254745678901', 'Engineering', 'BSc. Civil Engineering', 'ENG/2025/004', 'default.png', 'active', 1, NOW());

-- Student 6: Grace Muthoni (Nursing)
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(13, 'grace.muthoni', 'grace.muthoni@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Grace', 'Muthoni', '+254756789012', 'Health Sciences', 'BSc. Nursing', 'NUR/2025/005', 'default.png', 'active', 1, NOW());

-- Student 7: Peter Njoroge (Accounting)
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(14, 'peter.njoroge', 'peter.njoroge@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Peter', 'Njoroge', '+254767890123', 'Business', 'BSc. Accounting', 'ACC/2025/006', 'default.png', 'active', 1, NOW());

-- Student 8: Elizabeth Atieno (Education)
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(15, 'elizabeth.atieno', 'elizabeth.atieno@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Elizabeth', 'Atieno', '+254778901234', 'Education', 'BEd. Arts', 'EDU/2025/007', 'default.png', 'active', 1, NOW());

-- Student 9: Joseph Mwangi (Information Technology)
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(16, 'joseph.mwangi', 'joseph.mwangi@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Joseph', 'Mwangi', '+254789012345', 'ICT', 'BSc. Information Technology', 'IT/2025/008', 'default.png', 'active', 1, NOW());

-- Student 10: Esther Wambui (Public Relations)
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(17, 'esther.wambui', 'esther.wambui@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Esther', 'Wambui', '+254790123456', 'Communication', 'BA. Public Relations', 'PR/2025/009', 'default.png', 'active', 1, NOW());

-- Student 11: Brian Otieno (Software Engineering)
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(18, 'brian.otieno', 'brian.otieno@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Brian', 'Otieno', '+254701234567', 'ICT', 'BSc. Software Engineering', 'SE/2025/010', 'default.png', 'active', 1, NOW());

-- Student 12: Cynthia Achieng (Journalism)
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(19, 'cynthia.achieng', 'cynthia.achieng@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Cynthia', 'Achieng', '+254712987654', 'Communication', 'BA. Journalism', 'JOU/2025/011', 'default.png', 'active', 1, NOW());

-- Student 13: Daniel Mwangi (Electrical Engineering)
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(20, 'daniel.mwangi', 'daniel.mwangi@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Daniel', 'Mwangi', '+254723456123', 'Engineering', 'BSc. Electrical Engineering', 'EE/2025/012', 'default.png', 'active', 1, NOW());

-- Student 14: Evelyn Njeri (Pharmacy)
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(21, 'evelyn.njeri', 'evelyn.njeri@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Evelyn', 'Njeri', '+254734567123', 'Health Sciences', 'BPharm', 'PHARM/2025/013', 'default.png', 'active', 1, NOW());

-- Student 15: Francis Kimani (Economics)
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(22, 'francis.kimani', 'francis.kimani@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Francis', 'Kimani', '+254745678123', 'Business', 'BSc. Economics', 'ECON/2025/014', 'default.png', 'active', 1, NOW());

-- Student 16: Gloria Adhiambo (Architecture)
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(23, 'gloria.adhiambo', 'gloria.adhiambo@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Gloria', 'Adhiambo', '+254756789123', 'Engineering', 'BArch', 'ARCH/2025/015', 'default.png', 'active', 1, NOW());

-- Student 17: Hussein Abdi (International Relations)
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(24, 'hussein.abdi', 'hussein.abdi@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Hussein', 'Abdi', '+254767890123', 'Arts', 'BA. International Relations', 'IR/2025/016', 'default.png', 'active', 1, NOW());

-- Student 18: Irene Muthoni (Psychology)
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(25, 'irene.muthoni', 'irene.muthoni@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Irene', 'Muthoni', '+254778901123', 'Arts', 'BSc. Psychology', 'PSY/2025/017', 'default.png', 'active', 1, NOW());

-- Student 19: Johnstone Omondi (Law)
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(26, 'johnstone.omondi', 'johnstone.omondi@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Johnstone', 'Omondi', '+254789012123', 'Law', 'LLB', 'LAW/2025/018', 'default.png', 'active', 1, NOW());

-- Student 20: Keziah Wanjiru (Biochemistry)
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(27, 'keziah.wanjiru', 'keziah.wanjiru@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Keziah', 'Wanjiru', '+254790123123', 'Health Sciences', 'BSc. Biochemistry', 'BIO/2025/019', 'default.png', 'active', 1, NOW());

-- Student 21: Lawrence Otieno (Mechanical Engineering)
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(28, 'lawrence.otieno', 'lawrence.otieno@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Lawrence', 'Otieno', '+254701112233', 'Engineering', 'BSc. Mechanical Engineering', 'ME/2025/020', 'default.png', 'active', 1, NOW());

-- Student 22: Mercy Auma (Hospitality Management)
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(29, 'mercy.auma', 'mercy.auma@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Mercy', 'Auma', '+254712233445', 'Tourism', 'BSc. Hospitality Management', 'HOSP/2025/021', 'default.png', 'active', 1, NOW());

-- Student 23: Newton Kioko (Data Science)
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(30, 'newton.kioko', 'newton.kioko@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Newton', 'Kioko', '+254723344556', 'ICT', 'BSc. Data Science', 'DS/2025/022', 'default.png', 'active', 1, NOW());

-- ============================================
-- INSERT STUDENTS TABLE DATA
-- ============================================

INSERT INTO `students` (`student_id`, `user_id`, `student_number`, `year_of_study`, `semester`, `supervisor_id`, `attachment_status`, `application_date`, `approval_date`, `start_date`, `end_date`, `created_at`) VALUES
(1, 8, 'STU2025001', 3, '2', 1, 'ongoing', '2025-02-15', '2025-02-18', '2025-06-01', '2025-08-30', NOW()),
(2, 9, 'STU2025002', 4, '2', 2, 'ongoing', '2025-02-15', '2025-02-18', '2025-06-15', '2025-09-15', NOW()),
(3, 10, 'STU2025003', 3, '1', 1, 'ongoing', '2025-02-15', '2025-02-18', '2025-06-10', '2025-09-10', NOW()),
(4, 11, 'STU2025004', 4, '2', 2, 'ongoing', '2025-02-15', '2025-02-18', '2025-06-20', '2025-09-20', NOW()),
(5, 12, 'STU2025005', 3, '1', 3, 'ongoing', '2025-02-15', '2025-02-18', '2025-07-01', '2025-09-30', NOW()),
(6, 13, 'STU2025006', 3, '2', 4, 'ongoing', '2025-02-15', '2025-02-18', '2025-07-15', '2025-10-15', NOW()),
(7, 14, 'STU2025007', 4, '1', 2, 'ongoing', '2025-02-15', '2025-02-18', '2025-08-01', '2025-10-31', NOW()),
(8, 15, 'STU2025008', 3, '2', 5, 'ongoing', '2025-02-15', '2025-02-18', '2025-08-15', '2025-11-15', NOW()),
(9, 16, 'STU2025009', 3, '1', 1, 'ongoing', '2025-02-15', '2025-02-18', '2025-09-01', '2025-11-30', NOW()),
(10, 17, 'STU2025010', 4, '2', 2, 'ongoing', '2025-02-15', '2025-02-18', '2025-09-15', '2025-12-15', NOW()),
(11, 18, 'STU2025011', 4, '1', 1, 'ongoing', '2025-02-15', '2025-02-18', '2025-06-05', '2025-09-05', NOW()),
(12, 19, 'STU2025012', 3, '2', 5, 'ongoing', '2025-02-15', '2025-02-18', '2025-06-20', '2025-09-20', NOW()),
(13, 20, 'STU2025013', 4, '2', 3, 'ongoing', '2025-02-15', '2025-02-18', '2025-07-10', '2025-10-10', NOW()),
(14, 21, 'STU2025014', 3, '1', 4, 'ongoing', '2025-02-15', '2025-02-18', '2025-07-20', '2025-10-20', NOW()),
(15, 22, 'STU2025015', 4, '2', 2, 'ongoing', '2025-02-15', '2025-02-18', '2025-08-05', '2025-11-05', NOW()),
(16, 23, 'STU2025016', 3, '2', 3, 'ongoing', '2025-02-15', '2025-02-18', '2025-08-15', '2025-11-15', NOW()),
(17, 24, 'STU2025017', 4, '1', 5, 'ongoing', '2025-02-15', '2025-02-18', '2025-09-01', '2025-12-01', NOW()),
(18, 25, 'STU2025018', 3, '1', 5, 'ongoing', '2025-02-15', '2025-02-18', '2025-09-10', '2025-12-10', NOW()),
(19, 26, 'STU2025019', 4, '2', 2, 'ongoing', '2025-02-15', '2025-02-18', '2025-06-01', '2025-09-01', NOW()),
(20, 27, 'STU2025020', 3, '2', 4, 'ongoing', '2025-02-15', '2025-02-18', '2025-06-15', '2025-09-15', NOW()),
(21, 28, 'STU2025021', 4, '1', 3, 'ongoing', '2025-02-15', '2025-02-18', '2025-07-01', '2025-10-01', NOW()),
(22, 29, 'STU2025022', 3, '2', 2, 'ongoing', '2025-02-15', '2025-02-18', '2025-07-15', '2025-10-15', NOW()),
(23, 30, 'STU2025023', 4, '1', 1, 'ongoing', '2025-02-15', '2025-02-18', '2025-08-01', '2025-11-01', NOW());

-- ============================================
-- INSERT APPLICATIONS
-- ============================================

-- Application 1: Owen Oyaro - Sarova Hotels
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(1, 1, 'Sarova Hotels', 'P.O. Box 30680 - 00100, Nairobi, Kenya', 'Jane Wanjiku - HR Manager', 'John Mwangi', 'john.mwangi@sarova.co.ke', '+254722111222', 90, '2025-06-01', '2025-08-30', '1. Manage guest experiences and handle customer inquiries\n2. Learn tourism and hospitality marketing principles\n3. Understand sustainable tourism practices\n4. Develop risk management skills in hospitality\n5. Handle tourist arrival and departure procedures', 'application_letter_1.pdf', 'cv_1.pdf', 'insurance_1.pdf', 'approved', 'Application approved. Welcome to Sarova Hotels!', 1, NOW(), NOW());

-- Application 2: Mary Akinyi - Safaricom PLC
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(2, 2, 'Safaricom PLC', 'P.O. Box 66827 - 00800, Nairobi, Kenya', 'Peter Kariuki - Marketing Manager', 'Sarah Akinyi', 'sarah.akinyi@safaricom.co.ke', '+254733222333', 90, '2025-06-15', '2025-09-15', '1. Understand telecommunications marketing strategies\n2. Learn customer acquisition and retention techniques\n3. Participate in marketing campaign development\n4. Analyze market research data\n5. Understand digital marketing channels', 'application_letter_2.pdf', 'cv_2.pdf', 'insurance_2.pdf', 'approved', 'Excellent application. Welcome to Safaricom!', 1, NOW(), NOW());

-- Application 3: James Kariuki - KCB Bank
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(3, 3, 'KCB Bank Kenya', 'P.O. Box 48400 - 00100, Nairobi, Kenya', 'David Omondi - IT Director', 'James Maina', 'james.maina@kcb.co.ke', '+254744333444', 90, '2025-06-10', '2025-09-10', '1. Learn banking software systems and infrastructure\n2. Understand cybersecurity protocols in banking\n3. Participate in system maintenance and upgrades\n4. Develop skills in database management\n5. Learn about network administration', 'application_letter_3.pdf', 'cv_3.pdf', 'insurance_3.pdf', 'approved', 'Welcome to the KCB IT team!', 1, NOW(), NOW());

-- Application 4: Sarah Wanjiku - Equity Bank
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(4, 4, 'Equity Bank Kenya', 'P.O. Box 75104 - 00200, Nairobi, Kenya', 'Mary Ndung\'u - HR Director', 'Joseph Kibe', 'joseph.kibe@equitybank.co.ke', '+254755444555', 90, '2025-06-20', '2025-09-20', '1. Understand recruitment and selection processes\n2. Learn employee relations and engagement strategies\n3. Participate in performance management\n4. Develop skills in training and development\n5. Understand HR policies and procedures', 'application_letter_4.pdf', 'cv_4.pdf', 'insurance_4.pdf', 'approved', 'Welcome to Equity Bank!', 1, NOW(), NOW());

-- Application 5: David Odhiambo - Kenya Railways
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(5, 5, 'Kenya Railways Corporation', 'P.O. Box 30121 - 00100, Nairobi, Kenya', 'Engineer Paul Mwangi', 'Grace Achieng', 'grace.achieng@krc.co.ke', '+254766555666', 90, '2025-07-01', '2025-09-30', '1. Learn railway infrastructure design and maintenance\n2. Understand structural engineering principles\n3. Participate in track maintenance projects\n4. Develop skills in project management\n5. Learn about railway safety standards', 'application_letter_5.pdf', 'cv_5.pdf', 'insurance_5.pdf', 'approved', 'Welcome to Kenya Railways!', 1, NOW(), NOW());

-- Application 6: Grace Muthoni - Kenyatta National Hospital
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(6, 6, 'Kenyatta National Hospital', 'P.O. Box 20723 - 00202, Nairobi, Kenya', 'Dr. Susan Wanjiku', 'Elizabeth Mwangi', 'elizabeth.mwangi@knh.or.ke', '+254777666777', 90, '2025-07-15', '2025-10-15', '1. Understand patient care and nursing procedures\n2. Learn about hospital administration\n3. Participate in ward rotations\n4. Develop skills in patient assessment\n5. Understand medical records management', 'application_letter_6.pdf', 'cv_6.pdf', 'insurance_6.pdf', 'approved', 'Welcome to KNH!', 1, NOW(), NOW());

-- Application 7: Peter Njoroge - Deloitte Kenya
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(7, 7, 'Deloitte Kenya', 'P.O. Box 40092 - 00100, Nairobi, Kenya', 'Michael Kamau - Partner', 'Lucy Njeri', 'lucy.njeri@deloitte.co.ke', '+254788777888', 90, '2025-08-01', '2025-10-31', '1. Learn audit procedures and methodologies\n2. Understand financial statement analysis\n3. Participate in client engagements\n4. Develop skills in tax preparation\n5. Learn about internal controls', 'application_letter_7.pdf', 'cv_7.pdf', 'insurance_7.pdf', 'approved', 'Welcome to Deloitte!', 1, NOW(), NOW());

-- Application 8: Elizabeth Atieno - Ministry of Education
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(8, 8, 'Ministry of Education', 'P.O. Box 30040 - 00100, Nairobi, Kenya', 'Dr. Thomas Opiyo', 'Catherine Wambua', 'catherine.wambua@education.go.ke', '+254799888999', 90, '2025-08-15', '2025-11-15', '1. Understand educational policy development\n2. Learn about curriculum implementation\n3. Participate in teacher training programs\n4. Develop skills in educational administration\n5. Understand quality assurance in education', 'application_letter_8.pdf', 'cv_8.pdf', 'insurance_8.pdf', 'approved', 'Welcome to the Ministry of Education!', 1, NOW(), NOW());

-- Application 9: Joseph Mwangi - Techno Brain
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(9, 9, 'Techno Brain Kenya', 'P.O. Box 10217 - 00100, Nairobi, Kenya', 'Samuel Kariuki - Technical Director', 'Monica Achieng', 'monica.achieng@technobrain.com', '+254700999000', 90, '2025-09-01', '2025-11-30', '1. Learn software development methodologies\n2. Understand system implementation processes\n3. Participate in client projects\n4. Develop skills in programming languages\n5. Learn about database design', 'application_letter_9.pdf', 'cv_9.pdf', 'insurance_9.pdf', 'approved', 'Welcome to Techno Brain!', 1, NOW(), NOW());

-- Application 10: Esther Wambui - Ogilvy Africa
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(10, 10, 'Ogilvy Africa', 'P.O. Box 30376 - 00100, Nairobi, Kenya', 'Jennifer Mwende - PR Director', 'Brian Otieno', 'brian.otieno@ogilvy.co.ke', '+254711000111', 90, '2025-09-15', '2025-12-15', '1. Learn public relations campaign management\n2. Understand media relations and press releases\n3. Participate in event planning and management\n4. Develop skills in corporate communications\n5. Understand crisis communication', 'application_letter_10.pdf', 'cv_10.pdf', 'insurance_10.pdf', 'approved', 'Welcome to Ogilvy Africa!', 1, NOW(), NOW());

-- Application 11: Brian Otieno - Microsoft Kenya
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(11, 11, 'Microsoft Kenya', 'P.O. Box 50505 - 00100, Nairobi, Kenya', 'James Omondi - Software Lead', 'Peter Mwangi', 'peter.mwangi@microsoft.co.ke', '+254722222333', 90, '2025-06-05', '2025-09-05', '1. Learn software development best practices\n2. Understand cloud computing with Azure\n3. Participate in agile development processes\n4. Develop skills in C# and .NET\n5. Learn about software testing and QA', 'application_letter_11.pdf', 'cv_11.pdf', 'insurance_11.pdf', 'approved', 'Welcome to Microsoft Kenya!', 1, NOW(), NOW());

-- Application 12: Cynthia Achieng - Nation Media Group
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(12, 12, 'Nation Media Group', 'P.O. Box 49010 - 00100, Nairobi, Kenya', 'Michael Joseph - Editor', 'Catherine Waweru', 'catherine.waweru@nation.co.ke', '+254733333444', 90, '2025-06-20', '2025-09-20', '1. Understand news gathering and reporting\n2. Learn about digital journalism\n3. Participate in editorial meetings\n4. Develop skills in news writing\n5. Learn about media ethics and regulations', 'application_letter_12.pdf', 'cv_12.pdf', 'insurance_12.pdf', 'approved', 'Welcome to Nation Media Group!', 1, NOW(), NOW());

-- Application 13: Daniel Mwangi - Kenya Power
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(13, 13, 'Kenya Power', 'P.O. Box 30099 - 00100, Nairobi, Kenya', 'Eng. Stephen Kimani', 'David Mwangi', 'david.mwangi@kplc.co.ke', '+254744444555', 90, '2025-07-10', '2025-10-10', '1. Understand electrical power distribution\n2. Learn about transformer maintenance\n3. Participate in grid management\n4. Develop skills in electrical safety\n5. Learn about renewable energy integration', 'application_letter_13.pdf', 'cv_13.pdf', 'insurance_13.pdf', 'approved', 'Welcome to Kenya Power!', 1, NOW(), NOW());

-- Application 14: Evelyn Njeri - Nairobi Hospital
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(14, 14, 'Nairobi Hospital', 'P.O. Box 30026 - 00100, Nairobi, Kenya', 'Dr. Mary Wangari', 'Josephine Wambui', 'j.wambui@nairobihospital.or.ke', '+254755555666', 90, '2025-07-20', '2025-10-20', '1. Understand hospital pharmacy operations\n2. Learn about drug dispensing and inventory\n3. Participate in patient medication counseling\n4. Develop skills in pharmaceutical calculations\n5. Learn about drug interactions and safety', 'application_letter_14.pdf', 'cv_14.pdf', 'insurance_14.pdf', 'approved', 'Welcome to Nairobi Hospital!', 1, NOW(), NOW());

-- Application 15: Francis Kimani - Central Bank of Kenya
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(15, 15, 'Central Bank of Kenya', 'P.O. Box 60000 - 00200, Nairobi, Kenya', 'Dr. Patrick Njoroge', 'Elizabeth Wanjiku', 'elizabeth.wanjiku@centralbank.go.ke', '+254766666777', 90, '2025-08-05', '2025-11-05', '1. Understand monetary policy formulation\n2. Learn about banking supervision\n3. Participate in economic research\n4. Develop skills in data analysis\n5. Learn about financial stability', 'application_letter_15.pdf', 'cv_15.pdf', 'insurance_15.pdf', 'approved', 'Welcome to Central Bank of Kenya!', 1, NOW(), NOW());

-- Application 16: Gloria Adhiambo - Builders Kenya Ltd
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(16, 16, 'Builders Kenya Ltd', 'P.O. Box 40555 - 00100, Nairobi, Kenya', 'Architect Paul Kamau', 'Ann Muthoni', 'ann.muthoni@builderskenya.co.ke', '+254777777888', 90, '2025-08-15', '2025-11-15', '1. Learn architectural design principles\n2. Understand building codes and regulations\n3. Participate in site supervision\n4. Develop skills in CAD software\n5. Learn about construction project management', 'application_letter_16.pdf', 'cv_16.pdf', 'insurance_16.pdf', 'approved', 'Welcome to Builders Kenya!', 1, NOW(), NOW());

-- Application 17: Hussein Abdi - Kenya Foreign Service
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(17, 17, 'Ministry of Foreign Affairs', 'P.O. Box 30551 - 00100, Nairobi, Kenya', 'Ambassador Amina Mohamed', 'John Kipchumba', 'john.kipchumba@mfa.go.ke', '+254788888999', 90, '2025-09-01', '2025-12-01', '1. Understand diplomatic protocols\n2. Learn about international relations\n3. Participate in embassy operations\n4. Develop skills in protocol management\n5. Learn about consular services', 'application_letter_17.pdf', 'cv_17.pdf', 'insurance_17.pdf', 'approved', 'Welcome to the Ministry of Foreign Affairs!', 1, NOW(), NOW());

-- Application 18: Irene Muthoni - Mathari Hospital
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(18, 18, 'Mathari National Teaching Hospital', 'P.O. Box 40645 - 00100, Nairobi, Kenya', 'Dr. Catherine Muthoni', 'James Kariuki', 'james.kariuki@matharihospital.or.ke', '+254799999000', 90, '2025-09-10', '2025-12-10', '1. Understand psychological assessment\n2. Learn about counseling techniques\n3. Participate in group therapy sessions\n4. Develop skills in mental health support\n5. Learn about psychiatric care', 'application_letter_18.pdf', 'cv_18.pdf', 'insurance_18.pdf', 'approved', 'Welcome to Mathari Hospital!', 1, NOW(), NOW());

-- Application 19: Johnstone Omondi - KNCHR
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(19, 19, 'Kenya National Commission on Human Rights', 'P.O. Box 74359 - 00200, Nairobi, Kenya', 'Commissioner Roseline Odede', 'Peter Karanja', 'peter.karanja@knchr.or.ke', '+254700000111', 90, '2025-06-01', '2025-09-01', '1. Understand human rights law\n2. Learn about legal research\n3. Participate in case analysis\n4. Develop skills in legal writing\n5. Learn about advocacy and litigation', 'application_letter_19.pdf', 'cv_19.pdf', 'insurance_19.pdf', 'approved', 'Welcome to KNCHR!', 1, NOW(), NOW());

-- Application 20: Keziah Wanjiru - KEMRI
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(20, 20, 'KEMRI', 'P.O. Box 54840 - 00200, Nairobi, Kenya', 'Dr. Solomon Mwangi', 'Elizabeth Kamau', 'elizabeth.kamau@kemri.or.ke', '+254711111222', 90, '2025-06-15', '2025-09-15', '1. Understand laboratory procedures\n2. Learn about biochemical analysis\n3. Participate in research studies\n4. Develop skills in data collection\n5. Learn about quality control in labs', 'application_letter_20.pdf', 'cv_20.pdf', 'insurance_20.pdf', 'approved', 'Welcome to KEMRI!', 1, NOW(), NOW());

-- Application 21: Lawrence Otieno - Kenya Airports Authority
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(21, 21, 'Kenya Airports Authority', 'P.O. Box 19001 - 00501, Nairobi, Kenya', 'Eng. Alex Gitari', 'Mary Wanjiku', 'mary.wanjiku@kaa.go.ke', '+254722222333', 90, '2025-07-01', '2025-10-01', '1. Learn about airport infrastructure\n2. Understand HVAC systems\n3. Participate in maintenance operations\n4. Develop skills in mechanical systems\n5. Learn about airport safety standards', 'application_letter_21.pdf', 'cv_21.pdf', 'insurance_21.pdf', 'approved', 'Welcome to Kenya Airports Authority!', 1, NOW(), NOW());

-- Application 22: Mercy Auma - Serena Hotels
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(22, 22, 'Serena Hotels', 'P.O. Box 48690 - 00100, Nairobi, Kenya', 'Ahmed Hassan - GM', 'Josephine Akinyi', 'josephine.akinyi@serena.co.ke', '+254733333444', 90, '2025-07-15', '2025-10-15', '1. Learn hotel operations management\n2. Understand food and beverage service\n3. Participate in guest relations\n4. Develop skills in event planning\n5. Learn about hospitality standards', 'application_letter_22.pdf', 'cv_22.pdf', 'insurance_22.pdf', 'approved', 'Welcome to Serena Hotels!', 1, NOW(), NOW());

-- Application 23: Newton Kioko - IBM Kenya
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(23, 23, 'IBM Kenya', 'P.O. Box 30376 - 00100, Nairobi, Kenya', 'Dr. Patricia Muriuki', 'Samuel Ochieng', 'samuel.ochieng@ibm.co.ke', '+254744444555', 90, '2025-08-01', '2025-11-01', '1. Learn data science methodologies\n2. Understand machine learning algorithms\n3. Participate in AI projects\n4. Develop skills in Python and R\n5. Learn about big data analytics', 'application_letter_23.pdf', 'cv_23.pdf', 'insurance_23.pdf', 'approved', 'Welcome to IBM Kenya!', 1, NOW(), NOW());

-- ============================================
-- INSERT DOCUMENTS
-- ============================================

-- Student 1 Documents (Owen Oyaro)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(1, 1, 'letter', 'Application Letter - Owen Oyaro', 'application_letter_1.pdf', 512000, 'application/pdf', 'approved', NOW()),
(2, 1, 'cv', 'CV - Owen Oyaro', 'cv_1.pdf', 256000, 'application/pdf', 'approved', NOW()),
(3, 1, 'insurance', 'Insurance Certificate - Owen Oyaro', 'insurance_1.pdf', 768000, 'application/pdf', 'approved', NOW());

-- Student 2 Documents (Mary Akinyi)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(4, 2, 'letter', 'Application Letter - Mary Akinyi', 'application_letter_2.pdf', 524000, 'application/pdf', 'approved', NOW()),
(5, 2, 'cv', 'CV - Mary Akinyi', 'cv_2.pdf', 278000, 'application/pdf', 'approved', NOW()),
(6, 2, 'insurance', 'Insurance Certificate - Mary Akinyi', 'insurance_2.pdf', 789000, 'application/pdf', 'approved', NOW());

-- Student 3 Documents (James Kariuki)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(7, 3, 'letter', 'Application Letter - James Kariuki', 'application_letter_3.pdf', 498000, 'application/pdf', 'approved', NOW()),
(8, 3, 'cv', 'CV - James Kariuki', 'cv_3.pdf', 312000, 'application/pdf', 'approved', NOW()),
(9, 3, 'insurance', 'Insurance Certificate - James Kariuki', 'insurance_3.pdf', 756000, 'application/pdf', 'approved', NOW());

-- Student 4 Documents (Sarah Wanjiku)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(10, 4, 'letter', 'Application Letter - Sarah Wanjiku', 'application_letter_4.pdf', 534000, 'application/pdf', 'approved', NOW()),
(11, 4, 'cv', 'CV - Sarah Wanjiku', 'cv_4.pdf', 289000, 'application/pdf', 'approved', NOW()),
(12, 4, 'insurance', 'Insurance Certificate - Sarah Wanjiku', 'insurance_4.pdf', 801000, 'application/pdf', 'approved', NOW());

-- Student 5 Documents (David Odhiambo)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(13, 5, 'letter', 'Application Letter - David Odhiambo', 'application_letter_5.pdf', 512000, 'application/pdf', 'approved', NOW()),
(14, 5, 'cv', 'CV - David Odhiambo', 'cv_5.pdf', 345000, 'application/pdf', 'approved', NOW()),
(15, 5, 'insurance', 'Insurance Certificate - David Odhiambo', 'insurance_5.pdf', 778000, 'application/pdf', 'approved', NOW());

-- Student 6 Documents (Grace Muthoni)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(16, 6, 'letter', 'Application Letter - Grace Muthoni', 'application_letter_6.pdf', 523000, 'application/pdf', 'approved', NOW()),
(17, 6, 'cv', 'CV - Grace Muthoni', 'cv_6.pdf', 298000, 'application/pdf', 'approved', NOW()),
(18, 6, 'insurance', 'Insurance Certificate - Grace Muthoni', 'insurance_6.pdf', 812000, 'application/pdf', 'approved', NOW());

-- Student 7 Documents (Peter Njoroge)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(19, 7, 'letter', 'Application Letter - Peter Njoroge', 'application_letter_7.pdf', 507000, 'application/pdf', 'approved', NOW()),
(20, 7, 'cv', 'CV - Peter Njoroge', 'cv_7.pdf', 334000, 'application/pdf', 'approved', NOW()),
(21, 7, 'insurance', 'Insurance Certificate - Peter Njoroge', 'insurance_7.pdf', 765000, 'application/pdf', 'approved', NOW());

-- Student 8 Documents (Elizabeth Atieno)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(22, 8, 'letter', 'Application Letter - Elizabeth Atieno', 'application_letter_8.pdf', 519000, 'application/pdf', 'approved', NOW()),
(23, 8, 'cv', 'CV - Elizabeth Atieno', 'cv_8.pdf', 287000, 'application/pdf', 'approved', NOW()),
(24, 8, 'insurance', 'Insurance Certificate - Elizabeth Atieno', 'insurance_8.pdf', 795000, 'application/pdf', 'approved', NOW());

-- Student 9 Documents (Joseph Mwangi)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(25, 9, 'letter', 'Application Letter - Joseph Mwangi', 'application_letter_9.pdf', 502000, 'application/pdf', 'approved', NOW()),
(26, 9, 'cv', 'CV - Joseph Mwangi', 'cv_9.pdf', 356000, 'application/pdf', 'approved', NOW()),
(27, 9, 'insurance', 'Insurance Certificate - Joseph Mwangi', 'insurance_9.pdf', 782000, 'application/pdf', 'approved', NOW());

-- Student 10 Documents (Esther Wambui)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(28, 10, 'letter', 'Application Letter - Esther Wambui', 'application_letter_10.pdf', 528000, 'application/pdf', 'approved', NOW()),
(29, 10, 'cv', 'CV - Esther Wambui', 'cv_10.pdf', 301000, 'application/pdf', 'approved', NOW()),
(30, 10, 'insurance', 'Insurance Certificate - Esther Wambui', 'insurance_10.pdf', 788000, 'application/pdf', 'approved', NOW());

-- Student 11 Documents (Brian Otieno)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(31, 11, 'letter', 'Application Letter - Brian Otieno', 'application_letter_11.pdf', 510000, 'application/pdf', 'approved', NOW()),
(32, 11, 'cv', 'CV - Brian Otieno', 'cv_11.pdf', 310000, 'application/pdf', 'approved', NOW()),
(33, 11, 'insurance', 'Insurance Certificate - Brian Otieno', 'insurance_11.pdf', 770000, 'application/pdf', 'approved', NOW());

-- Student 12 Documents (Cynthia Achieng)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(34, 12, 'letter', 'Application Letter - Cynthia Achieng', 'application_letter_12.pdf', 515000, 'application/pdf', 'approved', NOW()),
(35, 12, 'cv', 'CV - Cynthia Achieng', 'cv_12.pdf', 295000, 'application/pdf', 'approved', NOW()),
(36, 12, 'insurance', 'Insurance Certificate - Cynthia Achieng', 'insurance_12.pdf', 785000, 'application/pdf', 'approved', NOW());

-- Student 13 Documents (Daniel Mwangi)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(37, 13, 'letter', 'Application Letter - Daniel Mwangi', 'application_letter_13.pdf', 505000, 'application/pdf', 'approved', NOW()),
(38, 13, 'cv', 'CV - Daniel Mwangi', 'cv_13.pdf', 325000, 'application/pdf', 'approved', NOW()),
(39, 13, 'insurance', 'Insurance Certificate - Daniel Mwangi', 'insurance_13.pdf', 760000, 'application/pdf', 'approved', NOW());

-- Student 14 Documents (Evelyn Njeri)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(40, 14, 'letter', 'Application Letter - Evelyn Njeri', 'application_letter_14.pdf', 520000, 'application/pdf', 'approved', NOW()),
(41, 14, 'cv', 'CV - Evelyn Njeri', 'cv_14.pdf', 305000, 'application/pdf', 'approved', NOW()),
(42, 14, 'insurance', 'Insurance Certificate - Evelyn Njeri', 'insurance_14.pdf', 795000, 'application/pdf', 'approved', NOW());

-- Student 15 Documents (Francis Kimani)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(43, 15, 'letter', 'Application Letter - Francis Kimani', 'application_letter_15.pdf', 508000, 'application/pdf', 'approved', NOW()),
(44, 15, 'cv', 'CV - Francis Kimani', 'cv_15.pdf', 335000, 'application/pdf', 'approved', NOW()),
(45, 15, 'insurance', 'Insurance Certificate - Francis Kimani', 'insurance_15.pdf', 775000, 'application/pdf', 'approved', NOW());

-- Student 16 Documents (Gloria Adhiambo)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(46, 16, 'letter', 'Application Letter - Gloria Adhiambo', 'application_letter_16.pdf', 525000, 'application/pdf', 'approved', NOW()),
(47, 16, 'cv', 'CV - Gloria Adhiambo', 'cv_16.pdf', 290000, 'application/pdf', 'approved', NOW()),
(48, 16, 'insurance', 'Insurance Certificate - Gloria Adhiambo', 'insurance_16.pdf', 780000, 'application/pdf', 'approved', NOW());

-- Student 17 Documents (Hussein Abdi)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(49, 17, 'letter', 'Application Letter - Hussein Abdi', 'application_letter_17.pdf', 513000, 'application/pdf', 'approved', NOW()),
(50, 17, 'cv', 'CV - Hussein Abdi', 'cv_17.pdf', 315000, 'application/pdf', 'approved', NOW()),
(51, 17, 'insurance', 'Insurance Certificate - Hussein Abdi', 'insurance_17.pdf', 768000, 'application/pdf', 'approved', NOW());

-- Student 18 Documents (Irene Muthoni)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(52, 18, 'letter', 'Application Letter - Irene Muthoni', 'application_letter_18.pdf', 518000, 'application/pdf', 'approved', NOW()),
(53, 18, 'cv', 'CV - Irene Muthoni', 'cv_18.pdf', 288000, 'application/pdf', 'approved', NOW()),
(54, 18, 'insurance', 'Insurance Certificate - Irene Muthoni', 'insurance_18.pdf', 792000, 'application/pdf', 'approved', NOW());

-- Student 19 Documents (Johnstone Omondi)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(55, 19, 'letter', 'Application Letter - Johnstone Omondi', 'application_letter_19.pdf', 522000, 'application/pdf', 'approved', NOW()),
(56, 19, 'cv', 'CV - Johnstone Omondi', 'cv_19.pdf', 308000, 'application/pdf', 'approved', NOW()),
(57, 19, 'insurance', 'Insurance Certificate - Johnstone Omondi', 'insurance_19.pdf', 785000, 'application/pdf', 'approved', NOW());

-- Student 20 Documents (Keziah Wanjiru)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(58, 20, 'letter', 'Application Letter - Keziah Wanjiru', 'application_letter_20.pdf', 516000, 'application/pdf', 'approved', NOW()),
(59, 20, 'cv', 'CV - Keziah Wanjiru', 'cv_20.pdf', 302000, 'application/pdf', 'approved', NOW()),
(60, 20, 'insurance', 'Insurance Certificate - Keziah Wanjiru', 'insurance_20.pdf', 778000, 'application/pdf', 'approved', NOW());

-- Student 21 Documents (Lawrence Otieno)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(61, 21, 'letter', 'Application Letter - Lawrence Otieno', 'application_letter_21.pdf', 511000, 'application/pdf', 'approved', NOW()),
(62, 21, 'cv', 'CV - Lawrence Otieno', 'cv_21.pdf', 342000, 'application/pdf', 'approved', NOW()),
(63, 21, 'insurance', 'Insurance Certificate - Lawrence Otieno', 'insurance_21.pdf', 765000, 'application/pdf', 'approved', NOW());

-- Student 22 Documents (Mercy Auma)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(64, 22, 'letter', 'Application Letter - Mercy Auma', 'application_letter_22.pdf', 527000, 'application/pdf', 'approved', NOW()),
(65, 22, 'cv', 'CV - Mercy Auma', 'cv_22.pdf', 296000, 'application/pdf', 'approved', NOW()),
(66, 22, 'insurance', 'Insurance Certificate - Mercy Auma', 'insurance_22.pdf', 789000, 'application/pdf', 'approved', NOW());

-- Student 23 Documents (Newton Kioko)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(67, 23, 'letter', 'Application Letter - Newton Kioko', 'application_letter_23.pdf', 514000, 'application/pdf', 'approved', NOW()),
(68, 23, 'cv', 'CV - Newton Kioko', 'cv_23.pdf', 328000, 'application/pdf', 'approved', NOW()),
(69, 23, 'insurance', 'Insurance Certificate - Newton Kioko', 'insurance_23.pdf', 772000, 'application/pdf', 'approved', NOW());

-- ============================================
-- INSERT ASSIGNMENTS
-- ============================================

-- Assignments for Supervisor 1 (Dr. John Kamau - Computer Science)
INSERT INTO `assignments` (`assignment_id`, `student_id`, `supervisor_id`, `assigned_by`, `assignment_date`, `status`, `notes`, `created_at`) VALUES
(1, 1, 1, 1, '2025-02-20', 'active', 'Student assigned for attachment supervision', NOW()),
(2, 3, 1, 1, '2025-02-20', 'active', 'Student assigned for attachment supervision', NOW()),
(3, 9, 1, 1, '2025-02-20', 'active', 'Student assigned for attachment supervision', NOW()),
(4, 11, 1, 1, '2025-02-20', 'active', 'Student assigned for attachment supervision', NOW()),
(5, 23, 1, 1, '2025-02-20', 'active', 'Student assigned for attachment supervision', NOW());

-- Assignments for Supervisor 2 (Prof. Mary Mwangi - Business)
INSERT INTO `assignments` (`assignment_id`, `student_id`, `supervisor_id`, `assigned_by`, `assignment_date`, `status`, `notes`, `created_at`) VALUES
(6, 2, 2, 1, '2025-02-20', 'active', 'Student assigned for attachment supervision', NOW()),
(7, 4, 2, 1, '2025-02-20', 'active', 'Student assigned for attachment supervision', NOW()),
(8, 7, 2, 1, '2025-02-20', 'active', 'Student assigned for attachment supervision', NOW()),
(9, 10, 2, 1, '2025-02-20', 'active', 'Student assigned for attachment supervision', NOW()),
(10, 15, 2, 1, '2025-02-20', 'active', 'Student assigned for attachment supervision', NOW()),
(11, 19, 2, 1, '2025-02-20', 'active', 'Student assigned for attachment supervision', NOW()),
(12, 22, 2, 1, '2025-02-20', 'active', 'Student assigned for attachment supervision', NOW());

-- Assignments for Supervisor 3 (Dr. Peter Ochieng - Engineering)
INSERT INTO `assignments` (`assignment_id`, `student_id`, `supervisor_id`, `assigned_by`, `assignment_date`, `status`, `notes`, `created_at`) VALUES
(13, 5, 3, 1, '2025-02-20', 'active', 'Student assigned for attachment supervision', NOW()),
(14, 13, 3, 1, '2025-02-20', 'active', 'Student assigned for attachment supervision', NOW()),
(15, 16, 3, 1, '2025-02-20', 'active', 'Student assigned for attachment supervision', NOW()),
(16, 21, 3, 1, '2025-02-20', 'active', 'Student assigned for attachment supervision', NOW());

-- Assignments for Supervisor 4 (Dr. Sarah Atieno - Health Sciences)
INSERT INTO `assignments` (`assignment_id`, `student_id`, `supervisor_id`, `assigned_by`, `assignment_date`, `status`, `notes`, `created_at`) VALUES
(17, 6, 4, 1, '2025-02-20', 'active', 'Student assigned for attachment supervision', NOW()),
(18, 14, 4, 1, '2025-02-20', 'active', 'Student assigned for attachment supervision', NOW()),
(19, 20, 4, 1, '2025-02-20', 'active', 'Student assigned for attachment supervision', NOW());

-- Assignments for Supervisor 5 (Dr. James Kiprono - Education)
INSERT INTO `assignments` (`assignment_id`, `student_id`, `supervisor_id`, `assigned_by`, `assignment_date`, `status`, `notes`, `created_at`) VALUES
(20, 8, 5, 1, '2025-02-20', 'active', 'Student assigned for attachment supervision', NOW()),
(21, 12, 5, 1, '2025-02-20', 'active', 'Student assigned for attachment supervision', NOW()),
(22, 17, 5, 1, '2025-02-20', 'active', 'Student assigned for attachment supervision', NOW()),
(23, 18, 5, 1, '2025-02-20', 'active', 'Student assigned for attachment supervision', NOW());

-- ============================================
-- INSERT TASKS
-- ============================================

-- Student 1 Tasks (Owen Oyaro - Tourism)
INSERT INTO `tasks` (`task_id`, `student_id`, `supervisor_id`, `title`, `description`, `priority`, `status`, `assigned_date`, `due_date`, `completed_date`, `supervisor_feedback`, `created_at`) VALUES
(1, 1, 1, 'Research Nairobi Tourist Attractions', 'Create a comprehensive list of top 20 tourist attractions in Nairobi with descriptions and historical significance', 'high', 'completed', '2025-06-01', '2025-06-15', '2025-06-14', 'Excellent research work. Very thorough and well-organized.', NOW()),
(2, 1, 1, 'Create Sample Tour Itinerary', 'Develop a 3-day tour itinerary for international tourists visiting Nairobi', 'medium', 'completed', '2025-06-05', '2025-06-20', '2025-06-18', 'Creative and well-structured itinerary. Good balance of activities.', NOW()),
(3, 1, 1, 'Learn Basic Swahili Phrases', 'Master 50 essential Swahili phrases for tour guiding', 'medium', 'in_progress', '2025-06-10', '2025-06-30', NULL, NULL, NOW()),
(4, 1, 1, 'Study Wildlife Conservation', 'Research wildlife conservation efforts in Kenya and prepare a presentation', 'low', 'pending', '2025-06-15', '2025-07-15', NULL, NULL, NOW());

-- Student 2 Tasks (Mary Akinyi - Marketing)
INSERT INTO `tasks` (`task_id`, `student_id`, `supervisor_id`, `title`, `description`, `priority`, `status`, `assigned_date`, `due_date`, `completed_date`, `supervisor_feedback`, `created_at`) VALUES
(5, 2, 2, 'Market Research Report', 'Conduct market research on telecommunications industry and prepare a detailed report', 'high', 'completed', '2025-06-15', '2025-06-30', '2025-06-28', 'Excellent analysis. Great insights on market trends.', NOW()),
(6, 2, 2, 'Social Media Campaign', 'Create a social media campaign for Safaricom\'s new product launch', 'high', 'in_progress', '2025-06-20', '2025-07-10', NULL, NULL, NOW()),
(7, 2, 2, 'Competitor Analysis', 'Analyze marketing strategies of Airtel and Telkom Kenya', 'medium', 'pending', '2025-06-25', '2025-07-15', NULL, NULL, NOW());

-- Student 3 Tasks (James Kariuki - Computer Science)
INSERT INTO `tasks` (`task_id`, `student_id`, `supervisor_id`, `title`, `description`, `priority`, `status`, `assigned_date`, `due_date`, `completed_date`, `supervisor_feedback`, `created_at`) VALUES
(8, 3, 1, 'Database Optimization', 'Optimize database queries for KCB banking system', 'urgent', 'completed', '2025-06-10', '2025-06-20', '2025-06-18', 'Great work! Queries are now 40% faster.', NOW()),
(9, 3, 1, 'Security Audit', 'Conduct security audit on internal network systems', 'high', 'in_progress', '2025-06-15', '2025-07-05', NULL, NULL, NOW()),
(10, 3, 1, 'Develop API Documentation', 'Create comprehensive documentation for banking APIs', 'medium', 'pending', '2025-06-20', '2025-07-10', NULL, NULL, NOW());

-- Student 4 Tasks (Sarah Wanjiku - HR)
INSERT INTO `tasks` (`task_id`, `student_id`, `supervisor_id`, `title`, `description`, `priority`, `status`, `assigned_date`, `due_date`, `completed_date`, `supervisor_feedback`, `created_at`) VALUES
(11, 4, 2, 'Employee Handbook Update', 'Review and update employee handbook for 2025', 'high', 'completed', '2025-06-20', '2025-07-05', '2025-07-03', 'Excellent work. Very thorough updates.', NOW()),
(12, 4, 2, 'Recruitment Process Documentation', 'Document the complete recruitment process flow', 'medium', 'in_progress', '2025-06-25', '2025-07-15', NULL, NULL, NOW()),
(13, 4, 2, 'Training Needs Assessment', 'Conduct training needs assessment survey for employees', 'medium', 'pending', '2025-07-01', '2025-07-20', NULL, NULL, NOW());

-- Student 5 Tasks (David Odhiambo - Engineering)
INSERT INTO `tasks` (`task_id`, `student_id`, `supervisor_id`, `title`, `description`, `priority`, `status`, `assigned_date`, `due_date`, `completed_date`, `supervisor_feedback`, `created_at`) VALUES
(14, 5, 3, 'Track Inspection Report', 'Inspect 10km of railway track and prepare detailed report', 'urgent', 'completed', '2025-07-01', '2025-07-10', '2025-07-08', 'Very detailed inspection report. Good observations.', NOW()),
(15, 5, 3, 'Bridge Structural Analysis', 'Analyze structural integrity of three railway bridges', 'high', 'in_progress', '2025-07-05', '2025-07-20', NULL, NULL, NOW()),
(16, 5, 3, 'Safety Protocol Review', 'Review and update railway safety protocols', 'high', 'pending', '2025-07-10', '2025-07-25', NULL, NULL, NOW());

-- Student 6 Tasks (Grace Muthoni - Nursing)
INSERT INTO `tasks` (`task_id`, `student_id`, `supervisor_id`, `title`, `description`, `priority`, `status`, `assigned_date`, `due_date`, `completed_date`, `supervisor_feedback`, `created_at`) VALUES
(17, 6, 4, 'Patient Care Documentation', 'Document patient care procedures for 5 patients', 'high', 'completed', '2025-07-15', '2025-07-25', '2025-07-23', 'Excellent documentation. Very professional.', NOW()),
(18, 6, 4, 'Ward Inventory Management', 'Conduct inventory of medical supplies in Ward 3', 'medium', 'in_progress', '2025-07-20', '2025-07-30', NULL, NULL, NOW()),
(19, 6, 4, 'Patient Education Materials', 'Create patient education materials for post-operative care', 'medium', 'pending', '2025-07-25', '2025-08-10', NULL, NULL, NOW());

-- Student 7 Tasks (Peter Njoroge - Accounting)
INSERT INTO `tasks` (`task_id`, `student_id`, `supervisor_id`, `title`, `description`, `priority`, `status`, `assigned_date`, `due_date`, `completed_date`, `supervisor_feedback`, `created_at`) VALUES
(20, 7, 2, 'Audit Trail Analysis', 'Analyze audit trail for Q2 financial transactions', 'urgent', 'completed', '2025-08-01', '2025-08-10', '2025-08-08', 'Great attention to detail. Found 3 discrepancies.', NOW()),
(21, 7, 2, 'Tax Preparation Assistance', 'Assist in preparing tax returns for 10 clients', 'high', 'in_progress', '2025-08-05', '2025-08-20', NULL, NULL, NOW()),
(22, 7, 2, 'Financial Ratio Analysis', 'Calculate and analyze financial ratios for key clients', 'medium', 'pending', '2025-08-10', '2025-08-25', NULL, NULL, NOW());

-- ============================================
-- INSERT SKILLS
-- ============================================

-- Student 1 Skills
INSERT INTO `skills` (`skill_id`, `student_id`, `skill_name`, `proficiency_level`, `acquired_from`, `verified_by`, `verified_at`, `created_at`) VALUES
(1, 1, 'Tour Guiding', 'advanced', 'On-the-job training at Sarova Hotels', 1, NOW(), NOW()),
(2, 1, 'Customer Service', 'advanced', 'Guest handling experience', 1, NOW(), NOW()),
(3, 1, 'Public Speaking', 'intermediate', 'Tour commentary practice', NULL, NULL, NOW()),
(4, 1, 'Swahili Language', 'intermediate', 'Language training', NULL, NULL, NOW());

-- Student 2 Skills
INSERT INTO `skills` (`skill_id`, `student_id`, `skill_name`, `proficiency_level`, `acquired_from`, `verified_by`, `verified_at`, `created_at`) VALUES
(5, 2, 'Market Research', 'advanced', 'Market analysis project', 2, NOW(), NOW()),
(6, 2, 'Social Media Marketing', 'intermediate', 'Campaign management', 2, NOW(), NOW()),
(7, 2, 'Data Analysis', 'intermediate', 'Market research data', NULL, NULL, NOW()),
(8, 2, 'Content Creation', 'advanced', 'Social media content', 2, NOW(), NOW());

-- Student 3 Skills
INSERT INTO `skills` (`skill_id`, `student_id`, `skill_name`, `proficiency_level`, `acquired_from`, `verified_by`, `verified_at`, `created_at`) VALUES
(9, 3, 'SQL Optimization', 'advanced', 'Database optimization project', 1, NOW(), NOW()),
(10, 3, 'Network Security', 'intermediate', 'Security audit training', 1, NOW(), NOW()),
(11, 3, 'Python Programming', 'intermediate', 'Scripting tasks', NULL, NULL, NOW()),
(12, 3, 'System Administration', 'intermediate', 'Server maintenance', NULL, NULL, NOW());

-- Student 4 Skills
INSERT INTO `skills` (`skill_id`, `student_id`, `skill_name`, `proficiency_level`, `acquired_from`, `verified_by`, `verified_at`, `created_at`) VALUES
(13, 4, 'HR Policies', 'advanced', 'Policy review project', 2, NOW(), NOW()),
(14, 4, 'Recruitment', 'intermediate', 'Recruitment assistance', 2, NOW(), NOW()),
(15, 4, 'Employee Relations', 'intermediate', 'Employee engagement', NULL, NULL, NOW()),
(16, 4, 'Training Coordination', 'intermediate', 'Training program support', NULL, NULL, NOW());

-- Student 5 Skills
INSERT INTO `skills` (`skill_id`, `student_id`, `skill_name`, `proficiency_level`, `acquired_from`, `verified_by`, `verified_at`, `created_at`) VALUES
(17, 5, 'Structural Inspection', 'advanced', 'Bridge inspection project', 3, NOW(), NOW()),
(18, 5, 'Project Management', 'intermediate', 'Track maintenance project', 3, NOW(), NOW()),
(19, 5, 'CAD Software', 'intermediate', 'Technical drawing', NULL, NULL, NOW()),
(20, 5, 'Safety Compliance', 'intermediate', 'Safety audit', NULL, NULL, NOW());

-- Student 6 Skills
INSERT INTO `skills` (`skill_id`, `student_id`, `skill_name`, `proficiency_level`, `acquired_from`, `verified_by`, `verified_at`, `created_at`) VALUES
(21, 6, 'Patient Assessment', 'intermediate', 'Ward rotations', 4, NOW(), NOW()),
(22, 6, 'Medical Documentation', 'advanced', 'Patient records', 4, NOW(), NOW()),
(23, 6, 'Vital Signs Monitoring', 'advanced', 'Clinical practice', 4, NOW(), NOW()),
(24, 6, 'Patient Communication', 'intermediate', 'Patient interaction', NULL, NULL, NOW());

-- Student 7 Skills
INSERT INTO `skills` (`skill_id`, `student_id`, `skill_name`, `proficiency_level`, `acquired_from`, `verified_by`, `verified_at`, `created_at`) VALUES
(25, 7, 'Audit Procedures', 'advanced', 'Audit trail analysis', 2, NOW(), NOW()),
(26, 7, 'Tax Preparation', 'intermediate', 'Tax return assistance', 2, NOW(), NOW()),
(27, 7, 'Financial Analysis', 'intermediate', 'Ratio analysis', NULL, NULL, NOW()),
(28, 7, 'Excel Advanced', 'advanced', 'Data analysis', 2, NOW(), NOW());

-- ============================================
-- INSERT FEEDBACK
-- ============================================

-- Student to Supervisor Feedback
INSERT INTO `feedback` (`feedback_id`, `student_id`, `supervisor_id`, `type`, `rating`, `comments`, `suggestions`, `is_public`, `submitted_at`) VALUES
(1, 1, 1, 'student_to_supervisor', 5, 'Dr. Kamau has been an excellent supervisor. He provides clear guidance and is always available for consultation.', 'Continue with the weekly check-ins, they are very helpful.', 1, NOW()),
(2, 2, 2, 'student_to_supervisor', 5, 'Prof. Mwangi is very knowledgeable and provides practical insights from her industry experience.', 'Maybe more hands-on projects would be beneficial.', 1, NOW()),
(3, 3, 1, 'student_to_supervisor', 4, 'Good supervision. Very helpful with technical problems.', 'Sometimes responses to emails take a bit long.', 0, NOW()),
(4, 4, 2, 'student_to_supervisor', 5, 'Excellent supervisor. Very supportive and encouraging.', 'No suggestions, everything is great.', 1, NOW()),
(5, 5, 3, 'student_to_supervisor', 5, 'Dr. Ochieng provides excellent technical guidance and ensures safety protocols are followed.', 'More site visits would be appreciated.', 1, NOW());

-- Supervisor to Student Feedback
INSERT INTO `feedback` (`feedback_id`, `student_id`, `supervisor_id`, `type`, `rating`, `comments`, `suggestions`, `is_public`, `submitted_at`) VALUES
(6, 1, 1, 'supervisor_to_student', 5, 'Owen is an exceptional student. He is proactive, eager to learn, and delivers high-quality work.', 'Keep building on your public speaking skills.', 1, NOW()),
(7, 2, 2, 'supervisor_to_student', 5, 'Mary has shown great initiative and creativity in her marketing assignments.', 'Continue developing data analysis skills.', 1, NOW()),
(8, 3, 1, 'supervisor_to_student', 4, 'James is technically competent and delivers on time.', 'Could improve documentation practices.', 0, NOW()),
(9, 4, 2, 'supervisor_to_student', 5, 'Sarah is very organized and detail-oriented. Excellent HR potential.', 'Work on confidence in meetings.', 1, NOW()),
(10, 5, 3, 'supervisor_to_student', 4, 'David shows good engineering fundamentals and safety awareness.', 'Need to improve report writing skills.', 1, NOW()),
(11, 6, 4, 'supervisor_to_student', 5, 'Grace is compassionate and professional with patients. Excellent nursing skills.', 'Continue developing clinical judgment.', 1, NOW()),
(12, 7, 2, 'supervisor_to_student', 5, 'Peter is meticulous with numbers and shows strong analytical skills.', 'Great work. Keep up the pace.', 1, NOW());

-- ============================================
-- INSERT MESSAGES
-- ============================================

-- Messages between students and supervisors
INSERT INTO `messages` (`message_id`, `sender_id`, `receiver_id`, `subject`, `message`, `is_read`, `created_at`) VALUES
(1, 8, 3, 'Question about task deadline', 'Good morning Dr. Kamau. I have a question about the deadline for the Swahili phrases task. Can I get an extension until July 5th?', 1, NOW() - INTERVAL 5 DAY),
(2, 3, 8, 'Re: Question about task deadline', 'Good morning Owen. Yes, that extension is fine. Let me know if you need any resources.', 1, NOW() - INTERVAL 5 DAY),
(3, 8, 3, 'Tour itinerary draft', 'Good afternoon Dr. Kamau. I have completed the draft of the 3-day tour itinerary. Could you please review it when you have time?', 1, NOW() - INTERVAL 3 DAY),
(4, 3, 8, 'Re: Tour itinerary draft', 'Excellent work Owen! The itinerary looks great. I\'ve made a few suggestions in the attached document.', 1, NOW() - INTERVAL 3 DAY),
(5, 8, 3, 'Thanks for the feedback', 'Thank you for the quick feedback. I\'ll implement the suggestions right away.', 1, NOW() - INTERVAL 2 DAY),
(6, 9, 4, 'Social media campaign ideas', 'Good morning Prof. Mwangi. I\'ve developed some creative ideas for the social media campaign. Can we discuss them in our next meeting?', 1, NOW() - INTERVAL 4 DAY),
(7, 4, 9, 'Re: Social media campaign ideas', 'Good morning Mary. Yes, let\'s discuss on Friday at 10am. Send me a brief summary before then.', 1, NOW() - INTERVAL 4 DAY),
(8, 9, 4, 'Campaign summary', 'Attached is the summary of my social media campaign ideas. Looking forward to our discussion on Friday.', 1, NOW() - INTERVAL 3 DAY),
(9, 4, 9, 'Re: Campaign summary', 'Great ideas Mary! Very creative. See you Friday.', 1, NOW() - INTERVAL 3 DAY),
(10, 10, 3, 'Database optimization complete', 'Hello Dr. Kamau. I have completed the database optimization task. The queries are now running 40% faster.', 1, NOW() - INTERVAL 2 DAY),
(11, 3, 10, 'Re: Database optimization complete', 'Excellent work James! That\'s impressive improvement. I\'ll review the changes tomorrow.', 1, NOW() - INTERVAL 2 DAY),
(12, 10, 3, 'Security audit question', 'I have a question about the network security audit. Which tools should I use for vulnerability scanning?', 0, NOW() - INTERVAL 1 DAY),
(13, 11, 4, 'Employee handbook update', 'Good morning Prof. Mwangi. I\'ve completed the employee handbook update. Attached is the revised version.', 1, NOW() - INTERVAL 3 DAY),
(14, 4, 11, 'Re: Employee handbook update', 'Excellent work Sarah! Very thorough updates. I\'ll review and provide feedback by Friday.', 1, NOW() - INTERVAL 3 DAY),
(15, 11, 4, 'Recruitment process draft', 'Attached is the draft of the recruitment process documentation. Please let me know if any changes are needed.', 0, NOW() - INTERVAL 1 DAY),
(16, 12, 5, 'Track inspection report', 'Good morning Dr. Ochieng. The track inspection report is ready for your review. I\'ve identified 3 areas needing maintenance.', 1, NOW() - INTERVAL 4 DAY),
(17, 5, 12, 'Re: Track inspection report', 'Good work David. I\'ll review the report and schedule maintenance for those areas.', 1, NOW() - INTERVAL 4 DAY),
(18, 12, 5, 'Bridge structural analysis', 'I\'ve started the bridge structural analysis. Do you have any previous inspection reports I can reference?', 0, NOW() - INTERVAL 2 DAY),
(19, 13, 6, 'Patient care documentation', 'Good morning Dr. Atieno. I have completed the documentation for the 5 assigned patients. Please review when you can.', 1, NOW() - INTERVAL 5 DAY),
(20, 6, 13, 'Re: Patient care documentation', 'Very thorough documentation Grace. Excellent work!', 1, NOW() - INTERVAL 5 DAY),
(21, 13, 6, 'Inventory management update', 'The ward inventory is now complete. We are running low on bandages and antiseptic.', 0, NOW() - INTERVAL 1 DAY),
(22, 14, 4, 'Audit trail analysis', 'Good morning Prof. Mwangi. I\'ve completed the audit trail analysis and found 3 discrepancies. Please see attached report.', 1, NOW() - INTERVAL 3 DAY),
(23, 4, 14, 'Re: Audit trail analysis', 'Excellent find Peter! I\'ll follow up on these discrepancies. Great attention to detail.', 1, NOW() - INTERVAL 3 DAY),
(24, 14, 4, 'Tax returns update', 'I have completed 5 of the 10 tax returns. Will finish the rest by the deadline.', 0, NOW() - INTERVAL 1 DAY);

-- ============================================
-- INSERT MID-TERM EVALUATIONS
-- ============================================

INSERT INTO `evaluations` (`evaluation_id`, `student_id`, `supervisor_id`, `evaluation_type`, `evaluation_date`, `technical_skills`, `communication_skills`, `professionalism`, `initiative`, `teamwork`, `problem_solving`, `punctuality`, `total_score`, `grade`, `strengths`, `areas_for_improvement`, `supervisor_comments`, `recommendations`, `submitted_at`) VALUES
(1, 1, 1, 'midterm', '2025-07-15', 85, 90, 95, 80, 85, 85, 90, 87.14, 'B', 'Excellent customer service skills, very professional demeanor, good knowledge of tourism industry', 'Could improve on handling difficult situations independently, needs to work on time management', 'Owen has shown great potential as a tour guide. He is enthusiastic and learns quickly.', 'Continue building confidence in public speaking. Consider taking advanced tour guide training.', NOW()),
(2, 2, 2, 'midterm', '2025-08-01', 80, 95, 90, 90, 95, 85, 95, 90.00, 'A', 'Exceptional creativity, excellent communication skills, great team player, proactive', 'Technical skills in data analysis need improvement', 'Mary is one of the best interns we\'ve had. Her marketing ideas are innovative and practical.', 'Consider specializing in digital marketing. Great potential for a career in marketing.', NOW()),
(3, 3, 1, 'midterm', '2025-07-20', 95, 75, 85, 85, 80, 95, 90, 86.43, 'B', 'Excellent technical skills, strong problem-solving abilities, good understanding of database systems', 'Communication skills need improvement, particularly in documentation', 'James is technically very competent but needs to work on documenting his work for others to understand.', 'Focus on improving documentation and communication skills. Consider technical writing courses.', NOW()),
(4, 4, 2, 'midterm', '2025-08-05', 75, 85, 95, 85, 90, 80, 95, 86.43, 'B', 'Very organized, excellent attention to detail, strong work ethic, professional demeanor', 'Could be more confident in meetings, technical HR systems knowledge needs improvement', 'Sarah is very reliable and produces high-quality work. She would benefit from more exposure to HR systems.', 'Work on building confidence in group settings. Consider HR information systems training.', NOW()),
(5, 5, 3, 'midterm', '2025-08-10', 90, 70, 95, 85, 85, 90, 95, 87.14, 'B', 'Excellent engineering fundamentals, strong safety awareness, good practical skills', 'Report writing needs significant improvement, could be more assertive', 'David has strong practical engineering skills but struggles with written communication.', 'Focus on technical writing and report preparation. Consider engineering communication workshops.', NOW()),
(6, 6, 4, 'midterm', '2025-08-15', 85, 95, 95, 85, 95, 85, 95, 90.71, 'A', 'Excellent patient care skills, very compassionate, great communication with patients, strong team player', 'Could improve on speed of documentation, needs more exposure to complex cases', 'Grace is a natural nurse. Patients and staff alike appreciate her compassionate approach.', 'Continue developing clinical judgment through exposure to diverse cases.', NOW()),
(7, 7, 2, 'midterm', '2025-09-01', 95, 80, 95, 85, 80, 95, 95, 89.29, 'B', 'Exceptional attention to detail, strong analytical skills, excellent with numbers, very thorough', 'Communication skills could be improved, particularly in explaining findings to clients', 'Peter is meticulous and produces excellent work. He would benefit from more client interaction.', 'Focus on developing client communication skills. Consider presentation skills training.', NOW()),
(8, 8, 5, 'midterm', '2025-09-15', 85, 90, 95, 85, 95, 85, 95, 90.00, 'A', 'Excellent understanding of educational principles, very creative, strong research skills', 'Could be more confident in presenting ideas, needs to work on time management', 'Elizabeth has shown great potential in curriculum development. Her research is thorough and insightful.', 'Continue developing presentation skills. Consider educational leadership roles.', NOW());

-- ============================================
-- INSERT ATTENDANCE RECORDS (EXTENSIVE)
-- ============================================

-- Student 1: Owen Oyaro (Tour Guide) - 60 days of attendance (June - August)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `challenges_faced`, `achievements`, `supervisor_verification`, `supervisor_feedback`, `supervisor_id`, `verified_at`, `created_at`) VALUES
-- June 2025 (20 days)
(1, 1, '2025-06-01', '08:00:00', '17:00:00', 9.00, 'Guest check-in procedures and orientation', 'Customer service, check-in systems, communication', 'Learning the booking system was challenging initially', 'Successfully handled 20 guest check-ins independently', 'verified', 'Great start! Owen showed excellent initiative.', 1, NOW(), NOW()),
(2, 1, '2025-06-02', '08:15:00', '17:15:00', 9.00, 'Tour guide training and script learning', 'Tour guiding techniques, public speaking', 'Memorizing historical facts took time', 'Memorized 5 major tour scripts', 'verified', 'Good progress with memorization.', 1, NOW(), NOW()),
(3, 1, '2025-06-03', '08:30:00', '17:30:00', 9.00, 'Accompanied senior guide on city tour', 'Tour guiding, time management', 'Keeping up with experienced guide pace', 'Completed full city tour without errors', 'verified', 'Very observant and learned quickly.', 1, NOW(), NOW()),
(4, 1, '2025-06-04', '08:45:00', '17:45:00', 9.00, 'Learned about Nairobi National Park routes', 'Wildlife knowledge, route planning', 'Identifying different animal species', 'Correctly identified 15 wildlife species', 'verified', 'Good knowledge of wildlife.', 1, NOW(), NOW()),
(5, 1, '2025-06-05', '08:20:00', '17:20:00', 9.00, 'Practiced tour commentary', 'Public speaking, storytelling', 'Nervousness when speaking', 'Delivered 10-minute commentary to staff', 'verified', 'Confidence is growing steadily.', 1, NOW(), NOW()),
(6, 1, '2025-06-06', '08:10:00', '17:10:00', 9.00, 'Assisted with airport transfers', 'Logistics, coordination', 'Managing multiple pickups simultaneously', 'Coordinated 5 airport transfers smoothly', 'verified', 'Excellent organizational skills.', 1, NOW(), NOW()),
(7, 1, '2025-06-07', '08:25:00', '17:25:00', 9.00, 'Learned about Kenyan culture and traditions', 'Cultural knowledge, storytelling', 'Understanding different tribal customs', 'Created cultural fact sheet for tourists', 'verified', 'Very thorough research.', 1, NOW(), NOW()),
(8, 1, '2025-06-08', '08:35:00', '17:35:00', 9.00, 'Practiced Swahili phrases with guests', 'Language skills, communication', 'Pronunciation difficulties', 'Learned 30 new Swahili phrases', 'verified', 'Language improvement noticeable.', 1, NOW(), NOW()),
(9, 1, '2025-06-09', '08:40:00', '17:40:00', 9.00, 'Assisted with safari booking', 'Booking systems, customer service', 'System navigation was complex', 'Successfully booked 3 safari tours', 'verified', 'Quick learner with systems.', 1, NOW(), NOW()),
(10, 1, '2025-06-10', '08:50:00', '17:50:00', 9.00, 'Led mini-tour for staff evaluation', 'Leadership, confidence', 'Managing group dynamics', 'Received positive feedback from staff', 'verified', 'Natural leadership abilities.', 1, NOW(), NOW()),
(11, 1, '2025-06-11', '08:15:00', '17:15:00', 9.00, 'Handled guest complaints', 'Problem-solving, diplomacy', 'Dealing with difficult guests', 'Resolved 3 guest complaints successfully', 'verified', 'Excellent conflict resolution skills.', 1, NOW(), NOW()),
(12, 1, '2025-06-12', '08:20:00', '17:20:00', 9.00, 'Learned about Kenyan history', 'Historical knowledge, storytelling', 'Remembering dates and events', 'Created timeline of Kenyan history', 'verified', 'Good research skills.', 1, NOW(), NOW()),
(13, 1, '2025-06-13', '08:25:00', '17:25:00', 9.00, 'Assisted with hotel check-ins', 'Front desk operations, customer service', 'Multitasking under pressure', 'Handled 15 check-ins smoothly', 'verified', 'Very efficient at front desk.', 1, NOW(), NOW()),
(14, 1, '2025-06-14', '08:30:00', '17:30:00', 9.00, 'Tour of Karen Blixen Museum', 'Historical knowledge, guiding', 'Answering detailed historical questions', 'Led successful museum tour', 'verified', 'Excellent historical knowledge.', 1, NOW(), NOW()),
(15, 1, '2025-06-15', '08:35:00', '17:35:00', 9.00, 'Led small group tour independently', 'Leadership, tour guiding', 'Managing diverse group interests', 'Completed first independent tour', 'verified', 'Milestone achievement! Great job.', 1, NOW(), NOW()),
(16, 1, '2025-06-16', '08:40:00', '17:40:00', 9.00, 'Handled customer complaints', 'Problem-solving, customer service', 'Language barrier with some guests', 'Resolved all complaints successfully', 'verified', 'Great patience with difficult guests.', 1, NOW(), NOW()),
(17, 1, '2025-06-17', '08:45:00', '17:45:00', 9.00, 'Tour scheduling and coordination', 'Scheduling, organization', 'Managing multiple tour requests', 'Created efficient tour schedule', 'verified', 'Very organized approach.', 1, NOW(), NOW()),
(18, 1, '2025-06-18', '08:50:00', '17:50:00', 9.00, 'Multi-language tour practice', 'Languages, communication', 'Switching between languages', 'Practiced tours in English and Swahili', 'verified', 'Language skills improving.', 1, NOW(), NOW()),
(19, 1, '2025-06-19', '08:55:00', '17:55:00', 9.00, 'Cultural site guide preparation', 'Cultural knowledge, storytelling', 'Researching lesser-known facts', 'Created guide for 3 cultural sites', 'verified', 'Very thorough preparation.', 1, NOW(), NOW()),
(20, 1, '2025-06-20', '09:00:00', '18:00:00', 9.00, 'Wildlife conservation education', 'Conservation, environmental awareness', 'Explaining complex concepts simply', 'Conducted conservation talk to guests', 'verified', 'Passionate about conservation.', 1, NOW(), NOW()),

-- July 2025 (20 days)
(21, 1, '2025-07-01', '08:00:00', '17:00:00', 9.00, 'Led full-day Nairobi city tour', 'Tour guiding, time management', 'Managing time across multiple sites', 'Completed tour with 15 satisfied guests', 'verified', 'Excellent full-day tour management.', 1, NOW(), NOW()),
(22, 1, '2025-07-02', '08:15:00', '17:15:00', 9.00, 'Handled group of 25 tourists', 'Large group management, leadership', 'Keeping large group together', 'Successfully managed large group', 'verified', 'Great with large groups.', 1, NOW(), NOW()),
(23, 1, '2025-07-03', '08:20:00', '17:20:00', 9.00, 'Learned about Kenyan wildlife', 'Wildlife knowledge, conservation', 'Identifying animals in wild', 'Identified 20 wildlife species', 'verified', 'Good wildlife knowledge.', 1, NOW(), NOW()),
(24, 1, '2025-07-04', '08:25:00', '17:25:00', 9.00, 'Assisted with safari preparations', 'Logistics, planning', 'Ensuring all supplies were ready', 'Prepared for 3 safari trips', 'verified', 'Very thorough preparation.', 1, NOW(), NOW()),
(25, 1, '2025-07-05', '08:30:00', '17:30:00', 9.00, 'Led tour to Nairobi National Park', 'Wildlife guiding, storytelling', 'Spotting animals for guests', 'Spotted "Big Five" for guests', 'verified', 'Excellent wildlife spotting skills.', 1, NOW(), NOW()),
(26, 1, '2025-07-06', '08:35:00', '17:35:00', 9.00, 'Handled emergency situation with guest', 'Crisis management, first aid', 'Guest had medical emergency', 'Provided first aid and arranged hospital', 'verified', 'Calm under pressure. Excellent.', 1, NOW(), NOW()),
(27, 1, '2025-07-07', '08:40:00', '17:40:00', 9.00, 'Learned about Kenyan cuisine', 'Cultural knowledge, food safety', 'Understanding dietary restrictions', 'Created guide to Kenyan foods', 'verified', 'Good cultural knowledge.', 1, NOW(), NOW()),
(28, 1, '2025-07-08', '08:45:00', '17:45:00', 9.00, 'Led tour to Giraffe Centre', 'Wildlife guiding, education', 'Managing excited children', 'Great feedback from families', 'verified', 'Excellent with children.', 1, NOW(), NOW()),
(29, 1, '2025-07-09', '08:50:00', '17:50:00', 9.00, 'Assisted with hotel event planning', 'Event planning, coordination', 'Managing multiple vendors', 'Successful hotel cultural evening', 'verified', 'Great event planning skills.', 1, NOW(), NOW()),
(30, 1, '2025-07-10', '08:55:00', '17:55:00', 9.00, 'Led tour to Bomas of Kenya', 'Cultural guiding, storytelling', 'Explaining tribal dances', 'Guests loved the cultural experience', 'verified', 'Passionate about culture.', 1, NOW(), NOW()),
(31, 1, '2025-07-11', '09:00:00', '18:00:00', 9.00, 'Handled lost luggage situation', 'Problem-solving, customer service', 'Guest distressed about luggage', 'Recovered luggage within 2 hours', 'verified', 'Excellent problem-solving.', 1, NOW(), NOW()),
(32, 1, '2025-07-12', '08:15:00', '17:15:00', 9.00, 'Learned about Kenyan birds', 'Bird watching, nature knowledge', 'Identifying different bird species', 'Identified 30 bird species', 'verified', 'Good bird identification skills.', 1, NOW(), NOW()),
(33, 1, '2025-07-13', '08:20:00', '17:20:00', 9.00, 'Led tour to elephant orphanage', 'Wildlife conservation, education', 'Emotional stories of orphaned elephants', 'Guests donated to conservation', 'verified', 'Great at connecting with guests.', 1, NOW(), NOW()),
(34, 1, '2025-07-14', '08:25:00', '17:25:00', 9.00, 'Assisted with guest photography', 'Photography skills, customer service', 'Using different camera types', 'Took great photos for guests', 'verified', 'Good photography skills.', 1, NOW(), NOW()),
(35, 1, '2025-07-15', '08:30:00', '17:30:00', 9.00, 'Mid-term evaluation preparation', 'Self-assessment, planning', 'Preparing evaluation materials', 'Completed self-evaluation', 'verified', 'Honest self-assessment.', 1, NOW(), NOW()),
(36, 1, '2025-07-16', '08:35:00', '17:35:00', 9.00, 'Led tour to Kazuri Beads', 'Cultural guiding, artisan knowledge', 'Explaining pottery process', 'Guests purchased local crafts', 'verified', 'Good knowledge of local artisans.', 1, NOW(), NOW()),
(37, 1, '2025-07-17', '08:40:00', '17:40:00', 9.00, 'Handled special dietary requests', 'Attention to detail, coordination', 'Communicating with kitchen staff', 'All special requests handled', 'verified', 'Great attention to detail.', 1, NOW(), NOW()),
(38, 1, '2025-07-18', '08:45:00', '17:45:00', 9.00, 'Learned about Kenyan tea and coffee', 'Agricultural knowledge, tasting', 'Understanding different varieties', 'Conducted tea tasting session', 'verified', 'Good knowledge of local products.', 1, NOW(), NOW()),
(39, 1, '2025-07-19', '08:50:00', '17:50:00', 9.00, 'Led tour to Nairobi Railway Museum', 'Historical guiding, storytelling', 'Remembering railway history', 'Engaging stories about railway', 'verified', 'Passionate about history.', 1, NOW(), NOW()),
(40, 1, '2025-07-20', '08:55:00', '17:55:00', 9.00, 'Assisted with group of elderly tourists', 'Special needs handling, patience', 'Slower pace, mobility issues', 'Ensured comfortable experience', 'verified', 'Very patient and caring.', 1, NOW(), NOW()),

-- August 2025 (20 days)
(41, 1, '2025-08-01', '08:00:00', '17:00:00', 9.00, 'Led tour to Great Rift Valley', 'Geographical knowledge, guiding', 'Explaining geological formations', 'Guests amazed by views', 'verified', 'Good geographical knowledge.', 1, NOW(), NOW()),
(42, 1, '2025-08-02', '08:15:00', '17:15:00', 9.00, 'Handled last-minute tour changes', 'Flexibility, problem-solving', 'Weather changed itinerary', 'Adapted tour successfully', 'verified', 'Quick thinking and adaptable.', 1, NOW(), NOW()),
(43, 1, '2025-08-03', '08:20:00', '17:20:00', 9.00, 'Learned about Kenyan politics', 'Current affairs, knowledge', 'Sensitive topics with guests', 'Handled political questions diplomatically', 'verified', 'Good diplomatic skills.', 1, NOW(), NOW()),
(44, 1, '2025-08-04', '08:25:00', '17:25:00', 9.00, 'Led tour to Lake Naivasha', 'Nature guiding, boat handling', 'Boat navigation in windy conditions', 'Safe and enjoyable boat tour', 'verified', 'Good boat handling skills.', 1, NOW(), NOW()),
(45, 1, '2025-08-05', '08:30:00', '17:30:00', 9.00, 'Assisted with honeymoon couple', 'Romantic tour planning, attention', 'Creating special moments', 'Couple delighted with surprise', 'verified', 'Great at creating special experiences.', 1, NOW(), NOW()),
(46, 1, '2025-08-06', '08:35:00', '17:35:00', 9.00, 'Learned about Kenyan sports', 'Sports knowledge, engagement', 'Explaining Kenyan running success', 'Guests inspired by stories', 'verified', 'Good knowledge of athletics.', 1, NOW(), NOW()),
(47, 1, '2025-08-07', '08:40:00', '17:40:00', 9.00, 'Led tour to Hell\'s Gate', 'Adventure guiding, safety', 'Managing cycling in national park', 'Safe and fun cycling experience', 'verified', 'Good adventure guide skills.', 1, NOW(), NOW()),
(48, 1, '2025-08-08', '08:45:00', '17:45:00', 9.00, 'Handled lost child situation', 'Emergency handling, calmness', 'Child separated from parents', 'Reunited child with parents', 'verified', 'Handled emergency excellently.', 1, NOW(), NOW()),
(49, 1, '2025-08-09', '08:50:00', '17:50:00', 9.00, 'Learned about Kenyan music', 'Cultural knowledge, entertainment', 'Learning traditional songs', 'Sang for guests during dinner', 'verified', 'Great at entertaining guests.', 1, NOW(), NOW()),
(50, 1, '2025-08-10', '08:55:00', '17:55:00', 9.00, 'Led tour to Mount Kenya region', 'Mountain guiding, trekking', 'High altitude challenges', 'Successful trek to viewpoint', 'verified', 'Good fitness and guiding skills.', 1, NOW(), NOW()),
(51, 1, '2025-08-11', '09:00:00', '18:00:00', 9.00, 'Assisted with wildlife photography tour', 'Photography skills, patience', 'Waiting for perfect shots', 'Guests got amazing photos', 'verified', 'Great patience with photographers.', 1, NOW(), NOW()),
(52, 1, '2025-08-12', '08:15:00', '17:15:00', 9.00, 'Learned about Kenyan conservation efforts', 'Conservation knowledge, passion', 'Understanding complex conservation issues', 'Guests inspired to donate', 'verified', 'Passionate about conservation.', 1, NOW(), NOW()),
(53, 1, '2025-08-13', '08:20:00', '17:20:00', 9.00, 'Led tour to Amboseli National Park', 'Wildlife guiding, photography', 'Spotting wildlife in vast area', 'Guests saw elephants and lions', 'verified', 'Excellent wildlife spotting.', 1, NOW(), NOW()),
(54, 1, '2025-08-14', '08:25:00', '17:25:00', 9.00, 'Handled VIP guest tour', 'High-end service, attention', 'Meeting high expectations', 'VIP guest gave excellent feedback', 'verified', 'Handled VIP with professionalism.', 1, NOW(), NOW()),
(55, 1, '2025-08-15', '08:30:00', '17:30:00', 9.00, 'Learned about Kenyan festivals', 'Cultural knowledge, planning', 'Understanding different celebrations', 'Guests invited to local festival', 'verified', 'Good cultural knowledge.', 1, NOW(), NOW()),
(56, 1, '2025-08-16', '08:35:00', '17:35:00', 9.00, 'Led tour to Masai Mara', 'Safari guiding, wildlife knowledge', 'Long drive, rough roads', 'Guests saw wildebeest migration', 'verified', 'Excellent safari guide.', 1, NOW(), NOW()),
(57, 1, '2025-08-17', '08:40:00', '17:40:00', 9.00, 'Assisted with guest wedding proposal', 'Romantic planning, surprise', 'Keeping secret from partner', 'Successful proposal, happy couple', 'verified', 'Created magical moment.', 1, NOW(), NOW()),
(58, 1, '2025-08-18', '08:45:00', '17:45:00', 9.00, 'Learned about Kenyan fashion', 'Fashion knowledge, culture', 'Understanding traditional dress', 'Guests bought local clothing', 'verified', 'Good knowledge of local crafts.', 1, NOW(), NOW()),
(59, 1, '2025-08-19', '08:50:00', '17:50:00', 9.00, 'Led final tour of attachment', 'Summary, reflection', 'Saying goodbye to guests', 'Received standing ovation', 'verified', 'Ended on a high note!', 1, NOW(), NOW()),
(60, 1, '2025-08-20', '08:55:00', '17:55:00', 9.00, 'Final report preparation', 'Documentation, reflection', 'Summarizing 3 months experience', 'Completed comprehensive report', 'verified', 'Excellent final report.', 1, NOW(), NOW());

-- ============================================
-- INSERT SYSTEM SETTINGS
-- ============================================

INSERT INTO `system_settings` (`setting_id`, `setting_key`, `setting_value`, `setting_type`, `category`, `description`) VALUES
(1, 'site_name', 'KCA University CAMS', 'string', 'general', 'Name of the system'),
(2, 'site_email', 'cams@kca.ac.ke', 'string', 'general', 'System email address'),
(3, 'attachment_duration', '3', 'integer', 'attachments', 'Default attachment duration in months'),
(4, 'max_upload_size', '10', 'integer', 'uploads', 'Maximum upload size in MB'),
(5, 'allow_registration', '1', 'boolean', 'general', 'Allow new user registration'),
(6, 'require_email_verification', '1', 'boolean', 'security', 'Require email verification'),
(7, 'default_student_status', 'pending', 'string', 'students', 'Default student status'),
(8, 'min_attendance_hours', '160', 'integer', 'attendance', 'Minimum required hours for completion'),
(9, 'evaluation_criteria', '{"technical_skills":20,"communication_skills":15,"professionalism":15,"initiative":10,"teamwork":15,"problem_solving":15,"punctuality":10}', 'json', 'evaluations', 'Evaluation criteria weights'),
(10, 'grade_scale', '{"A":85,"B":70,"C":55,"D":40,"F":0}', 'json', 'evaluations', 'Grading scale');

-- ============================================
-- INSERT NOTIFICATIONS
-- ============================================

INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES
(1, 8, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW() - INTERVAL 30 DAY),
(2, 9, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW() - INTERVAL 30 DAY),
(3, 10, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW() - INTERVAL 30 DAY),
(4, 11, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW() - INTERVAL 30 DAY),
(5, 12, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW() - INTERVAL 30 DAY),
(6, 13, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW() - INTERVAL 30 DAY),
(7, 14, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW() - INTERVAL 30 DAY),
(8, 15, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW() - INTERVAL 30 DAY),
(9, 16, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW() - INTERVAL 30 DAY),
(10, 17, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW() - INTERVAL 30 DAY),
(11, 18, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW() - INTERVAL 30 DAY),
(12, 19, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW() - INTERVAL 30 DAY),
(13, 20, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW() - INTERVAL 30 DAY),
(14, 21, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW() - INTERVAL 30 DAY),
(15, 22, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW() - INTERVAL 30 DAY),
(16, 23, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW() - INTERVAL 30 DAY),
(17, 24, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW() - INTERVAL 30 DAY),
(18, 25, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW() - INTERVAL 30 DAY),
(19, 26, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW() - INTERVAL 30 DAY),
(20, 27, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW() - INTERVAL 30 DAY),
(21, 28, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW() - INTERVAL 30 DAY),
(22, 29, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW() - INTERVAL 30 DAY),
(23, 30, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW() - INTERVAL 30 DAY),
(24, 8, 'New Message from Supervisor', 'You have a new message from Dr. John Kamau regarding your task deadline', 'info', 1, NOW() - INTERVAL 5 DAY),
(25, 9, 'New Message from Supervisor', 'You have a new message from Prof. Mary Mwangi about the social media campaign', 'info', 1, NOW() - INTERVAL 4 DAY),
(26, 10, 'Task Completed', 'Your database optimization task has been marked as completed', 'success', 1, NOW() - INTERVAL 2 DAY),
(27, 11, 'Feedback Received', 'Your supervisor has submitted feedback on your performance', 'info', 0, NOW() - INTERVAL 1 DAY),
(28, 8, 'Mid-term Evaluation', 'Your mid-term evaluation has been submitted. Please review it in the evaluations section.', 'warning', 0, NOW()),
(29, 9, 'Mid-term Evaluation', 'Your mid-term evaluation has been submitted. Please review it in the evaluations section.', 'warning', 0, NOW()),
(30, 10, 'Mid-term Evaluation', 'Your mid-term evaluation has been submitted. Please review it in the evaluations section.', 'warning', 0, NOW()),
(31, 11, 'Mid-term Evaluation', 'Your mid-term evaluation has been submitted. Please review it in the evaluations section.', 'warning', 0, NOW()),
(32, 12, 'Mid-term Evaluation', 'Your mid-term evaluation has been submitted. Please review it in the evaluations section.', 'warning', 0, NOW()),
(33, 13, 'Mid-term Evaluation', 'Your mid-term evaluation has been submitted. Please review it in the evaluations section.', 'warning', 0, NOW()),
(34, 14, 'Mid-term Evaluation', 'Your mid-term evaluation has been submitted. Please review it in the evaluations section.', 'warning', 0, NOW()),
(35, 15, 'Mid-term Evaluation', 'Your mid-term evaluation has been submitted. Please review it in the evaluations section.', 'warning', 0, NOW()),
(36, 3, 'New Message from Student', 'You have a new message from Owen Oyaro', 'info', 1, NOW() - INTERVAL 3 DAY),
(37, 4, 'New Message from Student', 'You have a new message from Mary Akinyi', 'info', 1, NOW() - INTERVAL 3 DAY),
(38, 3, 'New Message from Student', 'You have a new message from James Kariuki', 'info', 0, NOW() - INTERVAL 1 DAY),
(39, 4, 'New Message from Student', 'You have a new message from Sarah Wanjiku', 'info', 0, NOW() - INTERVAL 1 DAY),
(40, 5, 'New Message from Student', 'You have a new message from David Odhiambo', 'info', 0, NOW() - INTERVAL 2 DAY),
(41, 8, 'Attendance Verified', 'Your attendance for June has been verified. Great work!', 'success', 1, NOW()),
(42, 9, 'Attendance Verified', 'Your attendance for June has been verified. Good progress!', 'success', 1, NOW()),
(43, 10, 'Attendance Verified', 'Your attendance for June has been verified. Keep it up!', 'success', 1, NOW()),
(44, 8, 'Monthly Feedback', 'Your supervisor has provided feedback for July attendance', 'info', 0, NOW()),
(45, 8, 'Milestone Achieved', 'Congratulations! You have completed 60 days of attendance', 'success', 0, NOW());

-- ============================================
-- SET AUTO_INCREMENT VALUES
-- ============================================

ALTER TABLE `users` AUTO_INCREMENT = 31;
ALTER TABLE `students` AUTO_INCREMENT = 24;
ALTER TABLE `applications` AUTO_INCREMENT = 24;
ALTER TABLE `documents` AUTO_INCREMENT = 70;
ALTER TABLE `assignments` AUTO_INCREMENT = 24;
ALTER TABLE `tasks` AUTO_INCREMENT = 23;
ALTER TABLE `skills` AUTO_INCREMENT = 29;
ALTER TABLE `feedback` AUTO_INCREMENT = 13;
ALTER TABLE `messages` AUTO_INCREMENT = 25;
ALTER TABLE `evaluations` AUTO_INCREMENT = 9;
ALTER TABLE `attendance` AUTO_INCREMENT = 61;
ALTER TABLE `notifications` AUTO_INCREMENT = 46;

-- ============================================
-- FOREIGN KEY CONSTRAINTS
-- ============================================

-- Constraints for students
ALTER TABLE `students`
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `students_ibfk_2` FOREIGN KEY (`supervisor_id`) REFERENCES `supervisors` (`supervisor_id`) ON DELETE SET NULL;

-- Constraints for supervisors
ALTER TABLE `supervisors`
  ADD CONSTRAINT `supervisors_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

-- Constraints for applications
ALTER TABLE `applications`
  ADD CONSTRAINT `applications_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `applications_ibfk_2` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

-- Constraints for attendance
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendance_ibfk_2` FOREIGN KEY (`supervisor_id`) REFERENCES `supervisors` (`supervisor_id`) ON DELETE SET NULL;

-- Constraints for evaluations
ALTER TABLE `evaluations`
  ADD CONSTRAINT `evaluations_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `evaluations_ibfk_2` FOREIGN KEY (`supervisor_id`) REFERENCES `supervisors` (`supervisor_id`) ON DELETE CASCADE;

-- Constraints for documents
ALTER TABLE `documents`
  ADD CONSTRAINT `documents_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `documents_ibfk_2` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

-- Constraints for assignments
ALTER TABLE `assignments`
  ADD CONSTRAINT `assignments_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `assignments_ibfk_2` FOREIGN KEY (`supervisor_id`) REFERENCES `supervisors` (`supervisor_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `assignments_ibfk_3` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

-- Constraints for tasks
ALTER TABLE `tasks`
  ADD CONSTRAINT `tasks_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `tasks_ibfk_2` FOREIGN KEY (`supervisor_id`) REFERENCES `supervisors` (`supervisor_id`) ON DELETE CASCADE;

-- Constraints for skills
ALTER TABLE `skills`
  ADD CONSTRAINT `skills_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `skills_ibfk_2` FOREIGN KEY (`verified_by`) REFERENCES `supervisors` (`supervisor_id`) ON DELETE SET NULL;

-- Constraints for feedback
ALTER TABLE `feedback`
  ADD CONSTRAINT `feedback_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `feedback_ibfk_2` FOREIGN KEY (`supervisor_id`) REFERENCES `supervisors` (`supervisor_id`) ON DELETE CASCADE;

-- Constraints for notifications
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

-- Constraints for messages
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

-- Constraints for logs
ALTER TABLE `logs`
  ADD CONSTRAINT `logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

-- Constraints for reminders
ALTER TABLE `reminders`
  ADD CONSTRAINT `reminders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

COMMIT;