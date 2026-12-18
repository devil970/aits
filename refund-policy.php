<?php
require_once __DIR__ . '/includes/auth.php';
aits_start_session();

$currentPage     = '';
$pageTitle       = 'Refund & Cancellation Policy | AITS – Atharva IT Services';
$pageDescription = 'Transparent Refund and Cancellation terms for paid internships, digital services, domain assistance, and hosting enquiries at AITS.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/refund-policy.php';
$legalTitle      = 'Refund & Cancellation Policy';

require_once __DIR__ . '/includes/header.php';
?>

<main id="mainContent">
    <section class="aits-page-banner text-white py-5">
        <div class="container position-relative z-1">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb aits-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Refund &amp; Cancellation Policy</li>
                </ol>
            </nav>
            <h1 class="display-5 fw-bold mb-2">Refund &amp; Cancellation Policy</h1>
            <p class="lead text-white-75 mb-0">
                Clear cancellation rules, digital service refund eligibility, and processing timelines.
            </p>
        </div>
    </section>

    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <?php require __DIR__ . '/includes/legal_draft_notice.php'; ?>

                    <div class="aits-card p-4 p-md-5">
                        <h2 class="h4 fw-bold text-navy mb-3">1. Free Services &amp; Unpaid Enquiries</h2>
                        <p class="small text-secondary">
                            No cancellation fee applies to Free Internships, the public Resume Builder, or unpaid service enquiries (Hosting Enquiries, Academic Documentation Enquiries, or Digital Service reviews). You may ask to close an enquiry anytime before paying or onboarding.
                        </p>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">2. Order Cancellation Before Work Begins</h2>
                        <p class="small text-secondary">
                            If you have paid for an eligible AITS Digital Service, Academic Formatting Service, or Paid Training/Internship fee and request cancellation in writing <strong>before service execution or batch access begins</strong>, you are eligible for a full refund minus any non-recoverable payment gateway processing charges (if applicable).
                        </p>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">3. Custom Digital Work Already Started or Delivered</h2>
                        <ul class="small text-secondary lh-lg">
                            <li>Once custom technical work (such as code debugging, Excel formatting, QR/visiting card design, presentation formatting, or deployment setup) is <strong>in progress</strong>, partial refunds may be granted proportionate to uncompleted scope at AITS&rsquo;s fair assessment.</li>
                            <li>Once final digital deliverables have been completed, reviewed, and handed over, refunds generally do not apply except in cases of documented service failure or material error attributable to AITS that cannot be corrected within reasonable revisions.</li>
                        </ul>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">4. Third-Party Costs &amp; Domain Registration</h2>
                        <p class="small text-secondary">
                            Actual registrar charges for domain registrations, third-party hosting subscriptions, or external licenses purchased on a client&rsquo;s instructions are <strong>non-refundable</strong> once registered with the third-party provider, as registrars do not reverse completed domain allocations.
                        </p>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">5. Duplicate Payments &amp; Failed Transactions</h2>
                        <p class="small text-secondary">
                            If a technical glitch causes duplicate payment deduction or an amount is debited for a failed transaction that never confirmed an order, the excess verified amount will be refunded in full to the original payment source once verified against gateway/bank settlement records.
                        </p>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">6. Refund Processing Timeline</h2>
                        <p class="small text-secondary mb-0">
                            To request a cancellation or refund, email <a href="mailto:<?php echo aits_esc($aitsConfig['contact']['email']); ?>" class="text-royal fw-semibold"><?php echo aits_esc($aitsConfig['contact']['email']); ?></a> with your Order/Application Code, registered email, and payment reference. Approved refunds are typically initiated within <strong>5 to 7 working days</strong> and credited to the original payment method according to banking/UPI/gateway settlement cycles (usually 7&ndash;10 working days).
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
