-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
-- Host: 127.0.0.1
-- Generation Time: Mar 07, 2024 at 03:00 PM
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
-- TABLE STRUCTURES (Unchanged)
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
(1, 'admin1', 'admin1.admin@kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'System', 'Administrator', '+254712345678', 'Administration', 'default.png', 'active', 1, current_timestamp()),
(2, 'admin2', 'admin2.admin@kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Jane', 'Doe', '+254712345679', 'ICT Department', 'default.png', 'active', 1, current_timestamp());

--
-- Default supervisors (5 supervisors)
--
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(3, 'supervisor1', 'supervisor1.supervisor@kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'supervisor', 'Dr. John', 'Kamau', '+254722111222', 'Computer Science', 'default.png', 'active', 1, current_timestamp()),
(4, 'supervisor2', 'supervisor2.supervisor@kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'supervisor', 'Prof. Mary', 'Mwangi', '+254722333444', 'Business Administration', 'default.png', 'active', 1, current_timestamp()),
(5, 'supervisor3', 'supervisor3.supervisor@kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'supervisor', 'Dr. Peter', 'Ochieng', '+254722555666', 'Engineering', 'default.png', 'active', 1, current_timestamp()),
(6, 'supervisor4', 'supervisor4.supervisor@kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'supervisor', 'Dr. Sarah', 'Atieno', '+254722777888', 'Health Sciences', 'default.png', 'active', 1, current_timestamp()),
(7, 'supervisor5', 'supervisor5.supervisor@kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'supervisor', 'Dr. James', 'Kiprono', '+254722999000', 'Education', 'default.png', 'active', 1, current_timestamp());

--
-- Supervisor details
--
INSERT INTO `supervisors` (`supervisor_id`, `user_id`, `staff_id`, `department`, `designation`, `max_students`, `current_students`, `specialization`, `availability`) VALUES
(1, 3, 'CS001', 'Computer Science', 'Senior Lecturer', 5, 0, 'Software Engineering, Database Systems', 'available'),
(2, 4, 'BA002', 'Business Administration', 'Associate Professor', 5, 0, 'Project Management, Entrepreneurship', 'available'),
(3, 5, 'EN003', 'Engineering', 'Lecturer', 5, 0, 'Civil Engineering, Structural Design', 'available'),
(4, 6, 'HS004', 'Health Sciences', 'Senior Lecturer', 5, 0, 'Public Health, Epidemiology', 'available'),
(5, 7, 'ED005', 'Education', 'Professor', 5, 0, 'Curriculum Development, Educational Technology', 'available');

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
-- INSERT 10 STUDENTS (ACTIVE & APPROVED)
-- ============================================

-- Student 1: Owen Oyaro
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(8, 'owen.oyaro', 'owen.oyaro@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Owen', 'Oyaro', '+254705433431', 'Tourism', 'Tour Guide Level 5', 'PCKTTI/ADM/ILO/TG/L5/2025/Vol.3', 'default.png', 'active', 1, current_timestamp());

-- Student 2: Mary Akinyi
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(9, 'mary.akinyi', 'mary.akinyi@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Mary', 'Akinyi', '+254712345678', 'Business', 'BBA - Marketing', 'BUS/2025/001', 'default.png', 'active', 1, current_timestamp());

-- Student 3: James Kariuki
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(10, 'james.kariuki', 'james.kariuki@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'James', 'Kariuki', '+254723456789', 'ICT', 'BSc. Computer Science', 'CS/2025/002', 'default.png', 'active', 1, current_timestamp());

-- Student 4: Sarah Wanjiku
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(11, 'sarah.wanjiku', 'sarah.wanjiku@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Sarah', 'Wanjiku', '+254734567890', 'Business', 'BBA - Human Resource', 'HR/2025/003', 'default.png', 'active', 1, current_timestamp());

-- Student 5: David Odhiambo
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(12, 'david.odhiambo', 'david.odhiambo@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'David', 'Odhiambo', '+254745678901', 'Engineering', 'BSc. Civil Engineering', 'ENG/2025/004', 'default.png', 'active', 1, current_timestamp());

-- Student 6: Grace Muthoni
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(13, 'grace.muthoni', 'grace.muthoni@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Grace', 'Muthoni', '+254756789012', 'Health Sciences', 'BSc. Nursing', 'NUR/2025/005', 'default.png', 'active', 1, current_timestamp());

-- Student 7: Peter Njoroge
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(14, 'peter.njoroge', 'peter.njoroge@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Peter', 'Njoroge', '+254767890123', 'Business', 'BSc. Accounting', 'ACC/2025/006', 'default.png', 'active', 1, current_timestamp());

-- Student 8: Elizabeth Atieno
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(15, 'elizabeth.atieno', 'elizabeth.atieno@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Elizabeth', 'Atieno', '+254778901234', 'Education', 'BEd. Arts', 'EDU/2025/007', 'default.png', 'active', 1, current_timestamp());

-- Student 9: Joseph Mwangi
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(16, 'joseph.mwangi', 'joseph.mwangi@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Joseph', 'Mwangi', '+254789012345', 'ICT', 'BSc. Information Technology', 'IT/2025/008', 'default.png', 'active', 1, current_timestamp());

-- Student 10: Esther Wambui
INSERT INTO `users` (`user_id`, `username`, `email`, `password`, `user_type`, `first_name`, `last_name`, `phone`, `department`, `course`, `registration_number`, `profile_image`, `status`, `email_verified`, `created_at`) VALUES
(17, 'esther.wambui', 'esther.wambui@students.kca.ac.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Esther', 'Wambui', '+254790123456', 'Communication', 'BA. Public Relations', 'PR/2025/009', 'default.png', 'active', 1, current_timestamp());

-- ============================================
-- INSERT STUDENTS TABLE DATA
-- ============================================

INSERT INTO `students` (`student_id`, `user_id`, `student_number`, `year_of_study`, `semester`, `supervisor_id`, `attachment_status`, `application_date`, `approval_date`, `start_date`, `end_date`, `created_at`) VALUES
(1, 8, 'STU2025001', 3, '2', NULL, 'approved', '2025-03-01', '2025-03-02', '2025-06-01', '2025-08-30', current_timestamp()),
(2, 9, 'STU2025002', 4, '2', NULL, 'approved', '2025-03-01', '2025-03-02', '2025-06-15', '2025-09-15', current_timestamp()),
(3, 10, 'STU2025003', 3, '1', NULL, 'approved', '2025-03-01', '2025-03-02', '2025-06-10', '2025-09-10', current_timestamp()),
(4, 11, 'STU2025004', 4, '2', NULL, 'approved', '2025-03-01', '2025-03-02', '2025-06-20', '2025-09-20', current_timestamp()),
(5, 12, 'STU2025005', 3, '1', NULL, 'approved', '2025-03-01', '2025-03-02', '2025-07-01', '2025-09-30', current_timestamp()),
(6, 13, 'STU2025006', 3, '2', NULL, 'approved', '2025-03-01', '2025-03-02', '2025-07-15', '2025-10-15', current_timestamp()),
(7, 14, 'STU2025007', 4, '1', NULL, 'approved', '2025-03-01', '2025-03-02', '2025-08-01', '2025-10-31', current_timestamp()),
(8, 15, 'STU2025008', 3, '2', NULL, 'approved', '2025-03-01', '2025-03-02', '2025-08-15', '2025-11-15', current_timestamp()),
(9, 16, 'STU2025009', 3, '1', NULL, 'approved', '2025-03-01', '2025-03-02', '2025-09-01', '2025-11-30', current_timestamp()),
(10, 17, 'STU2025010', 4, '2', NULL, 'approved', '2025-03-01', '2025-03-02', '2025-09-15', '2025-12-15', current_timestamp());

-- ============================================
-- INSERT APPLICATIONS FOR EACH STUDENT (APPROVED)
-- ============================================

-- Application 1: Owen Oyaro - Sarova Hotels
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(1, 1, 'Sarova Hotels', 'P.O. Box 30680 - 00100, Nairobi, Kenya', 'Jane Wanjiku - HR Manager', 'John Mwangi', 'john.mwangi@sarova.co.ke', '+254722111222', 90, '2025-06-01', '2025-08-30', '1. Manage guest experiences and handle customer inquiries\n2. Learn tourism and hospitality marketing principles\n3. Understand sustainable tourism practices\n4. Develop risk management skills in hospitality\n5. Handle tourist arrival and departure procedures\n6. Gain experience in tour guide operations and customer service', 'application_letter_1.pdf', 'cv_1.pdf', 'insurance_1.pdf', 'approved', 'Application approved. Welcome to the program!', 1, NOW(), current_timestamp());

-- Application 2: Mary Akinyi - Safaricom PLC
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(2, 2, 'Safaricom PLC', 'P.O. Box 66827 - 00800, Nairobi, Kenya', 'Peter Kariuki - Marketing Manager', 'Sarah Akinyi', 'sarah.akinyi@safaricom.co.ke', '+254733222333', 90, '2025-06-15', '2025-09-15', '1. Understand telecommunications marketing strategies\n2. Learn customer acquisition and retention techniques\n3. Participate in marketing campaign development\n4. Analyze market research data\n5. Understand digital marketing channels\n6. Develop skills in brand management', 'application_letter_2.pdf', 'cv_2.pdf', 'insurance_2.pdf', 'approved', 'Application approved. Good luck!', 1, NOW(), current_timestamp());

-- Application 3: James Kariuki - KCB Bank
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(3, 3, 'KCB Bank Kenya', 'P.O. Box 48400 - 00100, Nairobi, Kenya', 'David Omondi - IT Director', 'James Maina', 'james.maina@kcb.co.ke', '+254744333444', 90, '2025-06-10', '2025-09-10', '1. Learn banking software systems and infrastructure\n2. Understand cybersecurity protocols in banking\n3. Participate in system maintenance and upgrades\n4. Develop skills in database management\n5. Learn about network administration\n6. Understand IT support and helpdesk operations', 'application_letter_3.pdf', 'cv_3.pdf', 'insurance_3.pdf', 'approved', 'Application approved. Proceed with the program.', 1, NOW(), current_timestamp());

-- Application 4: Sarah Wanjiku - Equity Bank
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(4, 4, 'Equity Bank Kenya', 'P.O. Box 75104 - 00200, Nairobi, Kenya', 'Mary Ndung\'u - HR Director', 'Joseph Kibe', 'joseph.kibe@equitybank.co.ke', '+254755444555', 90, '2025-06-20', '2025-09-20', '1. Understand recruitment and selection processes\n2. Learn employee relations and engagement strategies\n3. Participate in performance management\n4. Develop skills in training and development\n5. Understand HR policies and procedures\n6. Learn about compensation and benefits administration', 'application_letter_4.pdf', 'cv_4.pdf', 'insurance_4.pdf', 'approved', 'Application approved. Welcome!', 1, NOW(), current_timestamp());

-- Application 5: David Odhiambo - Kenya Railways
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(5, 5, 'Kenya Railways Corporation', 'P.O. Box 30121 - 00100, Nairobi, Kenya', 'Engineer Paul Mwangi', 'Grace Achieng', 'grace.achieng@krc.co.ke', '+254766555666', 90, '2025-07-01', '2025-09-30', '1. Learn railway infrastructure design and maintenance\n2. Understand structural engineering principles\n3. Participate in track maintenance projects\n4. Develop skills in project management\n5. Learn about railway safety standards\n6. Understand construction materials and testing', 'application_letter_5.pdf', 'cv_5.pdf', 'insurance_5.pdf', 'approved', 'Application approved. All the best!', 1, NOW(), current_timestamp());

-- Application 6: Grace Muthoni - Kenyatta National Hospital
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(6, 6, 'Kenyatta National Hospital', 'P.O. Box 20723 - 00202, Nairobi, Kenya', 'Dr. Susan Wanjiku', 'Elizabeth Mwangi', 'elizabeth.mwangi@knh.or.ke', '+254777666777', 90, '2025-07-15', '2025-10-15', '1. Understand patient care and nursing procedures\n2. Learn about hospital administration\n3. Participate in ward rotations\n4. Develop skills in patient assessment\n5. Understand medical records management\n6. Learn about infection control protocols', 'application_letter_6.pdf', 'cv_6.pdf', 'insurance_6.pdf', 'approved', 'Application approved. Welcome to the healthcare program.', 1, NOW(), current_timestamp());

-- Application 7: Peter Njoroge - Deloitte Kenya
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(7, 7, 'Deloitte Kenya', 'P.O. Box 40092 - 00100, Nairobi, Kenya', 'Michael Kamau - Partner', 'Lucy Njeri', 'lucy.njeri@deloitte.co.ke', '+254788777888', 90, '2025-08-01', '2025-10-31', '1. Learn audit procedures and methodologies\n2. Understand financial statement analysis\n3. Participate in client engagements\n4. Develop skills in tax preparation\n5. Learn about internal controls\n6. Understand accounting software and systems', 'application_letter_7.pdf', 'cv_7.pdf', 'insurance_7.pdf', 'approved', 'Application approved. Great choice!', 1, NOW(), current_timestamp());

-- Application 8: Elizabeth Atieno - Ministry of Education
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(8, 8, 'Ministry of Education', 'P.O. Box 30040 - 00100, Nairobi, Kenya', 'Dr. Thomas Opiyo', 'Catherine Wambua', 'catherine.wambua@education.go.ke', '+254799888999', 90, '2025-08-15', '2025-11-15', '1. Understand educational policy development\n2. Learn about curriculum implementation\n3. Participate in teacher training programs\n4. Develop skills in educational administration\n5. Understand quality assurance in education\n6. Learn about education sector planning', 'application_letter_8.pdf', 'cv_8.pdf', 'insurance_8.pdf', 'approved', 'Application approved. Welcome to the education sector.', 1, NOW(), current_timestamp());

-- Application 9: Joseph Mwangi - Techno Brain
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(9, 9, 'Techno Brain Kenya', 'P.O. Box 10217 - 00100, Nairobi, Kenya', 'Samuel Kariuki - Technical Director', 'Monica Achieng', 'monica.achieng@technobrain.com', '+254700999000', 90, '2025-09-01', '2025-11-30', '1. Learn software development methodologies\n2. Understand system implementation processes\n3. Participate in client projects\n4. Develop skills in programming languages\n5. Learn about database design\n6. Understand IT project management', 'application_letter_9.pdf', 'cv_9.pdf', 'insurance_9.pdf', 'approved', 'Application approved. Welcome to the IT program.', 1, NOW(), current_timestamp());

-- Application 10: Esther Wambui - Ogilvy Africa
INSERT INTO `applications` (`application_id`, `student_id`, `organization_name`, `organization_address`, `organization_contact`, `supervisor_name`, `supervisor_email`, `supervisor_phone`, `attachment_duration`, `start_date`, `end_date`, `learning_objectives`, `application_letter`, `cv`, `insurance`, `status`, `admin_notes`, `reviewed_by`, `reviewed_at`, `created_at`) VALUES
(10, 10, 'Ogilvy Africa', 'P.O. Box 30376 - 00100, Nairobi, Kenya', 'Jennifer Mwende - PR Director', 'Brian Otieno', 'brian.otieno@ogilvy.co.ke', '+254711000111', 90, '2025-09-15', '2025-12-15', '1. Learn public relations campaign management\n2. Understand media relations and press releases\n3. Participate in event planning and management\n4. Develop skills in corporate communications\n5. Understand crisis communication\n6. Learn about brand reputation management', 'application_letter_10.pdf', 'cv_10.pdf', 'insurance_10.pdf', 'approved', 'Application approved. All the best!', 1, NOW(), current_timestamp());

-- ============================================
-- INSERT DOCUMENTS FOR EACH STUDENT
-- ============================================

-- Student 1 Documents (Owen Oyaro)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(1, 1, 'letter', 'Application Letter - Owen Oyaro', 'application_letter_1.pdf', 512000, 'application/pdf', 'approved', current_timestamp()),
(2, 1, 'cv', 'CV - Owen Oyaro', 'cv_1.pdf', 256000, 'application/pdf', 'approved', current_timestamp()),
(3, 1, 'insurance', 'Insurance Certificate - Owen Oyaro', 'insurance_1.pdf', 768000, 'application/pdf', 'approved', current_timestamp());

-- Student 2 Documents (Mary Akinyi)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(4, 2, 'letter', 'Application Letter - Mary Akinyi', 'application_letter_2.pdf', 524000, 'application/pdf', 'approved', current_timestamp()),
(5, 2, 'cv', 'CV - Mary Akinyi', 'cv_2.pdf', 278000, 'application/pdf', 'approved', current_timestamp()),
(6, 2, 'insurance', 'Insurance Certificate - Mary Akinyi', 'insurance_2.pdf', 789000, 'application/pdf', 'approved', current_timestamp());

-- Student 3 Documents (James Kariuki)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(7, 3, 'letter', 'Application Letter - James Kariuki', 'application_letter_3.pdf', 498000, 'application/pdf', 'approved', current_timestamp()),
(8, 3, 'cv', 'CV - James Kariuki', 'cv_3.pdf', 312000, 'application/pdf', 'approved', current_timestamp()),
(9, 3, 'insurance', 'Insurance Certificate - James Kariuki', 'insurance_3.pdf', 756000, 'application/pdf', 'approved', current_timestamp());

-- Student 4 Documents (Sarah Wanjiku)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(10, 4, 'letter', 'Application Letter - Sarah Wanjiku', 'application_letter_4.pdf', 534000, 'application/pdf', 'approved', current_timestamp()),
(11, 4, 'cv', 'CV - Sarah Wanjiku', 'cv_4.pdf', 289000, 'application/pdf', 'approved', current_timestamp()),
(12, 4, 'insurance', 'Insurance Certificate - Sarah Wanjiku', 'insurance_4.pdf', 801000, 'application/pdf', 'approved', current_timestamp());

-- Student 5 Documents (David Odhiambo)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(13, 5, 'letter', 'Application Letter - David Odhiambo', 'application_letter_5.pdf', 512000, 'application/pdf', 'approved', current_timestamp()),
(14, 5, 'cv', 'CV - David Odhiambo', 'cv_5.pdf', 345000, 'application/pdf', 'approved', current_timestamp()),
(15, 5, 'insurance', 'Insurance Certificate - David Odhiambo', 'insurance_5.pdf', 778000, 'application/pdf', 'approved', current_timestamp());

-- Student 6 Documents (Grace Muthoni)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(16, 6, 'letter', 'Application Letter - Grace Muthoni', 'application_letter_6.pdf', 523000, 'application/pdf', 'approved', current_timestamp()),
(17, 6, 'cv', 'CV - Grace Muthoni', 'cv_6.pdf', 298000, 'application/pdf', 'approved', current_timestamp()),
(18, 6, 'insurance', 'Insurance Certificate - Grace Muthoni', 'insurance_6.pdf', 812000, 'application/pdf', 'approved', current_timestamp());

-- Student 7 Documents (Peter Njoroge)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(19, 7, 'letter', 'Application Letter - Peter Njoroge', 'application_letter_7.pdf', 507000, 'application/pdf', 'approved', current_timestamp()),
(20, 7, 'cv', 'CV - Peter Njoroge', 'cv_7.pdf', 334000, 'application/pdf', 'approved', current_timestamp()),
(21, 7, 'insurance', 'Insurance Certificate - Peter Njoroge', 'insurance_7.pdf', 765000, 'application/pdf', 'approved', current_timestamp());

-- Student 8 Documents (Elizabeth Atieno)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(22, 8, 'letter', 'Application Letter - Elizabeth Atieno', 'application_letter_8.pdf', 519000, 'application/pdf', 'approved', current_timestamp()),
(23, 8, 'cv', 'CV - Elizabeth Atieno', 'cv_8.pdf', 287000, 'application/pdf', 'approved', current_timestamp()),
(24, 8, 'insurance', 'Insurance Certificate - Elizabeth Atieno', 'insurance_8.pdf', 795000, 'application/pdf', 'approved', current_timestamp());

-- Student 9 Documents (Joseph Mwangi)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(25, 9, 'letter', 'Application Letter - Joseph Mwangi', 'application_letter_9.pdf', 502000, 'application/pdf', 'approved', current_timestamp()),
(26, 9, 'cv', 'CV - Joseph Mwangi', 'cv_9.pdf', 356000, 'application/pdf', 'approved', current_timestamp()),
(27, 9, 'insurance', 'Insurance Certificate - Joseph Mwangi', 'insurance_9.pdf', 782000, 'application/pdf', 'approved', current_timestamp());

-- Student 10 Documents (Esther Wambui)
INSERT INTO `documents` (`document_id`, `student_id`, `document_type`, `document_name`, `file_path`, `file_size`, `file_type`, `status`, `uploaded_at`) VALUES
(28, 10, 'letter', 'Application Letter - Esther Wambui', 'application_letter_10.pdf', 528000, 'application/pdf', 'approved', current_timestamp()),
(29, 10, 'cv', 'CV - Esther Wambui', 'cv_10.pdf', 301000, 'application/pdf', 'approved', current_timestamp()),
(30, 10, 'insurance', 'Insurance Certificate - Esther Wambui', 'insurance_10.pdf', 788000, 'application/pdf', 'approved', current_timestamp());

-- ============================================
-- ADD SOME ATTENDANCE RECORDS
-- ============================================

-- Attendance for Student 1 (Owen Oyaro)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `created_at`) VALUES
(1, 1, '2025-06-01', '08:00:00', '17:00:00', 9.00, 'Guest check-in procedures and orientation', 'Customer service, check-in systems', 'verified', current_timestamp()),
(2, 1, '2025-06-02', '08:30:00', '17:30:00', 9.00, 'Tour guide training and script learning', 'Communication, public speaking', 'verified', current_timestamp()),
(3, 1, '2025-06-03', '08:15:00', '17:15:00', 9.00, 'Accompanied senior guide on city tour', 'Tour guiding, time management', 'pending', current_timestamp());

-- Attendance for Student 2 (Mary Akinyi)
INSERT INTO `attendance` (`attendance_id`, `student_id`, `date`, `check_in`, `check_out`, `hours_worked`, `task_description`, `skills_learned`, `supervisor_verification`, `created_at`) VALUES
(4, 2, '2025-06-15', '08:45:00', '17:15:00', 8.50, 'Marketing team meeting and campaign review', 'Marketing strategy, teamwork', 'verified', current_timestamp()),
(5, 2, '2025-06-16', '09:00:00', '17:30:00', 8.50, 'Social media content creation', 'Content creation, social media', 'pending', current_timestamp());

-- ============================================
-- ADD NOTIFICATIONS FOR STUDENTS
-- ============================================

INSERT INTO `notifications` (`notification_id`, `user_id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES
(1, 8, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 0, current_timestamp()),
(2, 9, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 0, current_timestamp()),
(3, 10, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 0, current_timestamp()),
(4, 11, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 0, current_timestamp()),
(5, 12, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 0, current_timestamp()),
(6, 13, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 0, current_timestamp()),
(7, 14, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 0, current_timestamp()),
(8, 15, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 0, current_timestamp()),
(9, 16, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 0, current_timestamp()),
(10, 17, 'Welcome to CAMS', 'Your account has been activated. Welcome to the Comprehensive Attachment Management System!', 'success', 0, current_timestamp());

-- ============================================
-- UPDATE AUTO_INCREMENT VALUES
-- ============================================

ALTER TABLE `users` AUTO_INCREMENT = 18;
ALTER TABLE `students` AUTO_INCREMENT = 11;
ALTER TABLE `applications` AUTO_INCREMENT = 11;
ALTER TABLE `documents` AUTO_INCREMENT = 31;
ALTER TABLE `attendance` AUTO_INCREMENT = 6;
ALTER TABLE `notifications` AUTO_INCREMENT = 11;

-- ============================================
-- INDEXES AND CONSTRAINTS (Unchanged)
-- ============================================

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `user_type` (`user_type`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`student_id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `student_number` (`student_number`),
  ADD KEY `supervisor_id` (`supervisor_id`),
  ADD KEY `attachment_status` (`attachment_status`);

--
-- Indexes for table `supervisors`
--
ALTER TABLE `supervisors`
  ADD PRIMARY KEY (`supervisor_id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `staff_id` (`staff_id`),
  ADD KEY `availability` (`availability`);

--
-- Indexes for table `applications`
--
ALTER TABLE `applications`
  ADD PRIMARY KEY (`application_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `status` (`status`),
  ADD KEY `reviewed_by` (`reviewed_by`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`attendance_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `date` (`date`),
  ADD KEY `supervisor_verification` (`supervisor_verification`),
  ADD KEY `supervisor_id` (`supervisor_id`);

--
-- Indexes for table `evaluations`
--
ALTER TABLE `evaluations`
  ADD PRIMARY KEY (`evaluation_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `supervisor_id` (`supervisor_id`),
  ADD KEY `evaluation_type` (`evaluation_type`),
  ADD KEY `evaluation_date` (`evaluation_date`);

--
-- Indexes for table `documents`
--
ALTER TABLE `documents`
  ADD PRIMARY KEY (`document_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `document_type` (`document_type`),
  ADD KEY `status` (`status`),
  ADD KEY `reviewed_by` (`reviewed_by`);

--
-- Indexes for table `assignments`
--
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`assignment_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `supervisor_id` (`supervisor_id`),
  ADD KEY `assigned_by` (`assigned_by`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `is_read` (`is_read`),
  ADD KEY `created_at` (`created_at`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`message_id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`),
  ADD KEY `is_read` (`is_read`),
  ADD KEY `created_at` (`created_at`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`feedback_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `supervisor_id` (`supervisor_id`),
  ADD KEY `type` (`type`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`setting_id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`),
  ADD KEY `category` (`category`);

--
-- Indexes for table `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `action` (`action`),
  ADD KEY `created_at` (`created_at`);

--
-- Indexes for table `reminders`
--
ALTER TABLE `reminders`
  ADD PRIMARY KEY (`reminder_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `reminder_date` (`reminder_date`),
  ADD KEY `is_completed` (`is_completed`);

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `students_ibfk_2` FOREIGN KEY (`supervisor_id`) REFERENCES `supervisors` (`supervisor_id`) ON DELETE SET NULL;

--
-- Constraints for table `supervisors`
--
ALTER TABLE `supervisors`
  ADD CONSTRAINT `supervisors_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `applications`
--
ALTER TABLE `applications`
  ADD CONSTRAINT `applications_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `applications_ibfk_2` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendance_ibfk_2` FOREIGN KEY (`supervisor_id`) REFERENCES `supervisors` (`supervisor_id`) ON DELETE SET NULL;

--
-- Constraints for table `evaluations`
--
ALTER TABLE `evaluations`
  ADD CONSTRAINT `evaluations_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `evaluations_ibfk_2` FOREIGN KEY (`supervisor_id`) REFERENCES `supervisors` (`supervisor_id`) ON DELETE CASCADE;

--
-- Constraints for table `documents`
--
ALTER TABLE `documents`
  ADD CONSTRAINT `documents_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `documents_ibfk_2` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `assignments`
--
ALTER TABLE `assignments`
  ADD CONSTRAINT `assignments_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `assignments_ibfk_2` FOREIGN KEY (`supervisor_id`) REFERENCES `supervisors` (`supervisor_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `assignments_ibfk_3` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `feedback`
--
ALTER TABLE `feedback`
  ADD CONSTRAINT `feedback_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `feedback_ibfk_2` FOREIGN KEY (`supervisor_id`) REFERENCES `supervisors` (`supervisor_id`) ON DELETE CASCADE;

--
-- Constraints for table `logs`
--
ALTER TABLE `logs`
  ADD CONSTRAINT `logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `reminders`
--
ALTER TABLE `reminders`
  ADD CONSTRAINT `reminders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

COMMIT;