<?php
/**
 * Approve Pending Lead → converts it to a full CRM customer record.
 * Requires CRM session authentication.
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid lead ID']);
    exit;
}

try {
    // Fetch the pending lead
    $fetch = $pdo->prepare("SELECT * FROM pending_leads WHERE id = ? AND status = 'pending'");
    $fetch->execute([$id]);
    $lead = $fetch->fetch();

    if (!$lead) {
        echo json_encode(['success' => false, 'message' => 'Lead not found or already processed']);
        exit;
    }

    // Generate new customer ID
    $newId = function() use ($pdo) {
        do {
            $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(customer_id, 3) AS UNSIGNED)) FROM customers WHERE customer_id LIKE 'CU%'");
            $max  = (int)($stmt->fetchColumn() ?? 0);
            $cid  = 'CU' . str_pad($max + 1, 4, '0', STR_PAD_LEFT);
            $chk  = $pdo->prepare("SELECT 1 FROM customers WHERE customer_id = ?");
            $chk->execute([$cid]);
        } while ($chk->rowCount() > 0);
        return $cid;
    };

    $pdo->beginTransaction();

    $customerId = $newId();

    // Split name into first / last
    $nameParts = explode(' ', trim($lead['name']), 2);
    $firstName = $nameParts[0] ?? $lead['name'];
    $lastName  = $nameParts[1] ?? '';

    // Insert into customers
    $ins = $pdo->prepare("
        INSERT INTO customers
            (customer_id, first_name, last_name, email, phone, lead_status)
        VALUES (?, ?, ?, ?, ?, 'New Lead')
    ");
    $ins->execute([
        $customerId,
        $firstName,
        $lastName ?: null,
        $lead['email'] ?: null,
        $lead['whatsapp'],
    ]);

    // Create a project record if subject/indexing was supplied
    $projectId = null;
    if (!empty($lead['subject']) || !empty($lead['indexing'])) {
        $proj = $pdo->prepare("
            INSERT INTO projects
                (customer_id, project_name, project_description, indexing_type, intake_source, priority_level)
            VALUES (?, ?, ?, ?, 'Website Form', 'Medium')
        ");
        $proj->execute([
            $customerId,
            $lead['subject'] ?? 'Research Submission',
            $lead['message'] ?: null,
            $lead['indexing'] ?: null,
        ]);
        $projectId = $pdo->lastInsertId();
    }

    // Mark pending lead as approved
    $upd = $pdo->prepare("
        UPDATE pending_leads
        SET status = 'approved', processed_at = NOW(), customer_id = ?
        WHERE id = ?
    ");
    $upd->execute([$customerId, $id]);

    $pdo->commit();

    echo json_encode([
        'success'     => true,
        'message'     => 'Lead approved and added as customer ' . $customerId,
        'customer_id' => $customerId,
        'project_id'  => $projectId,
    ]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[approve_pending_lead] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
