<?php
/**
 * Public API – Receive Landing-Page Lead
 *
 * Called from the GitHub-hosted landing page via fetch().
 * Does NOT require a CRM session; authenticates with a shared API key.
 *
 * Security layers:
 *   1. CORS – only allows the configured origin
 *   2. HTTPS enforced in production (handled by reverse-proxy / Nginx)
 *   3. API key validation (constant-time comparison)
 *   4. IP-based rate limiting (5 submissions / IP / hour)
 *   5. Full input sanitisation + prepared statements
 */

// ── Config ───────────────────────────────────────────────────────────────────
require_once __DIR__ . '/../config/api_keys.php';

// ── CORS ─────────────────────────────────────────────────────────────────────
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

$allowedOrigins = [
    LANDING_PAGE_ORIGIN,
    'https://www.' . str_replace('https://', '', LANDING_PAGE_ORIGIN),
    AZURE_VM_ORIGIN,
    'http://localhost',
    'http://127.0.0.1',
    'http://localhost:3000',
    'http://localhost:8080',
];

if (in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
} else {
    header('Access-Control-Allow-Origin: ' . LANDING_PAGE_ORIGIN);
}
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-API-Key');
header('Access-Control-Max-Age: 86400');
header('Vary: Origin');
header('Content-Type: application/json; charset=utf-8');

// Handle pre-flight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ── Method guard ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// ── DB connection (no session / no auth required here) ───────────────────────
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USERNAME,
        DB_PASSWORD
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    error_log('[receive_lead] DB connect failed: ' . $e->getMessage());
    http_response_code(503);
    echo json_encode(['success' => false, 'message' => 'Service temporarily unavailable. Please try again later.']);
    exit;
}

// ── API key validation ────────────────────────────────────────────────────────
// Accept key in header OR POST body (header preferred)
$providedKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
if (empty($providedKey)) {
    // Fall back to POST body key (for environments that strip custom headers)
    $providedKey = $_POST['_api_key'] ?? '';
}

// Constant-time comparison to prevent timing attacks
if (!hash_equals(LANDING_PAGE_API_KEY, $providedKey)) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// ── IP-based rate limiting ────────────────────────────────────────────────────
$ip          = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$ip          = trim(explode(',', $ip)[0]);          // first IP if behind proxy
$windowStart = date('Y-m-d H:i:00', strtotime('-' . (date('i') % 60) . ' minutes')); // current hour bucket

try {
    $pdo->beginTransaction();

    $rl = $pdo->prepare("
        INSERT INTO api_rate_limit (ip, endpoint, hits, window_start)
        VALUES (?, 'receive_lead', 1, DATE_FORMAT(NOW(), '%Y-%m-%d %H:00:00'))
        ON DUPLICATE KEY UPDATE hits = hits + 1
    ");
    $rl->execute([$ip]);

    $check = $pdo->prepare("
        SELECT hits FROM api_rate_limit
        WHERE ip = ? AND endpoint = 'receive_lead'
          AND window_start = DATE_FORMAT(NOW(), '%Y-%m-%d %H:00:00')
    ");
    $check->execute([$ip]);
    $hits = (int)($check->fetchColumn() ?: 0);

    $pdo->commit();

    if ($hits > LEAD_RATE_LIMIT) {
        http_response_code(429);
        echo json_encode(['success' => false, 'message' => 'Too many requests. Please wait a while and try again.']);
        exit;
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[receive_lead] Rate-limit check failed: ' . $e->getMessage());
    // Non-fatal – allow the request through rather than blocking legitimate leads
}

// ── Input sanitisation ────────────────────────────────────────────────────────
function clean(string $val): string {
    return htmlspecialchars(strip_tags(trim($val)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

$name     = clean($_POST['name']     ?? '');
$email    = clean($_POST['email']    ?? '');
$whatsapp = clean($_POST['whatsapp'] ?? '');
$subject  = clean($_POST['subject']  ?? '');
$indexing = clean($_POST['indexing'] ?? '');
$message  = clean($_POST['message']  ?? '');

// Enforce 50-word limit on message (server-side mirror of client validation)
if (!empty($message)) {
    $words = preg_split('/\s+/', trim($message));
    if (count($words) > 50) {
        $words   = array_slice($words, 0, 50);
        $message = implode(' ', $words);
    }
}

// Basic required-field validation
if (empty($name) || empty($whatsapp)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Name and WhatsApp number are required.']);
    exit;
}

// Validate e-mail format
if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid email address.']);
    exit;
}

// Validate WhatsApp: allow optional leading + and digits (international formats)
if (!preg_match('/^\+?\d{7,15}$/', $whatsapp)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid WhatsApp number. Please enter 7-15 digits.']);
    exit;
}

// ── Insert pending lead ───────────────────────────────────────────────────────
try {
    $stmt = $pdo->prepare("
        INSERT INTO pending_leads (name, email, whatsapp, subject, indexing, message, source_ip, user_agent)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $name,
        $email   ?: null,
        $whatsapp,
        $subject ?: null,
        $indexing ?: null,
        $message ?: null,
        $ip,
        substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 512),
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Thank you! We will get in touch with you shortly.',
    ]);
} catch (PDOException $e) {
    error_log('[receive_lead] Insert failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
}
