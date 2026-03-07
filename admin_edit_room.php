<?php
declare(strict_types=1);

$roomKey = $_GET["room"] ?? "summit";
$rooms = [
    "huddle" => [
        "name" => "Huddle Room",
        "image" => "assets/images/huddle_room.avif",
        "alt" => "Huddle room with light wood interior and round table setup",
        "capacity" => 6,
        "rate" => 28,
        "status" => "online"
    ],
    "summit" => [
        "name" => "Summit Room",
        "image" => "assets/images/summit_room.avif",
        "alt" => "Summit room with modular desks and collaboration screens",
        "capacity" => 12,
        "rate" => 55,
        "status" => "online"
    ],
    "studio" => [
        "name" => "Studio Classroom",
        "image" => "assets/images/studio_classroom.jpg",
        "alt" => "Studio classroom with display monitors and group seating",
        "capacity" => 22,
        "rate" => 80,
        "status" => "offline"
    ],
];
$selectedRoom = $rooms[$roomKey] ?? $rooms["summit"];
$isOnline = $selectedRoom["status"] === "online";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Room | Nimbus Rooms</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/admin-edit.css">
</head>
<body class="bg-light">
    <?php include "inc/nav.inc.php"; ?>
    <a href="#mainContent" class="visually-hidden-focusable">Skip to main content</a>

    <main id="mainContent" class="container py-4 py-md-5">
        <header class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h1 class="h2 mb-1">Edit Room</h1>
                <p class="text-muted mb-0">Admin frontend view for room detail updates.</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline-dark">Back to Dashboard</a>
        </header>

        <section class="row g-4">
            <div class="col-lg-5">
                <article class="card border-0 shadow-sm h-100">
                    <img src="<?php echo htmlspecialchars($selectedRoom["image"]); ?>" class="card-img-top edit-hero-img"
                        alt="<?php echo htmlspecialchars($selectedRoom["alt"]); ?>">
                    <div class="card-body">
                        <h2 class="h5 mb-2">Current Room Status</h2>
                        <p class="mb-2"><strong>Room:</strong> <?php echo htmlspecialchars($selectedRoom["name"]); ?></p>
                        <p class="mb-2"><strong>Current Capacity:</strong> <?php echo (int) $selectedRoom["capacity"]; ?> pax</p>
                        <p class="mb-2"><strong>Current Rate:</strong> $<?php echo (int) $selectedRoom["rate"]; ?>/hr</p>
                        <p class="mb-0"><strong>Status:</strong>
                            <span class="status-pill <?php echo $isOnline ? "status-online" : "status-offline"; ?>">
                                <?php echo $isOnline ? "Operational (Online)" : "Maintenance (Offline)"; ?>
                            </span>
                        </p>
                    </div>
                </article>
            </div>

            <div class="col-lg-7">
                <section class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Update Room Details</h2>
                        <form id="editRoomForm" action="#" method="post" enctype="multipart/form-data" class="row g-3">
                            <fieldset class="row g-3 border-0 p-0 m-0">
                                <legend class="visually-hidden">Edit room fields</legend>
                                <div class="col-md-6">
                                    <label for="editRoomName" class="form-label">Room Name</label>
                                    <input id="editRoomName" name="room_name" type="text" class="form-control"
                                        value="<?php echo htmlspecialchars($selectedRoom["name"]); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label for="editCapacity" class="form-label">Capacity</label>
                                    <input id="editCapacity" name="capacity" type="number" min="1" class="form-control"
                                        value="<?php echo (int) $selectedRoom["capacity"]; ?>">
                                </div>
                                <div class="col-md-3">
                                    <label for="editRate" class="form-label">Hourly Rate ($)</label>
                                    <input id="editRate" name="hourly_rate" type="number" min="1" step="0.01" class="form-control"
                                        value="<?php echo number_format((float) $selectedRoom["rate"], 2, ".", ""); ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label d-block mb-2">Equipment</label>
                                    <div class="d-flex flex-wrap gap-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="equipProjector" checked>
                                            <label class="form-check-label" for="equipProjector">Projector</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="equipWhiteboard" checked>
                                            <label class="form-check-label" for="equipWhiteboard">Whiteboard</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="equipVideoKit">
                                            <label class="form-check-label" for="equipVideoKit">Video Call Kit</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label for="editImage" class="form-label">Replace Room Image</label>
                                    <input id="editImage" name="room_image" type="file" class="form-control" accept="image/*">
                                </div>
                                <div class="col-md-6">
                                    <label for="editStatus" class="form-label">Operational Status</label>
                                    <select id="editStatus" name="status" class="form-select">
                                        <option value="online" <?php echo $isOnline ? "selected" : ""; ?>>Operational (Online)</option>
                                        <option value="offline" <?php echo $isOnline ? "" : "selected"; ?>>Maintenance (Offline)</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label for="maintenanceReason" class="form-label">Maintenance Notes</label>
                                    <textarea id="maintenanceReason" name="maintenance_notes" class="form-control"
                                        rows="3" placeholder="Required only if room is offline."></textarea>
                                </div>
                                <div class="col-12 d-flex flex-wrap gap-2">
                                    <button type="submit" class="btn btn-warning">Save Changes</button>
                                    <button type="button" class="btn btn-outline-danger">Soft Delete Room</button>
                                </div>
                            </fieldset>
                        </form>
                        <p id="editFeedback" class="small mt-3 mb-0" aria-live="polite"></p>
                    </div>
                </section>
            </div>
        </section>
    </main>

    <?php include "inc/footer.inc.php"; ?>
    <script src="assets/js/admin-edit.js" defer></script>
</body>
</html>
