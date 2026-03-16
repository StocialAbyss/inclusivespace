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
if (!$userId) {
    header("Location: ../../admin_dashboard_users.php?user_delete=invalid");
    exit();
}

$conn = dbConnect();
if (!$conn) {
    header("Location: ../../admin_dashboard_users.php?user_delete=error");
    exit();
}

$stmt = $conn->prepare("DELETE FROM Users WHERE id = ?");
$stmt->bind_param("i", $userId);

if ($stmt->execute()) {
    $stmt->close();
    $conn->close();
    header("Location: ../../admin_dashboard_users.php?user_delete=success");
    exit();
}

$stmt->close();
$conn->close();
header("Location: ../../admin_dashboard_users.php?user_delete=error");
exit();
?>
