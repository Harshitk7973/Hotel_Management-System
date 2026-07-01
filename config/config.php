<?php
// Start session if not already active
if (session_status() == PHP_SESSION_NONE) {
    if (!headers_sent()) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_use_only_cookies', 1);
        if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
            ini_set('session.cookie_secure', 1);
        }
    }
    session_start();
}

// Enable error reporting for development (disable in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Define Base URL dynamically
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$dir = dirname($script);
// Normalize directory separator
$dir = str_replace('\\', '/', $dir);
if ($dir === '/') {
    $dir = '';
}
// Remove trailing slashes and ensure base_url is clean
// If we are deep inside pages/ or admin/, we want to get the hmanagement folder root
// A safer approach:
$projectName = 'hmanagement';
$pos = strpos($script, '/' . $projectName);
if ($pos !== false) {
    $baseUrl = $protocol . '://' . $host . substr($script, 0, $pos + strlen($projectName) + 1);
} else {
    // Fallback if directory name is different
    $baseUrl = $protocol . '://' . $host . '/';
}
define('BASE_URL', rtrim($baseUrl, '/') . '/');

// Include Database Connection
require_once __DIR__ . '/db.php';

// Include Security Middleware
require_once __DIR__ . '/../includes/security.php';

// Fetch Global Settings from DB
$siteSettings = [];
try {
    $stmt = $pdo->query("SELECT * FROM `settings`");
    while ($row = $stmt->fetch()) {
        $siteSettings[$row['setting_key']] = $row['setting_value'];
    }
} catch (PDOException $e) {
    // If table doesn't exist yet, set defaults
    $siteSettings = [
        'hotel_name' => 'The Grand Antigravity Resort',
        'hotel_email' => 'contact@grandantigravity.com',
        'hotel_phone' => '+1 (555) 019-2834',
        'hotel_address' => '100 Celestial Parkway, Nebula Heights, FL 32801',
        'currency' => '$',
        'currency_name' => 'USD'
    ];
}

define('HOTEL_NAME', $siteSettings['hotel_name']);
define('HOTEL_EMAIL', $siteSettings['hotel_email']);
define('HOTEL_PHONE', $siteSettings['hotel_phone']);
define('HOTEL_ADDRESS', $siteSettings['hotel_address']);
define('CURRENCY', $siteSettings['currency']);
define('CURRENCY_NAME', $siteSettings['currency_name']);

// Define key paths
define('ROOT_PATH', realpath(__DIR__ . '/../'));
define('UPLOAD_PATH', ROOT_PATH . '/uploads/');
?>
