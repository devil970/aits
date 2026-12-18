<?php
$isHomePage = false;
$pageTitle = 'Terms and Conditions | AITS – Atharva IT Services';
$pageDescription = 'Terms and Conditions for AITS – Atharva IT Services (aits.atharvacybercafe.store).';
$canonicalUrl = 'https://aits.atharvacybercafe.store/terms-and-conditions.php';
require_once __DIR__ . '/includes/header.php';
?>

<main id="mainContent" class="aits-section aits-bg-soft">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <article class="aits-card p-4 p-md-5">
                    <nav aria-label="breadcrumb" class="mb-3">
                        <ol class="breadcrumb small mb-0">
                            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Terms and Conditions</li>
                        </ol>
                    </nav>

                    <h1 class="h2 fw-bold text-navy mb-2">Terms and Conditions</h1>
                    <p class="text-muted small mb-4">
                        Effective Year: 2026 &bull; <?php echo aits_esc($aitsConfig['brand']['display']); ?>
                    </p>

                    <p class="text-secondary">
                        Welcome to <strong><?php echo aits_esc($aitsConfig['brand']['display']); ?></strong> (<?php echo aits_esc($aitsConfig['contact']['website']); ?>). By accessing this website, you agree to the following general terms governing informational content and program inquiries.
                    </p>

                    <h2 class="h5 fw-bold text-navy mt-4 mb-2">1. Informational Purpose</h2>
                    <p class="text-secondary">
                        This website provides an overview of internship tracks, training areas, and practical learning opportunities offered by AITS – Atharva IT Services. Specific schedules, seat availability, eligibility criteria, and applicable program fees (for paid tracks) are communicated separately in official program terms.
                    </p>

                    <h2 class="h5 fw-bold text-navy mt-4 mb-2">2. Free and Paid Internships</h2>
                    <p class="text-secondary">
                        Free internship tracks are subject to eligibility and selection as per program terms. Paid internship tracks include structured training, guided project activities, and technical support with clearly displayed fees and terms prior to enrollment.
                    </p>

                    <h2 class="h5 fw-bold text-navy mt-4 mb-2">3. Certificates &amp; Program Outcomes</h2>
                    <p class="text-secondary">
                        Completion certificates are awarded by AITS – Atharva IT Services only for eligible programs upon successful completion of assigned tasks and program requirements. Participation in an internship or training program develops practical skills and does not constitute a guarantee of employment.
                    </p>

                    <h2 class="h5 fw-bold text-navy mt-4 mb-2">4. Intellectual Property</h2>
                    <p class="text-secondary mb-4">
                        The AITS name, logo, branding, and website content belong to AITS – Atharva IT Services and may not be reproduced without prior permission.
                    </p>

                    <a href="index.php" class="btn btn-aits-primary rounded-pill px-4">
                        <i class="bi bi-arrow-left me-2" aria-hidden="true"></i>Back to Home
                    </a>
                </article>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
