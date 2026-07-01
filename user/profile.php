<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

requireCustomer();

$user = getLoggedInUser($pdo);
$error = '';
$success = '';
$loadValidationJs = true;

// Handle Profile Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF token validation failed. Please refresh the page and try again.";
    } else {
        $action = sanitize($_POST['profile_action'] ?? '');
        
        // 1. Update Contact Information & Address
        if ($action === 'update_info') {
            $name = sanitize($_POST['name'] ?? '');
            $phone = sanitize($_POST['phone'] ?? '');
            $address = sanitize($_POST['address'] ?? '');
            
            if (empty($name)) {
                $error = "Name cannot be empty.";
            } else {
                try {
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?");
                    $stmt->execute([$name, $phone, $address, $user['id']]);
                    
                    $_SESSION['user_name'] = $name; // Sync session name
                    $success = "Contact details updated successfully.";
                    $user = getLoggedInUser($pdo); // Reload details
                } catch (PDOException $e) {
                    $error = "Update failed: " . $e->getMessage();
                }
            }
        }
        
        // 2. Update Avatar Picture
        if ($action === 'update_avatar') {
            if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                $validation = validateImageUpload($_FILES['avatar']);
                if ($validation === true) {
                    $avatarDir = UPLOAD_PATH . 'avatars/';
                    if (!file_exists($avatarDir)) {
                        mkdir($avatarDir, 0777, true);
                    }
                    
                    $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
                    $filename = 'avatar_' . $user['id'] . '_' . time() . '.' . $ext;
                    $targetPath = $avatarDir . $filename;
                    
                    if (move_uploaded_file($_FILES['avatar']['tmp_name'], $targetPath)) {
                        try {
                            // Delete old avatar file if it exists
                            if (!empty($user['avatar_path']) && file_exists(ROOT_PATH . '/' . $user['avatar_path'])) {
                                @unlink(ROOT_PATH . '/' . $user['avatar_path']);
                            }
                            
                            $relPath = 'uploads/avatars/' . $filename;
                            $stmt = $pdo->prepare("UPDATE users SET avatar_path = ? WHERE id = ?");
                            $stmt->execute([$relPath, $user['id']]);
                            
                            $success = "Profile picture updated successfully.";
                            $user = getLoggedInUser($pdo); // Reload
                        } catch (PDOException $e) {
                            $error = "Database failed: " . $e->getMessage();
                        }
                    } else {
                        $error = "Failed to move uploaded file.";
                    }
                } else {
                    $error = $validation;
                }
            } else {
                $error = "Please select a valid image file to upload.";
            }
        }
        
        // 3. Update Password
        if ($action === 'update_password') {
            $oldPassword = $_POST['old_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            
            if (empty($oldPassword) || empty($newPassword) || empty($confirmPassword)) {
                $error = "All password fields are required.";
            } elseif (strlen($newPassword) < 6) {
                $error = "New password must be at least 6 characters long.";
            } elseif ($newPassword !== $confirmPassword) {
                $error = "New passwords do not match.";
            } else {
                try {
                    // Fetch current hashed password
                    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
                    $stmt->execute([$user['id']]);
                    $currentHashedPassword = $stmt->fetchColumn();
                    
                    if (password_verify($oldPassword, $currentHashedPassword)) {
                        $newHashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
                        
                        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                        $stmt->execute([$newHashedPassword, $user['id']]);
                        
                        $success = "Password changed successfully.";
                    } else {
                        $error = "Current password is incorrect.";
                    }
                } catch (PDOException $e) {
                    $error = "Failed to update password: " . $e->getMessage();
                }
            }
        }
    }
}

// Generate referral code if empty
if (empty($user['referral_code'])) {
    $user['referral_code'] = 'REF' . strtoupper(substr(uniqid(), -8));
    try {
        $stmt = $pdo->prepare("UPDATE users SET referral_code = ? WHERE id = ?");
        $stmt->execute([$user['referral_code'], $user['id']]);
    } catch (PDOException $ex) {}
}

$pageTitle = "Profile Settings | " . HOTEL_NAME;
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
            <li class="active"><a href="<?php echo BASE_URL; ?>user/profile.php"><i class="fa-solid fa-user-gear"></i> Profile Settings</a></li>
            <li><a href="<?php echo BASE_URL; ?>user/saved-payments.php"><i class="fa-solid fa-credit-card"></i> Saved Payments</a></li>
            <li><a href="<?php echo BASE_URL; ?>user/support.php"><i class="fa-solid fa-headset"></i> Support Helpdesk</a></li>
            <li class="dropdown-divider"></li>
            <li><a href="<?php echo BASE_URL; ?>auth/logout.php" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
        </ul>
    </aside>

    <main class="admin-content">
        <div class="admin-page-header">
            <h2>Account Settings</h2>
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

        <!-- Avatar Picture Card -->
        <div class="admin-panel-card" style="display: flex; align-items: center; gap: 20px; margin-bottom: 30px; flex-wrap: wrap;">
            <div style="position: relative; width: 80px; height: 80px; border-radius: 50%; overflow: hidden; border: 2px solid var(--accent-gold); display: flex; align-items: center; justify-content: center; background: var(--bg-secondary);">
                <?php if (!empty($user['avatar_path'])): ?>
                    <img src="<?php echo BASE_URL . htmlspecialchars($user['avatar_path']); ?>" alt="Profile Picture" style="width: 100%; height: 100%; object-fit: cover;">
                <?php else: ?>
                    <i class="fa-solid fa-user" style="font-size: 2.2rem; color: var(--accent-gold);"></i>
                <?php endif; ?>
            </div>
            <div>
                <h3 style="margin: 0; font-size: 1.1rem; color: var(--text-primary);"><?php echo htmlspecialchars($user['name']); ?></h3>
                <p style="margin: 3px 0 10px; font-size: 0.85rem; color: var(--text-muted);"><?php echo htmlspecialchars($user['email']); ?></p>
                
                <form action="" method="POST" enctype="multipart/form-data" style="display: flex; align-items: center; gap: 10px;">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <input type="hidden" name="profile_action" value="update_avatar">
                    <label class="btn btn-outline-gold btn-sm" style="margin: 0; cursor: pointer;">
                        <i class="fa-solid fa-upload"></i> Choose Photo
                        <input type="file" name="avatar" accept="image/*" onchange="this.form.submit()" style="display: none;">
                    </label>
                    <span style="font-size: 0.75rem; color: var(--text-muted);">Max size 5MB (JPG, PNG, WEBP)</span>
                </form>
            </div>
            <div style="margin-left: auto;">
                <a href="<?php echo BASE_URL; ?>auth/setup-2fa.php" class="btn btn-gold btn-sm"><i class="fa-solid fa-shield-halved"></i> Two-Factor Security Setup</a>
            </div>
        </div>

        <div class="grid-2">
            <!-- Loyalty & Rewards -->
            <div class="admin-panel-card" style="grid-column: 1 / -1;">
                <h3 class="admin-panel-title"><i class="fa-solid fa-gem"></i> Loyalty & Rewards Club</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-top: 15px;">
                    <div style="background: rgba(197,168,128,0.1); border: 1px solid var(--border-gold); padding: 15px; border-radius: 12px; display: flex; align-items: center; gap: 15px;">
                        <i class="fa-solid fa-award" style="font-size: 2.2rem; color: var(--accent-gold);"></i>
                        <div>
                            <span style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase;">Membership Level</span>
                            <h4 style="margin: 0; font-size: 1.2rem; color: var(--text-primary);"><?php echo htmlspecialchars($user['membership_level'] ?: 'Bronze'); ?> Club</h4>
                        </div>
                    </div>
                    <div style="background: rgba(16,185,129,0.1); border: 1px solid #10b981; padding: 15px; border-radius: 12px; display: flex; align-items: center; gap: 15px;">
                        <i class="fa-solid fa-coins" style="font-size: 2.2rem; color: #10b981;"></i>
                        <div>
                            <span style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase;">Loyalty Points Balance</span>
                            <h4 style="margin: 0; font-size: 1.2rem; color: var(--text-primary);"><?php echo number_format($user['loyalty_points'] ?: 0); ?> Points</h4>
                        </div>
                    </div>
                    <div style="background: rgba(30,58,138,0.2); border: 1px solid #1e3a8a; padding: 15px; border-radius: 12px; display: flex; align-items: center; gap: 15px;">
                        <i class="fa-solid fa-share-nodes" style="font-size: 2.2rem; color: #3b82f6;"></i>
                        <div>
                            <span style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase;">Your Referral Code</span>
                            <h4 style="margin: 0; font-size: 1.1rem; color: var(--text-primary); letter-spacing: 1px;"><?php echo htmlspecialchars($user['referral_code']); ?></h4>
                        </div>
                    </div>
                </div>
                <p style="font-size: 0.75rem; color: var(--text-muted); margin-top: 15px; line-height: 1.5;">
                    * Share your referral code with friends! When they register and complete their first booking, you will receive 500 Loyalty points ($50 stay credits equivalent) and they get 10% off their booking checkout price.
                </p>
            </div>

            <!-- Details update form -->
            <div class="admin-panel-card">
                <h3 class="admin-panel-title">Personal Details</h3>
                <form id="info-form" action="" method="POST" class="auth-form">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <input type="hidden" name="profile_action" value="update_info">
                    
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label for="name">Full Name</label>
                        <div class="input-group">
                            <span class="input-icon"><i class="fa-solid fa-user"></i></span>
                            <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 20px;">
                        <label>Email Address</label>
                        <div class="input-group">
                            <span class="input-icon"><i class="fa-solid fa-envelope"></i></span>
                            <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled style="opacity: 0.6; cursor: not-allowed;">
                        </div>
                        <p style="font-size: 0.75rem; color: var(--text-muted); margin-top: 5px;">Email addresses are unique accounts and cannot be changed.</p>
                    </div>

                    <div class="form-group" style="margin-bottom: 20px;">
                        <label for="phone">Phone Number</label>
                        <div class="input-group">
                            <span class="input-icon"><i class="fa-solid fa-phone"></i></span>
                            <input type="tel" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone']); ?>">
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 25px;">
                        <label for="address">Postal Address</label>
                        <div class="input-group">
                            <span class="input-icon"><i class="fa-solid fa-location-dot"></i></span>
                            <textarea id="address" name="address" class="form-control" placeholder="Enter your full address" rows="2" style="padding-top: 10px;"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-gold btn-sm" style="width: 100%;">Save Information</button>
                </form>
            </div>

            <!-- Password update form -->
            <div class="admin-panel-card">
                <h3 class="admin-panel-title">Change Password</h3>
                <form id="pw-form" action="" method="POST" class="auth-form">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <input type="hidden" name="profile_action" value="update_password">

                    <div class="form-group" style="margin-bottom: 15px;">
                        <label for="old_password">Current Password</label>
                        <div class="input-group has-toggle">
                            <span class="input-icon"><i class="fa-solid fa-lock"></i></span>
                            <input type="password" id="old_password" name="old_password" class="form-control" required>
                            <span class="password-toggle" onclick="togglePasswordVisibility('old_password', 'old-password-toggle-icon')">
                                <i class="fa-solid fa-eye" id="old-password-toggle-icon"></i>
                            </span>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 15px;">
                        <label for="new_password">New Password</label>
                        <div class="input-group has-toggle">
                            <span class="input-icon"><i class="fa-solid fa-lock"></i></span>
                            <input type="password" id="new_password" name="new_password" class="form-control" placeholder="Min 6 characters" required>
                            <span class="password-toggle" onclick="togglePasswordVisibility('new_password', 'new-password-toggle-icon')">
                                <i class="fa-solid fa-eye" id="new-password-toggle-icon"></i>
                            </span>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 25px;">
                        <label for="confirm_password">Confirm New Password</label>
                        <div class="input-group has-toggle">
                            <span class="input-icon"><i class="fa-solid fa-lock"></i></span>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                            <span class="password-toggle" onclick="togglePasswordVisibility('confirm_password', 'confirm-password-toggle-icon')">
                                <i class="fa-solid fa-eye" id="confirm-password-toggle-icon"></i>
                            </span>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-gold btn-sm" style="width: 100%;">Change Password</button>
                </form>
            </div>
        </div>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    validateForm('#info-form', {
        name: {
            required: true,
            requiredMessage: 'Name cannot be blank.'
        }
    });

    validateForm('#pw-form', {
        old_password: {
            required: true,
            requiredMessage: 'Please enter current password.'
        },
        new_password: {
            required: true,
            minLength: 6,
            requiredMessage: 'Please set a new password.',
            minLengthMessage: 'New password must be at least 6 characters.'
        },
        confirm_password: {
            required: true,
            matches: 'new_password',
            requiredMessage: 'Please confirm password.',
            matchesMessage: 'New passwords do not match.'
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
