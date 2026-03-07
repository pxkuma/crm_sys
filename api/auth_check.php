<?php
// Standalone session check — does NOT include config.php (no DB needed)
session_start();
header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

if (!empty($_SESSION['auth_user'])) {
    http_response_code(200);
    echo json_encode(['authenticated' => true, 'user' => $_SESSION['auth_user']]);
} else {
    http_response_code(401);
    echo json_encode(['authenticated' => false]);
}
