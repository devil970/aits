<?php
require_once __DIR__ . '/includes/auth.php';
aits_start_session();

$inquiryBackendReady = false;
$inquirySuccess = '';
$inquiryError   = '';

$prefillSubject = isset($_GET['subject']) ? trim((string)$_GET['subject']) : '';
if (mb_strlen($prefillSubject) > 120) {
    $prefillSubject = mb_substr($prefillSubject, 0, 120);
}

$contactForm = [
    'full_name' => '',
    'email'     => '',
    'mobile'    => '',
    'subject'   => $prefillSubject,
    'message'   => '',
];

try {
    $pdo = aits_get_pdo();
    $inquiryBackendReady = aits_table_exists($pdo, 'contact_inquiries');

    if ($inquiryBackendReady && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!aits_verify_csrf($_POST['csrf_token'] ?? null)) {
            $inquiryError = 'Your session expired or the security token was invalid. Please try again.';
        } else {
            $contactForm['full_name'] = trim((string)($_POST['full_name'] ?? ''));
            $contactForm['email']     = strtolower(trim((string)($_POST['email'] ?? '')));
            $contactForm['mobile']    = trim((string)($_POST['mobile'] ?? ''));
            $contactForm['subject']   = trim((string)($_POST['subject'] ?? ''));
            $contactForm['message']   = trim((string)($_POST['message'] ?? ''));

            $digits = preg_replace('/\D+/', '', $contactForm['mobile']) ?? '';

            if (mb_strlen($contactForm['full_name']) < 2 || mb_strlen($contactForm['full_name']) > 120) {
                $inquiryError = 'Please enter your full name (2 to 120 characters).';
            } elseif (!filter_var($contactForm['email'], FILTER_VALIDATE_EMAIL)) {
                $inquiryError = 'Please enter a valid email address.';
            } elseif (strlen($digits) < 10 || strlen($digits) > 15) {
                $inquiryError = 'Please enter a valid 10-to-15 digit mobile number.';
            } elseif (mb_strlen($contactForm['subject']) < 3 || mb_strlen($contactForm['subject']) > 150) {
                $inquiryError = 'Please enter a subject (3 to 150 characters).';
            } elseif (mb_strlen($contactForm['message']) < 10 || mb_strlen($contactForm['message']) > 1500) {
                $inquiryError = 'Please write a message of 10 to 1500 characters.';
            } elseif (empty($_POST['accept_privacy'])) {
                $inquiryError = 'Please confirm that you agree to our Privacy Policy and Terms & Conditions.';
            } else {
                $pdo->beginTransaction();
                try {
                    $inqCode = aits_generate_prefixed_code($pdo, 'contact_inquiries', 'inquiry_code', 'INQ');
                    $ins = $pdo->prepare(
                        "INSERT INTO contact_inquiries (inquiry_code, full_name, email, mobile, subject, message, status)
                         VALUES (:code, :name, :email, :mobile, :subj, :msg, 'new')"
                    );
                    $ins->execute([
                        ':code'   => $inqCode,
                        ':name'   => $contactForm['full_name'],
                        ':email'  => $contactForm['email'],
                        ':mobile' => $contactForm['mobile'],
                        ':subj'   => $contactForm['subject'],
                        ':msg'    => $contactForm['message'],
                    ]);
                    $pdo->commit();
                } catch (Throwable $txErr) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    throw $txErr;
                }

                $_SESSION['contact_flash_success'] = "Thank you! Your inquiry ({$inqCode}) has been received. Our team will respond as soon as possible.";
                header('Location: contact.php#inquiry-form');
                exit;
            }
        }
    }
} catch (Throwable $e) {
    error_log('AITS Contact Inquiry Error: ' . $e->getMessage());
}

if (!empty($_SESSION['contact_flash_success'])) {
    $inquirySuccess = (string)$_SESSION['contact_flash_success'];
    unset($_SESSION['contact_flash_success']);
}

$currentPage     = 'contact';
$pageTitle       = 'Contact Us | AITS – Atharva IT Services';
$pageDescription = 'Contact AITS – Atharva IT Services for internship inquiries, training programs, eligibility criteria, and program terms.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/contact.php';

require_once __DIR__ . '/includes/header.php';
?>

<main id="mainContent">

    <!-- Page Header Banner -->
    <section class="aits-page-banner text-white">
        <div class="container position-relative z-1">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb aits-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Contact Us</li>
                </ol>
            </nav>
            <div class="row align-items-center gy-3">
                <div class="col-lg-8">
                    <span class="badge rounded-pill bg-white bg-opacity-10 text-white px-3 py-2 mb-3 fw-semibold">
                        <?php echo aits_esc($aitsConfig['brand']['tagline']); ?>
                    </span>
                    <h1 class="display-5 fw-bold mb-3">Contact Us</h1>
                    <p class="lead text-white-75 mb-0">
                        Have questions about our internship categories, technical training, or program eligibility? Reach out to AITS – Atharva IT Services.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row g-4 align-items-stretch">
                <!-- Company Info Card -->
                <div class="col-lg-5">
                    <div class="aits-contact-info-card h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center gap-3 mb-4">
                                <img src="<?php echo aits_esc($aitsConfig['brand']['logo_path']); ?>"
                                     alt="<?php echo aits_esc($aitsConfig['brand']['display']); ?> Logo"
                                     width="56"
                                     height="56"
                                     class="bg-white rounded-circle p-1"
                                     loading="lazy">
                                <div>
                                    <h2 class="h5 fw-bold text-white mb-1"><?php echo aits_esc($aitsConfig['contact']['company']); ?></h2>
                                    <div class="small text-info-subtle"><?php echo aits_esc($aitsConfig['brand']['tagline']); ?></div>
                                </div>
                            </div>

                            <ul class="list-unstyled aits-contact-list mb-4">
                                <li>
                                    <div class="aits-contact-icon">
                                        <i class="bi bi-globe2" aria-hidden="true"></i>
                                    </div>
                                    <div>
                                        <div class="extra-small text-white-50 text-uppercase fw-semibold">Website</div>
                                        <a href="<?php echo aits_esc($aitsConfig['contact']['website_url']); ?>" target="_blank" rel="noopener noreferrer" class="text-white text-decoration-none fw-medium">
                                            <?php echo aits_esc($aitsConfig['contact']['website']); ?>
                                        </a>
                                    </div>
                                </li>
                                <li>
                                    <div class="aits-contact-icon">
                                        <i class="bi bi-envelope-fill" aria-hidden="true"></i>
                                    </div>
                                    <div>
                                        <div class="extra-small text-white-50 text-uppercase fw-semibold">Email</div>
                                        <a href="mailto:<?php echo aits_esc($aitsConfig['contact']['email']); ?>" class="text-white text-decoration-none fw-medium">
                                            <?php echo aits_esc($aitsConfig['contact']['email']); ?>
                                        </a>
                                    </div>
                                </li>
                                <li>
                                    <div class="aits-contact-icon">
                                        <i class="bi bi-telephone-fill" aria-hidden="true"></i>
                                    </div>
                                    <div>
                                        <div class="extra-small text-white-50 text-uppercase fw-semibold">Phone</div>
                                        <a href="tel:<?php echo aits_esc(preg_replace('/[^+\d]/', '', $aitsConfig['contact']['phone'])); ?>" class="text-white text-decoration-none fw-medium">
                                            <?php echo aits_esc($aitsConfig['contact']['phone']); ?>
                                        </a>
                                    </div>
                                </li>
                                <li>
                                    <div class="aits-contact-icon">
                                        <i class="bi bi-geo-alt-fill" aria-hidden="true"></i>
                                    </div>
                                    <div>
                                        <div class="extra-small text-white-50 text-uppercase fw-semibold">Location &amp; Mode</div>
                                        <span class="text-white fw-medium"><?php echo aits_esc($aitsConfig['contact']['location']); ?></span>
                                    </div>
                                </li>
                                <li>
                                    <div class="aits-contact-icon">
                                        <i class="bi bi-clock-fill" aria-hidden="true"></i>
                                    </div>
                                    <div>
                                        <div class="extra-small text-white-50 text-uppercase fw-semibold">Support Hours</div>
                                        <span class="text-white fw-medium"><?php echo aits_esc($aitsConfig['contact']['hours']); ?></span>
                                    </div>
                                </li>
                            </ul>
                        </div>

                        <div class="p-3 rounded-3 bg-white bg-opacity-10 small text-white-75">
                            <i class="bi bi-info-circle me-2 text-info" aria-hidden="true"></i>
                            Free and paid internship details, eligibility criteria, and program terms are shared transparently upon inquiry.
                        </div>
                    </div>
                </div>

                <!-- Frontend-Ready Contact Form -->
                <div class="col-lg-7">
                    <div class="aits-card h-100 p-4 p-md-5" id="inquiry-form">
                        <h2 class="h4 fw-bold text-navy mb-1">Send Us an Inquiry</h2>
                        <p class="text-secondary small mb-4">
                            <?php echo $inquiryBackendReady
                                ? 'Fill in your details below and our support team will get back to you as soon as possible.'
                                : 'Complete the fields below to validate your inquiry and prepare your message.'; ?>
                        </p>

                        <?php if ($inquirySuccess !== ''): ?>
                            <div class="alert alert-success rounded-3 mb-4" role="status">
                                <i class="bi bi-check-circle-fill me-2" aria-hidden="true"></i>
                                <?php echo aits_esc($inquirySuccess); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($inquiryError !== ''): ?>
                            <div class="alert alert-danger rounded-3 mb-4" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>
                                <?php echo aits_esc($inquiryError); ?>
                            </div>
                        <?php endif; ?>

                        <form id="aitsContactForm"
                              method="POST"
                              action="contact.php#inquiry-form"
                              class="needs-validation"
                              novalidate
                              data-backend-enabled="<?php echo $inquiryBackendReady ? '1' : '0'; ?>"
                              data-contact-email="<?php echo aits_esc($aitsConfig['contact']['email']); ?>">
                            <?php if ($inquiryBackendReady) { echo aits_csrf_field(); } ?>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="fullName" class="form-label fw-semibold text-navy small">
                                        Full Name <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           class="form-control aits-input"
                                           id="fullName"
                                           name="full_name"
                                           value="<?php echo aits_esc($contactForm['full_name']); ?>"
                                           placeholder="Enter your full name"
                                           minlength="2"
                                           maxlength="100"
                                           required>
                                    <div class="invalid-feedback">Please enter your full name (at least 2 characters).</div>
                                </div>

                                <div class="col-md-6">
                                    <label for="emailAddress" class="form-label fw-semibold text-navy small">
                                        Email <span class="text-danger">*</span>
                                    </label>
                                    <input type="email"
                                           class="form-control aits-input"
                                           id="emailAddress"
                                           name="email"
                                           value="<?php echo aits_esc($contactForm['email']); ?>"
                                           placeholder="you@example.com"
                                           required>
                                    <div class="invalid-feedback">Please enter a valid email address.</div>
                                </div>

                                <div class="col-md-6">
                                    <label for="mobileNumber" class="form-label fw-semibold text-navy small">
                                        Mobile Number <span class="text-danger">*</span>
                                    </label>
                                    <input type="tel"
                                           class="form-control aits-input"
                                           id="mobileNumber"
                                           name="mobile"
                                           value="<?php echo aits_esc($contactForm['mobile']); ?>"
                                           placeholder="e.g. +91 98765 43210"
                                           pattern="^[+]?[0-9\s\-]{10,16}$"
                                           required>
                                    <div class="invalid-feedback">Please enter a valid 10-to-15 digit mobile number.</div>
                                </div>

                                <div class="col-md-6">
                                    <label for="contactSubject" class="form-label fw-semibold text-navy small">
                                        Subject <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           class="form-control aits-input"
                                           id="contactSubject"
                                           name="subject"
                                           value="<?php echo aits_esc($contactForm['subject']); ?>"
                                           placeholder="e.g. Web Development Internship"
                                           minlength="3"
                                           maxlength="120"
                                           required>
                                    <div class="invalid-feedback">Please enter a subject (at least 3 characters).</div>
                                </div>

                                <div class="col-12">
                                    <label for="contactMessage" class="form-label fw-semibold text-navy small">
                                        Message <span class="text-danger">*</span>
                                    </label>
                                    <textarea class="form-control aits-input"
                                              id="contactMessage"
                                              name="message"
                                              rows="5"
                                              placeholder="Mention your educational background, preferred internship or training track, and any questions..."
                                              minlength="10"
                                              maxlength="1500"
                                              required><?php echo aits_esc($contactForm['message']); ?></textarea>
                                    <div class="invalid-feedback">Please write a message of at least 10 characters.</div>
                                </div>

                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="contactAcceptPrivacy" name="accept_privacy" value="1" required>
                                        <label class="form-check-label extra-small text-secondary" for="contactAcceptPrivacy">
                                            I agree to AITS processing my inquiry details solely to respond to this message in accordance with the
                                            <a href="privacy-policy.php" target="_blank" rel="noopener noreferrer" class="text-royal fw-semibold">Privacy Policy</a> and
                                            <a href="terms-and-conditions.php" target="_blank" rel="noopener noreferrer" class="text-royal fw-semibold">Terms &amp; Conditions</a>. <span class="text-danger">*</span>
                                        </label>
                                        <div class="invalid-feedback">Please confirm our Privacy Policy notice before sending.</div>
                                    </div>
                                </div>

                                <div class="col-12 mt-3">
                                    <button type="submit" class="btn btn-aits-primary btn-lg px-5 py-3 rounded-pill fw-semibold">
                                        <?php if ($inquiryBackendReady): ?>
                                            Send Inquiry <i class="bi bi-send-fill ms-2" aria-hidden="true"></i>
                                        <?php else: ?>
                                            Validate &amp; Preview Inquiry <i class="bi bi-check2-circle ms-2" aria-hidden="true"></i>
                                        <?php endif; ?>
                                    </button>
                                </div>
                            </div>

                            <!-- Honest Frontend-Only Notice Container -->
                            <div id="contactFormStatus" class="mt-4 d-none" role="status" aria-live="polite"></div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
