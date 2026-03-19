<?php
declare(strict_types=1);
require_once "../../inc/auth.php";
require_once "../../inc/database.php";
requireAdmin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../admin_dashboard_users.php");
    exit();
}

$userId = filter_input(INPUT_POST, "user_id", FILTER_VALIDATE_INT);
$name = trim((string) ($_POST["user_name"] ?? ""));
$email = trim((string) ($_POST["user_email"] ?? ""));
$role = $_POST["user_role"] ?? "user";
$status = $_POST["user_status"] ?? "active";

if (!$userId || $name === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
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
    header("Location: ../../admin_dashboard_users.php?user_update=exists");
    exit();
}
$checkStmt->close();

$stmt = $conn->prepare("UPDATE Users SET name = ?, email = ?, role = ?, status = ? WHERE id = ?");
$stmt->bind_param("ssssi", $name, $email, $role, $status, $userId);

if ($stmt->execute()) {
    $stmt->close();
    $conn->close();
    header("Location: ../../admin_dashboard_users.php?user_update=success");
    exit();
}

$stmt->close();
$conn->close();
header("Location: ../../admin_dashboard_users.php?user_update=error");
exit();
?>
