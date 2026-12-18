<?php
require_once __DIR__ . '/includes/auth.php';
aits_start_session();

if (aits_is_admin_logged_in()) {
    header('Location: admin-dashboard.php');
    exit;
}

$identifierValue = '';
$errorMsg        = '';
$successNotice   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!aits_verify_csrf($_POST['csrf_token'] ?? null)) {
        $errorMsg = 'Security token verification failed. Please refresh and try again.';
    } else {
        $identifierValue = strtolower(trim((string)($_POST['identifier'] ?? '')));

        if ($identifierValue === '') {
            $errorMsg = 'Please enter your administrator username or email address.';
        } else {
            try {
                $pdo = aits_get_pdo();
                aits_ensure_security_tables($pdo);
                $rl = aits_check_rate_limit($pdo, 'admin_forgot_password', $identifierValue, 5);
                if (!empty($rl['blocked'])) {
                    $errorMsg = 'Too many password reset requests. Please try again in ' . (int)$rl['retry_minutes'] . ' minute(s).';
                } elseif (!aits_table_exists($pdo, 'admin_password_resets')) {
                    error_log('AITS Admin Password Reset Error: admin_password_resets table missing.');
                    $errorMsg = 'Password reset service is not yet initialized.';
                } else {
                    aits_record_rate_limit_failure($pdo, 'admin_forgot_password', $identifierValue, 5, 15);
                    $stmt = $pdo->prepare(
                        'SELECT id, username, full_name, email, is_active
                         FROM admins
                         WHERE username = :u OR email = :e
                         LIMIT 1'
                    );
                    $stmt->execute([':u' => $identifierValue, ':e' => $identifierValue]);
                    $admin = $stmt->fetch();

                    if ($admin && (int)$admin['is_active'] === 1) {
                        $rawToken = aits_issue_password_reset_token($pdo, 'admin_password_resets', 'admin_id_fk', (int)$admin['id']);
                        if ($rawToken !== null) {
                            $resetUrl = aits_base_url() . '/admin-reset-password.php?token=' . urlencode($rawToken);
                            $sent = aits_send_password_reset_email(
                                (string)$admin['email'],
                                (string)$admin['full_name'],
                                $resetUrl,
                                'Administrator'
                            );
                            if (!$sent) {
                                error_log('AITS Admin Password Reset mail delivery failed for admin ID #' . (int)$admin['id']);
                            }
                            aits_log_security_event($pdo, 'admin_password_reset_requested', 'admin', (string)$admin['username'], 'success', null, 'Password reset email requested');
                        }
                    }

                    $successNotice = 'If an active administrator account matches that username or email, a password reset link has been sent (valid for 30 minutes).';
                    $identifierValue = '';
                }
            } catch (Throwable $e) {
                error_log('AITS Admin Forgot Password Error: ' . $e->getMessage());
                $errorMsg = 'Unable to process password reset request right now. Please try again later.';
            }
        }
    }
}

$currentPage     = '';
$pageTitle       = 'Admin Forgot Password | AITS – Atharva IT Services';
$pageDescription = 'Request a secure password reset link for your AITS administrator account.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/admin-forgot-password.php';

require_once __DIR__ . '/includes/header.php';
?>

<main id="mainContent">
    <section class="aits-page-banner text-white py-5">
        <div class="container position-relative z-1 text-center">
            <span class="badge rounded-pill bg-white bg-opacity-10 text-white px-3 py-2 mb-3 fw-semibold">
                Administrator Account Recovery
            </span>
            <h1 class="display-5 fw-bold mb-2">Admin Forgot Password?</h1>
            <p class="lead text-white-75 mb-0">Enter your admin username or email address to receive a reset link.</p>
        </div>
    </section>

    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-5">
                    <div class="aits-card aits-auth-card p-4 p-md-5">
                        <?php if ($successNotice !== ''): ?>
                            <div class="alert alert-success rounded-3 mb-4 small" role="status">
                                <i class="bi bi-envelope-check-fill me-2" aria-hidden="true"></i><?php echo aits_esc($successNotice); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($errorMsg !== ''): ?>
                            <div class="alert alert-danger rounded-3 mb-4 small" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i><?php echo aits_esc($errorMsg); ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="admin-forgot-password.php" class="needs-validation" novalidate>
                            <?php echo aits_csrf_field(); ?>
                            <div class="mb-4">
                                <label for="adminResetIdent" class="form-label fw-semibold text-navy small">Admin Username or Email</label>
                                <input type="text" id="adminResetIdent" name="identifier" class="form-control aits-input" value="<?php echo aits_esc($identifierValue); ?>" required>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-aits-primary btn-lg rounded-pill fw-semibold">
                                    Send Admin Reset Link <i class="bi bi-send-fill ms-2" aria-hidden="true"></i>
                                </button>
                            </div>
                        </form>

                        <div class="text-center mt-4 pt-3 border-top">
                            <a href="admin-login.php" class="small fw-bold text-royal text-decoration-none">Back to Admin Login</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
