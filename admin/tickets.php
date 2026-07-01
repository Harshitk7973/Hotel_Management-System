<?php
/**
 * THE GRAND ANTIGRAVITY RESORT - Guest Support Tickets Administration Console
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole(['admin', 'manager', 'receptionist']);

$userRole = $_SESSION['user_role'] ?? '';
$error = '';
$success = '';

// Handle Staff Reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reply_ticket') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF validation failed.";
    } else {
        $ticketId = intval($_POST['ticket_id'] ?? 0);
        $message = sanitize($_POST['message'] ?? '');
        $status = sanitize($_POST['status'] ?? 'replied');
        
        if ($ticketId <= 0 || empty($message)) {
            $error = "Reply message cannot be empty.";
        } else {
            try {
                $pdo->beginTransaction();
                
                // 1. Insert staff reply message
                $stmt = $pdo->prepare("INSERT INTO ticket_messages (ticket_id, sender_id, message) VALUES (?, ?, ?)");
                // We use standard user id in session (which maps to the staff account)
                $stmt->execute([$ticketId, $_SESSION['user_id'], $message]);
                
                // 2. Update ticket status
                $stmt = $pdo->prepare("UPDATE support_tickets SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                $stmt->execute([$status, $ticketId]);
                
                $pdo->commit();
                $success = "Support ticket reply dispatched.";
                logActivity($pdo, 'Support Ticket Replied', "Staff replied to Ticket #$ticketId. Status set to $status.");
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = "Reply failed: " . $e->getMessage();
            }
        }
    }
}

// Handle Close Ticket
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'close_ticket') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF validation failed.";
    } else {
        $ticketId = intval($_POST['ticket_id'] ?? 0);
        try {
            $stmt = $pdo->prepare("UPDATE support_tickets SET status = 'closed', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $stmt->execute([$ticketId]);
            $success = "Support ticket #$ticketId marked as closed.";
            logActivity($pdo, 'Support Ticket Closed', "Ticket #$ticketId closed.");
        } catch (PDOException $e) {
            $error = "Failed to close ticket: " . $e->getMessage();
        }
    }
}

// Fetch all tickets
$tickets = [];
try {
    $tickets = $pdo->query("
        SELECT st.*, u.name as guest_name, u.email as guest_email 
        FROM support_tickets st
        JOIN users u ON st.user_id = u.id
        ORDER BY st.status ASC, st.updated_at DESC
    ")->fetchAll();
} catch (PDOException $e) {
    // Fail silently or handle
}

// Fetch active thread if requested
$activeTicket = null;
$messages = [];
$activeTicketId = intval($_GET['ticket_id'] ?? 0);
if ($activeTicketId > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT st.*, u.name as guest_name, u.email as guest_email 
            FROM support_tickets st
            JOIN users u ON st.user_id = u.id
            WHERE st.id = ?
        ");
        $stmt->execute([$activeTicketId]);
        $activeTicket = $stmt->fetch();
        
        if ($activeTicket) {
            $stmt = $pdo->prepare("
                SELECT tm.*, u.name as sender_name, u.avatar_path, s.name as staff_sender_name 
                FROM ticket_messages tm
                LEFT JOIN users u ON tm.sender_id = u.id
                LEFT JOIN staff s ON tm.sender_id = s.user_id
                WHERE tm.ticket_id = ? 
                ORDER BY tm.created_at ASC
            ");
            $stmt->execute([$activeTicketId]);
            $messages = $stmt->fetchAll();
        }
    } catch (PDOException $e) {
        $error = "Failed to load ticket thread: " . $e->getMessage();
    }
}

$pageTitle = "Support Tickets Desk | Staff Console";
$loadAdminCss = true;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="admin-layout">
    <?php 
    $activePage = 'tickets';
    require_once __DIR__ . '/../includes/sidebar.php'; 
    ?>

    <!-- Content Panel -->
    <main class="admin-content">
        <div class="admin-page-header">
            <h2>Support Ticket Helpdesk</h2>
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

        <div style="display: grid; grid-template-columns: 1.2fr 2fr; gap: 30px; align-items: flex-start;">
            <!-- Left Side: Tickets list panel -->
            <div class="admin-panel-card" style="margin: 0;">
                <h3 class="admin-panel-title">Active Guest Tickets</h3>
                <div style="display: flex; flex-direction: column; gap: 12px; margin-top: 15px; max-height: 550px; overflow-y: auto;">
                    <?php if (!empty($tickets)): ?>
                        <?php foreach ($tickets as $t): 
                            $statusClass = 'pending';
                            if ($t['status'] === 'open') $statusClass = 'warning';
                            elseif ($t['status'] === 'replied') $statusClass = 'confirmed';
                            elseif ($t['status'] === 'closed') $statusClass = 'failed';
                            
                            $isActive = ($t['id'] === $activeTicketId) ? 'border: 1px solid var(--accent-gold);' : '';
                        ?>
                            <a href="?ticket_id=<?php echo $t['id']; ?>" style="text-decoration: none; display: block; background: var(--input-bg); border: 1px solid var(--border-light); padding: 15px; border-radius: 8px; <?php echo $isActive; ?> transition: all 0.25s;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                                    <strong style="color: var(--text-primary); font-size: 0.9rem;">Ticket #<?php echo $t['id']; ?></strong>
                                    <span class="badge badge-<?php echo $statusClass; ?>" style="font-size: 0.6rem; text-transform: uppercase;"><?php echo htmlspecialchars($t['status']); ?></span>
                                </div>
                                <h4 style="font-size: 0.85rem; color: var(--text-primary); margin: 5px 0;"><?php echo htmlspecialchars($t['subject']); ?></h4>
                                <p style="font-size: 0.75rem; color: var(--text-muted);">Guest: <?php echo htmlspecialchars($t['guest_name']); ?></p>
                                <span style="font-size: 0.65rem; color: var(--text-muted); float: right; margin-top: 5px;">Updated: <?php echo date('d M H:i', strtotime($t['updated_at'])); ?></span>
                                <div style="clear: both;"></div>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="text-align: center; color: var(--text-muted); font-size: 0.85rem; padding: 30px 0;">No guest tickets loaded.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Side: Discussion view thread -->
            <div class="admin-panel-card" style="min-height: 520px; display: flex; flex-direction: column; justify-content: space-between; margin: 0;">
                <?php if ($activeTicket): ?>
                    <div>
                        <div style="border-bottom: 1px solid var(--border-light); padding-bottom: 15px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <h3 style="margin: 0; color: var(--text-primary); font-size: 1.1rem;"><?php echo htmlspecialchars($activeTicket['subject']); ?></h3>
                                <span style="font-size: 0.75rem; color: var(--text-muted);">Guest: <b><?php echo htmlspecialchars($activeTicket['guest_name']); ?></b> (<?php echo htmlspecialchars($activeTicket['guest_email']); ?>)</span>
                            </div>
                            <div style="display: flex; gap: 8px;">
                                <?php if ($activeTicket['status'] !== 'closed'): ?>
                                    <form action="" method="POST" style="margin: 0;">
                                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                        <input type="hidden" name="action" value="close_ticket">
                                        <input type="hidden" name="ticket_id" value="<?php echo $activeTicket['id']; ?>">
                                        <button type="submit" class="btn btn-dark btn-sm" style="color: var(--danger); border-color: rgba(239,68,68,0.2);"><i class="fa-solid fa-folder-closed"></i> Close Ticket</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Chat thread scroll box -->
                        <div style="display: flex; flex-direction: column; gap: 15px; max-height: 380px; overflow-y: auto; padding-right: 5px;">
                            <?php foreach ($messages as $msg): 
                                $isStaff = (!empty($msg['staff_sender_name']));
                                $bubbleBg = $isStaff ? 'rgba(255,255,255,0.03)' : 'rgba(197,168,128,0.08)';
                                $bubbleAlign = $isStaff ? 'align-self: flex-end; margin-left: 40px;' : 'align-self: flex-start; margin-right: 40px;';
                                $borderGold = !$isStaff ? 'border-left: 3px solid var(--accent-gold);' : '';
                            ?>
                                <div style="background: <?php echo $bubbleBg; ?>; <?php echo $bubbleAlign; ?> <?php echo $borderGold; ?> padding: 12px; border-radius: 8px; font-size: 0.85rem;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; font-size: 0.75rem; color: var(--text-muted); gap: 20px;">
                                        <strong><?php echo $isStaff ? htmlspecialchars($msg['staff_sender_name']) . ' (You)' : htmlspecialchars($msg['sender_name']); ?></strong>
                                        <span><?php echo date('d M H:i', strtotime($msg['created_at'])); ?></span>
                                    </div>
                                    <p style="color: var(--text-primary); line-height: 1.4; white-space: pre-line;"><?php echo htmlspecialchars($msg['message']); ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <?php if ($activeTicket['status'] !== 'closed'): ?>
                        <!-- Reply form -->
                        <form action="" method="POST" class="auth-form" style="border-top: 1px solid var(--border-light); padding-top: 15px; margin-top: 20px; display: flex; gap: 10px; align-items: flex-end;">
                            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                            <input type="hidden" name="action" value="reply_ticket">
                            <input type="hidden" name="ticket_id" value="<?php echo $activeTicket['id']; ?>">
                            
                            <div class="form-group" style="flex-grow: 1; margin: 0;">
                                <textarea name="message" class="form-control" rows="2" placeholder="Type reply message..." required style="padding-top: 10px;"></textarea>
                            </div>
                            
                            <div style="display: flex; flex-direction: column; gap: 5px;">
                                <select name="status" class="form-control" style="font-size: 0.75rem; padding: 5px; height: auto;">
                                    <option value="replied">Set: Replied</option>
                                    <option value="open">Set: Open</option>
                                    <option value="closed">Set: Closed</option>
                                </select>
                                <button type="submit" class="btn btn-gold btn-sm" style="width: 100%; height: 35px;"><i class="fa-solid fa-reply"></i> Send</button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div style="text-align: center; border-top: 1px solid var(--border-light); padding-top: 15px; color: var(--text-muted); font-size: 0.8rem;">
                            This ticket is marked as CLOSED. Re-open by sending a reply if needed.
                        </div>
                    <?php endif; ?>

                <?php else: ?>
                    <div style="margin: auto; text-align: center; color: var(--text-muted);">
                        <i class="fa-solid fa-inbox" style="font-size: 3rem; margin-bottom: 15px; color: rgba(255,255,255,0.1);"></i>
                        <h4>Support Ticket Dialogue Box</h4>
                        <p style="margin-top: 10px; font-size: 0.85rem;">Select an active guest ticket from the side ledger to view historical message logs and formulate response replies.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
