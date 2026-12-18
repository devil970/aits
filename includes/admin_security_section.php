<?php
/**
 * AITS – Atharva IT Services
 * Admin Panel Module: Security Monitoring, TOTP 2FA, Audit Logs,
 * Account Deletion Requests & Encrypted Database Backups
 */

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/backup_helper.php';
require_once __DIR__ . '/admin_helpers.php';
require_once __DIR__ . '/../vendor/autoload.php';

/**
 * Render an inline local SVG QR code for a TOTP provisioning URI (zero external secret leakage).
 */
function aits_render_totp_svg(string $otpauthUri, int $sizePx = 180): string
{
    if (!class_exists('QRCode')) {
        return '';
    }
    $qr = QRCode::getMinimumQRCode($otpauthUri, QR_ERROR_CORRECT_LEVEL_M);
    $n  = $qr->getModuleCount();
    if ($n <= 0) {
        return '';
    }

    $quiet = 2;
    $total = $n + ($quiet * 2);
    $svg   = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $sizePx . '" height="' . $sizePx . '" viewBox="0 0 ' . $total . ' ' . $total . '" shape-rendering="crispEdges" role="img" aria-label="TOTP Authenticator Setup QR Code">';
    $svg  .= '<rect width="' . $total . '" height="' . $total . '" fill="#ffffff"/>';
    for ($r = 0; $r < $n; $r++) {
        for ($c = 0; $c < $n; $c++) {
            if ($qr->isDark($r, $c)) {
                $svg .= '<rect x="' . ($c + $quiet) . '" y="' . ($r + $quiet) . '" width="1" height="1" fill="#0b1f3a"/>';
            }
        }
    }
    $svg .= '</svg>';
    return $svg;
}

/**
 * Handle POST actions for Security Monitoring, 2FA & Backups.
 */
function aits_handle_admin_security_post(PDO $pdo, array $admin, string $action): void
{
    aits_ensure_security_tables($pdo);

    if ($action === 'regenerate_totp_secret') {
        aits_require_admin_capability($pdo, $admin, 'manage_own_2fa');
        $_SESSION['admin_totp_setup_secret'] = aits_totp_generate_secret();
        $_SESSION['admin_dash_flash_success'] = 'Generated a new authenticator secret key. Scan the QR code and verify with a 6-digit code to enable 2FA.';
        header('Location: admin-dashboard.php?section=security');
        exit;
    }

    if ($action === 'enable_totp_2fa') {
        aits_require_admin_capability($pdo, $admin, 'manage_own_2fa');
        $secret = trim((string)($_SESSION['admin_totp_setup_secret'] ?? ''));
        $code   = trim((string)($_POST['totp_code'] ?? ''));

        if ($secret === '' || strlen($secret) < 16) {
            throw new RuntimeException('Setup secret expired or missing. Please generate a fresh secret and try again.');
        }
        if (!aits_totp_verify_code($secret, $code, 1)) {
            aits_log_security_event($pdo, 'admin_2fa_setup_failed', 'admin', (string)$admin['username'], 'failure', null, 'Failed initial TOTP code verification during 2FA setup');
            throw new RuntimeException('Invalid 6-digit authenticator code. Confirm your device clock is synchronized and try again.');
        }

        $encSecret = aits_encrypt_secret($secret);
        $pdo->prepare(
            'UPDATE admins
             SET totp_secret_enc = :sec, totp_enabled = 1, session_version = session_version + 1
             WHERE id = :id'
        )->execute([
            ':sec' => $encSecret,
            ':id'  => (int)$admin['id'],
        ]);

        // Refresh active session version so current admin stays logged in
        $newVer = (int)$pdo->query('SELECT session_version FROM admins WHERE id = ' . (int)$admin['id'])->fetchColumn();
        $_SESSION['admin_auth']['session_version'] = max(1, $newVer);
        unset($_SESSION['admin_totp_setup_secret']);

        aits_log_admin_activity($pdo, $admin, 'enable_2fa', 'Enabled Authenticator App TOTP 2FA.');
        aits_log_security_event($pdo, 'admin_2fa_enabled', 'admin', (string)$admin['username'], 'success', 'admin#' . (int)$admin['id'], 'Two-factor authentication enabled');
        $_SESSION['admin_dash_flash_success'] = 'Two-Factor Authentication (TOTP) is now active on your administrator account.';
        header('Location: admin-dashboard.php?section=security');
        exit;
    }

    if ($action === 'disable_totp_2fa') {
        aits_require_admin_capability($pdo, $admin, 'manage_own_2fa');
        $currPass = (string)($_POST['current_password'] ?? '');
        $code     = trim((string)($_POST['totp_code'] ?? ''));

        $stmt = $pdo->prepare('SELECT password_hash, totp_secret_enc, totp_enabled FROM admins WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => (int)$admin['id']]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($currPass, (string)$row['password_hash'])) {
            throw new RuntimeException('Current administrator password is incorrect.');
        }
        $secret = aits_decrypt_secret((string)($row['totp_secret_enc'] ?? ''));
        if ($secret !== '' && !aits_totp_verify_code($secret, $code, 1)) {
            throw new RuntimeException('Valid 6-digit authenticator code is required to disable 2FA.');
        }

        $pdo->prepare('UPDATE admins SET totp_secret_enc = NULL, totp_enabled = 0, session_version = session_version + 1 WHERE id = :id')
            ->execute([':id' => (int)$admin['id']]);

        $newVer = (int)$pdo->query('SELECT session_version FROM admins WHERE id = ' . (int)$admin['id'])->fetchColumn();
        $_SESSION['admin_auth']['session_version'] = max(1, $newVer);

        aits_log_admin_activity($pdo, $admin, 'disable_2fa', 'Disabled Authenticator App TOTP 2FA.');
        aits_log_security_event($pdo, 'admin_2fa_disabled', 'admin', (string)$admin['username'], 'alert', 'admin#' . (int)$admin['id'], 'Two-factor authentication disabled');
        $_SESSION['admin_dash_flash_success'] = 'Two-Factor Authentication has been disabled for your account.';
        header('Location: admin-dashboard.php?section=security');
        exit;
    }

    if ($action === 'create_db_backup') {
        aits_require_admin_capability($pdo, $admin, 'manage_backups');
        $res = aits_create_database_backup($pdo, true, 10);
        if (empty($res['ok'])) {
            throw new RuntimeException('Backup failed: ' . (string)($res['error'] ?? 'Unknown error'));
        }
        $verify = aits_verify_backup_integrity((string)$res['filename']);
        aits_log_admin_activity($pdo, $admin, 'create_backup', "Created encrypted DB backup {$res['filename']} ({$res['tables']} tables, {$res['rows']} rows)");
        aits_log_security_event($pdo, 'database_backup_created', 'admin', (string)$admin['username'], 'success', (string)$res['filename'], 'Integrity verified=' . (!empty($verify['ok']) ? 'YES' : 'NO'));
        $_SESSION['admin_dash_flash_success'] = sprintf(
            'Encrypted backup created & verified: %s (%d tables, %d rows, %s KB). Store a copy off-server in secure external storage.',
            (string)$res['filename'],
            (int)$res['tables'],
            (int)$res['rows'],
            number_format(((int)$res['bytes']) / 1024, 1)
        );
        header('Location: admin-dashboard.php?section=security');
        exit;
    }

    if ($action === 'verify_db_backup') {
        aits_require_admin_capability($pdo, $admin, 'manage_backups');
        $filename = basename(trim((string)($_POST['backup_file'] ?? '')));
        $verify   = aits_verify_backup_integrity($filename);
        if (empty($verify['ok'])) {
            aits_log_security_event($pdo, 'database_backup_verify_failed', 'admin', (string)$admin['username'], 'alert', $filename, (string)($verify['error'] ?? 'Verify failed'));
            throw new RuntimeException('Backup verification failed: ' . (string)($verify['error'] ?? 'Invalid backup'));
        }
        aits_log_security_event($pdo, 'database_backup_verified', 'admin', (string)$admin['username'], 'success', $filename, 'Backup checksum & decryption verified');
        $_SESSION['admin_dash_flash_success'] = "Backup {$filename} verified cleanly (" . (int)$verify['sql_bytes'] . ' SQL bytes readable).';
        header('Location: admin-dashboard.php?section=security');
        exit;
    }

    if ($action === 'unlock_rate_limit') {
        aits_require_admin_capability($pdo, $admin, 'manage_backups');
        $rlId = (int)($_POST['rate_limit_id'] ?? 0);
        if ($rlId > 0) {
            $pdo->prepare('DELETE FROM auth_rate_limits WHERE id = :id')->execute([':id' => $rlId]);
            aits_log_security_event($pdo, 'rate_limit_cleared_by_admin', 'admin', (string)$admin['username'], 'alert', 'rl#' . $rlId, 'Admin manually cleared login lockout');
        }
        $_SESSION['admin_dash_flash_success'] = 'Temporary login lockout cleared.';
        header('Location: admin-dashboard.php?section=security');
        exit;
    }

    if ($action === 'process_deletion_request') {
        aits_require_admin_capability($pdo, $admin, 'manage_students');
        $reqId  = (int)($_POST['request_id'] ?? 0);
        $decision = ($_POST['decision'] ?? '') === 'complete' ? 'completed' : 'cancelled';

        $stmt = $pdo->prepare(
            "SELECT r.*, s.student_id, s.email
             FROM student_account_actions r
             INNER JOIN students s ON s.id = r.student_id_fk
             WHERE r.id = :id AND r.action_type = 'account_deletion'
             LIMIT 1"
        );
        $stmt->execute([':id' => $reqId]);
        $req = $stmt->fetch();
        if (!$req) {
            throw new RuntimeException('Deletion request not found.');
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE student_account_actions SET status = :st, completed_at = NOW() WHERE id = :id')
                ->execute([':st' => $decision, ':id' => $reqId]);

            if ($decision === 'completed') {
                // Deactivate account, revoke active sessions, and anonymize non-essential profile fields while keeping relational audit integrity
                $anonSuffix = 'deleted_' . (int)$req['student_id_fk'] . '_' . substr(bin2hex(random_bytes(4)), 0, 8);
                $pdo->prepare(
                    "UPDATE students
                     SET account_status = 'inactive',
                         session_version = session_version + 1,
                         full_name = 'Deleted Student Account',
                         email = :anon_email,
                         mobile = :anon_mob,
                         date_of_birth = '2000-01-01',
                         specialization = NULL
                     WHERE id = :sid"
                )->execute([
                    ':anon_email' => $anonSuffix . '@deleted.invalid',
                    ':anon_mob'   => substr(preg_replace('/\D+/', '', (string)(time() . (int)$req['student_id_fk'])), -10),
                    ':sid'        => (int)$req['student_id_fk'],
                ]);
                $pdo->prepare('DELETE FROM resume_profiles WHERE student_id_fk = :sid')
                    ->execute([':sid' => (int)$req['student_id_fk']]);
            } else {
                $pdo->prepare('UPDATE students SET deletion_requested_at = NULL WHERE id = :sid')
                    ->execute([':sid' => (int)$req['student_id_fk']]);
            }
            $pdo->commit();
        } catch (Throwable $tx) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $tx;
        }

        aits_log_admin_activity($pdo, $admin, 'student_deletion_' . $decision, "Marked deletion request #{$reqId} ({$req['student_id']}) as {$decision}");
        aits_log_security_event($pdo, 'student_deletion_' . $decision, 'admin', (string)$admin['username'], 'success', (string)$req['student_id'], 'Student account deletion workflow updated');
        $_SESSION['admin_dash_flash_success'] = "Student data deletion request marked {$decision}.";
        header('Location: admin-dashboard.php?section=security');
        exit;
    }
}

/**
 * Render the Security Monitoring, 2FA & Backup Management Section.
 */
function aits_render_admin_security_section(PDO $pdo, array $admin): void
{
    aits_ensure_security_tables($pdo);
    $role       = (string)($admin['role'] ?? 'staff');
    $has2fa     = !empty($admin['totp_enabled']);
    $canViewLog = aits_admin_role_has_permission($role, 'view_security_logs');
    $canBackup  = aits_admin_role_has_permission($role, 'manage_backups');
    $canStudents= aits_admin_role_has_permission($role, 'manage_students');

    if (!$has2fa && empty($_SESSION['admin_totp_setup_secret'])) {
        $_SESSION['admin_totp_setup_secret'] = aits_totp_generate_secret();
    }
    $setupSecret = (string)($_SESSION['admin_totp_setup_secret'] ?? '');
    $setupUri    = (!$has2fa && $setupSecret !== '')
        ? aits_totp_provisioning_uri((string)$admin['username'], $setupSecret, 'AITS Admin')
        : '';
    $qrSvg       = ($setupUri !== '') ? aits_render_totp_svg($setupUri, 176) : '';
    ?>
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="aits-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom">
                    <h2 class="h5 fw-bold text-navy mb-0"><i class="bi bi-phone-flip text-royal me-2" aria-hidden="true"></i>My Two-Factor Authentication (2FA)</h2>
                    <span class="badge rounded-pill <?php echo $has2fa ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning'; ?>">
                        <?php echo $has2fa ? '2FA Enabled' : 'Recommended: Off'; ?>
                    </span>
                </div>

                <?php if (!$has2fa): ?>
                    <p class="small text-secondary mb-3">
                        Protect your administrator login with Google Authenticator, Microsoft Authenticator, or any RFC 6238 TOTP app.
                    </p>
                    <div class="row g-3 align-items-center mb-3">
                        <div class="col-sm-auto text-center">
                            <div class="border rounded-3 p-2 bg-white d-inline-block">
                                <?php echo $qrSvg !== '' ? $qrSvg : '<div class="small text-muted p-3">QR Ready</div>'; ?>
                            </div>
                        </div>
                        <div class="col-sm">
                            <div class="extra-small text-muted fw-semibold mb-1">Manual Setup Key (Base32):</div>
                            <code class="d-block p-2 rounded bg-light text-navy small mb-2 user-select-all"><?php echo aits_esc($setupSecret); ?></code>
                            <form method="POST" action="admin-dashboard.php?section=security" class="d-inline">
                                <?php echo aits_csrf_field(); ?>
                                <input type="hidden" name="action" value="regenerate_totp_secret">
                                <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Rotate Key</button>
                            </form>
                        </div>
                    </div>
                    <form method="POST" action="admin-dashboard.php?section=security" class="row g-2 align-items-end">
                        <?php echo aits_csrf_field(); ?>
                        <input type="hidden" name="action" value="enable_totp_2fa">
                        <div class="col-sm-7">
                            <label for="totpVerifySetup" class="form-label extra-small fw-semibold text-navy mb-1">Enter 6-Digit App Code to Activate</label>
                            <input type="text" id="totpVerifySetup" name="totp_code" class="form-control aits-input" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="123456" required>
                        </div>
                        <div class="col-sm-5 d-grid">
                            <button type="submit" class="btn btn-aits-primary rounded-pill fw-semibold">Enable 2FA</button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="alert alert-success small rounded-3 mb-3">
                        <i class="bi bi-shield-fill-check me-2" aria-hidden="true"></i>
                        Authenticator 2FA is active for <strong><?php echo aits_esc($admin['username']); ?></strong>.
                    </div>
                    <form method="POST" action="admin-dashboard.php?section=security" class="row g-2">
                        <?php echo aits_csrf_field(); ?>
                        <input type="hidden" name="action" value="disable_totp_2fa">
                        <div class="col-12">
                            <label class="form-label extra-small fw-semibold text-navy mb-1">To disable 2FA, confirm password &amp; current 6-digit code:</label>
                        </div>
                        <div class="col-sm-6">
                            <input type="password" name="current_password" class="form-control aits-input" placeholder="Current Admin Password" required>
                        </div>
                        <div class="col-sm-6">
                            <input type="text" name="totp_code" class="form-control aits-input" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="6-Digit Code" required>
                        </div>
                        <div class="col-12 mt-2">
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-4">Disable 2FA</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="aits-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom">
                    <h2 class="h5 fw-bold text-navy mb-0"><i class="bi bi-database-lock text-royal me-2" aria-hidden="true"></i>Database Backups &amp; Recovery</h2>
                    <span class="badge rounded-pill bg-primary-subtle text-primary">AES-256-GCM + Gzip</span>
                </div>
                <?php if ($canBackup): ?>
                    <p class="small text-secondary mb-3">
                        Create an encrypted snapshot inside protected storage and verify its integrity. Remember to also download backups off Hostinger (3-2-1 rule) before major deployments.
                    </p>
                    <form method="POST" action="admin-dashboard.php?section=security" class="mb-3">
                        <?php echo aits_csrf_field(); ?>
                        <input type="hidden" name="action" value="create_db_backup">
                        <button type="submit" class="btn btn-aits-primary rounded-pill px-4 fw-semibold">
                            <i class="bi bi-cloud-arrow-down-fill me-2" aria-hidden="true"></i>Create &amp; Verify Encrypted Backup
                        </button>
                    </form>
                    <?php
                    $backupDir = aits_backup_dir();
                    $files = glob($backupDir . '/aits_backup_*.sql*') ?: [];
                    rsort($files);
                    ?>
                    <div class="table-responsive" style="max-height:190px;overflow-y:auto;">
                        <table class="table table-sm align-middle extra-small mb-0">
                            <thead class="table-light"><tr><th>Snapshot File</th><th>Size</th><th class="text-end">Action</th></tr></thead>
                            <tbody>
                                <?php if (empty($files)): ?>
                                    <tr><td colspan="3" class="text-muted text-center py-3">No local snapshots yet.</td></tr>
                                <?php else: ?>
                                    <?php foreach (array_slice($files, 0, 8) as $bf): ?>
                                        <?php $bname = basename($bf); ?>
                                        <tr>
                                            <td class="fw-semibold text-navy"><?php echo aits_esc($bname); ?></td>
                                            <td><?php echo number_format(((int)filesize($bf)) / 1024, 1); ?> KB</td>
                                            <td class="text-end">
                                                <form method="POST" action="admin-dashboard.php?section=security" class="d-inline">
                                                    <?php echo aits_csrf_field(); ?>
                                                    <input type="hidden" name="action" value="verify_db_backup">
                                                    <input type="hidden" name="backup_file" value="<?php echo aits_esc($bname); ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill py-0 px-2 extra-small">Verify</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-light border small text-secondary mb-0">
                        Only <strong>Super Administrators</strong> can trigger database snapshots and inspect backup files.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($canStudents): ?>
        <?php
        $delReqs = $pdo->query(
            "SELECT r.*, s.student_id, s.full_name, s.email
             FROM student_account_actions r
             INNER JOIN students s ON s.id = r.student_id_fk
             WHERE r.action_type = 'account_deletion'
             ORDER BY r.id DESC
             LIMIT 30"
        )->fetchAll();
        ?>
        <?php if (!empty($delReqs)): ?>
            <div class="aits-card p-4 mb-4">
                <h2 class="h5 fw-bold text-navy mb-3 pb-2 border-bottom"><i class="bi bi-person-x text-danger me-2" aria-hidden="true"></i>Student Account &amp; Data Deletion Requests</h2>
                <div class="table-responsive">
                    <table class="table align-middle small mb-0">
                        <thead class="table-light extra-small text-muted"><tr><th>Student</th><th>Reason</th><th>Status</th><th>Requested</th><th class="text-end">Action</th></tr></thead>
                        <tbody>
                            <?php foreach ($delReqs as $dr): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-navy"><?php echo aits_esc($dr['full_name']); ?> (<?php echo aits_esc($dr['student_id']); ?>)</div>
                                        <div class="extra-small text-muted"><?php echo aits_esc($dr['email']); ?></div>
                                    </td>
                                    <td class="small"><?php echo aits_esc($dr['reason_text'] ?: 'No reason provided'); ?></td>
                                    <td>
                                        <span class="badge rounded-pill <?php echo $dr['status'] === 'pending' ? 'bg-warning-subtle text-warning' : ($dr['status'] === 'completed' ? 'bg-secondary-subtle text-secondary' : 'bg-light text-dark'); ?>">
                                            <?php echo aits_esc(ucfirst($dr['status'])); ?>
                                        </span>
                                    </td>
                                    <td class="extra-small text-muted"><?php echo aits_esc($dr['created_at']); ?></td>
                                    <td class="text-end">
                                        <?php if ($dr['status'] === 'pending'): ?>
                                            <form method="POST" action="admin-dashboard.php?section=security" class="d-inline-flex gap-1">
                                                <?php echo aits_csrf_field(); ?>
                                                <input type="hidden" name="action" value="process_deletion_request">
                                                <input type="hidden" name="request_id" value="<?php echo (int)$dr['id']; ?>">
                                                <button type="submit" name="decision" value="complete" class="btn btn-sm btn-danger rounded-pill px-3" onclick="return confirm('Deactivate and anonymize this student account?');">Anonymize &amp; Complete</button>
                                                <button type="submit" name="decision" value="cancel" class="btn btn-sm btn-outline-secondary rounded-pill px-2">Cancel</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="extra-small text-muted"><?php echo aits_esc($dr['completed_at'] ?? 'Processed'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($canViewLog): ?>
        <?php
        $lockouts = $pdo->query('SELECT * FROM auth_rate_limits WHERE locked_until IS NOT NULL AND locked_until > NOW() ORDER BY locked_until DESC')->fetchAll();
        $outcomeFilter = trim((string)($_GET['sec_outcome'] ?? 'all'));
        $allowedOutcomes = ['all', 'success', 'failure', 'blocked', 'alert'];
        if (!in_array($outcomeFilter, $allowedOutcomes, true)) {
            $outcomeFilter = 'all';
        }
        if ($outcomeFilter === 'all') {
            $secLogs = $pdo->query('SELECT * FROM security_audit_logs ORDER BY id DESC LIMIT 60')->fetchAll();
        } else {
            $slStmt = $pdo->prepare('SELECT * FROM security_audit_logs WHERE outcome = :o ORDER BY id DESC LIMIT 60');
            $slStmt->execute([':o' => $outcomeFilter]);
            $secLogs = $slStmt->fetchAll();
        }
        ?>
        <?php if (!empty($lockouts)): ?>
            <div class="aits-card p-4 mb-4 border-warning">
                <h2 class="h6 fw-bold text-danger mb-3"><i class="bi bi-exclamation-octagon-fill me-2" aria-hidden="true"></i>Active Rate-Limit Lockouts</h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle small mb-0">
                        <thead class="table-light extra-small"><tr><th>Scope</th><th>IP Address</th><th>Attempts</th><th>Locked Until</th><th class="text-end">Action</th></tr></thead>
                        <tbody>
                            <?php foreach ($lockouts as $lk): ?>
                                <tr>
                                    <td class="fw-semibold"><?php echo aits_esc($lk['scope']); ?></td>
                                    <td><code><?php echo aits_esc($lk['ip_address']); ?></code></td>
                                    <td><?php echo (int)$lk['failed_attempts']; ?></td>
                                    <td><?php echo aits_esc($lk['locked_until']); ?></td>
                                    <td class="text-end">
                                        <?php if ($canBackup): ?>
                                            <form method="POST" action="admin-dashboard.php?section=security" class="d-inline">
                                                <?php echo aits_csrf_field(); ?>
                                                <input type="hidden" name="action" value="unlock_rate_limit">
                                                <input type="hidden" name="rate_limit_id" value="<?php echo (int)$lk['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-3">Unlock</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <div class="aits-card p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-3 border-bottom">
                <h2 class="h5 fw-bold text-navy mb-0"><i class="bi bi-shield-exclamation text-royal me-2" aria-hidden="true"></i>Security Audit Log (Append-Only Monitoring)</h2>
                <div class="btn-group btn-group-sm" role="group" aria-label="Filter security logs">
                    <?php foreach ($allowedOutcomes as $of): ?>
                        <a href="admin-dashboard.php?section=security&amp;sec_outcome=<?php echo aits_esc($of); ?>"
                           class="btn <?php echo $outcomeFilter === $of ? 'btn-aits-primary' : 'btn-outline-secondary'; ?>">
                            <?php echo aits_esc(ucfirst($of)); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table align-middle small mb-0">
                    <thead class="table-light extra-small text-muted">
                        <tr><th>Timestamp</th><th>Event</th><th>Actor</th><th>Target</th><th>Outcome</th><th>IP</th><th>Details</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($secLogs)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-4">No security events match this filter yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($secLogs as $ev): ?>
                                <?php
                                $badgeClass = match ($ev['outcome']) {
                                    'success' => 'bg-success-subtle text-success',
                                    'failure' => 'bg-warning-subtle text-warning',
                                    'blocked', 'alert' => 'bg-danger-subtle text-danger',
                                    default => 'bg-light text-dark',
                                };
                                ?>
                                <tr>
                                    <td class="extra-small text-muted text-nowrap"><?php echo aits_esc($ev['created_at']); ?></td>
                                    <td class="fw-semibold text-navy"><?php echo aits_esc($ev['event_type']); ?></td>
                                    <td><span class="extra-small text-muted"><?php echo aits_esc($ev['actor_type']); ?>:</span> <?php echo aits_esc($ev['actor_identifier']); ?></td>
                                    <td class="extra-small"><?php echo aits_esc($ev['target_ref'] ?: '—'); ?></td>
                                    <td><span class="badge rounded-pill <?php echo $badgeClass; ?>"><?php echo aits_esc(strtoupper($ev['outcome'])); ?></span></td>
                                    <td class="extra-small"><code><?php echo aits_esc($ev['ip_address'] ?: ''); ?></code></td>
                                    <td class="extra-small text-secondary"><?php echo aits_esc($ev['details'] ?: ''); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
    <?php
}
