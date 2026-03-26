<?php
session_start();
require_once "../../inc/auth.php";
require_once "../../inc/database.php";
requireLogin();

// Load Stripe
require_once '../../vendor/autoload.php';

// Read the secure vault file
$config = parse_ini_file('/var/www/private/db-config.ini');

// Pass the secret key to Stripe
\Stripe\Stripe::setApiKey($config['stripe_secret']);

if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['session_id'])) {
    $token = $_GET['token'] ?? null;
    $sessionId = $_GET['session_id'];

    try {
        // Ask Stripe if the payment actually succeeded
        $session = \Stripe\Checkout\Session::retrieve($sessionId);
        
        if ($session->payment_status !== 'paid') {
            die("Payment not completed. Please try again.");
        }

        if (!$token || !isset($_SESSION["pending_bookings"][$token])) {
            die("Invalid or expired checkout session. Please try booking again.");
        }

        $cartData = $_SESSION["pending_bookings"][$token];
        $userId = (int) $_SESSION['user_id'];
        $roomId = (int) $cartData['room_id'];
        $bookingDate = $cartData['booking_date'];
        $timeSlots = $cartData['time_slots'];
        $hourlyRate = (float) $cartData['hourly_rate'];
        $amountPaid = $session->amount_total / 100;

        // Use Stripe's official Payment ID instead of generating a dummy one
        $transactionId = $session->payment_intent;

        // DB Connection
        $config = parse_ini_file('/var/www/private/db-config.ini');
        $conn = new mysqli($config['servername'], $config['username'], $config['password'], $config['dbname']);

        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }

        $conn->begin_transaction();

        $insertBooking = $conn->prepare("INSERT INTO Bookings (user_id, room_id, start_time, end_time, total_price, status) VALUES (?, ?, ?, ?, ?, 'confirmed')");
        $firstBookingId = null;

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

        $insertTxn = $conn->prepare("INSERT INTO Transactions (booking_id, transaction_id, amount, payment_status) VALUES (?, ?, ?, 'success')");
        $insertTxn->bind_param("isd", $firstBookingId, $transactionId, $amountPaid);
        $insertTxn->execute();
        $insertTxn->close();

        $conn->commit();
        unset($_SESSION["pending_bookings"][$token]);

        header("Location: ../../user_dashboard.php?payment=success");
        exit();

    } catch (Exception $e) {
        if(isset($conn)) $conn->rollback();
        die("Payment processing failed: " . $e->getMessage());
    }

    if(isset($conn)) $conn->close();
} else {
    header("Location: ../../index.php");
    exit();
}
?>