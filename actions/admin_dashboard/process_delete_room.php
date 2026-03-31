<?php
declare(strict_types=1);
require_once "../../inc/auth.php";
require_once "../../inc/database.php";
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
requireAdmin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../admin_dashboard_rooms.php");
    exit();
}

$roomId = filter_input(INPUT_POST, "room_id", FILTER_VALIDATE_INT);
if (!$roomId) {
    header("Location: ../../admin_dashboard_rooms.php?delete=invalid");
    exit();
}

$conn = dbConnect();
if (!$conn) {
    header("Location: ../../admin_dashboard_rooms.php?delete=error");
    exit();
}

$stmt = $conn->prepare("UPDATE Rooms SET status = 'offline' WHERE id = ?");
$stmt->bind_param("i", $roomId);

if ($stmt->execute()) {
    $stmt->close();
    $conn->close();
    header("Location: ../../admin_dashboard_rooms.php?delete=success");
    exit();
}

$stmt->close();
$conn->close();
header("Location: ../../admin_dashboard_rooms.php?delete=error");
exit();
?>
