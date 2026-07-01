<?php
require_once __DIR__ . '/functions.php';

/**
 * Require the user to be logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        setNotification("Please log in to access this page.", "warning");
        redirect(BASE_URL . 'auth/login.php');
    }
}

/**
 * Check if the user is a staff member
 */
function isStaff() {
    return isLoggedIn() && in_array($_SESSION['user_role'] ?? '', ['admin', 'manager', 'receptionist', 'housekeeper', 'accountant', 'maintenance']);
}

/**
 * Require granular roles for staff areas
 */
function requireRole($allowedRoles = []) {
    requireLogin();
    $role = $_SESSION['user_role'] ?? '';
    if (!in_array($role, (array)$allowedRoles)) {
        redirect(BASE_URL . 'admin/access_denied.php');
    }
}

/**
 * Log user activity for security audit trails
 */
function logActivity($pdo, $action, $details) {
    if (isset($_SESSION['user_id'])) {
        try {
            $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $action, $details]);
        } catch (PDOException $e) {
            // Ignore audit log errors to prevent blocking operations
        }
    }
}

/**
 * Require the user to have Admin privileges
 */
function requireAdmin() {
    requireRole(['admin']);
}

/**
 * Require the user to be a Customer
 */
function requireCustomer() {
    requireLogin();
    if (($_SESSION['user_role'] ?? '') !== 'customer') {
        setNotification("Access denied. Customer account required.", "danger");
        redirect(BASE_URL . 'admin/dashboard.php');
    }
}
?>
