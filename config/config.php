<?php
// Session and Authentication Guard
if (session_status() !== PHP_SESSION_ACTIVE) {
    // Ensure session cookie is session-only (expires on browser close)
    $cookieParams = session_get_cookie_params();
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $cookieParams['path'],
        'domain' => $cookieParams['domain'],
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Basic rate limiting for failed logins (session-scoped)
if (!isset($_SESSION['rate_limit'])) {
    $_SESSION['rate_limit'] = ['count' => 0, 'window_start' => time()];
}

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
    // Optional fingerprint check (user agent + ip prefix)
    $expected = $_SESSION['auth_fp'] ?? '';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $fp = hash('sha256', $ua . '|' . substr($ip, 0, 7));
    return hash_equals($expected, $fp);
}

function enforceAuthentication() {
    $script = basename($_SERVER['PHP_SELF'] ?? '');
    $public = ['login.php'];
    if (in_array($script, $public, true)) return; // allow login page
    if (defined('NO_AUTH') && NO_AUTH === true) return; // allow explicitly
    if (isUserAuthenticated()) return;

    // If JSON endpoint, return 401 JSON, else redirect to login
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $scriptPath = $_SERVER['PHP_SELF'] ?? '';
    $isApi = strpos($scriptPath, '/api/') !== false;
    $isJson = $isApi
        || stripos($accept, 'application/json') !== false
        || (stripos($script, '.php') !== false && isset($_SERVER['HTTP_X_REQUESTED_WITH']));
    if ($isJson) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    } else {
        header('Location: /pages/login.php');
        exit;
    }
}

enforceAuthentication();

// Database configuration
$db_host = 'db';
$db_name = 'crm_db';
$db_username = 'root';
$db_password = 'uytghjhg';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_username, $db_password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    // If not authenticated, force login instead of exposing DB errors
    if (!isUserAuthenticated()) {
        header('Location: /pages/login.php');
        exit;
    }
    die("Database connection failed. Please try again later.");
}

function extractCountryCode($phone) {
    if (preg_match('/^(\+\d{1,4})(.*)$/', $phone, $matches)) {
        return ['country_code' => $matches[1], 'phone_number' => trim($matches[2])];
    }
    return ['country_code' => '', 'phone_number' => $phone];
}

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

function sanitizeInput($data) {
    return htmlspecialchars(stripslashes(trim($data)));
}
?>
