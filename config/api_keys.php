<?php
/**
 * API Keys Configuration
 *
 * IMPORTANT: This file must NEVER be committed to a public repository.
 * Change LANDING_PAGE_API_KEY to any long random string you prefer.
 * Then paste the same value in the landing page JavaScript (see index.html).
 *
 * Generate a new key with:  php -r "echo bin2hex(random_bytes(32));"
 */

// Key accepted by receive_lead.php from the landing page form
// !! CHANGE THIS to your own secret before going to production !!
define('LANDING_PAGE_API_KEY', 'hwp_lp_8f3a2b9e1c7d4f06a5e0b2c8d3f1e7a9');

// Allowed origins for CORS – GitHub Pages domain AND the Azure VM itself
define('LANDING_PAGE_ORIGIN', 'https://handwriterspublication.com');
define('AZURE_VM_ORIGIN',     'https://crm.handwriterspublication.com');

// Rate limit: max submissions per IP per hour from the landing page
define('LEAD_RATE_LIMIT', 5);

// DB credentials for public endpoints (no session available)
// Docker local dev values — VM's own api_keys.php has the real ones
if (!defined('DB_HOST')) define('DB_HOST',     'db');
if (!defined('DB_NAME')) define('DB_NAME',     'crm_db');
if (!defined('DB_USERNAME')) define('DB_USERNAME', 'root');
if (!defined('DB_PASSWORD')) define('DB_PASSWORD', 'satyam');
