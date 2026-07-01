<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = "Forgot Password | " . HOTEL_NAME;
$loadValidationJs = true;

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF token validation failed. Please refresh the page and try again.";
    } else {
        $email = sanitize($_POST['email'] ?? '');

        if (empty($email)) {
            $error = "Please enter your email address.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } else {
            // Simulating the password reset email sending process
            $success = "If your email is registered with us, a recovery link has been sent to " . htmlspecialchars($email) . ". Please check your inbox (and spam folder) shortly.";
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="page-hero">
    <div class="container">
        <h1>Restore Access</h1>
        <div class="breadcrumb">
            <a href="<?php echo BASE_URL; ?>index.php">Home</a>
            <i class="fa-solid fa-angle-right"></i>
            <span>Forgot Password</span>
        </div>
    </div>
</main>

<section class="auth-wrapper">
    <div class="container">
        <div class="auth-container">
            <div class="auth-header">
                <h2>Forgot Password</h2>
                <p>Recover your account password</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <span><?php echo $error; ?></span>
                    <button type="button" class="btn-close" onclick="this.parentElement.remove();">&times;</button>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <span><?php echo $success; ?></span>
                    <button type="button" class="btn-close" onclick="this.parentElement.remove();">&times;</button>
                </div>
            <?php else: ?>
                <form id="forgot-form" action="" method="POST" class="auth-form">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <div class="input-group">
                            <span class="input-icon"><i class="fa-solid fa-envelope"></i></span>
                            <input type="email" id="email" name="email" class="form-control" placeholder="Enter registered email" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-gold btn-block" style="width: 100%; margin-top: 10px;">Send Recovery Link</button>
                </form>
            <?php endif; ?>

            <div class="auth-footer">
                <p>Remembered your password? <a href="<?php echo BASE_URL; ?>auth/login.php">Back to Login</a></p>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    validateForm('#forgot-form', {
        email: {
            required: true,
            email: true,
            requiredMessage: 'Please enter your email.',
            emailMessage: 'Please enter a valid email.'
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
