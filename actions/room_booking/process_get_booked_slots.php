<?php
declare(strict_types=1);
require_once "../../inc/database.php";

header("Content-Type: application/json");

$roomId = filter_input(INPUT_GET, "room_id", FILTER_VALIDATE_INT);
$bookingDate = $_GET["booking_date"] ?? null;

if (!$roomId || !$bookingDate) {
    echo json_encode(["booked_slots" => []]);
    exit();
}

$conn = dbConnect();
if (!$conn) {
    echo json_encode(["booked_slots" => []]);
    exit();
}

$stmt = $conn->prepare(
    "SELECT start_time, end_time FROM Bookings 
     WHERE room_id = ? AND DATE(start_time) = ? AND status != 'cancelled'"
);
$stmt->bind_param("is", $roomId, $bookingDate);
$stmt->execute();
$result = $stmt->get_result();

$bookedSlots = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $start = date("H:i", strtotime($row["start_time"]));
        $end = date("H:i", strtotime($row["end_time"]));
        $bookedSlots[] = "{$start} - {$end}";
    }
}

$stmt->close();
$conn->close();

echo json_encode(["booked_slots" => $bookedSlots]);
?>
