-- ============================================================================
-- AITS – Atharva IT Services
-- Migration: 002_create_password_resets_table.sql
--
-- Safe, non-destructive migration for student password reset tokens.
-- Stores ONLY SHA-256 hashes of reset tokens (never plain-text tokens).
-- Does NOT drop or alter any existing tables or student records.
-- ============================================================================

CREATE TABLE IF NOT EXISTS `student_password_resets` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_id_fk` INT UNSIGNED NOT NULL,
    `token_hash` CHAR(64) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `used_at` DATETIME NULL DEFAULT NULL,
    `request_ip` VARCHAR(45) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_password_resets_token_hash` (`token_hash`),
    KEY `idx_password_resets_student_expires` (`student_id_fk`, `expires_at`),
    CONSTRAINT `fk_password_resets_student`
        FOREIGN KEY (`student_id_fk`) REFERENCES `students` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
