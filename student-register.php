<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mailer.php';
aits_start_session();

if (aits_is_student_logged_in()) {
    header('Location: student-dashboard.php');
    exit;
}

$courses       = $aitsConfig['student_options']['courses'];
$academicYears = $aitsConfig['student_options']['academic_years'];
$genders       = $aitsConfig['student_options']['genders'];

$formData = [
    'full_name'       => '',
    'email'           => '',
    'mobile'          => '',
    'date_of_birth'   => '',
    'gender'          => '',
    'college_name'    => '',
    'university_name' => '',
    'course'          => '',
    'academic_year'     => '',
    'specialization'    => '',
    'accept_terms'      => false,
    'marketing_consent' => false,
];

$fieldErrors = [];
$generalError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!aits_verify_csrf($_POST['csrf_token'] ?? null)) {
        $generalError = 'Your session expired or the security token was invalid. Please refresh and try again.';
    } else {
        $formData['full_name']       = trim((string)($_POST['full_name'] ?? ''));
        $formData['email']           = strtolower(trim((string)($_POST['email'] ?? '')));
        $formData['mobile']          = trim((string)($_POST['mobile'] ?? ''));
        $formData['date_of_birth']   = trim((string)($_POST['date_of_birth'] ?? ''));
        $formData['gender']          = trim((string)($_POST['gender'] ?? ''));
        $formData['college_name']    = trim((string)($_POST['college_name'] ?? ''));
        $formData['university_name'] = trim((string)($_POST['university_name'] ?? ''));
        $formData['course']          = trim((string)($_POST['course'] ?? ''));
        $formData['academic_year']   = trim((string)($_POST['academic_year'] ?? ''));
        $formData['specialization']    = trim((string)($_POST['specialization'] ?? ''));
        $formData['accept_terms']      = isset($_POST['accept_terms']) && $_POST['accept_terms'] === '1';
        $formData['marketing_consent'] = isset($_POST['marketing_consent']) && $_POST['marketing_consent'] === '1';

        $password        = (string)($_POST['password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        // 1. Validate Personal Information
        if (mb_strlen($formData['full_name']) < 2 || mb_strlen($formData['full_name']) > 120) {
            $fieldErrors['full_name'] = 'Please enter your full name (2 to 120 characters).';
        }

        if ($formData['email'] === '' || !filter_var($formData['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($formData['email']) > 191) {
            $fieldErrors['email'] = 'Please enter a valid email address.';
        }

        $normalizedMobile = aits_normalize_indian_mobile($formData['mobile']);
        if ($normalizedMobile === null) {
            $fieldErrors['mobile'] = 'Please enter a valid 10-digit Indian mobile number (starting with 6–9).';
        }

        if ($formData['date_of_birth'] === '') {
            $fieldErrors['date_of_birth'] = 'Please select your date of birth.';
        } else {
            $dobObj = DateTimeImmutable::createFromFormat('Y-m-d', $formData['date_of_birth']);
            $dobErrors = DateTimeImmutable::getLastErrors();
            $hasDobParseIssue = ($dobObj === false) || ($dobErrors !== false && ($dobErrors['warning_count'] > 0 || $dobErrors['error_count'] > 0));
            if ($hasDobParseIssue) {
                $fieldErrors['date_of_birth'] = 'Please enter a valid date of birth.';
            } else {
                $today = new DateTimeImmutable('today');
                $age = $dobObj->diff($today)->y;
                if ($dobObj >= $today || $age < 13 || $age > 85) {
                    $fieldErrors['date_of_birth'] = 'Please enter a valid date of birth (age must be between 13 and 85 years).';
                }
            }
        }

        if ($formData['gender'] !== '' && !in_array($formData['gender'], $genders, true)) {
            $fieldErrors['gender'] = 'Please select a valid gender option.';
        }

        // 2. Validate Educational Information
        if (mb_strlen($formData['college_name']) < 2 || mb_strlen($formData['college_name']) > 200) {
            $fieldErrors['college_name'] = 'Please enter your college or institute name.';
        }

        if (mb_strlen($formData['university_name']) < 2 || mb_strlen($formData['university_name']) > 200) {
            $fieldErrors['university_name'] = 'Please enter your university name.';
        }

        if (!in_array($formData['course'], $courses, true)) {
            $fieldErrors['course'] = 'Please select a valid course.';
        }

        if (!in_array($formData['academic_year'], $academicYears, true)) {
            $fieldErrors['academic_year'] = 'Please select your current academic year.';
        }

        if (mb_strlen($formData['specialization']) > 150) {
            $fieldErrors['specialization'] = 'Specialization must not exceed 150 characters.';
        }

        // 3. Validate Password Strength & Terms
        if (!aits_is_strong_password($password)) {
            $fieldErrors['password'] = 'Password must be at least 8 characters and include uppercase, lowercase, number, and special character.';
        }

        if ($confirmPassword === '' || !hash_equals($password, $confirmPassword)) {
            $fieldErrors['confirm_password'] = 'Passwords do not match.';
        }

        if (!$formData['accept_terms']) {
            $fieldErrors['accept_terms'] = 'You must accept the Terms and Conditions to create an account.';
        }

        // 4. Duplicate Check & Safe PDO Registration
        if (empty($fieldErrors)) {
            try {
                $pdo = aits_get_pdo();

                $dupStmt = $pdo->prepare(
                    'SELECT email, mobile
                     FROM students
                     WHERE email = :email OR mobile = :mobile
                     LIMIT 2'
                );
                $dupStmt->execute([
                    ':email'  => $formData['email'],
                    ':mobile' => $normalizedMobile,
                ]);
                $existingRows = $dupStmt->fetchAll();

                foreach ($existingRows as $row) {
                    if (strcasecmp((string)$row['email'], $formData['email']) === 0) {
                        $fieldErrors['email'] = 'This email address is already registered. Please login instead.';
                    }
                    if ((string)$row['mobile'] === $normalizedMobile) {
                        $fieldErrors['mobile'] = 'This mobile number is already registered. Please login instead.';
                    }
                }

                if (empty($fieldErrors)) {
                    aits_ensure_security_tables($pdo);
                    $passwordHash = aits_hash_password($password);
                    $generatedStudentId = '';
                    $newStudentPk = 0;
                    $rawVerifyToken = bin2hex(random_bytes(32));

                    $pdo->beginTransaction();
                    try {
                        $generatedStudentId = aits_generate_student_id($pdo);

                        $insertStmt = $pdo->prepare(
                            'INSERT INTO students (
                                student_id, full_name, email, mobile, date_of_birth, gender,
                                college_name, university_name, course, academic_year, specialization,
                                password, account_status, marketing_consent, consent_accepted_at
                            ) VALUES (
                                :student_id, :full_name, :email, :mobile, :date_of_birth, :gender,
                                :college_name, :university_name, :course, :academic_year, :specialization,
                                :password, :account_status, :marketing_consent, NOW()
                            )'
                        );

                        $insertStmt->execute([
                            ':student_id'        => $generatedStudentId,
                            ':full_name'         => $formData['full_name'],
                            ':email'             => $formData['email'],
                            ':mobile'            => $normalizedMobile,
                            ':date_of_birth'     => $formData['date_of_birth'],
                            ':gender'            => $formData['gender'] !== '' ? $formData['gender'] : null,
                            ':college_name'      => $formData['college_name'],
                            ':university_name'   => $formData['university_name'],
                            ':course'            => $formData['course'],
                            ':academic_year'     => $formData['academic_year'],
                            ':specialization'    => $formData['specialization'] !== '' ? $formData['specialization'] : null,
                            ':password'          => $passwordHash,
                            ':account_status'    => 'active',
                            ':marketing_consent' => $formData['marketing_consent'] ? 1 : 0,
                        ]);

                        $newStudentPk = (int)$pdo->lastInsertId();
                        $pdo->prepare(
                            "INSERT INTO student_account_actions (student_id_fk, action_type, token_hash, status, expires_at)
                             VALUES (:sid, 'email_verify', :th, 'pending', DATE_ADD(NOW(), INTERVAL 24 HOUR))"
                        )->execute([
                            ':sid' => $newStudentPk,
                            ':th'  => hash('sha256', $rawVerifyToken),
                        ]);

                        $pdo->commit();
                    } catch (Throwable $txError) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        throw $txError;
                    }

                    aits_log_security_event(
                        $pdo,
                        'student_registered',
                        'student',
                        $generatedStudentId,
                        'success',
                        $formData['email'],
                        'Account registered (marketing_consent=' . ($formData['marketing_consent'] ? '1' : '0') . ')'
                    );

                    // Send automatic registration confirmation, email verification link & welcome email via Hostinger SMTP
                    $verifyUrl = aits_base_url() . '/verify-email.php?token=' . urlencode($rawVerifyToken);
                    $emailData = [
                        'student_name' => $formData['full_name'],
                        'student_id'   => $generatedStudentId,
                        'email'        => $formData['email'],
                        'course'       => $formData['course'],
                        'college_name' => $formData['college_name'],
                    ];

                    $regEmailOk = false;
                    try {
                        $regMailRes = aits_send_notification(
                            $pdo,
                            'student_registration',
                            $formData['email'],
                            $formData['full_name'],
                            $emailData,
                            ['event_key' => 'reg_' . $generatedStudentId]
                        );
                        $regEmailOk = !empty($regMailRes['ok']);

                        aits_send_notification(
                            $pdo,
                            'welcome_confirmation',
                            $formData['email'],
                            $formData['full_name'],
                            $emailData,
                            ['event_key' => 'welcome_' . $generatedStudentId]
                        );

                        aits_send_notification(
                            $pdo,
                            'announcement',
                            $formData['email'],
                            $formData['full_name'],
                            [
                                'student_name'       => $formData['full_name'],
                                'announcement_title' => 'Verify Your AITS Email Address (' . $generatedStudentId . ')',
                                'announcement_body'  => "Please confirm your registered email address within 24 hours by opening this verification link:\n\n{$verifyUrl}",
                            ],
                            ['event_key' => 'verify_' . $generatedStudentId, 'force' => true]
                        );
                    } catch (Throwable $mailErr) {
                        error_log('AITS Post-Registration Email Error: ' . $mailErr->getMessage());
                    }

                    $emailNotice = $regEmailOk
                        ? 'A confirmation email with your Student ID has been sent to your registered email.'
                        : 'Please save your Student ID above (confirmation email is queued/logged for delivery).';

                    $_SESSION['auth_flash_success'] = sprintf(
                        'Your AITS student account has been created successfully! Your Student ID is %s. %s Please login below.',
                        $generatedStudentId,
                        $emailNotice
                    );
                    header('Location: student-login.php');
                    exit;
                }
            } catch (PDOException $e) {
                if ((string)$e->getCode() === '23000') {
                    $generalError = 'An account with this email or mobile number already exists.';
                } else {
                    error_log('AITS Student Register Error: ' . $e->getMessage());
                    $generalError = 'Registration could not be completed due to a database error. Please try again later.';
                }
            } catch (Throwable $e) {
                error_log('AITS Student Register Error: ' . $e->getMessage());
                $generalError = $e->getMessage();
            }
        }
    }
}

$currentPage     = 'student-register';
$pageTitle       = 'Student Registration | AITS – Atharva IT Services';
$pageDescription = 'Create your AITS student account to access AITS – Atharva IT Services student portal features.';
$canonicalUrl    = 'https://aits.atharvacybercafe.store/student-register.php';

require_once __DIR__ . '/includes/header.php';
?>

<main id="mainContent">

    <!-- Page Header Banner -->
    <section class="aits-page-banner text-white py-5">
        <div class="container position-relative z-1">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb aits-breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Student Registration</li>
                </ol>
            </nav>
            <div class="row justify-content-center text-center">
                <div class="col-lg-8">
                    <span class="badge rounded-pill bg-white bg-opacity-10 text-white px-3 py-2 mb-3 fw-semibold">
                        <?php echo aits_esc($aitsConfig['brand']['tagline']); ?>
                    </span>
                    <h1 class="display-5 fw-bold mb-2">Create Your AITS Student Account</h1>
                    <p class="lead text-white-75 mb-0">
                        Join AITS and take the next step towards your professional growth.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Registration Form Section -->
    <section class="aits-section aits-bg-soft">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9 col-xl-8">
                    <div class="aits-card aits-auth-card p-4 p-md-5">

                        <?php if ($generalError !== ''): ?>
                            <div class="alert alert-danger rounded-3 mb-4" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>
                                <?php echo aits_esc($generalError); ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($fieldErrors)): ?>
                            <div class="alert alert-danger rounded-3 mb-4" role="alert">
                                <div class="fw-bold mb-1">
                                    <i class="bi bi-exclamation-circle-fill me-2" aria-hidden="true"></i>
                                    Please correct the highlighted fields below:
                                </div>
                                <ul class="mb-0 small ps-3">
                                    <?php foreach ($fieldErrors as $err): ?>
                                        <li><?php echo aits_esc($err); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <form id="studentRegisterForm" method="POST" action="student-register.php" class="needs-validation" novalidate>
                            <?php echo aits_csrf_field(); ?>

                            <!-- Section 1: Personal Information -->
                            <div class="aits-form-group-block mb-4">
                                <h2 class="h6 fw-bold text-royal text-uppercase tracking-wider mb-3 pb-2 border-bottom">
                                    <i class="bi bi-person-vcard me-2" aria-hidden="true"></i>Personal Information
                                </h2>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="regFullName" class="form-label fw-semibold text-navy small">
                                            Full Name <span class="text-danger">*</span>
                                        </label>
                                        <input type="text"
                                               class="form-control aits-input <?php echo isset($fieldErrors['full_name']) ? 'is-invalid' : ''; ?>"
                                               id="regFullName"
                                               name="full_name"
                                               value="<?php echo aits_esc($formData['full_name']); ?>"
                                               placeholder="Enter your full name"
                                               minlength="2"
                                               maxlength="120"
                                               required>
                                        <div class="invalid-feedback">
                                            <?php echo aits_esc($fieldErrors['full_name'] ?? 'Please enter your full name.'); ?>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="regEmail" class="form-label fw-semibold text-navy small">
                                            Email Address <span class="text-danger">*</span>
                                        </label>
                                        <input type="email"
                                               class="form-control aits-input <?php echo isset($fieldErrors['email']) ? 'is-invalid' : ''; ?>"
                                               id="regEmail"
                                               name="email"
                                               value="<?php echo aits_esc($formData['email']); ?>"
                                               placeholder="student@example.com"
                                               maxlength="191"
                                               required>
                                        <div class="invalid-feedback">
                                            <?php echo aits_esc($fieldErrors['email'] ?? 'Please enter a valid email address.'); ?>
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <label for="regMobile" class="form-label fw-semibold text-navy small">
                                            Mobile Number <span class="text-danger">*</span>
                                        </label>
                                        <input type="tel"
                                               class="form-control aits-input <?php echo isset($fieldErrors['mobile']) ? 'is-invalid' : ''; ?>"
                                               id="regMobile"
                                               name="mobile"
                                               value="<?php echo aits_esc($formData['mobile']); ?>"
                                               placeholder="10-digit mobile (e.g. 9876543210)"
                                               required>
                                        <div class="invalid-feedback">
                                            <?php echo aits_esc($fieldErrors['mobile'] ?? 'Enter a valid 10-digit Indian mobile number.'); ?>
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <label for="regDob" class="form-label fw-semibold text-navy small">
                                            Date of Birth <span class="text-danger">*</span>
                                        </label>
                                        <input type="date"
                                               class="form-control aits-input <?php echo isset($fieldErrors['date_of_birth']) ? 'is-invalid' : ''; ?>"
                                               id="regDob"
                                               name="date_of_birth"
                                               value="<?php echo aits_esc($formData['date_of_birth']); ?>"
                                               max="<?php echo date('Y-m-d', strtotime('-13 years')); ?>"
                                               required>
                                        <div class="invalid-feedback">
                                            <?php echo aits_esc($fieldErrors['date_of_birth'] ?? 'Please select a valid date of birth.'); ?>
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <label for="regGender" class="form-label fw-semibold text-navy small">
                                            Gender <span class="text-muted fw-normal">(Optional)</span>
                                        </label>
                                        <select class="form-select aits-input <?php echo isset($fieldErrors['gender']) ? 'is-invalid' : ''; ?>"
                                                id="regGender"
                                                name="gender">
                                            <option value="">Select gender</option>
                                            <?php foreach ($genders as $genderOpt): ?>
                                                <option value="<?php echo aits_esc($genderOpt); ?>" <?php echo ($formData['gender'] === $genderOpt) ? 'selected' : ''; ?>>
                                                    <?php echo aits_esc($genderOpt); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback">
                                            <?php echo aits_esc($fieldErrors['gender'] ?? 'Please select a valid gender.'); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Section 2: Educational Information -->
                            <div class="aits-form-group-block mb-4">
                                <h2 class="h6 fw-bold text-royal text-uppercase tracking-wider mb-3 pb-2 border-bottom">
                                    <i class="bi bi-mortarboard me-2" aria-hidden="true"></i>Educational Information
                                </h2>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="regCollege" class="form-label fw-semibold text-navy small">
                                            College / Institute Name <span class="text-danger">*</span>
                                        </label>
                                        <input type="text"
                                               class="form-control aits-input <?php echo isset($fieldErrors['college_name']) ? 'is-invalid' : ''; ?>"
                                               id="regCollege"
                                               name="college_name"
                                               value="<?php echo aits_esc($formData['college_name']); ?>"
                                               placeholder="Enter your college or institute name"
                                               minlength="2"
                                               maxlength="200"
                                               required>
                                        <div class="invalid-feedback">
                                            <?php echo aits_esc($fieldErrors['college_name'] ?? 'Please enter your college or institute name.'); ?>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="regUniversity" class="form-label fw-semibold text-navy small">
                                            University Name <span class="text-danger">*</span>
                                        </label>
                                        <input type="text"
                                               class="form-control aits-input <?php echo isset($fieldErrors['university_name']) ? 'is-invalid' : ''; ?>"
                                               id="regUniversity"
                                               name="university_name"
                                               value="<?php echo aits_esc($formData['university_name']); ?>"
                                               placeholder="Enter your university name"
                                               minlength="2"
                                               maxlength="200"
                                               required>
                                        <div class="invalid-feedback">
                                            <?php echo aits_esc($fieldErrors['university_name'] ?? 'Please enter your university name.'); ?>
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <label for="regCourse" class="form-label fw-semibold text-navy small">
                                            Course <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select aits-input <?php echo isset($fieldErrors['course']) ? 'is-invalid' : ''; ?>"
                                                id="regCourse"
                                                name="course"
                                                required>
                                            <option value="">Select Course</option>
                                            <?php foreach ($courses as $courseOpt): ?>
                                                <option value="<?php echo aits_esc($courseOpt); ?>" <?php echo ($formData['course'] === $courseOpt) ? 'selected' : ''; ?>>
                                                    <?php echo aits_esc($courseOpt); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback">
                                            <?php echo aits_esc($fieldErrors['course'] ?? 'Please select your course.'); ?>
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <label for="regAcademicYear" class="form-label fw-semibold text-navy small">
                                            Current Academic Year <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select aits-input <?php echo isset($fieldErrors['academic_year']) ? 'is-invalid' : ''; ?>"
                                                id="regAcademicYear"
                                                name="academic_year"
                                                required>
                                            <option value="">Select Academic Year</option>
                                            <?php foreach ($academicYears as $yearOpt): ?>
                                                <option value="<?php echo aits_esc($yearOpt); ?>" <?php echo ($formData['academic_year'] === $yearOpt) ? 'selected' : ''; ?>>
                                                    <?php echo aits_esc($yearOpt); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback">
                                            <?php echo aits_esc($fieldErrors['academic_year'] ?? 'Please select your academic year.'); ?>
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <label for="regSpecialization" class="form-label fw-semibold text-navy small">
                                            Specialization <span class="text-muted fw-normal">(Optional)</span>
                                        </label>
                                        <input type="text"
                                               class="form-control aits-input <?php echo isset($fieldErrors['specialization']) ? 'is-invalid' : ''; ?>"
                                               id="regSpecialization"
                                               name="specialization"
                                               value="<?php echo aits_esc($formData['specialization']); ?>"
                                               placeholder="e.g. Web, AI, Data Science"
                                               maxlength="150">
                                        <div class="invalid-feedback">
                                            <?php echo aits_esc($fieldErrors['specialization'] ?? 'Invalid specialization.'); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Section 3: Account Information -->
                            <div class="aits-form-group-block mb-4">
                                <h2 class="h6 fw-bold text-royal text-uppercase tracking-wider mb-3 pb-2 border-bottom">
                                    <i class="bi bi-shield-lock me-2" aria-hidden="true"></i>Account Information
                                </h2>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="regPassword" class="form-label fw-semibold text-navy small">
                                            Create Password <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <input type="password"
                                                   class="form-control aits-input <?php echo isset($fieldErrors['password']) ? 'is-invalid' : ''; ?>"
                                                   id="regPassword"
                                                   name="password"
                                                   placeholder="Create a strong password"
                                                   minlength="8"
                                                   autocomplete="new-password"
                                                   required>
                                            <button class="btn btn-outline-secondary aits-eye-btn js-toggle-password"
                                                    type="button"
                                                    data-target="regPassword"
                                                    aria-label="Toggle password visibility">
                                                <i class="bi bi-eye" aria-hidden="true"></i>
                                            </button>
                                            <div class="invalid-feedback">
                                                <?php echo aits_esc($fieldErrors['password'] ?? 'Use 8+ chars with uppercase, lowercase, number, and symbol.'); ?>
                                            </div>
                                        </div>
                                        <div class="form-text extra-small" id="passwordStrengthHint">
                                            Min. 8 characters with uppercase, lowercase, number, and special symbol.
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="regConfirmPassword" class="form-label fw-semibold text-navy small">
                                            Confirm Password <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <input type="password"
                                                   class="form-control aits-input <?php echo isset($fieldErrors['confirm_password']) ? 'is-invalid' : ''; ?>"
                                                   id="regConfirmPassword"
                                                   name="confirm_password"
                                                   placeholder="Re-enter your password"
                                                   minlength="8"
                                                   autocomplete="new-password"
                                                   required>
                                            <button class="btn btn-outline-secondary aits-eye-btn js-toggle-password"
                                                    type="button"
                                                    data-target="regConfirmPassword"
                                                    aria-label="Toggle confirm password visibility">
                                                <i class="bi bi-eye" aria-hidden="true"></i>
                                            </button>
                                            <div class="invalid-feedback">
                                                <?php echo aits_esc($fieldErrors['confirm_password'] ?? 'Passwords must match.'); ?>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-12 mt-3">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input <?php echo isset($fieldErrors['accept_terms']) ? 'is-invalid' : ''; ?>"
                                                   type="checkbox"
                                                   value="1"
                                                   id="acceptTerms"
                                                   name="accept_terms"
                                                   <?php echo $formData['accept_terms'] ? 'checked' : ''; ?>
                                                   required>
                                            <label class="form-check-label small text-secondary" for="acceptTerms">
                                                I accept the
                                                <a href="terms-and-conditions.php" target="_blank" rel="noopener noreferrer" class="fw-semibold text-royal">Terms and Conditions</a>,
                                                <a href="privacy-policy.php" target="_blank" rel="noopener noreferrer" class="fw-semibold text-royal">Privacy Policy</a>, and
                                                <a href="acceptable-use-policy.php" target="_blank" rel="noopener noreferrer" class="fw-semibold text-royal">Acceptable Use Policy</a>
                                                for creating and operating my AITS student account. <span class="text-danger">*</span>
                                            </label>
                                            <div class="invalid-feedback">
                                                <?php echo aits_esc($fieldErrors['accept_terms'] ?? 'Please accept the Terms and Conditions and Privacy Policy to continue.'); ?>
                                            </div>
                                        </div>

                                        <div class="form-check">
                                            <input class="form-check-input"
                                                   type="checkbox"
                                                   value="1"
                                                   id="marketingConsent"
                                                   name="marketing_consent"
                                                   <?php echo $formData['marketing_consent'] ? 'checked' : ''; ?>>
                                            <label class="form-check-label small text-secondary" for="marketingConsent">
                                                <strong>(Optional)</strong> Keep me informed by email about new workshops, training batches, and internship announcements from AITS – Atharva IT Services. You can withdraw consent anytime from your profile.
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-grid mt-4">
                                <button type="submit" class="btn btn-aits-primary btn-lg py-3 rounded-pill fw-semibold">
                                    Create Student Account <i class="bi bi-person-plus-fill ms-2" aria-hidden="true"></i>
                                </button>
                            </div>
                        </form>

                        <div class="text-center mt-4 pt-3 border-top">
                            <p class="small text-secondary mb-0">
                                Already have an account?
                                <a href="student-login.php" class="fw-bold text-royal text-decoration-none">Login Here</a>
                            </p>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
