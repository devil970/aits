<?php
require_once __DIR__ . '/includes/auth.php';
aits_start_session();

if (aits_is_student_logged_in()) {
    header('Location: student-dashboard.php');
    exit;
}

$flashSuccess = '';
if (!empty($_SESSION['auth_flash_success'])) {
    $flashSuccess = (string)$_SESSION['auth_flash_success'];
    unset($_SESSION['auth_flash_success']);
}

$infoNotice = '';
if (isset($_GET['logged_out']) && $_GET['logged_out'] === '1') {
    $infoNotice = 'You have been logged out securely.';
} elseif (isset($_GET['auth_required']) && $_GET['auth_required'] === '1') {
    $infoNotice = 'Please login to access your student dashboard.';
} elseif (isset($_GET['status_error']) && $_GET['status_error'] === '1') {
    $infoNotice = 'Your session is no longer active. Please contact AITS support or login again.';
} elseif (isset($_GET['timeout']) && $_GET['timeout'] === '1') {
    $infoNotice = 'Your session expired due to inactivity. Please login again.';
} elseif (isset($_GET['session_revoked']) && $_GET['session_revoked'] === '1') {
    $infoNotice = 'All active sessions were signed out or your password was updated. Please login again.';
}

$identifierValue = '';
$rememberChecked = false;
$loginError      = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!aits_verify_csrf($_POST['csrf_token'] ?? null)) {
        $loginError = 'Your session expired or the security token was invalid. Please refresh and try again.';
    } else {
        $identifierValue = trim((string)($_POST['identifier'] ?? ''));
        $password        = (string)($_POST['password'] ?? '');
        $rememberChecked = isset($_POST['remember_me']) && $_POST['remember_me'] === '1';

        if ($identifierValue === '' || $password === '') {
            $loginError = 'Please enter both your Email Address or Mobile Number and Password.';
        } else {
            try {
                $pdo = aits_get_pdo();
                aits_ensure_security_tables($pdo);

                $rl = aits_check_rate_limit($pdo, 'student_login', $identifierValue, 5);
                if (!empty($rl['blocked'])) {
                    $loginError = 'Too many failed login attempts. Please wait ' . (int)$rl['retry_minutes'] . ' minute(s) before trying again.';
                    aits_log_security_event($pdo, 'student_login_blocked', 'student', $identifierValue, 'blocked', null, 'Blocked by student login rate limit');
                } else {
                    $student = null;

                    if (filter_var($identifierValue, FILTER_VALIDATE_EMAIL)) {
                        $stmt = $pdo->prepare(
                            'SELECT id, student_id, full_name, email, mobile, password, account_status, email_verified_at, session_version
                             FROM students
                             WHERE email = :email
                             LIMIT 1'
                        );
                        $stmt->execute([':email' => strtolower($identifierValue)]);
                        $student = $stmt->fetch();
                    } else {
                        $normalizedMobile = aits_normalize_indian_mobile($identifierValue);
                        if ($normalizedMobile !== null) {
                            $stmt = $pdo->prepare(
                                'SELECT id, student_id, full_name, email, mobile, password, account_status, email_verified_at, session_version
                                 FROM students
                                 WHERE mobile = :mobile
                                 LIMIT 1'
                            );
                            $stmt->execute([':mobile' => $normalizedMobile]);
                            $student = $stmt->fetch();
                        }
                    }

                    if (!$student || !password_verify($password, (string)$student['password'])) {
                        $locked = aits_record_rate_limit_failure($pdo, 'student_login', $identifierValue, 5, 15);
                        aits_log_security_event($pdo, 'student_login_failed', 'student', $identifierValue, 'failure', null, 'Invalid student email/mobile or password');
                        $loginError = $locked
                            ? 'Too many failed login attempts. Sign-in is temporarily locked for 15 minutes.'
                            : 'Invalid Email/Mobile Number or Password.';
                    } elseif ($student['account_status'] !== 'active') {
                        $statusLabel = ucfirst((string)$student['account_status']);
                        aits_log_security_event($pdo, 'student_login_inactive', 'student', (string)$student['student_id'], 'blocked', null, 'Account status=' . $statusLabel);
                        $loginError = "Your account status is currently '{$statusLabel}'. Please contact AITS support for assistance.";
                    } else {
                        aits_clear_rate_limit($pdo, 'student_login', $identifierValue);
                        // Rehash password transparently to Argon2id when upgrading legacy bcrypt hashes
                        if (aits_password_needs_upgrade((string)$student['password'])) {
                            $rehashStmt = $pdo->prepare('UPDATE students SET password = :password WHERE id = :id');
                            $rehashStmt->execute([
                                ':password' => aits_hash_password($password),
                                ':id'       => (int)$student['id'],
                            ]);
                        }

                        aits_login_student_session($student, $rememberChecked);
                        aits_log_security_event($pdo, 'student_login_success', 'student', (string)$student['student_id'], 'success', (string)$student['email'], 'Student authenticated successfully');
                        header('Location: student-dashboard.php');
                        exit;
                    }
                }
            } catch (Throwable $e) {
                error_log('AITS Student Login Error: ' . $e->getMessage());
                $loginError = 'Unable to sign in right now due to a temporary server issue. Please try again shortly.';
            }
        }
    }
}

$currentPage     = 'student-login';
$pageTitle       = 'Student Login | AITS – Atharva IT Services';
$pageDescription = 'Login to your AITS student account to view your profile details and student dashboard.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/student-login.php';

require_once __DIR__ . '/includes/header.php';
?>

<main id="mainContent">

    <!-- Page Header Banner -->
    <section class="aits-page-banner text-white py-5">
        <div class="container position-relative z-1">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb aits-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Student Login</li>
                </ol>
            </nav>
            <div class="row justify-content-center text-center">
                <div class="col-lg-8">
                    <span class="badge rounded-pill bg-white bg-opacity-10 text-white px-3 py-2 mb-3 fw-semibold">
                        <?php echo aits_esc($aitsConfig['brand']['tagline']); ?>
                    </span>
                    <h1 class="display-5 fw-bold mb-2">Welcome Back to AITS</h1>
                    <p class="lead text-white-75 mb-0">
                        Login to access your student account.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Login Card Section -->
    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-6 col-xl-5">
                    <div class="aits-card aits-auth-card p-4 p-md-5">

                        <?php if ($flashSuccess !== ''): ?>
                            <div class="alert alert-success rounded-3 mb-4" role="alert">
                                <i class="bi bi-check-circle-fill me-2" aria-hidden="true"></i>
                                <?php echo aits_esc($flashSuccess); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($infoNotice !== ''): ?>
                            <div class="alert alert-info rounded-3 mb-4" role="status">
                                <i class="bi bi-info-circle-fill me-2" aria-hidden="true"></i>
                                <?php echo aits_esc($infoNotice); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($loginError !== ''): ?>
                            <div class="alert alert-danger rounded-3 mb-4" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>
                                <?php echo aits_esc($loginError); ?>
                            </div>
                        <?php endif; ?>

                        <form id="studentLoginForm" method="POST" action="student-login.php" class="needs-validation" novalidate>
                            <?php echo aits_csrf_field(); ?>

                            <div class="mb-3">
                                <label for="loginIdentifier" class="form-label fw-semibold text-navy small">
                                    Email Address or Mobile Number <span class="text-danger">*</span>
                                </label>
                                <input type="text"
                                       class="form-control aits-input"
                                       id="loginIdentifier"
                                       name="identifier"
                                       value="<?php echo aits_esc($identifierValue); ?>"
                                       placeholder="Enter registered email or 10-digit mobile"
                                       autocomplete="username"
                                       required>
                                <div class="invalid-feedback">Please enter your registered email address or mobile number.</div>
                            </div>

                            <div class="mb-3">
                                <label for="loginPassword" class="form-label fw-semibold text-navy small">
                                    Password <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="password"
                                           class="form-control aits-input"
                                           id="loginPassword"
                                           name="password"
                                           placeholder="Enter your password"
                                           autocomplete="current-password"
                                           required>
                                    <button class="btn btn-outline-secondary aits-eye-btn js-toggle-password"
                                            type="button"
                                            data-target="loginPassword"
                                            aria-label="Toggle password visibility">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                    </button>
                                    <div class="invalid-feedback">Please enter your password.</div>
                                </div>
                            </div>

                            <div class="d-flex align-items-center justify-content-between mb-4">
                                <div class="form-check">
                                    <input class="form-check-input"
                                           type="checkbox"
                                           value="1"
                                           id="rememberMe"
                                           name="remember_me"
                                           <?php echo $rememberChecked ? 'checked' : ''; ?>>
                                    <label class="form-check-label small text-secondary" for="rememberMe">
                                        Remember Me
                                    </label>
                                </div>

                                <a href="forgot-password.php" class="small fw-semibold text-royal text-decoration-none">
                                    Forgot Password?
                                </a>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-aits-primary btn-lg py-3 rounded-pill fw-semibold">
                                    Login to Your Account <i class="bi bi-box-arrow-in-right ms-2" aria-hidden="true"></i>
                                </button>
                            </div>
                        </form>

                        <div class="text-center mt-4 pt-3 border-top">
                            <p class="small text-secondary mb-2">
                                New to AITS?
                                <a href="student-register.php" class="fw-bold text-royal text-decoration-none">Create New Account</a>
                            </p>
                            <p class="extra-small text-muted mb-0">
                                Need account assistance? Contact us via <a href="contact.php" class="text-royal text-decoration-none">Contact Us</a>.
                            </p>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
