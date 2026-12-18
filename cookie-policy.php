<?php
require_once __DIR__ . '/includes/auth.php';
aits_start_session();

$currentPage     = '';
$pageTitle       = 'Cookie Policy | AITS – Atharva IT Services';
$pageDescription = 'Information on strictly necessary session cookies, security tokens, and consent banner preferences used on AITS.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/cookie-policy.php';
$legalTitle      = 'Cookie Policy';

require_once __DIR__ . '/includes/header.php';
?>

<main id="mainContent">
    <section class="aits-page-banner text-white py-5">
        <div class="container position-relative z-1">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb aits-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Cookie Policy</li>
                </ol>
            </nav>
            <h1 class="display-5 fw-bold mb-2">Cookie Policy</h1>
            <p class="lead text-white-75 mb-0">
                Minimal, security-first cookies used on AITS &ndash; Atharva IT Services.
            </p>
        </div>
    </section>

    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <?php require __DIR__ . '/includes/legal_draft_notice.php'; ?>

                    <div class="aits-card p-4 p-md-5">
                        <h2 class="h4 fw-bold text-navy mb-3">1. Essential Session &amp; Security Cookies</h2>
                        <p class="small text-secondary">
                            AITS uses strictly necessary first-party session cookies (named <code>AITS_SESSID</code>) configured with <code>HttpOnly</code>, <code>SameSite=Lax</code>, and <code>Secure</code> (over HTTPS) attributes. These cookies are essential to:
                        </p>
                        <ul class="small text-secondary lh-lg">
                            <li>Keep authenticated students and administrators signed in across protected pages.</li>
                            <li>Store CSRF protection tokens to prevent cross-site request forgery attacks.</li>
                            <li>Maintain temporary step-up authentication state during administrator two-factor verification.</li>
                        </ul>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">2. Local Preference Storage</h2>
                        <p class="small text-secondary">
                            When you dismiss our Cookie Notice banner or use client-side helpers inside the Resume Builder, your browser stores lightweight preference keys locally so you are not repeatedly prompted on every page load.
                        </p>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">3. Analytics &amp; Advertising Cookies</h2>
                        <p class="small text-secondary">
                            AITS does <strong>not</strong> place third-party advertising cookies, behavioral retargeting pixels, or cross-site tracking scripts on this website. If optional analytics are introduced in future updates, this Cookie Policy will be updated and non-essential consent controls will be enabled before activation.
                        </p>

                        <h2 class="h4 fw-bold text-navy mt-4 mb-3">4. Managing Cookies in Your Browser</h2>
                        <p class="small text-secondary mb-0">
                            You may inspect, block, or delete cookies anytime through your browser privacy settings. Please note that disabling strictly necessary cookies will prevent login, CSRF-protected form submissions, and dashboard access from functioning properly.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
