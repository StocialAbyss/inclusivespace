<?php
declare(strict_types=1);
require_once "../../inc/auth.php";
require_once "../../inc/database.php";
requireAdmin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../admin_dashboard_rooms.php");
    exit();
}

$roomIds = $_POST["room_ids"] ?? [];
if (!is_array($roomIds) || count($roomIds) === 0) {
    header("Location: ../../admin_dashboard_rooms.php?bulk=empty");
    exit();
}

$roomIds = array_values(array_filter(array_map("intval", $roomIds)));
if (count($roomIds) === 0) {
    header("Location: ../../admin_dashboard_rooms.php?bulk=invalid");
    exit();
}

$conn = dbConnect();
if (!$conn) {
    header("Location: ../../admin_dashboard_rooms.php?bulk=error");
    exit();
}

$placeholders = implode(",", array_fill(0, count($roomIds), "?"));
$types = str_repeat("i", count($roomIds));
$stmt = $conn->prepare("UPDATE Rooms SET status = 'offline' WHERE status <> 'offline' AND id IN ($placeholders)");
$stmt->bind_param($types, ...$roomIds);

if ($stmt->execute()) {
    $updatedCount = $stmt->affected_rows;
    $stmt->close();
    $conn->close();
    header("Location: ../../admin_dashboard_rooms.php?bulk=" . ($updatedCount > 0 ? "success" : "invalid"));
    exit();
}

$stmt->close();
$conn->close();
header("Location: ../../admin_dashboard_rooms.php?bulk=error");
exit();
?>
