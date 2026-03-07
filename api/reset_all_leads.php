<?php
header('Content-Type: application/json');
require_once '../config/config.php';

// Verify confirmation input
$data = json_decode(file_get_contents('php://input'), true);
$confirmation = $data['confirmation'] ?? '';

if ($confirmation !== 'reset') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid confirmation. Please type "reset" to confirm.'
    ]);
    exit;
}

try {
    // Start transaction for data integrity
    $pdo->beginTransaction();
    
    // Delete from all related tables
    // Delete follow_ups first (has foreign key to customers)
    $pdo->exec("DELETE FROM follow_ups");
    
    // Delete customer_notes
    $pdo->exec("DELETE FROM customer_notes");
    
    // Delete reminders
    $pdo->exec("DELETE FROM reminders");
    
    // Delete projects
    $pdo->exec("DELETE FROM projects");
    
    // Delete customers last
    $pdo->exec("DELETE FROM customers");
    
    // Commit transaction before DDL statements (ALTER TABLE causes implicit commit)
    $pdo->commit();
    
    // Reset auto-increment counters (DDL statements cannot be part of the transaction)
    try {
        $pdo->exec("ALTER TABLE customers AUTO_INCREMENT = 1");
        $pdo->exec("ALTER TABLE customer_notes AUTO_INCREMENT = 1");
        $pdo->exec("ALTER TABLE follow_ups AUTO_INCREMENT = 1");
        $pdo->exec("ALTER TABLE projects AUTO_INCREMENT = 1");
        $pdo->exec("ALTER TABLE reminders AUTO_INCREMENT = 1");
    } catch (Exception $e) {
        // Log error but don't fail the whole request since data is already deleted
        error_log("Error resetting auto-increment: " . $e->getMessage());
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'All leads data has been successfully deleted. Database has been reset.'
    ]);
    
} catch (Exception $e) {
    // Rollback on error
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    echo json_encode([
        'success' => false,
        'message' => 'Error resetting database: ' . $e->getMessage()
    ]);
}
?>
