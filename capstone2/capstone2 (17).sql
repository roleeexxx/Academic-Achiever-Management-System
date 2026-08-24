-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 12, 2025 at 09:40 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `capstone2`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `reset_capstone_data` ()   BEGIN
    -- Disable FK checks
    SET FOREIGN_KEY_CHECKS = 0;

    -- Delete from child tables first
    DELETE FROM grade_change_requests;
    DELETE FROM notifications;
    DELETE FROM recognition;
    DELETE FROM reports;

    -- Then delete from parent
    DELETE FROM grade_slips;

    -- Reset auto increments
    ALTER TABLE grade_change_requests AUTO_INCREMENT = 1;
    ALTER TABLE grade_slips AUTO_INCREMENT = 1;
    ALTER TABLE notifications AUTO_INCREMENT = 1;
    ALTER TABLE recognition AUTO_INCREMENT = 1;
    ALTER TABLE reports AUTO_INCREMENT = 1;

    -- Re-enable FK checks
    SET FOREIGN_KEY_CHECKS = 1;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `course`
--

CREATE TABLE `course` (
  `course_id` int(11) NOT NULL,
  `course_name` varchar(100) NOT NULL,
  `dept_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `course`
--

INSERT INTO `course` (`course_id`, `course_name`, `dept_id`) VALUES
(1, 'BSIT', 1),
(2, 'BSCS', 1),
(3, 'BSHRM', 2),
(4, 'BSTM', 2),
(5, 'CCJ', 3),
(6, 'BSBA', 4);

-- --------------------------------------------------------

--
-- Table structure for table `criteria`
--

CREATE TABLE `criteria` (
  `criteria_id` int(11) NOT NULL,
  `min_gpa` decimal(3,2) DEFAULT NULL,
  `recognition_type` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `criteria`
--

INSERT INTO `criteria` (`criteria_id`, `min_gpa`, `recognition_type`) VALUES
(1, 1.50, 'Academic Scholar'),
(2, 1.75, 'Dean\'s Lister');

-- --------------------------------------------------------

--
-- Table structure for table `department`
--

CREATE TABLE `department` (
  `dept_id` int(11) NOT NULL,
  `dept_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `department`
--

INSERT INTO `department` (`dept_id`, `dept_name`) VALUES
(4, 'CBA'),
(3, 'CCJ'),
(1, 'CCS'),
(2, 'CHTM');

-- --------------------------------------------------------

--
-- Table structure for table `grade_change_requests`
--

CREATE TABLE `grade_change_requests` (
  `request_id` int(11) NOT NULL,
  `slip_id` int(11) NOT NULL,
  `new_gpa` decimal(3,2) NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `requested_by` int(11) NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `requested_at` datetime DEFAULT current_timestamp(),
  `reviewed_at` datetime DEFAULT NULL,
  `reviewer_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `grade_change_requests`
--

INSERT INTO `grade_change_requests` (`request_id`, `slip_id`, `new_gpa`, `reason`, `requested_by`, `status`, `requested_at`, `reviewed_at`, `reviewer_id`) VALUES
(1, 4, 1.32, 'nakalimutan', 5, 'approved', '2025-09-13 02:33:43', '2025-09-13 02:36:39', 1),
(2, 3, 1.20, 'nakalimutan', 5, 'approved', '2025-09-13 02:55:12', '2025-09-13 02:55:47', 1),
(3, 3, 1.00, 'asdsa', 5, 'approved', '2025-09-13 03:05:19', '2025-09-13 03:08:33', 1);

-- --------------------------------------------------------

--
-- Table structure for table `grade_slips`
--

CREATE TABLE `grade_slips` (
  `slip_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `upload_date` datetime DEFAULT current_timestamp(),
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `gpa` decimal(3,2) DEFAULT NULL,
  `semester_id` int(11) DEFAULT NULL,
  `school_year` char(9) DEFAULT NULL,
  `is_deleted` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `grade_slips`
--

INSERT INTO `grade_slips` (`slip_id`, `user_id`, `file_path`, `upload_date`, `status`, `gpa`, `semester_id`, `school_year`, `is_deleted`) VALUES
(3, 2, 'uploads/slip_68c45845e9b4e.png', '2025-09-13 01:28:37', 'approved', 1.00, 1, '2024-2025', 0),
(4, 2, 'uploads/slip_68c45aa22e0e0.png', '2025-09-13 01:38:42', 'approved', 1.32, 2, '2024-2025', 1);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notif_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `sent_date` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`notif_id`, `user_id`, `message`, `sent_date`) VALUES
(1, 2, 'Your grade slip has been approved.\nGPA: 1.34\nSemester: 1st Semester\nSchool Year: 2024-2025\nCourse: BSIT\nRecognition: Academic Scholar', '2025-09-13 01:08:01'),
(2, 2, 'Your grade slip has been approved.\nGPA: 1.75\nSemester: 2nd Semester\nSchool Year: 2024-2025\nDepartment: CSS\nCourse: BSIT\nRecognition: Dean\'s Lister', '2025-09-13 01:16:16'),
(3, 2, 'Your grade slip has been approved.\nGPA: 1.72\nSemester: 1st Semester\nSchool Year: 2024-2025\nDepartment: CSS\nCourse: BSIT\nRecognition: Dean\'s Lister', '2025-09-13 01:29:01'),
(4, 2, 'Your grade slip has been approved.\nGPA: 1.5\nSemester: 2nd Semester\nSchool Year: 2024-2025\nDepartment: CSS\nCourse: BSIT\nRecognition: Academic Scholar', '2025-09-13 01:38:49');

-- --------------------------------------------------------

--
-- Table structure for table `recognition`
--

CREATE TABLE `recognition` (
  `recognition_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `gpa` decimal(3,2) DEFAULT NULL,
  `semester_id` int(11) DEFAULT NULL,
  `school_year` varchar(20) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT NULL,
  `generated_at` datetime DEFAULT current_timestamp(),
  `recognition_type` varchar(100) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `dept_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `recognition`
--

INSERT INTO `recognition` (`recognition_id`, `user_id`, `gpa`, `semester_id`, `school_year`, `status`, `generated_at`, `recognition_type`, `course_id`, `dept_id`) VALUES
(3, 2, 1.00, 1, '2024-2025', 'active', '2025-09-13 03:08:33', 'Academic Scholar', 1, 1),
(4, 2, 1.32, 2, '2024-2025', 'active', '2025-09-13 02:36:39', 'Academic Scholar', 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `report_id` int(11) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `report_type` varchar(50) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `generated_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reports`
--

INSERT INTO `reports` (`report_id`, `created_by`, `report_type`, `content`, `generated_at`) VALUES
(1, 1, 'recognition', '', '2025-09-13 01:02:05'),
(2, 1, 'recognition', '', '2025-09-13 01:02:30');

-- --------------------------------------------------------

--
-- Table structure for table `semester`
--

CREATE TABLE `semester` (
  `semester_id` int(11) NOT NULL,
  `semester_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `semester`
--

INSERT INTO `semester` (`semester_id`, `semester_name`) VALUES
(1, '1st Semester'),
(2, '2nd Semester'),
(3, 'Summer');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `student_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `birthday` date NOT NULL,
  `gender` varchar(10) NOT NULL,
  `age` int(3) NOT NULL,
  `course_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`student_id`, `user_id`, `fullname`, `birthday`, `gender`, `age`, `course_id`) VALUES
(1, 2, 'Rolly Manabat', '2004-02-10', 'Male', 21, 1),
(2, 4, 'POPOL KUPA', '0000-00-00', 'Male', 0, 3);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('student','faculty','admin') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `name`, `email`, `password`, `role`) VALUES
(1, 'admin', 'admin@trimex.edu', '$2y$10$wf0yTV2D.9MJNfYbmrPRA.jGZ8BhTWIxXHy2gA/vKrTrHolpfjp0C', 'admin'),
(2, 'olek', 'rollymanabat@trimexcolleges.edu.ph', '$2y$10$ZH6.hgcCYK5ZAmHZfzI/4.40GoBaVMsPgFIjxg0aEmux0GogW/SXG', 'student'),
(3, 'bea anne', 'beaannesamonte@trimexcolleges.edu.ph', '$2y$10$KvGhX5g9OBF0myYuewQIIuC6GjFyxKLirPGktNe5qXaU2k9W/c6Vu', 'student'),
(4, 'popol kupa', 'popol@trimexcolleges.edu.ph', '$2y$10$buS1SOAPiNGr2A1Riz4mGeLcoJk2GFBv0xdFYyouqs5AqNS6DBela', 'student'),
(5, 'faculty', 'faculty@trimexcolleges.edu.ph', '$2y$10$4JwO1BPnEn7q6fdGp9.yqee/Kq2hf117r.lgbqeltnD2wWTUe6xom', 'faculty'),
(8, 'Alfred Paldez', 'alfredpaldez@trimexcolleges.edu.ph', '$2y$10$/AigQSqNVOXmVz5wUgqomenLizw9Du3Ra86xUCYp/oct90PGvYX16', 'student');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `course`
--
ALTER TABLE `course`
  ADD PRIMARY KEY (`course_id`),
  ADD UNIQUE KEY `course_name` (`course_name`),
  ADD KEY `dept_id` (`dept_id`);

--
-- Indexes for table `criteria`
--
ALTER TABLE `criteria`
  ADD PRIMARY KEY (`criteria_id`);

--
-- Indexes for table `department`
--
ALTER TABLE `department`
  ADD PRIMARY KEY (`dept_id`),
  ADD UNIQUE KEY `dept_name` (`dept_name`);

--
-- Indexes for table `grade_change_requests`
--
ALTER TABLE `grade_change_requests`
  ADD PRIMARY KEY (`request_id`),
  ADD KEY `gcr_slip_fk` (`slip_id`),
  ADD KEY `gcr_requested_by_fk` (`requested_by`),
  ADD KEY `gcr_reviewer_fk` (`reviewer_id`);

--
-- Indexes for table `grade_slips`
--
ALTER TABLE `grade_slips`
  ADD PRIMARY KEY (`slip_id`),
  ADD KEY `idx_slips_user` (`user_id`),
  ADD KEY `idx_slips_sem` (`semester_id`),
  ADD KEY `idx_slips_sy` (`school_year`),
  ADD KEY `idx_slips_status` (`status`),
  ADD KEY `idx_grade_slips_is_deleted` (`is_deleted`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notif_id`),
  ADD KEY `notifications_ibfk_1` (`user_id`);

--
-- Indexes for table `recognition`
--
ALTER TABLE `recognition`
  ADD PRIMARY KEY (`recognition_id`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `fk_recognition_dept` (`dept_id`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`report_id`),
  ADD KEY `reports_ibfk_1` (`created_by`);

--
-- Indexes for table `semester`
--
ALTER TABLE `semester`
  ADD PRIMARY KEY (`semester_id`),
  ADD UNIQUE KEY `semester_name` (`semester_name`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`student_id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `course`
--
ALTER TABLE `course`
  MODIFY `course_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `criteria`
--
ALTER TABLE `criteria`
  MODIFY `criteria_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `department`
--
ALTER TABLE `department`
  MODIFY `dept_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `grade_change_requests`
--
ALTER TABLE `grade_change_requests`
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `grade_slips`
--
ALTER TABLE `grade_slips`
  MODIFY `slip_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notif_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `recognition`
--
ALTER TABLE `recognition`
  MODIFY `recognition_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `report_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `semester`
--
ALTER TABLE `semester`
  MODIFY `semester_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `student_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `course`
--
ALTER TABLE `course`
  ADD CONSTRAINT `course_ibfk_1` FOREIGN KEY (`dept_id`) REFERENCES `department` (`dept_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `grade_change_requests`
--
ALTER TABLE `grade_change_requests`
  ADD CONSTRAINT `gcr_requested_by_fk` FOREIGN KEY (`requested_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `gcr_reviewer_fk` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `gcr_slip_fk` FOREIGN KEY (`slip_id`) REFERENCES `grade_slips` (`slip_id`) ON DELETE CASCADE;

--
-- Constraints for table `grade_slips`
--
ALTER TABLE `grade_slips`
  ADD CONSTRAINT `grade_slips_semester_fk` FOREIGN KEY (`semester_id`) REFERENCES `semester` (`semester_id`),
  ADD CONSTRAINT `grade_slips_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `recognition`
--
ALTER TABLE `recognition`
  ADD CONSTRAINT `fk_recognition_dept` FOREIGN KEY (`dept_id`) REFERENCES `department` (`dept_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `recognition_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `course` (`course_id`);

--
-- Constraints for table `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `course` (`course_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
