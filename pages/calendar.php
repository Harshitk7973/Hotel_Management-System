<?php
/**
 * THE GRAND ANTIGRAVITY RESORT - Interactive Stay Room Booking & Availability Calendar
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$roomId = intval($_GET['room_id'] ?? 0);
if ($roomId <= 0) {
    // Try to get first room as default fallback
    try {
        $roomId = $pdo->query("SELECT id FROM rooms LIMIT 1")->fetchColumn() ?: 0;
    } catch (PDOException $ex) {}
}

$room = null;
if ($roomId > 0) {
    $room = getRoomById($pdo, $roomId);
}

// Fetch all available rooms for selectors
try {
    $roomsList = $pdo->query("SELECT id, room_number, type FROM rooms WHERE status != 'maintenance' ORDER BY room_number ASC")->fetchAll();
} catch (PDOException $ex) {
    $roomsList = [];
}

// Fetch active bookings for this room to block dates
$bookings = [];
if ($room) {
    try {
        $stmt = $pdo->prepare("SELECT check_in_date, check_out_date FROM bookings WHERE room_id = ? AND status != 'cancelled'");
        $stmt->execute([$roomId]);
        $bookings = $stmt->fetchAll();
    } catch (PDOException $ex) {}
}

// Parse monthly parameters
$year = intval($_GET['year'] ?? date('Y'));
$month = intval($_GET['month'] ?? date('n'));
if ($month < 1 || $month > 12) {
    $month = date('n');
    $year = date('Y');
}

$monthStart = new DateTime("$year-$month-01");
$daysInMonth = intval($monthStart->format('t'));
$startDayOfWeek = intval($monthStart->format('N')); // 1 (Mon) to 7 (Sun)

// Generate previous/next links
$prevMonth = $month - 1;
$prevYear = $year;
if ($prevMonth < 1) {
    $prevMonth = 12;
    $prevYear--;
}
$nextMonth = $month + 1;
$nextYear = $year;
if ($nextMonth > 12) {
    $nextMonth = 1;
    $nextYear++;
}

$pageTitle = "Availability Calendar | " . HOTEL_NAME;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="page-hero">
    <div class="container">
        <h1>Room Availability Calendar</h1>
        <p>Interactive stay scheduling & dynamic booking slots reservation wizard</p>
    </div>
</main>

<section class="section-padding">
    <div class="container">
        <div style="display: grid; grid-template-columns: 1fr 3fr; gap: 30px; align-items: flex-start;">
            
            <!-- Sidebar selectors -->
            <div class="admin-panel-card" style="margin: 0; padding: 25px;">
                <h3 class="admin-panel-title" style="margin-bottom: 20px;"><i class="fa-solid fa-door-open"></i> Select Room</h3>
                
                <form method="GET" action="" id="room-select-form" style="display: flex; flex-direction: column; gap: 15px;">
                    <div class="form-group">
                        <label for="room_id">Available Luxury Suites</label>
                        <select name="room_id" id="room_id" class="form-control" onchange="this.form.submit()" style="padding: 10px 15px; height: auto;">
                            <?php foreach ($roomsList as $r): ?>
                                <option value="<?php echo $r['id']; ?>" <?php echo ($r['id'] == $roomId) ? 'selected' : ''; ?>>
                                    Room <?php echo htmlspecialchars($r['room_number']); ?> (<?php echo htmlspecialchars($r['type']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>

                <?php if ($room): ?>
                    <div style="margin-top: 25px; border-top: 1px solid var(--border-light); padding-top: 20px;">
                        <img src="<?php echo BASE_URL . $room['image_path']; ?>" alt="Room Display" style="width: 100%; height: 130px; object-fit: cover; border-radius: 8px; border: 1px solid var(--border-gold);">
                        <h4 style="margin: 12px 0 5px; color: var(--text-primary);">Room <?php echo htmlspecialchars($room['room_number']); ?></h4>
                        <p style="font-size: 0.8rem; color: var(--accent-gold); margin-bottom: 10px; font-weight: 600;"><?php echo htmlspecialchars($room['type']); ?> Suite</p>
                        <p style="font-size: 0.85rem; color: var(--text-muted); line-height: 1.5;"><?php echo htmlspecialchars($room['description']); ?></p>
                        <div style="margin-top: 15px; font-size: 0.9rem;">
                            <span style="color: var(--text-muted);">Base Nightly Cost:</span>
                            <strong style="color: var(--text-primary); float: right;"><?php echo CURRENCY . number_format($room['price_per_night'], 2); ?></strong>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Calendar Display Panel -->
            <div class="admin-panel-card" style="margin: 0; padding: 25px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px;">
                    <div style="display: flex; gap: 10px;">
                        <a href="?room_id=<?php echo $roomId; ?>&month=<?php echo $prevMonth; ?>&year=<?php echo $prevYear; ?>" class="btn btn-outline-gold btn-sm"><i class="fa-solid fa-angle-left"></i> Previous Month</a>
                        <a href="?room_id=<?php echo $roomId; ?>&month=<?php echo $nextMonth; ?>&year=<?php echo $nextYear; ?>" class="btn btn-outline-gold btn-sm">Next Month <i class="fa-solid fa-angle-right"></i></a>
                    </div>
                    <h3 style="margin: 0; font-size: 1.3rem; font-family: var(--font-display); color: var(--text-primary);"><?php echo $monthStart->format('F Y'); ?></h3>
                    <div style="display: flex; gap: 15px; font-size: 0.8rem; color: var(--text-muted);">
                        <div style="display: flex; align-items: center; gap: 5px;"><span style="width: 12px; height: 12px; border-radius: 3px; background: rgba(16,185,129,0.15); border: 1px solid #10b981; display: inline-block;"></span> Available</div>
                        <div style="display: flex; align-items: center; gap: 5px;"><span style="width: 12px; height: 12px; border-radius: 3px; background: rgba(239,68,68,0.15); border: 1px solid #ef4444; display: inline-block;"></span> Occupied</div>
                        <div style="display: flex; align-items: center; gap: 5px;"><span style="width: 12px; height: 12px; border-radius: 3px; background: var(--accent-gold); display: inline-block;"></span> Selected</div>
                    </div>
                </div>

                <!-- Calendar CSS grid -->
                <div style="display: grid; grid-template-columns: repeat(7, 1fr); gap: 10px; margin-bottom: 25px; text-align: center;">
                    <!-- Weekdays -->
                    <?php 
                    $weekdays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
                    foreach ($weekdays as $day): ?>
                        <div style="font-weight: 700; color: var(--accent-gold); font-size: 0.8rem; text-transform: uppercase; padding: 10px 0; border-bottom: 1px solid var(--border-light);"><?php echo $day; ?></div>
                    <?php endforeach; ?>

                    <!-- Empty cells before start of month -->
                    <?php for ($i = 1; $i < $startDayOfWeek; $i++): ?>
                        <div style="background: rgba(255,255,255,0.02); border-radius: 8px; min-height: 80px;"></div>
                    <?php endfor; ?>

                    <!-- Days of Month -->
                    <?php 
                    $todayStr = date('Y-m-d');
                    for ($day = 1; $day <= $daysInMonth; $day++): 
                        $currentDateStr = sprintf('%04d-%02d-%02d', $year, $month, $day);
                        $isBooked = false;
                        
                        // Check if current date falls within active booking slots
                        foreach ($bookings as $b) {
                            if ($currentDateStr >= $b['check_in_date'] && $currentDateStr < $b['check_out_date']) {
                                $isBooked = true;
                                break;
                            }
                        }
                        
                        $isPast = ($currentDateStr < $todayStr);
                        
                        // Determine class and styling
                        $cellBg = 'rgba(16, 185, 129, 0.08)';
                        $cellBorder = '1px solid rgba(16, 185, 129, 0.3)';
                        $textColor = 'var(--text-primary)';
                        $cursor = 'pointer';
                        
                        if ($isBooked) {
                            $cellBg = 'rgba(239, 68, 68, 0.08)';
                            $cellBorder = '1px solid rgba(239, 68, 68, 0.3)';
                            $textColor = 'var(--text-muted)';
                            $cursor = 'not-allowed';
                        } elseif ($isPast) {
                            $cellBg = 'transparent';
                            $cellBorder = '1px solid rgba(255,255,255,0.05)';
                            $textColor = 'rgba(255,255,255,0.2)';
                            $cursor = 'not-allowed';
                        }
                    ?>
                        <div class="calendar-day-cell" 
                             data-date="<?php echo $currentDateStr; ?>" 
                             data-booked="<?php echo $isBooked ? 'true' : 'false'; ?>"
                             data-past="<?php echo $isPast ? 'true' : 'false'; ?>"
                             style="background: <?php echo $cellBg; ?>; border: <?php echo $cellBorder; ?>; border-radius: 8px; min-height: 80px; display: flex; flex-direction: column; justify-content: space-between; padding: 10px; cursor: <?php echo $cursor; ?>; transition: all 0.25s;"
                             onclick="handleDateClick(this)">
                            
                            <span style="font-weight: 700; font-size: 1.1rem; color: <?php echo $textColor; ?>; text-align: left;"><?php echo $day; ?></span>
                            
                            <?php if ($isBooked): ?>
                                <span style="font-size: 0.65rem; background: rgba(239,68,68,0.2); color: #ef4444; border-radius: 4px; padding: 2px 5px; font-weight: 600; text-align: center; text-transform: uppercase;">Occupied</span>
                            <?php elseif ($isPast): ?>
                                <span style="font-size: 0.65rem; color: rgba(255,255,255,0.15); text-align: center;">Past</span>
                            <?php else: ?>
                                <span class="slot-status" style="font-size: 0.65rem; background: rgba(16,185,129,0.2); color: #10b981; border-radius: 4px; padding: 2px 5px; font-weight: 600; text-align: center; text-transform: uppercase;">Selectable</span>
                            <?php endif; ?>
                        </div>
                    <?php endfor; ?>
                </div>

                <!-- Checkin & Checkout action selector block -->
                <div id="selection-details-card" style="display: none; background: rgba(197,168,128,0.08); border: 1px solid var(--border-gold); padding: 20px; border-radius: 12px; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px;">
                    <div>
                        <h4 style="margin: 0 0 5px 0; color: var(--accent-gold); font-size: 1rem;"><i class="fa-solid fa-calendar-days"></i> Stay Interval Selection</h4>
                        <p style="margin: 0; font-size: 0.85rem; color: var(--text-muted);">
                            Check-In: <strong id="checkin-date-text" style="color: var(--text-primary);">--</strong> &nbsp;|&nbsp; 
                            Check-Out: <strong id="checkout-date-text" style="color: var(--text-primary);">--</strong>
                        </p>
                    </div>
                    <form action="<?php echo BASE_URL; ?>pages/booking.php" method="GET" style="margin: 0;">
                        <input type="hidden" name="room_id" value="<?php echo $roomId; ?>">
                        <input type="hidden" name="check_in" id="check_in_input" value="">
                        <input type="hidden" name="check_out" id="check_out_input" value="">
                        <button type="submit" class="btn btn-gold btn-sm"><i class="fa-solid fa-credit-card"></i> Proceed to Checkout</button>
                    </form>
                </div>

            </div>
        </div>
    </div>
</section>

<script>
let selectedCheckIn = null;
let selectedCheckOut = null;

function handleDateClick(cell) {
    const dateStr = cell.getAttribute('data-date');
    const isBooked = cell.getAttribute('data-booked') === 'true';
    const isPast = cell.getAttribute('data-past') === 'true';

    if (isBooked || isPast) {
        return; // Ignore clicks on occupied/past days
    }

    if (!selectedCheckIn || (selectedCheckIn && selectedCheckOut)) {
        // First selection: set check-in, clear check-out
        selectedCheckIn = dateStr;
        selectedCheckOut = null;
        highlightDates();
    } else {
        // Second selection: check if date is after checkin
        if (dateStr > selectedCheckIn) {
            // Check if there are any booked dates in between
            if (hasBookingBetween(selectedCheckIn, dateStr)) {
                alert("The selected range contains occupied dates. Please select a clear date range.");
                selectedCheckIn = dateStr;
                selectedCheckOut = null;
            } else {
                selectedCheckOut = dateStr;
            }
            highlightDates();
        } else {
            // If clicked date is before check-in, reset check-in to current selection
            selectedCheckIn = dateStr;
            selectedCheckOut = null;
            highlightDates();
        }
    }
    
    updateSelectionCard();
}

function hasBookingBetween(start, end) {
    let cells = document.querySelectorAll('.calendar-day-cell');
    let hasBooking = false;
    cells.forEach(c => {
        let d = c.getAttribute('data-date');
        let booked = c.getAttribute('data-booked') === 'true';
        if (d > start && d < end && booked) {
            hasBooking = true;
        }
    });
    return hasBooking;
}

function highlightDates() {
    let cells = document.querySelectorAll('.calendar-day-cell');
    cells.forEach(c => {
        let d = c.getAttribute('data-date');
        let isBooked = c.getAttribute('data-booked') === 'true';
        let isPast = c.getAttribute('data-past') === 'true';
        
        // Reset defaults
        if (!isBooked && !isPast) {
            c.style.background = 'rgba(16, 185, 129, 0.08)';
            c.style.borderColor = 'rgba(16, 185, 129, 0.3)';
            let status = c.querySelector('.slot-status');
            if (status) {
                status.innerText = 'Selectable';
                status.style.background = 'rgba(16,185,129,0.2)';
                status.style.color = '#10b981';
            }
        }

        if (d === selectedCheckIn) {
            c.style.background = 'var(--accent-gold)';
            c.style.borderColor = 'var(--border-gold)';
            let status = c.querySelector('.slot-status');
            if (status) {
                status.innerText = 'Check-In';
                status.style.background = 'rgba(0,0,0,0.4)';
                status.style.color = '#ffffff';
            }
        } else if (d === selectedCheckOut) {
            c.style.background = 'var(--accent-gold)';
            c.style.borderColor = 'var(--border-gold)';
            let status = c.querySelector('.slot-status');
            if (status) {
                status.innerText = 'Check-Out';
                status.style.background = 'rgba(0,0,0,0.4)';
                status.style.color = '#ffffff';
            }
        } else if (selectedCheckIn && selectedCheckOut && d > selectedCheckIn && d < selectedCheckOut) {
            c.style.background = 'rgba(197, 168, 128, 0.2)';
            c.style.borderColor = 'var(--border-gold)';
            let status = c.querySelector('.slot-status');
            if (status) {
                status.innerText = 'In-Range';
                status.style.background = 'rgba(197,168,128,0.3)';
                status.style.color = 'var(--accent-gold)';
            }
        }
    });
}

function updateSelectionCard() {
    const card = document.getElementById('selection-details-card');
    const inText = document.getElementById('checkin-date-text');
    const outText = document.getElementById('checkout-date-text');
    const inInput = document.getElementById('check_in_input');
    const outInput = document.getElementById('check_out_input');

    if (selectedCheckIn) {
        card.style.display = 'flex';
        inText.innerText = formatDateText(selectedCheckIn);
        inInput.value = selectedCheckIn;
    } else {
        card.style.display = 'none';
    }

    if (selectedCheckOut) {
        outText.innerText = formatDateText(selectedCheckOut);
        outInput.value = selectedCheckOut;
    } else {
        outText.innerText = '--';
        outInput.value = '';
    }
}

function formatDateText(dateStr) {
    const parts = dateStr.split('-');
    const date = new Date(parts[0], parts[1] - 1, parts[2]);
    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
