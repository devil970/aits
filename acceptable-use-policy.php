<?php
require_once __DIR__ . '/includes/auth.php';
aits_start_session();

$currentPage     = '';
$pageTitle       = 'Acceptable Use Policy | AITS – Atharva IT Services';
$pageDescription = 'Acceptable Use Policy prohibiting illegal activity, malware, phishing, copyright abuse, and hosting misuse on AITS services.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/acceptable-use-policy.php';
$legalTitle      = 'Acceptable Use Policy';

require_once __DIR__ . '/includes/header.php';
?>

<main id="mainContent">
    <section class="aits-page-banner text-white py-5">
        <div class="container position-relative z-1">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb aits-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Acceptable Use Policy</li>
                </ol>
            </nav>
            <h1 class="display-5 fw-bold mb-2">Acceptable Use Policy</h1>
            <p class="lead text-white-75 mb-0">
                Rules protecting website integrity, shared hosting stability, and lawful student services.
            </p>
        </div>
    </section>

    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <?php require __DIR__ . '/includes/legal_draft_notice.php'; ?>

                    <div class="aits-card p-4 p-md-5">
                        <h2 class="h4 fw-bold text-navy mb-3">1. Prohibited Activities</h2>
                        <p class="small text-secondary">
                            Users, students, and hosting/digital-service clients must <strong>not</strong> use any AITS website feature, email tool, upload endpoint, or hosted space to:
                        </p>
                        <ul class="small text-secondary lh-lg">
                            <li>Conduct or promote illegal activity under the Information Technology Act, 2000, Bharatiya Nyaya Sanhita, or any other applicable Indian law.</li>
                            <li>Upload or distribute malware, ransomware, trojans, web shells, double-extension disguised PHP/script payloads, or harmful files.</li>
                            <li>Host phishing pages, credential-harvesting forms, deceptive clones, Ponzi/fraud schemes, or unsolicited bulk spam email campaigns.</li>
                            <li>Infringe third-party copyrights, trademarks, software licenses, or academic integrity standards.</li>
                            <li>Attempt unauthorized scanning, brute-force password attacks, SQL injection, XSS injection, IDOR probing, or privilege escalation against AITS or other hosted accounts.</li>
                            <li>Abuse shared hosting resources (such as cryptocurrency mining, proxy relays, denial-of-service tools, or excessive background processes).</li>
                        </ul>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">2. Upload &amp; Resource Enforcement</h2>
                        <p class="small text-secondary">
                            AITS enforces server-side file type, MIME, and binary header validation on resume and attachment uploads, rate-limits authentication endpoints, and logs suspicious activity. Accounts or websites violating this policy may be temporarily suspended or terminated without prior warning where immediate threat mitigation is required.
                        </p>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">3. Reporting Abuse</h2>
                        <p class="small text-secondary mb-0">
                            To report suspected misuse, phishing, security vulnerabilities, or copyright concerns on AITS services, email <a href="mailto:<?php echo aits_esc($aitsConfig['contact']['email']); ?>" class="text-royal fw-semibold"><?php echo aits_esc($aitsConfig['contact']['email']); ?></a> immediately.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
