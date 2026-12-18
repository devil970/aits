<?php
/**
 * AITS – Atharva IT Services
 * IT & Digital Services Catalog & Order / Enquiry System
 */

require_once __DIR__ . '/includes/digital_services_helpers.php';

aits_start_session();

$currentPage     = 'digital-services';
$pageTitle       = 'IT & Digital Services | AITS – Atharva IT Services';
$pageDescription = 'Explore affordable IT & Digital Services from AITS including Domain Registration Assistance, Website Deployment, Bug Fixing, Excel Data Entry, and QR Code & Digital Visiting Card design.';
$canonicalUrl    = $aitsConfig['brand']['url'] . '/digital-services.php';

$pdo = null;
$loggedStudent = null;
$studentPk = null;

try {
    $pdo = aits_get_pdo();
    aits_ensure_digital_services_tables($pdo);

    if (aits_is_student_logged_in()) {
        $stStmt = $pdo->prepare(
            "SELECT id, student_id, full_name, email, mobile
             FROM students WHERE id = :id AND account_status = 'active' LIMIT 1"
        );
        $stStmt->execute([':id' => (int)$_SESSION['student_auth']['id']]);
        $row = $stStmt->fetch();
        if ($row) {
            $loggedStudent = $row;
            $studentPk = (int)$row['id'];
        }
    }
} catch (Throwable $e) {
    error_log('AITS Digital Services Init Warning: ' . $e->getMessage());
    $pdo = null;
}

$activeServices = aits_get_digital_services($pdo, true);
$servicesById   = [];
$servicesBySlug = [];
foreach ($activeServices as $svc) {
    $servicesById[(int)$svc['id']] = $svc;
    $servicesBySlug[(string)$svc['service_slug']] = $svc;
}

$reqSlug = trim((string)($_GET['service'] ?? ''));
$preselectId = 0;
if ($reqSlug !== '' && isset($servicesBySlug[$reqSlug])) {
    $preselectId = (int)$servicesBySlug[$reqSlug]['id'];
} elseif (!empty($activeServices)) {
    $preselectId = (int)$activeServices[0]['id'];
}

$formValues = [
    'customer_name'     => $loggedStudent ? (string)$loggedStudent['full_name'] : '',
    'customer_email'    => $loggedStudent ? (string)$loggedStudent['email'] : '',
    'customer_mobile'   => $loggedStudent ? (string)$loggedStudent['mobile'] : '',
    'service_id'        => $preselectId,
    'requirements_text' => '',
    'accept_terms'      => false,
];
$formErrors = [];
$orderSuccess = null;
$orderErrorBanner = '';

if (!empty($_SESSION['digital_order_flash'])) {
    $orderSuccess = $_SESSION['digital_order_flash'];
    unset($_SESSION['digital_order_flash']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'digital_service_order') {
    if (!aits_verify_csrf($_POST['csrf_token'] ?? null)) {
        $orderErrorBanner = 'Security verification failed. Please refresh the page and try again.';
    } elseif ($pdo === null) {
        $orderErrorBanner = 'Database connection is currently unavailable. Please try again shortly or contact AITS directly.';
    } else {
        $valRes = aits_validate_digital_service_order($_POST, $servicesById);
        $formValues = $valRes['clean'];
        $formErrors = $valRes['errors'];

        $attachmentRes = ['ok' => true, 'path' => null, 'original_name' => null];
        if (empty($formErrors)) {
            $attachmentRes = aits_process_digital_attachment($_FILES['requirement_file'] ?? null);
            if (!$attachmentRes['ok']) {
                $formErrors['requirement_file'] = (string)$attachmentRes['error'];
            }
        }

        if (empty($formErrors)) {
            try {
                $chosenService = $servicesById[(int)$formValues['service_id']];
                $orderCode = aits_create_digital_service_order($pdo, $formValues, $chosenService, $studentPk, $attachmentRes);

                $_SESSION['digital_order_flash'] = [
                    'order_code'   => $orderCode,
                    'service_name' => (string)$chosenService['service_name'],
                    'price_label'  => (string)$chosenService['price_display'],
                ];
                header('Location: digital-services.php#digitalOrderSection');
                exit;
            } catch (Throwable $e) {
                if (!empty($attachmentRes['path'])) {
                    $abs = aits_resolve_safe_digital_attachment($attachmentRes['path']);
                    if ($abs !== null) {
                        @unlink($abs);
                    }
                }
                error_log('AITS Digital Service Order Error: ' . $e->getMessage());
                $orderErrorBanner = 'Unable to record your service order right now. Please try again.';
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<main>
    <!-- Hero Section -->
    <section class="aits-hero py-5">
        <div class="container py-2 py-lg-3">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="aits-badge-pill mb-3">
                        <i class="bi bi-cpu" aria-hidden="true"></i>
                        IT &amp; Digital Services
                    </span>
                    <h1 class="display-5 fw-bold text-navy mb-3">
                        Practical <span class="text-royal">IT &amp; Digital Services</span> for Students, Professionals &amp; Small Businesses
                    </h1>
                    <p class="lead text-secondary mb-4">
                        Get hands-on assistance for domain registration setup, website deployment, HTML/CSS/JS/PHP/MySQL debugging, Excel formatting, and custom QR codes or digital visiting cards.
                    </p>
                    <div class="d-flex flex-wrap gap-3 mb-4">
                        <a href="#digitalServicesGrid" class="btn btn-aits-primary rounded-pill px-4 py-2 fw-semibold">
                            Browse Digital Services <i class="bi bi-arrow-down-short ms-1" aria-hidden="true"></i>
                        </a>
                        <a href="#digitalOrderSection" class="btn btn-aits-outline rounded-pill px-4 py-2 fw-semibold">
                            Order a Service
                        </a>
                    </div>
                    <div class="p-3 rounded-3 bg-white border border-primary-subtle small text-secondary">
                        <i class="bi bi-info-circle-fill text-royal me-1" aria-hidden="true"></i>
                        <strong>Pricing Transparency:</strong> All listed prices indicate AITS service fees starting rates based on scope. <strong>Domain registration fees and third-party software/hosting charges are separate</strong> and billed strictly at actual cost where applicable.
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="aits-card p-4 bg-white">
                        <div class="extra-small fw-bold text-royal text-uppercase mb-2">How Service Orders Work</div>
                        <ol class="small text-navy ps-3 mb-0 d-flex flex-column gap-2">
                            <li>Select a service card &amp; click <strong>Order Now</strong>.</li>
                            <li>Share your requirements and optionally attach files/screenshots.</li>
                            <li>Our team reviews your scope and sends a clear quotation.</li>
                            <li>Work begins after quotation &amp; confirmation—no automatic payment is charged here.</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 5 IT & Digital Service Cards -->
    <section id="digitalServicesGrid" class="py-5 bg-white border-top">
        <div class="container py-2">
            <div class="text-center mx-auto mb-5" style="max-width: 720px;">
                <span class="aits-badge-pill mb-2">IT &amp; Digital Services</span>
                <h2 class="h1 fw-bold text-navy mb-2">Explore Our Digital Services</h2>
                <p class="text-secondary mb-0">
                    Transparent starting rates for technical tasks, website setup, spreadsheets, and business QR assets.
                </p>
            </div>

            <?php if (empty($activeServices)): ?>
                <div class="alert alert-info rounded-4 text-center p-4">
                    Digital services are currently paused by the administrator. Please check back soon or contact AITS directly.
                </div>
            <?php else: ?>
                <div class="row g-4 justify-content-center">
                    <?php
                    $samplePagesMap = [
                        'domain-registration-assistance' => 'samples/domain-registration-demo.php',
                        'website-deployment'             => 'samples/website-deployment-demo.php',
                        'bug-fixing-code-debugging'      => 'samples/bug-fixing-demo.php',
                        'excel-data-entry-services'      => 'samples/excel-data-entry-demo.php',
                        'qr-code-digital-visiting-card'  => 'samples/qr-visiting-card-demo.php',
                    ];
                    ?>
                    <?php foreach ($activeServices as $svc): ?>
                        <?php $sampleHref = $samplePagesMap[(string)$svc['service_slug']] ?? 'digital-services.php'; ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="aits-card p-4 h-100 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                    <div class="aits-icon-box">
                                        <i class="bi <?php echo aits_esc($svc['icon']); ?>" aria-hidden="true"></i>
                                    </div>
                                    <span class="badge rounded-pill text-bg-light border text-royal extra-small">
                                        <?php echo aits_esc($svc['category_name']); ?>
                                    </span>
                                </div>

                                <h3 class="h5 fw-bold text-navy mb-2"><?php echo aits_esc($svc['service_name']); ?></h3>
                                <p class="small text-secondary mb-3 flex-grow-1"><?php echo aits_esc($svc['short_desc']); ?></p>

                                <div class="p-3 rounded-3 aits-bg-soft border mb-3">
                                    <div class="extra-small text-muted text-uppercase fw-semibold">Indicative Pricing</div>
                                    <div class="fw-bold text-royal"><?php echo aits_esc($svc['price_display']); ?></div>
                                    <?php if (!empty($svc['price_note']) && !str_starts_with((string)$svc['price_note'], '+')): ?>
                                        <div class="extra-small text-secondary mt-1"><?php echo aits_esc($svc['price_note']); ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="d-grid gap-2 mt-auto">
                                    <div class="d-flex gap-2">
                                        <a href="<?php echo aits_esc($sampleHref); ?>"
                                           class="btn btn-aits-outline btn-sm rounded-pill px-3 flex-grow-1 fw-semibold">
                                            <i class="bi bi-eye me-1" aria-hidden="true"></i>View Sample
                                        </a>
                                        <button type="button"
                                                class="btn btn-aits-primary btn-sm rounded-pill px-3 flex-grow-1 fw-semibold js-order-service"
                                                data-service-id="<?php echo (int)$svc['id']; ?>"
                                                data-service-name="<?php echo aits_esc($svc['service_name']); ?>"
                                                data-price-display="<?php echo aits_esc($svc['price_display']); ?>"
                                                data-price-note="<?php echo aits_esc((string)($svc['price_note'] ?? '')); ?>">
                                            Order Now
                                        </button>
                                    </div>
                                    <button type="button"
                                            class="btn btn-aits-card btn-sm rounded-pill px-3 fw-semibold js-view-service-details"
                                            data-bs-toggle="modal"
                                            data-bs-target="#serviceDetailModal"
                                            data-service-id="<?php echo (int)$svc['id']; ?>"
                                            data-service-name="<?php echo aits_esc($svc['service_name']); ?>"
                                            data-service-icon="<?php echo aits_esc($svc['icon']); ?>"
                                            data-service-price="<?php echo aits_esc($svc['price_display']); ?>"
                                            data-service-note="<?php echo aits_esc((string)($svc['price_note'] ?? '')); ?>"
                                            data-service-scope="<?php echo aits_esc($svc['scope_details']); ?>"
                                            data-service-sample="<?php echo aits_esc($sampleHref); ?>"
                                            data-service-deliverables="<?php echo aits_esc(json_encode($svc['deliverables'], JSON_UNESCAPED_UNICODE)); ?>">
                                        View Details
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Order / Enquiry Form Section -->
    <section id="digitalOrderSection" class="py-5 aits-bg-soft border-top">
        <div class="container py-2" style="max-width: 880px;">
            <div class="aits-card p-4 p-md-5 bg-white">
                <div class="mb-4 pb-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <span class="aits-badge-pill mb-2">Service Order &amp; Enquiry</span>
                        <h2 class="h3 fw-bold text-navy mb-1">Place a Digital Service Enquiry</h2>
                        <p class="small text-secondary mb-0">
                            Submit your requirements below. Submitting an order sends it to the AITS admin team for review and quotation—no payment is charged automatically.
                        </p>
                    </div>
                    <?php if ($loggedStudent): ?>
                        <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-3 py-2">
                            <i class="bi bi-person-check me-1" aria-hidden="true"></i>Linked to <?php echo aits_esc($loggedStudent['student_id']); ?>
                        </span>
                    <?php endif; ?>
                </div>

                <?php if ($orderSuccess !== null): ?>
                    <div class="alert alert-success rounded-4 p-4 mb-4" role="alert">
                        <h3 class="h5 fw-bold mb-1">
                            <i class="bi bi-check-circle-fill me-2" aria-hidden="true"></i>Service Order Enquiry Received
                        </h3>
                        <p class="small mb-2">
                            Reference Code: <strong><?php echo aits_esc($orderSuccess['order_code']); ?></strong> &bull;
                            Service: <strong><?php echo aits_esc($orderSuccess['service_name']); ?></strong> (<?php echo aits_esc($orderSuccess['price_label']); ?>)
                        </p>
                        <p class="extra-small mb-0">
                            <strong>Status: Pending Review.</strong> No payment has been received and your service is not marked completed automatically. Our team will review your file/requirements and send a confirmation or quotation.
                        </p>
                    </div>
                <?php endif; ?>

                <?php if ($orderErrorBanner !== ''): ?>
                    <div class="alert alert-danger rounded-3 mb-4" role="alert">
                        <?php echo aits_esc($orderErrorBanner); ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($formErrors)): ?>
                    <div class="alert alert-danger rounded-3 mb-4" role="alert">
                        <ul class="mb-0 small ps-3">
                            <?php foreach ($formErrors as $err): ?>
                                <li><?php echo aits_esc($err); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if (empty($activeServices)): ?>
                    <div class="alert alert-warning rounded-3 mb-0">
                        Service ordering is currently paused while catalog items are disabled in the admin panel.
                    </div>
                <?php else: ?>
                    <?php $currentSvc = $servicesById[(int)$formValues['service_id']] ?? $activeServices[0]; ?>
                    <div class="p-3 rounded-3 aits-bg-soft border border-primary-subtle mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <div class="extra-small text-muted text-uppercase fw-bold">Selected Service &amp; Indicative Price</div>
                            <div class="fw-bold text-navy" id="selectedOrderSvcName"><?php echo aits_esc($currentSvc['service_name']); ?></div>
                            <div class="extra-small text-secondary" id="selectedOrderSvcNote">
                                <?php echo aits_esc((string)($currentSvc['price_note'] ?: 'Domain registration & third-party charges are separate where applicable.')); ?>
                            </div>
                        </div>
                        <span class="badge rounded-pill bg-primary px-3 py-2 fw-semibold" id="selectedOrderSvcPrice">
                            <?php echo aits_esc($currentSvc['price_display']); ?>
                        </span>
                    </div>

                    <form method="POST" action="digital-services.php#digitalOrderSection" enctype="multipart/form-data" novalidate>
                        <?php echo aits_csrf_field(); ?>
                        <input type="hidden" name="form_type" value="digital_service_order">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="dsName" class="form-label small fw-semibold text-navy">Full Name <span class="text-danger">*</span></label>
                                <input type="text" id="dsName" name="customer_name" class="form-control aits-input" value="<?php echo aits_esc($formValues['customer_name']); ?>" maxlength="120" required>
                            </div>
                            <div class="col-md-6">
                                <label for="dsEmail" class="form-label small fw-semibold text-navy">Email Address <span class="text-danger">*</span></label>
                                <input type="email" id="dsEmail" name="customer_email" class="form-control aits-input" value="<?php echo aits_esc($formValues['customer_email']); ?>" maxlength="191" required>
                            </div>
                            <div class="col-md-6">
                                <label for="dsMobile" class="form-label small fw-semibold text-navy">Mobile Number <span class="text-danger">*</span></label>
                                <input type="tel" id="dsMobile" name="customer_mobile" class="form-control aits-input" value="<?php echo aits_esc($formValues['customer_mobile']); ?>" placeholder="e.g. 9876543210" maxlength="20" required>
                            </div>
                            <div class="col-md-6">
                                <label for="dsServiceSelect" class="form-label small fw-semibold text-navy">Selected Service <span class="text-danger">*</span></label>
                                <select id="dsServiceSelect" name="service_id" class="form-select aits-input" required>
                                    <?php foreach ($activeServices as $svc): ?>
                                        <option value="<?php echo (int)$svc['id']; ?>"
                                                data-name="<?php echo aits_esc($svc['service_name']); ?>"
                                                data-price="<?php echo aits_esc($svc['price_display']); ?>"
                                                data-note="<?php echo aits_esc((string)($svc['price_note'] ?: 'Domain registration & third-party charges are separate where applicable.')); ?>"
                                                <?php echo ((int)$formValues['service_id'] === (int)$svc['id']) ? 'selected' : ''; ?>>
                                            <?php echo aits_esc($svc['service_name'] . ' (' . $svc['price_display'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="dsRequirements" class="form-label small fw-semibold text-navy">Project / Service Requirements <span class="text-danger">*</span></label>
                                <textarea id="dsRequirements" name="requirements_text" rows="4" class="form-control aits-input" maxlength="3000" placeholder="Describe your domain name, deployment stack, code issue, Excel work, or QR/visiting card details..." required><?php echo aits_esc($formValues['requirements_text']); ?></textarea>
                            </div>
                            <div class="col-12">
                                <label for="dsAttachment" class="form-label small fw-semibold text-navy">
                                    Attach Requirement File / Screenshot / Spreadsheet (Optional, max 5 MB)
                                </label>
                                <input type="file" id="dsAttachment" name="requirement_file" class="form-control aits-input" accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.jpg,.jpeg,.png,.zip">
                                <div class="extra-small text-muted mt-1">
                                    Accepted formats: PDF, DOC/DOCX, XLS/XLSX, CSV, TXT, JPG, PNG, ZIP. Stored in non-public access-restricted storage for order fulfillment only (see <a href="privacy-policy.php" target="_blank" rel="noopener noreferrer" class="text-royal">Privacy Policy</a>).
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="dsAcceptTerms" name="accept_terms" value="1" <?php echo !empty($formValues['accept_terms']) ? 'checked' : ''; ?> required>
                                    <label class="form-check-label extra-small text-secondary" for="dsAcceptTerms">
                                        I accept the <a href="terms-and-conditions.php" target="_blank" rel="noopener noreferrer" class="text-royal fw-semibold">Terms &amp; Conditions</a>,
                                        <a href="privacy-policy.php" target="_blank" rel="noopener noreferrer" class="text-royal fw-semibold">Privacy Policy</a>, and
                                        <a href="refund-policy.php" target="_blank" rel="noopener noreferrer" class="text-royal fw-semibold">Refund Policy</a>, and understand that displayed rates are indicative starting service charges, third-party/domain costs are separate, and this submission initiates an enquiry review.
                                    </label>
                                </div>
                            </div>
                            <div class="col-12 pt-2">
                                <button type="submit" class="btn btn-aits-primary rounded-pill px-5 py-2 fw-semibold">
                                    Submit Service Order <i class="bi bi-send ms-1" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>

<!-- Service Details Modal -->
<div class="modal fade" id="serviceDetailModal" tabindex="-1" aria-labelledby="serviceDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header bg-navy text-white border-0 rounded-top-4">
                <div class="d-flex align-items-center gap-2">
                    <i id="sdModalIcon" class="bi bi-gear fs-4 text-info" aria-hidden="true"></i>
                    <div>
                        <span class="extra-small text-uppercase text-info fw-semibold d-block">IT &amp; Digital Services</span>
                        <h3 class="modal-title h5 fw-bold mb-0" id="serviceDetailModalLabel">Service Details</h3>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="p-3 rounded-3 aits-bg-soft border mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <span class="extra-small text-muted text-uppercase fw-semibold d-block">Indicative Service Fee</span>
                        <strong class="text-royal fs-5" id="sdModalPrice"></strong>
                    </div>
                    <span class="extra-small text-secondary" id="sdModalNote"></span>
                </div>
                <h4 class="h6 fw-bold text-navy mb-2">Service Scope</h4>
                <p class="small text-secondary mb-3" id="sdModalScope"></p>
                <h4 class="h6 fw-bold text-navy mb-2">Included Deliverables</h4>
                <ul class="small text-secondary ps-3 mb-3" id="sdModalDeliverables"></ul>
                <div class="alert alert-light border extra-small text-muted mb-0">
                    Domain registration charges, hosting fees, printing, or third-party licenses (where required) are billed separately from AITS service fees.
                </div>
            </div>
            <div class="modal-footer border-0 pt-0 px-4 pb-4 d-flex flex-wrap gap-2 justify-content-between">
                <button type="button" class="btn btn-aits-card rounded-pill px-4" data-bs-dismiss="modal">Close</button>
                <div class="d-flex gap-2">
                    <a href="digital-services.php" id="sdModalSampleBtn" class="btn btn-aits-outline rounded-pill px-4 fw-semibold">
                        <i class="bi bi-eye me-1" aria-hidden="true"></i>View Sample
                    </a>
                    <button type="button" class="btn btn-aits-primary rounded-pill px-4 fw-semibold" id="sdModalOrderBtn" data-bs-dismiss="modal">
                        Order This Service <i class="bi bi-arrow-right-short ms-1" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const svcSelect = document.getElementById('dsServiceSelect');
    const nameOut   = document.getElementById('selectedOrderSvcName');
    const priceOut  = document.getElementById('selectedOrderSvcPrice');
    const noteOut   = document.getElementById('selectedOrderSvcNote');
    const orderSec  = document.getElementById('digitalOrderSection');

    const syncOrderBanner = () => {
        if (!svcSelect) return;
        const opt = svcSelect.options[svcSelect.selectedIndex];
        if (!opt) return;
        if (nameOut) nameOut.textContent = opt.getAttribute('data-name') || opt.textContent;
        if (priceOut) priceOut.textContent = opt.getAttribute('data-price') || '';
        if (noteOut) noteOut.textContent = opt.getAttribute('data-note') || '';
    };

    if (svcSelect) svcSelect.addEventListener('change', syncOrderBanner);

    const selectAndScroll = (svcId) => {
        if (svcSelect && svcId) {
            svcSelect.value = String(svcId);
            syncOrderBanner();
        }
        if (orderSec) orderSec.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    document.querySelectorAll('.js-order-service').forEach((btn) => {
        btn.addEventListener('click', () => selectAndScroll(btn.getAttribute('data-service-id')));
    });

    let modalServiceId = null;
    const modalOrderBtn = document.getElementById('sdModalOrderBtn');

    document.querySelectorAll('.js-view-service-details').forEach((btn) => {
        btn.addEventListener('click', () => {
            modalServiceId = btn.getAttribute('data-service-id');
            const titleEl = document.getElementById('serviceDetailModalLabel');
            const iconEl  = document.getElementById('sdModalIcon');
            const priceEl = document.getElementById('sdModalPrice');
            const noteEl  = document.getElementById('sdModalNote');
            const scopeEl = document.getElementById('sdModalScope');
            const delivEl  = document.getElementById('sdModalDeliverables');
            const sampleEl = document.getElementById('sdModalSampleBtn');

            if (titleEl) titleEl.textContent = btn.getAttribute('data-service-name') || 'Service Details';
            if (iconEl) iconEl.className = `bi ${btn.getAttribute('data-service-icon') || 'bi-gear'} fs-4 text-info`;
            if (priceEl) priceEl.textContent = btn.getAttribute('data-service-price') || '';
            if (noteEl) noteEl.textContent = btn.getAttribute('data-service-note') || '';
            if (scopeEl) scopeEl.textContent = btn.getAttribute('data-service-scope') || '';
            if (sampleEl) sampleEl.setAttribute('href', btn.getAttribute('data-service-sample') || 'digital-services.php');

            if (delivEl) {
                delivEl.innerHTML = '';
                try {
                    const list = JSON.parse(btn.getAttribute('data-service-deliverables') || '[]');
                    list.forEach((item) => {
                        const li = document.createElement('li');
                        li.textContent = item;
                        delivEl.appendChild(li);
                    });
                } catch (e) { /* Ignore */ }
            }
        });
    });

    if (modalOrderBtn) {
        modalOrderBtn.addEventListener('click', () => {
            setTimeout(() => selectAndScroll(modalServiceId), 150);
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
