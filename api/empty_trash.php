<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Only POST method allowed']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Get all trashed customer IDs
    $stmt = $pdo->prepare("SELECT customer_id FROM customers WHERE is_trashed = '1'");
    $stmt->execute();
    $trashed_customers = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($trashed_customers)) {
        echo json_encode(['success' => true, 'message' => 'Trash is already empty']);
        exit;
    }

    $deleted_count = count($trashed_customers);
    $inPlaceholders = str_repeat('?,', $deleted_count - 1) . '?';

    // Bulk-delete in proper order to satisfy foreign key constraints
    $pdo->prepare("DELETE FROM follow_ups WHERE customer_id IN ($inPlaceholders)")->execute($trashed_customers);
    $pdo->prepare("DELETE FROM reminders WHERE customer_id IN ($inPlaceholders)")->execute($trashed_customers);
    $pdo->prepare("DELETE FROM projects WHERE customer_id IN ($inPlaceholders)")->execute($trashed_customers);
    $pdo->prepare("DELETE FROM customers WHERE customer_id IN ($inPlaceholders)")->execute($trashed_customers);

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => "Trash emptied successfully. {$deleted_count} leads permanently deleted."]);

} catch (Exception $e) {
    $pdo->rollback();
    error_log("Error emptying trash: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while emptying the trash.']);
}
?>
