<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['status' => 'unauthorized', 'message' => 'Please log in to save favorites.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        echo json_encode(['status' => 'error', 'message' => 'CSRF token validation failed.']);
        exit();
    }
    
    $roomId = intval($_POST['room_id'] ?? 0);
    $userId = intval($_SESSION['user_id']);
    
    if ($roomId <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid room ID.']);
        exit();
    }
    
    try {
        // Check if already in wishlist
        $stmt = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND room_id = ?");
        $stmt->execute([$userId, $roomId]);
        $fav = $stmt->fetch();
        
        if ($fav) {
            // Remove
            $stmt = $pdo->prepare("DELETE FROM wishlist WHERE id = ?");
            $stmt->execute([$fav['id']]);
            echo json_encode(['status' => 'removed']);
        } else {
            // Add
            $stmt = $pdo->prepare("INSERT INTO wishlist (user_id, room_id) VALUES (?, ?)");
            $stmt->execute([$userId, $roomId]);
            echo json_encode(['status' => 'added']);
        }
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}
?>
