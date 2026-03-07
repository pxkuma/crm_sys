<?php
header('Content-Type: application/json');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection (enforces authentication via config.php)
require_once __DIR__ . '/../config/config.php';

// Get the spreadsheet link from the request
$input = json_decode(file_get_contents('php://input'), true);
$link = $input['link'] ?? '';

if (empty($link)) {
    echo json_encode(['success' => false, 'message' => 'No link provided']);
    exit;
}

try {
    // Convert Google Sheets link to CSV export link
    if (strpos($link, 'docs.google.com/spreadsheets') !== false) {
        // Extract the spreadsheet ID
        preg_match('/\/d\/([a-zA-Z0-9-_]+)/', $link, $matches);
        
        if (!isset($matches[1])) {
            throw new Exception('Invalid Google Sheets link');
        }
        
        $spreadsheetId = $matches[1];
        
        // Extract gid (sheet ID) if present
        $gid = 0;
        if (preg_match('/[#&]gid=([0-9]+)/', $link, $gidMatches)) {
            $gid = $gidMatches[1];
        }
        
        // Convert to CSV export URL
        $csvUrl = "https://docs.google.com/spreadsheets/d/{$spreadsheetId}/export?format=csv&gid={$gid}";
    } else {
        // Assume it's a direct CSV link
        $csvUrl = $link;
    }
    
    // Fetch the CSV data
    $context = stream_context_create([
        'http' => [
            'timeout' => 30,
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
        ]
    ]);
    
    $csvData = @file_get_contents($csvUrl, false, $context);
    
    if ($csvData === false) {
        throw new Exception('Failed to fetch spreadsheet. Make sure the link is publicly accessible.');
    }
    
    // Parse CSV data
    $rows = array_map('str_getcsv', explode("\n", $csvData));
    
    if (empty($rows)) {
        throw new Exception('No data found in spreadsheet');
    }
    
    // Get headers from first row
    $headers = array_map('strtolower', array_map('trim', $rows[0]));
    
    // Find column indices
    $phoneIndex = findColumnIndex($headers, ['phone', 'mobile', 'mobile number', 'contact', 'telephone', 'cell']);
    $firstNameIndex = findColumnIndex($headers, ['first name', 'firstname', 'fname', 'given name']);
    $lastNameIndex = findColumnIndex($headers, ['last name', 'lastname', 'lname', 'surname', 'family name']);
    $emailIndex = findColumnIndex($headers, ['email', 'e-mail', 'mail', 'email address']);
    $countryIndex = findColumnIndex($headers, ['country', 'nation', 'location']);
    
    // Process data rows
    $data = [];
    for ($i = 1; $i < count($rows); $i++) {
        $row = $rows[$i];
        
        // Skip empty rows
        if (empty(array_filter($row))) {
            continue;
        }
        
        // Extract phone number
        $phone = '';
        if ($phoneIndex !== false && isset($row[$phoneIndex])) {
            $phone = cleanPhoneNumber($row[$phoneIndex]);
        }
        
        // Skip if no phone number found
        if (empty($phone)) {
            continue;
        }
        
        $data[] = [
            'phone' => $phone,
            'first_name' => $firstNameIndex !== false && isset($row[$firstNameIndex]) ? trim($row[$firstNameIndex]) : '',
            'last_name' => $lastNameIndex !== false && isset($row[$lastNameIndex]) ? trim($row[$lastNameIndex]) : '',
            'email' => $emailIndex !== false && isset($row[$emailIndex]) ? trim($row[$emailIndex]) : '',
            'country' => $countryIndex !== false && isset($row[$countryIndex]) ? trim($row[$countryIndex]) : ''
        ];
    }
    
    if (empty($data)) {
        throw new Exception('No valid mobile numbers found in the spreadsheet');
    }
    
    echo json_encode([
        'success' => true,
        'data' => $data,
        'count' => count($data)
    ]);
    
} catch (Exception $e) {
    error_log("Fetch spreadsheet error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

/**
 * Find column index by multiple possible names
 */
function findColumnIndex($headers, $possibleNames) {
    foreach ($possibleNames as $name) {
        $index = array_search($name, $headers);
        if ($index !== false) {
            return $index;
        }
    }
    return false;
}

/**
 * Clean and format phone number
 */
function cleanPhoneNumber($phone) {
    // Remove all non-numeric characters except +
    $phone = preg_replace('/[^0-9+]/', '', trim($phone));
    
    // Remove leading zeros if country code is present
    if (substr($phone, 0, 1) === '+') {
        return $phone;
    }
    
    return $phone;
}
