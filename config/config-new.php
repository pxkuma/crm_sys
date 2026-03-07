<?php
/**
 * Hand Writers Publication CRM - Core Configuration
 * 
 * This file handles:
 * - Database connection
 * - Session management and authentication
 * - Security headers
 * - Helper functions
 */

// ============================================
// Session and Authentication Guard
// ============================================

if (session_status() !== PHP_SESSION_ACTIVE) {
    // Configure secure session cookies
    $cookieParams = session_get_cookie_params();
    session_set_cookie_params([
        'lifetime' => 0, // Session cookie (expires on browser close)
        'path' => $cookieParams['path'],
        'domain' => $cookieParams['domain'],
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Initialize rate limiting for failed logins
if (!isset($_SESSION['rate_limit'])) {
    $_SESSION['rate_limit'] = ['count' => 0, 'window_start' => time()];
}

/**
 * Check if user is authenticated
 * @return bool True if authenticated, false otherwise
 */
function isUserAuthenticated() {
    if (empty($_SESSION['auth_user'])) return false;
    
    // 2-hour inactivity timeout
    $now = time();
    $last = $_SESSION['last_activity'] ?? 0;
    if ($now - $last > 7200) { // 2 hours
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        return false;
    }
    $_SESSION['last_activity'] = $now;
    
    // Fingerprint check (user agent + IP prefix)
    $expected = $_SESSION['auth_fp'] ?? '';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $fp = hash('sha256', $ua . '|' . substr($ip, 0, 7));
    return hash_equals($expected, $fp);
}

/**
 * Enforce authentication for protected pages
 */
function enforceAuthentication() {
    $script = basename($_SERVER['PHP_SELF'] ?? '');
    $public = ['login.php', 'forgot_password.php', 'verify_otp.php', 'reset_password.php'];
    
    if (in_array($script, $public, true)) return; // Allow public pages
    if (defined('NO_AUTH') && NO_AUTH === true) return; // Allow explicitly
    if (isUserAuthenticated()) return;

    // If JSON endpoint, return 401 JSON, else redirect to login
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $isJson = stripos($accept, 'application/json') !== false || isset($_SERVER['HTTP_X_REQUESTED_WITH']);
    if ($isJson) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    } else {
        header('Location: login.php');
        exit;
    }
}

enforceAuthentication();

// ============================================
// Database Configuration
// ============================================

$db_host = 'db';
$db_name = 'crm_db';
$db_username = 'root';
$db_password = 'satyam';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_username, $db_password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    
    // If not authenticated, force login instead of exposing DB errors
    if (!isUserAuthenticated()) {
        header('Location: login.php');
        exit;
    }
    die("Database connection failed. Please try again later.");
}

// ============================================
// Helper Functions
// ============================================

/**
 * Extract country code from phone number
 * @param string $phone Full phone number with country code
 * @return array ['country_code' => string, 'phone_number' => string]
 */
function extractCountryCode($phone) {
    if (preg_match('/^(\+\d{1,4})(.*)$/', $phone, $matches)) {
        return ['country_code' => $matches[1], 'phone_number' => trim($matches[2])];
    }
    return ['country_code' => '', 'phone_number' => $phone];
}

/**
 * Generate unique customer ID
 * @param PDO $pdo Database connection
 * @return string Customer ID (e.g., CU0001, CU0002)
 */
function generateCustomerID($pdo) {
    do {
        $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING(customer_id, 3) AS UNSIGNED)) as max_id FROM customers WHERE customer_id LIKE 'CU%'");
        $result = $stmt->fetch();
        $next_number = ($result['max_id'] ?? 0) + 1;
        $customer_id = 'CU' . str_pad($next_number, 4, '0', STR_PAD_LEFT);
        
        $check_stmt = $pdo->prepare("SELECT customer_id FROM customers WHERE customer_id = ?");
        $check_stmt->execute([$customer_id]);
    } while ($check_stmt->rowCount() > 0);
    
    return $customer_id;
}

/**
 * Sanitize user input
 * @param string $data Raw input data
 * @return string Sanitized data
 */
function sanitizeInput($data) {
    return htmlspecialchars(stripslashes(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email address
 * @param string $email Email to validate
 * @return bool True if valid, false otherwise
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate phone number format
 * @param string $phone Phone number to validate
 * @return bool True if valid, false otherwise
 */
function isValidPhone($phone) {
    // Allow international format with + and digits
    return preg_match('/^\+?\d{10,15}$/', str_replace([' ', '-', '(', ')'], '', $phone));
}

/**
 * Format date for display
 * @param string $date Date string
 * @param string $format Output format
 * @return string Formatted date
 */
function formatDate($date, $format = 'Y-m-d H:i:s') {
    if (empty($date)) return '';
    try {
        $dt = new DateTime($date);
        return $dt->format($format);
    } catch (Exception $e) {
        return $date;
    }
}

/**
 * Log activity (for audit trail)
 * @param string $action Action performed
 * @param string $details Additional details
 */
function logActivity($action, $details = '') {
    $user = $_SESSION['auth_user'] ?? 'system';
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $timestamp = date('Y-m-d H:i:s');
    
    error_log("[$timestamp] User: $user | IP: $ip | Action: $action | Details: $details");
}

// ============================================
// Security Headers
// ============================================

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-XSS-Protection: 1; mode=block');

// ============================================
// Configuration Complete
// ============================================
?>
