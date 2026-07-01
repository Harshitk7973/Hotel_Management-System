<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireCustomer();

$user = getLoggedInUser($pdo);
$error = '';
$success = '';

// Handle Booking Cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking'])) {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF token validation failed. Please refresh the page and try again.";
    } else {
        $bookingId = sanitize($_POST['booking_id'] ?? '');
        
        try {
            // Retrieve booking and ensure it belongs to the user
            $stmt = $pdo->prepare("SELECT id, status, check_in_date FROM bookings WHERE id = ? AND user_id = ?");
            $stmt->execute([$bookingId, $user['id']]);
            $booking = $stmt->fetch();
            
            if ($booking) {
                if ($booking['status'] === 'cancelled') {
                    $error = "This booking has already been cancelled.";
                } elseif (strtotime($booking['check_in_date']) <= time()) {
                    $error = "Active stays that have already begun cannot be cancelled online. Please contact the concierge desk.";
                } else {
                    // Perform cancellation
                    $pdo->beginTransaction();
                    
                    // Calculate time difference for refund rule (>48h notice)
                    $timeDiff = strtotime($booking['check_in_date']) - time();
                    $refundStatus = 'failed';
                    $refundDetails = '';
                    
                    if ($timeDiff > 48 * 3600) {
                        $refundStatus = 'refunded';
                        $refundDetails = "Eligible for full refund (>48h notice).";
                        $success = "Reservation RES-" . str_pad($bookingId, 5, '0', STR_PAD_LEFT) . " cancelled successfully. A full refund has been credited back to your account.";
                    } else {
                        $refundStatus = 'failed';
                        $refundDetails = "Cancellation within 48h. No refund applied.";
                        $success = "Reservation RES-" . str_pad($bookingId, 5, '0', STR_PAD_LEFT) . " cancelled successfully. However, since cancellation was requested within 48 hours of check-in, no refund applies per resort policies.";
                    }
                    
                    // Update booking status
                    $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?");
                    $stmt->execute([$bookingId]);
                    
                    // Update payment status
                    $stmt = $pdo->prepare("UPDATE payments SET payment_status = ? WHERE booking_id = ?");
                    $stmt->execute([$refundStatus, $bookingId]);
                    
                    // Log activity
                    logActivity($pdo, 'Booking Cancelled', "User cancelled booking $bookingId. Notice details: $refundDetails");
                    
                    $pdo->commit();
                }
            } else {
                $error = "Booking record not found or access unauthorized.";
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = "Cancellation failed: " . $e->getMessage();
        }
    }
}

// Fetch Active (Pending / Confirmed) Bookings for the user
try {
    $stmt = $pdo->prepare("
        SELECT b.*, r.room_number, r.type as room_type, r.price_per_night, p.payment_method, p.payment_status 
        FROM bookings b
        JOIN rooms r ON b.room_id = r.id
        LEFT JOIN payments p ON p.booking_id = b.id
        WHERE b.user_id = ? AND b.status IN ('pending', 'confirmed') AND b.check_out_date >= CURRENT_DATE()
        ORDER BY b.check_in_date ASC
    ");
    $stmt->execute([$user['id']]);
    $bookings = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

$pageTitle = "My Active Reservations | " . HOTEL_NAME;
$loadAdminCss = true;
$loadAdminJs = true; // For confirm delete/cancel alerts
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <ul class="admin-sidebar-menu">
            <li><a href="<?php echo BASE_URL; ?>user/dashboard.php"><i class="fa-solid fa-gauge"></i> Overview</a></li>
            <li class="active"><a href="<?php echo BASE_URL; ?>user/my-bookings.php"><i class="fa-solid fa-hotel"></i> Active Bookings</a></li>
            <li><a href="<?php echo BASE_URL; ?>user/booking-history.php"><i class="fa-solid fa-clock-rotate-left"></i> Booking History</a></li>
            <li><a href="<?php echo BASE_URL; ?>user/wishlist.php"><i class="fa-solid fa-heart"></i> My Wishlist</a></li>
            <li><a href="<?php echo BASE_URL; ?>user/profile.php"><i class="fa-solid fa-user-gear"></i> Profile Settings</a></li>
            <li><a href="<?php echo BASE_URL; ?>user/saved-payments.php"><i class="fa-solid fa-credit-card"></i> Saved Payments</a></li>
            <li><a href="<?php echo BASE_URL; ?>user/support.php"><i class="fa-solid fa-headset"></i> Support Helpdesk</a></li>
            <li class="dropdown-divider"></li>
            <li><a href="<?php echo BASE_URL; ?>auth/logout.php" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
        </ul>
    </aside>

    <main class="admin-content">
        <div class="admin-page-header">
            <h2>Active Reservations</h2>
            <a href="<?php echo BASE_URL; ?>pages/rooms.php" class="btn btn-gold btn-sm"><i class="fa-solid fa-calendar-plus"></i> Reserve Suite</a>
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

        <div class="admin-panel-card">
            <h3 class="admin-panel-title">Active Stay Schedules</h3>
            
            <div class="table-responsive">
                <?php if (!empty($bookings)): ?>
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>Booking Code</th>
                                <th>Room Number</th>
                                <th>Category</th>
                                <th>Dates of Stay</th>
                                <th>Nights</th>
                                <th>Payment Method</th>
                                <th>Total Cost</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $booking): ?>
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
                                    <td><?php echo htmlspecialchars($booking['payment_method'] ?: 'None'); ?> (<?php echo htmlspecialchars($booking['payment_status'] ?: 'Unpaid'); ?>)</td>
                                    <td><strong><?php echo CURRENCY . number_format($booking['total_price'], 2); ?></strong></td>
                                    <td>
                                        <span class="badge badge-<?php echo $booking['status']; ?>">
                                            <?php echo htmlspecialchars($booking['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 8px;">
                                            <a href="<?php echo BASE_URL; ?>pages/booking.php?action=success&id=<?php echo $booking['id']; ?>" class="btn btn-dark btn-sm" style="padding: 5px 10px; font-size: 0.7rem;" title="View Ticket"><i class="fa-solid fa-ticket"></i></a>
                                            
                                            <a href="<?php echo BASE_URL; ?>admin/invoice.php?booking_id=<?php echo $booking['id']; ?>" class="btn btn-dark btn-sm" style="padding: 5px 10px; font-size: 0.7rem;" title="Print Invoice" target="_blank"><i class="fa-solid fa-file-invoice-dollar"></i></a>

                                            <form action="" method="POST" style="display: inline;" class="cancel-booking-form">
                                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                <button type="submit" name="cancel_booking" class="btn btn-dark btn-sm confirm-delete" style="padding: 5px 10px; font-size: 0.7rem; color: var(--danger); border-color: rgba(239,68,68,0.2);" data-message="Are you sure you want to cancel this booking? This action is immediate." title="Cancel Reservation">
                                                    <i class="fa-solid fa-rectangle-xmark"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div style="text-align: center; padding: 50px 0; color: var(--text-muted);">
                        <i class="fa-solid fa-bed" style="font-size: 3rem; margin-bottom: 20px; color: rgba(255,255,255,0.15);"></i>
                        <h4>No Active Reservations</h4>
                        <p style="margin-top: 10px;">You do not have any upcoming stays booked with us.</p>
                        <a href="<?php echo BASE_URL; ?>pages/rooms.php" class="btn btn-gold btn-sm" style="margin-top: 20px;">Book rooms</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
