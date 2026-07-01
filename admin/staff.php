<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Restricted to admin and manager
requireRole(['admin', 'manager']);

$error = '';
$success = '';
$userRole = $_SESSION['user_role'] ?? '';

// Handle POST operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF token validation failed. Please refresh the page and try again.";
    } else {
        $action = sanitize($_POST['staff_action'] ?? '');
    
    // 1. ADD Staff
    if ($action === 'add') {
        $name = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $role = sanitize($_POST['role'] ?? '');
        $department = sanitize($_POST['department'] ?? '');
        $salary = floatval($_POST['salary'] ?? 0.00);
        $schedule = sanitize($_POST['shift_schedule'] ?? '');
        
        if (empty($name) || empty($email) || empty($phone) || empty($role) || empty($department)) {
            $error = "Please fill in all staff details.";
        } else {
            try {
                $stmt = $pdo->prepare("SELECT id FROM staff WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $error = "A staff member with email $email already exists.";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO staff (name, email, phone, role, department, salary, shift_schedule) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $email, $phone, $role, $department, $salary, $schedule]);
                    
                    // Create corresponding user account automatically if they want to log in
                    // Default password is 'staff123'
                    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                    $stmt->execute([$email]);
                    if (!$stmt->fetch()) {
                        $defaultPassword = password_hash('staff123', PASSWORD_BCRYPT);
                        // Map department roles to system roles
                        $sysRole = 'customer';
                        if (stripos($role, 'admin') !== false) $sysRole = 'admin';
                        elseif (stripos($role, 'manager') !== false) $sysRole = 'manager';
                        elseif (stripos($role, 'reception') !== false) $sysRole = 'receptionist';
                        elseif (stripos($role, 'housekeeper') !== false || stripos($role, 'clean') !== false) $sysRole = 'housekeeper';
                        elseif (stripos($role, 'account') !== false) $sysRole = 'accountant';
                        
                        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, phone, role) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$name, $email, $defaultPassword, $phone, $sysRole]);
                    }
                    
                    logActivity($pdo, 'Staff Added', "Registered new staff member $name (Role: $role, Email: $email).");
                    $success = "Staff member $name registered successfully.";
                }
            } catch (PDOException $e) {
                $error = "Failed to add staff: " . $e->getMessage();
            }
        }
    }
    
    // 2. EDIT Staff
    elseif ($action === 'edit') {
        $staffId = intval($_POST['staff_id'] ?? 0);
        $name = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $role = sanitize($_POST['role'] ?? '');
        $department = sanitize($_POST['department'] ?? '');
        $salary = floatval($_POST['salary'] ?? 0.00);
        $schedule = sanitize($_POST['shift_schedule'] ?? '');
        
        if (empty($name) || empty($email) || empty($phone) || empty($role) || empty($department)) {
            $error = "Please fill in all details.";
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE staff SET name = ?, email = ?, phone = ?, role = ?, department = ?, salary = ?, shift_schedule = ? WHERE id = ?");
                $stmt->execute([$name, $email, $phone, $role, $department, $salary, $schedule, $staffId]);
                logActivity($pdo, 'Staff Edited', "Updated staff member records for ID $staffId ($name).");
                $success = "Staff records updated.";
            } catch (PDOException $e) {
                $error = "Update failed: " . $e->getMessage();
            }
        }
    }
    
    // 3. DELETE Staff
    elseif ($action === 'delete') {
        $staffId = intval($_POST['staff_id'] ?? 0);
        try {
            // Delete staff record
            $stmt = $pdo->prepare("DELETE FROM staff WHERE id = ?");
            $stmt->execute([$staffId]);
            logActivity($pdo, 'Staff Deleted', "Deleted staff member ID $staffId.");
            $success = "Staff record removed from database.";
        } catch (PDOException $e) {
            $error = "Deletion failed: " . $e->getMessage();
        }
    }
    
    // 4. LOG ATTENDANCE
    elseif ($action === 'log_attendance') {
        $date = sanitize($_POST['attendance_date'] ?? date('Y-m-d'));
        $statuses = $_POST['status'] ?? [];
        
        try {
            $pdo->beginTransaction();
            foreach ($statuses as $staffId => $status) {
                $staffId = intval($staffId);
                $status = sanitize($status);
                
                // Check if already logged for this date
                $stmt = $pdo->prepare("SELECT id FROM attendance WHERE staff_id = ? AND date = ?");
                $stmt->execute([$staffId, $date]);
                $record = $stmt->fetch();
                
                if ($record) {
                    $stmt = $pdo->prepare("UPDATE attendance SET status = ? WHERE id = ?");
                    $stmt->execute([$status, $record['id']]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO attendance (staff_id, date, status) VALUES (?, ?, ?)");
                    $stmt->execute([$staffId, $date, $status]);
                }
            }
            logActivity($pdo, 'Staff Attendance Logged', "Saved staff attendance sheet for date $date.");
            $pdo->commit();
            $success = "Attendance records saved successfully for date $date.";
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = "Fulfillment failed: " . $e->getMessage();
        }
    }
}
}

// Search parameter
$search = sanitize($_GET['search'] ?? '');
$viewTab = sanitize($_GET['tab'] ?? 'roster'); // 'roster' or 'attendance'
$attendanceDate = sanitize($_GET['attendance_date'] ?? date('Y-m-d'));

// Fetch Staff Records
try {
    $sql = "SELECT * FROM staff WHERE 1=1";
    $params = [];
    if (!empty($search)) {
        $sql .= " AND (name LIKE ? OR email LIKE ? OR role LIKE ? OR department LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    $sql .= " ORDER BY department ASC, name ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $staffList = $stmt->fetchAll();
    
    // Fetch today's attendance logs for checking status
    $stmt = $pdo->prepare("
        SELECT a.staff_id, a.status 
        FROM attendance a 
        WHERE a.date = ?
    ");
    $stmt->execute([$attendanceDate]);
    $attendanceLogs = [];
    while ($row = $stmt->fetch()) {
        $attendanceLogs[$row['staff_id']] = $row['status'];
    }
    
} catch (PDOException $e) {
    die("Database query failure: " . $e->getMessage());
}

$pageTitle = "Staff Roster Management | Admin Console";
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
            <li class="active"><a href="<?php echo BASE_URL; ?>admin/staff.php"><i class="fa-solid fa-user-tie"></i> Staff Roster</a></li>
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
        <!-- Section Header -->
        <div class="admin-page-header">
            <h2>Hotel Staff Directory</h2>
            <div style="display: flex; gap: 10px;">
                <a href="?tab=roster" class="btn <?php echo $viewTab === 'roster' ? 'btn-gold' : 'btn-dark'; ?> btn-sm"><i class="fa-solid fa-users"></i> Staff Roster</a>
                <a href="?tab=attendance" class="btn <?php echo $viewTab === 'attendance' ? 'btn-gold' : 'btn-dark'; ?> btn-sm"><i class="fa-solid fa-clipboard-user"></i> Log Attendance</a>
                <?php if ($viewTab === 'roster'): ?>
                    <button id="add-staff-btn" class="btn btn-gold btn-sm"><i class="fa-solid fa-plus"></i> Add Staff Member</button>
                <?php endif; ?>
            </div>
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

        <?php if ($viewTab === 'roster'): ?>
            <!-- Roster View -->
            <!-- Search bar -->
            <div class="admin-panel-card" style="padding: 15px 20px;">
                <form method="GET" action="" style="display: flex; gap: 15px; align-items: flex-end;">
                    <input type="hidden" name="tab" value="roster">
                    <div class="form-group" style="flex-grow: 1;">
                        <label for="search" style="font-size: 0.75rem; font-weight: 600;">Search Name, Department or Role</label>
                        <input type="text" id="search" name="search" class="form-control" placeholder="e.g. David, Housekeeping, Manager" value="<?php echo htmlspecialchars($search); ?>" style="padding: 8px 12px; height: 38px;">
                    </div>
                    <button type="submit" class="btn btn-gold btn-sm" style="height: 38px; padding: 0 20px;"><i class="fa-solid fa-search"></i> Search</button>
                    <a href="staff.php?tab=roster" class="btn btn-dark btn-sm" style="height: 38px; padding: 0 20px; display: inline-flex; align-items: center; justify-content: center;"><i class="fa-solid fa-rotate-left"></i> Reset</a>
                </form>
            </div>

            <!-- Staff catalog card -->
            <div class="admin-panel-card">
                <h3 class="admin-panel-title">Active Roster Catalog</h3>
                <div class="table-responsive">
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>Staff ID</th>
                                <th>Name</th>
                                <th>Contact Information</th>
                                <th>Department</th>
                                <th>Role Title</th>
                                <th>Shift Schedule</th>
                                <th>Monthly Salary</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($staffList)): ?>
                                <?php foreach ($staffList as $staff): ?>
                                    <tr>
                                        <td><strong>STF-<?php echo str_pad($staff['id'], 3, '0', STR_PAD_LEFT); ?></strong></td>
                                        <td><strong><?php echo htmlspecialchars($staff['name']); ?></strong></td>
                                        <td>
                                            <div style="font-size: 0.8rem;">
                                                <span>Email: <?php echo htmlspecialchars($staff['email']); ?></span><br>
                                                <span>Phone: <?php echo htmlspecialchars($staff['phone']); ?></span>
                                            </div>
                                        </td>
                                        <td><span class="badge badge-confirmed" style="background: rgba(30, 58, 138, 0.05); color: var(--primary-blue); font-weight: 700; border: 1px solid rgba(30, 58, 138, 0.1);"><?php echo htmlspecialchars($staff['department']); ?></span></td>
                                        <td><span class="gold-text" style="font-weight: 600;"><?php echo htmlspecialchars($staff['role']); ?></span></td>
                                        <td><span style="font-size: 0.85rem;"><?php echo htmlspecialchars($staff['shift_schedule']); ?></span></td>
                                        <td><strong><?php echo CURRENCY . number_format($staff['salary'], 2); ?></strong></td>
                                        <td>
                                            <div style="display: flex; gap: 8px;">
                                                <button class="btn btn-dark btn-sm edit-staff-btn" style="padding: 5px 10px; font-size: 0.7rem;"
                                                    data-id="<?php echo $staff['id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($staff['name']); ?>"
                                                    data-email="<?php echo htmlspecialchars($staff['email']); ?>"
                                                    data-phone="<?php echo htmlspecialchars($staff['phone']); ?>"
                                                    data-role="<?php echo htmlspecialchars($staff['role']); ?>"
                                                    data-department="<?php echo htmlspecialchars($staff['department']); ?>"
                                                    data-salary="<?php echo htmlspecialchars($staff['salary']); ?>"
                                                    data-schedule="<?php echo htmlspecialchars($staff['shift_schedule']); ?>">
                                                    <i class="fa-solid fa-edit"></i> Edit
                                                </button>
                                                
                                                <form action="" method="POST" style="display: inline;">
                                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                    <input type="hidden" name="staff_action" value="delete">
                                                    <input type="hidden" name="staff_id" value="<?php echo $staff['id']; ?>">
                                                    <button type="submit" class="btn btn-dark btn-sm confirm-delete" style="padding: 5px 10px; font-size: 0.7rem; color: var(--danger); border-color: rgba(239,68,68,0.2);" data-message="Are you sure you want to remove <?php echo htmlspecialchars($staff['name']); ?> from roster?">
                                                        <i class="fa-solid fa-trash-can"></i> Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; color: var(--text-muted); padding: 35px 0;">No staff registered. Click "Add Staff Member" to populate your team.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($viewTab === 'attendance'): ?>
            <!-- Attendance view -->
            <div class="admin-panel-card" style="padding: 15px 20px;">
                <form method="GET" action="" style="display: flex; gap: 15px; align-items: flex-end;">
                    <input type="hidden" name="tab" value="attendance">
                    <div class="form-group" style="width: 250px;">
                        <label for="attendance_date" style="font-size: 0.75rem; font-weight: 600;">Select Date to Log / Review</label>
                        <input type="date" id="attendance_date" name="attendance_date" class="form-control" value="<?php echo htmlspecialchars($attendanceDate); ?>" style="padding: 8px 12px; height: 38px;">
                    </div>
                    <button type="submit" class="btn btn-gold btn-sm" style="height: 38px; padding: 0 20px;"><i class="fa-solid fa-arrows-rotate"></i> Load Date</button>
                </form>
            </div>

            <div class="admin-panel-card">
                <h3 class="admin-panel-title">Daily Attendance Sheet: <?php echo formatDate($attendanceDate); ?></h3>
                
                <form action="" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <input type="hidden" name="staff_action" value="log_attendance">
                    <input type="hidden" name="attendance_date" value="<?php echo htmlspecialchars($attendanceDate); ?>">
                    
                    <div class="table-responsive">
                        <table class="custom-table">
                            <thead>
                                <tr>
                                    <th>Staff ID</th>
                                    <th>Staff Name</th>
                                    <th>Department</th>
                                    <th>Role Title</th>
                                    <th>Logged Attendance Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($staffList)): ?>
                                    <?php foreach ($staffList as $staff): 
                                        $statusValue = $attendanceLogs[$staff['id']] ?? 'Present';
                                    ?>
                                        <tr>
                                            <td><strong>STF-<?php echo str_pad($staff['id'], 3, '0', STR_PAD_LEFT); ?></strong></td>
                                            <td><strong><?php echo htmlspecialchars($staff['name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($staff['department']); ?></td>
                                            <td><?php echo htmlspecialchars($staff['role']); ?></td>
                                            <td>
                                                <div style="display: flex; gap: 15px; font-weight: 600;">
                                                    <label style="display: flex; align-items: center; gap: 5px; cursor: pointer; color: var(--success);">
                                                        <input type="radio" name="status[<?php echo $staff['id']; ?>]" value="Present" <?php echo $statusValue === 'Present' ? 'checked' : ''; ?>> Present
                                                    </label>
                                                    <label style="display: flex; align-items: center; gap: 5px; cursor: pointer; color: var(--danger);">
                                                        <input type="radio" name="status[<?php echo $staff['id']; ?>]" value="Absent" <?php echo $statusValue === 'Absent' ? 'checked' : ''; ?>> Absent
                                                    </label>
                                                    <label style="display: flex; align-items: center; gap: 5px; cursor: pointer; color: var(--warning);">
                                                        <input type="radio" name="status[<?php echo $staff['id']; ?>]" value="Leave" <?php echo $statusValue === 'Leave' ? 'checked' : ''; ?>> On Leave
                                                    </label>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" style="text-align: center; color: var(--text-muted); padding: 35px 0;">No active staff records to display.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if (!empty($staffList)): ?>
                        <div style="margin-top: 20px; display: flex; justify-content: flex-end;">
                            <button type="submit" class="btn btn-gold btn-sm"><i class="fa-solid fa-circle-check"></i> Save Daily Attendance</button>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        <?php endif; ?>
    </main>
</div>

<!-- Modal for ADD / EDIT Staff -->
<div id="staff-modal" class="modal-overlay">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 id="staff-modal-title">Add Staff Member</h3>
            <button id="staff-modal-close-btn" class="btn-close">&times;</button>
        </div>
        <form id="staff-form" action="" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="staff_action" id="staff-action" value="add">
            <input type="hidden" name="staff_id" id="staff-id" value="">
            
            <div class="modal-body">
                <div class="admin-form-grid">
                    <div class="form-group">
                        <label for="name">Full Name *</label>
                        <input type="text" id="name" name="name" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="phone">Phone Number *</label>
                        <input type="text" id="phone" name="phone" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label for="department">Department *</label>
                        <select id="department" name="department" class="form-control" required>
                            <option value="Administration">Administration</option>
                            <option value="Front Desk">Front Desk / Concierge</option>
                            <option value="Housekeeping">Housekeeping</option>
                            <option value="Finance">Finance & Bills</option>
                            <option value="Kitchen & Food">Kitchen & Restaurant</option>
                            <option value="Security">Security</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="role">Role Title *</label>
                        <input type="text" id="role" name="role" class="form-control" placeholder="e.g. Lead Housekeeper, Accountant" required>
                    </div>

                    <div class="form-group">
                        <label for="salary">Monthly Salary ($) *</label>
                        <input type="number" id="salary" name="salary" class="form-control" step="0.01" min="100" required>
                    </div>

                    <div class="form-group admin-form-full">
                        <label for="shift_schedule">Shift Schedule *</label>
                        <select id="shift_schedule" name="shift_schedule" class="form-control" required>
                            <option value="Morning (07:00 - 15:00)">Morning (07:00 - 15:00)</option>
                            <option value="Day (09:00 - 17:00)">Day (09:00 - 17:00)</option>
                            <option value="Night (15:00 - 23:00)">Night (15:00 - 23:00)</option>
                            <option value="Graveyard (23:00 - 07:00)">Graveyard (23:00 - 07:00)</option>
                            <option value="Flexible / On Call">Flexible / On Call</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" id="staff-modal-cancel-btn" class="btn btn-dark btn-sm">Cancel</button>
                <button type="submit" class="btn btn-gold btn-sm">Save Roster</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const addStaffBtn = document.getElementById('add-staff-btn');
    const staffModal = document.getElementById('staff-modal');
    const closeBtn = document.getElementById('staff-modal-close-btn');
    const cancelBtn = document.getElementById('staff-modal-cancel-btn');
    
    const modalTitle = document.getElementById('staff-modal-title');
    const staffForm = document.getElementById('staff-form');
    const staffAction = document.getElementById('staff-action');
    const staffId = document.getElementById('staff-id');
    
    const nameInput = document.getElementById('name');
    const emailInput = document.getElementById('email');
    const phoneInput = document.getElementById('phone');
    const departmentInput = document.getElementById('department');
    const roleInput = document.getElementById('role');
    const salaryInput = document.getElementById('salary');
    const scheduleInput = document.getElementById('shift_schedule');

    // Add Staff Click
    if (addStaffBtn && staffModal) {
        addStaffBtn.addEventListener('click', function() {
            staffForm.reset();
            modalTitle.innerText = "Add Staff Member";
            staffAction.value = "add";
            staffId.value = "";
            openStaffModal();
        });
    }

    // Edit Staff Click
    const editBtns = document.querySelectorAll('.edit-staff-btn');
    editBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            staffForm.reset();
            
            const id = this.dataset.id;
            const name = this.dataset.name;
            const email = this.dataset.email;
            const phone = this.dataset.phone;
            const role = this.dataset.role;
            const department = this.dataset.department;
            const salary = this.dataset.salary;
            const schedule = this.dataset.schedule;
            
            modalTitle.innerText = "Edit Staff Records: STF-" + id.padStart(3, '0');
            staffAction.value = "edit";
            staffId.value = id;
            
            nameInput.value = name;
            emailInput.value = email;
            phoneInput.value = phone;
            departmentInput.value = department;
            roleInput.value = role;
            salaryInput.value = salary;
            scheduleInput.value = schedule;

            openStaffModal();
        });
    });

    if (closeBtn) closeBtn.addEventListener('click', closeStaffModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeStaffModal);

    function openStaffModal() {
        staffModal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeStaffModal() {
        if (staffModal) {
            staffModal.classList.remove('active');
            document.body.style.overflow = '';
        }
    }

    // Simple delete confirmations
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
