<?php
require_once __DIR__ . '/../config/config.php';

/**
 * Sanitize user input data
 */
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

/**
 * Redirect to a specific URL or path
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Check if the user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if the logged-in user is an Admin
 */
function isAdmin() {
    return isLoggedIn() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

/**
 * Check if the logged-in user is a Customer
 */
function isCustomer() {
    return isLoggedIn() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'customer';
}

/**
 * Get details of currently logged-in user
 */
function getLoggedInUser($pdo) {
    if (!isLoggedIn()) return null;
    $stmt = $pdo->prepare("SELECT id, name, email, phone, role, status, address, nationality, avatar_path, loyalty_points, membership_level, referral_code, referred_by, two_factor_enabled, created_at FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

/**
 * Format date for display
 */
function formatDate($date, $format = 'd M Y') {
    return date($format, strtotime($date));
}

/**
 * Calculate nights between check-in and check-out
 */
function calculateNights($checkIn, $checkOut) {
    $datetime1 = new DateTime($checkIn);
    $datetime2 = new DateTime($checkOut);
    $interval = $datetime1->diff($datetime2);
    return $interval->days;
}

/**
 * Generate alert notification HTML
 */
function setNotification($message, $type = 'info') {
    $_SESSION['notification'] = [
        'message' => $message,
        'type' => $type // 'success', 'danger', 'info', 'warning'
    ];
}

/**
 * Render and clear notifications
 */
function displayNotifications() {
    if (isset($_SESSION['notification'])) {
        $notification = $_SESSION['notification'];
        unset($_SESSION['notification']);
        
        $typeClass = 'alert-' . $notification['type'];
        if ($notification['type'] === 'danger') {
            $typeClass = 'alert-danger';
        }
        
        return "<div class='alert {$typeClass} alert-dismissible fade show' role='alert'>
                    <span>{$notification['message']}</span>
                    <button type='button' class='btn-close' onclick='dismissAlert(this);'>&times;</button>
                </div>";
    }
    return '';
}

/**
 * Fetch all rooms with dynamic filters
 */
function getRooms($pdo, $filters = []) {
    $sql = "SELECT * FROM rooms WHERE 1=1";
    $params = [];

    if (!empty($filters['type'])) {
        $sql .= " AND type = ?";
        $params[] = $filters['type'];
    }

    if (!empty($filters['max_occupancy'])) {
        $sql .= " AND max_occupancy >= ?";
        $params[] = $filters['max_occupancy'];
    }

    if (isset($filters['max_price']) && $filters['max_price'] != '') {
        $sql .= " AND price_per_night <= ?";
        $params[] = $filters['max_price'];
    }

    if (!empty($filters['location'])) {
        $sql .= " AND location = ?";
        $params[] = $filters['location'];
    }

    if (!empty($filters['min_rating'])) {
        $sql .= " AND rating >= ?";
        $params[] = $filters['min_rating'];
    }

    if (!empty($filters['amenities']) && is_array($filters['amenities'])) {
        foreach ($filters['amenities'] as $amenity) {
            $sql .= " AND amenities LIKE ?";
            $params[] = "%" . $amenity . "%";
        }
    }

    if (!empty($filters['status'])) {
        $sql .= " AND status = ?";
        $params[] = $filters['status'];
    } else {
        // By default show only available rooms to public
        $sql .= " AND status = 'available'";
    }

    // Date Availability check
    if (!empty($filters['check_in']) && !empty($filters['check_out'])) {
        // A room is NOT available if it has a confirmed, pending, or checked_in booking overlapping the dates
        // Standard exclusive interval overlap: db_checkin < new_checkout AND db_checkout > new_checkin
        $sql .= " AND id NOT IN (
            SELECT room_id FROM bookings 
            WHERE status IN ('pending', 'confirmed', 'checked_in') 
            AND check_in_date < ? AND check_out_date > ?
        )";
        $params[] = $filters['check_out'];
        $params[] = $filters['check_in'];
    }

    $sql .= " ORDER BY price_per_night ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Fetch a single room by ID
 */
function getRoomById($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Check if a room is available for specific dates
 */
function isRoomAvailable($pdo, $roomId, $checkIn, $checkOut, $excludeBookingId = null) {
    // Standard exclusive interval overlap: db_checkin < new_checkout AND db_checkout > new_checkin
    $sql = "SELECT COUNT(*) as count FROM bookings 
            WHERE room_id = ? AND status IN ('pending', 'confirmed', 'checked_in') 
            AND check_in_date < ? AND check_out_date > ?";
    $params = [$roomId, $checkOut, $checkIn];
    if ($excludeBookingId !== null) {
        $sql .= " AND id != ?";
        $params[] = $excludeBookingId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $result = $stmt->fetch();
    return $result['count'] == 0;
}

/**
 * Check if a room is in user's wishlist
 */
function isRoomInWishlist($pdo, $userId, $roomId) {
    if (!$userId) return false;
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ? AND room_id = ?");
        $stmt->execute([$userId, $roomId]);
        return $stmt->fetchColumn() > 0;
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Generate CSRF token and store in session
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token from POST submit
 */
function verify_csrf_token($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Calculate dynamic room price based on weekends, seasons, and holiday rules
 */
function calculateDynamicRoomPrice($pdo, $roomId, $checkIn, $checkOut) {
    $room = getRoomById($pdo, $roomId);
    if (!$room) return 0;
    
    $basePrice = floatval($room['price_per_night']);
    $startDate = new DateTime($checkIn);
    $endDate = new DateTime($checkOut);
    
    // Check if dates are valid
    if ($startDate >= $endDate) {
        return 0;
    }
    
    $interval = new DateInterval('P1D');
    $period = new DatePeriod($startDate, $interval, $endDate);
    
    $totalPrice = 0.00;
    
    // Fetch pricing rules from DB
    try {
        $stmt = $pdo->prepare("SELECT * FROM pricing_rules WHERE branch_id IS NULL OR branch_id = ?");
        $stmt->execute([$room['branch_id']]);
        $rules = $stmt->fetchAll();
    } catch (PDOException $e) {
        $rules = [];
    }
    
    foreach ($period as $date) {
        $dateStr = $date->format('Y-m-d');
        $dayOfWeek = $date->format('N'); // 1 (Mon) to 7 (Sun)
        $maxMultiplier = 1.00;
        
        foreach ($rules as $rule) {
            $match = false;
            
            if ($rule['rule_type'] === 'weekend') {
                // Weekend matches Friday (5), Saturday (6) and Sunday (7)
                if (in_array($dayOfWeek, [5, 6, 7])) {
                    $match = true;
                }
            } elseif ($rule['rule_type'] === 'seasonal' || $rule['rule_type'] === 'holiday' || $rule['rule_type'] === 'custom') {
                if ($rule['start_date'] !== null && $rule['end_date'] !== null) {
                    if ($dateStr >= $rule['start_date'] && $dateStr <= $rule['end_date']) {
                        $match = true;
                    }
                }
            }
            
            if ($match && floatval($rule['multiplier']) > $maxMultiplier) {
                $maxMultiplier = floatval($rule['multiplier']);
            }
        }
        
        $totalPrice += $basePrice * $maxMultiplier;
    }
    
    return $totalPrice;
}
?>
