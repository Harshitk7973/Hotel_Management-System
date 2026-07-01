<?php
/**
 * THE GRAND ANTIGRAVITY RESORT - Staff HR Portal (Leaves, Payroll slips, Performance scorecards)
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(['admin', 'manager', 'receptionist', 'housekeeper', 'maintenance']); // All staff can view their portal

$userRole = $_SESSION['user_role'] ?? '';
$error = '';
$success = '';

// Find current staff record corresponding to logged-in user
$currentStaff = null;
try {
    $stmt = $pdo->prepare("SELECT * FROM staff WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $currentStaff = $stmt->fetch();
} catch (PDOException $e) {}

// Handle File Leave Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'request_leave') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF validation failed.";
    } elseif (!$currentStaff) {
        $error = "No corresponding staff record found for your account.";
    } else {
        $startDate = sanitize($_POST['start_date'] ?? '');
        $endDate = sanitize($_POST['end_date'] ?? '');
        $leaveType = sanitize($_POST['leave_type'] ?? 'Sick');
        $reason = sanitize($_POST['reason'] ?? '');
        
        if (empty($startDate) || empty($endDate) || empty($reason)) {
            $error = "All leave fields are required.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO staff_leaves (staff_id, leave_type, start_date, end_date, reason, status) VALUES (?, ?, ?, ?, ?, 'Pending')");
                $stmt->execute([$currentStaff['id'], $leaveType, $startDate, $endDate, $reason]);
                $success = "Leave request filed successfully.";
                logActivity($pdo, 'Leave Request Filed', "Staff ID {$currentStaff['id']} requested $leaveType leave from $startDate to $endDate.");
            } catch (PDOException $e) {
                $error = "Failed to file leave: " . $e->getMessage();
            }
        }
    }
}

// Handle Update Leave Status (Only Admin/Manager)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_leave') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF validation failed.";
    } elseif (!in_array($userRole, ['admin', 'manager'])) {
        $error = "Permission Denied.";
    } else {
        $leaveId = intval($_POST['leave_id'] ?? 0);
        $status = strtolower(sanitize($_POST['status'] ?? 'pending'));
        
        try {
            $stmt = $pdo->prepare("UPDATE staff_leaves SET status = ? WHERE id = ?");
            $stmt->execute([$status, $leaveId]);
            $success = "Leave request status updated to $status.";
            logActivity($pdo, 'Leave Status Updated', "Leave ID $leaveId set to $status.");
        } catch (PDOException $e) {
            $error = "Failed to update leave status: " . $e->getMessage();
        }
    }
}

// Handle Save Performance Review (Only Admin/Manager)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_review') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF validation failed.";
    } elseif (!in_array($userRole, ['admin', 'manager'])) {
        $error = "Permission Denied.";
    } else {
        $targetStaffId = intval($_POST['staff_id'] ?? 0);
        $rating = intval($_POST['rating'] ?? 5);
        $comments = sanitize($_POST['comments'] ?? '');
        
        if ($targetStaffId <= 0 || empty($comments)) {
            $error = "Staff member and comments are required.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO performance_reviews (staff_id, reviewer_id, review_date, score, comments) VALUES (?, ?, CURRENT_DATE(), ?, ?)");
                $stmt->execute([$targetStaffId, $_SESSION['user_id'], $rating, $comments]);
                $success = "Performance scorecard registered successfully.";
                logActivity($pdo, 'Staff Review Added', "Review created for Staff ID $targetStaffId (Rating: $rating/5).");
            } catch (PDOException $e) {
                $error = "Failed to record review: " . $e->getMessage();
            }
        }
    }
}

// Setup Mock HR logs if empty
try {
    if ($currentStaff) {
        $payrollCount = $pdo->prepare("SELECT COUNT(*) FROM payroll_history WHERE staff_id = ?");
        $payrollCount->execute([$currentStaff['id']]);
        if ($payrollCount->fetchColumn() == 0) {
            // Setup mock payroll slips
            $stmt = $pdo->prepare("INSERT INTO payroll_history (staff_id, month, year, base_salary, allowances, deductions, net_salary, status) VALUES 
                (?, 5, 2026, 4500.00, 250.00, 120.00, 4630.00, 'paid'),
                (?, 6, 2026, 4500.00, 300.00, 120.00, 4680.00, 'paid')
            ");
            $stmt->execute([$currentStaff['id'], $currentStaff['id']]);
        }
    }
    
    // Load lists
    $leaves = [];
    $reviews = [];
    $payrollSlips = [];
    $allStaffList = [];
    
    if (in_array($userRole, ['admin', 'manager'])) {
        // Admin views all leaves & reviews
        $leaves = $pdo->query("
            SELECT sl.*, s.name as staff_name, s.department 
            FROM staff_leaves sl
            JOIN staff s ON sl.staff_id = s.id
            ORDER BY sl.created_at DESC
        ")->fetchAll();
        
        $reviews = $pdo->query("
            SELECT pr.*, s.name as staff_name, u.name as reviewer_name 
            FROM performance_reviews pr
            JOIN staff s ON pr.staff_id = s.id
            JOIN users u ON pr.reviewer_id = u.id
            ORDER BY pr.review_date DESC
        ")->fetchAll();
        
        $allStaffList = $pdo->query("SELECT id, name, department FROM staff ORDER BY name ASC")->fetchAll();
    } else {
        // Standard staff views only their own
        if ($currentStaff) {
            $stmt = $pdo->prepare("SELECT * FROM staff_leaves WHERE staff_id = ? ORDER BY created_at DESC");
            $stmt->execute([$currentStaff['id']]);
            $leaves = $stmt->fetchAll();
            
            $stmt = $pdo->prepare("
                SELECT pr.*, u.name as reviewer_name 
                FROM performance_reviews pr
                JOIN users u ON pr.reviewer_id = u.id
                WHERE pr.staff_id = ? 
                ORDER BY pr.review_date DESC
            ");
            $stmt->execute([$currentStaff['id']]);
            $reviews = $stmt->fetchAll();
            
            $stmt = $pdo->prepare("SELECT * FROM payroll_history WHERE staff_id = ? ORDER BY year DESC, month DESC");
            $stmt->execute([$currentStaff['id']]);
            $payrollSlips = $stmt->fetchAll();
        }
    }

} catch (PDOException $e) {
    die("Database retrieval error: " . $e->getMessage());
}

$pageTitle = "Staff HR & Scorecards | Hotel Console";
$loadAdminCss = true;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="admin-layout">
    <?php 
    $activePage = 'hr';
    require_once __DIR__ . '/../includes/sidebar.php'; 
    ?>

    <main class="admin-content">
        <div class="admin-page-header">
            <h2>Staff Human Resources & Roster Console</h2>
            <?php if ($currentStaff): ?>
                <div style="font-size: 0.9rem; color: var(--accent-gold); font-weight: bold;">
                    Welcome, <?php echo htmlspecialchars($currentStaff['name']); ?> (<?php echo htmlspecialchars($currentStaff['role']); ?>)
                </div>
            <?php endif; ?>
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

        <div class="grid-2">
            <!-- Left Side: Leaves Management -->
            <div>
                <!-- Add Leave Request Form (Visible to standard staff) -->
                <?php if (!in_array($userRole, ['admin', 'manager'])): ?>
                    <div class="admin-panel-card" style="margin-bottom: 25px;">
                        <h3 class="admin-panel-title"><i class="fa-regular fa-calendar-minus"></i> File Leave Request</h3>
                        <form action="" method="POST" class="auth-form" style="margin-top: 15px;">
                            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                            <input type="hidden" name="action" value="request_leave">

                            <div class="grid-2">
                                <div class="form-group">
                                    <label for="start_date">Start Date</label>
                                    <input type="date" id="start_date" name="start_date" class="form-control" required>
                                </div>
                                <div class="form-group">
                                    <label for="end_date">End Date</label>
                                    <input type="date" id="end_date" name="end_date" class="form-control" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="leave_type">Leave Type</label>
                                <select id="leave_type" name="leave_type" class="form-control">
                                    <option value="Sick">Sick Leave</option>
                                    <option value="Casual">Casual Vacation Leave</option>
                                    <option value="Unpaid">Unpaid Personal Leave</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="reason">Reason / Notes</label>
                                <textarea id="reason" name="reason" class="form-control" rows="2" placeholder="Describe leave justification details..." required></textarea>
                            </div>

                            <button type="submit" class="btn btn-gold btn-sm" style="width: 100%;"><i class="fa-solid fa-plane-departure"></i> File Request</button>
                        </form>
                    </div>
                <?php else: ?>
                    <!-- Add Scorecard Review (Visible to Admin/Manager) -->
                    <div class="admin-panel-card" style="margin-bottom: 25px;">
                        <h3 class="admin-panel-title"><i class="fa-solid fa-award"></i> File Staff Performance Review</h3>
                        <form action="" method="POST" class="auth-form" style="margin-top: 15px;">
                            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                            <input type="hidden" name="action" value="add_review">

                            <div class="form-group">
                                <label for="staff_id">Select Employee</label>
                                <select id="staff_id" name="staff_id" class="form-control" required>
                                    <option value="">-- Choose Employee --</option>
                                    <?php foreach ($allStaffList as $s): ?>
                                        <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?> (<?php echo htmlspecialchars($s['department']); ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="rating">Performance Rating</label>
                                <select id="rating" name="rating" class="form-control">
                                    <option value="5">Excellent (5 / 5)</option>
                                    <option value="4">Above Average (4 / 5)</option>
                                    <option value="3">Average (3 / 5)</option>
                                    <option value="2">Requires Improvement (2 / 5)</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="comments">Manager Evaluation Comments</label>
                                <textarea id="comments" name="comments" class="form-control" rows="3" placeholder="State scorecard feedback evaluation comments..." required></textarea>
                            </div>

                            <button type="submit" class="btn btn-gold btn-sm" style="width: 100%;"><i class="fa-solid fa-file-signature"></i> Save Evaluation</button>
                        </form>
                    </div>
                <?php endif; ?>

                <!-- Leaves history overview -->
                <div class="admin-panel-card">
                    <h3 class="admin-panel-title"><i class="fa-solid fa-list-ul"></i> Leave Requests Log</h3>
                    <div style="display: flex; flex-direction: column; gap: 15px; margin-top: 15px; max-height: 400px; overflow-y: auto;">
                        <?php if (!empty($leaves)): ?>
                            <?php foreach ($leaves as $leave): 
                                $statusLower = strtolower($leave['status']);
                                $badgeColor = 'pending';
                                if ($statusLower === 'approved') $badgeColor = 'confirmed';
                                elseif ($statusLower === 'rejected') $badgeColor = 'failed';
                            ?>
                                <div style="background: var(--input-bg); border: 1px solid var(--border-light); padding: 15px; border-radius: 8px;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-light); padding-bottom: 8px; margin-bottom: 8px;">
                                        <strong style="color: var(--text-primary);"><?php echo htmlspecialchars($leave['leave_type']); ?> Leave</strong>
                                        <span class="badge badge-<?php echo $badgeColor; ?>" style="font-size: 0.65rem; text-transform: uppercase;"><?php echo htmlspecialchars($leave['status']); ?></span>
                                    </div>
                                    <?php if (isset($leave['staff_name'])): ?>
                                        <p style="font-size: 0.75rem; color: var(--accent-gold); margin-bottom: 5px;">Employee: <b><?php echo htmlspecialchars($leave['staff_name']); ?></b> (<?php echo htmlspecialchars($leave['department']); ?>)</p>
                                    <?php endif; ?>
                                    <p style="font-size: 0.8rem; color: var(--text-muted); line-height: 1.4;"><?php echo htmlspecialchars($leave['reason']); ?></p>
                                    
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px; font-size: 0.75rem; color: var(--text-muted);">
                                        <span>Span: <?php echo formatDate($leave['start_date']); ?> to <?php echo formatDate($leave['end_date']); ?></span>
                                        
                                        <?php if (in_array($userRole, ['admin', 'manager']) && $statusLower === 'pending'): ?>
                                            <form action="" method="POST" style="margin: 0; display: flex; gap: 5px;">
                                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                <input type="hidden" name="action" value="update_leave">
                                                <input type="hidden" name="leave_id" value="<?php echo $leave['id']; ?>">
                                                <button type="submit" name="status" value="Approved" class="btn btn-gold btn-sm" style="padding: 3px 8px; font-size: 0.65rem;">Approve</button>
                                                <button type="submit" name="status" value="Rejected" class="btn btn-dark btn-sm" style="padding: 3px 8px; font-size: 0.65rem; color: var(--danger);">Reject</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="text-align: center; color: var(--text-muted); font-size: 0.85rem; padding: 25px 0;">No leaves requested.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
 
            <!-- Right Side: Payroll History & Scorecards -->
            <div>
                <!-- Scorecard reviews -->
                <div class="admin-panel-card" style="margin-bottom: 25px;">
                    <h3 class="admin-panel-title"><i class="fa-solid fa-chart-line"></i> Performance Evaluations</h3>
                    <div style="display: flex; flex-direction: column; gap: 15px; margin-top: 15px; max-height: 350px; overflow-y: auto;">
                        <?php if (!empty($reviews)): ?>
                            <?php foreach ($reviews as $rev): ?>
                                <div style="background: var(--input-bg); border: 1px solid var(--border-light); padding: 15px; border-radius: 8px;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-light); padding-bottom: 8px; margin-bottom: 8px;">
                                        <strong style="color: var(--text-primary); font-size: 0.85rem;">Evaluation Rating</strong>
                                        <div style="color: var(--accent-gold); font-size: 0.8rem;">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="<?php echo ($i <= $rev['score']) ? 'fa-solid' : 'fa-regular'; ?> fa-star"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <?php if (isset($rev['staff_name'])): ?>
                                        <p style="font-size: 0.75rem; color: var(--accent-gold); margin-bottom: 5px;">Employee: <b><?php echo htmlspecialchars($rev['staff_name']); ?></b></p>
                                    <?php endif; ?>
                                    <p style="font-size: 0.8rem; color: var(--text-muted); line-height: 1.4; font-style: italic;">"<?php echo htmlspecialchars($rev['comments']); ?>"</p>
                                    <div style="text-align: right; font-size: 0.7rem; color: var(--text-muted); margin-top: 10px;">
                                        By: <?php echo htmlspecialchars($rev['reviewer_name']); ?> | <?php echo formatDate($rev['review_date']); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="text-align: center; color: var(--text-muted); font-size: 0.85rem; padding: 25px 0;">No reviews registered.</p>
                        <?php endif; ?>
                    </div>
                </div>
 
                <!-- Payroll Slips (Visible to standard staff) -->
                <?php if (!in_array($userRole, ['admin', 'manager'])): ?>
                    <div class="admin-panel-card">
                        <h3 class="admin-panel-title"><i class="fa-solid fa-receipt"></i> Monthly Payroll History Slips</h3>
                        <div style="display: flex; flex-direction: column; gap: 15px; margin-top: 15px;">
                            <?php if (!empty($payrollSlips)): ?>
                                <?php foreach ($payrollSlips as $slip): 
                                    $net = floatval($slip['net_salary']);
                                ?>
                                    <div style="background: var(--input-bg); border: 1px solid var(--border-light); padding: 15px; border-radius: 10px; display: flex; justify-content: space-between; align-items: center;">
                                        <div>
                                            <h4 style="margin: 0; color: var(--text-primary); font-size: 0.9rem;">Period: Month <?php echo htmlspecialchars($slip['month']); ?>, <?php echo htmlspecialchars($slip['year']); ?></h4>
                                            <span style="font-size: 0.75rem; color: var(--text-muted);">Base: <?php echo CURRENCY . number_format($slip['base_salary'], 2); ?> | Allowances: +<?php echo CURRENCY . number_format($slip['allowances'], 2); ?> | Deductions: -<?php echo CURRENCY . number_format($slip['deductions'], 2); ?></span>
                                        </div>
                                        <div style="text-align: right;">
                                            <strong style="font-size: 1.1rem; color: #10b981; display: block;"><?php echo CURRENCY . number_format($net, 2); ?></strong>
                                            <span class="badge badge-confirmed" style="font-size: 0.6rem; text-transform: uppercase;"><?php echo htmlspecialchars($slip['status']); ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p style="text-align: center; color: var(--text-muted); font-size: 0.85rem; padding: 25px 0;">No payroll history slips compiled.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
