<?php
/**
 * THE GRAND ANTIGRAVITY RESORT - Food & Beverage POS & Kitchen Operations Console
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(['admin', 'manager', 'receptionist']);

$userRole = $_SESSION['user_role'] ?? '';
$error = '';
$success = '';

// Handle Table Status Changes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_table') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF validation failed.";
    } else {
        $tableId = intval($_POST['table_id'] ?? 0);
        $status = sanitize($_POST['status'] ?? 'available');
        
        try {
            $stmt = $pdo->prepare("UPDATE restaurant_tables SET status = ? WHERE id = ?");
            $stmt->execute([$status, $tableId]);
            $success = "Table status updated successfully.";
            logActivity($pdo, 'POS Table Updated', "Table $tableId set to $status.");
        } catch (PDOException $e) {
            $error = "Failed to update table: " . $e->getMessage();
        }
    }
}

// Handle Placing a Kitchen Order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'place_order') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF validation failed.";
    } else {
        $tableId = intval($_POST['table_id'] ?? 0);
        $items = $_POST['items'] ?? []; // Array of [menu_item_id => qty]
        
        if (empty($items)) {
            $error = "No dishes selected for the order.";
        } else {
            try {
                $pdo->beginTransaction();
                
                // 1. Create order
                $stmt = $pdo->prepare("INSERT INTO kitchen_orders (table_id, status) VALUES (?, 'pending')");
                $stmt->execute([$tableId ?: null]);
                $orderId = $pdo->lastInsertId();
                
                // Update table status to occupied if assigned
                if ($tableId > 0) {
                    $stmt = $pdo->prepare("UPDATE restaurant_tables SET status = 'occupied' WHERE id = ?");
                    $stmt->execute([$tableId]);
                }
                
                // 2. Add items
                $totalOrderPrice = 0;
                foreach ($items as $itemId => $qty) {
                    $qty = intval($qty);
                    if ($qty > 0) {
                        // Fetch item price
                        $stmt = $pdo->prepare("SELECT price FROM restaurant_menu WHERE id = ?");
                        $stmt->execute([$itemId]);
                        $price = $stmt->fetchColumn();
                        
                        $subtotal = $qty * $price;
                        $totalOrderPrice += $subtotal;
                        
                        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, menu_item_id, quantity, subtotal) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$orderId, $itemId, $qty, $subtotal]);
                    }
                }
                
                // 3. Update total amount
                $stmt = $pdo->prepare("UPDATE kitchen_orders SET total_amount = ? WHERE id = ?");
                $stmt->execute([$totalOrderPrice, $orderId]);
                
                $pdo->commit();
                $success = "POS Kitchen Order #$orderId dispatched successfully.";
                logActivity($pdo, 'POS Kitchen Order Created', "Order #$orderId placed for Table $tableId.");
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = "Failed to place order: " . $e->getMessage();
            }
        }
    }
}

// Handle Order Status Update (e.g. Ready, Served)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_order') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF validation failed.";
    } else {
        $orderId = intval($_POST['order_id'] ?? 0);
        $status = sanitize($_POST['status'] ?? 'pending');
        
        try {
            $stmt = $pdo->prepare("UPDATE kitchen_orders SET status = ? WHERE id = ?");
            $stmt->execute([$status, $orderId]);
            $success = "Order status updated successfully.";
            logActivity($pdo, 'POS Order Updated', "Kitchen Order #$orderId status set to $status.");
        } catch (PDOException $e) {
            $error = "Failed to update order: " . $e->getMessage();
        }
    }
}

// Load Tables, Menu and Active Orders
try {
    // Ensure mock data exists for demonstration if tables are empty
    $tablesCount = $pdo->query("SELECT COUNT(*) FROM restaurant_tables")->fetchColumn();
    if ($tablesCount == 0) {
        $pdo->exec("INSERT INTO restaurant_tables (branch_id, table_number, seating_capacity, status) VALUES 
            (1, 'Table 1', 2, 'available'),
            (1, 'Table 2', 4, 'available'),
            (1, 'Table 3', 4, 'reserved'),
            (1, 'Table 4', 6, 'occupied'),
            (1, 'Bar Stand 1', 1, 'available'),
            (1, 'Bar Stand 2', 1, 'available')
        ");
    }

    $menuCount = $pdo->query("SELECT COUNT(*) FROM restaurant_menu")->fetchColumn();
    if ($menuCount == 0) {
        $pdo->exec("INSERT INTO restaurant_menu (branch_id, name, category, price, is_available) VALUES 
            (1, 'Grand Antigravity Lobster Thermidor', 'Mains', 75.00, 1),
            (1, 'A5 Miyazaki Wagyu Fillet', 'Mains', 120.00, 1),
            (1, 'Caviar Oscietra Toast', 'Appetizers', 95.00, 1),
            (1, 'Valrhona Chocolate Soufflé', 'Desserts', 18.00, 1),
            (1, 'Dom Pérignon Vintage Champagne', 'Drinks', 350.00, 1),
            (1, 'Antigravity Premium Gold Elixir Cocktail', 'Drinks', 30.00, 1)
        ");
    }

    $tables = $pdo->query("SELECT * FROM restaurant_tables ORDER BY table_number ASC")->fetchAll();
    $menuItems = $pdo->query("SELECT * FROM restaurant_menu WHERE is_available = 1 ORDER BY category, name ASC")->fetchAll();
    
    // Load kitchen orders
    $orders = $pdo->query("
        SELECT ko.*, rt.table_number,
               GROUP_CONCAT(CONCAT(rm.name, ' x', oi.quantity) SEPARATOR ', ') as item_summary
        FROM kitchen_orders ko
        LEFT JOIN restaurant_tables rt ON ko.table_id = rt.id
        JOIN order_items oi ON oi.order_id = ko.id
        JOIN restaurant_menu rm ON oi.menu_item_id = rm.id
        GROUP BY ko.id
        ORDER BY ko.created_at DESC
        LIMIT 15
    ")->fetchAll();

} catch (PDOException $e) {
    die("Database retrieval error: " . $e->getMessage());
}

$pageTitle = "Restaurant & POS Operations | Staff Console";
$loadAdminCss = true;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="admin-layout">
    <?php 
    $activePage = 'restaurant';
    require_once __DIR__ . '/../includes/sidebar.php'; 
    ?>

    <!-- Content Panel -->
    <main class="admin-content">
        <div class="admin-page-header">
            <h2>Food & Beverage POS Portal</h2>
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

        <!-- POS Dining Tables Grid -->
        <div class="admin-panel-card">
            <h3 class="admin-panel-title"><i class="fa-solid fa-chair"></i> Dining Room Tables Layout</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-top: 15px;">
                <?php foreach ($tables as $t): 
                    $cardColor = 'rgba(16,185,129,0.06)';
                    $borderColor = 'rgba(16,185,129,0.3)';
                    if ($t['status'] === 'occupied') {
                        $cardColor = 'rgba(239,68,68,0.06)';
                        $borderColor = 'rgba(239,68,68,0.3)';
                    } elseif ($t['status'] === 'reserved') {
                        $cardColor = 'rgba(245,158,11,0.06)';
                        $borderColor = 'rgba(245,158,11,0.3)';
                    }
                ?>
                    <div style="background: <?php echo $cardColor; ?>; border: 1px solid <?php echo $borderColor; ?>; border-radius: 12px; padding: 20px; text-align: center;">
                        <h4 style="margin: 0; color: var(--text-primary);"><?php echo htmlspecialchars($t['table_number']); ?></h4>
                        <span style="font-size: 0.75rem; color: var(--text-muted); display: block; margin-top: 5px;">Capacity: <?php echo $t['seating_capacity']; ?> seats</span>
                        
                        <span class="badge badge-<?php echo ($t['status'] === 'available') ? 'confirmed' : (($t['status'] === 'occupied') ? 'failed' : 'pending'); ?>" style="margin-top: 10px; font-size: 0.7rem; text-transform: uppercase;">
                            <?php echo htmlspecialchars($t['status']); ?>
                        </span>

                        <div style="margin-top: 20px; display: flex; gap: 8px; justify-content: center;">
                            <form action="" method="POST" style="margin: 0;">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <input type="hidden" name="action" value="update_table">
                                <input type="hidden" name="table_id" value="<?php echo $t['id']; ?>">
                                <select name="status" class="form-control" onchange="this.form.submit()" style="font-size: 0.75rem; padding: 5px 10px; height: auto; width: 110px;">
                                    <option value="">Change Status</option>
                                    <option value="available">Available</option>
                                    <option value="occupied">Occupied</option>
                                    <option value="reserved">Reserved</option>
                                </select>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="grid-2">
            <!-- Kitchen Order Dispatch Form -->
            <div class="admin-panel-card">
                <h3 class="admin-panel-title"><i class="fa-solid fa-cart-plus"></i> Place Kitchen Order</h3>
                <form action="" method="POST" class="auth-form" style="margin-top: 15px;">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <input type="hidden" name="action" value="place_order">

                    <div class="form-group">
                        <label for="order_table_id">Select Dining Table</label>
                        <select id="order_table_id" name="table_id" class="form-control" required>
                            <option value="">-- No Table (Takeaway) --</option>
                            <?php foreach ($tables as $t): ?>
                                <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['table_number']); ?> (<?php echo htmlspecialchars($t['status']); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <h4 style="margin: 20px 0 10px; font-size: 0.85rem; text-transform: uppercase; color: var(--accent-gold);">Resort Fine Dining Menu</h4>
                    <div style="display: flex; flex-direction: column; gap: 12px; max-height: 250px; overflow-y: auto; padding-right: 5px;">
                        <?php foreach ($menuItems as $item): ?>
                            <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-light); padding-bottom: 8px;">
                                <div>
                                    <span style="font-size: 0.9rem; font-weight: 600; display: block; color: var(--text-primary);"><?php echo htmlspecialchars($item['name']); ?></span>
                                    <span style="font-size: 0.75rem; color: var(--accent-gold); font-weight: bold;"><?php echo CURRENCY . number_format($item['price'], 2); ?></span>
                                </div>
                                <input type="number" name="items[<?php echo $item['id']; ?>]" class="form-control" min="0" max="10" value="0" style="width: 60px; text-align: center; padding: 4px;">
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <button type="submit" class="btn btn-gold btn-sm" style="width: 100%; margin-top: 20px;"><i class="fa-solid fa-paper-plane"></i> Dispatch to Kitchen</button>
                </form>
            </div>

            <!-- Active Kitchen Orders Board -->
            <div class="admin-panel-card">
                <h3 class="admin-panel-title"><i class="fa-solid fa-fire-burner"></i> Kitchen Orders Queue</h3>
                <div style="display: flex; flex-direction: column; gap: 15px; margin-top: 15px;">
                    <?php if (!empty($orders)): ?>
                        <?php foreach ($orders as $order): 
                            $badgeColor = 'pending';
                            if ($order['status'] === 'cooking') $badgeColor = 'warning';
                            elseif ($order['status'] === 'ready') $badgeColor = 'confirmed';
                            elseif ($order['status'] === 'served') $badgeColor = 'primary';
                        ?>
                            <div style="background: var(--input-bg); border: 1px solid var(--border-light); padding: 15px; border-radius: 10px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-light); padding-bottom: 8px; margin-bottom: 8px;">
                                    <strong style="color: var(--text-primary);">Order #<?php echo $order['id']; ?></strong>
                                    <span style="font-size: 0.8rem; color: var(--accent-gold);"><?php echo htmlspecialchars($order['table_number'] ?: 'Takeaway'); ?></span>
                                </div>
                                <p style="font-size: 0.85rem; color: var(--text-muted); line-height: 1.4;"><?php echo htmlspecialchars($order['item_summary']); ?></p>
                                
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 12px;">
                                    <span class="badge badge-<?php echo $badgeColor; ?>" style="font-size: 0.65rem; text-transform: uppercase;"><?php echo htmlspecialchars($order['status']); ?></span>
                                    
                                    <form action="" method="POST" style="margin: 0; display: flex; gap: 5px;">
                                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                        <input type="hidden" name="action" value="update_order">
                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                        <select name="status" class="form-control" onchange="this.form.submit()" style="font-size: 0.75rem; padding: 4px 8px; height: auto;">
                                            <option value="">Update Status</option>
                                            <option value="pending">Pending</option>
                                            <option value="cooking">Cooking</option>
                                            <option value="ready">Ready</option>
                                            <option value="served">Served</option>
                                        </select>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="text-align: center; padding: 45px 0; color: var(--text-muted);">
                            <i class="fa-solid fa-bell-concierge" style="font-size: 2.2rem; margin-bottom: 15px;"></i>
                            <p>No active kitchen orders right now.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
