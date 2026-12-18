-- ============================================================================
-- AITS – Atharva IT Services
-- Migration: 009_create_digital_services_tables.sql
--
-- Safe, non-destructive migration for IT & Digital Services Catalog
-- and Customer Orders / Enquiries.
-- Does NOT drop or overwrite any existing tables or records.
-- Compatible with MySQL 8.0+ / MariaDB 10.4+ (XAMPP & Hostinger).
-- ============================================================================

CREATE TABLE IF NOT EXISTS `digital_services` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `service_slug` VARCHAR(60) NOT NULL,
    `service_name` VARCHAR(120) NOT NULL,
    `category_name` VARCHAR(80) NOT NULL DEFAULT 'IT & Digital Services',
    `icon` VARCHAR(64) NOT NULL DEFAULT 'bi-gear',
    `short_desc` TEXT NOT NULL,
    `scope_details` TEXT NOT NULL,
    `deliverables_json` TEXT NOT NULL,
    `price_prefix` VARCHAR(40) NOT NULL DEFAULT 'Starting from',
    `price_min_inr` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `price_max_inr` DECIMAL(10,2) NULL DEFAULT NULL,
    `price_note` VARCHAR(160) NULL DEFAULT NULL,
    `allows_attachment` TINYINT(1) NOT NULL DEFAULT 1,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 10,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_digital_services_slug` (`service_slug`),
    KEY `idx_digital_services_active_sort` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `digital_service_orders` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_code` VARCHAR(24) NOT NULL,
    `service_id_fk` INT UNSIGNED NULL DEFAULT NULL,
    `student_id_fk` INT UNSIGNED NULL DEFAULT NULL,
    `service_name` VARCHAR(120) NOT NULL,
    `indicative_price_label` VARCHAR(160) NOT NULL,
    `customer_name` VARCHAR(120) NOT NULL,
    `customer_email` VARCHAR(191) NOT NULL,
    `customer_mobile` VARCHAR(25) NOT NULL,
    `requirements_text` TEXT NOT NULL,
    `attachment_path` VARCHAR(255) NULL DEFAULT NULL,
    `attachment_original_name` VARCHAR(255) NULL DEFAULT NULL,
    `status` ENUM('pending', 'in_review', 'quotation_sent', 'payment_pending', 'in_progress', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    `quoted_price_inr` DECIMAL(10,2) NULL DEFAULT NULL,
    `internal_notes` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_digital_service_orders_code` (`order_code`),
    KEY `idx_digital_orders_status` (`status`, `created_at`),
    KEY `idx_digital_orders_service` (`service_id_fk`),
    KEY `idx_digital_orders_student` (`student_id_fk`),
    CONSTRAINT `fk_digital_orders_service`
        FOREIGN KEY (`service_id_fk`) REFERENCES `digital_services` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE,
    CONSTRAINT `fk_digital_orders_student`
        FOREIGN KEY (`student_id_fk`) REFERENCES `students` (`id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
