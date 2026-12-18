<?php
require_once __DIR__ . '/includes/auth.php';
aits_start_session();

$currentPage     = '';
$pageTitle       = 'Data Deletion Policy | AITS – Atharva IT Services';
$pageDescription = 'How to request access, correction, consent withdrawal, or permanent account and personal data deletion on AITS.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/data-deletion.php';
$legalTitle      = 'Data & Account Deletion Policy';

require_once __DIR__ . '/includes/header.php';
?>

<main id="mainContent">
    <section class="aits-page-banner text-white py-5">
        <div class="container position-relative z-1">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb aits-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Data Deletion</li>
                </ol>
            </nav>
            <h1 class="display-5 fw-bold mb-2">Account &amp; Data Deletion</h1>
            <p class="lead text-white-75 mb-0">
                Your rights to withdraw consent, correct records, or request deletion of your AITS student data.
            </p>
        </div>
    </section>

    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <?php require __DIR__ . '/includes/legal_draft_notice.php'; ?>

                    <div class="aits-card p-4 p-md-5">
                        <h2 class="h4 fw-bold text-navy mb-3">1. Self-Service Deletion Request (Registered Students)</h2>
                        <p class="small text-secondary">
                            Signed-in students can trigger an account &amp; personal data deletion request directly inside the Student Portal:
                        </p>
                        <ol class="small text-secondary lh-lg">
                            <li>Sign in at <a href="student-login.php" class="text-royal fw-semibold">Student Login</a>.</li>
                            <li>Open <a href="student-dashboard.php?tab=profile" class="text-royal fw-semibold">Student Dashboard &rarr; My Profile</a>.</li>
                            <li>Scroll to <strong>Session Security &amp; Account Deletion</strong>, optionally enter a reason, confirm the checkbox, and click <strong>Submit Deletion Request</strong>.</li>
                        </ol>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">2. Email Deletion Request (For Enquiries, Guest Files &amp; Assisted Accounts)</h2>
                        <p class="small text-secondary">
                            If you submitted a Contact Us, Academic Services, Hosting, or Digital Services enquiry as a guest (or can no longer access your student login), email <a href="mailto:<?php echo aits_esc($aitsConfig['contact']['email']); ?>" class="text-royal fw-semibold"><?php echo aits_esc($aitsConfig['contact']['email']); ?></a> from your registered email address with the subject <code>Data Deletion Request</code> along with your Student ID or Enquiry Code for identity verification.
                        </p>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">3. What Happens After Verification</h2>
                        <ul class="small text-secondary lh-lg">
                            <li><strong>Profile &amp; Saved Resumes:</strong> Personal contact details (name, email, mobile, DOB, saved resume profiles) are permanently deleted or anonymized, and all active login sessions are immediately invalidated.</li>
                            <li><strong>Temporary Resume Uploads:</strong> Files uploaded into the Resume Builder for auto-fill extraction are already purged automatically upon processing or within 15 minutes.</li>
                            <li><strong>Lawful Retention Exceptions:</strong> Transaction references required for accounting/tax compliance under Indian law, security audit trails (without plaintext secrets), and verification integrity entries for previously issued certificates may be retained only to the extent strictly necessary for legal compliance or fraud prevention.</li>
                        </ul>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">4. Processing Timeline &amp; Withdrawing Optional Consent</h2>
                        <p class="small text-secondary mb-0">
                            Verified deletion requests are reviewed and fulfilled within <strong>7 to 15 working days</strong>. If you only wish to stop promotional/workshop emails without closing your student account, toggle off optional marketing updates anytime in <a href="student-dashboard.php?tab=profile" class="text-royal fw-semibold">My Profile</a>.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
