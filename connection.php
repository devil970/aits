<?php
/**
 * AITS – Atharva IT Services
 * Database Connection File (PDO / MySQL)
 *
 * Update the credentials below for your local XAMPP or Hostinger MySQL database,
 * or define them in an untracked `includes/db.local.php` file.
 */

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

if (file_exists(__DIR__ . '/includes/db.local.php')) {
    require_once __DIR__ . '/includes/db.local.php';
}

if (!defined('AITS_DB_HOST')) {
    define('AITS_DB_HOST', getenv('AITS_DB_HOST') ?: '127.0.0.1');
}
if (!defined('AITS_DB_NAME')) {
    define('AITS_DB_NAME', getenv('AITS_DB_NAME') ?: 'aits_db');
}
if (!defined('AITS_DB_USER')) {
    define('AITS_DB_USER', getenv('AITS_DB_USER') ?: 'root');
}
if (!defined('AITS_DB_PASS')) {
    define('AITS_DB_PASS', getenv('AITS_DB_PASS') ?: '');
}
if (!defined('AITS_DB_CHARSET')) {
    define('AITS_DB_CHARSET', 'utf8mb4');
}

/**
 * Returns a shared PDO instance with strict prepared statements enabled.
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
        'mysql:host=%s;dbname=%s;charset=%s',
        AITS_DB_HOST,
        AITS_DB_NAME,
        AITS_DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, AITS_DB_USER, AITS_DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        error_log('AITS Database Connection Error: ' . $e->getMessage());
        throw new RuntimeException('Unable to connect to the database. Please verify connection.php credentials and database migrations.');
    }
}
