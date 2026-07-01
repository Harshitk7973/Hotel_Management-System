<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Action = success handler (render ticket)
$action = sanitize($_GET['action'] ?? '');
if ($action === 'success') {
    $bookingId = sanitize($_GET['id'] ?? '');
    
    // Fetch booking details for the ticket
    try {
        $stmt = $pdo->prepare("
            SELECT b.*, r.room_number, r.type as room_type, r.price_per_night, r.location as room_location, u.name as customer_name, u.email as customer_email, p.payment_method, p.payment_status, p.transaction_id
            FROM bookings b
            JOIN rooms r ON b.room_id = r.id
            JOIN users u ON b.user_id = u.id
            LEFT JOIN payments p ON p.booking_id = b.id
            WHERE b.id = ?
        ");
        $stmt->execute([$bookingId]);
        $booking = $stmt->fetch();
        
        // Security check: ensure current user owns this booking or is admin
        if (!$booking || (!isAdmin() && $booking['user_id'] != $_SESSION['user_id'])) {
            setNotification("Unauthorized booking access.", "danger");
            redirect(BASE_URL . 'index.php');
        }
    } catch (PDOException $e) {
        die("Error displaying booking: " . $e->getMessage());
    }
    
    $pageTitle = "Booking Confirmed | " . HOTEL_NAME;
    $loadBookingCss = true;
    require_once __DIR__ . '/../includes/header.php';
    require_once __DIR__ . '/../includes/navbar.php';
    ?>
    <main class="page-hero">
        <div class="container">
            <h1>Reservation Confirmed</h1>
            <p>Thank you for choosing The Grand Antigravity Resort</p>
        </div>
    </main>
    
    <section class="section-padding">
        <div class="container" style="max-width: 600px;">
            <!-- Simulated notification alert logs overlay -->
            <div id="simulated-dispatch-logs" style="margin-bottom: 25px; background: #0f172a; color: #ffffff; padding: 20px; border-radius: var(--border-radius-md); border: 1px solid var(--border-gold); font-family: monospace; font-size: 0.8rem; box-shadow: var(--shadow-premium);">
                <div style="color: var(--accent-gold); font-weight: bold; margin-bottom: 10px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 5px;">
                    <i class="fa-solid fa-satellite-dish"></i> SYSTEM NOTIFICATION DISPATCH SIMULATOR
                </div>
                <div id="dispatch-line-1"><i class="fa-solid fa-spinner fa-spin"></i> Preparing e-ticket validation protocols...</div>
                <div id="dispatch-line-2" style="display:none; margin-top:5px;"><i class="fa-solid fa-envelope"></i> Email confirmation dispatched to <b><?php echo htmlspecialchars($booking['customer_email']); ?></b> (Fulfillment: 100%)</div>
                <div id="dispatch-line-3" style="display:none; margin-top:5px;"><i class="fa-solid fa-comment-sms"></i> SMS confirmation sent to registered guest number (Status: Delivered)</div>
            </div>

            <div class="booking-ticket">
                <div class="ticket-header">
                    <i class="fa-solid fa-circle-check"></i>
                    <h2>Booking Confirmed</h2>
                    <p style="font-size: 0.85rem; color: var(--accent-gold); margin-top: 5px;">Booking Code: RES-<?php echo str_pad($booking['id'], 5, '0', STR_PAD_LEFT); ?></p>
                </div>
                <div class="ticket-body">
                    <div class="ticket-row">
                        <span>Guest Name</span>
                        <span><?php echo htmlspecialchars($booking['customer_name']); ?></span>
                    </div>
                    <div class="ticket-row">
                        <span>Branch Location</span>
                        <span><?php echo htmlspecialchars($booking['room_location']); ?></span>
                    </div>
                    <div class="ticket-row">
                        <span>Room Number</span>
                        <span>Room <?php echo htmlspecialchars($booking['room_number']); ?> (<?php echo htmlspecialchars($booking['room_type']); ?>)</span>
                    </div>
                    <div class="ticket-row">
                        <span>Check-In</span>
                        <span><?php echo formatDate($booking['check_in_date']); ?></span>
                    </div>
                    <div class="ticket-row">
                        <span>Check-Out</span>
                        <span><?php echo formatDate($booking['check_out_date']); ?></span>
                    </div>
                    <div class="ticket-row">
                        <span>Total Nights</span>
                        <span><?php echo calculateNights($booking['check_in_date'], $booking['check_out_date']); ?> Nights</span>
                    </div>
                    <div class="ticket-row">
                        <span>Total Paid</span>
                        <span class="gold-text"><?php echo CURRENCY . number_format($booking['total_price'], 2); ?></span>
                    </div>
                    <div class="ticket-row">
                        <span>Payment Method</span>
                        <span><?php echo htmlspecialchars($booking['payment_method']); ?> (<?php echo htmlspecialchars($booking['payment_status']); ?>)</span>
                    </div>
                    <div class="ticket-row">
                        <span>Transaction ID</span>
                        <span style="font-family: monospace; font-size: 0.85rem;"><?php echo htmlspecialchars($booking['transaction_id']); ?></span>
                    </div>
                </div>
                <div class="ticket-footer" style="display:flex; justify-content:space-between; gap:10px;">
                    <button onclick="window.print();" class="btn btn-outline-gold btn-sm"><i class="fa-solid fa-print"></i> Print Ticket</button>
                    <a href="<?php echo BASE_URL; ?>user/dashboard.php" class="btn btn-gold btn-sm">Go to Dashboard</a>
                </div>
            </div>
        </div>
    </section>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(() => {
            const line1 = document.getElementById('dispatch-line-1');
            if (line1) line1.innerHTML = '<i class="fa-solid fa-circle-check" style="color:var(--success);"></i> E-ticket verification complete.';
            
            const line2 = document.getElementById('dispatch-line-2');
            if (line2) {
                line2.style.display = 'block';
                line2.style.animation = 'fadeIn 0.5s ease forwards';
            }
        }, 1200);

        setTimeout(() => {
            const line3 = document.getElementById('dispatch-line-3');
            if (line3) {
                line3.style.display = 'block';
                line3.style.animation = 'fadeIn 0.5s ease forwards';
            }
        }, 2400);
    });
    </script>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit();
}

// Redirect to login if user is not logged in
if (!isLoggedIn()) {
    $roomId = sanitize($_GET['room_id'] ?? '');
    $checkIn = sanitize($_GET['check_in'] ?? '');
    $checkOut = sanitize($_GET['check_out'] ?? '');
    
    setNotification("Please log in or register to complete your booking.", "info");
    redirect(BASE_URL . 'auth/login.php?redirect=pages/booking.php?room_id=' . $roomId . '%26check_in=' . $checkIn . '%26check_out=' . $checkOut);
}

// Fetch Room details
$roomId = sanitize($_GET['room_id'] ?? ($_POST['room_id'] ?? ''));
$checkIn = sanitize($_GET['check_in'] ?? ($_POST['check_in'] ?? ''));
$checkOut = sanitize($_GET['check_out'] ?? ($_POST['check_out'] ?? ''));

if (empty($roomId) || empty($checkIn) || empty($checkOut)) {
    setNotification("Incomplete booking criteria. Please select a room and dates.", "warning");
    redirect(BASE_URL . 'pages/rooms.php');
}

try {
    $room = getRoomById($pdo, $roomId);
    if (!$room) {
        setNotification("Selected room does not exist.", "danger");
        redirect(BASE_URL . 'pages/rooms.php');
    }
} catch (PDOException $e) {
    setNotification("Database error: " . $e->getMessage(), "danger");
    redirect(BASE_URL . 'pages/rooms.php');
}

// Check room availability
if (!isRoomAvailable($pdo, $roomId, $checkIn, $checkOut)) {
    setNotification("We apologize, but this room was booked by another guest for your selected dates.", "warning");
    redirect(BASE_URL . 'pages/rooms.php?check_in=' . urlencode($checkIn) . '&check_out=' . urlencode($checkOut));
}

// Calculate cost details
$nights = calculateNights($checkIn, $checkOut);
if ($nights <= 0) {
    setNotification("Invalid date range. Check-out must occur after check-in.", "danger");
    redirect(BASE_URL . 'pages/room-details.php?id=' . $roomId);
}

// Fetch user profile data to pre-fill nationality, address, phone
try {
    $stmt = $pdo->prepare("SELECT phone, address, nationality FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $userProfile = $stmt->fetch() ?: ['phone' => '', 'address' => '', 'nationality' => ''];
} catch (PDOException $e) {
    $userProfile = ['phone' => '', 'address' => '', 'nationality' => ''];
}

$error = '';
// Handle Booking form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF token validation failed. Please refresh the page and try again.";
    } else {
        $paymentMethod = sanitize($_POST['payment_method'] ?? 'Credit Card');
    $cardNumber = sanitize($_POST['card_number'] ?? '');
    $expiry = sanitize($_POST['expiry'] ?? '');
    $cvv = sanitize($_POST['cvv'] ?? '');
    $couponCode = sanitize($_POST['coupon_code'] ?? '');
    
    // Add-on selection costs
    $selectedAddons = $_POST['addons'] ?? [];
    $addonsCost = 0;
    $addonPrices = [
        'airport' => 50.00,
        'spa' => 120.00,
        'champagne' => 80.00,
        'butler' => 150.00
    ];
    foreach ($selectedAddons as $addon) {
        if (isset($addonPrices[$addon])) {
            $addonsCost += $addonPrices[$addon];
        }
    }
    
    // Pricing calculation
    $basePrice = calculateDynamicRoomPrice($pdo, $roomId, $checkIn, $checkOut);
    $subtotal = $basePrice + $addonsCost;
    $discount = 0;
    
    // Validate Coupon
    if (!empty($couponCode)) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM coupons WHERE code = ? AND status = 'active'");
            $stmt->execute([$couponCode]);
            $coupon = $stmt->fetch();
            if ($coupon && $subtotal >= $coupon['min_spend']) {
                if ($coupon['discount_type'] === 'percentage') {
                    $discount = $subtotal * ($coupon['discount_value'] / 100.00);
                } else {
                    $discount = $coupon['discount_value'];
                }
            }
        } catch (PDOException $e) {
            // Ignore coupon check error
        }
    }
    
    $total = max(0.00, $subtotal - $discount);
    
    // Verification checks
    if (empty($paymentMethod)) {
        $error = "Please choose a payment method.";
    } else {
        try {
            // Re-verify availability within a transaction block to avoid race conditions
            $pdo->beginTransaction();
            
            // Acquire pessimistic lock on the room record to serialize bookings on the same room
            $stmt = $pdo->prepare("SELECT id, status FROM rooms WHERE id = ? FOR UPDATE");
            $stmt->execute([$roomId]);
            $roomRecord = $stmt->fetch();
            
            if (!$roomRecord || $roomRecord['status'] === 'maintenance') {
                $pdo->rollBack();
                setNotification("This room is currently not available for bookings.", "warning");
                redirect(BASE_URL . 'pages/rooms.php');
            }
            
            if (!isRoomAvailable($pdo, $roomId, $checkIn, $checkOut)) {
                $pdo->rollBack();
                setNotification("This room has just been reserved by another guest.", "warning");
                redirect(BASE_URL . 'pages/rooms.php');
            }
            
            // 1. Insert Booking Record
            $stmt = $pdo->prepare("
                INSERT INTO bookings (user_id, room_id, check_in_date, check_out_date, total_price, status) 
                VALUES (?, ?, ?, ?, ?, 'confirmed')
            ");
            $stmt->execute([$_SESSION['user_id'], $roomId, $checkIn, $checkOut, $total]);
            $newBookingId = $pdo->lastInsertId();
            
            // 2. Insert Selected Add-ons
            foreach ($selectedAddons as $addon) {
                if (isset($addonPrices[$addon])) {
                    $stmt = $pdo->prepare("INSERT INTO booking_add_ons (booking_id, addon_name, price) VALUES (?, ?, ?)");
                    $stmt->execute([$newBookingId, $addon, $addonPrices[$addon]]);
                }
            }
            
            // 3. Process payment via relevant Gateway API adapter
            require_once __DIR__ . '/../includes/gateways.php';
            $txnId = '';
            
            if ($paymentMethod === 'PayPal') {
                $paypal = new PayPalGateway();
                $order = $paypal->createOrder($total, 'USD');
                $txnId = $order['id'];
            } elseif ($paymentMethod === 'Crypto') {
                $txnId = "ETH-" . strtoupper(bin2hex(random_bytes(10)));
            } else {
                $stripe = new StripeGateway();
                $intent = $stripe->createPaymentIntent(round($total * 100), 'usd', ['booking_id' => $newBookingId]);
                $txnId = $intent['id'];
            }
            
            // 4. Insert Payment Record
            $stmt = $pdo->prepare("
                INSERT INTO payments (booking_id, amount, payment_method, payment_status, transaction_id) 
                VALUES (?, ?, ?, 'completed', ?)
            ");
            $stmt->execute([$newBookingId, $total, $paymentMethod, $txnId]);
            
            // 5. Update user's Loyalty Points
            $pointsEarned = floor($total / 10);
            $stmt = $pdo->prepare("UPDATE users SET loyalty_points = loyalty_points + ? WHERE id = ?");
            $stmt->execute([$pointsEarned, $_SESSION['user_id']]);
            
            // 6. Handle Referrer Reward if applicable
            $stmt = $pdo->prepare("SELECT referred_by FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $referredBy = $stmt->fetchColumn();
            if (!empty($referredBy)) {
                // Reward referrer with 500 loyalty points
                $stmt = $pdo->prepare("UPDATE users SET loyalty_points = loyalty_points + 500 WHERE referral_code = ?");
                $stmt->execute([$referredBy]);
                
                // Clear referred_by so we only reward the referrer on the FIRST successful booking
                $stmt = $pdo->prepare("UPDATE users SET referred_by = NULL WHERE id = ?");
                $stmt->execute([$_SESSION['user_id']]);
                
                logActivity($pdo, 'Referral Bonus Reward', "First booking completed. Referrer ($referredBy) rewarded with 500 points.");
            }
            
            logActivity($pdo, 'Booking Confirmed', "User booked room $roomId. Earned $pointsEarned loyalty reward points.");
            
            // 4. Create System Notification for Admin
            $bookingNum = "RES-" . str_pad($newBookingId, 5, '0', STR_PAD_LEFT);
            $roomLabel = $room['type'] . " Room " . $room['room_number'];
            $notifMsg = "New reservation received: {$bookingNum} for {$roomLabel}. Total: " . CURRENCY . number_format($total, 2);
            
            $stmt = $pdo->prepare("INSERT INTO notifications (message, type) VALUES (?, 'booking')");
            $stmt->execute([$notifMsg]);
            
            $pdo->commit();
            
            setNotification("Reservation completed successfully! Safe travels.", "success");
            redirect(BASE_URL . 'pages/booking.php?action=success&id=' . $newBookingId);
            
            } catch (Exception $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = "Transaction failed: " . $e->getMessage();
            }
        }
    }
}

$pageTitle = "Checkout Reservation | " . HOTEL_NAME;
$loadBookingCss = true;
$loadBookingJs = true;
$loadValidationJs = true;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="page-hero">
    <div class="container">
        <h1>Booking Checkout</h1>
        <div class="breadcrumb">
            <a href="<?php echo BASE_URL; ?>index.php">Home</a>
            <i class="fa-solid fa-angle-right"></i>
            <span>Reservation Checkout</span>
        </div>
    </div>
</main>

<section class="section-padding">
    <div class="container">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <span><?php echo $error; ?></span>
                <button type="button" class="btn-close" onclick="this.parentElement.remove();">&times;</button>
            </div>
        <?php endif; ?>

        <div class="booking-layout">
            <!-- Left Side: Checkout Forms & Tabs Wizard -->
            <div>
                <!-- Checkout Wizard Tab Buttons -->
                <div class="checkout-tabs">
                    <button class="checkout-tab-btn active" id="tab-btn-1" onclick="switchStep(1)">1. Guest Details</button>
                    <button class="checkout-tab-btn" id="tab-btn-2" onclick="switchStep(2)">2. Luxury Add-ons</button>
                    <button class="checkout-tab-btn" id="tab-btn-3" onclick="switchStep(3)">3. Secure Payment</button>
                </div>

                <form id="checkout-form" action="" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <input type="hidden" name="room_id" value="<?php echo $roomId; ?>">
                    <input type="hidden" name="check_in" value="<?php echo $checkIn; ?>">
                    <input type="hidden" name="check_out" value="<?php echo $checkOut; ?>">
                    <input type="hidden" id="base-stay-price" value="<?php echo calculateDynamicRoomPrice($pdo, $roomId, $checkIn, $checkOut); ?>">

                    <!-- Step 1: Guest Information -->
                    <div class="checkout-step-content active" id="checkout-step-1">
                        <div class="booking-card">
                            <h3 class="booking-card-title"><i class="fa-regular fa-id-card"></i> Guest Details</h3>
                            <div class="grid-2">
                                <div class="form-group">
                                    <label>Full Name</label>
                                    <div class="input-group">
                                        <span class="input-icon"><i class="fa-solid fa-user"></i></span>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($_SESSION['user_name']); ?>" disabled style="opacity: 0.7;">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Email Address</label>
                                    <div class="input-group">
                                        <span class="input-icon"><i class="fa-solid fa-envelope"></i></span>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($_SESSION['user_email'] ?? 'customer@hotel.com'); ?>" disabled style="opacity: 0.7;">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="guest_phone">Contact Phone</label>
                                    <div class="input-group">
                                        <span class="input-icon"><i class="fa-solid fa-phone"></i></span>
                                        <input type="text" id="guest_phone" class="form-control" value="<?php echo htmlspecialchars($userProfile['phone']); ?>" placeholder="+1 (555) 000-0000">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="nationality">Nationality</label>
                                    <div class="input-group">
                                        <span class="input-icon"><i class="fa-solid fa-passport"></i></span>
                                        <input type="text" id="nationality" class="form-control" value="<?php echo htmlspecialchars($userProfile['nationality']); ?>" placeholder="Country of Citizenship">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group" style="margin-top: 15px;">
                                <label for="special_requests">Special Requests / Preferences</label>
                                <div class="input-group" style="align-items: flex-start;">
                                    <span class="input-icon" style="top: 15px;"><i class="fa-solid fa-pen"></i></span>
                                    <textarea id="special_requests" name="special_requests" rows="3" class="form-control" placeholder="E.g., High-floor room, allergen-free bedding, early check-in..."></textarea>
                                </div>
                            </div>
                            
                            <button type="button" class="btn btn-gold btn-sm" style="margin-top: 25px; align-self: flex-end;" onclick="switchStep(2)">Next: Add-ons &gt;</button>
                        </div>
                    </div>

                    <!-- Step 2: Luxury Add-ons -->
                    <div class="checkout-step-content" id="checkout-step-2">
                        <div class="booking-card">
                            <h3 class="booking-card-title"><i class="fa-solid fa-champagne-glasses"></i> Elevate Your Stay</h3>
                            <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 25px;">Select signature conveniences to elevate your stay. Pricing adjusts dynamically.</p>
                            
                            <div style="display: flex; flex-direction: column; gap: 15px;">
                                <label style="display: flex; align-items: center; justify-content: space-between; border: 1px solid var(--border-light); padding: 15px; border-radius: var(--border-radius-sm); cursor: pointer; background: var(--bg-primary);">
                                    <div style="display: flex; align-items: center; gap: 15px;">
                                        <input type="checkbox" name="addons[]" value="airport" data-price="50" class="addon-checkbox" style="width:18px; height:18px; cursor:pointer;" onchange="recalculateTotals()">
                                        <div>
                                            <h4 style="font-size: 0.95rem; font-weight: 600;">Airport Valet Valet Transfer</h4>
                                            <p style="font-size: 0.75rem; color: var(--text-muted);">One-way private chauffeur pickup in luxury sedan.</p>
                                        </div>
                                    </div>
                                    <span style="font-weight: bold; color: var(--accent-gold); font-size: 0.95rem;">+$50.00</span>
                                </label>

                                <label style="display: flex; align-items: center; justify-content: space-between; border: 1px solid var(--border-light); padding: 15px; border-radius: var(--border-radius-sm); cursor: pointer; background: var(--bg-primary);">
                                    <div style="display: flex; align-items: center; gap: 15px;">
                                        <input type="checkbox" name="addons[]" value="spa" data-price="120" class="addon-checkbox" style="width:18px; height:18px; cursor:pointer;" onchange="recalculateTotals()">
                                        <div>
                                            <h4 style="font-size: 0.95rem; font-weight: 600;">Wellness Spa Access Package</h4>
                                            <p style="font-size: 0.75rem; color: var(--text-muted);">Includes aromatherapy session and hot stone massage (60 mins).</p>
                                        </div>
                                    </div>
                                    <span style="font-weight: bold; color: var(--accent-gold); font-size: 0.95rem;">+$120.00</span>
                                </label>

                                <label style="display: flex; align-items: center; justify-content: space-between; border: 1px solid var(--border-light); padding: 15px; border-radius: var(--border-radius-sm); cursor: pointer; background: var(--bg-primary);">
                                    <div style="display: flex; align-items: center; gap: 15px;">
                                        <input type="checkbox" name="addons[]" value="champagne" data-price="80" class="addon-checkbox" style="width:18px; height:18px; cursor:pointer;" onchange="recalculateTotals()">
                                        <div>
                                            <h4 style="font-size: 0.95rem; font-weight: 600;">Welcome French Champagne</h4>
                                            <p style="font-size: 0.75rem; color: var(--text-muted);">A bottle of Moët & Chandon chilled and ready upon arrival.</p>
                                        </div>
                                    </div>
                                    <span style="font-weight: bold; color: var(--accent-gold); font-size: 0.95rem;">+$80.00</span>
                                </label>

                                <label style="display: flex; align-items: center; justify-content: space-between; border: 1px solid var(--border-light); padding: 15px; border-radius: var(--border-radius-sm); cursor: pointer; background: var(--bg-primary);">
                                    <div style="display: flex; align-items: center; gap: 15px;">
                                        <input type="checkbox" name="addons[]" value="butler" data-price="150" class="addon-checkbox" style="width:18px; height:18px; cursor:pointer;" onchange="recalculateTotals()">
                                        <div>
                                            <h4 style="font-size: 0.95rem; font-weight: 600;">Personal Butler Concierge</h4>
                                            <p style="font-size: 0.75rem; color: var(--text-muted);">Dedicated 24/7 hostess to serve meals, pack suitcases, and fulfill tasks.</p>
                                        </div>
                                    </div>
                                    <span style="font-weight: bold; color: var(--accent-gold); font-size: 0.95rem;">+$150.00</span>
                                </label>
                            </div>

                            <div style="display:flex; justify-content:space-between; margin-top:25px;">
                                <button type="button" class="btn btn-outline-gold btn-sm" onclick="switchStep(1)">&lt; Back</button>
                                <button type="button" class="btn btn-gold btn-sm" onclick="switchStep(3)">Next: Payment &gt;</button>
                            </div>
                        </div>
                    </div>

                    <!-- Step 3: Secure Payment & Simulated Gateways -->
                    <div class="checkout-step-content" id="checkout-step-3">
                        <!-- 3D Credit Card Mockup -->
                        <div class="card-preview-container">
                            <div class="credit-card-3d" id="card-3d-visualizer">
                                <!-- Card Front Face -->
                                <div class="card-face card-front">
                                    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                        <div class="card-chip"></div>
                                        <i class="fa-brands fa-cc-visa" style="font-size: 2.2rem; opacity: 0.9;"></i>
                                    </div>
                                    <div class="card-number-display" id="card-num-disp">•••• •••• •••• ••••</div>
                                    <div class="card-holder-info">
                                        <div>
                                            <span style="opacity: 0.6; font-size: 0.6rem; display: block;">Card Holder</span>
                                            <span id="card-name-disp"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                                        </div>
                                        <div style="text-align: right;">
                                            <span style="opacity: 0.6; font-size: 0.6rem; display: block;">Expires</span>
                                            <span id="card-expiry-disp">MM/YY</span>
                                        </div>
                                    </div>
                                </div>
                                <!-- Card Back Face -->
                                <div class="card-face card-back">
                                    <div class="card-stripe"></div>
                                    <div class="card-signature-cvv">
                                        <span style="opacity: 0.6; font-size: 0.6rem; margin-bottom: 5px; color:#ffffff;">CVV / Security Code</span>
                                        <div class="cvv-display-box" id="card-cvv-disp">•••</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="booking-card">
                            <h3 class="booking-card-title"><i class="fa-solid fa-credit-card"></i> Payment Information</h3>
                            <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 25px;">Select your preferred booking payment method. Cards are simulated and verified.</p>
                            
                            <div class="payment-methods">
                                <div class="payment-method-option active" id="pay-opt-cc" onclick="selectPaymentMethod('Credit Card')">
                                    <input type="radio" name="payment_method" value="Credit Card" class="payment-radio" checked>
                                    <i class="fa-solid fa-credit-card"></i>
                                    <span>Credit Card</span>
                                </div>
                                <div class="payment-method-option" id="pay-opt-pp" onclick="selectPaymentMethod('PayPal')">
                                    <input type="radio" name="payment_method" value="PayPal" class="payment-radio">
                                    <i class="fa-brands fa-paypal"></i>
                                    <span>PayPal</span>
                                </div>
                                <div class="payment-method-option" id="pay-opt-crypto" onclick="selectPaymentMethod('Crypto')">
                                    <input type="radio" name="payment_method" value="Crypto" class="payment-radio">
                                    <i class="fa-brands fa-bitcoin"></i>
                                    <span>Crypto</span>
                                </div>
                            </div>

                            <!-- Card Fields Container -->
                            <div id="credit-card-fields" style="display:block;">
                                <div class="form-group" style="margin-bottom: 20px;">
                                    <label for="card_number">Card Number</label>
                                    <div class="input-group">
                                        <span class="input-icon"><i class="fa-solid fa-credit-card"></i></span>
                                        <input type="text" id="card_number" name="card_number" class="form-control" placeholder="4111 2222 3333 4444" required oninput="updateCardPreview()" onfocus="rotateCard(false)" onblur="handleCardBlur()">
                                    </div>
                                    <span id="luhn-error-msg" style="color:var(--danger); font-size:0.75rem; display:none; margin-top:5px;"><i class="fa-solid fa-circle-exclamation"></i> Card number fails Luhn check validation.</span>
                                </div>
                                <div class="grid-2">
                                    <div class="form-group">
                                        <label for="expiry">Expiration Date</label>
                                        <div class="input-group">
                                            <span class="input-icon"><i class="fa-solid fa-calendar"></i></span>
                                            <input type="text" id="expiry" name="expiry" class="form-control" placeholder="MM/YY" required oninput="updateCardPreview()" onfocus="rotateCard(false)">
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="cvv">CVV Code</label>
                                        <div class="input-group has-toggle">
                                            <span class="input-icon"><i class="fa-solid fa-lock"></i></span>
                                            <input type="password" id="cvv" name="cvv" class="form-control" placeholder="123" maxlength="4" required oninput="updateCardPreview()" onfocus="rotateCard(true)" onblur="rotateCard(false)">
                                            <span class="password-toggle" onclick="togglePasswordVisibility('cvv', 'cvv-toggle-icon')">
                                                <i class="fa-solid fa-eye" id="cvv-toggle-icon"></i>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Coupon and Discount application -->
                            <div style="margin-top: 30px; border-top: 1px solid var(--border-light); padding-top: 20px;">
                                <h4 style="margin-bottom: 15px;"><i class="fa-solid fa-tags"></i> Coupon Code</h4>
                                <div style="display:flex; gap:10px;">
                                    <div class="input-group">
                                        <span class="input-icon"><i class="fa-solid fa-tag"></i></span>
                                        <input type="text" id="coupon_code" name="coupon_code" class="form-control" placeholder="E.g. GOLDEN20" style="text-transform: uppercase;">
                                    </div>
                                    <button type="button" class="btn btn-outline-gold" onclick="applyCouponCode()">Apply</button>
                                </div>
                                <span id="coupon-feedback-msg" style="font-size:0.8rem; display:none; margin-top:8px;"></span>
                            </div>

                            <div style="display:flex; justify-content:space-between; margin-top:35px; gap:15px;">
                                <button type="button" class="btn btn-outline-gold btn-sm" onclick="switchStep(2)">&lt; Back</button>
                                <button type="submit" class="btn btn-gold btn-sm" style="flex-grow:1;"><i class="fa-solid fa-shield-halved"></i> Complete Reservation</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Right Side: Booking Cost summary -->
            <div>
                <div class="summary-card" style="position: sticky; top: 110px;">
                    <div class="summary-header">
                        <h3>Stay Summary</h3>
                    </div>

                    <div class="summary-room-info">
                        <img src="<?php echo BASE_URL . $room['image_path']; ?>" alt="Room Image" class="summary-room-img">
                        <div class="summary-room-name">
                            <span>Room <?php echo htmlspecialchars($room['room_number']); ?></span>
                            <h4><?php echo htmlspecialchars($room['type']); ?> Room</h4>
                        </div>
                    </div>

                    <div class="summary-details-list">
                        <div class="summary-row">
                            <span>Check-In Date:</span>
                            <span><strong><?php echo formatDate($checkIn); ?></strong></span>
                        </div>
                        <div class="summary-row">
                            <span>Check-Out Date:</span>
                            <span><strong><?php echo formatDate($checkOut); ?></strong></span>
                        </div>
                        <div class="summary-row">
                            <span>Nights Count:</span>
                            <span><?php echo $nights; ?> Nights</span>
                        </div>
                        <div class="summary-row">
                            <span>Base Stay Cost:</span>
                            <span class="rate-converted" data-price="<?php echo calculateDynamicRoomPrice($pdo, $roomId, $checkIn, $checkOut); ?>"><?php echo CURRENCY . number_format(calculateDynamicRoomPrice($pdo, $roomId, $checkIn, $checkOut), 2); ?></span>
                        </div>
                        <div class="summary-row" id="summary-addons-row" style="display:none;">
                            <span>Add-ons Cost:</span>
                            <span id="summary-addons-disp">$0.00</span>
                        </div>
                        <div class="summary-row" id="summary-discount-row" style="display:none; color: var(--success);">
                            <span>Coupon Discount:</span>
                            <span id="summary-discount-disp">-$0.00</span>
                        </div>
                        <div class="summary-row total">
                            <span>Total Price:</span>
                            <span id="summary-total-disp" data-price="<?php echo calculateDynamicRoomPrice($pdo, $roomId, $checkIn, $checkOut); ?>"><?php echo CURRENCY . number_format(calculateDynamicRoomPrice($pdo, $roomId, $checkIn, $checkOut), 2); ?></span>
                        </div>
                    </div>

                    <div style="background-color: var(--bg-primary); padding: 15px; border-radius: var(--border-radius-sm); border: 1px solid var(--border-light); font-size: 0.85rem; color: var(--text-muted); margin-top: 15px;">
                        <p><i class="fa-solid fa-lock" style="color: var(--accent-gold); margin-right: 5px;"></i> SSL-Encrypted transaction. All simulations are sandboxed.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
// Step Switching Wizard logic
function switchStep(stepNum) {
    // Hide all step content panels
    document.querySelectorAll('.checkout-step-content').forEach(c => {
        c.classList.remove('active');
    });
    
    // De-activate all tab buttons
    document.querySelectorAll('.checkout-tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    
    // Show selected step panel
    const selectedStepPanel = document.getElementById('checkout-step-' + stepNum);
    const selectedTabBtn = document.getElementById('tab-btn-' + stepNum);
    
    if (selectedStepPanel && selectedTabBtn) {
        selectedStepPanel.classList.add('active');
        selectedTabBtn.classList.add('active');
    }
}

// Payment method visual selectors
function selectPaymentMethod(methodName) {
    document.querySelectorAll('.payment-method-option').forEach(opt => {
        opt.classList.remove('active');
    });
    
    const inputFields = document.getElementById('credit-card-fields');
    const visualizer = document.querySelector('.card-preview-container');
    const cardNumInput = document.getElementById('card_number');
    const expiryInput = document.getElementById('expiry');
    const cvvInput = document.getElementById('cvv');
    
    if (methodName === 'Credit Card') {
        if (inputFields) inputFields.style.display = 'block';
        if (visualizer) visualizer.style.display = 'block';
        
        // Select matching radio
        document.getElementById('pay-opt-cc').classList.add('active');
        document.querySelector('input[value="Credit Card"]').checked = true;
        
        cardNumInput.setAttribute('required', 'required');
        expiryInput.setAttribute('required', 'required');
        cvvInput.setAttribute('required', 'required');
    } else {
        if (inputFields) inputFields.style.display = 'none';
        if (visualizer) visualizer.style.display = 'none';
        
        if (methodName === 'PayPal') {
            document.getElementById('pay-opt-pp').classList.add('active');
            document.querySelector('input[value="PayPal"]').checked = true;
        } else {
            document.getElementById('pay-opt-crypto').classList.add('active');
            document.querySelector('input[value="Crypto"]').checked = true;
        }
        
        cardNumInput.removeAttribute('required');
        expiryInput.removeAttribute('required');
        cvvInput.removeAttribute('required');
    }
}

// Recalculate Stay Add-ons and Final Totals in JS
let couponDiscountPct = 0;
let couponDiscountFixed = 0;
let minSpendRequired = 0;

function recalculateTotals() {
    const basePrice = parseFloat(document.getElementById('base-stay-price').value);
    
    // Sum checked addons
    let addonsTotal = 0;
    document.querySelectorAll('.addon-checkbox:checked').forEach(chk => {
        addonsTotal += parseFloat(chk.getAttribute('data-price') || 0);
    });
    
    const subtotal = basePrice + addonsTotal;
    let discount = 0;
    
    // Apply coupon logic
    if (subtotal >= minSpendRequired) {
        if (couponDiscountPct > 0) {
            discount = subtotal * (couponDiscountPct / 100);
        } else if (couponDiscountFixed > 0) {
            discount = couponDiscountFixed;
        }
    }
    
    const finalTotal = Math.max(0, subtotal - discount);
    
    // Update DOM summary nodes
    const addonsRow = document.getElementById('summary-addons-row');
    const addonsDisp = document.getElementById('summary-addons-disp');
    
    if (window.convertPrice) {
        if (addonsTotal > 0) {
            addonsRow.style.display = 'flex';
            addonsDisp.innerText = window.convertPrice(addonsTotal).formatted;
        } else {
            addonsRow.style.display = 'none';
        }
        
        const discountRow = document.getElementById('summary-discount-row');
        const discountDisp = document.getElementById('summary-discount-disp');
        if (discount > 0) {
            discountRow.style.display = 'flex';
            discountDisp.innerText = '-' + window.convertPrice(discount).formatted;
        } else {
            discountRow.style.display = 'none';
        }
        
        const totalDisp = document.getElementById('summary-total-disp');
        totalDisp.innerText = window.convertPrice(finalTotal).formatted;
        totalDisp.setAttribute('data-price', finalTotal.toFixed(2));
    } else {
        if (addonsTotal > 0) {
            addonsRow.style.display = 'flex';
            addonsDisp.innerText = `$${addonsTotal.toFixed(2)}`;
        } else {
            addonsRow.style.display = 'none';
        }
        
        const discountRow = document.getElementById('summary-discount-row');
        const discountDisp = document.getElementById('summary-discount-disp');
        if (discount > 0) {
            discountRow.style.display = 'flex';
            discountDisp.innerText = `-$${discount.toFixed(2)}`;
        } else {
            discountRow.style.display = 'none';
        }
        
        const totalDisp = document.getElementById('summary-total-disp');
        totalDisp.innerText = `$${finalTotal.toFixed(2)}`;
        totalDisp.setAttribute('data-price', finalTotal.toFixed(2));
    }
}

// Expose calculateBookingCost on checkout page
window.calculateBookingCost = recalculateTotals;

// 3D Credit Card Rotation on Focus
function rotateCard(isBackActive) {
    const cardEl = document.getElementById('card-3d-visualizer');
    if (!cardEl) return;
    if (isBackActive) {
        cardEl.classList.add('flipped');
    } else {
        cardEl.classList.remove('flipped');
    }
}

// Update Credit Card Display text based on input keypresses
function updateCardPreview() {
    const numInput = document.getElementById('card_number').value;
    const nameDisp = document.getElementById('card-name-disp');
    const numDisp = document.getElementById('card-num-disp');
    const expiryInput = document.getElementById('expiry').value;
    const expiryDisp = document.getElementById('card-expiry-disp');
    const cvvInput = document.getElementById('cvv').value;
    const cvvDisp = document.getElementById('card-cvv-disp');
    
    // Card formatting
    let formattedNum = numInput.replace(/\D/g, '');
    formattedNum = formattedNum.replace(/(.{4})/g, '$1 ').trim();
    
    numDisp.innerText = formattedNum || '•••• •••• •••• ••••';
    expiryDisp.innerText = expiryInput || 'MM/YY';
    cvvDisp.innerText = cvvInput || '•••';
    
    // Check Luhn check on typing only when sufficient card length (16 digits) is reached
    const digitsOnly = numInput.replace(/\D/g, '');
    const luhnError = document.getElementById('luhn-error-msg');
    
    if (digitsOnly.length >= 16) {
        if (!validateLuhn(digitsOnly)) {
            luhnError.style.display = 'block';
        } else {
            luhnError.style.display = 'none';
        }
    } else {
        // Do not validate prematurely while the user is typing
        luhnError.style.display = 'none';
    }
}

// Handle credit card focus loss (blur event)
function handleCardBlur() {
    rotateCard(false);
    const numInput = document.getElementById('card_number').value.replace(/\D/g, '');
    const luhnError = document.getElementById('luhn-error-msg');
    if (numInput.length > 0) {
        if (numInput.length < 15 || !validateLuhn(numInput)) {
            luhnError.style.display = 'block';
        } else {
            luhnError.style.display = 'none';
        }
    } else {
        luhnError.style.display = 'none';
    }
}

// Luhn Algorithm Card Checker
function validateLuhn(cardNumber) {
    let sum = 0;
    let shouldDouble = false;
    
    for (let i = cardNumber.length - 1; i >= 0; i--) {
        let digit = parseInt(cardNumber.charAt(i));
        
        if (shouldDouble) {
            digit *= 2;
            if (digit > 9) digit -= 9;
        }
        
        sum += digit;
        shouldDouble = !shouldDouble;
    }
    
    return (sum % 10) === 0;
}

// Form submission handler for Luhn check
document.addEventListener('DOMContentLoaded', function() {
    const checkoutForm = document.getElementById('checkout-form');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function(e) {
            const ccOption = document.querySelector('input[name="payment_method"]:checked');
            if (ccOption && ccOption.value === 'Credit Card') {
                const numInput = document.getElementById('card_number').value.replace(/\D/g, '');
                const luhnError = document.getElementById('luhn-error-msg');
                if (numInput.length < 15 || !validateLuhn(numInput)) {
                    luhnError.style.display = 'block';
                    e.preventDefault();
                    alert("Please enter a valid credit card number matching the Luhn algorithm.");
                    document.getElementById('card_number').scrollIntoView({ behavior: 'smooth' });
                    return false;
                }
            }
        });
    }
});

// Validate Coupon codes dynamically via simulated check
const couponDb = {
    'GOLDEN20': { type: 'percentage', val: 20, min: 100 },
    'CELESTIAL15': { type: 'percentage', val: 15, min: 50 },
    'FLAT50': { type: 'fixed', val: 50, min: 200 }
};

function applyCouponCode() {
    const code = document.getElementById('coupon_code').value.toUpperCase().trim();
    const feedback = document.getElementById('coupon-feedback-msg');
    
    if (couponDb[code]) {
        const item = couponDb[code];
        minSpendRequired = item.min;
        
        if (item.type === 'percentage') {
            couponDiscountPct = item.val;
            couponDiscountFixed = 0;
            feedback.innerHTML = `<i class="fa-solid fa-circle-check"></i> Coupon applied! <b>${item.val}% off</b> stay package.`;
            feedback.style.color = 'var(--success)';
        } else {
            couponDiscountFixed = item.val;
            couponDiscountPct = 0;
            feedback.innerHTML = `<i class="fa-solid fa-circle-check"></i> Coupon applied! <b>$${item.val}.00 flat discount</b>.`;
            feedback.style.color = 'var(--success)';
        }
        feedback.style.display = 'block';
        recalculateTotals();
    } else {
        minSpendRequired = 0;
        couponDiscountPct = 0;
        couponDiscountFixed = 0;
        feedback.innerHTML = `<i class="fa-solid fa-circle-xmark"></i> Invalid coupon code entered.`;
        feedback.style.color = 'var(--danger)';
        feedback.style.display = 'block';
        recalculateTotals();
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
