-- ============================================================================
-- AITS – Atharva IT Services
-- Migration: 003_create_student_portal_tables.sql
--
-- Safe, non-destructive migration for student applications, enrollments,
-- offer letters, and completion certificates.
-- Does NOT drop or overwrite any existing tables or student records.
-- ============================================================================

CREATE TABLE IF NOT EXISTS `student_applications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `application_code` VARCHAR(24) NOT NULL,
    `student_id_fk` INT UNSIGNED NOT NULL,
    `program_slug` VARCHAR(80) NOT NULL,
    `program_title` VARCHAR(120) NOT NULL,
    `program_track` ENUM('Free', 'Paid') NOT NULL DEFAULT 'Free',
    `learning_mode` ENUM('Online', 'Offline', 'Hybrid') NOT NULL DEFAULT 'Online',
    `portfolio_url` VARCHAR(255) NULL DEFAULT NULL,
    `statement_of_interest` TEXT NULL,
    `status` ENUM('pending', 'under_review', 'approved', 'rejected', 'withdrawn') NOT NULL DEFAULT 'pending',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_student_applications_code` (`application_code`),
    KEY `idx_student_applications_student_status` (`student_id_fk`, `status`),
    CONSTRAINT `fk_student_applications_student`
        FOREIGN KEY (`student_id_fk`) REFERENCES `students` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_enrollments` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `enrollment_code` VARCHAR(24) NOT NULL,
    `student_id_fk` INT UNSIGNED NOT NULL,
    `application_id_fk` BIGINT UNSIGNED NULL DEFAULT NULL,
    `program_title` VARCHAR(120) NOT NULL,
    `program_track` ENUM('Free', 'Paid') NOT NULL DEFAULT 'Free',
    `learning_mode` ENUM('Online', 'Offline', 'Hybrid') NOT NULL DEFAULT 'Online',
    `start_date` DATE NULL DEFAULT NULL,
    `end_date` DATE NULL DEFAULT NULL,
    `progress_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `internship_status` ENUM('upcoming', 'active', 'completed', 'cancelled') NOT NULL DEFAULT 'upcoming',
    `offer_letter_code` VARCHAR(32) NULL DEFAULT NULL,
    `offer_issued_at` DATE NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_student_enrollments_code` (`enrollment_code`),
    UNIQUE KEY `uq_student_enrollments_offer_code` (`offer_letter_code`),
    KEY `idx_student_enrollments_student` (`student_id_fk`, `internship_status`),
    CONSTRAINT `fk_student_enrollments_student`
        FOREIGN KEY (`student_id_fk`) REFERENCES `students` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT `fk_student_enrollments_application`
        FOREIGN KEY (`application_id_fk`) REFERENCES `student_applications` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_certificates` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `certificate_code` VARCHAR(32) NOT NULL,
    `student_id_fk` INT UNSIGNED NOT NULL,
    `enrollment_id_fk` BIGINT UNSIGNED NULL DEFAULT NULL,
    `program_title` VARCHAR(120) NOT NULL,
    `issued_date` DATE NOT NULL,
    `status` ENUM('issued', 'revoked') NOT NULL DEFAULT 'issued',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_student_certificates_code` (`certificate_code`),
    KEY `idx_student_certificates_student` (`student_id_fk`, `status`),
    CONSTRAINT `fk_student_certificates_student`
        FOREIGN KEY (`student_id_fk`) REFERENCES `students` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT `fk_student_certificates_enrollment`
        FOREIGN KEY (`enrollment_id_fk`) REFERENCES `student_enrollments` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
