<?php
declare(strict_types=1);
require_once "inc/auth.php";
require_once "inc/database.php";
requireAdmin();

$allUsers = getAllUsersWithBookings();

$adminUsers = [];
$standardUsers = [];
foreach ($allUsers as $user) {
    if ($user['role'] === 'admin') {
        $adminUsers[] = $user;
    } else {
        $standardUsers[] = $user;
    }
}

$feedbackModalType = "";
$feedbackModalTitle = "";
$feedbackModalMessage = "";

if (isset($_GET['user_create'])) {
    $status = (string) $_GET['user_create'];
    if ($status === 'exists') {
        $feedbackModalType = "error";
        $feedbackModalTitle = "Add User Failed";
        $feedbackModalMessage = "This email is already registered. Please use a different email address.";
    } elseif ($status === 'invalid') {
        $feedbackModalType = "error";
        $feedbackModalTitle = "Invalid Input";
        $feedbackModalMessage = "Please complete all required fields and ensure password rules are met.";
    } elseif ($status === 'error') {
        $feedbackModalType = "error";
        $feedbackModalTitle = "Add User Failed";
        $feedbackModalMessage = "We encountered a problem while creating the user. Please try again.";
    } elseif ($status === 'success') {
        $feedbackModalType = "success";
        $feedbackModalTitle = "User Added";
        $feedbackModalMessage = "New user account has been created successfully.";
    }
}

if (isset($_GET['user_update']) && $feedbackModalType === "") {
    $status = (string) $_GET['user_update'];
    if ($status === 'exists') {
        $feedbackModalType = "error";
        $feedbackModalTitle = "Update Failed";
        $feedbackModalMessage = "This email is already used by another account.";
    } elseif ($status === 'invalid') {
        $feedbackModalType = "error";
        $feedbackModalTitle = "Invalid Input";
        $feedbackModalMessage = "Please check the edited fields and try again.";
    } elseif ($status === 'error') {
        $feedbackModalType = "error";
        $feedbackModalTitle = "Update Failed";
        $feedbackModalMessage = "Unable to update the user at the moment.";
    } elseif ($status === 'success') {
        $feedbackModalType = "success";
        $feedbackModalTitle = "User Updated";
        $feedbackModalMessage = "User details have been updated successfully.";
    }
}

if (isset($_GET['error']) && (string) $_GET['error'] === 'csrf' && $feedbackModalType === "") {
    $feedbackModalType = "error";
    $feedbackModalTitle = "Security Check Failed";
    $feedbackModalMessage = "Your session token is invalid or expired. Please refresh and try again.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Users | InclusiveSpace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body class="bg-light">
<?php include "inc/nav.inc.php"; ?>

<nav aria-label="Skip navigation">
    <a href="#mainContent" class="visually-hidden-focusable">Skip to main content</a>
</nav>

<main id="mainContent" class="container py-4 py-md-5">
    <header class="mb-4">
        <h1 class="h2 mb-1">Admin - Users</h1>
        <p class="text-muted mb-0">Create, edit and manage user accounts safely.</p>
    </header>

    <?php if (isset($_GET['user_action'])): ?>
        <?php if ($_GET['user_action'] === 'deleted'): ?>
            <div class="alert alert-success shadow-sm">User permanently deleted from the database.</div>
        <?php elseif ($_GET['user_action'] === 'suspended'): ?>
            <div class="alert alert-warning shadow-sm">User has been suspended to preserve booking and financial records.</div>
        <?php elseif ($_GET['user_action'] === 'has_history'): ?>
            <div class="alert alert-danger shadow-sm">Error: Cannot hard delete a user with existing booking history.</div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h5">Add User</h2>
            <form id="adminCreateUserForm" class="row g-3" action="actions/admin_dashboard/process_admin_create_user.php" method="post" novalidate>
                <?php echo csrfInput(); ?>
                <div class="col-md-3">
                    <label class="form-label" for="userName">Full Name</label>
                    <input id="userName" class="form-control" name="user_name" type="text" required>
                    <div class="invalid-feedback">Please enter a full name.</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="userEmail">Email</label>
                    <input id="userEmail" class="form-control" name="user_email" type="email" required>
                    <div class="invalid-feedback">Please enter a valid email address.</div>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="userPassword">Password</label>
                    <div class="input-group">
                        <input id="userPassword" class="form-control" name="user_password" type="password" minlength="8" maxlength="45" required>
                        <button class="btn btn-outline-secondary" type="button" id="toggleAdminUserPassword" aria-label="Toggle password visibility">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                                <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8zM1.173 8a13.133 13.133 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.133 13.133 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5c-2.12 0-3.879-1.168-5.168-2.457A13.134 13.134 0 0 1 1.172 8z"/>
                                <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zM4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0z"/>
                            </svg>
                        </button>
                    </div>
                    <div class="progress mt-2" style="height: 5px;">
                        <div id="admin-user-password-strength-bar" class="progress-bar" role="progressbar" aria-label="Password strength" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" style="width: 0%; transition: width 0.3s ease, background-color 0.3s ease;"></div>
                    </div>
                    <div id="admin-user-password-strength-text" class="form-text small mt-1 mb-0">Must be 8 to 45 characters long.</div>
                    <div class="invalid-feedback" id="adminCreatePasswordFeedback">Password is required (minimum 8 characters).</div>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="userConfirmPassword">Confirm Password</label>
                    <div class="input-group">
                        <input id="userConfirmPassword" class="form-control" name="user_confirm_password" type="password" minlength="8" maxlength="45" required>
                        <button class="btn btn-outline-secondary" type="button" id="toggleAdminUserConfirmPassword" aria-label="Toggle confirm password visibility">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                                <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8zM1.173 8a13.133 13.133 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.133 13.133 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5c-2.12 0-3.879-1.168-5.168-2.457A13.134 13.134 0 0 1 1.172 8z"/>
                                <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zM4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0z"/>
                            </svg>
                        </button>
                    </div>
                    <div class="invalid-feedback" id="adminCreateConfirmPasswordFeedback">Please confirm the password.</div>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="userRole">Role</label>
                    <select id="userRole" class="form-select" name="user_role" required>
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>
                    <div class="invalid-feedback">Please choose a role.</div>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="userStatus">Status</label>
                    <select id="userStatus" class="form-select" name="user_status" required>
                        <option value="active">Active</option>
                        <option value="suspended">Suspended</option>
                    </select>
                    <div class="invalid-feedback">Please choose a status.</div>
                </div>
                <div class="col-12 d-grid d-md-flex justify-content-md-end">
                    <button type="submit" class="btn btn-dark">Add User</button>
                </div>
            </form>
        </div>
    </div>

    <div class="alert alert-success d-none" id="adminUsersNotice" role="status" aria-live="polite"></div>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h5">Admin Users</h2>
            <div class="table-responsive">
                <table class="table align-middle sortable-users-table" data-table-name="admin">
                    <thead><tr><th data-sort="string">Name</th><th data-sort="string">Email</th><th data-sort="string">Role</th><th data-sort="string">Status</th><th>Actions</th></tr></thead>
                    <tbody id="adminUsersBody">
                    <?php foreach ($adminUsers as $user): ?>
                        
                        <form id="adminUpdateForm_<?php echo $user['id']; ?>" action="actions/admin_dashboard/process_admin_update_user.php" method="post" class="d-none">
                            <input type="hidden" name="user_id" value="<?php echo (int) $user['id']; ?>">
                            <?php echo csrfInput(); ?>
                        </form>
                        
                        <tr>
                            <td><input class="form-control form-control-sm" name="user_name" value="<?php echo htmlspecialchars($user['name']); ?>" aria-label="Edit full name" required form="adminUpdateForm_<?php echo $user['id']; ?>"></td>
                            
                            <td><input class="form-control form-control-sm" name="user_email" type="email" value="<?php echo htmlspecialchars($user['email']); ?>" aria-label="Edit email" required form="adminUpdateForm_<?php echo $user['id']; ?>"></td>
                            
                            <td>
                                <select class="form-select form-select-sm" name="user_role" aria-label="Edit role" form="adminUpdateForm_<?php echo $user['id']; ?>">
                                    <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                                    <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                </select>
                            </td>
                            
                            <td>
                                <select class="form-select form-select-sm" name="user_status" aria-label="Edit status" form="adminUpdateForm_<?php echo $user['id']; ?>">
                                    <option value="active" <?php echo ($user['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="suspended" <?php echo ($user['status'] ?? 'active') === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                                </select>
                            </td>
                            
                            <td class="d-flex gap-2">
                                <button type="submit" class="btn btn-sm btn-outline-primary" form="adminUpdateForm_<?php echo $user['id']; ?>">Save</button>
                                
                                <button type="button" class="btn btn-sm btn-outline-danger user-smart-delete-btn" 
                                        data-user-id="<?php echo (int) $user['id']; ?>" 
                                        data-user-name="<?php echo htmlspecialchars($user['name']); ?>"
                                        data-user-status="<?php echo htmlspecialchars((string) ($user['status'] ?? 'active')); ?>"
                                        data-history-count="<?php echo (int) ($user['history_count'] ?? 0); ?>">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h2 class="h5">Standard Users</h2>
            <div class="table-responsive">
                <table class="table align-middle sortable-users-table" data-table-name="regular">
                    <thead><tr><th data-sort="string">Name</th><th data-sort="string">Email</th><th data-sort="string">Role</th><th data-sort="string">Status</th><th>Actions</th></tr></thead>
                    <tbody id="regularUsersBody">
                    <?php foreach ($standardUsers as $user): ?>
                        
                        <form id="standardUpdateForm_<?php echo $user['id']; ?>" action="actions/admin_dashboard/process_admin_update_user.php" method="post" class="d-none">
                            <input type="hidden" name="user_id" value="<?php echo (int) $user['id']; ?>">
                            <?php echo csrfInput(); ?>
                        </form>
                        
                        <tr>
                            <td><input class="form-control form-control-sm" name="user_name" value="<?php echo htmlspecialchars($user['name']); ?>" aria-label="Edit full name" required form="standardUpdateForm_<?php echo $user['id']; ?>"></td>
                            
                            <td><input class="form-control form-control-sm" name="user_email" type="email" value="<?php echo htmlspecialchars($user['email']); ?>" aria-label="Edit email" required form="standardUpdateForm_<?php echo $user['id']; ?>"></td>
                            
                            <td>
                                <select class="form-select form-select-sm" name="user_role" aria-label="Edit role" form="standardUpdateForm_<?php echo $user['id']; ?>">
                                    <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                                    <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                </select>
                            </td>
                            
                            <td>
                                <select class="form-select form-select-sm" name="user_status" aria-label="Edit status" form="standardUpdateForm_<?php echo $user['id']; ?>">
                                    <option value="active" <?php echo ($user['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="suspended" <?php echo ($user['status'] ?? 'active') === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                                </select>
                            </td>
                            
                            <td class="d-flex gap-2">
                                <button type="submit" class="btn btn-sm btn-outline-primary" form="standardUpdateForm_<?php echo $user['id']; ?>">Save</button>
                                
                                <button type="button" class="btn btn-sm btn-outline-danger user-smart-delete-btn" 
                                        data-user-id="<?php echo (int) $user['id']; ?>" 
                                        data-user-name="<?php echo htmlspecialchars($user['name']); ?>"
                                        data-user-status="<?php echo htmlspecialchars((string) ($user['status'] ?? 'active')); ?>"
                                        data-history-count="<?php echo (int) ($user['history_count'] ?? 0); ?>">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<div class="modal fade" id="smartDeleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" id="modalContentBlock">
            <div class="modal-header" id="modalHeader">
                <h5 class="modal-title" id="modalTitle">Manage User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="deleteUserForm" action="actions/admin_dashboard/process_admin_delete_user.php" method="post">
                <div class="modal-body">
                    <?php echo csrfInput(); ?>
                    <p class="mb-0" id="deleteUserMessage"></p>
                    
                    <div class="form-check mt-4 p-3 bg-danger-subtle border border-danger rounded" id="hardDeleteWarning" style="display: none;">
                        <input class="form-check-input ms-1" type="checkbox" id="confirmHardDelete">
                        <label class="form-check-label fw-bold text-danger ms-2" for="confirmHardDelete">
                            I confirm I want to permanently delete this user and all their data.
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="user_id" id="deleteUserId" value="">
                    <input type="hidden" name="action_type" id="deleteActionType" value="">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn" id="modalSubmitBtn">Confirm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="userNoChangesModal" tabindex="-1" aria-hidden="true" aria-labelledby="userNoChangesTitle">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="userNoChangesTitle">No Changes Applicable</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0" id="userNoChangesMessage">No changes were detected for Name, Email, Role, or Status.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">OK</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="adminUserFeedbackModal" tabindex="-1" aria-hidden="true" aria-labelledby="adminUserFeedbackTitle"
     data-feedback-type="<?php echo htmlspecialchars($feedbackModalType); ?>">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" id="adminUserFeedbackContent">
            <div class="modal-header" id="adminUserFeedbackHeader">
                <h5 class="modal-title" id="adminUserFeedbackTitle"><?php echo htmlspecialchars($feedbackModalTitle ?: 'Notice'); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0" id="adminUserFeedbackMessage"><?php echo htmlspecialchars($feedbackModalMessage); ?></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">OK</button>
            </div>
        </div>
    </div>
</div>

<?php include "inc/footer.inc.php"; ?>
<script src="assets/js/admin-users.js" defer></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const deleteButtons = document.querySelectorAll('.user-smart-delete-btn');
    
    // We manually initialize the modal safely so external scripts can't double-trigger it
    const modalElement = document.getElementById('smartDeleteModal');
    const bsModal = new bootstrap.Modal(modalElement);
    
    const modalTitle = document.getElementById('modalTitle');
    const deleteUserMessage = document.getElementById('deleteUserMessage');
    const deleteUserId = document.getElementById('deleteUserId');
    const deleteActionType = document.getElementById('deleteActionType');
    const modalSubmitBtn = document.getElementById('modalSubmitBtn');
    const modalHeader = document.getElementById('modalHeader');
    const modalContentBlock = document.getElementById('modalContentBlock');
    const hardDeleteWarning = document.getElementById('hardDeleteWarning');
    const confirmHardDelete = document.getElementById('confirmHardDelete');
    const noChangesModalElement = document.getElementById('userNoChangesModal');
    const noChangesMessage = document.getElementById('userNoChangesMessage');
    const noChangesModal = (noChangesModalElement && window.bootstrap && typeof window.bootstrap.Modal === 'function')
        ? bootstrap.Modal.getOrCreateInstance(noChangesModalElement)
        : null;

    const buildDeleteMessage = (userName, historyCount, isHardDelete) => {
        deleteUserMessage.textContent = '';
        const strongName = document.createElement('strong');
        strongName.textContent = userName;
        deleteUserMessage.appendChild(strongName);

        if (isHardDelete) {
            deleteUserMessage.appendChild(document.createTextNode(' has no booking history.'));
            deleteUserMessage.appendChild(document.createElement('br'));
            deleteUserMessage.appendChild(document.createElement('br'));
            deleteUserMessage.appendChild(document.createTextNode('Are you sure you want to permanently delete this account? This action cannot be undone.'));
            return;
        }

        deleteUserMessage.appendChild(document.createTextNode(' has '));
        const strongCount = document.createElement('strong');
        strongCount.textContent = String(historyCount);
        deleteUserMessage.appendChild(strongCount);
        deleteUserMessage.appendChild(document.createTextNode(' past booking(s) or transaction(s).'));
        deleteUserMessage.appendChild(document.createElement('br'));
        deleteUserMessage.appendChild(document.createElement('br'));
        deleteUserMessage.appendChild(document.createTextNode('To preserve financial records, this user cannot be permanently deleted. They will be '));
        const strongSuspend = document.createElement('strong');
        strongSuspend.textContent = 'Suspended';
        deleteUserMessage.appendChild(strongSuspend);
        deleteUserMessage.appendChild(document.createTextNode(' instead, which will lock them out of their account.'));
    };

    deleteButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const userId = this.getAttribute('data-user-id');
            const userName = this.getAttribute('data-user-name');
            const historyCount = parseInt(this.getAttribute('data-history-count') || 0, 10);
            const userStatus = (this.getAttribute('data-user-status') || 'active').toLowerCase();
            
            deleteUserId.value = userId;

            if (historyCount > 0 && userStatus === 'suspended') {
                if (noChangesMessage) {
                    noChangesMessage.textContent = `${userName} is already suspended. No changes applicable.`;
                }
                if (noChangesModal) {
                    noChangesModal.show();
                } else {
                    window.alert(`${userName} is already suspended. No changes applicable.`);
                }
                return;
            }

            if (historyCount > 0) {
                modalTitle.textContent = "Suspend User";
                modalHeader.className = "modal-header bg-warning text-dark";
                modalContentBlock.className = "modal-content border-warning";
                
                buildDeleteMessage(userName, historyCount, false);
                
                deleteActionType.value = "suspend";
                modalSubmitBtn.className = "btn btn-warning fw-bold";
                modalSubmitBtn.textContent = "Suspend User";
                modalSubmitBtn.disabled = false; 
                
                hardDeleteWarning.style.display = "none";
                confirmHardDelete.required = false;

            } else {
                modalTitle.textContent = "Permanently Delete User";
                modalHeader.className = "modal-header bg-danger text-white";
                modalContentBlock.className = "modal-content border-danger";
                
                buildDeleteMessage(userName, historyCount, true);
                
                deleteActionType.value = "hard_delete";
                modalSubmitBtn.className = "btn btn-danger fw-bold";
                modalSubmitBtn.textContent = "Permanently Delete";
                modalSubmitBtn.disabled = true; 
                
                hardDeleteWarning.style.display = "block";
                confirmHardDelete.checked = false;
                confirmHardDelete.required = true;
            }
            
            bsModal.show();
        });
    });

    if(confirmHardDelete) {
        confirmHardDelete.addEventListener('change', function() {
            modalSubmitBtn.disabled = !this.checked;
        });
    }

    const feedbackModalElement = document.getElementById('adminUserFeedbackModal');
    if (feedbackModalElement) {
        const feedbackType = feedbackModalElement.getAttribute('data-feedback-type') || '';
        if (feedbackType) {
            const feedbackHeader = document.getElementById('adminUserFeedbackHeader');
            const feedbackContent = document.getElementById('adminUserFeedbackContent');
            if (feedbackType === 'success') {
                if (feedbackHeader) feedbackHeader.className = 'modal-header bg-success text-white';
                if (feedbackContent) feedbackContent.classList.add('border-success');
            } else {
                if (feedbackHeader) feedbackHeader.className = 'modal-header bg-danger text-white';
                if (feedbackContent) feedbackContent.classList.add('border-danger');
            }
            const feedbackModal = new bootstrap.Modal(feedbackModalElement);
            feedbackModal.show();
        }
    }
});
</script>
</body>
</html>
