<?php
require_once __DIR__ . '/includes/auth.php';
aits_start_session();

if (aits_is_student_logged_in()) {
    header('Location: student-dashboard.php');
    exit;
}

$rawToken = trim((string)($_POST['token'] ?? $_GET['token'] ?? ''));
$tokenInvalid = false;
$errorMsg = '';
$resetRecord = null;

if ($rawToken === '' || !ctype_xdigit($rawToken) || strlen($rawToken) !== 64) {
    $tokenInvalid = true;
} else {
    try {
        $pdo = aits_get_pdo();
        $tokenHash = hash('sha256', $rawToken);

        $lookupStmt = $pdo->prepare(
            'SELECT r.id AS reset_id, r.student_id_fk, s.full_name, s.email, s.account_status
             FROM student_password_resets r
             INNER JOIN students s ON s.id = r.student_id_fk
             WHERE r.token_hash = :token_hash
               AND r.used_at IS NULL
               AND r.expires_at > NOW()
               AND s.account_status = :active_status
             LIMIT 1'
        );
        $lookupStmt->execute([
            ':token_hash'    => $tokenHash,
            ':active_status' => 'active',
        ]);
        $resetRecord = $lookupStmt->fetch();

        if (!$resetRecord) {
            $tokenInvalid = true;
        }
    } catch (Throwable $e) {
        error_log('AITS Reset Token Lookup Error: ' . $e->getMessage());
        $errorMsg = 'Unable to verify your reset link right now. Please try again later.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$tokenInvalid && $errorMsg === '') {
    if (!aits_verify_csrf($_POST['csrf_token'] ?? null)) {
        $errorMsg = 'Your session expired or the security token was invalid. Please refresh and try again.';
    } else {
        $newPassword     = (string)($_POST['password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        if (!aits_is_strong_password($newPassword)) {
            $errorMsg = 'Password must be at least 8 characters and include uppercase, lowercase, number, and special character.';
        } elseif ($confirmPassword === '' || !hash_equals($newPassword, $confirmPassword)) {
            $errorMsg = 'New password and confirm password do not match.';
        } else {
            try {
                $pdo = aits_get_pdo();
                $tokenHash = hash('sha256', $rawToken);

                $pdo->beginTransaction();
                try {
                    $lockStmt = $pdo->prepare(
                        'SELECT id, student_id_fk
                         FROM student_password_resets
                         WHERE token_hash = :token_hash
                           AND used_at IS NULL
                           AND expires_at > NOW()
                         LIMIT 1
                         FOR UPDATE'
                    );
                    $lockStmt->execute([':token_hash' => $tokenHash]);
                    $lockedRow = $lockStmt->fetch();

                    if (!$lockedRow) {
                        $pdo->rollBack();
                        $tokenInvalid = true;
                    } else {
                        aits_ensure_security_tables($pdo);
                        $newHash = aits_hash_password($newPassword);

                        $updStudentStmt = $pdo->prepare(
                            'UPDATE students SET password = :password, session_version = session_version + 1 WHERE id = :id'
                        );
                        $updStudentStmt->execute([
                            ':password' => $newHash,
                            ':id'       => (int)$lockedRow['student_id_fk'],
                        ]);

                        $markUsedStmt = $pdo->prepare(
                            'UPDATE student_password_resets
                             SET used_at = NOW()
                             WHERE student_id_fk = :sid AND used_at IS NULL'
                        );
                        $markUsedStmt->execute([':sid' => (int)$lockedRow['student_id_fk']]);

                        $pdo->commit();
                        aits_log_security_event($pdo, 'student_password_reset_completed', 'student', 'student#' . (int)$lockedRow['student_id_fk'], 'success', null, 'Password reset and prior sessions revoked');

                        $_SESSION['auth_flash_success'] = 'Your password has been reset successfully. Please login with your new password.';
                        header('Location: student-login.php');
                        exit;
                    }
                } catch (Throwable $txErr) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    throw $txErr;
                }
            } catch (Throwable $e) {
                error_log('AITS Reset Password Update Error: ' . $e->getMessage());
                $errorMsg = 'Could not update your password. Please request a new reset link and try again.';
            }
        }
    }
}

$currentPage     = 'student-login';
$pageTitle       = 'Reset Password | AITS – Atharva IT Services';
$pageDescription = 'Set a new password for your AITS student account.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/reset-password.php';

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
                    <li class="breadcrumb-item active" aria-current="page">Reset Password</li>
                </ol>
            </nav>
            <div class="row justify-content-center text-center">
                <div class="col-lg-8">
                    <span class="badge rounded-pill bg-white bg-opacity-10 text-white px-3 py-2 mb-3 fw-semibold">
                        <?php echo aits_esc($aitsConfig['brand']['tagline']); ?>
                    </span>
                    <h1 class="display-5 fw-bold mb-2">Reset Your Password</h1>
                    <p class="lead text-white-75 mb-0">
                        Create a strong new password for your AITS student account.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Reset Card -->
    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-6 col-xl-5">
                    <div class="aits-card aits-auth-card p-4 p-md-5">

                        <?php if ($tokenInvalid): ?>
                            <div class="text-center py-2">
                                <div class="aits-icon-box mx-auto mb-3 text-danger bg-danger-subtle">
                                    <i class="bi bi-shield-exclamation" aria-hidden="true"></i>
                                </div>
                                <h2 class="h4 fw-bold text-navy mb-2">Invalid or Expired Reset Link</h2>
                                <p class="text-secondary small mb-4">
                                    This password reset link is invalid, has expired (links expire after 30 minutes), or has already been used.
                                </p>
                                <div class="d-grid gap-2">
                                    <a href="forgot-password.php" class="btn btn-aits-primary rounded-pill py-2 fw-semibold">
                                        Request a New Reset Link
                                    </a>
                                    <a href="student-login.php" class="btn btn-light rounded-pill py-2 fw-semibold">
                                        Back to Login
                                    </a>
                                </div>
                            </div>
                        <?php else: ?>

                            <?php if ($errorMsg !== ''): ?>
                                <div class="alert alert-danger rounded-3 mb-4" role="alert">
                                    <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>
                                    <?php echo aits_esc($errorMsg); ?>
                                </div>
                            <?php endif; ?>

                            <form id="resetPasswordForm" method="POST" action="reset-password.php?token=<?php echo aits_esc(urlencode($rawToken)); ?>" class="needs-validation" novalidate>
                                <?php echo aits_csrf_field(); ?>
                                <input type="hidden" name="token" value="<?php echo aits_esc($rawToken); ?>">

                                <div class="mb-3">
                                    <label for="resetPassword" class="form-label fw-semibold text-navy small">
                                        New Password <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <input type="password"
                                               class="form-control aits-input"
                                               id="resetPassword"
                                               name="password"
                                               placeholder="Create a strong password"
                                               minlength="8"
                                               autocomplete="new-password"
                                               required>
                                        <button class="btn btn-outline-secondary aits-eye-btn js-toggle-password"
                                                type="button"
                                                data-target="resetPassword"
                                                aria-label="Toggle password visibility">
                                            <i class="bi bi-eye" aria-hidden="true"></i>
                                        </button>
                                        <div class="invalid-feedback">Use 8+ chars with uppercase, lowercase, number, and symbol.</div>
                                    </div>
                                    <div class="form-text extra-small" id="resetStrengthHint">
                                        Min. 8 characters with uppercase, lowercase, number, and special symbol.
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label for="resetConfirmPassword" class="form-label fw-semibold text-navy small">
                                        Confirm New Password <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <input type="password"
                                               class="form-control aits-input"
                                               id="resetConfirmPassword"
                                               name="confirm_password"
                                               placeholder="Re-enter your new password"
                                               minlength="8"
                                               autocomplete="new-password"
                                               required>
                                        <button class="btn btn-outline-secondary aits-eye-btn js-toggle-password"
                                                type="button"
                                                data-target="resetConfirmPassword"
                                                aria-label="Toggle confirm password visibility">
                                            <i class="bi bi-eye" aria-hidden="true"></i>
                                        </button>
                                        <div class="invalid-feedback">Passwords must match.</div>
                                    </div>
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-aits-primary btn-lg py-3 rounded-pill fw-semibold">
                                        Update Password <i class="bi bi-check2-circle ms-2" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </form>

                        <?php endif; ?>

                    </div>
                </div>
            </div>
        </div>
    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
