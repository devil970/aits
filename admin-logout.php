<?php
require_once __DIR__ . '/includes/auth.php';
aits_start_session();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && aits_verify_csrf($_POST['csrf_token'] ?? null)) {
    aits_logout_admin_session();
    header('Location: admin-login.php');
    exit;
}

if (!aits_is_admin_logged_in()) {
    header('Location: admin-login.php');
    exit;
}

header('Location: admin-dashboard.php');
exit;
