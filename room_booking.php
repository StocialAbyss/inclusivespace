<?php
declare(strict_types=1);
require_once "inc/database.php";

$selectedCapacity = filter_input(INPUT_GET, "capacity", FILTER_VALIDATE_INT);
$selectedCapacity = $selectedCapacity !== null ? max(0, $selectedCapacity) : 0;
$selectedEquipment = $_GET["equipment"] ?? [];
$selectedEquipment = is_array($selectedEquipment) ? $selectedEquipment : [$selectedEquipment];
$selectedVisibility = $_GET["visibility"] ?? "available";
$selectedVisibility = $selectedVisibility === "all" ? "all" : "available";

$equipmentTags = getEquipmentTags();
$selectedEquipment = array_values(array_intersect($selectedEquipment, $equipmentTags));

$rooms = getFilteredRooms($selectedCapacity, $selectedEquipment, $selectedVisibility);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Room Booking | InclusiveSpace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/room-booking.css">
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
            <h1 class="h2 mb-1">Room Booking</h1>
            <p class="text-muted mb-0">Find an available room and start a booking.</p>
        </header>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h5">Search & Filter Rooms</h2>
                <form class="row g-3" id="filterForm" action="room_booking.php" method="get">
                    <fieldset class="row g-3 border-0 p-0 m-0">
                        <legend class="visually-hidden">Room filters</legend>
                        <div class="col-md-3">
                            <label for="capacityFilter" class="form-label">Min Capacity</label>
                            <input id="capacityFilter" class="form-control" type="number" name="capacity" min="0" step="1"
                                value="<?php echo (int) $selectedCapacity; ?>" placeholder="e.g. 8">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label d-block">Equipment</label>
                            <div class="dropdown">
                                <button class="btn btn-outline-dark dropdown-toggle w-100" type="button"
                                    id="equipmentDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                    Select equipment
                                </button>
                                <ul class="dropdown-menu w-100 p-3" aria-labelledby="equipmentDropdown">
                                    <?php if (count($equipmentTags) > 0): ?>
                                        <?php foreach ($equipmentTags as $index => $tag): ?>
                                            <?php $tagId = "equipTag" . $index; ?>
                                            <li class="form-check mb-2">
                                                <input class="form-check-input" type="checkbox"
                                                    id="<?php echo $tagId; ?>" name="equipment[]"
                                                    value="<?php echo htmlspecialchars($tag); ?>"
                                                    <?php echo in_array($tag, $selectedEquipment, true) ? "checked" : ""; ?>>
                                                <label class="form-check-label" for="<?php echo $tagId; ?>">
                                                    <?php echo htmlspecialchars($tag); ?>
                                                </label>
                                            </li>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <li class="text-muted small">No equipment tags found.</li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label for="visibilityFilter" class="form-label">Room Availability</label>
                            <select id="visibilityFilter" class="form-select" name="visibility">
                                <option value="available" <?php echo $selectedVisibility === "available" ? "selected" : ""; ?>>
                                    Operational (Online) Only
                                </option>
                                <option value="all" <?php echo $selectedVisibility === "all" ? "selected" : ""; ?>>
                                    All Rooms (Incl. Maintenance)
                                </option>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex gap-2 align-self-end">
                            <button type="submit" class="btn btn-dark flex-fill" id="applyFilters">Apply Filters</button>
                            <button type="button" class="btn btn-outline-dark flex-fill" id="clearFilters">Clear Filters</button>
                        </div>
                    </fieldset>
                </form>
                <p id="filterResultStatus" class="visually-hidden" aria-live="polite">
                    <?php echo count($rooms); ?> room(s) match your filters.
                </p>
            </div>
        </div>

        <div class="row g-4 mb-5" id="roomCards">
            <?php if (count($rooms) > 0): ?>
                <?php foreach ($rooms as $room): ?>
                    <?php
                        $equipmentList = array_filter(array_map("trim", explode(",", (string) $room["equipment"])));
                        $equipmentTokens = [];
                        foreach ($equipmentList as $equipmentItem) {
                            $key = strtolower(trim($equipmentItem));
                            if (str_contains($key, "video")) {
                                $equipmentTokens[] = "video";
                            } elseif (str_contains($key, "whiteboard")) {
                                $equipmentTokens[] = "whiteboard";
                            } elseif (str_contains($key, "projector")) {
                                $equipmentTokens[] = "projector";
                            } else {
                                $equipmentTokens[] = preg_replace("/\s+/", "", $key);
                            }
                        }
                        $dataEquipment = implode(",", array_unique($equipmentTokens));
                    ?>
                    <?php $isAvailable = $room["status"] === "available"; ?>
                    <div class="col-md-6 col-lg-4 room-item"
                        data-capacity="<?php echo (int) $room["capacity"]; ?>"
                        data-equipment="<?php echo htmlspecialchars($dataEquipment); ?>">
                        <a class="room-card-link" href="book_room.php?room_id=<?php echo (int) $room["id"]; ?>"
                            aria-label="<?php echo htmlspecialchars(($isAvailable ? "Book room: " : "View room details: ") . (string) $room["name"]); ?>">
                            <div class="card room-card h-100 <?php echo $isAvailable ? "" : "room-card-disabled"; ?>">
                                <img class="card-img-top"
                                    src="<?php echo htmlspecialchars((string) $room["image_url"]); ?>"
                                    alt="<?php echo htmlspecialchars((string) ($room["image_alt"] ?? $room["name"])); ?>">
                                <div class="card-body d-flex flex-column">
                                    <h3 class="h5"><?php echo htmlspecialchars((string) $room["name"]); ?></h3>
                                    <p class="mb-2">Capacity: <?php echo (int) $room["capacity"]; ?> |
                                        $<?php echo number_format((float) $room["hourly_rate"], 2); ?>/hr</p>
                                    <p class="small mb-2">
                                        Status:
                                        <span class="<?php echo $isAvailable ? "status-online" : "status-offline"; ?>">
                                            <?php echo htmlspecialchars(ucfirst($room["status"])); ?>
                                        </span>
                                    </p>
                                    <p class="small text-muted">
                                        <?php echo htmlspecialchars(count($equipmentList) ? implode(", ", $equipmentList) : "No equipment listed"); ?>
                                    </p>
                                    <?php if (!$isAvailable && !empty($room["maintenance_notes"])): ?>
                                        <p class="small text-muted mb-3">Maintenance: <?php echo htmlspecialchars($room["maintenance_notes"]); ?></p>
                                    <?php endif; ?>
                                    <span class="btn btn-warning mt-auto room-card-cta">
                                        <?php echo $isAvailable ? "Book Room" : "View Details"; ?>
                                    </span>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-warning mb-0">No rooms available right now. Please check back soon.</div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php include "inc/footer.inc.php"; ?>
    <script src="assets/js/room-booking.js" defer></script>
</body>

</html>
