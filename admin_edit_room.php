<?php
declare(strict_types=1);
require_once "inc/auth.php";
require_once "inc/database.php";
requireAdmin();

$roomId = filter_input(INPUT_GET, "room_id", FILTER_VALIDATE_INT);
$selectedRoom = $roomId ? getRoomData($roomId) : null;
$isRoomValid = !empty($selectedRoom);
$isOnline = $selectedRoom && $selectedRoom["status"] === "available";
$isAlreadyOffline = $selectedRoom && strtolower((string) ($selectedRoom["status"] ?? "")) === "offline";
$currentStatus = strtolower((string) ($selectedRoom["status"] ?? ""));
$statusPillClass = "status-offline";
$statusPillText = "Offline";
if ($currentStatus === "available") {
    $statusPillClass = "status-online";
    $statusPillText = "Operational (Online)";
} elseif ($currentStatus === "maintenance") {
    $statusPillClass = "status-maintenance";
    $statusPillText = "Maintenance";
}
$maintenanceNotes = $selectedRoom["maintenance_notes"] ?? "";
$equipmentList = $selectedRoom
    ? array_values(array_filter(array_map(
        static fn($item): string => trim(html_entity_decode((string) $item, ENT_QUOTES | ENT_HTML5, "UTF-8")),
        explode(",", (string) $selectedRoom["equipment"])
    )))
    : [];
$equipmentTags = getEquipmentTags();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Room | InclusiveSpace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/admin-edit.css">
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
                <h1 class="h2 mb-1">Edit Room</h1>
                <p class="text-muted mb-0">Admin frontend view for room detail updates.</p>
            </div>
            <a href="admin_dashboard_rooms.php" class="btn btn-outline-dark">Back to Admin Rooms</a>
        </header>

        <section class="row g-4">
            <div class="col-lg-5">
                <article class="card border-0 shadow-sm h-100">
                    <img src="<?php echo htmlspecialchars((string) ($selectedRoom["image_url"] ?? "assets/images/default.jpg")); ?>"
                        class="card-img-top edit-hero-img"
                        alt="<?php echo htmlspecialchars((string) ($selectedRoom["image_alt"] ?? ($selectedRoom["name"] ?? "Room"))); ?>">
                    <div class="card-body">
                        <?php if (!$isRoomValid): ?>
                            <div class="alert alert-warning mb-3">Room not found. Return to the admin dashboard to pick another room.</div>
                        <?php endif; ?>
                        <h2 class="h5 mb-2">Current Room Status</h2>
                        <p class="mb-2"><strong>Room:</strong> <?php echo htmlspecialchars((string) ($selectedRoom["name"] ?? "Room")); ?></p>
                        <p class="mb-2"><strong>Current Capacity:</strong> <?php echo (int) ($selectedRoom["capacity"] ?? 0); ?> pax</p>
                        <p class="mb-2"><strong>Current Rate:</strong> $<?php echo number_format((float) ($selectedRoom["hourly_rate"] ?? 0), 2); ?>/hr</p>
                        <p class="mb-0"><strong>Status:</strong>
                            <span class="status-pill <?php echo $statusPillClass; ?>">
                                <?php echo $statusPillText; ?>
                            </span>
                        </p>
                    </div>
                </article>
            </div>

            <div class="col-lg-7">
                <section class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Update Room Details</h2>
                        <form id="editRoomForm" action="actions/admin_dashboard/process_edit_room.php" method="post" enctype="multipart/form-data" class="row g-3">
                            <?php echo csrfInput(); ?>
                            <fieldset class="row g-3 border-0 p-0 m-0">
                                <legend class="visually-hidden">Edit room fields</legend>
                                <input type="hidden" name="room_id" value="<?php echo (int) ($selectedRoom["id"] ?? 0); ?>">
                                <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars((string) ($selectedRoom["image_url"] ?? "")); ?>">
                                <div class="col-md-6">
                                    <label for="editRoomName" class="form-label">Room Name</label>
                                    <input id="editRoomName" name="room_name" type="text" class="form-control"
                                        value="<?php echo htmlspecialchars((string) ($selectedRoom["name"] ?? "")); ?>" <?php echo $isRoomValid ? "" : "disabled"; ?>>
                                </div>
                                <div class="col-md-3">
                                    <label for="editCapacity" class="form-label">Capacity</label>
                                    <input id="editCapacity" name="capacity" type="number" min="1" class="form-control"
                                        value="<?php echo (int) ($selectedRoom["capacity"] ?? 0); ?>" <?php echo $isRoomValid ? "" : "disabled"; ?>>
                                </div>
                                <div class="col-md-3">
                                    <label for="editRate" class="form-label">Hourly Rate ($)</label>
                                    <input id="editRate" name="hourly_rate" type="number" min="1" step="0.01" class="form-control"
                                        value="<?php echo number_format((float) ($selectedRoom["hourly_rate"] ?? 0), 2, ".", ""); ?>" <?php echo $isRoomValid ? "" : "disabled"; ?>>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Equipment</label>
                                    <div class="tag-input" data-tags-input>
                                        <div class="dropdown mb-2">
                                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button"
                                                data-bs-toggle="dropdown" aria-expanded="false" <?php echo $isRoomValid ? "" : "disabled"; ?>>
                                                Select Existing Equipment
                                            </button>
                                            <ul class="dropdown-menu p-3 equipment-dropdown">
                                                <?php if (count($equipmentTags) > 0): ?>
                                                    <?php foreach ($equipmentTags as $index => $tag): ?>
                                                        <li class="form-check mb-1">
                                                            <input class="form-check-input equipment-option" type="checkbox"
                                                                id="editEquipOption<?php echo (int) $index; ?>"
                                                                data-tag="<?php echo htmlspecialchars($tag); ?>"
                                                                <?php echo $isRoomValid ? "" : "disabled"; ?>>
                                                            <label class="form-check-label" for="editEquipOption<?php echo (int) $index; ?>">
                                                                <?php echo htmlspecialchars($tag); ?>
                                                            </label>
                                                        </li>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <li class="small text-muted">No saved tags yet.</li>
                                                <?php endif; ?>
                                            </ul>
                                        </div>
                                        <div class="tag-container"></div>
                                        <input class="form-control tag-input-field" type="text"
                                            placeholder="Type and press Enter" <?php echo $isRoomValid ? "" : "disabled"; ?>>
                                        <input type="hidden" name="equipment" value="<?php echo htmlspecialchars(implode(", ", $equipmentList)); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label for="editImage" class="form-label">Replace Room Image</label>
                                    <input id="editImage" name="room_image" type="file" class="form-control" accept="image/*" <?php echo $isRoomValid ? "" : "disabled"; ?>>
                                </div>
                                <div class="col-md-6">
                                    <label for="editStatus" class="form-label">Operational Status</label>
                                    <select id="editStatus" name="status" class="form-select" <?php echo $isRoomValid ? "" : "disabled"; ?>>
                                        <option value="available" <?php echo $isOnline ? "selected" : ""; ?>>Operational (Online)</option>
                                        <option value="maintenance" <?php echo $selectedRoom && $selectedRoom["status"] === "maintenance" ? "selected" : ""; ?>>Maintenance</option>
                                        <option value="offline" <?php echo $selectedRoom && $selectedRoom["status"] === "offline" ? "selected" : ""; ?>>Offline</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label for="editDescription" class="form-label">Description</label>
                                    <textarea id="editDescription" name="description" class="form-control"
                                        rows="3" placeholder="Describe this room and its accessibility highlights." <?php echo $isRoomValid ? "" : "disabled"; ?>><?php echo htmlspecialchars((string) ($selectedRoom["description"] ?? "")); ?></textarea>
                                </div>
                                <div class="col-12">
                                    <label for="maintenanceReason" class="form-label">Maintenance Notes</label>
                                    <textarea id="maintenanceReason" name="maintenance_notes" class="form-control"
                                        rows="3" placeholder="Required only if room is offline." <?php echo $isRoomValid ? "" : "disabled"; ?>><?php echo htmlspecialchars((string) $maintenanceNotes); ?></textarea>
                                </div>
                                <div class="col-12 d-flex flex-wrap gap-2">
                                    <button type="submit" id="saveRoomChangesBtn" class="btn btn-warning" <?php echo $isRoomValid ? "" : "disabled"; ?>>Save Changes</button>
                                    
                                    <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteRoomModal" <?php echo ($isRoomValid && !$isAlreadyOffline) ? "" : "disabled"; ?>>
                                        Delete Room
                                    </button>
                                </div>
                            </fieldset>
                        </form>
                        <?php if ($isAlreadyOffline): ?>
                            <p class="small text-muted mt-2 mb-0">This room is already offline. Set it back to online from the status controls when needed.</p>
                        <?php endif; ?>
                        <p id="editFeedback" class="small mt-3 mb-0" aria-live="polite"></p>
                    </div>
                </section>
            </div>
        </section>

        <div class="modal fade" id="deleteRoomModal" tabindex="-1" aria-labelledby="deleteRoomModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-danger">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title" id="deleteRoomModalLabel">Confirm Set Offline</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    
                    <form id="deleteRoomForm" action="actions/admin_dashboard/process_delete_room.php" method="post">
                        <?php echo csrfInput(); ?>
                        <div class="modal-body">
                            <p>Are you sure you want to set <strong><?php echo htmlspecialchars((string) ($selectedRoom["name"] ?? "this room")); ?></strong> to offline?</p>
                            
                            <input type="hidden" name="room_id" value="<?php echo (int) ($selectedRoom["id"] ?? 0); ?>">
                            
                            <div class="form-check mt-4 p-3 bg-danger-subtle border border-danger rounded">
                                <input class="form-check-input ms-1" type="checkbox" id="confirmDeleteCheck" required <?php echo $isAlreadyOffline ? "disabled" : ""; ?>>
                                <label class="form-check-label fw-bold text-danger ms-2" for="confirmDeleteCheck">
                                    I understand this room will no longer be available to users until an admin sets it back online.
                                </label>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger" id="confirmDeleteBtn" disabled <?php echo $isAlreadyOffline ? "disabled" : ""; ?>>Set Room Offline</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="modal fade" id="noChangesModal" tabindex="-1" aria-labelledby="noChangesModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="noChangesModalLabel">No Changes Detected</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-0">There are no new changes to save.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-dark" data-bs-dismiss="modal">OK</button>
                    </div>
                </div>
            </div>
        </div>

    </main>

    <?php include "inc/footer.inc.php"; ?>
    <script src="assets/js/admin-edit.js" defer></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const deleteCheck = document.getElementById('confirmDeleteCheck');
            const deleteBtn = document.getElementById('confirmDeleteBtn');
            
            if(deleteCheck && deleteBtn) {
                deleteCheck.addEventListener('change', function() {
                    deleteBtn.disabled = !this.checked;
                });
                
                // Reset checkbox state when modal closes
                const deleteModal = document.getElementById('deleteRoomModal');
                deleteModal.addEventListener('hidden.bs.modal', function () {
                    deleteCheck.checked = false;
                    deleteBtn.disabled = true;
                });
            }
        });
    </script>
</body>
</html>
