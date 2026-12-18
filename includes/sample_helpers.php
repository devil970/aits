<?php
/**
 * AITS – Atharva IT Services
 * Shared Layout Helpers for Digital Services SAMPLE / DEMO Pages (`samples/*.php`)
 */

require_once __DIR__ . '/digital_services_helpers.php';

/**
 * Load a specific service entry by slug with safe static fallback for sample pages.
 */
function aits_load_sample_service_meta(string $slug): array
{
    $pdo = null;
    try {
        $pdo = aits_get_pdo();
    } catch (Throwable $e) {
        $pdo = null;
    }

    foreach (aits_get_digital_services($pdo, false) as $svc) {
        if ((string)$svc['service_slug'] === $slug) {
            return $svc;
        }
    }

    foreach (aits_default_digital_services() as $svc) {
        if ((string)$svc['service_slug'] === $slug) {
            $svc['price_display'] = aits_format_digital_service_price($svc);
            return $svc;
        }
    }

    return [
        'service_slug'  => $slug,
        'service_name'  => 'IT & Digital Service',
        'icon'          => 'bi-gear',
        'short_desc'    => '',
        'scope_details' => '',
        'deliverables'  => [],
        'price_display' => 'Starting from ₹99',
        'price_note'    => 'Third-party charges separate if applicable',
    ];
}

/**
 * Render consistent Sample Hero Banner + Breadcrumb + Demo Label.
 */
function aits_render_sample_hero(array $service, string $subtitle, string $demoNotice): void
{
    $slug = (string)$service['service_slug'];
    ?>
    <section class="aits-hero py-4 py-lg-5 border-bottom">
        <div class="container py-2">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="../index.php" class="text-decoration-none">Home</a></li>
                    <li class="breadcrumb-item"><a href="../digital-services.php" class="text-decoration-none">IT &amp; Digital Services</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?php echo aits_esc($service['service_name']); ?> Demo</li>
                </ol>
            </nav>

            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <span class="badge rounded-pill text-bg-warning text-dark px-3 py-2 fw-bold">
                            <i class="bi bi-display me-1" aria-hidden="true"></i>SAMPLE / DEMO PREVIEW
                        </span>
                        <span class="aits-badge-pill">
                            <i class="bi <?php echo aits_esc($service['icon']); ?>" aria-hidden="true"></i>
                            IT &amp; Digital Services
                        </span>
                    </div>

                    <h1 class="display-6 fw-bold text-navy mb-2">
                        <?php echo aits_esc($service['service_name']); ?> — Sample Output
                    </h1>
                    <p class="lead text-secondary mb-3"><?php echo aits_esc($subtitle); ?></p>

                    <div class="d-flex flex-wrap gap-2">
                        <a href="../digital-services.php?service=<?php echo urlencode($slug); ?>#digitalOrderSection"
                           class="btn btn-aits-primary rounded-pill px-4 py-2 fw-semibold">
                            Order This Service <i class="bi bi-arrow-right-short ms-1" aria-hidden="true"></i>
                        </a>
                        <a href="../digital-services.php"
                           class="btn btn-aits-outline rounded-pill px-4 py-2 fw-semibold">
                            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to Digital Services
                        </a>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="aits-card p-4 bg-white">
                        <div class="extra-small text-uppercase fw-bold text-muted mb-1">Indicative Service Fee</div>
                        <div class="h4 fw-bold text-royal mb-1"><?php echo aits_esc($service['price_display']); ?></div>
                        <?php if (!empty($service['price_note'])): ?>
                            <div class="extra-small text-secondary mb-3"><?php echo aits_esc((string)$service['price_note']); ?></div>
                        <?php endif; ?>
                        <div class="p-2 px-3 rounded-3 aits-bg-soft border extra-small text-secondary mb-0">
                            <i class="bi bi-info-circle text-royal me-1" aria-hidden="true"></i>
                            <?php echo aits_esc($demoNotice); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php
}

/**
 * Render consistent Process Explanation, Features, Deliverables & Bottom CTA Footer.
 */
function aits_render_sample_details_and_cta(array $service, array $processSteps): void
{
    $slug = (string)$service['service_slug'];
    ?>
    <section class="py-5 aits-bg-soft border-top">
        <div class="container py-2">
            <div class="row g-4 mb-4">
                <!-- Process Explanation -->
                <div class="col-lg-6">
                    <div class="aits-card p-4 h-100 bg-white">
                        <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">
                            <i class="bi bi-diagram-3 me-2 text-royal" aria-hidden="true"></i>Process Explanation
                        </h2>
                        <ol class="small text-secondary ps-3 mb-0 d-flex flex-column gap-2">
                            <?php foreach ($processSteps as $step): ?>
                                <li>
                                    <strong class="text-navy"><?php echo aits_esc($step['title']); ?>:</strong>
                                    <?php echo aits_esc($step['desc']); ?>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </div>
                </div>

                <!-- Features Included & Expected Deliverables -->
                <div class="col-lg-6">
                    <div class="aits-card p-4 h-100 bg-white">
                        <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">
                            <i class="bi bi-check2-square me-2 text-royal" aria-hidden="true"></i>Features &amp; Expected Deliverables
                        </h2>
                        <p class="small text-secondary mb-3"><?php echo aits_esc($service['scope_details']); ?></p>
                        <ul class="list-unstyled small text-navy mb-0 d-flex flex-column gap-2">
                            <?php foreach (($service['deliverables'] ?? []) as $del): ?>
                                <li class="d-flex align-items-start gap-2">
                                    <i class="bi bi-check-circle-fill text-success mt-1" aria-hidden="true"></i>
                                    <span><?php echo aits_esc($del); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Final CTA Card -->
            <div class="aits-card p-4 p-md-5 bg-navy text-white">
                <div class="row align-items-center g-3">
                    <div class="col-lg-8">
                        <span class="badge rounded-pill bg-white bg-opacity-15 text-white mb-2">Ready to Request?</span>
                        <h2 class="h4 fw-bold mb-1">Need <?php echo aits_esc($service['service_name']); ?>?</h2>
                        <p class="small text-white-75 mb-0">
                            Indicative Service Fee: <strong><?php echo aits_esc($service['price_display']); ?></strong>.
                            Third-party/domain costs are separate. No automatic charges or activation until reviewed.
                        </p>
                    </div>
                    <div class="col-lg-4 d-flex flex-wrap justify-content-lg-end gap-2">
                        <a href="../digital-services.php?service=<?php echo urlencode($slug); ?>#digitalOrderSection"
                           class="btn btn-light text-navy rounded-pill px-4 fw-bold">
                            Order This Service
                        </a>
                        <a href="../digital-services.php"
                           class="btn btn-outline-light rounded-pill px-3 fw-semibold">
                            Back to Digital Services
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php
}
