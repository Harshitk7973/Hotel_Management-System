<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Route guards
requireCustomer();

$user = getLoggedInUser($pdo);

// Fetch Booking Summary Statistics
try {
    // 1. Total bookings count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ?");
    $stmt->execute([$user['id']]);
    $totalBookings = $stmt->fetchColumn();

    // 2. Active bookings count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status IN ('pending', 'confirmed') AND check_out_date >= CURRENT_DATE()");
    $stmt->execute([$user['id']]);
    $activeBookings = $stmt->fetchColumn();

    // 3. Total amount spent (on confirmed/completed bookings)
    $stmt = $pdo->prepare("SELECT SUM(total_price) FROM bookings WHERE user_id = ? AND status = 'confirmed'");
    $stmt->execute([$user['id']]);
    $totalSpent = $stmt->fetchColumn() ?: 0.00;

    // 4. Get active bookings list
    $stmt = $pdo->prepare("
        SELECT b.*, r.room_number, r.type as room_type 
        FROM bookings b
        JOIN rooms r ON b.room_id = r.id
        WHERE b.user_id = ? AND b.status IN ('pending', 'confirmed') AND b.check_out_date >= CURRENT_DATE()
        ORDER BY b.check_in_date ASC
        LIMIT 5
    ");
    $stmt->execute([$user['id']]);
    $recentBookings = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

$pageTitle = "Customer Dashboard | " . HOTEL_NAME;
$loadAdminCss = true; // Use administrative/dashboard layouts
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="admin-layout">
    <!-- User Dashboard Sidebar -->
    <aside class="admin-sidebar">
        <ul class="admin-sidebar-menu">
            <li class="active"><a href="<?php echo BASE_URL; ?>user/dashboard.php"><i class="fa-solid fa-gauge"></i> Overview</a></li>
            <li><a href="<?php echo BASE_URL; ?>user/my-bookings.php"><i class="fa-solid fa-hotel"></i> Active Bookings</a></li>
            <li><a href="<?php echo BASE_URL; ?>user/booking-history.php"><i class="fa-solid fa-clock-rotate-left"></i> Booking History</a></li>
            <li><a href="<?php echo BASE_URL; ?>user/wishlist.php"><i class="fa-solid fa-heart"></i> My Wishlist</a></li>
            <li><a href="<?php echo BASE_URL; ?>user/profile.php"><i class="fa-solid fa-user-gear"></i> Profile Settings</a></li>
            <li><a href="<?php echo BASE_URL; ?>user/saved-payments.php"><i class="fa-solid fa-credit-card"></i> Saved Payments</a></li>
            <li><a href="<?php echo BASE_URL; ?>user/support.php"><i class="fa-solid fa-headset"></i> Support Helpdesk</a></li>
            <li class="dropdown-divider"></li>
            <li><a href="<?php echo BASE_URL; ?>auth/logout.php" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
        </ul>
    </aside>

    <!-- User Dashboard Content -->
    <main class="admin-content">
        <div class="admin-page-header">
            <div>
                <h2>Welcome, <?php echo htmlspecialchars($user['name']); ?></h2>
                <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 5px;">Manage your reservations and profile preferences.</p>
            </div>
            <div>
                <a href="<?php echo BASE_URL; ?>pages/rooms.php" class="btn btn-gold btn-sm"><i class="fa-solid fa-calendar-plus"></i> New Reservation</a>
            </div>
        </div>

        <!-- KPI Cards -->
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-info">
                    <span>Total Bookings</span>
                    <h3><?php echo $totalBookings; ?></h3>
                </div>
                <div class="kpi-icon"><i class="fa-solid fa-suitcase"></i></div>
            </div>

            <div class="kpi-card">
                <div class="kpi-info">
                    <span>Active Stays</span>
                    <h3><?php echo $activeBookings; ?></h3>
                </div>
                <div class="kpi-icon"><i class="fa-solid fa-calendar-check"></i></div>
            </div>

            <div class="kpi-card">
                <div class="kpi-info">
                    <span>Total Investment</span>
                    <h3><?php echo CURRENCY . number_format($totalSpent, 2); ?></h3>
                </div>
                <div class="kpi-icon"><i class="fa-solid fa-wallet"></i></div>
            </div>

            <div class="kpi-card">
                <div class="kpi-info">
                    <span>Loyalty Points (<?php echo htmlspecialchars($user['membership_level'] ?: 'Bronze'); ?>)</span>
                    <h3><?php echo number_format($user['loyalty_points']); ?> <span style="font-size: 0.85rem; font-weight: normal; color: var(--text-muted);">pts</span></h3>
                </div>
                <div class="kpi-icon"><i class="fa-solid fa-crown" style="color: var(--accent-gold);"></i></div>
            </div>
        </div>

        <!-- Recent Reservations Section -->
        <div class="admin-panel-card">
            <h3 class="admin-panel-title">Upcoming Stays</h3>
            
            <div class="table-responsive">
                <?php if (!empty($recentBookings)): ?>
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>Booking Code</th>
                                <th>Room Space</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Total Cost</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentBookings as $booking): ?>
                                <tr>
                                    <td><strong>RES-<?php echo str_pad($booking['id'], 5, '0', STR_PAD_LEFT); ?></strong></td>
                                    <td>Room <?php echo htmlspecialchars($booking['room_number']); ?> (<?php echo htmlspecialchars($booking['room_type']); ?>)</td>
                                    <td><?php echo formatDate($booking['check_in_date']); ?></td>
                                    <td><?php echo formatDate($booking['check_out_date']); ?></td>
                                    <td><strong><?php echo CURRENCY . number_format($booking['total_price'], 2); ?></strong></td>
                                    <td>
                                        <span class="badge badge-<?php echo $booking['status']; ?>">
                                            <?php echo htmlspecialchars($booking['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 8px;">
                                            <a href="<?php echo BASE_URL; ?>pages/booking.php?action=success&id=<?php echo $booking['id']; ?>" class="btn btn-dark btn-sm" style="padding: 5px 10px; font-size: 0.7rem;"><i class="fa-solid fa-ticket"></i> Ticket</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div style="text-align: center; padding: 40px 0; color: var(--text-muted);">
                        <i class="fa-solid fa-folder-open" style="font-size: 2.5rem; margin-bottom: 15px;"></i>
                        <p>No upcoming reservations found. Ready to travel?</p>
                        <a href="<?php echo BASE_URL; ?>pages/rooms.php" class="btn btn-outline-gold btn-sm" style="margin-top: 15px;">Book a stay</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Profile Quick Summary Card -->
        <div class="admin-panel-card" style="margin-bottom: 0;">
            <h3 class="admin-panel-title">Profile Summary</h3>
            <div class="grid-2" style="font-size: 0.95rem;">
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <p><span style="color: var(--text-muted);">Registered Name:</span> <strong><?php echo htmlspecialchars($user['name']); ?></strong></p>
                    <p><span style="color: var(--text-muted);">Primary Email:</span> <strong><?php echo htmlspecialchars($user['email']); ?></strong></p>
                </div>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <p><span style="color: var(--text-muted);">Contact Phone:</span> <strong><?php echo htmlspecialchars($user['phone']) ?: 'Not Provided'; ?></strong></p>
                    <p><span style="color: var(--text-muted);">Account Created:</span> <strong><?php echo formatDate($user['created_at']); ?></strong></p>
                </div>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
