<?php
define('NO_AUTH', true);
session_start();
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'], $params['secure'], $params['httponly']
    );
}
session_destroy();
// Reset rate limit window after logout so new session starts fresh
session_start();
$_SESSION['rate_limit'] = ['count' => 0, 'window_start' => time()];
header('Location: /pages/login.php');
exit;
?>


