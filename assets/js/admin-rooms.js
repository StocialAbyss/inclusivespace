const bulkDeleteBtn = document.getElementById("bulkUnlistBtn");
const bulkDeleteForm = document.getElementById("bulkDeleteForm");
const bulkDeleteSelectedCount = document.getElementById("bulkDeleteSelectedCount");
const bulkDeleteModalEl = document.getElementById("bulkDeleteConfirmModal");
const roomSelects = document.querySelectorAll(".room-select");
const selectAllRooms = document.getElementById("selectAllRooms");
const roomsTable = document.getElementById("roomsTable");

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
                const newTags = tags.filter((t) => t !== tag);
                hidden.value = newTags.join(", ");
                renderTags(newTags);
            });

            badge.appendChild(removeBtn);
            tagContainer.appendChild(badge);
        });

        optionChecks.forEach((check) => {
            const tag = check.dataset.tag || "";
            check.checked = tags.includes(tag);
        });
    };

    const initialTags = hidden.value.split(",").map((tag) => tag.trim()).filter((tag) => tag.length > 0);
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

        const current = hidden.value.split(",").map((tag) => tag.trim()).filter((tag) => tag.length > 0);
        if (!current.includes(value)) {
            current.push(value);
        }

        hidden.value = current.join(", ");
        input.value = "";
        renderTags(current);
    });

    optionChecks.forEach((check) => {
        check.addEventListener("change", () => {
            const tag = (check.dataset.tag || "").trim();
            if (!tag) {
                return;
            }

            const current = hidden.value.split(",").map((item) => item.trim()).filter((item) => item.length > 0);
            let nextTags = current;
            if (check.checked && !current.includes(tag)) {
                nextTags = [...current, tag];
            }
            if (!check.checked) {
                nextTags = current.filter((item) => item !== tag);
            }

            hidden.value = nextTags.join(", ");
            renderTags(nextTags);
        });
    });
}

function updateBulkButton() {
    if (!bulkDeleteBtn) {
        return;
    }
    const anyChecked = Array.from(roomSelects).some((checkbox) => !checkbox.disabled && checkbox.checked);
    bulkDeleteBtn.disabled = !anyChecked;
}

function wireStatusToggle(form) {
    const toggle = form.querySelector('input[type="checkbox"]');
    if (!toggle || toggle.dataset.bound === "1") {
        return;
    }

    toggle.dataset.bound = "1";
    toggle.addEventListener("change", () => {
        const actionInput = form.querySelector('input[name="action"]');
        const nextAction = toggle.classList.contains("room-public-toggle")
            ? (toggle.checked ? "available" : "offline")
            : (toggle.checked ? "available" : "maintenance");

        if (actionInput) {
            actionInput.value = nextAction;
        }

        form.submit();
    });
}

document.querySelectorAll("[data-tags-input]").forEach(setupTagsInput);
document.querySelectorAll(".room-status-form").forEach(wireStatusToggle);

roomSelects.forEach((checkbox) => {
    checkbox.addEventListener("change", updateBulkButton);
    checkbox.addEventListener("change", () => {
        if (!selectAllRooms) {
            return;
        }
        const eligible = Array.from(roomSelects).filter((item) => !item.disabled);
        selectAllRooms.checked = eligible.length > 0 && eligible.every((item) => item.checked);
    });
});
updateBulkButton();

if (selectAllRooms) {
    selectAllRooms.addEventListener("change", () => {
        roomSelects.forEach((checkbox) => {
            if (checkbox.disabled) {
                return;
            }
            checkbox.checked = selectAllRooms.checked;
        });
        updateBulkButton();
    });
}

if (bulkDeleteBtn && bulkDeleteModalEl) {
    bulkDeleteBtn.addEventListener("click", () => {
        const selectedCount = Array.from(roomSelects).filter((checkbox) => !checkbox.disabled && checkbox.checked).length;
        if (bulkDeleteSelectedCount) {
            bulkDeleteSelectedCount.textContent = `${selectedCount} room${selectedCount === 1 ? "" : "s"} selected.`;
        }
    });
}

if (roomsTable) {
    const headers = roomsTable.querySelectorAll("th[data-sort]");
    headers.forEach((header, index) => {
        header.style.cursor = "pointer";
        header.addEventListener("click", () => {
            const type = header.dataset.sort || "string";
            const tbody = roomsTable.querySelector("tbody");
            if (!tbody) {
                return;
            }

            const rows = Array.from(tbody.querySelectorAll("tr"));
            const isAsc = !header.classList.contains("sort-asc");
            headers.forEach((h) => h.classList.remove("sort-asc", "sort-desc"));
            header.classList.add(isAsc ? "sort-asc" : "sort-desc");

            const getCellValue = (row) => {
                const cell = row.children[index];
                return cell ? cell.textContent.trim() : "";
            };

            rows.sort((a, b) => {
                const aVal = getCellValue(a);
                const bVal = getCellValue(b);
                if (type === "number") {
                    const aNum = parseFloat(aVal.replace(/[^0-9.]/g, "")) || 0;
                    const bNum = parseFloat(bVal.replace(/[^0-9.]/g, "")) || 0;
                    return isAsc ? aNum - bNum : bNum - aNum;
                }
                return isAsc ? aVal.localeCompare(bVal) : bVal.localeCompare(aVal);
            });

            rows.forEach((row) => tbody.appendChild(row));
        });
    });
}
