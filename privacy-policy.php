<?php
$isHomePage = false;
$pageTitle = 'Privacy Policy | AITS – Atharva IT Services';
$pageDescription = 'Privacy Policy for AITS – Atharva IT Services (aits.atharvacybercafe.store).';
$canonicalUrl = 'https://aits.atharvacybercafe.store/privacy-policy.php';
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
                            <li class="breadcrumb-item active" aria-current="page">Privacy Policy</li>
                        </ol>
                    </nav>

                    <h1 class="h2 fw-bold text-navy mb-2">Privacy Policy</h1>
                    <p class="text-muted small mb-4">
                        Effective Year: 2026 &bull; <?php echo aits_esc($aitsConfig['brand']['display']); ?>
                    </p>

                    <p class="text-secondary">
                        AITS – Atharva IT Services respects your privacy and is committed to handling visitor inquiries responsibly. This Privacy Policy describes how information shared with us through our website (<strong><?php echo aits_esc($aitsConfig['contact']['website']); ?></strong>) is treated.
                    </p>

                    <h2 class="h5 fw-bold text-navy mt-4 mb-2">1. Information We Collect</h2>
                    <p class="text-secondary">
                        This public informational landing page does not maintain user accounts or store personal profiles in a database. When you contact us via email, phone, or future inquiry channels, you may provide details such as your full name, email address, mobile number, and program interest.
                    </p>

                    <h2 class="h5 fw-bold text-navy mt-4 mb-2">2. How Information Is Used</h2>
                    <p class="text-secondary">
                        Information provided by prospective students or visitors is used solely to respond to internship inquiries, explain training structures, share eligibility requirements, and communicate program terms.
                    </p>

                    <h2 class="h5 fw-bold text-navy mt-4 mb-2">3. Third-Party Resources</h2>
                    <p class="text-secondary">
                        This website loads standard styling and typography libraries (such as Bootstrap and Google Fonts) from trusted content delivery networks. These providers may process standard technical request headers as part of delivering web assets.
                    </p>

                    <h2 class="h5 fw-bold text-navy mt-4 mb-2">4. Contact Us</h2>
                    <p class="text-secondary mb-4">
                        For questions regarding this Privacy Policy, please reach out to <?php echo aits_esc($aitsConfig['contact']['company']); ?> at
                        <a href="mailto:<?php echo aits_esc($aitsConfig['contact']['email']); ?>"><?php echo aits_esc($aitsConfig['contact']['email']); ?></a>.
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
