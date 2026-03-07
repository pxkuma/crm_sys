<?php
/**
 * One-time migration: adds 'Pressure Sell' to lead_status ENUM
 * DELETE THIS FILE after running once.
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

try {
    $pdo->exec("ALTER TABLE customers MODIFY COLUMN lead_status 
        ENUM('New Lead','Qualified','Hot Lead','Pressure Sell','Cold Lead','Converted','Lost') 
        DEFAULT 'New Lead'");

    // Also update any old 'Warm Lead' values to 'Cold Lead' just in case
    $affected = $pdo->exec("UPDATE customers SET lead_status = 'Cold Lead' WHERE lead_status = 'Warm Lead'");

    echo json_encode([
        'success' => true,
        'message' => 'Migration done. lead_status ENUM now includes Pressure Sell.',
        'warm_leads_migrated' => $affected,
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
