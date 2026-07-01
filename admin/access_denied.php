<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$pageTitle = "Access Denied | " . HOTEL_NAME;
require_once __DIR__ . '/../includes/header.php';
?>

<div style="min-height: 100vh; display: flex; align-items: center; justify-content: center; background-color: #f1f5f9; padding: 20px;">
    <div style="max-width: 500px; width: 100%; background: #ffffff; border: 1px solid rgba(15, 23, 42, 0.08); border-radius: 16px; padding: 40px; text-align: center; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.05);">
        <div style="width: 80px; height: 80px; background-color: rgba(239, 68, 68, 0.1); color: #ef4444; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; margin: 0 auto 25px;">
            <i class="fa-solid fa-triangle-exclamation"></i>
        </div>
        
        <h2 style="font-family: 'Playfair Display', Georgia, serif; font-size: 1.8rem; font-weight: 700; color: #0f172a; margin-bottom: 15px;">Access Denied</h2>
        
        <p style="color: #64748b; font-size: 0.95rem; line-height: 1.6; margin-bottom: 30px;">
            Your account role <strong>(<?php echo htmlspecialchars($_SESSION['user_role'] ?? 'guest'); ?>)</strong> does not have permission to view this module. Unauthorized resources are strictly restricted for system integrity.
        </p>
        
        <div style="display: flex; gap: 15px; justify-content: center;">
            <a href="<?php echo BASE_URL; ?>admin/dashboard.php" class="btn btn-gold btn-sm" style="display: inline-flex; align-items: center; gap: 8px;"><i class="fa-solid fa-chart-pie"></i> Back to Dashboard</a>
            <a href="<?php echo BASE_URL; ?>auth/logout.php" class="btn btn-dark btn-sm" style="display: inline-flex; align-items: center; gap: 8px;"><i class="fa-solid fa-right-from-bracket"></i> Log Out</a>
        </div>
    </div>
</div>

</body>
</html>
