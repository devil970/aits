<?php
require_once __DIR__ . '/includes/auth.php';
aits_start_session();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (aits_verify_csrf($_POST['csrf_token'] ?? null)) {
        aits_logout_student_session();
        header('Location: student-login.php?logged_out=1');
        exit;
    }
    $csrfError = 'Security verification failed. Please confirm logout using the button below.';
}

if (!aits_is_student_logged_in()) {
    header('Location: student-login.php');
    exit;
}

$currentPage     = '';
$pageTitle       = 'Student Logout | AITS – Atharva IT Services';
$pageDescription = 'Confirm logout from your AITS student account.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/student-logout.php';

require_once __DIR__ . '/includes/header.php';
?>

<main id="mainContent" class="aits-section aits-bg-soft">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">
                <div class="aits-card p-4 p-md-5 text-center">
                    <div class="aits-icon-box mx-auto mb-3">
                        <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                    </div>
                    <h1 class="h4 fw-bold text-navy mb-2">Confirm Student Logout</h1>
                    <p class="text-secondary small mb-4">
                        Are you sure you want to end your current AITS student session?
                    </p>

                    <?php if (!empty($csrfError)): ?>
                        <div class="alert alert-warning small rounded-3 mb-3" role="alert">
                            <?php echo aits_esc($csrfError); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="student-logout.php" class="d-grid gap-2">
                        <?php echo aits_csrf_field(); ?>
                        <button type="submit" class="btn btn-aits-primary rounded-pill py-2 fw-semibold">
                            Yes, Logout Safely
                        </button>
                        <a href="student-dashboard.php" class="btn btn-light rounded-pill py-2 fw-semibold">
                            Return to Dashboard
                        </a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
