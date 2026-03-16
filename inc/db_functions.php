<?php
// inc/db_functions.php
function getRoomData($roomId) 
{
    global $errorMsg, $success;
    $roomData = null;

    // Create database connection securely
    $config = parse_ini_file('/var/www/private/db-config.ini'); 
    
    
    
    if (!$config) {
        $errorMsg = "Failed to read database config file.";
        $success = false;
        return null;
    } 
    
    $conn = new mysqli(
        $config['servername'],
        $config['username'],
        $config['password'],
        $config['dbname']
    );

    // Check connection
    if ($conn->connect_error) {
        $errorMsg = "Connection failed: " . $conn->connect_error;
        $success = false;
        return null;
    } 

    $stmt = $conn->prepare("SELECT * FROM Rooms WHERE id = ?");
    
    $stmt->bind_param("i", $roomId); 
    $stmt->execute();
    
    $result = $stmt->get_result();

    // Check if the room exists and grab the data
    if ($result->num_rows > 0) {
        // Fetch
        $roomData = $result->fetch_assoc(); 
        $success = true;
    } else {
        $errorMsg = "Room not found in the database.";
        $success = false;
    }

    $stmt->close();
    $conn->close();

    return $roomData;
}

function getAllRooms() {
    $config = parse_ini_file('/var/www/private/db-config.ini');
    $conn = new mysqli($config['servername'], $config['username'], $config['password'], $config['dbname']);
    
    if ($conn->connect_error) {
        return [];
    }
    
    //later do WHERE status != 'deleted
    $sql = "SELECT * FROM Rooms"; 
    $result = $conn->query($sql);
    
    $rooms = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $rooms[] = $row;
        }
    }
    
    $conn->close();
    return $rooms;
}

?>