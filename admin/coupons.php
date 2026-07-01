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
$action = sanitize($_GET['action'] ?? '');
$editCoupon = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF token validation failed. Please refresh the page and try again.";
    } else {
        // 1. Add Coupon
        if (isset($_POST['add_coupon'])) {
            $code = strtoupper(trim(sanitize($_POST['code'] ?? '')));
            $discountType = sanitize($_POST['discount_type'] ?? 'percentage');
            $discountValue = floatval($_POST['discount_value'] ?? 0);
            $minSpend = floatval($_POST['min_spend'] ?? 0);
            $status = sanitize($_POST['status'] ?? 'active');

            if (empty($code) || $discountValue <= 0) {
                $error = "Please specify a valid code and discount value.";
            } else {
                try {
                    $stmt = $pdo->prepare("INSERT INTO coupons (code, discount_type, discount_value, min_spend, status) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$code, $discountType, $discountValue, $minSpend, $status]);
                    logActivity($pdo, 'Coupon Created', "Created coupon: $code");
                    $success = "Coupon $code created successfully.";
                } catch (PDOException $e) {
                    if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                        $error = "A coupon code matching '$code' already exists.";
                    } else {
                        $error = "Error adding coupon: " . $e->getMessage();
                    }
                }
            }
        }

        // 2. Edit Coupon Update
        if (isset($_POST['edit_coupon'])) {
            $couponId = intval($_POST['coupon_id'] ?? 0);
            $code = strtoupper(trim(sanitize($_POST['code'] ?? '')));
            $discountType = sanitize($_POST['discount_type'] ?? 'percentage');
            $discountValue = floatval($_POST['discount_value'] ?? 0);
            $minSpend = floatval($_POST['min_spend'] ?? 0);
            $status = sanitize($_POST['status'] ?? 'active');

            if ($couponId <= 0 || empty($code) || $discountValue <= 0) {
                $error = "Please specify a valid code and discount value.";
            } else {
                try {
                    $stmt = $pdo->prepare("UPDATE coupons SET code = ?, discount_type = ?, discount_value = ?, min_spend = ?, status = ? WHERE id = ?");
                    $stmt->execute([$code, $discountType, $discountValue, $minSpend, $status, $couponId]);
                    logActivity($pdo, 'Coupon Updated', "Updated coupon ID: $couponId");
                    $success = "Coupon $code updated successfully.";
                } catch (PDOException $e) {
                    $error = "Error updating coupon: " . $e->getMessage();
                }
            }
        }

        // 3. Delete Coupon
        if (isset($_POST['delete_coupon'])) {
            $couponId = intval($_POST['coupon_id'] ?? 0);
            if ($couponId > 0) {
                try {
                    $stmt = $pdo->prepare("DELETE FROM coupons WHERE id = ?");
                    $stmt->execute([$couponId]);
                    logActivity($pdo, 'Coupon Deleted', "Deleted coupon ID: $couponId");
                    $success = "Coupon deleted successfully.";
                } catch (PDOException $e) {
                    $error = "Error deleting coupon: " . $e->getMessage();
                }
            }
        }

        // 4. Toggle Status
        if (isset($_POST['toggle_status'])) {
            $couponId = intval($_POST['coupon_id'] ?? 0);
            $newStatus = sanitize($_POST['new_status'] ?? 'active');
            if ($couponId > 0) {
                try {
                    $stmt = $pdo->prepare("UPDATE coupons SET status = ? WHERE id = ?");
                    $stmt->execute([$newStatus, $couponId]);
                    logActivity($pdo, 'Coupon Toggle', "Toggled status of coupon ID: $couponId to $newStatus");
                    $success = "Coupon status updated successfully.";
                } catch (PDOException $e) {
                    $error = "Error changing status: " . $e->getMessage();
                }
            }
        }
    }
}

// Fetch coupon to edit if requested
if ($action === 'edit') {
    $editId = intval($_GET['id'] ?? 0);
    if ($editId > 0) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM coupons WHERE id = ?");
            $stmt->execute([$editId]);
            $editCoupon = $stmt->fetch();
        } catch (PDOException $e) {
            $error = "Failed to load coupon details: " . $e->getMessage();
        }
    }
}

// Fetch all coupons
try {
    $coupons = $pdo->query("SELECT * FROM coupons ORDER BY created_at DESC")->fetchAll();
} catch (PDOException $e) {
    die("Database failure: " . $e->getMessage());
}

$pageTitle = "Coupon Codes Management | Console";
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
                <li class="active">
                    <a href="<?php echo BASE_URL; ?>admin/coupons.php">
                        <span class="link-left"><i class="fa-solid fa-tags"></i> Coupons</span>
                    </a>
                </li>
                <li>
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
            <h2>Discount Coupons</h2>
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

        <div class="lodgify-main-grid">
            <!-- Left Side: Coupons Table -->
            <div class="lodgify-left-col">
                <div class="admin-panel-card">
                    <h3 class="admin-panel-title">Active Promotion Ledger</h3>
                    
                    <div class="table-responsive">
                        <table class="custom-table">
                            <thead>
                                <tr>
                                    <th>Coupon Code</th>
                                    <th>Discount Benefit</th>
                                    <th>Min Spending</th>
                                    <th>Status</th>
                                    <th>Created At</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($coupons)): ?>
                                    <?php foreach ($coupons as $coupon): ?>
                                        <tr>
                                            <td><code style="font-size: 0.95rem; font-weight: bold; color: var(--accent-gold); background: rgba(214,175,55,0.08); padding: 3px 8px; border-radius: 4px; border: 1px solid rgba(214,175,55,0.2);"><?php echo htmlspecialchars($coupon['code']); ?></code></td>
                                            <td>
                                                <strong>
                                                    <?php 
                                                    if ($coupon['discount_type'] === 'percentage') {
                                                        echo htmlspecialchars($coupon['discount_value']) . '% Off';
                                                    } else {
                                                        echo CURRENCY . number_format($coupon['discount_value'], 2) . ' Flat';
                                                    }
                                                    ?>
                                                </strong>
                                            </td>
                                            <td><?php echo CURRENCY . number_format($coupon['min_spend'], 2); ?></td>
                                            <td>
                                                <span class="badge badge-<?php echo ($coupon['status'] === 'active') ? 'confirmed' : 'failed'; ?>">
                                                    <?php echo htmlspecialchars($coupon['status']); ?>
                                                </span>
                                            </td>
                                            <td style="font-size: 0.85rem; color: var(--text-muted);"><?php echo formatDate($coupon['created_at']); ?></td>
                                            <td>
                                                <div style="display: flex; gap: 8px; align-items: center;">
                                                    <a href="<?php echo BASE_URL; ?>admin/coupons.php?action=edit&id=<?php echo $coupon['id']; ?>" class="btn btn-dark btn-sm" style="padding: 5px 10px; font-size: 0.7rem;" title="Edit Coupon"><i class="fa-solid fa-pen-to-square"></i></a>
                                                    
                                                    <!-- Toggle Status Action -->
                                                    <form action="" method="POST" style="display:inline;">
                                                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                        <input type="hidden" name="coupon_id" value="<?php echo $coupon['id']; ?>">
                                                        <input type="hidden" name="new_status" value="<?php echo ($coupon['status'] === 'active') ? 'inactive' : 'active'; ?>">
                                                        <button type="submit" name="toggle_status" class="btn btn-dark btn-sm" style="padding: 5px 10px; font-size: 0.7rem; color: var(--info);" title="<?php echo ($coupon['status'] === 'active') ? 'Deactivate' : 'Activate'; ?>">
                                                            <i class="fa-solid <?php echo ($coupon['status'] === 'active') ? 'fa-eye-slash' : 'fa-eye'; ?>"></i>
                                                        </button>
                                                    </form>

                                                    <!-- Delete Action -->
                                                    <form action="" method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this coupon code permanently?');">
                                                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                        <input type="hidden" name="coupon_id" value="<?php echo $coupon['id']; ?>">
                                                        <button type="submit" name="delete_coupon" class="btn btn-dark btn-sm" style="padding: 5px 10px; font-size: 0.7rem; color: var(--danger); border-color: rgba(239,68,68,0.2);" title="Delete Coupon">
                                                            <i class="fa-solid fa-trash-can"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; padding: 30px; color: var(--text-muted);">
                                            No coupons configured in system database.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Right Side: Create/Edit Panel -->
            <div class="lodgify-right-col">
                <div class="admin-panel-card">
                    <h3 class="admin-panel-title">
                        <?php echo $editCoupon ? 'Modify Coupon' : 'Generate Coupon'; ?>
                    </h3>

                    <form action="" method="POST" style="margin-top: 15px;">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <?php if ($editCoupon): ?>
                            <input type="hidden" name="coupon_id" value="<?php echo $editCoupon['id']; ?>">
                        <?php endif; ?>

                        <div class="form-group" style="margin-bottom: 15px;">
                            <label for="code">Coupon Code *</label>
                            <input type="text" id="code" name="code" class="form-control" placeholder="E.g. GOLDEN30" value="<?php echo $editCoupon ? htmlspecialchars($editCoupon['code']) : ''; ?>" required style="text-transform: uppercase;">
                        </div>

                        <div class="form-group" style="margin-bottom: 15px;">
                            <label for="discount_type">Discount Type *</label>
                            <select id="discount_type" name="discount_type" class="form-control" required>
                                <option value="percentage" <?php echo ($editCoupon && $editCoupon['discount_type'] === 'percentage') ? 'selected' : ''; ?>>Percentage Discount (%)</option>
                                <option value="fixed" <?php echo ($editCoupon && $editCoupon['discount_type'] === 'fixed') ? 'selected' : ''; ?>>Fixed Currency Value (<?php echo CURRENCY; ?>)</option>
                            </select>
                        </div>

                        <div class="form-group" style="margin-bottom: 15px;">
                            <label for="discount_value">Discount Value *</label>
                            <input type="number" id="discount_value" name="discount_value" class="form-control" placeholder="E.g. 20" step="0.01" min="0.01" value="<?php echo $editCoupon ? htmlspecialchars($editCoupon['discount_value']) : ''; ?>" required>
                        </div>

                        <div class="form-group" style="margin-bottom: 15px;">
                            <label for="min_spend">Minimum Spending Threshold (<?php echo CURRENCY; ?>)</label>
                            <input type="number" id="min_spend" name="min_spend" class="form-control" placeholder="E.g. 100" step="0.01" min="0" value="<?php echo $editCoupon ? htmlspecialchars($editCoupon['min_spend']) : '0'; ?>">
                        </div>

                        <div class="form-group" style="margin-bottom: 25px;">
                            <label for="status">Fulfillment Status</label>
                            <select id="status" name="status" class="form-control">
                                <option value="active" <?php echo ($editCoupon && $editCoupon['status'] === 'active') ? 'selected' : ''; ?>>Active (Redeemable)</option>
                                <option value="inactive" <?php echo ($editCoupon && $editCoupon['status'] === 'inactive') ? 'selected' : ''; ?>>Inactive (Disabled)</option>
                            </select>
                        </div>

                        <div style="display: flex; gap: 10px;">
                            <?php if ($editCoupon): ?>
                                <button type="submit" name="edit_coupon" class="btn btn-gold btn-sm" style="flex-grow: 1;"><i class="fa-solid fa-floppy-disk"></i> Update</button>
                                <a href="<?php echo BASE_URL; ?>admin/coupons.php" class="btn btn-outline btn-sm"><i class="fa-solid fa-xmark"></i> Cancel</a>
                            <?php else: ?>
                                <button type="submit" name="add_coupon" class="btn btn-gold btn-sm" style="width: 100%;"><i class="fa-solid fa-circle-plus"></i> Create Coupon</button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
