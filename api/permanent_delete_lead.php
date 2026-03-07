<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Only POST method allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$customer_id = sanitizeInput($input['customer_id'] ?? '');

if (empty($customer_id)) {
    echo json_encode(['success' => false, 'message' => 'Customer ID is required']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Delete follow-ups first (foreign key constraint)
    $stmt = $pdo->prepare("DELETE FROM follow_ups WHERE customer_id = ?");
    $stmt->execute([$customer_id]);
    
    // Delete projects
    $stmt = $pdo->prepare("DELETE FROM projects WHERE customer_id = ?");
    $stmt->execute([$customer_id]);
    
    // Delete customer
    $stmt = $pdo->prepare("DELETE FROM customers WHERE customer_id = ?");
    $stmt->execute([$customer_id]);
    
    if ($stmt->rowCount() > 0) {
        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Lead permanently deleted']);
    } else {
        $pdo->rollback();
        echo json_encode(['success' => false, 'message' => 'Lead not found']);
    }

} catch (Exception $e) {
    $pdo->rollback();
    error_log("Error permanently deleting lead: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while deleting the lead.']);
}
?>
