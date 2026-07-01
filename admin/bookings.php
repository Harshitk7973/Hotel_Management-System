<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Authorized roles: admin, manager, receptionist
requireRole(['admin', 'manager', 'receptionist']);

$error = '';
$success = '';

// Handle Booking operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF token validation failed. Please refresh the page and try again.";
    } else {
        $action = sanitize($_POST['booking_action'] ?? '');
        
        // 1. ADD Booking
        if ($action === 'add') {
            $userId = intval($_POST['user_id'] ?? 0);
            $roomId = intval($_POST['room_id'] ?? 0);
            $checkIn = sanitize($_POST['check_in_date'] ?? '');
            $checkOut = sanitize($_POST['check_out_date'] ?? '');
            $guests = intval($_POST['number_of_guests'] ?? 1);
            $status = sanitize($_POST['status'] ?? 'pending');
            $payMethod = sanitize($_POST['payment_method'] ?? 'Credit Card');
            $payStatus = sanitize($_POST['payment_status'] ?? 'pending');
            
            if ($userId == 0 || $roomId == 0 || empty($checkIn) || empty($checkOut)) {
                $error = "Please fill in all booking requirements.";
            } elseif (strtotime($checkIn) >= strtotime($checkOut)) {
                $error = "Check-out date must be after check-in date.";
            } else {
                try {
                    $pdo->beginTransaction();
                    
                    // Acquire pessimistic lock on room record to serialize concurrent bookings
                    $stmt = $pdo->prepare("SELECT id, status, price_per_night FROM rooms WHERE id = ? FOR UPDATE");
                    $stmt->execute([$roomId]);
                    $roomRecord = $stmt->fetch();
                    
                    if (!$roomRecord || $roomRecord['status'] === 'maintenance') {
                        $error = "The selected room is currently under maintenance or not found.";
                        $pdo->rollBack();
                    } elseif (!isRoomAvailable($pdo, $roomId, $checkIn, $checkOut)) {
                        $error = "The selected room is occupied or reserved during these dates.";
                        $pdo->rollBack();
                    } else {
                        $price = $roomRecord['price_per_night'];
                        $nights = calculateNights($checkIn, $checkOut);
                        $totalPrice = $price * $nights;
                        
                        // Insert Booking
                        $stmt = $pdo->prepare("INSERT INTO bookings (user_id, room_id, check_in_date, check_out_date, total_price, number_of_guests, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$userId, $roomId, $checkIn, $checkOut, $totalPrice, $guests, $status]);
                        $newBookingId = $pdo->lastInsertId();
                        
                        // Insert Payment
                        $txnId = 'TXN-' . strtoupper(substr(md5(uniqid()), 0, 10));
                        $stmt = $pdo->prepare("INSERT INTO payments (booking_id, amount, payment_method, payment_status, transaction_id) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$newBookingId, $totalPrice, $payMethod, $payStatus, $txnId]);
                        
                        // Update Room Status if dates match today
                        $today = date('Y-m-d');
                        if ($checkIn <= $today && $checkOut >= $today) {
                            $newRoomStatus = 'reserved';
                            if ($status === 'checked_in') {
                                $newRoomStatus = 'occupied';
                            }
                            $stmt = $pdo->prepare("UPDATE rooms SET status = ? WHERE id = ?");
                            $stmt->execute([$newRoomStatus, $roomId]);
                        }
                        
                        // Notification
                        $stmt = $pdo->prepare("INSERT INTO notifications (message, type) VALUES (?, 'booking')");
                        $stmt->execute(["New stay reservation created: RES-" . str_pad($newBookingId, 5, '0', STR_PAD_LEFT)]);
                        
                        logActivity($pdo, 'Booking Created', "Created Booking RES-" . str_pad($newBookingId, 5, '0', STR_PAD_LEFT) . " (Room ID: $roomId, Guest ID: $userId)");
                        
                        $pdo->commit();
                        $success = "Booking RES-" . str_pad($newBookingId, 5, '0', STR_PAD_LEFT) . " created successfully.";
                    }
                } catch (PDOException $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $error = "Transaction failed: " . $e->getMessage();
                }
            }
        }
        
        // 2. EDIT Booking
        elseif ($action === 'edit') {
            $bookingId = intval($_POST['booking_id'] ?? 0);
            $roomId = intval($_POST['room_id'] ?? 0);
            $checkIn = sanitize($_POST['check_in_date'] ?? '');
            $checkOut = sanitize($_POST['check_out_date'] ?? '');
            $guests = intval($_POST['number_of_guests'] ?? 1);
            $status = sanitize($_POST['status'] ?? 'pending');
            $payStatus = sanitize($_POST['payment_status'] ?? 'pending');
            
            if ($bookingId == 0 || $roomId == 0 || empty($checkIn) || empty($checkOut)) {
                $error = "Please fill in all fields.";
            } elseif (strtotime($checkIn) >= strtotime($checkOut)) {
                $error = "Check-out date must be after check-in date.";
            } else {
                try {
                    $pdo->beginTransaction();
                    
                    // Acquire pessimistic lock on room record to serialize concurrent bookings
                    $stmt = $pdo->prepare("SELECT id, status, price_per_night FROM rooms WHERE id = ? FOR UPDATE");
                    $stmt->execute([$roomId]);
                    $roomRecord = $stmt->fetch();
                    
                    if (!$roomRecord || $roomRecord['status'] === 'maintenance') {
                        $error = "Selected room is currently under maintenance or not found.";
                        $pdo->rollBack();
                    } else {
                        $stmt = $pdo->prepare("SELECT room_id, check_in_date, check_out_date FROM bookings WHERE id = ?");
                        $stmt->execute([$bookingId]);
                        $orig = $stmt->fetch();
                        
                        $changed = ($orig['room_id'] != $roomId || $orig['check_in_date'] != $checkIn || $orig['check_out_date'] != $checkOut);
                        $available = true;
                        if ($changed) {
                            $available = isRoomAvailable($pdo, $roomId, $checkIn, $checkOut, $bookingId);
                        }
                        
                        if (!$available) {
                            $error = "Selected room is not available during those dates.";
                            $pdo->rollBack();
                        } else {
                            $price = $roomRecord['price_per_night'];
                            $nights = calculateNights($checkIn, $checkOut);
                            $totalPrice = $price * $nights;
                            
                            // Update Booking
                            $stmt = $pdo->prepare("UPDATE bookings SET room_id = ?, check_in_date = ?, check_out_date = ?, total_price = ?, number_of_guests = ?, status = ? WHERE id = ?");
                            $stmt->execute([$roomId, $checkIn, $checkOut, $totalPrice, $guests, $status, $bookingId]);
                            
                            // Update Payment
                            $stmt = $pdo->prepare("UPDATE payments SET amount = ?, payment_status = ? WHERE booking_id = ?");
                            $stmt->execute([$totalPrice, $payStatus, $bookingId]);
                            
                            // Free original room status if changed
                            if ($orig['room_id'] != $roomId) {
                                $stmt = $pdo->prepare("UPDATE rooms SET status = 'available' WHERE id = ?");
                                $stmt->execute([$orig['room_id']]);
                            }
                            
                            // Apply new room status
                            $today = date('Y-m-d');
                            if ($checkIn <= $today && $checkOut >= $today) {
                                $newRoomStatus = 'available';
                                if ($status === 'checked_in') {
                                    $newRoomStatus = 'occupied';
                                } elseif ($status === 'confirmed' || $status === 'pending') {
                                    $newRoomStatus = 'reserved';
                                }
                                $stmt = $pdo->prepare("UPDATE rooms SET status = ? WHERE id = ?");
                                $stmt->execute([$newRoomStatus, $roomId]);
                            }
                            
                            logActivity($pdo, 'Booking Edited', "Updated Booking RES-" . str_pad($bookingId, 5, '0', STR_PAD_LEFT) . " (Room ID: $roomId, Status: $status)");
                            
                            $pdo->commit();
                            $success = "Booking details updated successfully.";
                        }
                    }
                } catch (PDOException $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $error = "Update failed: " . $e->getMessage();
                }
            }
        }
        
        // 3. CONFIRM Booking
        elseif ($action === 'confirm') {
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = ?");
                $stmt->execute([$bookingId = sanitize($_POST['booking_id'])]);
                
                $stmt = $pdo->prepare("UPDATE payments SET payment_status = 'completed' WHERE booking_id = ?");
                $stmt->execute([$bookingId]);
                
                logActivity($pdo, 'Booking Confirmed', "Confirmed Booking RES-" . str_pad($bookingId, 5, '0', STR_PAD_LEFT) . " and marked payment as completed");
                
                $pdo->commit();
                $success = "Reservation confirmed and payment completed.";
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = "Operation failed: " . $e->getMessage();
            }
        }
        
        // 4. CHECK-IN
        elseif ($action === 'check_in') {
            try {
                $pdo->beginTransaction();
                $bookingId = sanitize($_POST['booking_id']);
                
                $stmt = $pdo->prepare("UPDATE bookings SET status = 'checked_in' WHERE id = ?");
                $stmt->execute([$bookingId]);
                
                $stmt = $pdo->prepare("SELECT room_id FROM bookings WHERE id = ?");
                $stmt->execute([$bookingId]);
                $roomId = $stmt->fetchColumn();
                
                $stmt = $pdo->prepare("UPDATE rooms SET status = 'occupied' WHERE id = ?");
                $stmt->execute([$roomId]);
                
                $stmt = $pdo->prepare("INSERT INTO notifications (message, type) VALUES (?, 'check_in')");
                $stmt->execute(["Guest checked in successfully for Booking RES-" . str_pad($bookingId, 5, '0', STR_PAD_LEFT)]);
                
                logActivity($pdo, 'Guest Check-In', "Checked in guest for Booking RES-" . str_pad($bookingId, 5, '0', STR_PAD_LEFT) . ", Room status set to Occupied");
                
                $pdo->commit();
                $success = "Guest checked in successfully. Room status set to Occupied.";
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = "Operation failed: " . $e->getMessage();
            }
        }
        
        // 5. CHECK-OUT
        elseif ($action === 'check_out') {
            try {
                $pdo->beginTransaction();
                $bookingId = sanitize($_POST['booking_id']);
                
                $stmt = $pdo->prepare("UPDATE bookings SET status = 'checked_out' WHERE id = ?");
                $stmt->execute([$bookingId]);
                
                $stmt = $pdo->prepare("SELECT room_id FROM bookings WHERE id = ?");
                $stmt->execute([$bookingId]);
                $roomId = $stmt->fetchColumn();
                
                $stmt = $pdo->prepare("UPDATE rooms SET status = 'available' WHERE id = ?");
                $stmt->execute([$roomId]);
                
                // Queue Housekeeping task
                $stmt = $pdo->prepare("INSERT INTO housekeeping (room_id, cleaning_date, status, notes) VALUES (?, CURRENT_DATE(), 'Pending', 'Guest checkout room turnover.')");
                $stmt->execute([$roomId]);
                
                $stmt = $pdo->prepare("INSERT INTO notifications (message, type) VALUES (?, 'check_out')");
                $stmt->execute(["Guest checked out from Room " . $roomId . ". Cleaning request generated."]);
                
                logActivity($pdo, 'Guest Check-Out', "Checked out guest for Booking RES-" . str_pad($bookingId, 5, '0', STR_PAD_LEFT) . ", Room status set to Available");
                
                $pdo->commit();
                $success = "Guest checked out successfully. Housekeeping checklist created.";
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = "Operation failed: " . $e->getMessage();
            }
        }
        
        // 6. CANCEL Booking
        elseif ($action === 'cancel') {
            try {
                $pdo->beginTransaction();
                $bookingId = sanitize($_POST['booking_id']);
                
                $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?");
                $stmt->execute([$bookingId]);
                
                $stmt = $pdo->prepare("SELECT room_id FROM bookings WHERE id = ?");
                $stmt->execute([$bookingId]);
                $roomId = $stmt->fetchColumn();
                
                $stmt = $pdo->prepare("UPDATE rooms SET status = 'available' WHERE id = ?");
                $stmt->execute([$roomId]);
                
                $stmt = $pdo->prepare("UPDATE payments SET payment_status = 'failed' WHERE booking_id = ?");
                $stmt->execute([$bookingId]);
                
                logActivity($pdo, 'Booking Cancelled', "Cancelled Booking RES-" . str_pad($bookingId, 5, '0', STR_PAD_LEFT));
                
                $pdo->commit();
                $success = "Reservation cancelled successfully.";
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = "Operation failed: " . $e->getMessage();
            }
        }
        
        // 7. DELETE booking record
        elseif ($action === 'delete') {
            if (!in_array($_SESSION['user_role'], ['admin', 'manager'])) {
                $error = "Access denied. Only Admins and Managers can delete bookings.";
            } else {
                $bookingId = sanitize($_POST['booking_id']);
                try {
                    $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
                    $stmt->execute([$bookingId]);
                    logActivity($pdo, 'Booking Deleted', "Permanently deleted Booking ID $bookingId");
                    $success = "Booking record deleted.";
                } catch (PDOException $e) {
                    $error = "Operation failed: " . $e->getMessage();
                }
            }
        }
    }
}

// Search and Filter variables
$search = sanitize($_GET['search'] ?? '');
$statusFilter = sanitize($_GET['status'] ?? '');

// Load bookings
try {
    $sql = "
        SELECT b.*, r.room_number, r.type as room_type, u.name as customer_name, u.email as customer_email, p.payment_method, p.payment_status, p.transaction_id
        FROM bookings b
        JOIN rooms r ON b.room_id = r.id
        JOIN users u ON b.user_id = u.id
        LEFT JOIN payments p ON p.booking_id = b.id
        WHERE 1=1
    ";
    
    $params = [];
    if (!empty($search)) {
        $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR r.room_number LIKE ? OR b.id LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    if (!empty($statusFilter)) {
        $sql .= " AND b.status = ?";
        $params[] = $statusFilter;
    }
    
    // Count query for pagination
    $countSql = "
        SELECT COUNT(*) 
        FROM bookings b
        JOIN rooms r ON b.room_id = r.id
        JOIN users u ON b.user_id = u.id
        WHERE 1=1
    ";
    if (!empty($search)) {
        $countSql .= " AND (u.name LIKE ? OR u.email LIKE ? OR r.room_number LIKE ? OR b.id LIKE ?)";
    }
    if (!empty($statusFilter)) {
        $countSql .= " AND b.status = ?";
    }
    
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalBookingsCount = $countStmt->fetchColumn() ?: 0;
    
    $limit = 10;
    $totalPages = ceil($totalBookingsCount / $limit);
    $page = isset($_GET['page']) ? max(1, min($totalPages, intval($_GET['page']))) : 1;
    if ($totalPages < 1) $page = 1;
    $offset = ($page - 1) * $limit;
    
    $sql .= " ORDER BY b.created_at DESC LIMIT $limit OFFSET $offset";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $bookings = $stmt->fetchAll();
    
    // Fetch Customers and Rooms for modal creation
    $customers = $pdo->query("SELECT id, name, email FROM users WHERE role = 'customer' ORDER BY name ASC")->fetchAll();
    $rooms = $pdo->query("SELECT id, room_number, type, price_per_night FROM rooms ORDER BY room_number ASC")->fetchAll();
    
} catch (PDOException $e) {
    die("Database query failure: " . $e->getMessage());
}

$pageTitle = "Stay Reservations | Admin Panel";
$loadAdminCss = true;
$loadAdminJs = true;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="admin-layout">
    <!-- Admin Sidebar -->
    <aside class="admin-sidebar">
        <!-- Logo -->
        <div class="lodgify-logo" style="margin-bottom: 20px;">
            <div class="lodgify-logo-icon">
                <span></span><span></span>
                <span></span><span></span>
            </div>
            <span>Lodgify</span>
            <span style="font-size: 0.65rem; background-color: #e2f784; color: #051611; font-weight: 700; padding: 2px 6px; border-radius: 20px; margin-left: 6px;">V 1.0</span>
        </div>

        <ul class="admin-sidebar-menu">
            <li><a href="<?php echo BASE_URL; ?>admin/dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a></li>
            <li class="active"><a href="<?php echo BASE_URL; ?>admin/bookings.php"><i class="fa-solid fa-calendar-check"></i> Reservations</a></li>
            <li><a href="<?php echo BASE_URL; ?>admin/rooms.php"><i class="fa-solid fa-door-open"></i> Rooms</a></li>
            <li><a href="<?php echo BASE_URL; ?>admin/customers.php"><i class="fa-solid fa-users"></i> Guests</a></li>
            <?php if (in_array($_SESSION['user_role'], ['admin', 'manager'])): ?>
                <li><a href="<?php echo BASE_URL; ?>admin/staff.php"><i class="fa-solid fa-user-tie"></i> Staff Roster</a></li>
            <?php endif; ?>
            <li><a href="<?php echo BASE_URL; ?>admin/housekeeping.php"><i class="fa-solid fa-broom"></i> Housekeeping</a></li>
            <?php if (in_array($_SESSION['user_role'], ['admin', 'manager', 'accountant'])): ?>
                <li><a href="<?php echo BASE_URL; ?>admin/payments.php"><i class="fa-solid fa-wallet"></i> Financials</a></li>
                <li><a href="<?php echo BASE_URL; ?>admin/reports.php"><i class="fa-solid fa-star-half-stroke"></i> Reports</a></li>
            <?php endif; ?>
            <?php if (in_array($_SESSION['user_role'], ['admin', 'manager'])): ?>
                <li><a href="<?php echo BASE_URL; ?>admin/coupons.php"><i class="fa-solid fa-tags"></i> Coupons</a></li>
                <li><a href="<?php echo BASE_URL; ?>admin/reviews.php"><i class="fa-solid fa-comment-dots"></i> Guest Reviews</a></li>
                <li><a href="<?php echo BASE_URL; ?>admin/settings.php"><i class="fa-solid fa-gears"></i> General Settings</a></li>
            <?php endif; ?>
            <li class="dropdown-divider"></li>
            <li><a href="<?php echo BASE_URL; ?>auth/logout.php" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
        </ul>
    </aside>

    <!-- Admin Content -->
    <main class="admin-content">
        <div class="admin-page-header">
            <h2>Guest Bookings Directory</h2>
            <button id="add-booking-btn" class="btn btn-gold btn-sm"><i class="fa-solid fa-plus"></i> Create Stay Booking</button>
        </div>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <span><?php echo $success; ?></span>
                <button type="button" class="btn-close" onclick="this.parentElement.remove();">&times;</button>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <span><?php echo $error; ?></span>
                <button type="button" class="btn-close" onclick="this.parentElement.remove();">&times;</button>
            </div>
        <?php endif; ?>

        <!-- Filters Block -->
        <div class="admin-panel-card" style="padding: 15px 20px;">
            <form method="GET" action="" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-end;">
                <div class="form-group" style="flex-grow: 1; min-width: 250px;">
                    <label for="search" style="font-size: 0.75rem; font-weight: 600;">Search Guest Name, Room or ID</label>
                    <input type="text" id="search" name="search" class="form-control" placeholder="e.g. John Doe, 101, RES-00003" value="<?php echo htmlspecialchars($search); ?>" style="padding: 8px 12px; height: 38px;">
                </div>
                
                <div class="form-group" style="width: 200px;">
                    <label for="filter_status" style="font-size: 0.75rem; font-weight: 600;">Booking Status</label>
                    <select id="filter_status" name="status" class="form-control" style="padding: 8px 12px; height: 38px;">
                        <option value="">All Reservations</option>
                        <option value="pending" <?php echo ($statusFilter === 'pending') ? 'selected' : ''; ?>>Pending</option>
                        <option value="confirmed" <?php echo ($statusFilter === 'confirmed') ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="checked_in" <?php echo ($statusFilter === 'checked_in') ? 'selected' : ''; ?>>Checked In</option>
                        <option value="checked_out" <?php echo ($statusFilter === 'checked_out') ? 'selected' : ''; ?>>Checked Out</option>
                        <option value="cancelled" <?php echo ($statusFilter === 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-gold btn-sm" style="height: 38px; padding: 0 20px;"><i class="fa-solid fa-filter"></i> Apply</button>
                    <a href="bookings.php" class="btn btn-dark btn-sm" style="height: 38px; padding: 0 20px; display: inline-flex; align-items: center; justify-content: center;"><i class="fa-solid fa-rotate-left"></i> Reset</a>
                </div>
            </form>
        </div>

        <!-- Table Grid -->
        <div class="admin-panel-card">
            <h3 class="admin-panel-title">Fulfillment Logs</h3>
            <div class="table-responsive">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Guest Details</th>
                            <th>Stay Details</th>
                            <th>Nights</th>
                            <th>Total Price</th>
                            <th>Billing Info</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($bookings)): ?>
                            <?php foreach ($bookings as $booking): ?>
                                <tr>
                                    <td><strong>RES-<?php echo str_pad($booking['id'], 5, '0', STR_PAD_LEFT); ?></strong></td>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($booking['customer_name']); ?></strong><br>
                                            <span style="font-size: 0.75rem; color: var(--text-muted);"><?php echo htmlspecialchars($booking['customer_email']); ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <div>
                                            <strong>Room <?php echo htmlspecialchars($booking['room_number']); ?></strong> (<?php echo htmlspecialchars($booking['room_type']); ?>)<br>
                                            <span style="font-size: 0.75rem; color: var(--text-muted);"><?php echo formatDate($booking['check_in_date']); ?> to <?php echo formatDate($booking['check_out_date']); ?></span>
                                        </div>
                                    </td>
                                    <td><?php echo calculateNights($booking['check_in_date'], $booking['check_out_date']); ?></td>
                                    <td><strong><?php echo CURRENCY . number_format($booking['total_price'], 2); ?></strong></td>
                                    <td>
                                        <div style="font-size: 0.75rem;">
                                            <span>Method: <?php echo htmlspecialchars($booking['payment_method'] ?: 'N/A'); ?></span><br>
                                            <span>Status: <span class="badge badge-<?php echo $booking['payment_status'] ?: 'pending'; ?>" style="font-size: 0.65rem; padding: 2px 5px;"><?php echo htmlspecialchars($booking['payment_status'] ?: 'pending'); ?></span></span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo $booking['status']; ?>">
                                            <?php echo htmlspecialchars($booking['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                            <?php if ($booking['status'] === 'pending'): ?>
                                                <form action="" method="POST" style="display: inline;">
                                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                    <input type="hidden" name="booking_action" value="confirm">
                                                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                    <button type="submit" class="btn btn-gold btn-sm" style="padding: 5px 8px; font-size: 0.65rem;" title="Confirm Booking"><i class="fa-solid fa-check"></i></button>
                                                </form>
                                            <?php endif; ?>

                                            <?php if ($booking['status'] === 'confirmed'): ?>
                                                <form action="" method="POST" style="display: inline;">
                                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                    <input type="hidden" name="booking_action" value="check_in">
                                                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                    <button type="submit" class="btn btn-blue btn-sm" style="padding: 5px 8px; font-size: 0.65rem; background: var(--gradient-blue);" title="Check-In Guest"><i class="fa-solid fa-sign-in"></i> In</button>
                                                </form>
                                            <?php endif; ?>

                                            <?php if ($booking['status'] === 'checked_in'): ?>
                                                <form action="" method="POST" style="display: inline;">
                                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                    <input type="hidden" name="booking_action" value="check_out">
                                                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                    <button type="submit" class="btn btn-gold btn-sm" style="padding: 5px 8px; font-size: 0.65rem;" title="Check-Out Guest"><i class="fa-solid fa-sign-out"></i> Out</button>
                                                </form>
                                            <?php endif; ?>

                                            <?php if ($booking['status'] !== 'cancelled' && $booking['status'] !== 'checked_out'): ?>
                                                <form action="" method="POST" style="display: inline;">
                                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                    <input type="hidden" name="booking_action" value="cancel">
                                                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                    <button type="submit" class="btn btn-dark btn-sm confirm-delete" style="padding: 5px 8px; font-size: 0.65rem; color: var(--danger); border-color: rgba(239,68,68,0.2);" data-message="Cancel stay RES-<?php echo str_pad($booking['id'], 5, '0', STR_PAD_LEFT); ?>?" title="Cancel Booking"><i class="fa-solid fa-rectangle-xmark"></i></button>
                                                </form>
                                            <?php endif; ?>

                                            <button class="btn btn-dark btn-sm edit-booking-btn" style="padding: 5px 8px; font-size: 0.65rem;"
                                                data-id="<?php echo $booking['id']; ?>"
                                                data-user-id="<?php echo $booking['user_id']; ?>"
                                                data-room-id="<?php echo $booking['room_id']; ?>"
                                                data-checkin="<?php echo $booking['check_in_date']; ?>"
                                                data-checkout="<?php echo $booking['check_out_date']; ?>"
                                                data-guests="<?php echo $booking['number_of_guests']; ?>"
                                                data-status="<?php echo $booking['status']; ?>"
                                                data-paystatus="<?php echo $booking['payment_status']; ?>">
                                                <i class="fa-solid fa-edit"></i>
                                            </button>

                                            <?php if (in_array($_SESSION['user_role'], ['admin', 'manager'])): ?>
                                             <form action="" method="POST" style="display: inline;">
                                                 <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                 <input type="hidden" name="booking_action" value="delete">
                                                 <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                 <button type="submit" class="btn btn-dark btn-sm confirm-delete" style="padding: 5px 8px; font-size: 0.65rem; opacity: 0.7;" data-message="Permanently remove RES-<?php echo str_pad($booking['id'], 5, '0', STR_PAD_LEFT); ?> stay logs?" title="Delete Booking"><i class="fa-solid fa-trash"></i></button>
                                             </form>
                                             <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; color: var(--text-muted); padding: 35px 0;">No reservations match the search filter.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ($totalPages > 1): ?>
                <div class="pagination" style="display: flex; justify-content: center; gap: 8px; margin-top: 20px; padding-bottom: 15px;">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($statusFilter); ?>" class="btn btn-dark btn-sm">&laquo; Previous</a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($statusFilter); ?>" class="btn <?php echo ($i === $page) ? 'btn-gold' : 'btn-dark'; ?> btn-sm"><?php echo $i; ?></a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($statusFilter); ?>" class="btn btn-dark btn-sm">Next &raquo;</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Modal for Create and Edit Booking -->
<div id="booking-modal" class="modal-overlay">
    <div class="modal-dialog" style="max-width: 600px;">
        <div class="modal-header">
            <h3 id="booking-modal-title">Create Stay Booking</h3>
            <button id="booking-modal-close-btn" class="btn-close">&times;</button>
        </div>
        <form id="booking-form" action="" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="booking_action" id="booking-action" value="add">
            <input type="hidden" name="booking_id" id="booking-id" value="">
            
            <div class="modal-body">
                <div class="admin-form-grid">
                    <!-- Guest Select - only editable on Create -->
                    <div class="form-group" id="guest-select-container">
                        <label for="user_id">Select Guest Profile *</label>
                        <select id="user_id" name="user_id" class="form-control" required>
                            <option value="">-- Choose Registered Customer --</option>
                            <?php foreach ($customers as $c): ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?> (<?php echo htmlspecialchars($c['email']); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Room Assignment -->
                    <div class="form-group">
                        <label for="room_id">Select Stay Room *</label>
                        <select id="room_id" name="room_id" class="form-control" required>
                            <option value="">-- Choose Room Number --</option>
                            <?php foreach ($rooms as $r): ?>
                                <option value="<?php echo $r['id']; ?>">Room <?php echo htmlspecialchars($r['room_number']); ?> - <?php echo htmlspecialchars($r['type']); ?> ($<?php echo $r['price_per_night']; ?>/night)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="check_in_date">Check-In Date *</label>
                        <input type="date" id="check_in_date" name="check_in_date" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="check_out_date">Check-Out Date *</label>
                        <input type="date" id="check_out_date" name="check_out_date" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="number_of_guests">Number of Guests *</label>
                        <input type="number" id="number_of_guests" name="number_of_guests" class="form-control" min="1" max="10" value="1" required>
                    </div>

                    <div class="form-group">
                        <label for="status">Reservation Status</label>
                        <select id="status" name="status" class="form-control">
                            <option value="pending">Pending</option>
                            <option value="confirmed">Confirmed</option>
                            <option value="checked_in">Checked In</option>
                            <option value="checked_out">Checked Out</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>

                    <!-- Payment configurations (For Create view only) -->
                    <div class="form-group pay-fields">
                        <label for="payment_method">Payment Gateway</label>
                        <select id="payment_method" name="payment_method" class="form-control">
                            <option value="Credit Card">Credit Card</option>
                            <option value="PayPal">PayPal</option>
                            <option value="Cash">Cash / Desk Check</option>
                        </select>
                    </div>

                    <div class="form-group pay-fields">
                        <label for="payment_status">Billing Status</label>
                        <select id="payment_status" name="payment_status" class="form-control">
                            <option value="pending">Pending Invoice</option>
                            <option value="completed">Paid Completed</option>
                            <option value="failed">Failed / Declined</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" id="booking-modal-cancel-btn" class="btn btn-dark btn-sm">Cancel</button>
                <button type="submit" class="btn btn-gold btn-sm">Save Reservation</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const addBookingBtn = document.getElementById('add-booking-btn');
    const bookingModal = document.getElementById('booking-modal');
    const closeBtn = document.getElementById('booking-modal-close-btn');
    const cancelBtn = document.getElementById('booking-modal-cancel-btn');
    
    const modalTitle = document.getElementById('booking-modal-title');
    const bookingForm = document.getElementById('booking-form');
    const bookingAction = document.getElementById('booking-action');
    const bookingId = document.getElementById('booking-id');
    const guestSelectContainer = document.getElementById('guest-select-container');
    const guestSelect = document.getElementById('user_id');
    
    const roomIdSelect = document.getElementById('room_id');
    const checkInInput = document.getElementById('check_in_date');
    const checkOutInput = document.getElementById('check_out_date');
    const guestsInput = document.getElementById('number_of_guests');
    const statusSelect = document.getElementById('status');
    const payFields = document.querySelectorAll('.pay-fields');
    const paymentStatusSelect = document.getElementById('payment_status');

    // Add click
    if (addBookingBtn && bookingModal) {
        addBookingBtn.addEventListener('click', function() {
            bookingForm.reset();
            modalTitle.innerText = "Create Stay Booking";
            bookingAction.value = "add";
            bookingId.value = "";
            guestSelectContainer.style.display = "block";
            guestSelect.required = true;
            payFields.forEach(f => f.style.display = "block");
            
            openBookingModal();
        });
    }

    // Edit click
    const editBtns = document.querySelectorAll('.edit-booking-btn');
    editBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            bookingForm.reset();
            
            const id = this.dataset.id;
            const userId = this.dataset.userId;
            const roomId = this.dataset.roomId;
            const checkIn = this.dataset.checkin;
            const checkOut = this.dataset.checkout;
            const guests = this.dataset.guests;
            const status = this.dataset.status;
            const payStatus = this.dataset.paystatus;
            
            modalTitle.innerText = "Edit Stay Details: RES-" + id.padStart(5, '0');
            bookingAction.value = "edit";
            bookingId.value = id;
            
            // Hide guest selection in edit mode
            guestSelectContainer.style.display = "none";
            guestSelect.required = false;
            
            // Populate
            roomIdSelect.value = roomId;
            checkInInput.value = checkIn;
            checkOutInput.value = checkOut;
            guestsInput.value = guests;
            statusSelect.value = status;
            
            // Show only payment status in edit mode (method is fixed)
            payFields.forEach(f => {
                if (f.contains(paymentStatusSelect)) {
                    f.style.display = "block";
                } else {
                    f.style.display = "none";
                }
            });
            paymentStatusSelect.value = payStatus;

            openBookingModal();
        });
    });

    if (closeBtn) closeBtn.addEventListener('click', closeBookingModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeBookingModal);

    function openBookingModal() {
        bookingModal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeBookingModal() {
        if (bookingModal) {
            bookingModal.classList.remove('active');
            document.body.style.overflow = '';
        }
    }

    // Simple delete confirmations
    document.querySelectorAll('.confirm-delete').forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (!confirm(this.dataset.message || "Are you sure?")) {
                e.preventDefault();
            }
        });
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
