<?php
declare(strict_types=1);
require_once "inc/auth.php";
require_once "inc/database.php";
requireLogin();

$userId = (int) $_SESSION["user_id"];
$sortDir = $_GET["sort"] ?? "asc";
$sortDir = $sortDir === "desc" ? "desc" : "asc";
$upcomingBookings = getUserBookings($userId, false, $sortDir);
$pastBookings = getUserBookings($userId, true, $sortDir);
$pendingCarts = getPendingBookings($userId);
$cancelledBookings = getCancelledBookings($userId);
$calendarData = [];
foreach (array_merge($upcomingBookings, $pastBookings) as $b) {
    if (isset($b['status']) && strtolower($b['status']) === 'cancelled') {
        continue;
    }
    $dateStr = date("Y-m-d", strtotime($b["start_time"]));
    
    // Create an array for this date if it doesn't exist yet
    if (!isset($calendarData[$dateStr])) {
        $calendarData[$dateStr] = [];
    }
    
    // Add the specific booking details to that date
    $calendarData[$dateStr][] = [
        "room_name" => $b["room_name"],
        "time" => date("g:i A", strtotime($b["start_time"])) . " - " . date("g:i A", strtotime($b["end_time"]))
    ];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Bookings | InclusiveSpace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=2">
</head>

<body class="bg-light">
    <?php include "inc/nav.inc.php"; ?>
    <nav aria-label="Skip navigation">
        <a href="#mainContent" class="visually-hidden-focusable">
            Skip to main content
        </a>
    </nav>
    <main id="mainContent" class="container py-4 py-md-5">
        <header class="mb-4">
            <h1 class="h2 mb-1">My Bookings</h1>
            <p class="text-muted mb-0">Review your upcoming, past, and cancelled room bookings.</p>
        </header>
        
        <?php if (isset($_GET['payment']) && $_GET['payment'] === 'success'): ?>
            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                <strong>Payment Successful!</strong> Your room booking has been confirmed and saved.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($pendingCarts)): ?>
            <?php foreach ($pendingCarts as $cart): ?>
                <div class="card border-warning shadow-sm mb-4">
                    <div class="card-body p-4 bg-warning-subtle rounded d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                        <div>
                            <h2 class="h5 text-dark fw-bold mb-1">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-clock-history text-warning me-1 mb-1" viewBox="0 0 16 16">
                                  <path d="M8.515 1.019A7 7 0 0 0 8 1V0a8 8 0 0 1 .589.022l-.074.997zm2.004.45a7.003 7.003 0 0 0-.985-.299l.219-.976c.383.086.76.2 1.126.342l-.36.933zm1.37.71a7.01 7.01 0 0 0-.439-.27l.493-.87a8.025 8.025 0 0 1 .979.654l-.615.789a6.996 6.996 0 0 0-.418-.302zm1.834 1.79a6.99 6.99 0 0 0-.653-.796l.724-.69c.27.285.52.59.747.91l-.818.576zm.744 1.352a7.08 7.08 0 0 0-.214-.468l.893-.45a7.976 7.976 0 0 1 .45 1.088l-.95.313a7.023 7.023 0 0 0-.179-.483zm.53 2.507a6.991 6.991 0 0 0-.1-1.025l.985-.17c.067.386.106.778.116 1.17l-1 .025zm-.131 1.538c.033-.17.06-.339.081-.51l.993.123a7.957 7.957 0 0 1-.23 1.155l-.964-.267c.046-.165.086-.332.12-.501zm-.952 2.379c.184-.29.346-.594.486-.908l.914.405c-.16.36-.345.706-.555 1.038l-.845-.535zm-.964 1.205c.122-.122.239-.248.35-.378l.758.653a8.073 8.073 0 0 1-.401.432l-.707-.707z"/>
                                  <path d="M8 1a7 7 0 1 0 4.95 11.95l.707.707A8.001 8.001 0 1 1 8 0v1z"/>
                                  <path d="M7.5 3a.5.5 0 0 1 .5.5v5.21l3.248 1.856a.5.5 0 0 1-.496.868l-3.5-2A.5.5 0 0 1 7 9V3.5a.5.5 0 0 1 .5-.5z"/>
                                </svg>
                                Action Required: Pending Payment
                            </h2>
                            <p class="mb-0 text-dark">
                                You have a hold on <strong><?php echo htmlspecialchars($cart['room_name']); ?></strong> for <?php echo htmlspecialchars($cart['date']); ?>. 
                                <span class="d-block text-muted small mt-1">Slots: <?php echo htmlspecialchars(implode(", ", $cart['slots'])); ?></span>
                            </p>
                        </div>
                        <div class="text-md-end">
                            <span class="d-block fw-bold fs-5 mb-2">$<?php echo number_format((float)$cart['total_price'], 2); ?></span>
                            <a href="checkout.php?booking_ids=<?php echo implode(',', $cart['booking_ids']); ?>" class="btn btn-warning shadow-sm fw-medium">
                                Complete Payment
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div id="interactiveCalendar" class="booking-calendar-wrapper"></div>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <ul class="nav nav-tabs mb-0" id="bookingTabs" role="tablist" aria-label="Booking views">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active text-dark fw-medium" id="current-tab" data-bs-toggle="tab" data-bs-target="#current-panel"
                        type="button" role="tab" aria-controls="current-panel" aria-selected="true">Current Bookings</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link text-dark fw-medium" id="past-tab" data-bs-toggle="tab" data-bs-target="#past-panel"
                        type="button" role="tab" aria-controls="past-panel" aria-selected="false">Past Bookings</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link text-dark fw-medium" id="cancelled-tab" data-bs-toggle="tab" data-bs-target="#cancelled-panel"
                        type="button" role="tab" aria-controls="cancelled-panel" aria-selected="false">Cancelled</button>
                </li>
            </ul>
            <form method="get" class="d-flex align-items-center gap-2">
                <label for="sortBookings" class="form-label mb-0">Sort by date</label>
                <select id="sortBookings" name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="asc" <?php echo $sortDir === "asc" ? "selected" : ""; ?>>Ascending</option>
                    <option value="desc" <?php echo $sortDir === "desc" ? "selected" : ""; ?>>Descending</option>
                </select>
            </form>
        </div>

        <div class="tab-content">
            <section class="tab-pane fade show active" id="current-panel" role="tabpanel" aria-labelledby="current-tab">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5">Current Bookings</h2>
                        <ul class="list-group list-group-flush" id="upcomingList">
                            <?php 
                            // Filter out cancelled bookings from the Upcoming list
                            $filteredUpcoming = array_filter($upcomingBookings, fn($b) => strtolower($b['status'] ?? '') !== 'cancelled');
                            if (count($filteredUpcoming) > 0): ?>
                                <?php foreach ($filteredUpcoming as $booking): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center flex-wrap gap-2">
                                        <div>
                                            <div class="fw-semibold"><?php echo htmlspecialchars($booking["room_name"]); ?></div>
                                            <div class="text-muted small">
                                                <?php echo htmlspecialchars(date("Y-m-d", strtotime($booking["start_time"]))); ?> |
                                                <?php echo htmlspecialchars(date("g:i A", strtotime($booking["start_time"]))); ?> -
                                                <?php echo htmlspecialchars(date("g:i A", strtotime($booking["end_time"]))); ?>
                                            </div>
                                        </div>
                                        <a href="booking_details.php?id=<?php echo (int) $booking["id"]; ?>"
                                            class="btn btn-sm btn-outline-primary">View Details</a>
                                    </li>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <li class="list-group-item text-muted">No current bookings.</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </section>

            <section class="tab-pane fade" id="past-panel" role="tabpanel" aria-labelledby="past-tab">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5">Past Bookings</h2>
                        <ul class="list-group list-group-flush">
                            <?php 
                            // Filter out cancelled bookings from the Past list
                            $filteredPast = array_filter($pastBookings, fn($b) => strtolower($b['status'] ?? '') !== 'cancelled');
                            if (count($filteredPast) > 0): ?>
                                <?php foreach ($filteredPast as $booking): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center flex-wrap gap-2">
                                        <div>
                                            <div class="fw-semibold"><?php echo htmlspecialchars($booking["room_name"]); ?></div>
                                            <div class="text-muted small">
                                                <?php echo htmlspecialchars(date("Y-m-d", strtotime($booking["start_time"]))); ?> |
                                                <?php echo htmlspecialchars(ucfirst($booking["status"])); ?>
                                            </div>
                                        </div>
                                        <a href="booking_details.php?id=<?php echo (int) $booking["id"]; ?>"
                                            class="btn btn-sm btn-outline-primary">View Details</a>
                                    </li>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <li class="list-group-item text-muted">No past bookings.</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </section>

            <section class="tab-pane fade" id="cancelled-panel" role="tabpanel" aria-labelledby="cancelled-tab">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5">Cancelled Bookings</h2>
                        <ul class="list-group list-group-flush">
                            <?php if (count($cancelledBookings) > 0): ?>
                                <?php foreach ($cancelledBookings as $booking): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center flex-wrap gap-2">
                                        <div>
                                            <div class="fw-semibold text-decoration-line-through text-muted"><?php echo htmlspecialchars($booking["room_name"]); ?></div>
                                            <div class="text-muted small">
                                                <?php echo htmlspecialchars(date("Y-m-d", strtotime($booking["start_time"]))); ?> |
                                                <span class="text-danger fw-medium">Cancelled</span>
                                            </div>
                                        </div>
                                        <a href="booking_details.php?id=<?php echo (int) $booking["id"]; ?>"
                                            class="btn btn-sm btn-outline-secondary">View Details</a>
                                    </li>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <li class="list-group-item text-muted">No cancelled bookings.</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </section>
            
        </div>
    </main>

    <?php include "inc/footer.inc.php"; ?>
    <script>
        window.userBookingData = <?php echo json_encode($calendarData); ?>;
    </script>
    <script src="assets/js/user-dashboard.js" defer></script>
</body>
</html>