<?php
/**
 * THE GRAND ANTIGRAVITY RESORT - Guest Support Ticket Desk
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireCustomer();

$user = getLoggedInUser($pdo);
$error = '';
$success = '';

// Handle Create New Ticket
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_ticket') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF validation failed.";
    } else {
        $subject = sanitize($_POST['subject'] ?? '');
        $message = sanitize($_POST['message'] ?? '');
        
        if (empty($subject) || empty($message)) {
            $error = "Subject and initial message are required.";
        } else {
            try {
                $pdo->beginTransaction();
                
                // 1. Insert support ticket
                $stmt = $pdo->prepare("INSERT INTO support_tickets (user_id, subject, status) VALUES (?, ?, 'open')");
                $stmt->execute([$user['id']]);
                $ticketId = $pdo->lastInsertId();
                
                // 2. Insert initial message
                $stmt = $pdo->prepare("INSERT INTO ticket_messages (ticket_id, sender_id, message) VALUES (?, ?, ?)");
                $stmt->execute([$ticketId, $user['id'], $message]);
                
                $pdo->commit();
                $success = "Support ticket #$ticketId opened successfully. Our concierge team will reply shortly.";
                logActivity($pdo, 'Support Ticket Opened', "Ticket #$ticketId opened: $subject.");
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = "Failed to create support ticket: " . $e->getMessage();
            }
        }
    }
}

// Handle Reply to Existing Ticket
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reply_ticket') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF validation failed.";
    } else {
        $ticketId = intval($_POST['ticket_id'] ?? 0);
        $message = sanitize($_POST['message'] ?? '');
        
        if ($ticketId <= 0 || empty($message)) {
            $error = "Message cannot be empty.";
        } else {
            try {
                // Security check: ensure ticket belongs to user
                $stmt = $pdo->prepare("SELECT id FROM support_tickets WHERE id = ? AND user_id = ?");
                $stmt->execute([$ticketId, $user['id']]);
                if (!$stmt->fetch()) {
                    $error = "Unauthorized action.";
                } else {
                    $pdo->beginTransaction();
                    
                    // 1. Insert reply message
                    $stmt = $pdo->prepare("INSERT INTO ticket_messages (ticket_id, sender_id, message) VALUES (?, ?, ?)");
                    $stmt->execute([$ticketId, $user['id'], $message]);
                    
                    // 2. Mark ticket status as open
                    $stmt = $pdo->prepare("UPDATE support_tickets SET status = 'open', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $stmt->execute([$ticketId]);
                    
                    $pdo->commit();
                    $success = "Reply sent successfully.";
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = "Failed to reply: " . $e->getMessage();
            }
        }
    }
}

// Fetch all support tickets for the current user
$tickets = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM support_tickets WHERE user_id = ? ORDER BY updated_at DESC");
    $stmt->execute([$user['id']]);
    $tickets = $stmt->fetchAll();
} catch (PDOException $e) {
    // Table might be missing, run fallback
}

// Handle View Ticket Thread
$activeTicket = null;
$messages = [];
$activeTicketId = intval($_GET['ticket_id'] ?? 0);
if ($activeTicketId > 0) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM support_tickets WHERE id = ? AND user_id = ?");
        $stmt->execute([$activeTicketId, $user['id']]);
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
        $error = "Failed to load messages: " . $e->getMessage();
    }
}

$pageTitle = "Support Tickets | " . HOTEL_NAME;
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
            <li><a href="<?php echo BASE_URL; ?>user/saved-payments.php"><i class="fa-solid fa-credit-card"></i> Saved Payments</a></li>
            <li class="active"><a href="<?php echo BASE_URL; ?>user/support.php"><i class="fa-solid fa-headset"></i> Support Helpdesk</a></li>
            <li class="dropdown-divider"></li>
            <li><a href="<?php echo BASE_URL; ?>auth/logout.php" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
        </ul>
    </aside>

    <main class="admin-content">
        <div class="admin-page-header">
            <h2>Guest Helpdesk & Support tickets</h2>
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

        <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 30px; align-items: flex-start;">
            <!-- Left Side: Tickets List & Create Button -->
            <div>
                <!-- Create new ticket card -->
                <div class="admin-panel-card" style="margin-bottom: 20px;">
                    <h3 class="admin-panel-title">Open New Ticket</h3>
                    <form action="" method="POST" class="auth-form" style="margin-top: 15px;">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="action" value="create_ticket">

                        <div class="form-group">
                            <label for="subject">Ticket Subject</label>
                            <input type="text" id="subject" name="subject" class="form-control" placeholder="e.g. WiFi not connecting, extra towels request" required>
                        </div>
                        <div class="form-group">
                            <label for="message">Detailed Message</label>
                            <textarea id="message" name="message" class="form-control" rows="3" placeholder="Please describe your issue in detail..." required></textarea>
                        </div>

                        <button type="submit" class="btn btn-gold btn-sm" style="width: 100%; margin-top: 10px;"><i class="fa-solid fa-ticket"></i> Submit Ticket</button>
                    </form>
                </div>

                <!-- Tickets ledger list -->
                <div class="admin-panel-card">
                    <h3 class="admin-panel-title">Your Support History</h3>
                    <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 15px;">
                        <?php if (!empty($tickets)): ?>
                            <?php foreach ($tickets as $t): 
                                $statusClass = 'pending';
                                if ($t['status'] === 'open') $statusClass = 'warning';
                                elseif ($t['status'] === 'replied') $statusClass = 'confirmed';
                                elseif ($t['status'] === 'closed') $statusClass = 'failed';
                                
                                $isActive = ($t['id'] === $activeTicketId) ? 'border: 1px solid var(--accent-gold);' : '';
                            ?>
                                <a href="?ticket_id=<?php echo $t['id']; ?>" style="text-decoration: none; display: block; background: var(--input-bg); border: 1px solid var(--border-light); padding: 12px; border-radius: 8px; <?php echo $isActive; ?> transition: all 0.25s;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                                        <strong style="color: var(--text-primary); font-size: 0.85rem;">Ticket #<?php echo $t['id']; ?></strong>
                                        <span class="badge badge-<?php echo $statusClass; ?>" style="font-size: 0.6rem; text-transform: uppercase;"><?php echo htmlspecialchars($t['status']); ?></span>
                                    </div>
                                    <p style="font-size: 0.8rem; color: var(--text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-bottom: 5px;"><?php echo htmlspecialchars($t['subject']); ?></p>
                                    <span style="font-size: 0.65rem; color: var(--text-muted); float: right;">Updated: <?php echo date('d M H:i', strtotime($t['updated_at'])); ?></span>
                                    <div style="clear: both;"></div>
                                </a>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="text-align: center; font-size: 0.8rem; color: var(--text-muted); padding: 20px 0;">No support tickets opened.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right Side: Message Thread panel -->
            <div class="admin-panel-card" style="min-height: 520px; display: flex; flex-direction: column; justify-content: space-between; margin: 0;">
                <?php if ($activeTicket): ?>
                    <div>
                        <div style="border-bottom: 1px solid var(--border-light); padding-bottom: 15px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <h3 style="margin: 0; color: var(--text-primary); font-size: 1.1rem;"><?php echo htmlspecialchars($activeTicket['subject']); ?></h3>
                                <span style="font-size: 0.75rem; color: var(--text-muted);">Ticket ID: #<?php echo $activeTicket['id']; ?> | Status: <b><?php echo htmlspecialchars($activeTicket['status']); ?></b></span>
                            </div>
                            <span style="font-size: 0.75rem; color: var(--text-muted);">Opened: <?php echo date('d M Y H:i', strtotime($activeTicket['created_at'])); ?></span>
                        </div>

                        <!-- Chat thread scroll box -->
                        <div style="display: flex; flex-direction: column; gap: 15px; max-height: 380px; overflow-y: auto; padding-right: 5px;">
                            <?php foreach ($messages as $msg): 
                                $isStaff = ($msg['sender_id'] != $user['id']);
                                $bubbleBg = $isStaff ? 'rgba(197,168,128,0.08)' : 'rgba(255,255,255,0.03)';
                                $bubbleAlign = $isStaff ? 'align-self: flex-start; margin-right: 40px;' : 'align-self: flex-end; margin-left: 40px;';
                                $borderGold = $isStaff ? 'border-left: 3px solid var(--accent-gold);' : '';
                            ?>
                                <div style="background: <?php echo $bubbleBg; ?>; <?php echo $bubbleAlign; ?> <?php echo $borderGold; ?> padding: 12px; border-radius: 8px; font-size: 0.85rem;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; font-size: 0.75rem; color: var(--text-muted); gap: 20px;">
                                        <strong><?php echo $isStaff ? htmlspecialchars($msg['staff_sender_name'] ?: 'Concierge Staff') : 'You'; ?></strong>
                                        <span><?php echo date('d M H:i', strtotime($msg['created_at'])); ?></span>
                                    </div>
                                    <p style="color: var(--text-primary); line-height: 1.4; white-space: pre-line;"><?php echo htmlspecialchars($msg['message']); ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <?php if ($activeTicket['status'] !== 'closed'): ?>
                        <!-- Reply box -->
                        <form action="" method="POST" class="auth-form" style="border-top: 1px solid var(--border-light); padding-top: 15px; margin-top: 20px; display: flex; gap: 10px; align-items: flex-end;">
                            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                            <input type="hidden" name="action" value="reply_ticket">
                            <input type="hidden" name="ticket_id" value="<?php echo $activeTicket['id']; ?>">
                            
                            <div class="form-group" style="flex-grow: 1; margin: 0;">
                                <textarea name="message" class="form-control" rows="2" placeholder="Write reply message..." required style="padding-top: 10px;"></textarea>
                            </div>
                            <button type="submit" class="btn btn-gold" style="height: 52px; padding: 0 20px;"><i class="fa-solid fa-paper-plane"></i> Reply</button>
                        </form>
                    <?php else: ?>
                        <div style="text-align: center; border-top: 1px solid var(--border-light); padding-top: 15px; color: var(--text-muted); font-size: 0.8rem;">
                            This ticket has been closed by admin. If you need further help, please open a new ticket.
                        </div>
                    <?php endif; ?>

                <?php else: ?>
                    <div style="margin: auto; text-align: center; color: var(--text-muted);">
                        <i class="fa-solid fa-comments" style="font-size: 3rem; margin-bottom: 15px; color: rgba(255,255,255,0.1);"></i>
                        <h4>Support Discussion Thread</h4>
                        <p style="margin-top: 10px; font-size: 0.85rem;">Select a support ticket from the list or submit a new inquiry to start chatting with our resort coordinators.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
