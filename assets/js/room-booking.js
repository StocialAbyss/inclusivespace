const clearFiltersBtn = document.getElementById("clearFilters");
const filterForm = document.getElementById("filterForm");
const tabButtons = document.querySelectorAll('#dashboardTabs [role="tab"]');

if (clearFiltersBtn && filterForm) {
    clearFiltersBtn.addEventListener("click", () => {
        const capacityFilter = document.getElementById("capacityFilter");
        if (capacityFilter) {
            capacityFilter.value = "0";
        }

        document.querySelectorAll('input[name="equipment[]"]').forEach((checkbox) => {
            checkbox.checked = false;
        });

        const visibilityFilter = document.getElementById("visibilityFilter");
        if (visibilityFilter) {
            visibilityFilter.value = "available";
        }

        filterForm.submit();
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
