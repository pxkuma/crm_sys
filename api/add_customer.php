<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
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
    
    $notes = sanitizeInput($_POST['notes'] ?? '');
    $next_followup = sanitizeInput($_POST['nextFollowUp'] ?? '');

    if (empty($phone)) {
        echo json_encode(['success' => false, 'message' => 'Phone number is required']);
        exit;
    }

    if ($country === 'Other' && !empty($custom_country)) {
        $country = $custom_country;
    }
    if ($indexing === 'Others' && !empty($custom_indexing)) {
        $indexing = $custom_indexing;
    }

    // Format phone: if phone already starts with +, use as-is; otherwise prepend country code
    $full_phone = (substr($phone, 0, 1) === '+') ? $phone : $country_code . $phone;
    
    if (!empty($custom_customer_id)) {
        $check_stmt = $pdo->prepare("SELECT customer_id FROM customers WHERE customer_id = ?");
        $check_stmt->execute([$custom_customer_id]);
        if ($check_stmt->rowCount() > 0) {
            echo json_encode(['success' => false, 'message' => 'Customer ID already exists']);
            exit;
        }
        $customer_id = $custom_customer_id;
    } else {
        $customer_id = generateCustomerID($pdo);
    }
    
    $pdo->beginTransaction();
    
    $customer_stmt = $pdo->prepare("INSERT INTO customers (customer_id, first_name, last_name, email, phone, country, lead_status) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $customer_stmt->execute([$customer_id, $first_name, $last_name, $email ?: null, $full_phone, $country ?: null, $lead_status]);
    
    // Create project if subject is provided OR if we need to save priority/intake
    if (!empty($subject) || !empty($priority) || !empty($intake) || !empty($intake_month)) {
        // FIXED: Use indexing_type instead of priority_level
        $project_stmt = $pdo->prepare("INSERT INTO projects (customer_id, project_name, project_description, indexing_type, intake_source, intake_month, priority_level) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $project_stmt->execute([$customer_id, $subject ?: 'General Project', $notes ?: null, $indexing ?: null, $intake ?: 'Website Form', $intake_month ?: null, $priority]);
        $project_id = $pdo->lastInsertId();
        
        if (!empty($next_followup)) {
            $reminder_stmt = $pdo->prepare("INSERT INTO reminders (customer_id, project_id, reminder_title, reminder_description, reminder_date, priority, reminder_type) VALUES (?, ?, ?, ?, ?, ?, 'follow_up')");
            $reminder_title = "Follow up with " . (($first_name || $last_name) ? trim($first_name . " " . $last_name) : "Customer " . $customer_id);
            $reminder_stmt->execute([$customer_id, $project_id, $reminder_title, $subject, $next_followup, 'Medium']);
        }
    } else {
        $project_id = null;
    }
    
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => 'Customer added successfully!', 'customer_id' => $customer_id, 'project_id' => $project_id]);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollback();
    error_log("Error adding customer: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while adding the customer: ' . $e->getMessage()]);
}
?>