<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin_helpers.php';
require_once __DIR__ . '/includes/admin_hosting_section.php';
require_once __DIR__ . '/includes/admin_digital_services_section.php';
require_once __DIR__ . '/includes/admin_security_section.php';
require_once __DIR__ . '/includes/mailer.php';
require_once __DIR__ . '/includes/pdf_generator.php';

$admin = aits_require_admin_auth();
$pdo   = aits_get_pdo();

$sections = ['overview', 'site', 'programs', 'training', 'students', 'applications', 'documents', 'hosting', 'digital_services', 'inquiries', 'admins', 'security'];
$activeSection = isset($_GET['section']) ? trim((string)$_GET['section']) : 'overview';
if (!in_array($activeSection, $sections, true)) {
    $activeSection = 'overview';
}

$flashSuccess = '';
if (!empty($_SESSION['admin_dash_flash_success'])) {
    $flashSuccess = (string)$_SESSION['admin_dash_flash_success'];
    unset($_SESSION['admin_dash_flash_success']);
}

$flashError = '';
if (!empty($_SESSION['admin_dash_flash_error'])) {
    $flashError = (string)$_SESSION['admin_dash_flash_error'];
    unset($_SESSION['admin_dash_flash_error']);
}

$cmsTablesReady = (
    aits_table_exists($pdo, 'site_settings')
    && aits_table_exists($pdo, 'internship_programs')
    && aits_table_exists($pdo, 'training_modules')
    && aits_table_exists($pdo, 'site_faqs')
    && aits_table_exists($pdo, 'contact_inquiries')
);

// Handle Admin Dashboard POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim((string)($_POST['action'] ?? ''));

    if (!aits_verify_csrf($_POST['csrf_token'] ?? null)) {
        $_SESSION['admin_dash_flash_error'] = 'Security verification failed. Please refresh and try again.';
        header('Location: admin-dashboard.php?section=' . urlencode($activeSection));
        exit;
    }

    try {
        // 1. Sync Default Programs, Training & FAQs into CMS tables
        if ($action === 'sync_cms_defaults') {
            aits_require_admin_capability($pdo, $admin, 'manage_site_settings');
            if (!$cmsTablesReady) {
                throw new RuntimeException('Please import database/005_create_admin_cms_tables.sql first.');
            }
            $seeded = aits_sync_default_cms_data($pdo, $aitsConfig);
            aits_log_admin_activity($pdo, $admin, 'sync_cms', 'Synchronized default programs, training, and FAQs into CMS.');
            $_SESSION['admin_dash_flash_success'] = sprintf(
                'CMS synchronized: %d programs, %d training categories, %d FAQs imported.',
                $seeded['programs'],
                $seeded['training'],
                $seeded['faqs']
            );
            header('Location: admin-dashboard.php?section=' . urlencode($activeSection));
            exit;
        }

        // 2. Save Website CMS, Branding, SEO, Contact & Social Settings
        if ($action === 'save_site_settings') {
            aits_require_admin_capability($pdo, $admin, 'manage_site_settings');
            if (!aits_table_exists($pdo, 'site_settings')) {
                throw new RuntimeException('Please import database/005_create_admin_cms_tables.sql first.');
            }
            $keys = [
                'brand_display', 'brand_tagline', 'brand_copyright',
                'seo_title', 'seo_description',
                'contact_company', 'contact_website', 'contact_website_url',
                'contact_email', 'contact_phone', 'contact_location', 'contact_hours',
                'social_linkedin', 'social_instagram', 'social_github', 'social_youtube',
                'hero_heading_prefix', 'hero_heading_highlight', 'hero_subtitle',
                'about_intro', 'mission_text', 'vision_text',
                'cta_heading', 'cta_subtitle', 'certificate_desc',
                'announcement_banner', 'announcement_link',
            ];
            $pairs = [];
            foreach ($keys as $k) {
                $pairs[$k] = trim((string)($_POST[$k] ?? ''));
            }
            aits_save_site_settings($pdo, $pairs);
            aits_log_admin_activity($pdo, $admin, 'update_site_settings', 'Updated website branding, CMS content, contact, and social settings.');
            $_SESSION['admin_dash_flash_success'] = 'Website settings and content updated live across all public pages.';
            header('Location: admin-dashboard.php?section=site');
            exit;
        }

        // 3. Save (Create / Update) Internship Program
        if ($action === 'save_program') {
            aits_require_admin_capability($pdo, $admin, 'manage_programs');
            if (!aits_table_exists($pdo, 'internship_programs')) {
                throw new RuntimeException('Please import database/005_create_admin_cms_tables.sql first.');
            }
            $progId   = (int)($_POST['program_id'] ?? 0);
            $title    = trim((string)($_POST['title'] ?? ''));
            $slugRaw  = trim((string)($_POST['slug'] ?? ''));
            $slug     = preg_replace('/[^a-z0-9\-]/', '-', strtolower($slugRaw !== '' ? $slugRaw : $title));
            $slug     = trim((string)$slug, '-');
            $icon     = trim((string)($_POST['icon'] ?? 'bi-code-slash'));
            $type     = trim((string)($_POST['program_type'] ?? ''));
            $mode     = trim((string)($_POST['learning_mode'] ?? ''));
            $duration = trim((string)($_POST['duration_text'] ?? ''));
            $sdesc    = trim((string)($_POST['short_desc'] ?? ''));
            $ddesc    = trim((string)($_POST['detailed_desc'] ?? ''));
            $skills   = aits_parse_csv_lines((string)($_POST['skills_text'] ?? ''));
            $techs    = aits_parse_csv_lines((string)($_POST['technologies_text'] ?? ''));
            $bg       = trim((string)($_POST['suitable_background'] ?? ''));
            $featured = !empty($_POST['is_featured']) ? 1 : 0;
            $active   = !empty($_POST['is_active']) ? 1 : 0;
            $sort     = max(1, (int)($_POST['sort_order'] ?? 10));

            if ($title === '' || $slug === '' || $sdesc === '') {
                throw new RuntimeException('Program title, slug, and short description are required.');
            }

            if ($progId > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE internship_programs
                     SET slug = :slug, title = :title, icon = :icon, program_type = :type,
                         learning_mode = :mode, duration_text = :dur, short_desc = :sdesc,
                         detailed_desc = :ddesc, skills_json = :skills, technologies_json = :techs,
                         suitable_background = :bg, is_featured = :feat, is_active = :act, sort_order = :sort
                     WHERE id = :id'
                );
                $stmt->execute([
                    ':slug' => $slug, ':title' => $title, ':icon' => $icon, ':type' => $type,
                    ':mode' => $mode, ':dur' => $duration, ':sdesc' => $sdesc,
                    ':ddesc' => $ddesc !== '' ? $ddesc : $sdesc,
                    ':skills' => json_encode($skills, JSON_UNESCAPED_UNICODE),
                    ':techs' => json_encode($techs, JSON_UNESCAPED_UNICODE),
                    ':bg' => $bg, ':feat' => $featured, ':act' => $active, ':sort' => $sort, ':id' => $progId,
                ]);
                aits_log_admin_activity($pdo, $admin, 'update_program', "Updated internship program: {$title}");
                $_SESSION['admin_dash_flash_success'] = "Program '{$title}' updated.";
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO internship_programs (
                        slug, title, icon, program_type, learning_mode, duration_text,
                        short_desc, detailed_desc, skills_json, technologies_json,
                        suitable_background, is_featured, is_active, sort_order
                     ) VALUES (
                        :slug, :title, :icon, :type, :mode, :dur,
                        :sdesc, :ddesc, :skills, :techs, :bg, :feat, :act, :sort
                     )'
                );
                $stmt->execute([
                    ':slug' => $slug, ':title' => $title, ':icon' => $icon, ':type' => $type,
                    ':mode' => $mode, ':dur' => $duration, ':sdesc' => $sdesc,
                    ':ddesc' => $ddesc !== '' ? $ddesc : $sdesc,
                    ':skills' => json_encode($skills, JSON_UNESCAPED_UNICODE),
                    ':techs' => json_encode($techs, JSON_UNESCAPED_UNICODE),
                    ':bg' => $bg, ':feat' => $featured, ':act' => $active, ':sort' => $sort,
                ]);
                aits_log_admin_activity($pdo, $admin, 'create_program', "Created internship program: {$title}");
                $_SESSION['admin_dash_flash_success'] = "Program '{$title}' added to live website.";
            }
            header('Location: admin-dashboard.php?section=programs');
            exit;
        }

        // 4. Delete / Toggle Internship Program
        if ($action === 'delete_program') {
            aits_require_admin_capability($pdo, $admin, 'manage_programs');
            $progId = (int)($_POST['program_id'] ?? 0);
            $pdo->prepare('DELETE FROM internship_programs WHERE id = :id')->execute([':id' => $progId]);
            aits_log_admin_activity($pdo, $admin, 'delete_program', "Deleted internship program ID #{$progId}");
            $_SESSION['admin_dash_flash_success'] = 'Internship program removed.';
            header('Location: admin-dashboard.php?section=programs');
            exit;
        }

        if ($action === 'toggle_program_field') {
            aits_require_admin_capability($pdo, $admin, 'manage_programs');
            $progId = (int)($_POST['program_id'] ?? 0);
            $field  = $_POST['field'] === 'is_featured' ? 'is_featured' : 'is_active';
            $pdo->prepare("UPDATE internship_programs SET `{$field}` = 1 - `{$field}` WHERE id = :id")->execute([':id' => $progId]);
            $_SESSION['admin_dash_flash_success'] = 'Program visibility updated.';
            header('Location: admin-dashboard.php?section=programs');
            exit;
        }

        // 5. Save / Delete Training Module
        if ($action === 'save_training') {
            aits_require_admin_capability($pdo, $admin, 'manage_programs');
            $trId  = (int)($_POST['training_id'] ?? 0);
            $title = trim((string)($_POST['title'] ?? ''));
            $icon  = trim((string)($_POST['icon'] ?? 'bi-code-slash'));
            $desc  = trim((string)($_POST['description'] ?? ''));
            $mods  = aits_parse_csv_lines((string)($_POST['modules_text'] ?? ''));
            $act   = !empty($_POST['is_active']) ? 1 : 0;
            $sort  = max(1, (int)($_POST['sort_order'] ?? 10));

            if ($title === '' || $desc === '') {
                throw new RuntimeException('Training category title and description are required.');
            }
            if ($trId > 0) {
                $pdo->prepare('UPDATE training_modules SET title = :t, icon = :i, description = :d, modules_json = :m, is_active = :a, sort_order = :s WHERE id = :id')
                    ->execute([':t' => $title, ':i' => $icon, ':d' => $desc, ':m' => json_encode($mods, JSON_UNESCAPED_UNICODE), ':a' => $act, ':s' => $sort, ':id' => $trId]);
                aits_log_admin_activity($pdo, $admin, 'update_training', "Updated training module: {$title}");
            } else {
                $pdo->prepare('INSERT INTO training_modules (title, icon, description, modules_json, is_active, sort_order) VALUES (:t, :i, :d, :m, :a, :s)')
                    ->execute([':t' => $title, ':i' => $icon, ':d' => $desc, ':m' => json_encode($mods, JSON_UNESCAPED_UNICODE), ':a' => $act, ':s' => $sort]);
                aits_log_admin_activity($pdo, $admin, 'create_training', "Added training module: {$title}");
            }
            $_SESSION['admin_dash_flash_success'] = 'Training category saved.';
            header('Location: admin-dashboard.php?section=training');
            exit;
        }

        if ($action === 'delete_training') {
            aits_require_admin_capability($pdo, $admin, 'manage_programs');
            $pdo->prepare('DELETE FROM training_modules WHERE id = :id')->execute([':id' => (int)($_POST['training_id'] ?? 0)]);
            $_SESSION['admin_dash_flash_success'] = 'Training category deleted.';
            header('Location: admin-dashboard.php?section=training');
            exit;
        }

        // 6. Save / Delete FAQ
        if ($action === 'save_faq') {
            aits_require_admin_capability($pdo, $admin, 'manage_programs');
            $faqId = (int)($_POST['faq_id'] ?? 0);
            $q     = trim((string)($_POST['question'] ?? ''));
            $a     = trim((string)($_POST['answer'] ?? ''));
            $act   = !empty($_POST['is_active']) ? 1 : 0;
            $sort  = max(1, (int)($_POST['sort_order'] ?? 10));

            if ($q === '' || $a === '') {
                throw new RuntimeException('FAQ question and answer are required.');
            }
            if ($faqId > 0) {
                $pdo->prepare('UPDATE site_faqs SET question = :q, answer = :a, is_active = :act, sort_order = :s WHERE id = :id')
                    ->execute([':q' => $q, ':a' => $a, ':act' => $act, ':s' => $sort, ':id' => $faqId]);
            } else {
                $pdo->prepare('INSERT INTO site_faqs (question, answer, is_active, sort_order) VALUES (:q, :a, :act, :s)')
                    ->execute([':q' => $q, ':a' => $a, ':act' => $act, ':s' => $sort]);
            }
            aits_log_admin_activity($pdo, $admin, 'save_faq', 'Saved FAQ item.');
            $_SESSION['admin_dash_flash_success'] = 'FAQ saved.';
            header('Location: admin-dashboard.php?section=training');
            exit;
        }

        if ($action === 'delete_faq') {
            aits_require_admin_capability($pdo, $admin, 'manage_programs');
            $pdo->prepare('DELETE FROM site_faqs WHERE id = :id')->execute([':id' => (int)($_POST['faq_id'] ?? 0)]);
            $_SESSION['admin_dash_flash_success'] = 'FAQ deleted.';
            header('Location: admin-dashboard.php?section=training');
            exit;
        }

        // 7. Update Student Account Status or Academic Info
        if ($action === 'update_student_admin') {
            aits_require_admin_capability($pdo, $admin, 'manage_students');
            $sid    = (int)($_POST['student_pk'] ?? 0);
            $status = trim((string)($_POST['account_status'] ?? 'active'));
            $course = trim((string)($_POST['course'] ?? ''));
            $year   = trim((string)($_POST['academic_year'] ?? ''));
            $college= trim((string)($_POST['college_name'] ?? ''));

            if (!in_array($status, ['active', 'inactive', 'pending', 'suspended'], true)) {
                throw new RuntimeException('Invalid student status.');
            }
            $pdo->prepare(
                'UPDATE students
                 SET account_status = :st, course = :c, academic_year = :y, college_name = :col
                 WHERE id = :id'
            )->execute([':st' => $status, ':c' => $course, ':y' => $year, ':col' => $college, ':id' => $sid]);
            aits_log_admin_activity($pdo, $admin, 'update_student', "Updated student #{$sid} status={$status}");
            $_SESSION['admin_dash_flash_success'] = 'Student record updated.';
            header('Location: admin-dashboard.php?section=students');
            exit;
        }

        // 8. Update Enrollment Progress & Status
        if ($action === 'update_enrollment') {
            aits_require_admin_capability($pdo, $admin, 'manage_applications');
            $enrId  = (int)($_POST['enrollment_id'] ?? 0);
            $prog   = max(0, min(100, (int)($_POST['progress_percent'] ?? 0)));
            $status = trim((string)($_POST['internship_status'] ?? 'active'));
            if (!in_array($status, ['upcoming', 'active', 'completed', 'cancelled'], true)) {
                $status = 'active';
            }
            $pdo->prepare('UPDATE student_enrollments SET progress_percent = :p, internship_status = :st WHERE id = :id')
                ->execute([':p' => $prog, ':st' => $status, ':id' => $enrId]);
            aits_log_admin_activity($pdo, $admin, 'update_enrollment', "Updated enrollment #{$enrId} ({$prog}%, {$status})");
            $_SESSION['admin_dash_flash_success'] = 'Internship progress updated.';
            header('Location: admin-dashboard.php?section=applications');
            exit;
        }

        // 9. Mark Assignment Completed + Send Project Completion Notification
        if ($action === 'complete_assignment') {
            aits_require_admin_capability($pdo, $admin, 'manage_applications');
            $asgnId = (int)($_POST['assignment_id'] ?? 0);
            $stmt = $pdo->prepare(
                'SELECT a.*, s.student_id, s.full_name, s.email
                 FROM student_assignments a
                 INNER JOIN students s ON s.id = a.student_id_fk
                 WHERE a.id = :id LIMIT 1'
            );
            $stmt->execute([':id' => $asgnId]);
            $asgn = $stmt->fetch();
            if ($asgn) {
                $pdo->prepare("UPDATE student_assignments SET status = 'completed', completed_at = NOW() WHERE id = :id")
                    ->execute([':id' => $asgnId]);
                if ($asgn['assignment_type'] === 'project') {
                    aits_send_notification($pdo, 'project_completion', $asgn['email'], $asgn['full_name'], [
                        'student_name'  => $asgn['full_name'],
                        'student_id'    => $asgn['student_id'],
                        'program_title' => $asgn['title'],
                        'project_title' => $asgn['title'],
                    ], ['event_key' => 'proj_done_' . $asgnId]);
                }
                aits_log_admin_activity($pdo, $admin, 'complete_assignment', "Marked assignment #{$asgnId} completed.");
                $_SESSION['admin_dash_flash_success'] = 'Assignment marked completed.';
            }
            header('Location: admin-dashboard.php?section=applications');
            exit;
        }

        // 10. Revoke / Restore Student Document
        if ($action === 'toggle_document_status') {
            aits_require_admin_capability($pdo, $admin, 'issue_documents');
            $docId = (int)($_POST['doc_id'] ?? 0);
            $newSt = $_POST['new_status'] === 'revoked' ? 'revoked' : 'active';
            $pdo->prepare('UPDATE student_documents SET status = :st WHERE id = :id')
                ->execute([':st' => $newSt, ':id' => $docId]);
            aits_log_admin_activity($pdo, $admin, 'toggle_document', "Set document #{$docId} status={$newSt}");
            $_SESSION['admin_dash_flash_success'] = "Document status updated to {$newSt}.";
            header('Location: admin-dashboard.php?section=documents');
            exit;
        }

        // 11. Update Contact Inquiry & Optional Email Reply
        if ($action === 'update_inquiry') {
            aits_require_admin_capability($pdo, $admin, 'manage_inquiries');
            $inqId  = (int)($_POST['inquiry_id'] ?? 0);
            $status = trim((string)($_POST['status'] ?? 'in_progress'));
            $notes  = trim((string)($_POST['admin_notes'] ?? ''));
            $replyMsg = trim((string)($_POST['reply_message'] ?? ''));

            if (!in_array($status, ['new', 'in_progress', 'resolved', 'archived'], true)) {
                $status = 'in_progress';
            }
            $pdo->prepare('UPDATE contact_inquiries SET status = :st, admin_notes = :n WHERE id = :id')
                ->execute([':st' => $status, ':n' => $notes !== '' ? $notes : null, ':id' => $inqId]);

            if ($replyMsg !== '') {
                $iqStmt = $pdo->prepare('SELECT inquiry_code, full_name, email, subject FROM contact_inquiries WHERE id = :id LIMIT 1');
                $iqStmt->execute([':id' => $inqId]);
                $iq = $iqStmt->fetch();
                if ($iq) {
                    aits_send_notification($pdo, 'announcement', $iq['email'], $iq['full_name'], [
                        'student_name'       => $iq['full_name'],
                        'announcement_title' => 'Re: ' . $iq['subject'] . ' (' . $iq['inquiry_code'] . ')',
                        'announcement_body'  => $replyMsg,
                    ], ['force' => true]);
                }
            }

            aits_log_admin_activity($pdo, $admin, 'update_inquiry', "Updated inquiry #{$inqId} status={$status}");
            $_SESSION['admin_dash_flash_success'] = 'Contact inquiry updated.';
            header('Location: admin-dashboard.php?section=inquiries');
            exit;
        }

        // 12. Create Additional Admin Account (Super Admin Only)
        if ($action === 'create_admin') {
            aits_require_admin_capability($pdo, $admin, 'manage_admins');
            $fullName = trim((string)($_POST['full_name'] ?? ''));
            $username = strtolower(trim((string)($_POST['username'] ?? '')));
            $email    = strtolower(trim((string)($_POST['email'] ?? '')));
            $roleIn   = strtolower(trim((string)($_POST['role'] ?? 'staff')));
            $role     = in_array($roleIn, ['super_admin', 'admin', 'staff', 'coordinator'], true) ? $roleIn : 'staff';
            $pass     = (string)($_POST['password'] ?? '');

            if (mb_strlen($fullName) < 2 || !preg_match('/^[a-z0-9_.-]{3,40}$/', $username) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Please provide valid name, username (3-40 chars), and email.');
            }
            if (!aits_is_strong_password($pass)) {
                throw new RuntimeException('Password must be 8+ chars with uppercase, lowercase, number, and symbol.');
            }
            $pdo->prepare('INSERT INTO admins (username, email, full_name, password_hash, role, is_active) VALUES (:u, :e, :n, :p, :r, 1)')
                ->execute([':u' => $username, ':e' => $email, ':n' => $fullName, ':p' => aits_hash_password($pass), ':r' => $role]);
            aits_log_admin_activity($pdo, $admin, 'create_admin', "Created {$role} account: {$username}");
            $_SESSION['admin_dash_flash_success'] = "Administrator '{$username}' ({$role}) created.";
            header('Location: admin-dashboard.php?section=admins');
            exit;
        }

        if ($action === 'toggle_admin_status') {
            aits_require_admin_capability($pdo, $admin, 'manage_admins');
            $targetId = (int)($_POST['target_admin_id'] ?? 0);
            if ($targetId === (int)$admin['id']) {
                throw new RuntimeException('You cannot deactivate your own active admin session.');
            }
            $pdo->prepare('UPDATE admins SET is_active = 1 - is_active, session_version = session_version + 1 WHERE id = :id')
                ->execute([':id' => $targetId]);
            aits_log_admin_activity($pdo, $admin, 'toggle_admin', "Toggled active state and revoked sessions for admin #{$targetId}");
            $_SESSION['admin_dash_flash_success'] = 'Administrator status updated.';
            header('Location: admin-dashboard.php?section=admins');
            exit;
        }

        if ($action === 'change_admin_password') {
            aits_require_admin_capability($pdo, $admin, 'manage_own_2fa');
            $curr = (string)($_POST['current_password'] ?? '');
            $newP = (string)($_POST['new_password'] ?? '');
            $conf = (string)($_POST['confirm_password'] ?? '');

            $pwStmt = $pdo->prepare('SELECT password_hash FROM admins WHERE id = :id LIMIT 1');
            $pwStmt->execute([':id' => (int)$admin['id']]);
            $hash = (string)$pwStmt->fetchColumn();
            if (!password_verify($curr, $hash)) {
                throw new RuntimeException('Current password is incorrect.');
            }
            if (!aits_is_strong_password($newP) || !hash_equals($newP, $conf)) {
                throw new RuntimeException('New password must meet strength rules and match confirmation.');
            }
            $pdo->prepare('UPDATE admins SET password_hash = :p, session_version = session_version + 1 WHERE id = :id')
                ->execute([':p' => aits_hash_password($newP), ':id' => (int)$admin['id']]);
            $verStmt = $pdo->prepare('SELECT session_version FROM admins WHERE id = :id LIMIT 1');
            $verStmt->execute([':id' => (int)$admin['id']]);
            $_SESSION['admin_auth']['session_version'] = max(1, (int)$verStmt->fetchColumn());
            session_regenerate_id(true);
            aits_log_admin_activity($pdo, $admin, 'change_password', 'Changed own admin password.');
            $_SESSION['admin_dash_flash_success'] = 'Your admin password has been updated.';
            header('Location: admin-dashboard.php?section=admins');
            exit;
        }

        if (in_array($action, ['save_hosting_mode', 'save_hosting_plan', 'toggle_hosting_plan', 'update_hosting_enquiry', 'update_hosting_customer', 'send_hosting_reminder'], true)) {
            aits_handle_admin_hosting_post($pdo, $admin, $action);
        }

        if (in_array($action, ['save_digital_service', 'update_digital_order'], true)) {
            aits_handle_admin_digital_services_post($pdo, $admin, $action);
        }

        if (in_array($action, ['regenerate_totp_secret', 'enable_totp_2fa', 'disable_totp_2fa', 'create_db_backup', 'verify_db_backup', 'unlock_rate_limit', 'process_deletion_request'], true)) {
            aits_handle_admin_security_post($pdo, $admin, $action);
        }
    } catch (Throwable $e) {
        error_log('AITS Admin Dashboard Action Error: ' . $e->getMessage());
        $_SESSION['admin_dash_flash_error'] = ($e instanceof RuntimeException)
            ? $e->getMessage()
            : 'Unable to complete this administrative action right now.';
        header('Location: admin-dashboard.php?section=' . urlencode($activeSection));
        exit;
    }
}

// Gather Dashboard Metrics & Lists
$adminRequestCounts = aits_get_admin_request_counts($pdo);
$stats = [
    'students'         => (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn(),
    'pending_apps'     => $adminRequestCounts['applications'],
    'hosting_reqs'     => $adminRequestCounts['hosting'],
    'digital_orders'   => $adminRequestCounts['digital_services'],
    'enrollments'      => aits_table_exists($pdo, 'student_enrollments') ? (int)$pdo->query("SELECT COUNT(*) FROM student_enrollments WHERE internship_status IN ('active','upcoming')")->fetchColumn() : 0,
    'documents'        => aits_table_exists($pdo, 'student_documents') ? (int)$pdo->query("SELECT COUNT(*) FROM student_documents WHERE status = 'active'")->fetchColumn() : 0,
    'inquiries'        => $adminRequestCounts['inquiries'],
    'emails_today'     => aits_count_emails_sent_today($pdo),
];

$searchQ = trim((string)($_GET['q'] ?? ''));

$currentPage     = '';
$pageTitle       = 'Admin Control Center | AITS – Atharva IT Services';
$pageDescription = 'Full Administrative Control Panel for AITS – Atharva IT Services.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/admin-dashboard.php';

require_once __DIR__ . '/includes/header.php';
?>

<main id="mainContent" class="aits-section aits-bg-soft py-4 py-lg-5">
    <div class="container">

        <!-- Admin Header Banner -->
        <div class="aits-dashboard-banner text-white rounded-4 p-4 p-md-5 mb-4">
            <div class="row align-items-center gy-3">
                <div class="col-lg-8">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="badge rounded-pill bg-white bg-opacity-15 text-white px-3 py-2 fw-semibold">
                            100% Website Control &bull; <?php echo aits_esc($aitsConfig['brand']['display']); ?>
                        </span>
                        <?php if ($adminRequestCounts['total'] > 0): ?>
                            <span class="badge rounded-pill text-bg-warning text-dark px-3 py-2 fw-bold">
                                <i class="bi bi-bell-fill me-1" aria-hidden="true"></i>
                                <?php echo aits_esc(aits_format_request_count_label($adminRequestCounts['total'])); ?> Waiting
                            </span>
                        <?php endif; ?>
                    </div>
                    <h1 class="h2 fw-bold mb-1">Admin Control Center</h1>
                    <p class="text-white-75 mb-0 small">
                        Signed in as <strong><?php echo aits_esc($admin['full_name']); ?></strong> (<?php echo aits_esc($admin['role']); ?>)
                        &bull; Applications: <strong><?php echo aits_esc(aits_format_request_count_label($stats['pending_apps'])); ?></strong>
                        &bull; Hosting: <strong><?php echo aits_esc(aits_format_request_count_label($stats['hosting_reqs'])); ?></strong>
                        &bull; Digital Services: <strong><?php echo aits_esc(aits_format_request_count_label($stats['digital_orders'])); ?></strong>
                        &bull; Contact: <strong><?php echo aits_esc(aits_format_request_count_label($stats['inquiries'])); ?></strong>
                    </p>
                </div>
                <div class="col-lg-4 d-flex flex-wrap justify-content-lg-end gap-2">
                    <a href="admin-email.php?tab=smtp" class="btn btn-light text-navy rounded-pill px-3 py-2 fw-bold">
                        <i class="bi bi-envelope-at me-1" aria-hidden="true"></i>Email &amp; API
                    </a>
                    <form method="POST" action="admin-logout.php" class="d-inline">
                        <?php echo aits_csrf_field(); ?>
                        <button type="submit" class="btn btn-outline-light rounded-pill px-3 py-2 fw-semibold">
                            <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Logout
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

        <?php if (!$cmsTablesReady): ?>
            <div class="alert alert-warning rounded-3 mb-4 small" role="status">
                <i class="bi bi-database-exclamation me-2" aria-hidden="true"></i>
                <strong>CMS Migration Pending:</strong> Import <code>database/005_create_admin_cms_tables.sql</code> to enable live editing of Website Content, Internship Programs, Training, FAQs, Contact Inquiries, and Audit Logs.
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Unified Sidebar -->
            <div class="col-lg-3">
                <?php
                $adminNavCurrent = $activeSection;
                require __DIR__ . '/includes/admin_sidebar.php';
                ?>
            </div>

            <!-- Main Admin Workspace -->
            <div class="col-lg-9">

                <?php if ($adminRequestCounts['total'] > 0): ?>
                    <!-- Incoming Requests Quick Alert Bar (Visible across all Admin Panel sections) -->
                    <div class="aits-card p-3 mb-4 border-warning bg-warning-subtle">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="small fw-bold text-navy">
                                <i class="bi bi-bell-fill text-warning me-2" aria-hidden="true"></i>
                                Incoming Pending Requests (<?php echo aits_esc(aits_format_request_count_label($adminRequestCounts['total'])); ?>):
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <?php if ($stats['pending_apps'] > 0): ?>
                                    <a href="admin-dashboard.php?section=applications" class="btn btn-sm btn-light border fw-semibold rounded-pill px-3">
                                        Internships: <span class="badge text-bg-danger ms-1"><?php echo aits_esc(aits_format_request_count_label($stats['pending_apps'])); ?></span>
                                    </a>
                                <?php endif; ?>
                                <?php if ($stats['hosting_reqs'] > 0): ?>
                                    <a href="admin-dashboard.php?section=hosting#adminHostingEnquiries" class="btn btn-sm btn-light border fw-semibold rounded-pill px-3">
                                        Web Hosting: <span class="badge text-bg-danger ms-1"><?php echo aits_esc(aits_format_request_count_label($stats['hosting_reqs'])); ?></span>
                                    </a>
                                <?php endif; ?>
                                <?php if ($stats['digital_orders'] > 0): ?>
                                    <a href="admin-dashboard.php?section=digital_services#adminDigitalOrders" class="btn btn-sm btn-light border fw-semibold rounded-pill px-3">
                                        Digital Services: <span class="badge text-bg-danger ms-1"><?php echo aits_esc(aits_format_request_count_label($stats['digital_orders'])); ?></span>
                                    </a>
                                <?php endif; ?>
                                <?php if ($stats['inquiries'] > 0): ?>
                                    <a href="admin-dashboard.php?section=inquiries" class="btn btn-sm btn-light border fw-semibold rounded-pill px-3">
                                        Contact Inbox: <span class="badge text-bg-danger ms-1"><?php echo aits_esc(aits_format_request_count_label($stats['inquiries'])); ?></span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($activeSection === 'overview'): ?>
                    <!-- KPI Cards -->
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6 col-xl-3">
                            <div class="aits-card p-3 h-100">
                                <div class="extra-small text-muted text-uppercase fw-semibold">Internship Requests</div>
                                <div class="h4 fw-bold text-royal mb-1"><?php echo aits_esc(aits_format_request_count_label($stats['pending_apps'])); ?></div>
                                <a href="admin-dashboard.php?section=applications" class="extra-small fw-semibold text-royal text-decoration-none">Review &amp; Approve &rarr;</a>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="aits-card p-3 h-100">
                                <div class="extra-small text-muted text-uppercase fw-semibold">Hosting Requests</div>
                                <div class="h4 fw-bold text-royal mb-1"><?php echo aits_esc(aits_format_request_count_label($stats['hosting_reqs'])); ?></div>
                                <a href="admin-dashboard.php?section=hosting#adminHostingEnquiries" class="extra-small fw-semibold text-royal text-decoration-none">Open Hosting Inbox &rarr;</a>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="aits-card p-3 h-100">
                                <div class="extra-small text-muted text-uppercase fw-semibold">Digital Service Orders</div>
                                <div class="h4 fw-bold text-royal mb-1"><?php echo aits_esc(aits_format_request_count_label($stats['digital_orders'])); ?></div>
                                <a href="admin-dashboard.php?section=digital_services#adminDigitalOrders" class="extra-small fw-semibold text-royal text-decoration-none">Open Orders &rarr;</a>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="aits-card p-3 h-100">
                                <div class="extra-small text-muted text-uppercase fw-semibold">Contact Requests</div>
                                <div class="h4 fw-bold text-navy mb-1"><?php echo aits_esc(aits_format_request_count_label($stats['inquiries'])); ?></div>
                                <a href="admin-dashboard.php?section=inquiries" class="extra-small fw-semibold text-royal text-decoration-none">Open Inbox &rarr;</a>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="aits-card p-3 h-100">
                                <div class="extra-small text-muted text-uppercase fw-semibold">Registered Students</div>
                                <div class="h4 fw-bold text-navy mb-1"><?php echo $stats['students']; ?></div>
                                <a href="admin-dashboard.php?section=students" class="extra-small fw-semibold text-royal text-decoration-none">Manage Students &rarr;</a>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="aits-card p-3 h-100">
                                <div class="extra-small text-muted text-uppercase fw-semibold">Active Internships</div>
                                <div class="h4 fw-bold text-navy mb-1"><?php echo $stats['enrollments']; ?></div>
                                <a href="admin-dashboard.php?section=applications" class="extra-small fw-semibold text-royal text-decoration-none">Update Progress &rarr;</a>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="aits-card p-3 h-100">
                                <div class="extra-small text-muted text-uppercase fw-semibold">Offer Letters &amp; Certs</div>
                                <div class="h4 fw-bold text-navy mb-1"><?php echo $stats['documents']; ?></div>
                                <a href="admin-dashboard.php?section=documents" class="extra-small fw-semibold text-royal text-decoration-none">Manage Documents &rarr;</a>
                            </div>
                        </div>
                        <div class="col-sm-6 col-xl-3">
                            <div class="aits-card p-3 h-100">
                                <div class="extra-small text-muted text-uppercase fw-semibold">Emails Sent Today</div>
                                <div class="h4 fw-bold text-navy mb-1"><?php echo $stats['emails_today']; ?></div>
                                <a href="admin-email.php?tab=logs" class="extra-small fw-semibold text-royal text-decoration-none">Email History &rarr;</a>
                            </div>
                        </div>
                    </div>

                    <!-- Quick CMS Sync + Recent Admin Activity -->
                    <div class="aits-card p-4 mb-4">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom">
                            <h2 class="h5 fw-bold text-navy mb-0">Quick Control Actions</h2>
                            <?php if ($cmsTablesReady): ?>
                                <form method="POST" action="admin-dashboard.php?section=overview" class="d-inline">
                                    <?php echo aits_csrf_field(); ?>
                                    <input type="hidden" name="action" value="sync_cms_defaults">
                                    <button type="submit" class="btn btn-sm btn-aits-outline rounded-pill px-3 fw-semibold">
                                        <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Sync Default Programs/Training/FAQs to DB
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="admin-dashboard.php?section=site" class="btn btn-sm btn-aits-primary rounded-pill px-3">Edit Website Text &amp; Contact</a>
                            <a href="admin-dashboard.php?section=programs" class="btn btn-sm btn-aits-card rounded-pill px-3">Manage Internship Cards</a>
                            <a href="admin-dashboard.php?section=hosting" class="btn btn-sm btn-aits-card rounded-pill px-3">Hosting Management</a>
                            <a href="admin-dashboard.php?section=digital_services" class="btn btn-sm btn-aits-card rounded-pill px-3">Digital Services Mgmt</a>
                            <a href="admin-email.php?tab=approvals" class="btn btn-sm btn-aits-card rounded-pill px-3">Approve Applications / Issue Certs</a>
                            <a href="admin-email.php?tab=announcements" class="btn btn-sm btn-aits-card rounded-pill px-3">Send Announcement</a>
                        </div>
                    </div>

                    <?php if (aits_table_exists($pdo, 'admin_activity_logs')): ?>
                        <?php $recentLogs = $pdo->query('SELECT * FROM admin_activity_logs ORDER BY id DESC LIMIT 12')->fetchAll(); ?>
                        <div class="aits-card p-4">
                            <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">Recent Admin Activity</h2>
                            <?php if (empty($recentLogs)): ?>
                                <p class="small text-secondary mb-0">No activity recorded yet.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm align-middle small mb-0">
                                        <thead class="table-light text-muted extra-small">
                                            <tr><th>Admin</th><th>Action</th><th>Details</th><th>Time</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentLogs as $lg): ?>
                                                <tr>
                                                    <td class="fw-semibold text-navy"><?php echo aits_esc($lg['admin_username']); ?></td>
                                                    <td><code class="extra-small"><?php echo aits_esc($lg['action_type']); ?></code></td>
                                                    <td class="text-secondary"><?php echo aits_esc($lg['description']); ?></td>
                                                    <td class="extra-small text-muted"><?php echo aits_esc($lg['created_at']); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                <?php elseif ($activeSection === 'site'): ?>
                    <div class="aits-card p-4">
                        <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">Website Branding, Content, Contact &amp; Social CMS</h2>
                        <form method="POST" action="admin-dashboard.php?section=site" class="row g-3">
                            <?php echo aits_csrf_field(); ?>
                            <input type="hidden" name="action" value="save_site_settings">

                            <div class="col-12"><h3 class="h6 fw-bold text-royal text-uppercase mb-0">Branding &amp; SEO</h3></div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-navy">Brand Display Name</label>
                                <input type="text" name="brand_display" class="form-control aits-input" value="<?php echo aits_esc($aitsConfig['brand']['display']); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-navy">Tagline</label>
                                <input type="text" name="brand_tagline" class="form-control aits-input" value="<?php echo aits_esc($aitsConfig['brand']['tagline']); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-navy">Footer Copyright</label>
                                <input type="text" name="brand_copyright" class="form-control aits-input" value="<?php echo aits_esc($aitsConfig['brand']['copyright']); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-navy">Default SEO Title</label>
                                <input type="text" name="seo_title" class="form-control aits-input" value="<?php echo aits_esc($aitsConfig['seo']['title']); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-navy">Default SEO Description</label>
                                <input type="text" name="seo_description" class="form-control aits-input" value="<?php echo aits_esc($aitsConfig['seo']['description']); ?>">
                            </div>

                            <div class="col-12 mt-4"><h3 class="h6 fw-bold text-royal text-uppercase mb-0">Homepage &amp; About Content</h3></div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-navy">Hero Heading Prefix</label>
                                <input type="text" name="hero_heading_prefix" class="form-control aits-input" value="<?php echo aits_esc($aitsConfig['content']['hero_heading_prefix']); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-navy">Hero Heading Highlight (Blue)</label>
                                <input type="text" name="hero_heading_highlight" class="form-control aits-input" value="<?php echo aits_esc($aitsConfig['content']['hero_heading_highlight']); ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold text-navy">Hero Subtitle</label>
                                <textarea name="hero_subtitle" rows="2" class="form-control aits-input"><?php echo aits_esc($aitsConfig['content']['hero_subtitle']); ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold text-navy">Homepage About Intro</label>
                                <textarea name="about_intro" rows="2" class="form-control aits-input"><?php echo aits_esc($aitsConfig['content']['about_intro']); ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-navy">Our Mission (About Page)</label>
                                <textarea name="mission_text" rows="2" class="form-control aits-input"><?php echo aits_esc($aitsConfig['content']['mission_text']); ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-navy">Our Vision (About Page)</label>
                                <textarea name="vision_text" rows="2" class="form-control aits-input"><?php echo aits_esc($aitsConfig['content']['vision_text']); ?></textarea>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold text-navy">CTA Heading</label>
                                <input type="text" name="cta_heading" class="form-control aits-input" value="<?php echo aits_esc($aitsConfig['content']['cta_heading']); ?>">
                            </div>
                            <div class="col-md-7">
                                <label class="form-label small fw-semibold text-navy">CTA Subtitle</label>
                                <input type="text" name="cta_subtitle" class="form-control aits-input" value="<?php echo aits_esc($aitsConfig['content']['cta_subtitle']); ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold text-navy">Certificate Section Description</label>
                                <textarea name="certificate_desc" rows="2" class="form-control aits-input"><?php echo aits_esc($aitsConfig['content']['certificate_desc']); ?></textarea>
                            </div>

                            <div class="col-12 mt-4"><h3 class="h6 fw-bold text-royal text-uppercase mb-0">Top Announcement Banner (Optional)</h3></div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold text-navy">Banner Text (leave empty to hide)</label>
                                <input type="text" name="announcement_banner" class="form-control aits-input" value="<?php echo aits_esc($aitsConfig['content']['announcement_banner']); ?>" placeholder="e.g. Applications are open for upcoming internship batches!">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-navy">Banner Link</label>
                                <input type="text" name="announcement_link" class="form-control aits-input" value="<?php echo aits_esc($aitsConfig['content']['announcement_link']); ?>">
                            </div>

                            <div class="col-12 mt-4"><h3 class="h6 fw-bold text-royal text-uppercase mb-0">Contact &amp; Social Information</h3></div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-navy">Company Name</label>
                                <input type="text" name="contact_company" class="form-control aits-input" value="<?php echo aits_esc($aitsConfig['contact']['company']); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-navy">Website Domain</label>
                                <input type="text" name="contact_website" class="form-control aits-input" value="<?php echo aits_esc($aitsConfig['contact']['website']); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-navy">Website URL</label>
                                <input type="url" name="contact_website_url" class="form-control aits-input" value="<?php echo aits_esc($aitsConfig['contact']['website_url']); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-navy">Support Email</label>
                                <input type="email" name="contact_email" class="form-control aits-input" value="<?php echo aits_esc($aitsConfig['contact']['email']); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-navy">Support Phone</label>
                                <input type="text" name="contact_phone" class="form-control aits-input" value="<?php echo aits_esc($aitsConfig['contact']['phone']); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-navy">Location &amp; Mode</label>
                                <input type="text" name="contact_location" class="form-control aits-input" value="<?php echo aits_esc($aitsConfig['contact']['location']); ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold text-navy">Support Hours</label>
                                <input type="text" name="contact_hours" class="form-control aits-input" value="<?php echo aits_esc($aitsConfig['contact']['hours']); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold text-navy">LinkedIn URL</label>
                                <input type="url" name="social_linkedin" class="form-control aits-input" value="<?php echo aits_esc($aitsConfig['social'][0]['url'] ?? ''); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold text-navy">Instagram URL</label>
                                <input type="url" name="social_instagram" class="form-control aits-input" value="<?php echo aits_esc($aitsConfig['social'][1]['url'] ?? ''); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold text-navy">GitHub URL</label>
                                <input type="url" name="social_github" class="form-control aits-input" value="<?php echo aits_esc($aitsConfig['social'][2]['url'] ?? ''); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold text-navy">YouTube URL</label>
                                <input type="url" name="social_youtube" class="form-control aits-input" value="<?php echo aits_esc($aitsConfig['social'][3]['url'] ?? ''); ?>">
                            </div>

                            <div class="col-12 mt-3">
                                <button type="submit" class="btn btn-aits-primary rounded-pill px-5 py-2 fw-semibold">
                                    Save Website Settings <i class="bi bi-check2-circle ms-1" aria-hidden="true"></i>
                                </button>
                            </div>
                        </form>
                    </div>

                <?php elseif ($activeSection === 'programs'): ?>
                    <?php
                    $dbPrograms = aits_table_exists($pdo, 'internship_programs')
                        ? $pdo->query('SELECT * FROM internship_programs ORDER BY sort_order ASC, id ASC')->fetchAll()
                        : [];
                    $editProg = null;
                    if (isset($_GET['edit']) && (int)$_GET['edit'] > 0 && aits_table_exists($pdo, 'internship_programs')) {
                        $ep = $pdo->prepare('SELECT * FROM internship_programs WHERE id = :id LIMIT 1');
                        $ep->execute([':id' => (int)$_GET['edit']]);
                        $editProg = $ep->fetch() ?: null;
                    }
                    ?>
                    <div class="aits-card p-4 mb-4">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom">
                            <h2 class="h5 fw-bold text-navy mb-0"><?php echo $editProg ? 'Edit Internship Program' : 'Add Internship Program'; ?></h2>
                            <?php if (empty($dbPrograms) && $cmsTablesReady): ?>
                                <form method="POST" action="admin-dashboard.php?section=programs">
                                    <?php echo aits_csrf_field(); ?>
                                    <input type="hidden" name="action" value="sync_cms_defaults">
                                    <button type="submit" class="btn btn-sm btn-aits-outline rounded-pill px-3">Import Default 12 Programs</button>
                                </form>
                            <?php endif; ?>
                        </div>
                        <form method="POST" action="admin-dashboard.php?section=programs" class="row g-3">
                            <?php echo aits_csrf_field(); ?>
                            <input type="hidden" name="action" value="save_program">
                            <input type="hidden" name="program_id" value="<?php echo (int)($editProg['id'] ?? 0); ?>">
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold text-navy">Title *</label>
                                <input type="text" name="title" class="form-control aits-input" value="<?php echo aits_esc((string)($editProg['title'] ?? '')); ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-navy">Slug (auto if blank)</label>
                                <input type="text" name="slug" class="form-control aits-input" value="<?php echo aits_esc((string)($editProg['slug'] ?? '')); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold text-navy">Bootstrap Icon</label>
                                <input type="text" name="icon" class="form-control aits-input" value="<?php echo aits_esc((string)($editProg['icon'] ?? 'bi-code-slash')); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold text-navy">Type (Free / Paid)</label>
                                <select name="program_type" class="form-select aits-input">
                                    <?php foreach (['' => 'Hidden', 'Free' => 'Free', 'Paid' => 'Paid', 'Free / Paid' => 'Free / Paid'] as $tv => $tl): ?>
                                        <option value="<?php echo aits_esc($tv); ?>" <?php echo ((string)($editProg['program_type'] ?? '') === $tv) ? 'selected' : ''; ?>><?php echo aits_esc($tl); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold text-navy">Mode</label>
                                <input type="text" name="learning_mode" class="form-control aits-input" value="<?php echo aits_esc((string)($editProg['learning_mode'] ?? 'Online / Hybrid')); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold text-navy">Duration</label>
                                <input type="text" name="duration_text" class="form-control aits-input" value="<?php echo aits_esc((string)($editProg['duration_text'] ?? '')); ?>" placeholder="4 – 8 Weeks">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold text-navy">Sort Order</label>
                                <input type="number" name="sort_order" class="form-control aits-input" value="<?php echo (int)($editProg['sort_order'] ?? 10); ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold text-navy">Short Description *</label>
                                <input type="text" name="short_desc" class="form-control aits-input" value="<?php echo aits_esc((string)($editProg['short_desc'] ?? '')); ?>" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold text-navy">Detailed Description</label>
                                <textarea name="detailed_desc" rows="2" class="form-control aits-input"><?php echo aits_esc((string)($editProg['detailed_desc'] ?? '')); ?></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-navy">Skills (comma separated)</label>
                                <input type="text" name="skills_text" class="form-control aits-input" value="<?php echo aits_esc(implode(', ', json_decode((string)($editProg['skills_json'] ?? '[]'), true) ?: [])); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-navy">Technologies (comma separated)</label>
                                <input type="text" name="technologies_text" class="form-control aits-input" value="<?php echo aits_esc(implode(', ', json_decode((string)($editProg['technologies_json'] ?? '[]'), true) ?: [])); ?>">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold text-navy">Suitable Educational Background</label>
                                <input type="text" name="suitable_background" class="form-control aits-input" value="<?php echo aits_esc((string)($editProg['suitable_background'] ?? '')); ?>">
                            </div>
                            <div class="col-md-4 d-flex align-items-end gap-3 pb-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="progFeat" <?php echo !empty($editProg['is_featured']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label small" for="progFeat">Featured</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="progAct" <?php echo ($editProg === null || !empty($editProg['is_active'])) ? 'checked' : ''; ?>>
                                    <label class="form-check-label small" for="progAct">Active</label>
                                </div>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-aits-primary rounded-pill px-4 fw-semibold"><?php echo $editProg ? 'Update Program' : 'Add Program'; ?></button>
                                <?php if ($editProg): ?>
                                    <a href="admin-dashboard.php?section=programs" class="btn btn-light rounded-pill px-4 ms-2">Cancel</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>

                    <div class="aits-card p-4">
                        <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">Live CMS Programs (<?php echo count($dbPrograms); ?>)</h2>
                        <?php if (empty($dbPrograms)): ?>
                            <p class="small text-secondary mb-0">Currently serving default static programs from <code>includes/config.php</code>. Click <strong>Import Default 12 Programs</strong> above to manage them in MySQL.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table align-middle small mb-0">
                                    <thead class="table-light text-uppercase extra-small text-muted">
                                        <tr><th>Order</th><th>Title &amp; Type</th><th>Featured</th><th>Active</th><th class="text-end">Actions</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($dbPrograms as $p): ?>
                                            <tr>
                                                <td><?php echo (int)$p['sort_order']; ?></td>
                                                <td>
                                                    <div class="fw-bold text-navy"><?php echo aits_esc($p['title']); ?></div>
                                                    <div class="extra-small text-muted"><?php echo aits_esc(($p['program_type'] ?: 'No Type') . ' • ' . ($p['learning_mode'] ?: 'No Mode')); ?></div>
                                                </td>
                                                <td>
                                                    <form method="POST" action="admin-dashboard.php?section=programs">
                                                        <?php echo aits_csrf_field(); ?>
                                                        <input type="hidden" name="action" value="toggle_program_field">
                                                        <input type="hidden" name="program_id" value="<?php echo (int)$p['id']; ?>">
                                                        <input type="hidden" name="field" value="is_featured">
                                                        <button type="submit" class="btn btn-sm <?php echo $p['is_featured'] ? 'btn-primary' : 'btn-outline-secondary'; ?> rounded-pill px-2">
                                                            <?php echo $p['is_featured'] ? 'Yes' : 'No'; ?>
                                                        </button>
                                                    </form>
                                                </td>
                                                <td>
                                                    <form method="POST" action="admin-dashboard.php?section=programs">
                                                        <?php echo aits_csrf_field(); ?>
                                                        <input type="hidden" name="action" value="toggle_program_field">
                                                        <input type="hidden" name="program_id" value="<?php echo (int)$p['id']; ?>">
                                                        <input type="hidden" name="field" value="is_active">
                                                        <button type="submit" class="btn btn-sm <?php echo $p['is_active'] ? 'btn-success' : 'btn-outline-danger'; ?> rounded-pill px-2">
                                                            <?php echo $p['is_active'] ? 'Active' : 'Hidden'; ?>
                                                        </button>
                                                    </form>
                                                </td>
                                                <td class="text-end">
                                                    <a href="admin-dashboard.php?section=programs&amp;edit=<?php echo (int)$p['id']; ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">Edit</a>
                                                    <form method="POST" action="admin-dashboard.php?section=programs" class="d-inline" onsubmit="return confirm('Delete this program?');">
                                                        <?php echo aits_csrf_field(); ?>
                                                        <input type="hidden" name="action" value="delete_program">
                                                        <input type="hidden" name="program_id" value="<?php echo (int)$p['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-2">Del</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                <?php elseif ($activeSection === 'training'): ?>
                    <?php
                    $dbTraining = aits_table_exists($pdo, 'training_modules') ? $pdo->query('SELECT * FROM training_modules ORDER BY sort_order ASC, id ASC')->fetchAll() : [];
                    $dbFaqs     = aits_table_exists($pdo, 'site_faqs') ? $pdo->query('SELECT * FROM site_faqs ORDER BY sort_order ASC, id ASC')->fetchAll() : [];
                    ?>
                    <div class="aits-card p-4 mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                            <h2 class="h5 fw-bold text-navy mb-0">Training Skill Categories</h2>
                            <?php if ((empty($dbTraining) || empty($dbFaqs)) && $cmsTablesReady): ?>
                                <form method="POST" action="admin-dashboard.php?section=training">
                                    <?php echo aits_csrf_field(); ?>
                                    <input type="hidden" name="action" value="sync_cms_defaults">
                                    <button type="submit" class="btn btn-sm btn-aits-outline rounded-pill px-3">Import Default Training &amp; FAQs</button>
                                </form>
                            <?php endif; ?>
                        </div>
                        <form method="POST" action="admin-dashboard.php?section=training" class="row g-2 mb-4">
                            <?php echo aits_csrf_field(); ?>
                            <input type="hidden" name="action" value="save_training">
                            <input type="hidden" name="is_active" value="1">
                            <div class="col-md-4"><input type="text" name="title" class="form-control aits-input" placeholder="Category Title" required></div>
                            <div class="col-md-3"><input type="text" name="icon" class="form-control aits-input" value="bi-code-slash" placeholder="Bootstrap Icon"></div>
                            <div class="col-md-2"><input type="number" name="sort_order" class="form-control aits-input" value="10"></div>
                            <div class="col-md-3 d-grid"><button type="submit" class="btn btn-aits-primary rounded-pill fw-semibold">Add Category</button></div>
                            <div class="col-md-6"><input type="text" name="description" class="form-control aits-input" placeholder="Short description" required></div>
                            <div class="col-md-6"><input type="text" name="modules_text" class="form-control aits-input" placeholder="Key topics (comma separated)"></div>
                        </form>
                        <?php foreach ($dbTraining as $tr): ?>
                            <div class="p-3 rounded-3 aits-bg-soft border d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <div class="fw-bold text-navy small"><i class="bi <?php echo aits_esc($tr['icon']); ?> me-2 text-royal"></i><?php echo aits_esc($tr['title']); ?></div>
                                    <div class="extra-small text-secondary"><?php echo aits_esc($tr['description']); ?></div>
                                </div>
                                <form method="POST" action="admin-dashboard.php?section=training">
                                    <?php echo aits_csrf_field(); ?>
                                    <input type="hidden" name="action" value="delete_training">
                                    <input type="hidden" name="training_id" value="<?php echo (int)$tr['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">Delete</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="aits-card p-4">
                        <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">Internship Page FAQs</h2>
                        <form method="POST" action="admin-dashboard.php?section=training" class="row g-2 mb-4">
                            <?php echo aits_csrf_field(); ?>
                            <input type="hidden" name="action" value="save_faq">
                            <input type="hidden" name="is_active" value="1">
                            <div class="col-md-9"><input type="text" name="question" class="form-control aits-input" placeholder="FAQ Question" required></div>
                            <div class="col-md-3"><input type="number" name="sort_order" class="form-control aits-input" value="10"></div>
                            <div class="col-md-9"><textarea name="answer" rows="2" class="form-control aits-input" placeholder="FAQ Answer" required></textarea></div>
                            <div class="col-md-3 d-grid align-items-end"><button type="submit" class="btn btn-aits-primary rounded-pill py-2 fw-semibold">Add FAQ</button></div>
                        </form>
                        <?php foreach ($dbFaqs as $fq): ?>
                            <div class="p-3 rounded-3 aits-bg-soft border d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <div class="fw-bold text-navy small"><?php echo aits_esc($fq['question']); ?></div>
                                    <div class="extra-small text-secondary"><?php echo aits_esc($fq['answer']); ?></div>
                                </div>
                                <form method="POST" action="admin-dashboard.php?section=training">
                                    <?php echo aits_csrf_field(); ?>
                                    <input type="hidden" name="action" value="delete_faq">
                                    <input type="hidden" name="faq_id" value="<?php echo (int)$fq['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">Delete</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>

                <?php elseif ($activeSection === 'students'): ?>
                    <?php
                    $stuSql = 'SELECT * FROM students';
                    $stuParams = [];
                    if ($searchQ !== '') {
                        $stuSql .= ' WHERE student_id LIKE :q1 OR full_name LIKE :q2 OR email LIKE :q3 OR mobile LIKE :q4';
                        $like = '%' . $searchQ . '%';
                        $stuParams = [':q1' => $like, ':q2' => $like, ':q3' => $like, ':q4' => $like];
                    }
                    $stuSql .= ' ORDER BY id DESC LIMIT 100';
                    $stuStmt = $pdo->prepare($stuSql);
                    $stuStmt->execute($stuParams);
                    $studentsRows = $stuStmt->fetchAll();
                    ?>
                    <div class="aits-card p-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
                            <h2 class="h5 fw-bold text-navy mb-0">Registered Students (<?php echo count($studentsRows); ?>)</h2>
                            <form method="GET" action="admin-dashboard.php" class="d-flex gap-2">
                                <input type="hidden" name="section" value="students">
                                <input type="search" name="q" value="<?php echo aits_esc($searchQ); ?>" class="form-control form-control-sm" placeholder="Search ID, name, email...">
                                <button type="submit" class="btn btn-sm btn-aits-primary rounded-pill px-3">Search</button>
                            </form>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-middle small mb-0">
                                <thead class="table-light extra-small text-uppercase text-muted">
                                    <tr><th>Student ID &amp; Name</th><th>Contact</th><th>Academic Info</th><th>Status &amp; Save</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($studentsRows as $st): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold text-royal"><?php echo aits_esc($st['student_id']); ?></div>
                                                <div class="fw-semibold text-navy"><?php echo aits_esc($st['full_name']); ?></div>
                                            </td>
                                            <td>
                                                <div><?php echo aits_esc($st['email']); ?></div>
                                                <div class="extra-small text-muted"><?php echo aits_esc($st['mobile']); ?></div>
                                            </td>
                                            <td>
                                                <form method="POST" action="admin-dashboard.php?section=students" class="row g-1 align-items-center">
                                                    <?php echo aits_csrf_field(); ?>
                                                    <input type="hidden" name="action" value="update_student_admin">
                                                    <input type="hidden" name="student_pk" value="<?php echo (int)$st['id']; ?>">
                                                    <div class="col-6">
                                                        <input type="text" name="course" value="<?php echo aits_esc($st['course']); ?>" class="form-control form-control-sm">
                                                    </div>
                                                    <div class="col-6">
                                                        <input type="text" name="academic_year" value="<?php echo aits_esc($st['academic_year']); ?>" class="form-control form-control-sm">
                                                    </div>
                                                    <div class="col-12">
                                                        <input type="text" name="college_name" value="<?php echo aits_esc($st['college_name']); ?>" class="form-control form-control-sm">
                                                    </div>
                                            </td>
                                            <td>
                                                    <div class="d-flex gap-1">
                                                        <select name="account_status" class="form-select form-select-sm">
                                                            <?php foreach (['active', 'inactive', 'pending', 'suspended'] as $accSt): ?>
                                                                <option value="<?php echo $accSt; ?>" <?php echo ($st['account_status'] === $accSt) ? 'selected' : ''; ?>><?php echo ucfirst($accSt); ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                        <button type="submit" class="btn btn-sm btn-aits-primary rounded-pill px-3">Save</button>
                                                    </div>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                <?php elseif ($activeSection === 'applications'): ?>
                    <?php
                    $enrollRows = aits_table_exists($pdo, 'student_enrollments')
                        ? $pdo->query('SELECT e.*, s.student_id, s.full_name FROM student_enrollments e INNER JOIN students s ON s.id = e.student_id_fk ORDER BY e.id DESC LIMIT 50')->fetchAll()
                        : [];
                    $assignRows = aits_table_exists($pdo, 'student_assignments')
                        ? $pdo->query('SELECT a.*, s.student_id, s.full_name FROM student_assignments a INNER JOIN students s ON s.id = a.student_id_fk ORDER BY a.id DESC LIMIT 50')->fetchAll()
                        : [];
                    ?>
                    <div class="aits-card p-4 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <h2 class="h5 fw-bold text-navy mb-1">Pending Applications, Approvals &amp; Training</h2>
                            <p class="small text-secondary mb-0">Approve or reject applications (auto-generates Offer Letter PDF &amp; sends email) or assign training/projects.</p>
                        </div>
                        <a href="admin-email.php?tab=approvals" class="btn btn-aits-primary rounded-pill px-4 fw-semibold">
                            Open Approvals &amp; Issuance Console <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                        </a>
                    </div>

                    <div class="aits-card p-4 mb-4">
                        <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">Internship Enrollments &amp; Progress Control</h2>
                        <?php if (empty($enrollRows)): ?>
                            <p class="small text-secondary mb-0">No active enrollments yet.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table align-middle small mb-0">
                                    <thead class="table-light extra-small text-muted">
                                        <tr><th>Enrollment / Student</th><th>Program</th><th>Progress &amp; Status</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($enrollRows as $er): ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-bold text-royal"><?php echo aits_esc($er['enrollment_code']); ?></div>
                                                    <div class="fw-semibold text-navy"><?php echo aits_esc($er['full_name'] . ' (' . $er['student_id'] . ')'); ?></div>
                                                </td>
                                                <td><?php echo aits_esc($er['program_title']); ?></td>
                                                <td>
                                                    <form method="POST" action="admin-dashboard.php?section=applications" class="d-flex gap-1 align-items-center">
                                                        <?php echo aits_csrf_field(); ?>
                                                        <input type="hidden" name="action" value="update_enrollment">
                                                        <input type="hidden" name="enrollment_id" value="<?php echo (int)$er['id']; ?>">
                                                        <input type="number" name="progress_percent" value="<?php echo (int)$er['progress_percent']; ?>" min="0" max="100" class="form-control form-control-sm" style="width:70px;">
                                                        <select name="internship_status" class="form-select form-select-sm" style="width:120px;">
                                                            <?php foreach (['upcoming', 'active', 'completed', 'cancelled'] as $ist): ?>
                                                                <option value="<?php echo $ist; ?>" <?php echo ($er['internship_status'] === $ist) ? 'selected' : ''; ?>><?php echo ucfirst($ist); ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                        <button type="submit" class="btn btn-sm btn-aits-primary rounded-pill px-3">Update</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="aits-card p-4">
                        <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">Assigned Training &amp; Projects</h2>
                        <?php if (empty($assignRows)): ?>
                            <p class="small text-secondary mb-0">No training or project assignments created yet.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table align-middle small mb-0">
                                    <thead class="table-light extra-small text-muted">
                                        <tr><th>Student</th><th>Type &amp; Title</th><th>Status</th><th class="text-end">Action</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($assignRows as $ar): ?>
                                            <tr>
                                                <td><?php echo aits_esc($ar['student_id'] . ' – ' . $ar['full_name']); ?></td>
                                                <td>
                                                    <span class="badge rounded-pill text-bg-light border text-capitalize"><?php echo aits_esc($ar['assignment_type']); ?></span>
                                                    <strong class="ms-1 text-navy"><?php echo aits_esc($ar['title']); ?></strong>
                                                </td>
                                                <td><span class="badge rounded-pill text-bg-light border text-capitalize"><?php echo aits_esc($ar['status']); ?></span></td>
                                                <td class="text-end">
                                                    <?php if ($ar['status'] === 'assigned'): ?>
                                                        <form method="POST" action="admin-dashboard.php?section=applications">
                                                            <?php echo aits_csrf_field(); ?>
                                                            <input type="hidden" name="action" value="complete_assignment">
                                                            <input type="hidden" name="assignment_id" value="<?php echo (int)$ar['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-success rounded-pill px-3">Mark Completed</button>
                                                        </form>
                                                    <?php else: ?>
                                                        <span class="extra-small text-muted">Completed</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                <?php elseif ($activeSection === 'documents'): ?>
                    <?php
                    $docs = aits_table_exists($pdo, 'student_documents')
                        ? $pdo->query('SELECT d.*, s.student_id, s.full_name FROM student_documents d INNER JOIN students s ON s.id = d.student_id_fk ORDER BY d.id DESC LIMIT 100')->fetchAll()
                        : [];
                    ?>
                    <div class="aits-card p-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
                            <div>
                                <h2 class="h5 fw-bold text-navy mb-0">Issued Offer Letters &amp; Certificates</h2>
                                <p class="extra-small text-muted mb-0">Note: Offer letters may be emailed; Certificates are issued to Student Dashboard only.</p>
                            </div>
                            <a href="admin-email.php?tab=approvals" class="btn btn-sm btn-aits-primary rounded-pill px-3">Issue New Document</a>
                        </div>
                        <?php if (empty($docs)): ?>
                            <p class="small text-secondary mb-0">No PDF documents generated yet.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table align-middle small mb-0">
                                    <thead class="table-light extra-small text-muted">
                                        <tr><th>Code &amp; Type</th><th>Student</th><th>Program</th><th>Status</th><th class="text-end">Actions</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($docs as $dc): ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-bold text-royal"><?php echo aits_esc($dc['document_code']); ?></div>
                                                    <div class="extra-small text-muted text-capitalize"><?php echo aits_esc(str_replace('_', ' ', $dc['document_type'])); ?></div>
                                                </td>
                                                <td><?php echo aits_esc($dc['full_name'] . ' (' . $dc['student_id'] . ')'); ?></td>
                                                <td><?php echo aits_esc($dc['program_title']); ?></td>
                                                <td>
                                                    <span class="badge rounded-pill <?php echo $dc['status'] === 'active' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'; ?> text-capitalize">
                                                        <?php echo aits_esc($dc['status']); ?>
                                                    </span>
                                                </td>
                                                <td class="text-end">
                                                    <a href="download-document.php?code=<?php echo urlencode($dc['document_code']); ?>&amp;inline=1" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3">PDF</a>
                                                    <form method="POST" action="admin-dashboard.php?section=documents" class="d-inline">
                                                        <?php echo aits_csrf_field(); ?>
                                                        <input type="hidden" name="action" value="toggle_document_status">
                                                        <input type="hidden" name="doc_id" value="<?php echo (int)$dc['id']; ?>">
                                                        <input type="hidden" name="new_status" value="<?php echo $dc['status'] === 'active' ? 'revoked' : 'active'; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-2">
                                                            <?php echo $dc['status'] === 'active' ? 'Revoke' : 'Restore'; ?>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                <?php elseif ($activeSection === 'inquiries'): ?>
                    <?php
                    $inqs = aits_table_exists($pdo, 'contact_inquiries')
                        ? $pdo->query('SELECT * FROM contact_inquiries ORDER BY id DESC LIMIT 100')->fetchAll()
                        : [];
                    ?>
                    <div class="aits-card p-4">
                        <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">Website Contact Inquiries Inbox</h2>
                        <?php if (empty($inqs)): ?>
                            <p class="small text-secondary mb-0">No contact inquiries submitted yet.</p>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-3">
                                <?php foreach ($inqs as $iq): ?>
                                    <div class="p-3 rounded-4 aits-bg-soft border">
                                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                            <div>
                                                <span class="fw-bold text-royal small me-2"><?php echo aits_esc($iq['inquiry_code']); ?></span>
                                                <strong class="text-navy"><?php echo aits_esc($iq['subject']); ?></strong>
                                                <div class="extra-small text-muted">
                                                    From: <?php echo aits_esc($iq['full_name']); ?> &bull; <?php echo aits_esc($iq['email']); ?> &bull; <?php echo aits_esc($iq['mobile']); ?> &bull; <?php echo aits_esc($iq['created_at']); ?>
                                                </div>
                                            </div>
                                            <span class="badge rounded-pill text-bg-light border text-capitalize"><?php echo aits_esc(str_replace('_', ' ', $iq['status'])); ?></span>
                                        </div>
                                        <p class="small text-secondary mb-3"><?php echo nl2br(aits_esc($iq['message'])); ?></p>
                                        <form method="POST" action="admin-dashboard.php?section=inquiries" class="row g-2">
                                            <?php echo aits_csrf_field(); ?>
                                            <input type="hidden" name="action" value="update_inquiry">
                                            <input type="hidden" name="inquiry_id" value="<?php echo (int)$iq['id']; ?>">
                                            <div class="col-md-3">
                                                <select name="status" class="form-select form-select-sm">
                                                    <?php foreach (['new', 'in_progress', 'resolved', 'archived'] as $stOpt): ?>
                                                        <option value="<?php echo $stOpt; ?>" <?php echo ($iq['status'] === $stOpt) ? 'selected' : ''; ?>><?php echo ucwords(str_replace('_', ' ', $stOpt)); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <input type="text" name="admin_notes" value="<?php echo aits_esc((string)($iq['admin_notes'] ?? '')); ?>" class="form-control form-control-sm" placeholder="Internal notes">
                                            </div>
                                            <div class="col-md-5 d-flex gap-1">
                                                <input type="text" name="reply_message" class="form-control form-control-sm" placeholder="Optional email reply to sender">
                                                <button type="submit" class="btn btn-sm btn-aits-primary rounded-pill px-3">Save</button>
                                            </div>
                                        </form>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                <?php elseif ($activeSection === 'hosting'): ?>
                    <?php aits_render_admin_hosting_section($pdo, $admin); ?>

                <?php elseif ($activeSection === 'digital_services'): ?>
                    <?php aits_render_admin_digital_services_section($pdo, $admin); ?>

                <?php elseif ($activeSection === 'admins'): ?>
                    <?php $adminsRows = $pdo->query('SELECT id, username, email, full_name, role, is_active, totp_enabled, created_at FROM admins ORDER BY id ASC')->fetchAll(); ?>
                    <div class="row g-4 mb-4">
                        <div class="col-md-6">
                            <div class="aits-card p-4 h-100">
                                <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">Create Admin / Staff Account</h2>
                                <?php if (aits_admin_role_has_permission((string)$admin['role'], 'manage_admins')): ?>
                                    <form method="POST" action="admin-dashboard.php?section=admins" class="row g-2">
                                        <?php echo aits_csrf_field(); ?>
                                        <input type="hidden" name="action" value="create_admin">
                                        <div class="col-12"><input type="text" name="full_name" class="form-control aits-input" placeholder="Full Name" required></div>
                                        <div class="col-6"><input type="text" name="username" class="form-control aits-input" placeholder="Username" required></div>
                                        <div class="col-6">
                                            <select name="role" class="form-select aits-input">
                                                <option value="staff">Staff / Service Manager</option>
                                                <option value="admin">Admin (Operations)</option>
                                                <option value="super_admin">Super Admin (Full Control)</option>
                                            </select>
                                        </div>
                                        <div class="col-12"><input type="email" name="email" class="form-control aits-input" placeholder="Email" required></div>
                                        <div class="col-12"><input type="password" name="password" class="form-control aits-input" placeholder="Strong Password (8+ chars)" minlength="8" required></div>
                                        <div class="col-12 mt-2"><button type="submit" class="btn btn-aits-primary rounded-pill px-4 w-100 fw-semibold">Create Admin Account</button></div>
                                    </form>
                                <?php else: ?>
                                    <div class="alert alert-light border small text-secondary mb-0">Only <strong>Super Administrators</strong> can create or deactivate administrator accounts.</div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="aits-card p-4 h-100">
                                <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">Change My Admin Password</h2>
                                <form method="POST" action="admin-dashboard.php?section=admins" class="row g-2">
                                    <?php echo aits_csrf_field(); ?>
                                    <input type="hidden" name="action" value="change_admin_password">
                                    <div class="col-12"><input type="password" name="current_password" class="form-control aits-input" placeholder="Current Password" required></div>
                                    <div class="col-12"><input type="password" name="new_password" class="form-control aits-input" placeholder="New Strong Password" minlength="8" required></div>
                                    <div class="col-12"><input type="password" name="confirm_password" class="form-control aits-input" placeholder="Confirm New Password" minlength="8" required></div>
                                    <div class="col-12 mt-2"><button type="submit" class="btn btn-aits-outline rounded-pill px-4 w-100 fw-semibold">Update Password</button></div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="aits-card p-4">
                        <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">Administrator Accounts</h2>
                        <div class="table-responsive">
                            <table class="table align-middle small mb-0">
                                <thead class="table-light extra-small text-muted">
                                    <tr><th>Username &amp; Name</th><th>Email</th><th>Role</th><th>2FA</th><th>Status</th><th class="text-end">Action</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($adminsRows as $ar): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold text-navy"><?php echo aits_esc($ar['username']); ?></div>
                                                <div class="extra-small text-muted"><?php echo aits_esc($ar['full_name']); ?></div>
                                            </td>
                                            <td><?php echo aits_esc($ar['email']); ?></td>
                                            <td><span class="badge rounded-pill text-bg-light border"><?php echo aits_esc($ar['role']); ?></span></td>
                                            <td>
                                                <span class="badge rounded-pill <?php echo !empty($ar['totp_enabled']) ? 'bg-success-subtle text-success' : 'bg-light text-muted border'; ?>">
                                                    <?php echo !empty($ar['totp_enabled']) ? '2FA On' : 'Off'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge rounded-pill <?php echo $ar['is_active'] ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'; ?>">
                                                    <?php echo $ar['is_active'] ? 'Active' : 'Inactive'; ?>
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <?php if ((int)$ar['id'] !== (int)$admin['id'] && aits_admin_role_has_permission((string)$admin['role'], 'manage_admins')): ?>
                                                    <form method="POST" action="admin-dashboard.php?section=admins">
                                                        <?php echo aits_csrf_field(); ?>
                                                        <input type="hidden" name="action" value="toggle_admin_status">
                                                        <input type="hidden" name="target_admin_id" value="<?php echo (int)$ar['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                                            <?php echo $ar['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="extra-small text-muted"><?php echo (int)$ar['id'] === (int)$admin['id'] ? 'Current Session' : 'Super Admin Only'; ?></span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                <?php elseif ($activeSection === 'security'): ?>
                    <?php aits_render_admin_security_section($pdo, $admin); ?>
                <?php endif; ?>

            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
