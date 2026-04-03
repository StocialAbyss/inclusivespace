<?php
declare(strict_types=1);
require_once "inc/database.php";
require_once "inc/auth.php";

$loggedIn = isLoggedIn();
$roomId = filter_input(INPUT_GET, "room_id", FILTER_VALIDATE_INT);
$selectedRoom = $roomId ? getRoomData($roomId) : null;
$isRoomValid = !empty($selectedRoom);
$canBook = $isRoomValid && $selectedRoom["status"] === "available";
$equipmentList = $selectedRoom
    ? array_filter(array_map("trim", explode(",", (string) $selectedRoom["equipment"])))
    : [];
$timeSlots = [
    "09:00 - 10:00",
    "10:00 - 11:00",
    "11:00 - 12:00",
    "14:00 - 15:00",
    "15:00 - 16:00",
    "16:00 - 17:00"
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Book Room | InclusiveSpace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/book-room.css">
</head>
<body class="bg-light">
    <?php include "inc/nav.inc.php"; ?>
    <nav aria-label="Skip navigation">
        <a href="#mainContent" class="visually-hidden-focusable">
            Skip to main content
        </a>
    </nav>

    <main id="mainContent" class="container py-4 py-md-5">
        <header class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h1 class="h2 mb-1">Book Room</h1>
                <p class="text-muted mb-0">Complete your booking details and review the summary.</p>
            </div>
            <a href="room_booking.php" class="btn btn-outline-dark">Back to Room Booking</a>
        </header>

        <section class="row g-4">
            <div class="col-lg-7">
                <article class="card border-0 shadow-sm h-100">
                    <img src="<?php echo htmlspecialchars((string) ($selectedRoom["image_url"] ?? "assets/images/default.jpg")); ?>"
                        class="card-img-top booking-hero-img"
                        alt="<?php echo htmlspecialchars((string) ($selectedRoom["image_alt"] ?? ($selectedRoom["name"] ?? "Room"))); ?>">
                    <div class="card-body">
                        <h2 class="h4 mb-2"><?php echo htmlspecialchars((string) ($selectedRoom["name"] ?? "Room")); ?></h2>
                        <p class="text-muted mb-3"><?php echo htmlspecialchars((string) ($selectedRoom["description"] ?? "Room details currently unavailable.")); ?></p>
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <span class="badge room-badge">Capacity: <?php echo (int) ($selectedRoom["capacity"] ?? 0); ?></span>
                            <span class="badge room-badge">Rate: $<?php echo number_format((float) ($selectedRoom["hourly_rate"] ?? 0), 2); ?>/hr</span>
                            <?php foreach ($equipmentList as $feature): ?>
                                <span class="badge room-badge"><?php echo htmlspecialchars($feature); ?></span>
                            <?php endforeach; ?>
                        </div>

                        <?php if (!$isRoomValid): ?>
                            <div class="alert alert-warning mb-0">
                                We could not find that room. Please return to <a href="room_booking.php">Room Booking</a>.
                            </div>
                        <?php elseif (!$canBook): ?>
                            <div class="alert alert-warning mb-0">
                                This room is currently unavailable for booking.
                                <?php if (!empty($selectedRoom["maintenance_notes"])): ?>
                                    <span class="d-block mt-2 small text-muted">Maintenance notes: <?php echo htmlspecialchars($selectedRoom["maintenance_notes"]); ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <form id="bookRoomForm" action="actions/bookings/process_booking.php" method="post" class="row g-3" <?php echo $canBook ? "" : "aria-disabled=\"true\""; ?>>
                            <?php echo csrfInput(); ?>
                            <fieldset class="row g-3 border-0 p-0 m-0">
                                <legend class="visually-hidden">Room booking form</legend>
                                <input type="hidden" name="room_id" value="<?php echo (int) ($selectedRoom["id"] ?? 0); ?>">
                                <div class="col-md-6">
                                    <label for="bookingDate" class="form-label">Booking Date</label>
                                    <input type="date" id="bookingDate" class="form-control" name="booking_date"
                                        min="<?php echo date("Y-m-d"); ?>" required <?php echo $canBook ? "" : "disabled"; ?>>
                                </div>
                                <div class="col-12">
                                    <p class="form-label mb-2">Select Time Slots</p>
                                    <div class="slot-grid" role="group" aria-label="Available time slots">
                                        <?php foreach ($timeSlots as $slot): ?>
                                            <?php $slotId = "slot_" . preg_replace("/[^0-9]/", "", $slot); ?>
                                            <div class="form-check slot-check">
                                                <input class="form-check-input slot-checkbox" type="checkbox"
                                                    id="<?php echo $slotId; ?>" value="<?php echo htmlspecialchars($slot); ?>"
                                                    name="time_slots[]" <?php echo $canBook ? "" : "disabled"; ?>>
                                                <label class="form-check-label btn btn-outline-dark w-100" for="<?php echo $slotId; ?>">
                                                    <?php echo htmlspecialchars($slot); ?>
                                                </label>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <div class="col-12 d-flex flex-wrap gap-2">
                                    <?php if ($loggedIn): ?>
                                        <button type="submit" class="btn btn-warning" <?php echo $canBook ? "" : "disabled"; ?>>Confirm Booking</button>
                                    <?php else: ?>
                                        <a href="login.php" class="btn btn-warning">Log in to Confirm Booking</a>
                                    <?php endif; ?>
                                    
                                    <button type="reset" class="btn btn-outline-secondary" <?php echo $canBook ? "" : "disabled"; ?>>Reset</button>
                                </div>
                            </fieldset>
                        </form>
                    </div>
                </article>
            </div>

            <aside class="col-lg-5" aria-labelledby="summaryHeading">
                <section class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 id="summaryHeading" class="h5 mb-3">Booking Summary</h2>
                        <dl class="row mb-0 small">
                            <dt class="col-5 text-muted">Room</dt>
                            <dd class="col-7" id="summaryRoom"><?php echo htmlspecialchars((string) ($selectedRoom["name"] ?? "Room")); ?></dd>
                            <dt class="col-5 text-muted">Date</dt>
                            <dd class="col-7" id="summaryDate">Not selected</dd>
                            <dt class="col-5 text-muted">Time</dt>
                            <dd class="col-7" id="summaryTime">Not selected</dd>
                            <dt class="col-5 text-muted">Rate</dt>
                            <dd class="col-7" id="summaryRate" data-rate="<?php echo (float) ($selectedRoom["hourly_rate"] ?? 0); ?>">
                                $<?php echo number_format((float) ($selectedRoom["hourly_rate"] ?? 0), 2); ?>/hr
                            </dd>
                            <dt class="col-5 text-muted">Estimated Total</dt>
                            <dd class="col-7 fw-bold" id="summaryTotal">$0.00</dd>
                        </dl>
                        <p id="bookingFeedback" class="small mt-3 mb-0" aria-live="polite"></p>
                    </div>
                </section>
            </aside>
        </section>
    </main>

    <?php include "inc/footer.inc.php"; ?>
    <script src="assets/js/book-room.js" defer></script>
</body>
</html>
