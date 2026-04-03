<?php
declare(strict_types=1);
require_once "inc/auth.php";
require_once "inc/database.php";
requireAdmin();
$rooms = getAllRooms();
$equipmentTags = getEquipmentTags();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Rooms | InclusiveSpace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body class="bg-light">
<?php include "inc/nav.inc.php"; ?>
<main class="container py-4 py-md-5">
    <header class="mb-4">
        <h1 class="h2 mb-1">Admin - Rooms</h1>
        <p class="text-muted mb-0">Create and manage room listings.</p>
    </header>

    <?php if (isset($_GET['bulk'])): ?>
        <?php if ($_GET['bulk'] === 'success'): ?>
            <div class="alert alert-success shadow-sm">Selected rooms were set to Offline.</div>
        <?php elseif ($_GET['bulk'] === 'empty' || $_GET['bulk'] === 'invalid'): ?>
            <div class="alert alert-warning shadow-sm">Please select at least one room to set Offline.</div>
        <?php elseif ($_GET['bulk'] === 'error'): ?>
            <div class="alert alert-danger shadow-sm">Bulk update failed. Please try again.</div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h5">Create Room</h2>
            <form class="row g-3" id="createRoomForm" action="actions/admin_dashboard/process_create_room.php" method="post" enctype="multipart/form-data">
                <?php echo csrfInput(); ?>
                <div class="col-md-6"><label class="form-label" for="roomName">Room Name</label><input id="roomName" class="form-control" name="room_name" type="text" required></div>
                <div class="col-md-3"><label class="form-label" for="roomCapacity">Capacity</label><input id="roomCapacity" class="form-control" name="capacity" type="number" min="1" required></div>
                <div class="col-md-3"><label class="form-label" for="roomRate">Hourly Rate ($)</label><input id="roomRate" class="form-control" name="hourly_rate" type="number" min="1" step="0.01" required></div>
                <div class="col-md-6">
                    <label class="form-label">Equipment</label>
                    <div class="tag-input" data-tags-input>
                        <div class="dropdown mb-2">
                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Select Existing Equipment</button>
                            <ul class="dropdown-menu p-3 equipment-dropdown">
                                <?php foreach ($equipmentTags as $index => $tag): ?>
                                    <li class="form-check mb-1">
                                        <input class="form-check-input equipment-option" type="checkbox" id="equipOption<?php echo (int) $index; ?>" data-tag="<?php echo htmlspecialchars($tag); ?>">
                                        <label class="form-check-label" for="equipOption<?php echo (int) $index; ?>"><?php echo htmlspecialchars($tag); ?></label>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <div class="tag-container"></div>
                        <input class="form-control tag-input-field" type="text" placeholder="Type and press Enter">
                        <input type="hidden" name="equipment" value="">
                    </div>
                </div>
                <div class="col-md-3"><label class="form-label" for="roomStatus">Operational Status</label><select id="roomStatus" class="form-select" name="status"><option value="available">Operational (Online)</option><option value="maintenance">Maintenance</option><option value="offline">Offline</option></select></div>
                <div class="col-md-3"><label class="form-label" for="roomImage">Image</label><input id="roomImage" class="form-control" name="room_image" type="file" accept="image/*"></div>
                <div class="col-md-6"><label class="form-label" for="roomDescription">Description</label><textarea id="roomDescription" class="form-control" name="description" rows="2"></textarea></div>
                <div class="col-md-6"><label class="form-label" for="roomMaintenance">Maintenance Notes</label><textarea id="roomMaintenance" class="form-control" name="maintenance_notes" rows="2"></textarea></div>
                <div class="col-12 d-grid d-md-flex justify-content-md-end"><button type="submit" class="btn btn-dark">Add Room</button></div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h2 class="h5 mb-0">All Rooms</h2>
                <form action="actions/admin_dashboard/process_bulk_delete_rooms.php" method="post" id="bulkDeleteForm">
                    <?php echo csrfInput(); ?>
                    <button type="button" class="btn btn-sm btn-outline-danger" id="bulkUnlistBtn" disabled data-bs-toggle="modal" data-bs-target="#bulkDeleteConfirmModal">Set Selected Offline</button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table align-middle" id="roomsTable">
                    <thead>
                    <tr>
                        <th data-sort="string"><div class="d-flex align-items-center gap-2"><input class="form-check-input" type="checkbox" id="selectAllRooms" aria-label="Select all rooms except already offline rooms"><span>Room</span></div></th>
                        <th data-sort="number">Capacity</th>
                        <th data-sort="number">Rate/hr</th>
                        <th data-sort="string">Status</th>
                        <th>Edit</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rooms as $room): ?>
                        <?php $isAlreadyOffline = strtolower((string) ($room['status'] ?? '')) === 'offline'; ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <input class="form-check-input room-select" type="checkbox" name="room_ids[]" value="<?php echo (int) $room['id']; ?>" form="bulkDeleteForm" <?php echo $isAlreadyOffline ? 'disabled' : ''; ?> aria-label="Select <?php echo htmlspecialchars($room['name']); ?>" <?php echo $isAlreadyOffline ? 'title="Already offline"' : ''; ?>>
                                    <span><?php echo htmlspecialchars($room['name']); ?></span>
                                    <?php if ($isAlreadyOffline): ?>
                                        <span class="badge text-bg-secondary">Already Offline</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><?php echo (int) $room['capacity']; ?></td>
                            <td>$<?php echo number_format((float) $room['hourly_rate'], 2); ?></td>
                            <td class="room-status-cell" data-status="<?php echo htmlspecialchars((string) $room['status']); ?>">
                                <form action="actions/admin_dashboard/process_room_status.php" method="post" class="d-flex align-items-center gap-2 room-status-form" data-room-id="<?php echo (int) $room['id']; ?>">
                                    <?php echo csrfInput(); ?>
                                    <input type="hidden" name="room_id" value="<?php echo (int) $room['id']; ?>">
                                    <input type="hidden" name="return_tab" value="rooms">
                                    <input type="hidden" name="action" value="<?php echo $room['status'] === 'available' ? 'maintenance' : 'available'; ?>">
                                    <?php if ($room['status'] === 'offline'): ?>
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input room-public-toggle unlisted-toggle" type="checkbox" role="switch" id="offlineSwitch<?php echo (int) $room['id']; ?>" aria-label="Toggle status for <?php echo htmlspecialchars($room['name']); ?>">
                                            <label class="form-check-label text-muted room-status-label" for="offlineSwitch<?php echo (int) $room['id']; ?>">Offline / Online</label>
                                        </div>
                                    <?php else: ?>
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input room-status-toggle" type="checkbox" role="switch" id="statusSwitch<?php echo (int) $room['id']; ?>" <?php echo $room['status'] === 'available' ? 'checked' : ''; ?> aria-label="Toggle status for <?php echo htmlspecialchars($room['name']); ?>">
                                            <label class="form-check-label room-status-label" for="statusSwitch<?php echo (int) $room['id']; ?>">Online / Maintenance</label>
                                        </div>
                                    <?php endif; ?>
                                </form>
                            </td>
                            <td><a href="admin_edit_room.php?room_id=<?php echo (int) $room['id']; ?>" class="btn btn-sm btn-outline-primary">Edit</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<div class="modal fade" id="bulkDeleteConfirmModal" tabindex="-1" aria-labelledby="bulkDeleteConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="bulkDeleteConfirmModalLabel">Confirm Set Offline</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">You are about to set the selected room(s) to Offline.</p>
                <p class="mb-0 text-muted" id="bulkDeleteSelectedCount">0 rooms selected.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger" id="confirmBulkDeleteBtn" form="bulkDeleteForm">Confirm Set Offline</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="createRoomValidationModal" tabindex="-1" aria-labelledby="createRoomValidationTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="createRoomValidationTitle">Validation Required</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0" id="createRoomValidationMessage">Please review the form values and try again.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-dark" data-bs-dismiss="modal">OK</button>
            </div>
        </div>
    </div>
</div>

<?php include "inc/footer.inc.php"; ?>
<script src="assets/js/admin-rooms.js" defer></script>
</body>
</html>
