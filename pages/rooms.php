<?php
require_once __DIR__ . '/../config/config.php';
$pageTitle = "Explore Luxury Suites & Rooms | " . HOTEL_NAME;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

// Get filter inputs from GET request
$checkIn = sanitize($_GET['check_in'] ?? '');
$checkOut = sanitize($_GET['check_out'] ?? '');
$guests = sanitize($_GET['guests'] ?? '');
$type = sanitize($_GET['type'] ?? '');
$maxPrice = sanitize($_GET['max_price'] ?? '');
$location = sanitize($_GET['location'] ?? '');
$minRating = sanitize($_GET['min_rating'] ?? '');
$selectedAmenities = $_GET['amenities'] ?? [];

if (!is_array($selectedAmenities)) {
    $selectedAmenities = [$selectedAmenities];
}

// Initialize search filters array
$filters = [];
if (!empty($checkIn)) $filters['check_in'] = $checkIn;
if (!empty($checkOut)) $filters['check_out'] = $checkOut;
if (!empty($guests)) $filters['max_occupancy'] = $guests;
if (!empty($type)) $filters['type'] = $type;
if ($maxPrice !== '') $filters['max_price'] = $maxPrice;
if (!empty($location)) $filters['location'] = $location;
if (!empty($minRating)) $filters['min_rating'] = $minRating;
if (!empty($selectedAmenities)) $filters['amenities'] = $selectedAmenities;

// If dates are selected, show only available rooms. Otherwise show all rooms including reserved/occupied to showcase catalog.
if (!empty($checkIn) && !empty($checkOut)) {
    $filters['status'] = 'available';
} else {
    // Show all rooms (except maintenance) to explore
    $filters['status'] = ''; // Empty filters means no status restriction
}

// Execute query using our functions helper
try {
    $rooms = getRooms($pdo, $filters);
} catch (PDOException $e) {
    $rooms = [];
    $error = "Error executing room search. Please try again.";
}
?>

<main class="page-hero">
    <div class="container">
        <h1>Accommodations</h1>
        <div class="breadcrumb">
            <a href="<?php echo BASE_URL; ?>index.php">Home</a>
            <i class="fa-solid fa-angle-right"></i>
            <span>Our Rooms</span>
        </div>
    </div>
</main>

<section class="section-padding" style="padding-top: 50px;">
    <div class="container rooms-page-layout">
        
        <!-- Sidebar Filter Panel -->
        <aside class="summary-card" style="padding: 25px; background-color: var(--bg-secondary); border: 1px solid var(--border-light); border-radius: var(--border-radius-lg); position: sticky; top: 110px;">
            <h3 style="margin-bottom: 20px; font-family: var(--font-heading);"><i class="fa-solid fa-sliders"></i> Filter Stays</h3>
            <form action="" method="GET" style="display: flex; flex-direction: column; gap: 20px;">
                
                <div class="form-group">
                    <label for="check_in">Check In</label>
                    <input type="date" id="check_in" name="check_in" class="form-control" value="<?php echo htmlspecialchars($checkIn); ?>">
                </div>
                
                <div class="form-group">
                    <label for="check_out">Check Out</label>
                    <input type="date" id="check_out" name="check_out" class="form-control" value="<?php echo htmlspecialchars($checkOut); ?>">
                </div>

                <div class="form-group">
                    <label for="location">Location</label>
                    <select id="location" name="location" class="form-control">
                        <option value="">All Locations</option>
                        <option value="Sanctuary Main Tower" <?php echo ($location == 'Sanctuary Main Tower') ? 'selected' : ''; ?>>Sanctuary Main Tower</option>
                        <option value="Lakeside Villas" <?php echo ($location == 'Lakeside Villas') ? 'selected' : ''; ?>>Lakeside Villas</option>
                        <option value="Skyline Suites" <?php echo ($location == 'Skyline Suites') ? 'selected' : ''; ?>>Skyline Suites</option>
                        <option value="Miami Beachfront" <?php echo ($location == 'Miami Beachfront') ? 'selected' : ''; ?>>Miami Beachfront</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="guests">Guests Limit</label>
                    <select id="guests" name="guests" class="form-control">
                        <option value="">Any Occupancy</option>
                        <option value="1" <?php echo ($guests == '1') ? 'selected' : ''; ?>>1 Guest</option>
                        <option value="2" <?php echo ($guests == '2') ? 'selected' : ''; ?>>2 Guests</option>
                        <option value="3" <?php echo ($guests == '3') ? 'selected' : ''; ?>>3 Guests</option>
                        <option value="4" <?php echo ($guests == '4') ? 'selected' : ''; ?>>4 Guests</option>
                        <option value="6" <?php echo ($guests == '6') ? 'selected' : ''; ?>>6 Guests</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="type">Room Category</label>
                    <select id="type" name="type" class="form-control">
                        <option value="">All Categories</option>
                        <option value="Single" <?php echo ($type == 'Single') ? 'selected' : ''; ?>>Single Room</option>
                        <option value="Double" <?php echo ($type == 'Double') ? 'selected' : ''; ?>>Double Room</option>
                        <option value="Deluxe" <?php echo ($type == 'Deluxe') ? 'selected' : ''; ?>>Deluxe Room</option>
                        <option value="Suite" <?php echo ($type == 'Suite') ? 'selected' : ''; ?>>Luxury Suite</option>
                    </select>
                </div>

                <!-- Price range filter slider -->
                <div class="form-group">
                    <label for="max_price" id="price-label">Max Price per night: <?php echo !empty($maxPrice) ? CURRENCY . $maxPrice : 'Any'; ?></label>
                    <input type="range" id="max_price" name="max_price" min="50" max="1000" step="10" class="form-control" style="padding: 0; height: 10px;" value="<?php echo !empty($maxPrice) ? htmlspecialchars($maxPrice) : '1000'; ?>">
                </div>

                <!-- Min rating filter -->
                <div class="form-group">
                    <label for="min_rating">Guest Review Rating</label>
                    <select id="min_rating" name="min_rating" class="form-control">
                        <option value="">Any Rating</option>
                        <option value="4.8" <?php echo ($minRating == '4.8') ? 'selected' : ''; ?>>Exceptional (4.8+)</option>
                        <option value="4.5" <?php echo ($minRating == '4.5') ? 'selected' : ''; ?>>Very Good (4.5+)</option>
                        <option value="4.0" <?php echo ($minRating == '4.0') ? 'selected' : ''; ?>>Good (4.0+)</option>
                    </select>
                </div>

                <!-- Amenities Checklist filter -->
                <div class="form-group">
                    <label>Amenities</label>
                    <div style="display: flex; flex-direction: column; gap: 8px; margin-top: 5px; font-size: 0.85rem; color: var(--text-muted);">
                        <?php 
                        $allAmenities = ['Wi-Fi', 'Balcony', 'Mini Bar', 'AC', 'Smart TV', 'Jacuzzi', 'Nespresso', 'Private Terrace', 'Ocean View'];
                        foreach ($allAmenities as $amenity):
                            $checked = in_array($amenity, $selectedAmenities) ? 'checked' : '';
                        ?>
                            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; text-transform: none;">
                                <input type="checkbox" name="amenities[]" value="<?php echo $amenity; ?>" <?php echo $checked; ?> style="cursor: pointer;">
                                <?php echo $amenity; ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 10px; margin-top: 10px;">
                    <button type="submit" class="btn btn-gold btn-sm" style="width: 100%;">Apply Search</button>
                    <a href="<?php echo BASE_URL; ?>pages/rooms.php" class="btn btn-dark btn-sm" style="width: 100%;">Reset Filters</a>
                </div>
            </form>
        </aside>

        <!-- Right Side: Rooms Grid/List display -->
        <div>
            <!-- Grid vs List Toggles, results count -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 15px; border-bottom: 1px solid var(--border-light); padding-bottom: 15px;">
                <p style="color: var(--text-muted); font-size: 0.95rem;">
                    Found <strong><?php echo count($rooms); ?></strong> luxury rooms matching your options
                </p>
                <div style="display: flex; gap: 10px;">
                    <button id="grid-view-btn" class="btn btn-outline-gold btn-sm" style="padding: 5px 12px; border-radius: 4px;" title="Grid View"><i class="fa-solid fa-grip"></i></button>
                    <button id="list-view-btn" class="btn btn-outline-gold btn-sm" style="padding: 5px 12px; border-radius: 4px;" title="List View"><i class="fa-solid fa-list"></i></button>
                </div>
            </div>

            <?php if (!empty($checkIn) && !empty($checkOut)): ?>
                <div style="margin-bottom: 30px; background-color: rgba(214,175,55,0.05); padding: 15px 25px; border-radius: var(--border-radius-sm); border: 1px solid var(--border-gold); font-size: 0.95rem;">
                    <p><i class="fa-solid fa-magnifying-glass"></i> Showing available rooms from <strong><?php echo formatDate($checkIn); ?></strong> to <strong><?php echo formatDate($checkOut); ?></strong></p>
                </div>
            <?php endif; ?>

            <div class="rooms-grid-container" id="rooms-container">
                <div class="rooms-grid">
                    <?php if (!empty($rooms)): ?>
                        <?php foreach ($rooms as $room): ?>
                            <div class="room-card">
                                <div class="room-image-wrapper">
                                    <!-- Wishlist Heart Overlay -->
                                    <button class="wishlist-toggle <?php echo isLoggedIn() && isRoomInWishlist($pdo, $_SESSION['user_id'], $room['id']) ? 'active' : ''; ?>" data-room-id="<?php echo $room['id']; ?>" title="Save to Wishlist">
                                        <i class="<?php echo isLoggedIn() && isRoomInWishlist($pdo, $_SESSION['user_id'], $room['id']) ? 'fa-solid' : 'fa-regular'; ?> fa-heart" <?php echo isLoggedIn() && isRoomInWishlist($pdo, $_SESSION['user_id'], $room['id']) ? 'style="color:#ef4444;"' : ''; ?>></i>
                                    </button>

                                    <!-- Price tag conversions -->
                                    <span class="room-price-tag" data-price="<?php echo $room['price_per_night']; ?>" data-price-suffix=" / night"><?php echo CURRENCY . number_format($room['price_per_night'], 2); ?> / night</span>
                                    <img src="<?php echo BASE_URL . $room['image_path']; ?>" alt="<?php echo htmlspecialchars($room['type']); ?> Room">
                                </div>
                                <div class="room-details-body">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                        <span class="room-type-label"><?php echo htmlspecialchars($room['type']); ?></span>
                                        
                                        <!-- Availability status tag -->
                                        <?php 
                                        $statusClass = 'badge-available';
                                        if ($room['status'] === 'occupied') $statusClass = 'badge-pending';
                                        elseif ($room['status'] === 'reserved') $statusClass = 'badge-confirmed';
                                        elseif ($room['status'] === 'maintenance') $statusClass = 'badge-failed';
                                        ?>
                                        <span class="badge <?php echo $statusClass; ?>" style="font-size: 0.65rem; padding: 2px 8px;">
                                            <?php echo htmlspecialchars($room['status']); ?>
                                        </span>
                                    </div>
                                    
                                    <h3>Room <?php echo htmlspecialchars($room['room_number']); ?></h3>
                                    
                                    <div class="star-rating">
                                        <i class="fa-solid fa-star"></i>
                                        <i class="fa-solid fa-star"></i>
                                        <i class="fa-solid fa-star"></i>
                                        <i class="fa-solid fa-star"></i>
                                        <i class="fa-solid fa-star-half-stroke"></i>
                                        <span style="font-size: 0.75rem; color: var(--text-muted); margin-left: 5px;">(<?php echo htmlspecialchars($room['rating']); ?> / 5.0)</span>
                                    </div>

                                    <p><?php echo htmlspecialchars(substr($room['description'], 0, 160)) . '...'; ?></p>
                                    
                                    <div class="room-specs" style="margin-bottom: 20px;">
                                        <span><i class="fa-solid fa-user-group"></i> Max occupants: <?php echo $room['max_occupancy']; ?></span>
                                        <span><i class="fa-solid fa-map-pin"></i> <?php echo htmlspecialchars($room['location']); ?></span>
                                    </div>
                                    
                                    <div class="card-footer-actions" style="display: flex; gap: 10px; margin-top: auto; align-items: center;">
                                        <a href="<?php echo BASE_URL; ?>pages/calendar.php?room_id=<?php echo $room['id']; ?>" class="btn btn-outline-gold btn-sm" title="Availability Calendar" style="padding: 10px 12px;"><i class="fa-solid fa-calendar-days"></i></a>
                                        <a href="<?php echo BASE_URL; ?>pages/room-details.php?id=<?php echo $room['id']; ?>&check_in=<?php echo urlencode($checkIn); ?>&check_out=<?php echo urlencode($checkOut); ?>&guests=<?php echo urlencode($guests); ?>" class="btn btn-outline-gold btn-sm" style="flex-grow: 1;">Details</a>
                                        
                                        <?php if (!empty($checkIn) && !empty($checkOut) && $room['status'] === 'available'): ?>
                                            <a href="<?php echo BASE_URL; ?>pages/booking.php?room_id=<?php echo $room['id']; ?>&check_in=<?php echo urlencode($checkIn); ?>&check_out=<?php echo urlencode($checkOut); ?>" class="btn btn-gold btn-sm" style="flex-grow: 1;">Book Now</a>
                                        <?php else: ?>
                                            <a href="<?php echo BASE_URL; ?>pages/room-details.php?id=<?php echo $room['id']; ?>&check_in=<?php echo urlencode($checkIn); ?>&check_out=<?php echo urlencode($checkOut); ?>" class="btn btn-gold btn-sm" style="flex-grow: 1;">Reserve</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="grid-column: 1/-1; text-align: center; padding: 60px 0;">
                            <i class="fa-solid fa-calendar-times" style="font-size: 3rem; color: var(--text-muted); margin-bottom: 20px;"></i>
                            <h3>No Rooms Available</h3>
                            <p style="color: var(--text-muted); margin-top: 10px;">We couldn't find any rooms matching your selected filters. Try broadening your criteria or dates.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Price Slider range logic
    const priceSlider = document.getElementById('max_price');
    const priceLabel = document.getElementById('price-label');
    
    if (priceSlider && priceLabel) {
        priceSlider.addEventListener('input', function() {
            let symbol = '$';
            const savedCurrency = localStorage.getItem('currency') || 'USD';
            if (typeof currencyConfig !== 'undefined' && currencyConfig[savedCurrency]) {
                symbol = currencyConfig[savedCurrency].symbol;
            }
            if (priceSlider.value == 1000) {
                priceLabel.innerText = "Max Price per night: Any";
            } else {
                priceLabel.innerText = `Max Price per night: ${symbol}${priceSlider.value}`;
            }
        });
    }

    // 2. Date validator limits
    const checkIn = document.getElementById('check_in');
    const checkOut = document.getElementById('check_out');
    
    const today = new Date().toISOString().split('T')[0];
    if (checkIn && !checkIn.value) checkIn.min = today;
    
    if (checkIn) {
        checkIn.addEventListener('change', function() {
            const nextDay = new Date(checkIn.value);
            nextDay.setDate(nextDay.getDate() + 1);
            checkOut.min = nextDay.toISOString().split('T')[0];
            if (checkOut.value && checkOut.value <= checkIn.value) {
                checkOut.value = checkOut.min;
            }
        });
    }

    // 3. Grid vs List View toggle logic
    const gridBtn = document.getElementById('grid-view-btn');
    const listBtn = document.getElementById('list-view-btn');
    const container = document.getElementById('rooms-container');
    
    // Save view to localStorage
    const savedView = localStorage.getItem('roomsView') || 'grid';
    setView(savedView);

    if (gridBtn && listBtn && container) {
        gridBtn.addEventListener('click', () => setView('grid'));
        listBtn.addEventListener('click', () => setView('list'));
    }

    function setView(viewType) {
        if (!container || !gridBtn || !listBtn) return;
        localStorage.setItem('roomsView', viewType);
        
        if (viewType === 'list') {
            container.className = "rooms-grid-container rooms-list";
            gridBtn.classList.remove('active');
            listBtn.classList.add('active');
        } else {
            container.className = "rooms-grid-container";
            gridBtn.classList.add('active');
            listBtn.classList.remove('active');
        }
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
