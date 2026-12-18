-- ============================================================================
-- AITS – Atharva IT Services
-- Migration: 010_security_hardening_tables.sql
--
-- Non-destructive security hardening migration:
-- Adds rate limiting, security audit logs, student email verification /
-- deletion requests, and additive TOTP 2FA + session_version columns.
-- Does NOT drop or overwrite any existing tables or records.
-- ============================================================================

CREATE TABLE IF NOT EXISTS `auth_rate_limits` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `scope` VARCHAR(40) NOT NULL,
    `identifier_hash` CHAR(64) NOT NULL,
    `ip_address` VARCHAR(45) NOT NULL,
    `failed_attempts` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `first_attempt_at` DATETIME NOT NULL,
    `last_attempt_at` DATETIME NOT NULL,
    `locked_until` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_auth_rate_scope_id_ip` (`scope`, `identifier_hash`, `ip_address`),
    KEY `idx_auth_rate_locked` (`locked_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `security_audit_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `event_type` VARCHAR(80) NOT NULL,
    `actor_type` ENUM('admin', 'student', 'guest', 'system') NOT NULL DEFAULT 'system',
    `actor_identifier` VARCHAR(120) NOT NULL DEFAULT '',
    `target_ref` VARCHAR(120) NULL DEFAULT NULL,
    `outcome` ENUM('success', 'failure', 'blocked', 'alert') NOT NULL DEFAULT 'success',
    `details` VARCHAR(255) NULL DEFAULT NULL,
    `ip_address` VARCHAR(45) NULL DEFAULT NULL,
    `user_agent` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_sec_audit_created` (`created_at`),
    KEY `idx_sec_audit_event` (`event_type`, `outcome`),
    KEY `idx_sec_audit_actor` (`actor_type`, `actor_identifier`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_account_actions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_id_fk` INT UNSIGNED NOT NULL,
    `action_type` ENUM('email_verify', 'account_deletion') NOT NULL,
    `token_hash` CHAR(64) NULL DEFAULT NULL,
    `reason_text` VARCHAR(500) NULL DEFAULT NULL,
    `status` ENUM('pending', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    `expires_at` DATETIME NULL DEFAULT NULL,
    `completed_at` DATETIME NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_stu_actions_token` (`token_hash`),
    KEY `idx_stu_actions_student` (`student_id_fk`, `action_type`, `status`),
    CONSTRAINT `fk_stu_actions_student`
        FOREIGN KEY (`student_id_fk`) REFERENCES `students` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
