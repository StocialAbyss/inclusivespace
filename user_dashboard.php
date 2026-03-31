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
$calendarData = [];
foreach (array_merge($upcomingBookings, $pastBookings) as $b) {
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
    <link rel="stylesheet" href="assets/css/dashboard.css?v=2"> </head>
</head>

<body class="bg-light">
    <?php include "inc/nav.inc.php"; ?>

    <a href="#mainContent" class="visually-hidden-focusable">
        Skip to main content
    </a>

    <main id="mainContent" class="container py-4 py-md-5">
        <header class="mb-4">
            <h1 class="h2 mb-1">My Bookings</h1>
            <p class="text-muted mb-0">Review your upcoming and past room bookings.</p>
        </header>
        
        <?php if (isset($_GET['payment']) && $_GET['payment'] === 'success'): ?>
            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                <strong>Payment Successful!</strong> Your room booking has been confirmed and saved.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div id="interactiveCalendar" class="booking-calendar-wrapper">
                    </div>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <ul class="nav nav-tabs mb-0" id="bookingTabs" role="tablist" aria-label="Booking views">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="current-tab" data-bs-toggle="tab" data-bs-target="#current-panel"
                    type="button" role="tab" aria-controls="current-panel" aria-selected="true">Current Bookings</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="past-tab" data-bs-toggle="tab" data-bs-target="#past-panel"
                    type="button" role="tab" aria-controls="past-panel" aria-selected="false">Past Bookings</button>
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
                            <?php if (count($upcomingBookings) > 0): ?>
                                <?php foreach ($upcomingBookings as $booking): ?>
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
                            <?php if (count($pastBookings) > 0): ?>
                                <?php foreach ($pastBookings as $booking): ?>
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
        </div>
    </main>

    <?php include "inc/footer.inc.php"; ?>
    <script>
        window.userBookingData = <?php echo json_encode($calendarData); ?>;
    </script>
    <script src="assets/js/user-dashboard.js" defer></script>
</body>
</html>
