<?php
require_once __DIR__ . '/includes/auth.php';
aits_start_session();

$currentPage     = '';
$pageTitle       = 'Service Disclaimer | AITS – Atharva IT Services';
$pageDescription = 'Important disclaimers regarding independent private status, internships, ATS resume estimates, shared hosting limits, and academic integrity.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/disclaimer.php';
$legalTitle      = 'Service Disclaimer';

require_once __DIR__ . '/includes/header.php';
?>

<main id="mainContent">
    <section class="aits-page-banner text-white py-5">
        <div class="container position-relative z-1">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb aits-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Disclaimer</li>
                </ol>
            </nav>
            <h1 class="display-5 fw-bold mb-2">Service Disclaimer</h1>
            <p class="lead text-white-75 mb-0">
                Clear disclosures on independence, educational scope, ATS estimates, and hosting limitations.
            </p>
        </div>
    </section>

    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <?php require __DIR__ . '/includes/legal_draft_notice.php'; ?>

                    <div class="aits-card p-4 p-md-5">
                        <h2 class="h4 fw-bold text-navy mb-3">1. Independent Private Service Provider</h2>
                        <p class="small text-secondary">
                            <strong>AITS &ndash; Atharva IT Services</strong> (a division of <strong>Atharva Cyber Cafe</strong>) is an independent private IT skill-development, academic support, and digital services provider. AITS is <strong>not</strong> affiliated with, accredited by, sponsored by, or recognized by any government ministry, UGC, AICTE, state technical board, or public/private university unless expressly documented in writing.
                        </p>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">2. No Guaranteed Employment or Placement</h2>
                        <p class="small text-secondary">
                            While our internships, training programs, project tasks, and resume tools aim to improve practical readiness, technical confidence, and portfolio skills, participation in an AITS internship or training program does <strong>not</strong> guarantee job placement, employment offers, salary packages, or interview shortlisting.
                        </p>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">3. ATS Resume Compatibility Score</h2>
                        <p class="small text-secondary">
                            The ATS Compatibility Score and keyword comparison features in the AITS Resume Builder provide an automated structural and keyword-matching estimate to help format clean resumes. They do <strong>not</strong> guarantee acceptance or shortlisting by any employer&rsquo;s proprietary Applicant Tracking System. Users are solely responsible for verifying the truthfulness and accuracy of every detail in their resume.
                        </p>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">4. Shared Hosting &amp; Uptime Limitations</h2>
                        <p class="small text-secondary">
                            AITS Shared Web Hosting plans represent AITS-managed pricing and deployment services hosted on underlying Hostinger infrastructure (activated only where permitted by Hostinger&rsquo;s applicable terms). Shared hosting involves finite server/CPU/storage limits, does <strong>not</strong> guarantee uninterrupted uptime, and may experience maintenance windows or upstream provider outages. Customers must keep independent copies/backups of their website files and databases.
                        </p>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">5. Academic Integrity &amp; Student Responsibility</h2>
                        <p class="small text-secondary mb-0">
                            AITS provides academic documentation formatting, structural templates, presentation slide design, proofreading, and learning guidance. We do <strong>not</strong> fabricate research data, invent experimental results, issue unearned certificates, or endorse plagiarism. Students remain fully responsible for conducting genuine academic work and ensuring submissions comply with their college or university&rsquo;s academic integrity policies.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
