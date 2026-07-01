<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Authorized roles: admin, manager, accountant
requireRole(['admin', 'manager', 'accountant']);

$reportType = sanitize($_GET['type'] ?? 'revenue');
$startDate = sanitize($_GET['start_date'] ?? date('Y-m-01'));
$endDate = sanitize($_GET['end_date'] ?? date('Y-m-d'));

$filename = "report_" . $reportType . "_" . $startDate . "_to_" . $endDate . ".csv";

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

if ($reportType === 'revenue') {
    // Revenue CSV
    fputcsv($output, ['Payment Date', 'Transaction ID', 'Booking Code', 'Guest Name', 'Room Number', 'Method', 'Paid Amount', 'Status']);
    
    try {
        $stmt = $pdo->prepare("
            SELECT p.created_at, p.transaction_id, b.id as booking_code, u.name as guest_name, r.room_number, p.payment_method, p.amount, p.payment_status 
            FROM payments p
            JOIN bookings b ON p.booking_id = b.id
            JOIN users u ON b.user_id = u.id
            JOIN rooms r ON b.room_id = r.id
            WHERE p.created_at BETWEEN ? AND ?
            ORDER BY p.created_at DESC
        ");
        $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        while ($row = $stmt->fetch()) {
            fputcsv($output, [
                $row['created_at'],
                $row['transaction_id'],
                'RES-' . str_pad($row['booking_code'], 5, '0', STR_PAD_LEFT),
                $row['guest_name'],
                $row['room_number'],
                $row['payment_method'],
                $row['amount'],
                $row['payment_status']
            ]);
        }
    } catch (PDOException $e) {
        fputcsv($output, ['Query error: ' . $e->getMessage()]);
    }
} 
elseif ($reportType === 'occupancy') {
    // Occupancy CSV
    fputcsv($output, ['Room Number', 'Category', 'Floor', 'Status', 'Total Reservations Created', 'Nights Booked']);
    
    try {
        $stmt = $pdo->prepare("
            SELECT r.room_number, r.type, r.floor_number, r.status, COUNT(b.id) as bookings_count,
                   SUM(DATEDIFF(b.check_out_date, b.check_in_date)) as total_nights
            FROM rooms r
            LEFT JOIN bookings b ON b.room_id = r.id AND b.status IN ('confirmed', 'checked_in', 'checked_out') AND b.created_at BETWEEN ? AND ?
            GROUP BY r.id
            ORDER BY r.room_number ASC
        ");
        $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        while ($row = $stmt->fetch()) {
            fputcsv($output, [
                $row['room_number'],
                $row['type'],
                $row['floor_number'],
                $row['status'],
                $row['bookings_count'] ?: 0,
                $row['total_nights'] ?: 0
            ]);
        }
    } catch (PDOException $e) {
        fputcsv($output, ['Query error: ' . $e->getMessage()]);
    }
} 
elseif ($reportType === 'guests') {
    // Guest nationalities CSV
    fputcsv($output, ['Nationality', 'Total Bookings', 'Total Spent']);
    
    try {
        $stmt = $pdo->prepare("
            SELECT u.nationality, COUNT(b.id) as total_bookings, SUM(b.total_price) as total_spent
            FROM bookings b
            JOIN users u ON b.user_id = u.id
            WHERE b.status IN ('confirmed', 'checked_in', 'checked_out') AND b.created_at BETWEEN ? AND ?
            GROUP BY u.nationality
            ORDER BY total_bookings DESC
        ");
        $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        while ($row = $stmt->fetch()) {
            fputcsv($output, [
                $row['nationality'] ?: 'Not configured',
                $row['total_bookings'],
                $row['total_spent'] ?: 0.00
            ]);
        }
    } catch (PDOException $e) {
        fputcsv($output, ['Query error: ' . $e->getMessage()]);
    }
}

fclose($output);
exit();
?>
