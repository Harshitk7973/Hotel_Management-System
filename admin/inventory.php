<?php
/**
 * THE GRAND ANTIGRAVITY RESORT - Central Supply Chain & Inventory Operations Console
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(['admin', 'manager', 'housekeeper', 'maintenance']); // staff authorized for stock checks

$userRole = $_SESSION['user_role'] ?? '';
$error = '';
$success = '';

// Handle Stock Adjustments (Restock / Consume)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'adjust_stock') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF validation failed.";
    } else {
        $itemId = intval($_POST['item_id'] ?? 0);
        $changeQty = intval($_POST['quantity_change'] ?? 0);
        $type = sanitize($_POST['type'] ?? 'in'); // 'in' (restock) or 'out' (consume)
        $remarks = sanitize($_POST['remarks'] ?? '');
        
        if ($itemId <= 0 || $changeQty <= 0) {
            $error = "Please specify a valid item and adjustment quantity.";
        } else {
            try {
                $pdo->beginTransaction();
                
                // Fetch current item details
                $stmt = $pdo->prepare("SELECT name, quantity_in_stock FROM inventory_items WHERE id = ?");
                $stmt->execute([$itemId]);
                $item = $stmt->fetch();
                
                if (!$item) {
                    $pdo->rollBack();
                    $error = "Selected inventory item not found.";
                } else {
                    $finalQty = $item['quantity_in_stock'];
                    if ($type === 'in') {
                        $finalQty += $changeQty;
                    } else {
                        if ($item['quantity_in_stock'] < $changeQty) {
                            $pdo->rollBack();
                            $error = "Insufficient stock on hand to consume this quantity.";
                        } else {
                            $finalQty -= $changeQty;
                        }
                    }
                    
                    if (empty($error)) {
                        // 1. Update quantity
                        $stmt = $pdo->prepare("UPDATE inventory_items SET quantity_in_stock = ? WHERE id = ?");
                        $stmt->execute([$finalQty, $itemId]);
                        
                        // 2. Fetch current staff member ID
                        $stmt = $pdo->prepare("SELECT id FROM staff WHERE user_id = ?");
                        $stmt->execute([$_SESSION['user_id']]);
                        $staffId = $stmt->fetchColumn() ?: null;
                        
                        // 3. Insert transaction log
                        $stmt = $pdo->prepare("INSERT INTO inventory_transactions (item_id, type, quantity, notes, staff_id) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$itemId, $type, $changeQty, $remarks, $staffId]);
                        
                        $pdo->commit();
                        $success = "Stock adjustment for '{$item['name']}' logged successfully. Current on hand: $finalQty.";
                        logActivity($pdo, 'Inventory Adjusted', "Item {$item['name']} adjusted by $changeQty ($type). Hand: $finalQty.");
                    }
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = "Database failed: " . $e->getMessage();
            }
        }
    }
}

// Fetch Inventory Items, Alerts, and Logs
try {
    // Setup Mock Inventory items if empty
    $itemsCount = $pdo->query("SELECT COUNT(*) FROM inventory_items")->fetchColumn();
    if ($itemsCount == 0) {
        $pdo->exec("INSERT INTO inventory_items (branch_id, name, category, quantity_in_stock, low_stock_threshold, unit) VALUES 
            (1, 'Egyptian Cotton Bed Sheets (King)', 'Linen', 120, 20, 'pcs'),
            (1, 'Organic Lavender Aromatherapy Oils', 'Soap', 85, 15, 'bottles'),
            (1, 'Dom Pérignon Champagne Bottles', 'Mini Bar', 45, 10, 'bottles'),
            (1, 'LED Eco Spotlights 12W', 'Cleaning', 12, 15, 'pcs'),
            (1, 'Resort Guest Slippers', 'Linen', 350, 50, 'pairs'),
            (1, 'Luxury Bath Towels Set', 'Towels', 8, 25, 'sets')
        ");
    }

    $items = $pdo->query("SELECT * FROM inventory_items ORDER BY name ASC")->fetchAll();
    
    // Filter Low Stock alerts
    $lowStockItems = [];
    foreach ($items as $item) {
        if ($item['quantity_in_stock'] <= $item['low_stock_threshold']) {
            $lowStockItems[] = $item;
        }
    }

    // Fetch transactions logs
    $transactions = $pdo->query("
        SELECT it.*, ii.name as item_name, ii.unit, s.name as staff_name
        FROM inventory_transactions it
        JOIN inventory_items ii ON it.item_id = ii.id
        LEFT JOIN staff s ON it.staff_id = s.id
        ORDER BY it.created_at DESC
        LIMIT 15
    ")->fetchAll();

} catch (PDOException $e) {
    die("Database retrieval error: " . $e->getMessage());
}

$pageTitle = "Supply Chain & Inventory | Staff Console";
$loadAdminCss = true;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="admin-layout">
    <?php 
    $activePage = 'inventory';
    require_once __DIR__ . '/../includes/sidebar.php'; 
    ?>

    <main class="admin-content">
        <div class="admin-page-header">
            <h2>Resort Inventory & Supply Chain</h2>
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

        <!-- Low Stock Banner Notification -->
        <?php if (!empty($lowStockItems)): ?>
            <div style="background: rgba(239,68,68,0.1); border: 2px solid #ef4444; border-radius: 12px; padding: 20px; margin-bottom: 25px; display: flex; align-items: center; gap: 20px;">
                <i class="fa-solid fa-triangle-exclamation" style="font-size: 2.2rem; color: #ef4444;"></i>
                <div>
                    <h3 style="margin: 0; color: #ef4444; font-size: 1.1rem; font-weight: bold;">CRITICAL LOW STOCK ALERT</h3>
                    <p style="margin: 5px 0 0 0; font-size: 0.85rem; color: var(--text-muted);">
                        The following items have fallen below their safety threshold and require immediate purchase orders: 
                        <strong>
                            <?php 
                            $alertNames = [];
                            foreach ($lowStockItems as $l) {
                                $alertNames[] = htmlspecialchars($l['name']) . ' (' . $l['quantity_in_stock'] . ' ' . $l['unit'] . ')';
                            }
                            echo implode(', ', $alertNames);
                            ?>
                        </strong>.
                    </p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Stock items table -->
        <div class="admin-panel-card">
            <h3 class="admin-panel-title">Current Warehouse Supplies Catalog</h3>
            <div class="table-responsive">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Item Name</th>
                            <th>Category</th>
                            <th>On Hand Stock</th>
                            <th>Safety Threshold</th>
                            <th>Unit Scale</th>
                            <th>Stock Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): 
                            $isLow = ($item['quantity_in_stock'] <= $item['low_stock_threshold']);
                        ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($item['name']); ?></strong></td>
                                <td style="text-transform: capitalize;"><span style="color: var(--text-muted);"><?php echo htmlspecialchars($item['category']); ?></span></td>
                                <td><strong><?php echo $item['quantity_in_stock']; ?></strong></td>
                                <td><?php echo $item['low_stock_threshold']; ?></td>
                                <td><?php echo htmlspecialchars($item['unit']); ?></td>
                                <td>
                                    <?php if ($isLow): ?>
                                        <span class="badge badge-failed" style="font-size: 0.65rem; text-transform: uppercase;">Low Stock</span>
                                    <?php else: ?>
                                        <span class="badge badge-confirmed" style="font-size: 0.65rem; text-transform: uppercase;">Good Stand</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="grid-2">
            <!-- Stock adjustment form -->
            <div class="admin-panel-card">
                <h3 class="admin-panel-title"><i class="fa-solid fa-shuffle"></i> Adjust Stock Balance</h3>
                <form action="" method="POST" class="auth-form" style="margin-top: 15px;">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <input type="hidden" name="action" value="adjust_stock">

                    <div class="form-group">
                        <label for="item_id">Select Supply Item</label>
                        <select id="item_id" name="item_id" class="form-control" required>
                            <option value="">-- Choose Item --</option>
                            <?php foreach ($items as $i): ?>
                                <option value="<?php echo $i['id']; ?>"><?php echo htmlspecialchars($i['name']); ?> (On Hand: <?php echo $i['quantity_in_stock']; ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="grid-2">
                        <div class="form-group">
                            <label for="type">Adjustment Type</label>
                            <select id="type" name="type" class="form-control" required>
                                <option value="in">Restock (+ Add Stock)</option>
                                <option value="out">Consume (- Disburse Stock)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="quantity_change">Adjustment Count</label>
                            <input type="number" id="quantity_change" name="quantity_change" class="form-control" min="1" value="10" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="remarks">Transaction Remarks</label>
                        <input type="text" id="remarks" name="remarks" class="form-control" placeholder="e.g. Periodic room restock, batch purchase refil..." required>
                    </div>

                    <button type="submit" class="btn btn-gold btn-sm" style="width: 100%; margin-top: 15px;"><i class="fa-solid fa-circle-check"></i> Commit Stock Adjustment</button>
                </form>
            </div>

            <!-- Supply Transactions Logs -->
            <div class="admin-panel-card">
                <h3 class="admin-panel-title"><i class="fa-solid fa-clock-rotate-left"></i> Supply Flow Audit Logs</h3>
                <div style="display: flex; flex-direction: column; gap: 15px; margin-top: 15px; max-height: 400px; overflow-y: auto;">
                    <?php if (!empty($transactions)): ?>
                        <?php foreach ($transactions as $tx): 
                            $arrowColor = '#10b981';
                            $arrowIcon = 'fa-arrow-down';
                            if ($tx['type'] === 'out') {
                                $arrowColor = '#ef4444';
                                $arrowIcon = 'fa-arrow-up';
                            }
                        ?>
                            <div style="background: var(--input-bg); border: 1px solid var(--border-light); padding: 12px; border-radius: 10px; display: flex; align-items: center; justify-content: space-between;">
                                <div>
                                    <h4 style="margin: 0; color: var(--text-primary); font-size: 0.9rem;"><?php echo htmlspecialchars($tx['item_name']); ?></h4>
                                    <span style="font-size: 0.75rem; color: var(--text-muted);"><?php echo htmlspecialchars($tx['notes']); ?> | by <b><?php echo htmlspecialchars($tx['staff_name'] ?? 'System'); ?></b></span>
                                </div>
                                <div style="text-align: right;">
                                    <strong style="color: <?php echo $arrowColor; ?>; font-size: 1.1rem; display: block;">
                                        <i class="fa-solid <?php echo $arrowIcon; ?>"></i> 
                                        <?php echo ($tx['type'] === 'in' ? '+' : '-') . $tx['quantity']; ?>
                                    </strong>
                                    <span style="font-size: 0.7rem; color: var(--text-muted);"><?php echo formatDate($tx['created_at']); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="text-align: center; padding: 50px 0; color: var(--text-muted);">
                            <i class="fa-solid fa-boxes-stacked" style="font-size: 2.2rem; margin-bottom: 15px;"></i>
                            <p>No inventory log records found.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
