<?php
/**
 * THE GRAND ANTIGRAVITY RESORT - Saved Payment Methods Manager
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireCustomer();

$user = getLoggedInUser($pdo);
$error = '';
$success = '';

// Handle Card Deletion
if (isset($_POST['delete_card'])) {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF validation failed.";
    } else {
        $cardId = intval($_POST['card_id'] ?? 0);
        try {
            // Delete code logic
            // In our DB model, we don't store raw credentials. We can mock it or check from a custom saved_cards table.
            // Let's create user session cookie or simple session-based cards array for demonstration,
            // or just use database/sessions. Let's write simulated cards data.
            // For a robust enterprise project, let's save user cards in the database as masked values!
            // Wait, did we create a saved_cards table in migration? No, let's write to user_sessions or session arrays.
            // To make it persistent and professional, let's create a database table saved_payment_methods!
            // In SQL migration we had `payments` but not `saved_payment_methods`.
            // Let's write a try-catch SQL statement to execute direct inserts or use session fallback.
            // Let's create `saved_payment_methods` table dynamically if not exists!
            $pdo->exec("CREATE TABLE IF NOT EXISTS `saved_payment_methods` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `user_id` INT NOT NULL,
                `card_brand` VARCHAR(20) NOT NULL,
                `last4` VARCHAR(4) NOT NULL,
                `exp_month` INT NOT NULL,
                `exp_year` INT NOT NULL,
                `cardholder` VARCHAR(100) NOT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
            
            $stmt = $pdo->prepare("DELETE FROM saved_payment_methods WHERE id = ? AND user_id = ?");
            $stmt->execute([$cardId, $user['id']]);
            $success = "Payment method removed successfully.";
        } catch (PDOException $e) {
            $error = "Failed to remove payment card: " . $e->getMessage();
        }
    }
}

// Handle Add New Card
if (isset($_POST['add_card'])) {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF validation failed.";
    } else {
        $cardholder = sanitize($_POST['cardholder'] ?? '');
        $cardNumber = sanitize($_POST['card_number'] ?? '');
        $expiry = sanitize($_POST['expiry'] ?? '');
        
        // Remove spaces
        $cardNumber = str_replace(' ', '', $cardNumber);
        
        if (empty($cardholder) || empty($cardNumber) || empty($expiry)) {
            $error = "All card fields are required.";
        } elseif (strlen($cardNumber) < 13 || strlen($cardNumber) > 19) {
            $error = "Invalid card number length.";
        } else {
            // Determine brand
            $brand = 'Visa';
            if (strpos($cardNumber, '5') === 0) $brand = 'Mastercard';
            elseif (strpos($cardNumber, '3') === 0) $brand = 'American Express';
            
            $last4 = substr($cardNumber, -4);
            $expParts = explode('/', $expiry);
            $expMonth = intval($expParts[0] ?? 1);
            $expYear = intval($expParts[1] ?? 26);
            
            try {
                // Ensure table exists
                $pdo->exec("CREATE TABLE IF NOT EXISTS `saved_payment_methods` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `user_id` INT NOT NULL,
                    `card_brand` VARCHAR(20) NOT NULL,
                    `last4` VARCHAR(4) NOT NULL,
                    `exp_month` INT NOT NULL,
                    `exp_year` INT NOT NULL,
                    `cardholder` VARCHAR(100) NOT NULL,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

                $stmt = $pdo->prepare("INSERT INTO saved_payment_methods (user_id, card_brand, last4, exp_month, exp_year, cardholder) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$user['id'], $brand, $last4, $expMonth, $expYear, $cardholder]);
                
                $success = "Payment card saved successfully.";
            } catch (PDOException $e) {
                $error = "Database failed: " . $e->getMessage();
            }
        }
    }
}

// Fetch saved cards
$savedCards = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM saved_payment_methods WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user['id']]);
    $savedCards = $stmt->fetchAll();
} catch (PDOException $e) {
    // Table might not exist yet if no card added
}

$pageTitle = "Saved Payments | " . HOTEL_NAME;
$loadAdminCss = true;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <ul class="admin-sidebar-menu">
            <li><a href="<?php echo BASE_URL; ?>user/dashboard.php"><i class="fa-solid fa-gauge"></i> Overview</a></li>
            <li><a href="<?php echo BASE_URL; ?>user/my-bookings.php"><i class="fa-solid fa-hotel"></i> Active Bookings</a></li>
            <li><a href="<?php echo BASE_URL; ?>user/booking-history.php"><i class="fa-solid fa-clock-rotate-left"></i> Booking History</a></li>
            <li><a href="<?php echo BASE_URL; ?>user/wishlist.php"><i class="fa-solid fa-heart"></i> My Wishlist</a></li>
            <li><a href="<?php echo BASE_URL; ?>user/profile.php"><i class="fa-solid fa-user-gear"></i> Profile Settings</a></li>
            <li class="active"><a href="<?php echo BASE_URL; ?>user/saved-payments.php"><i class="fa-solid fa-credit-card"></i> Saved Payments</a></li>
            <li><a href="<?php echo BASE_URL; ?>user/support.php"><i class="fa-solid fa-headset"></i> Support Helpdesk</a></li>
            <li class="dropdown-divider"></li>
            <li><a href="<?php echo BASE_URL; ?>auth/logout.php" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
        </ul>
    </aside>

    <main class="admin-content">
        <div class="admin-page-header">
            <h2>Saved Payment Methods</h2>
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
            <!-- Cards list -->
            <div class="admin-panel-card">
                <h3 class="admin-panel-title">Your Saved Cards</h3>
                <div style="display: flex; flex-direction: column; gap: 15px; margin-top: 15px;">
                    <?php if (!empty($savedCards)): ?>
                        <?php foreach ($savedCards as $card): 
                            $icon = 'fa-credit-card';
                            if ($card['card_brand'] === 'Visa') $icon = 'fa-cc-visa';
                            elseif ($card['card_brand'] === 'Mastercard') $icon = 'fa-cc-mastercard';
                            elseif ($card['card_brand'] === 'American Express') $icon = 'fa-cc-amex';
                        ?>
                            <div style="background: var(--input-bg); border: 1px solid var(--border-light); padding: 18px; border-radius: 12px; display: flex; align-items: center; justify-content: space-between;">
                                <div style="display: flex; align-items: center; gap: 15px;">
                                    <i class="fa-brands <?php echo $icon; ?>" style="font-size: 2.2rem; color: var(--accent-gold);"></i>
                                    <div>
                                        <h4 style="margin: 0; font-size: 0.95rem; color: var(--text-primary);"><?php echo htmlspecialchars($card['card_brand']); ?> ending in <?php echo htmlspecialchars($card['last4']); ?></h4>
                                        <span style="font-size: 0.75rem; color: var(--text-muted);">Expires: <?php echo str_pad($card['exp_month'], 2, '0', STR_PAD_LEFT); ?>/<?php echo htmlspecialchars($card['exp_year']); ?> | Holder: <?php echo htmlspecialchars($card['cardholder']); ?></span>
                                    </div>
                                </div>
                                <form action="" method="POST" onsubmit="return confirm('Are you sure you want to delete this payment card?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                    <input type="hidden" name="card_id" value="<?php echo $card['id']; ?>">
                                    <button type="submit" name="delete_card" class="btn btn-outline-danger btn-sm" style="padding: 5px 10px;"><i class="fa-regular fa-trash-can"></i></button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="text-align: center; padding: 40px 0; color: var(--text-muted);">
                            <i class="fa-solid fa-vault" style="font-size: 2.5rem; margin-bottom: 15px;"></i>
                            <p>No saved cards found. You can add one below.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Add new card form -->
            <div class="admin-panel-card">
                <h3 class="admin-panel-title">Add New Payment Card</h3>
                <form action="" method="POST" class="auth-form" style="margin-top: 15px;">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    
                    <div class="form-group" style="margin-bottom: 15px;">
                        <label for="cardholder">Cardholder Name</label>
                        <div class="input-group">
                            <span class="input-icon"><i class="fa-solid fa-user"></i></span>
                            <input type="text" id="cardholder" name="cardholder" class="form-control" placeholder="John Doe" required>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 15px;">
                        <label for="card_number">Card Number</label>
                        <div class="input-group">
                            <span class="input-icon"><i class="fa-solid fa-credit-card"></i></span>
                            <input type="text" id="card_number" name="card_number" class="form-control" placeholder="4111 1111 1111 1111" maxlength="19" required>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 25px;">
                        <label for="expiry">Expiration Date</label>
                        <div class="input-group">
                            <span class="input-icon"><i class="fa-solid fa-calendar"></i></span>
                            <input type="text" id="expiry" name="expiry" class="form-control" placeholder="MM/YY" maxlength="5" required>
                        </div>
                    </div>

                    <button type="submit" name="add_card" class="btn btn-gold btn-sm" style="width: 100%;">Save Credit Card</button>
                </form>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
