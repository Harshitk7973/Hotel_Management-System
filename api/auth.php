<?php
/**
 * THE GRAND ANTIGRAVITY RESORT - REST API Login Authentication Endpoint
 */
require_once __DIR__ . '/api-bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed. Use POST.']);
    exit();
}

$input = apiGetInput();
$email = sanitize($input['email'] ?? '');
$password = $input['password'] ?? '';

if (empty($email) || empty($password)) {
    http_response_code(400);
    echo json_encode(['error' => 'Email and password fields are required.']);
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        // Generate stateless token
        $payload = [
            'user_id' => $user['id'],
            'email' => $user['email'],
            'role' => $user['role']
        ];
        
        $token = JWT::encode($payload, API_JWT_SECRET, 86400); // 24 hours expiry
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'token' => $token,
            'expires_in' => 86400,
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role']
            ]
        ]);
        
        logActivity($pdo, 'REST API Login', "User {$user['email']} authenticated successfully via REST API.");
    } else {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid email credentials or password.']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database query failure: ' . $e->getMessage()]);
}
