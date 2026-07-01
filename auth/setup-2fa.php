<?php
/**
 * THE GRAND ANTIGRAVITY RESORT - Two-Factor Authentication Setup Console
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/totp.php';

requireLogin();

$pageTitle = "Two-Factor Setup | " . HOTEL_NAME;
$error = '';
$success = '';

// Fetch current user details
$user = getLoggedInUser($pdo);
$userId = $_SESSION['user_id'];

// Enable 2FA flow
if (isset($_POST['enable_2fa'])) {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF validation failed.";
    } else {
        $otp = sanitize($_POST['otp'] ?? '');
        $secret = sanitize($_POST['secret'] ?? '');
        
        if (empty($otp) || empty($secret)) {
            $error = "Please enter the verification code.";
        } else {
            // Verify code
            if (TOTP::verifyOTP($secret, $otp)) {
                try {
                    $stmt = $pdo->prepare("UPDATE users SET two_factor_secret = ?, two_factor_enabled = 1 WHERE id = ?");
                    $stmt->execute([$secret, $userId]);
                    logActivity($pdo, 'Security update', "Enabled Two-Factor Authentication (2FA).");
                    
                    setNotification("Two-Factor Authentication is now enabled on your account!", "success");
                    redirect(BASE_URL . 'user/profile.php');
                } catch (PDOException $e) {
                    $error = "Database failed: " . $e->getMessage();
                }
            } else {
                $error = "Invalid 2FA code. Please ensure your authenticator app is synced.";
            }
        }
    }
}

// Disable 2FA flow
if (isset($_POST['disable_2fa'])) {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF validation failed.";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE users SET two_factor_secret = NULL, two_factor_enabled = 0 WHERE id = ?");
            $stmt->execute([$userId]);
            logActivity($pdo, 'Security update', "Disabled Two-Factor Authentication (2FA).");
            
            setNotification("Two-Factor Authentication has been successfully disabled.", "info");
            redirect(BASE_URL . 'user/profile.php');
        } catch (PDOException $e) {
            $error = "Database failed: " . $e->getMessage();
        }
    }
}

// If 2FA is not enabled, generate a new secret for setup display
$secret = $user['two_factor_secret'] ?: TOTP::generateSecret();
$qrCodeUrl = TOTP::getQRUrl(HOTEL_NAME . ' (' . $user['email'] . ')', $secret);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="page-hero">
    <div class="container">
        <h1>2FA Security Setup</h1>
        <div class="breadcrumb">
            <a href="<?php echo BASE_URL; ?>index.php">Home</a>
            <i class="fa-solid fa-angle-right"></i>
            <span>Two-Factor Authentication</span>
        </div>
    </div>
</main>

<section class="auth-wrapper">
    <div class="container" style="max-width: 600px;">
        <div class="auth-container" style="padding: 40px 30px;">
            <div class="auth-header" style="margin-bottom: 30px; text-align: center;">
                <i class="fa-solid fa-shield-halved" style="font-size: 3rem; color: var(--accent-gold); margin-bottom: 15px;"></i>
                <h2>Two-Factor Security</h2>
                <p>Fortify your hotel account credentials with authentication code checks.</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <span><?php echo $error; ?></span>
                    <button type="button" class="btn-close" onclick="this.parentElement.remove();">&times;</button>
                </div>
            <?php endif; ?>

            <?php if ($user['two_factor_enabled']): ?>
                <!-- 2FA is Enabled screen -->
                <div class="alert alert-success" style="text-align: center; margin-bottom: 30px;">
                    <i class="fa-solid fa-circle-check"></i> Two-Factor Authentication is currently **Active**.
                </div>
                <form action="" method="POST" style="text-align: center;">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <p style="color: var(--text-muted); font-size: 0.9rem; line-height: 1.6; margin-bottom: 25px;">
                        Disabling Two-Factor Authentication removes the second authentication step on your account, making it less secure.
                    </p>
                    <button type="submit" name="disable_2fa" class="btn btn-outline-danger" style="width: 100%;">Disable 2FA Protection</button>
                </form>
            <?php else: ?>
                <!-- 2FA Setup Form screen -->
                <div style="font-size: 0.9rem; line-height: 1.7; color: var(--text-primary); display: flex; flex-direction: column; gap: 20px;">
                    <div>
                        <span class="gold-text" style="font-weight: bold;">Step 1: Install Authenticator App</span>
                        <p style="color: var(--text-muted); font-size: 0.85rem; margin-top: 5px;">Download and install Google Authenticator, Authy, or Microsoft Authenticator from your app store.</p>
                    </div>

                    <div style="display: flex; gap: 20px; align-items: center; background: var(--input-bg); padding: 15px; border-radius: 12px; border: 1px solid var(--border-light);">
                        <img src="<?php echo $qrCodeUrl; ?>" alt="Scan 2FA QR Code" style="width: 150px; height: 150px; background: white; padding: 10px; border-radius: 8px;">
                        <div>
                            <span class="gold-text" style="font-weight: bold;">Step 2: Scan the QR Code</span>
                            <p style="color: var(--text-muted); font-size: 0.85rem; margin-top: 5px; line-height: 1.5;">Scan this image with your authenticator camera.</p>
                            <p style="color: var(--text-muted); font-size: 0.8rem; margin-top: 8px;">Or enter the key manually: <br><strong style="letter-spacing: 1px; color: var(--text-primary);"><?php echo $secret; ?></strong></p>
                        </div>
                    </div>

                    <form action="" method="POST" style="margin-top: 15px;">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="secret" value="<?php echo $secret; ?>">
                        
                        <div class="form-group">
                            <label for="otp"><span class="gold-text" style="font-weight: bold;">Step 3: Enter Verification Code</span></label>
                            <p style="color: var(--text-muted); font-size: 0.85rem; margin-bottom: 10px;">Enter the 6-digit code shown in your app to confirm setup.</p>
                            <div class="input-group">
                                <span class="input-icon"><i class="fa-solid fa-key"></i></span>
                                <input type="text" id="otp" name="otp" class="form-control" placeholder="000000" maxlength="6" pattern="\d{6}" required style="text-align: center; font-size: 1.2rem; letter-spacing: 4px;">
                            </div>
                        </div>

                        <button type="submit" name="enable_2fa" class="btn btn-gold btn-block" style="width: 100%; margin-top: 15px;">Verify & Activate 2FA</button>
                    </form>
                </div>
            <?php endif; ?>

            <div style="margin-top: 25px; text-align: center;">
                <a href="<?php echo BASE_URL; ?>user/profile.php" style="font-size: 0.85rem; color: var(--accent-gold); text-decoration: underline;"><i class="fa-solid fa-arrow-left"></i> Back to Profile</a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
