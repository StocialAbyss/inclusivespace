<?php
session_start();
require_once "../../inc/auth.php";
require_once "../../inc/database.php";
requireLogin();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $token = $_POST['checkout_token'] ?? null;
    $amountPaid = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);

    // Make sure the cart actually exists
    if (!$token || !isset($_SESSION["pending_bookings"][$token])) {
        die("Invalid or expired checkout session. Please try booking again.");
    }

    // Unpack the cart data from the session
    $cartData = $_SESSION["pending_bookings"][$token];
    $userId = (int) $_SESSION['user_id'];
    $roomId = (int) $cartData['room_id'];
    $bookingDate = $cartData['booking_date'];
    $timeSlots = $cartData['time_slots'];
    $hourlyRate = (float) $cartData['hourly_rate'];

    // Generate a dummy receipt ID
    $transactionId = 'TXN-' . strtoupper(uniqid());

    // Connect to DB
    $config = parse_ini_file('/var/www/private/db-config.ini');
    $conn = new mysqli($config['servername'], $config['username'], $config['password'], $config['dbname']);

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Start a transaction to ensure all slots are saved safely
    $conn->begin_transaction();

    try {
        // Prepare to insert into Bookings table
        $insertBooking = $conn->prepare("INSERT INTO Bookings (user_id, room_id, start_time, end_time, total_price, status) VALUES (?, ?, ?, ?, ?, 'confirmed')");
        
        $firstBookingId = null;

        // Loop through every checkbox the user selected and insert a row
        foreach ($timeSlots as $slot) {
            $times = explode(' - ', $slot);
            $startTime = $bookingDate . ' ' . $times[0] . ':00';
            $endTime = $bookingDate . ' ' . $times[1] . ':00';
            
            $insertBooking->bind_param("iissd", $userId, $roomId, $startTime, $endTime, $hourlyRate);
            $insertBooking->execute();
            
            if ($firstBookingId === null) {
                $firstBookingId = $conn->insert_id;
            }
        }
        $insertBooking->close();

        // Save the receipt to the Transactions table
        $insertTxn = $conn->prepare("INSERT INTO Transactions (booking_id, transaction_id, amount, payment_status) VALUES (?, ?, ?, 'success')");
        $insertTxn->bind_param("isd", $firstBookingId, $transactionId, $amountPaid);
        $insertTxn->execute();
        $insertTxn->close();

        // Commit to MySQL
        $conn->commit();

        // Clear the cart so they can't double-charge themselves by refreshing the page
        unset($_SESSION["pending_bookings"][$token]);

        // Route them back to the dashboard with a success flag
        header("Location: ../../user_dashboard.php?payment=success");
        exit();

    } catch (Exception $e) {
        $conn->rollback();
        die("Payment processing failed: " . $e->getMessage());
    }

    $conn->close();
} else {
    header("Location: ../../index.php");
    exit();
}
?>