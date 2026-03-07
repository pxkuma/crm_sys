<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/config.php';

// --- WhatsApp API Config (replace with your own) ---
$whatsapp_api_url = "https://graph.facebook.com/v17.0/YOUR_PHONE_NUMBER_ID/messages";
$access_token = "YOUR_ACCESS_TOKEN";

// Follow-up messages for each day - Using Unicode emojis
$followup_messages = [
    1 => "Hello [NAME],\n👋 Welcome to Hand Writers Publication - your trusted partner in Scopus & Web of Science (WoS) publication success.\n\nWe don't just guide you - we represent you to the journals and ensure your article reaches the right platform for acceptance and visibility.\n\n• 📚 Direct access to reputed journals (Scopus, WoS, ABDC)\n• 🔄 End-to-end support - from editing & formatting to final acceptance\n• ⚡ Fast-track publication options for urgent deadlines\n• 💰 Transparent pricing - no hidden costs\n• ✅ Acceptance-first approach - payment comes only after confirmation\n\n📧 Share your manuscript: submissionwrittingservices@outlook.com\n🌐 Explore us: www.handwriterspublication.com",
    
    2 => "Hello [NAME],\n💡 I'd love to schedule a 15-minute one-on-one brainstorming call with you. This will be a personalized session where we can:\n\n• 🎯 Identify the best journals (Scopus/WoS/ABDC) for your subject area\n• ✍️ Review your manuscript status (ready or needs polishing)\n• 🗓️ Discuss your budget & timeline to match the right publication pathway\n• 🗺️ Create a clear step-by-step roadmap toward acceptance\n\nThis is a free consultation, and many authors find it helpful to clarify doubts before proceeding.\n\nWould you prefer to connect over Zoom or WhatsApp call tomorrow or the day after? 📞",
    
    3 => "Hello [NAME],\n⭐ Nothing speaks louder than the words of our authors.\n\nHere are a few real feedback snapshots from researchers who trusted Hand Writers Publication for their Scopus & WoS journey:\n\nTheir experiences show the value of:\n• ✨ Transparent process\n• 🤝 End-to-end support until acceptance\n• 🔒 Trustworthy guidance for Scopus & WoS publications\n\nYour journey could be the next success story we share. 🚀\n\nWould you like me to share journals we've recently published in for your subject area?",
    
    4 => "Hello [NAME],\n❓ Many authors ask us: \"Why should I choose Hand Writers Publication over others?\"\n\nThe answer is simple - we go beyond being just a service provider. We become your publishing partner. Here's how we stand out:\n\n• ✅ Acceptance before payment - Unlike many agencies that demand full payment upfront\n• 🤝 Direct representation to reputed journals\n• 🎯 Tailored journal recommendations\n• 💸 Transparent pricing, no hidden costs\n• 🚀 Fast-track publication options\n\nAt Hand Writers Publication, our mission is to make sure your hard work gets the recognition it deserves.\n\nWould you like me to share a case study of an author in your subject area who published with us recently? 📄",
    
    5 => "Good news, [NAME]! 🎉\nFor this week only, we are offering an exclusive 10% discount on our publication services.\n\nThis includes:\n• 🔎 Journal selection & recommendation\n• 📝 Manuscript editing & formatting support\n• 📬 End-to-end submission assistance\n\nThis offer is valid only for authors who confirm submission within the next 48 hours. ⏳\n\nWould you like me to reserve this discount for you?",
    
    6 => "Hello [NAME],\nJust checking in - were you able to go through our brochure and details? 🤔\n\nTo simplify things, could you let me know where you stand right now:\n\nA - ✅ Ready to proceed with submission\nB - ❓ Need more clarification before deciding\nC - ⏸️ Prefer to hold off for now\n\nYour quick reply will help me guide you better.",
    
    7 => "Hi [NAME],\nThis will be my final follow-up regarding your publication interest.\n\nShall I mark your response as:\n• 👍 Yes, I want to proceed with Hand Writers Publication\n• 👎 No, maybe later\n\nEither way, I'll respect your decision. If you're ready, I can immediately guide you to the next step of journal selection. 🚀"
];


// --- Helper function to send WhatsApp ---
function sendWhatsApp($url, $token, $payload) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $token",
        "Content-Type: application/json; charset=utf-8"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);
    return $response;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Get follow-ups for a specific customer
    $customer_id = sanitizeInput($_GET['customer_id'] ?? '');
    
    if (empty($customer_id)) {
        echo json_encode(['success' => false, 'message' => 'Customer ID is required'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    try {
        // Get customer info
        $customer_stmt = $pdo->prepare("
            SELECT first_name, last_name, phone, created_date
            FROM customers 
            WHERE customer_id = ?
        ");
        $customer_stmt->execute([$customer_id]);
        $customer = $customer_stmt->fetch();
        
        if (!$customer) {
            echo json_encode(['success' => false, 'message' => 'Customer not found'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Calculate follow-up dates based on registration date
        $reg_date = $customer['created_date'];
        $followup_dates = [];
        for ($i = 1; $i <= 7; $i++) {
            $followup_dates[$i] = date('Y-m-d', strtotime($reg_date . " + " . ($i-1) . " days"));
        }
        
        // Get existing follow-ups
        $followup_stmt = $pdo->prepare("
            SELECT follow_up_number, status, completed_date, notes
            FROM follow_ups 
            WHERE customer_id = ?
            ORDER BY follow_up_number
        ");
        $followup_stmt->execute([$customer_id]);
        $existing_followups = $followup_stmt->fetchAll();
        
        // Create follow-up status array for 7 days
        $followup_status = [];
        for ($i = 1; $i <= 7; $i++) {
            $name = trim(($customer['first_name'] ?? '') . ' ' . ($customer['last_name'] ?? ''));
            if (empty($name)) {
                $name = 'Valued Researcher';
            }
            
            $followup_status[$i] = [
                'day' => $i,
                'status' => 'pending',
                'completed_date' => null,
                'notes' => '',
                'message' => str_replace('[NAME]', $name, $followup_messages[$i])
            ];
        }
        
        // Update with existing data
        foreach ($existing_followups as $followup) {
            $day = $followup['follow_up_number'];
            if ($day >= 1 && $day <= 7) {
                $followup_status[$day]['status'] = $followup['status'];
                $followup_status[$day]['completed_date'] = $followup['completed_date'];
                $followup_status[$day]['notes'] = $followup['notes'];
            }
        }
        
        echo json_encode([
            'success' => true,
            'customer' => $customer,
            'followups' => array_values($followup_status),
            'followup_dates' => $followup_dates
        ], JSON_UNESCAPED_UNICODE);
        
    } catch (Exception $e) {
        error_log("Error fetching follow-ups: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error fetching follow-up data'], JSON_UNESCAPED_UNICODE);
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // This part is now handled by save_followup.php, but kept for potential direct API use.
    $customer_id = sanitizeInput($_POST['customer_id'] ?? '');
    $day = intval($_POST['day'] ?? 0);
    $status = sanitizeInput($_POST['status'] ?? '');
    $notes = sanitizeInput($_POST['notes'] ?? '');
    
    if (empty($customer_id) || $day < 1 || $day > 7 || !in_array($status, ['pending', 'sent', 'responded'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    try {
        // Check if follow-up exists
        $check_stmt = $pdo->prepare("SELECT id FROM follow_ups WHERE customer_id = ? AND follow_up_number = ?");
        $check_stmt->execute([$customer_id, $day]);
        $existing = $check_stmt->fetch();
        
        $pdo->beginTransaction();
        
        if ($existing) {
            $update_stmt = $pdo->prepare("UPDATE follow_ups SET status = ?, completed_date = ?, notes = ?, updated_date = CURRENT_TIMESTAMP WHERE customer_id = ? AND follow_up_number = ?");
            $completed_date = ($status === 'responded') ? date('Y-m-d H:i:s') : null;
            $update_stmt->execute([$status, $completed_date, $notes, $customer_id, $day]);
        } else {
            $insert_stmt = $pdo->prepare("INSERT INTO follow_ups (customer_id, follow_up_number, follow_up_date, follow_up_type, status, completed_date, notes) VALUES (?, ?, CURDATE(), 'call', ?, ?, ?)");
            $completed_date = ($status === 'responded') ? date('Y-m-d H:i:s') : null;
            $insert_stmt->execute([$customer_id, $day, $status, $completed_date, $notes]);
        }
        
        $pdo->commit();

        echo json_encode(['success' => true, 'message' => 'Follow-up updated successfully'], JSON_UNESCAPED_UNICODE);
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollback();
        }
        error_log("Error updating follow-up: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error updating follow-up'], JSON_UNESCAPED_UNICODE);
    }
}
?>