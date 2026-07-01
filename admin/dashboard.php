<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Allow any staff member (admin, manager, receptionist, housekeeper, accountant, maintenance)
requireRole(['admin', 'manager', 'receptionist', 'housekeeper', 'accountant', 'maintenance']);

$userRole = $_SESSION['user_role'] ?? '';

// Handle POST requests (AJAX actions)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'CSRF token validation failed. Please refresh the page.']);
        exit();
    }

    // Handle mark notifications as read
    if (isset($_POST['action']) && $_POST['action'] === 'mark_read') {
        try {
            $pdo->exec("UPDATE notifications SET is_read = TRUE");
            echo json_encode(['status' => 'success']);
            exit();
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
            exit();
        }
    }

    // Handle Clock-In and Clock-Out AJAX actions
    if (isset($_POST['action']) && in_array($_POST['action'], ['clock_in', 'clock_out'])) {
        header('Content-Type: application/json');
    
    // Find staff id
    $staffId = null;
    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT s.id FROM staff s JOIN users u ON s.email = u.email WHERE u.id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $staffId = $stmt->fetchColumn();
    }
    
    if (!$staffId) {
        echo json_encode(['status' => 'error', 'message' => 'No linked staff profile found for attendance logging.']);
        exit();
    }
    
    $today = date('Y-m-d');
    $time = date('H:i:s');
    
    try {
        if ($_POST['action'] === 'clock_in') {
            // Check if record exists for today
            $stmt = $pdo->prepare("SELECT id, clock_in FROM attendance WHERE staff_id = ? AND date = ?");
            $stmt->execute([$staffId, $today]);
            $record = $stmt->fetch();
            
            if ($record) {
                if ($record['clock_in'] !== null) {
                    echo json_encode(['status' => 'error', 'message' => 'You are already clocked in today at ' . $record['clock_in']]);
                    exit();
                }
                $stmt = $pdo->prepare("UPDATE attendance SET status = 'Present', clock_in = ? WHERE id = ?");
                $stmt->execute([$time, $record['id']]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO attendance (staff_id, date, status, clock_in) VALUES (?, ?, 'Present', ?)");
                $stmt->execute([$staffId, $today, $time]);
            }
            
            logActivity($pdo, 'Staff Clock-In', "Staff member ID $staffId clocked in at $time.");
            echo json_encode(['status' => 'success', 'message' => 'Successfully clocked in at ' . date('h:i A', strtotime($time)), 'time' => date('h:i A', strtotime($time))]);
            exit();
            
        } elseif ($_POST['action'] === 'clock_out') {
            // Check if record exists for today
            $stmt = $pdo->prepare("SELECT id, clock_in, clock_out FROM attendance WHERE staff_id = ? AND date = ?");
            $stmt->execute([$staffId, $today]);
            $record = $stmt->fetch();
            
            if (!$record || $record['clock_in'] === null) {
                echo json_encode(['status' => 'error', 'message' => 'You must clock in first before clocking out.']);
                exit();
            }
            if ($record['clock_out'] !== null) {
                echo json_encode(['status' => 'error', 'message' => 'You have already clocked out today at ' . $record['clock_out']]);
                exit();
            }
            
            $stmt = $pdo->prepare("UPDATE attendance SET clock_out = ? WHERE id = ?");
            $stmt->execute([$time, $record['id']]);
            
            logActivity($pdo, 'Staff Clock-Out', "Staff member ID $staffId clocked out at $time.");
            echo json_encode(['status' => 'success', 'message' => 'Successfully clocked out at ' . date('h:i A', strtotime($time)), 'time' => date('h:i A', strtotime($time))]);
            exit();
        }
    } catch (PDOException $e) {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
        exit();
    }
}
}

try {
    // 1. Core KPIs
    // Total rooms count
    $totalRooms = $pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn() ?: 0;
    // Room status breakdowns
    $availRooms = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'available'")->fetchColumn() ?: 0;
    $occupiedRooms = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'occupied'")->fetchColumn() ?: 0;
    $reservedRooms = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'reserved'")->fetchColumn() ?: 0;
    $maintenanceRooms = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'maintenance'")->fetchColumn() ?: 0;

    // Total guests (customers)
    $totalGuests = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn() ?: 0;
    // Total bookings count
    $totalBookings = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn() ?: 0;
    
    // Today's Check-ins & Check-outs
    $todayDate = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE check_in_date = ? AND status != 'cancelled'");
    $stmt->execute([$todayDate]);
    $todayCheckIns = $stmt->fetchColumn() ?: 0;

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE check_out_date = ? AND status != 'cancelled'");
    $stmt->execute([$todayDate]);
    $todayCheckOuts = $stmt->fetchColumn() ?: 0;

    // Revenue completed
    $totalRevenue = $pdo->query("SELECT SUM(amount) FROM payments WHERE payment_status = 'completed'")->fetchColumn() ?: 0.00;

    // Occupancy Rate
    $occupancyRate = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100, 1) : 0;

    // 2. Fetch Notifications for topbar
    $notifications = $pdo->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 5")->fetchAll();
    $unreadCount = $pdo->query("SELECT COUNT(*) FROM notifications WHERE is_read = FALSE")->fetchColumn() ?: 0;

    // 3. Compile Monthly Revenue (last 6 months) for Chart.js
    $monthlyLabels = [];
    $monthlyValues = [];
    for ($i = 5; $i >= 0; $i--) {
        $mStart = date('Y-m-01 00:00:00', strtotime("-$i months"));
        $mEnd = date('Y-m-t 23:59:59', strtotime("-$i months"));
        $label = date('M Y', strtotime("-$i months"));
        
        $stmt = $pdo->prepare("SELECT SUM(amount) FROM payments WHERE payment_status = 'completed' AND created_at BETWEEN ? AND ?");
        $stmt->execute([$mStart, $mEnd]);
        $rev = $stmt->fetchColumn() ?: 0;
        
        $monthlyLabels[] = $label;
        $monthlyValues[] = floatval($rev);
    }

    // 4. Compile Weekly Booking Trends (last 7 days)
    $weeklyLabels = [];
    $weeklyValues = [];
    for ($i = 6; $i >= 0; $i--) {
        $dVal = date('Y-m-d', strtotime("-$i days"));
        $label = date('D d', strtotime("-$i days"));
        
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE DATE(created_at) = ?");
        $stmt->execute([$dVal]);
        $cnt = $stmt->fetchColumn() ?: 0;
        
        $weeklyLabels[] = $label;
        $weeklyValues[] = intval($cnt);
    }

    // 5. Booking Platforms distribution
    $platformDirect = $pdo->query("SELECT COUNT(*) FROM payments WHERE payment_method IN ('Credit Card', 'Cash')")->fetchColumn() ?: 0;
    $platformOnline = $pdo->query("SELECT COUNT(*) FROM payments WHERE payment_method = 'PayPal'")->fetchColumn() ?: 0;
    $totalPlatforms = $platformDirect + $platformOnline;
    $directPct = $totalPlatforms > 0 ? round(($platformDirect / $totalPlatforms) * 100) : 60;
    $onlinePct = 100 - $directPct;

    // 6. Housekeeping list preview
    $hkPreview = $pdo->query("
        SELECT h.*, r.room_number, s.name as staff_name 
        FROM housekeeping h
        JOIN rooms r ON h.room_id = r.id
        LEFT JOIN staff s ON h.staff_id = s.id
        ORDER BY h.cleaning_date DESC LIMIT 3
    ")->fetchAll();

    // 7. Maintenance preview for unresolved requests
    $maintenancePreview = $pdo->query("
        SELECT mr.*, r.room_number 
        FROM maintenance_requests mr
        JOIN rooms r ON mr.room_id = r.id
        WHERE mr.status IN ('Pending', 'In Progress')
        ORDER BY mr.reported_date DESC LIMIT 5
    ")->fetchAll();

    // Find matching staff record for logged-in user to log attendance
    $currentUserStaffId = null;
    $todayAttendance = null;
    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT s.id, s.name, s.shift_schedule FROM staff s JOIN users u ON s.email = u.email WHERE u.id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $staffDetails = $stmt->fetch();
        if ($staffDetails) {
            $currentUserStaffId = $staffDetails['id'];
            // Fetch today's attendance for this staff
            $stmt = $pdo->prepare("SELECT clock_in, clock_out FROM attendance WHERE staff_id = ? AND date = ?");
            $stmt->execute([$currentUserStaffId, date('Y-m-d')]);
            $todayAttendance = $stmt->fetch();
        }
    }

} catch (PDOException $e) {
    die("Queries failure: " . $e->getMessage());
}

$pageTitle = "Lodgify stay administration | Dashboard";
$loadAdminCss = true;
$loadAdminJs = true;
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Load Chart.js from CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="admin-layout">
    <!-- Sidebar Navigation -->
    <?php 
    $activePage = 'dashboard';
    require_once __DIR__ . '/../includes/sidebar.php'; 
    ?>

    <!-- Content Area -->
    <main class="admin-content">
        
        <!-- Topbar search and profile -->
        <div class="lodgify-topbar">
            <!-- Search bar -->
            <div class="lodgify-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" placeholder="Search room, guest, book, etc">
            </div>

            <!-- Profile actions -->
            <div class="lodgify-user-actions" style="position: relative;">
                <!-- Notification Bell -->
                <div class="lodgify-action-btn" id="notification-bell-btn">
                    <i class="fa-regular fa-bell"></i>
                    <?php if ($unreadCount > 0): ?>
                        <span class="btn-dot"></span>
                    <?php endif; ?>
                </div>

                <!-- Notifications Dropdown Box -->
                <div id="notifications-dropdown-menu" style="display: none; position: absolute; top: 50px; right: 80px; width: 320px; background-color: var(--bg-secondary); border: 1px solid var(--border-light); border-radius: var(--border-radius-md); box-shadow: var(--shadow-premium); z-index: 999; padding: 15px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-light); padding-bottom: 8px; margin-bottom: 10px;">
                        <h4 style="font-size: 0.9rem; font-weight: 700; color: var(--accent-gold);"><i class="fa-solid fa-bell"></i> Notifications (<?php echo $unreadCount; ?>)</h4>
                        <?php if ($unreadCount > 0): ?>
                            <button onclick="markAllNotificationsRead();" style="border: none; background: none; font-size: 0.75rem; color: var(--accent-gold); font-weight: bold; cursor: pointer; text-decoration: underline;">Clear All</button>
                        <?php endif; ?>
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 10px; max-height: 250px; overflow-y: auto;">
                        <?php if (!empty($notifications)): ?>
                            <?php foreach ($notifications as $n): ?>
                                <div style="font-size: 0.8rem; border-left: 3px solid <?php echo $n['is_read'] ? '#cbd5e1' : 'var(--accent-gold)'; ?>; padding-left: 8px;">
                                    <p style="color: var(--text-primary); margin-bottom: 2px; <?php echo !$n['is_read'] ? 'font-weight: 600;' : ''; ?>"><?php echo htmlspecialchars($n['message']); ?></p>
                                    <span style="font-size: 0.65rem; color: var(--text-muted);"><?php echo formatDate($n['created_at'], 'd M, H:i'); ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="text-align: center; color: var(--text-muted); font-size: 0.8rem; padding: 15px 0;">No notifications logged.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="lodgify-profile">
                    <div style="width: 32px; height: 32px; border-radius: 50%; background: var(--gradient-blue); color: white; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 0.9rem; text-transform: uppercase;">
                        <?php echo substr($_SESSION['user_name'] ?? 'S', 0, 1); ?>
                    </div>
                    <div class="lodgify-profile-info">
                        <h4><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Staff Member'); ?></h4>
                        <span style="text-transform: capitalize;"><?php echo htmlspecialchars($userRole); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section Header -->
        <div class="admin-page-header">
            <div>
                <h2>Overview Dashboard</h2>
                <p style="font-size: 0.85rem; color: var(--text-muted);">Stay administration system monitoring console.</p>
            </div>
            <span style="font-size: 0.85rem; font-weight: 700; color: var(--text-muted); background: white; border: 1px solid var(--border-light); padding: 8px 15px; border-radius: 20px;">
                <i class="fa-regular fa-calendar-days"></i> Local Date: <?php echo date('d M Y'); ?>
            </span>
        </div>

        <!-- 4 Metrics row -->
        <div class="kpi-grid">
            <!-- Room availability occupancy percentage -->
            <?php if (in_array($userRole, ['admin', 'manager', 'receptionist', 'accountant'])): ?>
            <div class="kpi-card lodgify-mint">
                <div class="kpi-header">
                    <span>Stay Occupancy Rate</span>
                    <i class="fa-solid fa-bed"></i>
                </div>
                <div class="kpi-val"><?php echo $occupancyRate; ?>%</div>
                <div class="kpi-footer up">
                    <span style="color: var(--text-muted); font-weight: normal;"><?php echo $occupiedRooms; ?> of <?php echo $totalRooms; ?> stay units active</span>
                </div>
            </div>
            <?php endif; ?>

            <!-- Check-In count today -->
            <?php if (in_array($userRole, ['admin', 'manager', 'receptionist'])): ?>
            <div class="kpi-card">
                <div class="kpi-header">
                    <span>Today's Check-Ins</span>
                    <i class="fa-solid fa-arrow-right-to-bracket" style="transform: rotate(90deg); color: var(--success);"></i>
                </div>
                <div class="kpi-val"><?php echo $todayCheckIns; ?></div>
                <div class="kpi-footer">
                    <span style="color: var(--text-muted); font-weight: normal;">Stays starting today</span>
                </div>
            </div>
            <?php endif; ?>

            <!-- Check-Out count today -->
            <?php if (in_array($userRole, ['admin', 'manager', 'receptionist'])): ?>
            <div class="kpi-card">
                <div class="kpi-header">
                    <span>Today's Check-Outs</span>
                    <i class="fa-solid fa-arrow-right-from-bracket" style="transform: rotate(90deg); color: var(--danger);"></i>
                </div>
                <div class="kpi-val"><?php echo $todayCheckOuts; ?></div>
                <div class="kpi-footer">
                    <span style="color: var(--text-muted); font-weight: normal;">Stays checking out today</span>
                </div>
            </div>
            <?php endif; ?>

            <!-- Total Revenue -->
            <?php if (in_array($userRole, ['admin', 'manager', 'accountant'])): ?>
            <div class="kpi-card">
                <div class="kpi-header">
                    <span>Total Revenue</span>
                    <i class="fa-solid fa-wallet" style="color: var(--accent-gold);"></i>
                </div>
                <div class="kpi-val"><?php echo CURRENCY . number_format($totalRevenue, 2); ?></div>
                <div class="kpi-footer up">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>Completed invoices</span>
                </div>
            </div>
            <?php endif; ?>

            <!-- Housekeeper cleaning tasks KPI -->
            <?php if ($userRole === 'housekeeper'): 
                // Count assigned housekeeping tasks for this housekeeper that are pending or in progress
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM housekeeping WHERE staff_id = ? AND status != 'Completed'");
                $stmt->execute([$currentUserStaffId]);
                $cleaningTasksCount = $stmt->fetchColumn() ?: 0;
            ?>
            <div class="kpi-card lodgify-mint" style="flex: 1 1 100%;">
                <div class="kpi-header">
                    <span>Your Cleaning Tasks</span>
                    <i class="fa-solid fa-broom"></i>
                </div>
                <div class="kpi-val"><?php echo $cleaningTasksCount; ?></div>
                <div class="kpi-footer">
                    <span style="color: var(--text-muted); font-weight: normal;">Assigned pending room turn-overs</span>
                </div>
            </div>
            <?php endif; ?>

            <!-- Maintenance requests KPI -->
            <?php if ($userRole === 'maintenance'): 
                $unresolvedCount = count($maintenancePreview);
            ?>
            <div class="kpi-card lodgify-mint" style="flex: 1 1 100%;">
                <div class="kpi-header">
                    <span>Unresolved Repair Jobs</span>
                    <i class="fa-solid fa-wrench"></i>
                </div>
                <div class="kpi-val"><?php echo $unresolvedCount; ?></div>
                <div class="kpi-footer">
                    <span style="color: var(--text-muted); font-weight: normal;">Pending or In Progress maintenance tickets</span>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Dashboard Columns -->
        <div class="lodgify-main-grid">
            
            <!-- Left Column: Availability, Revenue, Reservations, Platforms -->
            <div class="lodgify-left-col">
                
                <!-- Availability & Revenue charts -->
                <div class="lodgify-row-2col">
                    <!-- Room Availability progress -->
                    <?php if (in_array($userRole, ['admin', 'manager', 'receptionist', 'housekeeper', 'maintenance'])): ?>
                    <div class="admin-panel-card" style="display: flex; flex-direction: column; justify-content: space-between;">
                        <div class="card-header-flex" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                            <h3>Room Availability</h3>
                            <span style="font-size: 0.75rem; font-weight: bold; color: var(--primary-blue);">Stay units (<?php echo $totalRooms; ?>)</span>
                        </div>
                        
                        <div class="room-avail-bar" style="height: 20px; border-radius: 6px;">
                            <div class="avail-segment occupied" style="width: <?php echo ($occupiedRooms/max(1, $totalRooms))*100; ?>%;" title="Occupied: <?php echo $occupiedRooms; ?>"></div>
                            <div class="avail-segment reserved" style="width: <?php echo ($reservedRooms/max(1, $totalRooms))*100; ?>%;" title="Reserved: <?php echo $reservedRooms; ?>"></div>
                            <div class="avail-segment available" style="width: <?php echo ($availRooms/max(1, $totalRooms))*100; ?>%; background-color: var(--success);" title="Available: <?php echo $availRooms; ?>"></div>
                            <div class="avail-segment not-ready" style="width: <?php echo ($maintenanceRooms/max(1, $totalRooms))*100; ?>%;" title="Maintenance: <?php echo $maintenanceRooms; ?>"></div>
                        </div>

                        <div class="avail-stats" style="margin-top: 15px;">
                            <div class="avail-stat-item occupied">
                                <span>Occupied</span>
                                <strong><?php echo $occupiedRooms; ?></strong>
                            </div>
                            <div class="avail-stat-item reserved" style="border-left-color: var(--accent-gold);">
                                <span>Reserved</span>
                                <strong><?php echo $reservedRooms; ?></strong>
                            </div>
                            <div class="avail-stat-item available" style="border-left-color: var(--success);">
                                <span>Available</span>
                                <strong><?php echo $availRooms; ?></strong>
                            </div>
                            <div class="avail-stat-item not-ready">
                                <span>Maintenance</span>
                                <strong><?php echo $maintenanceRooms; ?></strong>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Revenue Line Chart -->
                    <?php if (in_array($userRole, ['admin', 'manager', 'accountant'])): ?>
                    <div class="admin-panel-card">
                        <div class="card-header-flex" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <h3>Monthly Revenue</h3>
                            <span style="font-size: 0.75rem; font-weight: bold; color: var(--success);">Last 6 Months</span>
                        </div>

                        <!-- Chart Canvas -->
                        <div style="position: relative; height: 160px; width: 100%;">
                            <canvas id="revenueChart"></canvas>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Reservations weekly & Platform platform charts -->
                <?php if (in_array($userRole, ['admin', 'manager', 'receptionist', 'accountant'])): ?>
                <div class="lodgify-row-2col">
                    <!-- Weekly Booking Trends bar chart -->
                    <div class="admin-panel-card">
                        <div class="card-header-flex" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <h3>Weekly Booking Trends</h3>
                            <span style="font-size: 0.75rem; color: var(--text-muted);">Active Bookings</span>
                        </div>

                        <!-- Chart Canvas -->
                        <div style="position: relative; height: 160px; width: 100%;">
                            <canvas id="bookingsChart"></canvas>
                        </div>
                    </div>

                    <!-- Platform donut chart -->
                    <?php if (in_array($userRole, ['admin', 'manager', 'accountant'])): ?>
                    <div class="admin-panel-card">
                        <div class="card-header-flex" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <h3>Reservations by Channel</h3>
                            <i class="fa-solid fa-ellipsis card-action-menu"></i>
                        </div>

                        <div class="donut-chart-flex" style="margin-top: 10px;">
                            <div style="width: 110px; height: 110px;">
                                <canvas id="channelChart"></canvas>
                            </div>

                            <div class="donut-legend">
                                <div class="donut-legend-item">
                                    <span class="donut-legend-dot direct"></span>
                                    <span><strong><?php echo $directPct; ?>%</strong> Direct / Desk</span>
                                </div>
                                <div class="donut-legend-item">
                                    <span class="donut-legend-dot agoda"></span>
                                    <span><strong><?php echo $onlinePct; ?>%</strong> PayPal Online</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

            </div>

            <!-- Right Column: Cleanings preview & Guest metrics summaries -->
            <div class="lodgify-right-col">
                <!-- Shift Attendance Tracker Card -->
                <?php if ($currentUserStaffId): ?>
                <div class="admin-panel-card" style="background: var(--gradient-blue); color: white; border: none; padding: 20px;">
                    <h3 style="color: white; margin-bottom: 5px; font-size: 1rem;"><i class="fa-solid fa-clock-rotate-left"></i> Shift Tracker</h3>
                    <p style="font-size: 0.75rem; color: rgba(255,255,255,0.7); margin-bottom: 15px;">Shift: <?php echo htmlspecialchars($staffDetails['shift_schedule'] ?: 'Flexible'); ?></p>
                    
                    <div id="attendance-status-display" style="margin-bottom: 20px; text-align: center; background: rgba(255,255,255,0.1); padding: 12px; border-radius: 8px;">
                        <div id="live-time" style="font-size: 1.4rem; font-weight: 700; letter-spacing: 1px;">00:00:00 AM</div>
                        <div style="font-size: 0.7rem; color: rgba(255,255,255,0.8); margin-top: 5px;" id="attendance-timestamps">
                            <?php if (!$todayAttendance): ?>
                                Status: <strong style="color: #f59e0b;">Not Shifted</strong>
                            <?php elseif ($todayAttendance['clock_in'] && !$todayAttendance['clock_out']): ?>
                                Clocked In: <strong><?php echo date('h:i A', strtotime($todayAttendance['clock_in'])); ?></strong>
                            <?php else: ?>
                                Shift Ended. Out: <strong><?php echo date('h:i A', strtotime($todayAttendance['clock_out'])); ?></strong>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 10px;">
                        <button id="clock-in-btn" class="btn btn-gold btn-sm" style="flex-grow: 1; height: 36px; display: flex; align-items: center; justify-content: center; gap: 5px;" <?php echo ($todayAttendance && $todayAttendance['clock_in']) ? 'disabled style="opacity: 0.5; cursor: not-allowed;"' : ''; ?>><i class="fa-solid fa-right-to-bracket"></i> Clock In</button>
                        <button id="clock-out-btn" class="btn btn-dark btn-sm" style="flex-grow: 1; height: 36px; display: flex; align-items: center; justify-content: center; gap: 5px; background: rgba(5, 22, 17, 0.6); border-color: rgba(255,255,255,0.15);" <?php echo (!$todayAttendance || !$todayAttendance['clock_in'] || $todayAttendance['clock_out']) ? 'disabled style="opacity: 0.5; cursor: not-allowed;"' : ''; ?>><i class="fa-solid fa-right-from-bracket"></i> Clock Out</button>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Housekeeping Preview -->
                <?php if (in_array($userRole, ['admin', 'manager', 'receptionist', 'housekeeper'])): ?>
                <div class="admin-panel-card">
                    <div class="card-header-flex" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                        <h3>Housekeeping Roster</h3>
                        <a href="housekeeping.php" style="font-size: 0.75rem; font-weight: bold; color: var(--accent-gold);">View All</a>
                    </div>

                    <div class="task-list" style="display: flex; flex-direction: column; gap: 10px;">
                        <?php if (!empty($hkPreview)): ?>
                            <?php foreach ($hkPreview as $task): 
                                $bgClass = 'yellow-task';
                                if ($task['status'] === 'Completed') $bgClass = 'blue-task';
                            ?>
                                <div class="task-item <?php echo $bgClass; ?>" style="padding: 10px 14px;">
                                    <div class="task-details">
                                        <span class="task-date">Clean Date: <?php echo formatDate($task['cleaning_date']); ?></span>
                                        <span class="task-title" style="font-size: 0.8rem;">Room <?php echo htmlspecialchars($task['room_number']); ?> - Status: <strong><?php echo htmlspecialchars($task['status']); ?></strong></span>
                                        <span style="font-size: 0.75rem; color: var(--text-muted); display: block;">Assigned: <?php echo htmlspecialchars($task['staff_name'] ?: 'Unassigned'); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="text-align: center; color: var(--text-muted); font-size: 0.8rem;">No cleaning schedules assigned today.</p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Maintenance Preview for Unresolved Repair Requests -->
                <?php if (in_array($userRole, ['admin', 'manager', 'maintenance'])): ?>
                <div class="admin-panel-card">
                    <div class="card-header-flex" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                        <h3>Active Repair Requests</h3>
                        <a href="housekeeping.php?tab=maintenance" style="font-size: 0.75rem; font-weight: bold; color: var(--accent-gold);">View All</a>
                    </div>

                    <div class="task-list" style="display: flex; flex-direction: column; gap: 10px;">
                        <?php if (!empty($maintenancePreview)): ?>
                            <?php foreach ($maintenancePreview as $req): 
                                $bgClass = 'yellow-task';
                                if ($req['status'] === 'In Progress') $bgClass = 'blue-task';
                                $priorityColor = '#ef4444';
                                if ($req['priority'] === 'Medium') $priorityColor = '#f59e0b';
                                elseif ($req['priority'] === 'Low') $priorityColor = '#10b981';
                            ?>
                                <div class="task-item <?php echo $bgClass; ?>" style="padding: 10px 14px;">
                                    <div class="task-details">
                                        <span class="task-date" style="color: <?php echo $priorityColor; ?>; font-weight: bold;">Priority: <?php echo htmlspecialchars($req['priority']); ?></span>
                                        <span class="task-title" style="font-size: 0.8rem;">Room <?php echo htmlspecialchars($req['room_number']); ?> - Status: <strong><?php echo htmlspecialchars($req['status']); ?></strong></span>
                                        <span style="font-size: 0.75rem; color: var(--text-dark); display: block; margin-top: 3px;"><?php echo htmlspecialchars($req['description']); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="text-align: center; color: var(--text-muted); font-size: 0.8rem;">No active repair requests logged.</p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Fast Info Summary panel -->
                <?php if (in_array($userRole, ['admin', 'manager', 'receptionist', 'accountant'])): ?>
                <div class="admin-panel-card">
                    <h3 class="admin-panel-title">Resort Core Summary</h3>
                    <div style="display: flex; flex-direction: column; gap: 12px; font-size: 0.85rem; margin-top: 15px;">
                        <div style="display: flex; justify-content: space-between; padding-bottom: 8px; border-bottom: 1px solid var(--border-light);">
                            <span>Total Guest profiles:</span>
                            <strong><?php echo $totalGuests; ?> profile listings</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding-bottom: 8px; border-bottom: 1px solid var(--border-light);">
                            <span>Total Reservations logs:</span>
                            <strong><?php echo $totalBookings; ?> stay files</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding-bottom: 8px; border-bottom: 1px solid var(--border-light);">
                            <span>Stay units under maintenance:</span>
                            <strong style="color: var(--danger);"><?php echo $maintenanceRooms; ?> stay units</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span>Stay units ready & vacant:</span>
                            <strong style="color: var(--success);"><?php echo $availRooms; ?> stay units</strong>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

        </div>

    </main>
</div>

<!-- Page script configurations for Chart.js integrations -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Notification dropdown toggles
    const bellBtn = document.getElementById('notification-bell-btn');
    const dropdown = document.getElementById('notifications-dropdown-menu');
    
    if (bellBtn && dropdown) {
        bellBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            if (dropdown.style.display === 'none') {
                dropdown.style.display = 'block';
            } else {
                dropdown.style.display = 'none';
            }
        });
        
        document.addEventListener('click', function() {
            dropdown.style.display = 'none';
        });
        
        dropdown.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    }

    // 2. Interactive Charts implementation
    // A. Revenue line chart
    const canvasRevenue = document.getElementById('revenueChart');
    if (canvasRevenue) {
        const ctxRevenue = canvasRevenue.getContext('2d');
        new Chart(ctxRevenue, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($monthlyLabels); ?>,
                datasets: [{
                    label: 'Monthly Revenue ($)',
                    data: <?php echo json_encode($monthlyValues); ?>,
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    fill: true,
                    tension: 0.4,
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { grid: { color: '#f1f5f9' }, ticks: { font: { family: 'Outfit' } } },
                    x: { grid: { display: false }, ticks: { font: { family: 'Outfit' } } }
                }
            }
        });
    }

    // B. Weekly booking trends bar chart
    const canvasBookings = document.getElementById('bookingsChart');
    if (canvasBookings) {
        const ctxBookings = canvasBookings.getContext('2d');
        new Chart(ctxBookings, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($weeklyLabels); ?>,
                datasets: [{
                    label: 'Reservations Count',
                    data: <?php echo json_encode($weeklyValues); ?>,
                    backgroundColor: '#1e3a8a',
                    borderRadius: 4,
                    barThickness: 12
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { grid: { color: '#f1f5f9' }, ticks: { stepSize: 1, font: { family: 'Outfit' } } },
                    x: { grid: { display: false }, ticks: { font: { family: 'Outfit' } } }
                }
            }
        });
    }

    // C. Channel distribution donut chart
    const canvasChannel = document.getElementById('channelChart');
    if (canvasChannel) {
        const ctxChannel = canvasChannel.getContext('2d');
        new Chart(ctxChannel, {
            type: 'doughnut',
            data: {
                labels: ['Direct', 'Online'],
                datasets: [{
                    data: [<?php echo $platformDirect; ?>, <?php echo $platformOnline; ?>],
                    backgroundColor: ['#1e3a8a', '#f59e0b'],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } }
            }
        });
    }

    // 3. Live Time Clock and Shift Attendance AJAX
    const liveTimeDiv = document.getElementById('live-time');
    if (liveTimeDiv) {
        function updateLiveTime() {
            const now = new Date();
            let hours = now.getHours();
            let minutes = now.getMinutes();
            let seconds = now.getSeconds();
            const ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12;
            hours = hours ? hours : 12; // the hour '0' should be '12'
            minutes = minutes < 10 ? '0'+minutes : minutes;
            seconds = seconds < 10 ? '0'+seconds : seconds;
            liveTimeDiv.innerText = hours + ':' + minutes + ':' + seconds + ' ' + ampm;
        }
        updateLiveTime();
        setInterval(updateLiveTime, 1000);
    }

    const clockInBtn = document.getElementById('clock-in-btn');
    const clockOutBtn = document.getElementById('clock-out-btn');

    if (clockInBtn) {
        clockInBtn.addEventListener('click', function() {
            submitAttendance('clock_in');
        });
    }

    if (clockOutBtn) {
        clockOutBtn.addEventListener('click', function() {
            submitAttendance('clock_out');
        });
    }

    function submitAttendance(action) {
        const formData = new FormData();
        formData.append('action', action);
        formData.append('csrf_token', window.CSRF_TOKEN || '');

        fetch('dashboard.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                alert(data.message);
                location.reload();
            } else {
                alert('Error: ' + data.message);
            }
        })
        .catch(err => {
            console.error(err);
            alert('Failed to log attendance.');
        });
    }
});

function markAllNotificationsRead() {
    fetch('dashboard.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=mark_read&csrf_token=' + encodeURIComponent(window.CSRF_TOKEN || '')
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            const dot = document.querySelector('.btn-dot');
            if (dot) dot.remove();
            location.reload();
        }
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
