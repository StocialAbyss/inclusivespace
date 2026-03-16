const bookingTabs = document.querySelectorAll('#bookingTabs [role="tab"]');

bookingTabs.forEach((button, index) => {
    button.addEventListener("keydown", (event) => {
        if (event.key !== "ArrowRight" && event.key !== "ArrowLeft") {
            return;
        }

        event.preventDefault();
        const direction = event.key === "ArrowRight" ? 1 : -1;
        const nextIndex = (index + direction + bookingTabs.length) % bookingTabs.length;
        const nextButton = bookingTabs[nextIndex];
        if (nextButton) {
            nextButton.focus();
            nextButton.click();
        }
    });
});
