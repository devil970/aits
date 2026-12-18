<?php
require_once __DIR__ . '/includes/auth.php';
aits_start_session();

if (aits_is_admin_logged_in()) {
    header('Location: admin-email.php');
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
    if (aits_table_exists($pdo, 'admins')) {
        $needsSetup = ((int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() === 0);
    }
} catch (Throwable $e) {
    $errorMsg = $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $errorMsg === '') {
    if (!aits_verify_csrf($_POST['csrf_token'] ?? null)) {
        $errorMsg = 'Invalid security token. Please refresh and try again.';
    } else {
        $identifier = strtolower(trim((string)($_POST['identifier'] ?? '')));
        $password   = (string)($_POST['password'] ?? '');

        if ($identifier === '' || $password === '') {
            $errorMsg = 'Please enter both username/email and password.';
        } else {
            try {
                $pdo = aits_get_pdo();
                $stmt = $pdo->prepare(
                    'SELECT id, username, email, full_name, password_hash, role, is_active
                     FROM admins
                     WHERE username = :u OR email = :e
                     LIMIT 1'
                );
                $stmt->execute([':u' => $identifier, ':e' => $identifier]);
                $admin = $stmt->fetch();

                if (!$admin || !password_verify($password, (string)$admin['password_hash'])) {
                    $errorMsg = 'Invalid administrator credentials.';
                } elseif ((int)$admin['is_active'] !== 1) {
                    $errorMsg = 'This administrator account is inactive.';
                } else {
                    aits_login_admin_session($admin);
                    header('Location: admin-dashboard.php');
                    exit;
                }
            } catch (Throwable $e) {
                $errorMsg = $e->getMessage();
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

                        <?php if ($errorMsg !== ''): ?>
                            <div class="alert alert-danger rounded-3 mb-4 small" role="alert"><?php echo aits_esc($errorMsg); ?></div>
                        <?php endif; ?>

                        <?php if ($needsSetup): ?>
                            <div class="alert alert-warning rounded-3 mb-4 small" role="status">
                                No administrator account exists yet. <a href="admin-setup.php" class="fw-bold text-navy">Run Initial Admin Setup</a>.
                            </div>
                        <?php endif; ?>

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
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
