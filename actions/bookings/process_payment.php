<?php
session_start();
//ini_set('display_errors', '1');
//ini_set('display_startup_errors', '1');
//error_reporting(E_ALL);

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
            die("Invalid or expired checkout session. Your payment went through, but the hold expired. Please contact support.");
        }

        $cartData = $_SESSION["pending_bookings"][$token];
        
        $bookingIdsToUpdate = $cartData['booking_ids']; 
        
        $userId = (int) $_SESSION['user_id'];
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

        // change to update instead
        $updateStmt = $conn->prepare("UPDATE Bookings SET status = 'confirmed' WHERE id = ? AND status = 'pending'");
        
        foreach ($bookingIdsToUpdate as $dbId) {
            $updateStmt->bind_param("i", $dbId);
            $updateStmt->execute();
        }
        $updateStmt->close();

        $firstBookingId = $bookingIdsToUpdate[0];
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