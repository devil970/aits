<?php
/**
 * AITS – Atharva IT Services
 * Public QR Certificate Verification Page
 *
 * Displays only public certificate validity details without exposing
 * sensitive private student fields (email, mobile, DOB, or address).
 */

require_once __DIR__ . '/includes/auth.php';

$code  = trim((string)($_GET['code'] ?? ''));
$token = trim((string)($_GET['token'] ?? ''));

$verifiedDoc = null;
$verifyState = 'empty'; // empty | valid | invalid | error

if ($code !== '') {
    try {
        $pdo = aits_get_pdo();
        if (!aits_table_exists($pdo, 'student_documents')) {
            $verifyState = 'error';
        } else {
            $stmt = $pdo->prepare(
                "SELECT d.document_code, d.document_type, d.program_title, d.duration_text,
                        d.project_title, d.verification_token, d.issued_at, d.status,
                        s.full_name, s.student_id
                 FROM student_documents d
                 INNER JOIN students s ON s.id = d.student_id_fk
                 WHERE d.document_code = :code
                   AND d.document_type IN ('internship_certificate', 'training_certificate', 'project_certificate')
                 LIMIT 1"
            );
            $stmt->execute([':code' => $code]);
            $row = $stmt->fetch();

            if ($row && $row['status'] === 'active') {
                if ($token === '' || hash_equals((string)$row['verification_token'], $token)) {
                    $verifiedDoc = $row;
                    $verifyState = 'valid';
                } else {
                    $verifyState = 'invalid';
                }
            } else {
                $verifyState = 'invalid';
            }
        }
    } catch (Throwable $e) {
        error_log('AITS Certificate Verify Error: ' . $e->getMessage());
        $verifyState = 'error';
    }
}

$typeLabels = [
    'internship_certificate' => 'Internship Completion Certificate',
    'training_certificate'   => 'Training Completion Certificate',
    'project_certificate'    => 'Project Completion Certificate',
];

$currentPage     = '';
$pageTitle       = 'Verify Certificate | AITS – Atharva IT Services';
$pageDescription = 'Verify the authenticity of an official AITS – Atharva IT Services completion certificate.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/verify-certificate.php';

require_once __DIR__ . '/includes/header.php';
?>

<main id="mainContent">
    <section class="aits-page-banner text-white py-5">
        <div class="container position-relative z-1 text-center">
            <span class="badge rounded-pill bg-white bg-opacity-10 text-white px-3 py-2 mb-3 fw-semibold">
                Certificate Verification
            </span>
            <h1 class="display-5 fw-bold mb-2">Verify AITS Certificate</h1>
            <p class="lead text-white-75 mb-0">
                Enter a Certificate ID or scan the certificate QR code to confirm authenticity.
            </p>
        </div>
    </section>

    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-9 col-lg-7">
                    <div class="aits-card p-4 p-md-5 mb-4">
                        <form method="GET" action="verify-certificate.php" class="row g-2 align-items-center">
                            <div class="col-sm-8">
                                <label for="verifyCodeInput" class="visually-hidden">Certificate ID</label>
                                <input type="text"
                                       class="form-control aits-input"
                                       id="verifyCodeInput"
                                       name="code"
                                       value="<?php echo aits_esc($code); ?>"
                                       placeholder="Enter Certificate ID (e.g. CERT20260001)"
                                       required>
                            </div>
                            <div class="col-sm-4 d-grid">
                                <button type="submit" class="btn btn-aits-primary rounded-pill py-2 fw-semibold">
                                    Verify Now
                                </button>
                            </div>
                        </form>
                    </div>

                    <?php if ($verifyState === 'valid' && $verifiedDoc !== null): ?>
                        <div class="aits-card p-4 p-md-5 border-success-subtle">
                            <div class="d-flex align-items-center gap-3 mb-4">
                                <div class="aits-icon-box bg-success-subtle text-success">
                                    <i class="bi bi-patch-check-fill" aria-hidden="true"></i>
                                </div>
                                <div>
                                    <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle mb-1">
                                        Verified Valid Certificate
                                    </span>
                                    <h2 class="h4 fw-bold text-navy mb-0"><?php echo aits_esc($verifiedDoc['document_code']); ?></h2>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <div class="p-3 rounded-3 aits-bg-soft border">
                                        <div class="extra-small text-muted text-uppercase fw-semibold">Recipient Name</div>
                                        <div class="fw-bold text-navy"><?php echo aits_esc($verifiedDoc['full_name']); ?></div>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="p-3 rounded-3 aits-bg-soft border">
                                        <div class="extra-small text-muted text-uppercase fw-semibold">Student ID</div>
                                        <div class="fw-bold text-royal"><?php echo aits_esc($verifiedDoc['student_id']); ?></div>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="p-3 rounded-3 aits-bg-soft border">
                                        <div class="extra-small text-muted text-uppercase fw-semibold">Certificate Type</div>
                                        <div class="fw-semibold text-navy"><?php echo aits_esc($typeLabels[$verifiedDoc['document_type']] ?? 'Completion Certificate'); ?></div>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="p-3 rounded-3 aits-bg-soft border">
                                        <div class="extra-small text-muted text-uppercase fw-semibold">Issued Date</div>
                                        <div class="fw-semibold text-navy"><?php echo aits_esc(date('d M Y', strtotime((string)$verifiedDoc['issued_at']))); ?></div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="p-3 rounded-3 aits-bg-soft border">
                                        <div class="extra-small text-muted text-uppercase fw-semibold">Program / Title</div>
                                        <div class="fw-bold text-navy"><?php echo aits_esc($verifiedDoc['program_title']); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php elseif ($verifyState === 'invalid'): ?>
                        <div class="alert alert-danger rounded-4 p-4" role="alert">
                            <h2 class="h5 fw-bold mb-1"><i class="bi bi-x-circle-fill me-2" aria-hidden="true"></i>Certificate Not Found or Invalid</h2>
                            <p class="small mb-0">No active certificate matched ID <strong><?php echo aits_esc($code); ?></strong> with the supplied verification parameters.</p>
                        </div>
                    <?php elseif ($verifyState === 'error'): ?>
                        <div class="alert alert-warning rounded-4 p-4" role="status">
                            Unable to check certificate records right now. Please try again later.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
