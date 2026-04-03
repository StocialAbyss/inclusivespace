const deleteUserModal = document.getElementById("deleteUserModal");
const deleteUserId = document.getElementById("deleteUserId");
const deleteUserMessage = document.getElementById("deleteUserMessage");
const adminUsersBody = document.getElementById("adminUsersBody");
const regularUsersBody = document.getElementById("regularUsersBody");
const adminUsersNotice = document.getElementById("adminUsersNotice");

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

function showUsersNotice(message) {
    if (!adminUsersNotice) {
        return;
    }
    adminUsersNotice.textContent = message;
    adminUsersNotice.classList.remove("d-none");
    window.setTimeout(() => {
        adminUsersNotice.classList.add("d-none");
    }, 2200);
}

function sortUsersTable(table, colIndex, type, ascending) {
    const tbody = table.querySelector("tbody");
    if (!tbody) {
        return;
    }
    const rows = Array.from(tbody.querySelectorAll("tr"));

    const extractComparableText = (row) => {
        const cells = row.querySelectorAll("td");
        const cell = cells[colIndex];
        if (!cell) {
            return "";
        }
        const input = cell.querySelector("input, select, textarea");
        if (input instanceof HTMLInputElement || input instanceof HTMLTextAreaElement) {
            return (input.value || "").trim();
        }
        if (input instanceof HTMLSelectElement) {
            return (input.value || "").trim();
        }
        return (cell.textContent || "").trim();
    };

    rows.sort((a, b) => {
        const aText = extractComparableText(a);
        const bText = extractComparableText(b);
        if (type === "number") {
            const aNum = Number(aText.replace(/[^0-9.]/g, "")) || 0;
            const bNum = Number(bText.replace(/[^0-9.]/g, "")) || 0;
            return ascending ? aNum - bNum : bNum - aNum;
        }
        return ascending ? aText.localeCompare(bText) : bText.localeCompare(aText);
    });
    rows.forEach((row) => tbody.appendChild(row));
}

function setupTableSort(table) {
    const headers = Array.from(table.querySelectorAll("th[data-sort]"));
    table.addEventListener("click", (event) => {
        const target = event.target;
        if (!(target instanceof Element)) {
            return;
        }
        const header = target.closest("th[data-sort]");
        if (!(header instanceof HTMLTableCellElement)) {
            return;
        }
        const index = headers.indexOf(header);
        if (index < 0) {
            return;
        }
        const type = header.dataset.sort || "string";
        const ascending = !header.classList.contains("sort-asc");
        headers.forEach((h) => h.classList.remove("sort-asc", "sort-desc"));
        header.classList.add(ascending ? "sort-asc" : "sort-desc");
        sortUsersTable(table, index, type, ascending);
    });
}

async function persistUserForm(form) {
    const formData = new FormData(form);
    const response = await fetch(form.action, {
        method: "POST",
        headers: {
            "X-Requested-With": "XMLHttpRequest"
        },
        body: formData
    });

    let payload = null;
    try {
        payload = await response.json();
    } catch {
        payload = null;
    }

    if (!response.ok || !payload || !payload.ok) {
        throw new Error("Unable to update user");
    }

    return payload;
}

function moveRowToTargetTable(form, roleValue) {
    const row = form.closest("tr");
    if (!row) {
        return;
    }

    if (roleValue === "admin" && adminUsersBody) {
        adminUsersBody.appendChild(row);
        return;
    }
    if (regularUsersBody) {
        regularUsersBody.appendChild(row);
    }
}

document.querySelectorAll(".sortable-users-table").forEach(setupTableSort);

document.querySelectorAll(".admin-user-update-form").forEach((form) => {
    const roleSelect = form.querySelector(".admin-user-role");
    const statusSelect = form.querySelector(".admin-user-status");
    const saveButton = form.querySelector(".admin-user-save-btn");

    const submitUpdate = async () => {
        if (!(roleSelect instanceof HTMLSelectElement)) {
            return;
        }
        if (saveButton instanceof HTMLButtonElement) {
            saveButton.disabled = true;
        }
        try {
            await persistUserForm(form);
            moveRowToTargetTable(form, roleSelect.value);
            showUsersNotice("User details updated.");
        } catch {
            showUsersNotice("Update failed. Please try again.");
        } finally {
            if (saveButton instanceof HTMLButtonElement) {
                saveButton.disabled = false;
            }
        }
    };

    form.addEventListener("submit", (event) => {
        event.preventDefault();
        submitUpdate();
    });

    if (roleSelect) {
        roleSelect.addEventListener("change", submitUpdate);
    }
    if (statusSelect) {
        statusSelect.addEventListener("change", submitUpdate);
    }
});

function normalizeFieldValue(value) {
    return String(value || "").trim().replace(/\s+/g, " ");
}

function getRowFieldSnapshot(formId) {
    const read = (selector) => {
        const element = document.querySelector(selector);
        if (!(element instanceof HTMLInputElement) && !(element instanceof HTMLSelectElement)) {
            return "";
        }
        return normalizeFieldValue(element.value);
    };

    return {
        name: read(`[form="${formId}"][name="user_name"]`),
        email: read(`[form="${formId}"][name="user_email"]`),
        role: read(`[form="${formId}"][name="user_role"]`),
        status: read(`[form="${formId}"][name="user_status"]`)
    };
}

const noChangesModalEl = document.getElementById("userNoChangesModal");
const noChangesMessageEl = document.getElementById("userNoChangesMessage");
const updateForms = document.querySelectorAll('form[id^="adminUpdateForm_"], form[id^="standardUpdateForm_"]');

updateForms.forEach((form) => {
    if (!(form instanceof HTMLFormElement) || !form.id) {
        return;
    }

    const initialSnapshot = getRowFieldSnapshot(form.id);
    form.addEventListener("submit", (event) => {
        const currentSnapshot = getRowFieldSnapshot(form.id);
        const hasChanges = currentSnapshot.name !== initialSnapshot.name
            || currentSnapshot.email !== initialSnapshot.email
            || currentSnapshot.role !== initialSnapshot.role
            || currentSnapshot.status !== initialSnapshot.status;

        if (hasChanges) {
            return;
        }

        event.preventDefault();
        if (noChangesMessageEl) {
            noChangesMessageEl.textContent = "No changes were detected for Name, Email, Role, or Status.";
        }
        if (noChangesModalEl && window.bootstrap && typeof window.bootstrap.Modal === "function") {
            const modal = window.bootstrap.Modal.getOrCreateInstance(noChangesModalEl);
            modal.show();
            return;
        }
        window.alert("No changes applicable.");
    });
});

const adminCreateUserForm = document.getElementById("adminCreateUserForm");
const adminCreateUserPassword = document.getElementById("userPassword");
const adminCreatePasswordFeedback = document.getElementById("adminCreatePasswordFeedback");

if (adminCreateUserForm instanceof HTMLFormElement) {
    adminCreateUserForm.addEventListener("submit", (event) => {
        if (adminCreateUserPassword instanceof HTMLInputElement) {
            const value = adminCreateUserPassword.value || "";
            if (!value) {
                adminCreateUserPassword.setCustomValidity("Password is required.");
                if (adminCreatePasswordFeedback) {
                    adminCreatePasswordFeedback.textContent = "Password is required.";
                }
            } else if (value.length < 8) {
                adminCreateUserPassword.setCustomValidity("Password must be at least 8 characters.");
                if (adminCreatePasswordFeedback) {
                    adminCreatePasswordFeedback.textContent = "Password must be at least 8 characters.";
                }
            } else {
                adminCreateUserPassword.setCustomValidity("");
                if (adminCreatePasswordFeedback) {
                    adminCreatePasswordFeedback.textContent = "Password is required (minimum 8 characters).";
                }
            }
        }

        if (!adminCreateUserForm.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        adminCreateUserForm.classList.add("was-validated");
    });
}

if (adminCreateUserPassword instanceof HTMLInputElement) {
    adminCreateUserPassword.addEventListener("input", () => {
        const value = adminCreateUserPassword.value || "";
        if (!value) {
            adminCreateUserPassword.setCustomValidity("Password is required.");
            adminCreateUserPassword.classList.remove("is-valid");
            adminCreateUserPassword.classList.add("is-invalid");
            if (adminCreatePasswordFeedback) {
                adminCreatePasswordFeedback.textContent = "Password is required.";
            }
            return;
        }

        if (value.length < 8) {
            adminCreateUserPassword.setCustomValidity("Password must be at least 8 characters.");
            adminCreateUserPassword.classList.remove("is-valid");
            adminCreateUserPassword.classList.add("is-invalid");
            if (adminCreatePasswordFeedback) {
                adminCreatePasswordFeedback.textContent = "Password must be at least 8 characters.";
            }
            return;
        }

        adminCreateUserPassword.setCustomValidity("");
        adminCreateUserPassword.classList.remove("is-invalid");
        adminCreateUserPassword.classList.add("is-valid");
        if (adminCreatePasswordFeedback) {
            adminCreatePasswordFeedback.textContent = "Password is required (minimum 8 characters).";
        }
    });
}
