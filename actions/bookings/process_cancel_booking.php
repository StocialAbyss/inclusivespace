<?php
declare(strict_types=1);
require_once "../../inc/auth.php";
require_once "../../inc/database.php";
requireLogin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../user_dashboard.php");
    exit();
}

$userId = (int) $_SESSION["user_id"];
$bookingId = filter_input(INPUT_POST, "booking_id", FILTER_VALIDATE_INT);

if (!$bookingId) {
    $_SESSION["booking_error"] = "Invalid booking reference.";
    header("Location: ../../user_dashboard.php");
    exit();
}

$success = cancelBooking($bookingId, $userId);
if ($success) {
    $_SESSION["booking_success"] = "Your booking has been cancelled.";
} else {
    $_SESSION["booking_error"] = "Unable to cancel this booking.";
}

header("Location: ../../booking_details.php?id=" . (int) $bookingId);
exit();
?>
