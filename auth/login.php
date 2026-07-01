<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    if (isStaff()) {
        redirect(BASE_URL . 'admin/dashboard.php');
    } else {
        redirect(BASE_URL . 'user/dashboard.php');
    }
}

$pageTitle = "Log In | " . HOTEL_NAME;
$loadValidationJs = true;

$error = '';
$email = '';
$redirectUrl = sanitize($_GET['redirect'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF token validation failed. Please refresh the page and try again.";
    } else {
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $captcha = intval($_POST['captcha'] ?? 0);

        // Check Login attempts Lockout
        $attempts = getLoginAttemptsCount($pdo, $email);
        if ($attempts >= 5) {
            $error = "Too many failed login attempts. Your IP or account is temporarily locked for 15 minutes.";
        } elseif (empty($email) || empty($password)) {
            $error = "Please enter both email and password.";
        } elseif (!isset($_SESSION['captcha_answer']) || $captcha !== $_SESSION['captcha_answer']) {
            $error = "Incorrect CAPTCHA solution. Please solve the equation again.";
        } else {
            try {
                // Find user by email
                $stmt = $pdo->prepare("SELECT id, name, email, password, role, status, email_verified_at, two_factor_enabled FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password'])) {
                    // Check if account is active
                    if ($user['status'] === 'suspended') {
                        $error = "Your account has been suspended. Please contact the administrator.";
                    } elseif ($user['email_verified_at'] === null) {
                        // Email verification check
                        $error = "Your email address is not verified yet. Please verify your email first.";
                    } else {
                        // Check if 2FA is enabled
                        if ($user['two_factor_enabled'] == 1) {
                            $_SESSION['temp_2fa_user_id'] = $user['id'];
                            redirect(BASE_URL . 'auth/verify-2fa.php');
                        } else {
                            // Clear login attempts
                            clearLoginAttempts($pdo, $email);
                            
                            // Regenerate session ID to prevent Session Fixation
                            session_regenerate_id(true);

                            // Set Session variables
                            $_SESSION['user_id'] = $user['id'];
                            $_SESSION['user_name'] = $user['name'];
                            $_SESSION['user_role'] = $user['role'];

                            // Register active session log
                            registerActiveSession($pdo, $user['id'], session_id());

                            setNotification("Welcome back, " . $user['name'] . "!", "success");
                            logActivity($pdo, 'Login', "Logged in successfully.");

                            // Handle Redirection based on role and redirect query
                            if (in_array($user['role'], ['admin', 'manager', 'receptionist', 'housekeeper', 'accountant'])) {
                                redirect(BASE_URL . 'admin/dashboard.php');
                            } else {
                                if (!empty($redirectUrl)) {
                                    redirect(BASE_URL . $redirectUrl);
                                } else {
                                    redirect(BASE_URL . 'user/dashboard.php');
                                }
                            }
                        }
                    }
                } else {
                    // Record failed attempt
                    registerLoginAttempt($pdo, $email);
                    $error = "Invalid email address or password.";
                }
            } catch (PDOException $e) {
                $error = "An error occurred. Please try again. Error: " . $e->getMessage();
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="page-hero">
    <div class="container">
        <h1>Welcome Back</h1>
        <div class="breadcrumb">
            <a href="<?php echo BASE_URL; ?>index.php">Home</a>
            <i class="fa-solid fa-angle-right"></i>
            <span>Log In</span>
        </div>
    </div>
</main>

<section class="auth-wrapper">
    <div class="container">
        <div class="auth-container">
            <div class="auth-header">
                <h2>User Login</h2>
                <p>Access your reservation dashboard</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <span><?php echo $error; ?></span>
                    <button type="button" class="btn-close" onclick="this.parentElement.remove();">&times;</button>
                </div>
            <?php endif; ?>

            <form id="login-form" action="" method="POST" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <div class="input-group">
                        <span class="input-icon"><i class="fa-solid fa-envelope"></i></span>
                        <input type="email" id="email" name="email" class="form-control" placeholder="Enter your email" value="<?php echo htmlspecialchars($email); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-group has-toggle">
                        <span class="input-icon"><i class="fa-solid fa-lock"></i></span>
                        <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
                        <span class="password-toggle" onclick="togglePasswordVisibility('password', 'password-toggle-icon')">
                            <i class="fa-solid fa-eye" id="password-toggle-icon"></i>
                        </span>
                    </div>
                    <a href="<?php echo BASE_URL; ?>auth/forgot-password.php" class="forgot-link">Forgot password?</a>
                </div>

                <div class="form-group">
                    <label for="captcha">Security Verification (CAPTCHA)</label>
                    <div style="display: flex; gap: 10px; align-items: center; margin-bottom: 8px;">
                        <img src="<?php echo BASE_URL; ?>auth/captcha.php" alt="Solve Captcha" style="height: 38px; border-radius: 6px; border: 1px solid var(--border-light);" id="captcha-img">
                        <button type="button" class="btn btn-outline-gold btn-sm" onclick="document.getElementById('captcha-img').src='<?php echo BASE_URL; ?>auth/captcha.php?r='+Math.random();" style="height: 38px; padding: 0 10px;" title="Refresh Captcha"><i class="fa-solid fa-arrows-rotate"></i></button>
                    </div>
                    <div class="input-group">
                        <span class="input-icon"><i class="fa-solid fa-calculator"></i></span>
                        <input type="number" id="captcha" name="captcha" class="form-control" placeholder="Solve the math equation" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-gold btn-block" style="width: 100%; margin-top: 10px;">Log In</button>
            </form>

            <div class="auth-footer">
                <p>Don't have an account? <a href="<?php echo BASE_URL; ?>auth/register.php">Register here</a></p>
                <div style="margin-top: 20px; font-size: 0.85rem; background: var(--input-bg); backdrop-filter: blur(5px); padding: 15px; border-radius: 12px; border: 1px dashed var(--accent-gold); color: var(--text-primary); text-align: left;">
                    <p class="gold-text" style="font-weight: 700;">Demo Credentials:</p>
                    <p style="margin-top: 5px;">Customer: <strong>customer@hotel.com</strong> / password: <strong>customer123</strong></p>
                    <p>Admin: <strong>admin@hotel.com</strong> / password: <strong>admin123</strong></p>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    validateForm('#login-form', {
        email: {
            required: true,
            email: true,
            requiredMessage: 'Please enter your email.',
            emailMessage: 'Please enter a valid email.'
        },
        password: {
            required: true,
            requiredMessage: 'Please enter your password.'
        },
        captcha: {
            required: true,
            requiredMessage: 'Please solve the captcha equation.'
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
