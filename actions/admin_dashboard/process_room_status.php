<?php
declare(strict_types=1);

require_once "../../inc/auth.php";
require_once "../../inc/database.php";
requireAdmin();

$isAjax = strtolower((string) ($_SERVER["HTTP_X_REQUESTED_WITH"] ?? "")) === "xmlhttprequest";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    if ($isAjax) {
        header("Content-Type: application/json");
        echo json_encode(["success" => false, "message" => "Invalid request method."]);
        exit();
    }
    header("Location: ../../admin_dashboard_rooms.php");
    exit();
}

$roomId = filter_input(INPUT_POST, "room_id", FILTER_VALIDATE_INT);
$action = (string) ($_POST["action"] ?? "");

if (!$roomId || !in_array($action, ["maintenance", "available", "unlisted"], true)) {
    if ($isAjax) {
        header("Content-Type: application/json");
        echo json_encode(["success" => false, "message" => "Invalid room status request."]);
        exit();
    }
    header("Location: ../../admin_dashboard_rooms.php?status_update=invalid");
    exit();
}

$conn = dbConnect();
if (!$conn) {
    if ($isAjax) {
        header("Content-Type: application/json");
        echo json_encode(["success" => false, "message" => "Database connection failed."]);
        exit();
    }
    header("Location: ../../admin_dashboard_rooms.php?status_update=error");
    exit();
}

$conn->begin_transaction();

try {
    $roomStmt = $conn->prepare("UPDATE Rooms SET status = ? WHERE id = ?");
    $roomStmt->bind_param("si", $action, $roomId);
    $roomStmt->execute();
    $roomStmt->close();

    if ($action === "maintenance" || $action === "unlisted") {
        $bookingStmt = $conn->prepare(
            "UPDATE Bookings 
             SET status = 'cancelled' 
             WHERE room_id = ? AND start_time > NOW() AND status != 'cancelled'"
        );
        $bookingStmt->bind_param("i", $roomId);
        $bookingStmt->execute();
        $bookingStmt->close();
    }

    $conn->commit();
    $conn->close();

    if ($isAjax) {
        header("Content-Type: application/json");
        echo json_encode(["success" => true, "status" => $action]);
        exit();
    }

    header("Location: ../../admin_dashboard_rooms.php?status_update=success");
    exit();
} catch (Throwable $exception) {
    $conn->rollback();
    $conn->close();

    if ($isAjax) {
        header("Content-Type: application/json");
        echo json_encode(["success" => false, "message" => "Status update failed."]);
        exit();
    }

    header("Location: ../../admin_dashboard_rooms.php?status_update=error");
    exit();
}
?>
