<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Authorized roles: admin, manager, accountant
requireRole(['admin', 'manager', 'accountant']);

$userRole = $_SESSION['user_role'] ?? '';

// Report dates (defaults: start of current month to today)
$startDate = sanitize($_GET['start_date'] ?? date('Y-m-01'));
$endDate = sanitize($_GET['end_date'] ?? date('Y-m-d'));

try {
    // 1. Net Earnings (within date range)
    $stmt = $pdo->prepare("SELECT SUM(amount) FROM payments WHERE payment_status = 'completed' AND created_at BETWEEN ? AND ?");
    $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
    $totalEarnings = $stmt->fetchColumn() ?: 0.00;

    // 2. Pending Receivables
    $stmt = $pdo->prepare("SELECT SUM(amount) FROM payments WHERE payment_status = 'pending' AND created_at BETWEEN ? AND ?");
    $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
    $pendingEarnings = $stmt->fetchColumn() ?: 0.00;

    // 3. Count of bookings by status
    $stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM bookings WHERE created_at BETWEEN ? AND ? GROUP BY status");
    $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
    $bookingsStatus = ['confirmed' => 0, 'pending' => 0, 'cancelled' => 0, 'checked_in' => 0, 'checked_out' => 0];
    while ($row = $stmt->fetch()) {
        $bookingsStatus[$row['status']] = $row['count'];
    }
    
    $totalBookingsCount = array_sum($bookingsStatus);

    // 4. Booking Count by Room Category
    $stmt = $pdo->prepare("
        SELECT r.type, COUNT(b.id) as count, SUM(b.total_price) as revenue
        FROM bookings b
        JOIN rooms r ON b.room_id = r.id
        WHERE b.status IN ('confirmed', 'checked_in', 'checked_out') AND b.created_at BETWEEN ? AND ?
        GROUP BY r.type
    ");
    $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
    $categoryData = [];
    $maxCategoryBookings = 1;
    while ($row = $stmt->fetch()) {
        $categoryData[$row['type']] = [
            'count' => $row['count'],
            'revenue' => $row['revenue'] ?: 0
        ];
        if ($row['count'] > $maxCategoryBookings) {
            $maxCategoryBookings = $row['count'];
        }
    }

    $allTypes = ['Single', 'Double', 'Deluxe', 'Suite'];
    foreach ($allTypes as $t) {
        if (!isset($categoryData[$t])) {
            $categoryData[$t] = ['count' => 0, 'revenue' => 0];
        }
    }

    // 5. Occupancy rate calculation (Current Rooms status overview)
    $totalRooms = $pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn() ?: 1;
    $occupiedRooms = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'occupied'")->fetchColumn() ?: 0;
    $reservedRooms = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'reserved'")->fetchColumn() ?: 0;
    $maintenanceRooms = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'maintenance'")->fetchColumn() ?: 0;
    $availableRooms = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'available'")->fetchColumn() ?: 0;
    
    $occupancyRate = round(($occupiedRooms / $totalRooms) * 100, 1);

    // 6. Guest Demographics by Nationality
    $stmt = $pdo->prepare("
        SELECT u.nationality, COUNT(b.id) as count, SUM(b.total_price) as revenue
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        WHERE b.status IN ('confirmed', 'checked_in', 'checked_out') AND b.created_at BETWEEN ? AND ?
        GROUP BY u.nationality
        ORDER BY count DESC
        LIMIT 5
    ");
    $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
    $demographicData = $stmt->fetchAll();

    // 7. Room utilization table
    $stmt = $pdo->prepare("
        SELECT r.room_number, r.type, r.floor_number, r.status, COUNT(b.id) as total_bookings,
               SUM(DATEDIFF(b.check_out_date, b.check_in_date)) as total_nights
        FROM rooms r
        LEFT JOIN bookings b ON b.room_id = r.id AND b.status IN ('confirmed', 'checked_in', 'checked_out') AND b.created_at BETWEEN ? AND ?
        GROUP BY r.id
        ORDER BY total_bookings DESC
    ");
    $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
    $utilizationData = $stmt->fetchAll();

    // 8. Compile Monthly Revenue (last 6 months) for Chart.js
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

} catch (PDOException $e) {
    die("Database report failure: " . $e->getMessage());
}

$pageTitle = "Revenue & Analytical Reports | Admin Console";
$loadAdminCss = true;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Load Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
            <?php if (in_array($userRole, ['admin', 'manager'])): ?>
                <li><a href="<?php echo BASE_URL; ?>admin/staff.php"><i class="fa-solid fa-user-tie"></i> Staff Roster</a></li>
            <?php endif; ?>
            <li><a href="<?php echo BASE_URL; ?>admin/housekeeping.php"><i class="fa-solid fa-broom"></i> Housekeeping</a></li>
            <?php if (in_array($userRole, ['admin', 'manager', 'accountant'])): ?>
                <li><a href="<?php echo BASE_URL; ?>admin/payments.php"><i class="fa-solid fa-wallet"></i> Financials</a></li>
                <li class="active"><a href="<?php echo BASE_URL; ?>admin/reports.php"><i class="fa-solid fa-star-half-stroke"></i> Reports</a></li>
            <?php endif; ?>
            <?php if (in_array($userRole, ['admin', 'manager'])): ?>
                <li><a href="<?php echo BASE_URL; ?>admin/coupons.php"><i class="fa-solid fa-tags"></i> Coupons</a></li>
                <li><a href="<?php echo BASE_URL; ?>admin/reviews.php"><i class="fa-solid fa-comment-dots"></i> Guest Reviews</a></li>
                <li><a href="<?php echo BASE_URL; ?>admin/settings.php"><i class="fa-solid fa-gears"></i> General Settings</a></li>
            <?php endif; ?>
            <li class="dropdown-divider"></li>
            <li><a href="<?php echo BASE_URL; ?>auth/logout.php" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
        </ul>
    </aside>

    <!-- Admin Content -->
    <main class="admin-content">
        <div class="admin-page-header">
            <h2>Revenue & Analytics Reports</h2>
            <div style="display: flex; gap: 10px;">
                <button onclick="window.print();" class="btn btn-outline-gold btn-sm"><i class="fa-solid fa-print"></i> Print Report</button>
            </div>
        </div>

        <!-- Date Range Filter panel -->
        <div class="admin-panel-card" style="padding: 15px 20px;">
            <form method="GET" action="" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-end;">
                <div class="form-group" style="width: 200px;">
                    <label for="start_date" style="font-size: 0.75rem; font-weight: 600;">Report Start Date</label>
                    <input type="date" id="start_date" name="start_date" class="form-control" value="<?php echo htmlspecialchars($startDate); ?>" style="height: 38px;">
                </div>
                
                <div class="form-group" style="width: 200px;">
                    <label for="end_date" style="font-size: 0.75rem; font-weight: 600;">Report End Date</label>
                    <input type="date" id="end_date" name="end_date" class="form-control" value="<?php echo htmlspecialchars($endDate); ?>" style="height: 38px;">
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-gold btn-sm" style="height: 38px; padding: 0 20px;"><i class="fa-solid fa-rotate"></i> Load metrics</button>
                    <a href="export_reports.php?type=revenue&start_date=<?php echo $startDate; ?>&end_date=<?php echo $endDate; ?>" class="btn btn-dark btn-sm" style="height: 38px; padding: 0 20px; display: inline-flex; align-items: center; justify-content: center;"><i class="fa-solid fa-file-excel"></i> Export CSV</a>
                </div>
            </form>
        </div>

        <!-- Metric summaries -->
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-info">
                    <span style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">NET EARNINGS</span>
                    <h3 style="font-size: 1.8rem; font-weight: 800; margin-top: 5px;"><?php echo CURRENCY . number_format($totalEarnings, 2); ?></h3>
                </div>
                <div class="kpi-icon" style="color: var(--success);"><i class="fa-solid fa-circle-dollar-to-slot"></i></div>
            </div>

            <div class="kpi-card">
                <div class="kpi-info">
                    <span style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">PENDING RECEIVABLES</span>
                    <h3 style="font-size: 1.8rem; font-weight: 800; margin-top: 5px;"><?php echo CURRENCY . number_format($pendingEarnings, 2); ?></h3>
                </div>
                <div class="kpi-icon" style="color: var(--warning);"><i class="fa-solid fa-sack-dollar"></i></div>
            </div>

            <div class="kpi-card">
                <div class="kpi-info">
                    <span style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">OCCUPANCY RATE</span>
                    <h3 style="font-size: 1.8rem; font-weight: 800; margin-top: 5px;"><?php echo $occupancyRate; ?>%</h3>
                </div>
                <div class="kpi-icon" style="color: var(--info);"><i class="fa-solid fa-bed"></i></div>
            </div>

            <div class="kpi-card">
                <div class="kpi-info">
                    <span style="font-size: 0.75rem; color: var(--text-muted); font-weight: 600;">CANCELLED BOOKINGS</span>
                    <h3 style="font-size: 1.8rem; font-weight: 800; margin-top: 5px;"><?php echo $bookingsStatus['cancelled']; ?></h3>
                </div>
                <div class="kpi-icon" style="color: var(--danger);"><i class="fa-solid fa-window-restore"></i></div>
            </div>
        </div>

        <!-- Chart.js Visualization Dashboards -->
        <div class="lodgify-row-2col">
            <div class="admin-panel-card">
                <h3 class="admin-panel-title"><i class="fa-solid fa-chart-line" style="color: var(--accent-gold); margin-right: 5px;"></i> Monthly Revenue Trend</h3>
                <div style="position: relative; height: 260px; width: 100%;">
                    <canvas id="revenueTrendChart"></canvas>
                </div>
            </div>
            
            <div class="admin-panel-card">
                <h3 class="admin-panel-title"><i class="fa-solid fa-chart-pie" style="color: var(--accent-gold); margin-right: 5px;"></i> Room Category Bookings</h3>
                <div style="position: relative; height: 260px; width: 100%;">
                    <canvas id="categoryRatiosChart"></canvas>
                </div>
            </div>
        </div>

        <div class="lodgify-row-2col">
            <div class="admin-panel-card">
                <h3 class="admin-panel-title"><i class="fa-solid fa-door-open" style="color: var(--accent-gold); margin-right: 5px;"></i> Occupancy & Catalog Status</h3>
                <div style="position: relative; height: 260px; width: 100%;">
                    <canvas id="occupancyRatioChart"></canvas>
                </div>
            </div>

            <div class="admin-panel-card">
                <h3 class="admin-panel-title"><i class="fa-solid fa-signal" style="color: var(--accent-gold); margin-right: 5px;"></i> Reservation Status Ratios</h3>
                <div style="position: relative; height: 260px; width: 100%;">
                    <canvas id="reservationStatusChart"></canvas>
                </div>
            </div>
        </div>

        <div class="lodgify-row-2col">
            <!-- Room Category Breakdown -->
            <div class="admin-panel-card">
                <h3 class="admin-panel-title">Fulfillment by Room Category</h3>
                <div style="display: flex; flex-direction: column; gap: 20px; margin-top: 15px;">
                    <?php foreach ($categoryData as $catName => $data): 
                        $percentage = ($data['count'] / $maxCategoryBookings) * 100;
                    ?>
                        <div>
                            <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 5px;">
                                <strong><?php echo $catName; ?> Room</strong>
                                <span style="color: var(--text-muted);"><?php echo $data['count']; ?> Bookings (<?php echo CURRENCY . number_format($data['revenue'], 2); ?>)</span>
                            </div>
                            <div style="width: 100%; height: 18px; background-color: var(--bg-tertiary); border-radius: 4px; overflow: hidden; border: 1px solid var(--border-light);">
                                <div style="width: <?php echo $percentage; ?>%; height: 100%; background-color: var(--accent-gold); transition: var(--transition-smooth); background-image: linear-gradient(90deg, var(--accent-gold-hover) 0%, var(--accent-gold) 100%);"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Guest Nationality demographics -->
            <div class="admin-panel-card">
                <div class="card-header-flex" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 class="admin-panel-title" style="margin-bottom: 0;">Top Guest Nationalities</h3>
                    <a href="export_reports.php?type=guests&start_date=<?php echo $startDate; ?>&end_date=<?php echo $endDate; ?>" class="btn btn-dark btn-sm" style="padding: 4px 10px; font-size: 0.65rem;"><i class="fa-solid fa-file-csv"></i> Guest CSV</a>
                </div>
                <div style="display: flex; flex-direction: column; gap: 12px;">
                    <?php if (!empty($demographicData)): ?>
                        <?php foreach ($demographicData as $demo): ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 8px; border-bottom: 1px dashed var(--border-light); font-size: 0.9rem;">
                                <div>
                                    <strong style="color: var(--primary-blue);"><?php echo htmlspecialchars($demo['nationality'] ?: 'Not specified'); ?></strong>
                                </div>
                                <div style="text-align: right;">
                                    <strong><?php echo $demo['count']; ?> Bookings</strong><br>
                                    <span style="font-size: 0.75rem; color: var(--text-muted);"><?php echo CURRENCY . number_format($demo['revenue'], 2); ?> Revenue</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="text-align: center; color: var(--text-muted); font-size: 0.85rem; padding: 25px 0;">No demographics available for selected date range.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Room Utilization catalog -->
        <div class="admin-panel-card">
            <div class="card-header-flex" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3 class="admin-panel-title" style="margin-bottom: 0;">Stay Room Utilization & Statistics</h3>
                <a href="export_reports.php?type=occupancy&start_date=<?php echo $startDate; ?>&end_date=<?php echo $endDate; ?>" class="btn btn-dark btn-sm" style="padding: 4px 10px; font-size: 0.65rem;"><i class="fa-solid fa-file-csv"></i> Occupancy CSV</a>
            </div>
            
            <div class="table-responsive">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Room Number</th>
                            <th>Category</th>
                            <th>Floor</th>
                            <th>Current Catalog Status</th>
                            <th>Total Bookings Count</th>
                            <th>Total Nights Booked</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($utilizationData)): ?>
                            <?php foreach ($utilizationData as $room): ?>
                                <tr>
                                    <td><strong>Room <?php echo htmlspecialchars($room['room_number']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($room['type']); ?></td>
                                    <td>Floor <?php echo $room['floor_number']; ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $room['status']; ?>">
                                            <?php echo htmlspecialchars($room['status']); ?>
                                        </span>
                                    </td>
                                    <td><strong><?php echo $room['total_bookings'] ?: 0; ?></strong> reservations</td>
                                    <td><strong><?php echo $room['total_nights'] ?: 0; ?></strong> nights stay</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 30px 0;">No stay statistics available.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<!-- Render Interactive Chart.js scripts -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const isDarkMode = document.body.classList.contains('dark-mode');
    const textThemeColor = isDarkMode ? '#e2e8f0' : '#1e293b';
    const gridThemeColor = isDarkMode ? 'rgba(255,255,255,0.06)' : 'rgba(15,23,42,0.06)';

    // Chart.js global defaults override
    Chart.defaults.color = textThemeColor;
    Chart.defaults.font.family = 'Outfit, sans-serif';

    // 1. Line Chart: Revenue Trend (last 6 months)
    const ctxRevenue = document.getElementById('revenueTrendChart').getContext('2d');
    new Chart(ctxRevenue, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($monthlyLabels); ?>,
            datasets: [{
                label: 'Revenue (<?php echo CURRENCY; ?>)',
                data: <?php echo json_encode($monthlyValues); ?>,
                borderColor: '#f59e0b',
                backgroundColor: 'rgba(245, 158, 11, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#1e3a8a',
                pointBorderColor: '#f59e0b',
                pointHoverRadius: 7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                x: {
                    grid: { color: gridThemeColor },
                    ticks: { color: textThemeColor }
                },
                y: {
                    grid: { color: gridThemeColor },
                    ticks: { color: textThemeColor }
                }
            }
        }
    });

    // 2. Doughnut Chart: Category Distribution
    const ctxCategory = document.getElementById('categoryRatiosChart').getContext('2d');
    new Chart(ctxCategory, {
        type: 'doughnut',
        data: {
            labels: ['Single Room', 'Double Room', 'Deluxe Room', 'Luxury Suite'],
            datasets: [{
                data: [
                    <?php echo $categoryData['Single']['count']; ?>,
                    <?php echo $categoryData['Double']['count']; ?>,
                    <?php echo $categoryData['Deluxe']['count']; ?>,
                    <?php echo $categoryData['Suite']['count']; ?>
                ],
                backgroundColor: ['#3b82f6', '#10b981', '#f59e0b', '#d6af37'],
                borderWidth: isDarkMode ? 2 : 1,
                borderColor: isDarkMode ? '#0f172a' : '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                    labels: { color: textThemeColor }
                }
            }
        }
    });

    // 3. Pie Chart: Occupancy Status Distribution
    const ctxOccupancy = document.getElementById('occupancyRatioChart').getContext('2d');
    new Chart(ctxOccupancy, {
        type: 'pie',
        data: {
            labels: ['Available', 'Occupied', 'Reserved', 'Maintenance'],
            datasets: [{
                data: [
                    <?php echo $availableRooms; ?>,
                    <?php echo $occupiedRooms; ?>,
                    <?php echo $reservedRooms; ?>,
                    <?php echo $maintenanceRooms; ?>
                ],
                backgroundColor: ['#10b981', '#94a3b8', '#f59e0b', '#ef4444'],
                borderWidth: isDarkMode ? 2 : 1,
                borderColor: isDarkMode ? '#0f172a' : '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                    labels: { color: textThemeColor }
                }
            }
        }
    });

    // 4. Bar Chart: Reservation Status Ratios
    const ctxReservation = document.getElementById('reservationStatusChart').getContext('2d');
    new Chart(ctxReservation, {
        type: 'bar',
        data: {
            labels: ['Confirmed', 'Pending', 'Cancelled', 'Checked In', 'Checked Out'],
            datasets: [{
                label: 'Reservations Count',
                data: [
                    <?php echo $bookingsStatus['confirmed']; ?>,
                    <?php echo $bookingsStatus['pending']; ?>,
                    <?php echo $bookingsStatus['cancelled']; ?>,
                    <?php echo $bookingsStatus['checked_in']; ?>,
                    <?php echo $bookingsStatus['checked_out']; ?>
                ],
                backgroundColor: ['#10b981', '#f59e0b', '#ef4444', '#3b82f6', '#64748b'],
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: textThemeColor }
                },
                y: {
                    grid: { color: gridThemeColor },
                    ticks: { precision: 0, color: textThemeColor }
                }
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

