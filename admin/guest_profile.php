<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Authorized roles: admin, manager, receptionist
requireRole(['admin', 'manager', 'receptionist']);

$customerId = intval($_GET['id'] ?? 0);
if ($customerId == 0) {
    setNotification("Invalid guest selection.", "danger");
    redirect(BASE_URL . 'admin/customers.php');
}

// Fetch guest profile details
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$customerId]);
    $guest = $stmt->fetch();
    
    if (!$guest) {
        setNotification("Guest profile not found.", "danger");
        redirect(BASE_URL . 'admin/customers.php');
    }

    // Fetch guest stay bookings
    $stmt = $pdo->prepare("
        SELECT b.*, r.room_number, r.type as room_type, r.price_per_night, p.payment_method, p.payment_status, p.transaction_id
        FROM bookings b
        JOIN rooms r ON b.room_id = r.id
        LEFT JOIN payments p ON p.booking_id = b.id
        WHERE b.user_id = ?
        ORDER BY b.check_in_date DESC
    ");
    $stmt->execute([$customerId]);
    $bookings = $stmt->fetchAll();

    // Separate into active and historical
    $currentBooking = null;
    $historyBookings = [];
    $today = date('Y-m-d');
    
    foreach ($bookings as $b) {
        if ($b['status'] === 'checked_in' || ($b['status'] === 'confirmed' && $b['check_in_date'] <= $today && $b['check_out_date'] >= $today)) {
            $currentBooking = $b;
        } else {
            $historyBookings[] = $b;
        }
    }
} catch (PDOException $e) {
    die("Query failure: " . $e->getMessage());
}

$pageTitle = "Guest Stay History Profile | " . htmlspecialchars($guest['name']);
$loadAdminCss = true;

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
            <li><a href="<?php echo BASE_URL; ?>admin/bookings.php"><i class="fa-solid fa-calendar-check"></i> Reservations</a></li>
            <li><a href="<?php echo BASE_URL; ?>admin/rooms.php"><i class="fa-solid fa-door-open"></i> Rooms</a></li>
            <li class="active"><a href="<?php echo BASE_URL; ?>admin/customers.php"><i class="fa-solid fa-users"></i> Guests</a></li>
            <?php if (in_array($_SESSION['user_role'], ['admin', 'manager'])): ?>
                <li><a href="<?php echo BASE_URL; ?>admin/staff.php"><i class="fa-solid fa-user-tie"></i> Staff Roster</a></li>
            <?php endif; ?>
            <li><a href="<?php echo BASE_URL; ?>admin/housekeeping.php"><i class="fa-solid fa-broom"></i> Housekeeping</a></li>
            <?php if (in_array($_SESSION['user_role'], ['admin', 'manager', 'accountant'])): ?>
                <li><a href="<?php echo BASE_URL; ?>admin/payments.php"><i class="fa-solid fa-wallet"></i> Financials</a></li>
                <li><a href="<?php echo BASE_URL; ?>admin/reports.php"><i class="fa-solid fa-star-half-stroke"></i> Reports</a></li>
            <?php endif; ?>
            <?php if (in_array($_SESSION['user_role'], ['admin', 'manager'])): ?>
                <li><a href="<?php echo BASE_URL; ?>admin/settings.php"><i class="fa-solid fa-gears"></i> General Settings</a></li>
            <?php endif; ?>
            <li class="dropdown-divider"></li>
            <li><a href="<?php echo BASE_URL; ?>auth/logout.php" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
        </ul>
    </aside>

    <!-- Admin Content -->
    <main class="admin-content">
        <div class="admin-page-header">
            <div>
                <a href="customers.php" style="color: var(--accent-gold); font-size: 0.9rem; font-weight: 600;"><i class="fa-solid fa-chevron-left"></i> Back to Guest Roster</a>
                <h2 style="margin-top: 5px;">Guest Stay Profile</h2>
            </div>
        </div>

        <div class="lodgify-main-grid">
            <!-- Left Side: Profile Summary Card & Active Booking -->
            <div class="lodgify-left-col">
                <!-- Summary Card -->
                <div class="admin-panel-card">
                    <div style="display: flex; align-items: center; gap: 20px; border-bottom: 1px solid var(--border-light); padding-bottom: 20px; margin-bottom: 20px;">
                        <div style="width: 80px; height: 80px; border-radius: 50%; background: var(--gradient-blue); color: white; display: flex; align-items: center; justify-content: center; font-size: 2.2rem; font-weight: 800; text-transform: uppercase;">
                            <?php echo substr($guest['name'], 0, 1); ?>
                        </div>
                        <div>
                            <span style="font-size: 0.75rem; color: var(--text-muted); font-weight: 700; text-transform: uppercase;">Guest Profile</span>
                            <h3 style="font-size: 1.6rem; color: var(--text-primary);"><?php echo htmlspecialchars($guest['name']); ?></h3>
                            <span class="badge badge-<?php echo ($guest['status'] === 'active') ? 'confirmed' : 'cancelled'; ?>" style="margin-top: 5px;">
                                <?php echo htmlspecialchars($guest['status']); ?> Account
                            </span>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div>
                            <span style="display: block; font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">GUEST ID</span>
                            <strong style="font-size: 1rem; color: var(--text-primary);">USR-<?php echo str_pad($guest['id'], 4, '0', STR_PAD_LEFT); ?></strong>
                        </div>
                        <div>
                            <span style="display: block; font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">EMAIL</span>
                            <strong style="font-size: 0.95rem; color: var(--text-primary);"><?php echo htmlspecialchars($guest['email']); ?></strong>
                        </div>
                        <div>
                            <span style="display: block; font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">PHONE NUMBER</span>
                            <strong style="font-size: 0.95rem; color: var(--text-primary);"><?php echo htmlspecialchars($guest['phone'] ?: 'None'); ?></strong>
                        </div>
                        <div>
                            <span style="display: block; font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">NATIONALITY</span>
                            <strong style="font-size: 0.95rem; color: var(--text-primary);"><?php echo htmlspecialchars($guest['nationality'] ?: 'Not configured'); ?></strong>
                        </div>
                        <div style="grid-column: span 2;">
                            <span style="display: block; font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">PHYSICAL ADDRESS</span>
                            <strong style="font-size: 0.95rem; color: var(--text-primary);"><?php echo htmlspecialchars($guest['address'] ?: 'Not configured'); ?></strong>
                        </div>
                    </div>
                </div>

                <!-- Active Booking Panel -->
                <div class="admin-panel-card">
                    <h3 class="admin-panel-title">Active Booking Schedule</h3>
                    <?php if ($currentBooking): ?>
                        <div style="background-color: #f0fdf4; border: 1.5px solid #bbf7d0; border-radius: var(--border-radius-md); padding: 20px; display: flex; flex-direction: column; gap: 15px;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <span style="font-size: 0.7rem; font-weight: bold; color: var(--success); text-transform: uppercase;">Active Schedule</span>
                                    <h4 style="font-size: 1.25rem;">RES-<?php echo str_pad($currentBooking['id'], 5, '0', STR_PAD_LEFT); ?></h4>
                                </div>
                                <span class="badge badge-<?php echo $currentBooking['status']; ?>" style="font-size: 0.8rem; padding: 4px 10px;">
                                    <?php echo htmlspecialchars($currentBooking['status']); ?>
                                </span>
                            </div>
                            
                            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; border-top: 1px dashed #bbf7d0; padding-top: 15px; font-size: 0.9rem;">
                                <div>
                                    <span style="display: block; font-size: 0.75rem; color: var(--text-muted);">Stay Unit</span>
                                    <strong>Room <?php echo htmlspecialchars($currentBooking['room_number']); ?></strong> (<?php echo htmlspecialchars($currentBooking['room_type']); ?>)
                                </div>
                                <div>
                                    <span style="display: block; font-size: 0.75rem; color: var(--text-muted);">Check-In</span>
                                    <strong><?php echo formatDate($currentBooking['check_in_date']); ?></strong>
                                </div>
                                <div>
                                    <span style="display: block; font-size: 0.75rem; color: var(--text-muted);">Check-Out</span>
                                    <strong><?php echo formatDate($currentBooking['check_out_date']); ?></strong>
                                </div>
                                <div>
                                    <span style="display: block; font-size: 0.75rem; color: var(--text-muted);">Total Price</span>
                                    <strong class="gold-text"><?php echo CURRENCY . number_format($currentBooking['total_price'], 2); ?></strong>
                                </div>
                                <div>
                                    <span style="display: block; font-size: 0.75rem; color: var(--text-muted);">Occupants</span>
                                    <strong><?php echo $currentBooking['number_of_guests']; ?> Guests</strong>
                                </div>
                                <div>
                                    <span style="display: block; font-size: 0.75rem; color: var(--text-muted);">Billing Status</span>
                                    <span class="badge badge-<?php echo $currentBooking['payment_status'] ?: 'pending'; ?>" style="font-size: 0.7rem;"><?php echo htmlspecialchars($currentBooking['payment_status'] ?: 'pending'); ?></span>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <p style="color: var(--text-muted); text-align: center; padding: 25px 0;">No active check-ins or upcoming check-ins scheduled for today.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Side: Historical Log timeline -->
            <div class="lodgify-right-col">
                <div class="admin-panel-card">
                    <h3 class="admin-panel-title">Past Bookings History</h3>
                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <?php if (!empty($historyBookings)): ?>
                            <?php foreach ($historyBookings as $hb): ?>
                                <div style="border-left: 3px solid var(--accent-gold); padding-left: 15px; margin-bottom: 5px;">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <strong>RES-<?php echo str_pad($hb['id'], 5, '0', STR_PAD_LEFT); ?></strong>
                                        <span class="badge badge-<?php echo $hb['status']; ?>" style="font-size: 0.65rem;">
                                            <?php echo htmlspecialchars($hb['status']); ?>
                                        </span>
                                    </div>
                                    <p style="font-size: 0.85rem; color: var(--text-primary); margin-top: 3px;">
                                        Room <?php echo htmlspecialchars($hb['room_number']); ?> (<?php echo htmlspecialchars($hb['room_type']); ?>) | 
                                        <strong><?php echo calculateNights($hb['check_in_date'], $hb['check_out_date']); ?> nights</strong>
                                    </p>
                                    <span style="display: block; font-size: 0.75rem; color: var(--text-muted);">
                                        Timeline: <?php echo formatDate($hb['check_in_date']); ?> to <?php echo formatDate($hb['check_out_date']); ?>
                                    </span>
                                    <span style="font-size: 0.75rem; color: var(--text-muted);">
                                        Fulfillment: <strong class="gold-text"><?php echo CURRENCY . number_format($hb['total_price'], 2); ?></strong> paid via <?php echo htmlspecialchars($hb['payment_method'] ?: 'N/A'); ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: var(--text-muted); text-align: center; padding: 25px 0;">No past reservations logged.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
