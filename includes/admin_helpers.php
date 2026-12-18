<?php
/**
 * AITS – Atharva IT Services
 * Shared Admin CMS, Audit Log & Seed Helpers
 */

require_once __DIR__ . '/auth.php';

/**
 * Record an audited administrator action in `admin_activity_logs`.
 */
function aits_log_admin_activity(PDO $pdo, array $admin, string $actionType, string $description): void
{
    if (!aits_table_exists($pdo, 'admin_activity_logs')) {
        return;
    }
    $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    $stmt = $pdo->prepare(
        'INSERT INTO admin_activity_logs (admin_id_fk, admin_username, action_type, description, ip_address)
         VALUES (:aid, :user, :act, :desc, :ip)'
    );
    $stmt->execute([
        ':aid'  => (int)($admin['id'] ?? 0) ?: null,
        ':user' => (string)($admin['username'] ?? 'admin'),
        ':act'  => mb_substr($actionType, 0, 80),
        ':desc' => mb_substr($description, 0, 255),
        ':ip'   => $ip !== '' ? $ip : null,
    ]);

    aits_log_security_event(
        $pdo,
        'admin_' . $actionType,
        'admin',
        (string)($admin['username'] ?? 'admin'),
        'success',
        null,
        $description
    );
}

/**
 * Upsert key-value site settings cleanly.
 */
function aits_save_site_settings(PDO $pdo, array $pairs): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO site_settings (setting_key, setting_value)
         VALUES (:k, :v)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    foreach ($pairs as $key => $val) {
        $stmt->execute([
            ':k' => (string)$key,
            ':v' => (string)$val,
        ]);
    }
}

/**
 * Seed default programs, training modules, and FAQs into CMS tables if empty.
 */
function aits_sync_default_cms_data(PDO $pdo, array $config): array
{
    $seeded = ['programs' => 0, 'training' => 0, 'faqs' => 0];

    if (aits_table_exists($pdo, 'internship_programs')) {
        $count = (int)$pdo->query('SELECT COUNT(*) FROM internship_programs')->fetchColumn();
        if ($count === 0) {
            $ins = $pdo->prepare(
                'INSERT INTO internship_programs (
                    slug, title, icon, program_type, learning_mode, duration_text,
                    short_desc, detailed_desc, skills_json, technologies_json,
                    suitable_background, is_featured, is_active, sort_order
                 ) VALUES (
                    :slug, :title, :icon, :type, :mode, :dur,
                    :sdesc, :ddesc, :skills, :techs, :bg, :feat, 1, :sort
                 )'
            );
            $order = 10;
            foreach ($config['internships'] as $p) {
                $ins->execute([
                    ':slug'   => $p['id'],
                    ':title'  => $p['title'],
                    ':icon'   => $p['icon'],
                    ':type'   => $p['type'] ?? '',
                    ':mode'   => $p['mode'] ?? '',
                    ':dur'    => $p['duration'] ?? '',
                    ':sdesc'  => $p['short_desc'],
                    ':ddesc'  => $p['detailed_desc'] ?? $p['short_desc'],
                    ':skills' => json_encode($p['skills'] ?? [], JSON_UNESCAPED_UNICODE),
                    ':techs'  => json_encode($p['technologies'] ?? [], JSON_UNESCAPED_UNICODE),
                    ':bg'     => $p['background'] ?? '',
                    ':feat'   => !empty($p['featured']) ? 1 : 0,
                    ':sort'   => $order,
                ]);
                $order += 10;
                $seeded['programs']++;
            }
        }
    }

    if (aits_table_exists($pdo, 'training_modules')) {
        $count = (int)$pdo->query('SELECT COUNT(*) FROM training_modules')->fetchColumn();
        if ($count === 0) {
            $ins = $pdo->prepare(
                'INSERT INTO training_modules (title, icon, description, modules_json, is_active, sort_order)
                 VALUES (:title, :icon, :desc, :mods, 1, :sort)'
            );
            $order = 10;
            foreach ($config['training_skills'] as $t) {
                $ins->execute([
                    ':title' => $t['title'],
                    ':icon'  => $t['icon'],
                    ':desc'  => $t['desc'],
                    ':mods'  => json_encode($t['modules'] ?? [], JSON_UNESCAPED_UNICODE),
                    ':sort'  => $order,
                ]);
                $order += 10;
                $seeded['training']++;
            }
        }
    }

    if (aits_table_exists($pdo, 'site_faqs')) {
        $count = (int)$pdo->query('SELECT COUNT(*) FROM site_faqs')->fetchColumn();
        if ($count === 0) {
            $ins = $pdo->prepare(
                'INSERT INTO site_faqs (question, answer, is_active, sort_order)
                 VALUES (:q, :a, 1, :sort)'
            );
            $order = 10;
            foreach ($config['internship_faqs'] as $f) {
                $ins->execute([
                    ':q'    => $f['q'],
                    ':a'    => $f['a'],
                    ':sort' => $order,
                ]);
                $order += 10;
                $seeded['faqs']++;
            }
        }
    }

    return $seeded;
}

/**
 * Parse comma- or newline-separated input into clean non-empty string array.
 */
function aits_parse_csv_lines(string $raw): array
{
    $parts = preg_split('/[\r\n,]+/', $raw) ?: [];
    $clean = [];
    foreach ($parts as $p) {
        $t = trim($p);
        if ($t !== '') {
            $clean[] = $t;
        }
    }
    return array_values(array_unique($clean));
}

/**
 * Format singular/plural request badge text cleanly (e.g. "1 Request", "2 Requests").
 */
function aits_format_request_count_label(int $count): string
{
    return $count . ' ' . ($count === 1 ? 'Request' : 'Requests');
}

/**
 * Count incoming pending requests across Applications, Hosting, Digital Services, and Contact Inquiries.
 */
function aits_get_admin_request_counts(?PDO $pdo): array
{
    $counts = [
        'applications'     => 0,
        'hosting'          => 0,
        'digital_services' => 0,
        'inquiries'        => 0,
        'total'            => 0,
    ];

    if ($pdo === null) {
        return $counts;
    }

    try {
        if (aits_table_exists($pdo, 'student_applications')) {
            $counts['applications'] = (int)$pdo->query(
                "SELECT COUNT(*) FROM student_applications WHERE status IN ('pending', 'under_review')"
            )->fetchColumn();
        }
        if (aits_table_exists($pdo, 'hosting_enquiries')) {
            $counts['hosting'] = (int)$pdo->query(
                "SELECT COUNT(*) FROM hosting_enquiries WHERE status = 'pending'"
            )->fetchColumn();
        }
        if (aits_table_exists($pdo, 'digital_service_orders')) {
            $counts['digital_services'] = (int)$pdo->query(
                "SELECT COUNT(*) FROM digital_service_orders WHERE status = 'pending'"
            )->fetchColumn();
        }
        if (aits_table_exists($pdo, 'contact_inquiries')) {
            $counts['inquiries'] = (int)$pdo->query(
                "SELECT COUNT(*) FROM contact_inquiries WHERE status = 'new'"
            )->fetchColumn();
        }
    } catch (Throwable $e) {
        error_log('AITS Admin Request Counts Warning: ' . $e->getMessage());
    }

    $counts['total'] = $counts['applications'] + $counts['hosting'] + $counts['digital_services'] + $counts['inquiries'];
    return $counts;
}
