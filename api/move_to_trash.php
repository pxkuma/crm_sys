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
    // Move the lead to trash by setting is_trashed to '1'
    $stmt = $pdo->prepare("UPDATE customers SET is_trashed = '1', updated_date = CURRENT_TIMESTAMP WHERE customer_id = ?");
    $stmt->execute([$customer_id]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Lead moved to trash successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Lead not found']);
    }

} catch (Exception $e) {
    error_log("Error moving lead to trash: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while moving the lead to trash.']);
}
?>
