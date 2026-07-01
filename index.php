<?php
$pageTitle = "The Grand Antigravity Resort | Luxury Stay & Spa";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

// Fetch top 3 featured rooms (Deluxe or Suite)
try {
    $stmt = $pdo->query("SELECT * FROM rooms WHERE status = 'available' AND type IN ('Deluxe', 'Suite') ORDER BY price_per_night DESC LIMIT 3");
    $featuredRooms = $stmt->fetchAll();
} catch (PDOException $e) {
    $featuredRooms = [];
}
?>

<!-- Load Leaflet Map Library -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<!-- Hero Banner Slideshow -->
<section class="hero-banner">
    <div class="blur-circle blur-circle-primary"></div>
    <div class="blur-circle blur-circle-secondary"></div>
    
    <!-- Cross-fade Hero backgrounds -->
    <div class="hero-slides-container" style="position: absolute; top:0; left:0; width:100%; height:100%; z-index:0; overflow:hidden;">
        <div class="hero-slide active" style="background-image: url('<?php echo BASE_URL; ?>assets/images/rooms/suite-201.jpg'); position: absolute; width:100%; height:100%; background-size:cover; background-position:center; transition: opacity 2s ease-in-out; opacity:1;"></div>
        <div class="hero-slide" style="background-image: url('<?php echo BASE_URL; ?>assets/images/rooms/presidential-301.jpg'); position: absolute; width:100%; height:100%; background-size:cover; background-position:center; transition: opacity 2s ease-in-out; opacity:0;"></div>
    </div>
    
    <div class="hero-overlay"></div>
    <div class="container hero-content">
        <span class="hero-subtitle" data-translate="hero_subtitle">Welcome to Sanctuary</span>
        <h1 data-translate="hero_title">Where Luxury Meets Gravity</h1>
        <p data-translate="hero_desc">Immerse yourself in premium accommodations, bespoke guest services, and a world-class infinity escape. Designed for those who seek the extraordinary.</p>
        <div class="hero-actions">
            <a href="<?php echo BASE_URL; ?>pages/rooms.php" class="btn btn-gold btn-lg" data-translate="btn_explore">Explore Suites</a>
            <a href="<?php echo BASE_URL; ?>pages/about.php" class="btn btn-outline-gold btn-lg" data-translate="btn_story">Our Story</a>
        </div>
    </div>
</section>

<!-- Quick Booking Search Bar -->
<div class="container hero-booking-bar">
    <div class="booking-bar-inner">
        <form action="<?php echo BASE_URL; ?>pages/rooms.php" method="GET" class="booking-form-grid">
            <div class="form-group">
                <label for="check_in" data-translate="search_checkin"><i class="fa-solid fa-calendar-import"></i> Check In</label>
                <input type="date" id="check_in" name="check_in" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="check_out" data-translate="search_checkout"><i class="fa-solid fa-calendar-export"></i> Check Out</label>
                <input type="date" id="check_out" name="check_out" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="location" data-translate="search_location"><i class="fa-solid fa-map-pin"></i> Location</label>
                <select id="location" name="location" class="form-control">
                    <option value="" selected>All Locations</option>
                    <option value="Sanctuary Main Tower">Sanctuary Main Tower</option>
                    <option value="Lakeside Villas">Lakeside Villas</option>
                    <option value="Skyline Suites">Skyline Suites</option>
                    <option value="Miami Beachfront">Miami Beachfront</option>
                </select>
            </div>

            <div class="form-group">
                <label for="guests" data-translate="search_guests"><i class="fa-solid fa-users"></i> Guests</label>
                <select id="guests" name="guests" class="form-control">
                    <option value="1">1 Guest</option>
                    <option value="2" selected>2 Guests</option>
                    <option value="3">3 Guests</option>
                    <option value="4">4 Guests</option>
                    <option value="6">6 Guests</option>
                </select>
            </div>

            <div class="form-group">
                <label for="rooms_count" data-translate="search_rooms"><i class="fa-solid fa-door-closed"></i> Rooms</label>
                <select id="rooms_count" name="rooms_count" class="form-control">
                    <option value="1" selected>1 Room</option>
                    <option value="2">2 Rooms</option>
                    <option value="3">3 Rooms</option>
                </select>
            </div>

            <button type="submit" class="btn btn-gold" data-translate="search_btn" style="height: 48px; width: 100%;">Check Availability</button>
        </form>
    </div>
</div>

<!-- Welcome / Introduction Section -->
<section class="section-padding">
    <div class="container info-section-grid">
        <div class="info-content">
            <span class="gold-text" style="text-transform: uppercase; letter-spacing: 2px; font-weight: 600; font-size: 0.85rem;">Luxury Redefined</span>
            <h2 style="margin-top: 10px;">Unwind in Celestial Comfort</h2>
            <p>At The Grand Antigravity Resort, we believe in creating experiences that transcend the ordinary. Every corner of our property is designed to provide you with absolute relaxation, privacy, and aesthetic inspiration.</p>
            <p>From custom HSL-themed environments to private chef service and infinity pools that overlook the horizon, our resort is more than just a destination; it's a sanctuary for the soul.</p>
            
            <div class="info-features">
                <div class="info-feature-item">
                    <i class="fa-solid fa-champagne-glasses"></i>
                    <div>
                        <h4>Bespoke Hospitality</h4>
                        <p>Our dedicated butler and concierge service is active 24/7 to fulfill your requests.</p>
                    </div>
                </div>
                <div class="info-feature-item">
                    <i class="fa-solid fa-spa"></i>
                    <div>
                        <h4>Private Wellness Spa</h4>
                        <p>Enjoy tailored treatments, hot stone therapy, and therapeutic sessions at our onsite spa.</p>
                    </div>
                </div>
            </div>
            <a href="<?php echo BASE_URL; ?>pages/about.php" class="btn btn-dark">Learn More</a>
        </div>
        <div class="info-image-wrapper" style="box-shadow: var(--shadow-premium); overflow: hidden;">
            <img src="<?php echo BASE_URL; ?>assets/images/rooms/suite-201.jpg" alt="Luxury Interior Suite" style="transition: transform 0.6s;">
        </div>
    </div>
</section>

<!-- Featured Rooms Section -->
<section class="section-padding" style="background-color: var(--bg-secondary); border-top: 1px solid var(--border-light); border-bottom: 1px solid var(--border-light);">
    <div class="container">
        <div class="section-header">
            <h2 data-translate="section_suites_title">Our Signature Suites</h2>
            <p data-translate="section_suites_desc">Experience the absolute pinnacle of architecture, elegance, and comfort in our hand-selected signature accommodations.</p>
        </div>

        <div class="rooms-grid">
            <?php if (!empty($featuredRooms)): ?>
                <?php foreach ($featuredRooms as $room): ?>
                    <div class="room-card">
                        <div class="room-image-wrapper">
                            <!-- Wishlist Heart Overlay -->
                            <button class="wishlist-toggle <?php echo isLoggedIn() && isRoomInWishlist($pdo, $_SESSION['user_id'], $room['id']) ? 'active' : ''; ?>" data-room-id="<?php echo $room['id']; ?>" title="Save to Wishlist">
                                <i class="<?php echo isLoggedIn() && isRoomInWishlist($pdo, $_SESSION['user_id'], $room['id']) ? 'fa-solid' : 'fa-regular'; ?> fa-heart" <?php echo isLoggedIn() && isRoomInWishlist($pdo, $_SESSION['user_id'], $room['id']) ? 'style="color:#ef4444;"' : ''; ?>></i>
                            </button>
                            
                            <span class="room-price-tag" data-price="<?php echo $room['price_per_night']; ?>" data-price-suffix=" / night"><?php echo CURRENCY . number_format($room['price_per_night'], 2); ?> / night</span>
                            <img src="<?php echo BASE_URL . $room['image_path']; ?>" alt="<?php echo htmlspecialchars($room['type']); ?> Room">
                        </div>
                        <div class="room-details-body">
                            <span class="room-type-label"><?php echo htmlspecialchars($room['type']); ?></span>
                            <h3>Room <?php echo htmlspecialchars($room['room_number']); ?></h3>
                            
                            <!-- Star Ratings display -->
                            <div class="star-rating">
                                <i class="fa-solid fa-star"></i>
                                <i class="fa-solid fa-star"></i>
                                <i class="fa-solid fa-star"></i>
                                <i class="fa-solid fa-star"></i>
                                <i class="fa-solid fa-star-half-stroke"></i>
                                <span style="font-size: 0.75rem; color: var(--text-muted); margin-left: 5px;">(<?php echo htmlspecialchars($room['rating']); ?> / 5.0)</span>
                            </div>
                            
                            <p><?php echo htmlspecialchars(substr($room['description'], 0, 120)) . '...'; ?></p>
                            
                            <div class="room-specs">
                                <span><i class="fa-solid fa-user-group"></i> Max <?php echo $room['max_occupancy']; ?> Guests</span>
                                <span><i class="fa-solid fa-map-pin"></i> <?php echo htmlspecialchars($room['location']); ?></span>
                            </div>
                            
                            <div class="card-footer-actions">
                                <a href="<?php echo BASE_URL; ?>pages/room-details.php?id=<?php echo $room['id']; ?>" class="btn btn-outline-gold btn-sm" style="width: 100%;">View Details</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1/-1; text-align: center; color: var(--text-muted);">
                    <p>No featured rooms found. Please run database seeding scripts.</p>
                </div>
            <?php endif; ?>
        </div>

        <div style="text-align: center; margin-top: 50px;">
            <a href="<?php echo BASE_URL; ?>pages/rooms.php" class="btn btn-gold" data-translate="btn_view_all">View All Accommodations</a>
        </div>
    </div>
</section>

<!-- Popular Destinations Grid -->
<section class="section-padding" style="background-color: var(--bg-primary);">
    <div class="container">
        <div class="section-header">
            <h2>Explore Popular Destinations</h2>
            <p>Sip, relax, and explore our signature architectural locations spread across unique landscapes.</p>
        </div>

        <div class="destinations-grid">
            <div class="destination-card">
                <div class="destination-image" style="background-image: url('<?php echo BASE_URL; ?>assets/images/dest-tokyo.jpg');"></div>
                <span class="destination-badge">Skyline</span>
                <div class="destination-overlay">
                    <div class="destination-details">
                        <h3>Sky Oasis</h3>
                        <p><i class="fa-solid fa-location-dot"></i> Tokyo Skyline Heights</p>
                        <span class="destination-link">Explore Rooms <i class="fa-solid fa-arrow-right-long"></i></span>
                    </div>
                </div>
            </div>
            <div class="destination-card">
                <div class="destination-image" style="background-image: url('<?php echo BASE_URL; ?>assets/images/dest-alps.jpg');"></div>
                <span class="destination-badge">Alpine</span>
                <div class="destination-overlay">
                    <div class="destination-details">
                        <h3>Alpine Chalet</h3>
                        <p><i class="fa-solid fa-location-dot"></i> Zermatt Swiss Peaks</p>
                        <span class="destination-link">Explore Rooms <i class="fa-solid fa-arrow-right-long"></i></span>
                    </div>
                </div>
            </div>
            <div class="destination-card">
                <div class="destination-image" style="background-image: url('<?php echo BASE_URL; ?>assets/images/dest-miami.jpg');"></div>
                <span class="destination-badge">Beachfront</span>
                <div class="destination-overlay">
                    <div class="destination-details">
                        <h3>Ocean Villa</h3>
                        <p><i class="fa-solid fa-location-dot"></i> Miami Palm Shores</p>
                        <span class="destination-link">Explore Rooms <i class="fa-solid fa-arrow-right-long"></i></span>
                    </div>
                </div>
            </div>
            <div class="destination-card">
                <div class="destination-image" style="background-image: url('<?php echo BASE_URL; ?>assets/images/dest-lakeside.jpg');"></div>
                <span class="destination-badge">Lakeside</span>
                <div class="destination-overlay">
                    <div class="destination-details">
                        <h3>Lakeside Haven</h3>
                        <p><i class="fa-solid fa-location-dot"></i> UK Lake District</p>
                        <span class="destination-link">Explore Rooms <i class="fa-solid fa-arrow-right-long"></i></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Special Offers & Discount Section -->
<section class="section-padding" style="background-color: var(--bg-secondary); border-top: 1px solid var(--border-light);">
    <div class="container">
        <div class="section-header">
            <h2>Exclusive Seasonal Offers</h2>
            <p>Apply our coupon codes at checkout to unlock member-only rates and seasonal packages.</p>
        </div>

        <div class="offers-grid">
            <div class="offer-card">
                <span class="offer-badge">Hot Deal</span>
                <h3>Summer Solstice Escape</h3>
                <p>Enjoy a 20% discount on all Deluxe Rooms and Luxury Suites. Minimum stay of 2 nights.</p>
                <div class="coupon-container">
                    <span class="coupon-code">GOLDEN20</span>
                    <button class="btn-copy" onclick="copyCouponCode('GOLDEN20')" title="Copy Code"><i class="fa-regular fa-copy"></i></button>
                </div>
            </div>

            <div class="offer-card">
                <span class="offer-badge">Vip Offer</span>
                <h3>Celestial Honeymoon</h3>
                <p>Unlock a 15% discount on all stays. Includes complementary private chef dinners and champagne.</p>
                <div class="coupon-container">
                    <span class="coupon-code">CELESTIAL15</span>
                    <button class="btn-copy" onclick="copyCouponCode('CELESTIAL15')" title="Copy Code"><i class="fa-regular fa-copy"></i></button>
                </div>
            </div>

            <div class="offer-card">
                <span class="offer-badge">Member Only</span>
                <h3>Weekend Spa Retreat</h3>
                <p>Receive a flat $50 discount on stays with a spa package option checked. Minimum spend $200.</p>
                <div class="coupon-container">
                    <span class="coupon-code">FLAT50</span>
                    <button class="btn-copy" onclick="copyCouponCode('FLAT50')" title="Copy Code"><i class="fa-regular fa-copy"></i></button>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="section-padding">
    <div class="container">
        <div class="section-header">
            <h2>Reviews from Our Guests</h2>
            <p>Discover what our high-profile clients say about their unforgettable stays at Grand Antigravity.</p>
        </div>

        <div class="grid-3">
            <div class="service-card" style="text-align: left; padding: 30px;">
                <!-- Avatar row -->
                <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 20px;">
                    <div style="width: 50px; height: 50px; border-radius: 50%; background: #e2e8f0; color: #1e293b; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 1.2rem;">SL</div>
                    <div>
                        <h5 style="margin-bottom: 2px;">Sophia Lorent</h5>
                        <span style="font-size: 0.75rem; color: var(--text-muted);">Stayed July 2025</span>
                    </div>
                </div>
                <div style="color: var(--accent-gold); margin-bottom: 15px;">
                    <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                </div>
                <p style="font-style: italic; font-size: 0.9rem; line-height: 1.7;">"The Presidential Suite exceeded all my expectations. The skyline views are breath-taking, the private dining was immaculate, and the staff treated me like royalty. A masterpiece of design."</p>
            </div>
            
            <div class="service-card" style="text-align: left; padding: 30px;">
                <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 20px;">
                    <div style="width: 50px; height: 50px; border-radius: 50%; background: #fee2e2; color: #991b1b; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 1.2rem;">MV</div>
                    <div>
                        <h5 style="margin-bottom: 2px;">Marcus Vane</h5>
                        <span style="font-size: 0.75rem; color: var(--text-muted);">Stayed Sept 2025</span>
                    </div>
                </div>
                <div style="color: var(--accent-gold); margin-bottom: 15px;">
                    <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                </div>
                <p style="font-style: italic; font-size: 0.9rem; line-height: 1.7;">"The infinity pool was magical. I spent hours there at dusk. Seamless booking, perfect room service, and absolute quietness. Highly recommend the Deluxe rooms."</p>
            </div>

            <div class="service-card" style="text-align: left; padding: 30px;">
                <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 20px;">
                    <div style="width: 50px; height: 50px; border-radius: 50%; background: #dcfce7; color: #166534; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 1.2rem;">ER</div>
                    <div>
                        <h5 style="margin-bottom: 2px;">Elena Rostova</h5>
                        <span style="font-size: 0.75rem; color: var(--text-muted);">Stayed Dec 2025</span>
                    </div>
                </div>
                <div style="color: var(--accent-gold); margin-bottom: 15px;">
                    <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                </div>
                <p style="font-style: italic; font-size: 0.9rem; line-height: 1.7;">"A luxurious retreat away from the city. The HSL aesthetics are stunning, glassmorphism UI in their services is next-gen. Antigravity makes you feel weightless."</p>
            </div>
        </div>
    </div>
</section>

<!-- Leaflet Map showing Hotel Branches -->
<section class="section-padding" style="background-color: var(--bg-secondary); border-top: 1px solid var(--border-light);">
    <div class="container">
        <div class="section-header">
            <h2>Our Global Locations</h2>
            <p>View our luxury sanctuary suites and branches positioned around the globe.</p>
        </div>
        
        <div id="resort-locations-map" style="height: 450px; border-radius: var(--border-radius-lg); border: 1px solid var(--border-gold); z-index: 10;"></div>
    </div>
</section>

<!-- Newsletter Subscription -->
<section class="section-padding">
    <div class="container" style="max-width: 800px;">
        <div class="offer-card" style="text-align: center; padding: 50px 40px; display: flex; flex-direction: column; align-items: center; gap: 20px;">
            <i class="fa-solid fa-envelope-open-text" style="font-size: 3rem; color: var(--accent-gold);"></i>
            <h2 data-translate="newsletter_title" style="font-size: 2.2rem; font-family: var(--font-heading);">Stay Informed</h2>
            <p data-translate="newsletter_desc" style="color: var(--text-muted); max-width: 500px;">Subscribe to receive exclusive deals, seasonal package offers, and news about Sanctuary openings.</p>
            
            <form class="newsletter-form" onsubmit="handleNewsletterSubmit(event)" style="display: flex; gap: 10px; width: 100%; max-width: 500px; margin-top: 10px;">
                <input type="email" id="newsletter-email" placeholder="Your Email Address" data-translate="newsletter_placeholder" required class="form-control" style="border-radius: 30px;">
                <button type="submit" class="btn btn-gold" style="border-radius: 30px; padding: 0 25px;"><i class="fa-solid fa-paper-plane"></i></button>
            </form>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Enforce check-in and check-out dates
    const checkIn = document.getElementById('check_in');
    const checkOut = document.getElementById('check_out');
    
    if (checkIn && checkOut) {
        const today = new Date().toISOString().split('T')[0];
        checkIn.min = today;
        
        checkIn.addEventListener('change', function() {
            const nextDay = new Date(checkIn.value);
            nextDay.setDate(nextDay.getDate() + 1);
            checkOut.min = nextDay.toISOString().split('T')[0];
            if (checkOut.value && checkOut.value <= checkIn.value) {
                checkOut.value = checkOut.min;
            }
        });
    }

    // 2. Cross-fade Background Hero Banner Slideshow
    const slides = document.querySelectorAll('.hero-slide');
    let currentSlide = 0;
    
    if (slides.length > 1) {
        setInterval(() => {
            slides[currentSlide].style.opacity = 0;
            currentSlide = (currentSlide + 1) % slides.length;
            slides[currentSlide].style.opacity = 1;
        }, 6000);
    }

    // 3. Initialize Leaflet Map
    const mapContainer = document.getElementById('resort-locations-map');
    if (mapContainer) {
        // Map focused in intermediate coordinates to show branches
        const map = L.map('resort-locations-map').setView([20.0, -20.0], 2);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        // Custom marker positions
        const markers = [
            { name: "Sanctuary Main Tower", coords: [28.5383, -81.3792], desc: "Orlando, Florida" },
            { name: "Lakeside Villas", coords: [54.4609, -3.0886], desc: "Lake District, UK" },
            { name: "Skyline Suites", coords: [35.6762, 139.6503], desc: "Tokyo, Japan" },
            { name: "Miami Beachfront", coords: [25.7806, -80.1223], desc: "Miami Beach, Florida" }
        ];

        markers.forEach(m => {
            L.marker(m.coords).addTo(map)
                .bindPopup(`<strong>${m.name}</strong><br>${m.desc}`);
        });
    }
});

// Coupon copy helper
function copyCouponCode(code) {
    navigator.clipboard.writeText(code).then(() => {
        showToast(`Coupon code ${code} copied to clipboard!`, 'success');
    }).catch(err => {
        console.error('Copy failure:', err);
    });
}

function handleNewsletterSubmit(e) {
    e.preventDefault();
    const emailInput = document.getElementById('newsletter-email');
    if (emailInput && emailInput.value) {
        showToast("Thank you for subscribing to our luxury newsletter!", "success");
        e.target.reset();
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

