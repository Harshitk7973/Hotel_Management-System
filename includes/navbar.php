<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/functions.php';
?>
<header class="main-header">
    <div class="container navbar-container">
        <!-- Logo -->
        <a href="<?php echo BASE_URL; ?>index.php" class="logo">
            <span class="gold-text">GRAND</span> ANTIGRAVITY
        </a>

        <!-- Hamburger Icon for Mobile -->
        <div class="menu-toggle" id="mobile-menu-btn">
            <span></span>
            <span></span>
            <span></span>
        </div>

        <!-- Navigation Links -->
        <nav class="nav-menu" id="nav-menu">
            <ul class="nav-list">
                <li><a href="<?php echo BASE_URL; ?>index.php" class="nav-link" data-translate="nav_home">Home</a></li>
                <li><a href="<?php echo BASE_URL; ?>pages/rooms.php" class="nav-link" data-translate="nav_rooms">Rooms</a></li>
                <li><a href="<?php echo BASE_URL; ?>pages/gallery.php" class="nav-link" data-translate="nav_gallery">Gallery</a></li>
                <li><a href="<?php echo BASE_URL; ?>pages/about.php" class="nav-link" data-translate="nav_about">About Us</a></li>
                <li><a href="<?php echo BASE_URL; ?>pages/contact.php" class="nav-link" data-translate="nav_contact">Contact</a></li>


                <?php if (isLoggedIn()): ?>
                    <li class="dropdown">
                        <a href="#" class="nav-link dropdown-toggle">
                            <i class="fa-regular fa-user"></i> <?php echo explode(' ', $_SESSION['user_name'])[0]; ?> <i class="fa-solid fa-angle-down"></i>
                        </a>
                        <ul class="dropdown-menu">
                            <?php if (isAdmin()): ?>
                                <li><a href="<?php echo BASE_URL; ?>admin/dashboard.php"><i class="fa-solid fa-gauge"></i> Admin Panel</a></li>
                                <li><a href="<?php echo BASE_URL; ?>admin/rooms.php"><i class="fa-solid fa-bed"></i> Manage Rooms</a></li>
                                <li><a href="<?php echo BASE_URL; ?>admin/bookings.php"><i class="fa-solid fa-calendar-check"></i> Bookings</a></li>
                            <?php else: ?>
                                <li><a href="<?php echo BASE_URL; ?>user/dashboard.php"><i class="fa-solid fa-columns"></i> Dashboard</a></li>
                                <li><a href="<?php echo BASE_URL; ?>user/my-bookings.php"><i class="fa-solid fa-hotel"></i> My Bookings</a></li>
                                <li><a href="<?php echo BASE_URL; ?>user/profile.php"><i class="fa-solid fa-id-card"></i> Profile</a></li>
                            <?php endif; ?>
                            <li class="dropdown-divider"></li>
                            <li><a href="<?php echo BASE_URL; ?>auth/logout.php" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-buttons">
                        <a href="<?php echo BASE_URL; ?>auth/login.php" class="btn btn-outline-gold btn-sm">Login</a>
                        <a href="<?php echo BASE_URL; ?>auth/register.php" class="btn btn-gold btn-sm">Register</a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>
<script>
    // Define global base URL for JavaScript modules
    window.BASE_URL = '<?php echo BASE_URL; ?>';
    window.CSRF_TOKEN = '<?php echo generate_csrf_token(); ?>';
</script>
