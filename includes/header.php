<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/functions.php';

// Dynamically determine the page title if not set
if (!isset($pageTitle)) {
    $pageTitle = HOTEL_NAME . " | Luxury Hotel & Resort";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Book a luxury stay at <?php echo HOTEL_NAME; ?>. Enjoy world-class rooms, premium services, and spectacular views.">
    <meta name="keywords" content="hotel booking, luxury hotel, resort, premium suite, room booking">
    <title><?php echo $pageTitle; ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&display=swap" rel="stylesheet">
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- PWA Manifest -->
    <link rel="manifest" href="<?php echo BASE_URL; ?>manifest.json">
    
    <!-- Core Style CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css?v=1.2">
    
    <!-- Responsive Styling -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/responsive.css?v=1.2">
    
    <!-- Conditional CSS based on page context -->
    <?php if (isset($loadAdminCss) && $loadAdminCss): ?>
        <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css?v=1.2">
    <?php endif; ?>
    <?php if (isset($loadBookingCss) && $loadBookingCss): ?>
        <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/booking.css?v=1.2">
    <?php endif; ?>
</head>
<body>
    
    <!-- Global Notifications wrapper -->
    <div class="notifications-container">
        <?php echo displayNotifications(); ?>
    </div>
