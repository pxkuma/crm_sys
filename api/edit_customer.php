<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Get customer data for editing
    $customer_id = sanitizeInput($_GET['customer_id'] ?? '');
    
    if (empty($customer_id)) {
        echo json_encode(['success' => false, 'message' => 'Customer ID is required']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT 
                c.customer_id,
                c.first_name,
                c.last_name,
                c.email,
                c.phone,
                c.country,
                c.lead_status,
                p.id as project_id,
                p.project_name,
                p.project_description,
                p.indexing_type,
                p.intake_source,
                p.budget,
                p.intake_month,
                p.priority_level
            FROM customers c
            LEFT JOIN projects p ON c.customer_id = p.customer_id
            WHERE c.customer_id = ?
            LIMIT 1
        ");
        
        $stmt->execute([$customer_id]);
        $result = $stmt->fetch();
        
        if (!$result) {
            echo json_encode(['success' => false, 'message' => 'Customer not found']);
            exit;
        }
        
        // Extract country code and phone number
        $full_phone = $result['phone'] ?? '';
        $country_code = '';
        $phone_number = $full_phone;
        
        // Try to extract country code (assuming it starts with +)
        if (preg_match('/^(\+\d{1,4})(.*)$/', $full_phone, $matches)) {
            $country_code = $matches[1];
            $phone_number = $matches[2];
        }
        
        $result['country_code'] = $country_code;
        $result['phone_only'] = $phone_number;
        
        echo json_encode([
            'success' => true,
            'customer' => $result
        ]);
        
    } catch (Exception $e) {
        error_log("Error fetching customer for edit: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error fetching customer data']);
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Update customer data
    try {
        // Get and sanitize input data
        $customer_id = sanitizeInput($_POST['customer_id'] ?? '');
        $project_id = intval($_POST['project_id'] ?? 0);
        $first_name = sanitizeInput($_POST['firstName'] ?? '');
        $last_name = sanitizeInput($_POST['lastName'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $country_code = sanitizeInput($_POST['countryCode'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $country = sanitizeInput($_POST['country'] ?? '');
        $custom_country = sanitizeInput($_POST['customCountry'] ?? '');
        $custom_customer_id = sanitizeInput($_POST['customerId'] ?? '');
        $subject = sanitizeInput($_POST['subject'] ?? '');
        $indexing = sanitizeInput($_POST['indexing'] ?? '');
        $custom_indexing = sanitizeInput($_POST['customIndexing'] ?? '');
        $intake = sanitizeInput($_POST['intake'] ?? '');
    $intake_month = sanitizeInput($_POST['intakeMonth'] ?? '');
    $lead_status = sanitizeInput($_POST['leadStatus'] ?? 'New Lead');
    $priority = sanitizeInput($_POST['priority'] ?? 'Medium');
    $budget = floatval($_POST['budget'] ?? 0);
        $notes = sanitizeInput($_POST['notes'] ?? '');
        $next_followup = sanitizeInput($_POST['nextFollowUp'] ?? '');

        // Validate required fields
        if (empty($customer_id)) {
            echo json_encode(['success' => false, 'message' => 'Customer ID is required']);
            exit;
        }
        if (empty($phone)) {
            echo json_encode(['success' => false, 'message' => 'Phone number is required']);
            exit;
        }

        // Handle custom country
        if ($country === 'Other' && !empty($custom_country)) {
            $country = $custom_country;
        }

        // Handle custom indexing
        if ($indexing === 'Others' && !empty($custom_indexing)) {
            $indexing = $custom_indexing;
        }

        // Format phone: if phone already starts with +, use as-is; otherwise prepend country code
        $full_phone = (substr($phone, 0, 1) === '+') ? $phone : $country_code . $phone;
        
        $pdo->beginTransaction();
        
        // Update customer
        $customer_stmt = $pdo->prepare("
            UPDATE customers 
            SET first_name = ?, last_name = ?, email = ?, phone = ?, country = ?, lead_status = ?, updated_date = CURRENT_TIMESTAMP 
            WHERE customer_id = ?
        ");
        
        $customer_stmt->execute([
            $first_name,
            $last_name,
            $email ?: null,
            $full_phone,
            $country ?: null,
            $lead_status,
            $customer_id
        ]);
        
        // Update or create project if subject is provided OR if we need to update priority/intake
        if (!empty($subject) || !empty($priority) || !empty($intake) || !empty($intake_month)) {
            if ($project_id > 0) {
                // Update existing project - FIXED: Use indexing_type instead of priority_level
                $project_stmt = $pdo->prepare("
                    UPDATE projects 
                    SET project_name = ?, project_description = ?, indexing_type = ?, intake_source = ?, budget = ?, intake_month = ?, priority_level = ?, updated_date = CURRENT_TIMESTAMP
                    WHERE id = ? AND customer_id = ?
                ");
                
                $project_stmt->execute([
                    $subject ?: 'General Project', // Use default name if empty
                    $notes ?: null,
                    $indexing ?: null,
                    $intake ?: 'Website Form', // Default intake source
                    $budget > 0 ? $budget : null,
                    $intake_month ?: null,
                    $priority,
                    $project_id,
                    $customer_id
                ]);
            } else {
                // Create new project - FIXED: Use indexing_type instead of priority_level
                $project_stmt = $pdo->prepare("
                    INSERT INTO projects (customer_id, project_name, project_description, indexing_type, intake_source, budget, intake_month, priority_level) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                $project_stmt->execute([
                    $customer_id,
                    $subject ?: 'General Project', // Use default name if empty
                    $notes ?: null,
                    $indexing ?: null,
                    $intake ?: 'Website Form', // Default intake source
                    $budget > 0 ? $budget : null,
                    $intake_month ?: null,
                    $priority
                ]);
            }
        }
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Customer updated successfully!'
        ]);
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollback();
        }
        
        error_log("Error updating customer: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'An error occurred while updating the customer: ' . $e->getMessage()
        ]);
    }
}
?>