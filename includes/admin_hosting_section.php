<?php
/**
 * AITS – Atharva IT Services
 * Admin Panel Module: Shared Web Hosting Management
 *
 * Handles service availability mode (Draft / Disabled / Active),
 * plan pricing/feature updates, customer enquiry workflow, active customer
 * validity & renewal tracking, renewal reminders, and activity audit logs.
 */

require_once __DIR__ . '/hosting_helpers.php';
require_once __DIR__ . '/mailer.php';

/**
 * Process POST actions belonging to the Hosting Management section.
 */
function aits_handle_admin_hosting_post(PDO $pdo, array $admin, string $action): void
{
    aits_ensure_hosting_tables($pdo);
    $adminUser = (string)($admin['username'] ?? 'admin');

    // 1. Toggle Service Compliance Mode (Draft / Disabled / Active)
    if ($action === 'save_hosting_mode') {
        aits_require_admin_capability($pdo, $admin, 'manage_pricing');
        $mode = strtolower(trim((string)($_POST['hosting_service_mode'] ?? 'draft')));
        if (!in_array($mode, ['draft', 'disabled', 'active'], true)) {
            throw new RuntimeException('Invalid hosting service mode selected.');
        }

        if (!aits_table_exists($pdo, 'site_settings')) {
            $pdo->exec(
                "CREATE TABLE IF NOT EXISTS `site_settings` (
                    `setting_key` VARCHAR(100) NOT NULL,
                    `setting_value` TEXT NULL,
                    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`setting_key`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        }

        aits_save_site_settings($pdo, ['hosting_service_mode' => $mode]);
        aits_log_hosting_activity($pdo, $adminUser, 'update_service_mode', 'Set hosting service mode to: ' . strtoupper($mode));
        aits_log_admin_activity($pdo, $admin, 'hosting_mode', 'Updated Shared Hosting service mode to ' . $mode);
        $_SESSION['admin_dash_flash_success'] = 'Shared Web Hosting service mode updated to: ' . ucfirst($mode) . '.';
        header('Location: admin-dashboard.php?section=hosting');
        exit;
    }

    // 2. Update Hosting Plan Price, Duration, Features, or Active Status
    if ($action === 'save_hosting_plan') {
        aits_require_admin_capability($pdo, $admin, 'manage_pricing');
        $planId        = (int)($_POST['plan_id'] ?? 0);
        $planName      = trim((string)($_POST['plan_name'] ?? ''));
        $priceInr      = round((float)($_POST['price_inr'] ?? 0), 2);
        $validityDays  = max(1, min(366, (int)($_POST['validity_days'] ?? 30)));
        $validityLabel = trim((string)($_POST['validity_label'] ?? ''));
        $supportLevel  = trim((string)($_POST['support_level'] ?? 'Basic Technical Support'));
        $renewalTerms  = trim((string)($_POST['renewal_terms'] ?? ''));
        $features      = aits_parse_csv_lines((string)($_POST['features_text'] ?? ''));
        $isHighlighted = !empty($_POST['is_highlighted']) ? 1 : 0;
        $isActive      = !empty($_POST['is_active']) ? 1 : 0;

        if ($planId <= 0 || $planName === '' || $validityLabel === '') {
            throw new RuntimeException('Plan ID, plan name, and validity label are required.');
        }
        if ($priceInr < 0 || $priceInr > 2000.00) {
            throw new RuntimeException('Plan price must be between ₹0 and ₹2,000 (maximum allowed yearly price cap is ₹2,000).');
        }
        if (empty($features)) {
            throw new RuntimeException('Please specify at least one verified hosting feature.');
        }

        $stmt = $pdo->prepare(
            'UPDATE hosting_plans
             SET plan_name = :name,
                 price_inr = :price,
                 validity_days = :days,
                 validity_label = :vlabel,
                 features_json = :feats,
                 support_level = :sup,
                 renewal_terms = :terms,
                 is_highlighted = :hl,
                 is_active = :active
             WHERE id = :id'
        );
        $stmt->execute([
            ':name'   => mb_substr($planName, 0, 100),
            ':price'  => $priceInr,
            ':days'   => $validityDays,
            ':vlabel' => mb_substr($validityLabel, 0, 60),
            ':feats'  => json_encode($features, JSON_UNESCAPED_UNICODE),
            ':sup'    => mb_substr($supportLevel, 0, 150),
            ':terms'  => mb_substr($renewalTerms, 0, 255),
            ':hl'     => $isHighlighted,
            ':active' => $isActive,
            ':id'     => $planId,
        ]);

        aits_log_hosting_activity($pdo, $adminUser, 'update_plan', "Updated plan #{$planId} ({$planName} – ₹{$priceInr} / {$validityLabel})");
        aits_log_admin_activity($pdo, $admin, 'update_hosting_plan', "Updated hosting plan {$planName} (₹{$priceInr})");
        $_SESSION['admin_dash_flash_success'] = "Hosting plan \"{$planName}\" updated successfully.";
        header('Location: admin-dashboard.php?section=hosting#adminHostingPlans');
        exit;
    }

    // 3. Toggle Package Active / Inactive
    if ($action === 'toggle_hosting_plan') {
        aits_require_admin_capability($pdo, $admin, 'manage_pricing');
        $planId = (int)($_POST['plan_id'] ?? 0);
        if ($planId <= 0) {
            throw new RuntimeException('Invalid plan ID.');
        }
        $pdo->prepare('UPDATE hosting_plans SET is_active = 1 - is_active WHERE id = :id')->execute([':id' => $planId]);
        aits_log_hosting_activity($pdo, $adminUser, 'toggle_plan', "Toggled active visibility for hosting plan #{$planId}");
        $_SESSION['admin_dash_flash_success'] = 'Hosting package visibility updated.';
        header('Location: admin-dashboard.php?section=hosting#adminHostingPlans');
        exit;
    }

    // 4. Update Enquiry Status, Dates, Notes & Provision Customer Validity Record on Approval
    if ($action === 'update_hosting_enquiry') {
        aits_require_admin_capability($pdo, $admin, 'manage_hosting_orders');
        $enquiryId  = (int)($_POST['enquiry_id'] ?? 0);
        $newStatus  = strtolower(trim((string)($_POST['status'] ?? 'pending')));
        $startDate  = trim((string)($_POST['start_date'] ?? ''));
        $expiryDate = trim((string)($_POST['expiry_date'] ?? ''));
        $adminNotes = trim((string)($_POST['admin_notes'] ?? ''));

        if ($enquiryId <= 0 || !in_array($newStatus, ['pending', 'contacted', 'approved', 'rejected'], true)) {
            throw new RuntimeException('Invalid enquiry status submission.');
        }

        $stmt = $pdo->prepare('SELECT * FROM hosting_enquiries WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $enquiryId]);
        $enq = $stmt->fetch();
        if (!$enq) {
            throw new RuntimeException('Hosting enquiry not found.');
        }

        // Resolve linked plan days
        $validityDays = 30;
        if (!empty($enq['plan_id_fk'])) {
            $pStmt = $pdo->prepare('SELECT validity_days FROM hosting_plans WHERE id = :pid LIMIT 1');
            $pStmt->execute([':pid' => (int)$enq['plan_id_fk']]);
            $pDays = (int)$pStmt->fetchColumn();
            if ($pDays > 0) {
                $validityDays = $pDays;
            }
        }

        $validStart = null;
        if ($startDate !== '') {
            $dtStart = DateTimeImmutable::createFromFormat('Y-m-d', $startDate);
            if (!$dtStart || $dtStart->format('Y-m-d') !== $startDate) {
                throw new RuntimeException('Invalid hosting start date format.');
            }
            $validStart = $startDate;
        }

        $validExpiry = null;
        if ($expiryDate !== '') {
            $dtExp = DateTimeImmutable::createFromFormat('Y-m-d', $expiryDate);
            if (!$dtExp || $dtExp->format('Y-m-d') !== $expiryDate) {
                throw new RuntimeException('Invalid hosting expiry date format.');
            }
            $validExpiry = $expiryDate;
        }

        if ($newStatus === 'approved') {
            if ($validStart === null) {
                $validStart = date('Y-m-d');
            }
            if ($validExpiry === null) {
                $validExpiry = aits_calculate_hosting_expiry($validStart, $validityDays);
            }
        }

        $pdo->beginTransaction();
        try {
            $upd = $pdo->prepare(
                'UPDATE hosting_enquiries
                 SET status = :st,
                     admin_notes = :notes,
                     requested_start_date = :sd,
                     requested_expiry_date = :ed
                 WHERE id = :id'
            );
            $upd->execute([
                ':st'    => $newStatus,
                ':notes' => $adminNotes !== '' ? $adminNotes : null,
                ':sd'    => $validStart,
                ':ed'    => $validExpiry,
                ':id'    => $enquiryId,
            ]);

            $custMsg = '';
            if ($newStatus === 'approved') {
                $chkCust = $pdo->prepare('SELECT id, customer_code FROM hosting_customers WHERE enquiry_id_fk = :eid LIMIT 1');
                $chkCust->execute([':eid' => $enquiryId]);
                $existingCust = $chkCust->fetch();

                if ($existingCust) {
                    $uCust = $pdo->prepare(
                        'UPDATE hosting_customers
                         SET start_date = :sd, expiry_date = :ed, internal_notes = :notes
                         WHERE id = :cid'
                    );
                    $uCust->execute([
                        ':sd'    => $validStart,
                        ':ed'    => $validExpiry,
                        ':notes' => $adminNotes !== '' ? $adminNotes : null,
                        ':cid'   => (int)$existingCust['id'],
                    ]);
                    $custMsg = ' Customer record ' . $existingCust['customer_code'] . ' updated.';
                } else {
                    $custCode = aits_generate_prefixed_code($pdo, 'hosting_customers', 'customer_code', 'HCU');
                    $insCust = $pdo->prepare(
                        'INSERT INTO hosting_customers (
                            customer_code, enquiry_id_fk, plan_id_fk, plan_name, price_inr, validity_days,
                            full_name, email, mobile, organization_name, website_domain,
                            start_date, expiry_date, renewal_status, internal_notes
                         ) VALUES (
                            :code, :eid, :pid, :pname, :price, :days,
                            :fname, :email, :mobile, :org, :dom,
                            :sd, :ed, :rst, :notes
                         )'
                    );
                    $insCust->execute([
                        ':code'   => $custCode,
                        ':eid'    => $enquiryId,
                        ':pid'    => $enq['plan_id_fk'] ?: null,
                        ':pname'  => $enq['selected_plan_name'],
                        ':price'  => (float)$enq['selected_price_inr'],
                        ':days'   => $validityDays,
                        ':fname'  => $enq['full_name'],
                        ':email'  => $enq['email'],
                        ':mobile' => $enq['mobile'],
                        ':org'    => $enq['organization_name'],
                        ':dom'    => $enq['website_domain'],
                        ':sd'     => $validStart,
                        ':ed'     => $validExpiry,
                        ':rst'    => 'active',
                        ':notes'  => $adminNotes !== '' ? $adminNotes : null,
                    ]);
                    $custMsg = ' Active hosting customer record ' . $custCode . ' created.';
                }
            }

            aits_log_hosting_activity(
                $pdo,
                $adminUser,
                'update_enquiry',
                "Enquiry {$enq['enquiry_code']} marked '{$newStatus}'." . $custMsg,
                $enquiryId,
                null
            );
            aits_log_admin_activity($pdo, $admin, 'update_hosting_enquiry', "Updated hosting enquiry {$enq['enquiry_code']} -> {$newStatus}");

            $pdo->commit();
            $_SESSION['admin_dash_flash_success'] = "Enquiry {$enq['enquiry_code']} updated to " . ucfirst($newStatus) . "." . $custMsg;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        header('Location: admin-dashboard.php?section=hosting#adminHostingEnquiries');
        exit;
    }

    // 5. Update Approved Customer Renewal Status, Activation/Expiry Dates, or Notes
    if ($action === 'update_hosting_customer') {
        aits_require_admin_capability($pdo, $admin, 'manage_hosting_orders');
        $custId    = (int)($_POST['customer_id'] ?? 0);
        $renStatus = strtolower(trim((string)($_POST['renewal_status'] ?? 'active')));
        $startDate = trim((string)($_POST['start_date'] ?? ''));
        $expDate   = trim((string)($_POST['expiry_date'] ?? ''));
        $notes     = trim((string)($_POST['internal_notes'] ?? ''));

        if ($custId <= 0 || !in_array($renStatus, ['active', 'renewal_due', 'renewed', 'expired', 'paused'], true)) {
            throw new RuntimeException('Invalid customer renewal update request.');
        }

        $dtS = DateTimeImmutable::createFromFormat('Y-m-d', $startDate);
        $dtE = DateTimeImmutable::createFromFormat('Y-m-d', $expDate);
        if (!$dtS || $dtS->format('Y-m-d') !== $startDate || !$dtE || $dtE->format('Y-m-d') !== $expDate) {
            throw new RuntimeException('Please provide valid Start and Expiry dates.');
        }

        $pdo->prepare(
            'UPDATE hosting_customers
             SET start_date = :sd, expiry_date = :ed, renewal_status = :rst, internal_notes = :notes
             WHERE id = :id'
        )->execute([
            ':sd'    => $startDate,
            ':ed'    => $expDate,
            ':rst'   => $renStatus,
            ':notes' => $notes !== '' ? $notes : null,
            ':id'    => $custId,
        ]);

        aits_log_hosting_activity($pdo, $adminUser, 'update_customer', "Customer #{$custId} status='{$renStatus}', expiry='{$expDate}'", null, $custId);
        $_SESSION['admin_dash_flash_success'] = 'Customer validity and renewal details updated.';
        header('Location: admin-dashboard.php?section=hosting#adminHostingCustomers');
        exit;
    }

    // 6. Send Explicit Manual Renewal Reminder Email
    if ($action === 'send_hosting_reminder') {
        aits_require_admin_capability($pdo, $admin, 'manage_hosting_orders');
        $custId = (int)($_POST['customer_id'] ?? 0);
        $stmt = $pdo->prepare('SELECT * FROM hosting_customers WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $custId]);
        $cust = $stmt->fetch();
        if (!$cust) {
            throw new RuntimeException('Customer record not found.');
        }

        $validity = aits_compute_remaining_validity((string)$cust['expiry_date']);
        $subject = 'AITS Shared Web Hosting Renewal Reminder (' . $cust['customer_code'] . ')';
        $bodyHtml = '<p>Dear <strong>' . aits_esc((string)$cust['full_name']) . '</strong>,</p>'
            . '<p>This is a friendly renewal reminder regarding your AITS managed shared web hosting service.</p>'
            . aits_email_details_box([
                'Customer Reference' => (string)$cust['customer_code'],
                'Hosting Plan'       => (string)$cust['plan_name'] . ' (' . aits_format_inr((float)$cust['price_inr']) . ')',
                'Domain'             => (string)($cust['website_domain'] ?: 'Not specified'),
                'Activation Date'    => date('d M Y', strtotime((string)$cust['start_date'])),
                'Expiry Date'        => date('d M Y', strtotime((string)$cust['expiry_date'])),
                'Validity Status'    => $validity['label'],
            ])
            . '<p>Please reply to this email or contact AITS support if you wish to renew or extend your plan. No automatic deduction or silent deletion occurs without confirmation.</p>';
        $wrappedHtml = aits_wrap_email_layout('Hosting Renewal Reminder', 'AITS Hosting Support', $bodyHtml);
        $textBody = "Dear {$cust['full_name']},\n\nHosting Plan: {$cust['plan_name']}\nExpiry Date: {$cust['expiry_date']} ({$validity['label']}).\nPlease contact AITS to confirm renewal.";

        $mailRes = aits_send_raw_smtp(
            $pdo,
            (string)$cust['email'],
            (string)$cust['full_name'],
            $subject,
            $wrappedHtml,
            $textBody,
            'hosting_renewal_reminder',
            null,
            null,
            'hosting_rem_' . $custId . '_' . date('YmdHis'),
            true
        );

        $pdo->prepare('UPDATE hosting_customers SET last_reminder_sent_at = NOW() WHERE id = :id')->execute([':id' => $custId]);
        aits_log_hosting_activity(
            $pdo,
            $adminUser,
            'renewal_reminder',
            'Sent renewal reminder to ' . $cust['email'] . ' (' . ($mailRes['ok'] ? 'Delivered' : ($mailRes['message'] ?? 'Logged')) . ')',
            null,
            $custId
        );

        if (!empty($mailRes['ok'])) {
            $_SESSION['admin_dash_flash_success'] = "Renewal reminder email sent to {$cust['email']}.";
        } else {
            $_SESSION['admin_dash_flash_success'] = "Reminder timestamp logged for {$cust['customer_code']} (SMTP note: " . ($mailRes['message'] ?? 'check email logs') . ").";
        }
        header('Location: admin-dashboard.php?section=hosting#adminHostingCustomers');
        exit;
    }
}

/**
 * Format enquiry status badge cleanly for Admin Hosting Management.
 */
function aits_hosting_status_badge_html(string $status): string
{
    $map = [
        'pending'   => ['bg-warning-subtle text-dark border-warning-subtle', 'Pending'],
        'contacted' => ['bg-info-subtle text-info-emphasis border-info-subtle', 'Contacted'],
        'approved'  => ['bg-success-subtle text-success border-success-subtle', 'Approved'],
        'rejected'  => ['bg-danger-subtle text-danger border-danger-subtle', 'Rejected'],
    ];
    $meta = $map[strtolower($status)] ?? ['bg-light text-dark border', ucfirst($status)];
    return '<span class="badge rounded-pill border px-2 py-1 fw-semibold ' . $meta[0] . '">' . aits_esc($meta[1]) . '</span>';
}

/**
 * Render the complete Hosting Management interface inside admin-dashboard.php.
 */
function aits_render_admin_hosting_section(PDO $pdo, array $admin): void
{
    aits_ensure_hosting_tables($pdo);

    $serviceMode = aits_get_hosting_service_mode($pdo);
    $allPlans    = aits_get_hosting_plans($pdo, false);

    $searchH   = trim((string)($_GET['hq'] ?? ''));
    $statusH   = trim((string)($_GET['hstatus'] ?? 'all'));
    $allowedEnqStatuses = ['pending', 'contacted', 'approved', 'rejected'];

    $where  = [];
    $params = [];
    if ($searchH !== '') {
        $where[] = '(enquiry_code LIKE :hq OR full_name LIKE :hq2 OR email LIKE :hq3 OR mobile LIKE :hq4 OR website_domain LIKE :hq5 OR organization_name LIKE :hq6)';
        $like = '%' . $searchH . '%';
        $params[':hq'] = $params[':hq2'] = $params[':hq3'] = $params[':hq4'] = $params[':hq5'] = $params[':hq6'] = $like;
    }
    if ($statusH !== 'all' && in_array($statusH, $allowedEnqStatuses, true)) {
        $where[] = 'status = :hst';
        $params[':hst'] = $statusH;
    }
    $sqlEnq = 'SELECT e.*, p.validity_days AS plan_validity_days FROM hosting_enquiries e LEFT JOIN hosting_plans p ON p.id = e.plan_id_fk';
    if (!empty($where)) {
        $sqlEnq .= ' WHERE ' . implode(' AND ', $where);
    }
    $sqlEnq .= ' ORDER BY e.created_at DESC LIMIT 100';
    $enqStmt = $pdo->prepare($sqlEnq);
    $enqStmt->execute($params);
    $enquiries = $enqStmt->fetchAll();

    $customers = $pdo->query('SELECT * FROM hosting_customers ORDER BY expiry_date ASC, id DESC LIMIT 100')->fetchAll();
    $logs      = $pdo->query('SELECT * FROM hosting_activity_logs ORDER BY id DESC LIMIT 15')->fetchAll();
    ?>

    <!-- 1. Service Compliance Mode Control -->
    <div class="aits-card p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3 pb-2 border-bottom">
            <div>
                <h2 class="h5 fw-bold text-navy mb-1">
                    <i class="bi bi-shield-lock me-2 text-royal" aria-hidden="true"></i>Shared Web Hosting Compliance &amp; Availability
                </h2>
                <p class="small text-secondary mb-0">
                    Keep the service in <strong>Draft</strong> or <strong>Disabled</strong> mode until written Hostinger plan/reseller verification is confirmed.
                </p>
            </div>
            <a href="web-hosting.php" target="_blank" rel="noopener" class="btn btn-sm btn-aits-outline rounded-pill px-3">
                <i class="bi bi-box-arrow-up-right me-1"></i>View Public Page
            </a>
        </div>

        <form method="POST" action="admin-dashboard.php?section=hosting" class="row g-3 align-items-end">
            <?php echo aits_csrf_field(); ?>
            <input type="hidden" name="action" value="save_hosting_mode">
            <div class="col-md-8">
                <label class="form-label small fw-semibold text-navy">Public Service Mode</label>
                <select name="hosting_service_mode" class="form-select aits-input">
                    <option value="draft" <?php echo ($serviceMode === 'draft') ? 'selected' : ''; ?>>
                        Draft Mode — Show Pre-Launch Notice &amp; Review Enquiries Only (Recommended until Hostinger approval)
                    </option>
                    <option value="disabled" <?php echo ($serviceMode === 'disabled') ? 'selected' : ''; ?>>
                        Disabled Mode — Lock Enquiry Submissions During Compliance Review
                    </option>
                    <option value="active" <?php echo ($serviceMode === 'active') ? 'selected' : ''; ?>>
                        Active Public Mode — Verified &amp; Open for Managed Enquiries
                    </option>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-aits-primary rounded-pill px-4 w-100 fw-semibold">
                    Update Service Mode
                </button>
            </div>
        </form>
    </div>

    <!-- 2. Hosting Plans Pricing & Feature Editor -->
    <div id="adminHostingPlans" class="aits-card p-4 mb-4">
        <div class="mb-3 pb-2 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h2 class="h5 fw-bold text-navy mb-0">
                    <i class="bi bi-tags me-2 text-royal" aria-hidden="true"></i>Hosting Packages &amp; Pricing (Max Cap: ₹2,000)
                </h2>
                <p class="small text-secondary mb-0">Edit prices, validity durations, supported features, or enable/disable packages.</p>
            </div>
        </div>

        <div class="d-flex flex-column gap-3">
            <?php foreach ($allPlans as $pl): ?>
                <form method="POST" action="admin-dashboard.php?section=hosting#adminHostingPlans" class="p-3 rounded-4 aits-bg-soft border">
                    <?php echo aits_csrf_field(); ?>
                    <input type="hidden" name="action" value="save_hosting_plan">
                    <input type="hidden" name="plan_id" value="<?php echo (int)$pl['id']; ?>">

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <span class="fw-bold text-navy">
                            <?php echo aits_esc($pl['plan_name']); ?>
                            <span class="badge rounded-pill <?php echo $pl['is_active'] ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary'; ?> ms-1">
                                <?php echo $pl['is_active'] ? 'Enabled' : 'Disabled'; ?>
                            </span>
                        </span>
                        <span class="extra-small text-muted">Slug: <code><?php echo aits_esc($pl['plan_slug']); ?></code></span>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-3">
                            <label class="form-label extra-small fw-semibold text-navy mb-1">Plan Name</label>
                            <input type="text" name="plan_name" class="form-control form-control-sm" value="<?php echo aits_esc($pl['plan_name']); ?>" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label extra-small fw-semibold text-navy mb-1">Price (₹ INR)</label>
                            <input type="number" step="0.01" min="0" max="2000" name="price_inr" class="form-control form-control-sm" value="<?php echo aits_esc((string)$pl['price_inr']); ?>" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label extra-small fw-semibold text-navy mb-1">Days</label>
                            <input type="number" min="1" max="366" name="validity_days" class="form-control form-control-sm" value="<?php echo (int)$pl['validity_days']; ?>" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label extra-small fw-semibold text-navy mb-1">Duration Label</label>
                            <input type="text" name="validity_label" class="form-control form-control-sm" value="<?php echo aits_esc($pl['validity_label']); ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label extra-small fw-semibold text-navy mb-1">Support Level</label>
                            <input type="text" name="support_level" class="form-control form-control-sm" value="<?php echo aits_esc($pl['support_level']); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label extra-small fw-semibold text-navy mb-1">Verified Features (Comma or newline separated)</label>
                            <textarea name="features_text" rows="2" class="form-control form-control-sm"><?php echo aits_esc(implode("\n", $pl['features'])); ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label extra-small fw-semibold text-navy mb-1">Renewal Terms</label>
                            <textarea name="renewal_terms" rows="2" class="form-control form-control-sm"><?php echo aits_esc($pl['renewal_terms']); ?></textarea>
                        </div>
                        <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-1">
                            <div class="d-flex gap-3">
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="planAct_<?php echo (int)$pl['id']; ?>" <?php echo $pl['is_active'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label extra-small fw-semibold text-navy" for="planAct_<?php echo (int)$pl['id']; ?>">Visible on Website</label>
                                </div>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" name="is_highlighted" value="1" id="planHl_<?php echo (int)$pl['id']; ?>" <?php echo $pl['is_highlighted'] ? 'checked' : ''; ?>>
                                    <label class="form-check-label extra-small fw-semibold text-navy" for="planHl_<?php echo (int)$pl['id']; ?>">Highlight Card</label>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-sm btn-aits-primary rounded-pill px-4 fw-semibold">Save Package</button>
                        </div>
                    </div>
                </form>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- 3. Hosting Enquiries Management -->
    <div id="adminHostingEnquiries" class="aits-card p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 pb-2 border-bottom">
            <div>
                <h2 class="h5 fw-bold text-navy mb-0">
                    <i class="bi bi-inbox me-2 text-royal" aria-hidden="true"></i>Hosting Enquiries (<?php echo count($enquiries); ?>)
                </h2>
                <p class="small text-secondary mb-0">Review customer enquiries, update status, and set start/expiry dates upon approval.</p>
            </div>
            <form method="GET" action="admin-dashboard.php" class="d-flex flex-wrap gap-2">
                <input type="hidden" name="section" value="hosting">
                <input type="text" name="hq" class="form-control form-control-sm" style="width: 190px;" placeholder="Search code, name, domain..." value="<?php echo aits_esc($searchH); ?>">
                <select name="hstatus" class="form-select form-select-sm" style="width: 140px;">
                    <option value="all" <?php echo ($statusH === 'all') ? 'selected' : ''; ?>>All Status</option>
                    <?php foreach ($allowedEnqStatuses as $stOpt): ?>
                        <option value="<?php echo $stOpt; ?>" <?php echo ($statusH === $stOpt) ? 'selected' : ''; ?>><?php echo ucfirst($stOpt); ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-sm btn-aits-outline rounded-pill px-3">Filter</button>
            </form>
        </div>

        <?php if (empty($enquiries)): ?>
            <p class="small text-secondary mb-0">No hosting enquiries match your filter.</p>
        <?php else: ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($enquiries as $eq): ?>
                    <?php
                    $defaultStart = $eq['requested_start_date'] ?: date('Y-m-d');
                    $planDays     = (int)($eq['plan_validity_days'] ?? 30) ?: 30;
                    $defaultExp   = $eq['requested_expiry_date'] ?: aits_calculate_hosting_expiry($defaultStart, $planDays);
                    ?>
                    <div class="p-3 rounded-4 aits-bg-soft border">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <span class="fw-bold text-navy"><?php echo aits_esc($eq['full_name']); ?></span>
                                <span class="badge bg-white text-royal border ms-1"><?php echo aits_esc($eq['enquiry_code']); ?></span>
                                <span class="badge bg-primary-subtle text-navy border ms-1">
                                    <?php echo aits_esc($eq['selected_plan_name'] . ' • ' . aits_format_inr((float)$eq['selected_price_inr']) . ' / ' . $eq['selected_validity_label']); ?>
                                </span>
                            </div>
                            <?php echo aits_hosting_status_badge_html((string)$eq['status']); ?>
                        </div>

                        <div class="extra-small text-secondary mb-2">
                            <strong>Email:</strong> <?php echo aits_esc($eq['email']); ?> &bull;
                            <strong>Mobile:</strong> <?php echo aits_esc($eq['mobile']); ?> &bull;
                            <strong>Type:</strong> <?php echo aits_esc($eq['website_type']); ?>
                            <?php if (!empty($eq['organization_name'])): ?> &bull; <strong>Org:</strong> <?php echo aits_esc($eq['organization_name']); ?><?php endif; ?>
                            <?php if (!empty($eq['website_domain'])): ?> &bull; <strong>Domain:</strong> <?php echo aits_esc($eq['website_domain']); ?><?php endif; ?>
                        </div>
                        <?php if (!empty($eq['additional_requirements'])): ?>
                            <p class="small text-navy bg-white p-2 rounded border mb-2"><?php echo aits_esc($eq['additional_requirements']); ?></p>
                        <?php endif; ?>

                        <form method="POST" action="admin-dashboard.php?section=hosting#adminHostingEnquiries" class="row g-2 align-items-end">
                            <?php echo aits_csrf_field(); ?>
                            <input type="hidden" name="action" value="update_hosting_enquiry">
                            <input type="hidden" name="enquiry_id" value="<?php echo (int)$eq['id']; ?>">

                            <div class="col-md-2">
                                <label class="form-label extra-small fw-semibold text-navy mb-1">Status</label>
                                <select name="status" class="form-select form-select-sm">
                                    <?php foreach ($allowedEnqStatuses as $stOpt): ?>
                                        <option value="<?php echo $stOpt; ?>" <?php echo ($eq['status'] === $stOpt) ? 'selected' : ''; ?>><?php echo ucfirst($stOpt); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label extra-small fw-semibold text-navy mb-1">Start Date</label>
                                <input type="date" name="start_date" class="form-control form-control-sm" value="<?php echo aits_esc($eq['requested_start_date'] ?: $defaultStart); ?>">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label extra-small fw-semibold text-navy mb-1">Expiry Date</label>
                                <input type="date" name="expiry_date" class="form-control form-control-sm" value="<?php echo aits_esc($eq['requested_expiry_date'] ?: $defaultExp); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label extra-small fw-semibold text-navy mb-1">Internal Notes</label>
                                <input type="text" name="admin_notes" class="form-control form-control-sm" value="<?php echo aits_esc((string)($eq['admin_notes'] ?? '')); ?>" placeholder="Verification or deployment notes">
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-sm btn-aits-primary rounded-pill w-100 fw-semibold">Update</button>
                            </div>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- 4. Active Hosting Customers, Expiry & Renewal Manager -->
    <div id="adminHostingCustomers" class="aits-card p-4 mb-4">
        <div class="mb-3 pb-2 border-bottom">
            <h2 class="h5 fw-bold text-navy mb-0">
                <i class="bi bi-calendar-check me-2 text-royal" aria-hidden="true"></i>Approved Hosting Customers &amp; Validity Tracker (<?php echo count($customers); ?>)
            </h2>
            <p class="small text-secondary mb-0">
                Tracks activation date, expiry date, remaining days, renewal reminders, and manual renewal status. Websites are never deleted or suspended without explicit admin action.
            </p>
        </div>

        <?php if (empty($customers)): ?>
            <p class="small text-secondary mb-0">No approved hosting customer records yet. Mark an enquiry as <strong>Approved</strong> above to activate tracking.</p>
        <?php else: ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($customers as $cu): ?>
                    <?php $rem = aits_compute_remaining_validity((string)$cu['expiry_date']); ?>
                    <div class="p-3 rounded-4 aits-bg-soft border">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <div>
                                <span class="fw-bold text-navy"><?php echo aits_esc($cu['full_name']); ?></span>
                                <span class="badge bg-white text-royal border ms-1"><?php echo aits_esc($cu['customer_code']); ?></span>
                                <span class="badge bg-light text-dark border ms-1"><?php echo aits_esc($cu['plan_name'] . ' (' . aits_format_inr((float)$cu['price_inr']) . ')'); ?></span>
                            </div>
                            <span class="badge rounded-pill border <?php echo $rem['badge_class']; ?> px-3 py-1 fw-semibold">
                                <?php echo aits_esc($rem['label']); ?>
                            </span>
                        </div>

                        <div class="extra-small text-secondary mb-2">
                            <strong>Email:</strong> <?php echo aits_esc($cu['email']); ?> &bull;
                            <strong>Domain:</strong> <?php echo aits_esc((string)($cu['website_domain'] ?: 'N/A')); ?> &bull;
                            <strong>Activated:</strong> <?php echo aits_esc($cu['start_date']); ?> &bull;
                            <strong>Expires:</strong> <?php echo aits_esc($cu['expiry_date']); ?>
                            <?php if (!empty($cu['last_reminder_sent_at'])): ?>
                                &bull; <strong>Last Reminder:</strong> <?php echo aits_esc(date('d M Y, h:i A', strtotime((string)$cu['last_reminder_sent_at']))); ?>
                            <?php endif; ?>
                        </div>

                        <div class="row g-2 align-items-end">
                            <div class="col-lg-10">
                                <form method="POST" action="admin-dashboard.php?section=hosting#adminHostingCustomers" class="row g-2 align-items-end">
                                    <?php echo aits_csrf_field(); ?>
                                    <input type="hidden" name="action" value="update_hosting_customer">
                                    <input type="hidden" name="customer_id" value="<?php echo (int)$cu['id']; ?>">

                                    <div class="col-md-3">
                                        <label class="form-label extra-small fw-semibold text-navy mb-1">Renewal Status</label>
                                        <select name="renewal_status" class="form-select form-select-sm">
                                            <?php foreach (['active', 'renewal_due', 'renewed', 'expired', 'paused'] as $rs): ?>
                                                <option value="<?php echo $rs; ?>" <?php echo ($cu['renewal_status'] === $rs) ? 'selected' : ''; ?>><?php echo ucwords(str_replace('_', ' ', $rs)); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label extra-small fw-semibold text-navy mb-1">Start</label>
                                        <input type="date" name="start_date" class="form-control form-control-sm" value="<?php echo aits_esc($cu['start_date']); ?>" required>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label extra-small fw-semibold text-navy mb-1">Expiry</label>
                                        <input type="date" name="expiry_date" class="form-control form-control-sm" value="<?php echo aits_esc($cu['expiry_date']); ?>" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label extra-small fw-semibold text-navy mb-1">Notes</label>
                                        <input type="text" name="internal_notes" class="form-control form-control-sm" value="<?php echo aits_esc((string)($cu['internal_notes'] ?? '')); ?>" placeholder="Internal notes">
                                    </div>
                                    <div class="col-md-2">
                                        <button type="submit" class="btn btn-sm btn-aits-primary rounded-pill w-100 fw-semibold">Save</button>
                                    </div>
                                </form>
                            </div>
                            <div class="col-lg-2">
                                <form method="POST" action="admin-dashboard.php?section=hosting#adminHostingCustomers">
                                    <?php echo aits_csrf_field(); ?>
                                    <input type="hidden" name="action" value="send_hosting_reminder">
                                    <input type="hidden" name="customer_id" value="<?php echo (int)$cu['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-aits-outline rounded-pill w-100 fw-semibold" title="Send Renewal Reminder Email">
                                        <i class="bi bi-envelope-exclamation me-1"></i>Remind
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- 5. Hosting Activity Logs -->
    <div class="aits-card p-4">
        <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">
            <i class="bi bi-journal-text me-2 text-royal" aria-hidden="true"></i>Recent Hosting Activity Logs
        </h2>
        <?php if (empty($logs)): ?>
            <p class="small text-secondary mb-0">No hosting activity logged yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm align-middle small mb-0">
                    <thead class="table-light extra-small text-muted">
                        <tr><th>Actor</th><th>Action</th><th>Details</th><th>Timestamp</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $lg): ?>
                            <tr>
                                <td class="fw-semibold text-navy"><?php echo aits_esc($lg['actor_username']); ?></td>
                                <td><code class="extra-small"><?php echo aits_esc($lg['action_type']); ?></code></td>
                                <td class="text-secondary"><?php echo aits_esc($lg['description']); ?></td>
                                <td class="extra-small text-muted"><?php echo aits_esc($lg['created_at']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <?php
}
