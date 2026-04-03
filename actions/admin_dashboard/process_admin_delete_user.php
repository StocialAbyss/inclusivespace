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

$userId = filter_input(INPUT_POST, "user_id", FILTER_VALIDATE_INT);
$actionType = $_POST["action_type"] ?? "";

if (!$userId || !in_array($actionType, ["suspend", "hard_delete"])) {
    header("Location: ../../admin_dashboard_users.php?user_action=invalid");
    exit();
}

$conn = dbConnect();
if (!$conn) {
    header("Location: ../../admin_dashboard_users.php?user_action=error");
    exit();
}

if ($actionType === "suspend") {
    // 1. SOFT DELETE (Preserves History)
    $stmt = $conn->prepare("UPDATE Users SET status = 'suspended' WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $stmt->close();
    $conn->close();
    header("Location: ../../admin_dashboard_users.php?user_action=suspended");
    exit();
    
} elseif ($actionType === "hard_delete") {
    // 2. HARD DELETE (Checks for zero history first as a final safety measure)
    $checkStmt = $conn->prepare("SELECT COUNT(*) as c FROM Bookings WHERE user_id = ?");
    $checkStmt->bind_param("i", $userId);
    $checkStmt->execute();
    $res = $checkStmt->get_result();
    $count = (int) ($res->fetch_assoc()["c"] ?? 0);
    $checkStmt->close();
    
    if ($count > 0) {
        $conn->close();
        // Failsafe: if somehow they bypassed the UI, reject the hard delete
        header("Location: ../../admin_dashboard_users.php?user_action=has_history");
        exit();
    }
    
    // Safe to delete!
    $stmt = $conn->prepare("DELETE FROM Users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $stmt->close();
    $conn->close();
    header("Location: ../../admin_dashboard_users.php?user_action=deleted");
    exit();
}
?>
