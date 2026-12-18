<?php
/**
 * AITS – Atharva IT Services
 * Safe Non-Destructive Database Backup & Encrypted Storage Helper
 *
 * Exports complete MySQL schema & data via PDO without requiring shell `mysqldump`,
 * encrypts backups with AES-256-GCM when OpenSSL is available, and maintains retention.
 */

require_once __DIR__ . '/../connection.php';
require_once __DIR__ . '/../config/smtp.php';

/**
 * Generate a complete SQL dump string of all tables in the active database.
 */
function aits_build_sql_dump(PDO $pdo): array
{
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $sqlLines = [
        '-- AITS Database Backup Snapshot',
        '-- Generated (UTC): ' . gmdate('Y-m-d H:i:s'),
        '-- Database: ' . AITS_DB_NAME,
        'SET FOREIGN_KEY_CHECKS=0;',
        'SET SQL_MODE="NO_AUTO_VALUE_ON_ZERO";',
        '',
    ];

    $totalRows = 0;
    foreach ($tables as $table) {
        $safeTable = str_replace('`', '``', (string)$table);
        $createRow = $pdo->query("SHOW CREATE TABLE `{$safeTable}`")->fetch(PDO::FETCH_NUM);
        if (!is_array($createRow) || empty($createRow[1])) {
            continue;
        }
        $sqlLines[] = "-- Structure for `{$safeTable}`";
        $sqlLines[] = "DROP TABLE IF EXISTS `{$safeTable}`;";
        $sqlLines[] = $createRow[1] . ';';

        $stmt = $pdo->query("SELECT * FROM `{$safeTable}`");
        $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        if (!empty($rows)) {
            $cols = array_map(static fn (string $c): string => '`' . str_replace('`', '``', $c) . '`', array_keys($rows[0]));
            $colList = implode(', ', $cols);
            foreach ($rows as $r) {
                $vals = [];
                foreach ($r as $v) {
                    $vals[] = ($v === null) ? 'NULL' : $pdo->quote((string)$v);
                }
                $sqlLines[] = "INSERT INTO `{$safeTable}` ({$colList}) VALUES (" . implode(', ', $vals) . ");";
                $totalRows++;
            }
        }
        $sqlLines[] = '';
    }

    $sqlLines[] = 'SET FOREIGN_KEY_CHECKS=1;';
    return [
        'sql'    => implode("\n", $sqlLines) . "\n",
        'tables' => count($tables),
        'rows'   => $totalRows,
    ];
}

/**
 * Create a backup inside `storage/backups/` with configurable retention (default 10 snapshots).
 */
function aits_create_database_backup(PDO $pdo, bool $encrypt = true, int $keepLast = 10): array
{
    $dir = dirname(__DIR__) . '/storage/backups';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $dump = aits_build_sql_dump($pdo);
    $stamp = gmdate('Ymd_His');
    $rand  = bin2hex(random_bytes(4));

    if ($encrypt && function_exists('openssl_encrypt')) {
        $payload = aits_encrypt_secret($dump['sql']);
        if ($payload !== '') {
            $filename = "aits_backup_{$stamp}_{$rand}.sql.enc";
            $abs = $dir . '/' . $filename;
            file_put_contents($abs, $payload, LOCK_EX);
            aits_prune_old_backups($dir, $keepLast);
            return [
                'ok'        => is_file($abs),
                'filename'  => $filename,
                'encrypted' => true,
                'bytes'     => filesize($abs) ?: 0,
                'tables'    => $dump['tables'],
                'rows'      => $dump['rows'],
                'sha256'    => hash_file('sha256', $abs),
            ];
        }
    }

    $filename = "aits_backup_{$stamp}_{$rand}.sql";
    $abs = $dir . '/' . $filename;
    file_put_contents($abs, $dump['sql'], LOCK_EX);
    aits_prune_old_backups($dir, $keepLast);

    return [
        'ok'        => is_file($abs),
        'filename'  => $filename,
        'encrypted' => false,
        'bytes'     => filesize($abs) ?: 0,
        'tables'    => $dump['tables'],
        'rows'      => $dump['rows'],
        'sha256'    => hash_file('sha256', $abs),
    ];
}

/**
 * Enforce backup retention count inside `storage/backups/`.
 */
function aits_prune_old_backups(string $dir, int $keepLast): void
{
    $files = array_merge(
        @glob($dir . '/aits_backup_*.sql.enc') ?: [],
        @glob($dir . '/aits_backup_*.sql') ?: []
    );
    if (count($files) <= $keepLast) {
        return;
    }
    usort($files, static fn (string $a, string $b): int => (int)@filemtime($b) <=> (int)@filemtime($a));
    foreach (array_slice($files, $keepLast) as $old) {
        if (is_file($old)) {
            @unlink($old);
        }
    }
}

/**
 * Verify and decrypt a backup file cleanly to inspect SQL integrity without executing it.
 */
function aits_verify_backup_integrity(string $filename): array
{
    $baseDir = realpath(dirname(__DIR__) . '/storage/backups');
    if ($baseDir === false) {
        return ['ok' => false, 'error' => 'Backup directory missing.'];
    }
    $cleanName = basename($filename);
    $full = realpath($baseDir . '/' . $cleanName);
    if ($full === false || !str_starts_with($full, $baseDir . DIRECTORY_SEPARATOR) || !is_file($full)) {
        return ['ok' => false, 'error' => 'Backup file not found.'];
    }

    $raw = (string)file_get_contents($full);
    $sql = str_ends_with($cleanName, '.enc') ? aits_decrypt_secret($raw) : $raw;
    if ($sql === '' || !str_contains($sql, 'SET FOREIGN_KEY_CHECKS=1;')) {
        return ['ok' => false, 'error' => 'Backup failed integrity or decryption verification.'];
    }
    return ['ok' => true, 'bytes' => strlen($sql)];
}
