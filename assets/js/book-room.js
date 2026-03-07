const bookingDate = document.getElementById("bookingDate");
const selectedSlotInput = document.getElementById("selectedSlot");
const summaryDate = document.getElementById("summaryDate");
const summaryTime = document.getElementById("summaryTime");
const summaryTotal = document.getElementById("summaryTotal");
const summaryRate = document.getElementById("summaryRate");
const bookingFeedback = document.getElementById("bookingFeedback");
const bookRoomForm = document.getElementById("bookRoomForm");
const slotButtons = document.querySelectorAll(".slot-btn");
const hourlyRate = Number(summaryRate ? summaryRate.dataset.rate : 0);

function updateSummary() {
    if (summaryDate && bookingDate) {
        summaryDate.textContent = bookingDate.value || "Not selected";
    }
    if (summaryTime && selectedSlotInput) {
        summaryTime.textContent = selectedSlotInput.value || "Not selected";
    }
    if (summaryTotal) {
        summaryTotal.textContent = selectedSlotInput && selectedSlotInput.value ? `$${hourlyRate.toFixed(2)}` : "$0.00";
    }
}

slotButtons.forEach((button) => {
    button.addEventListener("click", () => {
        slotButtons.forEach((btn) => btn.classList.remove("active-slot"));
        button.classList.add("active-slot");
        if (selectedSlotInput) {
            selectedSlotInput.value = button.dataset.slot || "";
        }
        updateSummary();
    });
});

if (bookingDate) {
    bookingDate.addEventListener("change", updateSummary);
}

if (bookRoomForm) {
    bookRoomForm.addEventListener("submit", (event) => {
        event.preventDefault();
        const validDate = bookingDate && bookingDate.value;
        const validSlot = selectedSlotInput && selectedSlotInput.value;
        if (!validDate || !validSlot) {
            if (bookingFeedback) {
                bookingFeedback.textContent = "Please select both booking date and time slot.";
                bookingFeedback.className = "small mt-3 mb-0 text-danger";
            }
            return;
        }

        if (bookingFeedback) {
            bookingFeedback.textContent = "Booking preview saved. This is a frontend demo only.";
            bookingFeedback.className = "small mt-3 mb-0 text-success";
        }
    });
}

updateSummary();
