<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    // Handle both JSON and form data
    $input_data = [];
    if ($_SERVER['CONTENT_TYPE'] === 'application/json') {
        $input_data = json_decode(file_get_contents('php://input'), true);
    } else {
        $input_data = $_POST;
    }
    
    $customer_id = sanitizeInput($input_data['customer_id'] ?? '');
    $day = intval($input_data['day'] ?? 0);
    $status = sanitizeInput($input_data['status'] ?? '');
    $notes = sanitizeInput($input_data['notes'] ?? '');
    
    if (empty($customer_id) || $day < 1 || $day > 7 || !in_array($status, ['pending', 'sent', 'responded'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        exit;
    }
    
    $pdo->beginTransaction();
    
    $check_stmt = $pdo->prepare("SELECT id FROM follow_ups WHERE customer_id = ? AND follow_up_number = ?");
    $check_stmt->execute([$customer_id, $day]);
    $existing = $check_stmt->fetch();
    
    $completed_date = ($status === 'responded') ? date('Y-m-d H:i:s') : null;
    
    if ($existing) {
        $update_stmt = $pdo->prepare("UPDATE follow_ups SET status = ?, completed_date = ?, notes = ?, updated_date = CURRENT_TIMESTAMP WHERE customer_id = ? AND follow_up_number = ?");
        $update_stmt->execute([$status, $completed_date, $notes, $customer_id, $day]);
    } else {
        $insert_stmt = $pdo->prepare("INSERT INTO follow_ups (customer_id, follow_up_number, follow_up_date, follow_up_type, status, completed_date, notes) VALUES (?, ?, CURDATE(), 'call', ?, ?, ?)");
        $insert_stmt->execute([$customer_id, $day, $status, $completed_date, $notes]);
    }
    
    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Follow-up updated successfully']);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollback();
    error_log("Error saving follow-up: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while saving the follow-up.']);
}
?>