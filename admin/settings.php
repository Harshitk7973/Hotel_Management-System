<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$error = '';
$success = '';
$loadValidationJs = true;

// Handle General settings updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF token validation failed. Please refresh the page and try again.";
    } else {
        $hotelName = sanitize($_POST['hotel_name'] ?? '');
        $hotelEmail = sanitize($_POST['hotel_email'] ?? '');
        $hotelPhone = sanitize($_POST['hotel_phone'] ?? '');
        $hotelAddress = sanitize($_POST['hotel_address'] ?? '');
        $currency = sanitize($_POST['currency'] ?? '$');
        $currencyName = sanitize($_POST['currency_name'] ?? 'USD');

        if (empty($hotelName) || empty($hotelEmail) || empty($hotelPhone) || empty($hotelAddress)) {
            $error = "Please fill in all general settings requirements.";
        } else {
            try {
                $pdo->beginTransaction();
                
                // Prepare update queries
                $stmt = $pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
                
                $stmt->execute([$hotelName, 'hotel_name']);
                $stmt->execute([$hotelEmail, 'hotel_email']);
                $stmt->execute([$hotelPhone, 'hotel_phone']);
                $stmt->execute([$hotelAddress, 'hotel_address']);
                $stmt->execute([$currency, 'currency']);
                $stmt->execute([$currencyName, 'currency_name']);
                
                $pdo->commit();
                $success = "Settings updated successfully. Reloading parameters...";
                
                // Force reload settings in configuration
                redirect(BASE_URL . 'admin/settings.php');
                
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = "Update failed: " . $e->getMessage();
            }
        }
    }
}

$pageTitle = "Configure System Parameters | Console";
$loadAdminCss = true;
$loadAdminJs = true; // Make sure admin js is loaded if it is there

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="admin-layout">
    <!-- Admin Sidebar -->
    <aside class="admin-sidebar">
        <ul class="admin-sidebar-menu">
            <li><a href="<?php echo BASE_URL; ?>admin/dashboard.php"><i class="fa-solid fa-chart-line"></i> Dashboard</a></li>
            <li><a href="<?php echo BASE_URL; ?>admin/rooms.php"><i class="fa-solid fa-bed"></i> Rooms CRUD</a></li>
            <li><a href="<?php echo BASE_URL; ?>admin/bookings.php"><i class="fa-solid fa-calendar-check"></i> Reservations</a></li>
            <li><a href="<?php echo BASE_URL; ?>admin/customers.php"><i class="fa-solid fa-users"></i> Guests</a></li>
            <li><a href="<?php echo BASE_URL; ?>admin/payments.php"><i class="fa-solid fa-receipt"></i> Payments</a></li>
            <li><a href="<?php echo BASE_URL; ?>admin/reports.php"><i class="fa-solid fa-file-invoice-dollar"></i> Reports</a></li>
            <li><a href="<?php echo BASE_URL; ?>admin/coupons.php"><i class="fa-solid fa-tags"></i> Coupons</a></li>
            <li><a href="<?php echo BASE_URL; ?>admin/reviews.php"><i class="fa-solid fa-comment-dots"></i> Guest Reviews</a></li>
            <li class="active"><a href="<?php echo BASE_URL; ?>admin/settings.php"><i class="fa-solid fa-gears"></i> General Settings</a></li>
            <li class="dropdown-divider"></li>
            <li><a href="<?php echo BASE_URL; ?>auth/logout.php" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
        </ul>
    </aside>

    <!-- Admin Content -->
    <main class="admin-content">
        <div class="admin-page-header">
            <h2>General System Configuration</h2>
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

        <div class="admin-panel-card" style="max-width: 800px;">
            <h3 class="admin-panel-title">Resort Core Settings</h3>
            
            <form id="settings-form" action="" method="POST" class="auth-form" style="margin-top: 25px;">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <div class="admin-form-grid" style="row-gap: 25px;">
                    <div class="form-group">
                        <label for="hotel_name">Hotel Resort Name *</label>
                        <div class="input-group">
                            <span class="input-icon"><i class="fa-solid fa-hotel"></i></span>
                            <input type="text" id="hotel_name" name="hotel_name" class="form-control" value="<?php echo htmlspecialchars(HOTEL_NAME); ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="hotel_email">Concierge Email *</label>
                        <div class="input-group">
                            <span class="input-icon"><i class="fa-solid fa-envelope"></i></span>
                            <input type="email" id="hotel_email" name="hotel_email" class="form-control" value="<?php echo htmlspecialchars(HOTEL_EMAIL); ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="hotel_phone">Contact Phone *</label>
                        <div class="input-group">
                            <span class="input-icon"><i class="fa-solid fa-phone"></i></span>
                            <input type="text" id="hotel_phone" name="hotel_phone" class="form-control" value="<?php echo htmlspecialchars(HOTEL_PHONE); ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="hotel_address">Physical Address *</label>
                        <div class="input-group">
                            <span class="input-icon"><i class="fa-solid fa-map-location-dot"></i></span>
                            <input type="text" id="hotel_address" name="hotel_address" class="form-control" value="<?php echo htmlspecialchars(HOTEL_ADDRESS); ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="currency">Currency Code *</label>
                        <div class="input-group">
                            <span class="input-icon"><i class="fa-solid fa-coins"></i></span>
                            <input type="text" id="currency" name="currency" class="form-control" value="<?php echo htmlspecialchars(CURRENCY); ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="currency_name">Currency Symbol Name *</label>
                        <div class="input-group">
                            <span class="input-icon"><i class="fa-solid fa-globe"></i></span>
                            <input type="text" id="currency_name" name="currency_name" class="form-control" value="<?php echo htmlspecialchars(CURRENCY_NAME); ?>" required>
                        </div>
                    </div>
                </div>

                <div style="margin-top: 40px; border-top: 1px solid var(--border-light); padding-top: 25px;">
                    <button type="submit" class="btn btn-gold btn-sm"><i class="fa-solid fa-floppy-disk"></i> Save Configurations</button>
                </div>
            </form>
        </div>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    validateForm('#settings-form', {
        hotel_name: {
            required: true,
            requiredMessage: 'Resort name is required.'
        },
        hotel_email: {
            required: true,
            email: true,
            requiredMessage: 'Concierge email is required.',
            emailMessage: 'Please enter valid email.'
        },
        hotel_phone: {
            required: true,
            requiredMessage: 'Phone metadata is required.'
        },
        hotel_address: {
            required: true,
            requiredMessage: 'Physical address is required.'
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
