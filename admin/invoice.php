<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireLogin();

$bookingId = intval($_GET['booking_id'] ?? 0);
if ($bookingId === 0) {
    die("Invalid request: booking ID required.");
}

// Access check: User must be either admin/manager/accountant/receptionist OR the customer who owns the booking
$role = $_SESSION['user_role'] ?? '';
$isStaff = in_array($role, ['admin', 'manager', 'accountant', 'receptionist']);
$userId = $_SESSION['user_id'] ?? 0;

if (!$isStaff) {
    try {
        $stmt = $pdo->prepare("SELECT user_id FROM bookings WHERE id = ?");
        $stmt->execute([$bookingId]);
        $ownerId = $stmt->fetchColumn();
        if ($ownerId != $userId) {
            redirect(BASE_URL . 'admin/access_denied.php');
        }
    } catch (PDOException $e) {
        die("Security error.");
    }
}

try {
    // Fetch booking details
    $stmt = $pdo->prepare("
        SELECT b.*, r.room_number, r.type as room_type, r.price_per_night, 
               u.name as guest_name, u.email as guest_email, u.phone as guest_phone, u.address as guest_address,
               p.payment_method, p.payment_status, p.transaction_id, p.created_at as payment_date
        FROM bookings b
        JOIN rooms r ON b.room_id = r.id
        JOIN users u ON b.user_id = u.id
        LEFT JOIN payments p ON p.booking_id = b.id
        WHERE b.id = ?
    ");
    $stmt->execute([$bookingId]);
    $booking = $stmt->fetch();
    
    if (!$booking) {
        die("Error: Reservation not found.");
    }
    
    // Calculations
    $nights = calculateNights($booking['check_in_date'], $booking['check_out_date']);
    $pricePerNight = $booking['price_per_night'];
    
    // Advanced Dynamic Pricing
    $subtotal = calculateDynamicRoomPrice($pdo, $booking['room_id'], $booking['check_in_date'], $booking['check_out_date']);
    if ($subtotal <= 0) {
        $subtotal = $pricePerNight * $nights;
    }
    
    // Fetch and sum selected booking add-ons
    $stmt = $pdo->prepare("SELECT * FROM booking_add_ons WHERE booking_id = ?");
    $stmt->execute([$bookingId]);
    $addons = $stmt->fetchAll();
    
    $addonsTotal = 0;
    foreach ($addons as $addon) {
        $addonsTotal += floatval($addon['price']);
    }
    
    $taxRate = 0.18; // 18% Luxury Resort & GST Tax
    $taxAmount = ($subtotal + $addonsTotal) * $taxRate;
    $securityDeposit = 150.00; // Refundable incidentals deposit
    $grandTotal = $subtotal + $addonsTotal + $taxAmount;
    $totalPaid = $booking['total_price'];
    
} catch (PDOException $e) {
    die("Database query failure: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice RES-<?php echo str_pad($booking['id'], 5, '0', STR_PAD_LEFT); ?> | <?php echo htmlspecialchars(HOTEL_NAME); ?></title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&display=swap" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary: #0f172a;
            --accent-gold: #f59e0b;
            --text-dark: #1e293b;
            --text-muted: #64748b;
            --border-light: #e2e8f0;
            --bg-light: #f8fafc;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Outfit', sans-serif;
            color: var(--text-dark);
            line-height: 1.5;
            background-color: #ffffff;
            padding: 40px;
        }
        
        .invoice-container {
            max-width: 800px;
            margin: 0 auto;
            border: 1px solid var(--border-light);
            border-radius: 12px;
            padding: 40px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.02);
            background-color: #ffffff;
        }
        
        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid var(--border-light);
            padding-bottom: 30px;
            margin-bottom: 30px;
        }
        
        .logo-section h1 {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
            letter-spacing: 1px;
            margin-bottom: 5px;
        }
        
        .logo-section span {
            color: var(--accent-gold);
            font-weight: 600;
            font-size: 0.75rem;
            letter-spacing: 2px;
            text-transform: uppercase;
        }
        
        .hotel-contact {
            text-align: right;
            font-size: 0.85rem;
            color: var(--text-muted);
        }
        
        .hotel-contact p {
            margin-bottom: 2px;
        }
        
        .invoice-meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-bottom: 40px;
        }
        
        .meta-box h4 {
            font-size: 0.75rem;
            font-weight: bold;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
            border-bottom: 1px solid var(--border-light);
            padding-bottom: 5px;
        }
        
        .meta-box p {
            font-size: 0.9rem;
            margin-bottom: 3px;
        }
        
        .invoice-title-block {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: var(--bg-light);
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        
        .invoice-title-block h2 {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
        }
        
        .status-completed { background-color: #dcfce7; color: #15803d; }
        .status-pending { background-color: #fef3c7; color: #b45309; }
        .status-failed { background-color: #fee2e2; color: #b91c1c; }
        
        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        
        .invoice-table th {
            text-align: left;
            padding: 12px 15px;
            font-size: 0.75rem;
            font-weight: bold;
            color: var(--text-muted);
            text-transform: uppercase;
            background-color: var(--bg-light);
            border-bottom: 2px solid var(--border-light);
        }
        
        .invoice-table td {
            padding: 15px;
            border-bottom: 1px solid var(--border-light);
            font-size: 0.9rem;
        }
        
        .invoice-totals {
            margin-left: auto;
            width: 300px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            font-size: 0.9rem;
            margin-bottom: 40px;
        }
        
        .totals-row {
            display: flex;
            justify-content: space-between;
        }
        
        .totals-row.grand-total {
            border-top: 2px solid var(--border-light);
            padding-top: 10px;
            font-size: 1.1rem;
            font-weight: bold;
            color: var(--primary);
        }
        
        .invoice-footer {
            border-top: 1px solid var(--border-light);
            padding-top: 20px;
            text-align: center;
            font-size: 0.8rem;
            color: var(--text-muted);
        }
        
        .actions-panel {
            max-width: 800px;
            margin: 20px auto 0;
            display: flex;
            justify-content: space-between;
        }
        
        .btn {
            padding: 10px 20px;
            font-size: 0.85rem;
            font-weight: 600;
            border-radius: 50px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 2px solid transparent;
            transition: all 0.3s;
        }
        
        .btn-gold {
            background-color: var(--accent-gold);
            color: #ffffff;
        }
        
        .btn-gold:hover {
            background-color: #d97706;
        }
        
        .btn-outline {
            border-color: var(--primary);
            color: var(--primary);
        }
        
        .btn-outline:hover {
            background-color: var(--primary);
            color: white;
        }
        
        @media print {
            body {
                padding: 0;
            }
            .invoice-container {
                border: none;
                box-shadow: none;
                padding: 0;
            }
            .actions-panel {
                display: none;
            }
        }
    </style>
</head>
<body>

    <div class="invoice-container">
        <!-- Header -->
        <div class="invoice-header">
            <div class="logo-section">
                <h1><?php echo htmlspecialchars(HOTEL_NAME); ?></h1>
                <span>Luxury Retreat & Hotel System</span>
            </div>
            <div class="hotel-contact">
                <p><strong>Concierge:</strong> <?php echo htmlspecialchars(HOTEL_EMAIL); ?></p>
                <p><strong>Phone:</strong> <?php echo htmlspecialchars(HOTEL_PHONE); ?></p>
                <p><?php echo htmlspecialchars(HOTEL_ADDRESS); ?></p>
            </div>
        </div>
        
        <!-- Metadata -->
        <div class="invoice-meta-grid">
            <div class="meta-box">
                <h4>Customer Details</h4>
                <p><strong>Name:</strong> <?php echo htmlspecialchars($booking['guest_name']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($booking['guest_email']); ?></p>
                <p><strong>Phone:</strong> <?php echo htmlspecialchars($booking['guest_phone'] ?: 'N/A'); ?></p>
                <p><strong>Address:</strong> <?php echo htmlspecialchars($booking['guest_address'] ?: 'Not configured'); ?></p>
            </div>
            <div class="meta-box">
                <h4>Invoice Information</h4>
                <p><strong>Invoice No:</strong> INV-<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?></p>
                <p><strong>Invoice Date:</strong> <?php echo date('d M Y'); ?></p>
                <p><strong>Transaction ID:</strong> <?php echo htmlspecialchars($booking['transaction_id'] ?: 'Pending'); ?></p>
                <p><strong>Payment Method:</strong> <?php echo htmlspecialchars($booking['payment_method'] ?: 'None'); ?></p>
            </div>
        </div>
        
        <!-- Title & Status -->
        <div class="invoice-title-block">
            <div>
                <h2>Fulfillment Summary</h2>
                <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 3px;">Booking Reference Code: <strong>RES-<?php echo str_pad($booking['id'], 5, '0', STR_PAD_LEFT); ?></strong></p>
            </div>
            
            <?php 
            $statusClass = 'status-pending';
            if ($booking['payment_status'] === 'completed') $statusClass = 'status-completed';
            elseif ($booking['payment_status'] === 'failed') $statusClass = 'status-failed';
            ?>
            <span class="status-badge <?php echo $statusClass; ?>">
                Payment <?php echo htmlspecialchars($booking['payment_status'] ?: 'pending'); ?>
            </span>
        </div>
        
        <!-- Item Table -->
        <table class="invoice-table">
            <thead>
                <tr>
                    <th>Stay Description</th>
                    <th>Price/Night</th>
                    <th>Nights</th>
                    <th style="text-align: right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong>Room <?php echo htmlspecialchars($booking['room_number']); ?></strong> (<?php echo htmlspecialchars($booking['room_type']); ?>)<br>
                        <span style="font-size: 0.75rem; color: var(--text-muted);">Stay Timeline: <?php echo formatDate($booking['check_in_date']); ?> to <?php echo formatDate($booking['check_out_date']); ?> (Dynamic base stay rate applied)</span>
                    </td>
                    <td>-</td>
                    <td><?php echo $nights; ?></td>
                    <td style="text-align: right; font-weight: bold;"><?php echo CURRENCY . number_format($subtotal, 2); ?></td>
                </tr>
                <?php if (!empty($addons)): ?>
                    <?php foreach ($addons as $addon): ?>
                        <tr>
                            <td>
                                <strong style="text-transform: capitalize;"><?php echo htmlspecialchars($addon['addon_name']); ?> Add-on</strong><br>
                                <span style="font-size: 0.75rem; color: var(--text-muted);">Convenience option selected at checkout</span>
                            </td>
                            <td><?php echo CURRENCY . number_format($addon['price'], 2); ?></td>
                            <td>1</td>
                            <td style="text-align: right; font-weight: bold;"><?php echo CURRENCY . number_format($addon['price'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        
        <!-- Totals Block -->
        <div class="invoice-totals" style="width: 350px;">
            <div class="totals-row">
                <span>Room Stay Base</span>
                <span><?php echo CURRENCY . number_format($subtotal, 2); ?></span>
            </div>
            <?php if ($addonsTotal > 0): ?>
                <div class="totals-row">
                    <span>Add-ons Total</span>
                    <span><?php echo CURRENCY . number_format($addonsTotal, 2); ?></span>
                </div>
            <?php endif; ?>
            <div class="totals-row">
                <span>GST & Resort Tax (18%)</span>
                <span><?php echo CURRENCY . number_format($taxAmount, 2); ?></span>
            </div>
            <div class="totals-row" style="color: var(--text-muted);">
                <span>Refundable Deposit</span>
                <span><?php echo CURRENCY . number_format($securityDeposit, 2); ?></span>
            </div>
            <?php 
            $discountApplied = ($subtotal + $addonsTotal) - $totalPaid;
            if ($discountApplied > 0.01): 
            ?>
                <div class="totals-row" style="color: #16a34a;">
                    <span>Coupon Discount</span>
                    <span>-<?php echo CURRENCY . number_format($discountApplied, 2); ?></span>
                </div>
            <?php endif; ?>
            <div class="totals-row grand-total">
                <span>Grand Total Charged</span>
                <span><?php echo CURRENCY . number_format($totalPaid + $securityDeposit, 2); ?></span>
            </div>
            <div style="font-size: 0.7rem; color: var(--text-muted); text-align: right; margin-top: 5px; width: 100%;">
                * Includes <?php echo CURRENCY . number_format($securityDeposit, 2); ?> refundable incidentals deposit.
            </div>
        </div>
        
        <!-- Footer -->
        <div class="invoice-footer">
            <p>Thank you for choosing <?php echo htmlspecialchars(HOTEL_NAME); ?>! We hope you enjoy your stay.</p>
            <p style="margin-top: 5px; font-size: 0.75rem;">If you have any questions about this invoice, contact us at <?php echo htmlspecialchars(HOTEL_EMAIL); ?>.</p>
        </div>
    </div>
    
    <!-- Print trigger -->
    <div class="actions-panel">
        <?php if ($isStaff): ?>
            <a href="payments.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Back to Ledger</a>
        <?php else: ?>
            <a href="<?php echo BASE_URL; ?>user/my-bookings.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Back to Bookings</a>
        <?php endif; ?>
        <button onclick="window.print();" class="btn btn-gold"><i class="fa-solid fa-print"></i> Print Invoice</button>
    </div>

</body>
</html>
