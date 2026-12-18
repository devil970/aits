<?php
/**
 * AITS – Atharva IT Services
 * Protected Student Resume Photo Endpoint
 */

require_once __DIR__ . '/includes/resume_helpers.php';

$student = aits_require_student_auth();
$resumeId = isset($_GET['resume_id']) ? (int)$_GET['resume_id'] : 0;

if ($resumeId <= 0) {
    http_response_code(400);
    exit;
}

try {
    $pdo = aits_get_pdo();
    $resume = aits_get_student_resume($pdo, $resumeId, (int)$student['id']);
    if (!$resume || empty($resume['photo_path'])) {
        http_response_code(404);
        exit;
    }

    $abs = aits_resolve_safe_resume_photo($resume['photo_path']);
    if ($abs === null) {
        http_response_code(404);
        exit;
    }

    $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
    $mime = ($ext === 'png') ? 'image/png' : 'image/jpeg';

    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($abs));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=300');
    readfile($abs);
    exit;
} catch (Throwable $e) {
    error_log('AITS Resume Photo Serve Error: ' . $e->getMessage());
    http_response_code(500);
    exit;
}
