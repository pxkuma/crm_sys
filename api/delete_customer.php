<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    // Get customer ID from POST data
    $customer_id = sanitizeInput($_POST['customer_id'] ?? '');
    
    if (empty($customer_id)) {
        echo json_encode(['success' => false, 'message' => 'Customer ID is required']);
        exit;
    }
    
    // Check if customer exists
    $check_stmt = $pdo->prepare("SELECT customer_id, first_name, last_name FROM customers WHERE customer_id = ?");
    $check_stmt->execute([$customer_id]);
    $customer = $check_stmt->fetch();
    
    if (!$customer) {
        echo json_encode(['success' => false, 'message' => 'Customer not found']);
        exit;
    }
    
    // Begin transaction
    $pdo->beginTransaction();
    
    // Delete customer (this will cascade delete related records due to foreign key constraints)
    $delete_stmt = $pdo->prepare("DELETE FROM customers WHERE customer_id = ?");
    $delete_stmt->execute([$customer_id]);
    
    // Commit transaction
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Customer ' . $customer['first_name'] . ' ' . $customer['last_name'] . ' deleted successfully'
    ]);
    
} catch (Exception $e) {
    // Rollback transaction if there was an error
    if ($pdo->inTransaction()) {
        $pdo->rollback();
    }
    
    error_log("Error deleting customer: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while deleting the customer'
    ]);
}
?>