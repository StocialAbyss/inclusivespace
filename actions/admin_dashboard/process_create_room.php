<?php
require_once "../../inc/auth.php";
requireAdmin();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // htmlspecialchars to prevents XSS attacks
    $name = htmlspecialchars(trim($_POST['room_name']));
    $capacity = filter_input(INPUT_POST, 'capacity', FILTER_VALIDATE_INT);
    $hourlyRate = filter_input(INPUT_POST, 'hourly_rate', FILTER_VALIDATE_FLOAT);
    $description = htmlspecialchars(trim($_POST['description'] ?? ""));
    $equipment = htmlspecialchars(trim($_POST['equipment'] ?? ""));
    $status = $_POST['status'] ?? 'available';
    $maintenanceNotes = htmlspecialchars(trim($_POST['maintenance_notes'] ?? ""));
    
    // Basic validation
    if (!$name || !$capacity || !$hourlyRate) {
        die("Missing required fields. Please go back and try again.");
    }
    if (!in_array($status, ['available', 'maintenance', 'unlisted'], true)) {
        $status = 'available';
    }

    //Image Upload
    $imageUrl = 'assets/images/default.jpg';
    $imageAlt = $name . ' interior view';

    if (isset($_FILES['room_image']) && $_FILES['room_image']['error'] === UPLOAD_ERR_OK) {
        
        $uploadDir = '../../assets/images/';
        
        $fileInfo = pathinfo($_FILES['room_image']['name']);
        $fileExt = strtolower($fileInfo['extension']);
        
        // Only allow image type
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($fileExt, $allowedExtensions)) {
            
            $newFileName = uniqid('room_') . '.' . $fileExt;
            $destinationPath = $uploadDir . $newFileName;

            if (move_uploaded_file($_FILES['room_image']['tmp_name'], $destinationPath)) {
                // Update the URL to save to the database (removing the '../')
                $imageUrl = 'assets/images/' . $newFileName;
            } else {
                die("Failed to move uploaded file.");
            }
        } else {
            die("Invalid file type. Only JPG, PNG, JPEG and WEBP are allowed.");
        }
    }

    // Insert to DB
    $config = parse_ini_file('/var/www/private/db-config.ini');
    $conn = new mysqli($config['servername'], $config['username'], $config['password'], $config['dbname']);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    $stmt = $conn->prepare("INSERT INTO Rooms (name, capacity, hourly_rate, description, equipment, image_url, image_alt, status, maintenance_notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    $stmt->bind_param("sidssssss", $name, $capacity, $hourlyRate, $description, $equipment, $imageUrl, $imageAlt, $status, $maintenanceNotes);

    if ($stmt->execute()) {
        $stmt->close();
        $conn->close();
        header("Location: ../../admin_dashboard_rooms.php?create=success");
        exit();
    } else {
        echo "Error creating room: " . $conn->error;
    }
    
    $stmt->close();
    $conn->close();

} else {
    header("Location: ../../admin_dashboard_rooms.php");
    exit();
}
?>
