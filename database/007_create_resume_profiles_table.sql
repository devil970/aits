-- ============================================================================
-- AITS – Atharva IT Services
-- Migration: 007_create_resume_profiles_table.sql
--
-- Safe, non-destructive migration for the AI-Powered ATS Resume Builder.
-- Does NOT drop or overwrite any existing tables or student records.
-- Compatible with MySQL 8.0+ / MariaDB 10.4+ (XAMPP & Hostinger).
-- ============================================================================

CREATE TABLE IF NOT EXISTS `resume_profiles` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_id` INT UNSIGNED NULL DEFAULT NULL,
    `resume_title` VARCHAR(150) NOT NULL DEFAULT 'My ATS Resume',
    `target_job_role` VARCHAR(120) NOT NULL DEFAULT '',
    `personal_details` LONGTEXT NOT NULL,
    `professional_summary` LONGTEXT NOT NULL,
    `education_data` LONGTEXT NOT NULL,
    `skills_data` LONGTEXT NOT NULL,
    `experience_data` LONGTEXT NOT NULL,
    `projects_data` LONGTEXT NOT NULL,
    `certifications_data` LONGTEXT NOT NULL,
    `additional_data` LONGTEXT NOT NULL,
    `job_description` TEXT NULL,
    `selected_template` VARCHAR(40) NOT NULL DEFAULT 'classic',
    `photo_path` VARCHAR(255) NULL DEFAULT NULL,
    `ats_score_snapshot` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_resume_profiles_student_updated` (`student_id`, `updated_at`),
    CONSTRAINT `fk_resume_profiles_student`
        FOREIGN KEY (`student_id`) REFERENCES `students` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
