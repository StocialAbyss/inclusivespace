<?php
declare(strict_types=1);
require_once "inc/auth.php";
require_once "inc/database.php";
requireAdmin();
$users = getAllUsers();
$adminUsers = array_values(array_filter($users, static fn($u) => ($u["role"] ?? "user") === "admin"));
$regularUsers = array_values(array_filter($users, static fn($u) => ($u["role"] ?? "user") !== "admin"));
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
<main class="container py-4 py-md-5">
    <header class="mb-4">
        <h1 class="h2 mb-1">Admin - Users</h1>
        <p class="text-muted mb-0">Create, edit and remove user accounts.</p>
    </header>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h5">Add User</h2>
            <form class="row g-3" action="actions/admin_dashboard/process_admin_create_user.php" method="post" novalidate>
                <div class="col-md-3">
                    <label class="form-label" for="userName">Full Name</label>
                    <input id="userName" class="form-control" name="user_name" type="text" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="userEmail">Email</label>
                    <input id="userEmail" class="form-control" name="user_email" type="email" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="userPassword">Password</label>
                    <input id="userPassword" class="form-control" name="user_password" type="password" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="userRole">Role</label>
                    <select id="userRole" class="form-select" name="user_role">
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="userStatus">Status</label>
                    <select id="userStatus" class="form-select" name="user_status">
                        <option value="active">Active</option>
                        <option value="suspended">Suspended</option>
                    </select>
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
                        <tr>
                            <form action="actions/admin_dashboard/process_admin_update_user.php" method="post" class="d-contents admin-user-update-form" data-user-row data-user-id="<?php echo (int) $user['id']; ?>">
                                <input type="hidden" name="user_id" value="<?php echo (int) $user['id']; ?>">
                                <td><input class="form-control form-control-sm" name="user_name" value="<?php echo htmlspecialchars($user['name']); ?>" aria-label="Edit full name for <?php echo htmlspecialchars($user['email']); ?>" required></td>
                                <td><input class="form-control form-control-sm" name="user_email" type="email" value="<?php echo htmlspecialchars($user['email']); ?>" aria-label="Edit email for <?php echo htmlspecialchars($user['name']); ?>" required></td>
                                <td>
                                    <select class="form-select form-select-sm admin-user-role" name="user_role" aria-label="Edit role for <?php echo htmlspecialchars($user['name']); ?>">
                                        <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                                        <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    </select>
                                </td>
                                <td>
                                    <select class="form-select form-select-sm admin-user-status" name="user_status" aria-label="Edit account status for <?php echo htmlspecialchars($user['name']); ?>">
                                        <option value="active" <?php echo ($user['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="suspended" <?php echo ($user['status'] ?? 'active') === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                                    </select>
                                </td>
                                <td class="d-flex gap-2">
                                    <button type="submit" class="btn btn-sm btn-outline-primary admin-user-save-btn">Save</button>
                                    <button type="button" class="btn btn-sm btn-outline-danger user-delete-btn" data-user-id="<?php echo (int) $user['id']; ?>" data-user-name="<?php echo htmlspecialchars($user['name']); ?>">Delete</button>
                                </td>
                            </form>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h2 class="h5">Regular Users</h2>
            <div class="table-responsive">
                <table class="table align-middle sortable-users-table" data-table-name="regular">
                    <thead><tr><th data-sort="string">Name</th><th data-sort="string">Email</th><th data-sort="string">Role</th><th data-sort="string">Status</th><th>Actions</th></tr></thead>
                    <tbody id="regularUsersBody">
                    <?php foreach ($regularUsers as $user): ?>
                        <tr>
                            <form action="actions/admin_dashboard/process_admin_update_user.php" method="post" class="d-contents admin-user-update-form" data-user-row data-user-id="<?php echo (int) $user['id']; ?>">
                                <input type="hidden" name="user_id" value="<?php echo (int) $user['id']; ?>">
                                <td><input class="form-control form-control-sm" name="user_name" value="<?php echo htmlspecialchars($user['name']); ?>" aria-label="Edit full name for <?php echo htmlspecialchars($user['email']); ?>" required></td>
                                <td><input class="form-control form-control-sm" name="user_email" type="email" value="<?php echo htmlspecialchars($user['email']); ?>" aria-label="Edit email for <?php echo htmlspecialchars($user['name']); ?>" required></td>
                                <td>
                                    <select class="form-select form-select-sm admin-user-role" name="user_role" aria-label="Edit role for <?php echo htmlspecialchars($user['name']); ?>">
                                        <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                                        <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    </select>
                                </td>
                                <td>
                                    <select class="form-select form-select-sm admin-user-status" name="user_status" aria-label="Edit account status for <?php echo htmlspecialchars($user['name']); ?>">
                                        <option value="active" <?php echo ($user['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="suspended" <?php echo ($user['status'] ?? 'active') === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                                    </select>
                                </td>
                                <td class="d-flex gap-2">
                                    <button type="submit" class="btn btn-sm btn-outline-primary admin-user-save-btn">Save</button>
                                    <button type="button" class="btn btn-sm btn-outline-danger user-delete-btn" data-user-id="<?php echo (int) $user['id']; ?>" data-user-name="<?php echo htmlspecialchars($user['name']); ?>">Delete</button>
                                </td>
                            </form>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="deleteUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Confirm User Deletion</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body"><p class="mb-0" id="deleteUserMessage">Are you sure you want to delete this user?</p></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <form id="deleteUserForm" action="actions/admin_dashboard/process_admin_delete_user.php" method="post">
                    <input type="hidden" name="user_id" id="deleteUserId" value="">
                    <button type="submit" class="btn btn-danger">Delete User</button>
                </form>
            </div>
        </div></div>
    </div>
</main>
<?php include "inc/footer.inc.php"; ?>
<script src="assets/js/admin-users.js?v=3" defer></script>
</body>
</html>
