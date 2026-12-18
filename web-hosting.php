<?php
/**
 * AITS – Atharva IT Services
 * Shared Web Hosting Plans & Managed Enquiry Page
 */

require_once __DIR__ . '/includes/hosting_helpers.php';

aits_start_session();

$currentPage     = 'web-hosting';
$pageTitle       = 'Shared Web Hosting Plans | AITS – Atharva IT Services';
$pageDescription = 'Explore AITS managed shared web hosting plans starting from ₹6/day up to ₹2,000/year with transparent resource limits, feature comparison, and enquiry submission.';
$canonicalUrl    = $aitsConfig['brand']['url'] . '/web-hosting.php';

$pdo = null;
$serviceMode = 'draft';
try {
    $pdo = aits_get_pdo();
    aits_ensure_hosting_tables($pdo);
    $serviceMode = aits_get_hosting_service_mode($pdo);
} catch (Throwable $e) {
    error_log('AITS Web Hosting Init Warning: ' . $e->getMessage());
    $pdo = null;
}

$activePlans = aits_get_hosting_plans($pdo, true);
$plansById = [];
$plansBySlug = [];
foreach ($activePlans as $pl) {
    $plansById[(int)$pl['id']] = $pl;
    $plansBySlug[(string)$pl['plan_slug']] = $pl;
}

// Pre-select plan via query string if valid
$requestedPlanParam = trim((string)($_GET['plan'] ?? ''));
$preselectedPlanId = 0;
if ($requestedPlanParam !== '' && isset($plansBySlug[$requestedPlanParam])) {
    $preselectedPlanId = (int)$plansBySlug[$requestedPlanParam]['id'];
} elseif (!empty($activePlans)) {
    // Default select Yearly or first plan
    foreach ($activePlans as $pl) {
        if (!empty($pl['is_highlighted'])) {
            $preselectedPlanId = (int)$pl['id'];
            break;
        }
    }
    if ($preselectedPlanId === 0) {
        $preselectedPlanId = (int)$activePlans[0]['id'];
    }
}

$allowedWebsiteTypes = [
    'Portfolio / Personal Website',
    'Business / Corporate Website',
    'Student / Academic Project',
    'Blog / Informational Site',
    'Product Catalog / Showcase',
    'Other',
];

$formValues = [
    'full_name'               => '',
    'email'                   => '',
    'mobile'                  => '',
    'organization_name'       => '',
    'website_domain'          => '',
    'plan_id'                 => $preselectedPlanId,
    'website_type'            => 'Business / Corporate Website',
    'additional_requirements' => '',
    'accept_terms'            => false,
];
$formErrors = [];
$enquirySuccessCode = '';
$enquiryErrorBanner = '';

if (!empty($_SESSION['hosting_enquiry_success'])) {
    $enquirySuccessCode = (string)$_SESSION['hosting_enquiry_success'];
    unset($_SESSION['hosting_enquiry_success']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_type'] ?? '') === 'hosting_enquiry') {
    if ($serviceMode === 'disabled') {
        $enquiryErrorBanner = 'The Shared Web Hosting enquiry service is currently disabled by the administrator for compliance review.';
    } elseif (!aits_verify_csrf($_POST['csrf_token'] ?? null)) {
        $enquiryErrorBanner = 'Security verification failed. Please refresh the page and submit your enquiry again.';
    } elseif ($pdo === null) {
        $enquiryErrorBanner = 'Database connection is unavailable right now. Please contact AITS directly via email or phone.';
    } else {
        $validation = aits_validate_hosting_enquiry($_POST, $plansById);
        $formValues = $validation['clean'];
        $formErrors = $validation['errors'];

        if (empty($formErrors)) {
            try {
                $selectedPlan = $plansById[(int)$formValues['plan_id']];
                $code = aits_create_hosting_enquiry($pdo, $formValues, $selectedPlan);
                $_SESSION['hosting_enquiry_success'] = $code;
                header('Location: web-hosting.php#hostingEnquirySection');
                exit;
            } catch (Throwable $e) {
                error_log('AITS Hosting Enquiry Submit Error: ' . $e->getMessage());
                $enquiryErrorBanner = 'Unable to save your hosting enquiry right now. Please try again shortly.';
            }
        }
    }
}

$verifiableFeatures = aits_hosting_verifiable_features();

$hostingFaqs = [
    [
        'q' => 'Are these official Hostinger subscription plans?',
        'a' => 'No. These prices represent AITS – Atharva IT Services managed hosting assistance and shared environment packages, not official Hostinger retail subscriptions.',
    ],
    [
        'q' => 'Do customers receive an independent Hostinger or hPanel login account?',
        'a' => 'No. Not every customer receives an independent Hostinger account or separate hPanel login. File deployment, configuration, and routine management are handled through AITS support coordination.',
    ],
    [
        'q' => 'Does submitting an enquiry activate hosting or collect payment automatically?',
        'a' => 'No. Submitting the enquiry form only forwards your request to the AITS admin team for eligibility, Hostinger terms compliance, and technical verification. Hosting is never activated automatically without manual admin approval.',
    ],
    [
        'q' => 'Are domain registration charges included in these packages?',
        'a' => 'No. Domain registration or domain renewal fees are separate unless explicitly confirmed in writing. You can connect an existing custom domain or request guidance.',
    ],
    [
        'q' => 'What happens when a hosting plan reaches its expiry date?',
        'a' => 'AITS tracks your start date, expiry date, and remaining validity in the admin portal and sends renewal reminders when needed. Websites are not automatically suspended or deleted purely based on a calendar date without explicit administrator action.',
    ],
    [
        'q' => 'Are storage, bandwidth, websites, backups, or email accounts unlimited?',
        'a' => 'No. All shared hosting packages operate strictly within shared infrastructure limits. Unlimited storage, unlimited bandwidth, unlimited websites, dedicated resources, daily backups, and unlimited email accounts are not promised.',
    ],
];

require_once __DIR__ . '/includes/header.php';
?>

<main>
    <!-- Hero Section -->
    <section class="aits-hero py-5">
        <div class="container py-2 py-lg-3">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <span class="aits-badge-pill">
                            <i class="bi bi-hdd-network" aria-hidden="true"></i>
                            AITS Managed Shared Web Hosting
                        </span>
                        <?php if ($serviceMode === 'draft'): ?>
                            <span class="badge rounded-pill text-bg-warning text-dark px-3 py-2 fw-semibold">
                                <i class="bi bi-shield-exclamation me-1" aria-hidden="true"></i>Draft / Compliance Verification Mode
                            </span>
                        <?php elseif ($serviceMode === 'disabled'): ?>
                            <span class="badge rounded-pill text-bg-danger px-3 py-2 fw-semibold">
                                <i class="bi bi-pause-circle me-1" aria-hidden="true"></i>Service Paused by Admin
                            </span>
                        <?php else: ?>
                            <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-3 py-2 fw-semibold">
                                <i class="bi bi-check-circle me-1" aria-hidden="true"></i>Accepting Enquiries
                            </span>
                        <?php endif; ?>
                    </div>

                    <h1 class="display-5 fw-bold text-navy mb-3">
                        Transparent <span class="text-royal">Shared Web Hosting</span> for Student Projects &amp; Small Websites
                    </h1>
                    <p class="lead text-secondary mb-4">
                        Flexible short-term and annual hosting service options starting from ₹6/day up to ₹2,000/year—backed by clear resource disclosures, PHP &amp; MySQL compatibility checks, and direct AITS deployment assistance.
                    </p>

                    <div class="d-flex flex-wrap gap-3 mb-4">
                        <a href="#hostingPlansSection" class="btn btn-aits-primary rounded-pill px-4 py-2 fw-semibold">
                            Explore Hosting Plans <i class="bi bi-arrow-down-short ms-1" aria-hidden="true"></i>
                        </a>
                        <a href="#hostingEnquirySection" class="btn btn-aits-outline rounded-pill px-4 py-2 fw-semibold">
                            Submit Hosting Enquiry
                        </a>
                    </div>

                    <div class="p-3 rounded-3 bg-white border border-primary-subtle small text-secondary">
                        <i class="bi bi-info-circle-fill text-royal me-1" aria-hidden="true"></i>
                        <strong>Service Notice:</strong> All prices displayed are <strong>AITS – Atharva IT Services</strong> service prices, <strong>not official Hostinger subscription plans</strong>.
                        <?php if ($serviceMode === 'draft'): ?>
                            This service is currently in <strong>Draft / Pre-Launch Verification</strong> while verifying Hostinger plan and reseller eligibility; enquiries are reviewed manually before any approval.
                        <?php elseif ($serviceMode === 'disabled'): ?>
                            Enquiries are temporarily disabled by the administrator until Hostinger compliance verification is finalized.
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="aits-card p-4 bg-white">
                        <div class="extra-small fw-bold text-royal text-uppercase mb-2">Service Highlights</div>
                        <ul class="list-unstyled small text-navy mb-0 d-flex flex-column gap-2">
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-check2-circle text-success mt-1" aria-hidden="true"></i>
                                <span>5 duration tiers: Daily (₹6) to Yearly (₹2,000 max)</span>
                            </li>
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-check2-circle text-success mt-1" aria-hidden="true"></i>
                                <span>Honest shared-resource scope &amp; transparent renewal terms</span>
                            </li>
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-check2-circle text-success mt-1" aria-hidden="true"></i>
                                <span>Manual admin verification prior to any activation</span>
                            </li>
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-check2-circle text-success mt-1" aria-hidden="true"></i>
                                <span>No auto-activation, no fake payment claim, no hidden lock-in</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 5 Hosting Plans Grid -->
    <section id="hostingPlansSection" class="py-5 bg-white border-top">
        <div class="container py-2">
            <div class="text-center mx-auto mb-5" style="max-width: 720px;">
                <span class="aits-badge-pill mb-2">AITS Service Pricing</span>
                <h2 class="h1 fw-bold text-navy mb-2">Choose Your Shared Web Hosting Plan</h2>
                <p class="text-secondary mb-0">
                    Compare durations from 1 day to 12 months. These are AITS managed hosting service packages (maximum yearly charge ₹2,000), not official Hostinger subscription plans.
                </p>
            </div>

            <?php if (empty($activePlans)): ?>
                <div class="alert alert-info rounded-4 text-center p-4">
                    Hosting plans are currently unavailable or paused by the administrator. Please check back later or contact us directly.
                </div>
            <?php else: ?>
                <div class="row g-4 justify-content-center">
                    <?php foreach ($activePlans as $plan): ?>
                        <?php $isHighlight = !empty($plan['is_highlighted']); ?>
                        <div class="col-md-6 col-xl-4">
                            <div class="aits-card p-4 h-100 d-flex flex-column position-relative <?php echo $isHighlight ? 'border-primary shadow-lg aits-hosting-featured' : ''; ?>">
                                <?php if ($isHighlight): ?>
                                    <div class="mb-2">
                                        <span class="badge rounded-pill bg-primary px-3 py-1 extra-small fw-bold">
                                            <i class="bi bi-star-fill me-1" aria-hidden="true"></i>Highlighted Best-Value Plan
                                        </span>
                                    </div>
                                <?php endif; ?>

                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <h3 class="h4 fw-bold text-navy mb-0"><?php echo aits_esc($plan['plan_name']); ?></h3>
                                    <span class="badge rounded-pill text-bg-light border text-royal fw-semibold">
                                        <?php echo aits_esc($plan['validity_label']); ?>
                                    </span>
                                </div>

                                <div class="my-3 pb-3 border-bottom">
                                    <div class="d-flex align-items-baseline gap-2">
                                        <span class="display-6 fw-bold text-navy"><?php echo aits_esc(aits_format_inr((float)$plan['price_inr'])); ?></span>
                                        <span class="small text-secondary">/ <?php echo aits_esc($plan['validity_label']); ?></span>
                                    </div>
                                    <div class="extra-small text-muted mt-1">
                                        AITS Service Price • Validity: <?php echo (int)$plan['validity_days']; ?> Day<?php echo (int)$plan['validity_days'] > 1 ? 's' : ''; ?>
                                    </div>
                                </div>

                                <ul class="list-unstyled small text-secondary mb-4 flex-grow-1 d-flex flex-column gap-2">
                                    <?php foreach ($plan['features'] as $feat): ?>
                                        <li class="d-flex align-items-start gap-2">
                                            <i class="bi bi-check-lg text-royal fw-bold mt-1" aria-hidden="true"></i>
                                            <span><?php echo aits_esc($feat); ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>

                                <div class="d-grid gap-2 mt-auto">
                                    <button type="button"
                                            class="btn <?php echo $isHighlight ? 'btn-aits-primary' : 'btn-aits-outline'; ?> rounded-pill fw-semibold js-select-hosting-plan"
                                            data-plan-id="<?php echo (int)$plan['id']; ?>"
                                            data-plan-label="<?php echo aits_esc($plan['plan_name'] . ' – ' . aits_format_inr((float)$plan['price_inr']) . ' (' . $plan['validity_label'] . ')'); ?>">
                                        Select Plan
                                    </button>
                                    <button type="button"
                                            class="btn btn-aits-card btn-sm rounded-pill fw-semibold js-select-hosting-plan"
                                            data-plan-id="<?php echo (int)$plan['id']; ?>"
                                            data-plan-label="<?php echo aits_esc($plan['plan_name'] . ' – ' . aits_format_inr((float)$plan['price_inr']) . ' (' . $plan['validity_label'] . ')'); ?>">
                                        Enquire Now <i class="bi bi-arrow-right-short" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Supported Features & Honest Boundaries -->
    <section class="py-5 aits-bg-soft border-top">
        <div class="container py-2">
            <div class="text-center mx-auto mb-5" style="max-width: 720px;">
                <span class="aits-badge-pill mb-2">Verifiable Capabilities</span>
                <h2 class="h1 fw-bold text-navy mb-2">Included Hosting Capabilities</h2>
                <p class="text-secondary mb-0">
                    Features provided subject to active Hostinger infrastructure verification and shared resource availability.
                </p>
            </div>

            <div class="row g-4 mb-4">
                <?php foreach ($verifiableFeatures as $vf): ?>
                    <div class="col-sm-6 col-lg-3">
                        <div class="aits-card p-4 h-100">
                            <div class="aits-icon-box mb-3">
                                <i class="bi <?php echo aits_esc($vf['icon']); ?>" aria-hidden="true"></i>
                            </div>
                            <h3 class="h6 fw-bold text-navy mb-2"><?php echo aits_esc($vf['title']); ?></h3>
                            <p class="small text-secondary mb-0"><?php echo aits_esc($vf['desc']); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Transparent Exclusions Card -->
            <div class="aits-card p-4 border-warning-subtle bg-white">
                <div class="row align-items-center g-3">
                    <div class="col-lg-4">
                        <h3 class="h5 fw-bold text-navy mb-1">
                            <i class="bi bi-shield-check text-royal me-2" aria-hidden="true"></i>No Exaggerated Promises
                        </h3>
                        <p class="small text-secondary mb-0">
                            AITS maintains strict honesty about shared hosting boundaries. We do not advertise unsupported claims.
                        </p>
                    </div>
                    <div class="col-lg-8">
                        <div class="row g-2 small text-secondary">
                            <div class="col-sm-6"><i class="bi bi-x-circle text-danger me-1"></i>No unlimited storage or bandwidth</div>
                            <div class="col-sm-6"><i class="bi bi-x-circle text-danger me-1"></i>No unlimited websites or free domains</div>
                            <div class="col-sm-6"><i class="bi bi-x-circle text-danger me-1"></i>No dedicated server or VPS resources</div>
                            <div class="col-sm-6"><i class="bi bi-x-circle text-danger me-1"></i>No independent Hostinger / hPanel login</div>
                            <div class="col-sm-6"><i class="bi bi-x-circle text-danger me-1"></i>No guaranteed automated daily backups</div>
                            <div class="col-sm-6"><i class="bi bi-x-circle text-danger me-1"></i>No unlimited custom email accounts</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Comparison Table -->
    <section class="py-5 bg-white border-top">
        <div class="container py-2">
            <div class="text-center mx-auto mb-4" style="max-width: 700px;">
                <span class="aits-badge-pill mb-2">Side-by-Side Comparison</span>
                <h2 class="h2 fw-bold text-navy mb-2">Hosting Plan Details &amp; Terms</h2>
                <p class="text-secondary mb-0">Compare duration, service pricing, support window, and renewal conditions across all plans.</p>
            </div>

            <div class="aits-card p-3 p-md-4">
                <div class="table-responsive">
                    <table class="table align-middle mb-0 small">
                        <thead class="table-light text-navy">
                            <tr>
                                <th>Plan Name</th>
                                <th>Hosting Duration</th>
                                <th>Service Price</th>
                                <th>Included Services</th>
                                <th>Support</th>
                                <th>Renewal Terms</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activePlans as $plan): ?>
                                <tr class="<?php echo !empty($plan['is_highlighted']) ? 'table-primary-subtle' : ''; ?>">
                                    <td class="fw-bold text-navy">
                                        <?php echo aits_esc($plan['plan_name']); ?>
                                        <?php if (!empty($plan['is_highlighted'])): ?>
                                            <span class="badge bg-primary ms-1 extra-small">Highlighted</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo aits_esc($plan['validity_label']); ?> (<?php echo (int)$plan['validity_days']; ?>d)</td>
                                    <td class="fw-bold text-royal"><?php echo aits_esc(aits_format_inr((float)$plan['price_inr'])); ?></td>
                                    <td><?php echo aits_esc(implode(', ', array_slice($plan['features'], 0, 3))); ?></td>
                                    <td><?php echo aits_esc($plan['support_level']); ?></td>
                                    <td><?php echo aits_esc($plan['renewal_terms']); ?></td>
                                    <td class="text-end">
                                        <button type="button"
                                                class="btn btn-sm btn-aits-outline rounded-pill px-3 js-select-hosting-plan"
                                                data-plan-id="<?php echo (int)$plan['id']; ?>"
                                                data-plan-label="<?php echo aits_esc($plan['plan_name'] . ' – ' . aits_format_inr((float)$plan['price_inr']) . ' (' . $plan['validity_label'] . ')'); ?>">
                                            Select
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <!-- Legal & Service Conditions -->
    <section id="hostingDisclosures" class="py-5 aits-bg-soft border-top">
        <div class="container py-2">
            <div class="mb-4">
                <span class="aits-badge-pill mb-2">Transparency &amp; Compliance</span>
                <h2 class="h2 fw-bold text-navy mb-1">Service Conditions &amp; Legal Disclosures</h2>
                <p class="text-secondary small mb-0">
                    Important terms governing AITS Shared Web Hosting inquiries and managed usage. Commercial onboarding proceeds only where permitted by underlying Hostinger plan and reseller terms.
                </p>
            </div>

            <div class="row g-3">
                <?php
                $disclosures = [
                    ['Shared Hosting Resource Limitations', 'All hosted sites share finite CPU, RAM, disk, and bandwidth resources. Heavy media streaming, file archives, or high-concurrency applications are not suitable.'],
                    ['No Uptime Guarantee by AITS', 'Infrastructure availability depends on underlying hosting hardware and upstream providers. AITS does not offer an SLA or uptime guarantee.'],
                    ['Domain Registration Charges', 'Domain purchases and annual domain renewals are billed separately unless explicitly agreed in writing prior to onboarding.'],
                    ['Email Service Availability', 'Custom domain email boxes are not guaranteed and remain subject to active account mailbox availability and Hostinger limits.'],
                    ['Backup & Restoration Responsibility', 'Customers are solely responsible for maintaining personal copies of source code, media, and database exports before any edits or expiry.'],
                    ['Renewal & Expiry Conditions', 'Service validity is tracked from activation date to expiry date. Websites are not automatically suspended or deleted without an explicit administrator action.'],
                    ['Acceptable Use Policy', 'Phishing, malware, spam, unauthorized scripts, copyrighted infringement, or unlawful content are strictly prohibited and may lead to refusal of service.'],
                    ['Refund & Cancellation Conditions', 'Submitting an enquiry involves no payment. Once an approved plan is manually activated upon confirmation, fees are generally non-refundable for elapsed duration.'],
                ];
                foreach ($disclosures as $d): ?>
                    <div class="col-md-6 col-lg-3">
                        <div class="aits-card p-3 h-100 bg-white">
                            <h3 class="h6 fw-bold text-navy mb-2"><?php echo aits_esc($d[0]); ?></h3>
                            <p class="extra-small text-secondary mb-0"><?php echo aits_esc($d[1]); ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- FAQs -->
    <section class="py-5 bg-white border-top">
        <div class="container py-2" style="max-width: 880px;">
            <div class="text-center mb-4">
                <span class="aits-badge-pill mb-2">Common Questions</span>
                <h2 class="h2 fw-bold text-navy mb-1">Shared Web Hosting FAQs</h2>
            </div>

            <div class="accordion" id="hostingFaqAccordion">
                <?php foreach ($hostingFaqs as $idx => $faq): ?>
                    <div class="accordion-item border rounded-3 mb-2 overflow-hidden">
                        <h3 class="accordion-header">
                            <button class="accordion-button <?php echo $idx === 0 ? '' : 'collapsed'; ?> fw-semibold text-navy"
                                    type="button"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#hostingFaq_<?php echo $idx; ?>"
                                    aria-expanded="<?php echo $idx === 0 ? 'true' : 'false'; ?>">
                                <?php echo aits_esc($faq['q']); ?>
                            </button>
                        </h3>
                        <div id="hostingFaq_<?php echo $idx; ?>"
                             class="accordion-collapse collapse <?php echo $idx === 0 ? 'show' : ''; ?>"
                             data-bs-parent="#hostingFaqAccordion">
                            <div class="accordion-body small text-secondary">
                                <?php echo aits_esc($faq['a']); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Customer Enquiry Form -->
    <section id="hostingEnquirySection" class="py-5 aits-bg-soft border-top">
        <div class="container py-2" style="max-width: 860px;">
            <div class="aits-card p-4 p-md-5 bg-white">
                <div class="mb-4 pb-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <span class="aits-badge-pill mb-2">Enquiry Form</span>
                        <h2 class="h3 fw-bold text-navy mb-1">Request Shared Web Hosting</h2>
                        <p class="small text-secondary mb-0">
                            Submit your requirements to the AITS admin team. Submitting this form does not activate hosting or process payment automatically.
                        </p>
                    </div>
                    <div id="selectedPlanBadge" class="badge rounded-pill bg-primary-subtle text-navy border border-primary-subtle px-3 py-2">
                        <?php
                        $curPlan = $plansById[(int)$formValues['plan_id']] ?? null;
                        echo $curPlan ? aits_esc($curPlan['plan_name'] . ' – ' . aits_format_inr((float)$curPlan['price_inr'])) : 'Select a Plan';
                        ?>
                    </div>
                </div>

                <?php if ($enquirySuccessCode !== ''): ?>
                    <div class="alert alert-success rounded-4 p-4 mb-4" role="alert">
                        <h3 class="h5 fw-bold mb-1">
                            <i class="bi bi-check-circle-fill me-2" aria-hidden="true"></i>Hosting Enquiry Submitted Successfully
                        </h3>
                        <p class="small mb-2">
                            Your enquiry reference code is <strong><?php echo aits_esc($enquirySuccessCode); ?></strong> and has been delivered to the AITS Admin Panel.
                        </p>
                        <p class="extra-small mb-0">
                            <strong>Important:</strong> Your website hosting is <em>not</em> automatically activated and no payment has been collected. Our team will verify plan compatibility and contact you shortly.
                        </p>
                    </div>
                <?php endif; ?>

                <?php if ($enquiryErrorBanner !== ''): ?>
                    <div class="alert alert-danger rounded-3 mb-4" role="alert">
                        <?php echo aits_esc($enquiryErrorBanner); ?>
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

                <?php if ($serviceMode === 'disabled'): ?>
                    <div class="alert alert-warning rounded-4 mb-0">
                        <i class="bi bi-lock me-2" aria-hidden="true"></i>
                        Hosting enquiries are currently disabled while AITS verifies plan terms and compliance. Please use <a href="contact.php">Contact Us</a> for general assistance.
                    </div>
                <?php else: ?>
                    <form method="POST" action="web-hosting.php#hostingEnquirySection" id="hostingEnquiryForm" novalidate>
                        <?php echo aits_csrf_field(); ?>
                        <input type="hidden" name="form_type" value="hosting_enquiry">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="heFullName" class="form-label small fw-semibold text-navy">Full Name <span class="text-danger">*</span></label>
                                <input type="text" id="heFullName" name="full_name" class="form-control aits-input" value="<?php echo aits_esc($formValues['full_name']); ?>" maxlength="120" required>
                            </div>
                            <div class="col-md-6">
                                <label for="heEmail" class="form-label small fw-semibold text-navy">Email Address <span class="text-danger">*</span></label>
                                <input type="email" id="heEmail" name="email" class="form-control aits-input" value="<?php echo aits_esc($formValues['email']); ?>" maxlength="191" required>
                            </div>
                            <div class="col-md-6">
                                <label for="heMobile" class="form-label small fw-semibold text-navy">Mobile Number <span class="text-danger">*</span></label>
                                <input type="tel" id="heMobile" name="mobile" class="form-control aits-input" value="<?php echo aits_esc($formValues['mobile']); ?>" placeholder="e.g. 9876543210" maxlength="20" required>
                            </div>
                            <div class="col-md-6">
                                <label for="heOrg" class="form-label small fw-semibold text-navy">Business / Organization Name (Optional)</label>
                                <input type="text" id="heOrg" name="organization_name" class="form-control aits-input" value="<?php echo aits_esc($formValues['organization_name']); ?>" maxlength="150">
                            </div>
                            <div class="col-md-6">
                                <label for="heDomain" class="form-label small fw-semibold text-navy">Website Domain (Optional)</label>
                                <input type="text" id="heDomain" name="website_domain" class="form-control aits-input" value="<?php echo aits_esc($formValues['website_domain']); ?>" placeholder="e.g. myproject.in" maxlength="191">
                            </div>
                            <div class="col-md-6">
                                <label for="hostingPlanSelect" class="form-label small fw-semibold text-navy">Selected Hosting Plan <span class="text-danger">*</span></label>
                                <select id="hostingPlanSelect" name="plan_id" class="form-select aits-input" required>
                                    <?php foreach ($activePlans as $pl): ?>
                                        <option value="<?php echo (int)$pl['id']; ?>"
                                                data-label="<?php echo aits_esc($pl['plan_name'] . ' – ' . aits_format_inr((float)$pl['price_inr']) . ' (' . $pl['validity_label'] . ')'); ?>"
                                                <?php echo ((int)$formValues['plan_id'] === (int)$pl['id']) ? 'selected' : ''; ?>>
                                            <?php echo aits_esc($pl['plan_name'] . ' – ' . aits_format_inr((float)$pl['price_inr']) . ' (' . $pl['validity_label'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label for="heWebsiteType" class="form-label small fw-semibold text-navy">Website Type <span class="text-danger">*</span></label>
                                <select id="heWebsiteType" name="website_type" class="form-select aits-input" required>
                                    <?php foreach ($allowedWebsiteTypes as $wt): ?>
                                        <option value="<?php echo aits_esc($wt); ?>" <?php echo ($formValues['website_type'] === $wt) ? 'selected' : ''; ?>>
                                            <?php echo aits_esc($wt); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="heRequirements" class="form-label small fw-semibold text-navy">Additional Requirements</label>
                                <textarea id="heRequirements" name="additional_requirements" rows="3" class="form-control aits-input" maxlength="2000" placeholder="Mention technologies (HTML, PHP, MySQL), expected start date, or domain assistance needed..."><?php echo aits_esc($formValues['additional_requirements']); ?></textarea>
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="heAcceptTerms" name="accept_terms" value="1" <?php echo !empty($formValues['accept_terms']) ? 'checked' : ''; ?> required>
                                    <label class="form-check-label extra-small text-secondary" for="heAcceptTerms">
                                        I accept the <a href="terms-and-conditions.php" target="_blank" rel="noopener noreferrer" class="text-royal fw-semibold">Terms &amp; Conditions</a>,
                                        <a href="privacy-policy.php" target="_blank" rel="noopener noreferrer" class="text-royal fw-semibold">Privacy Policy</a>,
                                        <a href="acceptable-use-policy.php" target="_blank" rel="noopener noreferrer" class="text-royal fw-semibold">Acceptable Use Policy</a>, and
                                        <a href="refund-policy.php" target="_blank" rel="noopener noreferrer" class="text-royal fw-semibold">Refund Policy</a>, and understand that these are AITS service plans with resource limits, no guaranteed uptime, and manual enquiry review without automatic activation or payment.
                                    </label>
                                </div>
                            </div>
                            <div class="col-12 pt-2">
                                <button type="submit" class="btn btn-aits-primary rounded-pill px-5 py-2 fw-semibold">
                                    Submit Hosting Enquiry <i class="bi bi-send ms-1" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const planSelect = document.getElementById('hostingPlanSelect');
    const badge = document.getElementById('selectedPlanBadge');
    const enquirySection = document.getElementById('hostingEnquirySection');

    const updateBadge = () => {
        if (!planSelect || !badge) return;
        const opt = planSelect.options[planSelect.selectedIndex];
        if (opt) {
            badge.textContent = opt.getAttribute('data-label') || opt.textContent;
        }
    };

    if (planSelect) {
        planSelect.addEventListener('change', updateBadge);
    }

    document.querySelectorAll('.js-select-hosting-plan').forEach((btn) => {
        btn.addEventListener('click', () => {
            const planId = btn.getAttribute('data-plan-id');
            if (planSelect && planId) {
                planSelect.value = planId;
                updateBadge();
            }
            if (enquirySection) {
                enquirySection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
