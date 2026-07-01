<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Access control: Customer account required
requireCustomer();

$user = getLoggedInUser($pdo);

// Fetch user's wishlist rooms
try {
    $stmt = $pdo->prepare("
        SELECT r.*, w.created_at as added_at 
        FROM wishlist w
        JOIN rooms r ON w.room_id = r.id
        WHERE w.user_id = ?
        ORDER BY w.created_at DESC
    ");
    $stmt->execute([$user['id']]);
    $rooms = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

$pageTitle = "My Saved Suites | " . HOTEL_NAME;
$loadAdminCss = true;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="admin-layout">
    <!-- User Sidebar Navigation -->
    <aside class="admin-sidebar">
        <ul class="admin-sidebar-menu">
            <li><a href="<?php echo BASE_URL; ?>user/dashboard.php"><i class="fa-solid fa-gauge"></i> Overview</a></li>
            <li><a href="<?php echo BASE_URL; ?>user/my-bookings.php"><i class="fa-solid fa-hotel"></i> Active Bookings</a></li>
            <li><a href="<?php echo BASE_URL; ?>user/booking-history.php"><i class="fa-solid fa-clock-rotate-left"></i> Booking History</a></li>
            <li class="active"><a href="<?php echo BASE_URL; ?>user/wishlist.php"><i class="fa-solid fa-heart"></i> My Wishlist</a></li>
            <li><a href="<?php echo BASE_URL; ?>user/profile.php"><i class="fa-solid fa-user-gear"></i> Profile Settings</a></li>
            <li class="dropdown-divider"></li>
            <li><a href="<?php echo BASE_URL; ?>auth/logout.php" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
        </ul>
    </aside>

    <!-- User Content Area -->
    <main class="admin-content">
        <div class="admin-page-header">
            <div>
                <h2>My Favorite Suites</h2>
                <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 5px;">Manage your favorited rooms and complete direct reservations.</p>
            </div>
            <div>
                <a href="<?php echo BASE_URL; ?>pages/rooms.php" class="btn btn-gold btn-sm"><i class="fa-solid fa-magnifying-glass"></i> Browse Suites</a>
            </div>
        </div>

        <div class="admin-panel-card">
            <h3 class="admin-panel-title">Saved Luxury Suites</h3>
            
            <?php if (!empty($rooms)): ?>
                <div class="rooms-grid-container" style="margin-top: 15px;">
                    <div class="rooms-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 25px;">
                        <?php foreach ($rooms as $room): ?>
                            <div class="room-card" id="room-card-<?php echo $room['id']; ?>" style="border: 1px solid var(--border-light); border-radius: var(--border-radius-md); overflow: hidden; background: var(--bg-secondary); display: flex; flex-direction: column; transition: all 0.3s ease;">
                                <div class="room-image-wrapper" style="position: relative; height: 200px; overflow: hidden;">
                                    <!-- Wishlist Heart Overlay -->
                                    <button class="wishlist-toggle active" data-room-id="<?php echo $room['id']; ?>" title="Remove from Wishlist" style="position: absolute; top: 15px; right: 15px; background: rgba(0,0,0,0.55); border: none; width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: all 0.3s; z-index: 5; backdrop-filter: blur(5px);">
                                        <i class="fa-solid fa-heart" style="color: #ef4444; font-size: 1.1rem;"></i>
                                    </button>
                                    
                                    <!-- Price Tag -->
                                    <span class="room-price-tag" data-price="<?php echo $room['price_per_night']; ?>" style="position: absolute; bottom: 15px; left: 15px; background: rgba(15, 23, 42, 0.85); color: var(--accent-gold); padding: 5px 12px; font-size: 0.85rem; font-weight: 600; border-radius: var(--border-radius-sm); border: 1px solid var(--border-gold); z-index: 5; backdrop-filter: blur(5px);">
                                        <?php echo CURRENCY . number_format($room['price_per_night'], 2); ?> / night
                                    </span>
                                    
                                    <img src="<?php echo BASE_URL . $room['image_path']; ?>" alt="Room Image" style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s ease;">
                                </div>
                                
                                <div class="room-details-body" style="padding: 20px; display: flex; flex-direction: column; flex-grow: 1; gap: 12px;">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <span class="room-type-label" style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; color: var(--accent-gold); font-weight: 600;"><?php echo htmlspecialchars($room['type']); ?> Room</span>
                                        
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
                                    
                                    <h3 style="font-size: 1.25rem; font-weight: 700; font-family: var(--font-body); margin: 0; color: var(--text-primary);">Room <?php echo htmlspecialchars($room['room_number']); ?></h3>
                                    
                                    <div class="star-rating" style="display: flex; align-items: center; gap: 3px; color: var(--accent-gold); font-size: 0.8rem;">
                                        <i class="fa-solid fa-star"></i>
                                        <i class="fa-solid fa-star"></i>
                                        <i class="fa-solid fa-star"></i>
                                        <i class="fa-solid fa-star"></i>
                                        <i class="fa-solid fa-star-half-stroke"></i>
                                        <span style="font-size: 0.75rem; color: var(--text-muted); margin-left: 5px;">(<?php echo htmlspecialchars($room['rating']); ?> / 5.0)</span>
                                    </div>

                                    <p style="font-size: 0.85rem; color: var(--text-muted); line-height: 1.5; margin: 0; flex-grow: 1;">
                                        <?php echo htmlspecialchars(substr($room['description'], 0, 110)) . '...'; ?>
                                    </p>
                                    
                                    <div class="room-specs" style="display: flex; justify-content: space-between; font-size: 0.8rem; color: var(--text-muted); border-top: 1px solid var(--border-light); padding-top: 10px; margin-top: 5px;">
                                        <span><i class="fa-solid fa-user-group"></i> Max: <?php echo $room['max_occupancy']; ?> Guests</span>
                                        <span><i class="fa-solid fa-map-pin"></i> <?php echo htmlspecialchars($room['location']); ?></span>
                                    </div>
                                    
                                    <div class="card-footer-actions" style="display: flex; gap: 10px; margin-top: auto;">
                                        <a href="<?php echo BASE_URL; ?>pages/room-details.php?id=<?php echo $room['id']; ?>" class="btn btn-outline-gold btn-sm" style="flex-grow: 1; text-align: center; justify-content: center; font-size: 0.75rem; padding: 8px;">Details</a>
                                        
                                        <?php if ($room['status'] === 'available'): ?>
                                            <a href="<?php echo BASE_URL; ?>pages/room-details.php?id=<?php echo $room['id']; ?>" class="btn btn-gold btn-sm" style="flex-grow: 1; text-align: center; justify-content: center; font-size: 0.75rem; padding: 8px;">Book Now</a>
                                        <?php else: ?>
                                            <button class="btn btn-dark btn-sm" style="flex-grow: 1; opacity: 0.5; font-size: 0.75rem; padding: 8px;" disabled>Reserved</button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 60px 0; color: var(--text-muted);">
                    <i class="fa-regular fa-heart" style="font-size: 4rem; margin-bottom: 20px; color: rgba(214,175,55,0.15);"></i>
                    <h4>Your Wishlist is Empty</h4>
                    <p style="margin-top: 10px; font-size: 0.95rem; color: var(--text-muted);">Save rooms when browsing to keep track of suites you would love to stay in.</p>
                    <a href="<?php echo BASE_URL; ?>pages/rooms.php" class="btn btn-gold btn-sm" style="margin-top: 20px;">Explore Suites</a>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Wishlist Dynamic Toggling Client Action -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const wishlistButtons = document.querySelectorAll('.wishlist-toggle');
    
    wishlistButtons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const roomId = this.getAttribute('data-room-id');
            const card = document.getElementById('room-card-' + roomId);
            
            // Post async parameters to toggle wishlist
            fetch('<?php echo BASE_URL; ?>user/toggle-wishlist.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'room_id=' + roomId + '&csrf_token=' + encodeURIComponent(window.CSRF_TOKEN || '')
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'removed') {
                    // Smoothly animate dismissal
                    if (card) {
                        card.style.opacity = '0';
                        card.style.transform = 'scale(0.85)';
                        card.style.transition = 'all 0.4s cubic-bezier(0.4, 0, 0.2, 1)';
                        setTimeout(() => {
                            card.remove();
                            // Reload if no cards remain to render empty state
                            if (document.querySelectorAll('.room-card').length === 0) {
                                window.location.reload();
                            }
                        }, 400);
                    }
                }
            })
            .catch(err => console.error('Error toggling favorite stay:', err));
        });
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
