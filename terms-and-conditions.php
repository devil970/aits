<?php
require_once __DIR__ . '/includes/auth.php';
aits_start_session();

$currentPage     = '';
$pageTitle       = 'Terms and Conditions | AITS – Atharva IT Services';
$pageDescription = 'Terms and Conditions governing student accounts, internships, resume tools, hosting enquiries, and digital services on AITS.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/terms-and-conditions.php';
$legalTitle      = 'Terms and Conditions';

require_once __DIR__ . '/includes/header.php';
?>

<main id="mainContent">
    <section class="aits-page-banner text-white py-5">
        <div class="container position-relative z-1">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb aits-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Terms and Conditions</li>
                </ol>
            </nav>
            <h1 class="display-5 fw-bold mb-2">Terms &amp; Conditions</h1>
            <p class="lead text-white-75 mb-0">
                Fair, transparent terms governing AITS &ndash; Atharva IT Services (Atharva Cyber Cafe).
            </p>
        </div>
    </section>

    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <?php require __DIR__ . '/includes/legal_draft_notice.php'; ?>

                    <div class="aits-card p-4 p-md-5">
                        <h2 class="h4 fw-bold text-navy mb-3">1. Eligibility &amp; Acceptance</h2>
                        <p class="small text-secondary">
                            By accessing <code>aits.atharvacybercafe.store</code>, creating a student account, or submitting an order/enquiry to <strong>AITS &ndash; Atharva IT Services</strong> (operated under <strong>Atharva Cyber Cafe</strong>), you confirm that you are at least 18 years old (or using the platform with parental/guardian supervision if between 13 and 17 years old) and agree to these Terms alongside our <a href="privacy-policy.php" class="text-royal fw-semibold">Privacy Policy</a> and <a href="acceptable-use-policy.php" class="text-royal fw-semibold">Acceptable Use Policy</a>.
                        </p>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">2. Student Accounts &amp; Responsibilities</h2>
                        <p class="small text-secondary">
                            You are responsible for supplying accurate registration information, keeping your password confidential, and reporting suspected unauthorized access promptly. Sharing accounts, impersonating other students, or attempting to access another user&rsquo;s documents is strictly prohibited.
                        </p>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">3. Internships, Training &amp; Certificates</h2>
                        <p class="small text-secondary">
                            AITS offers practical skill-building internships (Free or Paid where configured), technical training, and project guidance. Selection, participation requirements, fees (for paid tracks), and completion criteria are disclosed clearly before enrollment. Offer letters and completion certificates are issued <strong>solely after verified eligibility and genuine completion</strong>. We do not issue fabricated credentials.
                        </p>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">4. Service Enquiries, Quotations &amp; Payments</h2>
                        <ul class="small text-secondary lh-lg">
                            <li>Submitting an Academic Documentation enquiry, Shared Web Hosting enquiry, or Digital Service order initiates a manual review and quotation; it does not automatically confirm activation, delivery, or payment.</li>
                            <li>Displayed rates (e.g., &ldquo;Starting from&rdquo; ranges) are indicative AITS service charges. Third-party registrar fees (such as domain registration charges) and external hosting/plugin costs are separate unless expressly itemized in writing.</li>
                            <li>Where online payment links/gateways are provided, orders are marked paid only after verified server-side gateway confirmation.</li>
                        </ul>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">5. Service Delivery Timelines</h2>
                        <p class="small text-secondary">
                            Estimated turnaround timelines for formatting, presentations, code debugging, Excel formatting, QR cards, or deployment assistance depend on requirement clarity, file quality, and prompt client feedback, and are communicated clearly during order review.
                        </p>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">6. Intellectual Property</h2>
                        <p class="small text-secondary">
                            Students and clients retain ownership of their personal data, resume content, original source code, and academic research materials provided to AITS. Website layout, AITS branding, logos, course material, and resume/certificate system templates belong to AITS &ndash; Atharva IT Services / Atharva Cyber Cafe and may not be resold or misrepresented without consent.
                        </p>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">7. Fair Allocation of Responsibility &amp; Liability</h2>
                        <p class="small text-secondary">
                            AITS performs services with reasonable skill and diligence. However, third-party hosting providers, payment networks, internet service providers, academic examiners, and external employers operate independently beyond our control. To the extent permitted by applicable Indian law, our total direct contractual liability for any disputed paid service shall not exceed the service fee actually paid by you to AITS for that specific order, except where Indian statutory law prohibits such limitation (such as wilful misconduct or consumer rights that cannot be waived).
                        </p>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">8. Suspension &amp; Termination</h2>
                        <p class="small text-secondary">
                            AITS reserves the right to suspend or restrict accounts or services involved in policy breaches, abusive uploads, malicious scripts, phishing, unpaid overdue renewals, or unlawful activity under Indian law, with notice where reasonably appropriate.
                        </p>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">9. Governing Law &amp; Dispute Resolution</h2>
                        <p class="small text-secondary mb-0">
                            These Terms shall be governed by and construed in accordance with the laws of India. Both parties agree to attempt amicable resolution first through written support at <a href="mailto:<?php echo aits_esc($aitsConfig['contact']['email']); ?>" class="text-royal fw-semibold"><?php echo aits_esc($aitsConfig['contact']['email']); ?></a>, failing which disputes shall be subject to competent courts in India.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
