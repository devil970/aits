<?php
require_once __DIR__ . '/includes/auth.php';
aits_start_session();

if (aits_is_admin_logged_in()) {
    header('Location: admin-dashboard.php');
    exit;
}

$rawToken     = trim((string)($_POST['token'] ?? $_GET['token'] ?? ''));
$tokenInvalid = false;
$errorMsg     = '';

if ($rawToken === '' || !ctype_xdigit($rawToken) || strlen($rawToken) !== 64) {
    $tokenInvalid = true;
} else {
    try {
        $pdo = aits_get_pdo();
        if (!aits_table_exists($pdo, 'admin_password_resets')) {
            $tokenInvalid = true;
        } else {
            $tokenHash = hash('sha256', $rawToken);
            $stmt = $pdo->prepare(
                'SELECT r.id AS reset_id, r.admin_id_fk
                 FROM admin_password_resets r
                 INNER JOIN admins a ON a.id = r.admin_id_fk
                 WHERE r.token_hash = :hash
                   AND r.used_at IS NULL
                   AND r.expires_at > NOW()
                   AND a.is_active = 1
                 LIMIT 1'
            );
            $stmt->execute([':hash' => $tokenHash]);
            if (!$stmt->fetch()) {
                $tokenInvalid = true;
            }
        }
    } catch (Throwable $e) {
        $errorMsg = 'Unable to verify your reset link right now.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$tokenInvalid && $errorMsg === '') {
    if (!aits_verify_csrf($_POST['csrf_token'] ?? null)) {
        $errorMsg = 'Security token verification failed. Please refresh and try again.';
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
                        'SELECT id, admin_id_fk
                         FROM admin_password_resets
                         WHERE token_hash = :hash AND used_at IS NULL AND expires_at > NOW()
                         LIMIT 1 FOR UPDATE'
                    );
                    $lockStmt->execute([':hash' => $tokenHash]);
                    $lockedRow = $lockStmt->fetch();

                    if (!$lockedRow) {
                        $pdo->rollBack();
                        $tokenInvalid = true;
                    } else {
                        aits_ensure_security_tables($pdo);
                        $pdo->prepare('UPDATE admins SET password_hash = :pw, session_version = session_version + 1 WHERE id = :id')
                            ->execute([
                                ':pw' => aits_hash_password($newPassword),
                                ':id' => (int)$lockedRow['admin_id_fk'],
                            ]);

                        $pdo->prepare('UPDATE admin_password_resets SET used_at = NOW() WHERE admin_id_fk = :aid AND used_at IS NULL')
                            ->execute([':aid' => (int)$lockedRow['admin_id_fk']]);

                        $pdo->commit();
                        aits_log_security_event($pdo, 'admin_password_reset_completed', 'admin', 'admin#' . (int)$lockedRow['admin_id_fk'], 'success', null, 'Admin password reset and active sessions invalidated');

                        $_SESSION['admin_flash_success'] = 'Admin password reset successfully! Please login with your new password.';
                        header('Location: admin-login.php');
                        exit;
                    }
                } catch (Throwable $txErr) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    throw $txErr;
                }
            } catch (Throwable $e) {
                $errorMsg = 'Could not update admin password right now.';
            }
        }
    }
}

$currentPage     = '';
$pageTitle       = 'Admin Reset Password | AITS – Atharva IT Services';
$pageDescription = 'Set a new password for your AITS administrator account.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/admin-reset-password.php';

require_once __DIR__ . '/includes/header.php';
?>

<main id="mainContent">
    <section class="aits-page-banner text-white py-5">
        <div class="container position-relative z-1 text-center">
            <span class="badge rounded-pill bg-white bg-opacity-10 text-white px-3 py-2 mb-3 fw-semibold">
                Administrator Security
            </span>
            <h1 class="display-5 fw-bold mb-2">Reset Admin Password</h1>
            <p class="lead text-white-75 mb-0">Choose a strong new password for your administrator account.</p>
        </div>
    </section>

    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-5">
                    <div class="aits-card aits-auth-card p-4 p-md-5">
                        <?php if ($tokenInvalid): ?>
                            <div class="text-center py-2">
                                <div class="aits-icon-box mx-auto mb-3 text-danger bg-danger-subtle"><i class="bi bi-shield-exclamation" aria-hidden="true"></i></div>
                                <h2 class="h5 fw-bold text-navy mb-2">Invalid or Expired Reset Link</h2>
                                <p class="small text-secondary mb-4">This admin reset link is invalid, expired (30 min limit), or already used.</p>
                                <a href="admin-forgot-password.php" class="btn btn-aits-primary rounded-pill px-4">Request New Link</a>
                            </div>
                        <?php else: ?>
                            <?php if ($errorMsg !== ''): ?>
                                <div class="alert alert-danger rounded-3 mb-4 small" role="alert"><?php echo aits_esc($errorMsg); ?></div>
                            <?php endif; ?>

                            <form id="adminResetPasswordForm" method="POST" action="admin-reset-password.php?token=<?php echo aits_esc(urlencode($rawToken)); ?>" class="needs-validation" novalidate>
                                <?php echo aits_csrf_field(); ?>
                                <input type="hidden" name="token" value="<?php echo aits_esc($rawToken); ?>">

                                <div class="mb-3">
                                    <label for="adminNewPassword" class="form-label fw-semibold text-navy small">New Password *</label>
                                    <div class="input-group">
                                        <input type="password" id="adminNewPassword" name="password" class="form-control aits-input" minlength="8" autocomplete="new-password" required>
                                        <button class="btn btn-outline-secondary aits-eye-btn js-toggle-password" type="button" data-target="adminNewPassword" aria-label="Toggle password">
                                            <i class="bi bi-eye" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                    <div class="form-text extra-small" id="adminResetStrengthHint">Min. 8 chars with uppercase, lowercase, number &amp; symbol.</div>
                                </div>

                                <div class="mb-4">
                                    <label for="adminConfirmPassword" class="form-label fw-semibold text-navy small">Confirm Password *</label>
                                    <div class="input-group">
                                        <input type="password" id="adminConfirmPassword" name="confirm_password" class="form-control aits-input" minlength="8" autocomplete="new-password" required>
                                        <button class="btn btn-outline-secondary aits-eye-btn js-toggle-password" type="button" data-target="adminConfirmPassword" aria-label="Toggle confirm password">
                                            <i class="bi bi-eye" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-aits-primary btn-lg rounded-pill fw-semibold">Update Admin Password</button>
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
