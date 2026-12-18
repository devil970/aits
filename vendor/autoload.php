<?php
/**
 * Lightweight autoloader for vendored PHPMailer, FPDF, and QRCode libraries.
 * Compatible with both Composer-less Hostinger uploads and standard PHP 8.2+.
 */

spl_autoload_register(static function (string $class): void {
    $prefix = 'PHPMailer\\PHPMailer\\';
    $baseDir = __DIR__ . '/phpmailer/phpmailer/src/';

    if (strncmp($prefix, $class, strlen($prefix)) === 0) {
        $relative = substr($class, strlen($prefix));
        $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    }
});

if (!class_exists('FPDF', false) && is_file(__DIR__ . '/setasign/fpdf/fpdf.php')) {
    require_once __DIR__ . '/setasign/fpdf/fpdf.php';
}

if (!class_exists('QRCode', false) && is_file(__DIR__ . '/qrcode/qrcode.php')) {
    require_once __DIR__ . '/qrcode/qrcode.php';
}
