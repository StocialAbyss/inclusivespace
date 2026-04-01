<?php
session_start();
//ini_set('display_errors', '1');
//ini_set('display_startup_errors', '1');
//error_reporting(E_ALL);

require_once "../../inc/auth.php";
require_once "../../inc/database.php";
require_once "../../inc/mailer.php";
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

        // 1. Fetch the user's email and name
        $userStmt = $conn->prepare("SELECT name, email FROM Users WHERE id = ?");
        $userStmt->bind_param("i", $userId);
        $userStmt->execute();
        $userRes = $userStmt->get_result();
        
        if ($userRow = $userRes->fetch_assoc()) {
            
            // 2. Fetch the Room Name and Date from the database
            $roomName = 'InclusiveSpace Room';
            $bookingDate = 'N/A';
            
            $bookingInfoStmt = $conn->prepare("
                SELECT r.name as room_name, DATE(b.start_time) as b_date 
                FROM Bookings b 
                JOIN Rooms r ON b.room_id = r.id 
                WHERE b.id = ?
            ");
            $bookingInfoStmt->bind_param("i", $firstBookingId);
            $bookingInfoStmt->execute();
            $bookingInfoRes = $bookingInfoStmt->get_result();
            
            if ($bRow = $bookingInfoRes->fetch_assoc()) {
                $roomName = $bRow['room_name'];
                $bookingDate = date("F j, Y", strtotime($bRow['b_date']));
            }
            $bookingInfoStmt->close();

            // 3. Fetch all specific time slots for these confirmed bookings
            $slots = [];
            $slotsStmt = $conn->prepare("SELECT start_time, end_time FROM Bookings WHERE id = ?");
            foreach ($bookingIdsToUpdate as $bId) {
                $slotsStmt->bind_param("i", $bId);
                $slotsStmt->execute();
                $slotsRes = $slotsStmt->get_result();
                if ($slotRow = $slotsRes->fetch_assoc()) {
                    $start = date("g:i A", strtotime($slotRow['start_time']));
                    $end = date("g:i A", strtotime($slotRow['end_time']));
                    $slots[] = $start . ' - ' . $end;
                }
            }
            $slotsStmt->close();
            
            // 4. Send the confirmation email
            sendBookingConfirmationEmail(
                $userRow['email'], 
                $userRow['name'], 
                $roomName, 
                $bookingDate, 
                $slots, 
                $amountPaid,
                $transactionId
            );
        }
        $userStmt->close();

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