<?php
/**
 * THE GRAND ANTIGRAVITY RESORT - Event Halls & Banquets Coordination Console
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(['admin', 'manager', 'receptionist']);

$userRole = $_SESSION['user_role'] ?? '';
$error = '';
$success = '';

// Handle Booking New Event Hall
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'book_event') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF validation failed.";
    } else {
        $hallId = intval($_POST['hall_id'] ?? 0);
        $customerId = intval($_POST['user_id'] ?? 0);
        $startTime = sanitize($_POST['start_time'] ?? '');
        $endTime = sanitize($_POST['end_time'] ?? '');
        $eventType = strtolower(sanitize($_POST['event_type'] ?? 'wedding')); // 'wedding', 'conference', 'birthday', 'corporate'
        
        if ($hallId <= 0 || $customerId <= 0 || empty($startTime) || empty($endTime)) {
            $error = "All booking fields are required.";
        } else {
            try {
                // Check if already booked overlapping times
                $stmt = $pdo->prepare("SELECT id FROM event_bookings WHERE hall_id = ? AND status != 'cancelled' AND (
                    (start_time <= ? AND end_time >= ?) OR
                    (start_time <= ? AND end_time >= ?) OR
                    (start_time >= ? AND end_time <= ?)
                )");
                $stmt->execute([$hallId, $startTime, $startTime, $endTime, $endTime, $startTime, $endTime]);
                if ($stmt->fetch()) {
                    $error = "The selected hall has an overlapping booking for these times.";
                } else {
                    // Fetch hall rate per hour
                    $stmt = $pdo->prepare("SELECT price_per_hour FROM event_halls WHERE id = ?");
                    $stmt->execute([$hallId]);
                    $pricePerHour = $stmt->fetchColumn() ?: 150.00;
                    
                    $hours = (strtotime($endTime) - strtotime($startTime)) / 3600;
                    if ($hours <= 0) $hours = 1;
                    $totalPrice = $hours * $pricePerHour;
                    
                    $stmt = $pdo->prepare("INSERT INTO event_bookings (user_id, hall_id, event_type, start_time, end_time, total_price, status) VALUES (?, ?, ?, ?, ?, ?, 'confirmed')");
                    $stmt->execute([$customerId, $hallId, $eventType, $startTime, $endTime, $totalPrice]);
                    
                    $success = "Event booking registered successfully. Total Cost: " . CURRENCY . number_format($totalPrice, 2);
                    logActivity($pdo, 'Event Hall Booked', "Hall $hallId booked for $eventType ($startTime to $endTime).");
                }
            } catch (PDOException $e) {
                $error = "Database failed: " . $e->getMessage();
            }
        }
    }
}

// Handle Event Status Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_booking') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF validation failed.";
    } else {
        $bookingId = intval($_POST['booking_id'] ?? 0);
        $status = sanitize($_POST['status'] ?? 'confirmed');
        
        try {
            $stmt = $pdo->prepare("UPDATE event_bookings SET status = ? WHERE id = ?");
            $stmt->execute([$status, $bookingId]);
            $success = "Event booking status updated.";
            logActivity($pdo, 'Event Booking Updated', "Event Booking #$bookingId set to $status.");
        } catch (PDOException $e) {
            $error = "Failed to update event booking: " . $e->getMessage();
        }
    }
}

// Fetch Halls and Bookings
try {
    // Setup mock halls if empty
    $hallsCount = $pdo->query("SELECT COUNT(*) FROM event_halls")->fetchColumn();
    if ($hallsCount == 0) {
        $pdo->exec("INSERT INTO event_halls (branch_id, name, capacity, price_per_hour, description) VALUES 
            (1, 'Grand Ballroom', 500, 250.00, 'Palatial ballroom with chandeliers, ideal for weddings.'),
            (1, 'Nebula Conference Center', 150, 120.00, 'Equipped conference room with high-end audio.'),
            (2, 'Lakeside Pavilion', 100, 150.00, 'Open air glass pavilion with scenic views.')
        ");
    }

    $halls = $pdo->query("SELECT * FROM event_halls ORDER BY name ASC")->fetchAll();
    
    // Fetch users for client selector dropdown
    $usersList = $pdo->query("SELECT id, name, email FROM users ORDER BY name ASC LIMIT 100")->fetchAll();
    
    // Fetch upcoming bookings
    $eventBookings = $pdo->query("
        SELECT eb.*, eh.name as hall_name, u.name as customer_name 
        FROM event_bookings eb
        JOIN event_halls eh ON eb.hall_id = eh.id
        JOIN users u ON eb.user_id = u.id
        ORDER BY eb.start_time DESC
        LIMIT 20
    ")->fetchAll();

} catch (PDOException $e) {
    die("Database retrieval error: " . $e->getMessage());
}

$pageTitle = "Event Halls Planning | Staff Console";
$loadAdminCss = true;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="admin-layout">
    <?php 
    $activePage = 'events';
    require_once __DIR__ . '/../includes/sidebar.php'; 
    ?>

    <main class="admin-content">
        <div class="admin-page-header">
            <h2>Resort Events & Banquets Planner</h2>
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

        <!-- Active Halls Grid -->
        <div class="admin-panel-card">
            <h3 class="admin-panel-title"><i class="fa-solid fa-landmark"></i> Configured Venues & Event Halls</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-top: 15px;">
                <?php foreach ($halls as $hall): ?>
                    <div style="background: var(--input-bg); border: 1px solid var(--border-light); padding: 20px; border-radius: 12px; display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <h4 style="margin: 0; color: var(--text-primary);"><?php echo htmlspecialchars($hall['name']); ?></h4>
                            <span style="font-size: 0.75rem; color: var(--accent-gold); display: block; margin: 5px 0 10px; font-weight: bold;">Rate: <?php echo CURRENCY . number_format($hall['price_per_hour'], 2); ?> / hour</span>
                            <p style="font-size: 0.8rem; color: var(--text-muted); line-height: 1.5;"><?php echo htmlspecialchars($hall['description']); ?></p>
                        </div>
                        <div style="margin-top: 15px; border-top: 1px solid var(--border-light); padding-top: 12px; font-size: 0.85rem; display: flex; justify-content: space-between;">
                            <span>Max Capacity:</span>
                            <strong><?php echo $hall['capacity']; ?> guests</strong>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="grid-2">
            <!-- Event Booking Scheduler Form -->
            <div class="admin-panel-card">
                <h3 class="admin-panel-title"><i class="fa-solid fa-calendar-plus"></i> Schedule Hall Event</h3>
                <form action="" method="POST" class="auth-form" style="margin-top: 15px;">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <input type="hidden" name="action" value="book_event">

                    <div class="form-group">
                        <label for="hall_id">Select Hall Venue</label>
                        <select id="hall_id" name="hall_id" class="form-control" required>
                            <option value="">-- Select Hall --</option>
                            <?php foreach ($halls as $h): ?>
                                <option value="<?php echo $h['id']; ?>"><?php echo htmlspecialchars($h['name']); ?> (<?php echo CURRENCY . $h['price_per_hour']; ?>/hr)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="user_id">Select Resort Client</label>
                        <select id="user_id" name="user_id" class="form-control" required>
                            <option value="">-- Select Guest Account --</option>
                            <?php foreach ($usersList as $u): ?>
                                <option value="<?php echo $u['id']; ?>"><?php echo htmlspecialchars($u['name']); ?> (<?php echo htmlspecialchars($u['email']); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="grid-2">
                        <div class="form-group">
                            <label for="start_time">Start Time</label>
                            <input type="datetime-local" id="start_time" name="start_time" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="end_time">End Time</label>
                            <input type="datetime-local" id="end_time" name="end_time" class="form-control" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="event_type">Event Type</label>
                        <select id="event_type" name="event_type" class="form-control">
                            <option value="wedding">Wedding Celebration</option>
                            <option value="conference">Business Conference</option>
                            <option value="birthday">Birthday Bash</option>
                            <option value="corporate">Corporate Seminar</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-gold btn-sm" style="width: 100%; margin-top: 15px;"><i class="fa-solid fa-calendar-check"></i> Book Hall Space</button>
                </form>
            </div>

            <!-- Scheduled Events Calendar Overview -->
            <div class="admin-panel-card">
                <h3 class="admin-panel-title"><i class="fa-solid fa-list-check"></i> Planned Events Schedule</h3>
                <div style="display: flex; flex-direction: column; gap: 15px; margin-top: 15px; max-height: 500px; overflow-y: auto;">
                    <?php if (!empty($eventBookings)): ?>
                        <?php foreach ($eventBookings as $eb): 
                            $badgeColor = 'pending';
                            if ($eb['status'] === 'confirmed') $badgeColor = 'confirmed';
                            elseif ($eb['status'] === 'completed') $badgeColor = 'primary';
                            elseif ($eb['status'] === 'cancelled') $badgeColor = 'failed';
                        ?>
                            <div style="background: var(--input-bg); border: 1px solid var(--border-light); padding: 15px; border-radius: 10px; position: relative;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 1px solid var(--border-light); padding-bottom: 8px; margin-bottom: 8px;">
                                    <div>
                                        <h4 style="margin: 0; color: var(--text-primary); font-size: 0.95rem;"><?php echo htmlspecialchars($eb['customer_name']); ?></h4>
                                        <span style="font-size: 0.75rem; color: var(--text-muted);"><?php echo htmlspecialchars($eb['hall_name']); ?></span>
                                    </div>
                                    <span style="font-size: 0.75rem; font-weight: 700; color: var(--accent-gold);"><?php echo date('M j, g:i A', strtotime($eb['start_time'])); ?></span>
                                </div>
                                <p style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 10px;">
                                    <strong>Type:</strong> <span style="text-transform: capitalize;"><?php echo htmlspecialchars($eb['event_type']); ?></span> | 
                                    <strong>Cost:</strong> <?php echo CURRENCY . number_format($eb['total_price'], 2); ?>
                                </p>
                                <p style="font-size: 0.75rem; color: var(--text-muted); margin-bottom: 10px;">
                                    <strong>Span:</strong> <?php echo date('Y-m-d H:i', strtotime($eb['start_time'])); ?> to <?php echo date('Y-m-d H:i', strtotime($eb['end_time'])); ?>
                                </p>

                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span class="badge badge-<?php echo $badgeColor; ?>" style="font-size: 0.65rem; text-transform: uppercase;"><?php echo htmlspecialchars($eb['status']); ?></span>
                                    
                                    <form action="" method="POST" style="margin: 0;">
                                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                        <input type="hidden" name="action" value="update_booking">
                                        <input type="hidden" name="booking_id" value="<?php echo $eb['id']; ?>">
                                        <select name="status" class="form-control" onchange="this.form.submit()" style="font-size: 0.75rem; padding: 4px 8px; height: auto;">
                                            <option value="">Update Status</option>
                                            <option value="confirmed">Confirmed</option>
                                            <option value="cancelled">Cancelled</option>
                                        </select>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="text-align: center; padding: 50px 0; color: var(--text-muted);">
                            <i class="fa-regular fa-calendar-xmark" style="font-size: 2.2rem; margin-bottom: 15px;"></i>
                            <p>No hall events planned yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
