<?php
/**
 * THE GRAND ANTIGRAVITY RESORT - REST API Guest Profile Endpoint
 */
require_once __DIR__ . '/api-bootstrap.php';

$user = apiRequireAuth($pdo); // Authenticate

// GET: Retrieve Profile & Loyalty Metrics
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $stmt = $pdo->prepare("
            SELECT id, name, email, phone, address, role, loyalty_points, referral_code, membership_level 
            FROM users 
            WHERE id = ?
        ");
        $stmt->execute([$user['id']]);
        $profile = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$profile) {
            http_response_code(404);
            echo json_encode(['error' => 'User profile details not found.']);
            exit();
        }
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'profile' => $profile
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to load user profile: ' . $e->getMessage()]);
    }
    exit();
}

// PUT/POST: Update Profile Details
if ($_SERVER['REQUEST_METHOD'] === 'PUT' || $_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = apiGetInput();
    
    $name = sanitize($input['name'] ?? $user['name']);
    $phone = sanitize($input['phone'] ?? '');
    $address = sanitize($input['address'] ?? '');
    
    if (empty($name)) {
        http_response_code(400);
        echo json_encode(['error' => 'Profile name cannot be empty.']);
        exit();
    }
    
    try {
        $stmt = $pdo->prepare("
            UPDATE users 
            SET name = ?, phone = ?, address = ? 
            WHERE id = ?
        ");
        $stmt->execute([$name, $phone, $address, $user['id']]);
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Profile details updated successfully.'
        ]);
        
        logActivity($pdo, 'REST Profile Updated', "User ID {$user['id']} updated their contact profile.");
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to save profile changes: ' . $e->getMessage()]);
    }
    exit();
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed. Use GET or PUT.']);
