<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

try {
    // 1. Fetch all customers and their existing follow-up records
    $stmt = $pdo->query("
        SELECT c.customer_id, c.first_name, c.last_name, c.phone, c.created_date, fu.follow_up_number, fu.status
        FROM customers c
        LEFT JOIN follow_ups fu ON c.customer_id = fu.customer_id
        ORDER BY c.created_date DESC
    ");
    $results = $stmt->fetchAll();

    // Group follow-ups by customer
    $customers = [];
    foreach ($results as $row) {
        $customerId = $row['customer_id'];
        if (!isset($customers[$customerId])) {
            $customers[$customerId] = [
                'customer_id' => $row['customer_id'],
                'first_name' => $row['first_name'],
                'last_name' => $row['last_name'],
                'phone' => $row['phone'],
                'created_date' => $row['created_date'],
                'followups' => []
            ];
        }
        if ($row['follow_up_number']) {
            $customers[$customerId]['followups'][$row['follow_up_number']] = $row['status'];
        }
    }
    
    // 2. Business logic to determine pending tasks
    $pending_tasks = [];
    $today = new DateTime();
    $today->setTime(0, 0, 0);

    foreach ($customers as $customer) {
        $created_date = new DateTime($customer['created_date']);
        $created_date->setTime(0, 0, 0);

        for ($day = 1; $day <= 7; $day++) {
            // Check the status. If a record exists, use it. If not, it's 'pending'.
            $status = $customer['followups'][$day] ?? 'pending';
            
            if ($status === 'pending') {
                $due_date = clone $created_date;
                $due_date->modify('+' . ($day - 1) . ' days');

                // If due date is today or in the past, it's a pending task
                if ($due_date <= $today) {
                    $pending_tasks[] = [
                        'customer_id' => $customer['customer_id'],
                        'first_name' => $customer['first_name'],
                        'last_name' => $customer['last_name'],
                        'phone' => $customer['phone'],
                        'follow_up_number' => $day,
                        'due_date' => $due_date->format('Y-m-d'),
                    ];
                }
            }
        }
    }

    echo json_encode(['success' => true, 'tasks' => $pending_tasks]);

} catch (Exception $e) {
    error_log("Error fetching pending followups: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred.']);
}
?>