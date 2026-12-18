<?php
/**
 * AITS – Atharva IT Services
 * Protected Admin Download Endpoint for Digital Service Order Attachments
 */

require_once __DIR__ . '/includes/digital_services_helpers.php';

$admin = aits_require_admin_auth();
$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if ($orderId <= 0) {
    http_response_code(400);
    exit('Invalid order reference.');
}

try {
    $pdo = aits_get_pdo();
    aits_require_admin_capability($pdo, $admin, 'manage_digital_orders');
    if (!aits_table_exists($pdo, 'digital_service_orders')) {
        http_response_code(404);
        exit('Digital service orders table is not initialized.');
    }

    $stmt = $pdo->prepare(
        'SELECT order_code, attachment_path, attachment_original_name
         FROM digital_service_orders
         WHERE id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $orderId]);
    $row = $stmt->fetch();

    if (!$row || empty($row['attachment_path'])) {
        http_response_code(404);
        exit('No attachment found for this order.');
    }

    $abs = aits_resolve_safe_digital_attachment((string)$row['attachment_path']);
    if ($abs === null) {
        http_response_code(404);
        exit('Attachment file missing on server.');
    }

    $downloadName = preg_replace('/[^A-Za-z0-9._\-]/', '_', (string)($row['attachment_original_name'] ?: basename($abs)));
    if ($downloadName === '') {
        $downloadName = 'order_attachment';
    }

    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $downloadName . '"');
    header('Content-Length: ' . filesize($abs));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store, max-age=0');

    readfile($abs);
    exit;
} catch (Throwable $e) {
    error_log('AITS Digital Order Attachment Download Error: ' . $e->getMessage());
    http_response_code(500);
    exit('Unable to download attachment right now.');
}
