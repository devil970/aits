<?php
/**
 * AITS – Atharva IT Services
 * One-Time Initial Administrator Account Setup
 *
 * Automatically disables itself once at least one admin account exists in `admins`.
 */

require_once __DIR__ . '/includes/auth.php';
aits_start_session();

$setupLocked = false;
$errorMsg    = '';
$successMsg  = '';

try {
    $pdo = aits_get_pdo();
    if (!aits_table_exists($pdo, 'admins')) {
        $errorMsg = 'Please import database/004_create_email_notification_system.sql before running admin setup.';
    } else {
        $count = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
        if ($count > 0) {
            $setupLocked = true;
        }
    }
} catch (Throwable $e) {
    error_log('AITS Admin Setup Init Error: ' . $e->getMessage());
    $errorMsg = 'Unable to verify administrator setup status right now. Please try again later.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$setupLocked && $errorMsg === '') {
    if (!aits_verify_csrf($_POST['csrf_token'] ?? null)) {
        $errorMsg = 'Invalid security token. Please refresh and try again.';
    } else {
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $username = strtolower(trim((string)($_POST['username'] ?? '')));
        $email    = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $confirm  = (string)($_POST['confirm_password'] ?? '');

        if (mb_strlen($fullName) < 2) {
            $errorMsg = 'Full name is required.';
        } elseif (!preg_match('/^[a-z0-9_.-]{3,40}$/', $username)) {
            $errorMsg = 'Username must be 3–40 characters (lowercase letters, numbers, ., _, -).';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMsg = 'Valid admin email address is required.';
        } elseif (!aits_is_strong_password($password)) {
            $errorMsg = 'Password must be at least 8 characters with uppercase, lowercase, number, and symbol.';
        } elseif (!hash_equals($password, $confirm)) {
            $errorMsg = 'Passwords do not match.';
        } else {
            try {
                $pdo = aits_get_pdo();
                $pdo->beginTransaction();
                $recheck = (int)$pdo->query('SELECT COUNT(*) FROM admins FOR UPDATE')->fetchColumn();
                if ($recheck > 0) {
                    $pdo->rollBack();
                    $setupLocked = true;
                } else {
                    $stmt = $pdo->prepare(
                        "INSERT INTO admins (username, email, full_name, password_hash, role, is_active)
                         VALUES (:u, :e, :n, :p, 'super_admin', 1)"
                    );
                    $stmt->execute([
                        ':u' => $username,
                        ':e' => $email,
                        ':n' => $fullName,
                        ':p' => aits_hash_password($password),
                    ]);
                    $pdo->commit();
                    aits_ensure_security_tables($pdo);
                    aits_log_security_event($pdo, 'admin_initial_setup', 'admin', $username, 'success', $email, 'Initial super_admin account provisioned');
                    $_SESSION['admin_flash_success'] = 'Administrator account created! Please login below.';
                    header('Location: admin-login.php');
                    exit;
                }
            } catch (Throwable $e) {
                if (isset($pdo) && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('AITS Admin Setup Create Error: ' . $e->getMessage());
                $errorMsg = 'Could not create admin account right now. Please check server configuration or try again.';
            }
        }
    }
}

$currentPage     = '';
$pageTitle       = 'Admin Setup | AITS – Atharva IT Services';
$pageDescription = 'Initial Administrator Setup for AITS Email & Program Management.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/admin-setup.php';

require_once __DIR__ . '/includes/header.php';
?>

<main id="mainContent" class="aits-section aits-bg-soft">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6 col-xl-5">
                <div class="aits-card aits-auth-card p-4 p-md-5">
                    <div class="text-center mb-4">
                        <div class="aits-icon-box mx-auto mb-3"><i class="bi bi-shield-lock-fill" aria-hidden="true"></i></div>
                        <h1 class="h4 fw-bold text-navy mb-1">AITS Admin Setup</h1>
                        <p class="small text-secondary mb-0">Initialize the first administrator account for AITS Email &amp; Approval Management.</p>
                    </div>

                    <?php if ($setupLocked): ?>
                        <div class="alert alert-info rounded-3 mb-4" role="status">
                            <i class="bi bi-lock-fill me-2" aria-hidden="true"></i>
                            Setup is locked because an administrator account already exists.
                        </div>
                        <div class="d-grid">
                            <a href="admin-login.php" class="btn btn-aits-primary rounded-pill py-2 fw-semibold">Go to Admin Login</a>
                        </div>
                    <?php else: ?>
                        <?php if ($errorMsg !== ''): ?>
                            <div class="alert alert-danger rounded-3 mb-4 small" role="alert"><?php echo aits_esc($errorMsg); ?></div>
                        <?php endif; ?>

                        <form method="POST" action="admin-setup.php" class="needs-validation" novalidate>
                            <?php echo aits_csrf_field(); ?>
                            <div class="mb-3">
                                <label class="form-label fw-semibold text-navy small">Full Name</label>
                                <input type="text" name="full_name" class="form-control aits-input" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold text-navy small">Username</label>
                                <input type="text" name="username" class="form-control aits-input" placeholder="e.g. aits_admin" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold text-navy small">Admin Email</label>
                                <input type="email" name="email" class="form-control aits-input" placeholder="atharvastore@atharvacybercafe.store" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold text-navy small">Password</label>
                                <input type="password" name="password" class="form-control aits-input" minlength="8" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label fw-semibold text-navy small">Confirm Password</label>
                                <input type="password" name="confirm_password" class="form-control aits-input" minlength="8" required>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-aits-primary rounded-pill py-2 fw-semibold">Create Admin Account</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
