<?php
/**
 * AITS – Atharva IT Services
 * Protected Document Download Endpoint (Offer Letters & Certificates PDF)
 *
 * Only streams documents to the authenticated student who owns the record
 * or an authenticated AITS administrator.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mailer.php';

aits_start_session();

$isAdmin   = aits_is_admin_logged_in();
$isStudent = aits_is_student_logged_in();

if (!$isAdmin && !$isStudent) {
    header('Location: student-login.php?auth_required=1');
    exit;
}

if ($isAdmin) {
    $currentAdmin = aits_require_admin_auth();
}
if ($isStudent && !$isAdmin) {
    $currentStudent = aits_require_student_auth();
}

$docCode = trim((string)($_GET['code'] ?? ''));
if ($docCode === '' || preg_match('/^[A-Za-z0-9\-_]{3,32}$/', $docCode) !== 1) {
    http_response_code(400);
    exit('Invalid document code.');
}

try {
    $pdo = aits_get_pdo();
    if (!aits_table_exists($pdo, 'student_documents')) {
        http_response_code(404);
        exit('Document storage is not initialized.');
    }

    $stmt = $pdo->prepare(
        "SELECT d.*, s.student_id
         FROM student_documents d
         INNER JOIN students s ON s.id = d.student_id_fk
         WHERE d.document_code = :code AND d.status = 'active'
         LIMIT 1"
    );
    $stmt->execute([':code' => $docCode]);
    $doc = $stmt->fetch();

    if (!$doc) {
        http_response_code(404);
        exit('Requested document was not found or has been revoked.');
    }

    if (!$isAdmin && (int)$doc['student_id_fk'] !== (int)($_SESSION['student_auth']['id'] ?? 0)) {
        http_response_code(403);
        exit('Access denied: you are not authorized to download this document.');
    }

    $absFile = aits_resolve_safe_attachment((string)$doc['file_path']);
    if ($absFile === null) {
        http_response_code(404);
        exit('PDF file not found on server.');
    }

    $downloadName = preg_replace('/[^A-Za-z0-9\-_.]/', '_', basename($absFile));
    $disposition  = (isset($_GET['inline']) && $_GET['inline'] === '1') ? 'inline' : 'attachment';

    aits_log_security_event(
        $pdo,
        'document_downloaded',
        $isAdmin ? 'admin' : 'student',
        $isAdmin ? (string)($currentAdmin['username'] ?? 'admin') : (string)($doc['student_id'] ?? 'student'),
        'success',
        (string)$doc['document_code'],
        'Protected PDF downloaded (' . $disposition . ')'
    );

    header('Content-Type: application/pdf');
    header('Content-Disposition: ' . $disposition . '; filename="' . $downloadName . '"');
    header('Content-Length: ' . filesize($absFile));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store, max-age=0');

    readfile($absFile);
    exit;
} catch (Throwable $e) {
    error_log('AITS Document Download Error: ' . $e->getMessage());
    http_response_code(500);
    exit('Unable to stream document right now.');
}
