<?php
/**
 * AITS – Atharva IT Services
 * Admin Panel Module: Digital Services Management
 *
 * Manages editable IT & Digital service pricing/visibility, customer orders
 * across 7 workflow statuses, internal notes, and protected requirement downloads.
 */

require_once __DIR__ . '/digital_services_helpers.php';

/**
 * Process POST actions for Digital Services Management.
 */
function aits_handle_admin_digital_services_post(PDO $pdo, array $admin, string $action): void
{
    aits_ensure_digital_services_tables($pdo);

    if ($action === 'save_digital_service') {
        aits_require_admin_capability($pdo, $admin, 'manage_pricing');
        $svcId      = (int)($_POST['service_id'] ?? 0);
        $svcName    = trim((string)($_POST['service_name'] ?? ''));
        $shortDesc  = trim((string)($_POST['short_desc'] ?? ''));
        $scope      = trim((string)($_POST['scope_details'] ?? ''));
        $prefix     = trim((string)($_POST['price_prefix'] ?? 'Starting from'));
        $minPrice   = round((float)($_POST['price_min_inr'] ?? 0), 2);
        $maxRaw     = trim((string)($_POST['price_max_inr'] ?? ''));
        $maxPrice   = ($maxRaw !== '') ? round((float)$maxRaw, 2) : null;
        $priceNote  = trim((string)($_POST['price_note'] ?? ''));
        $isActive   = !empty($_POST['is_active']) ? 1 : 0;

        if ($svcId <= 0 || $svcName === '' || $shortDesc === '') {
            throw new RuntimeException('Service ID, name, and short description are required.');
        }
        if ($minPrice < 0) {
            throw new RuntimeException('Minimum price cannot be negative.');
        }
        if ($maxPrice !== null && $maxPrice < $minPrice) {
            throw new RuntimeException('Maximum price range cannot be less than starting price.');
        }

        $upd = $pdo->prepare(
            'UPDATE digital_services
             SET service_name = :name,
                 short_desc = :sdesc,
                 scope_details = :scope,
                 price_prefix = :pref,
                 price_min_inr = :pmin,
                 price_max_inr = :pmax,
                 price_note = :pnote,
                 is_active = :active
             WHERE id = :id'
        );
        $upd->execute([
            ':name'   => mb_substr($svcName, 0, 120),
            ':sdesc'  => $shortDesc,
            ':scope'  => $scope !== '' ? $scope : $shortDesc,
            ':pref'   => mb_substr($prefix !== '' ? $prefix : 'Starting from', 0, 40),
            ':pmin'   => $minPrice,
            ':pmax'   => $maxPrice,
            ':pnote'  => $priceNote !== '' ? mb_substr($priceNote, 0, 160) : null,
            ':active' => $isActive,
            ':id'     => $svcId,
        ]);

        aits_log_admin_activity($pdo, $admin, 'update_digital_service', "Updated service #{$svcId} ({$svcName})");
        $_SESSION['admin_dash_flash_success'] = "Digital service \"{$svcName}\" updated successfully.";
        header('Location: admin-dashboard.php?section=digital_services#adminDigitalCatalog');
        exit;
    }

    if ($action === 'update_digital_order') {
        aits_require_admin_capability($pdo, $admin, 'manage_digital_orders');
        $orderId    = (int)($_POST['order_id'] ?? 0);
        $status     = strtolower(trim((string)($_POST['status'] ?? 'pending')));
        $quoteRaw   = trim((string)($_POST['quoted_price_inr'] ?? ''));
        $quoted     = ($quoteRaw !== '') ? round((float)$quoteRaw, 2) : null;
        $notes      = trim((string)($_POST['internal_notes'] ?? ''));

        $allowedStatuses = array_keys(aits_digital_order_statuses());
        if ($orderId <= 0 || !in_array($status, $allowedStatuses, true)) {
            throw new RuntimeException('Invalid order status update.');
        }

        $chk = $pdo->prepare('SELECT order_code FROM digital_service_orders WHERE id = :id LIMIT 1');
        $chk->execute([':id' => $orderId]);
        $orderCode = (string)$chk->fetchColumn();
        if ($orderCode === '') {
            throw new RuntimeException('Digital service order not found.');
        }

        $pdo->prepare(
            'UPDATE digital_service_orders
             SET status = :st,
                 quoted_price_inr = :qp,
                 internal_notes = :notes
             WHERE id = :id'
        )->execute([
            ':st'    => $status,
            ':qp'    => $quoted,
            ':notes' => $notes !== '' ? $notes : null,
            ':id'    => $orderId,
        ]);

        aits_log_admin_activity($pdo, $admin, 'update_digital_order', "Order {$orderCode} marked '{$status}'");
        $_SESSION['admin_dash_flash_success'] = "Order {$orderCode} updated to " . aits_digital_order_statuses()[$status]['label'] . '.';
        header('Location: admin-dashboard.php?section=digital_services#adminDigitalOrders');
        exit;
    }
}

/**
 * Render Digital Services Management UI inside admin-dashboard.php.
 */
function aits_render_admin_digital_services_section(PDO $pdo, array $admin): void
{
    aits_ensure_digital_services_tables($pdo);

    $allServices = aits_get_digital_services($pdo, false);
    $statusMap   = aits_digital_order_statuses();

    $searchD = trim((string)($_GET['dq'] ?? ''));
    $statusD = trim((string)($_GET['dstatus'] ?? 'all'));

    $where  = [];
    $params = [];
    if ($searchD !== '') {
        $where[] = '(o.order_code LIKE :dq OR o.customer_name LIKE :dq2 OR o.customer_email LIKE :dq3 OR o.customer_mobile LIKE :dq4 OR o.service_name LIKE :dq5)';
        $like = '%' . $searchD . '%';
        $params[':dq'] = $params[':dq2'] = $params[':dq3'] = $params[':dq4'] = $params[':dq5'] = $like;
    }
    if ($statusD !== 'all' && isset($statusMap[$statusD])) {
        $where[] = 'o.status = :dst';
        $params[':dst'] = $statusD;
    }

    $sql = 'SELECT o.*, s.student_id AS linked_student_id
            FROM digital_service_orders o
            LEFT JOIN students s ON s.id = o.student_id_fk';
    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY o.created_at DESC LIMIT 120';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
    ?>

    <!-- 1. Service Catalog Pricing & Enable/Disable -->
    <div id="adminDigitalCatalog" class="aits-card p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
            <div>
                <h2 class="h5 fw-bold text-navy mb-0">
                    <i class="bi bi-cpu me-2 text-royal" aria-hidden="true"></i>IT &amp; Digital Services Catalog &amp; Pricing
                </h2>
                <p class="small text-secondary mb-0">Edit starting rates, ranges, descriptions, or enable/disable individual digital services live.</p>
            </div>
            <a href="digital-services.php" target="_blank" rel="noopener" class="btn btn-sm btn-aits-outline rounded-pill px-3">
                <i class="bi bi-box-arrow-up-right me-1"></i>View Public Page
            </a>
        </div>

        <div class="d-flex flex-column gap-3">
            <?php foreach ($allServices as $svc): ?>
                <form method="POST" action="admin-dashboard.php?section=digital_services#adminDigitalCatalog" class="p-3 rounded-4 aits-bg-soft border">
                    <?php echo aits_csrf_field(); ?>
                    <input type="hidden" name="action" value="save_digital_service">
                    <input type="hidden" name="service_id" value="<?php echo (int)$svc['id']; ?>">

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <span class="fw-bold text-navy">
                            <i class="bi <?php echo aits_esc($svc['icon']); ?> text-royal me-1"></i>
                            <?php echo aits_esc($svc['service_name']); ?>
                            <span class="badge rounded-pill <?php echo $svc['is_active'] ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary'; ?> ms-1">
                                <?php echo $svc['is_active'] ? 'Active' : 'Disabled'; ?>
                            </span>
                        </span>
                        <span class="badge rounded-pill text-bg-light border text-royal extra-small">
                            Displayed: <?php echo aits_esc($svc['price_display']); ?>
                        </span>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label extra-small fw-semibold text-navy mb-1">Service Name</label>
                            <input type="text" name="service_name" class="form-control form-control-sm" value="<?php echo aits_esc($svc['service_name']); ?>" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label extra-small fw-semibold text-navy mb-1">Prefix</label>
                            <input type="text" name="price_prefix" class="form-control form-control-sm" value="<?php echo aits_esc($svc['price_prefix']); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label extra-small fw-semibold text-navy mb-1">Min Price (₹)</label>
                            <input type="number" step="0.01" min="0" name="price_min_inr" class="form-control form-control-sm" value="<?php echo aits_esc((string)$svc['price_min_inr']); ?>" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label extra-small fw-semibold text-navy mb-1">Max Price (Opt ₹)</label>
                            <input type="number" step="0.01" min="0" name="price_max_inr" class="form-control form-control-sm" value="<?php echo aits_esc((string)($svc['price_max_inr'] ?? '')); ?>" placeholder="Optional">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label extra-small fw-semibold text-navy mb-1">Price Note</label>
                            <input type="text" name="price_note" class="form-control form-control-sm" value="<?php echo aits_esc((string)($svc['price_note'] ?? '')); ?>" placeholder="+ actual cost">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label extra-small fw-semibold text-navy mb-1">Short Description</label>
                            <textarea name="short_desc" rows="2" class="form-control form-control-sm" required><?php echo aits_esc($svc['short_desc']); ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label extra-small fw-semibold text-navy mb-1">Detailed Scope</label>
                            <textarea name="scope_details" rows="2" class="form-control form-control-sm"><?php echo aits_esc($svc['scope_details']); ?></textarea>
                        </div>
                        <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 pt-1">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="dsAct_<?php echo (int)$svc['id']; ?>" <?php echo $svc['is_active'] ? 'checked' : ''; ?>>
                                <label class="form-check-label extra-small fw-semibold text-navy" for="dsAct_<?php echo (int)$svc['id']; ?>">Enable Service on Website</label>
                            </div>
                            <button type="submit" class="btn btn-sm btn-aits-primary rounded-pill px-4 fw-semibold">Save Service</button>
                        </div>
                    </div>
                </form>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- 2. Digital Service Orders Management -->
    <div id="adminDigitalOrders" class="aits-card p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 pb-2 border-bottom">
            <div>
                <h2 class="h5 fw-bold text-navy mb-0">
                    <i class="bi bi-bag-check me-2 text-royal" aria-hidden="true"></i>Service Orders &amp; Enquiries (<?php echo count($orders); ?>)
                </h2>
                <p class="small text-secondary mb-0">Search customers, review attached files, update order workflow statuses, and add quotations or notes.</p>
            </div>
            <form method="GET" action="admin-dashboard.php" class="d-flex flex-wrap gap-2">
                <input type="hidden" name="section" value="digital_services">
                <input type="text" name="dq" class="form-control form-control-sm" style="width: 195px;" placeholder="Search code, name, service..." value="<?php echo aits_esc($searchD); ?>">
                <select name="dstatus" class="form-select form-select-sm" style="width: 165px;">
                    <option value="all" <?php echo ($statusD === 'all') ? 'selected' : ''; ?>>All Statuses</option>
                    <?php foreach ($statusMap as $stKey => $stMeta): ?>
                        <option value="<?php echo aits_esc($stKey); ?>" <?php echo ($statusD === $stKey) ? 'selected' : ''; ?>><?php echo aits_esc($stMeta['label']); ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-sm btn-aits-outline rounded-pill px-3">Search</button>
            </form>
        </div>

        <?php if (empty($orders)): ?>
            <p class="small text-secondary mb-0">No digital service orders found.</p>
        <?php else: ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($orders as $ord): ?>
                    <div class="p-3 rounded-4 aits-bg-soft border">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <span class="fw-bold text-navy"><?php echo aits_esc($ord['customer_name']); ?></span>
                                <span class="badge bg-white text-royal border ms-1"><?php echo aits_esc($ord['order_code']); ?></span>
                                <span class="badge bg-primary-subtle text-navy border ms-1"><?php echo aits_esc($ord['service_name']); ?></span>
                                <?php if (!empty($ord['linked_student_id'])): ?>
                                    <span class="badge bg-success-subtle text-success border ms-1">Student: <?php echo aits_esc($ord['linked_student_id']); ?></span>
                                <?php endif; ?>
                            </div>
                            <?php echo aits_digital_order_status_badge_html((string)$ord['status']); ?>
                        </div>

                        <div class="extra-small text-secondary mb-2">
                            <strong>Email:</strong> <?php echo aits_esc($ord['customer_email']); ?> &bull;
                            <strong>Mobile:</strong> <?php echo aits_esc($ord['customer_mobile']); ?> &bull;
                            <strong>Indicative:</strong> <?php echo aits_esc($ord['indicative_price_label']); ?> &bull;
                            <strong>Submitted:</strong> <?php echo aits_esc(date('d M Y, h:i A', strtotime((string)$ord['created_at']))); ?>
                        </div>

                        <div class="small text-navy bg-white p-2 px-3 rounded border mb-2">
                            <?php echo nl2br(aits_esc($ord['requirements_text'])); ?>
                        </div>

                        <?php if (!empty($ord['attachment_path'])): ?>
                            <div class="mb-2">
                                <a href="admin-digital-file.php?order_id=<?php echo (int)$ord['id']; ?>"
                                   class="btn btn-sm btn-aits-card rounded-pill px-3">
                                    <i class="bi bi-paperclip me-1" aria-hidden="true"></i>
                                    Download Uploaded File (<?php echo aits_esc((string)($ord['attachment_original_name'] ?: 'attachment')); ?>)
                                </a>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="admin-dashboard.php?section=digital_services#adminDigitalOrders" class="row g-2 align-items-end">
                            <?php echo aits_csrf_field(); ?>
                            <input type="hidden" name="action" value="update_digital_order">
                            <input type="hidden" name="order_id" value="<?php echo (int)$ord['id']; ?>">

                            <div class="col-md-3">
                                <label class="form-label extra-small fw-semibold text-navy mb-1">Order Status</label>
                                <select name="status" class="form-select form-select-sm">
                                    <?php foreach ($statusMap as $stKey => $stMeta): ?>
                                        <option value="<?php echo aits_esc($stKey); ?>" <?php echo ($ord['status'] === $stKey) ? 'selected' : ''; ?>><?php echo aits_esc($stMeta['label']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label extra-small fw-semibold text-navy mb-1">Quoted (₹ Opt)</label>
                                <input type="number" step="0.01" min="0" name="quoted_price_inr" class="form-control form-control-sm" value="<?php echo aits_esc((string)($ord['quoted_price_inr'] ?? '')); ?>" placeholder="e.g. 249">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label extra-small fw-semibold text-navy mb-1">Internal Notes</label>
                                <input type="text" name="internal_notes" class="form-control form-control-sm" value="<?php echo aits_esc((string)($ord['internal_notes'] ?? '')); ?>" placeholder="Quotation details, progress notes, etc.">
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
    <?php
}
