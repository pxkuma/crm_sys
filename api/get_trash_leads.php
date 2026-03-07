<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

try {
    // Build search query
    $searchTerm = $_GET['search'] ?? '';
    $whereConditions = ["c.is_trashed = '1'"];
    $params = [];
    
    if (!empty($searchTerm)) {
        $searchPattern = '%' . $searchTerm . '%';
        $whereConditions[] = "(
            c.customer_id LIKE ? OR 
            c.first_name LIKE ? OR 
            c.last_name LIKE ? OR 
            c.email LIKE ? OR 
            c.phone LIKE ? OR 
            c.country LIKE ? OR 
            c.lead_status LIKE ? OR 
            c.status LIKE ? OR 
            p.project_name LIKE ? OR 
            p.project_description LIKE ? OR 
            p.priority_level LIKE ? OR 
            p.intake_source LIKE ? OR 
            p.indexing_type LIKE ? OR 
            p.project_status LIKE ?
        )";
        
        // Add search pattern for each field (14 fields total)
        for ($i = 0; $i < 14; $i++) {
            $params[] = $searchPattern;
        }
    }
    
    $sql = "
        SELECT 
            c.id, c.customer_id, c.first_name, c.last_name, c.email, c.phone, c.country, c.intake_month AS cust_intake_month, c.indexing_type AS cust_indexing_type, c.created_date, c.status, c.lead_status,
            p.id as project_id, p.project_name, p.project_description, p.indexing_type, p.intake_source, p.intake_month, p.project_status, p.created_date as project_created_date, p.priority_level
        FROM customers c
        LEFT JOIN projects p ON c.customer_id = p.customer_id
        WHERE " . implode(' AND ', $whereConditions) . "
        ORDER BY c.created_date DESC, p.created_date DESC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll();

    $customers = [];
    foreach ($results as $row) {
        $customer_id = $row['customer_id'];
        if (!isset($customers[$customer_id])) {
            $customers[$customer_id] = [
                'id' => $row['id'], 'customer_id' => $row['customer_id'], 'first_name' => $row['first_name'], 'last_name' => $row['last_name'],
                'email' => $row['email'], 'phone' => $row['phone'], 'country' => $row['country'], 'created_date' => $row['created_date'],
                'status' => $row['status'], 'lead_status' => $row['lead_status'], 'projects' => []
            ];
        }
        if ($row['project_id']) {
            $customers[$customer_id]['projects'][] = [
                'project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'project_description' => $row['project_description'],
                'priority_level' => $row['priority_level'],
                'intake_source' => $row['intake_source'], 'intake_month' => $row['intake_month'], 'project_status' => $row['project_status'],
                'project_created_date' => $row['project_created_date'], 'indexing_type' => $row['indexing_type']
            ];
        }
    }
    
    foreach ($customers as &$customer) {
        $followup_stmt = $pdo->prepare("SELECT follow_up_number, status FROM follow_ups WHERE customer_id = ? ORDER BY follow_up_number");
        $followup_stmt->execute([$customer['customer_id']]);
        $followups = $followup_stmt->fetchAll();
        
        $customer['followups'] = array_fill(1, 7, 'pending');
        foreach ($followups as $followup) {
            if ($followup['follow_up_number'] >= 1 && $followup['follow_up_number'] <= 7) {
                $customer['followups'][$followup['follow_up_number']] = $followup['status'];
            }
        } 
        
        // Sort projects by most recent created_date
        if (!empty($customer['projects'])) {
            usort($customer['projects'], function($a, $b) {
                $da = $a['project_created_date'] ? strtotime($a['project_created_date']) : 0;
                $db = $b['project_created_date'] ? strtotime($b['project_created_date']) : 0;
                return $db - $da;
            });
        }
        
        // Set default priority for customers without projects
        if (empty($customer['projects'])) {
            $customer['projects'] = [[
                'project_id' => null, 'project_name' => null, 'project_description' => null,
                'priority_level' => 'Medium', // Default priority for customers without projects
                'intake_source' => null, 'intake_month' => null, 'project_status' => null,
                'project_created_date' => null, 'indexing_type' => null
            ]];
        }
    }

    echo json_encode(['success' => true, 'customers' => array_values($customers)]);

} catch (Exception $e) {
    error_log("Error fetching trash leads: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while fetching trash leads.']);
}
?>
