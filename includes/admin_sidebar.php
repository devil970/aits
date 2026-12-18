<?php
/**
 * Shared Unified Admin Navigation Sidebar
 * Used by both admin-dashboard.php and admin-email.php.
 */

require_once __DIR__ . '/admin_helpers.php';

$adminNavCurrent = $adminNavCurrent ?? 'overview';
if (!isset($adminRequestCounts) || !is_array($adminRequestCounts)) {
    $adminRequestCounts = aits_get_admin_request_counts((isset($pdo) && $pdo instanceof PDO) ? $pdo : null);
}

$adminSidebarItems = [
    ['key' => 'overview',         'label' => 'Dashboard Overview',    'icon' => 'bi-speedometer2',      'href' => 'admin-dashboard.php?section=overview'],
    ['key' => 'site',             'label' => 'Website Content & CMS', 'icon' => 'bi-sliders2',          'href' => 'admin-dashboard.php?section=site'],
    ['key' => 'programs',         'label' => 'Internship Programs',   'icon' => 'bi-grid-1x2',          'href' => 'admin-dashboard.php?section=programs'],
    ['key' => 'training',         'label' => 'Training & FAQs',       'icon' => 'bi-book',              'href' => 'admin-dashboard.php?section=training'],
    ['key' => 'students',         'label' => 'Students Directory',    'icon' => 'bi-people',            'href' => 'admin-dashboard.php?section=students'],
    ['key' => 'applications',     'label' => 'Applications & Tasks',  'icon' => 'bi-clipboard-check',   'href' => 'admin-dashboard.php?section=applications',     'count_key' => 'applications'],
    ['key' => 'documents',        'label' => 'Offer Letters & Certs', 'icon' => 'bi-award',             'href' => 'admin-dashboard.php?section=documents'],
    ['key' => 'hosting',          'label' => 'Hosting Management',    'icon' => 'bi-hdd-network',       'href' => 'admin-dashboard.php?section=hosting',          'count_key' => 'hosting'],
    ['key' => 'digital_services', 'label' => 'Digital Services Mgmt', 'icon' => 'bi-cpu',               'href' => 'admin-dashboard.php?section=digital_services', 'count_key' => 'digital_services'],
    ['key' => 'inquiries',        'label' => 'Contact Inquiries',     'icon' => 'bi-chat-left-text',    'href' => 'admin-dashboard.php?section=inquiries',        'count_key' => 'inquiries'],
    ['key' => 'email_smtp',       'label' => 'Email, API & SMTP',     'icon' => 'bi-envelope-at',       'href' => 'admin-email.php?tab=smtp'],
    ['key' => 'email_logs',       'label' => 'Email Logs & Queue',    'icon' => 'bi-journal-text',      'href' => 'admin-email.php?tab=logs'],
    ['key' => 'announcements',    'label' => 'Announcements',         'icon' => 'bi-megaphone',         'href' => 'admin-email.php?tab=announcements'],
    ['key' => 'templates',        'label' => 'Email Templates',       'icon' => 'bi-envelope-paper',    'href' => 'admin-email.php?tab=templates'],
    ['key' => 'admins',           'label' => 'Admins & Audit Log',    'icon' => 'bi-people-fill',       'href' => 'admin-dashboard.php?section=admins'],
    ['key' => 'security',         'label' => 'Security, 2FA & Backups','icon' => 'bi-shield-lock',      'href' => 'admin-dashboard.php?section=security'],
];
?>
<aside class="aits-card p-3">
    <div class="px-2 pt-1 pb-2 mb-2 border-bottom d-flex align-items-center justify-content-between gap-2">
        <span class="extra-small fw-bold text-uppercase text-muted tracking-wider">Control Center</span>
        <?php if ((int)$adminRequestCounts['total'] > 0): ?>
            <span class="badge rounded-pill text-bg-danger extra-small">
                <?php echo aits_esc(aits_format_request_count_label((int)$adminRequestCounts['total'])); ?>
            </span>
        <?php else: ?>
            <span class="badge rounded-pill bg-primary-subtle text-primary extra-small">Admin</span>
        <?php endif; ?>
    </div>
    <nav class="nav flex-column aits-dash-nav gap-1" aria-label="Admin Navigation">
        <?php foreach ($adminSidebarItems as $item): ?>
            <?php
            $itemCountKey = $item['count_key'] ?? '';
            $itemCountVal = ($itemCountKey !== '' && isset($adminRequestCounts[$itemCountKey])) ? (int)$adminRequestCounts[$itemCountKey] : 0;
            $isItemActive = ($adminNavCurrent === $item['key']);
            ?>
            <a href="<?php echo aits_esc($item['href']); ?>"
               class="nav-link d-flex align-items-center justify-content-between gap-2 <?php echo $isItemActive ? 'active' : ''; ?>">
                <span class="d-flex align-items-center gap-2">
                    <i class="bi <?php echo aits_esc($item['icon']); ?>" aria-hidden="true"></i>
                    <span><?php echo aits_esc($item['label']); ?></span>
                </span>
                <?php if ($itemCountVal > 0): ?>
                    <span class="badge rounded-pill <?php echo $isItemActive ? 'bg-white text-danger' : 'text-bg-danger'; ?> extra-small">
                        <?php echo $itemCountVal; ?>
                    </span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="mt-3 pt-3 border-top px-2 d-grid gap-2">
        <a href="index.php" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-aits-outline rounded-pill fw-semibold">
            <i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>View Live Site
        </a>
        <form method="POST" action="admin-logout.php" class="d-grid">
            <?php echo aits_csrf_field(); ?>
            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill fw-semibold">
                <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Admin Logout
            </button>
        </form>
    </div>
</aside>
