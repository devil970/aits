<?php
/**
 * AITS – Atharva IT Services
 * Authentication, Session & CSRF Security Helpers
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../connection.php';
require_once __DIR__ . '/security.php';

/**
 * Initialize a hardened PHP session if not already started.
 */
function aits_start_session(int $cookieLifetime = 0): void
{
    aits_send_security_headers();

    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => $cookieLifetime,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('AITS_SESSID');
    session_start();
}

/**
 * Generate or return the current session's CSRF token.
 */
function aits_csrf_token(): string
{
    aits_start_session();
    if (empty($_SESSION['aits_csrf_token']) || !is_string($_SESSION['aits_csrf_token'])) {
        $_SESSION['aits_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['aits_csrf_token'];
}

/**
 * Render a hidden CSRF input field for forms.
 */
function aits_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . aits_esc(aits_csrf_token()) . '">';
}

/**
 * Constant-time verification of a submitted CSRF token.
 */
function aits_verify_csrf(?string $submittedToken): bool
{
    aits_start_session();
    if (empty($_SESSION['aits_csrf_token']) || empty($submittedToken)) {
        return false;
    }
    return hash_equals($_SESSION['aits_csrf_token'], $submittedToken);
}

/**
 * Normalize an Indian mobile number to 10 digits (starting with 6-9).
 * Returns null if invalid.
 */
function aits_normalize_indian_mobile(string $raw): ?string
{
    $digits = preg_replace('/\D+/', '', $raw) ?? '';

    if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
        $digits = substr($digits, 2);
    } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
        $digits = substr($digits, 1);
    }

    if (preg_match('/^[6-9]\d{9}$/', $digits) === 1) {
        return $digits;
    }

    return null;
}

/**
 * Check whether a student session currently exists.
 */
function aits_is_student_logged_in(): bool
{
    aits_start_session();
    return !empty($_SESSION['student_auth']['id']) && !empty($_SESSION['student_auth']['student_id']);
}

/**
 * Establish authenticated student session after verifying credentials.
 */
function aits_login_student_session(array $student, bool $rememberMe = false): void
{
    aits_start_session();
    session_regenerate_id(true);

    $_SESSION['student_auth'] = [
        'id'              => (int)$student['id'],
        'student_id'      => (string)$student['student_id'],
        'full_name'       => (string)$student['full_name'],
        'session_version' => (int)($student['session_version'] ?? 1),
        'logged_in_at'    => time(),
        'last_activity'   => time(),
    ];

    // Rotate CSRF token on privilege change
    $_SESSION['aits_csrf_token'] = bin2hex(random_bytes(32));

    if ($rememberMe) {
        $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
        setcookie(session_name(), session_id(), [
            'expires'  => time() + (14 * 86400),
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}

/**
 * Destroy the authenticated student session completely.
 */
function aits_logout_student_session(): void
{
    aits_start_session();
    unset($_SESSION['student_auth'], $_SESSION['aits_csrf_token']);
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'] ?? '/',
            'domain'   => $params['domain'] ?? '',
            'secure'   => (bool)($params['secure'] ?? false),
            'httponly' => (bool)($params['httponly'] ?? true),
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }

    session_destroy();
}

/**
 * Require a valid authenticated & active student record from MySQL.
 * Ensures a student can only ever fetch their own record.
 */
function aits_require_student_auth(): array
{
    if (!aits_is_student_logged_in()) {
        header('Location: student-login.php?auth_required=1');
        exit;
    }

    $lastActivity = (int)($_SESSION['student_auth']['last_activity'] ?? $_SESSION['student_auth']['logged_in_at'] ?? time());
    if ((time() - $lastActivity) > 3600) {
        aits_logout_student_session();
        header('Location: student-login.php?timeout=1');
        exit;
    }
    $_SESSION['student_auth']['last_activity'] = time();

    $sessionId      = (int)$_SESSION['student_auth']['id'];
    $sessionVersion = (int)($_SESSION['student_auth']['session_version'] ?? 1);

    try {
        $pdo = aits_get_pdo();
        aits_ensure_security_tables($pdo);

        $stmt = $pdo->prepare(
            'SELECT id, student_id, full_name, email, mobile, date_of_birth, gender,
                    college_name, university_name, course, academic_year, specialization,
                    account_status, email_verified_at, session_version,
                    deletion_requested_at, marketing_consent, consent_accepted_at, created_at
             FROM students
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $sessionId]);
        $student = $stmt->fetch();

        if (!$student || $student['account_status'] !== 'active') {
            aits_logout_student_session();
            header('Location: student-login.php?status_error=1');
            exit;
        }

        if ((int)($student['session_version'] ?? 1) !== $sessionVersion) {
            aits_logout_student_session();
            header('Location: student-login.php?session_revoked=1');
            exit;
        }

        return $student;
    } catch (Throwable $e) {
        error_log('AITS Dashboard Auth Fetch Error: ' . $e->getMessage());
        throw new RuntimeException('Unable to load your student account right now. Please try again later.');
    }
}

/**
 * Generate the next sequential prefixed code (e.g. AITS20260001, APP20260001).
 * Must be called inside an active PDO transaction.
 */
function aits_generate_prefixed_code(PDO $pdo, string $table, string $column, string $prefixBase): string
{
    $prefix = $prefixBase . date('Y');
    $stmt = $pdo->prepare(
        sprintf(
            'SELECT `%s` FROM `%s` WHERE `%s` LIKE :prefix ORDER BY `%s` DESC LIMIT 1 FOR UPDATE',
            $column,
            $table,
            $column,
            $column
        )
    );
    $stmt->execute([':prefix' => $prefix . '%']);
    $lastCode = $stmt->fetchColumn();

    $nextSeq = 1;
    if (is_string($lastCode) && str_starts_with($lastCode, $prefix)) {
        $numericSuffix = (int)substr($lastCode, strlen($prefix));
        if ($numericSuffix >= 1) {
            $nextSeq = $numericSuffix + 1;
        }
    }

    return $prefix . str_pad((string)$nextSeq, 4, '0', STR_PAD_LEFT);
}

/**
 * Generate the next unique Student ID for the current year (e.g. AITS20260001).
 * Must be called inside an active PDO transaction.
 */
function aits_generate_student_id(PDO $pdo): string
{
    return aits_generate_prefixed_code($pdo, 'students', 'student_id', 'AITS');
}

/**
 * Safely check whether an optional portal table exists in the current database.
 */
function aits_table_exists(PDO $pdo, string $tableName): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name
         LIMIT 1'
    );
    $stmt->execute([':table_name' => $tableName]);
    return (bool)$stmt->fetchColumn();
}

/**
 * Enforce consistent strong password policy across registration and reset.
 */
function aits_is_strong_password(string $password): bool
{
    return (
        strlen($password) >= 8
        && preg_match('/[A-Z]/', $password) === 1
        && preg_match('/[a-z]/', $password) === 1
        && preg_match('/\d/', $password) === 1
        && preg_match('/[^A-Za-z0-9]/', $password) === 1
    );
}

/**
 * Determine the current site base URL cleanly (for reset links).
 */
function aits_base_url(): string
{
    global $aitsConfig;

    if (!empty($_SERVER['HTTP_HOST'])) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
        $scheme = $isHttps ? 'https' : 'http';
        $host = preg_replace('/[^a-zA-Z0-9.\-:\[\]]/', '', (string)$_SERVER['HTTP_HOST']);
        $dir = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
        if ($dir !== '' && $dir !== '.') {
            $segments = array_map('rawurlencode', explode('/', ltrim($dir, '/')));
            $encodedDir = '/' . implode('/', $segments);
        } else {
            $encodedDir = '';
        }
        return $scheme . '://' . $host . $encodedDir;
    }

    return rtrim((string)$aitsConfig['brand']['url'], '/');
}

/**
 * Send a password reset email via Hostinger Mail API or PHPMailer SMTP.
 */
function aits_send_password_reset_email(string $toEmail, string $userName, string $resetUrl, string $accountRole = 'Student'): bool
{
    require_once __DIR__ . '/mailer.php';

    try {
        $pdo = aits_get_pdo();
        $res = aits_send_notification(
            $pdo,
            'password_reset',
            $toEmail,
            $userName,
            [
                'student_name' => $userName,
                'reset_url'    => $resetUrl,
                'account_role' => $accountRole,
            ],
            [
                'force'        => true,
                'bypass_limit' => true,
            ]
        );
        return !empty($res['ok']);
    } catch (Throwable $e) {
        error_log('AITS Password Reset Delivery Error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Issue a rate-limited, single-use 30-minute SHA-256 password reset token.
 * Returns the raw 64-hex token for email delivery, or null if rate-limited.
 */
function aits_issue_password_reset_token(PDO $pdo, string $table, string $fkCol, int $userId): ?string
{
    $rateStmt = $pdo->prepare(
        sprintf(
            'SELECT COUNT(*) FROM `%s` WHERE `%s` = :uid AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)',
            $table,
            $fkCol
        )
    );
    $rateStmt->execute([':uid' => $userId]);
    if ((int)$rateStmt->fetchColumn() >= 3) {
        return null;
    }

    $rawToken  = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $rawToken);
    $clientIp  = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);

    $pdo->beginTransaction();
    try {
        $invStmt = $pdo->prepare(
            sprintf('UPDATE `%s` SET used_at = NOW() WHERE `%s` = :uid AND used_at IS NULL', $table, $fkCol)
        );
        $invStmt->execute([':uid' => $userId]);

        $insStmt = $pdo->prepare(
            sprintf(
                'INSERT INTO `%s` (`%s`, token_hash, expires_at, request_ip) VALUES (:uid, :hash, DATE_ADD(NOW(), INTERVAL 30 MINUTE), :ip)',
                $table,
                $fkCol
            )
        );
        $insStmt->execute([
            ':uid'  => $userId,
            ':hash' => $tokenHash,
            ':ip'   => $clientIp !== '' ? $clientIp : null,
        ]);

        $pdo->commit();
        return $rawToken;
    } catch (Throwable $txErr) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $txErr;
    }
}

/**
 * Check whether an authorized administrator session exists.
 */
function aits_is_admin_logged_in(): bool
{
    aits_start_session();
    return !empty($_SESSION['admin_auth']['id']) && !empty($_SESSION['admin_auth']['username']);
}

/**
 * Establish authenticated administrator session.
 */
function aits_login_admin_session(array $admin): void
{
    aits_start_session();
    session_regenerate_id(true);
    unset($_SESSION['admin_2fa_pending']);

    $_SESSION['admin_auth'] = [
        'id'              => (int)$admin['id'],
        'username'        => (string)$admin['username'],
        'full_name'       => (string)$admin['full_name'],
        'role'            => (string)$admin['role'],
        'session_version' => (int)($admin['session_version'] ?? 1),
        'logged_in_at'    => time(),
        'last_activity'   => time(),
    ];

    $_SESSION['aits_csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Destroy administrator session cleanly.
 */
function aits_logout_admin_session(): void
{
    aits_start_session();
    unset($_SESSION['admin_auth'], $_SESSION['admin_2fa_pending']);

    if (empty($_SESSION['student_auth'])) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $params['path'] ?? '/',
                'domain'   => $params['domain'] ?? '',
                'secure'   => (bool)($params['secure'] ?? false),
                'httponly' => (bool)($params['httponly'] ?? true),
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
    } else {
        session_regenerate_id(true);
        $_SESSION['aits_csrf_token'] = bin2hex(random_bytes(32));
    }
}

/**
 * Require a valid active administrator from MySQL (with inactivity timeout & session revocation).
 */
function aits_require_admin_auth(): array
{
    if (!aits_is_admin_logged_in()) {
        header('Location: admin-login.php?auth_required=1');
        exit;
    }

    $lastActivity = (int)($_SESSION['admin_auth']['last_activity'] ?? $_SESSION['admin_auth']['logged_in_at'] ?? time());
    if ((time() - $lastActivity) > 1800) {
        $username = (string)($_SESSION['admin_auth']['username'] ?? 'unknown');
        try {
            $pdo = aits_get_pdo();
            aits_log_security_event($pdo, 'admin_session_expired', 'admin', $username, 'alert', null, 'Admin session expired due to 30m inactivity.');
        } catch (Throwable $ignore) {
        }
        aits_logout_admin_session();
        header('Location: admin-login.php?timeout=1');
        exit;
    }
    $_SESSION['admin_auth']['last_activity'] = time();

    $adminId        = (int)$_SESSION['admin_auth']['id'];
    $sessionVersion = (int)($_SESSION['admin_auth']['session_version'] ?? 1);

    try {
        $pdo = aits_get_pdo();
        aits_ensure_security_tables($pdo);

        $stmt = $pdo->prepare(
            'SELECT id, username, email, full_name, role, is_active, totp_enabled, session_version
             FROM admins
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $adminId]);
        $admin = $stmt->fetch();

        if (!$admin || (int)$admin['is_active'] !== 1) {
            aits_logout_admin_session();
            header('Location: admin-login.php?auth_required=1');
            exit;
        }

        if ((int)($admin['session_version'] ?? 1) !== $sessionVersion) {
            aits_logout_admin_session();
            header('Location: admin-login.php?session_revoked=1');
            exit;
        }

        $_SESSION['admin_auth']['role'] = (string)$admin['role'];
        return $admin;
    } catch (Throwable $e) {
        error_log('AITS Admin Auth Verify Error: ' . $e->getMessage());
        aits_logout_admin_session();
        header('Location: admin-login.php?auth_required=1');
        exit;
    }
}
