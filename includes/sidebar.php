<?php
/**
 * THE GRAND ANTIGRAVITY RESORT - Shared Sidebar Template Include
 */
$userRole = $_SESSION['user_role'] ?? '';
$activePage = $activePage ?? '';
?>
<!-- Admin Sidebar -->
<aside class="admin-sidebar">
    <!-- Logo -->
    <div class="lodgify-logo-area" style="display: flex; align-items: center; gap: 8px; margin-bottom: 10px;">
        <div class="logo-circle" style="width: 32px; height: 32px; background: var(--gradient-gold); border-radius: 8px; display: flex; flex-direction: column; justify-content: center; align-items: center; gap: 2px;">
            <span></span><span></span>
        </div>
        <span style="font-weight: 800; color: var(--text-primary);">Antigravity</span>
        <span style="font-size: 0.65rem; background-color: #e2f784; color: #051611; font-weight: 700; padding: 2px 6px; border-radius: 20px; margin-left: 6px;">V 1.0</span>
    </div>

    <ul class="admin-sidebar-menu">
        <li class="<?php echo ($activePage === 'dashboard') ? 'active' : ''; ?>">
            <a href="<?php echo BASE_URL; ?>admin/dashboard.php">
                <span class="link-left"><i class="fa-solid fa-chart-pie"></i> Dashboard</span>
            </a>
        </li>
        <?php if (in_array($userRole, ['admin', 'manager', 'receptionist'])): ?>
            <li class="<?php echo ($activePage === 'bookings') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/bookings.php">
                    <span class="link-left"><i class="fa-solid fa-calendar-check"></i> Reservations</span>
                </a>
            </li>
        <?php endif; ?>
        <?php if (in_array($userRole, ['admin', 'manager', 'receptionist'])): ?>
            <li class="<?php echo ($activePage === 'rooms') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/rooms.php">
                    <span class="link-left"><i class="fa-solid fa-door-open"></i> Rooms</span>
                </a>
            </li>
        <?php endif; ?>
        <?php if (in_array($userRole, ['admin', 'manager', 'receptionist'])): ?>
            <li class="<?php echo ($activePage === 'customers') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/customers.php">
                    <span class="link-left"><i class="fa-solid fa-users"></i> Guests</span>
                </a>
            </li>
        <?php endif; ?>
        <?php if (in_array($userRole, ['admin', 'manager'])): ?>
            <li class="<?php echo ($activePage === 'staff') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/staff.php">
                    <span class="link-left"><i class="fa-solid fa-user-tie"></i> Staff Roster</span>
                </a>
            </li>
        <?php endif; ?>
        <?php if (in_array($userRole, ['admin', 'manager', 'receptionist', 'housekeeper', 'maintenance'])): ?>
            <li class="<?php echo ($activePage === 'housekeeping') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/housekeeping.php">
                    <span class="link-left"><i class="fa-solid fa-broom"></i> Housekeeping</span>
                </a>
            </li>
        <?php endif; ?>
        <?php if (in_array($userRole, ['admin', 'manager', 'accountant'])): ?>
            <li class="<?php echo ($activePage === 'payments') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/payments.php">
                    <span class="link-left"><i class="fa-solid fa-wallet"></i> Financials</span>
                </a>
            </li>
            <li class="<?php echo ($activePage === 'reports') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/reports.php">
                    <span class="link-left"><i class="fa-solid fa-star-half-stroke"></i> Reports</span>
                </a>
            </li>
        <?php endif; ?>
        <?php if (in_array($userRole, ['admin', 'manager'])): ?>
            <li class="<?php echo ($activePage === 'coupons') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/coupons.php">
                    <span class="link-left"><i class="fa-solid fa-tags"></i> Coupons</span>
                </a>
            </li>
            <li class="<?php echo ($activePage === 'reviews') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/reviews.php">
                    <span class="link-left"><i class="fa-solid fa-comment-dots"></i> Guest Reviews</span>
                </a>
            </li>
            <li class="<?php echo ($activePage === 'settings') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/settings.php">
                    <span class="link-left"><i class="fa-solid fa-gears"></i> General Settings</span>
                </a>
            </li>
        <?php endif; ?>
        <?php if (in_array($userRole, ['admin', 'manager', 'receptionist'])): ?>
            <li class="<?php echo ($activePage === 'restaurant') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/restaurant.php">
                    <span class="link-left"><i class="fa-solid fa-utensils"></i> POS & Dining</span>
                </a>
            </li>
            <li class="<?php echo ($activePage === 'events') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/events.php">
                    <span class="link-left"><i class="fa-solid fa-champagne-glasses"></i> Events Planning</span>
                </a>
            </li>
        <?php endif; ?>
        <?php if (in_array($userRole, ['admin', 'manager', 'housekeeper', 'maintenance'])): ?>
            <li class="<?php echo ($activePage === 'inventory') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/inventory.php">
                    <span class="link-left"><i class="fa-solid fa-warehouse"></i> Inventory Logs</span>
                </a>
            </li>
        <?php endif; ?>
        <?php if (in_array($userRole, ['admin', 'manager', 'receptionist'])): ?>
            <li class="<?php echo ($activePage === 'tickets') ? 'active' : ''; ?>">
                <a href="<?php echo BASE_URL; ?>admin/tickets.php">
                    <span class="link-left"><i class="fa-solid fa-headset"></i> Tickets Desk</span>
                </a>
            </li>
        <?php endif; ?>
        <li class="<?php echo ($activePage === 'hr') ? 'active' : ''; ?>">
            <a href="<?php echo BASE_URL; ?>admin/hr.php">
                <span class="link-left"><i class="fa-solid fa-user-group"></i> Staff HR Center</span>
            </a>
        </li>
        <li class="dropdown-divider" style="margin: 15px 0;"></li>
        <li>
            <a href="<?php echo BASE_URL; ?>auth/logout.php" class="logout-link">
                <span class="link-left"><i class="fa-solid fa-right-from-bracket"></i> Logout</span>
            </a>
        </li>
    </ul>
</aside>
