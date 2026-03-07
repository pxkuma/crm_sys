<?php
/**
 * Get Pending Leads Inbox
 * Returns all pending form submissions from the landing page.
 * Requires CRM session authentication.
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $status = $_GET['status'] ?? 'pending';
    $allowed = ['pending', 'approved', 'dismissed', 'all'];
    if (!in_array($status, $allowed, true)) {
        $status = 'pending';
    }

    if ($status === 'all') {
        $stmt = $pdo->query("
            SELECT id, name, email, whatsapp, subject, indexing, message,
                   source_ip, status, submitted_at, processed_at, customer_id
            FROM pending_leads
            ORDER BY submitted_at DESC
            LIMIT 200
        ");
    } else {
        $stmt = $pdo->prepare("
            SELECT id, name, email, whatsapp, subject, indexing, message,
                   source_ip, status, submitted_at, processed_at, customer_id
            FROM pending_leads
            WHERE status = ?
            ORDER BY submitted_at DESC
            LIMIT 200
        ");
        $stmt->execute([$status]);
    }

    $leads = $stmt->fetchAll();

    // Count of unreviewed (pending) leads
    $countStmt = $pdo->query("SELECT COUNT(*) FROM pending_leads WHERE status = 'pending'");
    $pendingCount = (int)$countStmt->fetchColumn();

    echo json_encode([
        'success'       => true,
        'leads'         => $leads,
        'pending_count' => $pendingCount,
    ]);
} catch (PDOException $e) {
    error_log('[get_pending_leads_inbox] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
