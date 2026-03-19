const bookingDate = document.getElementById("bookingDate");
const slotCheckboxes = document.querySelectorAll(".slot-checkbox");
const summaryDate = document.getElementById("summaryDate");
const summaryTime = document.getElementById("summaryTime");
const summaryTotal = document.getElementById("summaryTotal");
const summaryRate = document.getElementById("summaryRate");
const bookingFeedback = document.getElementById("bookingFeedback");
const bookRoomForm = document.getElementById("bookRoomForm");
const hourlyRate = Number(summaryRate ? summaryRate.dataset.rate : 0);
const roomIdInput = document.querySelector('input[name="room_id"]');

function updateSummary() {
    if (summaryDate && bookingDate) {
        summaryDate.textContent = bookingDate.value || "Not selected";
    }
    if (summaryTime) {
        const selectedSlots = Array.from(slotCheckboxes)
            .filter((checkbox) => checkbox.checked)
            .map((checkbox) => checkbox.value);
        summaryTime.textContent = selectedSlots.length ? selectedSlots.join(", ") : "Not selected";
    }
    if (summaryTotal) {
        const slotCount = Array.from(slotCheckboxes).filter((checkbox) => checkbox.checked).length;
        summaryTotal.textContent = slotCount ? `$${(hourlyRate * slotCount).toFixed(2)}` : "$0.00";
    }
}

slotCheckboxes.forEach((checkbox) => {
    checkbox.addEventListener("change", updateSummary);
});

if (bookingDate) {
    bookingDate.addEventListener("change", async () => {
        updateSummary();
        const dateValue = bookingDate.value;
        const roomId = roomIdInput ? Number(roomIdInput.value) : 0;
        if (!dateValue || !roomId) {
            return;
        }

        try {
            const response = await fetch(`actions/room_booking/process_get_booked_slots.php?room_id=${roomId}&booking_date=${dateValue}`);
            const result = await response.json();
            const booked = Array.isArray(result.booked_slots) ? result.booked_slots : [];
            slotCheckboxes.forEach((checkbox) => {
                const isBooked = booked.includes(checkbox.value);
                checkbox.disabled = isBooked;
                if (isBooked) {
                    checkbox.checked = false;
                }
            });
            updateSummary();
        } catch (error) {
            if (bookingFeedback) {
                bookingFeedback.textContent = "Unable to load availability. Please try again.";
                bookingFeedback.className = "small mt-3 mb-0 text-danger";
            }
        }
    });
}

if (bookRoomForm) {
    bookRoomForm.addEventListener("submit", async (event) => {
        event.preventDefault();
        const validDate = bookingDate && bookingDate.value;
        const selectedSlots = Array.from(slotCheckboxes).filter((checkbox) => checkbox.checked);
        const validSlot = selectedSlots.length > 0;
        const validRoom = roomIdInput && Number(roomIdInput.value) > 0;
        const minDate = bookingDate ? bookingDate.getAttribute("min") : "";
        if (!validDate || !validSlot) {
            if (bookingFeedback) {
                bookingFeedback.textContent = "Please select a booking date and at least one time slot.";
                bookingFeedback.className = "small mt-3 mb-0 text-danger";
            }
            return;
        }
        if (minDate && bookingDate && bookingDate.value < minDate) {
            if (bookingFeedback) {
                bookingFeedback.textContent = "Please choose a date that is today or later.";
                bookingFeedback.className = "small mt-3 mb-0 text-danger";
            }
            return;
        }
        if (!validRoom) {
            if (bookingFeedback) {
                bookingFeedback.textContent = "Please choose a valid room before booking.";
                bookingFeedback.className = "small mt-3 mb-0 text-danger";
            }
            return;
        }

        if (bookingFeedback) {
            bookingFeedback.textContent = "Submitting your booking...";
            bookingFeedback.className = "small mt-3 mb-0 text-muted";
        }

        try {
            const formData = new FormData(bookRoomForm);
            const response = await fetch(bookRoomForm.action, {
                method: "POST",
                body: formData
            });

            const result = await response.json();
            if (result.success) {
                if (result.checkout_token) {
                    window.location.href = `checkout.php?token=${result.checkout_token}`;
                    return;
                }
                return;
            }

            if (bookingFeedback) {
                bookingFeedback.textContent = result.message || "Booking failed. Please try again.";
                bookingFeedback.className = "small mt-3 mb-0 text-danger";
            }
        } catch (error) {
            if (bookingFeedback) {
                bookingFeedback.textContent = "Network error while submitting booking. Please retry.";
                bookingFeedback.className = "small mt-3 mb-0 text-danger";
            }
        }
    });

    bookRoomForm.addEventListener("reset", () => {
        slotCheckboxes.forEach((checkbox) => {
            checkbox.checked = false;
            checkbox.disabled = false;
        });
        if (bookingFeedback) {
            bookingFeedback.textContent = "";
            bookingFeedback.className = "small mt-3 mb-0";
        }
        updateSummary();
    });
}

updateSummary();
