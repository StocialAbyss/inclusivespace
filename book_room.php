<?php
declare(strict_types=1);

$roomKey = $_GET["room"] ?? "huddle";
$rooms = [
    "huddle" => [
        "name" => "Huddle Room",
        "image" => "assets/images/huddle_room.avif",
        "alt" => "Huddle room with light wood interior and round table setup",
        "capacity" => 6,
        "rate" => 28,
        "features" => ["Video Call Kit", "Whiteboard"],
        "description" => "Best for team standups and interviews."
    ],
    "summit" => [
        "name" => "Summit Room",
        "image" => "assets/images/summit_room.avif",
        "alt" => "Conference room interior with modular seating and media display",
        "capacity" => 12,
        "rate" => 55,
        "features" => ["Projector", "Whiteboard"],
        "description" => "Ideal for client meetings and strategic workshops."
    ],
    "studio" => [
        "name" => "Studio Classroom",
        "image" => "assets/images/studio_classroom.jpg",
        "alt" => "Training room with computers and large presentation screens",
        "capacity" => 22,
        "rate" => 80,
        "features" => ["Projector", "Video Call Kit", "Whiteboard"],
        "description" => "Designed for workshops, onboarding and training sessions."
    ],
];
$selectedRoom = $rooms[$roomKey] ?? $rooms["huddle"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Book Room | Nimbus Rooms</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/book-room.css">
</head>
<body class="bg-light">
    <?php include "inc/nav.inc.php"; ?>
    <a href="#mainContent" class="visually-hidden-focusable">Skip to main content</a>

    <main id="mainContent" class="container py-4 py-md-5">
        <header class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h1 class="h2 mb-1">Book Room</h1>
                <p class="text-muted mb-0">Complete your booking details and review the summary.</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline-dark">Back to Dashboard</a>
        </header>

        <section class="row g-4">
            <div class="col-lg-7">
                <article class="card border-0 shadow-sm h-100">
                    <img src="<?php echo htmlspecialchars($selectedRoom["image"]); ?>" class="card-img-top booking-hero-img"
                        alt="<?php echo htmlspecialchars($selectedRoom["alt"]); ?>">
                    <div class="card-body">
                        <h2 class="h4 mb-2"><?php echo htmlspecialchars($selectedRoom["name"]); ?></h2>
                        <p class="text-muted mb-3"><?php echo htmlspecialchars($selectedRoom["description"]); ?></p>
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <span class="badge room-badge">Capacity: <?php echo (int) $selectedRoom["capacity"]; ?></span>
                            <span class="badge room-badge">Rate: $<?php echo (int) $selectedRoom["rate"]; ?>/hr</span>
                            <?php foreach ($selectedRoom["features"] as $feature): ?>
                                <span class="badge room-badge"><?php echo htmlspecialchars($feature); ?></span>
                            <?php endforeach; ?>
                        </div>

                        <form id="bookRoomForm" action="#" method="post" class="row g-3">
                            <fieldset class="row g-3 border-0 p-0 m-0">
                                <legend class="visually-hidden">Room booking form</legend>
                                <div class="col-md-6">
                                    <label for="bookingDate" class="form-label">Booking Date</label>
                                    <input type="date" id="bookingDate" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="bookingPurpose" class="form-label">Purpose</label>
                                    <input type="text" id="bookingPurpose" class="form-control"
                                        placeholder="Team sync, client call..." required>
                                </div>
                                <div class="col-12">
                                    <p class="form-label mb-2">Select Time Slot</p>
                                    <div class="slot-grid" role="group" aria-label="Available time slots">
                                        <button type="button" class="btn btn-outline-dark slot-btn" data-slot="09:00 - 10:00">09:00 - 10:00</button>
                                        <button type="button" class="btn btn-outline-dark slot-btn" data-slot="10:00 - 11:00">10:00 - 11:00</button>
                                        <button type="button" class="btn btn-outline-dark slot-btn" data-slot="11:00 - 12:00">11:00 - 12:00</button>
                                        <button type="button" class="btn btn-outline-dark slot-btn" data-slot="14:00 - 15:00">14:00 - 15:00</button>
                                        <button type="button" class="btn btn-outline-dark slot-btn" data-slot="15:00 - 16:00">15:00 - 16:00</button>
                                        <button type="button" class="btn btn-outline-dark slot-btn" data-slot="16:00 - 17:00">16:00 - 17:00</button>
                                    </div>
                                    <input type="hidden" id="selectedSlot" required>
                                </div>
                                <div class="col-12 d-flex flex-wrap gap-2">
                                    <button type="submit" class="btn btn-warning">Confirm Booking</button>
                                    <button type="reset" class="btn btn-outline-secondary">Reset</button>
                                </div>
                            </fieldset>
                        </form>
                    </div>
                </article>
            </div>

            <aside class="col-lg-5">
                <section class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Booking Summary</h2>
                        <dl class="row mb-0 small">
                            <dt class="col-5 text-muted">Room</dt>
                            <dd class="col-7" id="summaryRoom"><?php echo htmlspecialchars($selectedRoom["name"]); ?></dd>
                            <dt class="col-5 text-muted">Date</dt>
                            <dd class="col-7" id="summaryDate">Not selected</dd>
                            <dt class="col-5 text-muted">Time</dt>
                            <dd class="col-7" id="summaryTime">Not selected</dd>
                            <dt class="col-5 text-muted">Rate</dt>
                            <dd class="col-7" id="summaryRate" data-rate="<?php echo (int) $selectedRoom["rate"]; ?>">
                                $<?php echo (int) $selectedRoom["rate"]; ?>/hr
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
