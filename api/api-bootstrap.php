<?php
/**
 * THE GRAND ANTIGRAVITY RESORT - REST API Bootstrapping Core Controller
 */
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/jwt.php';

// Custom API JWT Secret Key
define('API_JWT_SECRET', 'antigravity_enterprise_rest_jwt_secret_9988');

/**
 * Utility to extract bearer token and verify identity
 */
function apiRequireAuth($pdo) {
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    
    if (preg_match('/Bearer\s(\S+)/i', $authHeader, $matches)) {
        $token = $matches[1];
        $payload = JWT::decode($token, API_JWT_SECRET);
        
        if ($payload && isset($payload['user_id'])) {
            try {
                $stmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE id = ?");
                $stmt->execute([$payload['user_id']]);
                $user = $stmt->fetch();
                if ($user) {
                    return $user;
                }
            } catch (PDOException $e) {
                http_response_code(500);
                echo json_encode(['error' => 'Database failure during auth validation.']);
                exit();
            }
        }
    }
    
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized: Invalid or expired Bearer token.']);
    exit();
}

/**
 * Read raw JSON input body utility
 */
function apiGetInput() {
    $raw = file_get_contents("php://input");
    return json_decode($raw, true) ?: [];
}
