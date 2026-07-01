<?php
/**
 * THE GRAND ANTIGRAVITY RESORT - REST API Rooms Catalog Endpoint
 */
require_once __DIR__ . '/api-bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed. Use GET.']);
    exit();
}

$branchId = intval($_GET['branch_id'] ?? 0);
$type = sanitize($_GET['type'] ?? '');
$status = sanitize($_GET['status'] ?? 'available');

try {
    $sql = "
        SELECT r.*, hb.name as branch_name, hb.city as branch_city 
        FROM rooms r
        LEFT JOIN hotel_branches hb ON r.branch_id = hb.id
        WHERE 1=1
    ";
    $params = [];
    
    if ($branchId > 0) {
        $sql .= " AND r.branch_id = ?";
        $params[] = $branchId;
    }
    if (!empty($type)) {
        $sql .= " AND r.type = ?";
        $params[] = $type;
    }
    if (!empty($status)) {
        $sql .= " AND r.status = ?";
        $params[] = $status;
    }
    
    $sql .= " ORDER BY r.room_number ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'count' => count($rooms),
        'rooms' => $rooms
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to retrieve rooms directory: ' . $e->getMessage()]);
}
