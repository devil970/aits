-- ============================================================================
-- AITS – Atharva IT Services
-- Migration: 008_create_hosting_tables.sql
--
-- Safe, non-destructive migration for Shared Web Hosting Plans,
-- Customer Enquiries, Active Customer Validity Tracking, and Audit Logs.
-- Does NOT drop or overwrite any existing tables or records.
-- Compatible with MySQL 8.0+ / MariaDB 10.4+ (XAMPP & Hostinger).
-- ============================================================================

CREATE TABLE IF NOT EXISTS `hosting_plans` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `plan_slug` VARCHAR(60) NOT NULL,
    `plan_name` VARCHAR(100) NOT NULL,
    `price_inr` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `validity_days` SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    `validity_label` VARCHAR(60) NOT NULL,
    `features_json` TEXT NOT NULL,
    `support_level` VARCHAR(150) NOT NULL DEFAULT 'Basic Technical Support',
    `renewal_terms` VARCHAR(255) NOT NULL DEFAULT 'Manual renewal confirmation prior to expiry',
    `is_highlighted` TINYINT(1) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 10,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_hosting_plans_slug` (`plan_slug`),
    KEY `idx_hosting_plans_active_sort` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hosting_enquiries` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `enquiry_code` VARCHAR(24) NOT NULL,
    `plan_id_fk` INT UNSIGNED NULL DEFAULT NULL,
    `selected_plan_name` VARCHAR(100) NOT NULL,
    `selected_price_inr` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `selected_validity_label` VARCHAR(60) NOT NULL,
    `full_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(191) NOT NULL,
    `mobile` VARCHAR(25) NOT NULL,
    `organization_name` VARCHAR(150) NULL DEFAULT NULL,
    `website_domain` VARCHAR(191) NULL DEFAULT NULL,
    `website_type` VARCHAR(100) NOT NULL,
    `additional_requirements` TEXT NULL,
    `status` ENUM('pending', 'contacted', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    `admin_notes` TEXT NULL,
    `requested_start_date` DATE NULL DEFAULT NULL,
    `requested_expiry_date` DATE NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_hosting_enquiries_code` (`enquiry_code`),
    KEY `idx_hosting_enquiries_status` (`status`, `created_at`),
    KEY `idx_hosting_enquiries_plan` (`plan_id_fk`),
    CONSTRAINT `fk_hosting_enquiries_plan`
        FOREIGN KEY (`plan_id_fk`) REFERENCES `hosting_plans` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hosting_customers` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `customer_code` VARCHAR(24) NOT NULL,
    `enquiry_id_fk` BIGINT UNSIGNED NULL DEFAULT NULL,
    `plan_id_fk` INT UNSIGNED NULL DEFAULT NULL,
    `plan_name` VARCHAR(100) NOT NULL,
    `price_inr` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `validity_days` SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    `full_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(191) NOT NULL,
    `mobile` VARCHAR(25) NOT NULL,
    `organization_name` VARCHAR(150) NULL DEFAULT NULL,
    `website_domain` VARCHAR(191) NULL DEFAULT NULL,
    `start_date` DATE NOT NULL,
    `expiry_date` DATE NOT NULL,
    `renewal_status` ENUM('active', 'renewal_due', 'renewed', 'expired', 'paused') NOT NULL DEFAULT 'active',
    `last_reminder_sent_at` DATETIME NULL DEFAULT NULL,
    `internal_notes` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_hosting_customers_code` (`customer_code`),
    KEY `idx_hosting_customers_expiry` (`expiry_date`, `renewal_status`),
    CONSTRAINT `fk_hosting_customers_enquiry`
        FOREIGN KEY (`enquiry_id_fk`) REFERENCES `hosting_enquiries` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE,
    CONSTRAINT `fk_hosting_customers_plan`
        FOREIGN KEY (`plan_id_fk`) REFERENCES `hosting_plans` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `hosting_activity_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `enquiry_id_fk` BIGINT UNSIGNED NULL DEFAULT NULL,
    `customer_id_fk` BIGINT UNSIGNED NULL DEFAULT NULL,
    `actor_username` VARCHAR(60) NOT NULL,
    `action_type` VARCHAR(80) NOT NULL,
    `description` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_hosting_activity_created` (`created_at`),
    KEY `idx_hosting_activity_enquiry` (`enquiry_id_fk`),
    KEY `idx_hosting_activity_customer` (`customer_id_fk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
