const editRoomForm = document.getElementById("editRoomForm");
const editStatus = document.getElementById("editStatus");
const maintenanceReason = document.getElementById("maintenanceReason");
const editFeedback = document.getElementById("editFeedback");

function updateMaintenanceHint() {
    if (!editStatus || !maintenanceReason) {
        return;
    }

    const offline = editStatus.value === "offline";
    maintenanceReason.required = offline;
    maintenanceReason.setAttribute("aria-required", offline ? "true" : "false");
}

if (editStatus) {
    editStatus.addEventListener("change", updateMaintenanceHint);
}

if (editRoomForm) {
    editRoomForm.addEventListener("submit", (event) => {
        event.preventDefault();
        if (editFeedback) {
            editFeedback.textContent = "Room changes staged successfully. Frontend demo only.";
            editFeedback.className = "small mt-3 mb-0 text-success";
        }
    });
}

updateMaintenanceHint();
