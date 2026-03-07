<?php declare(strict_types=1); ?>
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
                    <div class="col-md-6 col-lg-4 room-item" data-capacity="6" data-equipment="video,whiteboard">
                        <div class="card room-card h-100">
                            <img class="card-img-top"
                                src="assets/images/huddle_room.jpg"
                                alt="Huddle room">
                            <div class="card-body d-flex flex-column">
                                <h3 class="h5">Huddle Room</h3>
                                <p class="mb-2">Capacity: 6 | $28/hr</p>
                                <p class="small text-muted">Video Call Kit, Whiteboard</p>
                                <a class="btn btn-warning mt-auto" href="book_room.php?room=huddle">Book Room</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-4 room-item" data-capacity="12" data-equipment="projector,whiteboard">
                        <div class="card room-card h-100">
                            <img class="card-img-top"
                                src="assets/images/summit_room.avif"
                                alt="Conference room">
                            <div class="card-body d-flex flex-column">
                                <h3 class="h5">Summit Room</h3>
                                <p class="mb-2">Capacity: 12 | $55/hr</p>
                                <p class="small text-muted">Projector, Whiteboard</p>
                                <a class="btn btn-warning mt-auto" href="book_room.php?room=summit">Book Room</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 col-lg-4 room-item" data-capacity="22"
                        data-equipment="projector,video,whiteboard">
                        <div class="card room-card h-100">
                            <img class="card-img-top"
                                src="assets/images/studio_classroom.jpg"
                                alt="Training room">
                            <div class="card-body d-flex flex-column">
                                <h3 class="h5">Studio Classroom</h3>
                                <p class="mb-2">Capacity: 22 | $80/hr</p>
                                <p class="small text-muted">Projector, Video Call Kit, Whiteboard</p>
                                <a class="btn btn-warning mt-auto" href="book_room.php?room=studio">Book Room</a>
                            </div>
                        </div>
                    </div>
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
                        <form class="row g-3" action="#" method="post" enctype="multipart/form-data">
                            <fieldset class="row g-3 border-0 p-0 m-0">
                                <legend class="visually-hidden">Create room details</legend>
                                <div class="col-md-4">
                                    <label class="form-label" for="roomName">Room Name</label>
                                    <input id="roomName" class="form-control" name="room_name" type="text" placeholder="Skyline Suite">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label" for="roomCapacity">Capacity</label>
                                    <input id="roomCapacity" class="form-control" name="capacity" type="number" min="1"
                                        placeholder="10">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label" for="roomRate">Hourly Rate ($)</label>
                                    <input id="roomRate" class="form-control" name="hourly_rate" type="number" min="1" step="0.01"
                                        placeholder="45.00">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label" for="roomImage">Image</label>
                                    <input id="roomImage" class="form-control" name="room_image" type="file" accept="image/*">
                                </div>
                                <div class="col-12 d-grid d-md-flex justify-content-md-end">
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
                                    <tr>
                                        <td>Huddle Room</td>
                                        <td>6</td>
                                        <td>$28</td>
                                        <td><span class="status-online" aria-label="Status: Operational">Operational
                                                (Online)</span>
                                        </td>
                                        <td class="d-flex gap-2">
                                            <a href="admin_edit_room.php?room=huddle" class="btn btn-sm btn-outline-primary">Edit</a>
                                            <button type="button" class="btn btn-sm btn-outline-warning">Take Offline</button>
                                            <button type="button" class="btn btn-sm btn-outline-danger">Soft Delete</button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Summit Room</td>
                                        <td>12</td>
                                        <td>$55</td>
                                        <td><span class="status-online" aria-label="Status: Operational">Operational
                                                (Online)</span>
                                        </td>
                                        <td class="d-flex gap-2">
                                            <a href="admin_edit_room.php?room=summit" class="btn btn-sm btn-outline-primary">Edit</a>
                                            <button type="button" class="btn btn-sm btn-outline-warning">Take Offline</button>
                                            <button type="button" class="btn btn-sm btn-outline-danger">Soft Delete</button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>Studio Classroom</td>
                                        <td>22</td>
                                        <td>$80</td>
                                        <td><span class="status-offline"
                                                aria-label="Status: Maintenance">Maintenance (Offline)</span></td>
                                        <td class="d-flex gap-2">
                                            <a href="admin_edit_room.php?room=studio" class="btn btn-sm btn-outline-primary">Edit</a>
                                            <button type="button" class="btn btn-sm btn-outline-success">Bring Online</button>
                                            <button type="button" class="btn btn-sm btn-outline-danger">Soft Delete</button>
                                        </td>
                                    </tr>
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
