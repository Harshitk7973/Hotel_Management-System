<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Authorized roles: admin, manager, receptionist, housekeeper, maintenance
requireRole(['admin', 'manager', 'receptionist', 'housekeeper', 'maintenance']);

$error = '';
$success = '';
$userRole = $_SESSION['user_role'] ?? '';

// Handle POST operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF token validation failed. Please refresh the page and try again.";
    } else {
        $action = sanitize($_POST['hk_action'] ?? '');
    
    // 1. ADD Housekeeping schedule
    if ($action === 'add_task') {
        $roomId = intval($_POST['room_id'] ?? 0);
        $date = sanitize($_POST['cleaning_date'] ?? date('Y-m-d'));
        $notes = sanitize($_POST['notes'] ?? '');
        
        if ($roomId == 0) {
            $error = "Please select a room.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO housekeeping (room_id, cleaning_date, status, notes) VALUES (?, ?, 'Pending', ?)");
                $stmt->execute([$roomId, $date, $notes]);
                $success = "Housekeeping schedule added.";
            } catch (PDOException $e) {
                $error = "Failed to add cleaning task: " . $e->getMessage();
            }
        }
    }
    
    // 2. UPDATE Housekeeping Task
    elseif ($action === 'update_task') {
        $taskId = intval($_POST['task_id'] ?? 0);
        $staffId = !empty($_POST['staff_id']) ? intval($_POST['staff_id']) : null;
        $status = sanitize($_POST['status'] ?? 'Pending');
        $notes = sanitize($_POST['notes'] ?? '');
        $inspection = sanitize($_POST['inspection_status'] ?? 'Pending');
        
        try {
            $pdo->beginTransaction();
            
            // Check inspection permissions (Only admin, manager, receptionist can set passed/failed)
            if (!in_array($userRole, ['admin', 'manager', 'receptionist'])) {
                $stmt = $pdo->prepare("UPDATE housekeeping SET staff_id = ?, status = ?, notes = ? WHERE id = ?");
                $stmt->execute([$staffId, $status, $notes, $taskId]);
            } else {
                $stmt = $pdo->prepare("UPDATE housekeeping SET staff_id = ?, status = ?, notes = ?, inspection_status = ? WHERE id = ?");
                $stmt->execute([$staffId, $status, $notes, $inspection, $taskId]);
                
                // If passed, set room to available
                if ($inspection === 'Passed') {
                    $stmt = $pdo->prepare("SELECT room_id FROM housekeeping WHERE id = ?");
                    $stmt->execute([$taskId]);
                    $roomId = $stmt->fetchColumn();
                    
                    $stmt = $pdo->prepare("UPDATE rooms SET status = 'available' WHERE id = ?");
                    $stmt->execute([$roomId]);
                }
            }
            
            $pdo->commit();
            $success = "Housekeeping task updated.";
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = "Update failed: " . $e->getMessage();
        }
    }
    
    // 3. ADD Maintenance Request
    elseif ($action === 'add_maintenance') {
        $roomId = intval($_POST['room_id'] ?? 0);
        $desc = sanitize($_POST['description'] ?? '');
        $priority = sanitize($_POST['priority'] ?? 'Medium');
        
        if ($roomId == 0 || empty($desc)) {
            $error = "Please enter room and description details.";
        } else {
            try {
                $pdo->beginTransaction();
                
                $stmt = $pdo->prepare("INSERT INTO maintenance_requests (room_id, description, priority, status) VALUES (?, ?, ?, 'Pending')");
                $stmt->execute([$roomId, $desc, $priority]);
                
                // Set room status to Maintenance
                $stmt = $pdo->prepare("UPDATE rooms SET status = 'maintenance' WHERE id = ?");
                $stmt->execute([$roomId]);
                
                // Alert notification
                $stmt = $pdo->prepare("INSERT INTO notifications (message, type) VALUES (?, 'maintenance')");
                $stmt->execute(["Maintenance alert: Room $roomId reported with $priority priority repair."]);
                
                $pdo->commit();
                $success = "Maintenance request submitted. Room set to Maintenance status.";
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = "Request failed: " . $e->getMessage();
            }
        }
    }
    
    // 4. UPDATE Maintenance Status
    elseif ($action === 'update_maintenance') {
        $reqId = intval($_POST['request_id'] ?? 0);
        $status = sanitize($_POST['status'] ?? 'Pending');
        
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("UPDATE maintenance_requests SET status = ? WHERE id = ?");
            $stmt->execute([$status, $reqId]);
            
            // If resolved, set room status back to available
            if ($status === 'Resolved') {
                $stmt = $pdo->prepare("SELECT room_id FROM maintenance_requests WHERE id = ?");
                $stmt->execute([$reqId]);
                $roomId = $stmt->fetchColumn();
                
                $stmt = $pdo->prepare("UPDATE rooms SET status = 'available' WHERE id = ?");
                $stmt->execute([$roomId]);
            }
            
            $pdo->commit();
            $success = "Maintenance request status updated.";
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = "Update failed: " . $e->getMessage();
        }
    }
}
}

// Queries
$tab = sanitize($_GET['tab'] ?? 'housekeeping');

try {
    // 1. Fetch Housekeeping tasks
    $hkTasks = $pdo->query("
        SELECT h.*, r.room_number, r.type as room_type, s.name as staff_name 
        FROM housekeeping h
        JOIN rooms r ON h.room_id = r.id
        LEFT JOIN staff s ON h.staff_id = s.id
        ORDER BY h.cleaning_date DESC, h.status ASC
    ")->fetchAll();
    
    // 2. Fetch Maintenance requests
    $mRequests = $pdo->query("
        SELECT mr.*, r.room_number, r.type as room_type 
        FROM maintenance_requests mr
        JOIN rooms r ON mr.room_id = r.id
        ORDER BY mr.status ASC, mr.reported_date DESC
    ")->fetchAll();
    
    // 3. Fetch rooms list
    $rooms = $pdo->query("SELECT id, room_number, type FROM rooms ORDER BY room_number ASC")->fetchAll();
    
    // 4. Fetch cleaning staff list
    $cleaners = $pdo->query("
        SELECT id, name 
        FROM staff 
        WHERE department = 'Housekeeping' OR role LIKE '%housekeeper%' OR role LIKE '%clean%' 
        ORDER BY name ASC
    ")->fetchAll();
    
} catch (PDOException $e) {
    die("Database queries failure: " . $e->getMessage());
}

$pageTitle = "Stay Housekeeping & Repairs | Admin Panel";
$loadAdminCss = true;
$loadAdminJs = true;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="admin-layout">
    <?php 
    $activePage = 'housekeeping';
    require_once __DIR__ . '/../includes/sidebar.php'; 
    ?>

    <!-- Admin Content -->
    <main class="admin-content">
        <div class="admin-page-header">
            <h2>Housekeeping & Facility Care</h2>
            <div style="display: flex; gap: 10px;">
                <a href="?tab=housekeeping" class="btn <?php echo $tab === 'housekeeping' ? 'btn-gold' : 'btn-dark'; ?> btn-sm"><i class="fa-solid fa-hand-sparkles"></i> Housekeeping</a>
                <a href="?tab=maintenance" class="btn <?php echo $tab === 'maintenance' ? 'btn-gold' : 'btn-dark'; ?> btn-sm"><i class="fa-solid fa-wrench"></i> Repairs</a>
                <?php if ($tab === 'housekeeping' && in_array($userRole, ['admin', 'manager', 'receptionist'])): ?>
                    <button id="add-task-btn" class="btn btn-gold btn-sm"><i class="fa-solid fa-plus"></i> Schedule Cleaning</button>
                <?php elseif ($tab === 'maintenance' && $userRole !== 'maintenance'): ?>
                    <button id="add-mr-btn" class="btn btn-gold btn-sm"><i class="fa-solid fa-plus"></i> File Repair Request</button>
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

        <?php if ($tab === 'housekeeping'): ?>
            <!-- Housekeeping Panel -->
            <div class="admin-panel-card">
                <h3 class="admin-panel-title">Cleaning Duty Logs</h3>
                <div class="table-responsive">
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>Room</th>
                                <th>Cleaning Date</th>
                                <th>Assigned Staff</th>
                                <th>Cleaning Status</th>
                                <th>Inspection Result</th>
                                <th>Special Notes</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($hkTasks)): ?>
                                <?php foreach ($hkTasks as $task): ?>
                                    <tr>
                                        <td><strong>Room <?php echo htmlspecialchars($task['room_number']); ?></strong> (<?php echo htmlspecialchars($task['room_type']); ?>)</td>
                                        <td><?php echo formatDate($task['cleaning_date']); ?></td>
                                        <td><?php echo htmlspecialchars($task['staff_name'] ?: 'Unassigned'); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo strtolower(str_replace(' ', '', $task['status'])); ?>" style="<?php echo $task['status'] === 'In Progress' ? 'background-color: var(--info);' : ''; ?>">
                                                <?php echo htmlspecialchars($task['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?php echo strtolower($task['inspection_status']); ?>">
                                                <?php echo htmlspecialchars($task['inspection_status']); ?>
                                            </span>
                                        </td>
                                        <td><div style="font-size: 0.8rem; max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo htmlspecialchars($task['notes']); ?>"><?php echo htmlspecialchars($task['notes'] ?: 'None'); ?></div></td>
                                        <td>
                                             <?php if ($userRole !== 'maintenance'): ?>
                                                 <button class="btn btn-dark btn-sm edit-task-btn" style="padding: 5px 10px; font-size: 0.7rem;"
                                                     data-id="<?php echo $task['id']; ?>"
                                                     data-room="<?php echo htmlspecialchars($task['room_number']); ?>"
                                                     data-staff="<?php echo htmlspecialchars($task['staff_id']); ?>"
                                                     data-status="<?php echo htmlspecialchars($task['status']); ?>"
                                                     data-notes="<?php echo htmlspecialchars($task['notes']); ?>"
                                                     data-inspection="<?php echo htmlspecialchars($task['inspection_status']); ?>">
                                                     <i class="fa-solid fa-pen-to-square"></i> Manage
                                                 </button>
                                             <?php else: ?>
                                                 <span style="font-size: 0.8rem; color: var(--text-muted); font-style: italic;">N/A</span>
                                             <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; color: var(--text-muted); padding: 35px 0;">No cleaning tasks assigned.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif ($tab === 'maintenance'): ?>
            <!-- Maintenance Panel -->
            <div class="admin-panel-card">
                <h3 class="admin-panel-title">Facility Repair Logs</h3>
                <div class="table-responsive">
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>Room</th>
                                <th>Description / Issue</th>
                                <th>Priority</th>
                                <th>Date Filed</th>
                                <th>Fulfillment Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($mRequests)): ?>
                                <?php foreach ($mRequests as $req): ?>
                                    <tr>
                                        <td><strong>Room <?php echo htmlspecialchars($req['room_number']); ?></strong> (<?php echo htmlspecialchars($req['room_type']); ?>)</td>
                                        <td><?php echo htmlspecialchars($req['description']); ?></td>
                                        <td>
                                            <span style="font-weight: 700; color: <?php echo $req['priority'] === 'High' ? 'var(--danger)' : ($req['priority'] === 'Medium' ? 'var(--warning)' : 'var(--success)'); ?>">
                                                <?php echo htmlspecialchars($req['priority']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo formatDate($req['reported_date']); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo strtolower(str_replace(' ', '', $req['status'])); ?>" style="<?php echo $req['status'] === 'In Progress' ? 'background-color: var(--info);' : ''; ?>">
                                                <?php echo htmlspecialchars($req['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                             <?php if (in_array($userRole, ['admin', 'manager', 'maintenance'])): ?>
                                                 <form action="" method="POST" style="display: inline-flex; gap: 5px;">
                                                     <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                     <input type="hidden" name="hk_action" value="update_maintenance">
                                                     <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                                     
                                                     <?php if ($req['status'] === 'Pending'): ?>
                                                         <button type="submit" name="status" value="In Progress" class="btn btn-dark btn-sm" style="padding: 5px 8px; font-size: 0.65rem;"><i class="fa-solid fa-play"></i> Work</button>
                                                     <?php elseif ($req['status'] === 'In Progress'): ?>
                                                         <button type="submit" name="status" value="Resolved" class="btn btn-gold btn-sm" style="padding: 5px 8px; font-size: 0.65rem;"><i class="fa-solid fa-check"></i> Resolve</button>
                                                     <?php else: ?>
                                                         <span style="font-size: 0.8rem; color: var(--success); font-style: italic;"><i class="fa-solid fa-circle-check"></i> Fixed</span>
                                                     <?php endif; ?>
                                                 </form>
                                             <?php else: ?>
                                                 <span style="font-size: 0.8rem; color: var(--text-muted); font-style: italic;">Read-Only</span>
                                             <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 35px 0;">No active repair tickets filed.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </main>
</div>

<!-- Housekeeping Modal -->
<div id="hk-modal" class="modal-overlay">
    <div class="modal-dialog" style="max-width: 500px;">
        <div class="modal-header">
            <h3>Schedule Cleaning Task</h3>
            <button id="hk-close-btn" class="btn-close">&times;</button>
        </div>
        <form id="hk-form" action="" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="hk_action" value="add_task">
            
            <div class="modal-body">
                <div class="admin-form-grid" style="grid-template-columns: 1fr;">
                    <div class="form-group">
                        <label for="hk_room_id">Select Room *</label>
                        <select id="hk_room_id" name="room_id" class="form-control" required>
                            <option value="">-- Choose Room Number --</option>
                            <?php foreach ($rooms as $r): ?>
                                <option value="<?php echo $r['id']; ?>">Room <?php echo htmlspecialchars($r['room_number']); ?> (<?php echo htmlspecialchars($r['type']); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="cleaning_date">Scheduled Date *</label>
                        <input type="date" id="cleaning_date" name="cleaning_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="hk_notes">Special Instructions</label>
                        <textarea id="hk_notes" name="notes" class="form-control" rows="3" placeholder="e.g. Check linens, dust writing desk"></textarea>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" id="hk-cancel-btn" class="btn btn-dark btn-sm">Cancel</button>
                <button type="submit" class="btn btn-gold btn-sm">Submit Cleaning Schedule</button>
            </div>
        </form>
    </div>
</div>

<!-- Housekeeping Update Modal -->
<div id="hk-update-modal" class="modal-overlay">
    <div class="modal-dialog" style="max-width: 500px;">
        <div class="modal-header">
            <h3 id="hku-title">Manage Cleaning Task</h3>
            <button id="hku-close-btn" class="btn-close">&times;</button>
        </div>
        <form id="hku-form" action="" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="hk_action" value="update_task">
            <input type="hidden" name="task_id" id="hku-task-id" value="">
            
            <div class="modal-body">
                <div class="admin-form-grid" style="grid-template-columns: 1fr;">
                    <!-- Clean Timer Stopwatch -->
                    <div style="background: rgba(197,168,128,0.06); padding: 15px; border-radius: 8px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; border: 1px solid var(--border-gold);">
                        <div>
                            <span style="font-size: 0.75rem; color: var(--text-muted); display: block; text-transform: uppercase;">Cleaning Time Counter</span>
                            <span id="clean-stopwatch" style="font-family: monospace; font-size: 1.3rem; font-weight: 700; color: var(--accent-gold);">00:00:00</span>
                        </div>
                        <button type="button" id="toggle-timer-btn" class="btn btn-outline-gold btn-sm" onclick="toggleCleaningTimer()"><i class="fa-solid fa-play"></i> Start Timer</button>
                    </div>

                    <div class="form-group">
                        <label for="hku_staff_id">Assign Cleaner</label>
                        <select id="hku_staff_id" name="staff_id" class="form-control">
                            <option value="">-- Unassigned --</option>
                            <?php foreach ($cleaners as $c): ?>
                                <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="hku_status">Cleaning Process Status</label>
                        <select id="hku_status" name="status" class="form-control">
                            <option value="Pending">Pending</option>
                            <option value="In Progress">In Progress</option>
                            <option value="Completed">Completed</option>
                        </select>
                    </div>

                    <!-- Turnover Checklist -->
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label>Turnover Duty Checklist</label>
                        <div style="display: flex; flex-direction: column; gap: 8px; margin-top: 5px; font-size: 0.85rem; color: var(--text-muted);">
                            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; text-transform: none;"><input type="checkbox" checked> Sanitized & Dusted all surfaces</label>
                            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; text-transform: none;"><input type="checkbox" checked> Replaced all room linens & towels</label>
                            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; text-transform: none;"><input type="checkbox"> Replenished minibar & toiletries</label>
                            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; text-transform: none;"><input type="checkbox"> Swept & mopped all flooring</label>
                        </div>
                    </div>

                    <!-- Photo Turnover -->
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label>Photo Turnover Verification</label>
                        <input type="file" class="form-control" style="padding: 8px 12px;">
                        <span style="font-size: 0.75rem; color: var(--text-muted); display: block; margin-top: 5px;">Upload photo of clean room for supervisor verification check.</span>
                    </div>

                    <?php if (in_array($userRole, ['admin', 'manager', 'receptionist'])): ?>
                        <div class="form-group">
                            <label for="hku_inspection">Inspection Report Rating</label>
                            <select id="hku_inspection" name="inspection_status" class="form-control">
                                <option value="Pending">Pending Review</option>
                                <option value="Passed">Passed (Clean & Ready)</option>
                                <option value="Failed">Failed (Requires Reclean)</option>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="hku_notes">Cleaner Logs & Notes</label>
                        <textarea id="hku_notes" name="notes" class="form-control" rows="3"></textarea>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" id="hku-cancel-btn" class="btn btn-dark btn-sm">Cancel</button>
                <button type="submit" class="btn btn-gold btn-sm">Save Logs</button>
            </div>
        </form>
    </div>
</div>

<!-- Maintenance Modal -->
<div id="mr-modal" class="modal-overlay">
    <div class="modal-dialog" style="max-width: 500px;">
        <div class="modal-header">
            <h3>Report Facility Repair Ticket</h3>
            <button id="mr-close-btn" class="btn-close">&times;</button>
        </div>
        <form id="mr-form" action="" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="hk_action" value="add_maintenance">
            
            <div class="modal-body">
                <div class="admin-form-grid" style="grid-template-columns: 1fr;">
                    <div class="form-group">
                        <label for="mr_room_id">Select Damaged Stay Room *</label>
                        <select id="mr_room_id" name="room_id" class="form-control" required>
                            <option value="">-- Choose Room Number --</option>
                            <?php foreach ($rooms as $r): ?>
                                <option value="<?php echo $r['id']; ?>">Room <?php echo htmlspecialchars($r['room_number']); ?> (<?php echo htmlspecialchars($r['type']); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="mr_priority">Repair Urgency Priority</label>
                        <select id="mr_priority" name="priority" class="form-control">
                            <option value="Low">Low - Cosmetic / Accessory Repair</option>
                            <option value="Medium">Medium - Standard Appliance Repair</option>
                            <option value="High">High - Critical Facility Shutdown</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="mr_description">Description of damage *</label>
                        <textarea id="mr_description" name="description" class="form-control" rows="4" placeholder="e.g. Toilet is overflowing, or AC units emit burning smell." required></textarea>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" id="mr-cancel-btn" class="btn btn-dark btn-sm">Cancel</button>
                <button type="submit" class="btn btn-gold btn-sm">Submit Repair Ticket</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Schedules Modals
    const addTaskBtn = document.getElementById('add-task-btn');
    const hkModal = document.getElementById('hk-modal');
    const hkClose = document.getElementById('hk-close-btn');
    const hkCancel = document.getElementById('hk-cancel-btn');

    if (addTaskBtn) {
        addTaskBtn.addEventListener('click', () => hkModal.classList.add('active'));
    }
    if (hkClose) hkClose.addEventListener('click', () => hkModal.classList.remove('active'));
    if (hkCancel) hkCancel.addEventListener('click', () => hkModal.classList.remove('active'));

    // Manage/Update Schedules
    const hkUpdateModal = document.getElementById('hk-update-modal');
    const hkuClose = document.getElementById('hku-close-btn');
    const hkuCancel = document.getElementById('hku-cancel-btn');
    
    const hkuTaskId = document.getElementById('hku-task-id');
    const hkuStaff = document.getElementById('hku_staff_id');
    const hkuStatus = document.getElementById('hku_status');
    const hkuNotes = document.getElementById('hku_notes');
    const hkuInspection = document.getElementById('hku_inspection');
    const hkuTitle = document.getElementById('hku-title');

    document.querySelectorAll('.edit-task-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const room = this.dataset.room;
            const staff = this.dataset.staff;
            const status = this.dataset.status;
            const notes = this.dataset.notes;
            const inspection = this.dataset.inspection;

            hkuTitle.innerText = "Manage Room " + room + " Clean";
            hkuTaskId.value = id;
            hkuStaff.value = staff || "";
            hkuStatus.value = status;
            hkuNotes.value = notes;
            if (hkuInspection) hkuInspection.value = inspection;

            hkUpdateModal.classList.add('active');
        });
    });

    // Cleaning Stopwatch Timer
    let stopwatchInterval = null;
    let elapsedSeconds = 0;
    
    window.toggleCleaningTimer = function() {
        const toggleBtn = document.getElementById('toggle-timer-btn');
        const stopwatchLabel = document.getElementById('clean-stopwatch');
        
        if (stopwatchInterval) {
            // Stop stopwatch
            clearInterval(stopwatchInterval);
            stopwatchInterval = null;
            toggleBtn.innerHTML = '<i class="fa-solid fa-play"></i> Start Timer';
            toggleBtn.className = 'btn btn-outline-gold btn-sm';
        } else {
            // Start stopwatch
            toggleBtn.innerHTML = '<i class="fa-solid fa-pause"></i> Pause Timer';
            toggleBtn.className = 'btn btn-gold btn-sm';
            
            stopwatchInterval = setInterval(() => {
                elapsedSeconds++;
                const hrs = String(Math.floor(elapsedSeconds / 3600)).padStart(2, '0');
                const mins = String(Math.floor((elapsedSeconds % 3600) / 60)).padStart(2, '0');
                const secs = String(elapsedSeconds % 60).padStart(2, '0');
                stopwatchLabel.innerText = `${hrs}:${mins}:${secs}`;
            }, 1000);
        }
    };
    
    const originalHkuClose = () => {
        if (stopwatchInterval) {
            clearInterval(stopwatchInterval);
            stopwatchInterval = null;
        }
        elapsedSeconds = 0;
        document.getElementById('clean-stopwatch').innerText = '00:00:00';
        const toggleBtn = document.getElementById('toggle-timer-btn');
        if (toggleBtn) {
            toggleBtn.innerHTML = '<i class="fa-solid fa-play"></i> Start Timer';
            toggleBtn.className = 'btn btn-outline-gold btn-sm';
        }
        hkUpdateModal.classList.remove('active');
    };

    if (hkuClose) hkuClose.addEventListener('click', originalHkuClose);
    if (hkuCancel) hkuCancel.addEventListener('click', originalHkuClose);

    // Maintenance Modals
    const addMrBtn = document.getElementById('add-mr-btn');
    const mrModal = document.getElementById('mr-modal');
    const mrClose = document.getElementById('mr-close-btn');
    const mrCancel = document.getElementById('mr-cancel-btn');

    if (addMrBtn) {
        addMrBtn.addEventListener('click', () => mrModal.classList.add('active'));
    }
    if (mrClose) mrClose.addEventListener('click', () => mrModal.classList.remove('active'));
    if (mrCancel) mrCancel.addEventListener('click', () => mrModal.classList.remove('active'));
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
