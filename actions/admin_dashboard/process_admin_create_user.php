<?php
declare(strict_types=1);
require_once "../../inc/auth.php";
require_once "../../inc/database.php";
requireAdmin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../admin_dashboard_users.php");
    exit();
}
requireCsrfToken("../../admin_dashboard_users.php");

$name = trim((string) ($_POST["user_name"] ?? ""));
$email = trim((string) ($_POST["user_email"] ?? ""));
$password = (string) ($_POST["user_password"] ?? "");
$confirmPassword = (string) ($_POST["user_confirm_password"] ?? "");
$role = $_POST["user_role"] ?? "user";
$status = $_POST["user_status"] ?? "active";

$isStrongPassword = strlen($password) >= 8
    && preg_match('/[A-Z]/', $password)
    && preg_match('/[a-z]/', $password)
    && preg_match('/[0-9]/', $password)
    && preg_match('/[^a-zA-Z0-9]/', $password);

if (
    $name === ""
    || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || !$isStrongPassword
    || $confirmPassword === ""
    || !hash_equals($password, $confirmPassword)
) {
    header("Location: ../../admin_dashboard_users.php?user_create=invalid");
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
    header("Location: ../../admin_dashboard_users.php?user_create=error");
    exit();
}

$checkStmt = $conn->prepare("SELECT id FROM Users WHERE email = ?");
$checkStmt->bind_param("s", $email);
$checkStmt->execute();
$result = $checkStmt->get_result();
if ($result->num_rows > 0) {
    $checkStmt->close();
    $conn->close();
    header("Location: ../../admin_dashboard_users.php?user_create=exists");
    exit();
}
$checkStmt->close();

$hashed = password_hash($password, PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT INTO Users (name, email, password, role, status) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssss", $name, $email, $hashed, $role, $status);

if ($stmt->execute()) {
    $stmt->close();
    $conn->close();
    header("Location: ../../admin_dashboard_users.php?user_create=success");
    exit();
}

$stmt->close();
$conn->close();
header("Location: ../../admin_dashboard_users.php?user_create=error");
exit();
?>
