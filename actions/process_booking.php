<?php
//ini_set('display_errors', '1');
//ini_set('display_startup_errors', '1');
//error_reporting(E_ALL);
session_start();
require_once "../inc/db_functions.php";

// Tell the browser we are sending JSON back
header('Content-Type: application/json');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // get data from the POST array
    $roomId = filter_input(INPUT_POST, 'room_id', FILTER_VALIDATE_INT);
    $bookingDate = $_POST['booking_date'];
    $timeSlot = $_POST['time_slot'];

    // $userId = $_SESSION['user_id'];
    $userId = 1; // Remove later.. hardcoded for now.
    
    // Split the "09:00 - 10:00" string into an array: [0] => "09:00", [1] => "10:00"
    $times = explode(' - ', $timeSlot);
    
    // Combine date and time to match MySQL DATETIME format
    $startTime = $bookingDate . ' ' . $times[0] . ':00'; 
    $endTime = $bookingDate . ' ' . $times[1] . ':00';

    //check got booking date and timeslot?
    if (!$bookingDate || !$timeSlot) {
        echo json_encode(["success" => false, "message" => "Missing booking date or time slot."]);
        exit();
    }

    // Fetch the room rate
    $roomData = getRoomData($roomId);
    if (!$roomData) {
        echo json_encode(["success" => false, "message" => "Invalid room selected."]);
        exit();
    }
    
    $totalPrice = $roomData['hourly_rate'];

    //Connect to DB
    $config = parse_ini_file('/var/www/private/db-config.ini');
    $conn = new mysqli($config['servername'], $config['username'], $config['password'], $config['dbname']);
    
    if ($conn->connect_error) {
        echo json_encode(["success" => false, "message" => "Database connection failed."]);
        exit();
    }

    // Check for Double-Booking Check
    $checkStmt = $conn->prepare("SELECT id FROM Bookings WHERE room_id = ? AND start_time = ? AND status != 'cancelled'");
    $checkStmt->bind_param("is", $roomId, $startTime);
    $checkStmt->execute();
    $result = $checkStmt->get_result();

    if ($result->num_rows > 0) {
        echo json_encode(["success" => false, "message" => "Sorry, this time slot has already been booked."]);
    } else {
        // Success
        $insertStmt = $conn->prepare("INSERT INTO Bookings (user_id, room_id, start_time, end_time, total_price, status) VALUES (?, ?, ?, ?, ?, 'pending')");
        $insertStmt->bind_param("iissd", $userId, $roomId, $startTime, $endTime, $totalPrice);
        
        if ($insertStmt->execute()) {
            $newBookingId = $conn->insert_id;
                        //Redirect the user to a success page or their dashboard. + do a email notifications. TODO.

            //Redirect to the checkout page / payment 
            echo json_encode([
                "success" => true, 
                "booking_id" => $newBookingId, 
                "amount" => $totalPrice
            ]);
        } else {
            echo json_encode(["success" => false, "message" => "Database error."]);
        }
        $insertStmt->close();
    }
    
    $checkStmt->close();
    $conn->close();
} else {
    // Kick them out if they tried to access this file directly via URL
    header("Location: ../index.php");
    exit();
}
?>