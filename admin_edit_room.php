<?php
declare(strict_types=1);
require_once "inc/db_functions.php";

$roomId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$roomId) {
    die("Invalid room reference. <a href='dashboard.php'>Back to dashboard</a>");
}

$selectedRoom = getRoomData($roomId);

if (!$selectedRoom) {
    die("Room not found. <a href='dashboard.php'>Back to dashboard</a>");
}

$isOnline = ($selectedRoom["status"] === "available");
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
                    <img src="<?php echo htmlspecialchars($selectedRoom["image_url"]); ?>" class="card-img-top edit-hero-img"
                        alt="<?php echo htmlspecialchars($selectedRoom["image_alt"]); ?>">
                    <div class="card-body">
                        <h2 class="h5 mb-2">Current Room Status</h2>
                        <p class="mb-2"><strong>Room:</strong> <?php echo htmlspecialchars($selectedRoom["name"]); ?></p>
                        <p class="mb-2"><strong>Current Capacity:</strong> <?php echo (int) $selectedRoom["capacity"]; ?> pax</p>
                        <p class="mb-2"><strong>Current Rate:</strong> $<?php echo (int) $selectedRoom["hourly_rate"]; ?>/hr</p>
                        <p class="mb-0"><strong>Status:</strong>
                            <span class="status-pill <?php echo $isOnline ? "status-online" : "status-offline"; ?>">
                                <?php echo ucfirst($selectedRoom["status"]); ?>
                            </span>
                        </p>
                    </div>
                </article>
            </div>

            <div class="col-lg-7">
                <section class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Update Room Details</h2>
                        
                        <form id="editRoomForm" action="actions/process_edit_room.php" method="post" enctype="multipart/form-data" class="row g-3">
                            <fieldset class="row g-3 border-0 p-0 m-0">
                                <legend class="visually-hidden">Edit room fields</legend>
                                
                                <input type="hidden" name="room_id" value="<?php echo $selectedRoom['id']; ?>">
                                <input type="hidden" name="existing_image" value="<?php echo $selectedRoom['image_url']; ?>">

                                <div class="col-md-6">
                                    <label for="editRoomName" class="form-label">Room Name</label>
                                    <input id="editRoomName" name="room_name" type="text" class="form-control" required
                                        value="<?php echo htmlspecialchars($selectedRoom["name"]); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label for="editCapacity" class="form-label">Capacity</label>
                                    <input id="editCapacity" name="capacity" type="number" min="1" class="form-control" required
                                        value="<?php echo (int) $selectedRoom["capacity"]; ?>">
                                </div>
                                <div class="col-md-3">
                                    <label for="editRate" class="form-label">Hourly Rate ($)</label>
                                    <input id="editRate" name="hourly_rate" type="number" min="1" step="0.01" class="form-control" required
                                        value="<?php echo number_format((float) $selectedRoom["hourly_rate"], 2, ".", ""); ?>">
                                </div>
                                
                                <div class="col-md-6">
                                    <label for="editDescription" class="form-label">Description</label>
                                    <input id="editDescription" name="description" type="text" class="form-control" required
                                        value="<?php echo htmlspecialchars($selectedRoom["description"]); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="editEquipment" class="form-label">Equipment (Comma Separated)</label>
                                    <input id="editEquipment" name="equipment" type="text" class="form-control"
                                        value="<?php echo htmlspecialchars($selectedRoom["equipment"]); ?>">
                                </div>

                                <div class="col-md-6">
                                    <label for="editImage" class="form-label">Replace Room Image (Optional)</label>
                                    <input id="editImage" name="room_image" type="file" class="form-control" accept="image/*">
                                </div>
                                <div class="col-md-6">
                                    <label for="editStatus" class="form-label">Operational Status</label>
                                    <select id="editStatus" name="status" class="form-select">
                                        <option value="available" <?php echo ($selectedRoom['status'] === 'available') ? "selected" : ""; ?>>Available (Online)</option>
                                        <option value="maintenance" <?php echo ($selectedRoom['status'] === 'maintenance') ? "selected" : ""; ?>>Maintenance (Offline)</option>
                                        <option value="offline" <?php echo ($selectedRoom['status'] === 'offline') ? "selected" : ""; ?>>Offline</option>
                                    </select>
                                </div>
                                <div class="col-12 d-flex flex-wrap gap-2 mt-4">
                                    <button type="submit" class="btn btn-warning">Save Changes</button>
                                </div>
                            </fieldset>
                        </form>
                    </div>
                </section>
            </div>
        </section>
    </main>

    <?php include "inc/footer.inc.php"; ?>
    <script>
    document.getElementById('editRoomForm').addEventListener('submit', function(event) {
        const statusSelect = document.getElementById('editStatus').value;
        
        if (statusSelect === 'offline' || statusSelect === 'maintenance') {
            const warningMessage = "WARNING: Setting the room to " + statusSelect.toUpperCase() + " will immediately cancel all future bookings. Do you want to proceed?";
            if (!confirm(warningMessage)) {
                event.preventDefault();
            }
        }
    });
    </script>
</body>
</html>