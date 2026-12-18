<?php
/**
 * AITS – Atharva IT Services
 * Hostinger SMTP Configuration & Secret Key Helper
 *
 * Store actual credentials via environment variables, an untracked
 * `config/smtp.local.php` file, or the encrypted Admin SMTP Settings panel.
 * NEVER commit real SMTP passwords to Git.
 */

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Direct access is not allowed.');
}

if (is_file(__DIR__ . '/smtp.local.php')) {
    require_once __DIR__ . '/smtp.local.php';
}

if (!defined('AITS_MAIL_DRIVER')) {
    define('AITS_MAIL_DRIVER', getenv('AITS_MAIL_DRIVER') ?: 'smtp'); // 'hostinger_api' or 'smtp'
}
if (!defined('AITS_HOSTINGER_API_URL')) {
    define('AITS_HOSTINGER_API_URL', 'https://api.mail.hostinger.com');
}
if (!defined('AITS_HOSTINGER_API_KEY')) {
    define('AITS_HOSTINGER_API_KEY', getenv('AITS_HOSTINGER_API_KEY') ?: '');
}
if (!defined('AITS_HOSTINGER_MAILBOX_ID')) {
    define('AITS_HOSTINGER_MAILBOX_ID', getenv('AITS_HOSTINGER_MAILBOX_ID') ?: '');
}
if (!defined('AITS_SMTP_HOST')) {
    define('AITS_SMTP_HOST', getenv('AITS_SMTP_HOST') ?: 'smtp.hostinger.com');
}
if (!defined('AITS_SMTP_PORT')) {
    define('AITS_SMTP_PORT', (int)(getenv('AITS_SMTP_PORT') ?: 465));
}
if (!defined('AITS_SMTP_ENCRYPTION')) {
    define('AITS_SMTP_ENCRYPTION', getenv('AITS_SMTP_ENCRYPTION') ?: 'ssl'); // 'ssl' (465) or 'tls' (587)
}
if (!defined('AITS_SMTP_USERNAME')) {
    define('AITS_SMTP_USERNAME', getenv('AITS_SMTP_USERNAME') ?: 'atharvastore@atharvacybercafe.store');
}
if (!defined('AITS_SMTP_PASSWORD')) {
    define('AITS_SMTP_PASSWORD', getenv('AITS_SMTP_PASSWORD') ?: '');
}
if (!defined('AITS_SMTP_FROM_EMAIL')) {
    define('AITS_SMTP_FROM_EMAIL', getenv('AITS_SMTP_FROM_EMAIL') ?: 'atharvastore@atharvacybercafe.store');
}
if (!defined('AITS_SMTP_FROM_NAME')) {
    define('AITS_SMTP_FROM_NAME', getenv('AITS_SMTP_FROM_NAME') ?: 'AITS – Atharva IT Services');
}

/**
 * Retrieve or generate a local symmetric encryption key for storing SMTP passwords in DB.
 */
function aits_get_app_secret_key(): string
{
    $envKey = getenv('AITS_APP_SECRET_KEY');
    if (is_string($envKey) && strlen($envKey) >= 32) {
        return hash('sha256', $envKey, true);
    }

    $keyFile = __DIR__ . '/app.key.php';
    if (is_file($keyFile)) {
        $loaded = require $keyFile;
        if (is_string($loaded) && strlen($loaded) >= 32) {
            return hash('sha256', $loaded, true);
        }
    }

    $generated = bin2hex(random_bytes(32));
    $phpContent = "<?php\nreturn '" . $generated . "';\n";
    @file_put_contents($keyFile, $phpContent, LOCK_EX);
    @chmod($keyFile, 0600);
    return hash('sha256', $generated, true);
}

/**
 * Encrypt a secret string with AES-256-GCM.
 */
function aits_encrypt_secret(string $plaintext): string
{
    if ($plaintext === '') {
        return '';
    }
    $key = aits_get_app_secret_key();
    $iv = random_bytes(12);
    $tag = '';
    $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    if ($ciphertext === false) {
        throw new RuntimeException('Failed to encrypt secret.');
    }
    return base64_encode($iv . $tag . $ciphertext);
}

/**
 * Decrypt an AES-256-GCM encrypted secret string.
 */
function aits_decrypt_secret(?string $encoded): string
{
    if ($encoded === null || $encoded === '') {
        return '';
    }
    $raw = base64_decode($encoded, true);
    if ($raw === false || strlen($raw) < 29) {
        return '';
    }
    $iv = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $ciphertext = substr($raw, 28);
    $key = aits_get_app_secret_key();
    $plaintext = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return $plaintext === false ? '' : $plaintext;
}
