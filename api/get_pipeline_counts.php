<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

try {
    $stmt = $pdo->prepare("
        SELECT 
            lead_status,
            COUNT(*) as count
        FROM customers 
        GROUP BY lead_status
        ORDER BY 
            CASE lead_status
                WHEN 'New Lead' THEN 1
                WHEN 'Qualified' THEN 2
                WHEN 'Hot Lead' THEN 3
                WHEN 'Pressure Sell' THEN 4
                WHEN 'Cold Lead' THEN 5
                WHEN 'Converted' THEN 6
                WHEN 'Lost' THEN 7
            END
    ");
    
    $stmt->execute();
    $results = $stmt->fetchAll();
    
    // Initialize all statuses with 0 count
    $pipelineCounts = [
        'New Lead'      => 0,
        'Qualified'     => 0,
        'Hot Lead'      => 0,
        'Pressure Sell' => 0,
        'Cold Lead'     => 0,
        'Converted'     => 0,
        'Lost'          => 0
    ];
    
    // Update with actual counts
    foreach ($results as $row) {
        $pipelineCounts[$row['lead_status']] = (int)$row['count'];
    }
    
    echo json_encode(['success' => true, 'counts' => $pipelineCounts]);
    
} catch (Exception $e) {
    error_log("Error fetching pipeline counts: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while fetching pipeline counts.']);
}
?>
