<?php
/**
 * Dismiss Pending Lead (soft-delete – keeps record with status=dismissed)
 * Requires CRM session authentication.
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid lead ID']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        UPDATE pending_leads
        SET status = 'dismissed', processed_at = NOW()
        WHERE id = ? AND status = 'pending'
    ");
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        echo json_encode(['success' => false, 'message' => 'Lead not found or already processed']);
        exit;
    }

    echo json_encode(['success' => true, 'message' => 'Lead dismissed']);
} catch (PDOException $e) {
    error_log('[dismiss_pending_lead] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
