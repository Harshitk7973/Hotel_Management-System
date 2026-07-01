<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(BASE_URL . 'index.php');
}

$pageTitle = "Register | " . HOTEL_NAME;
$loadValidationJs = true;

$error = '';
$name = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF token validation failed. Please refresh the page and try again.";
    } else {
        $name = sanitize($_POST['name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        // Server-side validation
        if (empty($name) || empty($email) || empty($password) || empty($confirmPassword)) {
            $error = "All fields marked with an asterisk are required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters long.";
        } elseif ($password !== $confirmPassword) {
            $error = "Passwords do not match.";
        } else {
            try {
                // Check if email already exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $error = "An account with this email address already exists.";
                } else {
                    // Hash Password using bcrypt
                    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                    
                    // Generate verification token
                    $verificationToken = bin2hex(random_bytes(32));
                    
                    // Insert new customer into database
                    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, phone, role, status, verification_token) VALUES (?, ?, ?, ?, 'customer', 'active', ?)");
                    $stmt->execute([$name, $email, $hashedPassword, $phone, $verificationToken]);

                    $verifyLink = BASE_URL . "auth/verify-email.php?token=" . $verificationToken;
                    setNotification("Registration successful! A simulated verification link was generated. <a href='{$verifyLink}' style='text-decoration:underline; font-weight:bold;'>Click here to verify email</a>.", "success");
                    redirect(BASE_URL . 'auth/login.php');
                }
            } catch (PDOException $e) {
                $error = "Something went wrong. Please try again later. Error: " . $e->getMessage();
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="page-hero">
    <div class="container">
        <h1>Join the Grandeur</h1>
        <div class="breadcrumb">
            <a href="<?php echo BASE_URL; ?>index.php">Home</a>
            <i class="fa-solid fa-angle-right"></i>
            <span>Register</span>
        </div>
    </div>
</main>

<section class="auth-wrapper">
    <div class="container">
        <div class="auth-container">
            <div class="auth-header">
                <h2>Create Account</h2>
                <p>Register to start booking premium rooms</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <span><?php echo $error; ?></span>
                    <button type="button" class="btn-close" onclick="this.parentElement.remove();">&times;</button>
                </div>
            <?php endif; ?>

            <form id="register-form" action="" method="POST" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                <div class="form-group">
                    <label for="name">Full Name *</label>
                    <div class="input-group">
                        <span class="input-icon"><i class="fa-solid fa-user"></i></span>
                        <input type="text" id="name" name="name" class="form-control" placeholder="Enter your full name" value="<?php echo htmlspecialchars($name); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <div class="input-group">
                        <span class="input-icon"><i class="fa-solid fa-envelope"></i></span>
                        <input type="email" id="email" name="email" class="form-control" placeholder="Enter your email" value="<?php echo htmlspecialchars($email); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <div class="input-group">
                        <span class="input-icon"><i class="fa-solid fa-phone"></i></span>
                        <input type="tel" id="phone" name="phone" class="form-control" placeholder="Enter phone number" value="<?php echo htmlspecialchars($phone); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password *</label>
                    <div class="input-group has-toggle">
                        <span class="input-icon"><i class="fa-solid fa-lock"></i></span>
                        <input type="password" id="password" name="password" class="form-control" placeholder="Minimum 6 characters" required>
                        <span class="password-toggle" onclick="togglePasswordVisibility('password', 'password-toggle-icon')">
                            <i class="fa-solid fa-eye" id="password-toggle-icon"></i>
                        </span>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password *</label>
                    <div class="input-group has-toggle">
                        <span class="input-icon"><i class="fa-solid fa-lock"></i></span>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Re-enter password" required>
                        <span class="password-toggle" onclick="togglePasswordVisibility('confirm_password', 'confirm-password-toggle-icon')">
                            <i class="fa-solid fa-eye" id="confirm-password-toggle-icon"></i>
                        </span>
                    </div>
                </div>

                <button type="submit" class="btn btn-gold btn-block" style="width: 100%; margin-top: 10px;">Create Account</button>
            </form>

            <div class="auth-footer">
                <p>Already have an account? <a href="<?php echo BASE_URL; ?>auth/login.php">Log In here</a></p>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    validateForm('#register-form', {
        name: {
            required: true,
            requiredMessage: 'Please enter your name.'
        },
        email: {
            required: true,
            email: true,
            requiredMessage: 'Please enter your email.',
            emailMessage: 'Please enter a valid email.'
        },
        password: {
            required: true,
            minLength: 6,
            requiredMessage: 'Please set a password.',
            minLengthMessage: 'Password must be at least 6 characters.'
        },
        confirm_password: {
            required: true,
            matches: 'password',
            requiredMessage: 'Please confirm your password.',
            matchesMessage: 'Passwords do not match.'
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
