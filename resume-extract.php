<?php
/**
 * AITS – Atharva IT Services
 * Protected Resume Upload & Extraction Endpoint (AJAX JSON)
 */

require_once __DIR__ . '/includes/resume_extractor.php';

aits_start_session();

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

$respond = static function (int $status, array $payload): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $respond(405, ['ok' => false, 'message' => 'Method not allowed.']);
}

if (!aits_verify_csrf($_POST['csrf_token'] ?? null)) {
    $respond(403, ['ok' => false, 'message' => 'Security token verification failed. Please refresh the page and try again.']);
}

// Secondary step: parse verified text extracted locally in browser (PDF.js / Tesseract.js fallback)
if (($_POST['action'] ?? '') === 'parse_text') {
    $rawText    = trim((string)($_POST['extracted_text'] ?? ''));
    $parserUsed = aits_resume_clean_str($_POST['parser_used'] ?? 'Browser PDF/OCR Extractor', 100);
    $fileName   = aits_resume_clean_str($_POST['file_name'] ?? 'uploaded_resume', 180);
    $limsRaw    = json_decode((string)($_POST['limitations'] ?? '[]'), true);
    $lims       = is_array($limsRaw) ? array_values(array_filter(array_map('strval', $limsRaw))) : [];

    if (!aits_is_usable_extracted_text($rawText)) {
        $respond(422, [
            'ok'      => false,
            'message' => 'Could not extract enough readable text from this file (even after browser PDF/OCR inspection). Please upload a clearer document or enter details manually.',
        ]);
    }

    $parsed = aits_parse_resume_text_to_fields($rawText);
    $respond(200, [
        'ok'           => true,
        'message'      => 'Your resume details have been extracted. Please review and confirm before continuing.',
        'file_name'    => $fileName,
        'parser_used'  => $parserUsed,
        'limitations'  => $lims,
        'review_items' => $parsed['review_items'],
        'raw_excerpt'  => $parsed['raw_excerpt'],
        'line_count'   => $parsed['line_count'],
    ]);
}

$staged = aits_validate_and_stage_resume_upload($_FILES['resume_file'] ?? null);
if (empty($staged['ok'])) {
    $respond(422, ['ok' => false, 'message' => (string)$staged['error']]);
}

$tmpPath = (string)$staged['tmp_path'];

try {
    $extracted = aits_extract_raw_text_from_staged_file($staged);
    if (empty($extracted['ok'])) {
        $respond(422, [
            'ok'                    => false,
            'needs_client_fallback' => !empty($extracted['needs_client_fallback']),
            'fallback_mode'         => (string)($extracted['fallback_mode'] ?? ''),
            'file_name'             => $staged['original_name'],
            'message'               => (string)$extracted['error'],
            'limitations'           => $extracted['limitations'] ?? [],
        ]);
    }

    $parsed = aits_parse_resume_text_to_fields((string)$extracted['text']);
    if (empty($parsed['review_items'])) {
        $respond(422, [
            'ok'          => false,
            'message'     => 'Text was read from the document, but no recognizable resume fields (name, email, phone, skills, or sections) could be structured automatically. Please enter your details manually.',
            'parser_used' => $extracted['parser'],
            'limitations' => $extracted['limitations'] ?? [],
        ]);
    }

    $respond(200, [
        'ok'             => true,
        'message'        => 'Your resume details have been extracted. Please review and confirm before continuing.',
        'file_name'      => $staged['original_name'],
        'parser_used'    => $extracted['parser'],
        'limitations'    => $extracted['limitations'] ?? [],
        'review_items'   => $parsed['review_items'],
        'raw_excerpt'    => $parsed['raw_excerpt'],
        'line_count'     => $parsed['line_count'],
    ]);
} catch (Throwable $e) {
    error_log('AITS Resume Extract Error: ' . $e->getMessage());
    $respond(500, ['ok' => false, 'message' => 'Unable to process the uploaded resume right now. Please try another format or enter details manually.']);
} finally {
    // Never retain uploaded guest/student temp files after extraction
    if ($tmpPath !== '' && is_file($tmpPath)) {
        @unlink($tmpPath);
    }
}
