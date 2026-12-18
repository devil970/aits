<?php
/**
 * AITS – Atharva IT Services
 * IT & Digital Services Helpers: Catalog, Order Validation, Secure File Uploads & DB CRUD
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/hosting_helpers.php';

/**
 * Default catalog of 5 IT & Digital Services.
 */
function aits_default_digital_services(): array
{
    return [
        [
            'service_slug'      => 'domain-registration-assistance',
            'service_name'      => 'Domain Registration Assistance',
            'category_name'     => 'IT & Digital Services',
            'icon'              => 'bi-globe2',
            'short_desc'        => 'Domain selection, registration assistance, DNS configuration and domain connection guidance.',
            'scope_details'     => 'Guided support to check domain availability, assist with domain registration under your ownership, configure DNS A/CNAME/TXT records, and connect the domain cleanly to your website hosting.',
            'deliverables'      => [
                'Domain name availability consultation',
                'Guided domain registration setup in your name',
                'DNS records (A, CNAME, NS) configuration assistance',
                'Website hosting domain connection check',
            ],
            'price_prefix'      => 'Starting from',
            'price_min_inr'     => 99.00,
            'price_max_inr'     => null,
            'price_note'        => '+ actual domain registration cost',
            'allows_attachment' => 1,
            'is_active'         => 1,
            'sort_order'        => 10,
        ],
        [
            'service_slug'      => 'website-deployment',
            'service_name'      => 'Website Deployment',
            'category_name'     => 'IT & Digital Services',
            'icon'              => 'bi-cloud-arrow-up',
            'short_desc'        => 'Website file upload, hosting configuration, database connection and domain connection assistance.',
            'scope_details'     => 'Structured deployment service to upload static HTML/CSS/JS or PHP/MySQL website packages, import database SQL files, verify connection credentials, and connect your domain.',
            'deliverables'      => [
                'Website files upload and folder verification',
                'MySQL database import & connection configuration',
                'Environment/config verification & SSL check',
                'Domain connection & live URL testing',
            ],
            'price_prefix'      => 'Starting from',
            'price_min_inr'     => 199.00,
            'price_max_inr'     => 499.00,
            'price_note'        => 'Hosting & domain charges separate if applicable',
            'allows_attachment' => 1,
            'is_active'         => 1,
            'sort_order'        => 20,
        ],
        [
            'service_slug'      => 'bug-fixing-code-debugging',
            'service_name'      => 'Bug Fixing / Code Debugging',
            'category_name'     => 'IT & Digital Services',
            'icon'              => 'bi-bug',
            'short_desc'        => 'Debugging and fixing common HTML, CSS, JavaScript, PHP and MySQL issues.',
            'scope_details'     => 'Targeted troubleshooting for broken responsive layouts, JavaScript console errors, PHP syntax/runtime warnings, form submission bugs, and SQL query errors.',
            'deliverables'      => [
                'HTML/CSS layout alignment & mobile responsiveness fixes',
                'JavaScript DOM/event & validation debugging',
                'PHP error diagnosis & MySQL query troubleshooting',
                'Summary of changes made to affected files',
            ],
            'price_prefix'      => 'Starting from',
            'price_min_inr'     => 99.00,
            'price_max_inr'     => 499.00,
            'price_note'        => 'Final quote depends on issue complexity',
            'allows_attachment' => 1,
            'is_active'         => 1,
            'sort_order'        => 30,
        ],
        [
            'service_slug'      => 'excel-data-entry-services',
            'service_name'      => 'Excel / Data Entry Services',
            'category_name'     => 'IT & Digital Services',
            'icon'              => 'bi-file-earmark-spreadsheet',
            'short_desc'        => 'Excel formatting, data entry, spreadsheet cleanup, data organization and basic formulas.',
            'scope_details'     => 'Clean spreadsheet formatting, structured tabular data entry, duplicate/whitespace cleanup, sorting/filtering preparation, and basic Excel formulas (SUM, AVERAGE, COUNT, IF, VLOOKUP basics).',
            'deliverables'      => [
                'Accurate digital data entry into Excel/CSV',
                'Spreadsheet formatting, column standardization & cleanup',
                'Basic formulas and summary tables',
                'Organized XLSX/CSV file ready for use',
            ],
            'price_prefix'      => 'Starting from',
            'price_min_inr'     => 99.00,
            'price_max_inr'     => 299.00,
            'price_note'        => 'Based on record volume and sheet complexity',
            'allows_attachment' => 1,
            'is_active'         => 1,
            'sort_order'        => 40,
        ],
        [
            'service_slug'      => 'qr-code-digital-visiting-card',
            'service_name'      => 'QR Code & Digital Visiting Card',
            'category_name'     => 'IT & Digital Services',
            'icon'              => 'bi-qr-code',
            'short_desc'        => 'Custom QR code creation, digital visiting card design, contact QR and business information QR.',
            'scope_details'     => 'Custom high-resolution QR codes for website links, vCard contact saving, WhatsApp/UPI/business info, paired with a clean digital visiting card layout ready for sharing on mobile or print.',
            'deliverables'      => [
                'Custom high-resolution PNG/PDF QR code(s)',
                'Digital visiting card design (portrait/shareable PDF or image)',
                'vCard / Contact QR or Business Link QR configuration',
                'Print-ready sizing check',
            ],
            'price_prefix'      => 'Starting from',
            'price_min_inr'     => 49.00,
            'price_max_inr'     => 199.00,
            'price_note'        => 'Printing or third-party hosting charges separate',
            'allows_attachment' => 1,
            'is_active'         => 1,
            'sort_order'        => 50,
        ],
    ];
}

/**
 * Canonical order statuses required for Digital Services Management.
 */
function aits_digital_order_statuses(): array
{
    return [
        'pending'         => ['label' => 'Pending',         'badge' => 'bg-warning-subtle text-dark border-warning-subtle'],
        'in_review'       => ['label' => 'In Review',       'badge' => 'bg-info-subtle text-info-emphasis border-info-subtle'],
        'quotation_sent'  => ['label' => 'Quotation Sent',  'badge' => 'bg-primary-subtle text-primary border-primary-subtle'],
        'payment_pending' => ['label' => 'Payment Pending', 'badge' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle'],
        'in_progress'     => ['label' => 'In Progress',     'badge' => 'bg-primary-subtle text-navy border-primary-subtle'],
        'completed'       => ['label' => 'Completed',       'badge' => 'bg-success-subtle text-success border-success-subtle'],
        'cancelled'       => ['label' => 'Cancelled',       'badge' => 'bg-danger-subtle text-danger border-danger-subtle'],
    ];
}

/**
 * Format status badge HTML for digital service orders.
 */
function aits_digital_order_status_badge_html(string $status): string
{
    $map  = aits_digital_order_statuses();
    $meta = $map[strtolower($status)] ?? ['label' => ucwords(str_replace('_', ' ', $status)), 'badge' => 'bg-light text-dark border'];
    return '<span class="badge rounded-pill border px-2 py-1 fw-semibold ' . $meta['badge'] . '">' . aits_esc($meta['label']) . '</span>';
}

/**
 * Format indicative price consistently ("Starting from ₹99 – ₹499" or "Starting from ₹99 + actual domain cost").
 */
function aits_format_digital_service_price(array $service): string
{
    $prefix = trim((string)($service['price_prefix'] ?? 'Starting from'));
    $min    = (float)($service['price_min_inr'] ?? 0);
    $max    = ($service['price_max_inr'] !== null && $service['price_max_inr'] !== '') ? (float)$service['price_max_inr'] : null;
    $note   = trim((string)($service['price_note'] ?? ''));

    $priceCore = aits_format_inr($min);
    if ($max !== null && $max > $min) {
        $priceCore .= ' – ' . aits_format_inr($max);
    }

    $full = trim(($prefix !== '' ? $prefix . ' ' : '') . $priceCore);
    if ($note !== '' && str_starts_with($note, '+')) {
        $full .= ' ' . $note;
    }
    return $full;
}

/**
 * Safely ensure `digital_services` and `digital_service_orders` tables exist and seed 5 services.
 */
function aits_ensure_digital_services_tables(PDO $pdo): void
{
    if (!aits_table_exists($pdo, 'digital_services')) {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `digital_services` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    if (!aits_table_exists($pdo, 'digital_service_orders')) {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `digital_service_orders` (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    $count = (int)$pdo->query('SELECT COUNT(*) FROM digital_services')->fetchColumn();
    if ($count === 0) {
        $ins = $pdo->prepare(
            'INSERT INTO digital_services (
                service_slug, service_name, category_name, icon, short_desc, scope_details,
                deliverables_json, price_prefix, price_min_inr, price_max_inr, price_note,
                allows_attachment, is_active, sort_order
             ) VALUES (
                :slug, :name, :cat, :icon, :sdesc, :scope,
                :deliv, :ppref, :pmin, :pmax, :pnote,
                :att, :active, :sort
             )'
        );
        foreach (aits_default_digital_services() as $svc) {
            $ins->execute([
                ':slug'   => $svc['service_slug'],
                ':name'   => $svc['service_name'],
                ':cat'    => $svc['category_name'],
                ':icon'   => $svc['icon'],
                ':sdesc'  => $svc['short_desc'],
                ':scope'  => $svc['scope_details'],
                ':deliv'  => json_encode($svc['deliverables'], JSON_UNESCAPED_UNICODE),
                ':ppref'  => $svc['price_prefix'],
                ':pmin'   => $svc['price_min_inr'],
                ':pmax'   => $svc['price_max_inr'],
                ':pnote'  => $svc['price_note'],
                ':att'    => $svc['allows_attachment'],
                ':active' => $svc['is_active'],
                ':sort'   => $svc['sort_order'],
            ]);
        }
    }
}

/**
 * Fetch IT & Digital Services from DB with static fallback if DB unavailable.
 */
function aits_get_digital_services(?PDO $pdo, bool $activeOnly = true): array
{
    if ($pdo !== null) {
        try {
            aits_ensure_digital_services_tables($pdo);
            $sql = 'SELECT * FROM digital_services';
            if ($activeOnly) {
                $sql .= ' WHERE is_active = 1';
            }
            $sql .= ' ORDER BY sort_order ASC, id ASC';
            $rows = $pdo->query($sql)->fetchAll();
            $out = [];
            foreach ($rows as $row) {
                $deliv = json_decode((string)$row['deliverables_json'], true);
                $row['deliverables']  = is_array($deliv) ? $deliv : [];
                $row['price_min_inr'] = (float)$row['price_min_inr'];
                $row['price_max_inr'] = ($row['price_max_inr'] !== null) ? (float)$row['price_max_inr'] : null;
                $row['price_display'] = aits_format_digital_service_price($row);
                $out[] = $row;
            }
            return $out;
        } catch (Throwable $e) {
            error_log('AITS Digital Services Fetch Error: ' . $e->getMessage());
        }
    }

    $fallback = [];
    foreach (aits_default_digital_services() as $idx => $s) {
        $s['id'] = $idx + 1;
        $s['price_display'] = aits_format_digital_service_price($s);
        $fallback[] = $s;
    }
    return $fallback;
}

/**
 * Validate customer digital service order / enquiry form fields.
 */
function aits_validate_digital_service_order(array $post, array $servicesById): array
{
    $clean = [
        'customer_name'     => trim((string)($post['customer_name'] ?? '')),
        'customer_email'    => trim((string)($post['customer_email'] ?? '')),
        'customer_mobile'   => trim((string)($post['customer_mobile'] ?? '')),
        'service_id'        => (int)($post['service_id'] ?? 0),
        'requirements_text' => trim((string)($post['requirements_text'] ?? '')),
        'accept_terms'      => !empty($post['accept_terms']),
    ];

    $errors = [];
    if (mb_strlen($clean['customer_name']) < 2 || mb_strlen($clean['customer_name']) > 120) {
        $errors['customer_name'] = 'Please enter your full name (2–120 characters).';
    }
    if ($clean['customer_email'] === '' || !filter_var($clean['customer_email'], FILTER_VALIDATE_EMAIL) || mb_strlen($clean['customer_email']) > 191) {
        $errors['customer_email'] = 'Please enter a valid email address.';
    }

    $normMobile = aits_normalize_indian_mobile($clean['customer_mobile']);
    $rawDigits  = preg_replace('/\D+/', '', $clean['customer_mobile']) ?? '';
    if ($normMobile !== null) {
        $clean['customer_mobile'] = $normMobile;
    } elseif (strlen($rawDigits) < 7 || strlen($rawDigits) > 15) {
        $errors['customer_mobile'] = 'Please enter a valid mobile number.';
    }

    if (!isset($servicesById[$clean['service_id']])) {
        $errors['service_id'] = 'Please select an available IT & Digital Service.';
    }

    if (mb_strlen($clean['requirements_text']) < 10 || mb_strlen($clean['requirements_text']) > 3000) {
        $errors['requirements_text'] = 'Please describe your requirements (10–3000 characters).';
    }

    if (!$clean['accept_terms']) {
        $errors['accept_terms'] = 'Please confirm that third-party/domain charges are separate and this is an order enquiry for manual review.';
    }

    return ['clean' => $clean, 'errors' => $errors];
}

/**
 * Validate and store an optional customer requirement attachment safely under storage/digital_service_files/.
 * Strictly blocks PHP, JS, HTML, SVG, and executable files.
 */
function aits_process_digital_attachment(?array $file): array
{
    if ($file === null || !isset($file['error']) || (int)$file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null, 'original_name' => null];
    }

    if ((int)$file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File upload failed. Please try again with a smaller file (max 5 MB).'];
    }

    $maxBytes = 5 * 1024 * 1024;
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxBytes) {
        return ['ok' => false, 'error' => 'Attachment file size must be between 1 byte and 5 MB.'];
    }

    $tmpName = (string)($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return ['ok' => false, 'error' => 'Invalid file upload payload.'];
    }

    $origName = basename((string)($file['name'] ?? 'attachment'));
    if (preg_match('/\.(php\d*|phtml|phar|exe|sh|bat|cmd|ps1|pl|py|cgi|asp|aspx|jsp|js|html?|svg)\b/i', $origName)) {
        return ['ok' => false, 'error' => 'Executable or double-extension filenames are not permitted.'];
    }
    $origName = preg_replace('/[^A-Za-z0-9._\- ]/', '_', $origName) ?? 'attachment';
    $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

    $headBytes = (string)@file_get_contents($tmpName, false, null, 0, 2048);
    if ($headBytes === '' || preg_match('/<\?(?:php|=)|\b__halt_compiler\s*\(/i', $headBytes)) {
        return ['ok' => false, 'error' => 'Potentially unsafe script payload detected in uploaded attachment.'];
    }

    $allowedExts = [
        'pdf'  => ['application/pdf'],
        'doc'  => ['application/msword', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'xls'  => ['application/vnd.ms-excel', 'application/octet-stream'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
        'csv'  => ['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'],
        'txt'  => ['text/plain'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'zip'  => ['application/zip', 'application/x-zip-compressed'],
    ];

    if ($ext === '' || !isset($allowedExts[$ext])) {
        return ['ok' => false, 'error' => 'Unsupported file extension. Allowed: PDF, DOC/DOCX, XLS/XLSX, CSV, TXT, JPG, PNG, ZIP.'];
    }

    $detectedMime = '';
    if (function_exists('finfo_open')) {
        $finfo = @finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $detectedMime = (string)@finfo_file($finfo, $tmpName);
            @finfo_close($finfo);
        }
    }

    if ($detectedMime !== '' && !in_array($detectedMime, $allowedExts[$ext], true)) {
        return ['ok' => false, 'error' => 'File content type (' . $detectedMime . ') does not match .' . $ext . ' extension.'];
    }

    if (in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
        $imgInfo = @getimagesize($tmpName);
        if (!$imgInfo || !in_array((int)$imgInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            return ['ok' => false, 'error' => 'Uploaded image appears corrupted or invalid.'];
        }
    }

    $dir = dirname(__DIR__) . '/storage/digital_service_files';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $storedName = 'ds_' . date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $destAbs    = $dir . '/' . $storedName;
    $relPath    = 'storage/digital_service_files/' . $storedName;

    if (!@move_uploaded_file($tmpName, $destAbs)) {
        return ['ok' => false, 'error' => 'Unable to store uploaded requirement file safely on the server.'];
    }

    return [
        'ok'            => true,
        'path'          => $relPath,
        'original_name' => mb_substr($origName, 0, 255),
    ];
}

/**
 * Safely resolve stored customer requirement attachment strictly within storage/digital_service_files/.
 */
function aits_resolve_safe_digital_attachment(?string $relPath): ?string
{
    if ($relPath === null || trim($relPath) === '') {
        return null;
    }

    $baseDir = realpath(dirname(__DIR__) . '/storage/digital_service_files');
    if ($baseDir === false) {
        return null;
    }

    $full = realpath(dirname(__DIR__) . '/' . ltrim(str_replace('\\', '/', $relPath), '/'));
    if ($full === false || !str_starts_with($full, $baseDir . DIRECTORY_SEPARATOR) || !is_file($full)) {
        return null;
    }

    return $full;
}

/**
 * Save a validated digital service order into `digital_service_orders`.
 */
function aits_create_digital_service_order(
    PDO $pdo,
    array $clean,
    array $service,
    ?int $studentPk,
    array $attachment
): string {
    aits_ensure_digital_services_tables($pdo);

    $pdo->beginTransaction();
    try {
        $code = aits_generate_prefixed_code($pdo, 'digital_service_orders', 'order_code', 'DIG');
        $priceLabel = aits_format_digital_service_price($service);

        $ins = $pdo->prepare(
            'INSERT INTO digital_service_orders (
                order_code, service_id_fk, student_id_fk, service_name, indicative_price_label,
                customer_name, customer_email, customer_mobile, requirements_text,
                attachment_path, attachment_original_name, status
             ) VALUES (
                :code, :sid, :stuid, :sname, :plabel,
                :cname, :cemail, :cmob, :reqs,
                :apath, :aname, :status
             )'
        );
        $ins->execute([
            ':code'   => $code,
            ':sid'    => (int)$service['id'],
            ':stuid'  => $studentPk ?: null,
            ':sname'  => (string)$service['service_name'],
            ':plabel' => $priceLabel,
            ':cname'  => $clean['customer_name'],
            ':cemail' => $clean['customer_email'],
            ':cmob'   => $clean['customer_mobile'],
            ':reqs'   => $clean['requirements_text'],
            ':apath'  => $attachment['path'] ?? null,
            ':aname'  => $attachment['original_name'] ?? null,
            ':status' => 'pending',
        ]);

        if (aits_table_exists($pdo, 'admin_activity_logs')) {
            aits_log_admin_activity(
                $pdo,
                ['id' => null, 'username' => 'customer'],
                'digital_order_created',
                "New order {$code} ({$service['service_name']}) from {$clean['customer_name']}"
            );
        }

        $pdo->commit();
        return $code;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
