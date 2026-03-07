<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

try {
    $stmt = $pdo->prepare("
        SELECT 
            c.customer_id, 
            c.first_name, 
            c.last_name,
            c.phone, 
            c.status,
            c.lead_status,
            p.project_name
        FROM customers c
        LEFT JOIN (
            SELECT customer_id, project_name, ROW_NUMBER() OVER(PARTITION BY customer_id ORDER BY created_date DESC) as rn
            FROM projects
        ) p ON c.customer_id = p.customer_id AND p.rn = 1
        ORDER BY c.updated_date DESC
    ");
    
    $stmt->execute();
    $customers = $stmt->fetchAll();

    echo json_encode(['success' => true, 'customers' => $customers]);

} catch (Exception $e) {
    error_log("Error fetching pipeline data: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while fetching pipeline data.']);
}
?>