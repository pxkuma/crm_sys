<?php
header('Content-Type: application/json');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection (enforces authentication via config.php)
require_once __DIR__ . '/../config/config.php';

// Get the data from the request
$input = json_decode(file_get_contents('php://input'), true);
$data = $input['data'] ?? [];

if (empty($data)) {
    echo json_encode(['success' => false, 'message' => 'No data provided']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    $imported = 0;
    $skipped = 0;
    $errors = [];
    
    foreach ($data as $row) {
        try {
            // Validate required field (phone number)
            if (empty($row['phone'])) {
                $skipped++;
                continue;
            }
            
            // Check if customer with this phone already exists
            $checkStmt = $pdo->prepare("SELECT id FROM customers WHERE phone = ?");
            $checkStmt->execute([$row['phone']]);
            
            if ($checkStmt->fetch()) {
                $skipped++;
                $errors[] = "Phone {$row['phone']} already exists";
                continue;
            }
            
            // Generate customer ID
            $customerIdStmt = $pdo->query("SELECT customer_id FROM customers ORDER BY id DESC LIMIT 1");
            $lastCustomer = $customerIdStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($lastCustomer && preg_match('/HW-(\d+)/', $lastCustomer['customer_id'], $matches)) {
                $nextNumber = intval($matches[1]) + 1;
            } else {
                $nextNumber = 1;
            }
            
            $customerId = 'HW-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
            
            // Prepare data for insertion
            $firstName = !empty($row['first_name']) ? $row['first_name'] : 'Unknown';
            $lastName = !empty($row['last_name']) ? $row['last_name'] : '';
            $email = !empty($row['email']) ? $row['email'] : '';
            $country = !empty($row['country']) ? $row['country'] : 'Unknown';
            $phone = $row['phone'];
            
            // Insert customer
            $stmt = $pdo->prepare("
                INSERT INTO customers (
                    customer_id,
                    first_name,
                    last_name,
                    email,
                    phone,
                    country,
                    status,
                    lead_status,
                    created_date
                ) VALUES (?, ?, ?, ?, ?, ?, 'active', 'New', NOW())
            ");
            
            $stmt->execute([
                $customerId,
                $firstName,
                $lastName,
                $email,
                $phone,
                $country
            ]);
            
            $imported++;
            
        } catch (Exception $e) {
            error_log("Import row error: " . $e->getMessage());
            $errors[] = "Error importing {$row['phone']}: " . $e->getMessage();
            $skipped++;
        }
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'imported' => $imported,
        'skipped' => $skipped,
        'total' => count($data),
        'errors' => $errors
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Import error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Import failed: ' . $e->getMessage()
    ]);
}
