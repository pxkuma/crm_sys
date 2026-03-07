<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

$status = $_GET['status'] ?? 'New Lead';
$validStatuses = ['New Lead', 'Qualified', 'Hot Lead', 'Warm Lead', 'Cold Lead', 'Converted', 'Lost'];

if (!in_array($status, $validStatuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            c.id, c.customer_id, c.first_name, c.last_name, c.email, c.phone, c.country, c.intake_month AS cust_intake_month, c.indexing_type AS cust_indexing_type, c.created_date, c.status, c.lead_status,
            p.id as project_id, p.project_name, p.project_description, p.indexing_type, p.intake_source, p.intake_month, p.project_status, p.created_date as project_created_date
        FROM customers c
        LEFT JOIN projects p ON c.customer_id = p.customer_id
        WHERE c.lead_status = ?
        ORDER BY c.created_date DESC, p.created_date DESC
    ");
    
    $stmt->execute([$status]);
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
                'priority_level' => $row['indexing_type'], // Map indexing_type to priority_level for UI compatibility
                'intake_source' => $row['intake_source'], 'intake_month' => $row['intake_month'], 'project_status' => $row['project_status'],
                'project_created_date' => $row['project_created_date']
            ];
        }
    }
    
    // Bulk-fetch all follow-ups in one query instead of N+1 per-customer queries
    $followupsByCustomer = [];
    if (!empty($customers)) {
        $customerIds = array_keys($customers);
        $fuPlaceholders = str_repeat('?,', count($customerIds) - 1) . '?';
        $allFollowupsStmt = $pdo->prepare("SELECT customer_id, follow_up_number, status FROM follow_ups WHERE customer_id IN ($fuPlaceholders) ORDER BY customer_id, follow_up_number");
        $allFollowupsStmt->execute($customerIds);
        foreach ($allFollowupsStmt->fetchAll() as $fu) {
            $followupsByCustomer[$fu['customer_id']][] = $fu;
        }
    }

    foreach ($customers as &$customer) {
        $customer['followups'] = array_fill(1, 7, 'pending');
        foreach ($followupsByCustomer[$customer['customer_id']] ?? [] as $followup) {
            if ($followup['follow_up_number'] >= 1 && $followup['follow_up_number'] <= 7) {
                $customer['followups'][$followup['follow_up_number']] = $followup['status'];
            }
        }

        // Sort projects by most recent created_date
        if (!empty($customer['projects'])) {
            usort($customer['projects'], function($a, $b) {
                $da = $a['project_created_date'] ? strtotime($a['project_created_date']) : 0;
                $db = $b['project_created_date'] ? strtotime($b['project_created_date']) : 0;
                return $db <=> $da;
            });
        }

        // Add fallback project if none exists
        if (empty($customer['projects'])) {
            $customer['projects'][] = [
                'project_id' => null,
                'project_name' => null,
                'project_description' => null,
                'priority_level' => $customer['cust_indexing_type'] ?? null,
                'intake_source' => null,
                'intake_month' => $customer['cust_intake_month'] ?? null,
                'project_status' => null,
                'project_created_date' => null,
            ];
        }
    }
    unset($customer);
    
    $customer_list = array_values($customers);
    
    echo json_encode(['success' => true, 'customers' => $customer_list, 'total_count' => count($customer_list)]);
    
} catch (Exception $e) {
    error_log("Error fetching customers by status: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while fetching customer data.', 'customers' => []]);
}
?>
