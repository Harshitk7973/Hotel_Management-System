<?php
/**
 * THE GRAND ANTIGRAVITY RESORT - REST API Reviews & Ratings Endpoint
 */
require_once __DIR__ . '/api-bootstrap.php';

// GET: Fetch reviews list
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $roomId = intval($_GET['room_id'] ?? 0);
    try {
        $sql = "
            SELECT r.*, u.name as guest_name, u.avatar_path 
            FROM reviews r
            JOIN users u ON r.user_id = u.id
        ";
        $params = [];
        if ($roomId > 0) {
            $sql .= " WHERE r.room_id = ?";
            $params[] = $roomId;
        }
        $sql .= " ORDER BY r.created_at DESC LIMIT 50";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'count' => count($reviews),
            'reviews' => $reviews
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to retrieve reviews: ' . $e->getMessage()]);
    }
    exit();
}

// POST: Submit a new stay review (requires token authentication)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = apiRequireAuth($pdo);
    $input = apiGetInput();
    
    $roomId = intval($input['room_id'] ?? 0);
    $rating = intval($input['rating'] ?? 5);
    $comment = sanitize($input['comment'] ?? '');
    
    if ($roomId <= 0 || $rating < 1 || $rating > 5 || empty($comment)) {
        http_response_code(400);
        echo json_encode(['error' => 'room_id, rating (1-5), and comment text are required.']);
        exit();
    }
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO reviews (user_id, room_id, rating, comment) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$user['id'], $roomId, $rating, $comment]);
        
        http_response_code(21);
        echo json_encode([
            'success' => true,
            'message' => 'Review recorded successfully.'
        ]);
        
        logActivity($pdo, 'REST Review Added', "Guest ID {$user['id']} added review for Room $roomId.");
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to record stay review: ' . $e->getMessage()]);
    }
    exit();
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed. Use GET or POST.']);
