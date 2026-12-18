<?php
require_once __DIR__ . '/includes/auth.php';
aits_start_session();

if (aits_is_student_logged_in()) {
    header('Location: student-dashboard.php');
    exit;
}

$identifierValue = '';
$errorMsg        = '';
$successNotice   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!aits_verify_csrf($_POST['csrf_token'] ?? null)) {
        $errorMsg = 'Your session expired or the security token was invalid. Please refresh and try again.';
    } else {
        $identifierValue = trim((string)($_POST['email'] ?? ''));

        $isEmail = filter_var($identifierValue, FILTER_VALIDATE_EMAIL) !== false;
        $normalizedMobile = $isEmail ? null : aits_normalize_indian_mobile($identifierValue);

        if (!$isEmail && $normalizedMobile === null) {
            $errorMsg = 'Please enter a valid registered email address or 10-digit mobile number.';
        } else {
            try {
                $pdo = aits_get_pdo();
                aits_ensure_security_tables($pdo);

                $rl = aits_check_rate_limit($pdo, 'student_forgot_password', $identifierValue, 5);
                if (!empty($rl['blocked'])) {
                    $errorMsg = 'Too many password reset requests. Please try again in ' . (int)$rl['retry_minutes'] . ' minute(s).';
                } elseif (!aits_table_exists($pdo, 'student_password_resets')) {
                    error_log('AITS Forgot Password Error: student_password_resets table missing.');
                    $errorMsg = 'Password reset service is not yet initialized.';
                } else {
                    aits_record_rate_limit_failure($pdo, 'student_forgot_password', $identifierValue, 5, 15);
                    if ($isEmail) {
                        $stmt = $pdo->prepare('SELECT id, student_id, full_name, email, account_status FROM students WHERE email = :email LIMIT 1');
                        $stmt->execute([':email' => strtolower($identifierValue)]);
                    } else {
                        $stmt = $pdo->prepare('SELECT id, student_id, full_name, email, account_status FROM students WHERE mobile = :mobile LIMIT 1');
                        $stmt->execute([':mobile' => $normalizedMobile]);
                    }
                    $student = $stmt->fetch();

                    if ($student && $student['account_status'] === 'active') {
                        $rawToken = aits_issue_password_reset_token($pdo, 'student_password_resets', 'student_id_fk', (int)$student['id']);
                        if ($rawToken !== null) {
                            $resetUrl = aits_base_url() . '/reset-password.php?token=' . urlencode($rawToken);
                            $sent = aits_send_password_reset_email(
                                (string)$student['email'],
                                (string)$student['full_name'],
                                $resetUrl,
                                'Student'
                            );
                            if (!$sent) {
                                error_log('AITS Student Password Reset mail delivery failed for student ID #' . (int)$student['id']);
                            }
                            aits_log_security_event($pdo, 'student_password_reset_requested', 'student', (string)$student['student_id'], 'success', (string)$student['email'], 'Password reset link issued');
                        }
                    }

                    $successNotice = 'If an active student account matches those details, a password reset link has been sent to the registered email address. Please check your inbox and spam folder (valid for 30 minutes).';
                    $identifierValue = '';
                }
            } catch (Throwable $e) {
                error_log('AITS Forgot Password Error: ' . $e->getMessage());
                $errorMsg = 'Unable to process password reset request right now. Please try again later.';
            }
        }
    }
}

$currentPage     = 'student-login';
$pageTitle       = 'Forgot Password | AITS – Atharva IT Services';
$pageDescription = 'Request a secure password reset link for your AITS student account.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/forgot-password.php';

require_once __DIR__ . '/includes/header.php';
?>

<main id="mainContent">

    <!-- Page Header Banner -->
    <section class="aits-page-banner text-white py-5">
        <div class="container position-relative z-1">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb aits-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item"><a href="student-login.php">Student Login</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Forgot Password</li>
                </ol>
            </nav>
            <div class="row justify-content-center text-center">
                <div class="col-lg-8">
                    <span class="badge rounded-pill bg-white bg-opacity-10 text-white px-3 py-2 mb-3 fw-semibold">
                        <?php echo aits_esc($aitsConfig['brand']['tagline']); ?>
                    </span>
                    <h1 class="display-5 fw-bold mb-2">Forgot Your Password?</h1>
                    <p class="lead text-white-75 mb-0">
                        Enter your registered email address or mobile number to receive a password reset link.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Forgot Password Form -->
    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-6 col-xl-5">
                    <div class="aits-card aits-auth-card p-4 p-md-5">

                        <?php if ($successNotice !== ''): ?>
                            <div class="alert alert-success rounded-3 mb-4" role="status">
                                <i class="bi bi-envelope-check-fill me-2" aria-hidden="true"></i>
                                <?php echo aits_esc($successNotice); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($errorMsg !== ''): ?>
                            <div class="alert alert-danger rounded-3 mb-4" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>
                                <?php echo aits_esc($errorMsg); ?>
                            </div>
                        <?php endif; ?>

                        <form id="forgotPasswordForm" method="POST" action="forgot-password.php" class="needs-validation" novalidate>
                            <?php echo aits_csrf_field(); ?>

                            <div class="mb-4">
                                <label for="forgotEmail" class="form-label fw-semibold text-navy small">
                                    Registered Email or Mobile Number <span class="text-danger">*</span>
                                </label>
                                <input type="text"
                                       class="form-control aits-input"
                                       id="forgotEmail"
                                       name="email"
                                       value="<?php echo aits_esc($identifierValue); ?>"
                                       placeholder="student@example.com or 10-digit mobile"
                                       autocomplete="username"
                                       required>
                                <div class="invalid-feedback">Please enter your registered email address or 10-digit mobile number.</div>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-aits-primary btn-lg py-3 rounded-pill fw-semibold">
                                    Send Reset Link <i class="bi bi-send-fill ms-2" aria-hidden="true"></i>
                                </button>
                            </div>
                        </form>

                        <div class="text-center mt-4 pt-3 border-top">
                            <p class="small text-secondary mb-1">
                                Remembered your password?
                                <a href="student-login.php" class="fw-bold text-royal text-decoration-none">Back to Login</a>
                            </p>
                            <p class="extra-small text-muted mb-0">
                                Still need help? Contact us at
                                <a href="mailto:<?php echo aits_esc($aitsConfig['contact']['email']); ?>" class="text-royal text-decoration-none">
                                    <?php echo aits_esc($aitsConfig['contact']['email']); ?>
                                </a>
                            </p>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
