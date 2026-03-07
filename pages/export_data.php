<?php
// Start session
session_start();

// Database connection
require_once __DIR__ . '/../config/config.php';

// Set page title
$pageTitle = "Export/Import Data";

// Optional: Add page-specific CSS
$additionalCSS = [
    'css/common.css'
];

// Optional: Add page-specific JavaScript
$additionalJS = [];

// Optional: Add inline JavaScript
$inlineJS = '
    document.addEventListener("DOMContentLoaded", function() {
        // Load trash stats for navigation
        async function loadTrashStats() {
            try {
                const response = await fetch("/api/get_trash_stats.php");
                const result = await response.json();
                
                if (result.success) {
                    const trashCount = result.stats.total_trashed || 0;
                    
                    // Update navigation menu trash count
                    const navTrashCount = document.getElementById("navTrashCount");
                    if (navTrashCount) {
                        navTrashCount.textContent = trashCount;
                    }
                }
            } catch (error) {
                console.error("Failed to load trash stats:", error);
            }
        }
        
        // Load trash stats on page load
        setTimeout(loadTrashStats, 100);
        
        // Refresh trash count every 30 seconds
        setInterval(loadTrashStats, 30000);
    });
';

// Handle export request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $export_format = $_POST['export_format'] ?? 'csv';
    $date_from = $_POST['date_from'] ?? '';
    $date_to = $_POST['date_to'] ?? '';
    $export_type = $_POST['export_type'] ?? 'all';
    
    // Validate dates
    if (!empty($date_from) && !empty($date_to)) {
        $date_from = date('Y-m-d', strtotime($date_from));
        $date_to = date('Y-m-d', strtotime($date_to));
    }
    
    // Build query based on export type and date range
    $where_conditions = [];
    $params = [];
    
    if (!empty($date_from) && !empty($date_to)) {
        $where_conditions[] = "c.created_date BETWEEN ? AND ?";
        $params[] = $date_from;
        $params[] = $date_to;
    }
    
    if ($export_type === 'projects_only') {
        $where_conditions[] = "p.id IS NOT NULL";
    }
    
    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    // Main query to get all data
    $query = "
        SELECT 
            c.id as customer_id,
            c.customer_id as customer_code,
            c.first_name,
            c.last_name,
            c.email,
            c.phone,
            c.country,
            c.intake_month as customer_intake_month,
            c.indexing_type as customer_indexing_type,
            c.created_date as customer_created_date,
            c.status as customer_status,
            c.lead_status,
            p.id as project_id,
            p.project_name,
            p.project_description,
            p.indexing_type as project_indexing_type,
            p.intake_source,
            p.intake_month as project_intake_month,
            p.project_status,
            p.created_date as project_created_date,
            p.priority_level as project_priority
        FROM customers c
        LEFT JOIN projects p ON c.customer_id = p.customer_id
        $where_clause
        ORDER BY c.created_date DESC, p.created_date DESC
    ";
    
    try {
        // Debug: Log the query and parameters
        error_log("Export Query: " . $query);
        error_log("Export Params: " . print_r($params, true));
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Debug: Log data count
        error_log("Export Data Count: " . count($data));
        
        // Generate filename
        $filename = 'handwriters_export_' . date('Y-m-d_H-i-s');
        if (!empty($date_from) && !empty($date_to)) {
            $filename .= '_' . $date_from . '_to_' . $date_to;
        }
        
        // Export based on format
        switch ($export_format) {
            case 'csv':
                exportToCSV($data, $filename);
                break;
            case 'google_sheets':
                exportToGoogleSheets($data, $filename);
                break;
            case 'pdf':
                exportToPDF($data, $filename, $date_from, $date_to);
                break;
            default:
                throw new Exception('Invalid export format: ' . $export_format);
        }
        
    } catch (Exception $e) {
        error_log("Export error: " . $e->getMessage());
        error_log("Export trace: " . $e->getTraceAsString());
        
        // Return JSON error instead of dying
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Export failed: ' . $e->getMessage()]);
        exit;
    }
}
include __DIR__ . '/../components/header.php';

function exportToCSV($data, $filename) {
    try {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        // Add BOM for UTF-8
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Headers
        $headers = [
            'Customer ID', 'Customer Code', 'First Name', 'Last Name', 'Email', 'Phone', 'Country',
            'Customer Intake Month', 'Customer Indexing Type', 'Customer Created Date', 'Customer Status',
            'Lead Status', 'Project ID', 'Project Name', 'Project Description',
            'Project Indexing Type', 'Intake Source', 'Project Intake Month', 'Project Status',
            'Project Created Date', 'Project Priority'
        ];
        fputcsv($output, $headers);
        
        // Data rows
        foreach ($data as $row) {
            fputcsv($output, array_values($row));
        }
        
        fclose($output);
        exit;
    } catch (Exception $e) {
        error_log("CSV Export error: " . $e->getMessage());
        throw $e;
    }
}

function exportToGoogleSheets($data, $filename) {
    try {
        // Clear any previous output
        if (ob_get_level()) {
            ob_end_clean();
        }
        
        // For Google Sheets, we'll create a CSV format that can be easily imported
        // This is the most compatible approach for Google Sheets
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '_for_google_sheets.csv"');
        header('Cache-Control: max-age=0');
        header('Cache-Control: max-age=1');
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
        header('Cache-Control: cache, must-revalidate');
        header('Pragma: public');
        
        $output = fopen('php://output', 'w');
        
        // Add BOM for UTF-8 to ensure proper encoding in Google Sheets
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Headers optimized for Google Sheets
        $headers = [
            'Customer ID', 'Customer Code', 'First Name', 'Last Name', 'Email', 'Phone', 'Country',
            'Customer Intake Month', 'Customer Indexing Type', 'Customer Created Date', 'Customer Status',
            'Lead Status', 'Project ID', 'Project Name', 'Project Description',
            'Project Indexing Type', 'Intake Source', 'Project Intake Month', 'Project Status',
            'Project Created Date', 'Project Priority'
        ];
        fputcsv($output, $headers);
        
        // Data rows with proper formatting for Google Sheets
        foreach ($data as $row) {
            $formatted_row = [];
            foreach ($row as $value) {
                // Format values for better Google Sheets compatibility
                $cleanValue = $value ?? '';
                
                // Convert dates to a format Google Sheets can recognize
                if (is_string($cleanValue) && preg_match('/^\d{4}-\d{2}-\d{2}/', $cleanValue)) {
                    // Convert MySQL datetime to Google Sheets format
                    $date = new DateTime($cleanValue);
                    $cleanValue = $date->format('Y-m-d H:i:s');
                }
                
                $formatted_row[] = $cleanValue;
            }
            fputcsv($output, $formatted_row);
        }
        
        fclose($output);
        exit;
    } catch (Exception $e) {
        error_log("Google Sheets Export error: " . $e->getMessage());
        throw $e;
    }
}

function exportToPDF($data, $filename, $date_from, $date_to) {
    // For now, we'll create a simple HTML file that can be printed as PDF
    // In production, you might want to use a library like TCPDF or mPDF
    
    $html = generatePDFHTML($data, $date_from, $date_to);
    
    // Set headers for HTML download (user can print as PDF)
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.html"');
    
    echo $html;
    exit;
}

function generatePDFHTML($data, $date_from, $date_to) {
    $date_range = '';
    if (!empty($date_from) && !empty($date_to)) {
        $date_range = "From: $date_from To: $date_to";
    }
    
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Hand Writers Publication - Data Export Report</title>
        <style>
            body { 
                font-family: Arial, sans-serif; 
                margin: 20px; 
                line-height: 1.6;
                color: #333;
            }
            .header { 
                text-align: center; 
                margin-bottom: 30px; 
                border-bottom: 3px solid #4e73df;
                padding-bottom: 20px;
            }
            .company-name {
                font-size: 28px;
                font-weight: bold;
                color: #4e73df;
                margin-bottom: 10px;
            }
            .report-title {
                font-size: 20px;
                color: #666;
                margin-bottom: 5px;
            }
            .date-range { 
                margin-bottom: 20px; 
                color: #666; 
                font-style: italic;
            }
            .summary-stats {
                background-color: #f8f9fc;
                padding: 15px;
                border-radius: 8px;
                margin-bottom: 25px;
                border-left: 4px solid #4e73df;
            }
            .stats-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 15px;
                margin-top: 10px;
            }
            .stat-item {
                text-align: center;
                padding: 10px;
                background-color: white;
                border-radius: 5px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }
            .stat-number {
                font-size: 24px;
                font-weight: bold;
                color: #4e73df;
            }
            .stat-label {
                font-size: 12px;
                color: #666;
                margin-top: 5px;
            }
            table { 
                width: 100%; 
                border-collapse: collapse; 
                margin-top: 20px; 
                font-size: 11px;
            }
            th, td { 
                border: 1px solid #ddd; 
                padding: 8px; 
                text-align: left; 
            }
            th { 
                background-color: #4e73df; 
                color: white;
                font-weight: bold;
                font-size: 12px;
            }
            tr:nth-child(even) {
                background-color: #f9f9f9;
            }
            .no-data { 
                text-align: center; 
                color: #666; 
                margin-top: 50px;
                font-style: italic;
            }
            .indexing-details {
                background-color: #e8f4fd;
                padding: 15px;
                border-radius: 8px;
                margin: 20px 0;
                border-left: 4px solid #17a2b8;
            }
            .indexing-title {
                font-weight: bold;
                color: #17a2b8;
                margin-bottom: 10px;
                font-size: 14px;
            }
            .indexing-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
                gap: 10px;
            }
            .indexing-item {
                background-color: white;
                padding: 8px;
                border-radius: 4px;
                text-align: center;
                font-size: 11px;
            }
            .footer {
                margin-top: 30px;
                text-align: center;
                color: #666;
                font-size: 12px;
                border-top: 1px solid #ddd;
                padding-top: 15px;
            }
            @media print {
                body { margin: 10px; }
                .header { page-break-after: avoid; }
                table { page-break-inside: avoid; }
            }
        </style>
    </head>
    <body>
        <div class="header">
            <div class="company-name">Hand Writers Publication</div>
            <div class="report-title">Customer & Project Data Export Report</div>
            <div class="date-range">' . $date_range . '</div>
        </div>
    ';
    
    if (empty($data)) {
        $html .= '<div class="no-data">No data found for the selected criteria.</div>';
    } else {
        // Calculate statistics
        $total_customers = count(array_unique(array_column($data, 'customer_id')));
        $total_projects = count(array_filter($data, function($row) { return !empty($row['project_id']); }));
        
        // Indexing statistics
        $indexing_stats = [];
        $lead_status_stats = [];
        $priority_stats = [];
        
        foreach ($data as $row) {
            // Customer indexing type
            if (!empty($row['customer_indexing_type'])) {
                $indexing_stats[$row['customer_indexing_type']] = ($indexing_stats[$row['customer_indexing_type']] ?? 0) + 1;
            }
            
            // Project indexing type
            if (!empty($row['project_indexing_type'])) {
                $indexing_stats[$row['project_indexing_type']] = ($indexing_stats[$row['project_indexing_type']] ?? 0) + 1;
            }
            
            // Lead status
            if (!empty($row['lead_status'])) {
                $lead_status_stats[$row['lead_status']] = ($lead_status_stats[$row['lead_status']] ?? 0) + 1;
            }
            
            // Priority
            if (!empty($row['project_priority'])) {
                $priority_stats[$row['project_priority']] = ($priority_stats[$row['project_priority']] ?? 0) + 1;
            }
        }
        
        // Summary statistics
        $html .= '
        <div class="summary-stats">
            <div class="indexing-title">📊 Export Summary</div>
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-number">' . $total_customers . '</div>
                    <div class="stat-label">Total Customers</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">' . $total_projects . '</div>
                    <div class="stat-label">Total Projects</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">' . count($data) . '</div>
                    <div class="stat-label">Total Records</div>
                </div>
            </div>
        </div>';
        
        // Indexing details section
        if (!empty($indexing_stats)) {
            $html .= '
            <div class="indexing-details">
                <div class="indexing-title">📚 Indexing Type Distribution</div>
                <div class="indexing-grid">';
            
            foreach ($indexing_stats as $type => $count) {
                $html .= '<div class="indexing-item"><strong>' . htmlspecialchars($type) . '</strong><br>' . $count . ' records</div>';
            }
            
            $html .= '</div></div>';
        }
        
        // Lead status distribution
        if (!empty($lead_status_stats)) {
            $html .= '
            <div class="indexing-details">
                <div class="indexing-title">🎯 Lead Status Distribution</div>
                <div class="indexing-grid">';
            
            foreach ($lead_status_stats as $status => $count) {
                $html .= '<div class="indexing-item"><strong>' . htmlspecialchars($status) . '</strong><br>' . $count . ' customers</div>';
            }
            
            $html .= '</div></div>';
        }
        
        // Priority distribution
        if (!empty($priority_stats)) {
            $html .= '
            <div class="indexing-details">
                <div class="indexing-title">⭐ Priority Level Distribution</div>
                <div class="indexing-grid">';
            
            foreach ($priority_stats as $priority => $count) {
                $html .= '<div class="indexing-item"><strong>' . htmlspecialchars($priority) . '</strong><br>' . $count . ' projects</div>';
            }
            
            $html .= '</div></div>';
        }
        
        // Main data table
        $html .= '<table>
            <thead>
                <tr>
                    <th>Customer ID</th>
                    <th>Customer Code</th>
                    <th>First Name</th>
                    <th>Last Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Country</th>
                    <th>Lead Status</th>
                    <th>Customer Indexing</th>
                    <th>Created Date</th>
                    <th>Project Name</th>
                    <th>Project Indexing</th>
                    <th>Project Status</th>
                    <th>Project Priority</th>
                    <th>Intake Source</th>
                </tr>
            </thead>
            <tbody>';
        
        foreach ($data as $row) {
            $html .= '<tr>
                <td>' . htmlspecialchars($row['customer_id'] ?? '') . '</td>
                <td>' . htmlspecialchars($row['customer_code'] ?? '') . '</td>
                <td>' . htmlspecialchars($row['first_name'] ?? '') . '</td>
                <td>' . htmlspecialchars($row['last_name'] ?? '') . '</td>
                <td>' . htmlspecialchars($row['email'] ?? '') . '</td>
                <td>' . htmlspecialchars($row['phone'] ?? '') . '</td>
                <td>' . htmlspecialchars($row['country'] ?? '') . '</td>
                <td>' . htmlspecialchars($row['lead_status'] ?? '') . '</td>
                <td>' . htmlspecialchars($row['customer_indexing_type'] ?? 'N/A') . '</td>
                <td>' . htmlspecialchars($row['customer_created_date'] ?? '') . '</td>
                <td>' . htmlspecialchars($row['project_name'] ?? '') . '</td>
                <td>' . htmlspecialchars($row['project_indexing_type'] ?? 'N/A') . '</td>
                <td>' . htmlspecialchars($row['project_status'] ?? '') . '</td>
                <td>' . htmlspecialchars($row['project_priority'] ?? '') . '</td>
                <td>' . htmlspecialchars($row['intake_source'] ?? '') . '</td>
            </tr>';
        }
        
        $html .= '</tbody></table>';
    }
    
    $html .= '
        <div class="footer">
            <p><strong>Generated on:</strong> ' . date('Y-m-d H:i:s') . '</p>
            <p><strong>Total Records:</strong> ' . count($data) . '</p>
            <p><strong>Report Type:</strong> Hand Writers Publication CRM Export</p>
            <p><em>This report contains customer and project data exported from the Hand Writers Publication CRM system.</em></p>
        </div>
    </body>
    </html>';
    
    return $html;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Export/Import Data - Hand Writers Publication CRM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        /* Export Page Specific Styles */
        .export-card {
            background: white;
            border-radius: 0.35rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            overflow: hidden;
        }
        
        .export-card:hover {
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.2);
            transform: translateY(-5px);
        }
        
        .export-icon {
            font-size: 4rem;
            background: linear-gradient(135deg, #4e73df 0%, #667eea 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 1rem;
            animation: pulse 2s infinite;
        }
        
        .format-option {
            border: 2px solid rgba(0, 0, 0, 0.1);
            border-radius: 0.35rem;
            padding: 2rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: white;
            position: relative;
            overflow: hidden;
        }
        
        .format-option:hover {
            border-color: #4e73df;
            background: linear-gradient(135deg, rgba(78, 115, 223, 0.05) 0%, rgba(102, 126, 234, 0.05) 100%);
            transform: translateY(-5px) scale(1.02);
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.2);
        }
        
        .format-option.selected {
            border-color: #4e73df;
            background: linear-gradient(135deg, rgba(78, 115, 223, 0.1) 0%, rgba(102, 126, 234, 0.1) 100%);
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(78, 115, 223, 0.2);
        }
        
        .format-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }
        
        .format-option:hover .format-icon {
            transform: scale(1.1) rotate(5deg);
        }
        
        .format-option.selected .format-icon {
            transform: scale(1.05);
        }
        
        .stats-card {
            background: linear-gradient(135deg, rgba(78, 115, 223, 0.1) 0%, rgba(102, 126, 234, 0.1) 100%);
            border-radius: 0.35rem;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.3s ease;
            border: 1px solid rgba(78, 115, 223, 0.2);
        }
        
        .stats-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.2);
        }
        
        .stats-number {
            font-size: 2.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, #4e73df 0%, #667eea 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }
        
        .stats-label {
            color: #858796;
            font-size: 0.9rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .btn-modern {
            padding: 1rem 2rem;
            border-radius: 0.35rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            border: none;
        }
        
        .btn-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.2);
        }
        
        .btn-primary-modern {
            background: linear-gradient(135deg, #4e73df 0%, #667eea 100%);
            color: white;
        }
        
        .btn-outline-modern {
            background: transparent;
            border: 2px solid #4e73df;
            color: #4e73df;
        }
        
        .btn-outline-modern:hover {
            background: #4e73df;
            color: white;
        }
        
        .form-control-modern {
            border: 2px solid rgba(0, 0, 0, 0.1);
            border-radius: 0.35rem;
            padding: 1rem;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }
        
        .form-control-modern:focus {
            outline: none;
            border-color: #4e73df;
            box-shadow: 0 0 0 3px rgba(78, 115, 223, 0.1);
            transform: translateY(-1px);
        }
        
        .form-label-modern {
            font-weight: 600;
            color: #5a5c69;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .quick-export-btn {
            padding: 1rem;
            border-radius: 0.35rem;
            border: 2px solid rgba(0, 0, 0, 0.1);
            background: white;
            color: #5a5c69;
            text-decoration: none;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            font-weight: 500;
        }
        
        .quick-export-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.2);
            color: #4e73df;
            border-color: #4e73df;
        }
        
        .quick-export-btn i {
            font-size: 1.2rem;
        }
        
        .tips-list {
            list-style: none;
            padding: 0;
        }
        
        .tips-list li {
            padding: 0.75rem 0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
        }
        
        .tips-list li:hover {
            background: rgba(78, 115, 223, 0.05);
            padding-left: 1rem;
        }
        
        .tips-list li:last-child {
            border-bottom: none;
        }
        
        .tips-list i {
            margin-right: 1rem;
            width: 20px;
            text-align: center;
        }
        
        .import-steps {
            background: linear-gradient(135deg, rgba(28, 200, 138, 0.1) 0%, rgba(54, 185, 204, 0.1) 100%);
            border-radius: 0.35rem;
            padding: 1.5rem;
            border-left: 4px solid #1cc88a;
        }
        
        .import-steps ol {
            margin: 0;
            padding-left: 1.5rem;
        }
        
        .import-steps li {
            padding: 0.5rem 0;
            color: #5a5c69;
        }
        
        .import-steps a {
            color: #4e73df;
            text-decoration: none;
            font-weight: 600;
        }
        
        .import-steps a:hover {
            text-decoration: underline;
        }
        
        /* Loading Animation */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.9);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        
        .loading-overlay.show {
            opacity: 1;
            visibility: visible;
        }
        
        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 4px solid rgba(78, 115, 223, 0.2);
            border-top: 4px solid #4e73df;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .format-option {
                padding: 1.5rem;
            }
            
            .format-icon {
                font-size: 2.5rem;
            }
            
            .stats-number {
                font-size: 2rem;
            }
            
            .btn-modern {
                padding: 0.75rem 1.5rem;
                font-size: 0.9rem;
            }
        }

        /* Export Page Specific Styles */
        .export-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: all var(--transition-speed) ease;
            overflow: hidden;
        }
        
        .export-card:hover {
            box-shadow: var(--shadow-hover);
            transform: translateY(-5px);
        }
        
        .export-icon {
            font-size: 4rem;
            background: linear-gradient(135deg, var(--primary-color) 0%, #667eea 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 1rem;
            animation: pulse 2s infinite;
        }
        
        .format-option {
            border: 2px solid rgba(0, 0, 0, 0.1);
            border-radius: var(--border-radius);
            padding: 2rem;
            text-align: center;
            cursor: pointer;
            transition: all var(--transition-speed) cubic-bezier(0.4, 0, 0.2, 1);
            background: white;
            position: relative;
            overflow: hidden;
        }
        
        .format-option::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(78, 115, 223, 0.1), transparent);
            transition: left 0.6s ease;
        }
        
        .format-option:hover {
            border-color: var(--primary-color);
            background: linear-gradient(135deg, rgba(78, 115, 223, 0.05) 0%, rgba(102, 126, 234, 0.05) 100%);
            transform: translateY(-5px) scale(1.02);
            box-shadow: var(--shadow-hover);
        }
        
        .format-option:hover::before {
            left: 100%;
        }
        
        .format-option.selected {
            border-color: var(--primary-color);
            background: linear-gradient(135deg, rgba(78, 115, 223, 0.1) 0%, rgba(102, 126, 234, 0.1) 100%);
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(78, 115, 223, 0.2);
        }
        
        .format-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            transition: all var(--transition-speed) ease;
        }
        
        .format-option:hover .format-icon {
            transform: scale(1.1) rotate(5deg);
        }
        
        .format-option.selected .format-icon {
            transform: scale(1.05);
        }
        
        .stats-card {
            background: linear-gradient(135deg, rgba(78, 115, 223, 0.1) 0%, rgba(102, 126, 234, 0.1) 100%);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            text-align: center;
            transition: all var(--transition-speed) ease;
            border: 1px solid rgba(78, 115, 223, 0.2);
        }
        
        .stats-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
        }
        
        .stats-number {
            font-size: 2.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, var(--primary-color) 0%, #667eea 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }
        
        .stats-label {
            color: var(--secondary-color);
            font-size: 0.9rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .btn-modern {
            padding: 1rem 2rem;
            border-radius: var(--border-radius);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all var(--transition-speed) ease;
            position: relative;
            overflow: hidden;
            border: none;
        }
        
        .btn-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.6s ease;
        }
        
        .btn-modern:hover::before {
            left: 100%;
        }
        
        .btn-modern:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }
        
        .btn-primary-modern {
            background: linear-gradient(135deg, var(--primary-color) 0%, #667eea 100%);
            color: white;
        }
        
        .btn-outline-modern {
            background: transparent;
            border: 2px solid var(--primary-color);
            color: var(--primary-color);
        }
        
        .btn-outline-modern:hover {
            background: var(--primary-color);
            color: white;
        }
        
        .form-control-modern {
            border: 2px solid rgba(0, 0, 0, 0.1);
            border-radius: var(--border-radius);
            padding: 1rem;
            font-size: 1rem;
            transition: all var(--transition-speed) ease;
            background: white;
        }
        
        .form-control-modern:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(78, 115, 223, 0.1);
            transform: translateY(-1px);
        }
        
        .form-label-modern {
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .quick-export-btn {
            padding: 1rem;
            border-radius: var(--border-radius);
            border: 2px solid rgba(0, 0, 0, 0.1);
            background: white;
            color: var(--dark-color);
            text-decoration: none;
            transition: all var(--transition-speed) ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            font-weight: 500;
        }
        
        .quick-export-btn:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
            color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .quick-export-btn i {
            font-size: 1.2rem;
        }
        
        .tips-list {
            list-style: none;
            padding: 0;
        }
        
        .tips-list li {
            padding: 0.75rem 0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            display: flex;
            align-items: center;
            transition: all var(--transition-speed) ease;
        }
        
        .tips-list li:hover {
            background: rgba(78, 115, 223, 0.05);
            padding-left: 1rem;
        }
        
        .tips-list li:last-child {
            border-bottom: none;
        }
        
        .tips-list i {
            margin-right: 1rem;
            width: 20px;
            text-align: center;
        }
        
        .import-steps {
            background: linear-gradient(135deg, rgba(28, 200, 138, 0.1) 0%, rgba(54, 185, 204, 0.1) 100%);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            border-left: 4px solid var(--success-color);
        }
        
        .import-steps ol {
            margin: 0;
            padding-left: 1.5rem;
        }
        
        .import-steps li {
            padding: 0.5rem 0;
            color: var(--dark-color);
        }
        
        .import-steps a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
        }
        
        .import-steps a:hover {
            text-decoration: underline;
        }
        
        /* Loading Animation */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.9);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            opacity: 0;
            visibility: hidden;
            transition: all var(--transition-speed) ease;
        }
        
        .loading-overlay.show {
            opacity: 1;
            visibility: visible;
        }
        
        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 4px solid rgba(78, 115, 223, 0.2);
            border-top: 4px solid var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .format-option {
                padding: 1.5rem;
            }
            
            .format-icon {
                font-size: 2.5rem;
            }
            
            .stats-number {
                font-size: 2rem;
            }
            
            .btn-modern {
                padding: 0.75rem 1.5rem;
                font-size: 0.9rem;
            }
        }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <?php include __DIR__ . '/../components/navigation.php'; ?>

            <div id="content-wrapper" class="p-4">
                <div class="row topbar mb-4">
                    <div class="col">
                        <div class="d-flex justify-content-between align-items-center py-3">
                            <h1 class="h3 mb-0 text-gray-800">Export/Import Data & Reports</h1>
                            <div class="d-flex align-items-center gap-2">
                                <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#csvImportModal">
                                    <i class="fas fa-file-csv me-1"></i> Import CSV
                                </button>
                                <button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#resetDatabaseModal">
                                    <i class="fas fa-trash-alt me-1"></i> Reset Database
                                </button>
                                <a href="/pages/index.php" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Loading Overlay -->
                <div class="loading-overlay" id="loadingOverlay">
                    <div class="loading-spinner"></div>
                </div>

        <div class="row g-4">
        <!-- Export Configuration Card -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-cog me-2"></i>Export/Import Configuration
                    </h6>
                </div>
                <div class="card-body">
                    <form id="exportForm" method="POST">
                        <!-- Export Type -->
                        <div class="mb-4">
                            <label class="form-label">Export Type</label>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="export_type" id="all_data" value="all" checked>
                                        <label class="form-check-label" for="all_data">
                                            <i class="fas fa-database me-2 text-primary"></i> All Data
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="export_type" id="customers_only" value="customers_only">
                                        <label class="form-check-label" for="customers_only">
                                            <i class="fas fa-users me-2 text-success"></i> Customers Only
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="export_type" id="projects_only" value="projects_only">
                                        <label class="form-check-label" for="projects_only">
                                            <i class="fas fa-project-diagram me-2 text-info"></i> Projects Only
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Date Range -->
                        <div class="mb-4">
                            <label class="form-label">Date Range (Optional)</label>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="date_from" class="form-label">From Date</label>
                                    <input type="text" class="form-control" id="date_from" name="date_from" placeholder="Select start date">
                                </div>
                                <div class="col-md-6">
                                    <label for="date_to" class="form-label">To Date</label>
                                    <input type="text" class="form-control" id="date_to" name="date_to" placeholder="Select end date">
                                </div>
                            </div>
                            <small class="text-muted">Leave empty to export all data</small>
                        </div>

                        <!-- File Format -->
                        <div class="mb-4">
                            <label class="form-label">Export Format</label>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <div class="format-option" data-format="csv">
                                        <div class="format-icon text-success">
                                            <i class="fas fa-file-csv"></i>
                                        </div>
                                        <h6 class="mb-2">CSV</h6>
                                        <small class="text-muted">Comma Separated Values</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="format-option" data-format="google_sheets">
                                        <div class="format-icon text-primary">
                                            <i class="fab fa-google-drive"></i>
                                        </div>
                                        <h6 class="mb-2">Google Sheets</h6>
                                        <small class="text-muted">Import to Google Sheets</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="format-option" data-format="pdf">
                                        <div class="format-icon text-danger">
                                            <i class="fas fa-file-pdf"></i>
                                        </div>
                                        <h6 class="mb-2">HTML Report</h6>
                                        <small class="text-muted">Printable HTML Report</small>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" name="export_format" id="export_format" value="csv">
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-download me-2"></i>Export Data
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Export Information Card -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-info-circle me-2"></i>Export/Import Information
                    </h6>
                </div>
                <div class="card-body">
                    <div class="text-center mb-4">
                        <i class="export-icon fas fa-download"></i>
                    </div>
                    
                    <!-- Live Statistics -->
                    <div id="exportStats" class="mb-4">
                        <div class="row g-3 text-center">
                            <div class="col-6">
                                <div class="stats-card">
                                    <div class="stats-number" id="totalCustomers">-</div>
                                    <div class="stats-label">Total Customers</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="stats-card">
                                    <div class="stats-number" id="totalProjects">-</div>
                                    <div class="stats-label">Total Projects</div>
                                </div>
                            </div>
                        </div>
                        <div class="row g-3 text-center mt-3">
                            <div class="col-12">
                                <div class="stats-card">
                                    <div class="stats-number" id="recentCustomers">-</div>
                                    <div class="stats-label">New This Month</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <h6 class="mb-3">What gets exported?</h6>
                    <ul class="tips-list">
                        <li><i class="fas fa-check text-success"></i>Customer information</li>
                        <li><i class="fas fa-check text-success"></i>Project details</li>
                        <li><i class="fas fa-check text-success"></i>Lead status & priority</li>
                        <li><i class="fas fa-check text-success"></i>Contact information</li>
                        <li><i class="fas fa-check text-success"></i>Creation dates</li>
                    </ul>
                    
                    <hr class="my-4">
                    
                    <h6 class="mb-3">Export Tips:</h6>
                    <ul class="tips-list">
                        <li><i class="fas fa-lightbulb text-warning"></i>Use date range for specific periods</li>
                        <li><i class="fas fa-lightbulb text-warning"></i>CSV is best for data analysis</li>
                        <li><i class="fas fa-lightbulb text-warning"></i>Google Sheets format is optimized for import</li>
                        <li><i class="fas fa-lightbulb text-warning"></i>HTML Report can be printed as PDF</li>
                        <li><i class="fas fa-lightbulb text-warning"></i>Google Sheets files include UTF-8 BOM for proper encoding</li>
                    </ul>
                    
                    <hr class="my-4">
                    
                    <div class="import-steps">
                        <h6 class="mb-3">How to Import to Google Sheets:</h6>
                        <ol class="small">
                            <li>Download the Google Sheets format file</li>
                            <li>Go to <a href="https://sheets.google.com" target="_blank">sheets.google.com</a></li>
                            <li>Click "Blank" to create a new sheet</li>
                            <li>Go to File → Import → Upload</li>
                            <li>Select your downloaded CSV file</li>
                            <li>Choose "Replace spreadsheet" or "Create new spreadsheet"</li>
                            <li>Click "Import data"</li>
                        </ol>
                    </div>
                </div>
            </div>

            <!-- Import from Spreadsheet Card -->
            <div class="card mt-4">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold text-success">
                        <i class="fas fa-file-upload me-2"></i>Import from Spreadsheet
                    </h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="spreadsheet_link" class="form-label">Spreadsheet Link</label>
                        <input type="text" class="form-control" id="spreadsheet_link" placeholder="Paste Google Sheets or CSV link here">
                        <small class="text-muted">Supports Google Sheets (public) or direct CSV links</small>
                    </div>
                    <button type="button" class="btn btn-success w-100" onclick="fetchSpreadsheetData()">
                        <i class="fas fa-download me-2"></i>Fetch Data
                    </button>
                    
                    <!-- Mobile Numbers Table -->
                    <div id="mobileNumbersSection" class="mt-4" style="display: none;">
                        <h6 class="mb-3">Mobile Numbers Found</h6>
                        <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                            <table class="table table-sm table-hover">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th>
                                            <input type="checkbox" id="selectAllMobile" onclick="toggleAllMobileNumbers()">
                                        </th>
                                        <th>#</th>
                                        <th>Mobile Number</th>
                                        <th>First Name</th>
                                        <th>Last Name</th>
                                        <th>Email</th>
                                    </tr>
                                </thead>
                                <tbody id="mobileNumbersTable">
                                    <!-- Data will be populated here -->
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">
                            <button type="button" class="btn btn-primary w-100" onclick="importSelectedData()">
                                <i class="fas fa-upload me-2"></i>Import Selected (<span id="selectedCount">0</span>)
                            </button>
                        </div>
                    </div>
                    
                    <!-- Import Progress -->
                    <div id="importProgress" class="mt-3" style="display: none;">
                        <div class="progress">
                            <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%" id="importProgressBar"></div>
                        </div>
                        <p class="text-center mt-2 mb-0" id="importStatus">Importing...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        // Modern Export Page JavaScript
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize date pickers with modern styling
            flatpickr("#date_from", {
                dateFormat: "Y-m-d",
                placeholder: "Select start date",
                theme: "light",
                allowInput: true
            });
            
            flatpickr("#date_to", {
                dateFormat: "Y-m-d",
                placeholder: "Select end date",
                theme: "light",
                allowInput: true
            });

            // Format selection with animations
            document.querySelectorAll('.format-option').forEach(option => {
                option.addEventListener('click', function() {
                    // Remove selected class from all options
                    document.querySelectorAll('.format-option').forEach(opt => {
                        opt.classList.remove('selected');
                        opt.style.transform = 'scale(1)';
                    });
                    
                    // Add selected class to clicked option
                    this.classList.add('selected');
                    this.style.transform = 'scale(1.05)';
                    
                    // Update hidden input
                    document.getElementById('export_format').value = this.dataset.format;
                    
                    // Add click animation
                    this.style.transform = 'scale(0.95)';
                    setTimeout(() => {
                        this.style.transform = 'scale(1.05)';
                    }, 150);
                });
            });

            // Set default selection
            document.querySelector('.format-option[data-format="csv"]').classList.add('selected');

            // Quick export function with loading animation
            window.quickExport = function(format, type) {
                // Show loading overlay
                const loadingOverlay = document.getElementById('loadingOverlay');
                loadingOverlay.classList.add('show');
                
                // Set form values
                document.getElementById('export_format').value = format;
                document.querySelector(`input[name="export_type"][value="${type}"]`).checked = true;
                
                // Submit form after short delay for animation
                setTimeout(() => {
                    document.getElementById('exportForm').submit();
                }, 500);
            };

            // Load export statistics with animation
            async function loadExportStats() {
                try {
                    const response = await fetch('/api/get_export_stats.php');
                    const result = await response.json();
                    
                    if (result.success) {
                        // Animate numbers
                        animateNumber('totalCustomers', result.stats.total_customers);
                        animateNumber('totalProjects', result.stats.total_projects);
                        animateNumber('recentCustomers', result.stats.recent_customers);
                    }
                } catch (error) {
                    console.error('Error loading export stats:', error);
                }
            }
            
            // Animate number counting
            function animateNumber(elementId, targetNumber) {
                const element = document.getElementById(elementId);
                const startNumber = 0;
                const duration = 1000;
                const increment = targetNumber / (duration / 16);
                let currentNumber = startNumber;
                
                const timer = setInterval(() => {
                    currentNumber += increment;
                    if (currentNumber >= targetNumber) {
                        currentNumber = targetNumber;
                        clearInterval(timer);
                    }
                    element.textContent = Math.floor(currentNumber);
                }, 16);
            }
            
            // Load stats on page load
            loadExportStats();
            
            // Enhanced form validation with modern UI
            document.getElementById('exportForm').addEventListener('submit', function(e) {
                const dateFrom = document.getElementById('date_from').value;
                const dateTo = document.getElementById('date_to').value;
                
                if (dateFrom && dateTo) {
                    const fromDate = new Date(dateFrom);
                    const toDate = new Date(dateTo);
                    
                    if (fromDate > toDate) {
                        e.preventDefault();
                        
                        // Show modern error message
                        showNotification('Start date cannot be after end date!', 'error');
                        return false;
                    }
                }
                
                // Show loading state with modern animation
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                
                submitBtn.innerHTML = '<div class="loading me-2"></div>Exporting...';
                submitBtn.disabled = true;
                submitBtn.style.transform = 'scale(0.95)';
                
                // Show loading overlay
                const loadingOverlay = document.getElementById('loadingOverlay');
                loadingOverlay.classList.add('show');
                
                // Re-enable button after 10 seconds (in case of error)
                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                    submitBtn.style.transform = 'scale(1)';
                    loadingOverlay.classList.remove('show');
                }, 10000);
            });
            
            // Add hover effects to format options
            document.querySelectorAll('.format-option').forEach(option => {
                option.addEventListener('mouseenter', function() {
                    if (!this.classList.contains('selected')) {
                        this.style.transform = 'translateY(-5px) scale(1.02)';
                    }
                });
                
                option.addEventListener('mouseleave', function() {
                    if (!this.classList.contains('selected')) {
                        this.style.transform = 'translateY(0) scale(1)';
                    } else {
                        this.style.transform = 'translateY(-3px) scale(1.05)';
                    }
                });
            });
            
            // Import from Spreadsheet functionality
            let spreadsheetData = [];
            
            window.fetchSpreadsheetData = async function() {
                const link = document.getElementById('spreadsheet_link').value.trim();
                
                if (!link) {
                    showNotification('Please enter a spreadsheet link', 'error');
                    return;
                }
                
                // Show loading
                const loadingOverlay = document.getElementById('loadingOverlay');
                loadingOverlay.classList.add('show');
                
                try {
                    const response = await fetch('/api/fetch_spreadsheet_data.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({ link: link })
                    });
                    
                    const result = await response.json();
                    
                    if (result.success && result.data) {
                        spreadsheetData = result.data;
                        displayMobileNumbers(result.data);
                        showNotification('Data fetched successfully!', 'success');
                    } else {
                        showNotification(result.message || 'Failed to fetch data', 'error');
                    }
                } catch (error) {
                    console.error('Error fetching spreadsheet:', error);
                    showNotification('Error fetching spreadsheet data', 'error');
                } finally {
                    loadingOverlay.classList.remove('show');
                }
            };
            
            function displayMobileNumbers(data) {
                const tbody = document.getElementById('mobileNumbersTable');
                const section = document.getElementById('mobileNumbersSection');
                
                tbody.innerHTML = '';
                
                data.forEach((row, index) => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>
                            <input type="checkbox" class="mobile-checkbox" data-index="${index}" onchange="updateSelectedCount()">
                        </td>
                        <td>${index + 1}</td>
                        <td><strong>${row.phone || 'N/A'}</strong></td>
                        <td>${row.first_name || ''}</td>
                        <td>${row.last_name || ''}</td>
                        <td>${row.email || ''}</td>
                    `;
                    tbody.appendChild(tr);
                });
                
                section.style.display = 'block';
                updateSelectedCount();
            }
            
            window.toggleAllMobileNumbers = function() {
                const selectAll = document.getElementById('selectAllMobile');
                const checkboxes = document.querySelectorAll('.mobile-checkbox');
                
                checkboxes.forEach(cb => {
                    cb.checked = selectAll.checked;
                });
                
                updateSelectedCount();
            };
            
            function updateSelectedCount() {
                const checkboxes = document.querySelectorAll('.mobile-checkbox:checked');
                document.getElementById('selectedCount').textContent = checkboxes.length;
            }
            
            window.importSelectedData = async function() {
                const checkboxes = document.querySelectorAll('.mobile-checkbox:checked');
                
                if (checkboxes.length === 0) {
                    showNotification('Please select at least one entry to import', 'error');
                    return;
                }
                
                const selectedData = Array.from(checkboxes).map(cb => {
                    const index = parseInt(cb.dataset.index);
                    return spreadsheetData[index];
                });
                
                // Show progress
                const progressSection = document.getElementById('importProgress');
                const progressBar = document.getElementById('importProgressBar');
                const statusText = document.getElementById('importStatus');
                
                progressSection.style.display = 'block';
                progressBar.style.width = '0%';
                statusText.textContent = 'Starting import...';
                
                try {
                    const response = await fetch('/api/import_spreadsheet_data.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({ data: selectedData })
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        progressBar.style.width = '100%';
                        progressBar.classList.remove('progress-bar-animated');
                        progressBar.classList.add('bg-success');
                        statusText.textContent = `Successfully imported ${result.imported} of ${selectedData.length} records`;
                        
                        showNotification(`Import completed! ${result.imported} records added.`, 'success');
                        
                        // Clear the table after 3 seconds
                        setTimeout(() => {
                            document.getElementById('mobileNumbersSection').style.display = 'none';
                            document.getElementById('spreadsheet_link').value = '';
                            progressSection.style.display = 'none';
                            progressBar.classList.add('progress-bar-animated');
                            progressBar.classList.remove('bg-success');
                            spreadsheetData = [];
                        }, 3000);
                    } else {
                        throw new Error(result.message || 'Import failed');
                    }
                } catch (error) {
                    console.error('Import error:', error);
                    progressBar.classList.remove('progress-bar-animated');
                    progressBar.classList.add('bg-danger');
                    statusText.textContent = 'Import failed: ' + error.message;
                    showNotification('Import failed: ' + error.message, 'error');
                }
            };
            
            // Add intersection observer for scroll animations
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('fade-in');
                    }
                });
            }, observerOptions);
            
            // Observe all cards
            document.querySelectorAll('.content-card').forEach(el => {
                observer.observe(el);
            });
        });
        
        // Modern notification system
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            
            let bgColor = '#4e73df';
            let icon = 'info-circle';
            
            if (type === 'error') {
                bgColor = '#e74a3b';
                icon = 'exclamation-circle';
            } else if (type === 'success') {
                bgColor = '#1cc88a';
                icon = 'check-circle';
            }
            
            notification.innerHTML = `
                <div class="notification-content">
                    <i class="fas fa-${icon}"></i>
                    <span>${message}</span>
                </div>
            `;
            
            // Add notification styles
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: ${bgColor};
                color: white;
                padding: 1rem 1.5rem;
                border-radius: var(--border-radius);
                box-shadow: var(--shadow-hover);
                z-index: 10000;
                transform: translateX(100%);
                transition: all var(--transition-speed) ease;
            `;
            
            document.body.appendChild(notification);
            
            // Animate in
            setTimeout(() => {
                notification.style.transform = 'translateX(0)';
            }, 100);
            
            // Remove after 3 seconds
            setTimeout(() => {
                notification.style.transform = 'translateX(100%)';
                setTimeout(() => {
                    notification.remove();
                }, 300);
            }, 3000);
        }
    </script>

    <!-- Reset Database Modal -->
    <div class="modal fade" id="resetDatabaseModal" tabindex="-1" aria-labelledby="resetDatabaseModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-danger">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="resetDatabaseModalLabel">
                        <i class="fas fa-exclamation-triangle me-2"></i>Reset Database - DANGER ZONE
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger mb-4">
                        <h6 class="alert-heading"><i class="fas fa-skull-crossbones me-2"></i>⚠️ WARNING: IRREVERSIBLE ACTION</h6>
                        <p class="mb-0">This will <strong>PERMANENTLY DELETE ALL DATA</strong> from the database including:</p>
                        <ul class="mb-0 mt-2">
                            <li>All customers</li>
                            <li>All projects</li>
                            <li>All followups</li>
                            <li>All reminders</li>
                        </ul>
                        <p class="mb-0 mt-2 fw-bold text-danger">⚠️ This action CANNOT be undone!</p>
                    </div>

                    <div class="mb-4">
                        <p class="fw-bold">To confirm this action, please type <code class="bg-dark text-white px-2 py-1">Reset</code> in the box below:</p>
                        <input type="text" class="form-control form-control-lg text-center font-monospace" id="resetConfirmationInput" placeholder="Type: Reset" autocomplete="off">
                        <small class="text-muted">Case sensitive - must be exactly "Reset"</small>
                    </div>

                    <div id="resetProgress" style="display: none;">
                        <div class="progress mb-2">
                            <div class="progress-bar progress-bar-striped progress-bar-animated bg-danger" role="progressbar" style="width: 100%"></div>
                        </div>
                        <p class="text-center mb-0">Processing reset...</p>
                    </div>

                    <div id="resetResults" style="display: none;">
                        <div class="alert" id="resetResultsAlert">
                            <h6 class="alert-heading" id="resetResultsTitle"></h6>
                            <div id="resetResultsContent"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmResetBtn" onclick="performDatabaseReset()" disabled>
                        <i class="fas fa-trash-alt me-2"></i>Confirm Reset
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Enable/disable reset button based on confirmation text
        document.getElementById('resetConfirmationInput')?.addEventListener('input', function(e) {
            const confirmBtn = document.getElementById('confirmResetBtn');
            if (e.target.value === 'Reset') {
                confirmBtn.disabled = false;
                confirmBtn.classList.remove('btn-danger');
                confirmBtn.classList.add('btn-danger', 'pulse-danger');
            } else {
                confirmBtn.disabled = true;
                confirmBtn.classList.remove('pulse-danger');
            }
        });

        // Reset modal when closed
        document.getElementById('resetDatabaseModal')?.addEventListener('hidden.bs.modal', function() {
            document.getElementById('resetConfirmationInput').value = '';
            document.getElementById('confirmResetBtn').disabled = true;
            document.getElementById('resetProgress').style.display = 'none';
            document.getElementById('resetResults').style.display = 'none';
        });

        async function performDatabaseReset() {
            const confirmationText = document.getElementById('resetConfirmationInput').value;
            
            if (confirmationText !== 'Reset') {
                showNotification('Please type "Reset" exactly to confirm', 'error');
                return;
            }

            // Double confirmation
            if (!confirm('Are you ABSOLUTELY SURE you want to delete ALL data? This cannot be undone!')) {
                return;
            }

            const progressSection = document.getElementById('resetProgress');
            const resultsSection = document.getElementById('resetResults');
            const confirmBtn = document.getElementById('confirmResetBtn');

            // Show progress
            progressSection.style.display = 'block';
            resultsSection.style.display = 'none';
            confirmBtn.disabled = true;

            try {
                const response = await fetch('/api/reset_database.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        confirmationText: confirmationText
                    })
                });

                const result = await response.json();

                // Hide progress
                progressSection.style.display = 'none';

                if (result.success) {
                    showResetResults(result, true);
                    showNotification('Database reset successfully', 'success');
                    
                    // Reload page after 2 seconds
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                } else {
                    showResetResults(result, false);
                    showNotification(result.message, 'error');
                }

            } catch (error) {
                progressSection.style.display = 'none';
                console.error('Reset error:', error);
                showNotification('Reset failed: ' + error.message, 'error');
            }
        }

        function showResetResults(result, isSuccess) {
            const resultsSection = document.getElementById('resetResults');
            const resultsAlert = document.getElementById('resetResultsAlert');
            const resultsTitle = document.getElementById('resetResultsTitle');
            const resultsContent = document.getElementById('resetResultsContent');

            // Set alert style
            resultsAlert.className = 'alert ' + (isSuccess ? 'alert-success' : 'alert-danger');

            // Set title
            resultsTitle.innerHTML = '<i class="fas fa-' + (isSuccess ? 'check-circle' : 'exclamation-circle') + ' me-2"></i>' + 
                                     (isSuccess ? 'Database Reset Complete' : 'Reset Failed');

            // Build content
            let content = '';
            if (result.deletedCounts) {
                content += '<p class="mb-2">Deleted Records:</p><ul class="mb-0">';
                for (const [table, count] of Object.entries(result.deletedCounts)) {
                    content += `<li><strong>${table}:</strong> ${count} records</li>`;
                }
                content += '</ul>';
                content += `<p class="mt-2 fw-bold">Total: ${result.totalDeleted} records deleted</p>`;
            } else if (result.message) {
                content += `<p class="mb-0">${result.message}</p>`;
            }
            
            // Show warnings if any
            if (result.warnings && result.warnings.length > 0) {
                content += '<hr><p class="mb-2 text-warning"><strong>Warnings:</strong></p><ul class="small mb-0">';
                result.warnings.forEach(warning => {
                    content += `<li>${warning}</li>`;
                });
                content += '</ul>';
            }

            resultsContent.innerHTML = content;
            resultsSection.style.display = 'block';
        }

        // Add pulse animation for danger button
        const style = document.createElement('style');
        style.textContent = `
            .pulse-danger {
                animation: pulse-danger 1.5s infinite;
            }
            @keyframes pulse-danger {
                0%, 100% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7); }
                50% { box-shadow: 0 0 0 10px rgba(220, 53, 69, 0); }
            }
        `;
        document.head.appendChild(style);
    </script>

    <!-- CSV Import Modal -->
    <div class="modal fade" id="csvImportModal" tabindex="-1" aria-labelledby="csvImportModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="csvImportModalLabel">
                        <i class="fas fa-file-csv me-2"></i>Import Customers from CSV
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Instructions -->
                    <div class="alert alert-info mb-4">
                        <h6 class="alert-heading"><i class="fas fa-info-circle me-2"></i>Import Instructions</h6>
                        <ul class="mb-0 small">
                            <li><strong>Required Column:</strong> Phone/Mobile number</li>
                            <li><strong>Optional Columns:</strong> First Name, Last Name, Email, Country</li>
                            <li><strong>Auto-Generated:</strong> Customer ID (e.g., CU0044, CU0045)</li>
                            <li><strong>Default Values:</strong> Status = 'prospect', Lead Status = 'New Lead'</li>
                            <li><strong>Phone Format:</strong> Only numbers and '+' sign allowed</li>
                            <li><strong>Duplicates:</strong> Entries with existing phone numbers will be skipped</li>
                        </ul>
                    </div>

                    <!-- CSV Example -->
                    <div class="mb-4">
                        <h6>CSV Format Example:</h6>
                        <div class="bg-light p-3 rounded">
                            <code style="white-space: pre;">First Name,Last Name,Email,Phone,Country
John,Doe,john@example.com,+1234567890,USA
Jane,Smith,jane@example.com,9876543210,UK</code>
                        </div>
                    </div>

                    <!-- Tab Navigation -->
                    <ul class="nav nav-tabs mb-3" id="importTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="paste-tab" data-bs-toggle="tab" data-bs-target="#paste-content" type="button" role="tab">
                                <i class="fas fa-clipboard me-1"></i> Paste CSV
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="upload-tab" data-bs-toggle="tab" data-bs-target="#upload-content" type="button" role="tab">
                                <i class="fas fa-upload me-1"></i> Upload File
                            </button>
                        </li>
                    </ul>

                    <!-- Tab Content -->
                    <div class="tab-content" id="importTabContent">
                        <!-- Paste CSV Tab -->
                        <div class="tab-pane fade show active" id="paste-content" role="tabpanel">
                            <div class="mb-3">
                                <label for="csvTextarea" class="form-label">Paste CSV Data:</label>
                                <textarea class="form-control font-monospace" id="csvTextarea" rows="8" placeholder="First Name,Last Name,Email,Phone,Country
John,Doe,john@example.com,+1234567890,USA"></textarea>
                            </div>
                            <button type="button" class="btn btn-success w-100" onclick="importFromText()">
                                <i class="fas fa-check me-2"></i>Import Data
                            </button>
                        </div>

                        <!-- Upload File Tab -->
                        <div class="tab-pane fade" id="upload-content" role="tabpanel">
                            <div class="mb-3">
                                <label for="csvFileInput" class="form-label">Select CSV File:</label>
                                <input type="file" class="form-control" id="csvFileInput" accept=".csv,.txt">
                                <div class="form-text">Maximum file size: 5MB</div>
                            </div>
                            <button type="button" class="btn btn-success w-100" onclick="importFromFile()">
                                <i class="fas fa-upload me-2"></i>Upload & Import
                            </button>
                        </div>
                    </div>

                    <!-- Import Progress -->
                    <div id="csvImportProgress" class="mt-4" style="display: none;">
                        <div class="progress mb-2">
                            <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: 100%" id="csvImportProgressBar"></div>
                        </div>
                        <p class="text-center mb-0" id="csvImportStatus">Processing...</p>
                    </div>

                    <!-- Import Results -->
                    <div id="csvImportResults" class="mt-4" style="display: none;">
                        <div class="alert" id="csvImportResultsAlert">
                            <h6 class="alert-heading" id="csvImportResultsTitle"></h6>
                            <div id="csvImportResultsContent"></div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // CSV Import Functions
        async function importFromText() {
            const csvText = document.getElementById('csvTextarea').value.trim();
            
            if (!csvText) {
                showNotification('Please paste CSV data', 'error');
                return;
            }
            
            await performImport(csvText, 'Pasted Data');
        }
        
        async function importFromFile() {
            const fileInput = document.getElementById('csvFileInput');
            const file = fileInput.files[0];
            
            if (!file) {
                showNotification('Please select a CSV file', 'error');
                return;
            }
            
            // Check file size (5MB limit)
            if (file.size > 5 * 1024 * 1024) {
                showNotification('File size exceeds 5MB limit', 'error');
                return;
            }
            
            // Read file content
            const reader = new FileReader();
            reader.onload = async function(e) {
                const csvText = e.target.result;
                await performImport(csvText, file.name);
            };
            reader.onerror = function() {
                showNotification('Error reading file', 'error');
            };
            reader.readAsText(file);
        }
        
        async function performImport(csvText, fileName) {
            const progressSection = document.getElementById('csvImportProgress');
            const resultsSection = document.getElementById('csvImportResults');
            const statusText = document.getElementById('csvImportStatus');
            
            // Show progress
            progressSection.style.display = 'block';
            resultsSection.style.display = 'none';
            statusText.textContent = 'Importing customers...';
            
            try {
                const response = await fetch('/api/import_csv.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        csvText: csvText,
                        fileName: fileName
                    })
                });
                
                const result = await response.json();
                
                // Hide progress
                progressSection.style.display = 'none';
                
                if (result.success) {
                    // Show success results
                    showImportResults(result, true);
                    showNotification(result.message, 'success');
                    
                    // Clear inputs
                    document.getElementById('csvTextarea').value = '';
                    document.getElementById('csvFileInput').value = '';
                } else {
                    showImportResults(result, false);
                    showNotification(result.message, 'error');
                }
                
            } catch (error) {
                progressSection.style.display = 'none';
                console.error('Import error:', error);
                showNotification('Import failed: ' + error.message, 'error');
            }
        }
        
        function showImportResults(result, isSuccess) {
            const resultsSection = document.getElementById('csvImportResults');
            const resultsAlert = document.getElementById('csvImportResultsAlert');
            const resultsTitle = document.getElementById('csvImportResultsTitle');
            const resultsContent = document.getElementById('csvImportResultsContent');
            
            // Set alert style
            resultsAlert.className = 'alert ' + (isSuccess ? 'alert-success' : 'alert-danger');
            
            // Set title
            resultsTitle.innerHTML = '<i class="fas fa-' + (isSuccess ? 'check-circle' : 'exclamation-circle') + ' me-2"></i>' + 
                                     (isSuccess ? 'Import Completed' : 'Import Failed');
            
            // Build content
            let content = '<div class="row text-center mb-3">';
            if (result.imported !== undefined) {
                content += `
                    <div class="col-4">
                        <div class="fw-bold text-success" style="font-size: 1.5rem;">${result.imported}</div>
                        <small class="text-muted">Imported</small>
                    </div>
                    <div class="col-4">
                        <div class="fw-bold text-warning" style="font-size: 1.5rem;">${result.skipped}</div>
                        <small class="text-muted">Skipped</small>
                    </div>
                    <div class="col-4">
                        <div class="fw-bold text-info" style="font-size: 1.5rem;">${result.total}</div>
                        <small class="text-muted">Total</small>
                    </div>
                `;
            }
            content += '</div>';
            
            // Show errors if any
            if (result.errors && result.errors.length > 0) {
                content += '<div class="mt-3"><h6>Issues Found:</h6><ul class="small mb-0">';
                result.errors.slice(0, 10).forEach(error => {
                    content += '<li>' + error + '</li>';
                });
                if (result.errors.length > 10) {
                    content += '<li><em>... and ' + (result.errors.length - 10) + ' more</em></li>';
                }
                content += '</ul></div>';
            }
            
            resultsContent.innerHTML = content;
            resultsSection.style.display = 'block';
        }
    </script>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../components/footer.php'; ?>
</body>
</html>
