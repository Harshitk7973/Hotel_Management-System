<?php
require_once __DIR__ . '/../config/config.php';
?>
<footer class="site-footer">
    <div class="container footer-grid">
        <!-- Brand / Contact -->
        <div class="footer-col brand-col">
            <h3 class="footer-title"><span class="gold-text">GRAND</span> ANTIGRAVITY</h3>
            <p class="footer-desc" data-translate="footer_desc">Experience unparalleled comfort and classic elegance in our custom-designed resort. A sanctuary of peace and modern hospitality.</p>
            <ul class="contact-details">
                <li><i class="fa-solid fa-map-location-dot"></i> <?php echo HOTEL_ADDRESS; ?></li>
                <li><i class="fa-solid fa-phone-volume"></i> <?php echo HOTEL_PHONE; ?></li>
                <li><i class="fa-solid fa-envelope-open-text"></i> <?php echo HOTEL_EMAIL; ?></li>
            </ul>
        </div>

        <!-- Quick Links -->
        <div class="footer-col">
            <h4 class="footer-sub-title">Quick Links</h4>
            <ul class="footer-links">
                <li><a href="<?php echo BASE_URL; ?>index.php">Home</a></li>
                <li><a href="<?php echo BASE_URL; ?>pages/rooms.php">Our Rooms</a></li>
                <li><a href="<?php echo BASE_URL; ?>pages/gallery.php">Gallery</a></li>
                <li><a href="<?php echo BASE_URL; ?>pages/about.php">About Us</a></li>
                <li><a href="<?php echo BASE_URL; ?>pages/contact.php">Contact Us</a></li>
            </ul>
        </div>

        <!-- Room Types -->
        <div class="footer-col">
            <h4 class="footer-sub-title">Accommodation</h4>
            <ul class="footer-links">
                <li><a href="<?php echo BASE_URL; ?>pages/rooms.php?type=Single">Single Room</a></li>
                <li><a href="<?php echo BASE_URL; ?>pages/rooms.php?type=Double">Double Room</a></li>
                <li><a href="<?php echo BASE_URL; ?>pages/rooms.php?type=Deluxe">Deluxe Room</a></li>
                <li><a href="<?php echo BASE_URL; ?>pages/rooms.php?type=Suite">Presidential Suite</a></li>
            </ul>
        </div>

        <!-- Newsletter / Socials -->
        <div class="footer-col newsletter-col">
            <h4 class="footer-sub-title">Newsletter</h4>
            <p>Subscribe to receive exclusive deals and news on upcoming offers.</p>
            <form class="newsletter-form" onsubmit="event.preventDefault(); alert('Thank you for subscribing!'); this.reset();">
                <input type="email" placeholder="Your Email Address" required>
                <button type="submit" class="btn btn-gold btn-icon-only"><i class="fa-solid fa-paper-plane"></i></button>
            </form>
            <div class="social-icons">
                <a href="#"><i class="fa-brands fa-facebook-f"></i></a>
                <a href="#"><i class="fa-brands fa-instagram"></i></a>
                <a href="#"><i class="fa-brands fa-x-twitter"></i></a>
                <a href="#"><i class="fa-brands fa-linkedin-in"></i></a>
            </div>
        </div>
    </div>

    <!-- Copyright -->
    <div class="footer-bottom">
        <div class="container footer-bottom-flex">
            <p>&copy; <?php echo date('Y'); ?> <?php echo HOTEL_NAME; ?>. All rights reserved.</p>
            <p>Designed for Luxury & Elegance</p>
        </div>
    </div>
</footer>

<!-- Core Script -->
<script src="<?php echo BASE_URL; ?>assets/js/script.js"></script>
<script src="<?php echo BASE_URL; ?>assets/js/theme.js"></script>
<script src="<?php echo BASE_URL; ?>assets/js/translation.js"></script>
<script src="<?php echo BASE_URL; ?>assets/js/currency.js"></script>
<script src="<?php echo BASE_URL; ?>assets/js/wishlist.js"></script>
<script src="<?php echo BASE_URL; ?>assets/js/chat.js"></script>

<!-- Conditional Scripts -->
<?php if (isset($loadValidationJs) && $loadValidationJs): ?>
    <script src="<?php echo BASE_URL; ?>assets/js/validation.js"></script>
<?php endif; ?>
<?php if (isset($loadBookingJs) && $loadBookingJs): ?>
    <script src="<?php echo BASE_URL; ?>assets/js/booking.js"></script>
<?php endif; ?>
<?php if (isset($loadAdminJs) && $loadAdminJs): ?>
    <script src="<?php echo BASE_URL; ?>assets/js/admin.js"></script>
<?php endif; ?>

<!-- Register PWA Service Worker -->
<script>
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('<?php echo BASE_URL; ?>sw.js')
            .then(reg => console.log('Service Worker registered successfully!', reg.scope))
            .catch(err => console.log('Service Worker registration failed:', err));
    });
}
</script>

</body>
</html>
