-- ============================================================================
-- AITS – Atharva IT Services
-- Migration: 004_create_email_notification_system.sql
--
-- Safe, non-destructive migration for Hostinger SMTP Email Notifications,
-- Admin Management, Email Logging, Queueing, Documents & Assignments.
-- Does NOT drop or overwrite any existing tables or student records.
-- ============================================================================

CREATE TABLE IF NOT EXISTS `admins` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(60) NOT NULL,
    `email` VARCHAR(191) NOT NULL,
    `full_name` VARCHAR(120) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('super_admin', 'coordinator') NOT NULL DEFAULT 'super_admin',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_admins_username` (`username`),
    UNIQUE KEY `uq_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `email_settings` (
    `id` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `smtp_host` VARCHAR(191) NOT NULL DEFAULT 'smtp.hostinger.com',
    `smtp_port` SMALLINT UNSIGNED NOT NULL DEFAULT 465,
    `smtp_encryption` ENUM('ssl', 'tls') NOT NULL DEFAULT 'ssl',
    `smtp_username` VARCHAR(191) NOT NULL DEFAULT 'atharvastore@atharvacybercafe.store',
    `smtp_password_enc` TEXT NULL,
    `from_email` VARCHAR(191) NOT NULL DEFAULT 'atharvastore@atharvacybercafe.store',
    `from_name` VARCHAR(150) NOT NULL DEFAULT 'AITS – Atharva IT Services',
    `daily_limit` SMALLINT UNSIGNED NOT NULL DEFAULT 100,
    `batch_size` TINYINT UNSIGNED NOT NULL DEFAULT 15,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `email_settings` (
    `id`, `smtp_host`, `smtp_port`, `smtp_encryption`, `smtp_username`, `from_email`, `from_name`, `daily_limit`, `batch_size`
) VALUES (
    1, 'smtp.hostinger.com', 465, 'ssl', 'atharvastore@atharvacybercafe.store', 'atharvastore@atharvacybercafe.store', 'AITS – Atharva IT Services', 100, 15
);

CREATE TABLE IF NOT EXISTS `email_notification_preferences` (
    `notification_type` VARCHAR(64) NOT NULL,
    `label` VARCHAR(120) NOT NULL,
    `is_enabled` TINYINT(1) NOT NULL DEFAULT 1,
    `custom_subject` VARCHAR(255) NULL DEFAULT NULL,
    `custom_intro` TEXT NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`notification_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `email_notification_preferences` (`notification_type`, `label`, `is_enabled`) VALUES
('student_registration',         'Successful Student Registration',       1),
('welcome_confirmation',         'Welcome & Account Confirmation',        1),
('application_received',         'Internship Application Received',       1),
('application_approved',         'Internship Application Approved',       1),
('application_rejected',         'Internship Application Rejected',       1),
('offer_letter_generated',       'Offer Letter Generated (with PDF)',     1),
('training_enrollment',          'Training Enrollment Confirmation',      1),
('project_assignment',           'Project Assignment',                    1),
('project_completion',           'Project Completion',                    1),
('internship_completion',        'Internship Completion',                 1),
('training_certificate_issued',  'Training Certificate Issued (Dashboard Only)',0),
('project_certificate_issued',   'Project Certificate Issued (Dashboard Only)', 0),
('internship_certificate_issued','Internship Certificate Issued (Dashboard Only)',0),
('announcement',                 'Important Announcements',               1);

CREATE TABLE IF NOT EXISTS `email_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_id` VARCHAR(20) NULL DEFAULT NULL,
    `recipient_email` VARCHAR(191) NOT NULL,
    `subject` VARCHAR(255) NOT NULL,
    `notification_type` VARCHAR(64) NOT NULL,
    `event_key` VARCHAR(128) NULL DEFAULT NULL,
    `attachment_reference` VARCHAR(255) NULL DEFAULT NULL,
    `status` ENUM('queued', 'sent', 'failed') NOT NULL DEFAULT 'queued',
    `retry_count` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `error_message` TEXT NULL,
    `sent_at` DATETIME NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_email_logs_event_key` (`event_key`),
    KEY `idx_email_logs_status_created` (`status`, `created_at`),
    KEY `idx_email_logs_student` (`student_id`),
    KEY `idx_email_logs_type` (`notification_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `email_queue` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_id` VARCHAR(20) NULL DEFAULT NULL,
    `recipient_email` VARCHAR(191) NOT NULL,
    `recipient_name` VARCHAR(120) NOT NULL,
    `subject` VARCHAR(255) NOT NULL,
    `notification_type` VARCHAR(64) NOT NULL,
    `event_key` VARCHAR(128) NULL DEFAULT NULL,
    `body_html` MEDIUMTEXT NOT NULL,
    `body_text` MEDIUMTEXT NULL,
    `attachment_reference` VARCHAR(255) NULL DEFAULT NULL,
    `status` ENUM('pending', 'processing', 'sent', 'failed') NOT NULL DEFAULT 'pending',
    `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `last_error` TEXT NULL,
    `scheduled_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_email_queue_event_key` (`event_key`),
    KEY `idx_email_queue_status_sched` (`status`, `scheduled_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_documents` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `document_code` VARCHAR(32) NOT NULL,
    `document_type` ENUM('offer_letter', 'internship_certificate', 'training_certificate', 'project_certificate') NOT NULL,
    `student_id_fk` INT UNSIGNED NOT NULL,
    `enrollment_id_fk` BIGINT UNSIGNED NULL DEFAULT NULL,
    `program_title` VARCHAR(150) NOT NULL,
    `duration_text` VARCHAR(80) NULL DEFAULT NULL,
    `project_title` VARCHAR(150) NULL DEFAULT NULL,
    `file_path` VARCHAR(255) NOT NULL,
    `verification_token` CHAR(32) NOT NULL,
    `issued_at` DATE NOT NULL,
    `issued_by_admin_id` INT UNSIGNED NULL DEFAULT NULL,
    `status` ENUM('active', 'revoked') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_student_documents_code` (`document_code`),
    KEY `idx_student_documents_student` (`student_id_fk`, `document_type`),
    CONSTRAINT `fk_student_documents_student`
        FOREIGN KEY (`student_id_fk`) REFERENCES `students` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_assignments` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_id_fk` INT UNSIGNED NOT NULL,
    `enrollment_id_fk` BIGINT UNSIGNED NULL DEFAULT NULL,
    `assignment_type` ENUM('training', 'project') NOT NULL DEFAULT 'project',
    `title` VARCHAR(150) NOT NULL,
    `description` TEXT NULL,
    `status` ENUM('assigned', 'completed') NOT NULL DEFAULT 'assigned',
    `assigned_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `completed_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_student_assignments_student` (`student_id_fk`, `assignment_type`, `status`),
    CONSTRAINT `fk_student_assignments_student`
        FOREIGN KEY (`student_id_fk`) REFERENCES `students` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
