<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

try {
    // Get count of trashed leads
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_trashed FROM customers WHERE is_trashed = '1'");
    $stmt->execute();
    $trashed_result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get total count of all customers
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_customers FROM customers");
    $stmt->execute();
    $total_result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'stats' => [
            'total_trashed' => (int)$trashed_result['total_trashed'],
            'total_customers' => (int)$total_result['total_customers']
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Error getting trash stats: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while getting trash statistics.',
        'stats' => [
            'total_trashed' => 0,
            'total_customers' => 0
        ]
    ]);
}
?>
