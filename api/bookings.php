<?php
/**
 * THE GRAND ANTIGRAVITY RESORT - REST API Reservations & Bookings Endpoint
 */
require_once __DIR__ . '/api-bootstrap.php';

$user = apiRequireAuth($pdo); // Stateless JWT Authorization check

// GET: Fetch list of bookings owned by the authenticated guest
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $stmt = $pdo->prepare("
            SELECT b.*, r.room_number, r.type as room_type, r.price_per_night,
                   p.payment_method, p.payment_status, p.transaction_id
            FROM bookings b
            JOIN rooms r ON b.room_id = r.id
            LEFT JOIN payments p ON p.booking_id = b.id
            WHERE b.user_id = ?
            ORDER BY b.created_at DESC
        ");
        $stmt->execute([$user['id']]);
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'count' => count($bookings),
            'bookings' => $bookings
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to fetch bookings ledger: ' . $e->getMessage()]);
    }
    exit();
}

// POST: Create a new room stay booking reservation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = apiGetInput();
    
    $roomId = intval($input['room_id'] ?? 0);
    $checkIn = sanitize($input['check_in'] ?? '');
    $checkOut = sanitize($input['check_out'] ?? '');
    $paymentMethod = sanitize($input['payment_method'] ?? 'Stripe');
    $selectedAddons = $input['add_ons'] ?? []; // array of addon keys: e.g. ['breakfast', 'spa']
    
    if ($roomId <= 0 || empty($checkIn) || empty($checkOut)) {
        http_response_code(400);
        echo json_encode(['error' => 'room_id, check_in date, and check_out date are required.']);
        exit();
    }
    
    // Check stay date validities
    if (strtotime($checkIn) >= strtotime($checkOut) || strtotime($checkIn) < strtotime(date('Y-m-d'))) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid check-in/check-out stays timeline interval.']);
        exit();
    }
    
    try {
        $pdo->beginTransaction();
        
        // 1. Check room availability
        $stmt = $pdo->prepare("
            SELECT id, price_per_night, status 
            FROM rooms 
            WHERE id = ? FOR UPDATE
        ");
        $stmt->execute([$roomId]);
        $room = $stmt->fetch();
        
        if (!$room) {
            $pdo->rollBack();
            http_response_code(404);
            echo json_encode(['error' => 'The selected room details were not found.']);
            exit();
        }
        
        // Check date overlapping conflicts
        $stmt = $pdo->prepare("
            SELECT id FROM bookings 
            WHERE room_id = ? AND status != 'cancelled' 
              AND (check_in_date < ? AND check_out_date > ?)
        ");
        $stmt->execute([$roomId, $checkOut, $checkIn]);
        if ($stmt->fetch()) {
            $pdo->rollBack();
            http_response_code(409);
            echo json_encode(['error' => 'The room is occupied during the requested dates range.']);
            exit();
        }
        
        // 2. Perform Dynamic Pricing Calculation
        $baseStayTotal = calculateDynamicRoomPrice($pdo, $roomId, $checkIn, $checkOut);
        if ($baseStayTotal <= 0) {
            $nights = calculateNights($checkIn, $checkOut);
            $baseStayTotal = $room['price_per_night'] * $nights;
        }
        
        // Calculate Addons
        $addonsTotal = 0;
        $addonsMeta = [];
        $allowedAddons = [
            'breakfast' => ['name' => 'Breakfast Daily Buffet', 'price' => 25.00],
            'spa' => ['name' => 'Spa & Sauna Day Pass', 'price' => 60.00],
            'pickup' => ['name' => 'Airport Private Cab Pickup', 'price' => 45.00],
            'extra_beds' => ['name' => 'Premium Extra Beds Rollaway', 'price' => 35.00]
        ];
        
        foreach ($selectedAddons as $addonKey) {
            if (isset($allowedAddons[$addonKey])) {
                $addonsTotal += $allowedAddons[$addonKey]['price'];
                $addonsMeta[] = $allowedAddons[$addonKey];
            }
        }
        
        $totalCharged = $baseStayTotal + $addonsTotal;
        
        // 3. Create Booking Record
        $stmt = $pdo->prepare("
            INSERT INTO bookings (user_id, room_id, check_in_date, check_out_date, total_price, status) 
            VALUES (?, ?, ?, ?, ?, 'confirmed')
        ");
        $stmt->execute([$user['id'], $roomId, $checkIn, $checkOut, $totalCharged]);
        $bookingId = $pdo->lastInsertId();
        
        // Save addons
        foreach ($addonsMeta as $addon) {
            $stmt = $pdo->prepare("
                INSERT INTO booking_add_ons (booking_id, addon_name, price) 
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$bookingId, $addon['name'], $addon['price']]);
        }
        
        // 4. Update room status to occupied
        $stmt = $pdo->prepare("UPDATE rooms SET status = 'occupied' WHERE id = ?");
        $stmt->execute([$roomId]);
        
        // 5. Invoke Gateway API adapter
        $txnId = 'API-' . strtoupper(bin2hex(random_bytes(8)));
        $stmt = $pdo->prepare("
            INSERT INTO payments (booking_id, amount, payment_method, payment_status, transaction_id) 
            VALUES (?, ?, ?, 'completed', ?)
        ");
        $stmt->execute([$bookingId, $totalCharged, $paymentMethod, $txnId]);
        
        // 6. Award Loyalty points
        $pointsEarned = floor($totalCharged / 10);
        $stmt = $pdo->prepare("UPDATE users SET loyalty_points = loyalty_points + ? WHERE id = ?");
        $stmt->execute([$pointsEarned, $user['id']]);
        
        $pdo->commit();
        
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Reservation finalized successfully.',
            'booking_id' => $bookingId,
            'transaction_id' => $txnId,
            'total_price' => $totalCharged,
            'points_earned' => $pointsEarned
        ]);
        
        logActivity($pdo, 'REST API Reservation Created', "Booking #$bookingId processed for User ID {$user['id']}. Charged: $totalCharged.");
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['error' => 'Transactional error processing booking: ' . $e->getMessage()]);
    }
    exit();
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed. Use GET or POST.']);
