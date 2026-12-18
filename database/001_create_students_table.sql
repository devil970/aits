-- ============================================================================
-- AITS – Atharva IT Services
-- Migration: 001_create_students_table.sql
--
-- Safe, non-destructive migration for the `students` table.
-- Does NOT drop or overwrite any existing tables or student records.
-- Compatible with MySQL 8.0+ / MariaDB 10.4+ (XAMPP & Hostinger).
-- ============================================================================

CREATE TABLE IF NOT EXISTS `students` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_id` VARCHAR(20) NOT NULL,
    `full_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(191) NOT NULL,
    `mobile` VARCHAR(15) NOT NULL,
    `date_of_birth` DATE NOT NULL,
    `gender` VARCHAR(30) NULL DEFAULT NULL,
    `college_name` VARCHAR(200) NOT NULL,
    `university_name` VARCHAR(200) NOT NULL,
    `course` VARCHAR(100) NOT NULL,
    `academic_year` VARCHAR(50) NOT NULL,
    `specialization` VARCHAR(150) NULL DEFAULT NULL,
    `password` VARCHAR(255) NOT NULL,
    `account_status` ENUM('active', 'inactive', 'pending', 'suspended') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_students_student_id` (`student_id`),
    UNIQUE KEY `uq_students_email` (`email`),
    UNIQUE KEY `uq_students_mobile` (`mobile`),
    KEY `idx_students_account_status` (`account_status`),
    KEY `idx_students_course` (`course`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
