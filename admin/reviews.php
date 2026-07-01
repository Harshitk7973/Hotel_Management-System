<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Allow admin and manager
requireRole(['admin', 'manager']);

$userRole = $_SESSION['user_role'] ?? '';
$error = '';
$success = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF token validation failed. Please refresh the page and try again.";
    } else {
        $reviewId = intval($_POST['review_id'] ?? 0);
    
    if ($reviewId > 0) {
        // 1. Moderate Status
        if (isset($_POST['moderate'])) {
            $status = sanitize($_POST['status'] ?? 'approved');
            try {
                $stmt = $pdo->prepare("UPDATE reviews SET status = ? WHERE id = ?");
                $stmt->execute([$status, $reviewId]);
                logActivity($pdo, 'Review Moderated', "Review ID $reviewId status set to $status");
                $success = "Review status updated to " . htmlspecialchars($status) . ".";
            } catch (PDOException $e) {
                $error = "Error updating review status: " . $e->getMessage();
            }
        }
        
        // 2. Delete Review
        if (isset($_POST['delete_review'])) {
            try {
                $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
                $stmt->execute([$reviewId]);
                logActivity($pdo, 'Review Deleted', "Deleted review ID $reviewId");
                $success = "Review deleted successfully.";
            } catch (PDOException $e) {
                $error = "Error deleting review: " . $e->getMessage();
            }
        }
    }
}
}

// Fetch all reviews with user names and room info
try {
    $reviews = $pdo->query("
        SELECT rv.*, u.name as guest_name, u.email as guest_email, r.room_number, r.type as room_type 
        FROM reviews rv
        JOIN users u ON rv.user_id = u.id
        JOIN rooms r ON rv.room_id = r.id
        ORDER BY rv.created_at DESC
    ")->fetchAll();
} catch (PDOException $e) {
    die("Database query failure: " . $e->getMessage());
}

$pageTitle = "Review Moderation Desk | Console";
$loadAdminCss = true;
$loadAdminJs = true;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="admin-layout">
    <!-- Sidebar Navigation -->
    <aside class="admin-sidebar">
        <!-- Logo -->
        <div class="lodgify-logo" style="margin-bottom: 20px;">
            <div class="lodgify-logo-icon">
                <span></span><span></span>
                <span></span><span></span>
            </div>
            <span>Lodgify</span>
        </div>

        <ul class="admin-sidebar-menu">
            <li>
                <a href="<?php echo BASE_URL; ?>admin/dashboard.php">
                    <span class="link-left"><i class="fa-solid fa-chart-pie"></i> Dashboard</span>
                </a>
            </li>
            <li>
                <a href="<?php echo BASE_URL; ?>admin/bookings.php">
                    <span class="link-left"><i class="fa-solid fa-calendar-check"></i> Reservations</span>
                </a>
            </li>
            <li>
                <a href="<?php echo BASE_URL; ?>admin/rooms.php">
                    <span class="link-left"><i class="fa-solid fa-door-open"></i> Rooms</span>
                </a>
            </li>
            <li>
                <a href="<?php echo BASE_URL; ?>admin/customers.php">
                    <span class="link-left"><i class="fa-solid fa-users"></i> Guests</span>
                </a>
            </li>
            <?php if (in_array($userRole, ['admin', 'manager'])): ?>
                <li>
                    <a href="<?php echo BASE_URL; ?>admin/staff.php">
                        <span class="link-left"><i class="fa-solid fa-user-tie"></i> Staff Roster</span>
                    </a>
                </li>
            <?php endif; ?>
            <li>
                <a href="<?php echo BASE_URL; ?>admin/housekeeping.php">
                    <span class="link-left"><i class="fa-solid fa-broom"></i> Housekeeping</span>
                </a>
            </li>
            <li>
                <a href="<?php echo BASE_URL; ?>admin/payments.php">
                    <span class="link-left"><i class="fa-solid fa-wallet"></i> Financials</span>
                </a>
            </li>
            <li>
                <a href="<?php echo BASE_URL; ?>admin/reports.php">
                    <span class="link-left"><i class="fa-solid fa-star-half-stroke"></i> Reports</span>
                </a>
            </li>
            <?php if (in_array($userRole, ['admin', 'manager'])): ?>
                <li>
                    <a href="<?php echo BASE_URL; ?>admin/coupons.php">
                        <span class="link-left"><i class="fa-solid fa-tags"></i> Coupons</span>
                    </a>
                </li>
                <li class="active">
                    <a href="<?php echo BASE_URL; ?>admin/reviews.php">
                        <span class="link-left"><i class="fa-solid fa-comment-dots"></i> Guest Reviews</span>
                    </a>
                </li>
                <li>
                    <a href="<?php echo BASE_URL; ?>admin/settings.php">
                        <span class="link-left"><i class="fa-solid fa-gears"></i> General Settings</span>
                    </a>
                </li>
            <?php endif; ?>
            <li class="dropdown-divider" style="margin: 15px 0;"></li>
            <li>
                <a href="<?php echo BASE_URL; ?>auth/logout.php" class="logout-link">
                    <span class="link-left"><i class="fa-solid fa-right-from-bracket"></i> Logout</span>
                </a>
            </li>
        </ul>
    </aside>

    <!-- Main Content Area -->
    <main class="admin-content">
        <div class="admin-page-header">
            <h2>Guest Review Moderation</h2>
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
            <h3 class="admin-panel-title">Review Moderation Records</h3>
            
            <div class="table-responsive">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Guest Details</th>
                            <th>Target Suite</th>
                            <th>Score</th>
                            <th>Feedback Comments</th>
                            <th>Submitted At</th>
                            <th>Moderation Status</th>
                            <th>Action Controls</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($reviews)): ?>
                            <?php foreach ($reviews as $rev): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($rev['guest_name']); ?></strong><br>
                                        <span style="font-size: 0.75rem; color: var(--text-muted);"><?php echo htmlspecialchars($rev['guest_email']); ?></span>
                                    </td>
                                    <td>
                                        <strong>Room <?php echo htmlspecialchars($rev['room_number']); ?></strong><br>
                                        <span style="font-size: 0.75rem; color: var(--accent-gold);"><?php echo htmlspecialchars($rev['room_type']); ?></span>
                                    </td>
                                    <td>
                                        <div style="color: var(--accent-gold); font-size: 0.8rem; white-space: nowrap;">
                                            <?php 
                                            $rating = intval($rev['rating']);
                                            for ($i = 1; $i <= 5; $i++) {
                                                if ($i <= $rating) {
                                                    echo '<i class="fa-solid fa-star"></i>';
                                                } else {
                                                    echo '<i class="fa-regular fa-star"></i>';
                                                }
                                            }
                                            ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="max-width: 320px; font-size: 0.85rem; line-height: 1.4; color: var(--text-primary);">
                                            "<?php echo htmlspecialchars($rev['comment']); ?>"
                                        </div>
                                    </td>
                                    <td style="font-size: 0.85rem; color: var(--text-muted); white-space: nowrap;">
                                        <?php echo formatDate($rev['created_at']); ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $badgeType = 'pending';
                                        if ($rev['status'] === 'approved') $badgeType = 'confirmed';
                                        elseif ($rev['status'] === 'rejected') $badgeType = 'failed';
                                        ?>
                                        <span class="badge badge-<?php echo $badgeType; ?>">
                                            <?php echo htmlspecialchars($rev['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 8px; align-items: center;">
                                            <?php if ($rev['status'] !== 'approved'): ?>
                                                <form action="" method="POST" style="display:inline;">
                                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                    <input type="hidden" name="review_id" value="<?php echo $rev['id']; ?>">
                                                    <input type="hidden" name="status" value="approved">
                                                    <button type="submit" name="moderate" class="btn btn-dark btn-sm" style="padding: 5px 10px; font-size: 0.7rem; color: var(--success); border-color: rgba(16,185,129,0.2);" title="Approve Review">
                                                        <i class="fa-solid fa-check"></i> Approve
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <?php if ($rev['status'] !== 'rejected'): ?>
                                                <form action="" method="POST" style="display:inline;">
                                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                    <input type="hidden" name="review_id" value="<?php echo $rev['id']; ?>">
                                                    <input type="hidden" name="status" value="rejected">
                                                    <button type="submit" name="moderate" class="btn btn-dark btn-sm" style="padding: 5px 10px; font-size: 0.7rem; color: var(--warning); border-color: rgba(245,158,11,0.2);" title="Reject Review">
                                                        <i class="fa-solid fa-ban"></i> Reject
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <!-- Delete Review Action -->
                                            <form action="" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this guest review permanently?');">
                                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                <input type="hidden" name="review_id" value="<?php echo $rev['id']; ?>">
                                                <button type="submit" name="delete_review" class="btn btn-dark btn-sm" style="padding: 5px 10px; font-size: 0.7rem; color: var(--danger); border-color: rgba(239,68,68,0.2);" title="Delete Review">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 40px; color: var(--text-muted);">
                                    No guest reviews submitted yet.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
