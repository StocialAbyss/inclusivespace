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
    bookRoomForm.addEventListener("submit", async (event) => {
        event.preventDefault(); // Stop the form from changing pages

        const validDate = bookingDate && bookingDate.value;
        const validSlot = selectedSlotInput && selectedSlotInput.value;
        
        if (!validDate || !validSlot) {
            if (bookingFeedback) {
                bookingFeedback.textContent = "Please select both booking date and time slot.";
                bookingFeedback.className = "small mt-3 mb-0 text-danger";
            }
            return;
        }

        const formData = new FormData(bookRoomForm);

        try {
            // Send the background POST request to PHP
            const response = await fetch("actions/process_booking.php", {
                method: "POST",
                body: formData
            });
            
            const data = await response.json();

            if (data.success) {
                document.getElementById('modalAmountDisplay').textContent = "$" + parseFloat(data.amount).toFixed(2);
                document.getElementById('modalBookingId').value = data.booking_id;
                document.getElementById('modalAmountInput').value = data.amount;

                // Tell Bootstrap to show the popup
                const paymentModal = new bootstrap.Modal(document.getElementById('paymentModal'));
                paymentModal.show();
                
                if (bookingFeedback) bookingFeedback.textContent = "";
            } else {
                // Show the error 
                if (bookingFeedback) {
                    bookingFeedback.textContent = data.message;
                    bookingFeedback.className = "small mt-3 mb-0 text-danger";
                }
            }
        } catch (error) {
            console.error(error);
            if (bookingFeedback) {
                bookingFeedback.textContent = "A server error occurred. Please try again.";
                bookingFeedback.className = "small mt-3 mb-0 text-danger";
            }
        }
    });
}

updateSummary();
