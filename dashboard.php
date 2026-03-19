<?php 
declare(strict_types=1); 
require_once "inc/db_functions.php";

// Fetch all rooms from the database
$allRooms = getAllRooms();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | Nimbus Rooms</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>

<body class="bg-light">
    <?php include "inc/nav.inc.php"; ?>

    <a href="#mainContent" class="visually-hidden-focusable">
        Skip to main content
    </a>    

    <main id="mainContent" class="container py-4 py-md-5">
        <header class="mb-4">
            <h1 class="h2 mb-1">Room Booking Dashboard</h1>
            <p class="text-muted mb-0">Frontend demo for user and admin workflows.</p>
        </header>

        <ul class="nav nav-tabs mb-4" id="dashboardTabs" role="tablist" aria-label="Dashboard views">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="user-tab" data-bs-toggle="tab" data-bs-target="#user-panel"
                    type="button" role="tab" aria-controls="user-panel" aria-selected="true" tabindex="0">User
                    View</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="admin-tab" data-bs-toggle="tab" data-bs-target="#admin-panel" type="button"
                    role="tab" aria-controls="admin-panel" aria-selected="false" tabindex="-1">Admin View</button>
            </li>
        </ul>

        <div class="tab-content">
            <section class="tab-pane fade show active" id="user-panel" role="tabpanel" aria-labelledby="user-tab">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <h2 class="h5">Search & Filter Rooms</h2>
                        <form class="row g-3" id="filterForm" action="#" method="get">
                            <fieldset class="row g-3 border-0 p-0 m-0">
                                <legend class="visually-hidden">Room filters</legend>
                            <div class="col-md-3">
                                <label for="capacityFilter" class="form-label">Min Capacity</label>
                                <select id="capacityFilter" class="form-select" name="capacity">
                                    <option value="0">Any</option>
                                    <option value="4">4+</option>
                                    <option value="8">8+</option>
                                    <option value="12">12+</option>
                                    <option value="20">20+</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="equipmentFilter" class="form-label">Equipment</label>
                                <select id="equipmentFilter" class="form-select" name="equipment">
                                    <option value="any">Any</option>
                                    <option value="projector">Projector</option>
                                    <option value="whiteboard">Whiteboard</option>
                                    <option value="video">Video Call Kit</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="dateFilter" class="form-label">Available Date</label>
                                <input id="dateFilter" type="date" class="form-control" name="date">
                            </div>
                            <div class="col-md-3 d-grid gap-2 align-self-end">
                                <button type="submit" class="btn btn-dark" id="applyFilters">Apply Filters</button>
                                <button type="button" class="btn btn-outline-dark" id="clearFilters">Clear Filters</button>
                            </div>
                            </fieldset>
                        </form>
                        <p id="filterResultStatus" class="visually-hidden" aria-live="polite"></p>
                    </div>
                </div>

                <div class="row g-4 mb-5" id="roomCards">
                    <?php foreach ($allRooms as $room): ?>
                        <?php if ($room['status'] === 'available'): ?>

                            <?php 
                                // Format equipment string for your data-equipment filtering attribute 
                                // Changes "Video Call Kit, Whiteboard" to "videocallkit,whiteboard"
                                $equipList = strtolower(str_replace(' ', '', $room['equipment'])); 
                            ?>
                            <div class="col-md-6 col-lg-4 room-item" data-capacity="<?php echo $room['capacity']; ?>" data-equipment="<?php echo $equipList; ?>">
                                <div class="card room-card h-100">
                                    <img class="card-img-top" 
                                        src="<?php echo htmlspecialchars($room['image_url']); ?>" 
                                        alt="<?php echo htmlspecialchars($room['image_alt']); ?>">
                                    <div class="card-body d-flex flex-column">
                                        <h3 class="h5"><?php echo htmlspecialchars($room['name']); ?></h3>
                                        <p class="mb-2">Capacity: <?php echo $room['capacity']; ?> | $<?php echo $room['hourly_rate']; ?>/hr</p>
                                        <p class="small text-muted"><?php echo htmlspecialchars($room['equipment']); ?></p>
                                        <a class="btn btn-warning mt-auto" href="book_room.php?id=<?php echo $room['id']; ?>">Book Room</a>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?> 
                    <?php endforeach; ?>
                </div>

                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <h2 class="h5">Upcoming Bookings</h2>
                                <ul class="list-group list-group-flush" id="upcomingList">
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        2026-03-10 | Summit Room | 2:00 PM - 4:00 PM
                                        <button type="button" class="btn btn-sm btn-outline-danger cancel-btn">Cancel</button>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        2026-03-15 | Huddle Room | 10:00 AM - 11:00 AM
                                        <button type="button" class="btn btn-sm btn-outline-danger cancel-btn">Cancel</button>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body">
                                <h2 class="h5">Past Bookings</h2>
                                <ul class="list-group list-group-flush">
                                    <li class="list-group-item">2026-02-02 | Huddle Room | Completed</li>
                                    <li class="list-group-item">2026-01-21 | Studio Classroom | Completed</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="tab-pane fade" id="admin-panel" role="tabpanel" aria-labelledby="admin-tab">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <h2 class="h5">Create Room</h2>
                        <form class="row g-3" action="actions/process_create_room.php" method="post" enctype="multipart/form-data">
                            <fieldset class="row g-3 border-0 p-0 m-0">
                                <legend class="visually-hidden">Create room details</legend>
                                <div class="col-md-4">
                                    <label class="form-label" for="roomName">Room Name</label>
                                    <input id="roomName" class="form-control" name="room_name" type="text" placeholder="Skyline Suite" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label" for="roomCapacity">Capacity</label>
                                    <input id="roomCapacity" class="form-control" name="capacity" type="number" min="1" placeholder="10" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label" for="roomRate">Hourly Rate ($)</label>
                                    <input id="roomRate" class="form-control" name="hourly_rate" type="number" min="1" step="0.01" placeholder="45.00" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label" for="roomImage">Image</label>
                                    <input id="roomImage" class="form-control" name="room_image" type="file" accept="image/*">
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label" for="roomDescription">Description</label>
                                    <input id="roomDescription" class="form-control" name="description" type="text" placeholder="A brief summary of the room..." required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="roomEquipment">Equipment (Comma Separated)</label>
                                    <input id="roomEquipment" class="form-control" name="equipment" type="text" placeholder="Projector, Whiteboard, Video Call Kit">
                                </div>

                                <div class="col-12 d-grid d-md-flex justify-content-md-end mt-4">
                                    <button type="submit" class="btn btn-dark">Add Room</button>
                                </div>
                            </fieldset>
                        </form>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5">All Rooms (Read / Update / Delete)</h2>
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th>Room</th>
                                        <th>Capacity</th>
                                        <th>Rate/hr</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($allRooms as $room): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($room['name']); ?></td>
                                            <td><?php echo $room['capacity']; ?></td>
                                            <td>$<?php echo $room['hourly_rate']; ?></td>
                                            <td>
                                                <?php if ($room['status'] === 'available'): ?>
                                                    <span class="status-online" aria-label="Status: Operational">Operational (Online)</span>
                                                <?php elseif ($room['status'] === 'maintenance'): ?>
                                                    <span class="status-offline" aria-label="Status: Maintenance">Maintenance (Offline)</span>
                                                <?php else: ?>
                                                    <span class="status-offline">Offline</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="d-flex gap-2">
                                                <a href="admin_edit_room.php?id=<?php echo $room['id']; ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                                
                                                <?php if ($room['status'] === 'available' || $room['status'] === 'maintenance'): ?>
                                                    <form action="actions/process_room_status.php" method="post" class="m-0 p-0">
                                                        <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                                                        <input type="hidden" name="action" value="offline">
                                                        <button type="submit" class="btn btn-sm btn-outline-warning" onclick="return confirm('Take this room offline? Future bookings will be cancelled.');">
                                                            Take Offline
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <form action="actions/process_room_status.php" method="post" class="m-0 p-0">
                                                        <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                                                        <input type="hidden" name="action" value="online">
                                                        <button type="submit" class="btn btn-sm btn-outline-success">
                                                            Bring Online
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <?php include "inc/footer.inc.php"; ?>
    <script src="assets/js/dashboard.js" defer></script>
</body>

</html>
