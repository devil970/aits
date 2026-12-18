<?php
/**
 * AITS – Atharva IT Services
 * Core Security Module: Runtime Error Suppression, Security Headers,
 * Argon2id Hashing, Rate Limiting, TOTP 2FA, RBAC, and Audit Monitoring
 */

require_once __DIR__ . '/../connection.php';
require_once __DIR__ . '/../config/smtp.php';

/**
 * Configure safe production PHP error handling (hide raw errors from browsers, log server-side).
 */
function aits_configure_error_handling(): void
{
    if (PHP_SAPI !== 'cli') {
        @ini_set('display_errors', '0');
        @ini_set('display_startup_errors', '0');
        @ini_set('log_errors', '1');
    }
}
aits_configure_error_handling();

/**
 * Send hardened HTTP security headers cleanly without breaking Bootstrap, Fonts, or PDF.js/Tesseract workers.
 */
function aits_send_security_headers(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=()');

    $csp = implode('; ', [
        "default-src 'self'",
        "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com",
        "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com",
        "font-src 'self' https://cdn.jsdelivr.net https://fonts.gstatic.com data:",
        "img-src 'self' data: blob:",
        "connect-src 'self' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com",
        "worker-src 'self' blob: https://cdn.jsdelivr.net https://cdnjs.cloudflare.com",
        "frame-src 'self' blob:",
        "object-src 'none'",
        "base-uri 'self'",
        "form-action 'self'",
        "frame-ancestors 'self'",
    ]);
    header('Content-Security-Policy: ' . $csp);

    if ($isHttps) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

/**
 * Preferred password hashing algorithm (Argon2id where available, otherwise bcrypt).
 */
function aits_preferred_password_algo(): string|int
{
    return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
}

/**
 * Hash a password securely using Argon2id (or bcrypt fallback).
 */
function aits_hash_password(string $plainPassword): string
{
    return password_hash($plainPassword, aits_preferred_password_algo());
}

/**
 * Determine whether an existing hash should be transparently upgraded to Argon2id.
 */
function aits_password_needs_upgrade(string $storedHash): bool
{
    return password_needs_rehash($storedHash, aits_preferred_password_algo());
}

/**
 * Safely retrieve client IP address bounded to 45 chars.
 */
function aits_client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/**
 * Ensure additive security hardening tables & columns exist safely without deleting data.
 */
function aits_ensure_security_tables(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $hasTable = static function (string $t) use ($pdo): bool {
        $s = $pdo->prepare(
            'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t LIMIT 1'
        );
        $s->execute([':t' => $t]);
        return (bool)$s->fetchColumn();
    };

    $hasCol = static function (string $t, string $c) use ($pdo): bool {
        $s = $pdo->prepare(
            'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c LIMIT 1'
        );
        $s->execute([':t' => $t, ':c' => $c]);
        return (bool)$s->fetchColumn();
    };

    if (!$hasTable('auth_rate_limits')) {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `auth_rate_limits` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `scope` VARCHAR(40) NOT NULL,
                `identifier_hash` CHAR(64) NOT NULL,
                `ip_address` VARCHAR(45) NOT NULL,
                `failed_attempts` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `first_attempt_at` DATETIME NOT NULL,
                `last_attempt_at` DATETIME NOT NULL,
                `locked_until` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_auth_rate_scope_id_ip` (`scope`, `identifier_hash`, `ip_address`),
                KEY `idx_auth_rate_locked` (`locked_until`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    if (!$hasTable('security_audit_logs')) {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `security_audit_logs` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `event_type` VARCHAR(80) NOT NULL,
                `actor_type` ENUM('admin', 'student', 'guest', 'system') NOT NULL DEFAULT 'system',
                `actor_identifier` VARCHAR(120) NOT NULL DEFAULT '',
                `target_ref` VARCHAR(120) NULL DEFAULT NULL,
                `outcome` ENUM('success', 'failure', 'blocked', 'alert') NOT NULL DEFAULT 'success',
                `details` VARCHAR(255) NULL DEFAULT NULL,
                `ip_address` VARCHAR(45) NULL DEFAULT NULL,
                `user_agent` VARCHAR(255) NULL DEFAULT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_sec_audit_created` (`created_at`),
                KEY `idx_sec_audit_event` (`event_type`, `outcome`),
                KEY `idx_sec_audit_actor` (`actor_type`, `actor_identifier`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    if ($hasTable('students') && !$hasTable('student_account_actions')) {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `student_account_actions` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `student_id_fk` INT UNSIGNED NOT NULL,
                `action_type` ENUM('email_verify', 'account_deletion') NOT NULL,
                `token_hash` CHAR(64) NULL DEFAULT NULL,
                `reason_text` VARCHAR(500) NULL DEFAULT NULL,
                `status` ENUM('pending', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
                `expires_at` DATETIME NULL DEFAULT NULL,
                `completed_at` DATETIME NULL DEFAULT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_stu_actions_token` (`token_hash`),
                KEY `idx_stu_actions_student` (`student_id_fk`, `action_type`, `status`),
                CONSTRAINT `fk_stu_actions_student`
                    FOREIGN KEY (`student_id_fk`) REFERENCES `students` (`id`)
                    ON DELETE CASCADE
                    ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    if ($hasTable('admins')) {
        if (!$hasCol('admins', 'totp_secret_enc')) {
            $pdo->exec("ALTER TABLE `admins` ADD COLUMN `totp_secret_enc` TEXT NULL AFTER `password_hash`");
        }
        if (!$hasCol('admins', 'totp_enabled')) {
            $pdo->exec("ALTER TABLE `admins` ADD COLUMN `totp_enabled` TINYINT(1) NOT NULL DEFAULT 0 AFTER `totp_secret_enc`");
        }
        if (!$hasCol('admins', 'session_version')) {
            $pdo->exec("ALTER TABLE `admins` ADD COLUMN `session_version` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `is_active`");
        }
        if (!$hasCol('admins', 'last_login_at')) {
            $pdo->exec("ALTER TABLE `admins` ADD COLUMN `last_login_at` DATETIME NULL DEFAULT NULL AFTER `session_version`");
        }
        // Expand role column cleanly to support super_admin, admin, staff, and existing coordinator
        $pdo->exec("ALTER TABLE `admins` MODIFY COLUMN `role` VARCHAR(32) NOT NULL DEFAULT 'staff'");
    }

    if ($hasTable('students')) {
        if (!$hasCol('students', 'email_verified_at')) {
            $pdo->exec("ALTER TABLE `students` ADD COLUMN `email_verified_at` DATETIME NULL DEFAULT NULL AFTER `account_status`");
            // Preserve seamless access for pre-existing student accounts created before email verification
            $pdo->exec("UPDATE `students` SET `email_verified_at` = COALESCE(`created_at`, NOW()) WHERE `email_verified_at` IS NULL AND `account_status` = 'active'");
        }
        if (!$hasCol('students', 'session_version')) {
            $pdo->exec("ALTER TABLE `students` ADD COLUMN `session_version` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `email_verified_at`");
        }
        if (!$hasCol('students', 'marketing_consent')) {
            $pdo->exec("ALTER TABLE `students` ADD COLUMN `marketing_consent` TINYINT(1) NOT NULL DEFAULT 0 AFTER `session_version`");
        }
        if (!$hasCol('students', 'consent_accepted_at')) {
            $pdo->exec("ALTER TABLE `students` ADD COLUMN `consent_accepted_at` DATETIME NULL DEFAULT NULL AFTER `marketing_consent`");
        }
        if (!$hasCol('students', 'deletion_requested_at')) {
            $pdo->exec("ALTER TABLE `students` ADD COLUMN `deletion_requested_at` DATETIME NULL DEFAULT NULL AFTER `consent_accepted_at`");
        }
    }
}

/**
 * Append a structured security monitoring event to `security_audit_logs`.
 * Never store passwords, OTP codes, session IDs, or payment secrets here.
 */
function aits_log_security_event(
    ?PDO $pdo,
    string $eventType,
    string $actorType,
    string $actorIdentifier,
    string $outcome = 'success',
    ?string $targetRef = null,
    ?string $details = null
): void {
    if ($pdo === null) {
        return;
    }
    try {
        aits_ensure_security_tables($pdo);
        $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250);
        $stmt = $pdo->prepare(
            'INSERT INTO security_audit_logs (
                event_type, actor_type, actor_identifier, target_ref, outcome, details, ip_address, user_agent
             ) VALUES (
                :ev, :atype, :aid, :tref, :out, :det, :ip, :ua
             )'
        );
        $stmt->execute([
            ':ev'    => mb_substr($eventType, 0, 80),
            ':atype' => in_array($actorType, ['admin', 'student', 'guest', 'system'], true) ? $actorType : 'system',
            ':aid'   => mb_substr($actorIdentifier, 0, 120),
            ':tref'  => $targetRef !== null ? mb_substr($targetRef, 0, 120) : null,
            ':out'   => in_array($outcome, ['success', 'failure', 'blocked', 'alert'], true) ? $outcome : 'success',
            ':det'   => $details !== null ? mb_substr($details, 0, 255) : null,
            ':ip'    => aits_client_ip(),
            ':ua'    => $ua !== '' ? $ua : null,
        ]);
    } catch (Throwable $e) {
        error_log('AITS Security Audit Log Error: ' . $e->getMessage());
    }
}

/**
 * Check whether login/request rate limiting currently blocks an IP + identifier.
 */
function aits_check_rate_limit(PDO $pdo, string $scope, string $identifier, int $maxAttempts = 5): array
{
    aits_ensure_security_tables($pdo);
    $idHash = hash('sha256', strtolower(trim($identifier)));
    $ip     = aits_client_ip();

    $stmt = $pdo->prepare(
        'SELECT failed_attempts, locked_until, last_attempt_at
         FROM auth_rate_limits
         WHERE scope = :sc AND identifier_hash = :ih AND ip_address = :ip
         LIMIT 1'
    );
    $stmt->execute([':sc' => $scope, ':ih' => $idHash, ':ip' => $ip]);
    $row = $stmt->fetch();

    if (!$row || empty($row['locked_until'])) {
        return ['blocked' => false, 'retry_minutes' => 0];
    }

    $lockedTs = strtotime((string)$row['locked_until']);
    if ($lockedTs !== false && $lockedTs > time()) {
        $mins = max(1, (int)ceil(($lockedTs - time()) / 60));
        return ['blocked' => true, 'retry_minutes' => $mins];
    }

    return ['blocked' => false, 'retry_minutes' => 0];
}

/**
 * Record a failed authentication attempt and apply temporary lockout after `$maxAttempts`.
 */
function aits_record_rate_limit_failure(
    PDO $pdo,
    string $scope,
    string $identifier,
    int $maxAttempts = 5,
    int $lockMinutes = 15
): bool {
    aits_ensure_security_tables($pdo);
    $idHash = hash('sha256', strtolower(trim($identifier)));
    $ip     = aits_client_ip();

    $sel = $pdo->prepare(
        'SELECT id, failed_attempts, last_attempt_at
         FROM auth_rate_limits
         WHERE scope = :sc AND identifier_hash = :ih AND ip_address = :ip
         LIMIT 1'
    );
    $sel->execute([':sc' => $scope, ':ih' => $idHash, ':ip' => $ip]);
    $row = $sel->fetch();

    $attempts = 1;
    if ($row) {
        $lastTs = strtotime((string)$row['last_attempt_at']);
        if ($lastTs !== false && (time() - $lastTs) <= ($lockMinutes * 60)) {
            $attempts = (int)$row['failed_attempts'] + 1;
        }
    }

    $locked = ($attempts >= $maxAttempts);
    $lockedSql = $locked ? date('Y-m-d H:i:s', time() + ($lockMinutes * 60)) : null;
    $nowSql    = date('Y-m-d H:i:s');

    if ($row) {
        $pdo->prepare(
            'UPDATE auth_rate_limits
             SET failed_attempts = :att, last_attempt_at = :now, locked_until = :lk
             WHERE id = :id'
        )->execute([':att' => $attempts, ':now' => $nowSql, ':lk' => $lockedSql, ':id' => (int)$row['id']]);
    } else {
        $pdo->prepare(
            'INSERT INTO auth_rate_limits (scope, identifier_hash, ip_address, failed_attempts, first_attempt_at, last_attempt_at, locked_until)
             VALUES (:sc, :ih, :ip, :att, :now1, :now2, :lk)'
        )->execute([
            ':sc' => $scope, ':ih' => $idHash, ':ip' => $ip,
            ':att' => $attempts, ':now1' => $nowSql, ':now2' => $nowSql, ':lk' => $lockedSql,
        ]);
    }

    if ($locked) {
        aits_log_security_event(
            $pdo,
            'rate_limit_lockout',
            str_contains($scope, 'admin') ? 'admin' : 'student',
            mb_substr($identifier, 0, 120),
            'alert',
            $scope,
            "Locked for {$lockMinutes}m after {$attempts} failed attempts"
        );
    }

    return $locked;
}

/**
 * Reset rate-limit failure counter after successful login.
 */
function aits_clear_rate_limit(PDO $pdo, string $scope, string $identifier): void
{
    aits_ensure_security_tables($pdo);
    $pdo->prepare('DELETE FROM auth_rate_limits WHERE scope = :sc AND identifier_hash = :ih AND ip_address = :ip')
        ->execute([
            ':sc' => $scope,
            ':ih' => hash('sha256', strtolower(trim($identifier))),
            ':ip' => aits_client_ip(),
        ]);
}

/**
 * Normalize role key and check Role-Based Access Control (RBAC) capability.
 * Roles: super_admin, admin, staff (legacy coordinator mapped to staff).
 */
function aits_admin_role_has_permission(string $role, string $capability): bool
{
    $normRole = strtolower(trim($role));
    if ($normRole === 'coordinator') {
        $normRole = 'staff';
    }

    $matrix = [
        'super_admin' => ['*'],
        'admin'       => [
            'manage_site_settings', 'manage_programs', 'manage_students',
            'manage_applications', 'issue_documents', 'manage_pricing',
            'manage_hosting', 'manage_hosting_orders', 'manage_digital_services', 'manage_digital_orders',
            'manage_inquiries', 'manage_emails', 'view_security_logs', 'manage_own_2fa',
        ],
        'staff'       => [
            'view_students', 'manage_applications', 'manage_inquiries',
            'manage_hosting_orders', 'manage_digital_orders', 'manage_own_2fa',
        ],
    ];

    $perms = $matrix[$normRole] ?? [];
    return in_array('*', $perms, true) || in_array($capability, $perms, true);
}

/**
 * Enforce RBAC capability on the server; throws RuntimeException if denied.
 */
function aits_require_admin_capability(PDO $pdo, array $admin, string $capability): void
{
    $role = (string)($admin['role'] ?? 'staff');
    if (!aits_admin_role_has_permission($role, $capability)) {
        aits_log_security_event(
            $pdo,
            'rbac_access_denied',
            'admin',
            (string)($admin['username'] ?? ''),
            'blocked',
            $capability,
            "Role '{$role}' denied capability '{$capability}'"
        );
        throw new RuntimeException('Access denied: your administrator role (' . $role . ') is not permitted to perform this action.');
    }
}

/* ============================================================================
   RFC 6238 TOTP TWO-FACTOR AUTHENTICATION (Authenticator Apps)
   ============================================================================ */

function aits_base32_encode(string $bytes): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $binary   = '';
    for ($i = 0, $n = strlen($bytes); $i < $n; $i++) {
        $binary .= str_pad(decbin(ord($bytes[$i])), 8, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($binary, 5) as $chunk) {
        if (strlen($chunk) < 5) {
            $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
        }
        $out .= $alphabet[bindec($chunk)];
    }
    return $out;
}

function aits_base32_decode(string $b32): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $clean    = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $b32) ?? '');
    $binary   = '';
    for ($i = 0, $n = strlen($clean); $i < $n; $i++) {
        $pos = strpos($alphabet, $clean[$i]);
        if ($pos === false) continue;
        $binary .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($binary, 8) as $byte) {
        if (strlen($byte) === 8) {
            $out .= chr(bindec($byte));
        }
    }
    return $out;
}

function aits_totp_generate_secret(): string
{
    return aits_base32_encode(random_bytes(20));
}

function aits_totp_code_for_slice(string $secret, int $timeSlice): string
{
    $key = aits_base32_decode($secret);
    $timeBin = pack('N*', 0) . pack('N*', $timeSlice);
    $hm = hash_hmac('sha1', $timeBin, $key, true);
    $offset = ord(substr($hm, -1)) & 0x0F;
    $part = substr($hm, $offset, 4);
    $val = unpack('N', $part)[1] & 0x7FFFFFFF;
    return str_pad((string)($val % 1000000), 6, '0', STR_PAD_LEFT);
}

function aits_totp_verify_code(string $secret, string $userCode, int $window = 1, ?int $timestamp = null): bool
{
    $cleanCode = preg_replace('/\D+/', '', $userCode) ?? '';
    if (strlen($cleanCode) !== 6) {
        return false;
    }
    $ts = $timestamp ?? time();
    $currentSlice = (int)floor($ts / 30);
    for ($offset = -$window; $offset <= $window; $offset++) {
        $expected = aits_totp_code_for_slice($secret, $currentSlice + $offset);
        if (hash_equals($expected, $cleanCode)) {
            return true;
        }
    }
    return false;
}

function aits_totp_provisioning_uri(string $accountLabel, string $secret, string $issuer = 'AITS Admin'): string
{
    return sprintf(
        'otpauth://totp/%s:%s?secret=%s&issuer=%s&digits=6&period=30',
        rawurlencode($issuer),
        rawurlencode($accountLabel),
        rawurlencode($secret),
        rawurlencode($issuer)
    );
}
