<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mailer.php';
require_once __DIR__ . '/includes/pdf_generator.php';

$admin = aits_require_admin_auth();
$pdo   = aits_get_pdo();

$tabs = [
    'approvals'     => ['label' => 'Approvals & Certificates', 'icon' => 'bi-patch-check'],
    'smtp'          => ['label' => 'SMTP & Test Email',        'icon' => 'bi-hdd-network'],
    'logs'          => ['label' => 'Email Logs',               'icon' => 'bi-journal-text'],
    'announcements' => ['label' => 'Announcements & Queue',    'icon' => 'bi-megaphone'],
    'templates'     => ['label' => 'Categories & Templates',   'icon' => 'bi-sliders'],
];

$activeTab = isset($_GET['tab']) ? trim((string)$_GET['tab']) : 'approvals';
if (!array_key_exists($activeTab, $tabs)) {
    $activeTab = 'approvals';
}

$flashSuccess = '';
if (!empty($_SESSION['admin_email_flash_success'])) {
    $flashSuccess = (string)$_SESSION['admin_email_flash_success'];
    unset($_SESSION['admin_email_flash_success']);
}

$flashError = '';
if (!empty($_SESSION['admin_email_flash_error'])) {
    $flashError = (string)$_SESSION['admin_email_flash_error'];
    unset($_SESSION['admin_email_flash_error']);
}

// Handle Admin POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim((string)($_POST['action'] ?? ''));

    if (!aits_verify_csrf($_POST['csrf_token'] ?? null)) {
        $_SESSION['admin_email_flash_error'] = 'Security token verification failed. Please try again.';
        header('Location: admin-email.php?tab=' . urlencode($activeTab));
        exit;
    }

    try {
        // 1. Save SMTP Settings
        if ($action === 'save_smtp_settings') {
            aits_require_admin_capability($pdo, $admin, 'manage_emails');
            $activeTab = 'smtp';
            $host  = trim((string)($_POST['smtp_host'] ?? 'smtp.hostinger.com'));
            $port  = (int)($_POST['smtp_port'] ?? 465);
            $enc   = strtolower(trim((string)($_POST['smtp_encryption'] ?? 'ssl')));
            $user  = trim((string)($_POST['smtp_username'] ?? ''));
            $pass  = (string)($_POST['smtp_password'] ?? '');
            $fromE = trim((string)($_POST['from_email'] ?? ''));
            $fromN = trim((string)($_POST['from_name'] ?? 'AITS – Atharva IT Services'));
            $limit = max(1, min(1000, (int)($_POST['daily_limit'] ?? 100)));
            $batch = max(1, min(50, (int)($_POST['batch_size'] ?? 15)));

            if (!in_array($enc, ['ssl', 'tls'], true)) {
                $enc = 'ssl';
            }
            if (!filter_var($user, FILTER_VALIDATE_EMAIL) || !filter_var($fromE, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Please enter valid email addresses for SMTP Username and From Email.');
            }

            if ($pass !== '') {
                $encPass = aits_encrypt_secret($pass);
                $stmt = $pdo->prepare(
                    'UPDATE email_settings
                     SET smtp_host = :h, smtp_port = :p, smtp_encryption = :e, smtp_username = :u,
                         smtp_password_enc = :pw, from_email = :fe, from_name = :fn, daily_limit = :dl, batch_size = :bs
                     WHERE id = 1'
                );
                $stmt->execute([
                    ':h' => $host, ':p' => $port, ':e' => $enc, ':u' => $user,
                    ':pw' => $encPass, ':fe' => $fromE, ':fn' => $fromN, ':dl' => $limit, ':bs' => $batch,
                ]);
            } else {
                $stmt = $pdo->prepare(
                    'UPDATE email_settings
                     SET smtp_host = :h, smtp_port = :p, smtp_encryption = :e, smtp_username = :u,
                         from_email = :fe, from_name = :fn, daily_limit = :dl, batch_size = :bs
                     WHERE id = 1'
                );
                $stmt->execute([
                    ':h' => $host, ':p' => $port, ':e' => $enc, ':u' => $user,
                    ':fe' => $fromE, ':fn' => $fromN, ':dl' => $limit, ':bs' => $batch,
                ]);
            }

            $_SESSION['admin_email_flash_success'] = 'Hostinger SMTP settings updated securely.';
            header('Location: admin-email.php?tab=smtp');
            exit;
        }

        // 2. Test SMTP Handshake
        if ($action === 'test_smtp_connection') {
            aits_require_admin_capability($pdo, $admin, 'manage_emails');
            $res = aits_test_smtp_connection($pdo);
            if ($res['ok']) {
                $_SESSION['admin_email_flash_success'] = $res['message'];
            } else {
                $_SESSION['admin_email_flash_error'] = $res['message'];
            }
            header('Location: admin-email.php?tab=smtp');
            exit;
        }

        // 3. Send Test Email
        if ($action === 'send_test_email') {
            aits_require_admin_capability($pdo, $admin, 'manage_emails');
            $testTo = trim((string)($_POST['test_recipient'] ?? ''));
            $smtp   = aits_load_smtp_settings($pdo);
            $res = aits_send_notification(
                $pdo,
                'smtp_test',
                $testTo,
                $admin['full_name'],
                [
                    'smtp_host'       => $smtp['smtp_host'],
                    'smtp_port'       => $smtp['smtp_port'],
                    'smtp_encryption' => $smtp['smtp_encryption'],
                ],
                ['force' => true, 'bypass_limit' => true]
            );
            if ($res['ok']) {
                $_SESSION['admin_email_flash_success'] = "Test email sent to {$testTo} via Hostinger SMTP.";
            } else {
                $_SESSION['admin_email_flash_error'] = 'Test email failed: ' . $res['message'];
            }
            header('Location: admin-email.php?tab=smtp');
            exit;
        }

        // 4. Approve Application + Generate Offer Letter PDF + Email Student
        if ($action === 'approve_application') {
            aits_require_admin_capability($pdo, $admin, 'issue_documents');
            $appId    = (int)($_POST['application_id'] ?? 0);
            $duration = trim((string)($_POST['duration_text'] ?? '4 – 8 Weeks'));
            $attachPdf = !empty($_POST['attach_pdf']);

            $stmt = $pdo->prepare(
                'SELECT a.*, s.id AS s_pk, s.student_id, s.full_name, s.email, s.course, s.college_name
                 FROM student_applications a
                 INNER JOIN students s ON s.id = a.student_id_fk
                 WHERE a.id = :id LIMIT 1'
            );
            $stmt->execute([':id' => $appId]);
            $app = $stmt->fetch();

            if (!$app) {
                throw new RuntimeException('Application record not found.');
            }
            if ($app['status'] === 'approved') {
                throw new RuntimeException('This application is already approved.');
            }

            $pdo->beginTransaction();
            try {
                $pdo->prepare("UPDATE student_applications SET status = 'approved' WHERE id = :id")
                    ->execute([':id' => $appId]);

                $enrCode   = aits_generate_prefixed_code($pdo, 'student_enrollments', 'enrollment_code', 'ENR');
                $offerCode = aits_generate_prefixed_code($pdo, 'student_enrollments', 'offer_letter_code', 'OFFER');
                $verifyTok = bin2hex(random_bytes(16));
                $issuedOn  = date('Y-m-d');

                $insEnr = $pdo->prepare(
                    "INSERT INTO student_enrollments (
                        enrollment_code, student_id_fk, application_id_fk, program_title,
                        program_track, learning_mode, start_date, progress_percent,
                        internship_status, offer_letter_code, offer_issued_at
                     ) VALUES (
                        :ecode, :sid, :aid, :title,
                        :track, :mode, :sdate, 0,
                        'active', :ocode, :issued
                     )"
                );
                $insEnr->execute([
                    ':ecode'  => $enrCode,
                    ':sid'    => (int)$app['s_pk'],
                    ':aid'    => $appId,
                    ':title'  => $app['program_title'],
                    ':track'  => $app['program_track'],
                    ':mode'   => $app['learning_mode'],
                    ':sdate'  => $issuedOn,
                    ':ocode'  => $offerCode,
                    ':issued' => $issuedOn,
                ]);
                $enrId = (int)$pdo->lastInsertId();

                $pdfRelPath = aits_generate_offer_letter_pdf([
                    'offer_letter_code' => $offerCode,
                    'issued_date'       => date('d M Y'),
                    'student_name'      => $app['full_name'],
                    'student_id'        => $app['student_id'],
                    'course'            => $app['course'],
                    'college_name'      => $app['college_name'],
                    'program_title'     => $app['program_title'],
                    'program_track'     => $app['program_track'],
                    'learning_mode'     => $app['learning_mode'],
                    'duration'          => $duration,
                ]);

                $insDoc = $pdo->prepare(
                    "INSERT INTO student_documents (
                        document_code, document_type, student_id_fk, enrollment_id_fk,
                        program_title, duration_text, file_path, verification_token, issued_at, issued_by_admin_id
                     ) VALUES (
                        :dcode, 'offer_letter', :sid, :eid,
                        :title, :dur, :path, :tok, :issued, :admin_id
                     )"
                );
                $insDoc->execute([
                    ':dcode'    => $offerCode,
                    ':sid'      => (int)$app['s_pk'],
                    ':eid'      => $enrId,
                    ':title'    => $app['program_title'],
                    ':dur'      => $duration,
                    ':path'     => $pdfRelPath,
                    ':tok'      => $verifyTok,
                    ':issued'   => $issuedOn,
                    ':admin_id' => (int)$admin['id'],
                ]);

                $pdo->commit();
            } catch (Throwable $txErr) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $txErr;
            }

            $baseUrl = aits_base_url();
            $downloadUrl = $baseUrl . '/download-document.php?code=' . urlencode($offerCode);

            $res1 = aits_send_notification(
                $pdo,
                'application_approved',
                $app['email'],
                $app['full_name'],
                [
                    'student_name'     => $app['full_name'],
                    'student_id'       => $app['student_id'],
                    'application_code' => $app['application_code'],
                    'program_title'    => $app['program_title'],
                    'program_track'    => $app['program_track'],
                    'learning_mode'    => $app['learning_mode'],
                ],
                ['event_key' => 'app_approved_' . $appId]
            );

            $res2 = aits_send_notification(
                $pdo,
                'offer_letter_generated',
                $app['email'],
                $app['full_name'],
                [
                    'student_name'      => $app['full_name'],
                    'student_id'        => $app['student_id'],
                    'offer_letter_code' => $offerCode,
                    'program_title'     => $app['program_title'],
                    'program_track'     => $app['program_track'],
                    'learning_mode'     => $app['learning_mode'],
                    'duration'          => $duration,
                    'download_url'      => $downloadUrl,
                ],
                [
                    'event_key'  => 'offer_letter_' . $offerCode,
                    'attachment' => $attachPdf ? $pdfRelPath : null,
                ]
            );

            $msg = "Application approved and Offer Letter {$offerCode} generated.";
            if (!$res1['ok'] || !$res2['ok']) {
                $msg .= ' Email delivery encountered an SMTP issue (check Email Logs to retry): ' . ($res2['message'] ?? $res1['message']);
                $_SESSION['admin_email_flash_error'] = $msg;
            } else {
                $_SESSION['admin_email_flash_success'] = $msg . ' Notification emails sent.';
            }
            header('Location: admin-email.php?tab=approvals');
            exit;
        }

        // 5. Reject Application + Email Student
        if ($action === 'reject_application') {
            aits_require_admin_capability($pdo, $admin, 'manage_applications');
            $appId   = (int)($_POST['application_id'] ?? 0);
            $remarks = trim((string)($_POST['remarks'] ?? ''));

            $stmt = $pdo->prepare(
                'SELECT a.*, s.student_id, s.full_name, s.email
                 FROM student_applications a
                 INNER JOIN students s ON s.id = a.student_id_fk
                 WHERE a.id = :id LIMIT 1'
            );
            $stmt->execute([':id' => $appId]);
            $app = $stmt->fetch();
            if (!$app) {
                throw new RuntimeException('Application record not found.');
            }

            $pdo->prepare("UPDATE student_applications SET status = 'rejected' WHERE id = :id")
                ->execute([':id' => $appId]);

            $res = aits_send_notification(
                $pdo,
                'application_rejected',
                $app['email'],
                $app['full_name'],
                [
                    'student_name'     => $app['full_name'],
                    'student_id'       => $app['student_id'],
                    'application_code' => $app['application_code'],
                    'program_title'    => $app['program_title'],
                    'remarks'          => $remarks,
                ],
                ['event_key' => 'app_rejected_' . $appId]
            );

            if ($res['ok']) {
                $_SESSION['admin_email_flash_success'] = 'Application marked rejected and notification email sent.';
            } else {
                $_SESSION['admin_email_flash_error'] = 'Application rejected, but email failed: ' . $res['message'];
            }
            header('Location: admin-email.php?tab=approvals');
            exit;
        }

        // 6. Training Enrollment or Project Assignment Notification
        if ($action === 'assign_training_or_project') {
            aits_require_admin_capability($pdo, $admin, 'manage_applications');
            $studentPk  = (int)($_POST['student_id_fk'] ?? 0);
            $assignType = trim((string)($_POST['assignment_type'] ?? 'training'));
            $title      = trim((string)($_POST['title'] ?? ''));
            $desc       = trim((string)($_POST['description'] ?? ''));
            $mode       = trim((string)($_POST['learning_mode'] ?? 'Online'));
            $duration   = trim((string)($_POST['duration_text'] ?? ''));

            $stuStmt = $pdo->prepare('SELECT id, student_id, full_name, email FROM students WHERE id = :id LIMIT 1');
            $stuStmt->execute([':id' => $studentPk]);
            $stu = $stuStmt->fetch();
            if (!$stu || $title === '') {
                throw new RuntimeException('Please select a student and enter a valid title.');
            }

            $pdo->prepare(
                "INSERT INTO student_assignments (student_id_fk, assignment_type, title, description, status)
                 VALUES (:sid, :type, :title, :desc, 'assigned')"
            )->execute([
                ':sid'   => $studentPk,
                ':type'  => $assignType === 'project' ? 'project' : 'training',
                ':title' => $title,
                ':desc'  => $desc !== '' ? $desc : null,
            ]);
            $assignId = (int)$pdo->lastInsertId();

            $notifType = $assignType === 'project' ? 'project_assignment' : 'training_enrollment';
            $res = aits_send_notification(
                $pdo,
                $notifType,
                $stu['email'],
                $stu['full_name'],
                [
                    'student_name'  => $stu['full_name'],
                    'student_id'    => $stu['student_id'],
                    'program_title' => $title,
                    'project_title' => $title,
                    'description'   => $desc,
                    'learning_mode' => $mode,
                    'duration'      => $duration,
                ],
                ['event_key' => $notifType . '_' . $assignId]
            );

            $_SESSION[$res['ok'] ? 'admin_email_flash_success' : 'admin_email_flash_error'] =
                $res['ok'] ? 'Saved and notification email sent via SMTP.' : ('Saved, but SMTP email failed: ' . $res['message']);
            header('Location: admin-email.php?tab=approvals');
            exit;
        }

        // 7. Complete Program & Issue Official Certificate PDF + QR (Dashboard Only – NOT emailed)
        if ($action === 'issue_certificate') {
            aits_require_admin_capability($pdo, $admin, 'issue_documents');
            $studentPk  = (int)($_POST['student_id_fk'] ?? 0);
            $certType   = trim((string)($_POST['certificate_type'] ?? 'internship_certificate'));
            $progTitle  = trim((string)($_POST['program_title'] ?? ''));
            $duration   = trim((string)($_POST['duration_text'] ?? ''));

            if (!in_array($certType, ['internship_certificate', 'training_certificate', 'project_certificate'], true)) {
                $certType = 'internship_certificate';
            }

            $stuStmt = $pdo->prepare('SELECT id, student_id, full_name, email FROM students WHERE id = :id LIMIT 1');
            $stuStmt->execute([':id' => $studentPk]);
            $stu = $stuStmt->fetch();
            if (!$stu || $progTitle === '') {
                throw new RuntimeException('Please select a valid student and enter the program/project title.');
            }

            $pdo->beginTransaction();
            try {
                $certCode  = aits_generate_prefixed_code($pdo, 'student_certificates', 'certificate_code', 'CERT');
                $verifyTok = bin2hex(random_bytes(16));
                $issuedOn  = date('Y-m-d');
                $baseUrl   = aits_base_url();
                $verifyUrl = $baseUrl . '/verify-certificate.php?code=' . urlencode($certCode) . '&token=' . urlencode($verifyTok);

                $pdfRelPath = aits_generate_certificate_pdf([
                    'certificate_code' => $certCode,
                    'document_type'    => $certType,
                    'student_name'     => $stu['full_name'],
                    'student_id'       => $stu['student_id'],
                    'program_title'    => $progTitle,
                    'duration_text'    => $duration,
                    'issued_date'      => date('d M Y'),
                    'verify_url'       => $verifyUrl,
                ]);

                $pdo->prepare(
                    "INSERT INTO student_certificates (certificate_code, student_id_fk, program_title, issued_date, status)
                     VALUES (:code, :sid, :title, :issued, 'issued')"
                )->execute([
                    ':code'   => $certCode,
                    ':sid'    => $studentPk,
                    ':title'  => $progTitle,
                    ':issued' => $issuedOn,
                ]);

                $pdo->prepare(
                    "INSERT INTO student_documents (
                        document_code, document_type, student_id_fk, program_title, duration_text,
                        file_path, verification_token, issued_at, issued_by_admin_id
                     ) VALUES (
                        :dcode, :dtype, :sid, :title, :dur,
                        :path, :tok, :issued, :admin_id
                     )"
                )->execute([
                    ':dcode'    => $certCode,
                    ':dtype'    => $certType,
                    ':sid'      => $studentPk,
                    ':title'    => $progTitle,
                    ':dur'      => $duration !== '' ? $duration : null,
                    ':path'     => $pdfRelPath,
                    ':tok'      => $verifyTok,
                    ':issued'   => $issuedOn,
                    ':admin_id' => (int)$admin['id'],
                ]);

                // Mark matching enrollment or assignment completed if present
                if ($certType === 'internship_certificate') {
                    $pdo->prepare(
                        "UPDATE student_enrollments
                         SET internship_status = 'completed', progress_percent = 100, end_date = COALESCE(end_date, :dt)
                         WHERE student_id_fk = :sid AND program_title = :title AND internship_status != 'cancelled'"
                    )->execute([':dt' => $issuedOn, ':sid' => $studentPk, ':title' => $progTitle]);
                } elseif ($certType === 'project_certificate') {
                    $pdo->prepare(
                        "UPDATE student_assignments
                         SET status = 'completed', completed_at = NOW()
                         WHERE student_id_fk = :sid AND assignment_type = 'project' AND title = :title"
                    )->execute([':sid' => $studentPk, ':title' => $progTitle]);
                }

                $pdo->commit();
            } catch (Throwable $txErr) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $txErr;
            }

            // Send completion notification only (DO NOT send certificate PDF or certificate email)
            $compRes = ['ok' => true, 'skipped' => true, 'message' => ''];
            if ($certType === 'internship_certificate') {
                $compRes = aits_send_notification($pdo, 'internship_completion', $stu['email'], $stu['full_name'], [
                    'student_name'  => $stu['full_name'],
                    'student_id'    => $stu['student_id'],
                    'program_title' => $progTitle,
                ], ['event_key' => 'int_comp_' . $certCode]);
            } elseif ($certType === 'project_certificate') {
                $compRes = aits_send_notification($pdo, 'project_completion', $stu['email'], $stu['full_name'], [
                    'student_name'  => $stu['full_name'],
                    'student_id'    => $stu['student_id'],
                    'program_title' => $progTitle,
                    'project_title' => $progTitle,
                ], ['event_key' => 'proj_comp_' . $certCode]);
            }

            $msg = "Certificate {$certCode} generated with QR code and saved to Student Dashboard (not emailed per policy).";
            if (empty($compRes['ok']) && empty($compRes['skipped']) && empty($compRes['disabled'])) {
                $_SESSION['admin_email_flash_error'] = $msg . ' Completion notice email failed: ' . ($compRes['message'] ?? '');
            } else {
                $_SESSION['admin_email_flash_success'] = $msg;
            }
            header('Location: admin-email.php?tab=approvals');
            exit;
        }

        // 8. Retry Failed Email Log
        if ($action === 'retry_email_log') {
            aits_require_admin_capability($pdo, $admin, 'manage_emails');
            $logId = (int)($_POST['log_id'] ?? 0);
            $res = aits_retry_failed_email($pdo, $logId);
            $_SESSION[$res['ok'] ? 'admin_email_flash_success' : 'admin_email_flash_error'] =
                $res['ok'] ? 'Failed email resent successfully via Hostinger SMTP.' : ('Retry failed: ' . $res['message']);
            header('Location: admin-email.php?tab=logs');
            exit;
        }

        // 9. Queue Announcement (Individual / Selected / All Active)
        if ($action === 'queue_announcement') {
            aits_require_admin_capability($pdo, $admin, 'manage_emails');
            $targetMode = trim((string)($_POST['target_mode'] ?? 'selected'));
            $title      = trim((string)($_POST['announcement_title'] ?? ''));
            $body       = trim((string)($_POST['announcement_body'] ?? ''));
            $selectedIds = array_map('intval', (array)($_POST['student_ids'] ?? []));

            if ($title === '' || $body === '') {
                throw new RuntimeException('Announcement title and message are required.');
            }

            $targets = [];
            if ($targetMode === 'all') {
                $targets = $pdo->query("SELECT id, student_id, full_name, email FROM students WHERE account_status = 'active'")->fetchAll();
            } else {
                $selectedIds = array_values(array_filter($selectedIds, static fn($v) => $v > 0));
                if (empty($selectedIds)) {
                    throw new RuntimeException('Please select at least one student.');
                }
                $placeholders = implode(',', array_fill(0, count($selectedIds), '?'));
                $q = $pdo->prepare("SELECT id, student_id, full_name, email FROM students WHERE account_status = 'active' AND id IN ({$placeholders})");
                $q->execute($selectedIds);
                $targets = $q->fetchAll();
            }

            $queued = aits_queue_announcement_for_students($pdo, $targets, $title, $body);
            $batchResult = aits_process_email_queue_batch($pdo);
            $_SESSION['admin_email_flash_success'] = "Queued {$queued} announcement email(s). {$batchResult['message']}";
            header('Location: admin-email.php?tab=announcements');
            exit;
        }

        // 10. Process Pending Batch Manually
        if ($action === 'process_queue_batch') {
            aits_require_admin_capability($pdo, $admin, 'manage_emails');
            $batchResult = aits_process_email_queue_batch($pdo);
            $_SESSION['admin_email_flash_success'] = $batchResult['message'];
            header('Location: admin-email.php?tab=announcements');
            exit;
        }

        // 11. Save Notification Preferences & Custom Templates
        if ($action === 'save_preferences') {
            aits_require_admin_capability($pdo, $admin, 'manage_emails');
            $enabledTypes = (array)($_POST['enabled_types'] ?? []);
            $subjects     = (array)($_POST['custom_subject'] ?? []);
            $intros       = (array)($_POST['custom_intro'] ?? []);

            $allPrefs = $pdo->query('SELECT notification_type FROM email_notification_preferences')->fetchAll(PDO::FETCH_COLUMN);
            $upd = $pdo->prepare(
                'UPDATE email_notification_preferences
                 SET is_enabled = :en, custom_subject = :cs, custom_intro = :ci
                 WHERE notification_type = :nt'
            );

            foreach ($allPrefs as $nt) {
                $isEn = in_array($nt, $enabledTypes, true) ? 1 : 0;
                $cs = trim((string)($subjects[$nt] ?? ''));
                $ci = trim((string)($intros[$nt] ?? ''));
                $upd->execute([
                    ':en' => $isEn,
                    ':cs' => $cs !== '' ? $cs : null,
                    ':ci' => $ci !== '' ? $ci : null,
                    ':nt' => $nt,
                ]);
            }

            $_SESSION['admin_email_flash_success'] = 'Notification categories and template overrides saved.';
            header('Location: admin-email.php?tab=templates');
            exit;
        }
    } catch (Throwable $e) {
        error_log('AITS Admin Email Action Error: ' . $e->getMessage());
        $_SESSION['admin_email_flash_error'] = ($e instanceof RuntimeException)
            ? $e->getMessage()
            : 'Unable to complete the requested email/document action right now.';
        header('Location: admin-email.php?tab=' . urlencode($activeTab));
        exit;
    }
}

// Fetch data for Admin UI
$smtpConfig     = aits_load_smtp_settings($pdo);
$sentToday      = aits_count_emails_sent_today($pdo);
$logFilter      = isset($_GET['status']) ? trim((string)$_GET['status']) : 'all';
$studentsList   = $pdo->query("SELECT id, student_id, full_name, email, course FROM students WHERE account_status = 'active' ORDER BY id DESC")->fetchAll();
$appsList       = $pdo->query(
    'SELECT a.*, s.student_id, s.full_name, s.email
     FROM student_applications a
     INNER JOIN students s ON s.id = a.student_id_fk
     ORDER BY a.created_at DESC
     LIMIT 50'
)->fetchAll();
$prefsList      = $pdo->query('SELECT * FROM email_notification_preferences ORDER BY notification_type ASC')->fetchAll();
$pendingQueueCount = (int)$pdo->query("SELECT COUNT(*) FROM email_queue WHERE status = 'pending'")->fetchColumn();

$logSql = 'SELECT * FROM email_logs';
$logParams = [];
if (in_array($logFilter, ['sent', 'failed', 'queued'], true)) {
    $logSql .= ' WHERE status = :st';
    $logParams[':st'] = $logFilter;
}
$logSql .= ' ORDER BY id DESC LIMIT 100';
$logStmt = $pdo->prepare($logSql);
$logStmt->execute($logParams);
$emailLogs = $logStmt->fetchAll();

$currentPage     = '';
$pageTitle       = 'Admin Email & Approvals | AITS – Atharva IT Services';
$pageDescription = 'AITS Admin Email Notification Management and Program Approval Panel.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/admin-email.php';

require_once __DIR__ . '/includes/header.php';
?>

<main id="mainContent" class="aits-section aits-bg-soft py-4 py-lg-5">
    <div class="container">

        <!-- Admin Header Banner -->
        <div class="aits-dashboard-banner text-white rounded-4 p-4 p-md-5 mb-4">
            <div class="row align-items-center gy-3">
                <div class="col-lg-8">
                    <span class="badge rounded-pill bg-white bg-opacity-15 text-white px-3 py-2 mb-2 fw-semibold">
                        Hostinger SMTP &amp; Program Administration
                    </span>
                    <h1 class="h2 fw-bold mb-1">AITS Email &amp; Approval Center</h1>
                    <p class="text-white-75 mb-0 small">
                        Signed in as <strong><?php echo aits_esc($admin['full_name']); ?></strong> (<?php echo aits_esc($admin['username']); ?>)
                        &bull; Sent Today: <strong><?php echo (int)$sentToday; ?> / <?php echo (int)$smtpConfig['daily_limit']; ?></strong>
                        &bull; Pending Queue: <strong><?php echo (int)$pendingQueueCount; ?></strong>
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <form method="POST" action="admin-logout.php" class="d-inline">
                        <?php echo aits_csrf_field(); ?>
                        <button type="submit" class="btn btn-light text-navy rounded-pill px-4 py-2 fw-bold">
                            <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Admin Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <?php if ($flashSuccess !== ''): ?>
            <div class="alert alert-success rounded-3 mb-4" role="status">
                <i class="bi bi-check-circle-fill me-2" aria-hidden="true"></i><?php echo aits_esc($flashSuccess); ?>
            </div>
        <?php endif; ?>

        <?php if ($flashError !== ''): ?>
            <div class="alert alert-danger rounded-3 mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i><?php echo aits_esc($flashError); ?>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Unified Admin Sidebar -->
            <div class="col-lg-3">
                <?php
                $navMap = [
                    'approvals'     => 'applications',
                    'smtp'          => 'email_smtp',
                    'logs'          => 'email_logs',
                    'announcements' => 'announcements',
                    'templates'     => 'templates',
                ];
                $adminNavCurrent = $navMap[$activeTab] ?? 'email_smtp';
                require __DIR__ . '/includes/admin_sidebar.php';
                ?>
            </div>

            <!-- Main Admin Panel -->
            <div class="col-lg-9">

                <?php if ($activeTab === 'approvals'): ?>
                    <!-- Internship Applications Approval -->
                    <div class="aits-card p-4 mb-4">
                        <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">Internship Applications (Approve / Reject &amp; Issue Offer Letter)</h2>
                        <?php if (empty($appsList)): ?>
                            <p class="text-secondary small mb-0">No student internship applications have been submitted yet.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table align-middle small mb-0">
                                    <thead class="table-light text-uppercase extra-small text-muted">
                                        <tr>
                                            <th>App / Student</th>
                                            <th>Program</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($appsList as $app): ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-bold text-royal"><?php echo aits_esc($app['application_code']); ?></div>
                                                    <div class="fw-semibold text-navy"><?php echo aits_esc($app['full_name'] . ' (' . $app['student_id'] . ')'); ?></div>
                                                    <div class="text-muted extra-small"><?php echo aits_esc($app['email']); ?></div>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold text-navy"><?php echo aits_esc($app['program_title']); ?></div>
                                                    <div class="text-muted extra-small"><?php echo aits_esc($app['program_track'] . ' • ' . $app['learning_mode']); ?></div>
                                                </td>
                                                <td>
                                                    <span class="badge rounded-pill text-bg-light border text-capitalize"><?php echo aits_esc($app['status']); ?></span>
                                                </td>
                                                <td>
                                                    <?php if (in_array($app['status'], ['pending', 'under_review'], true)): ?>
                                                        <form method="POST" action="admin-email.php?tab=approvals" class="d-flex flex-wrap gap-1 align-items-center mb-1">
                                                            <?php echo aits_csrf_field(); ?>
                                                            <input type="hidden" name="action" value="approve_application">
                                                            <input type="hidden" name="application_id" value="<?php echo (int)$app['id']; ?>">
                                                            <input type="hidden" name="attach_pdf" value="1">
                                                            <input type="text" name="duration_text" value="4 – 8 Weeks" class="form-control form-control-sm" style="width:110px;" aria-label="Duration">
                                                            <button type="submit" class="btn btn-sm btn-success rounded-pill px-3">Approve &amp; Offer PDF</button>
                                                        </form>
                                                        <form method="POST" action="admin-email.php?tab=approvals" class="d-flex gap-1 align-items-center">
                                                            <?php echo aits_csrf_field(); ?>
                                                            <input type="hidden" name="action" value="reject_application">
                                                            <input type="hidden" name="application_id" value="<?php echo (int)$app['id']; ?>">
                                                            <input type="text" name="remarks" placeholder="Optional note" class="form-control form-control-sm" style="width:110px;">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">Reject</button>
                                                        </form>
                                                    <?php else: ?>
                                                        <span class="text-muted extra-small">Processed</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="row g-4">
                        <!-- Training / Project Assignment -->
                        <div class="col-md-6">
                            <div class="aits-card p-4 h-100">
                                <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">Training Enrollment / Project Assignment</h2>
                                <form method="POST" action="admin-email.php?tab=approvals" class="row g-2">
                                    <?php echo aits_csrf_field(); ?>
                                    <input type="hidden" name="action" value="assign_training_or_project">
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold text-navy">Student</label>
                                        <select name="student_id_fk" class="form-select aits-input" required>
                                            <option value="">Select Student</option>
                                            <?php foreach ($studentsList as $s): ?>
                                                <option value="<?php echo (int)$s['id']; ?>"><?php echo aits_esc($s['student_id'] . ' – ' . $s['full_name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold text-navy">Type</label>
                                        <select name="assignment_type" class="form-select aits-input">
                                            <option value="training">Training Enrollment</option>
                                            <option value="project">Project Assignment</option>
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold text-navy">Mode</label>
                                        <select name="learning_mode" class="form-select aits-input">
                                            <option value="Online">Online</option>
                                            <option value="Hybrid">Hybrid</option>
                                            <option value="Offline">Offline</option>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold text-navy">Training / Project Title</label>
                                        <input type="text" name="title" class="form-control aits-input" placeholder="e.g. PHP & MySQL Capstone Project" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold text-navy">Notes / Instructions</label>
                                        <textarea name="description" rows="2" class="form-control aits-input"></textarea>
                                    </div>
                                    <div class="col-12 mt-2">
                                        <button type="submit" class="btn btn-aits-primary rounded-pill px-4 w-100 fw-semibold">Assign &amp; Notify Student</button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Complete & Issue Certificate PDF -->
                        <div class="col-md-6">
                            <div class="aits-card p-4 h-100">
                                <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">Issue Completion Certificate PDF + QR</h2>
                                <form method="POST" action="admin-email.php?tab=approvals" class="row g-2">
                                    <?php echo aits_csrf_field(); ?>
                                    <input type="hidden" name="action" value="issue_certificate">
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold text-navy">Student</label>
                                        <select name="student_id_fk" class="form-select aits-input" required>
                                            <option value="">Select Student</option>
                                            <?php foreach ($studentsList as $s): ?>
                                                <option value="<?php echo (int)$s['id']; ?>"><?php echo aits_esc($s['student_id'] . ' – ' . $s['full_name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold text-navy">Certificate Category</label>
                                        <select name="certificate_type" class="form-select aits-input">
                                            <option value="internship_certificate">Internship Completion Certificate</option>
                                            <option value="training_certificate">Training Completion Certificate</option>
                                            <option value="project_certificate">Project Completion Certificate</option>
                                        </select>
                                    </div>
                                    <div class="col-8">
                                        <label class="form-label small fw-semibold text-navy">Program / Project Title</label>
                                        <input type="text" name="program_title" class="form-control aits-input" placeholder="e.g. Web Development" required>
                                    </div>
                                    <div class="col-4">
                                        <label class="form-label small fw-semibold text-navy">Duration</label>
                                        <input type="text" name="duration_text" class="form-control aits-input" placeholder="6 Weeks">
                                    </div>
                                    <div class="col-12 mt-2">
                                        <div class="p-2 px-3 rounded-3 aits-bg-soft border extra-small text-secondary">
                                            <i class="bi bi-info-circle me-1 text-royal" aria-hidden="true"></i>
                                            Certificates are saved directly to the Student Dashboard (<code>Offer Letters &amp; Certificates</code>) and are <strong>not</strong> sent by email.
                                        </div>
                                    </div>
                                    <div class="col-12 mt-2">
                                        <button type="submit" class="btn btn-aits-primary rounded-pill px-4 w-100 fw-semibold">Generate Certificate PDF &amp; QR (Dashboard Only)</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                <?php elseif ($activeTab === 'smtp'): ?>
                    <?php if ($smtpConfig['mail_driver'] === 'hostinger_api' && $smtpConfig['hostinger_api_key'] !== ''): ?>
                        <div class="alert alert-info rounded-3 mb-4 small" role="status">
                            <i class="bi bi-lightning-charge-fill me-2" aria-hidden="true"></i>
                            <strong>Active Transport: Hostinger Mail API</strong> &bull;
                            Sender Mailbox: <strong><?php echo aits_esc($smtpConfig['from_email']); ?></strong>
                            (Configured securely in <code>config/smtp.local.php</code>; API key hidden for security).
                        </div>
                    <?php endif; ?>
                    <div class="aits-card p-4 mb-4">
                        <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">Hostinger SMTP Configuration</h2>
                        <form method="POST" action="admin-email.php?tab=smtp" class="row g-3">
                            <?php echo aits_csrf_field(); ?>
                            <input type="hidden" name="action" value="save_smtp_settings">
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold text-navy">SMTP Host</label>
                                <input type="text" name="smtp_host" class="form-control aits-input" value="<?php echo aits_esc($smtpConfig['smtp_host']); ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold text-navy">Port</label>
                                <input type="number" name="smtp_port" class="form-control aits-input" value="<?php echo (int)$smtpConfig['smtp_port']; ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-navy">Encryption</label>
                                <select name="smtp_encryption" class="form-select aits-input">
                                    <option value="ssl" <?php echo ($smtpConfig['smtp_encryption'] === 'ssl') ? 'selected' : ''; ?>>SSL (Port 465)</option>
                                    <option value="tls" <?php echo ($smtpConfig['smtp_encryption'] === 'tls') ? 'selected' : ''; ?>>STARTTLS (Port 587)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-navy">SMTP Username (Sender Mailbox)</label>
                                <input type="email" name="smtp_username" class="form-control aits-input" value="<?php echo aits_esc($smtpConfig['smtp_username']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-navy">SMTP Mailbox Password</label>
                                <input type="password" name="smtp_password" class="form-control aits-input"
                                       placeholder="<?php echo ($smtpConfig['smtp_password'] !== '') ? '•••••••• (saved — leave blank to keep)' : 'Enter Hostinger email password'; ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-navy">From Email</label>
                                <input type="email" name="from_email" class="form-control aits-input" value="<?php echo aits_esc($smtpConfig['from_email']); ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-navy">From Name</label>
                                <input type="text" name="from_name" class="form-control aits-input" value="<?php echo aits_esc($smtpConfig['from_name']); ?>" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold text-navy">Daily Limit</label>
                                <input type="number" name="daily_limit" class="form-control aits-input" value="<?php echo (int)$smtpConfig['daily_limit']; ?>" min="1" max="1000">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold text-navy">Batch Size</label>
                                <input type="number" name="batch_size" class="form-control aits-input" value="<?php echo (int)$smtpConfig['batch_size']; ?>" min="1" max="50">
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-aits-primary rounded-pill px-4 fw-semibold">Save SMTP Settings</button>
                            </div>
                        </form>
                    </div>

                    <div class="row g-4">
                        <div class="col-md-5">
                            <div class="aits-card p-4 h-100">
                                <h2 class="h6 fw-bold text-navy mb-2">Test SMTP Connection</h2>
                                <p class="small text-secondary mb-3">Verify live TCP + authentication handshake with <code><?php echo aits_esc($smtpConfig['smtp_host']); ?></code>.</p>
                                <form method="POST" action="admin-email.php?tab=smtp">
                                    <?php echo aits_csrf_field(); ?>
                                    <input type="hidden" name="action" value="test_smtp_connection">
                                    <button type="submit" class="btn btn-aits-outline rounded-pill px-4 w-100 fw-semibold">Test SMTP Handshake</button>
                                </form>
                            </div>
                        </div>
                        <div class="col-md-7">
                            <div class="aits-card p-4 h-100">
                                <h2 class="h6 fw-bold text-navy mb-2">Send Test Email</h2>
                                <form method="POST" action="admin-email.php?tab=smtp" class="row g-2">
                                    <?php echo aits_csrf_field(); ?>
                                    <input type="hidden" name="action" value="send_test_email">
                                    <div class="col-sm-8">
                                        <input type="email" name="test_recipient" class="form-control aits-input" value="<?php echo aits_esc($admin['email']); ?>" placeholder="Recipient email" required>
                                    </div>
                                    <div class="col-sm-4 d-grid">
                                        <button type="submit" class="btn btn-aits-primary rounded-pill fw-semibold">Send Test</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                <?php elseif ($activeTab === 'logs'): ?>
                    <div class="aits-card p-4">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom">
                            <h2 class="h5 fw-bold text-navy mb-0">Email Sending History</h2>
                            <div class="btn-group btn-group-sm">
                                <?php foreach (['all' => 'All', 'sent' => 'Sent', 'failed' => 'Failed', 'queued' => 'Queued'] as $fKey => $fLbl): ?>
                                    <a href="admin-email.php?tab=logs&amp;status=<?php echo aits_esc($fKey); ?>"
                                       class="btn <?php echo ($logFilter === $fKey) ? 'btn-primary' : 'btn-outline-primary'; ?>">
                                        <?php echo aits_esc($fLbl); ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <?php if (empty($emailLogs)): ?>
                            <p class="text-secondary small mb-0">No email logs match this filter yet.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table align-middle small mb-0">
                                    <thead class="table-light text-uppercase extra-small text-muted">
                                        <tr>
                                            <th>ID / Type</th>
                                            <th>Recipient</th>
                                            <th>Subject &amp; Details</th>
                                            <th>Status</th>
                                            <th class="text-end">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($emailLogs as $log): ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-bold text-navy">#<?php echo (int)$log['id']; ?></div>
                                                    <div class="extra-small text-muted"><?php echo aits_esc($log['notification_type']); ?></div>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold text-navy"><?php echo aits_esc($log['recipient_email']); ?></div>
                                                    <?php if (!empty($log['student_id'])): ?>
                                                        <div class="extra-small text-royal"><?php echo aits_esc($log['student_id']); ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold text-navy"><?php echo aits_esc($log['subject']); ?></div>
                                                    <?php if (!empty($log['attachment_reference'])): ?>
                                                        <div class="extra-small text-muted">Attachment: <?php echo aits_esc(basename((string)$log['attachment_reference'])); ?></div>
                                                    <?php endif; ?>
                                                    <?php if (!empty($log['error_message'])): ?>
                                                        <div class="extra-small text-danger"><?php echo aits_esc($log['error_message']); ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php
                                                    $badgeCls = $log['status'] === 'sent' ? 'bg-success-subtle text-success' : ($log['status'] === 'failed' ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-warning-emphasis');
                                                    ?>
                                                    <span class="badge rounded-pill <?php echo $badgeCls; ?> text-capitalize"><?php echo aits_esc($log['status']); ?></span>
                                                    <div class="extra-small text-muted mt-1">
                                                        <?php echo aits_esc($log['sent_at'] ?: $log['created_at']); ?>
                                                    </div>
                                                </td>
                                                <td class="text-end">
                                                    <?php if ($log['status'] === 'failed'): ?>
                                                        <form method="POST" action="admin-email.php?tab=logs">
                                                            <?php echo aits_csrf_field(); ?>
                                                            <input type="hidden" name="action" value="retry_email_log">
                                                            <input type="hidden" name="log_id" value="<?php echo (int)$log['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill px-3">Retry</button>
                                                        </form>
                                                    <?php else: ?>
                                                        <span class="extra-small text-muted">—</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                <?php elseif ($activeTab === 'announcements'): ?>
                    <div class="aits-card p-4 mb-4">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom">
                            <div>
                                <h2 class="h5 fw-bold text-navy mb-0">Send Student Announcements (Controlled Batch Queue)</h2>
                                <p class="extra-small text-muted mb-0">Pending queued messages: <strong><?php echo (int)$pendingQueueCount; ?></strong></p>
                            </div>
                            <form method="POST" action="admin-email.php?tab=announcements">
                                <?php echo aits_csrf_field(); ?>
                                <input type="hidden" name="action" value="process_queue_batch">
                                <button type="submit" class="btn btn-sm btn-aits-outline rounded-pill px-3 fw-semibold">Process Next Batch</button>
                            </form>
                        </div>

                        <form method="POST" action="admin-email.php?tab=announcements" class="row g-3">
                            <?php echo aits_csrf_field(); ?>
                            <input type="hidden" name="action" value="queue_announcement">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-navy">Target Audience</label>
                                <select name="target_mode" class="form-select aits-input">
                                    <option value="selected">Selected Students Below</option>
                                    <option value="all">All Active Students (Batch Queue)</option>
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold text-navy">Announcement Heading / Subject</label>
                                <input type="text" name="announcement_title" class="form-control aits-input" placeholder="e.g. Orientation Schedule Update" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold text-navy">Select Specific Students (for Selected mode)</label>
                                <select name="student_ids[]" class="form-select aits-input" multiple size="5">
                                    <?php foreach ($studentsList as $s): ?>
                                        <option value="<?php echo (int)$s['id']; ?>"><?php echo aits_esc($s['student_id'] . ' – ' . $s['full_name'] . ' (' . $s['email'] . ')'); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text extra-small">Hold Ctrl / Cmd to select one or multiple students.</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold text-navy">Announcement Message</label>
                                <textarea name="announcement_body" rows="4" class="form-control aits-input" required></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-aits-primary rounded-pill px-4 fw-semibold">Queue &amp; Send First Batch</button>
                            </div>
                        </form>
                    </div>

                <?php elseif ($activeTab === 'templates'): ?>
                    <div class="aits-card p-4">
                        <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">Notification Categories &amp; Template Overrides</h2>
                        <form method="POST" action="admin-email.php?tab=templates">
                            <?php echo aits_csrf_field(); ?>
                            <input type="hidden" name="action" value="save_preferences">
                            <div class="row g-3">
                                <?php foreach ($prefsList as $pref): ?>
                                    <div class="col-12">
                                        <div class="p-3 rounded-3 aits-bg-soft border">
                                            <div class="d-flex align-items-center justify-content-between mb-2">
                                                <div class="form-check form-switch mb-0">
                                                    <input class="form-check-input"
                                                           type="checkbox"
                                                           name="enabled_types[]"
                                                           value="<?php echo aits_esc($pref['notification_type']); ?>"
                                                           id="pref_<?php echo aits_esc($pref['notification_type']); ?>"
                                                           <?php echo ((int)$pref['is_enabled'] === 1) ? 'checked' : ''; ?>>
                                                    <label class="form-check-label fw-bold text-navy small" for="pref_<?php echo aits_esc($pref['notification_type']); ?>">
                                                        <?php echo aits_esc($pref['label']); ?>
                                                    </label>
                                                </div>
                                                <code class="extra-small text-muted"><?php echo aits_esc($pref['notification_type']); ?></code>
                                            </div>
                                            <div class="row g-2">
                                                <div class="col-md-5">
                                                    <input type="text"
                                                           name="custom_subject[<?php echo aits_esc($pref['notification_type']); ?>]"
                                                           value="<?php echo aits_esc((string)($pref['custom_subject'] ?? '')); ?>"
                                                           class="form-control form-control-sm"
                                                           placeholder="Optional custom email subject">
                                                </div>
                                                <div class="col-md-7">
                                                    <input type="text"
                                                           name="custom_intro[<?php echo aits_esc($pref['notification_type']); ?>]"
                                                           value="<?php echo aits_esc((string)($pref['custom_intro'] ?? '')); ?>"
                                                           class="form-control form-control-sm"
                                                           placeholder="Optional custom introductory note">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="mt-4">
                                <button type="submit" class="btn btn-aits-primary rounded-pill px-4 fw-semibold">Save Categories &amp; Templates</button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
