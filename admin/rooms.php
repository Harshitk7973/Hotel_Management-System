<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Authorized roles: admin, manager, receptionist
requireRole(['admin', 'manager', 'receptionist']);

$error = '';
$success = '';

try {
    $branches = $pdo->query("SELECT id, name FROM branches ORDER BY name ASC")->fetchAll();
} catch (PDOException $e) {
    $branches = [];
}

$userRole = $_SESSION['user_role'] ?? '';

function saveRoomVideo($pdo, $roomId, $path, $type) {
    if (empty($path)) {
        $stmt = $pdo->prepare("DELETE FROM room_videos WHERE room_id = ? AND video_type = ?");
        $stmt->execute([$roomId, $type]);
    } else {
        $stmt = $pdo->prepare("SELECT id FROM room_videos WHERE room_id = ? AND video_type = ?");
        $stmt->execute([$roomId, $type]);
        if ($stmt->fetch()) {
            $stmt = $pdo->prepare("UPDATE room_videos SET video_path = ? WHERE room_id = ? AND video_type = ?");
            $stmt->execute([$path, $roomId, $type]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO room_videos (room_id, video_path, video_type) VALUES (?, ?, ?)");
            $stmt->execute([$roomId, $path, $type]);
        }
    }
}

// Handle CRUD Operations (Restricted to admin, manager, receptionist)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (in_array($userRole, ['housekeeper', 'maintenance'])) {
        $error = "Permission Denied: Housekeepers and Maintenance staff cannot modify stay spaces.";
    } elseif (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF token validation failed. Please refresh the page and try again.";
    } else {
        $action = sanitize($_POST['room_action'] ?? '');
        
        // 1. ADD or EDIT Room
        if ($action === 'add' || $action === 'edit') {
            $roomId = sanitize($_POST['room_id'] ?? '');
            $roomNumber = sanitize($_POST['room_number'] ?? '');
            $type = sanitize($_POST['type'] ?? 'Deluxe');
            $price = sanitize($_POST['price_per_night'] ?? 150.00);
            $occupancy = sanitize($_POST['max_occupancy'] ?? 2);
            $status = sanitize($_POST['status'] ?? 'available');
            $floorNumber = intval($_POST['floor_number'] ?? 1);
            $amenities = sanitize($_POST['amenities'] ?? '');
            $description = sanitize($_POST['description'] ?? '');
            $branchId = intval($_POST['branch_id'] ?? 1);
            $videoPath = sanitize($_POST['video_path'] ?? '');
            $tourPath = sanitize($_POST['tour_360_path'] ?? '');
            
            if (empty($roomNumber) || empty($price) || empty($occupancy) || empty($description)) {
                $error = "Please fill in all the required room fields.";
            } else {
                // Secure Image Upload handling
                $imagePath = '';
                if (isset($_FILES['room_image']) && $_FILES['room_image']['error'] === UPLOAD_ERR_OK) {
                    $fileTmpPath = $_FILES['room_image']['tmp_name'];
                    
                    // Validate file size limit (5MB)
                    $maxFileSize = 5 * 1024 * 1024;
                    if ($_FILES['room_image']['size'] > $maxFileSize) {
                        $error = "File size exceeds the maximum limit of 5MB.";
                    } else {
                        // Validate MIME type securely using mime_content_type
                        $mimeType = mime_content_type($fileTmpPath);
                        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];
                        
                        if (!in_array($mimeType, $allowedMimeTypes)) {
                            $error = "Invalid file type. Only JPEG, PNG, and WEBP images are allowed.";
                        } else {
                            // Validate image integrity using getimagesize
                            $imageSizeInfo = getimagesize($fileTmpPath);
                            if ($imageSizeInfo === false) {
                                $error = "Uploaded file is not a valid image.";
                            } else {
                                // Map MIME type to extension to avoid extension spoofing
                                $extensionMap = [
                                    'image/jpeg' => 'jpg',
                                    'image/png'  => 'png',
                                    'image/webp' => 'webp'
                                ];
                                $fileExtension = $extensionMap[$mimeType] ?? 'jpg';
                                
                                if (!is_dir(UPLOAD_PATH)) {
                                    mkdir(UPLOAD_PATH, 0755, true);
                                }
                                
                                // Generate secure randomized filename to prevent overwrites or directory traversal
                                $randomName = bin2hex(random_bytes(16));
                                $newFileName = 'room_' . $randomName . '_' . time() . '.' . $fileExtension;
                                $destPath = UPLOAD_PATH . $newFileName;
                                
                                if (move_uploaded_file($fileTmpPath, $destPath)) {
                                    $imagePath = 'uploads/' . $newFileName;
                                } else {
                                    $error = "Failed to save the uploaded image.";
                                }
                            }
                        }
                    }
                } elseif (isset($_FILES['room_image']) && $_FILES['room_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $error = "Error uploading file. Error code: " . $_FILES['room_image']['error'];
                }

                if (empty($error)) {
                    try {
                        if ($action === 'add') {
                            // Check duplicate room number
                            $stmt = $pdo->prepare("SELECT id FROM rooms WHERE room_number = ?");
                            $stmt->execute([$roomNumber]);
                            if ($stmt->fetch()) {
                                $error = "A room with number " . $roomNumber . " already exists.";
                            } else {
                                if (empty($imagePath)) {
                                    $imagePath = 'assets/images/rooms/deluxe-101.jpg'; // fallback
                                }
                                
                                $stmt = $pdo->prepare("INSERT INTO rooms (branch_id, room_number, type, price_per_night, max_occupancy, status, floor_number, amenities, description, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                                $stmt->execute([$branchId, $roomNumber, $type, $price, $occupancy, $status, $floorNumber, $amenities, $description, $imagePath]);
                                $roomId = $pdo->lastInsertId();
                                
                                saveRoomVideo($pdo, $roomId, $videoPath, 'promo');
                                saveRoomVideo($pdo, $roomId, $tourPath, 'tour');
                                
                                $success = "Room " . $roomNumber . " added successfully.";
                                logActivity($pdo, 'Room Added', "Room $roomNumber registered (Type: $type, Cost: $price, Floor: $floorNumber).");
                            }
                        } elseif ($action === 'edit') {
                            if (!empty($imagePath)) {
                                $stmt = $pdo->prepare("UPDATE rooms SET branch_id = ?, room_number = ?, type = ?, price_per_night = ?, max_occupancy = ?, status = ?, floor_number = ?, amenities = ?, description = ?, image_path = ? WHERE id = ?");
                                $stmt->execute([$branchId, $roomNumber, $type, $price, $occupancy, $status, $floorNumber, $amenities, $description, $imagePath, $roomId]);
                            } else {
                                $stmt = $pdo->prepare("UPDATE rooms SET branch_id = ?, room_number = ?, type = ?, price_per_night = ?, max_occupancy = ?, status = ?, floor_number = ?, amenities = ?, description = ? WHERE id = ?");
                                $stmt->execute([$branchId, $roomNumber, $type, $price, $occupancy, $status, $floorNumber, $amenities, $description, $roomId]);
                            }
                            
                            saveRoomVideo($pdo, $roomId, $videoPath, 'promo');
                            saveRoomVideo($pdo, $roomId, $tourPath, 'tour');
                            
                            $success = "Room " . $roomNumber . " updated successfully.";
                            logActivity($pdo, 'Room Edited', "Room $roomNumber details modified.");
                        }
                        
                        // Handle multiple secondary gallery images uploading
                        if (!empty($roomId) && isset($_FILES['room_gallery'])) {
                            $totalFiles = count($_FILES['room_gallery']['name']);
                            for ($i = 0; $i < $totalFiles; $i++) {
                                if ($_FILES['room_gallery']['error'][$i] === UPLOAD_ERR_OK) {
                                    $fileArray = [
                                        'name' => $_FILES['room_gallery']['name'][$i],
                                        'type' => $_FILES['room_gallery']['type'][$i],
                                        'tmp_name' => $_FILES['room_gallery']['tmp_name'][$i],
                                        'error' => $_FILES['room_gallery']['error'][$i],
                                        'size' => $_FILES['room_gallery']['size'][$i]
                                    ];
                                    $val = validateImageUpload($fileArray);
                                    if ($val === true) {
                                        $randomName = bin2hex(random_bytes(16));
                                        $ext = strtolower(pathinfo($fileArray['name'], PATHINFO_EXTENSION));
                                        $newFileName = 'gallery_' . $randomName . '_' . time() . '.' . $ext;
                                        $destPath = UPLOAD_PATH . $newFileName;
                                        
                                        if (move_uploaded_file($fileArray['tmp_name'], $destPath)) {
                                            $relPath = 'uploads/' . $newFileName;
                                            $stmt = $pdo->prepare("INSERT INTO room_images (room_id, image_path) VALUES (?, ?)");
                                            $stmt->execute([$roomId, $relPath]);
                                        }
                                    }
                                }
                            }
                        }
                    } catch (PDOException $e) {
                        $error = "Operation failed: " . $e->getMessage();
                    }
                }
            }
        }
        
        // 2. DELETE Room
        elseif ($action === 'delete') {
            $roomId = sanitize($_POST['room_id'] ?? '');
            try {
                $stmt = $pdo->prepare("DELETE FROM rooms WHERE id = ?");
                $stmt->execute([$roomId]);
                $success = "Room deleted successfully.";
                logActivity($pdo, 'Room Deleted', "Room ID $roomId removed from stay catalog.");
            } catch (PDOException $e) {
                $error = "Deletion failed. Room may be linked to active bookings. Error: " . $e->getMessage();
            }
        }
    }
}

// Search, Filter and Sort Parameters
$search = sanitize($_GET['search'] ?? '');
$filterType = sanitize($_GET['type'] ?? '');
$filterStatus = sanitize($_GET['status'] ?? '');
$filterFloor = sanitize($_GET['floor'] ?? '');
$sortBy = sanitize($_GET['sort'] ?? 'room_number');
$sortOrder = sanitize($_GET['order'] ?? 'ASC');

// Build SQL query dynamically
$sql = "SELECT r.*, 
               (SELECT video_path FROM room_videos WHERE room_id = r.id AND video_type = 'promo' LIMIT 1) as video_path,
               (SELECT video_path FROM room_videos WHERE room_id = r.id AND video_type = 'tour' LIMIT 1) as tour_path,
               b.name as branch_name
        FROM rooms r
        LEFT JOIN branches b ON r.branch_id = b.id
        WHERE 1=1";
$params = [];

if (!empty($search)) {
    $sql .= " AND (r.room_number LIKE ? OR r.description LIKE ? OR r.amenities LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if (!empty($filterType)) {
    $sql .= " AND r.type = ?";
    $params[] = $filterType;
}
if (!empty($filterStatus)) {
    $sql .= " AND r.status = ?";
    $params[] = $filterStatus;
}
if (!empty($filterFloor)) {
    $sql .= " AND r.floor_number = ?";
    $params[] = intval($filterFloor);
}

// Allowed sort fields
$allowedSortMap = [
    'room_number' => 'r.room_number',
    'type' => 'r.type',
    'price_per_night' => 'r.price_per_night',
    'max_occupancy' => 'r.max_occupancy',
    'status' => 'r.status',
    'floor_number' => 'r.floor_number'
];
$sortCol = $allowedSortMap[$sortBy] ?? 'r.room_number';
if ($sortOrder !== 'ASC' && $sortOrder !== 'DESC') {
    $sortOrder = 'ASC';
}
$sql .= " ORDER BY $sortCol $sortOrder";

// Count query for pagination
$countSql = "SELECT COUNT(*) FROM rooms r WHERE 1=1";
if (!empty($search)) {
    $countSql .= " AND (r.room_number LIKE ? OR r.description LIKE ? OR r.amenities LIKE ?)";
}
if (!empty($filterType)) {
    $countSql .= " AND r.type = ?";
}
if (!empty($filterStatus)) {
    $countSql .= " AND r.status = ?";
}
if (!empty($filterFloor)) {
    $countSql .= " AND r.floor_number = ?";
}

try {
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $totalRoomsCount = $countStmt->fetchColumn() ?: 0;
} catch (PDOException $e) {
    $totalRoomsCount = 0;
}

$limit = 10;
$totalPages = ceil($totalRoomsCount / $limit);
$page = isset($_GET['page']) ? max(1, min($totalPages, intval($_GET['page']))) : 1;
if ($totalPages < 1) $page = 1;
$offset = ($page - 1) * $limit;

$sql .= " LIMIT $limit OFFSET $offset";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rooms = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database query error: " . $e->getMessage());
}

$pageTitle = "Configure Stay Rooms | Hotel Console";
$loadAdminCss = true;
$loadAdminJs = true;
$loadValidationJs = true;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="admin-layout">
    <!-- Admin Sidebar -->
    <aside class="admin-sidebar">
        <!-- Logo -->
        <div class="lodgify-logo" style="margin-bottom: 20px;">
            <div class="lodgify-logo-icon">
                <span></span><span></span>
                <span></span><span></span>
            </div>
            <span>Lodgify</span>
            <span style="font-size: 0.65rem; background-color: #e2f784; color: #051611; font-weight: 700; padding: 2px 6px; border-radius: 20px; margin-left: 6px;">V 1.0</span>
        </div>

        <ul class="admin-sidebar-menu">
            <li><a href="<?php echo BASE_URL; ?>admin/dashboard.php"><i class="fa-solid fa-chart-pie"></i> Dashboard</a></li>
            <li><a href="<?php echo BASE_URL; ?>admin/bookings.php"><i class="fa-solid fa-calendar-check"></i> Reservations</a></li>
            <li class="active"><a href="<?php echo BASE_URL; ?>admin/rooms.php"><i class="fa-solid fa-door-open"></i> Rooms</a></li>
            <li><a href="<?php echo BASE_URL; ?>admin/customers.php"><i class="fa-solid fa-users"></i> Guests</a></li>
            <?php if (in_array($userRole, ['admin', 'manager'])): ?>
                <li><a href="<?php echo BASE_URL; ?>admin/staff.php"><i class="fa-solid fa-user-tie"></i> Staff Roster</a></li>
            <?php endif; ?>
            <li><a href="<?php echo BASE_URL; ?>admin/housekeeping.php"><i class="fa-solid fa-broom"></i> Housekeeping</a></li>
            <?php if (in_array($userRole, ['admin', 'manager', 'accountant'])): ?>
                <li><a href="<?php echo BASE_URL; ?>admin/payments.php"><i class="fa-solid fa-wallet"></i> Financials</a></li>
                <li><a href="<?php echo BASE_URL; ?>admin/reports.php"><i class="fa-solid fa-star-half-stroke"></i> Reports</a></li>
            <?php endif; ?>
            <?php if (in_array($userRole, ['admin', 'manager'])): ?>
                <li><a href="<?php echo BASE_URL; ?>admin/coupons.php"><i class="fa-solid fa-tags"></i> Coupons</a></li>
                <li><a href="<?php echo BASE_URL; ?>admin/reviews.php"><i class="fa-solid fa-comment-dots"></i> Guest Reviews</a></li>
                <li><a href="<?php echo BASE_URL; ?>admin/settings.php"><i class="fa-solid fa-gears"></i> General Settings</a></li>
            <?php endif; ?>
            <?php if (in_array($userRole, ['admin', 'manager', 'receptionist', 'housekeeper', 'maintenance'])): ?>
                <li><a href="<?php echo BASE_URL; ?>admin/restaurant.php"><i class="fa-solid fa-utensils"></i> POS & Dining</a></li>
                <li><a href="<?php echo BASE_URL; ?>admin/events.php"><i class="fa-solid fa-champagne-glasses"></i> Events Planning</a></li>
                <li><a href="<?php echo BASE_URL; ?>admin/inventory.php"><i class="fa-solid fa-warehouse"></i> Inventory Logs</a></li>
                <li><a href="<?php echo BASE_URL; ?>admin/tickets.php"><i class="fa-solid fa-headset"></i> Tickets Desk</a></li>
                <li><a href="<?php echo BASE_URL; ?>admin/hr.php"><i class="fa-solid fa-user-group"></i> Staff HR Center</a></li>
            <?php endif; ?>
            <li class="dropdown-divider"></li>
            <li><a href="<?php echo BASE_URL; ?>auth/logout.php" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
        </ul>
    </aside>

    <!-- Admin Content -->
    <main class="admin-content">
        <div class="admin-page-header">
            <h2>Room Directory Management</h2>
            <?php if (!in_array($userRole, ['housekeeper', 'maintenance'])): ?>
                <button id="add-room-btn" class="btn btn-gold btn-sm"><i class="fa-solid fa-plus"></i> Add Stay Room</button>
            <?php endif; ?>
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

        <!-- Search & Filter panel -->
        <div class="admin-panel-card" style="padding: 15px 20px;">
            <form method="GET" action="" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-end;">
                <div class="form-group" style="flex-grow: 1; min-width: 200px;">
                    <label for="search" style="font-size: 0.75rem; font-weight: 600;">Search Room or Amenities</label>
                    <input type="text" id="search" name="search" class="form-control" placeholder="e.g. 101, Balcony, Jacuzzi" value="<?php echo htmlspecialchars($search); ?>" style="padding: 8px 12px; height: 38px;">
                </div>
                
                <div class="form-group" style="width: 150px;">
                    <label for="filter_type" style="font-size: 0.75rem; font-weight: 600;">Category</label>
                    <select id="filter_type" name="type" class="form-control" style="padding: 8px 12px; height: 38px;">
                        <option value="">All Categories</option>
                        <option value="Single" <?php echo ($filterType === 'Single') ? 'selected' : ''; ?>>Single</option>
                        <option value="Double" <?php echo ($filterType === 'Double') ? 'selected' : ''; ?>>Double</option>
                        <option value="Deluxe" <?php echo ($filterType === 'Deluxe') ? 'selected' : ''; ?>>Deluxe</option>
                        <option value="Suite" <?php echo ($filterType === 'Suite') ? 'selected' : ''; ?>>Suite</option>
                    </select>
                </div>

                <div class="form-group" style="width: 150px;">
                    <label for="filter_status" style="font-size: 0.75rem; font-weight: 600;">Status</label>
                    <select id="filter_status" name="status" class="form-control" style="padding: 8px 12px; height: 38px;">
                        <option value="">All Statuses</option>
                        <option value="available" <?php echo ($filterStatus === 'available') ? 'selected' : ''; ?>>Available</option>
                        <option value="occupied" <?php echo ($filterStatus === 'occupied') ? 'selected' : ''; ?>>Occupied</option>
                        <option value="reserved" <?php echo ($filterStatus === 'reserved') ? 'selected' : ''; ?>>Reserved</option>
                        <option value="maintenance" <?php echo ($filterStatus === 'maintenance') ? 'selected' : ''; ?>>Maintenance</option>
                    </select>
                </div>

                <div class="form-group" style="width: 120px;">
                    <label for="filter_floor" style="font-size: 0.75rem; font-weight: 600;">Floor</label>
                    <select id="filter_floor" name="floor" class="form-control" style="padding: 8px 12px; height: 38px;">
                        <option value="">All Floors</option>
                        <option value="1" <?php echo ($filterFloor === '1') ? 'selected' : ''; ?>>Floor 1</option>
                        <option value="2" <?php echo ($filterFloor === '2') ? 'selected' : ''; ?>>Floor 2</option>
                        <option value="3" <?php echo ($filterFloor === '3') ? 'selected' : ''; ?>>Floor 3</option>
                    </select>
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-gold btn-sm" style="height: 38px; padding: 0 20px;"><i class="fa-solid fa-filter"></i> Apply</button>
                    <a href="rooms.php" class="btn btn-dark btn-sm" style="height: 38px; padding: 0 20px; display: inline-flex; align-items: center; justify-content: center;"><i class="fa-solid fa-rotate-left"></i> Reset</a>
                </div>
            </form>
        </div>

        <!-- Rooms List Table -->
        <div class="admin-panel-card">
            <h3 class="admin-panel-title">Active Rooms Catalog</h3>
            
            <div class="table-responsive">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>
                                <a href="?sort=room_number&order=<?php echo ($sortBy === 'room_number' && $sortOrder === 'ASC') ? 'DESC' : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&type=<?php echo urlencode($filterType); ?>&status=<?php echo urlencode($filterStatus); ?>&floor=<?php echo urlencode($filterFloor); ?>">
                                    Room Info <?php if ($sortBy === 'room_number') echo $sortOrder === 'ASC' ? '▲' : '▼'; ?>
                                </a>
                            </th>
                            <th>Hotel Branch</th>
                            <th>
                                <a href="?sort=type&order=<?php echo ($sortBy === 'type' && $sortOrder === 'ASC') ? 'DESC' : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&type=<?php echo urlencode($filterType); ?>&status=<?php echo urlencode($filterStatus); ?>&floor=<?php echo urlencode($filterFloor); ?>">
                                    Category <?php if ($sortBy === 'type') echo $sortOrder === 'ASC' ? '▲' : '▼'; ?>
                                </a>
                            </th>
                            <th>
                                <a href="?sort=floor_number&order=<?php echo ($sortBy === 'floor_number' && $sortOrder === 'ASC') ? 'DESC' : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&type=<?php echo urlencode($filterType); ?>&status=<?php echo urlencode($filterStatus); ?>&floor=<?php echo urlencode($filterFloor); ?>">
                                    Floor <?php if ($sortBy === 'floor_number') echo $sortOrder === 'ASC' ? '▲' : '▼'; ?>
                                </a>
                            </th>
                            <th>
                                <a href="?sort=price_per_night&order=<?php echo ($sortBy === 'price_per_night' && $sortOrder === 'ASC') ? 'DESC' : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&type=<?php echo urlencode($filterType); ?>&status=<?php echo urlencode($filterStatus); ?>&floor=<?php echo urlencode($filterFloor); ?>">
                                    Nightly Cost <?php if ($sortBy === 'price_per_night') echo $sortOrder === 'ASC' ? '▲' : '▼'; ?>
                                </a>
                            </th>
                            <th>Max Occupants</th>
                            <th>Amenities</th>
                            <th>
                                <a href="?sort=status&order=<?php echo ($sortBy === 'status' && $sortOrder === 'ASC') ? 'DESC' : 'ASC'; ?>&search=<?php echo urlencode($search); ?>&type=<?php echo urlencode($filterType); ?>&status=<?php echo urlencode($filterStatus); ?>&floor=<?php echo urlencode($filterFloor); ?>">
                                    Status <?php if ($sortBy === 'status') echo $sortOrder === 'ASC' ? '▲' : '▼'; ?>
                                </a>
                            </th>
                            <?php if (!in_array($userRole, ['housekeeper', 'maintenance'])): ?>
                                <th>Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($rooms)): ?>
                            <?php foreach ($rooms as $room): ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 15px;">
                                            <img src="<?php echo BASE_URL . $room['image_path']; ?>" alt="Room space" style="width: 60px; height: 40px; object-fit: cover; border-radius: var(--border-radius-sm); border: 1px solid var(--border-light);">
                                            <strong>Room <?php echo htmlspecialchars($room['room_number']); ?></strong>
                                        </div>
                                    </td>
                                    <td><span style="font-size: 0.85rem; color: var(--text-muted);"><i class="fa-solid fa-hotel"></i> <?php echo htmlspecialchars($room['branch_name'] ?: 'Main Tower'); ?></span></td>
                                    <td><span class="gold-text"><?php echo htmlspecialchars($room['type']); ?></span></td>
                                    <td>Floor <?php echo $room['floor_number']; ?></td>
                                    <td><strong><?php echo CURRENCY . number_format($room['price_per_night'], 2); ?></strong></td>
                                    <td><?php echo $room['max_occupancy']; ?> Guests</td>
                                    <td>
                                        <div style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 0.8rem; color: var(--text-muted);" title="<?php echo htmlspecialchars($room['amenities']); ?>">
                                            <?php echo htmlspecialchars($room['amenities'] ?: 'None'); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo $room['status']; ?>">
                                            <?php echo htmlspecialchars($room['status']); ?>
                                        </span>
                                    </td>
                                    <?php if (!in_array($userRole, ['housekeeper', 'maintenance'])): ?>
                                        <td>
                                            <div style="display: flex; gap: 8px;">
                                                <button class="btn btn-dark btn-sm edit-room-btn" style="padding: 5px 10px; font-size: 0.7rem;"
                                                    data-id="<?php echo $room['id']; ?>"
                                                    data-number="<?php echo htmlspecialchars($room['room_number']); ?>"
                                                    data-type="<?php echo htmlspecialchars($room['type']); ?>"
                                                    data-price="<?php echo htmlspecialchars($room['price_per_night']); ?>"
                                                    data-occupancy="<?php echo htmlspecialchars($room['max_occupancy']); ?>"
                                                    data-status="<?php echo htmlspecialchars($room['status']); ?>"
                                                    data-floor="<?php echo htmlspecialchars($room['floor_number']); ?>"
                                                    data-amenities="<?php echo htmlspecialchars($room['amenities']); ?>"
                                                    data-description="<?php echo htmlspecialchars($room['description']); ?>"
                                                    data-branch="<?php echo $room['branch_id']; ?>"
                                                    data-video="<?php echo htmlspecialchars($room['video_path'] ?? ''); ?>"
                                                    data-tour="<?php echo htmlspecialchars($room['tour_path'] ?? ''); ?>">
                                                    <i class="fa-solid fa-edit"></i> Edit
                                                </button>
                                                
                                                <form action="" method="POST" style="display: inline;">
                                                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                    <input type="hidden" name="room_action" value="delete">
                                                    <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                                                    <button type="submit" class="btn btn-dark btn-sm confirm-delete" style="padding: 5px 10px; font-size: 0.7rem; color: var(--danger); border-color: rgba(239,68,68,0.2);" data-message="Are you sure you want to delete Room <?php echo $room['room_number']; ?>?">
                                                        <i class="fa-solid fa-trash-can"></i> Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?php echo !in_array($userRole, ['housekeeper', 'maintenance']) ? '8' : '7'; ?>" style="text-align: center; color: var(--text-muted); padding: 35px 0;">No rooms configured. Click "Add Stay Room" to initialize stay spaces.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ($totalPages > 1): ?>
                <div class="pagination" style="display: flex; justify-content: center; gap: 8px; margin-top: 20px; padding-bottom: 15px;">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&type=<?php echo urlencode($filterType); ?>&status=<?php echo urlencode($filterStatus); ?>&floor=<?php echo urlencode($filterFloor); ?>&sort=<?php echo urlencode($sortBy); ?>&order=<?php echo urlencode($sortOrder); ?>" class="btn btn-dark btn-sm">&laquo; Previous</a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&type=<?php echo urlencode($filterType); ?>&status=<?php echo urlencode($filterStatus); ?>&floor=<?php echo urlencode($filterFloor); ?>&sort=<?php echo urlencode($sortBy); ?>&order=<?php echo urlencode($sortOrder); ?>" class="btn <?php echo ($i === $page) ? 'btn-gold' : 'btn-dark'; ?> btn-sm"><?php echo $i; ?></a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&type=<?php echo urlencode($filterType); ?>&status=<?php echo urlencode($filterStatus); ?>&floor=<?php echo urlencode($filterFloor); ?>&sort=<?php echo urlencode($sortBy); ?>&order=<?php echo urlencode($sortOrder); ?>" class="btn btn-dark btn-sm">Next &raquo;</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Modal dialog for ADD / EDIT Room -->
<div id="room-modal" class="modal-overlay">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 id="modal-title">Add Stay Room</h3>
            <button id="modal-close-btn" class="btn-close">&times;</button>
        </div>
        <form id="room-form" action="" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="room_action" id="room-action" value="add">
            <input type="hidden" name="room_id" id="room-id" value="">
            
            <div class="modal-body">
                <div class="admin-form-grid">
                    <div class="form-group">
                        <label for="branch_id">Hotel Branch *</label>
                        <select id="branch_id" name="branch_id" class="form-control" required>
                            <?php foreach ($branches as $b): ?>
                                <option value="<?php echo $b['id']; ?>"><?php echo htmlspecialchars($b['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="room_number">Room Number *</label>
                        <input type="text" id="room_number" name="room_number" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="type">Category *</label>
                        <select id="type" name="type" class="form-control" required>
                            <option value="Single">Single Room</option>
                            <option value="Double">Double Room</option>
                            <option value="Deluxe">Deluxe Room</option>
                            <option value="Suite">Luxury Suite</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="floor_number">Floor Number *</label>
                        <input type="number" id="floor_number" name="floor_number" class="form-control" min="1" max="10" required>
                    </div>

                    <div class="form-group">
                        <label for="price_per_night">Nightly Cost ($) *</label>
                        <input type="number" id="price_per_night" name="price_per_night" class="form-control" step="0.01" min="10" required>
                    </div>

                    <div class="form-group">
                        <label for="max_occupancy">Max Occupants *</label>
                        <input type="number" id="max_occupancy" name="max_occupancy" class="form-control" min="1" required>
                    </div>

                    <div class="form-group">
                        <label for="status">Room Status</label>
                        <select id="status" name="status" class="form-control">
                            <option value="available">Available</option>
                            <option value="occupied">Occupied</option>
                            <option value="reserved">Reserved</option>
                            <option value="maintenance">Under Maintenance</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="video_path">Promo Video Link (URL)</label>
                        <input type="url" id="video_path" name="video_path" class="form-control" placeholder="https://youtube.com/embed/example">
                    </div>

                    <div class="form-group">
                        <label for="tour_360_path">360° Virtual Tour Link (URL)</label>
                        <input type="url" id="tour_360_path" name="tour_360_path" class="form-control" placeholder="https://google.com/maps/embed/example">
                    </div>

                    <div class="form-group admin-form-full">
                        <label for="amenities">Room Amenities (comma-separated list)</label>
                        <input type="text" id="amenities" name="amenities" class="form-control" placeholder="e.g. Wi-Fi, Balcony, Jacuzzi, AC, Smart TV">
                    </div>

                    <div class="form-group">
                        <label for="room_image">Room Display Image (Primary)</label>
                        <input type="file" id="room_image" name="room_image" class="form-control" style="padding: 8px 12px;">
                    </div>

                    <div class="form-group">
                        <label for="room_gallery">Room Gallery (Upload Multiple Images)</label>
                        <input type="file" id="room_gallery" name="room_gallery[]" class="form-control" multiple style="padding: 8px 12px;">
                    </div>

                    <div class="form-group admin-form-full">
                        <label for="description">Room Description *</label>
                        <textarea id="description" name="description" class="form-control" rows="3" required style="resize: vertical; font-family: var(--font-body);"></textarea>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" id="modal-cancel-btn" class="btn btn-dark btn-sm">Cancel</button>
                <button type="submit" class="btn btn-gold btn-sm">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    validateForm('#room-form', {
        room_number: {
            required: true,
            requiredMessage: 'Room number is required.'
        },
        price_per_night: {
            required: true,
            requiredMessage: 'Nightly rate is required.'
        },
        max_occupancy: {
            required: true,
            requiredMessage: 'Occupants limit is required.'
        },
        floor_number: {
            required: true,
            requiredMessage: 'Floor number is required.'
        },
        description: {
            required: true,
            requiredMessage: 'Please write a room description.'
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
