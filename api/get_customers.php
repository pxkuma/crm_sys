<?php
session_start();
require_once __DIR__ . '/../config/config.php';

// Check if database is connected
try {
    $pdo->query("SELECT 1");
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

header('Content-Type: application/json');

function parsePhoneNumber($fullPhone) {
    if (empty($fullPhone)) return ['country_code' => '', 'phone' => ''];
    
    $codes = ['+63' => 'PH', '+84' => 'VN', '+1' => 'US', '+44' => 'UK', '+91' => 'IN'];
    foreach ($codes as $code => $country) {
        if (strpos($fullPhone, $code) === 0) {
            return ['country_code' => $code, 'phone' => substr($fullPhone, strlen($code))];
        }
    }
    return ['country_code' => '', 'phone' => $fullPhone];
}

error_log("get_customers.php: User authenticated, proceeding with query");

// Get pagination and search parameters
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 50; // Show 50 entries per page
$offset = ($page - 1) * $limit;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sortBy = isset($_GET['sort_by']) ? $_GET['sort_by'] : 'customer_id';
// Default to ASC if not specified
$sortOrder = isset($_GET['order']) && strtolower($_GET['order']) === 'desc' ? 'DESC' : 'ASC';

// Determine ORDER BY clause
$orderByClause = "ORDER BY CAST(SUBSTRING(c.customer_id, 3) AS UNSIGNED) ASC"; // Default ASC

switch ($sortBy) {
    case 'date':
        $orderByClause = "ORDER BY c.created_date $sortOrder";
        break;
    case 'name':
        $orderByClause = "ORDER BY c.first_name $sortOrder, c.last_name $sortOrder";
        break;
    case 'customer_id':
        $orderByClause = "ORDER BY CAST(SUBSTRING(c.customer_id, 3) AS UNSIGNED) $sortOrder";
        break;
    // For 'priority', we need to join projects table which isn't done in the count/ID query yet.
    // Keeping default sort for now to ensure stability.
}

try {
    // Build the WHERE clause for search
    $whereConditions = ["c.is_trashed = '0'"];
    $params = [];
    
    if (!empty($search)) {
        $searchPattern = '%' . $search . '%';
        $whereConditions[] = "(c.first_name LIKE ? OR c.last_name LIKE ? OR c.email LIKE ? OR c.phone LIKE ? OR c.customer_id LIKE ? OR c.country LIKE ?)";
        $params = array_merge($params, [$searchPattern, $searchPattern, $searchPattern, $searchPattern, $searchPattern, $searchPattern]);
    }
    
    $whereClause = implode(' AND ', $whereConditions);
    
    // First, get the total count for pagination
    $countSql = "
        SELECT COUNT(DISTINCT c.customer_id) as total
        FROM customers c
        WHERE $whereClause
    ";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalCount = $countStmt->fetch()['total'];
    $totalPages = ceil($totalCount / $limit);
    
    // First, get paginated customer IDs
    $customerIdsSql = "
        SELECT c.customer_id
        FROM customers c
        WHERE $whereClause
        $orderByClause
        LIMIT ? OFFSET ?
    ";
    $customerIdsStmt = $pdo->prepare($customerIdsSql);
    $customerIdsParams = $params;
    $customerIdsParams[] = $limit;
    $customerIdsParams[] = $offset;
    $customerIdsStmt->execute($customerIdsParams);
    $customerIds = $customerIdsStmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($customerIds)) {
        $results = [];
    } else {
        // Now get full customer and project details for these specific customer IDs
        $inPlaceholders = str_repeat('?,', count($customerIds) - 1) . '?';
        
        // Create ORDER BY FIELD clause to preserve the specific order of IDs from the pagination query
        $quotedIds = array_map(function($id) use ($pdo) { return $pdo->quote($id); }, $customerIds);
        $fieldList = implode(',', $quotedIds);
        
        $stmt = $pdo->prepare("
            SELECT 
                c.id, c.customer_id, c.first_name, c.last_name, c.email, c.phone, c.country, c.intake_month AS cust_intake_month, c.created_date, c.status, c.lead_status,
                p.id as project_id, p.project_name, p.project_description, p.indexing_type, p.intake_source, p.intake_month, p.project_status, p.created_date as project_created_date, p.priority_level
            FROM customers c
            LEFT JOIN projects p ON c.customer_id = p.customer_id
            WHERE c.customer_id IN ($inPlaceholders)
            ORDER BY FIELD(c.customer_id, $fieldList)
        ");
        $stmt->execute($customerIds);
        $results = $stmt->fetchAll();
    }
    
    $customers = [];
    foreach ($results as $row) {
        $customer_id = $row['customer_id'];
        if (!isset($customers[$customer_id])) {
            // Parse phone number
            $phone_parts = parsePhoneNumber($row['phone']);
            
            $customers[$customer_id] = [
                'id' => $row['id'], 'customer_id' => $row['customer_id'], 'first_name' => $row['first_name'], 'last_name' => $row['last_name'],
                'email' => $row['email'], 'phone' => $row['phone'], 'phone_only' => $phone_parts['phone'], 'country_code' => $phone_parts['country_code'], 'country' => $row['country'], 'created_date' => $row['created_date'],
                'status' => $row['status'], 'lead_status' => $row['lead_status'], 'projects' => []
            ];
        }
        if ($row['project_id']) {
            $customers[$customer_id]['projects'][] = [
                'project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'project_description' => $row['project_description'],
                'priority_level' => $row['priority_level'], // Use actual priority_level field
                'intake_source' => $row['intake_source'], 'intake_month' => $row['intake_month'], 'project_status' => $row['project_status'],
                'project_created_date' => $row['project_created_date'], 'indexing_type' => $row['indexing_type']
            ];
        }
    }
    
    // Bulk-fetch all follow-ups in one query instead of N+1 per-customer queries
    $followupsByCustomer = [];
    if (!empty($customerIds)) {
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
                'priority_level' => 'Medium', // Default priority for customers without projects
                'intake_source' => null,
                'intake_month' => $customer['cust_intake_month'] ?? null,
                'project_status' => null,
                'project_created_date' => null,
            ];
        }
    }
    unset($customer);
    
    $customer_list = array_values($customers);
    
    // Calculate pagination info
    $startEntry = $totalCount > 0 ? $offset + 1 : 0;
    $endEntry = min($offset + $limit, $totalCount);
    
    echo json_encode([
        'success' => true, 
        'customers' => $customer_list, 
        'total_count' => $totalCount,
        'current_page' => $page,
        'total_pages' => $totalPages,
        'per_page' => $limit,
        'start_entry' => $startEntry,
        'end_entry' => $endEntry
    ]);
    
} catch (Exception $e) {
    error_log("Error fetching customers: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred while fetching customer data.', 'customers' => []]);
}
?>