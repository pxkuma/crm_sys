<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $customer_id = sanitizeInput($_POST['customer_id'] ?? '');
    $field = sanitizeInput($_POST['field'] ?? '');
    $value = $_POST['value'] ?? '';
    
    if (empty($customer_id) || empty($field)) {
        echo json_encode(['success' => false, 'message' => 'Customer ID and field are required']);
        exit;
    }
    
    // Whitelist of allowed fields
    $allowed_customer_fields = ['first_name', 'last_name', 'email', 'phone', 'country', 'lead_status'];
    $allowed_project_fields = ['project_name', 'project_description', 'intake_source', 'indexing_type', 'priority_level', 'intake_month'];
    
    $pdo->beginTransaction();
    
    if ($field === 'full_name') {
        // Handle full name update
        $parts = explode(' ', $value, 2);
        $first_name = trim($parts[0]);
        $last_name = isset($parts[1]) ? trim($parts[1]) : '';
        
        $stmt = $pdo->prepare("UPDATE customers SET first_name = ?, last_name = ?, updated_date = CURRENT_TIMESTAMP WHERE customer_id = ?");
        $stmt->execute([$first_name, $last_name, $customer_id]);
        
    } elseif (in_array($field, $allowed_customer_fields)) {
        // Handle customer field updates
        if ($field === 'lead_status') {
            // Validate lead_status value
            $valid_statuses = ['New Lead', 'Qualified', 'Hot Lead', 'Pressure Sell', 'Cold Lead', 'Converted', 'Lost'];
            if (!in_array($value, $valid_statuses)) {
                echo json_encode(['success' => false, 'message' => 'Invalid lead status value']);
                exit;
            }
        }
        
        $stmt = $pdo->prepare("UPDATE customers SET $field = ?, updated_date = CURRENT_TIMESTAMP WHERE customer_id = ?");
        $stmt->execute([$value, $customer_id]);
        
    } elseif ($field === 'priority_level' || in_array($field, $allowed_project_fields)) {
        // Handle project field updates
        if ($field === 'priority_level') {
            // Validate priority_level value
            $valid_priorities = ['High', 'Medium', 'Low'];
            if (!in_array($value, $valid_priorities)) {
                echo json_encode(['success' => false, 'message' => 'Invalid priority value']);
                exit;
            }
            $db_field = 'priority_level';
        } else {
            $db_field = $field;
        }
        
        // Check if project exists for this customer
        $check_stmt = $pdo->prepare("SELECT id FROM projects WHERE customer_id = ? LIMIT 1");
        $check_stmt->execute([$customer_id]);
        $project = $check_stmt->fetch();
        
        if ($project) {
            // Update existing project
            $stmt = $pdo->prepare("UPDATE projects SET $db_field = ?, updated_date = CURRENT_TIMESTAMP WHERE customer_id = ?");
            $stmt->execute([$value, $customer_id]);
        } else {
            // Create new project if none exists
            $project_name = ($field === 'project_name') ? $value : 'Untitled Project';
            $indexing_type = ($field === 'indexing_type') ? $value : null;
            $priority_level = ($field === 'priority_level') ? $value : 'Medium';
            $description = ($field === 'project_description') ? $value : null;
            $intake_source = ($field === 'intake_source') ? $value : 'Other';
            
            $stmt = $pdo->prepare("INSERT INTO projects (customer_id, project_name, project_description, indexing_type, intake_source, priority_level) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$customer_id, $project_name, $description, $indexing_type, $intake_source, $priority_level]);
        }
        
        // Also update customer fallback if it's indexing_type
        if ($field === 'indexing_type') {
            $stmt = $pdo->prepare("UPDATE customers SET indexing_type = ?, updated_date = CURRENT_TIMESTAMP WHERE customer_id = ?");
            $stmt->execute([$value, $customer_id]);
        }
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid field provided: ' . $field]);
        exit;
    }
    
    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Field updated successfully']);
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollback();
    error_log("Error updating customer field: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while updating the field: ' . $e->getMessage()]);
}
?>