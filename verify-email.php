<?php
/**
 * AITS – Atharva IT Services
 * Student Email Address Verification Endpoint
 */

require_once __DIR__ . '/includes/auth.php';
aits_start_session();

$rawToken = trim((string)($_GET['token'] ?? ''));
$verified = false;
$statusMessage = '';
$errorMessage = '';

if ($rawToken === '' || !ctype_xdigit($rawToken) || strlen($rawToken) !== 64) {
    $errorMessage = 'This email verification link is invalid or incomplete.';
} else {
    try {
        $pdo = aits_get_pdo();
        aits_ensure_security_tables($pdo);
        $tokenHash = hash('sha256', $rawToken);

        $stmt = $pdo->prepare(
            "SELECT r.id AS action_id, r.student_id_fk, r.status, r.expires_at, s.student_id, s.full_name, s.email
             FROM student_account_actions r
             INNER JOIN students s ON s.id = r.student_id_fk
             WHERE r.token_hash = :hash AND r.action_type = 'email_verify'
             LIMIT 1"
        );
        $stmt->execute([':hash' => $tokenHash]);
        $row = $stmt->fetch();

        if (!$row) {
            $errorMessage = 'Verification link not found or no longer valid.';
        } elseif ($row['status'] === 'completed') {
            $verified = true;
            $statusMessage = 'Your email address (' . (string)$row['email'] . ') is already verified.';
        } elseif ($row['status'] !== 'pending' || (!empty($row['expires_at']) && strtotime((string)$row['expires_at']) < time())) {
            $errorMessage = 'This verification link has expired. Please login to your Student Dashboard to request a new link.';
        } else {
            $pdo->beginTransaction();
            try {
                $pdo->prepare("UPDATE student_account_actions SET status = 'completed', completed_at = NOW() WHERE id = :id")
                    ->execute([':id' => (int)$row['action_id']]);
                $pdo->prepare('UPDATE students SET email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id = :sid')
                    ->execute([':sid' => (int)$row['student_id_fk']]);
                $pdo->commit();
            } catch (Throwable $tx) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $tx;
            }

            aits_log_security_event(
                $pdo,
                'student_email_verified',
                'student',
                (string)$row['student_id'],
                'success',
                (string)$row['email'],
                'Student verified email via token'
            );
            $verified = true;
            $statusMessage = 'Thank you, ' . (string)$row['full_name'] . '! Your email address has been verified.';
        }
    } catch (Throwable $e) {
        error_log('AITS Email Verification Error: ' . $e->getMessage());
        $errorMessage = 'Unable to verify your email right now. Please try again later.';
    }
}

$currentPage     = '';
$pageTitle       = 'Verify Email | AITS – Atharva IT Services';
$pageDescription = 'Verify your AITS student email address.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/verify-email.php';

require_once __DIR__ . '/includes/header.php';
?>

<main id="mainContent" class="aits-section aits-bg-soft py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="aits-card p-4 p-md-5 text-center">
                    <?php if ($verified): ?>
                        <div class="aits-icon-box mx-auto mb-3 bg-success-subtle text-success">
                            <i class="bi bi-patch-check-fill" aria-hidden="true"></i>
                        </div>
                        <h1 class="h3 fw-bold text-navy mb-2">Email Verified</h1>
                        <p class="text-secondary mb-4"><?php echo aits_esc($statusMessage); ?></p>
                        <div class="d-flex justify-content-center gap-2 flex-wrap">
                            <a href="student-dashboard.php" class="btn btn-aits-primary rounded-pill px-4 fw-semibold">Open Student Dashboard</a>
                            <a href="student-login.php" class="btn btn-aits-outline rounded-pill px-4 fw-semibold">Student Login</a>
                        </div>
                    <?php else: ?>
                        <div class="aits-icon-box mx-auto mb-3 bg-danger-subtle text-danger">
                            <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                        </div>
                        <h1 class="h3 fw-bold text-navy mb-2">Verification Issue</h1>
                        <p class="text-secondary mb-4"><?php echo aits_esc($errorMessage); ?></p>
                        <a href="student-login.php" class="btn btn-aits-primary rounded-pill px-4 fw-semibold">Go to Student Login</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
