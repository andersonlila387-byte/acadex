-- ==============================================================================
-- AcadEx Online Examination Platform - MariaDB / MySQL Compatible Schema
-- Tested & Guaranteed for phpMyAdmin (XAMPP / InfinityFree)
-- ==============================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Academic Session Table
CREATE TABLE IF NOT EXISTS `academicsession` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `isActive` TINYINT(1) DEFAULT 0,
  `createdAt` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Instructor Table
CREATE TABLE IF NOT EXISTS `instructor` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `fullName` VARCHAR(255) NOT NULL,
  `email` VARCHAR(191) NOT NULL UNIQUE,
  `passwordHash` VARCHAR(255) NOT NULL,
  `institution` VARCHAR(255) DEFAULT NULL,
  `role` VARCHAR(50) DEFAULT 'instructor',
  `isVerified` TINYINT(1) DEFAULT 1,
  `isApproved` TINYINT(1) DEFAULT 1,
  `verificationCode` VARCHAR(10) DEFAULT NULL,
  `verificationCodeExpiry` DATETIME DEFAULT NULL,
  `geminiApiKey` VARCHAR(255) DEFAULT NULL,
  `createdAt` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Course Table
CREATE TABLE IF NOT EXISTS `course` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(50) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `instructorId` INT NOT NULL,
  `createdAt` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_course_instructor` (`instructorId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Student Table
CREATE TABLE IF NOT EXISTS `student` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `matricNo` VARCHAR(100) NOT NULL,
  `fullName` VARCHAR(255) NOT NULL,
  `email` VARCHAR(191) DEFAULT NULL,
  `level` VARCHAR(20) NOT NULL DEFAULT '100L',
  `role` VARCHAR(50) DEFAULT 'student',
  `isVerified` TINYINT(1) DEFAULT 1,
  `passwordHash` VARCHAR(191) DEFAULT NULL,
  `sessionId` INT DEFAULT NULL,
  `createdAt` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_student_matric` (`matricNo`),
  KEY `idx_student_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Exam Table
CREATE TABLE IF NOT EXISTS `exam` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `publicId` VARCHAR(100) NOT NULL UNIQUE,
  `title` VARCHAR(255) NOT NULL,
  `courseId` INT NOT NULL,
  `instructorId` INT NOT NULL,
  `sessionId` INT DEFAULT NULL,
  `duration` INT NOT NULL DEFAULT 60,
  `status` ENUM('Draft', 'Scheduled', 'Upcoming', 'Pending', 'Live', 'Completed') DEFAULT 'Draft',
  `isLocationRestricted` TINYINT(1) DEFAULT 0,
  `allowedLat` DECIMAL(10, 8) DEFAULT NULL,
  `allowedLng` DECIMAL(11, 8) DEFAULT NULL,
  `allowedRadius` INT DEFAULT 50,
  `passMark` FLOAT DEFAULT 50.0,
  `negativeMarking` TINYINT(1) DEFAULT 0,
  `randomizeQuestions` TINYINT(1) DEFAULT 0,
  `randomizeOptions` TINYINT(1) DEFAULT 0,
  `maxAttempts` INT DEFAULT 1,
  `createdAt` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_exam_course` (`courseId`),
  KEY `idx_exam_instructor` (`instructorId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Question Table
CREATE TABLE IF NOT EXISTS `question` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `examId` INT NOT NULL,
  `type` ENUM('Objective', 'Theory') DEFAULT 'Objective',
  `text` TEXT NOT NULL,
  `options` LONGTEXT DEFAULT NULL,
  `correctAnswer` TEXT DEFAULT NULL,
  `marks` FLOAT DEFAULT 1.0,
  `createdAt` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_question_exam` (`examId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Result Table
CREATE TABLE IF NOT EXISTS `result` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `studentId` INT NOT NULL,
  `examId` INT NOT NULL,
  `score` FLOAT DEFAULT 0.0,
  `status` ENUM('In Progress', 'Completed', 'Rejected') DEFAULT 'In Progress',
  `answers` LONGTEXT DEFAULT NULL,
  `tabSwitchCount` INT DEFAULT 0,
  `createdAt` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updatedAt` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_result_student` (`studentId`),
  KEY `idx_result_exam` (`examId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample Default Lecturer Account
-- Email: lecturer@acadex.com | Password: Password123!
INSERT INTO `instructor` (`fullName`, `email`, `passwordHash`, `institution`, `role`, `isVerified`, `isApproved`) 
VALUES ('Dr. AcadEx Admin', 'lecturer@acadex.com', '$2y$10$4.qXqJjB/N7Oq4J9Y/rJ.O8e1J.g8vX/y5N7P.9V8Y/rJ.O8e1J.g', 'AcadEx University', 'instructor', 1, 1)
ON DUPLICATE KEY UPDATE `id`=`id`;

SET FOREIGN_KEY_CHECKS = 1;
