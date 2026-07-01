<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$id = sanitize($_GET['id'] ?? '');

if (empty($id)) {
    setNotification("Room ID is required to view details.", "warning");
    redirect(BASE_URL . 'pages/rooms.php');
}

// Fetch room details
try {
    $room = getRoomById($pdo, $id);
    if (!$room) {
        setNotification("The requested room does not exist.", "danger");
        redirect(BASE_URL . 'pages/rooms.php');
    }
} catch (PDOException $e) {
    setNotification("Error fetching room details. Please try again.", "danger");
    redirect(BASE_URL . 'pages/rooms.php');
}

// Handle Review Submission
$reviewError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $reviewError = "CSRF token validation failed. Please refresh the page and try again.";
    } else {
        if (!isLoggedIn()) {
            setNotification("Please log in to submit a review.", "warning");
            redirect(BASE_URL . 'auth/login.php');
        }
        
        $rating = intval($_POST['rating'] ?? 5);
        $comment = sanitize($_POST['comment'] ?? '');
        $userId = $_SESSION['user_id'];
        
        if ($rating < 1 || $rating > 5 || empty($comment)) {
            $reviewError = "Please select a star rating and write a comment.";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO reviews (user_id, room_id, rating, comment, status) VALUES (?, ?, ?, ?, 'approved')");
                $stmt->execute([$userId, $id, $rating, $comment]);
                setNotification("Thank you for your feedback! Your review was posted.", "success");
                redirect(BASE_URL . "pages/room-details.php?id=" . $id);
            } catch (PDOException $e) {
                $reviewError = "Failed to post review: " . $e->getMessage();
            }
        }
    }
}

// Fetch reviews
try {
    $stmt = $pdo->prepare("SELECT r.*, u.name as reviewer_name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.room_id = ? AND r.status = 'approved' ORDER BY r.created_at DESC");
    $stmt->execute([$id]);
    $reviews = $stmt->fetchAll();
} catch (PDOException $e) {
    $reviews = [];
}

// Fetch similar rooms
try {
    $stmt = $pdo->prepare("SELECT * FROM rooms WHERE status = 'available' AND id != ? AND (type = ? OR location = ?) LIMIT 3");
    $stmt->execute([$id, $room['type'], $room['location']]);
    $similarRooms = $stmt->fetchAll();
} catch (PDOException $e) {
    $similarRooms = [];
}

$pageTitle = "Room " . $room['room_number'] . " | " . HOTEL_NAME;
$loadBookingCss = true; // Use booking-related styles for details/checkout sidecards
$loadBookingJs = true;

// Pre-fill fields if they came from search page
$checkIn = sanitize($_GET['check_in'] ?? '');
$checkOut = sanitize($_GET['check_out'] ?? '');
$guests = sanitize($_GET['guests'] ?? '');

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<!-- Load Leaflet Map Library -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<main class="page-hero">
    <div class="container">
        <h1>Room <?php echo htmlspecialchars($room['room_number']); ?> Details</h1>
        <div class="breadcrumb">
            <a href="<?php echo BASE_URL; ?>index.php">Home</a>
            <i class="fa-solid fa-angle-right"></i>
            <a href="<?php echo BASE_URL; ?>pages/rooms.php">Rooms</a>
            <i class="fa-solid fa-angle-right"></i>
            <span>Room <?php echo htmlspecialchars($room['room_number']); ?></span>
        </div>
    </div>
</main>

<section class="section-padding">
    <div class="container">
        <div class="booking-layout">
            <!-- Left Column: Details & Gallery & Map & Reviews -->
            <div>
                <div class="booking-card" style="padding: 0; overflow: hidden; background: var(--bg-tertiary);">
                    <!-- Multi-Image Gallery with zoom lightbox trigger -->
                    <div class="gallery-container" style="position: relative; cursor: zoom-in;">
                        <img id="main-gallery-img" src="<?php echo BASE_URL . $room['image_path']; ?>" alt="Luxury Suite" style="width: 100%; height: 450px; object-fit: cover; border-bottom: 2px solid var(--border-gold);" onclick="openLightbox()">
                        <div style="position: absolute; bottom: 20px; right: 20px; background: rgba(0,0,0,0.6); color: white; padding: 5px 12px; border-radius: 4px; font-size: 0.75rem; pointer-events: none;">
                            <i class="fa-solid fa-expand"></i> Click to Zoom
                        </div>
                    </div>
                    
                    <!-- Gallery thumbnails row -->
                    <div style="display: flex; gap: 10px; padding: 15px; background: var(--bg-secondary); border-bottom: 1px solid var(--border-light);">
                        <img class="gallery-thumb active" src="<?php echo BASE_URL . $room['image_path']; ?>" style="width: 80px; height: 55px; object-fit: cover; border-radius: 4px; cursor: pointer; border: 2px solid var(--accent-gold);" onclick="setGalleryImage(this, '<?php echo BASE_URL . $room['image_path']; ?>')">
                        <img class="gallery-thumb" src="<?php echo BASE_URL; ?>assets/images/rooms/suite-201.jpg" style="width: 80px; height: 55px; object-fit: cover; border-radius: 4px; cursor: pointer; border: 2px solid transparent;" onclick="setGalleryImage(this, '<?php echo BASE_URL; ?>assets/images/rooms/suite-201.jpg')">
                        <img class="gallery-thumb" src="<?php echo BASE_URL; ?>assets/images/rooms/presidential-301.jpg" style="width: 80px; height: 55px; object-fit: cover; border-radius: 4px; cursor: pointer; border: 2px solid transparent;" onclick="setGalleryImage(this, '<?php echo BASE_URL; ?>assets/images/rooms/presidential-301.jpg')">
                    </div>
                    
                    <div style="padding: 35px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px;">
                            <div>
                                <span class="room-type-label" style="font-size: 0.9rem;"><?php echo htmlspecialchars($room['type']); ?></span>
                                <h2 style="font-size: 2.2rem; margin-top: 5px; font-family: var(--font-heading);">Room Space <?php echo htmlspecialchars($room['room_number']); ?></h2>
                                
                                <div class="star-rating" style="margin-top: 5px;">
                                    <i class="fa-solid fa-star"></i>
                                    <i class="fa-solid fa-star"></i>
                                    <i class="fa-solid fa-star"></i>
                                    <i class="fa-solid fa-star"></i>
                                    <i class="fa-solid fa-star-half-stroke"></i>
                                    <span style="font-size: 0.8rem; color: var(--text-muted);">(<?php echo htmlspecialchars($room['rating']); ?> / 5.0 Rating)</span>
                                </div>
                                
                                <div style="display: flex; gap: 10px; margin-top: 15px; align-items: center;">
                                    <!-- Wishlist Action Toggle -->
                                    <button class="btn btn-outline-gold btn-sm wishlist-toggle <?php echo isLoggedIn() && isRoomInWishlist($pdo, $_SESSION['user_id'], $room['id']) ? 'active' : ''; ?>" data-room-id="<?php echo $room['id']; ?>" style="border-radius: 4px; display: inline-flex; align-items: center; gap: 5px; padding: 6px 12px; background: none; font-family: var(--font-body); font-weight: 500; font-size: 0.8rem;">
                                        <i class="<?php echo isLoggedIn() && isRoomInWishlist($pdo, $_SESSION['user_id'], $room['id']) ? 'fa-solid' : 'fa-regular'; ?> fa-heart" <?php echo isLoggedIn() && isRoomInWishlist($pdo, $_SESSION['user_id'], $room['id']) ? 'style="color:#ef4444;"' : ''; ?>></i>
                                        <span>Wishlist</span>
                                    </button>
                                    
                                    <!-- Share Suite Action Link -->
                                    <button id="share-room-btn" class="btn btn-outline-gold btn-sm" style="border-radius: 4px; display: inline-flex; align-items: center; gap: 5px; padding: 6px 12px; background: none; font-family: var(--font-body); font-weight: 500; font-size: 0.8rem;" onclick="copyRoomLink()">
                                        <i class="fa-solid fa-share-nodes"></i>
                                        <span>Share Suite</span>
                                    </button>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <span style="font-size: 1.8rem; font-weight: 700; color: var(--accent-gold);" data-price="<?php echo $room['price_per_night']; ?>"><?php echo CURRENCY . number_format($room['price_per_night'], 2); ?></span>
                                <span style="color: var(--text-muted); font-size: 0.9rem; display: block;">Per Night</span>
                            </div>
                        </div>

                        <p style="color: var(--text-muted); margin-bottom: 30px; font-size: 1.05rem; line-height: 1.8;"><?php echo htmlspecialchars($room['description']); ?></p>

                        <h3 class="booking-card-title" style="font-size: 1.25rem;"><i class="fa-solid fa-bell-concierge"></i> Room Conveniences</h3>
                        <div class="grid-3" style="margin-top: 20px; gap: 20px;">
                            <div style="background-color: var(--bg-secondary); padding: 15px; border-radius: var(--border-radius-sm); border: 1px solid var(--border-light); text-align: center;">
                                <i class="fa-solid fa-wifi" style="color: var(--accent-gold); font-size: 1.5rem; margin-bottom: 10px;"></i>
                                <h5 style="font-family: var(--font-body); font-size: 0.85rem; text-transform: uppercase;">High Speed Wi-Fi</h5>
                            </div>
                            <div style="background-color: var(--bg-secondary); padding: 15px; border-radius: var(--border-radius-sm); border: 1px solid var(--border-light); text-align: center;">
                                <i class="fa-solid fa-snowflake" style="color: var(--accent-gold); font-size: 1.5rem; margin-bottom: 10px;"></i>
                                <h5 style="font-family: var(--font-body); font-size: 0.85rem; text-transform: uppercase;">Climate Control</h5>
                            </div>
                            <div style="background-color: var(--bg-secondary); padding: 15px; border-radius: var(--border-radius-sm); border: 1px solid var(--border-light); text-align: center;">
                                <i class="fa-solid fa-mug-hot" style="color: var(--accent-gold); font-size: 1.5rem; margin-bottom: 10px;"></i>
                                <h5 style="font-family: var(--font-body); font-size: 0.85rem; text-transform: uppercase;">Coffee Station</h5>
                            </div>
                            <div style="background-color: var(--bg-secondary); padding: 15px; border-radius: var(--border-radius-sm); border: 1px solid var(--border-light); text-align: center;">
                                <i class="fa-solid fa-tv" style="color: var(--accent-gold); font-size: 1.5rem; margin-bottom: 10px;"></i>
                                <h5 style="font-family: var(--font-body); font-size: 0.85rem; text-transform: uppercase;">Smart Apple TV</h5>
                            </div>
                            <div style="background-color: var(--bg-secondary); padding: 15px; border-radius: var(--border-radius-sm); border: 1px solid var(--border-light); text-align: center;">
                                <i class="fa-solid fa-vault" style="color: var(--accent-gold); font-size: 1.5rem; margin-bottom: 10px;"></i>
                                <h5 style="font-family: var(--font-body); font-size: 0.85rem; text-transform: uppercase;">Digital Safe Box</h5>
                            </div>
                            <div style="background-color: var(--bg-secondary); padding: 15px; border-radius: var(--border-radius-sm); border: 1px solid var(--border-light); text-align: center;">
                                <i class="fa-solid fa-bath" style="color: var(--accent-gold); font-size: 1.5rem; margin-bottom: 10px;"></i>
                                <h5 style="font-family: var(--font-body); font-size: 0.85rem; text-transform: uppercase;">Jacuzzi Tub</h5>
                            </div>
                        </div>

                        <!-- Leaflet map container -->
                        <div style="margin-top: 40px;">
                            <h4 style="margin-bottom: 15px;"><i class="fa-solid fa-map-location-dot"></i> Room Location & Directions</h4>
                            <p style="font-size: 0.9rem; color: var(--text-muted); margin-bottom: 15px;">Located in the premier **<?php echo htmlspecialchars($room['location']); ?>** sector of the resort. Easy access to gardens and lagoon.</p>
                            <div id="room-coords-map" style="height: 250px; border-radius: var(--border-radius-sm); border: 1px solid var(--border-gold); z-index: 1;"></div>
                        </div>

                        <div style="margin-top: 40px; border-top: 1px solid var(--border-light); padding-top: 30px;">
                            <h4 style="margin-bottom: 15px;">Accommodation Policies</h4>
                            <ul style="color: var(--text-muted); font-size: 0.9rem; list-style: disc; padding-left: 20px; display: flex; flex-direction: column; gap: 8px;">
                                <li>Check-in begins at 2:00 PM; check-out is before 12:00 PM.</li>
                                <li>Complimentary airport valet shuttles are available to registered guests.</li>
                                <li>The space accommodates up to <?php echo $room['max_occupancy']; ?> guests. Over-occupancy must be cleared with the administration.</li>
                                <li>Cancellations requested 48 hours prior to check-in will receive a full refund.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Guest Reviews Section -->
                <div class="booking-card" style="margin-top: 30px; background: var(--bg-tertiary);">
                    <h3 class="booking-card-title"><i class="fa-regular fa-comments"></i> Guest Feedback (<?php echo count($reviews); ?>)</h3>
                    
                    <div style="display: flex; flex-direction: column; gap: 20px; margin-top: 20px; margin-bottom: 30px;">
                        <?php if (!empty($reviews)): ?>
                            <?php foreach ($reviews as $rev): ?>
                                <div style="border-bottom: 1px solid var(--border-light); padding-bottom: 15px;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                                        <h5 style="margin: 0; font-family: var(--font-body); font-weight: 600;"><?php echo htmlspecialchars($rev['reviewer_name']); ?></h5>
                                        <span style="font-size: 0.75rem; color: var(--text-muted);"><?php echo formatDate($rev['created_at']); ?></span>
                                    </div>
                                    <div class="star-rating" style="margin-bottom: 8px;">
                                        <?php for($i=1; $i<=5; $i++): ?>
                                            <i class="<?php echo ($i <= $rev['rating']) ? 'fa-solid' : 'fa-regular'; ?> fa-star"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <p style="font-size: 0.9rem; color: var(--text-muted); line-height: 1.6;"><?php echo htmlspecialchars($rev['comment']); ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: var(--text-muted); font-size: 0.9rem;">No reviews have been posted for this room yet. Be the first to share your experience!</p>
                        <?php endif; ?>
                    </div>

                    <!-- Post Review Form -->
                    <div style="border-top: 1px solid var(--border-light); padding-top: 25px;">
                        <h4 style="margin-bottom: 15px;">Share Your Review</h4>
                        <?php if (isLoggedIn()): ?>
                            <?php if (!empty($reviewError)): ?>
                                <div class="alert alert-danger" style="margin-bottom: 15px;"><span><?php echo $reviewError; ?></span></div>
                            <?php endif; ?>
                            <form action="" method="POST" style="display: flex; flex-direction: column; gap: 15px;">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <div class="form-group" style="width: 150px;">
                                    <label for="rating">Rating Stars</label>
                                    <select id="rating" name="rating" class="form-control">
                                        <option value="5" selected>5 Stars (Excellent)</option>
                                        <option value="4">4 Stars (Very Good)</option>
                                        <option value="3">3 Stars (Average)</option>
                                        <option value="2">2 Stars (Poor)</option>
                                        <option value="1">1 Star (Terrible)</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="comment">Your Comment</label>
                                    <textarea id="comment" name="comment" rows="4" class="form-control" placeholder="Write about your stay details..." required></textarea>
                                </div>
                                <button type="submit" name="submit_review" class="btn btn-gold btn-sm" style="align-self: flex-start;">Submit Review</button>
                            </form>
                        <?php else: ?>
                            <p style="font-size: 0.9rem; color: var(--text-muted);">
                                Please <a href="<?php echo BASE_URL; ?>auth/login.php?redirect=pages/room-details.php?id=<?php echo $id; ?>" style="color: var(--accent-gold); font-weight: bold; text-decoration: underline;">log in</a> to post a feedback review.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right Column: Date Reservation Card -->
            <div class="summary-sticky">
                <div class="summary-card">
                    <div class="summary-header">
                        <h3>Reserve Room</h3>
                        <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 5px;">Select dates to view total costs and complete booking.</p>
                    </div>

                    <form action="<?php echo BASE_URL; ?>pages/booking.php" method="GET" style="display: flex; flex-direction: column; gap: 20px;">
                        <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                        <input type="hidden" id="price_per_night" value="<?php echo $room['price_per_night']; ?>">

                        <div class="form-group">
                            <label for="check_in">Check In Date</label>
                            <input type="date" id="check_in" name="check_in" class="form-control" value="<?php echo htmlspecialchars($checkIn); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="check_out">Check Out Date</label>
                            <input type="date" id="check_out" name="check_out" class="form-control" value="<?php echo htmlspecialchars($checkOut); ?>" required>
                        </div>

                        <div class="summary-details-list" style="margin-top: 10px;">
                            <div class="summary-row">
                                <span>Room Nightly Rate:</span>
                                <span class="rate-converted" data-price="<?php echo $room['price_per_night']; ?>"><?php echo CURRENCY . number_format($room['price_per_night'], 2); ?></span>
                            </div>
                            <div class="summary-row">
                                <span>Calculated Stay:</span>
                                <span id="summary-nights-label">0 Nights</span>
                            </div>
                            <div class="summary-row">
                                <span>Stay Subtotal:</span>
                                <span id="summary-subtotal">$0.00</span>
                            </div>
                            <div class="summary-row total">
                                <span>Total Price:</span>
                                <span id="summary-total">$0.00</span>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-gold" style="width: 100%;">Proceed to Booking</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Similar Accommodations Recommendation Section -->
        <?php if (!empty($similarRooms)): ?>
            <div style="margin-top: 60px;">
                <h3 style="font-family: var(--font-heading); font-size: 1.8rem; margin-bottom: 25px; border-bottom: 1px solid var(--border-light); padding-bottom: 15px;">Signature Stays You May Like</h3>
                <div class="rooms-grid">
                    <?php foreach ($similarRooms as $sim): ?>
                        <div class="room-card">
                            <div class="room-image-wrapper">
                                <span class="room-price-tag" data-price="<?php echo $sim['price_per_night']; ?>" data-price-suffix=" / night"><?php echo CURRENCY . number_format($sim['price_per_night'], 2); ?> / night</span>
                                <img src="<?php echo BASE_URL . $sim['image_path']; ?>" alt="Similar Room">
                            </div>
                            <div class="room-details-body">
                                <span class="room-type-label"><?php echo htmlspecialchars($sim['type']); ?></span>
                                <h3>Room <?php echo htmlspecialchars($sim['room_number']); ?></h3>
                                <p><?php echo htmlspecialchars(substr($sim['description'], 0, 100)) . '...'; ?></p>
                                <div class="room-specs">
                                    <span><i class="fa-solid fa-map-pin"></i> <?php echo htmlspecialchars($sim['location']); ?></span>
                                </div>
                                <div class="card-footer-actions">
                                    <a href="<?php echo BASE_URL; ?>pages/room-details.php?id=<?php echo $sim['id']; ?>&check_in=<?php echo urlencode($checkIn); ?>&check_out=<?php echo urlencode($checkOut); ?>" class="btn btn-outline-gold btn-sm" style="width: 100%;">View Room Details</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

    </div>
</section>

<!-- Lightbox zoom Overlay Modal -->
<div id="gallery-lightbox-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(9, 13, 22, 0.95); z-index: 10000; align-items: center; justify-content: center; opacity: 0; transition: opacity 0.4s ease;">
    <span onclick="closeLightbox()" style="position: absolute; top: 30px; right: 40px; color: white; font-size: 3rem; font-weight: bold; cursor: pointer; transition: color 0.3s;" onmouseover="this.style.color='var(--accent-gold)'" onmouseout="this.style.color='white'">&times;</span>
    <div style="position: relative; max-width: 85%; max-height: 85%; overflow: hidden; display: flex; align-items: center; justify-content: center;">
        <img id="lightbox-zoomed-img" src="" alt="Zoomed view" style="max-width: 100%; max-height: 85vh; border: 2px solid var(--border-gold); border-radius: var(--border-radius-sm); transition: transform 0.3s; transform: scale(1);">
        <div style="position: absolute; bottom: -45px; display: flex; gap: 15px;">
            <button onclick="zoomLightbox(0.1)" class="btn btn-outline-gold btn-sm" style="border-radius: 4px; padding: 5px 12px;"><i class="fa-solid fa-magnifying-glass-plus"></i> Zoom In</button>
            <button onclick="zoomLightbox(-0.1)" class="btn btn-outline-gold btn-sm" style="border-radius: 4px; padding: 5px 12px;"><i class="fa-solid fa-magnifying-glass-minus"></i> Zoom Out</button>
            <button onclick="resetZoomLightbox()" class="btn btn-outline-gold btn-sm" style="border-radius: 4px; padding: 5px 12px;"><i class="fa-solid fa-compress"></i> Reset</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Initialize Leaflet Mini-Map for this room branch
    const mapDiv = document.getElementById('room-coords-map');
    if (mapDiv) {
        const locationCoords = {
            'Sanctuary Main Tower': [28.5383, -81.3792],
            'Lakeside Villas': [54.4609, -3.0886],
            'Skyline Suites': [35.6762, 139.6503],
            'Miami Beachfront': [25.7806, -80.1223]
        };
        
        const loc = '<?php echo $room['location']; ?>';
        const coords = locationCoords[loc] || [28.5383, -81.3792];
        
        const map = L.map('room-coords-map').setView(coords, 14);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);
        
        L.marker(coords).addTo(map)
            .bindPopup(`<strong>Room ${'<?php echo $room['room_number']; ?>'}</strong><br>${loc}`)
            .openPopup();
    }
});

// 2. Image Gallery Thumbnail triggers
function setGalleryImage(thumb, src) {
    // Update main image src
    document.getElementById('main-gallery-img').src = src;
    
    // Toggle active border styling
    document.querySelectorAll('.gallery-thumb').forEach(t => {
        t.style.borderColor = 'transparent';
    });
    thumb.style.borderColor = 'var(--accent-gold)';
}

// 3. Gallery Lightbox Modal controllers
let lightboxZoom = 1.0;
function openLightbox() {
    const mainImgSrc = document.getElementById('main-gallery-img').src;
    const modal = document.getElementById('gallery-lightbox-modal');
    const zoomedImg = document.getElementById('lightbox-zoomed-img');
    
    zoomedImg.src = mainImgSrc;
    lightboxZoom = 1.0;
    zoomedImg.style.transform = `scale(${lightboxZoom})`;
    
    modal.style.display = 'flex';
    setTimeout(() => {
        modal.style.opacity = '1';
    }, 50);
}

function closeLightbox() {
    const modal = document.getElementById('gallery-lightbox-modal');
    modal.style.opacity = '0';
    setTimeout(() => {
        modal.style.display = 'none';
    }, 400);
}

function zoomLightbox(amount) {
    const zoomedImg = document.getElementById('lightbox-zoomed-img');
    lightboxZoom = Math.max(0.5, Math.min(3.0, lightboxZoom + amount));
    zoomedImg.style.transform = `scale(${lightboxZoom})`;
}

function resetZoomLightbox() {
    const zoomedImg = document.getElementById('lightbox-zoomed-img');
    lightboxZoom = 1.0;
    zoomedImg.style.transform = `scale(${lightboxZoom})`;
}

// 4. Share Room clipboard copier and notification trigger
function copyRoomLink() {
    const dummy = document.createElement('input');
    dummy.value = window.location.href;
    document.body.appendChild(dummy);
    dummy.select();
    document.execCommand('copy');
    document.body.removeChild(dummy);
    
    showToast("Suite link copied to clipboard!", "success");
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
