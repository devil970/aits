<?php
require_once __DIR__ . '/includes/auth.php';
aits_start_session();

$currentPage     = '';
$pageTitle       = 'Privacy Policy | AITS – Atharva IT Services';
$pageDescription = 'Privacy Policy explaining how AITS – Atharva IT Services collects, processes, protects, and deletes personal data under Indian law.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/privacy-policy.php';
$legalTitle      = 'Privacy Policy';

require_once __DIR__ . '/includes/header.php';
?>

<main id="mainContent">
    <section class="aits-page-banner text-white py-5">
        <div class="container position-relative z-1">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb aits-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Privacy Policy</li>
                </ol>
            </nav>
            <h1 class="display-5 fw-bold mb-2">Privacy Policy</h1>
            <p class="lead text-white-75 mb-0">
                How AITS &ndash; Atharva IT Services (operated under Atharva Cyber Cafe) handles your personal data transparently.
            </p>
        </div>
    </section>

    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <?php require __DIR__ . '/includes/legal_draft_notice.php'; ?>

                    <div class="aits-card p-4 p-md-5">
                        <h2 class="h4 fw-bold text-navy mb-3">1. Platform Identity &amp; Scope</h2>
                        <p class="text-secondary small">
                            This Privacy Policy describes how <strong>AITS &ndash; Atharva IT Services</strong> (Main Business: <strong>Atharva Cyber Cafe</strong>, operating at <code>aits.atharvacybercafe.store</code>) collects, uses, stores, protects, and disposes of personal data provided by students, service customers, and website visitors in India.
                        </p>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">2. Personal Information We Collect</h2>
                        <ul class="small text-secondary lh-lg">
                            <li><strong>Student Account Data:</strong> Full name, email address, Indian mobile number, date of birth, optional gender, college/institute name, university name, course, academic year, specialization, generated Student ID (e.g., <code>AITS20260001</code>), and securely hashed passwords (Argon2id/bcrypt).</li>
                            <li><strong>Resume &amp; Document Upload Data:</strong> Text, education, skills, experience, optional profile photo, and resume details entered or saved by logged-in students, or uploaded temporarily for extraction in the Resume Builder.</li>
                            <li><strong>Service &amp; Enquiry Records:</strong> Internship applications, academic documentation enquiries, Shared Web Hosting enquiries, IT &amp; Digital Service orders (including uploaded requirement files), and Contact Us messages.</li>
                            <li><strong>Payment &amp; Billing References:</strong> When paid services are transacted, only transaction reference IDs, status, invoice amounts, and order records are retained. AITS does <strong>not</strong> collect or store payment card numbers, CVV codes, internet banking passwords, or UPI PINs.</li>
                            <li><strong>Security &amp; Technical Metadata:</strong> IP addresses, user-agent headers, timestamps, login rate-limit counters, and audit logs strictly for protecting accounts against brute-force abuse and unauthorized access.</li>
                        </ul>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">3. Purpose &amp; Legal Basis of Processing</h2>
                        <ul class="small text-secondary lh-lg">
                            <li>Creating and authenticating student accounts, verifying email addresses, and securing sessions.</li>
                            <li>Managing internship/training applications, enrollments, project tasks, offer letters, and genuine completion certificates with QR verification.</li>
                            <li>Preparing customer-requested resumes, academic formatting, hosting reviews, or IT/digital service orders.</li>
                            <li>Sending strictly transactional email notifications (registration, password resets, offer letters, order status) and, <strong>only where you opt in separately</strong>, optional program/workshop updates.</li>
                            <li>Preventing fraud, malware uploads, CSRF/XSS abuse, and maintaining server/database integrity.</li>
                        </ul>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">4. Resume &amp; Uploaded Document Retention</h2>
                        <p class="small text-secondary">
                            Documents uploaded to the Resume Builder for auto-fill extraction are validated server-side, written under randomized filenames inside access-restricted non-public storage, never exposed via public URLs, and automatically deleted after parsing (or purged automatically within 15 minutes). Guest resume drafts exist only in your active session/browser unless a registered student chooses to save a profile to their account. Files attached to Digital Service orders remain in protected non-public storage accessible only to authorized administrators for order fulfillment.
                        </p>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">5. Data Sharing &amp; Third-Party Infrastructure</h2>
                        <p class="small text-secondary">
                            We do <strong>not</strong> sell or rent personal information to third-party advertisers. Operational data is processed on our Hostinger hosting infrastructure, transmitted via configured Hostinger mail services (<code><?php echo aits_esc($aitsConfig['contact']['email']); ?></code>), and, where optional paid third-party services (such as domain registration or payment gateways) are initiated by you, processed solely as needed to fulfill your request.
                        </p>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">6. Security Safeguards</h2>
                        <p class="small text-secondary">
                            AITS implements industry-standard protections including parameterized PDO database queries, Argon2id/bcrypt password hashing, optional administrator TOTP two-factor authentication, CSRF tokens, login rate limiting, AES-256-GCM encryption for system secrets/backups, HTTP security headers, and protected directory rules. However, no internet transmission or shared-hosting environment is 100% immune to risk; users must safeguard their own passwords.
                        </p>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">7. Your Rights, Consent Withdrawal &amp; Account Deletion</h2>
                        <p class="small text-secondary">
                            Under India&rsquo;s DPDP Act principles and applicable rules, registered students may review or correct profile fields, withdraw optional promotional email consent anytime from <a href="student-dashboard.php?tab=profile" class="text-royal fw-semibold">My Profile</a>, revoke all active device sessions, or submit a formal account &amp; data deletion request as explained on our <a href="data-deletion.php" class="text-royal fw-semibold">Data Deletion Policy</a> page.
                        </p>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">8. Grievance &amp; Privacy Contact</h2>
                        <p class="small text-secondary mb-0">
                            For privacy questions, data correction, or grievance redressal relating to AITS &ndash; Atharva IT Services / Atharva Cyber Cafe, contact:<br>
                            <strong>Email:</strong> <a href="mailto:<?php echo aits_esc($aitsConfig['contact']['email']); ?>" class="text-royal fw-semibold"><?php echo aits_esc($aitsConfig['contact']['email']); ?></a><br>
                            <strong>Phone / Support:</strong> <?php echo aits_esc($aitsConfig['contact']['phone']); ?> (<?php echo aits_esc($aitsConfig['contact']['hours']); ?>)<br>
                            <strong>Operating Location:</strong> <?php echo aits_esc($aitsConfig['contact']['location']); ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
