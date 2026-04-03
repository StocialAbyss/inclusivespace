<?php
declare(strict_types=1);
require_once "../../inc/auth.php";
require_once "../../inc/database.php";
requireAdmin();

function isAjaxRequest(): bool {
    $requestedWith = $_SERVER["HTTP_X_REQUESTED_WITH"] ?? "";
    return strtolower((string) $requestedWith) === "xmlhttprequest";
}

function ajaxResponse(bool $ok, string $message, int $status = 200): void {
    http_response_code($status);
    header("Content-Type: application/json");
    echo json_encode([
        "ok" => $ok,
        "message" => $message
    ]);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    if (isAjaxRequest()) {
        ajaxResponse(false, "Method not allowed", 405);
    }
    header("Location: ../../admin_dashboard_users.php");
    exit();
}

$csrfToken = $_POST["csrf_token"] ?? "";
if (!validateCsrfToken(is_string($csrfToken) ? $csrfToken : null)) {
    if (isAjaxRequest()) {
        ajaxResponse(false, "Invalid CSRF token", 403);
    }
    header("Location: ../../admin_dashboard_users.php?error=csrf");
    exit();
}

$userId = filter_input(INPUT_POST, "user_id", FILTER_VALIDATE_INT);
$name = trim((string) ($_POST["user_name"] ?? ""));
$email = trim((string) ($_POST["user_email"] ?? ""));
$role = $_POST["user_role"] ?? "user";
$status = $_POST["user_status"] ?? "active";

if (!$userId || $name === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    if (isAjaxRequest()) {
        ajaxResponse(false, "Invalid input", 422);
    }
    header("Location: ../../admin_dashboard_users.php?user_update=invalid");
    exit();
}

if (!in_array($role, ["user", "admin"], true)) {
    $role = "user";
}
if (!in_array($status, ["active", "suspended"], true)) {
    $status = "active";
}

$conn = dbConnect();
if (!$conn) {
    if (isAjaxRequest()) {
        ajaxResponse(false, "Database connection failed", 500);
    }
    header("Location: ../../admin_dashboard_users.php?user_update=error");
    exit();
}

$checkStmt = $conn->prepare("SELECT id FROM Users WHERE email = ? AND id != ?");
$checkStmt->bind_param("si", $email, $userId);
$checkStmt->execute();
$result = $checkStmt->get_result();
if ($result->num_rows > 0) {
    $checkStmt->close();
    $conn->close();
    if (isAjaxRequest()) {
        ajaxResponse(false, "Email already exists", 409);
    }
    header("Location: ../../admin_dashboard_users.php?user_update=exists");
    exit();
}
$checkStmt->close();

$stmt = $conn->prepare("UPDATE Users SET name = ?, email = ?, role = ?, status = ? WHERE id = ?");
$stmt->bind_param("ssssi", $name, $email, $role, $status, $userId);

if ($stmt->execute()) {
    $stmt->close();
    $conn->close();
    if (isAjaxRequest()) {
        ajaxResponse(true, "User updated");
    }
    header("Location: ../../admin_dashboard_users.php?user_update=success");
    exit();
}

$stmt->close();
$conn->close();
if (isAjaxRequest()) {
    ajaxResponse(false, "Update failed", 500);
}
header("Location: ../../admin_dashboard_users.php?user_update=error");
exit();
?>
