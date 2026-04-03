<?php
declare(strict_types=1);
require_once "inc/database.php";
require_once "inc/auth.php";
requireLogin();

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$bookingId = filter_input(INPUT_GET, 'booking_id', FILTER_VALIDATE_INT);
$bookingIdsRaw = $_GET["booking_ids"] ?? null;
$bookingIds = [];
$checkoutToken = $_GET["token"] ?? null;

if ($bookingIdsRaw) {
    $bookingIds = array_filter(array_map("intval", explode(",", $bookingIdsRaw)));
}

if (!$bookingId && count($bookingIds) === 0 && !$checkoutToken) {
    die("Invalid booking reference. <a href='room_booking.php'>Go to Booking</a>");
}

$config = parse_ini_file('/var/www/private/db-config.ini');
$conn = new mysqli($config['servername'], $config['username'], $config['password'], $config['dbname']);
$amountDue = 0.0;
$placeholders = "";
$pendingBooking = null;
$roomName = "Selected Room"; // Default fallback

if ($checkoutToken && isset($_SESSION["pending_bookings"][$checkoutToken])) {
    $pendingBooking = $_SESSION["pending_bookings"][$checkoutToken];
    $amountDue = (float) $pendingBooking["total_price"];
    
    // NEW: Fetch the room name for the summary UI
    $stmtRoom = $conn->prepare("SELECT name FROM Rooms WHERE id = ?");
    $stmtRoom->bind_param("i", $pendingBooking['room_id']);
    $stmtRoom->execute();
    $resRoom = $stmtRoom->get_result();
    if ($rowRoom = $resRoom->fetch_assoc()) {
        $roomName = $rowRoom['name'];
    }
    $stmtRoom->close();
    
    // Check expiration timer
    if (isset($pendingBooking["expires_at"])) {
        $timeRemaining = $pendingBooking["expires_at"] - time();
        if ($timeRemaining <= 0) {
            unset($_SESSION["pending_bookings"][$checkoutToken]);
            die("Your 10-minute hold has expired. <a href='room_booking.php'>Please book the room again.</a>");
        }
    }

} elseif (count($bookingIds) > 0) {
    $placeholders = implode(",", array_fill(0, count($bookingIds), "?"));
    $types = str_repeat("i", count($bookingIds));
    
    $stmt = $conn->prepare("
        SELECT b.start_time, b.end_time, b.total_price, b.created_at, r.name as room_name 
        FROM Bookings b 
        JOIN Rooms r ON b.room_id = r.id 
        WHERE b.id IN ($placeholders) AND b.status = 'pending'
    ");
    $stmt->bind_param($types, ...$bookingIds);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $timeSlots = [];
    $createdAt = null;
    
    while ($row = $result->fetch_assoc()) {
        $amountDue += (float) $row["total_price"];
        $roomName = $row["room_name"];
        $bookingDate = date("Y-m-d", strtotime($row["start_time"]));
        $timeSlots[] = date("g:i A", strtotime($row["start_time"])) . " - " . date("g:i A", strtotime($row["end_time"]));
        $createdAt = $row["created_at"]; // Get the database timestamp to calculate the timer
    }
    $stmt->close();
    
    if ($amountDue > 0) {
        $pendingBooking = [
            'booking_date' => $bookingDate ?? 'Unknown',
            'time_slots' => $timeSlots
        ];
        // Calculate remaining time
        $expireTimestamp = strtotime($createdAt) + 600;
        $timeRemaining = $expireTimestamp - time();
        
        if ($timeRemaining <= 0) {
            die("Your 10-minute hold has expired. <a href='room_booking.php'>Please book the room again.</a>");
        }
    }

} else {
    $stmt = $conn->prepare("SELECT total_price FROM Bookings WHERE id = ? AND status = 'pending'");
    $stmt->bind_param("i", $bookingId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        die("Booking not found or already paid. <a href='user_dashboard.php'>Go to dashboard</a>");
    }
    $booking = $result->fetch_assoc();
    $amountDue = $booking['total_price'];
    $stmt->close();
}

if (!$amountDue || $amountDue <= 0) {
    die("Booking not found or already paid. <a href='user_dashboard.php'>Go to dashboard</a>");
}
$conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Checkout | InclusiveSpace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/checkout.css">
</head>
<body>
    <?php include "inc/nav.inc.php"; ?>

    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-5">
                <div class="checkout-card p-4 p-md-5 text-center">
                    
                    <div class="mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" fill="#cbd5e1" class="bi bi-shield-lock-fill" viewBox="0 0 16 16">
                            <path fill-rule="evenodd" d="M8 0c-.69 0-1.843.265-2.928.56-1.11.3-2.229.655-2.887.87a1.54 1.54 0 0 0-1.044 1.262c-.596 4.477.787 7.795 2.465 9.99a11.777 11.777 0 0 0 2.517 2.453c.386.273.744.482 1.048.625.28.132.581.24.829.24s.548-.108.829-.24a7.159 7.159 0 0 0 1.048-.625 11.775 11.775 0 0 0 2.517-2.453c1.678-2.195 3.061-5.513 2.465-9.99a1.541 1.541 0 0 0-1.044-1.263 62.467 62.467 0 0 0-2.887-.87C9.843.266 8.69 0 8 0zm0 5a1.5 1.5 0 0 1 .5 2.915l.385 1.99a.5.5 0 0 1-.491.595h-.788a.5.5 0 0 1-.49-.595l.384-1.99A1.5 1.5 0 0 1 8 5z"/>
                        </svg>
                    </div>
                    <h1 class="h3 fw-bold mb-2 text-dark">Secure Checkout</h1>
                    <p class="text-muted mb-4 small">Review your reservation and complete your payment below.</p>
                    
                    <?php if ($pendingBooking): ?>
                    <div class="text-start mb-4 px-2">
                        <h2 class="h6 fw-bold text-muted text-uppercase mb-3" style="letter-spacing: 1px;">Booking Summary</h2>
                        <ul class="list-unstyled mb-0 small text-dark">
                            <li class="mb-2 d-flex justify-content-between">
                                <span class="text-muted">Room:</span>
                                <span class="fw-medium"><?php echo htmlspecialchars($roomName); ?></span>
                            </li>
                            <li class="mb-2 d-flex justify-content-between">
                                <span class="text-muted">Date:</span>
                                <span class="fw-medium"><?php echo htmlspecialchars($pendingBooking['booking_date'] ?? 'Date not found'); ?></span>
                            </li>
                            <li class="mb-2 d-flex justify-content-between">
                                <span class="text-muted">Time Slots:</span>
                                <span class="fw-medium text-end">
                                    <?php 
                                        $slots = $pendingBooking['time_slots'] ?? [];
                                        if (empty($slots)) {
                                            echo "No time slots found.";
                                        } else {
                                            foreach($slots as $slot) {
                                                echo htmlspecialchars($slot) . "<br>";
                                            }
                                        }
                                    ?>
                                </span>
                            </li>
                        </ul>
                    </div>
                    <hr class="mb-4" style="opacity: 0.1;">
                    <?php endif; ?>

                    <div class="p-4 rounded-4 mb-4" style="background-color: #f1f5f9;">
                        <span class="d-block text-muted fw-bold mb-2 text-uppercase" style="font-size: 0.75rem; letter-spacing: 1px;">Amount Due</span>
                        
                        <div class="price-tag mb-3">
                            $<?php echo number_format($amountDue, 2); ?>
                        </div>
                        
                        <?php if (isset($timeRemaining)): ?>
                            <div class="timer-pill shadow-sm" id="timerContainer">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-clock-history" viewBox="0 0 16 16">
                                    <path d="M8.515 1.019A7 7 0 0 0 8 1V0a8 8 0 0 1 .589.022l-.074.997zm2.004.45a7.003 7.003 0 0 0-.985-.299l.219-.976c.383.086.76.2 1.126.342l-.36.933zm1.37.71a7.01 7.01 0 0 0-.439-.27l.493-.87a8.025 8.025 0 0 1 .979.654l-.615.789a6.996 6.996 0 0 0-.418-.302zm1.834 1.79a6.99 6.99 0 0 0-.653-.796l.724-.69c.27.285.52.59.747.91l-.818.576zm.744 1.352a7.08 7.08 0 0 0-.214-.468l.893-.45a7.976 7.976 0 0 1 .45 1.088l-.95.313a7.023 7.023 0 0 0-.179-.483zm.53 2.507a6.991 6.991 0 0 0-.1-1.025l.985-.17c.067.386.106.778.116 1.17l-1 .025zm-.131 1.538c.033-.17.06-.339.081-.51l.993.123a7.957 7.957 0 0 1-.23 1.155l-.964-.267c.046-.165.086-.332.12-.501zm-.952 2.379c.184-.29.346-.594.486-.908l.914.405c-.16.36-.345.706-.555 1.038l-.845-.535zm-.964 1.205c.122-.122.239-.248.35-.378l.758.653a8.073 8.073 0 0 1-.401.432l-.707-.707z"/>
                                    <path d="M8 1a7 7 0 1 0 4.95 11.95l.707.707A8.001 8.001 0 1 1 8 0v1z"/>
                                    <path d="M7.5 3a.5.5 0 0 1 .5.5v5.21l3.248 1.856a.5.5 0 0 1-.496.868l-3.5-2A.5.5 0 0 1 7 9V3.5a.5.5 0 0 1 .5-.5z"/>
                                </svg>
                                <span>Room held for <span id="countdownTimer">--:--</span></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <form action="actions/bookings/create_stripe_session.php" method="post" id="paymentForm">
                        <?php echo csrfInput(); ?>
                        <?php if ($checkoutToken && $pendingBooking): ?>
                            <input type="hidden" name="checkout_token" value="<?php echo htmlspecialchars($checkoutToken); ?>">
                        <?php elseif (count($bookingIds) > 0): ?>
                            <input type="hidden" name="booking_ids" value="<?php echo htmlspecialchars(implode(",", $bookingIds)); ?>">
                        <?php else: ?>
                            <input type="hidden" name="booking_id" value="<?php echo $bookingId; ?>">
                        <?php endif; ?>
                        
                        <input type="hidden" name="amount" value="<?php echo $amountDue; ?>">
                        
                        <button type="submit" id="payButton" class="btn btn-pay w-100 mb-4">
                            Pay Now
                        </button>
                    </form>
                    
                    <a href="user_dashboard.php" class="cancel-link text-decoration-none small fw-medium">
                        ← Cancel and return to booking
                    </a>

                </div>
            </div>
        </div>
    </main>
    
    <?php include "inc/footer.inc.php"; ?>

    <?php if (isset($timeRemaining)): ?>
    <script>
        let timeRemaining = <?php echo $timeRemaining; ?>;
        const timerDisplay = document.getElementById('countdownTimer');
        const timerContainer = document.getElementById('timerContainer');
        const payButton = document.getElementById('payButton');

        function updateTimer() {
            if (timeRemaining <= 0) {
                timerDisplay.textContent = "00:00";
                
                // Switch styling to red "expired" state
                timerContainer.classList.add('expired');
                timerContainer.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-exclamation-circle-fill" viewBox="0 0 16 16"><path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zM8 4a.905.905 0 0 0-.9.995l.35 3.507a.552.552 0 0 0 1.1 0l.35-3.507A.905.905 0 0 0 8 4zm.002 6a1 1 0 1 0 0 2 1 1 0 0 0 0-2z"/></svg> <span class="ms-2">Hold Expired</span>`;
                
                // Disable button and change text
                payButton.disabled = true; 
                payButton.textContent = "Time Expired";
                return;
            }

            let minutes = Math.floor(timeRemaining / 60);
            let seconds = timeRemaining % 60;
            
            seconds = seconds < 10 ? '0' + seconds : seconds; 
            
            timerDisplay.textContent = minutes + ":" + seconds;
            timeRemaining--;
        }

        updateTimer();
        setInterval(updateTimer, 1000);
    </script>
    <?php endif; ?>
</body>
</html>
