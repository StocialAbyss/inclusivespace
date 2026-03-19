const editStatus = document.getElementById("editStatus");
const maintenanceReason = document.getElementById("maintenanceReason");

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

    const initialTags = hidden.value
        .split(",")
        .map((tag) => tag.trim())
        .filter((tag) => tag.length > 0);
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

        const current = hidden.value
            .split(",")
            .map((tag) => tag.trim())
            .filter((tag) => tag.length > 0);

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

            const current = hidden.value
                .split(",")
                .map((item) => item.trim())
                .filter((item) => item.length > 0);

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
