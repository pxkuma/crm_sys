<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

try {
    // Get today's date
    $today = date('Y-m-d');
    
    // Get reminders for today
    $stmt = $pdo->prepare("
        SELECT 
            r.id,
            r.customer_id,
            r.project_id,
            r.reminder_title,
            r.reminder_description,
            r.reminder_date,
            r.reminder_time,
            r.priority,
            r.status,
            r.reminder_type,
            c.first_name,
            c.last_name,
            p.project_name
        FROM reminders r
        LEFT JOIN customers c ON r.customer_id = c.customer_id
        LEFT JOIN projects p ON r.project_id = p.id
        WHERE r.reminder_date = ? AND r.status = 'pending'
        ORDER BY 
            CASE r.priority 
                WHEN 'High' THEN 1 
                WHEN 'Medium' THEN 2 
                WHEN 'Low' THEN 3 
            END,
            r.reminder_time ASC
    ");
    
    $stmt->execute([$today]);
    $reminders = $stmt->fetchAll();
    
    // Get upcoming reminders (next 7 days)
    $upcoming_stmt = $pdo->prepare("
        SELECT 
            r.id,
            r.customer_id,
            r.project_id,
            r.reminder_title,
            r.reminder_description,
            r.reminder_date,
            r.reminder_time,
            r.priority,
            r.status,
            r.reminder_type,
            c.first_name,
            c.last_name,
            p.project_name
        FROM reminders r
        LEFT JOIN customers c ON r.customer_id = c.customer_id
        LEFT JOIN projects p ON r.project_id = p.id
        WHERE r.reminder_date BETWEEN DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) 
        AND r.status = 'pending'
        ORDER BY r.reminder_date ASC, r.reminder_time ASC
        LIMIT 10
    ");
    
    $upcoming_stmt->execute();
    $upcoming_reminders = $upcoming_stmt->fetchAll();
    
    // Get overdue reminders
    $overdue_stmt = $pdo->prepare("
        SELECT 
            r.id,
            r.customer_id,
            r.project_id,
            r.reminder_title,
            r.reminder_description,
            r.reminder_date,
            r.reminder_time,
            r.priority,
            r.status,
            r.reminder_type,
            c.first_name,
            c.last_name,
            p.project_name
        FROM reminders r
        LEFT JOIN customers c ON r.customer_id = c.customer_id
        LEFT JOIN projects p ON r.project_id = p.id
        WHERE r.reminder_date < ? AND r.status = 'pending'
        ORDER BY r.reminder_date DESC
        LIMIT 10
    ");
    
    $overdue_stmt->execute([$today]);
    $overdue_reminders = $overdue_stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'today_reminders' => $reminders,
        'upcoming_reminders' => $upcoming_reminders,
        'overdue_reminders' => $overdue_reminders,
        'today_count' => count($reminders),
        'upcoming_count' => count($upcoming_reminders),
        'overdue_count' => count($overdue_reminders)
    ]);
    
} catch (Exception $e) {
    error_log("Error fetching reminders: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred while fetching reminders.',
        'today_reminders' => [],
        'upcoming_reminders' => [],
        'overdue_reminders' => []
    ]);
}
?>