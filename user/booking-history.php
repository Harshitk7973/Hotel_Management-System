<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireCustomer();

$user = getLoggedInUser($pdo);

// Fetch Completed or Cancelled Bookings for the user
try {
    $stmt = $pdo->prepare("
        SELECT b.*, r.room_number, r.type as room_type, r.price_per_night, p.payment_method, p.payment_status 
        FROM bookings b
        JOIN rooms r ON b.room_id = r.id
        LEFT JOIN payments p ON p.booking_id = b.id
        WHERE b.user_id = ? AND (b.status = 'cancelled' OR b.check_out_date < CURRENT_DATE())
        ORDER BY b.check_in_date DESC
    ");
    $stmt->execute([$user['id']]);
    $history = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

$pageTitle = "Reservation History | " . HOTEL_NAME;
$loadAdminCss = true;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <ul class="admin-sidebar-menu">
            <li><a href="<?php echo BASE_URL; ?>user/dashboard.php"><i class="fa-solid fa-gauge"></i> Overview</a></li>
            <li><a href="<?php echo BASE_URL; ?>user/my-bookings.php"><i class="fa-solid fa-hotel"></i> Active Bookings</a></li>
            <li class="active"><a href="<?php echo BASE_URL; ?>user/booking-history.php"><i class="fa-solid fa-clock-rotate-left"></i> Booking History</a></li>
            <li><a href="<?php echo BASE_URL; ?>user/wishlist.php"><i class="fa-solid fa-heart"></i> My Wishlist</a></li>
            <li><a href="<?php echo BASE_URL; ?>user/profile.php"><i class="fa-solid fa-user-gear"></i> Profile Settings</a></li>
            <li class="dropdown-divider"></li>
            <li><a href="<?php echo BASE_URL; ?>auth/logout.php" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
        </ul>
    </aside>

    <main class="admin-content">
        <div class="admin-page-header">
            <h2>Reservation Archive</h2>
        </div>

        <div class="admin-panel-card">
            <h3 class="admin-panel-title">Completed & Cancelled Bookings</h3>
            
            <div class="table-responsive">
                <?php if (!empty($history)): ?>
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>Booking Code</th>
                                <th>Room Number</th>
                                <th>Category</th>
                                <th>Dates of Stay</th>
                                <th>Nights</th>
                                <th>Total Cost</th>
                                <th>Status</th>
                                <th>Payment</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($history as $booking): ?>
                                <tr>
                                    <td><strong>RES-<?php echo str_pad($booking['id'], 5, '0', STR_PAD_LEFT); ?></strong></td>
                                    <td>Room <?php echo htmlspecialchars($booking['room_number']); ?></td>
                                    <td><span class="gold-text"><?php echo htmlspecialchars($booking['room_type']); ?></span></td>
                                    <td>
                                        <div style="font-size: 0.85rem;">
                                            <span>In: <?php echo formatDate($booking['check_in_date']); ?></span><br>
                                            <span>Out: <?php echo formatDate($booking['check_out_date']); ?></span>
                                        </div>
                                    </td>
                                    <td><?php echo calculateNights($booking['check_in_date'], $booking['check_out_date']); ?></td>
                                    <td><strong><?php echo CURRENCY . number_format($booking['total_price'], 2); ?></strong></td>
                                    <td>
                                        <span class="badge badge-<?php echo $booking['status']; ?>">
                                            <?php echo htmlspecialchars($booking['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo $booking['payment_status'] ?: 'pending'; ?>">
                                            <?php echo htmlspecialchars($booking['payment_status'] ?: 'Pending'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="<?php echo BASE_URL; ?>pages/booking.php?action=success&id=<?php echo $booking['id']; ?>" class="btn btn-dark btn-sm" style="padding: 5px 10px; font-size: 0.7rem;"><i class="fa-solid fa-receipt"></i> Details</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div style="text-align: center; padding: 50px 0; color: var(--text-muted);">
                        <i class="fa-solid fa-clock-rotate-left" style="font-size: 3rem; margin-bottom: 20px; color: rgba(255,255,255,0.15);"></i>
                        <h4>No Archival History</h4>
                        <p style="margin-top: 10px;">You do not have any past stay histories recorded.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
