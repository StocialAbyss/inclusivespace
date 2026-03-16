const deleteUserModal = document.getElementById("deleteUserModal");
const deleteUserId = document.getElementById("deleteUserId");
const deleteUserMessage = document.getElementById("deleteUserMessage");

document.querySelectorAll(".user-delete-btn").forEach((button) => {
    button.addEventListener("click", () => {
        if (!deleteUserModal || !deleteUserId) {
            return;
        }

        const userId = button.dataset.userId || "";
        const userName = button.dataset.userName || "this user";
        deleteUserId.value = userId;
        if (deleteUserMessage) {
            deleteUserMessage.textContent = `Are you sure you want to delete ${userName}? This action cannot be undone.`;
        }

        const modal = new bootstrap.Modal(deleteUserModal);
        modal.show();
    });
});