<?php
require_once __DIR__ . '/../config/config.php';
$pageTitle = "Luxury Gallery Showcase | " . HOTEL_NAME;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="page-hero">
    <div class="container">
        <h1>Visual Gallery</h1>
        <div class="breadcrumb">
            <a href="<?php echo BASE_URL; ?>index.php">Home</a>
            <i class="fa-solid fa-angle-right"></i>
            <span>Resort Gallery</span>
        </div>
    </div>
</main>

<!-- Gallery Filter Buttons / Description -->
<section class="section-padding" style="padding-bottom: 20px;">
    <div class="container" style="text-align: center;">
        <div class="section-header" style="margin-bottom: 40px;">
            <h2>Glimpses of Grandeur</h2>
            <p>A visual tour through the tranquil spaces, signature suites, and dining lounges that comprise our luxury resort.</p>
        </div>
        
        <!-- Category Toggles (Simulated UI) -->
        <div style="display: flex; justify-content: center; gap: 15px; flex-wrap: wrap; margin-bottom: 40px;">
            <button class="btn btn-gold btn-sm">All Areas</button>
            <button class="btn btn-dark btn-sm">Rooms & Suites</button>
            <button class="btn btn-dark btn-sm">Dining Lounge</button>
            <button class="btn btn-dark btn-sm">Pool & Spa</button>
        </div>
    </div>
</section>

<!-- Gallery Layout -->
<section class="section-padding" style="padding-top: 0;">
    <div class="container">
        <div class="grid-3" style="gap: 30px;">
            <!-- Item 1 -->
            <div class="room-card" style="border: none; overflow: hidden; border-radius: var(--border-radius-md); position: relative; height: 300px;">
                <img src="<?php echo BASE_URL; ?>assets/images/hero.png" alt="Infinity Pool Dusk" style="width: 100%; height: 100%; object-fit: cover; transition: var(--transition-smooth);">
                <div style="position: absolute; bottom: 0; left: 0; width: 100%; padding: 25px; background: linear-gradient(to top, rgba(0,0,0,0.95) 0%, rgba(0,0,0,0) 100%); display: flex; flex-direction: column; justify-content: flex-end;">
                    <span style="color: var(--accent-gold); font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1.5px; font-weight: 600;">Lounge</span>
                    <h4 style="margin-top: 5px; font-family: var(--font-body); font-weight: 650; font-size: 1.15rem;">The Infinity Lagoon</h4>
                </div>
            </div>

            <!-- Item 2 -->
            <div class="room-card" style="border: none; overflow: hidden; border-radius: var(--border-radius-md); position: relative; height: 300px;">
                <img src="<?php echo BASE_URL; ?>assets/images/rooms/suite-201.jpg" alt="Executive Room" style="width: 100%; height: 100%; object-fit: cover; transition: var(--transition-smooth);">
                <div style="position: absolute; bottom: 0; left: 0; width: 100%; padding: 25px; background: linear-gradient(to top, rgba(0,0,0,0.95) 0%, rgba(0,0,0,0) 100%); display: flex; flex-direction: column; justify-content: flex-end;">
                    <span style="color: var(--accent-gold); font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1.5px; font-weight: 600;">Accommodations</span>
                    <h4 style="margin-top: 5px; font-family: var(--font-body); font-weight: 650; font-size: 1.15rem;">Executive Suite Living</h4>
                </div>
            </div>

            <!-- Item 3 -->
            <div class="room-card" style="border: none; overflow: hidden; border-radius: var(--border-radius-md); position: relative; height: 300px;">
                <img src="<?php echo BASE_URL; ?>assets/images/rooms/deluxe-101.jpg" alt="Deluxe Room View" style="width: 100%; height: 100%; object-fit: cover; transition: var(--transition-smooth);">
                <div style="position: absolute; bottom: 0; left: 0; width: 100%; padding: 25px; background: linear-gradient(to top, rgba(0,0,0,0.95) 0%, rgba(0,0,0,0) 100%); display: flex; flex-direction: column; justify-content: flex-end;">
                    <span style="color: var(--accent-gold); font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1.5px; font-weight: 600;">Accommodations</span>
                    <h4 style="margin-top: 5px; font-family: var(--font-body); font-weight: 650; font-size: 1.15rem;">Deluxe Garden Bed</h4>
                </div>
            </div>

            <!-- Item 4 (Re-use deluxe image for dining placeholder visual) -->
            <div class="room-card" style="border: none; overflow: hidden; border-radius: var(--border-radius-md); position: relative; height: 300px;">
                <img src="<?php echo BASE_URL; ?>assets/images/rooms/presidential-301.jpg" alt="Dining Hall" style="width: 100%; height: 100%; object-fit: cover; transition: var(--transition-smooth);">
                <div style="position: absolute; bottom: 0; left: 0; width: 100%; padding: 25px; background: linear-gradient(to top, rgba(0,0,0,0.95) 0%, rgba(0,0,0,0) 100%); display: flex; flex-direction: column; justify-content: flex-end;">
                    <span style="color: var(--accent-gold); font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1.5px; font-weight: 600;">Dining</span>
                    <h4 style="margin-top: 5px; font-family: var(--font-body); font-weight: 650; font-size: 1.15rem;">Sovereign Feast Restaurant</h4>
                </div>
            </div>

            <!-- Item 5 -->
            <div class="room-card" style="border: none; overflow: hidden; border-radius: var(--border-radius-md); position: relative; height: 300px;">
                <img src="<?php echo BASE_URL; ?>assets/images/rooms/single-202.jpg" alt="Cozy Single" style="width: 100%; height: 100%; object-fit: cover; transition: var(--transition-smooth);">
                <div style="position: absolute; bottom: 0; left: 0; width: 100%; padding: 25px; background: linear-gradient(to top, rgba(0,0,0,0.95) 0%, rgba(0,0,0,0) 100%); display: flex; flex-direction: column; justify-content: flex-end;">
                    <span style="color: var(--accent-gold); font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1.5px; font-weight: 600;">Accommodations</span>
                    <h4 style="margin-top: 5px; font-family: var(--font-body); font-weight: 650; font-size: 1.15rem;">Sovereign Business Studio</h4>
                </div>
            </div>

            <!-- Item 6 (Re-use hero background image) -->
            <div class="room-card" style="border: none; overflow: hidden; border-radius: var(--border-radius-md); position: relative; height: 300px;">
                <img src="<?php echo BASE_URL; ?>assets/images/hero.png" alt="Resort Lounge" style="width: 100%; height: 100%; object-fit: cover; transition: var(--transition-smooth);">
                <div style="position: absolute; bottom: 0; left: 0; width: 100%; padding: 25px; background: linear-gradient(to top, rgba(0,0,0,0.95) 0%, rgba(0,0,0,0) 100%); display: flex; flex-direction: column; justify-content: flex-end;">
                    <span style="color: var(--accent-gold); font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1.5px; font-weight: 600;">Lounge</span>
                    <h4 style="margin-top: 5px; font-family: var(--font-body); font-weight: 650; font-size: 1.15rem;">Bespoke Sky Bar Sunset</h4>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
