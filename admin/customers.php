<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Authorized roles: admin, manager, receptionist
requireRole(['admin', 'manager', 'receptionist']);

$error = '';
$success = '';
$userRole = $_SESSION['user_role'] ?? '';

// Handle customer state changes (Only admin and manager can modify user records)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF token validation failed. Please refresh the page and try again.";
    } elseif (!in_array($userRole, ['admin', 'manager'])) {
        $error = "Permission Denied: Only Admins or Managers can alter registration statuses.";
    } else {
        $action = sanitize($_POST['customer_action'] ?? '');
        $customerId = sanitize($_POST['customer_id'] ?? '');

        // Prevent administrators from suspending themselves
        if ($customerId == $_SESSION['user_id'] && ($action === 'suspend' || $action === 'demote')) {
            $error = "Action Denied: You cannot modify your own administrative account access.";
        } else {
            try {
                if ($action === 'suspend') {
                    $stmt = $pdo->prepare("UPDATE users SET status = 'suspended' WHERE id = ?");
                    $stmt->execute([$customerId]);
                    $success = "User account suspended successfully.";
                } 
                elseif ($action === 'activate') {
                    $stmt = $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?");
                    $stmt->execute([$customerId]);
                    $success = "User account reactivated.";
                } 
                elseif ($action === 'promote') {
                    $stmt = $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?");
                    $stmt->execute([$customerId]);
                    $success = "User promoted to administrator.";
                } 
                elseif ($action === 'demote') {
                    $stmt = $pdo->prepare("UPDATE users SET role = 'customer' WHERE id = ?");
                    $stmt->execute([$customerId]);
                    $success = "User demoted to customer.";
                }
                elseif ($action === 'delete') {
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$customerId]);
                    $success = "Customer account permanently removed.";
                }
            } catch (PDOException $e) {
                $error = "Update failed: " . $e->getMessage();
            }
        }
    }
}

// Search queries
$search = sanitize($_GET['search'] ?? '');
$roleFilter = sanitize($_GET['role'] ?? '');

// Build query
$sql = "SELECT * FROM users WHERE 1=1";
$params = [];

if (!empty($search)) {
    $sql .= " AND (name LIKE ? OR email LIKE ? OR phone LIKE ? OR nationality LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($roleFilter)) {
    $sql .= " AND role = ?";
    $params[] = $roleFilter;
}

// Count query for pagination
$countSql = "SELECT COUNT(*) FROM users WHERE 1=1";
if (!empty($search)) {
    $countSql .= " AND (name LIKE ? OR email LIKE ? OR phone LIKE ? OR nationality LIKE ?)";
}
if (!empty($roleFilter)) {
    $countSql .= " AND role = ?";
}

try {
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalUsersCount = $countStmt->fetchColumn() ?: 0;
} catch (PDOException $e) {
    $totalUsersCount = 0;
}

$limit = 10;
$totalPages = ceil($totalUsersCount / $limit);
$page = isset($_GET['page']) ? max(1, min($totalPages, intval($_GET['page']))) : 1;
if ($totalPages < 1) $page = 1;
$offset = ($page - 1) * $limit;

$sql .= " ORDER BY role ASC, name ASC LIMIT $limit OFFSET $offset";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database query failure: " . $e->getMessage());
}

$pageTitle = "Configure Guest Accounts | Admin Panel";
$loadAdminCss = true;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="admin-layout">
    <?php 
    $activePage = 'customers';
    require_once __DIR__ . '/../includes/sidebar.php'; 
    ?>

    <!-- Admin Content -->
    <main class="admin-content">
        <div class="admin-page-header">
            <h2>User & Guest Directory</h2>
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

        <!-- Search panel -->
        <div class="admin-panel-card" style="padding: 15px 20px;">
            <form method="GET" action="" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-end;">
                <div class="form-group" style="flex-grow: 1; min-width: 250px;">
                    <label for="search" style="font-size: 0.75rem; font-weight: 600;">Search Guest Profile</label>
                    <input type="text" id="search" name="search" class="form-control" placeholder="e.g. John Doe, American, 0987..." value="<?php echo htmlspecialchars($search); ?>" style="padding: 8px 12px; height: 38px;">
                </div>
                
                <div class="form-group" style="width: 200px;">
                    <label for="role" style="font-size: 0.75rem; font-weight: 600;">Filter Role</label>
                    <select id="role" name="role" class="form-control" style="padding: 8px 12px; height: 38px;">
                        <option value="">All Roles</option>
                        <option value="customer" <?php echo ($roleFilter === 'customer') ? 'selected' : ''; ?>>Customer (Guest)</option>
                        <option value="admin" <?php echo ($roleFilter === 'admin') ? 'selected' : ''; ?>>Admin</option>
                        <option value="manager" <?php echo ($roleFilter === 'manager') ? 'selected' : ''; ?>>Manager</option>
                        <option value="receptionist" <?php echo ($roleFilter === 'receptionist') ? 'selected' : ''; ?>>Receptionist</option>
                        <option value="housekeeper" <?php echo ($roleFilter === 'housekeeper') ? 'selected' : ''; ?>>Housekeeper</option>
                        <option value="accountant" <?php echo ($roleFilter === 'accountant') ? 'selected' : ''; ?>>Accountant</option>
                    </select>
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-gold btn-sm" style="height: 38px; padding: 0 20px;"><i class="fa-solid fa-filter"></i> Search</button>
                    <a href="customers.php" class="btn btn-dark btn-sm" style="height: 38px; padding: 0 20px; display: inline-flex; align-items: center; justify-content: center;"><i class="fa-solid fa-rotate-left"></i> Reset</a>
                </div>
            </form>
        </div>

        <!-- Directory Table -->
        <div class="admin-panel-card">
            <h3 class="admin-panel-title">Registered Account Listings</h3>
            
            <div class="table-responsive">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Guest ID</th>
                            <th>Name</th>
                            <th>Email Address</th>
                            <th>Nationality</th>
                            <th>Contact Phone</th>
                            <th>User Role</th>
                            <th>Account Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($users)): ?>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td><strong>USR-<?php echo str_pad($u['id'], 4, '0', STR_PAD_LEFT); ?></strong></td>
                                    <td>
                                        <a href="guest_profile.php?id=<?php echo $u['id']; ?>" class="gold-text" style="font-weight: 700; text-decoration: underline;" title="View Stay History Profile">
                                            <?php echo htmlspecialchars($u['name']); ?>
                                        </a>
                                    </td>
                                    <td><?php echo htmlspecialchars($u['email'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($u['nationality'] ?? '') ?: '<span style="color: var(--text-muted); font-size: 0.8rem;">Not specified</span>'; ?></td>
                                    <td><?php echo htmlspecialchars($u['phone'] ?? '') ?: '<span style="color: var(--text-muted); font-size: 0.8rem;">None</span>'; ?></td>
                                    <td>
                                        <span style="font-weight: 600; text-transform: uppercase; font-size: 0.75rem; color: <?php echo ($u['role'] === 'customer') ? 'var(--text-muted)' : 'var(--accent-gold)'; ?>">
                                            <?php echo htmlspecialchars($u['role']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo ($u['status'] === 'active') ? 'confirmed' : 'cancelled'; ?>">
                                            <?php echo htmlspecialchars($u['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 8px;">
                                            <a href="guest_profile.php?id=<?php echo $u['id']; ?>" class="btn btn-dark btn-sm" style="padding: 5px 10px; font-size: 0.7rem;" title="View Profile Timeline">
                                                <i class="fa-solid fa-user-circle"></i> Profile
                                            </a>
                                            
                                            <?php if (in_array($userRole, ['admin', 'manager'])): ?>
                                                <?php if ($u['status'] === 'active'): ?>
                                                    <form action="" method="POST" style="display: inline;">
                                                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                        <input type="hidden" name="customer_action" value="suspend">
                                                        <input type="hidden" name="customer_id" value="<?php echo $u['id']; ?>">
                                                        <button type="submit" class="btn btn-dark btn-sm confirm-delete" style="padding: 5px 10px; font-size: 0.7rem; color: var(--danger); border-color: rgba(239,68,68,0.2);" data-message="Suspend account for <?php echo htmlspecialchars($u['name']); ?>?">
                                                            <i class="fa-solid fa-ban"></i> Suspend
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <form action="" method="POST" style="display: inline;">
                                                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                        <input type="hidden" name="customer_action" value="activate">
                                                        <input type="hidden" name="customer_id" value="<?php echo $u['id']; ?>">
                                                        <button type="submit" class="btn btn-gold btn-sm" style="padding: 5px 10px; font-size: 0.7rem;">
                                                            <i class="fa-solid fa-check"></i> Activate
                                                        </button>
                                                    </form>
                                                <?php endif; ?>

                                                <?php if ($u['role'] === 'customer'): ?>
                                                    <form action="" method="POST" style="display: inline;">
                                                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                        <input type="hidden" name="customer_action" value="promote">
                                                        <input type="hidden" name="customer_id" value="<?php echo $u['id']; ?>">
                                                        <button type="submit" class="btn btn-dark btn-sm" style="padding: 5px 10px; font-size: 0.7rem;" title="Promote to Staff Admin">
                                                            <i class="fa-solid fa-arrow-up"></i> Admin
                                                        </button>
                                                    </form>
                                                <?php elseif ($u['role'] === 'admin'): ?>
                                                    <form action="" method="POST" style="display: inline;">
                                                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                        <input type="hidden" name="customer_action" value="demote">
                                                        <input type="hidden" name="customer_id" value="<?php echo $u['id']; ?>">
                                                        <button type="submit" class="btn btn-dark btn-sm confirm-delete" style="padding: 5px 10px; font-size: 0.7rem;" data-message="Demote admin <?php echo htmlspecialchars($u['name']); ?> to customer status?" title="Demote to Customer">
                                                            <i class="fa-solid fa-arrow-down"></i> Demote
                                                        </button>
                                                    </form>
                                                <?php endif; ?>

                                                <form action="" method="POST" style="display: inline;">
                                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                    <input type="hidden" name="customer_action" value="delete">
                                                    <input type="hidden" name="customer_id" value="<?php echo $u['id']; ?>">
                                                    <button type="submit" class="btn btn-dark btn-sm confirm-delete" style="padding: 5px 10px; font-size: 0.7rem; opacity: 0.7;" data-message="Permanently delete user <?php echo htmlspecialchars($u['name']); ?>?"><i class="fa-solid fa-trash"></i></button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center; color: var(--text-muted); padding: 35px 0;">No registered users found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ($totalPages > 1): ?>
                <div class="pagination" style="display: flex; justify-content: center; gap: 8px; margin-top: 20px; padding-bottom: 15px;">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($roleFilter); ?>" class="btn btn-dark btn-sm">&laquo; Previous</a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($roleFilter); ?>" class="btn <?php echo ($i === $page) ? 'btn-gold' : 'btn-dark'; ?> btn-sm"><?php echo $i; ?></a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($roleFilter); ?>" class="btn btn-dark btn-sm">Next &raquo;</a>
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
