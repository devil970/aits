<?php
/**
 * AITS – Atharva IT Services
 * Shared Web Hosting Helpers: Plans, Compliance Mode, Enquiries,
 * Active Customers, Expiry Calculations & Audit Logging
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/admin_helpers.php';

/**
 * Default catalog of 5 AITS Shared Web Hosting plans (max yearly <= INR 2,000).
 * Features reflect verifiable Hostinger-hosted AITS managed capabilities only.
 */
function aits_default_hosting_plans(): array
{
    return [
        [
            'plan_slug'      => 'daily',
            'plan_name'      => 'Daily Hosting',
            'price_inr'      => 6.00,
            'validity_days'  => 1,
            'validity_label' => '1 Day',
            'features'       => [
                'Managed Website Hosting (1 Project Slot)',
                'PHP Support (Subject to Compatibility)',
                'MySQL Database Allocation (Upon Request)',
                'SSL Availability (Where Supported)',
                'Website Deployment Assistance',
            ],
            'support_level'  => 'Basic Technical Support',
            'renewal_terms'  => 'Manual daily extension upon confirmation; no auto-renewal.',
            'is_highlighted' => 0,
            'is_active'      => 1,
            'sort_order'     => 10,
        ],
        [
            'plan_slug'      => 'weekly',
            'plan_name'      => 'Weekly Hosting',
            'price_inr'      => 39.00,
            'validity_days'  => 7,
            'validity_label' => '7 Days',
            'features'       => [
                'Managed Website Hosting (1 Project Slot)',
                'PHP Support (Subject to Compatibility)',
                'MySQL Database Support',
                'SSL Availability & Custom Domain Connection',
                'Website File Management Assistance',
            ],
            'support_level'  => 'Basic Technical Support',
            'renewal_terms'  => 'Manual weekly renewal before expiry date.',
            'is_highlighted' => 0,
            'is_active'      => 1,
            'sort_order'     => 20,
        ],
        [
            'plan_slug'      => 'monthly',
            'plan_name'      => 'Monthly Hosting',
            'price_inr'      => 167.00,
            'validity_days'  => 30,
            'validity_label' => '30 Days',
            'features'       => [
                'Managed Website Hosting (Shared Resources)',
                'PHP Support & MySQL Database',
                'SSL Availability',
                'Custom Domain Connection Support',
                'Website File Management & Deployment Help',
                'Basic Technical Support',
            ],
            'support_level'  => 'Standard AITS Support',
            'renewal_terms'  => 'Manual monthly renewal upon confirmation before expiry.',
            'is_highlighted' => 0,
            'is_active'      => 1,
            'sort_order'     => 30,
        ],
        [
            'plan_slug'      => 'half-yearly',
            'plan_name'      => 'Half-Yearly Hosting',
            'price_inr'      => 1000.00,
            'validity_days'  => 180,
            'validity_label' => '6 Months',
            'features'       => [
                'Managed Website Hosting (Shared Resources)',
                'PHP Support & MySQL Database',
                'SSL Availability & Custom Domain Connection',
                'Website File Management & Deployment Help',
                'Priority Basic Technical Support',
            ],
            'support_level'  => 'Priority AITS Support',
            'renewal_terms'  => 'Manual 6-month renewal; reminder sent prior to expiry.',
            'is_highlighted' => 0,
            'is_active'      => 1,
            'sort_order'     => 40,
        ],
        [
            'plan_slug'      => 'yearly',
            'plan_name'      => 'Yearly Hosting',
            'price_inr'      => 2000.00,
            'validity_days'  => 365,
            'validity_label' => '12 Months',
            'features'       => [
                'Managed Website Hosting (Shared Resources)',
                'PHP Support & MySQL Database',
                'SSL Availability & Custom Domain Connection',
                'Website File Management Assistance',
                'Website Deployment & Update Assistance',
                'Dedicated AITS Technical Support Window',
            ],
            'support_level'  => 'Dedicated Basic Technical Support',
            'renewal_terms'  => 'Annual manual renewal; capped at ₹2,000 service charge.',
            'is_highlighted' => 1,
            'is_active'      => 1,
            'sort_order'     => 50,
        ],
    ];
}

/**
 * Supported verifiable feature list and explicit exclusions for transparent disclosure.
 */
function aits_hosting_verifiable_features(): array
{
    return [
        [
            'icon'  => 'bi-globe',
            'title' => 'Website Hosting',
            'desc'  => 'Managed shared environment hosted on AITS infrastructure for static HTML or dynamic PHP websites (subject to resource limits).',
        ],
        [
            'icon'  => 'bi-filetype-php',
            'title' => 'PHP Support',
            'desc'  => 'PHP runtime support for academic, portfolio, and small business web applications, subject to current account compatibility.',
        ],
        [
            'icon'  => 'bi-database',
            'title' => 'MySQL Database',
            'desc'  => 'Managed MySQL database allocation per eligible project subject to existing account capacity.',
        ],
        [
            'icon'  => 'bi-shield-lock',
            'title' => 'SSL Availability',
            'desc'  => 'HTTPS / SSL setup support where enabled for the connected domain or subdomain.',
        ],
        [
            'icon'  => 'bi-link-45deg',
            'title' => 'Custom Domain Connection',
            'desc'  => 'DNS & domain pointing guidance for an existing customer-owned domain (domain registration is separate).',
        ],
        [
            'icon'  => 'bi-folder2-open',
            'title' => 'Website File Management',
            'desc'  => 'Controlled file upload and update assistance managed by AITS without exposing shared account credentials.',
        ],
        [
            'icon'  => 'bi-life-preserver',
            'title' => 'Basic Technical Support',
            'desc'  => 'Direct AITS support via email and phone for configuration questions and basic troubleshooting.',
        ],
        [
            'icon'  => 'bi-cloud-upload',
            'title' => 'Website Deployment Assistance',
            'desc'  => 'Guided initial deployment help for portfolios, student projects, and small web pages.',
        ],
    ];
}

/**
 * Ensure hosting tables exist safely (non-destructive) and seed default plans once.
 */
function aits_ensure_hosting_tables(PDO $pdo): void
{
    if (!aits_table_exists($pdo, 'hosting_plans')) {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `hosting_plans` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    if (!aits_table_exists($pdo, 'hosting_enquiries')) {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `hosting_enquiries` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    if (!aits_table_exists($pdo, 'hosting_customers')) {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `hosting_customers` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    if (!aits_table_exists($pdo, 'hosting_activity_logs')) {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `hosting_activity_logs` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    // Seed default 5 plans once if empty
    $count = (int)$pdo->query('SELECT COUNT(*) FROM hosting_plans')->fetchColumn();
    if ($count === 0) {
        $ins = $pdo->prepare(
            'INSERT INTO hosting_plans (
                plan_slug, plan_name, price_inr, validity_days, validity_label,
                features_json, support_level, renewal_terms, is_highlighted, is_active, sort_order
             ) VALUES (
                :slug, :name, :price, :days, :vlabel,
                :features, :support, :terms, :hl, :active, :sort
             )'
        );
        foreach (aits_default_hosting_plans() as $plan) {
            $ins->execute([
                ':slug'     => $plan['plan_slug'],
                ':name'     => $plan['plan_name'],
                ':price'    => $plan['price_inr'],
                ':days'     => $plan['validity_days'],
                ':vlabel'   => $plan['validity_label'],
                ':features' => json_encode($plan['features'], JSON_UNESCAPED_UNICODE),
                ':support'  => $plan['support_level'],
                ':terms'    => $plan['renewal_terms'],
                ':hl'       => $plan['is_highlighted'],
                ':active'   => $plan['is_active'],
                ':sort'     => $plan['sort_order'],
            ]);
        }
    }
}

/**
 * Format INR price cleanly without unnecessary trailing zeros (e.g. ₹6, ₹1,000, ₹2,000).
 */
function aits_format_inr(float $amount): string
{
    $rounded = round($amount, 2);
    if (abs($rounded - round($rounded)) < 0.001) {
        return '₹' . number_format((float)round($rounded), 0);
    }
    return '₹' . number_format($rounded, 2);
}

/**
 * Fetch configured hosting service availability mode ('draft', 'disabled', 'active').
 * Defaults to 'draft' until administrator explicitly verifies Hostinger terms and activates.
 */
function aits_get_hosting_service_mode(?PDO $pdo): string
{
    if ($pdo === null || !aits_table_exists($pdo, 'site_settings')) {
        return 'draft';
    }

    $stmt = $pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key = 'hosting_service_mode' LIMIT 1");
    $stmt->execute();
    $val = strtolower(trim((string)$stmt->fetchColumn()));
    return in_array($val, ['draft', 'disabled', 'active'], true) ? $val : 'draft';
}

/**
 * Fetch hosting plans from DB (with safe static fallback if DB unavailable).
 */
function aits_get_hosting_plans(?PDO $pdo, bool $activeOnly = true): array
{
    if ($pdo !== null) {
        try {
            aits_ensure_hosting_tables($pdo);
            $sql = 'SELECT * FROM hosting_plans';
            if ($activeOnly) {
                $sql .= ' WHERE is_active = 1';
            }
            $sql .= ' ORDER BY sort_order ASC, id ASC';
            $rows = $pdo->query($sql)->fetchAll();
            $out = [];
            foreach ($rows as $row) {
                $feats = json_decode((string)$row['features_json'], true);
                $row['features'] = is_array($feats) ? $feats : [];
                $row['price_inr'] = (float)$row['price_inr'];
                $row['validity_days'] = (int)$row['validity_days'];
                $out[] = $row;
            }
            return $out;
        } catch (Throwable $e) {
            error_log('AITS Hosting Plans Fetch Error: ' . $e->getMessage());
        }
    }

    $fallback = [];
    foreach (aits_default_hosting_plans() as $idx => $p) {
        $p['id'] = $idx + 1;
        $fallback[] = $p;
    }
    return $fallback;
}

/**
 * Calculate hosting expiry date (YYYY-MM-DD) from a given start date and validity days.
 */
function aits_calculate_hosting_expiry(string $startDate, int $validityDays): string
{
    $days = max(1, $validityDays);
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', trim($startDate));
    if (!$dt || $dt->format('Y-m-d') !== trim($startDate)) {
        $dt = new DateTimeImmutable('today');
    }
    return $dt->modify('+' . $days . ' days')->format('Y-m-d');
}

/**
 * Calculate remaining validity relative to today without modifying or suspending any record.
 */
function aits_compute_remaining_validity(string $expiryDate, ?string $todayOverride = null): array
{
    $today = $todayOverride
        ? DateTimeImmutable::createFromFormat('Y-m-d', $todayOverride)
        : new DateTimeImmutable('today');
    if (!$today) {
        $today = new DateTimeImmutable('today');
    }

    $exp = DateTimeImmutable::createFromFormat('Y-m-d', trim($expiryDate));
    if (!$exp) {
        return [
            'days_remaining' => 0,
            'is_expired'     => false,
            'label'          => 'Invalid Date',
            'badge_class'    => 'bg-secondary-subtle text-secondary border-secondary-subtle',
        ];
    }

    $diffDays = (int)$today->diff($exp)->format('%r%a');

    if ($diffDays > 7) {
        return [
            'days_remaining' => $diffDays,
            'is_expired'     => false,
            'label'          => $diffDays . ' Days Remaining',
            'badge_class'    => 'bg-success-subtle text-success border-success-subtle',
        ];
    }
    if ($diffDays > 0) {
        return [
            'days_remaining' => $diffDays,
            'is_expired'     => false,
            'label'          => $diffDays . ' Day' . ($diffDays > 1 ? 's' : '') . ' Remaining (Due Soon)',
            'badge_class'    => 'bg-warning-subtle text-dark border-warning-subtle',
        ];
    }
    if ($diffDays === 0) {
        return [
            'days_remaining' => 0,
            'is_expired'     => false,
            'label'          => 'Expires Today',
            'badge_class'    => 'bg-warning-subtle text-dark border-warning-subtle',
        ];
    }

    $overdue = abs($diffDays);
    return [
        'days_remaining' => $diffDays,
        'is_expired'     => true,
        'label'          => 'Expired ' . $overdue . ' Day' . ($overdue > 1 ? 's' : '') . ' Ago (Admin Review)',
        'badge_class'    => 'bg-danger-subtle text-danger border-danger-subtle',
    ];
}

/**
 * Record an entry in `hosting_activity_logs`.
 */
function aits_log_hosting_activity(
    PDO $pdo,
    string $actorUsername,
    string $actionType,
    string $description,
    ?int $enquiryId = null,
    ?int $customerId = null
): void {
    if (!aits_table_exists($pdo, 'hosting_activity_logs')) {
        return;
    }
    $stmt = $pdo->prepare(
        'INSERT INTO hosting_activity_logs (enquiry_id_fk, customer_id_fk, actor_username, action_type, description)
         VALUES (:eid, :cid, :actor, :act, :descr)'
    );
    $stmt->execute([
        ':eid'   => $enquiryId,
        ':cid'   => $customerId,
        ':actor' => mb_substr($actorUsername, 0, 60),
        ':act'   => mb_substr($actionType, 0, 80),
        ':descr' => mb_substr($description, 0, 255),
    ]);
}

/**
 * Validate and normalize customer hosting enquiry payload.
 */
function aits_validate_hosting_enquiry(array $post, array $plansById): array
{
    $allowedWebsiteTypes = [
        'Portfolio / Personal Website',
        'Business / Corporate Website',
        'Student / Academic Project',
        'Blog / Informational Site',
        'Product Catalog / Showcase',
        'Other',
    ];

    $clean = [
        'full_name'               => trim((string)($post['full_name'] ?? '')),
        'email'                   => trim((string)($post['email'] ?? '')),
        'mobile'                  => trim((string)($post['mobile'] ?? '')),
        'organization_name'       => trim((string)($post['organization_name'] ?? '')),
        'website_domain'          => trim((string)($post['website_domain'] ?? '')),
        'plan_id'                 => (int)($post['plan_id'] ?? 0),
        'website_type'            => trim((string)($post['website_type'] ?? '')),
        'additional_requirements' => trim((string)($post['additional_requirements'] ?? '')),
        'accept_terms'            => !empty($post['accept_terms']),
    ];

    $errors = [];

    if (mb_strlen($clean['full_name']) < 2 || mb_strlen($clean['full_name']) > 120) {
        $errors['full_name'] = 'Please enter your full name (2–120 characters).';
    }
    if ($clean['email'] === '' || !filter_var($clean['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($clean['email']) > 191) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    $normalizedMobile = aits_normalize_indian_mobile($clean['mobile']);
    $rawDigits = preg_replace('/\D+/', '', $clean['mobile']) ?? '';
    if ($normalizedMobile !== null) {
        $clean['mobile'] = $normalizedMobile;
    } elseif (strlen($rawDigits) < 7 || strlen($rawDigits) > 15) {
        $errors['mobile'] = 'Please enter a valid mobile number.';
    }

    if (mb_strlen($clean['organization_name']) > 150) {
        $errors['organization_name'] = 'Business or organization name must not exceed 150 characters.';
    }

    if ($clean['website_domain'] !== '') {
        $dom = preg_replace('#^https?://#i', '', $clean['website_domain']);
        $dom = rtrim((string)$dom, '/');
        if (mb_strlen($dom) > 191 || preg_match('/^[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $dom) !== 1) {
            $errors['website_domain'] = 'Please enter a valid domain name (e.g. example.com) or leave blank.';
        } else {
            $clean['website_domain'] = strtolower($dom);
        }
    }

    if (!isset($plansById[$clean['plan_id']])) {
        $errors['plan_id'] = 'Please select an available hosting plan.';
    }

    if (!in_array($clean['website_type'], $allowedWebsiteTypes, true)) {
        $errors['website_type'] = 'Please select your website type.';
    }

    if (mb_strlen($clean['additional_requirements']) > 2000) {
        $errors['additional_requirements'] = 'Additional requirements must not exceed 2000 characters.';
    }

    if (!$clean['accept_terms']) {
        $errors['accept_terms'] = 'Please acknowledge the shared hosting service conditions before submitting.';
    }

    return ['clean' => $clean, 'errors' => $errors, 'allowed_types' => $allowedWebsiteTypes];
}

/**
 * Create a new hosting enquiry record safely (does NOT activate hosting or imply payment).
 */
function aits_create_hosting_enquiry(PDO $pdo, array $clean, array $selectedPlan): string
{
    aits_ensure_hosting_tables($pdo);

    $pdo->beginTransaction();
    try {
        $code = aits_generate_prefixed_code($pdo, 'hosting_enquiries', 'enquiry_code', 'HST');
        $stmt = $pdo->prepare(
            'INSERT INTO hosting_enquiries (
                enquiry_code, plan_id_fk, selected_plan_name, selected_price_inr, selected_validity_label,
                full_name, email, mobile, organization_name, website_domain, website_type, additional_requirements, status
             ) VALUES (
                :code, :pid, :pname, :price, :vlabel,
                :fname, :email, :mobile, :org, :domain, :wtype, :reqs, :status
             )'
        );
        $stmt->execute([
            ':code'   => $code,
            ':pid'    => (int)$selectedPlan['id'],
            ':pname'  => (string)$selectedPlan['plan_name'],
            ':price'  => (float)$selectedPlan['price_inr'],
            ':vlabel' => (string)$selectedPlan['validity_label'],
            ':fname'  => $clean['full_name'],
            ':email'  => $clean['email'],
            ':mobile' => $clean['mobile'],
            ':org'    => $clean['organization_name'] !== '' ? $clean['organization_name'] : null,
            ':domain' => $clean['website_domain'] !== '' ? $clean['website_domain'] : null,
            ':wtype'  => $clean['website_type'],
            ':reqs'   => $clean['additional_requirements'] !== '' ? $clean['additional_requirements'] : null,
            ':status' => 'pending',
        ]);
        $enqId = (int)$pdo->lastInsertId();

        aits_log_hosting_activity(
            $pdo,
            'public_visitor',
            'enquiry_submitted',
            'New hosting enquiry ' . $code . ' for ' . $selectedPlan['plan_name'] . ' from ' . $clean['full_name'],
            $enqId,
            null
        );

        $pdo->commit();
        return $code;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
