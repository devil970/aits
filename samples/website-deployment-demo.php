<?php
/**
 * AITS – SAMPLE / DEMO PAGE
 * Service 2: Website Deployment
 */

$aitsBasePath = '../';
require_once __DIR__ . '/../includes/sample_helpers.php';

$service         = aits_load_sample_service_meta('website-deployment');
$currentPage     = 'digital-services';
$pageTitle       = 'Website Deployment Demo | AITS – Atharva IT Services';
$pageDescription = 'SAMPLE / DEMO page demonstrating AITS Website Deployment workflow from local development to live hosting, database setup, SSL, and interactive demo site preview.';
$canonicalUrl    = $aitsConfig['brand']['url'] . '/samples/website-deployment-demo.php';

require_once __DIR__ . '/../includes/header.php';
?>

<main>
    <?php aits_render_sample_hero(
        $service,
        'See a complete SAMPLE workflow of taking a local project to hosted production: file upload, MySQL database configuration, domain binding, SSL readiness, and interactive site preview.',
        'SAMPLE / DEMO ONLY: Fictional project preview ("Aarav Mehta Portfolio"). No external hosting account or domain has been modified.'
    ); ?>

    <section class="py-5 bg-white">
        <div class="container py-2">
            <!-- 1. Local Dev to Live Hosting Pipeline -->
            <div class="mb-5">
                <h2 class="h4 fw-bold text-navy mb-3">
                    <i class="bi bi-arrow-left-right me-2 text-royal" aria-hidden="true"></i>Local Development to Hosted Production Workflow (Sample)
                </h2>
                <div class="row g-3">
                    <?php
                    $flowCards = [
                        ['01', 'Local Package Export', 'Zip project files (`index.php`, `assets/`, `includes/`) and export local MySQL `.sql` dump cleanly.', 'bi-laptop'],
                        ['02', 'Server File Upload', 'Upload application files into `public_html/`, verify folder permissions, and isolate config credentials.', 'bi-cloud-arrow-up'],
                        ['03', 'Database Connection Setup', 'Create production MySQL DB, import schema, and update `connection.php` safely with prepared PDO credentials.', 'bi-database-check'],
                        ['04', 'Domain & SSL Binding', 'Point domain DNS to hosting, test live routes, and verify HTTPS/SSL padlock where supported by hosting.', 'bi-shield-lock'],
                    ];
                    foreach ($flowCards as $fc): ?>
                        <div class="col-md-6 col-lg-3">
                            <div class="aits-card p-3 h-100 aits-bg-soft">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge rounded-pill bg-primary"><?php echo aits_esc($fc[0]); ?></span>
                                    <i class="bi <?php echo aits_esc($fc[3]); ?> text-royal fs-5" aria-hidden="true"></i>
                                </div>
                                <h3 class="h6 fw-bold text-navy mb-1"><?php echo aits_esc($fc[1]); ?></h3>
                                <p class="extra-small text-secondary mb-0"><?php echo aits_esc($fc[2]); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- 2. Interactive Working Demo Website Preview -->
            <div class="aits-card p-3 p-md-4 border-primary-subtle">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <span class="badge rounded-pill bg-warning-subtle text-dark border me-1">SAMPLE LIVE WEBSITE PREVIEW</span>
                        <span class="small fw-semibold text-navy">Example Project: Aarav Mehta – Student Web Portfolio</span>
                    </div>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Viewport Size Toggle">
                        <button type="button" class="btn btn-outline-primary active js-vp-btn" data-vp="desktop">
                            <i class="bi bi-laptop me-1"></i>Desktop View
                        </button>
                        <button type="button" class="btn btn-outline-primary js-vp-btn" data-vp="mobile">
                            <i class="bi bi-phone me-1"></i>Mobile View
                        </button>
                    </div>
                </div>

                <!-- Browser Mockup Shell -->
                <div id="demoBrowserFrame" class="mx-auto border rounded-4 overflow-hidden shadow-sm bg-white transition-all" style="max-width: 100%; transition: max-width 0.25s ease;">
                    <div class="bg-light border-bottom px-3 py-2 d-flex align-items-center justify-content-between gap-2">
                        <div class="d-flex gap-1">
                            <span class="rounded-circle bg-danger d-inline-block" style="width:10px;height:10px;"></span>
                            <span class="rounded-circle bg-warning d-inline-block" style="width:10px;height:10px;"></span>
                            <span class="rounded-circle bg-success d-inline-block" style="width:10px;height:10px;"></span>
                        </div>
                        <div class="bg-white border rounded-pill px-3 py-1 extra-small text-muted flex-grow-1 mx-2 text-truncate">
                            <i class="bi bi-lock-fill text-success me-1"></i>https://studentportfolio.in <span class="text-secondary">(Sample Preview)</span>
                        </div>
                        <span class="badge bg-success-subtle text-success extra-small">HTTPS Ready</span>
                    </div>

                    <!-- Mini Interactive Website Inside Preview -->
                    <div class="p-4" style="background: linear-gradient(180deg, #F8FAFE 0%, #FFFFFF 100%);">
                        <div class="d-flex flex-wrap justify-content-between align-items-center pb-3 mb-4 border-bottom gap-2">
                            <strong class="text-navy">Aarav Mehta <span class="text-royal fw-normal">| Web Developer</span></strong>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-link text-decoration-none fw-semibold js-mini-nav active" data-sec="home">Home</button>
                                <button type="button" class="btn btn-sm btn-link text-decoration-none fw-semibold js-mini-nav" data-sec="projects">Projects</button>
                                <button type="button" class="btn btn-sm btn-link text-decoration-none fw-semibold js-mini-nav" data-sec="contact">Contact</button>
                            </div>
                        </div>

                        <div id="miniSec_home" class="js-mini-sec">
                            <span class="badge bg-primary-subtle text-primary mb-2">SAMPLE DEPLOYED SITE</span>
                            <h3 class="h4 fw-bold text-navy mb-2">Hello, I'm Aarav — Building Clean Web Applications</h3>
                            <p class="small text-secondary mb-3">
                                This interactive preview simulates a student PHP/HTML portfolio cleanly deployed with database connectivity, responsive styling, and HTTPS verification.
                            </p>
                            <button type="button" class="btn btn-sm btn-aits-primary rounded-pill px-3 js-mini-jump" data-sec="projects">
                                View Sample Projects
                            </button>
                        </div>

                        <div id="miniSec_projects" class="js-mini-sec d-none">
                            <h3 class="h5 fw-bold text-navy mb-3">Sample Deployed Projects</h3>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <div class="p-3 rounded-3 border bg-white">
                                        <div class="fw-bold text-navy small">Library Attendance Tracker</div>
                                        <div class="extra-small text-secondary">Built with PHP 8.2, MySQL PDO, and Bootstrap 5.</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-3 rounded-3 border bg-white">
                                        <div class="fw-bold text-navy small">Event Registration Portal</div>
                                        <div class="extra-small text-secondary">Responsive form with validation and CSV export.</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="miniSec_contact" class="js-mini-sec d-none">
                            <h3 class="h5 fw-bold text-navy mb-2">Demo Contact Endpoint</h3>
                            <p class="extra-small text-secondary mb-2">Fictional details shown for layout demonstration only:</p>
                            <div class="p-3 rounded-3 border bg-white extra-small text-navy">
                                <strong>Email:</strong> demo.aarav@example.invalid &bull; <strong>City:</strong> Pune, India
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php aits_render_sample_details_and_cta($service, [
        ['title' => 'Archive & Dependency Inspection', 'desc' => 'Review your project structure (`index.php`, `.sql`, assets, PHP extensions) for hosting compatibility.'],
        ['title' => 'Secure File Upload & Config', 'desc' => 'Deploy files to the hosting directory and bind database credentials cleanly in config files.'],
        ['title' => 'Database Schema Import', 'desc' => 'Import `.sql` tables cleanly into production MySQL without broken table references or path issues.'],
        ['title' => 'Live URL & SSL Check', 'desc' => 'Test navigation links, forms, and HTTPS redirection where SSL is supported by the hosting plan.'],
    ]); ?>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const frame = document.getElementById('demoBrowserFrame');
    document.querySelectorAll('.js-vp-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.js-vp-btn').forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            if (frame) {
                frame.style.maxWidth = (btn.getAttribute('data-vp') === 'mobile') ? '390px' : '100%';
            }
        });
    });

    const showMini = (secName) => {
        document.querySelectorAll('.js-mini-sec').forEach((el) => el.classList.add('d-none'));
        const target = document.getElementById('miniSec_' + secName);
        if (target) target.classList.remove('d-none');
    };

    document.querySelectorAll('.js-mini-nav, .js-mini-jump').forEach((btn) => {
        btn.addEventListener('click', () => showMini(btn.getAttribute('data-sec')));
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
