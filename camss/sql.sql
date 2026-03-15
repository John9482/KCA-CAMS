-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
-- Host: 127.0.0.1
-- Generation Time: Mar 10, 2024 at 12:00 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- ============================================
-- CREATE DATABASE
-- ============================================
CREATE DATABASE IF NOT EXISTS `cams_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `cams_db`;

-- ============================================
-- TABLE STRUCTURES
-- ============================================

--
-- Table structure for table `users`
--
CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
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
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `students`
--
CREATE TABLE `students` (
  `student_id` int(11) NOT NULL,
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
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `supervisors`
--
CREATE TABLE `supervisors` (
  `supervisor_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `staff_id` varchar(50) NOT NULL,
  `department` varchar(100) NOT NULL,
  `designation` varchar(100) DEFAULT NULL,
  `max_students` int(11) DEFAULT 5,
  `current_students` int(11) DEFAULT 0,
  `specialization` text DEFAULT NULL,
  `availability` enum('available','limited','full','unavailable') DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `applications`
--
CREATE TABLE `applications` (
  `application_id` int(11) NOT NULL,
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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `attendance`
--
CREATE TABLE `attendance` (
  `attendance_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `check_in` time DEFAULT NULL,
  `check_out` time DEFAULT NULL,
  `hours_worked` decimal(4,2) DEFAULT 0.00,
  `task_description` text DEFAULT NULL,
  `skills_learned` text DEFAULT NULL,
  `supervisor_verification` enum('pending','verified','disputed') DEFAULT 'pending',
  `supervisor_id` int(11) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `evaluations`
--
CREATE TABLE `evaluations` (
  `evaluation_id` int(11) NOT NULL,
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
  `comments` text DEFAULT NULL,
  `recommendations` text DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `documents`
--
CREATE TABLE `documents` (
  `document_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `document_type` enum('logbook','report','certificate','other','letter','cv','insurance') NOT NULL,
  `document_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_size` int(11) DEFAULT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `comments` text DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `assignments`
--
CREATE TABLE `assignments` (
  `assignment_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `supervisor_id` int(11) NOT NULL,
  `assigned_by` int(11) NOT NULL,
  `assignment_date` date NOT NULL,
  `status` enum('active','completed','terminated','transferred') DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `notifications`
--
CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','success','warning','error','system','reminder') DEFAULT 'info',
  `is_read` tinyint(1) DEFAULT 0,
  `related_id` int(11) DEFAULT NULL,
  `related_type` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `messages`
--
CREATE TABLE `messages` (
  `message_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `attachment` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `feedback`
--
CREATE TABLE `feedback` (
  `feedback_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `supervisor_id` int(11) NOT NULL,
  `type` enum('student_to_supervisor','supervisor_to_student','system_feedback') NOT NULL,
  `rating` int(11) DEFAULT NULL,
  `comments` text NOT NULL,
  `suggestions` text DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `system_settings`
--
CREATE TABLE `system_settings` (
  `setting_id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `setting_type` enum('string','integer','boolean','json') DEFAULT 'string',
  `category` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `logs`
--
CREATE TABLE `logs` (
  `log_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `reminders`
--
CREATE TABLE `reminders` (
  `reminder_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `reminder_date` date NOT NULL,
  `reminder_time` time DEFAULT NULL,
  `is_completed` tinyint(1) DEFAULT 0,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================
-- INSERT DEFAULT DATA (Admins & Supervisors)
-- ============================================

--
-- Default admin users (2 admins)
--
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(1, 'admin1', 'admin1.admin@kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'System', 'Administrator', '+254712345678', 'Administration', 'default.png', 'active', 1, NOW()),
(2, 'admin2', 'admin2.admin@kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Jane', 'Doe', '+254712345679', 'ICT Department', 'default.png', 'active', 1, NOW());

--
-- Default supervisors (5 supervisors)
--
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(3, 'supervisor1', 'supervisor1.supervisor@kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'supervisor', 'Dr. John', 'Kamau', '+254722111222', 'Computer Science', 'default.png', 'active', 1, NOW()),
(4, 'supervisor2', 'supervisor2.supervisor@kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'supervisor', 'Prof. Mary', 'Mwangi', '+254722333444', 'Business Administration', 'default.png', 'active', 1, NOW()),
(5, 'supervisor3', 'supervisor3.supervisor@kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'supervisor', 'Dr. Peter', 'Ochieng', '+254722555666', 'Engineering', 'default.png', 'active', 1, NOW()),
(6, 'supervisor4', 'supervisor4.supervisor@kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'supervisor', 'Dr. Sarah', 'Atieno', '+254722777888', 'Health Sciences', 'default.png', 'active', 1, NOW()),
(7, 'supervisor5', 'supervisor5.supervisor@kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'supervisor', 'Dr. James', 'Kiprono', '+254722999000', 'Education', 'default.png', 'active', 1, NOW());

--
-- Supervisor details
--
INSERT INTO `supervisors` (`supervisor_id`, `user_id`, `staff_id`, `department`, `designation`, `max_students`, `current_students`, `specialization`, `availability`) VALUES
(1, 3, 'CS001', 'Computer Science', 'Senior Lecturer', 5, 0, 'Software Engineering, Database Systems, Web Development', 'available'),
(2, 4, 'BA002', 'Business Administration', 'Associate Professor', 5, 0, 'Project Management, Entrepreneurship, Marketing', 'available'),
(3, 5, 'EN003', 'Engineering', 'Lecturer', 5, 0, 'Civil Engineering, Structural Design, Construction Management', 'available'),
(4, 6, 'HS004', 'Health Sciences', 'Senior Lecturer', 5, 0, 'Public Health, Epidemiology, Healthcare Management', 'available'),
(5, 7, 'ED005', 'Education', 'Professor', 5, 0, 'Curriculum Development, Educational Technology, Teacher Training', 'available');

--
-- Default system settings
--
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
-- INSERT 23 STUDENTS (ACTIVE & APPROVED)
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
-- INSERT APPLICATIONS FOR EACH STUDENT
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

-- Application 18: Irene Muthoni - Kenyatta National Hospital (Psych)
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
-- INSERT DOCUMENTS FOR EACH STUDENT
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
-- CREATE ASSIGNMENTS (Supervisor Assignments)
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
-- ATTENDANCE RECORDS FOR STUDENTS
-- ============================================

-- Student 1: Owen Oyaro (Tour Guide - Week 1)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(1, 1, '2025-06-01', '08:00:00', '17:00:00', 9.00, 'Guest check-in procedures and orientation', 'Customer service, check-in systems, communication', 'verified', 1, '2025-06-02 10:00:00', NOW()),
(2, 1, '2025-06-02', '08:15:00', '17:15:00', 9.00, 'Tour guide training and script learning', 'Tour guiding techniques, public speaking', 'verified', 1, '2025-06-03 09:30:00', NOW()),
(3, 1, '2025-06-03', '08:30:00', '17:30:00', 9.00, 'Accompanied senior guide on city tour', 'Tour guiding, time management', 'verified', 1, '2025-06-04 11:15:00', NOW()),
(4, 1, '2025-06-04', '08:45:00', '17:45:00', 9.00, 'Learned about Nairobi National Park routes', 'Wildlife knowledge, route planning', 'verified', 1, '2025-06-05 10:30:00', NOW()),
(5, 1, '2025-06-05', '08:20:00', '17:20:00', 9.00, 'Practiced tour commentary', 'Public speaking, storytelling', 'pending', NULL, NULL, NOW());

-- Student 1: Week 2
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(6, 1, '2025-06-08', '08:10:00', '17:10:00', 9.00, 'Conducted mini-tour for staff evaluation', 'Tour guiding, confidence building', 'verified', 1, '2025-06-09 10:45:00', NOW()),
(7, 1, '2025-06-09', '08:25:00', '17:25:00', 9.00, 'Assisted with airport transfer coordination', 'Logistics, customer service', 'verified', 1, '2025-06-10 09:20:00', NOW()),
(8, 1, '2025-06-10', '08:35:00', '17:35:00', 9.00, 'Learned about safari booking systems', 'Booking software, customer relations', 'verified', 1, '2025-06-11 14:30:00', NOW()),
(9, 1, '2025-06-11', '08:40:00', '17:40:00', 9.00, 'Handled guest inquiries at reception', 'Problem-solving, communication', 'verified', 1, '2025-06-12 11:00:00', NOW()),
(10, 1, '2025-06-12', '08:50:00', '17:50:00', 9.00, 'Participated in staff meeting and training', 'Teamwork, professional development', 'pending', NULL, NULL, NOW());

-- Student 2: Mary Akinyi (Marketing - Week 1)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(11, 2, '2025-06-15', '08:45:00', '17:15:00', 8.50, 'Marketing team meeting and campaign review', 'Marketing strategy, teamwork', 'verified', 2, '2025-06-16 10:30:00', NOW()),
(12, 2, '2025-06-16', '09:00:00', '17:30:00', 8.50, 'Social media content creation', 'Content creation, social media', 'verified', 2, '2025-06-17 09:45:00', NOW()),
(13, 2, '2025-06-17', '08:50:00', '17:20:00', 8.50, 'Market research data analysis', 'Data analysis, Excel skills', 'verified', 2, '2025-06-18 11:15:00', NOW()),
(14, 2, '2025-06-18', '08:55:00', '17:25:00', 8.50, 'Competitor analysis report', 'Research, report writing', 'verified', 2, '2025-06-19 10:00:00', NOW()),
(15, 2, '2025-06-19', '09:05:00', '17:35:00', 8.50, 'Assisted in email marketing campaign', 'Email marketing, copywriting', 'pending', NULL, NULL, NOW());

-- Student 2: Week 2
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(16, 2, '2025-06-22', '08:40:00', '17:10:00', 8.50, 'Created social media graphics', 'Canva, graphic design', 'verified', 2, '2025-06-23 10:30:00', NOW()),
(17, 2, '2025-06-23', '08:45:00', '17:15:00', 8.50, 'Analyzed campaign performance metrics', 'Analytics, reporting', 'verified', 2, '2025-06-24 09:45:00', NOW()),
(18, 2, '2025-06-24', '08:50:00', '17:20:00', 8.50, 'Customer feedback analysis', 'Customer insights, data analysis', 'verified', 2, '2025-06-25 11:30:00', NOW()),
(19, 2, '2025-06-25', '08:55:00', '17:25:00', 8.50, 'Brainstorming new marketing ideas', 'Creativity, teamwork', 'verified', 2, '2025-06-26 10:15:00', NOW()),
(20, 2, '2025-06-26', '09:00:00', '17:30:00', 8.50, 'Prepared presentation for clients', 'Presentation skills, public speaking', 'pending', NULL, NULL, NOW());

-- Student 3: James Kariuki (Computer Science - Week 1)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(21, 3, '2025-06-10', '08:30:00', '17:00:00', 8.50, 'System orientation and network setup', 'Network configuration, IT infrastructure', 'verified', 1, '2025-06-11 09:30:00', NOW()),
(22, 3, '2025-06-11', '08:35:00', '17:05:00', 8.50, 'Database maintenance tasks', 'SQL, database management', 'verified', 1, '2025-06-12 10:45:00', NOW()),
(23, 3, '2025-06-12', '08:40:00', '17:10:00', 8.50, 'Software testing and debugging', 'Testing, debugging, QA', 'verified', 1, '2025-06-13 11:15:00', NOW()),
(24, 3, '2025-06-13', '08:45:00', '17:15:00', 8.50, 'User support and helpdesk', 'Technical support, communication', 'verified', 1, '2025-06-14 10:00:00', NOW()),
(25, 3, '2025-06-14', '08:50:00', '17:20:00', 8.50, 'Documentation of IT procedures', 'Technical writing, documentation', 'pending', NULL, NULL, NOW());

-- Student 4: Sarah Wanjiku (HR - Week 1)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(26, 4, '2025-06-20', '08:15:00', '17:00:00', 8.75, 'HR orientation and policy review', 'HR policies, employee relations', 'verified', 2, '2025-06-21 09:45:00', NOW()),
(27, 4, '2025-06-21', '08:20:00', '17:05:00', 8.75, 'Assisted in recruitment process', 'Recruitment, interviewing', 'verified', 2, '2025-06-22 10:30:00', NOW()),
(28, 4, '2025-06-22', '08:25:00', '17:10:00', 8.75, 'Employee file organization', 'Document management, organization', 'verified', 2, '2025-06-23 11:15:00', NOW()),
(29, 4, '2025-06-23', '08:30:00', '17:15:00', 8.75, 'Onboarding process assistance', 'Employee onboarding, training', 'verified', 2, '2025-06-24 10:00:00', NOW()),
(30, 4, '2025-06-24', '08:35:00', '17:20:00', 8.75, 'HR data entry and management', 'Data entry, HRIS', 'pending', NULL, NULL, NOW());

-- Student 5: David Odhiambo (Engineering - Week 1)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(31, 5, '2025-07-01', '07:45:00', '17:30:00', 9.75, 'Site safety induction and orientation', 'Safety protocols, site procedures', 'verified', 3, '2025-07-02 10:30:00', NOW()),
(32, 5, '2025-07-02', '07:50:00', '17:35:00', 9.75, 'Track inspection and maintenance', 'Track maintenance, inspection', 'verified', 3, '2025-07-03 09:45:00', NOW()),
(33, 5, '2025-07-03', '07:55:00', '17:40:00', 9.75, 'Assisted in structural assessments', 'Structural analysis, engineering principles', 'verified', 3, '2025-07-04 11:15:00', NOW()),
(34, 5, '2025-07-04', '08:00:00', '17:45:00', 9.75, 'Project documentation review', 'Documentation, project management', 'verified', 3, '2025-07-05 10:00:00', NOW()),
(35, 5, '2025-07-05', '08:05:00', '17:50:00', 9.75, 'Site survey and measurements', 'Surveying, measurement techniques', 'pending', NULL, NULL, NOW());

-- Student 6: Grace Muthoni (Nursing - Week 1)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(36, 6, '2025-07-15', '07:30:00', '19:00:00', 11.50, 'Ward orientation and patient care basics', 'Patient care, hospital protocols', 'verified', 4, '2025-07-16 09:30:00', NOW()),
(37, 6, '2025-07-16', '07:35:00', '19:05:00', 11.50, 'Assisted nurses in patient rounds', 'Nursing procedures, patient assessment', 'verified', 4, '2025-07-17 10:45:00', NOW()),
(38, 6, '2025-07-17', '07:40:00', '19:10:00', 11.50, 'Vital signs monitoring', 'Vital signs, patient monitoring', 'verified', 4, '2025-07-18 11:15:00', NOW()),
(39, 6, '2025-07-18', '07:45:00', '19:15:00', 11.50, 'Medication administration observation', 'Medication safety, pharmacology', 'verified', 4, '2025-07-19 10:00:00', NOW()),
(40, 6, '2025-07-19', '07:50:00', '19:20:00', 11.50, 'Patient documentation and records', 'Medical records, documentation', 'pending', NULL, NULL, NOW());

-- Student 7: Peter Njoroge (Accounting - Week 1)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(41, 7, '2025-08-01', '08:15:00', '17:15:00', 9.00, 'Audit procedures and methodology training', 'Auditing, professional standards', 'verified', 2, '2025-08-02 10:30:00', NOW()),
(42, 7, '2025-08-02', '08:20:00', '17:20:00', 9.00, 'Financial statement analysis', 'Financial analysis, Excel', 'verified', 2, '2025-08-03 09:45:00', NOW()),
(43, 7, '2025-08-03', '08:25:00', '17:25:00', 9.00, 'Client engagement preparation', 'Client relations, professional communication', 'verified', 2, '2025-08-04 11:15:00', NOW()),
(44, 7, '2025-08-04', '08:30:00', '17:30:00', 9.00, 'Tax preparation assistance', 'Tax compliance, attention to detail', 'verified', 2, '2025-08-05 10:00:00', NOW()),
(45, 7, '2025-08-05', '08:35:00', '17:35:00', 9.00, 'Internal control review', 'Internal controls, risk assessment', 'pending', NULL, NULL, NOW());

-- Student 8: Elizabeth Atieno (Education - Week 1)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(46, 8, '2025-08-15', '08:00:00', '16:30:00', 8.50, 'Curriculum development workshop', 'Curriculum design, educational planning', 'verified', 5, '2025-08-16 10:30:00', NOW()),
(47, 8, '2025-08-16', '08:05:00', '16:35:00', 8.50, 'Teacher training material preparation', 'Training material development', 'verified', 5, '2025-08-17 09:45:00', NOW()),
(48, 8, '2025-08-17', '08:10:00', '16:40:00', 8.50, 'Educational policy research', 'Policy analysis, research', 'verified', 5, '2025-08-18 11:15:00', NOW()),
(49, 8, '2025-08-18', '08:15:00', '16:45:00', 8.50, 'Quality assurance documentation', 'QA processes, documentation', 'verified', 5, '2025-08-19 10:00:00', NOW()),
(50, 8, '2025-08-19', '08:20:00', '16:50:00', 8.50, 'Education sector planning meeting', 'Strategic planning, teamwork', 'pending', NULL, NULL, NOW());

-- Student 9: Joseph Mwangi (IT - Week 1)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(51, 9, '2025-09-01', '08:30:00', '17:30:00', 9.00, 'Software development lifecycle overview', 'SDLC, project management', 'verified', 1, '2025-09-02 10:30:00', NOW()),
(52, 9, '2025-09-02', '08:35:00', '17:35:00', 9.00, 'Python programming tasks', 'Python, problem-solving', 'verified', 1, '2025-09-03 09:45:00', NOW()),
(53, 9, '2025-09-03', '08:40:00', '17:40:00', 9.00, 'Database design project', 'Database design, SQL', 'verified', 1, '2025-09-04 11:15:00', NOW()),
(54, 9, '2025-09-04', '08:45:00', '17:45:00', 9.00, 'System testing and QA', 'Testing, quality assurance', 'verified', 1, '2025-09-05 10:00:00', NOW()),
(55, 9, '2025-09-05', '08:50:00', '17:50:00', 9.00, 'Client project documentation', 'Technical writing, documentation', 'pending', NULL, NULL, NOW());

-- Student 10: Esther Wambui (PR - Week 1)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(56, 10, '2025-09-15', '08:45:00', '17:15:00', 8.50, 'PR campaign planning', 'Campaign strategy, planning', 'verified', 2, '2025-09-16 10:30:00', NOW()),
(57, 10, '2025-09-16', '08:50:00', '17:20:00', 8.50, 'Media relations training', 'Media relations, communication', 'verified', 2, '2025-09-17 09:45:00', NOW()),
(58, 10, '2025-09-17', '08:55:00', '17:25:00', 8.50, 'Press release writing', 'Writing, press release format', 'verified', 2, '2025-09-18 11:15:00', NOW()),
(59, 10, '2025-09-18', '09:00:00', '17:30:00', 8.50, 'Event planning assistance', 'Event management, coordination', 'verified', 2, '2025-09-19 10:00:00', NOW()),
(60, 10, '2025-09-19', '09:05:00', '17:35:00', 8.50, 'Social media monitoring', 'Social media analytics', 'pending', NULL, NULL, NOW());

-- Student 11: Brian Otieno (Software Engineering - Week 1)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(61, 11, '2025-06-05', '08:15:00', '17:15:00', 9.00, 'Cloud computing orientation', 'Azure, cloud concepts', 'verified', 1, '2025-06-06 10:30:00', NOW()),
(62, 11, '2025-06-06', '08:20:00', '17:20:00', 9.00, 'C# programming tasks', 'C#, .NET framework', 'verified', 1, '2025-06-07 09:45:00', NOW()),
(63, 11, '2025-06-07', '08:25:00', '17:25:00', 9.00, 'Agile methodology training', 'Agile, Scrum', 'verified', 1, '2025-06-08 11:15:00', NOW()),
(64, 11, '2025-06-08', '08:30:00', '17:30:00', 9.00, 'Code review participation', 'Code review, collaboration', 'verified', 1, '2025-06-09 10:00:00', NOW()),
(65, 11, '2025-06-09', '08:35:00', '17:35:00', 9.00, 'Unit testing implementation', 'Testing, quality assurance', 'pending', NULL, NULL, NOW());

-- Student 12: Cynthia Achieng (Journalism - Week 1)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(66, 12, '2025-06-20', '08:45:00', '17:15:00', 8.50, 'News gathering techniques', 'Journalism, research', 'verified', 5, '2025-06-21 10:30:00', NOW()),
(67, 12, '2025-06-21', '08:50:00', '17:20:00', 8.50, 'Article writing and editing', 'Writing, editing', 'verified', 5, '2025-06-22 09:45:00', NOW()),
(68, 12, '2025-06-22', '08:55:00', '17:25:00', 8.50, 'Digital media training', 'Digital journalism, social media', 'verified', 5, '2025-06-23 11:15:00', NOW()),
(69, 12, '2025-06-23', '09:00:00', '17:30:00', 8.50, 'Interview practice', 'Interviewing, communication', 'verified', 5, '2025-06-24 10:00:00', NOW()),
(70, 12, '2025-06-24', '09:05:00', '17:35:00', 8.50, 'Editorial meeting participation', 'Teamwork, editorial process', 'pending', NULL, NULL, NOW());

-- Student 13: Daniel Mwangi (Electrical Engineering - Week 1)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(71, 13, '2025-07-10', '07:45:00', '17:45:00', 10.00, 'Power distribution overview', 'Power systems, electrical grid', 'verified', 3, '2025-07-11 10:30:00', NOW()),
(72, 13, '2025-07-11', '07:50:00', '17:50:00', 10.00, 'Transformer maintenance', 'Electrical maintenance, safety', 'verified', 3, '2025-07-12 09:45:00', NOW()),
(73, 13, '2025-07-12', '07:55:00', '17:55:00', 10.00, 'Grid management training', 'Grid operations, control systems', 'verified', 3, '2025-07-13 11:15:00', NOW()),
(74, 13, '2025-07-13', '08:00:00', '18:00:00', 10.00, 'Electrical safety protocols', 'Safety, regulations', 'verified', 3, '2025-07-14 10:00:00', NOW()),
(75, 13, '2025-07-14', '08:05:00', '18:05:00', 10.00, 'Renewable energy integration', 'Solar power, sustainability', 'pending', NULL, NULL, NOW());

-- Student 14: Evelyn Njeri (Pharmacy - Week 1)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(76, 14, '2025-07-20', '08:15:00', '17:15:00', 9.00, 'Pharmacy operations overview', 'Pharmacy management, dispensing', 'verified', 4, '2025-07-21 10:30:00', NOW()),
(77, 14, '2025-07-21', '08:20:00', '17:20:00', 9.00, 'Drug inventory management', 'Inventory control, organization', 'verified', 4, '2025-07-22 09:45:00', NOW()),
(78, 14, '2025-07-22', '08:25:00', '17:25:00', 9.00, 'Patient counseling observation', 'Patient communication, counseling', 'verified', 4, '2025-07-23 11:15:00', NOW()),
(79, 14, '2025-07-23', '08:30:00', '17:30:00', 9.00, 'Pharmaceutical calculations', 'Calculations, accuracy', 'verified', 4, '2025-07-24 10:00:00', NOW()),
(80, 14, '2025-07-24', '08:35:00', '17:35:00', 9.00, 'Drug safety review', 'Pharmacology, safety protocols', 'pending', NULL, NULL, NOW());

-- Student 15: Francis Kimani (Economics - Week 1)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(81, 15, '2025-08-05', '08:30:00', '17:00:00', 8.50, 'Monetary policy orientation', 'Economics, policy analysis', 'verified', 2, '2025-08-06 10:30:00', NOW()),
(82, 15, '2025-08-06', '08:35:00', '17:05:00', 8.50, 'Banking supervision training', 'Banking regulations, supervision', 'verified', 2, '2025-08-07 09:45:00', NOW()),
(83, 15, '2025-08-07', '08:40:00', '17:10:00', 8.50, 'Economic research assistance', 'Research, data analysis', 'verified', 2, '2025-08-08 11:15:00', NOW()),
(84, 15, '2025-08-08', '08:45:00', '17:15:00', 8.50, 'Financial data analysis', 'Excel, financial analysis', 'verified', 2, '2025-08-09 10:00:00', NOW()),
(85, 15, '2025-08-09', '08:50:00', '17:20:00', 8.50, 'Economic report writing', 'Report writing, communication', 'pending', NULL, NULL, NOW());

-- Student 16: Gloria Adhiambo (Architecture - Week 1)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(86, 16, '2025-08-15', '08:15:00', '17:15:00', 9.00, 'Architectural design principles', 'Design, architecture', 'verified', 3, '2025-08-16 10:30:00', NOW()),
(87, 16, '2025-08-16', '08:20:00', '17:20:00', 9.00, 'CAD software training', 'AutoCAD, technical drawing', 'verified', 3, '2025-08-17 09:45:00', NOW()),
(88, 16, '2025-08-17', '08:25:00', '17:25:00', 9.00, 'Building code review', 'Regulations, compliance', 'verified', 3, '2025-08-18 11:15:00', NOW()),
(89, 16, '2025-08-18', '08:30:00', '17:30:00', 9.00, 'Site visit and inspection', 'Site supervision, construction', 'verified', 3, '2025-08-19 10:00:00', NOW()),
(90, 16, '2025-08-19', '08:35:00', '17:35:00', 9.00, 'Project presentation preparation', 'Presentation skills, teamwork', 'pending', NULL, NULL, NOW());

-- Student 17: Hussein Abdi (International Relations - Week 1)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(91, 17, '2025-09-01', '08:45:00', '17:15:00', 8.50, 'Diplomatic protocol training', 'Protocol, diplomacy', 'verified', 5, '2025-09-02 10:30:00', NOW()),
(92, 17, '2025-09-02', '08:50:00', '17:20:00', 8.50, 'International relations briefing', 'Global affairs, policy', 'verified', 5, '2025-09-03 09:45:00', NOW()),
(93, 17, '2025-09-03', '08:55:00', '17:25:00', 8.50, 'Consular services observation', 'Consular operations, service', 'verified', 5, '2025-09-04 11:15:00', NOW()),
(94, 17, '2025-09-04', '09:00:00', '17:30:00', 8.50, 'Document preparation', 'Documentation, organization', 'verified', 5, '2025-09-05 10:00:00', NOW()),
(95, 17, '2025-09-05', '09:05:00', '17:35:00', 8.50, 'Meeting coordination', 'Coordination, communication', 'pending', NULL, NULL, NOW());

-- Student 18: Irene Muthoni (Psychology - Week 1)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(96, 18, '2025-09-10', '08:15:00', '16:45:00', 8.50, 'Psychological assessment training', 'Assessment, psychology', 'verified', 5, '2025-09-11 10:30:00', NOW()),
(97, 18, '2025-09-11', '08:20:00', '16:50:00', 8.50, 'Counseling techniques observation', 'Counseling, communication', 'verified', 5, '2025-09-12 09:45:00', NOW()),
(98, 18, '2025-09-12', '08:25:00', '16:55:00', 8.50, 'Group therapy participation', 'Therapy, group dynamics', 'verified', 5, '2025-09-13 11:15:00', NOW()),
(99, 18, '2025-09-13', '08:30:00', '17:00:00', 8.50, 'Mental health support training', 'Mental health, support skills', 'verified', 5, '2025-09-14 10:00:00', NOW()),
(100, 18, '2025-09-14', '08:35:00', '17:05:00', 8.50, 'Patient documentation', 'Record keeping, confidentiality', 'pending', NULL, NULL, NOW());

-- Student 19: Johnstone Omondi (Law - Week 1)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(101, 19, '2025-06-01', '08:30:00', '17:30:00', 9.00, 'Human rights law overview', 'Human rights, legal principles', 'verified', 2, '2025-06-02 10:30:00', NOW()),
(102, 19, '2025-06-02', '08:35:00', '17:35:00', 9.00, 'Legal research training', 'Legal research, case analysis', 'verified', 2, '2025-06-03 09:45:00', NOW()),
(103, 19, '2025-06-03', '08:40:00', '17:40:00', 9.00, 'Case file review', 'Document review, attention to detail', 'verified', 2, '2025-06-04 11:15:00', NOW()),
(104, 19, '2025-06-04', '08:45:00', '17:45:00', 9.00, 'Legal writing practice', 'Legal writing, drafting', 'verified', 2, '2025-06-05 10:00:00', NOW()),
(105, 19, '2025-06-05', '08:50:00', '17:50:00', 9.00, 'Advocacy skills workshop', 'Advocacy, public speaking', 'pending', NULL, NULL, NOW());

-- Student 20: Keziah Wanjiru (Biochemistry - Week 1)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(106, 20, '2025-06-15', '08:00:00', '17:00:00', 9.00, 'Lab safety and protocols', 'Lab safety, procedures', 'verified', 4, '2025-06-16 10:30:00', NOW()),
(107, 20, '2025-06-16', '08:05:00', '17:05:00', 9.00, 'Biochemical analysis techniques', 'Biochemistry, lab techniques', 'verified', 4, '2025-06-17 09:45:00', NOW()),
(108, 20, '2025-06-17', '08:10:00', '17:10:00', 9.00, 'Research study participation', 'Research, data collection', 'verified', 4, '2025-06-18 11:15:00', NOW()),
(109, 20, '2025-06-18', '08:15:00', '17:15:00', 9.00, 'Quality control procedures', 'QC, attention to detail', 'verified', 4, '2025-06-19 10:00:00', NOW()),
(110, 20, '2025-06-19', '08:20:00', '17:20:00', 9.00, 'Lab equipment maintenance', 'Equipment handling, maintenance', 'pending', NULL, NULL, NOW());

-- Student 21: Lawrence Otieno (Mechanical Engineering - Week 1)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(111, 21, '2025-07-01', '07:45:00', '17:45:00', 10.00, 'Airport infrastructure orientation', 'Infrastructure, mechanical systems', 'verified', 3, '2025-07-02 10:30:00', NOW()),
(112, 21, '2025-07-02', '07:50:00', '17:50:00', 10.00, 'HVAC systems training', 'HVAC, mechanical engineering', 'verified', 3, '2025-07-03 09:45:00', NOW()),
(113, 21, '2025-07-03', '07:55:00', '17:55:00', 10.00, 'Maintenance operations', 'Maintenance, troubleshooting', 'verified', 3, '2025-07-04 11:15:00', NOW()),
(114, 21, '2025-07-04', '08:00:00', '18:00:00', 10.00, 'Safety standards review', 'Safety, regulations', 'verified', 3, '2025-07-05 10:00:00', NOW()),
(115, 21, '2025-07-05', '08:05:00', '18:05:00', 10.00, 'Project planning assistance', 'Project management, planning', 'pending', NULL, NULL, NOW());

-- Student 22: Mercy Auma (Hospitality - Week 1)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(116, 22, '2025-07-15', '08:15:00', '17:15:00', 9.00, 'Hotel operations overview', 'Hotel management, operations', 'verified', 2, '2025-07-16 10:30:00', NOW()),
(117, 22, '2025-07-16', '08:20:00', '17:20:00', 9.00, 'Food and beverage service', 'F&B service, customer care', 'verified', 2, '2025-07-17 09:45:00', NOW()),
(118, 22, '2025-07-17', '08:25:00', '17:25:00', 9.00, 'Guest relations training', 'Guest relations, hospitality', 'verified', 2, '2025-07-18 11:15:00', NOW()),
(119, 22, '2025-07-18', '08:30:00', '17:30:00', 9.00, 'Event planning assistance', 'Event planning, coordination', 'verified', 2, '2025-07-19 10:00:00', NOW()),
(120, 22, '2025-07-19', '08:35:00', '17:35:00', 9.00, 'Hospitality standards training', 'Service standards, quality', 'pending', NULL, NULL, NOW());

-- Student 23: Newton Kioko (Data Science - Week 1)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(121, 23, '2025-08-01', '08:30:00', '17:30:00', 9.00, 'Data science methodology training', 'Data science, analytics', 'verified', 1, '2025-08-02 10:30:00', NOW()),
(122, 23, '2025-08-02', '08:35:00', '17:35:00', 9.00, 'Machine learning algorithms', 'ML, Python, scikit-learn', 'verified', 1, '2025-08-03 09:45:00', NOW()),
(123, 23, '2025-08-03', '08:40:00', '17:40:00', 9.00, 'AI project participation', 'AI, project development', 'verified', 1, '2025-08-04 11:15:00', NOW()),
(124, 23, '2025-08-04', '08:45:00', '17:45:00', 9.00, 'Big data analytics', 'Big data, Hadoop, Spark', 'verified', 1, '2025-08-05 10:00:00', NOW()),
(125, 23, '2025-08-05', '08:50:00', '17:50:00', 9.00, 'Data visualization project', 'Visualization, Tableau', 'pending', NULL, NULL, NOW());

-- Additional attendance for weeks 2-3 for selected students (to make data more realistic)

-- Student 1 Week 3
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(126, 1, '2025-06-15', '08:15:00', '17:15:00', 9.00, 'Led small group tour independently', 'Leadership, tour guiding', 'verified', 1, '2025-06-16 10:30:00', NOW()),
(127, 1, '2025-06-16', '08:20:00', '17:20:00', 9.00, 'Handled customer complaints', 'Problem-solving, customer service', 'verified', 1, '2025-06-17 09:45:00', NOW()),
(128, 1, '2025-06-17', '08:25:00', '17:25:00', 9.00, 'Tour scheduling and coordination', 'Scheduling, organization', 'verified', 1, '2025-06-18 11:15:00', NOW()),
(129, 1, '2025-06-18', '08:30:00', '17:30:00', 9.00, 'Multi-language tour practice', 'Languages, communication', 'verified', 1, '2025-06-19 10:00:00', NOW()),
(130, 1, '2025-06-19', '08:35:00', '17:35:00', 9.00, 'Cultural site guide preparation', 'Cultural knowledge, storytelling', 'verified', 1, '2025-06-20 11:30:00', NOW()),
(131, 1, '2025-06-20', '08:40:00', '17:40:00', 9.00, 'Wildlife conservation education', 'Conservation, environmental awareness', 'verified', 1, '2025-06-21 09:45:00', NOW());

-- Student 3 Week 2
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(132, 3, '2025-06-17', '08:30:00', '17:00:00', 8.50, 'Network security configuration', 'Cybersecurity, network security', 'verified', 1, '2025-06-18 10:30:00', NOW()),
(133, 3, '2025-06-18', '08:35:00', '17:05:00', 8.50, 'Server maintenance tasks', 'Server admin, IT operations', 'verified', 1, '2025-06-19 09:45:00', NOW()),
(134, 3, '2025-06-19', '08:40:00', '17:10:00', 8.50, 'Backup and recovery procedures', 'Data backup, disaster recovery', 'verified', 1, '2025-06-20 11:15:00', NOW()),
(135, 3, '2025-06-20', '08:45:00', '17:15:00', 8.50, 'IT asset inventory', 'Asset management, organization', 'verified', 1, '2025-06-21 10:00:00', NOW()),
(136, 3, '2025-06-21', '08:50:00', '17:20:00', 8.50, 'User account management', 'User admin, Active Directory', 'verified', 1, '2025-06-22 11:30:00', NOW());

-- Student 5 Week 2
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(137, 5, '2025-07-08', '07:45:00', '17:30:00', 9.75, 'Bridge inspection assistance', 'Structural inspection, engineering', 'verified', 3, '2025-07-09 10:30:00', NOW()),
(138, 5, '2025-07-09', '07:50:00', '17:35:00', 9.75, 'Construction material testing', 'Materials testing, quality control', 'verified', 3, '2025-07-10 09:45:00', NOW()),
(139, 5, '2025-07-10', '07:55:00', '17:40:00', 9.75, 'Project cost estimation', 'Cost estimation, budgeting', 'verified', 3, '2025-07-11 11:15:00', NOW()),
(140, 5, '2025-07-11', '08:00:00', '17:45:00', 9.75, 'Safety audit participation', 'Safety audit, compliance', 'verified', 3, '2025-07-12 10:00:00', NOW()),
(141, 5, '2025-07-12', '08:05:00', '17:50:00', 9.75, 'Engineering drawing review', 'CAD, technical drawings', 'verified', 3, '2025-07-13 11:30:00', NOW());

-- Student 7 Week 2
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(142, 7, '2025-08-08', '08:15:00', '17:15:00', 9.00, 'Audit fieldwork assistance', 'Audit procedures, fieldwork', 'verified', 2, '2025-08-09 10:30:00', NOW()),
(143, 7, '2025-08-09', '08:20:00', '17:20:00', 9.00, 'Financial ratio analysis', 'Financial analysis, ratios', 'verified', 2, '2025-08-10 09:45:00', NOW()),
(144, 7, '2025-08-10', '08:25:00', '17:25:00', 9.00, 'Client meeting participation', 'Client relations, professionalism', 'verified', 2, '2025-08-11 11:15:00', NOW()),
(145, 7, '2025-08-11', '08:30:00', '17:30:00', 9.00, 'Tax return preparation', 'Tax preparation, compliance', 'verified', 2, '2025-08-12 10:00:00', NOW()),
(146, 7, '2025-08-12', '08:35:00', '17:35:00', 9.00, 'Internal control evaluation', 'Internal controls, risk assessment', 'verified', 2, '2025-08-13 11:30:00', NOW());

-- Student 9 Week 2
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `supervisor_id`, `verified_at`, `created_at`) VALUES
(147, 9, '2025-09-08', '08:30:00', '17:30:00', 9.00, 'Frontend development tasks', 'HTML, CSS, JavaScript', 'verified', 1, '2025-09-09 10:30:00', NOW()),
(148, 9, '2025-09-09', '08:35:00', '17:35:00', 9.00, 'Backend API development', 'API development, PHP', 'verified', 1, '2025-09-10 09:45:00', NOW()),
(149, 9, '2025-09-10', '08:40:00', '17:40:00', 9.00, 'Database optimization', 'SQL optimization, performance', 'verified', 1, '2025-09-11 11:15:00', NOW()),
(150, 9, '2025-09-11', '08:45:00', '17:45:00', 9.00, 'Code deployment', 'Deployment, DevOps', 'verified', 1, '2025-09-12 10:00:00', NOW()),
(151, 9, '2025-09-12', '08:50:00', '17:50:00', 9.00, 'Project documentation', 'Technical writing, documentation', 'verified', 1, '2025-09-13 11:30:00', NOW());

-- ============================================
-- ADD NOTIFICATIONS
-- ============================================

INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES
(1, 8, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW()),
(2, 9, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW()),
(3, 10, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW()),
(4, 11, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW()),
(5, 12, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW()),
(6, 13, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW()),
(7, 14, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW()),
(8, 15, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW()),
(9, 16, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW()),
(10, 17, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW()),
(11, 18, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW()),
(12, 19, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW()),
(13, 20, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW()),
(14, 21, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW()),
(15, 22, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW()),
(16, 23, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW()),
(17, 24, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW()),
(18, 25, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW()),
(19, 26, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW()),
(20, 27, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW()),
(21, 28, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW()),
(22, 29, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW()),
(23, 30, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 1, NOW());

-- ============================================
-- UPDATE AUTO_INCREMENT VALUES
-- ============================================

ALTER TABLE `users` AUTO_INCREMENT = 31;
ALTER TABLE `students` AUTO_INCREMENT = 24;
ALTER TABLE `applications` AUTO_INCREMENT = 24;
ALTER TABLE `documents` AUTO_INCREMENT = 70;
ALTER TABLE `attendance` AUTO_INCREMENT = 152;
ALTER TABLE `assignments` AUTO_INCREMENT = 24;
ALTER TABLE `notifications` AUTO_INCREMENT = 24;

-- ============================================
-- INDEXES AND CONSTRAINTS
-- ============================================

-- Indexes for table `users`
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `user_type` (`user_type`),
  ADD KEY `status` (`status`);

-- Indexes for table `students`
ALTER TABLE `students`
  ADD PRIMARY KEY (`student_id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `student_number` (`student_number`),
  ADD KEY `supervisor_id` (`supervisor_id`),
  ADD KEY `attachment_status` (`attachment_status`);

-- Indexes for table `supervisors`
ALTER TABLE `supervisors`
  ADD PRIMARY KEY (`supervisor_id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `staff_id` (`staff_id`),
  ADD KEY `availability` (`availability`);

-- Indexes for table `applications`
ALTER TABLE `applications`
  ADD PRIMARY KEY (`application_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `status` (`status`),
  ADD KEY `reviewed_by` (`reviewed_by`);

-- Indexes for table `attendance`
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`attendance_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `date` (`date`),
  ADD KEY `supervisor_verification` (`supervisor_verification`),
  ADD KEY `supervisor_id` (`supervisor_id`);

-- Indexes for table `evaluations`
ALTER TABLE `evaluations`
  ADD PRIMARY KEY (`evaluation_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `supervisor_id` (`supervisor_id`),
  ADD KEY `evaluation_type` (`evaluation_type`),
  ADD KEY `evaluation_date` (`evaluation_date`);

-- Indexes for table `documents`
ALTER TABLE `documents`
  ADD PRIMARY KEY (`document_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `document_type` (`document_type`),
  ADD KEY `status` (`status`),
  ADD KEY `reviewed_by` (`reviewed_by`);

-- Indexes for table `assignments`
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`assignment_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `supervisor_id` (`supervisor_id`),
  ADD KEY `assigned_by` (`assigned_by`),
  ADD KEY `status` (`status`);

-- Indexes for table `notifications`
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `is_read` (`is_read`),
  ADD KEY `created_at` (`created_at`);

-- Indexes for table `messages`
ALTER TABLE `messages`
  ADD PRIMARY KEY (`message_id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`),
  ADD KEY `is_read` (`is_read`),
  ADD KEY `created_at` (`created_at`);

-- Indexes for table `feedback`
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`feedback_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `supervisor_id` (`supervisor_id`),
  ADD KEY `type` (`type`);

-- Indexes for table `system_settings`
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`setting_id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`),
  ADD KEY `category` (`category`);

-- Indexes for table `logs`
ALTER TABLE `logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `action` (`action`),
  ADD KEY `created_at` (`created_at`);

-- Indexes for table `reminders`
ALTER TABLE `reminders`
  ADD PRIMARY KEY (`reminder_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `reminder_date` (`reminder_date`),
  ADD KEY `is_completed` (`is_completed`);

-- Constraints for table `students`
ALTER TABLE `students`
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `students_ibfk_2` FOREIGN KEY (`supervisor_id`) REFERENCES `supervisors` (`supervisor_id`) ON DELETE SET NULL;

-- Constraints for table `supervisors`
ALTER TABLE `supervisors`
  ADD CONSTRAINT `supervisors_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

-- Constraints for table `applications`
ALTER TABLE `applications`
  ADD CONSTRAINT `applications_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `applications_ibfk_2` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

-- Constraints for table `attendance`
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendance_ibfk_2` FOREIGN KEY (`supervisor_id`) REFERENCES `supervisors` (`supervisor_id`) ON DELETE SET NULL;

-- Constraints for table `evaluations`
ALTER TABLE `evaluations`
  ADD CONSTRAINT `evaluations_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `evaluations_ibfk_2` FOREIGN KEY (`supervisor_id`) REFERENCES `supervisors` (`supervisor_id`) ON DELETE CASCADE;

-- Constraints for table `documents`
ALTER TABLE `documents`
  ADD CONSTRAINT `documents_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `documents_ibfk_2` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

-- Constraints for table `assignments`
ALTER TABLE `assignments`
  ADD CONSTRAINT `assignments_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `assignments_ibfk_2` FOREIGN KEY (`supervisor_id`) REFERENCES `supervisors` (`supervisor_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `assignments_ibfk_3` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

-- Constraints for table `notifications`
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

-- Constraints for table `messages`
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

-- Constraints for table `feedback`
ALTER TABLE `feedback`
  ADD CONSTRAINT `feedback_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `feedback_ibfk_2` FOREIGN KEY (`supervisor_id`) REFERENCES `supervisors` (`supervisor_id`) ON DELETE CASCADE;

-- Constraints for table `logs`
ALTER TABLE `logs`
  ADD CONSTRAINT `logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

-- Constraints for table `reminders`
ALTER TABLE `reminders`
  ADD CONSTRAINT `reminders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

COMMIT;