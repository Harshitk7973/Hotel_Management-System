<?php
/**
 * THE GRAND ANTIGRAVITY RESORT - Security Core Middleware
 */
require_once __DIR__ . '/../config/config.php';

// 1. Enforce Security Headers
function sendSecurityHeaders() {
    if (!headers_sent()) {
        header("X-Frame-Options: SAMEORIGIN");
        header("X-Content-Type-Options: nosniff");
        header("X-XSS-Protection: 1; mode=block");
        header("Referrer-Policy: no-referrer-when-downgrade");
        header("Content-Security-Policy: default-src 'self' https: 'unsafe-inline' 'unsafe-eval'; img-src 'self' data: https:; font-src 'self' https: data:; frame-src 'self' https:;");
    }
}
sendSecurityHeaders();

// 2. Secure Cookies Settings (Handled globally in config.php prior to session start)

// 3. Session Activity Timeout (15 minutes)
function checkSessionTimeout() {
    $timeout = 900; // 15 mins
    if (isset($_SESSION['user_id'])) {
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
            // Session expired
            session_unset();
            session_destroy();
            if (session_status() == PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['notification'] = [
                'message' => 'Your session has expired due to inactivity. Please log in again.',
                'type' => 'warning'
            ];
            header("Location: " . BASE_URL . "auth/login.php");
            exit();
        }
        $_SESSION['last_activity'] = time();
    }
}
checkSessionTimeout();

// 4. Rate Limiting Request Check (Max 60 requests per minute per IP)
function checkRateLimit($pdo) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $currentTime = time();
    $minuteAgo = $currentTime - 60;
    
    try {
        // Clean old activity logs that are just requests to prevent DB swelling
        // Let's use simple session-based limit for performance, or lightweight DB rate table.
        // Let's use session array for request timestamps to avoid DB write load on every page click.
        if (!isset($_SESSION['rate_limit_hits'])) {
            $_SESSION['rate_limit_hits'] = [];
        }
        
        // Filter hits within last 60 seconds
        $_SESSION['rate_limit_hits'] = array_filter($_SESSION['rate_limit_hits'], function($timestamp) use ($minuteAgo) {
            return $timestamp > $minuteAgo;
        });
        
        if (count($_SESSION['rate_limit_hits']) >= 60) {
            http_response_code(429);
            die("Too Many Requests. Rate limit exceeded (Max 60 requests/minute). Please wait and try again.");
        }
        
        $_SESSION['rate_limit_hits'][] = $currentTime;
    } catch (Exception $e) {
        // Fallback
    }
}
// Run rate check on every request
if (session_status() !== PHP_SESSION_NONE) {
    checkRateLimit($pdo);
}

// 5. User Login Attempts Lockout Functions
function getLoginAttemptsCount($pdo, $email) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $fifteenMinsAgo = date('Y-m-d H:i:s', time() - 900);
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE (email = ? OR ip_address = ?) AND attempted_at > ?");
    $stmt->execute([$email, $ip, $fifteenMinsAgo]);
    return $stmt->fetchColumn();
}

function registerLoginAttempt($pdo, $email) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $stmt = $pdo->prepare("INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)");
    $stmt->execute([$email, $ip]);
}

function clearLoginAttempts($pdo, $email) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE email = ? OR ip_address = ?");
    $stmt->execute([$email, $ip]);
}

// 6. Secure File Upload Validator (MIME and Extension Checks)
function validateImageUpload($file, $maxSize = 5 * 1024 * 1024) {
    $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return "File upload error code: " . $file['error'];
    }
    
    if ($file['size'] > $maxSize) {
        return "File is too large. Max size allowed is " . ($maxSize / 1024 / 1024) . "MB.";
    }
    
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts)) {
        return "Invalid file extension. Allowed: " . implode(', ', $allowedExts);
    }
    
    // Check MIME type using finfo
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime, $allowedMimes)) {
        return "Invalid MIME type: " . htmlspecialchars($mime) . ". Allowed: " . implode(', ', $allowedMimes);
    }
    
    return true; // Validated successfully
}

// 7. XSS Prevention Cleaners
function xss_clean($data) {
    if (is_array($data)) {
        return array_map('xss_clean', $data);
    }
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

// 8. Active Session Register
function registerActiveSession($pdo, $userId, $sessionId) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'CLI/Unknown';
    
    // Simple device detection
    $device = 'desktop';
    if (preg_match('/(tablet|ipad|playbook|silk)|(android(?!.*mobi))/i', $userAgent)) {
        $device = 'tablet';
    } elseif (preg_match('/(up.browser|up.link|mmp|symbian|smartphone|midp|wap|phone|android|iemobile)/i', $userAgent)) {
        $device = 'mobile';
    }
    
    // Delete existing sessions for this session ID
    $stmt = $pdo->prepare("DELETE FROM user_sessions WHERE session_id = ?");
    $stmt->execute([$sessionId]);
    
    $stmt = $pdo->prepare("INSERT INTO user_sessions (user_id, session_id, ip_address, user_agent, device_type) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $sessionId, $ip, $userAgent, $device]);
}
?>
