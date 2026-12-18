<?php
require_once __DIR__ . '/includes/auth.php';
aits_start_session();

if (aits_is_admin_logged_in()) {
    header('Location: admin-dashboard.php');
    exit;
}

if (isset($_GET['cancel_2fa'])) {
    unset($_SESSION['admin_2fa_pending']);
    header('Location: admin-login.php');
    exit;
}

$flashSuccess = '';
if (!empty($_SESSION['admin_flash_success'])) {
    $flashSuccess = (string)$_SESSION['admin_flash_success'];
    unset($_SESSION['admin_flash_success']);
}

$errorMsg = '';
$needsSetup = false;

try {
    $pdo = aits_get_pdo();
    aits_ensure_security_tables($pdo);
    if (aits_table_exists($pdo, 'admins')) {
        $needsSetup = ((int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() === 0);
    }
} catch (Throwable $e) {
    error_log('AITS Admin Login Init Error: ' . $e->getMessage());
    $errorMsg = 'Unable to connect to the administrator service right now. Please try again later.';
}

$pending2fa = $_SESSION['admin_2fa_pending'] ?? null;
if (is_array($pending2fa) && ((int)($pending2fa['expires_at'] ?? 0) < time())) {
    unset($_SESSION['admin_2fa_pending']);
    $pending2fa = null;
    $errorMsg = 'Your 2FA verification window expired. Please sign in again.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $errorMsg === '') {
    if (!aits_verify_csrf($_POST['csrf_token'] ?? null)) {
        $errorMsg = 'Invalid security token. Please refresh and try again.';
    } elseif (($_POST['step'] ?? '') === 'verify_2fa') {
        if (!is_array($pending2fa) || empty($pending2fa['id'])) {
            $errorMsg = '2FA session expired or missing. Please enter your credentials again.';
        } else {
            $totpCode = trim((string)($_POST['totp_code'] ?? ''));
            $pendingUsername = (string)($pending2fa['username'] ?? '');
            try {
                $pdo = aits_get_pdo();
                $rl = aits_check_rate_limit($pdo, 'admin_2fa', $pendingUsername, 5);
                if (!empty($rl['blocked'])) {
                    $errorMsg = 'Too many invalid 2FA codes. Please wait ' . (int)$rl['retry_minutes'] . ' minute(s) before trying again.';
                    aits_log_security_event($pdo, 'admin_2fa_blocked', 'admin', $pendingUsername, 'blocked', null, '2FA rate limit active');
                } else {
                    $stmt = $pdo->prepare(
                        'SELECT id, username, email, full_name, totp_secret_enc, totp_enabled, role, is_active, session_version
                         FROM admins
                         WHERE id = :id
                         LIMIT 1'
                    );
                    $stmt->execute([':id' => (int)$pending2fa['id']]);
                    $admin = $stmt->fetch();

                    if (!$admin || (int)$admin['is_active'] !== 1 || (int)($admin['totp_enabled'] ?? 0) !== 1) {
                        unset($_SESSION['admin_2fa_pending']);
                        $pending2fa = null;
                        $errorMsg = 'Administrator account is unavailable or 2FA state changed.';
                    } else {
                        $secret = aits_decrypt_secret((string)($admin['totp_secret_enc'] ?? ''));
                        if ($secret === '' || !aits_totp_verify_code($secret, $totpCode, 1)) {
                            $locked = aits_record_rate_limit_failure($pdo, 'admin_2fa', $pendingUsername, 5, 15);
                            aits_log_security_event($pdo, 'admin_2fa_failed', 'admin', $pendingUsername, 'failure', null, 'Invalid authenticator 6-digit code');
                            $errorMsg = $locked
                                ? 'Too many invalid 2FA attempts. Login locked for 15 minutes.'
                                : 'Invalid 6-digit authenticator code. Please try again.';
                        } else {
                            aits_clear_rate_limit($pdo, 'admin_2fa', $pendingUsername);
                            aits_clear_rate_limit($pdo, 'admin_login', $pendingUsername);
                            $pdo->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = :id')
                                ->execute([':id' => (int)$admin['id']]);
                            aits_login_admin_session($admin);
                            aits_log_security_event($pdo, 'admin_login_2fa_success', 'admin', (string)$admin['username'], 'success', 'admin#' . (int)$admin['id'], 'Admin login verified with TOTP 2FA');
                            header('Location: admin-dashboard.php');
                            exit;
                        }
                    }
                }
            } catch (Throwable $e) {
                error_log('AITS Admin 2FA Verify Error: ' . $e->getMessage());
                $errorMsg = 'Unable to verify authenticator code right now. Please try again.';
            }
        }
    } else {
        $identifier = strtolower(trim((string)($_POST['identifier'] ?? '')));
        $password   = (string)($_POST['password'] ?? '');

        if ($identifier === '' || $password === '') {
            $errorMsg = 'Please enter both username/email and password.';
        } else {
            try {
                $pdo = aits_get_pdo();
                $rl = aits_check_rate_limit($pdo, 'admin_login', $identifier, 5);
                if (!empty($rl['blocked'])) {
                    $errorMsg = 'Too many failed login attempts. This account/IP is temporarily locked for ' . (int)$rl['retry_minutes'] . ' minute(s).';
                    aits_log_security_event($pdo, 'admin_login_blocked', 'admin', $identifier, 'blocked', null, 'Login attempt blocked during rate-limit lockout');
                } else {
                    $stmt = $pdo->prepare(
                        'SELECT id, username, email, full_name, password_hash, totp_secret_enc, totp_enabled, role, is_active, session_version
                         FROM admins
                         WHERE username = :u OR email = :e
                         LIMIT 1'
                    );
                    $stmt->execute([':u' => $identifier, ':e' => $identifier]);
                    $admin = $stmt->fetch();

                    if (!$admin || !password_verify($password, (string)$admin['password_hash'])) {
                        $locked = aits_record_rate_limit_failure($pdo, 'admin_login', $identifier, 5, 15);
                        aits_log_security_event($pdo, 'admin_login_failed', 'admin', $identifier, 'failure', null, 'Invalid username/email or password');
                        $errorMsg = $locked
                            ? 'Too many failed login attempts. Login has been temporarily locked for 15 minutes.'
                            : 'Invalid administrator credentials.';
                    } elseif ((int)$admin['is_active'] !== 1) {
                        aits_log_security_event($pdo, 'admin_login_inactive', 'admin', (string)$admin['username'], 'blocked', null, 'Inactive admin account login attempt');
                        $errorMsg = 'This administrator account is inactive.';
                    } else {
                        if (aits_password_needs_upgrade((string)$admin['password_hash'])) {
                            $pdo->prepare('UPDATE admins SET password_hash = :ph WHERE id = :id')
                                ->execute([':ph' => aits_hash_password($password), ':id' => (int)$admin['id']]);
                        }

                        if ((int)($admin['totp_enabled'] ?? 0) === 1 && !empty($admin['totp_secret_enc'])) {
                            session_regenerate_id(true);
                            $_SESSION['admin_2fa_pending'] = [
                                'id'         => (int)$admin['id'],
                                'username'   => (string)$admin['username'],
                                'expires_at' => time() + 300,
                            ];
                            $_SESSION['aits_csrf_token'] = bin2hex(random_bytes(32));
                            $pending2fa = $_SESSION['admin_2fa_pending'];
                        } else {
                            aits_clear_rate_limit($pdo, 'admin_login', $identifier);
                            $pdo->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = :id')
                                ->execute([':id' => (int)$admin['id']]);
                            aits_login_admin_session($admin);
                            aits_log_security_event($pdo, 'admin_login_success', 'admin', (string)$admin['username'], 'success', 'admin#' . (int)$admin['id'], 'Admin password authentication succeeded');
                            header('Location: admin-dashboard.php');
                            exit;
                        }
                    }
                }
            } catch (Throwable $e) {
                error_log('AITS Admin Login Error: ' . $e->getMessage());
                $errorMsg = 'Authentication service is temporarily unavailable. Please try again shortly.';
            }
        }
    }
}

$currentPage     = '';
$pageTitle       = 'Admin Login | AITS – Atharva IT Services';
$pageDescription = 'Authorized Administrator Login for AITS Email & Program Management.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/admin-login.php';

require_once __DIR__ . '/includes/header.php';
?>

<main id="mainContent">
    <section class="aits-page-banner text-white py-5">
        <div class="container position-relative z-1 text-center">
            <span class="badge rounded-pill bg-white bg-opacity-10 text-white px-3 py-2 mb-3 fw-semibold">
                Authorized Access Only
            </span>
            <h1 class="display-5 fw-bold mb-2">AITS Admin Panel Login</h1>
            <p class="lead text-white-75 mb-0">Manage Hostinger SMTP settings, student approvals, PDFs, and notifications.</p>
        </div>
    </section>

    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-5">
                    <div class="aits-card aits-auth-card p-4 p-md-5">
                        <?php if ($flashSuccess !== ''): ?>
                            <div class="alert alert-success rounded-3 mb-4 small" role="alert"><?php echo aits_esc($flashSuccess); ?></div>
                        <?php endif; ?>

                        <?php if (isset($_GET['auth_required'])): ?>
                            <div class="alert alert-info rounded-3 mb-4 small" role="status">Please login as an authorized administrator.</div>
                        <?php endif; ?>

                        <?php if (isset($_GET['timeout'])): ?>
                            <div class="alert alert-warning rounded-3 mb-4 small" role="status">Your administrator session expired due to inactivity. Please sign in again.</div>
                        <?php endif; ?>

                        <?php if (isset($_GET['session_revoked'])): ?>
                            <div class="alert alert-warning rounded-3 mb-4 small" role="status">Your session was invalidated following a security update or password reset. Please sign in again.</div>
                        <?php endif; ?>

                        <?php if ($errorMsg !== ''): ?>
                            <div class="alert alert-danger rounded-3 mb-4 small" role="alert"><?php echo aits_esc($errorMsg); ?></div>
                        <?php endif; ?>

                        <?php if ($needsSetup): ?>
                            <div class="alert alert-warning rounded-3 mb-4 small" role="status">
                                No administrator account exists yet. <a href="admin-setup.php" class="fw-bold text-navy">Run Initial Admin Setup</a>.
                            </div>
                        <?php endif; ?>

                        <?php if (is_array($pending2fa)): ?>
                            <form method="POST" action="admin-login.php" class="needs-validation" novalidate>
                                <?php echo aits_csrf_field(); ?>
                                <input type="hidden" name="step" value="verify_2fa">
                                <div class="text-center mb-3">
                                    <div class="aits-icon-box mx-auto mb-2"><i class="bi bi-shield-lock-fill" aria-hidden="true"></i></div>
                                    <h2 class="h5 fw-bold text-navy mb-1">Two-Factor Authentication</h2>
                                    <p class="small text-secondary mb-0">Enter the 6-digit verification code from your authenticator app for <strong><?php echo aits_esc((string)$pending2fa['username']); ?></strong>.</p>
                                </div>
                                <div class="mb-4">
                                    <label for="adminTotpCode" class="form-label fw-semibold text-navy small">Authenticator 6-Digit Code</label>
                                    <input type="text" id="adminTotpCode" name="totp_code" class="form-control aits-input text-center fw-bold fs-5" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="000000" autocomplete="one-time-code" required autofocus>
                                </div>
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-aits-primary btn-lg rounded-pill fw-semibold">
                                        Verify &amp; Open Admin Panel <i class="bi bi-check2-circle ms-1" aria-hidden="true"></i>
                                    </button>
                                    <a href="admin-login.php?cancel_2fa=1" class="btn btn-outline-secondary rounded-pill">Cancel &amp; Use Different Account</a>
                                </div>
                            </form>
                        <?php else: ?>
                            <form method="POST" action="admin-login.php" class="needs-validation" novalidate>
                                <?php echo aits_csrf_field(); ?>
                                <div class="mb-3">
                                    <label for="adminIdentifier" class="form-label fw-semibold text-navy small">Username or Email</label>
                                    <input type="text" id="adminIdentifier" name="identifier" class="form-control aits-input" autocomplete="username" required>
                                </div>
                                <div class="mb-4">
                                    <label for="adminPassword" class="form-label fw-semibold text-navy small">Password</label>
                                    <div class="input-group">
                                        <input type="password" id="adminPassword" name="password" class="form-control aits-input" autocomplete="current-password" required>
                                        <button class="btn btn-outline-secondary aits-eye-btn js-toggle-password" type="button" data-target="adminPassword" aria-label="Toggle password">
                                            <i class="bi bi-eye" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-end mb-3">
                                    <a href="admin-forgot-password.php" class="small fw-semibold text-royal text-decoration-none">Forgot Password?</a>
                                </div>
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-aits-primary btn-lg rounded-pill fw-semibold">
                                        Login to Admin Panel <i class="bi bi-shield-check ms-2" aria-hidden="true"></i>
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
