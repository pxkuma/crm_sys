<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!isUserAuthenticated()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    $current_password = $_POST['current_password'] ?? '';
    $new_username = trim($_POST['new_username'] ?? '');
    $new_password = $_POST['new_password'] ?? '';

    error_log("Change credentials attempt - Username: $new_username, Password length: " . strlen($new_password));

    if ($new_username === '' || $new_password === '') {
        echo json_encode(['success' => false, 'message' => 'Username and password are required']);
        exit;
    }

    // Verify current password
    $creds = require __DIR__ . '/../config/credentials.php';
    $VALID_USERNAME = $creds['username'] ?? '';
    $VALID_PASSWORD_HASH = $creds['password_hash'] ?? '';

    error_log("Current password verification - Hash exists: " . (!empty($VALID_PASSWORD_HASH) ? 'Yes' : 'No'));

    if (!password_verify($current_password, $VALID_PASSWORD_HASH)) {
        error_log("Password verification failed");
        echo json_encode(['success' => false, 'message' => 'Current password is incorrect']);
        exit;
    }

    error_log("Password verification successful");

    // Write new credentials atomically
    $newHash = password_hash($new_password, PASSWORD_DEFAULT);
    $content = "<?php\nreturn [\n    'username' => '" . addslashes($new_username) . "',\n    'password_hash' => '" . addslashes($newHash) . "'\n];\n?>\n";

    error_log("Writing new credentials file");

    $tmp = __DIR__ . '/../config/credentials.php.tmp';
    if (file_put_contents($tmp, $content, LOCK_EX) === false) {
        error_log("Failed writing temp credentials file");
        throw new Exception('Failed writing temp credentials');
    }
    if (!rename($tmp, __DIR__ . '/../config/credentials.php')) {
        @unlink($tmp);
        error_log("Failed activating new credentials file");
        throw new Exception('Failed activating new credentials');
    }

    error_log("Credentials file updated successfully");

    // If username changed, update session principal
    $_SESSION['auth_user'] = $new_username;

    echo json_encode(['success' => true, 'message' => 'Credentials updated successfully']);
} catch (Exception $e) {
    error_log('Change credentials error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal error']);
}
?>



