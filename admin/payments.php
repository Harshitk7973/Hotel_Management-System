<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Authorized roles: admin, manager, accountant
requireRole(['admin', 'manager', 'accountant']);

$error = '';
$success = '';

// Handle Payment Status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF token validation failed. Please refresh the page and try again.";
    } else {
        $action = sanitize($_POST['payment_action'] ?? '');
        $paymentId = sanitize($_POST['payment_id'] ?? '');

    try {
        if (!in_array($_SESSION['user_role'], ['admin', 'accountant'])) {
            $error = "Access denied. Only Admins and Accountants can perform financial modifications.";
        } else {
            if ($action === 'complete') {
                $stmt = $pdo->prepare("UPDATE payments SET payment_status = 'completed' WHERE id = ?");
                $stmt->execute([$paymentId]);
                logActivity($pdo, 'Payment Completed', "Payment ID $paymentId marked as completed.");
                $success = "Transaction marked as completed.";
            } 
            elseif ($action === 'fail') {
                $stmt = $pdo->prepare("UPDATE payments SET payment_status = 'failed' WHERE id = ?");
                $stmt->execute([$paymentId]);
                logActivity($pdo, 'Payment Failed', "Payment ID $paymentId marked as failed / declined.");
                $success = "Transaction marked as failed / declined.";
            }
            elseif ($action === 'refund') {
                $stmt = $pdo->prepare("UPDATE payments SET payment_status = 'failed' WHERE id = ?");
                $stmt->execute([$paymentId]);
                
                // Also update the linked booking status to cancelled
                $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = (SELECT booking_id FROM payments WHERE id = ?)");
                $stmt->execute([$paymentId]);
                
                logActivity($pdo, 'Payment Refunded', "Payment ID $paymentId refunded, cancelling linked booking.");
                $success = "Transaction refunded and stay cancelled successfully.";
            }
        }
    } catch (PDOException $e) {
        $error = "Update failed: " . $e->getMessage();
    }
}
}

try {
    // Count query for pagination
    $countSql = "
        SELECT COUNT(*) 
        FROM payments p
        JOIN bookings b ON p.booking_id = b.id
        JOIN users u ON b.user_id = u.id
        JOIN rooms r ON b.room_id = r.id
    ";
    $totalPaymentsCount = $pdo->query($countSql)->fetchColumn() ?: 0;
    
    $limit = 10;
    $totalPages = ceil($totalPaymentsCount / $limit);
    $page = isset($_GET['page']) ? max(1, min($totalPages, intval($_GET['page']))) : 1;
    if ($totalPages < 1) $page = 1;
    $offset = ($page - 1) * $limit;
    
    $stmt = $pdo->prepare("
        SELECT p.*, b.id as booking_code, b.check_in_date, b.check_out_date, u.name as customer_name, u.email as customer_email, r.room_number 
        FROM payments p
        JOIN bookings b ON p.booking_id = b.id
        JOIN users u ON b.user_id = u.id
        JOIN rooms r ON b.room_id = r.id
        ORDER BY p.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->bindValue(2, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $payments = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database query failure: " . $e->getMessage());
}

$pageTitle = "Billing & Financial Transaction Logs | Hotel Console";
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
            <li><a href="<?php echo BASE_URL; ?>admin/bookings.php"><i class="fa-solid fa-calendar-check"></i> Reservations</a></li>
            <li><a href="<?php echo BASE_URL; ?>admin/rooms.php"><i class="fa-solid fa-door-open"></i> Rooms</a></li>
            <li><a href="<?php echo BASE_URL; ?>admin/customers.php"><i class="fa-solid fa-users"></i> Guests</a></li>
            <?php if (in_array($_SESSION['user_role'], ['admin', 'manager'])): ?>
                <li><a href="<?php echo BASE_URL; ?>admin/staff.php"><i class="fa-solid fa-user-tie"></i> Staff Roster</a></li>
            <?php endif; ?>
            <li><a href="<?php echo BASE_URL; ?>admin/housekeeping.php"><i class="fa-solid fa-broom"></i> Housekeeping</a></li>
            <li class="active"><a href="<?php echo BASE_URL; ?>admin/payments.php"><i class="fa-solid fa-wallet"></i> Financials</a></li>
            <li><a href="<?php echo BASE_URL; ?>admin/reports.php"><i class="fa-solid fa-star-half-stroke"></i> Reports</a></li>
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
            <h2>Financial Invoicing & Ledgers</h2>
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

        <!-- Payments Logs Card -->
        <div class="admin-panel-card">
            <h3 class="admin-panel-title">Transaction Ledgers</h3>
            
            <div class="table-responsive">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Transaction ID</th>
                            <th>Reservation</th>
                            <th>Guest Info</th>
                            <th>Room</th>
                            <th>Method</th>
                            <th>Amount Paid</th>
                            <th>Processed Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($payments)): ?>
                            <?php foreach ($payments as $p): ?>
                                <tr>
                                    <td><strong style="font-family: monospace; font-size: 0.85rem;"><?php echo htmlspecialchars($p['transaction_id'] ?: 'TXN-PENDING'); ?></strong></td>
                                    <td><strong>RES-<?php echo str_pad($p['booking_code'], 5, '0', STR_PAD_LEFT); ?></strong></td>
                                    <td>
                                        <div>
                                            <span><?php echo htmlspecialchars($p['customer_name']); ?></span><br>
                                            <span style="font-size: 0.75rem; color: var(--text-muted);"><?php echo htmlspecialchars($p['customer_email']); ?></span>
                                        </div>
                                    </td>
                                    <td>Room <?php echo htmlspecialchars($p['room_number']); ?></td>
                                    <td><?php echo htmlspecialchars($p['payment_method']); ?></td>
                                    <td><strong class="gold-text"><?php echo CURRENCY . number_format($p['amount'], 2); ?></strong></td>
                                    <td><?php echo formatDate($p['created_at']); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $p['payment_status']; ?>">
                                            <?php echo htmlspecialchars($p['payment_status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                            <a href="invoice.php?booking_id=<?php echo $p['booking_code']; ?>" target="_blank" class="btn btn-outline-gold btn-sm" style="padding: 5px 8px; font-size: 0.65rem;" title="View & Print Invoice">
                                                <i class="fa-solid fa-file-invoice"></i> Invoice
                                            </a>
                                            
                                             <?php if (in_array($_SESSION['user_role'], ['admin', 'accountant'])): ?>
                                                 <?php if ($p['payment_status'] === 'pending'): ?>
                                                     <form action="" method="POST" style="display: inline;">
                                                         <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                         <input type="hidden" name="payment_action" value="complete">
                                                         <input type="hidden" name="payment_id" value="<?php echo $p['id']; ?>">
                                                         <button type="submit" class="btn btn-gold btn-sm" style="padding: 5px 8px; font-size: 0.65rem;" title="Approve Transaction"><i class="fa-solid fa-check"></i> Complete</button>
                                                     </form>
                                                     
                                                     <form action="" method="POST" style="display: inline;">
                                                         <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                         <input type="hidden" name="payment_action" value="fail">
                                                         <input type="hidden" name="payment_id" value="<?php echo $p['id']; ?>">
                                                         <button type="submit" class="btn btn-dark btn-sm confirm-delete" style="padding: 5px 8px; font-size: 0.65rem; color: var(--danger); border-color: rgba(239,68,68,0.2);" data-message="Decline transaction record?"><i class="fa-solid fa-xmark"></i> Decline</button>
                                                     </form>
                                                 <?php elseif ($p['payment_status'] === 'completed'): ?>
                                                     <form action="" method="POST" style="display: inline;">
                                                         <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                         <input type="hidden" name="payment_action" value="refund">
                                                         <input type="hidden" name="payment_id" value="<?php echo $p['id']; ?>">
                                                         <button type="submit" class="btn btn-dark btn-sm confirm-delete" style="padding: 5px 8px; font-size: 0.65rem; color: var(--danger); border-color: rgba(239,68,68,0.2);" data-message="Are you sure you want to refund this completed transaction of <?php echo CURRENCY . number_format($p['amount'], 2); ?>? This will cancel the booking."><i class="fa-solid fa-rotate-left"></i> Refund</button>
                                                     </form>
                                                 <?php else: ?>
                                                     <span style="font-size: 0.75rem; color: var(--text-muted); font-style: italic;">Archived</span>
                                                 <?php endif; ?>
                                             <?php else: ?>
                                                 <span style="font-size: 0.75rem; color: var(--text-muted); font-style: italic;">Read-Only</span>
                                             <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" style="text-align: center; color: var(--text-muted); padding: 35px 0;">No payments logged yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ($totalPages > 1): ?>
                <div class="pagination" style="display: flex; justify-content: center; gap: 8px; margin-top: 20px; padding-bottom: 15px;">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>" class="btn btn-dark btn-sm">&laquo; Previous</a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>" class="btn <?php echo ($i === $page) ? 'btn-gold' : 'btn-dark'; ?> btn-sm"><?php echo $i; ?></a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>" class="btn btn-dark btn-sm">Next &raquo;</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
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
