<?php
require_once "../../inc/auth.php";
requireAdmin();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $roomId = filter_input(INPUT_POST, 'room_id', FILTER_VALIDATE_INT);
    $name = htmlspecialchars(trim($_POST['room_name']));
    $capacity = filter_input(INPUT_POST, 'capacity', FILTER_VALIDATE_INT);
    $hourlyRate = filter_input(INPUT_POST, 'hourly_rate', FILTER_VALIDATE_FLOAT);
    $description = htmlspecialchars(trim($_POST['description'] ?? ""));
    $equipment = htmlspecialchars(trim($_POST['equipment'] ?? ""));
    $status = $_POST['status'] ?? 'available';
    $maintenanceNotes = htmlspecialchars(trim($_POST['maintenance_notes'] ?? ""));
    
    $imageUrl = $_POST['existing_image']; 
    $imageAlt = $name . ' interior view';

    // Basic validation
    if (!$roomId || !$name || !$capacity || !$hourlyRate) {
        die("Missing required fields. Please go back and try again.");
    }

    // Image Upload ONLY if a new file was selected
    if (isset($_FILES['room_image']) && $_FILES['room_image']['error'] === UPLOAD_ERR_OK) {
        
        $uploadDir = '../../assets/images/';
        $fileInfo = pathinfo($_FILES['room_image']['name']);
        $fileExt = strtolower($fileInfo['extension']);
        
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($fileExt, $allowedExtensions)) {
            
            $newFileName = uniqid('room_') . '.' . $fileExt;
            $destinationPath = $uploadDir . $newFileName;

            if (move_uploaded_file($_FILES['room_image']['tmp_name'], $destinationPath)) {
                // Overwrite
                $imageUrl = 'assets/images/' . $newFileName;
            } else {
                die("Failed to move uploaded file.");
            }
        } else {
            die("Invalid file type. Only JPG, PNG, JPEG and WEBP are allowed.");
        }
    }

    // Database
    $config = parse_ini_file('/var/www/private/db-config.ini');
    $conn = new mysqli($config['servername'], $config['username'], $config['password'], $config['dbname']);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // UPDATE statement
    if (!in_array($status, ['available', 'maintenance', 'unlisted'], true)) {
        $status = 'available';
    }

    $stmt = $conn->prepare("UPDATE Rooms SET name=?, capacity=?, hourly_rate=?, description=?, equipment=?, image_url=?, image_alt=?, status=?, maintenance_notes=? WHERE id=?");
    
    $stmt->bind_param("sidssssssi", $name, $capacity, $hourlyRate, $description, $equipment, $imageUrl, $imageAlt, $status, $maintenanceNotes, $roomId);

    if ($stmt->execute()) {
        // if you change status to maintenance or offline, it will cancel future bookings.
        if ($status === 'maintenance' || $status === 'unlisted') {
            $cancelStmt = $conn->prepare("UPDATE Bookings SET status = 'cancelled' WHERE room_id = ? AND start_time > NOW() AND status != 'cancelled'");
            $cancelStmt->bind_param("i", $roomId);
            $cancelStmt->execute();
            $cancelStmt->close();
        }
        $stmt->close();
        $conn->close();
        header("Location: ../../admin_dashboard_rooms.php?update=success");
        exit();
    } else {
        echo "Error updating room: " . $conn->error;
    }
    
    $stmt->close();
    $conn->close();

} else {
    header("Location: ../../admin_dashboard_rooms.php");
    exit();
}
?>
