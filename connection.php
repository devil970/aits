<?php
/**
 * ============================================================================
 * AITS – Atharva IT Services
 * Database Connection & Environment Configuration (PDO / MySQL)
 * ============================================================================
 * Mirrors main site's config/env.php + config/main_database.php architecture:
 *   - Zero-dependency `.env` loader (`aits/.env` -> parent `.env` -> `includes/db.local.php`)
 *   - Auto-detects 'development' (local XAMPP) vs 'production' (Hostinger)
 *   - Auto-creates `aits_db` on XAMPP if missing & initializes SQL migrations
 * ============================================================================
 */

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

// ── Optional .env Loader (zero dependencies) ─────────────────────────────────
(static function (): void {
    $candidates = [__DIR__ . '/.env'];
    $parentEnv  = dirname(__DIR__) . '/.env';
    if (@is_file($parentEnv) && @is_readable($parentEnv)) {
        $candidates[] = $parentEnv;
    }

    foreach ($candidates as $envPath) {
        if (!@is_file($envPath) || !@is_readable($envPath)) {
            continue;
        }
        $lines = @file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            continue;
        }
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
                continue;
            }
            [$k, $v] = explode('=', $trimmed, 2);
            $k = trim($k);
            $v = trim($v);
            if ($k === '') {
                continue;
            }
            if ((str_starts_with($v, '"') && str_ends_with($v, '"')) ||
                (str_starts_with($v, "'") && str_ends_with($v, "'"))) {
                $v = substr($v, 1, -1);
            }
            if (getenv($k) === false && !isset($_ENV[$k])) {
                @putenv("$k=$v");
                $_ENV[$k]    = $v;
                $_SERVER[$k] = $v;
            }
        }
    }
})();

$aitsEnvGet = static function (string $key, string $default = ''): string {
    $val = getenv($key);
    if ($val !== false && $val !== '') {
        return (string)$val;
    }
    if (!empty($_ENV[$key])) {
        return (string)$_ENV[$key];
    }
    if (!empty($_SERVER[$key])) {
        return (string)$_SERVER[$key];
    }
    return $default;
};

// ── Detect environment (matches config/env.php) ──────────────────────────────
if (!defined('APP_ENV')) {
    $httpHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
    define(
        'APP_ENV',
        (str_contains($httpHost, 'localhost') || str_contains($httpHost, '127.0.0.1'))
            ? 'development'
            : 'production'
    );
}

date_default_timezone_set('Asia/Kolkata');

// Optional untracked local override (`aits/includes/db.local.php`)
if (@is_file(__DIR__ . '/includes/db.local.php')) {
    require_once __DIR__ . '/includes/db.local.php';
}

// ── AITS Database Credentials ────────────────────────────────────────────────
if (APP_ENV === 'production') {
    if (!defined('AITS_DB_HOST')) define('AITS_DB_HOST', $aitsEnvGet('AITS_DB_HOST', 'localhost'));
    if (!defined('AITS_DB_NAME')) define('AITS_DB_NAME', $aitsEnvGet('AITS_DB_NAME', 'u765309088_aits_db'));
    if (!defined('AITS_DB_USER')) define('AITS_DB_USER', $aitsEnvGet('AITS_DB_USER', 'u765309088_aits_usr'));
    if (!defined('AITS_DB_PASS')) define('AITS_DB_PASS', $aitsEnvGet('AITS_DB_PASS', ''));
    if (!defined('AITS_DB_PORT')) define('AITS_DB_PORT', (int)$aitsEnvGet('AITS_DB_PORT', '3306'));
} else {
    if (!defined('AITS_DB_HOST')) define('AITS_DB_HOST', $aitsEnvGet('AITS_DB_HOST', '127.0.0.1'));
    if (!defined('AITS_DB_NAME')) define('AITS_DB_NAME', $aitsEnvGet('AITS_DB_NAME', 'aits_db'));
    if (!defined('AITS_DB_USER')) define('AITS_DB_USER', $aitsEnvGet('AITS_DB_USER', 'root'));
    if (!defined('AITS_DB_PASS')) define('AITS_DB_PASS', $aitsEnvGet('AITS_DB_PASS', ''));
    if (!defined('AITS_DB_PORT')) define('AITS_DB_PORT', (int)$aitsEnvGet('AITS_DB_PORT', '3306'));
}

if (!defined('AITS_DB_CHARSET')) {
    define('AITS_DB_CHARSET', 'utf8mb4');
}

/**
 * Returns a shared PDO instance with strict prepared statements enabled.
 * Automatically creates the database on local XAMPP if missing and ensures
 * core schema migrations in `aits/database/` are applied safely.
 *
 * @throws RuntimeException if database connection fails.
 */
function aits_get_pdo(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        AITS_DB_HOST,
        AITS_DB_PORT,
        AITS_DB_NAME,
        AITS_DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_PERSISTENT         => false,
        PDO::ATTR_TIMEOUT            => 5,
    ];

    try {
        $pdo = new PDO($dsn, AITS_DB_USER, AITS_DB_PASS, $options);
        _aitsEnsureSchema($pdo);
        return $pdo;
    } catch (PDOException $e) {
        // On XAMPP only: auto-create `aits_db` if it doesn't exist yet
        if (APP_ENV === 'development' && ($e->getCode() == 1049 || str_contains($e->getMessage(), 'Unknown database'))) {
            try {
                $srv = new PDO(
                    sprintf('mysql:host=%s;port=%d;charset=%s', AITS_DB_HOST, AITS_DB_PORT, AITS_DB_CHARSET),
                    AITS_DB_USER,
                    AITS_DB_PASS,
                    $options
                );
                $safeDb = str_replace('`', '``', AITS_DB_NAME);
                $srv->exec("CREATE DATABASE IF NOT EXISTS `{$safeDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo = new PDO($dsn, AITS_DB_USER, AITS_DB_PASS, $options);
                _aitsEnsureSchema($pdo, true);
                return $pdo;
            } catch (PDOException $ie) {
                error_log('AITS DB init error: ' . $ie->getMessage());
            }
        }

        error_log(sprintf(
            'AITS Database Connection Error [host=%s db=%s user=%s]: %s',
            AITS_DB_HOST,
            AITS_DB_NAME,
            AITS_DB_USER,
            $e->getMessage()
        ));
        throw new RuntimeException(
            'Unable to connect to the AITS database (' . AITS_DB_NAME . '). Please verify .env / connection.php credentials and database setup.'
        );
    }
}

/**
 * Ensures all `aits/database/*.sql` tables exist without overwriting existing data.
 */
function _aitsEnsureSchema(PDO $pdo, bool $force = false): void
{
    static $done = false;
    if ($done && !$force) {
        return;
    }
    $done = true;

    try {
        $required = ['students', 'admin_password_resets', 'resume_profiles', 'student_account_actions'];
        $allPresent = true;
        foreach ($required as $tbl) {
            if (!$pdo->query("SHOW TABLES LIKE '{$tbl}'")->fetch()) {
                $allPresent = false;
                break;
            }
        }
        if (!$force && $allPresent) {
            return;
        }

        $sqlFiles = glob(__DIR__ . '/database/*.sql');
        if (!is_array($sqlFiles) || empty($sqlFiles)) {
            return;
        }
        sort($sqlFiles, SORT_STRING);

        foreach ($sqlFiles as $path) {
            if (!is_file($path)) {
                continue;
            }
            $sql = file_get_contents($path);
            if ($sql === false) {
                continue;
            }
            $sql = preg_replace('/^\s*(CREATE\s+DATABASE|USE)\s+[^;]+;/im', '', $sql);
            foreach (array_filter(array_map('trim', explode(';', (string)$sql))) as $stmt) {
                if ($stmt !== '') {
                    try {
                        $pdo->exec($stmt);
                    } catch (Throwable $ie) {
                        error_log('AITS schema statement warning (' . basename($path) . '): ' . $ie->getMessage());
                    }
                }
            }
        }
    } catch (Throwable $e) {
        error_log('AITS schema init error: ' . $e->getMessage());
    }
}
