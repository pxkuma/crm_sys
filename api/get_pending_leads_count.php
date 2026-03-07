<?php
/**
 * Get Pending Leads Count (for navigation badge)
 * Requires CRM session authentication.
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM pending_leads WHERE status = 'pending'");
    echo json_encode(['success' => true, 'count' => (int)$stmt->fetchColumn()]);
} catch (PDOException $e) {
    error_log('[get_pending_leads_count] ' . $e->getMessage());
    echo json_encode(['success' => true, 'count' => 0]);
}
