<?php
/**
 * AITS – Atharva IT Services
 * Protected & Guest ATS Resume PDF Download / Preview Endpoint
 */

require_once __DIR__ . '/includes/resume_pdf.php';

aits_start_session();

$wantsJson = (
    str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
    || (string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch'
);

$respondError = static function (int $status, string $message, array $errors = []) use ($wantsJson): void {
    http_response_code($status);
    if ($wantsJson) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'ok'      => false,
            'message' => $message,
            'errors'  => $errors,
        ]);
        exit;
    }

    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>PDF Generation Error | AITS</title>'
        . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>'
        . '<body class="bg-light py-5"><div class="container" style="max-width:640px">'
        . '<div class="card border-0 shadow-sm rounded-4 p-4">'
        . '<h1 class="h4 fw-bold text-danger mb-2">Unable to Generate Resume PDF</h1>'
        . '<p class="text-secondary mb-3">' . aits_esc($message) . '</p>';
    if (!empty($errors)) {
        echo '<ul class="small text-danger mb-3">';
        foreach ($errors as $err) {
            echo '<li>' . aits_esc($err) . '</li>';
        }
        echo '</ul>';
    }
    echo '<a href="resume-builder.php" class="btn btn-primary rounded-pill px-4">Return to Resume Builder</a>'
        . '</div></div></body></html>';
    exit;
};

// Mode 1: Logged-in student downloading/previewing a saved resume by ID (GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $resumeId = isset($_GET['resume_id']) ? (int)$_GET['resume_id'] : 0;
    if ($resumeId <= 0) {
        $respondError(400, 'Missing or invalid resume reference.');
    }

    $student = aits_require_student_auth();
    try {
        $pdo = aits_get_pdo();
        $resume = aits_get_student_resume($pdo, $resumeId, (int)$student['id']);
        if (!$resume) {
            $respondError(404, 'Saved resume not found or access denied.');
        }

        $validationErrors = aits_validate_resume_for_pdf($resume);
        if (!empty($validationErrors)) {
            $respondError(422, 'Please complete the required resume details before downloading.', $validationErrors);
        }

        $mode = (isset($_GET['mode']) && $_GET['mode'] === 'preview') ? 'I' : 'D';
        aits_render_resume_pdf($resume, $mode);
        exit;
    } catch (Throwable $e) {
        error_log('AITS Resume PDF GET Error: ' . $e->getMessage());
        $respondError(500, 'Unable to generate PDF right now. Please try again.');
    }
}

// Mode 2: Live form submission (POST) — works for both guest users and logged-in students
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $respondError(405, 'Method not allowed.');
}

if (!aits_verify_csrf($_POST['csrf_token'] ?? null)) {
    $respondError(403, 'Security verification failed. Please refresh the Resume Builder and try again.');
}

$rawJson = (string)($_POST['resume_json'] ?? '');
$decoded = json_decode($rawJson, true);
if (!is_array($decoded)) {
    $respondError(400, 'Invalid resume payload submitted.');
}

$data = aits_sanitize_resume_payload($decoded);
$validationErrors = aits_validate_resume_for_pdf($data);
if (!empty($validationErrors)) {
    $respondError(422, 'Please fix the following before generating your PDF:', $validationErrors);
}

$tempPhotoAbs = null;
try {
    // If logged in and referencing a saved resume, preserve saved photo strictly if owned by student
    if (!empty($data['include_photo'])) {
        if (!empty($_FILES['profile_photo']) && (int)($_FILES['profile_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $photoRes = aits_process_resume_photo_upload($_FILES['profile_photo'], false);
            if (!$photoRes['ok']) {
                $respondError(422, (string)$photoRes['error']);
            }
            $tempPhotoAbs = $photoRes['abs_path'] ?? null;
        } elseif (aits_is_student_logged_in() && !empty($data['id'])) {
            $pdo = aits_get_pdo();
            $saved = aits_get_student_resume($pdo, (int)$data['id'], (int)$_SESSION['student_auth']['id']);
            if ($saved && !empty($saved['photo_path'])) {
                $data['photo_path'] = $saved['photo_path'];
            } else {
                $data['photo_path'] = null;
            }
        } else {
            $data['photo_path'] = null;
        }
    } else {
        $data['photo_path'] = null;
    }

    $mode = (isset($_POST['pdf_mode']) && $_POST['pdf_mode'] === 'preview') ? 'I' : 'D';
    aits_render_resume_pdf($data, $mode, $tempPhotoAbs);
    exit;
} catch (Throwable $e) {
    error_log('AITS Resume PDF POST Error: ' . $e->getMessage());
    $respondError(500, 'Unable to generate your PDF right now. Please try again.');
} finally {
    if ($tempPhotoAbs !== null && is_file($tempPhotoAbs)) {
        @unlink($tempPhotoAbs);
    }
}
