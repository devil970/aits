<?php
/**
 * AITS – Atharva IT Services
 * AI-Powered ATS-Friendly Resume Builder
 * Supports Guest PDF Export & Logged-In Student Account Persistence
 */

require_once __DIR__ . '/includes/resume_helpers.php';

aits_start_session();

$currentPage     = 'resume-builder';
$pageTitle       = 'ATS Resume Builder | AITS – Atharva IT Services';
$pageDescription = 'Build a clean, ATS-friendly A4 resume with real-time ATS score analysis, job description keyword matching, smart phrasing suggestions, and instant text-based PDF download.';
$canonicalUrl    = $aitsConfig['brand']['url'] . '/resume-builder.php';

$student          = null;
$isStudent        = aits_is_student_logged_in();
$savedResumes     = [];
$saveFlashSuccess = '';
$saveFlashError   = '';

$templates  = aits_resume_templates();
$jobRoles   = aits_resume_job_roles();
$skillPool  = aits_resume_skill_suggestions();

$pdo = null;
try {
    $pdo = aits_get_pdo();
    if ($isStudent) {
        $studentStmt = $pdo->prepare(
            'SELECT id, student_id, full_name, email, mobile, college_name, university_name, course, academic_year, specialization, account_status
             FROM students WHERE id = :id LIMIT 1'
        );
        $studentStmt->execute([':id' => (int)$_SESSION['student_auth']['id']]);
        $studentRow = $studentStmt->fetch();
        if ($studentRow && $studentRow['account_status'] === 'active') {
            $student = $studentRow;
        } else {
            $isStudent = false;
        }
    }
} catch (Throwable $e) {
    error_log('AITS Resume Builder DB Init Warning: ' . $e->getMessage());
    $pdo = null;
}

// Handle Logged-in Student Save / Delete Actions (AJAX JSON or normal POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['builder_action'])) {
    $wantsJson = (
        str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
        || (string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch'
    );

    $sendJson = static function (int $status, array $body): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($body, JSON_UNESCAPED_UNICODE);
        exit;
    };

    if (!aits_verify_csrf($_POST['csrf_token'] ?? null)) {
        if ($wantsJson) {
            $sendJson(403, ['ok' => false, 'message' => 'Security verification failed. Please reload the page.']);
        }
        $saveFlashError = 'Security verification failed. Please refresh the page and try again.';
    } elseif (!$isStudent || $student === null || $pdo === null) {
        if ($wantsJson) {
            $sendJson(401, ['ok' => false, 'message' => 'Please login to your student account to save resumes. Note: you can still download PDF directly without logging in!']);
        }
        $saveFlashError = 'Please login to save resumes to your student account.';
    } else {
        $action = trim((string)$_POST['builder_action']);
        $studentPk = (int)$student['id'];

        if ($action === 'save_resume' || $action === 'save_as_new') {
            $rawPayload = json_decode((string)($_POST['resume_json'] ?? ''), true);
            if (!is_array($rawPayload)) {
                if ($wantsJson) {
                    $sendJson(400, ['ok' => false, 'message' => 'Invalid resume data submitted.']);
                }
                $saveFlashError = 'Invalid resume data submitted.';
            } else {
                $clean = aits_sanitize_resume_payload($rawPayload);
                $targetId = ($action === 'save_as_new') ? null : ($clean['id'] ?: null);

                // Preserve existing saved photo when updating unless cleared or newly uploaded
                $existingPhotoPath = null;
                if (!empty($clean['id'])) {
                    $prev = aits_get_student_resume($pdo, (int)$clean['id'], $studentPk);
                    if ($prev) {
                        $existingPhotoPath = $prev['photo_path'] ?? null;
                    }
                }

                if (!empty($_FILES['profile_photo']) && (int)($_FILES['profile_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $photoRes = aits_process_resume_photo_upload($_FILES['profile_photo'], true, $studentPk);
                    if (!$photoRes['ok']) {
                        if ($wantsJson) {
                            $sendJson(422, ['ok' => false, 'message' => (string)$photoRes['error']]);
                        }
                        $saveFlashError = (string)$photoRes['error'];
                    } else {
                        $clean['photo_path'] = $photoRes['path'];
                    }
                } elseif (!empty($clean['include_photo']) && $existingPhotoPath !== null) {
                    $clean['photo_path'] = $existingPhotoPath;
                } else {
                    $clean['photo_path'] = null;
                }

                if ($saveFlashError === '') {
                    try {
                        $savedId = aits_save_student_resume($pdo, $studentPk, $clean, $targetId);
                        $savedList = aits_get_student_resumes($pdo, $studentPk);
                        $analysis  = aits_calculate_ats_analysis($clean);

                        if ($wantsJson) {
                            $sendJson(200, [
                                'ok'            => true,
                                'message'       => ($action === 'save_as_new') ? 'Saved as a new resume version in your student account.' : 'Resume saved successfully to your student account.',
                                'resume_id'     => $savedId,
                                'photo_path'    => $clean['photo_path'],
                                'ats_score'     => $analysis['ats_score'],
                                'saved_resumes' => $savedList,
                            ]);
                        }
                        $saveFlashSuccess = 'Resume saved to your student account.';
                    } catch (Throwable $e) {
                        error_log('AITS Save Resume Error: ' . $e->getMessage());
                        if ($wantsJson) {
                            $sendJson(500, ['ok' => false, 'message' => 'Unable to save resume right now.']);
                        }
                        $saveFlashError = 'Unable to save resume right now.';
                    }
                }
            }
        }
    }
}

// Load initial state: either a requested saved resume (for logged-in student) or default payload
$initialResume = aits_default_resume_payload($student);
$loadedFromDb  = false;

if ($isStudent && $student !== null && $pdo !== null) {
    try {
        $savedResumes = aits_get_student_resumes($pdo, (int)$student['id']);
        $requestedId  = isset($_GET['resume_id']) ? (int)$_GET['resume_id'] : 0;
        if ($requestedId > 0) {
            $fetched = aits_get_student_resume($pdo, $requestedId, (int)$student['id']);
            if ($fetched) {
                $initialResume = $fetched;
                $loadedFromDb  = true;
            } else {
                $saveFlashError = 'Requested saved resume was not found in your account.';
            }
        }
    } catch (Throwable $e) {
        error_log('AITS Load Resumes Error: ' . $e->getMessage());
    }
}

$stepList = [
    1 => ['title' => 'Personal Info',       'icon' => 'bi-person'],
    2 => ['title' => 'Role & Summary',      'icon' => 'bi-briefcase'],
    3 => ['title' => 'Education',           'icon' => 'bi-mortarboard'],
    4 => ['title' => 'Skills',              'icon' => 'bi-tools'],
    5 => ['title' => 'Experience',          'icon' => 'bi-building'],
    6 => ['title' => 'Projects',            'icon' => 'bi-kanban'],
    7 => ['title' => 'Certifications',      'icon' => 'bi-award'],
    8 => ['title' => 'Extras & Job Match',  'icon' => 'bi-file-earmark-check'],
];

require_once __DIR__ . '/includes/header.php';
?>

<main class="aits-bg-soft py-4 py-lg-5">
    <div class="container">
        <!-- Page Hero Banner -->
        <div class="aits-card p-4 p-lg-5 mb-4 position-relative overflow-hidden aits-resume-banner">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="aits-badge-pill mb-2">
                        <i class="bi bi-stars" aria-hidden="true"></i>
                        AI-Assisted Phrasing &amp; Live ATS Scoring
                    </span>
                    <h1 class="h2 fw-bold text-navy mb-2">AITS ATS-Friendly Resume Builder</h1>
                    <p class="text-secondary mb-0">
                        Create a clean, single-column A4 resume with role-tailored suggestions, real-time Estimated ATS Compatibility scoring, job description keyword analysis, and instant text-based PDF download.
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <div class="d-flex flex-wrap justify-content-lg-end gap-2">
                        <button type="button" class="btn btn-aits-primary rounded-pill px-4 py-2 fw-semibold js-generate-pdf-btn">
                            <i class="bi bi-file-earmark-arrow-down me-1" aria-hidden="true"></i>GENERATE &amp; DOWNLOAD PDF
                        </button>
                        <button type="button" class="btn btn-aits-outline rounded-pill px-3 py-2 fw-semibold js-preview-pdf-btn">
                            <i class="bi bi-eye me-1" aria-hidden="true"></i>Preview PDF
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Account Persistence / Guest Info Strip -->
        <div class="aits-card p-3 px-4 mb-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <?php if ($isStudent && $student !== null): ?>
                    <div class="d-flex flex-wrap align-items-center gap-2 gap-md-3">
                        <span class="badge rounded-pill text-bg-success-subtle text-success border border-success-subtle px-3 py-2">
                            <i class="bi bi-person-check me-1" aria-hidden="true"></i>Logged in as <?php echo aits_esc($student['full_name']); ?>
                        </span>
                        <?php if (!empty($savedResumes)): ?>
                            <div class="d-flex align-items-center gap-2">
                                <label for="savedResumeSwitcher" class="small fw-semibold text-navy mb-0 text-nowrap">Saved Resumes:</label>
                                <select id="savedResumeSwitcher" class="form-select form-select-sm aits-input" style="min-width: 210px;">
                                    <option value="">-- New / Current Draft --</option>
                                    <?php foreach ($savedResumes as $sr): ?>
                                        <option value="<?php echo (int)$sr['id']; ?>" <?php echo ((int)$initialResume['id'] === (int)$sr['id']) ? 'selected' : ''; ?>>
                                            <?php echo aits_esc($sr['resume_title'] . ' (' . $sr['target_job_role'] . ' • ATS ' . $sr['ats_score_snapshot'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <input type="text"
                               id="resumeTitleInput"
                               class="form-control form-control-sm aits-input"
                               style="width: 190px;"
                               maxlength="150"
                               placeholder="Resume Title"
                               value="<?php echo aits_esc($initialResume['resume_title']); ?>"
                               aria-label="Resume Version Title">
                        <button type="button" id="saveResumeBtn" class="btn btn-aits-primary btn-sm rounded-pill px-3 fw-semibold">
                            <i class="bi bi-cloud-check me-1" aria-hidden="true"></i>Save Resume
                        </button>
                        <button type="button" id="saveAsNewResumeBtn" class="btn btn-aits-card btn-sm rounded-pill px-3 fw-semibold">
                            <i class="bi bi-files me-1" aria-hidden="true"></i>Save New Version
                        </button>
                        <a href="student-dashboard.php?tab=resumes" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                            My Resumes
                        </a>
                    </div>
                <?php else: ?>
                    <div class="small text-secondary">
                        <i class="bi bi-shield-check text-royal me-1" aria-hidden="true"></i>
                        <strong>Guest Mode Active:</strong> Build and download your ATS PDF immediately with zero login required.
                        <span class="d-none d-md-inline">Want to save versions for future editing?</span>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <a href="student-login.php" class="btn btn-aits-outline btn-sm rounded-pill px-3">Login to Save</a>
                        <a href="student-register.php" class="btn btn-aits-card btn-sm rounded-pill px-3">Create Free Account</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Global Alert Container -->
        <div id="builderAlertBox" class="mb-3 <?php echo ($saveFlashSuccess === '' && $saveFlashError === '') ? 'd-none' : ''; ?>">
            <?php if ($saveFlashSuccess !== ''): ?>
                <div class="alert alert-success rounded-3 mb-0"><?php echo aits_esc($saveFlashSuccess); ?></div>
            <?php endif; ?>
            <?php if ($saveFlashError !== ''): ?>
                <div class="alert alert-danger rounded-3 mb-0"><?php echo aits_esc($saveFlashError); ?></div>
            <?php endif; ?>
        </div>

        <!-- OPTION 1 vs OPTION 2: Create New Resume or Upload Existing Resume Auto-Fill -->
        <div class="aits-card p-4 mb-4 border-primary-subtle">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <span class="extra-small fw-bold text-royal text-uppercase">Quick Start Mode</span>
                    <h2 class="h5 fw-bold text-navy mb-0">Already Have a Resume? Upload It &amp; Auto-Fill Your Details</h2>
                </div>
                <span class="badge rounded-pill text-bg-light border text-secondary extra-small">
                    <i class="bi bi-shield-lock me-1 text-royal" aria-hidden="true"></i>Private Temp Processing (Auto-Deleted)
                </span>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <button type="button" id="optManualBtn" class="w-100 text-start p-3 rounded-4 border bg-white aits-mode-card active">
                        <div class="d-flex align-items-start gap-3">
                            <div class="aits-icon-box flex-shrink-0"><i class="bi bi-pencil-square" aria-hidden="true"></i></div>
                            <div>
                                <div class="extra-small fw-bold text-royal text-uppercase">Option 1</div>
                                <div class="fw-bold text-navy">Create New Resume</div>
                                <div class="extra-small text-secondary">Start filling in your information manually step by step.</div>
                            </div>
                        </div>
                    </button>
                </div>
                <div class="col-md-6">
                    <button type="button" id="optUploadBtn" class="w-100 text-start p-3 rounded-4 border bg-white aits-mode-card">
                        <div class="d-flex align-items-start gap-3">
                            <div class="aits-icon-box flex-shrink-0"><i class="bi bi-cloud-arrow-up" aria-hidden="true"></i></div>
                            <div>
                                <div class="extra-small fw-bold text-royal text-uppercase">Option 2</div>
                                <div class="fw-bold text-navy">Upload Existing Resume</div>
                                <div class="extra-small text-secondary">Upload your old resume and automatically fill in the form.</div>
                            </div>
                        </div>
                    </button>
                </div>
            </div>

            <!-- Upload Panel -->
            <div id="resumeUploadSection" class="d-none pt-2">
                <input type="file" id="resumeUploadInput" class="d-none" accept=".pdf,.doc,.docx,.txt,.rtf,.odt,.jpg,.jpeg,.png,.webp">
                <div id="resumeDropZone" class="p-4 rounded-4 border border-2 border-dashed text-center aits-bg-soft aits-dropzone" tabindex="0" role="button" aria-label="Drag and drop resume file or browse">
                    <div class="aits-icon-box mx-auto mb-2"><i class="bi bi-file-earmark-arrow-up" aria-hidden="true"></i></div>
                    <h3 class="h6 fw-bold text-navy mb-1">Drag &amp; Drop Your Existing Resume Here</h3>
                    <p class="small text-secondary mb-3">
                        Supported documents: <strong>PDF, DOCX, DOC, TXT, RTF, ODT</strong> &bull; Scanned Images (server OCR if available): <strong>JPG, PNG, WEBP</strong> &bull; Max <strong>10 MB</strong>
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <label for="resumeUploadInput" id="resumeFileBrowseBtn" class="btn btn-aits-primary btn-sm rounded-pill px-4 fw-semibold mb-0" style="cursor:pointer;">
                            <i class="bi bi-folder2-open me-1" aria-hidden="true"></i>Browse Files
                        </label>
                        <button type="button" id="removeUploadedFileBtn" class="btn btn-outline-danger btn-sm rounded-pill px-3 d-none">
                            <i class="bi bi-trash me-1" aria-hidden="true"></i>Remove File
                        </button>
                    </div>
                    <div id="selectedUploadMeta" class="small text-navy fw-semibold mt-3 d-none"></div>
                </div>

                <!-- Upload Progress Indicator -->
                <div id="resumeUploadProgressWrap" class="mt-3 d-none">
                    <div class="d-flex justify-content-between extra-small fw-semibold text-navy mb-1">
                        <span id="resumeUploadStatusText">Uploading &amp; extracting resume details...</span>
                        <span id="resumeUploadPctText">0%</span>
                    </div>
                    <div class="progress" style="height: 8px;">
                        <div id="resumeUploadProgressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary" style="width: 0%;"></div>
                    </div>
                </div>

                <!-- Extraction Error / Honest Limitation Fallback -->
                <div id="resumeExtractErrorBox" class="alert alert-danger rounded-3 mt-3 mb-0 d-none" role="alert"></div>

                <div class="mt-3 p-3 rounded-3 bg-light border extra-small text-secondary">
                    <i class="bi bi-info-circle-fill text-royal me-1" aria-hidden="true"></i>
                    <strong>Privacy &amp; Retention Disclosure:</strong> Uploaded resumes are validated server-side, temporarily held inside restricted non-public storage solely to extract text into this form, never accessible via public URLs, and automatically deleted right after extraction (or purged within 15 minutes). Guest builders are not saved on our server unless you sign in and click <em>Save Resume</em>. See our <a href="privacy-policy.php" target="_blank" rel="noopener noreferrer" class="text-royal fw-semibold">Privacy Policy</a>.
                </div>
            </div>

            <!-- Review Before Applying Extracted Details -->
            <div id="resumeReviewPanel" class="mt-4 pt-3 border-top d-none">
                <div class="alert alert-success rounded-3 mb-3">
                    <div class="fw-bold"><i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>Your resume details have been extracted. Please review and confirm before continuing.</div>
                    <div class="extra-small mt-1" id="resumeReviewMetaText"></div>
                </div>

                <div id="resumeLimitationsAlert" class="alert alert-warning rounded-3 small mb-3 d-none"></div>

                <details class="mb-3 small">
                    <summary class="fw-semibold text-royal" style="cursor:pointer;">View Extracted Raw Text Preview</summary>
                    <pre id="resumeRawExcerptBox" class="bg-light border rounded-3 p-2 mt-2 extra-small mb-0" style="white-space: pre-wrap; max-height: 150px; overflow-y: auto;"></pre>
                </details>

                <!-- Existing Content Guard Prompt -->
                <div id="resumeMergePrompt" class="alert alert-info rounded-3 mb-3 d-none">
                    <div class="fw-bold small text-navy mb-1">
                        <i class="bi bi-exclamation-circle me-1 text-royal" aria-hidden="true"></i>Existing Form Details Detected
                    </div>
                    <p class="extra-small text-secondary mb-2">
                        You already have entered information in the Resume Builder. Choose how you want to apply the extracted fields:
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" id="confirmReplaceBtn" class="btn btn-sm btn-aits-primary rounded-pill px-3 fw-semibold">Replace Existing Information</button>
                        <button type="button" id="confirmMergeBtn" class="btn btn-sm btn-aits-outline rounded-pill px-3 fw-semibold">Merge Only Missing Fields</button>
                        <button type="button" id="confirmCancelApplyBtn" class="btn btn-sm btn-light border rounded-pill px-3">Cancel</button>
                    </div>
                </div>

                <div class="table-responsive border rounded-3 mb-3" style="max-height: 390px; overflow-y: auto;">
                    <table class="table table-sm align-middle small mb-0">
                        <thead class="table-light sticky-top text-navy">
                            <tr>
                                <th style="width: 44px;" class="text-center">Use</th>
                                <th style="width: 190px;">Extracted Field</th>
                                <th style="width: 105px;">Confidence</th>
                                <th>Extracted Value (Editable)</th>
                            </tr>
                        </thead>
                        <tbody id="resumeReviewTableBody"></tbody>
                    </table>
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" id="applyAllExtractedBtn" class="btn btn-aits-primary btn-sm rounded-pill px-4 fw-semibold">
                            <i class="bi bi-check2-all me-1" aria-hidden="true"></i>Apply All Details
                        </button>
                        <button type="button" id="applySelectedExtractedBtn" class="btn btn-aits-outline btn-sm rounded-pill px-3 fw-semibold">
                            Apply Selected Details
                        </button>
                        <button type="button" id="editExtractedInfoBtn" class="btn btn-aits-card btn-sm rounded-pill px-3 fw-semibold">
                            <i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit Extracted Information
                        </button>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" id="replaceUploadedFileBtn" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Replace File</button>
                        <button type="button" id="cancelExtractedReviewBtn" class="btn btn-link btn-sm text-danger text-decoration-none">Cancel</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mobile / Tablet Workspace View Switcher -->
        <div class="d-lg-none mb-3">
            <div class="btn-group w-100 aits-mobile-view-tabs" role="group" aria-label="Workspace View Switcher">
                <button type="button" class="btn btn-outline-primary active js-mobile-pane-btn" data-pane="editor">
                    <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit Resume
                </button>
                <button type="button" class="btn btn-outline-primary js-mobile-pane-btn" data-pane="preview">
                    <i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i>Preview
                </button>
                <button type="button" class="btn btn-outline-primary js-mobile-pane-btn" data-pane="ats">
                    <i class="bi bi-speedometer2 me-1" aria-hidden="true"></i>ATS <span class="badge bg-primary ms-1 js-ats-badge-val">0</span>
                </button>
            </div>
        </div>

        <div class="row g-4 align-items-start">
            <!-- LEFT WORKSPACE: 8-Step Form -->
            <div class="col-lg-6" id="builderEditorPane">
                <div class="aits-card p-3 p-md-4">
                    <!-- Step Navigation Pills -->
                    <div class="aits-step-pills d-flex flex-wrap gap-1 pb-3 mb-4 border-bottom" id="resumeStepNav">
                        <?php foreach ($stepList as $num => $meta): ?>
                            <button type="button"
                                    class="btn btn-sm aits-step-pill <?php echo ($num === 1) ? 'active' : ''; ?>"
                                    data-step="<?php echo $num; ?>">
                                <span class="aits-step-num"><?php echo $num; ?></span>
                                <span class="d-none d-sm-inline"><?php echo aits_esc($meta['title']); ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <form id="atsResumeForm" onsubmit="return false;" novalidate>
                        <?php echo aits_csrf_field(); ?>
                        <input type="hidden" id="resumeRecordId" value="<?php echo $initialResume['id'] ? (int)$initialResume['id'] : ''; ?>">

                        <!-- STEP 1: PERSONAL INFORMATION -->
                        <section class="resume-step" data-step="1">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h2 class="h5 fw-bold text-navy mb-0">Step 1: Personal Information</h2>
                                    <p class="small text-secondary mb-0">Essential contact header included cleanly at the top of your resume.</p>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="pfFullName" class="form-label small fw-semibold text-navy">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" id="pfFullName" class="form-control aits-input js-field" data-path="personal_details.full_name" placeholder="e.g. Rahul Sharma" maxlength="120" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="pfEmail" class="form-label small fw-semibold text-navy">Professional Email <span class="text-danger">*</span></label>
                                    <input type="email" id="pfEmail" class="form-control aits-input js-field" data-path="personal_details.email" placeholder="e.g. rahul.sharma@email.com" maxlength="191" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="pfMobile" class="form-label small fw-semibold text-navy">Mobile Number <span class="text-danger">*</span></label>
                                    <input type="tel" id="pfMobile" class="form-control aits-input js-field" data-path="personal_details.mobile" placeholder="e.g. +91 9876543210" maxlength="30" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="pfLocation" class="form-label small fw-semibold text-navy">City and State <span class="text-danger">*</span></label>
                                    <input type="text" id="pfLocation" class="form-control aits-input js-field" data-path="personal_details.location" placeholder="e.g. Pune, Maharashtra" maxlength="120" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="pfLinkedin" class="form-label small fw-semibold text-navy">LinkedIn Profile URL</label>
                                    <input type="url" id="pfLinkedin" class="form-control aits-input js-field" data-path="personal_details.linkedin" placeholder="https://linkedin.com/in/username" maxlength="255">
                                </div>
                                <div class="col-md-6">
                                    <label for="pfGithub" class="form-label small fw-semibold text-navy">GitHub Profile URL</label>
                                    <input type="url" id="pfGithub" class="form-control aits-input js-field" data-path="personal_details.github" placeholder="https://github.com/username" maxlength="255">
                                </div>
                                <div class="col-12">
                                    <label for="pfPortfolio" class="form-label small fw-semibold text-navy">Portfolio Website (Optional)</label>
                                    <input type="url" id="pfPortfolio" class="form-control aits-input js-field" data-path="personal_details.portfolio" placeholder="https://yourportfolio.com" maxlength="255">
                                </div>

                                <!-- Optional Profile Photo + Explicit ATS Safety Warning -->
                                <div class="col-12">
                                    <div class="p-3 rounded-3 aits-bg-soft border">
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                            <div class="form-check form-switch mb-0">
                                                <input class="form-check-input" type="checkbox" id="includePhotoToggle">
                                                <label class="form-check-label small fw-semibold text-navy" for="includePhotoToggle">
                                                    Include Profile Photo (Optional)
                                                </label>
                                            </div>
                                            <span class="badge rounded-pill text-bg-warning-subtle text-dark border border-warning-subtle extra-small">
                                                ATS Advice: Photo-free formatting is safer
                                            </span>
                                        </div>
                                        <div id="photoUploadWrap" class="d-none">
                                            <div class="d-flex flex-wrap align-items-center gap-3 mt-2">
                                                <input type="file" id="profilePhotoInput" accept="image/jpeg,image/png" class="form-control form-control-sm aits-input" style="max-width: 280px;">
                                                <button type="button" id="clearPhotoBtn" class="btn btn-outline-danger btn-sm rounded-pill d-none">Remove Photo</button>
                                            </div>
                                            <p class="extra-small text-secondary mb-0 mt-2">
                                                <i class="bi bi-exclamation-triangle text-warning me-1" aria-hidden="true"></i>
                                                Many automated ATS systems work best without photos. Photos appear only in <em>Modern Minimal</em>, <em>Freshers</em>, and <em>Academic</em> templates. JPG/PNG up to 2 MB.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- STEP 2: JOB TARGET & CAREER SUMMARY -->
                        <section class="resume-step d-none" data-step="2">
                            <div class="mb-3">
                                <h2 class="h5 fw-bold text-navy mb-0">Step 2: Target Role &amp; Career Summary</h2>
                                <p class="small text-secondary mb-0">Select your job role to unlock tailored keywords, summary samples, and smart phrasing tips.</p>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-7">
                                    <label for="targetJobRole" class="form-label small fw-semibold text-navy">Target Job Role <span class="text-danger">*</span></label>
                                    <select id="targetJobRole" class="form-select aits-input">
                                        <?php foreach (array_keys($jobRoles) as $roleName): ?>
                                            <option value="<?php echo aits_esc($roleName); ?>"><?php echo aits_esc($roleName); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-5 d-none" id="customJobRoleWrap">
                                    <label for="customJobRole" class="form-label small fw-semibold text-navy">Custom Job Title</label>
                                    <input type="text" id="customJobRole" class="form-control aits-input" placeholder="e.g. Cloud Intern" maxlength="120">
                                </div>
                            </div>

                            <!-- Role Recommendation Box -->
                            <div class="p-3 rounded-3 aits-bg-soft border mb-3" id="roleAdviceBox">
                                <div class="extra-small fw-bold text-royal text-uppercase mb-1">
                                    <i class="bi bi-compass me-1" aria-hidden="true"></i>Role Section Guidance
                                </div>
                                <p class="small text-navy mb-2" id="roleSectionTipsText"></p>
                                <div class="d-flex flex-wrap gap-1" id="roleSampleButtons"></div>
                            </div>

                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label for="profSummaryInput" class="form-label small fw-semibold text-navy mb-0">Professional Summary</label>
                                    <span class="extra-small text-muted">Recommended: 2–3 clear sentences</span>
                                </div>
                                <textarea id="profSummaryInput" rows="4" class="form-control aits-input js-smart-text" data-field-type="summary" data-path="professional_summary.summary" maxlength="1500" placeholder="Example: Detail-oriented Web Developer with hands-on experience in HTML5, CSS3, Bootstrap, and JavaScript..."></textarea>
                                <div class="js-smart-suggestion-slot mt-2"></div>
                            </div>

                            <div class="mb-2">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label for="careerObjectiveInput" class="form-label small fw-semibold text-navy mb-0">Career Objective (Optional / Helpful for Freshers)</label>
                                    <button type="button" id="insertObjectiveSampleBtn" class="btn btn-link btn-sm p-0 text-decoration-none extra-small fw-semibold">Insert Role Objective Sample</button>
                                </div>
                                <textarea id="careerObjectiveInput" rows="3" class="form-control aits-input js-smart-text" data-field-type="objective" data-path="professional_summary.objective" maxlength="1000" placeholder="Example: Seeking a Web Developer role to contribute clean front-end and backend coding skills..."></textarea>
                                <div class="js-smart-suggestion-slot mt-2"></div>
                            </div>
                        </section>

                        <!-- STEP 3: EDUCATION -->
                        <section class="resume-step d-none" data-step="3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <div>
                                    <h2 class="h5 fw-bold text-navy mb-0">Step 3: Education</h2>
                                    <p class="small text-secondary mb-0">Add your degrees, diplomas, or school qualifications in reverse chronological order.</p>
                                </div>
                                <button type="button" id="addEducationBtn" class="btn btn-aits-outline btn-sm rounded-pill px-3 fw-semibold">
                                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add Education
                                </button>
                            </div>
                            <div id="educationList" class="d-flex flex-column gap-3"></div>
                        </section>

                        <!-- STEP 4: TECHNICAL & PROFESSIONAL SKILLS -->
                        <section class="resume-step d-none" data-step="4">
                            <div class="mb-3">
                                <h2 class="h5 fw-bold text-navy mb-0">Step 4: Technical &amp; Professional Skills</h2>
                                <p class="small text-secondary mb-0">Add only skills you genuinely possess. ATS parsers read plain skill lists cleanly without rating bars.</p>
                            </div>

                            <div class="position-relative mb-3">
                                <label for="skillInputBox" class="form-label small fw-semibold text-navy">Type a Skill &amp; Press Enter</label>
                                <div class="input-group">
                                    <input type="text" id="skillInputBox" class="form-control aits-input" placeholder="e.g. PHP, MySQL, Python, MS Office, Communication..." autocomplete="off" maxlength="60">
                                    <button type="button" id="addSkillBtn" class="btn btn-aits-primary px-3 fw-semibold">Add Skill</button>
                                </div>
                                <div id="skillAutocompleteList" class="list-group position-absolute w-100 shadow-sm mt-1 d-none" style="z-index: 30; max-height: 190px; overflow-y: auto;"></div>
                            </div>

                            <div class="mb-3">
                                <div class="extra-small fw-bold text-navy text-uppercase mb-2">Your Added Skills (<span id="addedSkillsCount">0</span>)</div>
                                <div id="addedSkillsContainer" class="d-flex flex-wrap gap-2 p-3 rounded-3 aits-bg-soft border min-vh-skill"></div>
                            </div>

                            <div>
                                <div class="extra-small fw-bold text-royal text-uppercase mb-2">
                                    <i class="bi bi-lightbulb me-1" aria-hidden="true"></i>Suggested Skills for <span id="skillRoleHeading">Target Role</span> (Click to Add if Applicable)
                                </div>
                                <div id="suggestedSkillsContainer" class="d-flex flex-wrap gap-2"></div>
                            </div>
                        </section>

                        <!-- STEP 5: WORK EXPERIENCE / INTERNSHIP -->
                        <section class="resume-step d-none" data-step="5">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <div>
                                    <h2 class="h5 fw-bold text-navy mb-0">Step 5: Work Experience &amp; Internships</h2>
                                    <p class="small text-secondary mb-0">Include internships, apprenticeships, part-time roles, or full-time work. Freshers may skip or add internships.</p>
                                </div>
                                <button type="button" id="addExperienceBtn" class="btn btn-aits-outline btn-sm rounded-pill px-3 fw-semibold">
                                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add Experience
                                </button>
                            </div>
                            <div id="experienceList" class="d-flex flex-column gap-3"></div>
                        </section>

                        <!-- STEP 6: PROJECTS -->
                        <section class="resume-step d-none" data-step="6">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <div>
                                    <h2 class="h5 fw-bold text-navy mb-0">Step 6: Academic &amp; Practical Projects</h2>
                                    <p class="small text-secondary mb-0">Highlight real applications, websites, tools, or academic capstone work.</p>
                                </div>
                                <button type="button" id="addProjectBtn" class="btn btn-aits-outline btn-sm rounded-pill px-3 fw-semibold">
                                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add Project
                                </button>
                            </div>
                            <div id="projectsList" class="d-flex flex-column gap-3"></div>
                        </section>

                        <!-- STEP 7: CERTIFICATIONS & ACHIEVEMENTS -->
                        <section class="resume-step d-none" data-step="7">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <div>
                                    <h2 class="h5 fw-bold text-navy mb-0">Step 7: Certifications, Training &amp; Awards</h2>
                                    <p class="small text-secondary mb-0">Add verified certificates, workshops, training programs, or academic awards.</p>
                                </div>
                                <button type="button" id="addCertificationBtn" class="btn btn-aits-outline btn-sm rounded-pill px-3 fw-semibold">
                                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Add Certification
                                </button>
                            </div>
                            <div id="certificationsList" class="d-flex flex-column gap-3"></div>
                        </section>

                        <!-- STEP 8: ADDITIONAL INFORMATION & JOB DESCRIPTION MATCHER -->
                        <section class="resume-step d-none" data-step="8">
                            <div class="mb-3">
                                <h2 class="h5 fw-bold text-navy mb-0">Step 8: Additional Details &amp; Job Description Match</h2>
                                <p class="small text-secondary mb-0">Add supporting details and optionally paste a target job description to measure keyword alignment.</p>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label for="addLanguages" class="form-label small fw-semibold text-navy">Languages Known</label>
                                    <input type="text" id="addLanguages" class="form-control aits-input js-field" data-path="additional_data.languages" placeholder="e.g. English, Hindi, Marathi" maxlength="300">
                                </div>
                                <div class="col-md-6">
                                    <label for="addHobbies" class="form-label small fw-semibold text-navy">Hobbies / Interests (Optional)</label>
                                    <input type="text" id="addHobbies" class="form-control aits-input js-field" data-path="additional_data.hobbies" placeholder="e.g. Technical Reading, Chess" maxlength="400">
                                </div>
                                <div class="col-12">
                                    <label for="addVolunteer" class="form-label small fw-semibold text-navy">Volunteer Experience (Optional)</label>
                                    <textarea id="addVolunteer" rows="2" class="form-control aits-input js-field" data-path="additional_data.volunteer" placeholder="College tech fest volunteer, peer coding mentor, etc." maxlength="600"></textarea>
                                </div>
                                <div class="col-12">
                                    <label for="addOther" class="form-label small fw-semibold text-navy">Other Relevant Information (Optional)</label>
                                    <textarea id="addOther" rows="2" class="form-control aits-input js-field" data-path="additional_data.other" placeholder="Notice period, preferred work locations, open-source contributions, etc." maxlength="600"></textarea>
                                </div>
                            </div>

                            <div class="p-3 rounded-3 aits-bg-soft border border-primary-subtle">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label for="targetJobDescription" class="form-label small fw-bold text-navy mb-0">
                                        <i class="bi bi-search-heart text-royal me-1" aria-hidden="true"></i>Paste Target Job Description (Optional)
                                    </label>
                                    <button type="button" id="clearJdBtn" class="btn btn-link btn-sm p-0 extra-small text-decoration-none">Clear JD</button>
                                </div>
                                <p class="extra-small text-secondary mb-2">
                                    Paste a job posting below to inspect matched vs. missing keywords in the Live ATS Panel. Only add skills you genuinely possess.
                                </p>
                                <textarea id="targetJobDescription" rows="5" class="form-control aits-input js-field" data-path="job_description" maxlength="5000" placeholder="Paste the job responsibilities and required skills from the job listing here..."></textarea>
                            </div>
                        </section>

                        <!-- Wizard Bottom Navigation & Action Bar -->
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-4 mt-4 border-top">
                            <div class="d-flex gap-2">
                                <button type="button" id="prevStepBtn" class="btn btn-aits-card rounded-pill px-3 fw-semibold" disabled>
                                    <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Previous
                                </button>
                                <button type="button" id="nextStepBtn" class="btn btn-aits-outline rounded-pill px-4 fw-semibold">
                                    Next Step<i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" id="resetBuilderBtn" class="btn btn-link btn-sm text-muted text-decoration-none">Reset Draft</button>
                                <button type="button" class="btn btn-aits-primary rounded-pill px-4 fw-semibold js-generate-pdf-btn">
                                    <i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>GENERATE &amp; DOWNLOAD PDF
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- RIGHT WORKSPACE: Sticky Live Preview + Live ATS Score Panel -->
            <div class="col-lg-6">
                <div class="aits-builder-right-sticky">
                    <!-- Desktop Right Panel Switcher + Template Bar -->
                    <div class="aits-card p-3 mb-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="btn-group btn-group-sm d-none d-lg-inline-flex" role="group" aria-label="Right Panel View">
                                <button type="button" class="btn btn-outline-primary active js-right-tab-btn" data-tab="preview">
                                    <i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i>Live Resume Preview
                                </button>
                                <button type="button" class="btn btn-outline-primary js-right-tab-btn" data-tab="ats">
                                    <i class="bi bi-speedometer2 me-1" aria-hidden="true"></i>ATS Score &amp; JD Match
                                    <span class="badge rounded-pill bg-primary ms-1 js-ats-badge-val">0</span>
                                </button>
                            </div>

                            <div class="d-flex align-items-center gap-2 ms-auto">
                                <label for="templateSelector" class="extra-small fw-bold text-navy text-uppercase mb-0 text-nowrap">Template:</label>
                                <select id="templateSelector" class="form-select form-select-sm aits-input" style="min-width: 185px;">
                                    <?php foreach ($templates as $tplKey => $tplMeta): ?>
                                        <option value="<?php echo aits_esc($tplKey); ?>">
                                            <?php echo aits_esc($tplMeta['label']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="extra-small text-secondary mt-2" id="templateMetaHint"></div>
                    </div>

                    <!-- LIVE RESUME PREVIEW PANE -->
                    <div id="builderPreviewPane">
                        <div class="aits-resume-sheet-wrap">
                            <div id="liveResumePaper" class="aits-resume-paper aits-tpl-classic" aria-label="Live ATS Resume Preview">
                                <!-- Rendered dynamically by resume-builder.js -->
                            </div>
                        </div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 px-1">
                            <span class="extra-small text-secondary">
                                <i class="bi bi-check2-circle text-success me-1" aria-hidden="true"></i>
                                Single-column A4 selectable-text PDF layout.
                            </span>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-aits-card btn-sm rounded-pill px-3 js-edit-resume-btn d-lg-none">
                                    <i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit Resume
                                </button>
                                <button type="button" class="btn btn-aits-outline btn-sm rounded-pill px-3 js-preview-pdf-btn">
                                    <i class="bi bi-printer me-1" aria-hidden="true"></i>Preview PDF
                                </button>
                                <button type="button" class="btn btn-aits-primary btn-sm rounded-pill px-3 fw-semibold js-generate-pdf-btn">
                                    <i class="bi bi-download me-1" aria-hidden="true"></i>Download PDF
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- LIVE ATS SCORE & JD ANALYZER PANE -->
                    <div id="builderAtsPane" class="d-none">
                        <div class="aits-card p-4">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pb-3 mb-3 border-bottom">
                                <div>
                                    <span class="extra-small text-uppercase fw-bold text-royal">Live Diagnostics</span>
                                    <h2 class="h5 fw-bold text-navy mb-0">Estimated ATS Compatibility Score</h2>
                                </div>
                                <div class="text-end">
                                    <div class="display-6 fw-bold text-navy lh-1"><span id="atsScoreNumber">0</span><span class="fs-6 text-muted">/100</span></div>
                                    <div class="extra-small text-secondary mt-1">Completion: <strong id="atsCompletionPct">0%</strong></div>
                                </div>
                            </div>

                            <div class="progress mb-2" style="height: 10px;" role="progressbar" aria-label="Estimated ATS Score Progress">
                                <div id="atsScoreBar" class="progress-bar bg-primary" style="width: 0%;"></div>
                            </div>
                            <p class="extra-small text-muted mb-4">
                                Note: This is an estimated compatibility analysis based on section completeness, role keywords, and ATS formatting checks—not a guaranteed score from any specific commercial ATS vendor.
                            </p>

                            <!-- Section Completion Indicators -->
                            <div class="mb-4">
                                <h3 class="extra-small text-uppercase fw-bold text-navy mb-2">Section Completion Indicator</h3>
                                <div class="row g-2" id="atsSectionGrid"></div>
                            </div>

                            <!-- Formatting Warnings -->
                            <div id="atsWarningsBox" class="alert alert-warning rounded-3 py-2 px-3 small d-none mb-3">
                                <strong class="d-block mb-1"><i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>Formatting Checks</strong>
                                <ul id="atsWarningsList" class="mb-0 ps-3"></ul>
                            </div>

                            <!-- Missing Details -->
                            <div id="atsMissingBox" class="mb-3 d-none">
                                <h3 class="extra-small text-uppercase fw-bold text-danger mb-2">Missing Essential Information</h3>
                                <div id="atsMissingBadges" class="d-flex flex-wrap gap-1"></div>
                            </div>

                            <!-- Target Role Keyword Suggestions -->
                            <div id="atsRoleKeywordsBox" class="mb-3 d-none">
                                <h3 class="extra-small text-uppercase fw-bold text-navy mb-2">Relevant Role Keyword Suggestions</h3>
                                <p class="extra-small text-secondary mb-2">Add only keywords that reflect skills and tools you genuinely know:</p>
                                <div id="atsRoleKeywordsList" class="d-flex flex-wrap gap-1"></div>
                            </div>

                            <!-- Improvement Recommendations -->
                            <div id="atsRecommendationsBox" class="mb-3">
                                <h3 class="extra-small text-uppercase fw-bold text-navy mb-2">Improvement Recommendations</h3>
                                <ul id="atsRecommendationsList" class="small text-secondary mb-0 ps-3"></ul>
                            </div>

                            <!-- Spelling, Grammar & Weak Description Diagnostics -->
                            <div id="atsLanguageChecksBox" class="mb-4 d-none">
                                <h3 class="extra-small text-uppercase fw-bold text-royal mb-2">
                                    <i class="bi bi-spellcheck me-1" aria-hidden="true"></i>Spelling, Grammar &amp; Weak Description Hints
                                </h3>
                                <ul id="atsLanguageChecksList" class="extra-small text-secondary mb-0 ps-3"></ul>
                            </div>

                            <!-- Job Description Keyword Match Section -->
                            <div class="p-3 rounded-3 aits-bg-soft border">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h3 class="small fw-bold text-navy mb-0">
                                        <i class="bi bi-file-earmark-check text-royal me-1" aria-hidden="true"></i>Job Description Keyword Match
                                    </h3>
                                    <span id="jdMatchBadge" class="badge rounded-pill text-bg-secondary">No JD Pasted</span>
                                </div>
                                <div id="jdAnalyzerEmpty" class="extra-small text-secondary">
                                    Paste a job description in <strong>Step 8</strong> to inspect matched vs. missing keywords and get placement guidance.
                                </div>
                                <div id="jdAnalyzerResults" class="d-none">
                                    <div class="mb-2">
                                        <span class="extra-small fw-bold text-success text-uppercase d-block mb-1">Matched Keywords</span>
                                        <div id="jdMatchedChips" class="d-flex flex-wrap gap-1"></div>
                                    </div>
                                    <div>
                                        <span class="extra-small fw-bold text-danger text-uppercase d-block mb-1">Missing Relevant Keywords</span>
                                        <div id="jdMissingChips" class="d-flex flex-wrap gap-1 mb-2"></div>
                                        <p class="extra-small text-muted mb-0">
                                            Where you genuinely possess any missing skill, include it naturally in your Skills list, Summary, or Project bullets.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Initial Safe JSON Boot Data for resume-builder.js -->
<script>
window.AITS_RESUME_BOOT = <?php echo json_encode([
    'csrfToken'     => aits_csrf_token(),
    'isStudent'     => $isStudent,
    'loadedFromDb'  => $loadedFromDb,
    'initialResume' => $initialResume,
    'templates'     => $templates,
    'jobRoles'      => $jobRoles,
    'skillPool'     => $skillPool,
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
</script>
<script src="assets/js/resume-builder.js?v=<?php echo (int)@filemtime(__DIR__ . '/assets/js/resume-builder.js'); ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
