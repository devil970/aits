<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mailer.php';
require_once __DIR__ . '/includes/resume_helpers.php';

$student = null;
$dashboardError = '';

try {
    $student = aits_require_student_auth();
} catch (Throwable $e) {
    $dashboardError = $e->getMessage();
}

$tabs = [
    'overview'     => ['label' => 'Overview',                   'icon' => 'bi-speedometer2'],
    'apply'        => ['label' => 'Apply for Internship',       'icon' => 'bi-send-plus'],
    'applications' => ['label' => 'My Applications',            'icon' => 'bi-file-earmark-text'],
    'internships'  => ['label' => 'My Internships',             'icon' => 'bi-laptop'],
    'documents'    => ['label' => 'Offer Letters & Certificates','icon' => 'bi-award'],
    'resumes'      => ['label' => 'My Resumes',                 'icon' => 'bi-file-earmark-person'],
    'profile'      => ['label' => 'My Profile',                 'icon' => 'bi-person-gear'],
];

$activeTab = isset($_GET['tab']) ? trim((string)$_GET['tab']) : 'overview';
if ($activeTab === 'offer-letters' || $activeTab === 'certificates') {
    $activeTab = 'documents';
}
if (!array_key_exists($activeTab, $tabs)) {
    $activeTab = 'overview';
}

$flashSuccess = '';
if (!empty($_SESSION['dash_flash_success'])) {
    $flashSuccess = (string)$_SESSION['dash_flash_success'];
    unset($_SESSION['dash_flash_success']);
}

$flashError = '';
if (!empty($_SESSION['dash_flash_error'])) {
    $flashError = (string)$_SESSION['dash_flash_error'];
    unset($_SESSION['dash_flash_error']);
}

// Build program lookup map from config
$programsBySlug = [];
foreach ($aitsConfig['internships'] as $prog) {
    $programsBySlug[$prog['id']] = $prog;
}

$courses       = $aitsConfig['student_options']['courses'];
$academicYears = $aitsConfig['student_options']['academic_years'];
$genders       = $aitsConfig['student_options']['genders'];
$allowedModes  = ['Online', 'Offline', 'Hybrid'];
$allowedTracks = ['Free', 'Paid'];

$portalTablesReady = false;
$applications      = [];
$enrollments       = [];
$offerLetters      = [];
$certificates      = [];
$docsByCode        = [];
$assignments       = [];
$savedResumes      = [];

$applyForm = [
    'program_slug'          => isset($_GET['program']) ? trim((string)$_GET['program']) : '',
    'program_track'         => 'Free',
    'learning_mode'         => 'Online',
    'portfolio_url'         => '',
    'statement_of_interest' => '',
];
$actionErrors = [];

if ($student !== null) {
    try {
        $pdo = aits_get_pdo();
        $studentPk = (int)$student['id'];

        $hasAppsTable  = aits_table_exists($pdo, 'student_applications');
        $hasEnrTable   = aits_table_exists($pdo, 'student_enrollments');
        $hasCertsTable = aits_table_exists($pdo, 'student_certificates');
        $portalTablesReady = ($hasAppsTable && $hasEnrTable && $hasCertsTable);

        // Handle POST Actions
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = trim((string)($_POST['action'] ?? ''));

            if (!aits_verify_csrf($_POST['csrf_token'] ?? null)) {
                $flashError = 'Security verification failed. Please refresh the page and try again.';
            } elseif ($action === 'submit_application') {
                $activeTab = 'apply';
                if (!$hasAppsTable) {
                    $flashError = 'Applications table is not migrated yet. Please import database/003_create_student_portal_tables.sql.';
                } else {
                    $applyForm['program_slug']          = trim((string)($_POST['program_slug'] ?? ''));
                    $applyForm['program_track']         = trim((string)($_POST['program_track'] ?? 'Free'));
                    $applyForm['learning_mode']         = trim((string)($_POST['learning_mode'] ?? 'Online'));
                    $applyForm['portfolio_url']         = trim((string)($_POST['portfolio_url'] ?? ''));
                    $applyForm['statement_of_interest'] = trim((string)($_POST['statement_of_interest'] ?? ''));

                    if (!isset($programsBySlug[$applyForm['program_slug']])) {
                        $actionErrors['program_slug'] = 'Please select a valid internship program.';
                    }
                    if (!in_array($applyForm['program_track'], $allowedTracks, true)) {
                        $actionErrors['program_track'] = 'Please select Free or Paid track.';
                    }
                    if (!in_array($applyForm['learning_mode'], $allowedModes, true)) {
                        $actionErrors['learning_mode'] = 'Please select a valid learning mode.';
                    }
                    if ($applyForm['portfolio_url'] !== '') {
                        $validUrl = filter_var($applyForm['portfolio_url'], FILTER_VALIDATE_URL) !== false
                            && preg_match('/^https?:\/\//i', $applyForm['portfolio_url']) === 1;
                        if (!$validUrl || mb_strlen($applyForm['portfolio_url']) > 255) {
                            $actionErrors['portfolio_url'] = 'Please enter a valid http:// or https:// URL.';
                        }
                    }
                    if (mb_strlen($applyForm['statement_of_interest']) < 10 || mb_strlen($applyForm['statement_of_interest']) > 1000) {
                        $actionErrors['statement_of_interest'] = 'Please write 10 to 1000 characters explaining your interest and goals.';
                    }

                    if (empty($actionErrors)) {
                        $selectedProg = $programsBySlug[$applyForm['program_slug']];

                        $dupAppStmt = $pdo->prepare(
                            "SELECT id FROM student_applications
                             WHERE student_id_fk = :sid
                               AND program_slug = :slug
                               AND status IN ('pending', 'under_review', 'approved')
                             LIMIT 1"
                        );
                        $dupAppStmt->execute([
                            ':sid'  => $studentPk,
                            ':slug' => $applyForm['program_slug'],
                        ]);

                        if ($dupAppStmt->fetchColumn()) {
                            $actionErrors['program_slug'] = 'You already have an active application for this program.';
                        } else {
                            $pdo->beginTransaction();
                            try {
                                $appCode = aits_generate_prefixed_code($pdo, 'student_applications', 'application_code', 'APP');
                                $insApp = $pdo->prepare(
                                    'INSERT INTO student_applications (
                                        application_code, student_id_fk, program_slug, program_title,
                                        program_track, learning_mode, portfolio_url, statement_of_interest, status
                                    ) VALUES (
                                        :code, :sid, :slug, :title,
                                        :track, :mode, :portfolio, :statement, :status
                                    )'
                                );
                                $insApp->execute([
                                    ':code'      => $appCode,
                                    ':sid'       => $studentPk,
                                    ':slug'      => $applyForm['program_slug'],
                                    ':title'     => $selectedProg['title'],
                                    ':track'     => $applyForm['program_track'],
                                    ':mode'      => $applyForm['learning_mode'],
                                    ':portfolio' => $applyForm['portfolio_url'] !== '' ? $applyForm['portfolio_url'] : null,
                                    ':statement' => $applyForm['statement_of_interest'],
                                    ':status'    => 'pending',
                                ]);
                                $pdo->commit();
                            } catch (Throwable $txErr) {
                                if ($pdo->inTransaction()) {
                                    $pdo->rollBack();
                                }
                                throw $txErr;
                            }

                            try {
                                aits_send_notification(
                                    $pdo,
                                    'application_received',
                                    $student['email'],
                                    $student['full_name'],
                                    [
                                        'student_name'     => $student['full_name'],
                                        'student_id'       => $student['student_id'],
                                        'application_code' => $appCode,
                                        'program_title'    => $selectedProg['title'],
                                        'program_track'    => $applyForm['program_track'],
                                        'learning_mode'    => $applyForm['learning_mode'],
                                    ],
                                    ['event_key' => 'app_rcvd_' . $appCode]
                                );
                            } catch (Throwable $mailErr) {
                                error_log('AITS Application Received Email Error: ' . $mailErr->getMessage());
                            }

                            $_SESSION['dash_flash_success'] = "Application {$appCode} submitted for {$selectedProg['title']}.";
                            header('Location: student-dashboard.php?tab=applications');
                            exit;
                        }
                    }
                }
            } elseif ($action === 'withdraw_application') {
                $activeTab = 'applications';
                $appId = (int)($_POST['application_id'] ?? 0);
                if ($hasAppsTable && $appId > 0) {
                    $withdrawStmt = $pdo->prepare(
                        "UPDATE student_applications
                         SET status = 'withdrawn'
                         WHERE id = :id AND student_id_fk = :sid AND status = 'pending'"
                    );
                    $withdrawStmt->execute([':id' => $appId, ':sid' => $studentPk]);
                    if ($withdrawStmt->rowCount() > 0) {
                        $_SESSION['dash_flash_success'] = 'Your pending application has been withdrawn.';
                    } else {
                        $_SESSION['dash_flash_error'] = 'Only pending applications belonging to your account can be withdrawn.';
                    }
                    header('Location: student-dashboard.php?tab=applications');
                    exit;
                }
            } elseif ($action === 'update_profile') {
                $activeTab = 'profile';
                $fullName       = trim((string)($_POST['full_name'] ?? ''));
                $dob            = trim((string)($_POST['date_of_birth'] ?? ''));
                $gender         = trim((string)($_POST['gender'] ?? ''));
                $collegeName    = trim((string)($_POST['college_name'] ?? ''));
                $universityName = trim((string)($_POST['university_name'] ?? ''));
                $course         = trim((string)($_POST['course'] ?? ''));
                $academicYear   = trim((string)($_POST['academic_year'] ?? ''));
                $specialization = trim((string)($_POST['specialization'] ?? ''));

                if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120) {
                    $actionErrors['full_name'] = 'Full name must be 2 to 120 characters.';
                }
                $dobObj = DateTimeImmutable::createFromFormat('Y-m-d', $dob);
                $dobErr = DateTimeImmutable::getLastErrors();
                if ($dobObj === false || ($dobErr !== false && ($dobErr['warning_count'] > 0 || $dobErr['error_count'] > 0))) {
                    $actionErrors['date_of_birth'] = 'Please enter a valid date of birth.';
                } else {
                    $age = $dobObj->diff(new DateTimeImmutable('today'))->y;
                    if ($dobObj >= new DateTimeImmutable('today') || $age < 13 || $age > 85) {
                        $actionErrors['date_of_birth'] = 'Date of birth must correspond to age 13–85 years.';
                    }
                }
                if ($gender !== '' && !in_array($gender, $genders, true)) {
                    $actionErrors['gender'] = 'Please select a valid gender option.';
                }
                if (mb_strlen($collegeName) < 2 || mb_strlen($collegeName) > 200) {
                    $actionErrors['college_name'] = 'Please enter your college or institute name.';
                }
                if (mb_strlen($universityName) < 2 || mb_strlen($universityName) > 200) {
                    $actionErrors['university_name'] = 'Please enter your university name.';
                }
                if (!in_array($course, $courses, true)) {
                    $actionErrors['course'] = 'Please select a valid course.';
                }
                if (!in_array($academicYear, $academicYears, true)) {
                    $actionErrors['academic_year'] = 'Please select a valid academic year.';
                }
                if (mb_strlen($specialization) > 150) {
                    $actionErrors['specialization'] = 'Specialization must not exceed 150 characters.';
                }

                if (empty($actionErrors)) {
                    $updProfile = $pdo->prepare(
                        'UPDATE students
                         SET full_name = :full_name,
                             date_of_birth = :dob,
                             gender = :gender,
                             college_name = :college,
                             university_name = :university,
                             course = :course,
                             academic_year = :academic_year,
                             specialization = :specialization
                         WHERE id = :id'
                    );
                    $updProfile->execute([
                        ':full_name'      => $fullName,
                        ':dob'            => $dob,
                        ':gender'         => $gender !== '' ? $gender : null,
                        ':college'        => $collegeName,
                        ':university'     => $universityName,
                        ':course'         => $course,
                        ':academic_year'  => $academicYear,
                        ':specialization' => $specialization !== '' ? $specialization : null,
                        ':id'             => $studentPk,
                    ]);
                    $_SESSION['student_auth']['full_name'] = $fullName;
                    $_SESSION['dash_flash_success'] = 'Your profile details have been updated.';
                    header('Location: student-dashboard.php?tab=profile');
                    exit;
                }
            } elseif ($action === 'change_password') {
                $activeTab = 'profile';
                $currentPassword = (string)($_POST['current_password'] ?? '');
                $newPassword     = (string)($_POST['password'] ?? '');
                $confirmPassword = (string)($_POST['confirm_password'] ?? '');

                $pwStmt = $pdo->prepare('SELECT password FROM students WHERE id = :id LIMIT 1');
                $pwStmt->execute([':id' => $studentPk]);
                $currentHash = (string)$pwStmt->fetchColumn();

                if ($currentPassword === '' || !password_verify($currentPassword, $currentHash)) {
                    $actionErrors['current_password'] = 'Your current password is incorrect.';
                }
                if (!aits_is_strong_password($newPassword)) {
                    $actionErrors['password'] = 'New password must be 8+ chars with uppercase, lowercase, number, and special character.';
                }
                if ($confirmPassword === '' || !hash_equals($newPassword, $confirmPassword)) {
                    $actionErrors['confirm_password'] = 'New password and confirm password do not match.';
                }

                if (empty($actionErrors)) {
                    aits_ensure_security_tables($pdo);
                    $updPw = $pdo->prepare('UPDATE students SET password = :password, session_version = session_version + 1 WHERE id = :id');
                    $updPw->execute([
                        ':password' => aits_hash_password($newPassword),
                        ':id'       => $studentPk,
                    ]);
                    $svStmt = $pdo->prepare('SELECT session_version FROM students WHERE id = :id LIMIT 1');
                    $svStmt->execute([':id' => $studentPk]);
                    $_SESSION['student_auth']['session_version'] = max(1, (int)$svStmt->fetchColumn());
                    session_regenerate_id(true);
                    aits_log_security_event($pdo, 'student_password_changed', 'student', (string)$student['student_id'], 'success', null, 'Student changed password and invalidated prior sessions');
                    $_SESSION['dash_flash_success'] = 'Your account password has been updated securely.';
                    header('Location: student-dashboard.php?tab=profile');
                    exit;
                }
            } elseif ($action === 'resend_verification_email') {
                aits_ensure_security_tables($pdo);
                if (!empty($student['email_verified_at'])) {
                    $_SESSION['dash_flash_success'] = 'Your email address is already verified.';
                } else {
                    $rawTok = bin2hex(random_bytes(32));
                    $pdo->prepare("UPDATE student_account_actions SET status = 'cancelled' WHERE student_id_fk = :sid AND action_type = 'email_verify' AND status = 'pending'")
                        ->execute([':sid' => $studentPk]);
                    $pdo->prepare(
                        "INSERT INTO student_account_actions (student_id_fk, action_type, token_hash, status, expires_at)
                         VALUES (:sid, 'email_verify', :th, 'pending', DATE_ADD(NOW(), INTERVAL 24 HOUR))"
                    )->execute([
                        ':sid' => $studentPk,
                        ':th'  => hash('sha256', $rawTok),
                    ]);
                    $verifyUrl = aits_base_url() . '/verify-email.php?token=' . urlencode($rawTok);
                    $mailRes = aits_send_notification($pdo, 'announcement', (string)$student['email'], (string)$student['full_name'], [
                        'student_name'       => (string)$student['full_name'],
                        'announcement_title' => 'Verify Your AITS Email Address (' . (string)$student['student_id'] . ')',
                        'announcement_body'  => "Confirm your email address within 24 hours by visiting:\n\n{$verifyUrl}",
                    ], ['force' => true]);
                    $_SESSION[$mailRes['ok'] ? 'dash_flash_success' : 'dash_flash_error'] = !empty($mailRes['ok'])
                        ? 'Verification email sent to ' . (string)$student['email'] . '.'
                        : 'Unable to send verification email right now. Please try again later.';
                }
                header('Location: student-dashboard.php?tab=' . urlencode($activeTab));
                exit;
            } elseif ($action === 'update_marketing_consent') {
                $activeTab = 'profile';
                aits_ensure_security_tables($pdo);
                $optIn = !empty($_POST['marketing_consent']) ? 1 : 0;
                $pdo->prepare('UPDATE students SET marketing_consent = :mc WHERE id = :id')
                    ->execute([':mc' => $optIn, ':id' => $studentPk]);
                aits_log_security_event($pdo, 'student_consent_updated', 'student', (string)$student['student_id'], 'success', null, 'marketing_consent=' . $optIn);
                $_SESSION['dash_flash_success'] = $optIn
                    ? 'You have opted in to AITS program & training update emails.'
                    : 'Your optional marketing consent has been withdrawn.';
                header('Location: student-dashboard.php?tab=profile');
                exit;
            } elseif ($action === 'logout_all_sessions') {
                aits_ensure_security_tables($pdo);
                $pdo->prepare('UPDATE students SET session_version = session_version + 1 WHERE id = :id')
                    ->execute([':id' => $studentPk]);
                aits_log_security_event($pdo, 'student_logout_all_sessions', 'student', (string)$student['student_id'], 'success', null, 'All active student sessions signed out');
                aits_logout_student_session();
                header('Location: student-login.php?session_revoked=1');
                exit;
            } elseif ($action === 'request_account_deletion') {
                $activeTab = 'profile';
                aits_ensure_security_tables($pdo);
                $reason = mb_substr(trim((string)($_POST['deletion_reason'] ?? '')), 0, 450);
                $confirmDel = !empty($_POST['confirm_deletion_request']);
                if (!$confirmDel) {
                    $flashError = 'Please tick the confirmation box before submitting an account deletion request.';
                } else {
                    $existsStmt = $pdo->prepare("SELECT COUNT(*) FROM student_account_actions WHERE student_id_fk = :sid AND action_type = 'account_deletion' AND status = 'pending'");
                    $existsStmt->execute([':sid' => $studentPk]);
                    if ((int)$existsStmt->fetchColumn() > 0) {
                        $_SESSION['dash_flash_error'] = 'An account & data deletion request is already pending review.';
                    } else {
                        $pdo->prepare(
                            "INSERT INTO student_account_actions (student_id_fk, action_type, reason_text, status)
                             VALUES (:sid, 'account_deletion', :reason, 'pending')"
                        )->execute([
                            ':sid'    => $studentPk,
                            ':reason' => $reason !== '' ? $reason : 'Requested via Student Dashboard',
                        ]);
                        $pdo->prepare('UPDATE students SET deletion_requested_at = NOW() WHERE id = :id')
                            ->execute([':id' => $studentPk]);
                        aits_log_security_event($pdo, 'student_deletion_requested', 'student', (string)$student['student_id'], 'alert', (string)$student['email'], 'Student submitted account deletion request');
                        $_SESSION['dash_flash_success'] = 'Your account & personal data deletion request has been logged for review in accordance with our Data Deletion Policy.';
                    }
                    header('Location: student-dashboard.php?tab=profile');
                    exit;
                }
            } elseif ($action === 'delete_resume') {
                $activeTab = 'resumes';
                $delId = (int)($_POST['resume_id'] ?? 0);
                if ($delId > 0 && aits_delete_student_resume($pdo, $delId, $studentPk)) {
                    $_SESSION['dash_flash_success'] = 'Saved resume removed from your account.';
                } else {
                    $_SESSION['dash_flash_error'] = 'Saved resume could not be deleted or was not found.';
                }
                header('Location: student-dashboard.php?tab=resumes');
                exit;
            }
        }

        // Load Student-Scoped Portal Data
        if ($hasAppsTable) {
            $appStmt = $pdo->prepare(
                'SELECT id, application_code, program_slug, program_title, program_track,
                        learning_mode, portfolio_url, statement_of_interest, status, created_at
                 FROM student_applications
                 WHERE student_id_fk = :sid
                 ORDER BY created_at DESC'
            );
            $appStmt->execute([':sid' => $studentPk]);
            $applications = $appStmt->fetchAll();
        }

        if ($hasEnrTable) {
            $enrStmt = $pdo->prepare(
                'SELECT id, enrollment_code, program_title, program_track, learning_mode,
                        start_date, end_date, progress_percent, internship_status,
                        offer_letter_code, offer_issued_at
                 FROM student_enrollments
                 WHERE student_id_fk = :sid
                 ORDER BY created_at DESC'
            );
            $enrStmt->execute([':sid' => $studentPk]);
            $enrollments = $enrStmt->fetchAll();

            foreach ($enrollments as $enr) {
                if (!empty($enr['offer_letter_code'])) {
                    $offerLetters[] = $enr;
                }
            }
        }

        if ($hasCertsTable) {
            $certStmt = $pdo->prepare(
                "SELECT id, certificate_code, program_title, issued_date, status
                 FROM student_certificates
                 WHERE student_id_fk = :sid AND status = 'issued'
                 ORDER BY issued_date DESC"
            );
            $certStmt->execute([':sid' => $studentPk]);
            $certificates = $certStmt->fetchAll();
        }

        if (aits_table_exists($pdo, 'student_documents')) {
            $docStmt = $pdo->prepare(
                "SELECT document_code, document_type, verification_token
                 FROM student_documents
                 WHERE student_id_fk = :sid AND status = 'active'"
            );
            $docStmt->execute([':sid' => $studentPk]);
            foreach ($docStmt->fetchAll() as $docRow) {
                $docsByCode[(string)$docRow['document_code']] = $docRow;
            }
        }

        if (aits_table_exists($pdo, 'student_assignments')) {
            $assignStmt = $pdo->prepare(
                'SELECT id, assignment_type, title, description, status, assigned_at, completed_at
                 FROM student_assignments
                 WHERE student_id_fk = :sid
                 ORDER BY assigned_at DESC'
            );
            $assignStmt->execute([':sid' => $studentPk]);
            $assignments = $assignStmt->fetchAll();
        }

        if (aits_table_exists($pdo, 'resume_profiles')) {
            $savedResumes = aits_get_student_resumes($pdo, $studentPk);
        }
    } catch (Throwable $e) {
        error_log('AITS Student Dashboard Data Error: ' . $e->getMessage());
        $flashError = 'Unable to load portal data right now. Please verify your database migrations.';
    }
}

function aits_status_badge_html(string $status): string
{
    $map = [
        'pending'      => ['bg-warning-subtle text-warning-emphasis border-warning-subtle', 'Pending'],
        'under_review' => ['bg-info-subtle text-info-emphasis border-info-subtle', 'Under Review'],
        'approved'     => ['bg-success-subtle text-success border-success-subtle', 'Approved'],
        'rejected'     => ['bg-danger-subtle text-danger border-danger-subtle', 'Rejected'],
        'withdrawn'    => ['bg-secondary-subtle text-secondary border-secondary-subtle', 'Withdrawn'],
        'upcoming'     => ['bg-info-subtle text-info-emphasis border-info-subtle', 'Upcoming'],
        'active'       => ['bg-primary-subtle text-primary border-primary-subtle', 'Active'],
        'completed'    => ['bg-success-subtle text-success border-success-subtle', 'Completed'],
        'cancelled'    => ['bg-danger-subtle text-danger border-danger-subtle', 'Cancelled'],
        'issued'       => ['bg-success-subtle text-success border-success-subtle', 'Issued'],
    ];
    $meta = $map[strtolower($status)] ?? ['bg-light text-dark border', ucfirst($status)];
    return '<span class="badge rounded-pill border px-2 py-1 fw-semibold ' . $meta[0] . '">' . aits_esc($meta[1]) . '</span>';
}

$currentPage     = 'student-dashboard';
$pageTitle       = 'Student Dashboard | AITS – Atharva IT Services';
$pageDescription = 'AITS Student Portal Dashboard: manage internship applications, enrollments, offer letters, certificates, and profile.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/student-dashboard.php';

require_once __DIR__ . '/includes/header.php';
?>

<main id="mainContent" class="aits-section aits-bg-soft py-4 py-lg-5">
    <div class="container">

        <?php if ($dashboardError !== ''): ?>
            <div class="alert alert-danger rounded-3" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>
                <?php echo aits_esc($dashboardError); ?>
            </div>
        <?php elseif ($student !== null): ?>

            <!-- Welcome Banner -->
            <div class="aits-dashboard-banner text-white rounded-4 p-4 p-md-5 mb-4">
                <div class="row align-items-center gy-3">
                    <div class="col-lg-8">
                        <span class="badge rounded-pill bg-white bg-opacity-15 text-white px-3 py-2 mb-2 fw-semibold">
                            AITS Student Portal &bull; <?php echo aits_esc($aitsConfig['brand']['tagline']); ?>
                        </span>
                        <h1 class="h2 fw-bold mb-1">
                            Welcome, <?php echo aits_esc($student['full_name']); ?>.
                        </h1>
                        <p class="text-white-75 mb-0 small">
                            Student ID: <strong class="text-white"><?php echo aits_esc($student['student_id']); ?></strong>
                            &bull; <?php echo aits_esc($student['course']); ?> (<?php echo aits_esc($student['academic_year']); ?>)
                            &bull; <?php echo aits_esc($student['college_name']); ?>
                        </p>
                    </div>
                    <div class="col-lg-4 d-flex flex-wrap justify-content-lg-end gap-2">
                        <a href="student-dashboard.php?tab=apply" class="btn btn-light text-navy rounded-pill px-4 py-2 fw-bold">
                            <i class="bi bi-send-plus me-1" aria-hidden="true"></i>Apply Internship
                        </a>
                        <form method="POST" action="student-logout.php" class="d-inline">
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
                    <i class="bi bi-check-circle-fill me-2" aria-hidden="true"></i>
                    <?php echo aits_esc($flashSuccess); ?>
                </div>
            <?php endif; ?>

            <?php if ($flashError !== ''): ?>
                <div class="alert alert-danger rounded-3 mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>
                    <?php echo aits_esc($flashError); ?>
                </div>
            <?php endif; ?>

            <?php if (empty($student['email_verified_at'])): ?>
                <div class="alert alert-info rounded-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2 small" role="status">
                    <div>
                        <i class="bi bi-envelope-exclamation-fill me-2" aria-hidden="true"></i>
                        <strong>Verify Your Email Address:</strong> Confirm <strong><?php echo aits_esc($student['email']); ?></strong> using the link sent to your inbox so you never miss application or offer letter notices.
                    </div>
                    <form method="POST" action="student-dashboard.php?tab=<?php echo urlencode($activeTab); ?>" class="d-inline">
                        <?php echo aits_csrf_field(); ?>
                        <input type="hidden" name="action" value="resend_verification_email">
                        <button type="submit" class="btn btn-sm btn-aits-primary rounded-pill px-3 fw-semibold">Resend Verification Link</button>
                    </form>
                </div>
            <?php endif; ?>

            <?php if (!$portalTablesReady): ?>
                <div class="alert alert-warning rounded-3 mb-4 small" role="status">
                    <i class="bi bi-database-exclamation me-2" aria-hidden="true"></i>
                    <strong>Portal Migration Pending:</strong> Run <code>database/003_create_student_portal_tables.sql</code> on your MySQL database to enable internship applications, enrollments, offer letters, and certificates. Profile viewing and editing remain active.
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <!-- Left Sidebar Navigation -->
                <div class="col-lg-4 col-xl-3">
                    <aside class="aits-card p-3 h-100" aria-label="Student Dashboard Navigation">
                        <div class="px-2 pt-1 pb-2 mb-2 border-bottom d-flex align-items-center justify-content-between">
                            <span class="extra-small fw-bold text-uppercase text-muted tracking-wider">Student Menu</span>
                            <span class="badge rounded-pill bg-success-subtle text-success extra-small text-capitalize">
                                <?php echo aits_esc($student['account_status']); ?>
                            </span>
                        </div>

                        <nav class="nav flex-column aits-dash-nav gap-1">
                            <?php foreach ($tabs as $tabKey => $tabMeta): ?>
                                <?php
                                $countBadge = null;
                                if ($tabKey === 'applications' && count($applications) > 0) $countBadge = count($applications);
                                elseif ($tabKey === 'internships' && count($enrollments) > 0) $countBadge = count($enrollments);
                                elseif ($tabKey === 'documents' && (count($offerLetters) + count($certificates)) > 0) {
                                    $countBadge = count($offerLetters) + count($certificates);
                                }
                                ?>
                                <a href="student-dashboard.php?tab=<?php echo aits_esc($tabKey); ?>"
                                   class="nav-link <?php echo ($activeTab === $tabKey) ? 'active' : ''; ?>">
                                    <i class="bi <?php echo aits_esc($tabMeta['icon']); ?>" aria-hidden="true"></i>
                                    <span class="flex-grow-1"><?php echo aits_esc($tabMeta['label']); ?></span>
                                    <?php if ($countBadge !== null): ?>
                                        <span class="badge rounded-pill text-bg-light border text-navy extra-small"><?php echo (int)$countBadge; ?></span>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        </nav>

                        <div class="mt-4 pt-3 border-top px-2">
                            <div class="extra-small text-muted mb-2">
                                Need help? Support: <strong><?php echo aits_esc($aitsConfig['contact']['phone']); ?></strong>
                            </div>
                            <form method="POST" action="student-logout.php" class="d-grid">
                                <?php echo aits_csrf_field(); ?>
                                <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill fw-semibold">
                                    <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Logout
                                </button>
                            </form>
                        </div>
                    </aside>
                </div>

                <!-- Right Main Workspace -->
                <div class="col-lg-8 col-xl-9">

                    <?php if ($activeTab === 'overview'): ?>
                        <!-- KPI Summary Cards -->
                        <div class="row g-3 mb-4">
                            <div class="col-sm-6 col-xl-3">
                                <div class="aits-card p-3 h-100">
                                    <div class="extra-small text-muted text-uppercase fw-semibold mb-1">Student ID</div>
                                    <div class="h5 fw-bold text-royal mb-0"><?php echo aits_esc($student['student_id']); ?></div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <div class="aits-card p-3 h-100">
                                    <div class="extra-small text-muted text-uppercase fw-semibold mb-1">Applications</div>
                                    <div class="h5 fw-bold text-navy mb-0"><?php echo count($applications); ?></div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <div class="aits-card p-3 h-100">
                                    <div class="extra-small text-muted text-uppercase fw-semibold mb-1">Internships</div>
                                    <div class="h5 fw-bold text-navy mb-0"><?php echo count($enrollments); ?></div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <div class="aits-card p-3 h-100">
                                    <div class="extra-small text-muted text-uppercase fw-semibold mb-1">Certificates</div>
                                    <div class="h5 fw-bold text-navy mb-0"><?php echo count($certificates); ?></div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-4">
                            <!-- Account Details Summary -->
                            <div class="col-xl-7">
                                <div class="aits-card p-4 h-100">
                                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                                        <h2 class="h5 fw-bold text-navy mb-0">
                                            <i class="bi bi-person-badge me-2 text-royal" aria-hidden="true"></i>Account Summary
                                        </h2>
                                        <a href="student-dashboard.php?tab=profile" class="btn btn-sm btn-aits-card rounded-pill">
                                            Edit Profile
                                        </a>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-sm-6">
                                            <div class="p-3 rounded-3 aits-bg-soft border h-100">
                                                <div class="extra-small text-muted text-uppercase fw-semibold mb-1">Registered Email</div>
                                                <div class="fw-semibold text-navy small text-break"><?php echo aits_esc($student['email']); ?></div>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="p-3 rounded-3 aits-bg-soft border h-100">
                                                <div class="extra-small text-muted text-uppercase fw-semibold mb-1">Registered Mobile</div>
                                                <div class="fw-semibold text-navy small"><?php echo aits_esc($student['mobile']); ?></div>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="p-3 rounded-3 aits-bg-soft border h-100">
                                                <div class="extra-small text-muted text-uppercase fw-semibold mb-1">College Name</div>
                                                <div class="fw-semibold text-navy small"><?php echo aits_esc($student['college_name']); ?></div>
                                            </div>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="p-3 rounded-3 aits-bg-soft border h-100">
                                                <div class="extra-small text-muted text-uppercase fw-semibold mb-1">Course &amp; Year</div>
                                                <div class="fw-semibold text-navy small"><?php echo aits_esc($student['course'] . ' — ' . $student['academic_year']); ?></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Recent Applications Preview -->
                            <div class="col-xl-5">
                                <div class="aits-card p-4 h-100 d-flex flex-column">
                                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                                        <h2 class="h5 fw-bold text-navy mb-0">
                                            <i class="bi bi-clock-history me-2 text-royal" aria-hidden="true"></i>Recent Activity
                                        </h2>
                                        <a href="student-dashboard.php?tab=applications" class="small fw-semibold text-royal text-decoration-none">View All</a>
                                    </div>

                                    <?php if (empty($applications)): ?>
                                        <div class="text-center my-auto py-3">
                                            <div class="aits-icon-box mx-auto mb-3"><i class="bi bi-send" aria-hidden="true"></i></div>
                                            <p class="small text-secondary mb-3">
                                                You haven't submitted an internship application yet.
                                            </p>
                                            <a href="student-dashboard.php?tab=apply" class="btn btn-aits-primary btn-sm rounded-pill px-4">
                                                Apply for Internship
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <ul class="list-unstyled mb-0 d-flex flex-column gap-2">
                                            <?php foreach (array_slice($applications, 0, 4) as $app): ?>
                                                <li class="p-2 px-3 rounded-3 aits-bg-soft border d-flex align-items-center justify-content-between gap-2">
                                                    <div>
                                                        <div class="fw-semibold text-navy small"><?php echo aits_esc($app['program_title']); ?></div>
                                                        <div class="extra-small text-muted"><?php echo aits_esc($app['application_code'] . ' • ' . $app['program_track']); ?></div>
                                                    </div>
                                                    <?php echo aits_status_badge_html((string)$app['status']); ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                    <?php elseif ($activeTab === 'apply'): ?>
                        <div class="aits-card p-4 p-md-5">
                            <h2 class="h4 fw-bold text-navy mb-1">Apply for an Internship Program</h2>
                            <p class="text-secondary small mb-4">
                                Submit an application using your verified AITS student profile (<strong><?php echo aits_esc($student['student_id']); ?></strong>).
                            </p>

                            <?php if (!empty($actionErrors)): ?>
                                <div class="alert alert-danger rounded-3 mb-4" role="alert">
                                    <ul class="mb-0 small ps-3">
                                        <?php foreach ($actionErrors as $err): ?>
                                            <li><?php echo aits_esc($err); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>

                            <form id="dashboardApplyForm" method="POST" action="student-dashboard.php?tab=apply" class="needs-validation" novalidate>
                                <?php echo aits_csrf_field(); ?>
                                <input type="hidden" name="action" value="submit_application">

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="applyProgram" class="form-label fw-semibold text-navy small">
                                            Internship Program <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select aits-input <?php echo isset($actionErrors['program_slug']) ? 'is-invalid' : ''; ?>"
                                                id="applyProgram"
                                                name="program_slug"
                                                required>
                                            <option value="">Select Internship Domain</option>
                                            <?php foreach ($aitsConfig['internships'] as $prog): ?>
                                                <option value="<?php echo aits_esc($prog['id']); ?>"
                                                        data-type="<?php echo aits_esc($prog['type']); ?>"
                                                        <?php echo ($applyForm['program_slug'] === $prog['id']) ? 'selected' : ''; ?>>
                                                    <?php echo aits_esc($prog['title'] . ($prog['type'] !== '' ? ' (' . $prog['type'] . ')' : '')); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback">Please select an internship program.</div>
                                    </div>

                                    <div class="col-md-3">
                                        <label for="applyTrack" class="form-label fw-semibold text-navy small">
                                            Preferred Track <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select aits-input" id="applyTrack" name="program_track" required>
                                            <?php foreach ($allowedTracks as $trk): ?>
                                                <option value="<?php echo aits_esc($trk); ?>" <?php echo ($applyForm['program_track'] === $trk) ? 'selected' : ''; ?>>
                                                    <?php echo aits_esc($trk); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-md-3">
                                        <label for="applyMode" class="form-label fw-semibold text-navy small">
                                            Learning Mode <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select aits-input" id="applyMode" name="learning_mode" required>
                                            <?php foreach ($allowedModes as $md): ?>
                                                <option value="<?php echo aits_esc($md); ?>" <?php echo ($applyForm['learning_mode'] === $md) ? 'selected' : ''; ?>>
                                                    <?php echo aits_esc($md); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-12">
                                        <label for="applyPortfolio" class="form-label fw-semibold text-navy small">
                                            GitHub / Portfolio Link <span class="text-muted fw-normal">(Optional)</span>
                                        </label>
                                        <input type="url"
                                               class="form-control aits-input <?php echo isset($actionErrors['portfolio_url']) ? 'is-invalid' : ''; ?>"
                                               id="applyPortfolio"
                                               name="portfolio_url"
                                               value="<?php echo aits_esc($applyForm['portfolio_url']); ?>"
                                               placeholder="https://github.com/yourusername">
                                        <div class="invalid-feedback">Please enter a valid http:// or https:// URL.</div>
                                    </div>

                                    <div class="col-12">
                                        <label for="applyStatement" class="form-label fw-semibold text-navy small">
                                            Statement of Interest / Goals <span class="text-danger">*</span>
                                        </label>
                                        <textarea class="form-control aits-input <?php echo isset($actionErrors['statement_of_interest']) ? 'is-invalid' : ''; ?>"
                                                  id="applyStatement"
                                                  name="statement_of_interest"
                                                  rows="4"
                                                  minlength="10"
                                                  maxlength="1000"
                                                  placeholder="Briefly describe what skills you want to develop and any prior familiarity with this domain..."
                                                  required><?php echo aits_esc($applyForm['statement_of_interest']); ?></textarea>
                                        <div class="invalid-feedback">Please enter 10 to 1000 characters.</div>
                                    </div>

                                    <div class="col-12 mt-3">
                                        <button type="submit" class="btn btn-aits-primary btn-lg px-5 py-3 rounded-pill fw-semibold" <?php echo !$portalTablesReady ? 'disabled' : ''; ?>>
                                            Submit Application <i class="bi bi-check2-circle ms-2" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>

                    <?php elseif ($activeTab === 'applications'): ?>
                        <div class="aits-card p-4">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4 pb-2 border-bottom">
                                <div>
                                    <h2 class="h4 fw-bold text-navy mb-0">My Applications</h2>
                                    <p class="small text-secondary mb-0">Track the status of your submitted internship applications.</p>
                                </div>
                                <a href="student-dashboard.php?tab=apply" class="btn btn-aits-primary btn-sm rounded-pill px-3">
                                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New Application
                                </a>
                            </div>

                            <?php if (empty($applications)): ?>
                                <div class="text-center py-5">
                                    <div class="aits-icon-box mx-auto mb-3"><i class="bi bi-file-earmark-text" aria-hidden="true"></i></div>
                                    <h3 class="h5 fw-bold text-navy mb-2">No Applications Yet</h3>
                                    <p class="text-secondary small mb-4">You have not submitted any internship applications yet.</p>
                                    <a href="student-dashboard.php?tab=apply" class="btn btn-aits-primary rounded-pill px-4">
                                        Apply for Your First Internship
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table align-middle mb-0">
                                        <thead class="table-light small text-uppercase text-muted">
                                            <tr>
                                                <th>App Code</th>
                                                <th>Program</th>
                                                <th>Track &amp; Mode</th>
                                                <th>Submitted</th>
                                                <th>Status</th>
                                                <th class="text-end">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($applications as $app): ?>
                                                <tr>
                                                    <td class="fw-bold text-royal small"><?php echo aits_esc($app['application_code']); ?></td>
                                                    <td class="fw-semibold text-navy small"><?php echo aits_esc($app['program_title']); ?></td>
                                                    <td class="small text-secondary"><?php echo aits_esc($app['program_track'] . ' • ' . $app['learning_mode']); ?></td>
                                                    <td class="small text-secondary"><?php echo aits_esc(date('d M Y', strtotime((string)$app['created_at']))); ?></td>
                                                    <td><?php echo aits_status_badge_html((string)$app['status']); ?></td>
                                                    <td class="text-end">
                                                        <?php if ($app['status'] === 'pending'): ?>
                                                            <form method="POST" action="student-dashboard.php?tab=applications" class="d-inline" onsubmit="return confirm('Withdraw this pending application?');">
                                                                <?php echo aits_csrf_field(); ?>
                                                                <input type="hidden" name="action" value="withdraw_application">
                                                                <input type="hidden" name="application_id" value="<?php echo (int)$app['id']; ?>">
                                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">Withdraw</button>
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

                    <?php elseif ($activeTab === 'internships'): ?>
                        <div class="aits-card p-4">
                            <div class="mb-4 pb-2 border-bottom">
                                <h2 class="h4 fw-bold text-navy mb-0">My Internships</h2>
                                <p class="small text-secondary mb-0">Your active, upcoming, and completed AITS internship enrollments.</p>
                            </div>

                            <?php if (empty($enrollments)): ?>
                                <div class="text-center py-5">
                                    <div class="aits-icon-box mx-auto mb-3"><i class="bi bi-laptop" aria-hidden="true"></i></div>
                                    <h3 class="h5 fw-bold text-navy mb-2">No Active Internships Yet</h3>
                                    <p class="text-secondary small mb-4">Once your internship application is approved and enrolled, your batch details and progress will appear here.</p>
                                    <a href="student-dashboard.php?tab=apply" class="btn btn-aits-outline rounded-pill px-4">
                                        Explore &amp; Apply
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="row g-3">
                                    <?php foreach ($enrollments as $enr): ?>
                                        <div class="col-md-6">
                                            <div class="p-4 rounded-4 aits-bg-soft border h-100">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <span class="extra-small fw-bold text-royal"><?php echo aits_esc($enr['enrollment_code']); ?></span>
                                                    <?php echo aits_status_badge_html((string)$enr['internship_status']); ?>
                                                </div>
                                                <h3 class="h5 fw-bold text-navy mb-1"><?php echo aits_esc($enr['program_title']); ?></h3>
                                                <div class="small text-secondary mb-3">
                                                    <?php echo aits_esc($enr['program_track'] . ' • ' . $enr['learning_mode']); ?>
                                                    <?php if (!empty($enr['start_date'])): ?>
                                                        <br>Duration: <?php echo aits_esc(date('d M Y', strtotime((string)$enr['start_date']))); ?>
                                                        <?php if (!empty($enr['end_date'])): ?>
                                                            – <?php echo aits_esc(date('d M Y', strtotime((string)$enr['end_date']))); ?>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="extra-small fw-semibold text-navy mb-1">
                                                    Progress: <?php echo (int)$enr['progress_percent']; ?>%
                                                </div>
                                                <div class="progress" style="height: 8px;">
                                                    <div class="progress-bar bg-royal" role="progressbar" style="width: <?php echo (int)$enr['progress_percent']; ?>%;" aria-valuenow="<?php echo (int)$enr['progress_percent']; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($assignments)): ?>
                            <div class="aits-card p-4 mt-4">
                                <div class="mb-3 pb-2 border-bottom">
                                    <h2 class="h5 fw-bold text-navy mb-0">Assigned Training &amp; Projects</h2>
                                </div>
                                <div class="row g-3">
                                    <?php foreach ($assignments as $asgn): ?>
                                        <div class="col-md-6">
                                            <div class="p-3 rounded-4 aits-bg-soft border h-100">
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <span class="badge rounded-pill text-bg-light border text-royal text-capitalize">
                                                        <?php echo aits_esc($asgn['assignment_type']); ?>
                                                    </span>
                                                    <?php echo aits_status_badge_html((string)$asgn['status']); ?>
                                                </div>
                                                <h3 class="h6 fw-bold text-navy mb-1"><?php echo aits_esc($asgn['title']); ?></h3>
                                                <?php if (!empty($asgn['description'])): ?>
                                                    <p class="small text-secondary mb-0"><?php echo aits_esc($asgn['description']); ?></p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                    <?php elseif ($activeTab === 'documents'): ?>
                        <!-- Combined Offer Letters & Certificates Tab -->
                        <div class="aits-card p-4 mb-4">
                            <div class="mb-4 pb-2 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div>
                                    <h2 class="h4 fw-bold text-navy mb-0">
                                        <i class="bi bi-envelope-paper me-2 text-royal" aria-hidden="true"></i>My Offer Letters
                                    </h2>
                                    <p class="small text-secondary mb-0">Official internship offer letters issued for your approved enrollments.</p>
                                </div>
                                <span class="badge rounded-pill text-bg-light border text-navy">
                                    <?php echo count($offerLetters); ?> Issued
                                </span>
                            </div>

                            <?php if (empty($offerLetters)): ?>
                                <div class="text-center py-4">
                                    <div class="aits-icon-box mx-auto mb-3"><i class="bi bi-envelope-paper" aria-hidden="true"></i></div>
                                    <h3 class="h6 fw-bold text-navy mb-1">No Offer Letters Issued Yet</h3>
                                    <p class="text-secondary small mb-0">Offer letters appear here automatically once your internship enrollment is approved and generated by AITS.</p>
                                </div>
                            <?php else: ?>
                                <div class="row g-3">
                                    <?php foreach ($offerLetters as $offer): ?>
                                        <div class="col-md-6">
                                            <div class="p-4 rounded-4 aits-bg-soft border h-100 d-flex flex-column">
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle">Offer Letter</span>
                                                    <span class="extra-small fw-bold text-navy"><?php echo aits_esc((string)$offer['offer_letter_code']); ?></span>
                                                </div>
                                                <h3 class="h5 fw-bold text-navy mb-1"><?php echo aits_esc($offer['program_title']); ?></h3>
                                                <p class="small text-secondary mb-3 flex-grow-1">
                                                    Track: <?php echo aits_esc($offer['program_track'] . ' (' . $offer['learning_mode'] . ')'); ?>
                                                    <?php if (!empty($offer['offer_issued_at'])): ?>
                                                        <br>Issued: <?php echo aits_esc(date('d M Y', strtotime((string)$offer['offer_issued_at']))); ?>
                                                    <?php endif; ?>
                                                </p>
                                                <div class="d-flex flex-wrap gap-2">
                                                    <button type="button"
                                                            class="btn btn-aits-primary btn-sm rounded-pill px-3 js-view-document"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#studentDocModal"
                                                            data-doc-kind="offer"
                                                            data-doc-code="<?php echo aits_esc((string)$offer['offer_letter_code']); ?>"
                                                            data-doc-program="<?php echo aits_esc($offer['program_title']); ?>"
                                                            data-doc-track="<?php echo aits_esc($offer['program_track'] . ' • ' . $offer['learning_mode']); ?>"
                                                            data-doc-date="<?php echo aits_esc(!empty($offer['offer_issued_at']) ? date('d M Y', strtotime((string)$offer['offer_issued_at'])) : 'N/A'); ?>"
                                                            data-student-name="<?php echo aits_esc($student['full_name']); ?>"
                                                            data-student-id="<?php echo aits_esc($student['student_id']); ?>">
                                                        <i class="bi bi-printer me-1" aria-hidden="true"></i>View / Print
                                                    </button>
                                                    <?php if (isset($docsByCode[(string)$offer['offer_letter_code']])): ?>
                                                        <a href="download-document.php?code=<?php echo urlencode((string)$offer['offer_letter_code']); ?>"
                                                           class="btn btn-aits-outline btn-sm rounded-pill px-3">
                                                            <i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>Download PDF
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="aits-card p-4">
                            <div class="mb-4 pb-2 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div>
                                    <h2 class="h4 fw-bold text-navy mb-0">
                                        <i class="bi bi-award me-2 text-royal" aria-hidden="true"></i>My Certificates
                                    </h2>
                                    <p class="small text-secondary mb-0">Completion certificates awarded by AITS upon fulfilling program requirements.</p>
                                </div>
                                <span class="badge rounded-pill text-bg-light border text-navy">
                                    <?php echo count($certificates); ?> Issued
                                </span>
                            </div>

                            <?php if (empty($certificates)): ?>
                                <div class="text-center py-4">
                                    <div class="aits-icon-box mx-auto mb-3"><i class="bi bi-award" aria-hidden="true"></i></div>
                                    <h3 class="h6 fw-bold text-navy mb-1">No Certificates Issued Yet</h3>
                                    <p class="text-secondary small mb-0">Your eligible AITS completion certificates will appear here once your internship or training program is completed and verified.</p>
                                </div>
                            <?php else: ?>
                                <div class="row g-3">
                                    <?php foreach ($certificates as $cert): ?>
                                        <div class="col-md-6">
                                            <div class="p-4 rounded-4 aits-bg-soft border h-100 d-flex flex-column">
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <?php echo aits_status_badge_html((string)$cert['status']); ?>
                                                    <span class="extra-small fw-bold text-navy"><?php echo aits_esc($cert['certificate_code']); ?></span>
                                                </div>
                                                <h3 class="h5 fw-bold text-navy mb-1"><?php echo aits_esc($cert['program_title']); ?></h3>
                                                <p class="small text-secondary mb-3 flex-grow-1">
                                                    Issued Date: <?php echo aits_esc(date('d M Y', strtotime((string)$cert['issued_date']))); ?>
                                                </p>
                                                <div class="d-flex flex-wrap gap-2">
                                                    <button type="button"
                                                            class="btn btn-aits-primary btn-sm rounded-pill px-3 js-view-document"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#studentDocModal"
                                                            data-doc-kind="certificate"
                                                            data-doc-code="<?php echo aits_esc($cert['certificate_code']); ?>"
                                                            data-doc-program="<?php echo aits_esc($cert['program_title']); ?>"
                                                            data-doc-track="Program Completion"
                                                            data-doc-date="<?php echo aits_esc(date('d M Y', strtotime((string)$cert['issued_date']))); ?>"
                                                            data-student-name="<?php echo aits_esc($student['full_name']); ?>"
                                                            data-student-id="<?php echo aits_esc($student['student_id']); ?>">
                                                        <i class="bi bi-award me-1" aria-hidden="true"></i>View / Print
                                                    </button>
                                                    <?php if (isset($docsByCode[(string)$cert['certificate_code']])): ?>
                                                        <a href="download-document.php?code=<?php echo urlencode((string)$cert['certificate_code']); ?>"
                                                           class="btn btn-aits-outline btn-sm rounded-pill px-3">
                                                            <i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>Download PDF
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                    <?php elseif ($activeTab === 'resumes'): ?>
                        <div class="aits-card p-4">
                            <div class="mb-4 pb-2 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div>
                                    <h2 class="h4 fw-bold text-navy mb-0">
                                        <i class="bi bi-file-earmark-person me-2 text-royal" aria-hidden="true"></i>My Saved ATS Resumes
                                    </h2>
                                    <p class="small text-secondary mb-0">Manage your saved resume versions, check estimated ATS scores, edit details, or download A4 PDFs.</p>
                                </div>
                                <a href="resume-builder.php" class="btn btn-aits-primary btn-sm rounded-pill px-4 fw-semibold">
                                    <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Create New Resume
                                </a>
                            </div>

                            <?php if (empty($savedResumes)): ?>
                                <div class="text-center py-5">
                                    <div class="aits-icon-box mx-auto mb-3"><i class="bi bi-file-earmark-text" aria-hidden="true"></i></div>
                                    <h3 class="h6 fw-bold text-navy mb-1">No Saved Resumes Yet</h3>
                                    <p class="text-secondary small mb-3">
                                        Build an ATS-friendly resume with role-specific keywords and save multiple versions directly to your student account.
                                    </p>
                                    <a href="resume-builder.php" class="btn btn-aits-primary rounded-pill px-4">
                                        Launch ATS Resume Builder
                                    </a>
                                </div>
                            <?php else: ?>
                                <?php $tplCatalog = aits_resume_templates(); ?>
                                <div class="row g-3">
                                    <?php foreach ($savedResumes as $sr): ?>
                                        <?php
                                        $srId = (int)$sr['id'];
                                        $tplLabel = $tplCatalog[$sr['selected_template']]['label'] ?? ucfirst((string)$sr['selected_template']);
                                        $atsScore = (int)$sr['ats_score_snapshot'];
                                        $scoreClass = $atsScore >= 75 ? 'bg-success-subtle text-success border-success-subtle' : ($atsScore >= 50 ? 'bg-primary-subtle text-primary border-primary-subtle' : 'bg-warning-subtle text-dark border-warning-subtle');
                                        ?>
                                        <div class="col-md-6">
                                            <div class="p-4 rounded-4 aits-bg-soft border h-100 d-flex flex-column">
                                                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                                    <span class="badge rounded-pill border <?php echo $scoreClass; ?> px-2 py-1 fw-semibold">
                                                        Est. ATS Score: <?php echo $atsScore; ?>/100
                                                    </span>
                                                    <span class="badge rounded-pill text-bg-light border text-navy extra-small">
                                                        <?php echo aits_esc($tplLabel); ?>
                                                    </span>
                                                </div>
                                                <h3 class="h5 fw-bold text-navy mb-1"><?php echo aits_esc($sr['resume_title']); ?></h3>
                                                <p class="small text-secondary mb-3 flex-grow-1">
                                                    Target Role: <strong><?php echo aits_esc($sr['target_job_role']); ?></strong><br>
                                                    Last Updated: <?php echo aits_esc(date('d M Y, h:i A', strtotime((string)$sr['updated_at']))); ?>
                                                </p>
                                                <div class="d-flex flex-wrap gap-2">
                                                    <a href="resume-builder.php?resume_id=<?php echo $srId; ?>"
                                                       class="btn btn-aits-primary btn-sm rounded-pill px-3">
                                                        <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit
                                                    </a>
                                                    <a href="resume-pdf.php?resume_id=<?php echo $srId; ?>&mode=preview"
                                                       target="_blank" rel="noopener"
                                                       class="btn btn-aits-card btn-sm rounded-pill px-3">
                                                        <i class="bi bi-eye me-1" aria-hidden="true"></i>Preview
                                                    </a>
                                                    <a href="resume-pdf.php?resume_id=<?php echo $srId; ?>"
                                                       class="btn btn-aits-outline btn-sm rounded-pill px-3">
                                                        <i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>PDF
                                                    </a>
                                                    <form method="POST" action="student-dashboard.php?tab=resumes" class="ms-auto" onsubmit="return confirm('Delete this saved resume permanently?');">
                                                        <?php echo aits_csrf_field(); ?>
                                                        <input type="hidden" name="action" value="delete_resume">
                                                        <input type="hidden" name="resume_id" value="<?php echo $srId; ?>">
                                                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">
                                                            <i class="bi bi-trash" aria-hidden="true"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                    <?php elseif ($activeTab === 'profile'): ?>
                        <?php if (!empty($actionErrors)): ?>
                            <div class="alert alert-danger rounded-3 mb-4" role="alert">
                                <ul class="mb-0 small ps-3">
                                    <?php foreach ($actionErrors as $err): ?>
                                        <li><?php echo aits_esc($err); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <!-- Edit Profile Form -->
                        <div class="aits-card p-4 mb-4">
                            <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">
                                <i class="bi bi-person-gear me-2 text-royal" aria-hidden="true"></i>Personal &amp; Educational Profile
                            </h2>

                            <form method="POST" action="student-dashboard.php?tab=profile" class="needs-validation" novalidate>
                                <?php echo aits_csrf_field(); ?>
                                <input type="hidden" name="action" value="update_profile">

                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label extra-small text-muted text-uppercase fw-semibold">Student ID (Locked)</label>
                                        <input type="text" class="form-control aits-input bg-light" value="<?php echo aits_esc($student['student_id']); ?>" readonly>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label extra-small text-muted text-uppercase fw-semibold">Registered Email (Locked)</label>
                                        <input type="text" class="form-control aits-input bg-light" value="<?php echo aits_esc($student['email']); ?>" readonly>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label extra-small text-muted text-uppercase fw-semibold">Mobile Number (Locked)</label>
                                        <input type="text" class="form-control aits-input bg-light" value="<?php echo aits_esc($student['mobile']); ?>" readonly>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="profFullName" class="form-label fw-semibold text-navy small">Full Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control aits-input" id="profFullName" name="full_name" value="<?php echo aits_esc($student['full_name']); ?>" minlength="2" maxlength="120" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="profDob" class="form-label fw-semibold text-navy small">Date of Birth <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control aits-input" id="profDob" name="date_of_birth" value="<?php echo aits_esc((string)$student['date_of_birth']); ?>" required>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="profGender" class="form-label fw-semibold text-navy small">Gender</label>
                                        <select class="form-select aits-input" id="profGender" name="gender">
                                            <option value="">Select</option>
                                            <?php foreach ($genders as $gOpt): ?>
                                                <option value="<?php echo aits_esc($gOpt); ?>" <?php echo ((string)$student['gender'] === $gOpt) ? 'selected' : ''; ?>>
                                                    <?php echo aits_esc($gOpt); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="profCollege" class="form-label fw-semibold text-navy small">College / Institute Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control aits-input" id="profCollege" name="college_name" value="<?php echo aits_esc($student['college_name']); ?>" minlength="2" maxlength="200" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="profUniv" class="form-label fw-semibold text-navy small">University Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control aits-input" id="profUniv" name="university_name" value="<?php echo aits_esc($student['university_name']); ?>" minlength="2" maxlength="200" required>
                                    </div>

                                    <div class="col-md-4">
                                        <label for="profCourse" class="form-label fw-semibold text-navy small">Course <span class="text-danger">*</span></label>
                                        <select class="form-select aits-input" id="profCourse" name="course" required>
                                            <?php foreach ($courses as $cOpt): ?>
                                                <option value="<?php echo aits_esc($cOpt); ?>" <?php echo ($student['course'] === $cOpt) ? 'selected' : ''; ?>>
                                                    <?php echo aits_esc($cOpt); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="profYear" class="form-label fw-semibold text-navy small">Academic Year <span class="text-danger">*</span></label>
                                        <select class="form-select aits-input" id="profYear" name="academic_year" required>
                                            <?php foreach ($academicYears as $yOpt): ?>
                                                <option value="<?php echo aits_esc($yOpt); ?>" <?php echo ($student['academic_year'] === $yOpt) ? 'selected' : ''; ?>>
                                                    <?php echo aits_esc($yOpt); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="profSpec" class="form-label fw-semibold text-navy small">Specialization</label>
                                        <input type="text" class="form-control aits-input" id="profSpec" name="specialization" value="<?php echo aits_esc((string)($student['specialization'] ?? '')); ?>" maxlength="150">
                                    </div>

                                    <div class="col-12 mt-3">
                                        <button type="submit" class="btn btn-aits-primary rounded-pill px-4 py-2 fw-semibold">
                                            Save Profile Changes <i class="bi bi-check2 ms-1" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>

                        <!-- Change Password Card -->
                        <div class="aits-card p-4">
                            <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">
                                <i class="bi bi-shield-lock me-2 text-royal" aria-hidden="true"></i>Change Password
                            </h2>

                            <form id="changePasswordForm" method="POST" action="student-dashboard.php?tab=profile" class="needs-validation" novalidate>
                                <?php echo aits_csrf_field(); ?>
                                <input type="hidden" name="action" value="change_password">

                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label for="currPassword" class="form-label fw-semibold text-navy small">Current Password <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="password" class="form-control aits-input" id="currPassword" name="current_password" autocomplete="current-password" required>
                                            <button class="btn btn-outline-secondary aits-eye-btn js-toggle-password" type="button" data-target="currPassword" aria-label="Toggle current password">
                                                <i class="bi bi-eye" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="dashNewPassword" class="form-label fw-semibold text-navy small">New Password <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="password" class="form-control aits-input" id="dashNewPassword" name="password" minlength="8" autocomplete="new-password" required>
                                            <button class="btn btn-outline-secondary aits-eye-btn js-toggle-password" type="button" data-target="dashNewPassword" aria-label="Toggle new password">
                                                <i class="bi bi-eye" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                        <div class="form-text extra-small" id="dashStrengthHint">8+ chars, upper, lower, number &amp; symbol.</div>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="dashConfirmPassword" class="form-label fw-semibold text-navy small">Confirm Password <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="password" class="form-control aits-input" id="dashConfirmPassword" name="confirm_password" minlength="8" autocomplete="new-password" required>
                                            <button class="btn btn-outline-secondary aits-eye-btn js-toggle-password" type="button" data-target="dashConfirmPassword" aria-label="Toggle confirm password">
                                                <i class="bi bi-eye" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-12 mt-3">
                                        <button type="submit" class="btn btn-aits-outline rounded-pill px-4 py-2 fw-semibold">
                                            Update Password <i class="bi bi-key ms-1" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>

                        <!-- Privacy, Email Verification & Consent Settings -->
                        <div class="aits-card p-4 mt-4">
                            <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">
                                <i class="bi bi-person-check me-2 text-royal" aria-hidden="true"></i>Email Verification &amp; Communication Consent
                            </h2>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-3 border-bottom">
                                <div>
                                    <div class="fw-semibold text-navy small">Registered Email Status: <?php echo aits_esc($student['email']); ?></div>
                                    <div class="extra-small text-muted">
                                        <?php echo !empty($student['email_verified_at'])
                                            ? 'Verified on ' . aits_esc((string)$student['email_verified_at'])
                                            : 'Pending confirmation — please check your inbox.'; ?>
                                    </div>
                                </div>
                                <?php if (!empty($student['email_verified_at'])): ?>
                                    <span class="badge rounded-pill bg-success-subtle text-success px-3 py-2"><i class="bi bi-patch-check-fill me-1"></i>Verified</span>
                                <?php else: ?>
                                    <form method="POST" action="student-dashboard.php?tab=profile" class="d-inline">
                                        <?php echo aits_csrf_field(); ?>
                                        <input type="hidden" name="action" value="resend_verification_email">
                                        <button type="submit" class="btn btn-sm btn-aits-primary rounded-pill px-3">Send Verification Link</button>
                                    </form>
                                <?php endif; ?>
                            </div>

                            <form method="POST" action="student-dashboard.php?tab=profile">
                                <?php echo aits_csrf_field(); ?>
                                <input type="hidden" name="action" value="update_marketing_consent">
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" role="switch" id="dashMarketingConsent" name="marketing_consent" value="1" <?php echo !empty($student['marketing_consent']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label small text-secondary" for="dashMarketingConsent">
                                        Receive optional AITS training announcements, workshops, and scholarship/program newsletters. Essential account/application notices are sent separately as required.
                                    </label>
                                </div>
                                <button type="submit" class="btn btn-sm btn-aits-outline rounded-pill px-4 fw-semibold">Save Consent Preference</button>
                            </form>
                        </div>

                        <!-- Session Security & Data Deletion Card -->
                        <div class="aits-card p-4 mt-4 border-danger-subtle">
                            <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom">
                                <i class="bi bi-shield-exclamation me-2 text-danger" aria-hidden="true"></i>Session Security &amp; Account Deletion
                            </h2>
                            <div class="mb-4 pb-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div>
                                    <div class="fw-semibold text-navy small">Active Device Sessions</div>
                                    <div class="extra-small text-muted">Sign out from every browser and device where your student account is currently logged in.</div>
                                </div>
                                <form method="POST" action="student-dashboard.php?tab=profile">
                                    <?php echo aits_csrf_field(); ?>
                                    <input type="hidden" name="action" value="logout_all_sessions">
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold">
                                        <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Logout From All Devices
                                    </button>
                                </form>
                            </div>

                            <?php if (!empty($student['deletion_requested_at'])): ?>
                                <div class="alert alert-warning small rounded-3 mb-0">
                                    <i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>
                                    Your account &amp; personal data deletion request (submitted <?php echo aits_esc((string)$student['deletion_requested_at']); ?>) is currently pending review.
                                    See <a href="data-deletion.php" class="fw-semibold text-navy">Data Deletion Policy</a>.
                                </div>
                            <?php else: ?>
                                <form method="POST" action="student-dashboard.php?tab=profile" class="row g-2">
                                    <?php echo aits_csrf_field(); ?>
                                    <input type="hidden" name="action" value="request_account_deletion">
                                    <div class="col-12">
                                        <div class="fw-semibold text-navy small">Request Account &amp; Personal Data Deletion</div>
                                        <p class="extra-small text-muted mb-2">
                                            You may request deletion of your AITS student profile and saved resumes under applicable data protection law. Review details in our
                                            <a href="data-deletion.php" target="_blank" rel="noopener noreferrer" class="text-royal fw-semibold">Data Deletion Policy</a>.
                                        </p>
                                    </div>
                                    <div class="col-12">
                                        <input type="text" name="deletion_reason" class="form-control aits-input" maxlength="450" placeholder="Optional reason for deletion request">
                                    </div>
                                    <div class="col-12">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="confirmDeletionReq" name="confirm_deletion_request" value="1" required>
                                            <label class="form-check-label extra-small text-secondary" for="confirmDeletionReq">
                                                I confirm that I want to request permanent deactivation and deletion/anonymization of my personal profile data.
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-12 mt-2">
                                        <button type="submit" class="btn btn-sm btn-danger rounded-pill px-4 fw-semibold">Submit Deletion Request</button>
                                    </div>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                </div>
            </div>

        <?php endif; ?>
    </div>
</main>

<!-- Printable Official Student Document Modal (Offer Letter / Certificate) -->
<div class="modal fade" id="studentDocModal" tabindex="-1" aria-labelledby="studentDocModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header aits-modal-header text-white border-0 px-4 py-3 d-print-none">
                <h3 class="modal-title h5 fw-bold mb-0" id="studentDocModalTitle">Official Document</h3>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="aits-certificate-frame">
                    <div class="aits-certificate-inner text-center">
                        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom text-start">
                            <div class="d-flex align-items-center gap-2">
                                <img src="<?php echo aits_esc($aitsConfig['brand']['logo_path']); ?>" alt="AITS Seal" width="44" height="44">
                                <div>
                                    <div class="fw-bold text-navy small"><?php echo aits_esc($aitsConfig['brand']['display']); ?></div>
                                    <div class="text-muted extra-small"><?php echo aits_esc($aitsConfig['brand']['tagline']); ?></div>
                                </div>
                            </div>
                            <span id="docModalCodeBadge" class="badge rounded-pill text-bg-light border text-royal fw-semibold"></span>
                        </div>
                        <div id="docModalHeading" class="text-uppercase text-royal fw-bold extra-small tracking-widest mb-1"></div>
                        <div class="text-muted small mb-2" id="docModalSubtitle"></div>
                        <div id="docModalStudentName" class="aits-cert-recipient mb-2"></div>
                        <div id="docModalStudentId" class="extra-small fw-bold text-muted mb-3"></div>
                        <p id="docModalBody" class="small text-secondary mx-auto mb-3" style="max-width: 480px;"></p>
                        <div class="d-flex align-items-end justify-content-between pt-3 border-top text-start">
                            <div>
                                <div class="aits-cert-line"></div>
                                <div class="extra-small fw-semibold text-navy mt-1">Program Coordinator</div>
                                <div class="extra-small text-muted"><?php echo aits_esc($aitsConfig['brand']['display']); ?></div>
                            </div>
                            <div class="aits-cert-seal" aria-hidden="true"><i class="bi bi-award-fill"></i></div>
                            <div class="text-end">
                                <div class="aits-cert-line ms-auto"></div>
                                <div class="extra-small fw-semibold text-navy mt-1" id="docModalDateLabel">Issued Date</div>
                                <div class="extra-small text-muted" id="docModalDateValue"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0 d-flex justify-content-between d-print-none">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-aits-primary rounded-pill px-4 fw-semibold" onclick="window.print();">
                    <i class="bi bi-printer me-1" aria-hidden="true"></i>Print / Save PDF
                </button>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
