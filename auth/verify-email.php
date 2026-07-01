<?php
/**
 * THE GRAND ANTIGRAVITY RESORT - Email Verification Screen
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = "Verify Email | " . HOTEL_NAME;
$error = '';
$success = '';

$token = sanitize($_GET['token'] ?? '');

if (empty($token)) {
    $error = "Invalid or missing verification token.";
} else {
    try {
        // Find user by verification token
        $stmt = $pdo->prepare("SELECT id, name FROM users WHERE verification_token = ?");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Update user to verified
            $stmt = $pdo->prepare("UPDATE users SET email_verified_at = CURRENT_TIMESTAMP, verification_token = NULL WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            $success = "Hello, " . htmlspecialchars($user['name']) . "! Your email address has been successfully verified. You can now log in.";
            setNotification($success, "success");
        } else {
            $error = "This verification token is invalid or has already been used.";
        }
    } catch (PDOException $e) {
        $error = "Verification failed due to a database error: " . $e->getMessage();
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="page-hero">
    <div class="container">
        <h1>Email Verification</h1>
        <div class="breadcrumb">
            <a href="<?php echo BASE_URL; ?>index.php">Home</a>
            <i class="fa-solid fa-angle-right"></i>
            <span>Verify Email</span>
        </div>
    </div>
</main>

<section class="auth-wrapper">
    <div class="container">
        <div class="auth-container" style="text-align: center; padding: 40px 30px;">
            <?php if (!empty($success)): ?>
                <div style="font-size: 4rem; color: var(--success); margin-bottom: 20px;">
                    <i class="fa-regular fa-circle-check"></i>
                </div>
                <h2>Verification Success!</h2>
                <p style="margin-top: 15px; color: var(--text-muted); line-height: 1.6;"><?php echo $success; ?></p>
                <a href="<?php echo BASE_URL; ?>auth/login.php" class="btn btn-gold" style="margin-top: 25px; display: inline-block;">Proceed to Login</a>
            <?php else: ?>
                <div style="font-size: 4rem; color: #ef4444; margin-bottom: 20px;">
                    <i class="fa-regular fa-circle-xmark"></i>
                </div>
                <h2>Verification Failed</h2>
                <p style="margin-top: 15px; color: var(--text-muted); line-height: 1.6;"><?php echo $error; ?></p>
                <a href="<?php echo BASE_URL; ?>auth/register.php" class="btn btn-outline-gold" style="margin-top: 25px; display: inline-block;">Back to Registration</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
