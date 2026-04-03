const editStatus = document.getElementById("editStatus");
const maintenanceReason = document.getElementById("maintenanceReason");
const editRoomForm = document.getElementById("editRoomForm");
const saveRoomChangesBtn = document.getElementById("saveRoomChangesBtn");

function normalizeText(value) {
    return String(value || "").trim().replace(/\s+/g, " ");
}

function getEditFormSnapshot(form) {
    const read = (name) => {
        const field = form.elements.namedItem(name);
        return field ? normalizeText(field.value) : "";
    };

    const imageField = form.elements.namedItem("room_image");
    const imageSelected = Boolean(imageField && imageField.files && imageField.files.length > 0);

    return {
        room_name: normalizeText(read("room_name")),
        capacity: normalizeText(read("capacity")),
        hourly_rate: normalizeText(read("hourly_rate")),
        equipment: normalizeText(read("equipment")),
        status: normalizeText(read("status")),
        description: normalizeText(read("description")),
        maintenance_notes: normalizeText(read("maintenance_notes")),
        image_selected: imageSelected
    };
}

function snapshotsEqual(a, b) {
    return a.room_name === b.room_name
        && a.capacity === b.capacity
        && a.hourly_rate === b.hourly_rate
        && a.equipment === b.equipment
        && a.status === b.status
        && a.description === b.description
        && a.maintenance_notes === b.maintenance_notes
        && a.image_selected === b.image_selected;
}

function setupTagsInput(container) {
    if (!container) {
        return;
    }

    const input = container.querySelector(".tag-input-field");
    const hidden = container.querySelector('input[type="hidden"][name="equipment"]');
    const tagContainer = container.querySelector(".tag-container");
    const optionChecks = container.querySelectorAll(".equipment-option");

    if (!input || !hidden || !tagContainer) {
        return;
    }

    const notifyTagsChanged = () => {
        hidden.dispatchEvent(new Event("change", { bubbles: true }));
    };

    const parseTagList = (value) => String(value || "")
        .split(",")
        .map((tag) => tag.trim())
        .filter((tag) => tag.length > 0);

    const toCanonicalTag = (rawTag) => {
        const trimmed = String(rawTag || "").trim();
        if (!trimmed) {
            return "";
        }

        const match = Array.from(optionChecks).find((check) => {
            const checkTag = (check.dataset.tag || "").trim();
            return checkTag && checkTag.toLowerCase() === trimmed.toLowerCase();
        });

        return match ? (match.dataset.tag || "").trim() : trimmed;
    };

    const dedupeTags = (tags) => {
        const seen = new Set();
        const unique = [];
        tags.forEach((tag) => {
            const canonical = toCanonicalTag(tag);
            const key = canonical.toLowerCase();
            if (!canonical || seen.has(key)) {
                return;
            }
            seen.add(key);
            unique.push(canonical);
        });
        return unique;
    };

    const renderTags = (tags) => {
        tagContainer.innerHTML = "";
        tags.forEach((tag) => {
            const badge = document.createElement("span");
            badge.className = "tag-pill";
            badge.textContent = tag;

            const removeBtn = document.createElement("button");
            removeBtn.type = "button";
            removeBtn.className = "tag-remove";
            removeBtn.textContent = "x";
            removeBtn.addEventListener("click", () => {
                const newTags = tags.filter((t) => t.toLowerCase() !== tag.toLowerCase());
                hidden.value = newTags.join(", ");
                renderTags(newTags);
                notifyTagsChanged();
            });

            badge.appendChild(removeBtn);
            tagContainer.appendChild(badge);
        });

        optionChecks.forEach((check) => {
            const tag = (check.dataset.tag || "").trim();
            check.checked = tags.some((item) => item.toLowerCase() === tag.toLowerCase());
        });
    };

    const initialTags = dedupeTags(parseTagList(hidden.value));
    hidden.value = initialTags.join(", ");
    renderTags(initialTags);

    input.addEventListener("keydown", (event) => {
        if (event.key !== "Enter" && event.key !== ",") {
            return;
        }

        event.preventDefault();
        const value = input.value.trim();
        if (!value) {
            return;
        }

        const current = dedupeTags(parseTagList(hidden.value));
        current.push(value);
        const nextTags = dedupeTags(current);

        hidden.value = nextTags.join(", ");
        input.value = "";
        renderTags(nextTags);
        notifyTagsChanged();
    });

    optionChecks.forEach((check) => {
        check.addEventListener("change", () => {
            const tag = (check.dataset.tag || "").trim();
            if (!tag) {
                return;
            }

            const current = dedupeTags(parseTagList(hidden.value));

            let nextTags = current;
            if (check.checked && !current.some((item) => item.toLowerCase() === tag.toLowerCase())) {
                nextTags = dedupeTags([...current, tag]);
            }
            if (!check.checked) {
                nextTags = current.filter((item) => item.toLowerCase() !== tag.toLowerCase());
            }

            hidden.value = nextTags.join(", ");
            renderTags(nextTags);
            notifyTagsChanged();
        });
    });
}

function updateMaintenanceHint() {
    if (!editStatus || !maintenanceReason) {
        return;
    }

    const needsNotes = editStatus.value === "maintenance";
    maintenanceReason.required = needsNotes;
    maintenanceReason.setAttribute("aria-required", needsNotes ? "true" : "false");
}

if (editStatus) {
    editStatus.addEventListener("change", updateMaintenanceHint);
}

document.querySelectorAll("[data-tags-input]").forEach(setupTagsInput);
updateMaintenanceHint();

if (editRoomForm && saveRoomChangesBtn) {
    const initialSnapshot = getEditFormSnapshot(editRoomForm);
    const saveButtonLocked = saveRoomChangesBtn.hasAttribute("disabled");

    if (!saveButtonLocked) {
        saveRoomChangesBtn.disabled = false;
        editRoomForm.addEventListener("submit", (event) => {
            const hasChanges = !snapshotsEqual(initialSnapshot, getEditFormSnapshot(editRoomForm));
            if (hasChanges) {
                return;
            }

            event.preventDefault();
            const modalElement = document.getElementById("noChangesModal");
            if (modalElement && window.bootstrap && typeof window.bootstrap.Modal === "function") {
                const modal = window.bootstrap.Modal.getOrCreateInstance(modalElement);
                modal.show();
                return;
            }
            window.alert("No new changes to save.");
        });
    }
}
