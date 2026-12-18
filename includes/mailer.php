<?php
/**
 * AITS – Atharva IT Services
 * PHPMailer Hostinger SMTP Delivery, Logging & Batch Queue Service
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/smtp.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/email_templates.php';
require_once __DIR__ . '/auth.php';

/**
 * Load effective SMTP settings from DB (falling back to config/smtp.php constants).
 */
function aits_load_smtp_settings(PDO $pdo): array
{
    $settings = [
        'mail_driver'          => AITS_MAIL_DRIVER,
        'hostinger_api_url'    => AITS_HOSTINGER_API_URL,
        'hostinger_api_key'    => AITS_HOSTINGER_API_KEY,
        'hostinger_mailbox_id' => AITS_HOSTINGER_MAILBOX_ID,
        'smtp_host'            => AITS_SMTP_HOST,
        'smtp_port'            => AITS_SMTP_PORT,
        'smtp_encryption'      => AITS_SMTP_ENCRYPTION,
        'smtp_username'        => AITS_SMTP_USERNAME,
        'smtp_password'        => AITS_SMTP_PASSWORD,
        'from_email'           => AITS_SMTP_FROM_EMAIL,
        'from_name'            => AITS_SMTP_FROM_NAME,
        'daily_limit'          => 100,
        'batch_size'           => 15,
        'has_db_password'      => false,
    ];

    if (!aits_table_exists($pdo, 'email_settings')) {
        return $settings;
    }

    $stmt = $pdo->query('SELECT * FROM email_settings WHERE id = 1 LIMIT 1');
    $row = $stmt ? $stmt->fetch() : false;

    if (is_array($row)) {
        if (!empty($row['smtp_host']))       $settings['smtp_host']       = (string)$row['smtp_host'];
        if (!empty($row['smtp_port']))       $settings['smtp_port']       = (int)$row['smtp_port'];
        if (!empty($row['smtp_encryption'])) $settings['smtp_encryption'] = (string)$row['smtp_encryption'];
        if (!empty($row['smtp_username']))   $settings['smtp_username']   = (string)$row['smtp_username'];
        if (!empty($row['from_email']))      $settings['from_email']      = (string)$row['from_email'];
        if (!empty($row['from_name']))       $settings['from_name']       = (string)$row['from_name'];
        if (!empty($row['daily_limit']))     $settings['daily_limit']     = max(1, (int)$row['daily_limit']);
        if (!empty($row['batch_size']))      $settings['batch_size']      = max(1, (int)$row['batch_size']);

        if (!empty($row['smtp_password_enc'])) {
            $decrypted = aits_decrypt_secret((string)$row['smtp_password_enc']);
            if ($decrypted !== '') {
                $settings['smtp_password'] = $decrypted;
                $settings['has_db_password'] = true;
            }
        }
    }

    return $settings;
}

/**
 * Configure a PHPMailer instance for Hostinger SMTP (SSL 465 or STARTTLS 587).
 */
function aits_build_phpmailer(array $smtp): PHPMailer
{
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = $smtp['smtp_host'];
    $mail->Port       = (int)$smtp['smtp_port'];
    $mail->SMTPAuth   = true;
    $mail->Username   = $smtp['smtp_username'];
    $mail->Password   = $smtp['smtp_password'];
    $mail->Timeout    = 15;
    $mail->CharSet    = 'UTF-8';
    $mail->Encoding   = 'base64';
    $mail->SMTPDebug  = 0;

    $enc = strtolower((string)$smtp['smtp_encryption']);
    if ($enc === 'tls' || (int)$smtp['smtp_port'] === 587) {
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    } else {
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    }

    $mail->setFrom($smtp['from_email'], $smtp['from_name']);
    $mail->addReplyTo($smtp['from_email'], $smtp['from_name']);
    return $mail;
}

/**
 * Resolve Hostinger Mail API mailbox resourceId via /api/v1/me when not preset.
 */
function aits_hostinger_api_me(string $apiUrl, string $apiKey): array
{
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'message' => 'PHP cURL extension is required for Hostinger Mail API.'];
    }

    $ch = curl_init(rtrim($apiUrl, '/') . '/api/v1/me');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $apiKey,
            'Accept: application/json',
        ],
    ]);
    $rawBody  = curl_exec($ch);
    $curlErr  = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($rawBody === false) {
        return ['ok' => false, 'message' => 'Hostinger Mail API connection failed: ' . $curlErr];
    }
    $decoded = json_decode($rawBody, true);
    if ($httpCode < 200 || $httpCode >= 300 || !is_array($decoded)) {
        return ['ok' => false, 'message' => "Hostinger Mail API HTTP {$httpCode}: " . $rawBody];
    }

    return ['ok' => true, 'data' => $decoded['data'] ?? $decoded];
}

/**
 * Send an email via Hostinger Mail REST API (/api/v1/mailboxes/{id}/send).
 */
function aits_send_via_hostinger_api(
    array $smtp,
    string $recipientEmail,
    string $subject,
    string $htmlBody,
    string $textBody,
    ?string $absAttachment = null
): array {
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'message' => 'PHP cURL extension is required for Hostinger Mail API.'];
    }

    $apiUrl    = rtrim((string)$smtp['hostinger_api_url'], '/');
    $apiKey    = trim((string)$smtp['hostinger_api_key']);
    $mailboxId = trim((string)$smtp['hostinger_mailbox_id']);

    if ($apiKey === '') {
        return ['ok' => false, 'message' => 'Hostinger Mail API key is not configured.'];
    }

    if ($mailboxId === '') {
        $me = aits_hostinger_api_me($apiUrl, $apiKey);
        if (!$me['ok']) {
            return $me;
        }
        $mailboxes = $me['data']['mailboxes'] ?? [];
        foreach ($mailboxes as $mb) {
            if (!empty($mb['resourceId'])) {
                $mailboxId = (string)$mb['resourceId'];
                if (strcasecmp((string)($mb['address'] ?? ''), (string)$smtp['from_email']) === 0) {
                    break;
                }
            }
        }
        if ($mailboxId === '') {
            return ['ok' => false, 'message' => 'No managed mailbox found for this Hostinger Mail API key.'];
        }
    }

    $attachments = [];

    $logoFile = dirname(__DIR__) . '/assets/images/aits-logo-sm.png';
    if (is_file($logoFile) && str_contains($htmlBody, 'cid:aits-logo')) {
        $logoBytes = @file_get_contents($logoFile);
        if ($logoBytes !== false) {
            $attachments[] = [
                'filename'    => 'aits-logo.png',
                'content'     => base64_encode($logoBytes),
                'contentType' => 'image/png',
                'encoding'    => 'base64',
                'cid'         => 'aits-logo',
            ];
        }
    }

    if ($absAttachment !== null && is_file($absAttachment)) {
        $pdfBytes = @file_get_contents($absAttachment);
        if ($pdfBytes !== false) {
            $attachments[] = [
                'filename'    => basename($absAttachment),
                'content'     => base64_encode($pdfBytes),
                'contentType' => 'application/pdf',
                'encoding'    => 'base64',
            ];
        }
    }

    $payload = [
        'to'          => [$recipientEmail],
        'displayName' => (string)$smtp['from_name'],
        'subject'     => $subject,
        'html'        => $htmlBody,
        'text'        => $textBody !== '' ? $textBody : strip_tags($htmlBody),
    ];
    if (!empty($attachments)) {
        $payload['attachments'] = $attachments;
    }

    $endpoint = $apiUrl . '/api/v1/mailboxes/' . rawurlencode($mailboxId) . '/send';
    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
            'Accept: application/json',
        ],
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
    ]);

    $rawResp  = curl_exec($ch);
    $curlErr  = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($rawResp === false) {
        return ['ok' => false, 'message' => 'Hostinger Mail API request error: ' . $curlErr];
    }

    if ($httpCode >= 200 && $httpCode < 300) {
        return ['ok' => true, 'message' => 'Email accepted for delivery via Hostinger Mail API.'];
    }

    return ['ok' => false, 'message' => "Hostinger Mail API HTTP {$httpCode}: " . $rawResp];
}

/**
 * Test live Mail API or SMTP handshake & authentication against Hostinger.
 */
function aits_test_smtp_connection(PDO $pdo): array
{
    $smtp = aits_load_smtp_settings($pdo);

    if ($smtp['mail_driver'] === 'hostinger_api' && trim((string)$smtp['hostinger_api_key']) !== '') {
        $me = aits_hostinger_api_me((string)$smtp['hostinger_api_url'], (string)$smtp['hostinger_api_key']);
        if (!$me['ok']) {
            return $me;
        }
        $mailboxes = $me['data']['mailboxes'] ?? [];
        $addr = $mailboxes[0]['address'] ?? $smtp['from_email'];
        $mbId = $mailboxes[0]['resourceId'] ?? $smtp['hostinger_mailbox_id'];
        return [
            'ok'      => true,
            'message' => sprintf('Hostinger Mail API connected for %s (Mailbox ID: %s).', $addr, $mbId),
        ];
    }

    if (trim((string)$smtp['smtp_password']) === '') {
        return ['ok' => false, 'message' => 'SMTP password is not configured yet. Save your mailbox password first.'];
    }

    try {
        $mail = aits_build_phpmailer($smtp);
        $connected = $mail->smtpConnect();
        if ($connected) {
            $mail->smtpClose();
            return [
                'ok'      => true,
                'message' => sprintf('Connected and authenticated successfully to %s:%d (%s).', $smtp['smtp_host'], $smtp['smtp_port'], strtoupper($smtp['smtp_encryption'])),
            ];
        }
        return ['ok' => false, 'message' => 'SMTP connection failed without an exception message.'];
    } catch (PHPMailerException $e) {
        return ['ok' => false, 'message' => 'SMTP connection error: ' . $e->getMessage()];
    } catch (Throwable $e) {
        return ['ok' => false, 'message' => 'SMTP connection error: ' . $e->getMessage()];
    }
}

/**
 * Validate a relative attachment path strictly inside storage/documents/.
 */
function aits_resolve_safe_attachment(?string $relPath): ?string
{
    if ($relPath === null || trim($relPath) === '') {
        return null;
    }
    $docsRoot = realpath(dirname(__DIR__) . '/storage/documents');
    $target   = realpath(dirname(__DIR__) . '/' . ltrim($relPath, '/\\'));
    if ($docsRoot === false || $target === false) {
        return null;
    }
    if (!str_starts_with($target, $docsRoot . DIRECTORY_SEPARATOR) && $target !== $docsRoot) {
        return null;
    }
    return is_file($target) ? $target : null;
}

/**
 * Fetch notification preference & custom template overrides.
 */
function aits_get_notification_pref(PDO $pdo, string $type): ?array
{
    if (!aits_table_exists($pdo, 'email_notification_preferences')) {
        return ['is_enabled' => 1, 'custom_subject' => null, 'custom_intro' => null];
    }
    $stmt = $pdo->prepare('SELECT * FROM email_notification_preferences WHERE notification_type = :t LIMIT 1');
    $stmt->execute([':t' => $type]);
    $row = $stmt->fetch();
    return is_array($row) ? $row : null;
}

/**
 * Count emails sent today to enforce Hostinger mailbox rate limits.
 */
function aits_count_emails_sent_today(PDO $pdo): int
{
    if (!aits_table_exists($pdo, 'email_logs')) {
        return 0;
    }
    $stmt = $pdo->query("SELECT COUNT(*) FROM email_logs WHERE status = 'sent' AND sent_at >= CURDATE()");
    return (int)$stmt->fetchColumn();
}

/**
 * Record or update an email_logs entry and mirror payload to email_queue for safe retries.
 */
function aits_send_raw_smtp(
    PDO $pdo,
    string $recipientEmail,
    string $recipientName,
    string $subject,
    string $htmlBody,
    string $textBody,
    string $notificationType,
    ?string $studentId = null,
    ?string $attachmentRef = null,
    ?string $eventKey = null,
    bool $bypassDailyLimit = false,
    bool $skipQueueMirror = false
): array {
    $recipientEmail = trim($recipientEmail);
    if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'message' => 'Invalid recipient email address.'];
    }

    // Policy: Do NOT send certificates or certificate PDFs via email (Offer Letters & other notifications only)
    $blockedCertTypes = ['internship_certificate_issued', 'training_certificate_issued', 'project_certificate_issued'];
    if (in_array($notificationType, $blockedCertTypes, true)
        || ($attachmentRef !== null && str_contains(basename($attachmentRef), 'cert_'))) {
        return [
            'ok'       => false,
            'disabled' => true,
            'message'  => 'Certificate delivery via email is disabled. Certificates are available in the Student Dashboard only.',
        ];
    }

    $hasLogs  = aits_table_exists($pdo, 'email_logs');
    $hasQueue = aits_table_exists($pdo, 'email_queue');

    // Prevent duplicate delivery when the same event is processed again
    $existingLogId = null;
    if ($hasLogs && $eventKey !== null && $eventKey !== '') {
        $chk = $pdo->prepare('SELECT id, status, retry_count FROM email_logs WHERE event_key = :ek LIMIT 1');
        $chk->execute([':ek' => $eventKey]);
        $existing = $chk->fetch();
        if ($existing) {
            if ($existing['status'] === 'sent') {
                return ['ok' => true, 'skipped' => true, 'message' => 'Duplicate event skipped (already sent).'];
            }
            $existingLogId = (int)$existing['id'];
        }
    }

    $smtp = aits_load_smtp_settings($pdo);

    // Check daily limit
    if (!$bypassDailyLimit && aits_count_emails_sent_today($pdo) >= $smtp['daily_limit']) {
        $errMsg = 'Daily SMTP sending limit (' . $smtp['daily_limit'] . ') reached. Queued for later batch delivery.';
        if ($hasQueue && !$skipQueueMirror) {
            $qStmt = $pdo->prepare(
                'INSERT INTO email_queue (student_id, recipient_email, recipient_name, subject, notification_type, event_key, body_html, body_text, attachment_reference, status, last_error)
                 VALUES (:sid, :email, :name, :subj, :type, :ek, :html, :txt, :att, :st, :err)
                 ON DUPLICATE KEY UPDATE last_error = VALUES(last_error), status = :st2'
            );
            $qStmt->execute([
                ':sid'   => $studentId,
                ':email' => $recipientEmail,
                ':name'  => $recipientName,
                ':subj'  => $subject,
                ':type'  => $notificationType,
                ':ek'    => $eventKey,
                ':html'  => $htmlBody,
                ':txt'   => $textBody,
                ':att'   => $attachmentRef,
                ':st'    => 'pending',
                ':err'   => $errMsg,
                ':st2'   => 'pending',
            ]);
        }
        return ['ok' => false, 'queued' => true, 'message' => $errMsg];
    }

    // Create initial log row as 'queued' BEFORE attempting SMTP
    $logId = $existingLogId;
    if ($hasLogs) {
        if ($logId === null) {
            $ins = $pdo->prepare(
                "INSERT INTO email_logs (student_id, recipient_email, subject, notification_type, event_key, attachment_reference, status, retry_count)
                 VALUES (:sid, :email, :subj, :type, :ek, :att, 'queued', 0)"
            );
            $ins->execute([
                ':sid'   => $studentId,
                ':email' => $recipientEmail,
                ':subj'  => mb_substr($subject, 0, 255),
                ':type'  => $notificationType,
                ':ek'    => $eventKey,
                ':att'   => $attachmentRef,
            ]);
            $logId = (int)$pdo->lastInsertId();
        } else {
            $pdo->prepare("UPDATE email_logs SET status = 'queued', retry_count = retry_count + 1, error_message = NULL WHERE id = :id")
                ->execute([':id' => $logId]);
        }
    }

    // Mirror payload into email_queue (without sensitive reset tokens!) so failed emails can be retried
    if ($hasQueue && !$skipQueueMirror && $notificationType !== 'password_reset') {
        $qMirror = $pdo->prepare(
            "INSERT INTO email_queue (student_id, recipient_email, recipient_name, subject, notification_type, event_key, body_html, body_text, attachment_reference, status, attempts)
             VALUES (:sid, :email, :name, :subj, :type, :ek, :html, :txt, :att, 'processing', 1)
             ON DUPLICATE KEY UPDATE body_html = VALUES(body_html), body_text = VALUES(body_text), attachment_reference = VALUES(attachment_reference), status = 'processing', attempts = attempts + 1"
        );
        $qMirror->execute([
            ':sid'   => $studentId,
            ':email' => $recipientEmail,
            ':name'  => $recipientName,
            ':subj'  => mb_substr($subject, 0, 255),
            ':type'  => $notificationType,
            ':ek'    => $eventKey ?: ('log_' . ($logId ?? bin2hex(random_bytes(8)))),
            ':html'  => $htmlBody,
            ':txt'   => $textBody,
            ':att'   => $attachmentRef,
        ]);
    }

    // Never mark sent before Hostinger API or SMTP confirms success
    $errorMsg = '';
    $sentOk   = false;
    $absAttachment = aits_resolve_safe_attachment($attachmentRef);

    if ($smtp['mail_driver'] === 'hostinger_api' && trim((string)$smtp['hostinger_api_key']) !== '') {
        $apiRes = aits_send_via_hostinger_api($smtp, $recipientEmail, $subject, $htmlBody, $textBody, $absAttachment);
        $sentOk = !empty($apiRes['ok']);
        if (!$sentOk) {
            $errorMsg = (string)($apiRes['message'] ?? 'Hostinger Mail API delivery failed.');
        }
    } elseif (trim((string)$smtp['smtp_password']) === '') {
        $errorMsg = 'SMTP password is not configured in config/smtp.php or Admin SMTP Settings.';
    } else {
        try {
            $mail = aits_build_phpmailer($smtp);
            $mail->addAddress($recipientEmail, $recipientName);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = $textBody !== '' ? $textBody : strip_tags($htmlBody);

            $logoFile = dirname(__DIR__) . '/assets/images/aits-logo-sm.png';
            if (is_file($logoFile) && str_contains($htmlBody, 'cid:aits-logo')) {
                $mail->addEmbeddedImage($logoFile, 'aits-logo', 'aits-logo.png');
            }

            if ($absAttachment !== null) {
                $mail->addAttachment($absAttachment);
            }

            $sentOk = $mail->send();
            if (!$sentOk) {
                $errorMsg = 'PHPMailer send() returned false.';
            }
        } catch (PHPMailerException $e) {
            $errorMsg = $e->getMessage();
        } catch (Throwable $e) {
            $errorMsg = $e->getMessage();
        }
    }

    // Scrub secrets if they ever appeared in an exception/response trace
    foreach ([$smtp['smtp_password'], $smtp['hostinger_api_key']] as $secretVal) {
        if ($secretVal !== '') {
            $errorMsg = str_replace($secretVal, '***', $errorMsg);
        }
    }

    if ($hasLogs && $logId !== null) {
        if ($sentOk) {
            $pdo->prepare("UPDATE email_logs SET status = 'sent', sent_at = NOW(), error_message = NULL WHERE id = :id")
                ->execute([':id' => $logId]);
        } else {
            $pdo->prepare("UPDATE email_logs SET status = 'failed', error_message = :err WHERE id = :id")
                ->execute([':err' => mb_substr($errorMsg, 0, 2000), ':id' => $logId]);
        }
    }

    if ($hasQueue && !$skipQueueMirror && $notificationType !== 'password_reset') {
        $ekUpdate = $eventKey ?: ('log_' . ($logId ?? ''));
        if ($ekUpdate !== '') {
            $pdo->prepare("UPDATE email_queue SET status = :st, last_error = :err WHERE event_key = :ek")
                ->execute([
                    ':st'  => $sentOk ? 'sent' : 'failed',
                    ':err' => $sentOk ? null : mb_substr($errorMsg, 0, 2000),
                    ':ek'  => $ekUpdate,
                ]);
        }
    }

    return [
        'ok'      => $sentOk,
        'log_id'  => $logId,
        'message' => $sentOk ? 'Email sent via Hostinger SMTP.' : $errorMsg,
    ];
}

/**
 * High-level helper to render a typed template, respect category preferences, and send via SMTP.
 */
function aits_send_notification(PDO $pdo, string $type, string $recipientEmail, string $recipientName, array $data = [], array $options = []): array
{
    $force = !empty($options['force']);
    $pref  = aits_get_notification_pref($pdo, $type);

    if (!$force && $pref !== null && (int)$pref['is_enabled'] === 0) {
        return ['ok' => false, 'disabled' => true, 'message' => "Notification category '{$type}' is disabled in Admin Settings."];
    }

    $data['base_url'] = $data['base_url'] ?? aits_base_url();
    $rendered = aits_render_email_template($type, $data, $pref);

    return aits_send_raw_smtp(
        $pdo,
        $recipientEmail,
        $recipientName,
        $rendered['subject'],
        $rendered['html'],
        $rendered['text'],
        $type,
        $data['student_id'] ?? null,
        $options['attachment'] ?? null,
        $options['event_key'] ?? null,
        !empty($options['bypass_limit'])
    );
}

/**
 * Retry a failed email log safely using its stored queue payload.
 */
function aits_retry_failed_email(PDO $pdo, int $logId): array
{
    $stmt = $pdo->prepare('SELECT * FROM email_logs WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $logId]);
    $log = $stmt->fetch();

    if (!$log) {
        return ['ok' => false, 'message' => 'Email log entry not found.'];
    }
    if ($log['status'] === 'sent') {
        return ['ok' => true, 'message' => 'This email was already sent successfully.'];
    }
    if ((int)$log['retry_count'] >= 5) {
        return ['ok' => false, 'message' => 'Maximum retry limit (5) reached for this log entry.'];
    }

    $ek = !empty($log['event_key']) ? (string)$log['event_key'] : ('log_' . $logId);
    $qStmt = $pdo->prepare('SELECT * FROM email_queue WHERE event_key = :ek LIMIT 1');
    $qStmt->execute([':ek' => $ek]);
    $qRow = $qStmt->fetch();

    if (!$qRow) {
        return ['ok' => false, 'message' => 'No retryable email payload exists for this log entry (e.g. password reset links are not stored for security).'];
    }

    return aits_send_raw_smtp(
        $pdo,
        (string)$qRow['recipient_email'],
        (string)$qRow['recipient_name'],
        (string)$qRow['subject'],
        (string)$qRow['body_html'],
        (string)($qRow['body_text'] ?? ''),
        (string)$qRow['notification_type'],
        $qRow['student_id'] ?: null,
        $qRow['attachment_reference'] ?: null,
        $log['event_key'] ?: null,
        false,
        true
    );
}

/**
 * Queue an announcement for controlled batch delivery.
 */
function aits_queue_announcement_for_students(PDO $pdo, array $students, string $title, string $message): int
{
    $batchId = bin2hex(random_bytes(6));
    $queuedCount = 0;

    $stmt = $pdo->prepare(
        "INSERT INTO email_queue (student_id, recipient_email, recipient_name, subject, notification_type, event_key, body_html, body_text, status)
         VALUES (:sid, :email, :name, :subj, 'announcement', :ek, :html, :txt, 'pending')"
    );

    $pref = aits_get_notification_pref($pdo, 'announcement');
    if ($pref !== null && (int)$pref['is_enabled'] === 0) {
        throw new RuntimeException('Announcement notifications are currently disabled in Email Settings.');
    }

    $baseUrl = aits_base_url();

    foreach ($students as $stu) {
        $email = trim((string)($stu['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            continue;
        }
        $rendered = aits_render_email_template('announcement', [
            'student_name'       => (string)$stu['full_name'],
            'student_id'         => (string)$stu['student_id'],
            'announcement_title' => $title,
            'announcement_body'  => $message,
            'base_url'           => $baseUrl,
        ], $pref);

        $eventKey = 'ann_' . $batchId . '_' . (int)$stu['id'];
        $stmt->execute([
            ':sid'   => (string)$stu['student_id'],
            ':email' => $email,
            ':name'  => (string)$stu['full_name'],
            ':subj'  => mb_substr($rendered['subject'], 0, 255),
            ':ek'    => $eventKey,
            ':html'  => $rendered['html'],
            ':txt'   => $rendered['text'],
        ]);
        $queuedCount++;
    }

    return $queuedCount;
}

/**
 * Process a controlled batch of pending queued emails respecting Hostinger limits.
 */
function aits_process_email_queue_batch(PDO $pdo): array
{
    $smtp = aits_load_smtp_settings($pdo);
    $batchSize = max(1, min(50, (int)$smtp['batch_size']));
    $remainingToday = max(0, (int)$smtp['daily_limit'] - aits_count_emails_sent_today($pdo));

    if ($remainingToday <= 0) {
        return ['sent' => 0, 'failed' => 0, 'message' => 'Daily Hostinger sending limit reached for today.'];
    }

    $limit = min($batchSize, $remainingToday);
    $stmt = $pdo->prepare(
        "SELECT * FROM email_queue
         WHERE status = 'pending' AND scheduled_at <= NOW()
         ORDER BY id ASC
         LIMIT :lim"
    );
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    $sentCount = 0;
    $failCount = 0;

    foreach ($rows as $row) {
        $res = aits_send_raw_smtp(
            $pdo,
            (string)$row['recipient_email'],
            (string)$row['recipient_name'],
            (string)$row['subject'],
            (string)$row['body_html'],
            (string)($row['body_text'] ?? ''),
            (string)$row['notification_type'],
            $row['student_id'] ?: null,
            $row['attachment_reference'] ?: null,
            $row['event_key'] ?: null,
            false,
            true
        );

        $pdo->prepare('UPDATE email_queue SET status = :st, attempts = attempts + 1, last_error = :err WHERE id = :id')
            ->execute([
                ':st'  => !empty($res['ok']) ? 'sent' : 'failed',
                ':err' => !empty($res['ok']) ? null : mb_substr((string)$res['message'], 0, 2000),
                ':id'  => (int)$row['id'],
            ]);

        if (!empty($res['ok'])) {
            $sentCount++;
        } else {
            $failCount++;
        }
    }

    return [
        'sent'    => $sentCount,
        'failed'  => $failCount,
        'message' => "Processed batch: {$sentCount} sent, {$failCount} failed.",
    ];
}
