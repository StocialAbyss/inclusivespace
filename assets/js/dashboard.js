const capacityFilter = document.getElementById("capacityFilter");
const equipmentFilter = document.getElementById("equipmentFilter");
const clearFiltersBtn = document.getElementById("clearFilters");
const roomItems = document.querySelectorAll(".room-item");
const filterForm = document.getElementById("filterForm");
const filterResultStatus = document.getElementById("filterResultStatus");
const tabButtons = document.querySelectorAll('#dashboardTabs [role="tab"]');

function filterRooms() {
    if (!capacityFilter || !equipmentFilter || roomItems.length === 0) {
        return;
    }

    const minCapacity = Number(capacityFilter.value || 0);
    const equipment = equipmentFilter.value;

    let visibleCount = 0;
    roomItems.forEach((item) => {
        const capacity = Number(item.dataset.capacity || 0);
        const equipmentList = item.dataset.equipment || "";
        const capacityOk = capacity >= minCapacity;
        const equipmentOk = equipment === "any" || equipmentList.includes(equipment);
        const show = capacityOk && equipmentOk;
        item.style.display = show ? "" : "none";
        if (show) {
            visibleCount += 1;
        }
    });

    if (filterResultStatus) {
        filterResultStatus.textContent = `${visibleCount} room(s) match your filters.`;
    }
}

if (capacityFilter) {
    capacityFilter.addEventListener("change", filterRooms);
}

if (equipmentFilter) {
    equipmentFilter.addEventListener("change", filterRooms);
}

if (clearFiltersBtn) {
    clearFiltersBtn.addEventListener("click", () => {
        if (capacityFilter) {
            capacityFilter.value = "0";
        }
        if (equipmentFilter) {
            equipmentFilter.value = "any";
        }
        const dateFilter = document.getElementById("dateFilter");
        if (dateFilter) {
            dateFilter.value = "";
        }
        filterRooms();
    });
}

if (filterForm) {
    filterForm.addEventListener("submit", (event) => {
        event.preventDefault();
        filterRooms();
    });
}

tabButtons.forEach((button, index) => {
    button.addEventListener("keydown", (event) => {
        if (event.key !== "ArrowRight" && event.key !== "ArrowLeft") {
            return;
        }

        event.preventDefault();
        const direction = event.key === "ArrowRight" ? 1 : -1;
        const nextIndex = (index + direction + tabButtons.length) % tabButtons.length;
        const nextButton = tabButtons[nextIndex];
        if (nextButton) {
            nextButton.focus();
            nextButton.click();
        }
    });
});

document.querySelectorAll(".cancel-btn").forEach((button) => {
    button.addEventListener("click", () => {
        const row = button.closest(".list-group-item");
        if (!row) {
            return;
        }
        row.classList.add("text-muted");
        button.disabled = true;
        button.textContent = "Cancelled";
        button.setAttribute("aria-disabled", "true");
    });
});
