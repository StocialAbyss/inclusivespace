<?php
// This is for the event if we make a roo offline, it will also help to cancel all future bookings.
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $roomId = filter_input(INPUT_POST, 'room_id', FILTER_VALIDATE_INT);
    $action = $_POST['action'];
    // only for offline or online
    if (!$roomId || !in_array($action, ['offline', 'online'])) {
        die("Invalid request.");
    }

    $config = parse_ini_file('/var/www/private/db-config.ini');
    $conn = new mysqli($config['servername'], $config['username'], $config['password'], $config['dbname']);

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    $conn->begin_transaction();

    try {
        if ($action === 'offline') {
            // Set the room to offline
            $roomStmt = $conn->prepare("UPDATE Rooms SET status = 'offline' WHERE id = ?");
            $roomStmt->bind_param("i", $roomId);
            $roomStmt->execute();
            $roomStmt->close();

            // Cancel all future bookings
            $bookingStmt = $conn->prepare("UPDATE Bookings SET status = 'cancelled' WHERE room_id = ? AND start_time > NOW() AND status != 'cancelled'");
            $bookingStmt->bind_param("i", $roomId);
            $bookingStmt->execute();
            $bookingStmt->close();
            
        } elseif ($action === 'online') {
            // Set the room to Online
            $roomStmt = $conn->prepare("UPDATE Rooms SET status = 'available' WHERE id = ?");
            $roomStmt->bind_param("i", $roomId);
            $roomStmt->execute();
            $roomStmt->close();
        }

        $conn->commit();
        header("Location: ../dashboard.php?status_update=success");
        exit();

    } catch (Exception $e) {
        $conn->rollback();
        echo "Error updating status: " . $e->getMessage();
    }

    $conn->close();
} else {
    header("Location: ../dashboard.php");
    exit();
}
?>