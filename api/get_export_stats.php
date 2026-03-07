<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/config.php';

try {
    // Get total customers count
    $stmt = $pdo->query("SELECT COUNT(*) as total_customers FROM customers");
    $total_customers = $stmt->fetch()['total_customers'];
    
    // Get total projects count
    $stmt = $pdo->query("SELECT COUNT(*) as total_projects FROM projects");
    $total_projects = $stmt->fetch()['total_projects'];
    
    // Get customers by lead status
    $stmt = $pdo->query("SELECT lead_status, COUNT(*) as count FROM customers GROUP BY lead_status");
    $lead_status_counts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Get customers by priority
    $stmt = $pdo->query("SELECT p.priority_level, COUNT(*) as count FROM customers c LEFT JOIN projects p ON c.customer_id = p.customer_id GROUP BY p.priority_level");
    $priority_counts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Get recent activity (last 30 days)
    $stmt = $pdo->query("SELECT COUNT(*) as recent_customers FROM customers WHERE created_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $recent_customers = $stmt->fetch()['recent_customers'];
    
    echo json_encode([
        'success' => true,
        'stats' => [
            'total_customers' => (int)$total_customers,
            'total_projects' => (int)$total_projects,
            'recent_customers' => (int)$recent_customers,
            'lead_status_counts' => $lead_status_counts,
            'priority_counts' => $priority_counts
        ]
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    error_log("Export stats error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error fetching statistics'], JSON_UNESCAPED_UNICODE);
}
