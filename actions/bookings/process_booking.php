<?php
//ini_set('display_errors', '1');
//ini_set('display_startup_errors', '1');
//error_reporting(E_ALL);
require_once "../../inc/auth.php";
require_once "../../inc/database.php";
requireLogin();

// Tell the browser we are sending JSON back
header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // get data from the POST array
    $roomId = filter_input(INPUT_POST, 'room_id', FILTER_VALIDATE_INT);
    $bookingDate = $_POST['booking_date'] ?? null;
    $timeSlots = $_POST['time_slots'] ?? [];
    if (!is_array($timeSlots)) {
        $timeSlots = [$timeSlots];
    }

    $userId = (int) $_SESSION["user_id"];
    
    //check got booking date and timeslot?
    if (!$bookingDate || count($timeSlots) === 0) {
        echo json_encode(["success" => false, "message" => "Missing booking date or time slot."]);
        exit();
    }

    // Fetch the room rate
    $roomData = getRoomData($roomId);
    if (!$roomData) {
        echo json_encode(["success" => false, "message" => "Invalid room selected."]);
        exit();
    }
    
    $totalPrice = (float) $roomData['hourly_rate'] * count($timeSlots);

    //Connect to DB
    $config = parse_ini_file('/var/www/private/db-config.ini');
    $conn = new mysqli($config['servername'], $config['username'], $config['password'], $config['dbname']);
    
    if ($conn->connect_error) {
        echo json_encode(["success" => false, "message" => "Database connection failed."]);
        exit();
    }

    $cleanupStmt = $conn->prepare("DELETE FROM Bookings WHERE status = 'pending' AND created_at < NOW() - INTERVAL 10 MINUTE");
    $cleanupStmt->execute();
    $cleanupStmt->close();

    $checkStmt = $conn->prepare("
        SELECT id FROM Bookings 
        WHERE room_id = ? AND start_time = ? 
        AND (
            status = 'confirmed' OR 
            (status = 'pending' AND created_at >= NOW() - INTERVAL 10 MINUTE)
        )
    ");

    foreach ($timeSlots as $timeSlot) {
        $times = explode(' - ', $timeSlot);
        if (count($times) !== 2) {
            echo json_encode(["success" => false, "message" => "Invalid time slot format."]);
            exit();
        }

        $startTime = $bookingDate . ' ' . $times[0] . ':00';
        $endTime = $bookingDate . ' ' . $times[1] . ':00';

        $checkStmt->bind_param("is", $roomId, $startTime);
        $checkStmt->execute();
        $result = $checkStmt->get_result();

        if ($result->num_rows > 0) {
            echo json_encode(["success" => false, "message" => "Sorry, the {$timeSlot} slot has already been booked."]);
            exit();
        }
    }

    $checkStmt->close();

    $conn->begin_transaction();
    try {
        $insertBooking = $conn->prepare("INSERT INTO Bookings (user_id, room_id, start_time, end_time, total_price, status) VALUES (?, ?, ?, ?, ?, 'pending')");
        $hourlyRate = (float) $roomData["hourly_rate"];
        $insertedBookingIds = [];

        foreach ($timeSlots as $slot) {
            $times = explode(' - ', $slot);
            $startTime = $bookingDate . ' ' . $times[0] . ':00';
            $endTime = $bookingDate . ' ' . $times[1] . ':00';
            
            $insertBooking->bind_param("iissd", $userId, $roomId, $startTime, $endTime, $hourlyRate);
            $insertBooking->execute();
            $insertedBookingIds[] = $conn->insert_id;
        }
        $insertBooking->close();
        $conn->commit();

        $checkoutToken = bin2hex(random_bytes(16));
        if (!isset($_SESSION["pending_bookings"])) {
            $_SESSION["pending_bookings"] = [];
        }

        $_SESSION["pending_bookings"][$checkoutToken] = [
            "user_id" => $userId,
            "room_id" => $roomId,
            "booking_date" => $bookingDate, 
            "time_slots" => $timeSlots,     
            "booking_ids" => $insertedBookingIds, 
            "total_price" => $totalPrice,
            "expires_at" => time() + 600
        ];

        echo json_encode([
            "success" => true,
            "checkout_token" => $checkoutToken,
            "amount" => $totalPrice
        ]);

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(["success" => false, "message" => "Database error applying hold."]);
    }

    $conn->close();
} else {
    header("Location: ../../index.php");
    exit();
}
?>