<?php
/**
 * THE GRAND ANTIGRAVITY RESORT - Two-Factor OTP Verification Screen
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/totp.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(BASE_URL . 'index.php');
}

// Redirect if login step hasn't been completed
if (!isset($_SESSION['temp_2fa_user_id'])) {
    setNotification("Please log in first.", "warning");
    redirect(BASE_URL . 'auth/login.php');
}

$pageTitle = "Two-Factor Verification | " . HOTEL_NAME;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF validation failed.";
    } else {
        $otp = sanitize($_POST['otp'] ?? '');
        $userId = $_SESSION['temp_2fa_user_id'];
        
        if (empty($otp)) {
            $error = "Please enter the verification code.";
        } else {
            try {
                // Fetch user secret
                $stmt = $pdo->prepare("SELECT name, email, role, status, two_factor_secret FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $user = $stmt->fetch();
                
                if ($user) {
                    if (TOTP::verifyOTP($user['two_factor_secret'], $otp)) {
                        // Success! Authenticate user
                        $_SESSION['user_id'] = $userId;
                        $_SESSION['user_name'] = $user['name'];
                        $_SESSION['user_role'] = $user['role'];
                        
                        // Register active session log
                        registerActiveSession($pdo, $userId, session_id());
                        
                        // Clear login attempts
                        clearLoginAttempts($pdo, $user['email']);
                        
                        // Remove temporary variable
                        unset($_SESSION['temp_2fa_user_id']);
                        
                        setNotification("Welcome back, " . $user['name'] . "!", "success");
                        logActivity($pdo, 'Login', "Logged in successfully (2FA verified).");
                        
                        // Redirect based on role
                        if (in_array($user['role'], ['admin', 'manager', 'receptionist', 'housekeeper', 'accountant', 'maintenance'])) {
                            redirect(BASE_URL . 'admin/dashboard.php');
                        } else {
                            redirect(BASE_URL . 'user/dashboard.php');
                        }
                    } else {
                        $error = "Invalid verification code. Please check your authenticator and try again.";
                    }
                } else {
                    $error = "User profile not found.";
                }
            } catch (PDOException $e) {
                $error = "Verification failed: " . $e->getMessage();
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="page-hero">
    <div class="container">
        <h1>2FA Security Verification</h1>
        <div class="breadcrumb">
            <a href="<?php echo BASE_URL; ?>index.php">Home</a>
            <i class="fa-solid fa-angle-right"></i>
            <span>2FA Code Check</span>
        </div>
    </div>
</main>

<section class="auth-wrapper">
    <div class="container" style="max-width: 500px;">
        <div class="auth-container" style="padding: 40px 30px; text-align: center;">
            <div class="auth-header" style="margin-bottom: 25px;">
                <i class="fa-solid fa-key" style="font-size: 3rem; color: var(--accent-gold); margin-bottom: 15px;"></i>
                <h2>Two-Factor Code</h2>
                <p>Enter the 6-digit verification code from your authenticator app.</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" style="text-align: left;">
                    <span><?php echo $error; ?></span>
                    <button type="button" class="btn-close" onclick="this.parentElement.remove();">&times;</button>
                </div>
            <?php endif; ?>

            <form action="" method="POST" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                
                <div class="form-group" style="margin-bottom: 25px;">
                    <input type="text" id="otp" name="otp" class="form-control" placeholder="000000" maxlength="6" pattern="\d{6}" required autofocus style="text-align: center; font-size: 1.8rem; letter-spacing: 6px; height: 55px; border-color: var(--accent-gold);">
                </div>

                <button type="submit" class="btn btn-gold btn-block" style="width: 100%;">Verify & Log In</button>
            </form>

            <div style="margin-top: 25px;">
                <a href="<?php echo BASE_URL; ?>auth/login.php" style="font-size: 0.85rem; color: var(--text-muted); text-decoration: underline;">Back to Login credentials</a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
