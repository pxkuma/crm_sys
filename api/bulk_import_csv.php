<?php
header('Content-Type: application/json');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['auth_user'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized - Please log in']);
    exit;
}

// Database connection
require_once __DIR__ . '/../config/config.php';

// Check if file was uploaded
if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error occurred']);
    exit;
}

try {
    $file = $_FILES['csv_file']['tmp_name'];
    
    // Open and read CSV file
    $handle = fopen($file, 'r');
    if (!$handle) {
        throw new Exception('Could not open CSV file');
    }
    
    // Read header row
    $headers = fgetcsv($handle);
    if (!$headers) {
        throw new Exception('CSV file is empty or invalid');
    }
    
    // Normalize headers (convert to lowercase and trim)
    $headers = array_map(function($h) {
        return strtolower(trim($h));
    }, $headers);
    
    // Find column indices
    $nameIndex = false;
    $firstNameIndex = false;
    $lastNameIndex = false;
    $phoneIndex = false;
    $emailIndex = false;
    $countryIndex = false;
    
    foreach ($headers as $index => $header) {
        if (in_array($header, ['name', 'full name', 'fullname', 'customer name'])) {
            $nameIndex = $index;
        } elseif (in_array($header, ['first name', 'firstname', 'first_name'])) {
            $firstNameIndex = $index;
        } elseif (in_array($header, ['last name', 'lastname', 'last_name', 'surname'])) {
            $lastNameIndex = $index;
        } elseif (in_array($header, ['phone', 'mobile', 'phone number', 'mobile number', 'contact', 'phone_number', 'mobile_number'])) {
            $phoneIndex = $index;
        } elseif (in_array($header, ['email', 'email address', 'e-mail', 'email_address'])) {
            $emailIndex = $index;
        } elseif (in_array($header, ['country', 'nation', 'location'])) {
            $countryIndex = $index;
        }
    }
    
    // Phone is required
    if ($phoneIndex === false) {
        fclose($handle);
        echo json_encode(['success' => false, 'message' => 'CSV must have a column for phone/mobile number']);
        exit;
    }
    
    $pdo->beginTransaction();
    
    $imported = 0;
    $skipped = 0;
    $errors = [];
    $lineNumber = 1; // Start at 1 (header is line 0)
    
    while (($row = fgetcsv($handle)) !== false) {
        $lineNumber++;
        
        try {
            // Skip empty rows
            if (empty(array_filter($row))) {
                continue;
            }
            
            // Get phone number (required)
            $phone = isset($row[$phoneIndex]) ? trim($row[$phoneIndex]) : '';
            if (empty($phone)) {
                $skipped++;
                $errors[] = "Line {$lineNumber}: Missing phone number";
                continue;
            }
            
            // Clean phone number (remove spaces, dashes, parentheses)
            $phone = preg_replace('/[^\d+]/', '', $phone);
            
            // Get name(s)
            $firstName = '';
            $lastName = '';
            
            if ($nameIndex !== false && !empty($row[$nameIndex])) {
                // Split full name into first and last
                $nameParts = explode(' ', trim($row[$nameIndex]), 2);
                $firstName = $nameParts[0];
                $lastName = isset($nameParts[1]) ? $nameParts[1] : '';
            }
            
            // Override with specific first/last name columns if available
            if ($firstNameIndex !== false && !empty($row[$firstNameIndex])) {
                $firstName = trim($row[$firstNameIndex]);
            }
            if ($lastNameIndex !== false && !empty($row[$lastNameIndex])) {
                $lastName = trim($row[$lastNameIndex]);
            }
            
            // If no name provided, use 'Unknown'
            if (empty($firstName)) {
                $firstName = 'Unknown';
            }
            
            // Get optional fields
            $email = ($emailIndex !== false && !empty($row[$emailIndex])) ? trim($row[$emailIndex]) : '';
            $country = ($countryIndex !== false && !empty($row[$countryIndex])) ? trim($row[$countryIndex]) : 'Unknown';
            
            // Check if customer with this phone already exists
            $checkStmt = $pdo->prepare("SELECT id, first_name, last_name FROM customers WHERE phone = ?");
            $checkStmt->execute([$phone]);
            $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($existing) {
                $skipped++;
                $errors[] = "Line {$lineNumber}: Phone {$phone} already exists (Customer: {$existing['first_name']} {$existing['last_name']})";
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
                ) VALUES (?, ?, ?, ?, ?, ?, 'prospect', 'New Lead', NOW())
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
            error_log("Import row error (line {$lineNumber}): " . $e->getMessage());
            $errors[] = "Line {$lineNumber}: " . $e->getMessage();
            $skipped++;
        }
    }
    
    fclose($handle);
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'imported' => $imported,
        'skipped' => $skipped,
        'total' => $lineNumber - 1, // Exclude header
        'errors' => array_slice($errors, 0, 20) // Limit to first 20 errors
    ]);
    
} catch (Exception $e) {
    if (isset($handle)) {
        fclose($handle);
    }
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("CSV Import error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Import failed: ' . $e->getMessage()
    ]);
}
?>
