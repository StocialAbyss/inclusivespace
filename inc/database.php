<?php
// inc/database.php
require_once __DIR__ . "/auth.php";

function dbConnect() {
    $config = parse_ini_file('/var/www/private/db-config.ini');
    if (!$config) {
        return null;
    }

    $conn = new mysqli(
        $config['servername'],
        $config['username'],
        $config['password'],
        $config['dbname']
    );

    if ($conn->connect_error) {
        return null;
    }

    return $conn;
}

function getPendingBookings($userId) {
    $conn = dbConnect();
    if (!$conn) {
        return [];
    }

    $stmt = $conn->prepare("
        SELECT b.id, b.room_id, r.name as room_name, b.start_time, b.end_time, b.total_price, b.created_at
        FROM Bookings b
        JOIN Rooms r ON b.room_id = r.id
        WHERE b.user_id = ? 
        AND b.status = 'pending' 
        AND b.created_at >= NOW() - INTERVAL 10 MINUTE
        ORDER BY b.start_time ASC
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    $pendingCarts = [];
    if ($result && $result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $key = $row['room_id'] . '_' . strtotime((string)$row['created_at']);
            if(!isset($pendingCarts[$key])) {
                $pendingCarts[$key] = [
                    'room_name' => $row['room_name'],
                    'booking_ids' => [],
                    'total_price' => 0,
                    'date' => date('Y-m-d', strtotime((string)$row['start_time'])),
                    'slots' => []
                ];
            }
            $pendingCarts[$key]['booking_ids'][] = $row['id'];
            $pendingCarts[$key]['total_price'] += $row['total_price'];
            $pendingCarts[$key]['slots'][] = date("g:i A", strtotime((string)$row['start_time'])) . ' - ' . date("g:i A", strtotime((string)$row['end_time']));
        }
    }
    $stmt->close();
    $conn->close();
    
    return $pendingCarts;
}

function getCancelledBookings($userId) {
    $conn = dbConnect();
    if (!$conn) {
        return [];
    }

    $stmt = $conn->prepare("
        SELECT b.id, r.name as room_name, b.start_time, b.end_time, b.status
        FROM Bookings b
        JOIN Rooms r ON b.room_id = r.id
        WHERE b.user_id = ? 
        AND b.status = 'cancelled'
        ORDER BY b.start_time DESC
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    $cancelledBookings = [];
    if ($result && $result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $cancelledBookings[] = $row;
        }
    }
    $stmt->close();
    $conn->close();
    
    return $cancelledBookings;
}

function getRoomData($roomId) 
{
    global $errorMsg, $success;
    $roomData = null;

    $conn = dbConnect();
    if (!$conn) {
        $errorMsg = "Failed to connect to the database.";
        $success = false;
        return null;
    }

    $stmt = $conn->prepare("SELECT * FROM Rooms WHERE id = ?");
    $stmt->bind_param("i", $roomId); 
    $stmt->execute();
    
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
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

function getAllRooms($statusFilter = null) {
    $conn = dbConnect();
    if (!$conn) {
        return [];
    }

    $rooms = [];
    if ($statusFilter) {
        $stmt = $conn->prepare("SELECT * FROM Rooms WHERE status = ?");
        $stmt->bind_param("s", $statusFilter);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query("SELECT * FROM Rooms");
    }

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $rooms[] = $row;
        }
    }

    if (isset($stmt)) {
        $stmt->close();
    }
    $conn->close();
    return $rooms;
}

function getEquipmentTags() {
    $conn = dbConnect();
    if (!$conn) {
        return [];
    }

    $result = $conn->query("SELECT equipment FROM Rooms");
    $tags = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $items = array_filter(array_map("trim", explode(",", (string) $row["equipment"])));
            foreach ($items as $item) {
                $tags[] = $item;
            }
        }
    }

    $conn->close();
    $tags = array_values(array_unique($tags));
    sort($tags, SORT_NATURAL | SORT_FLAG_CASE);
    return $tags;
}

function getFeaturedRooms($limit = 3) {
    $conn = dbConnect();
    if (!$conn) {
        return [];
    }

    $limit = max(1, (int) $limit);
    $result = $conn->query("SELECT * FROM Rooms WHERE status = 'available' LIMIT {$limit}");

    $rooms = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $rooms[] = $row;
        }
    }

    $conn->close();
    return $rooms;
}

function getFeaturedServices($limit = 6) {
    $conn = dbConnect();
    if (!$conn) {
        return [];
    }

    $limit = max(1, (int) $limit);
    $result = $conn->query("SELECT equipment FROM Rooms WHERE status = 'available'");
    $serviceCounts = [];

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $items = array_filter(array_map("trim", explode(",", (string) $row["equipment"])));
            foreach ($items as $item) {
                $key = strtolower($item);
                if (!isset($serviceCounts[$key])) {
                    $serviceCounts[$key] = [
                        "name" => $item,
                        "count" => 0
                    ];
                }
                $serviceCounts[$key]["count"] += 1;
            }
        }
    }

    $conn->close();
    if (count($serviceCounts) === 0) {
        return [];
    }

    usort($serviceCounts, static function ($a, $b) {
        if ($a["count"] === $b["count"]) {
            return strcasecmp((string) $a["name"], (string) $b["name"]);
        }
        return $b["count"] <=> $a["count"];
    });

    $services = array_slice($serviceCounts, 0, $limit);
    foreach ($services as &$service) {
        $service["description"] = "Available in " . (int) $service["count"] . " room(s).";
    }
    unset($service);

    return $services;
}

function getFilteredRooms($minCapacity, $equipmentFilters, $visibilityFilter = "available") {
    $conn = dbConnect();
    if (!$conn) {
        return [];
    }

    $minCapacity = max(0, (int) $minCapacity);
    $equipmentFilters = is_array($equipmentFilters) ? $equipmentFilters : [];

    $whereClauses = [];
    if ($visibilityFilter === "all") {
        $whereClauses[] = "status IN ('available','maintenance')";
    } else {
        $whereClauses[] = "status = 'available'";
    }
    $whereClauses[] = "capacity >= ?";
    $params = [$minCapacity];
    $types = "i";

    foreach ($equipmentFilters as $filter) {
        $whereClauses[] = "equipment LIKE ?";
        $params[] = "%" . $filter . "%";
        $types .= "s";
    }

    $sql = "SELECT * FROM Rooms WHERE " . implode(" AND ", $whereClauses);
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $rooms = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $rooms[] = $row;
        }
    }

    $stmt->close();
    $conn->close();
    return $rooms;
}

function getUserBookings($userId, $isPast, $sortDir = "asc") {
    $conn = dbConnect();
    if (!$conn) {
        return [];
    }

    $comparison = $isPast ? "<" : ">=";
    $sortDir = strtolower($sortDir) === "desc" ? "DESC" : "ASC";
    $stmt = $conn->prepare(
        "SELECT Bookings.*, Rooms.name AS room_name 
         FROM Bookings 
         JOIN Rooms ON Bookings.room_id = Rooms.id 
         WHERE Bookings.user_id = ? AND Bookings.start_time {$comparison} NOW() 
         ORDER BY Bookings.start_time {$sortDir}"
    );
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    $bookings = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $bookings[] = $row;
        }
    }

    $stmt->close();
    $conn->close();
    return $bookings;
}

function getAllUsers() {
    $conn = dbConnect();
    if (!$conn) {
        return [];
    }

    $result = $conn->query("SELECT id, name, email, role, status, created_at FROM Users ORDER BY id DESC");
    $users = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
    }

    $conn->close();
    return $users;
}

function getUserAccessibilitySettings(int $userId): array {
    $conn = dbConnect();
    if (!$conn) {
        return [
            "accessibility_profile" => "none",
            "a11y_settings_json" => ""
        ];
    }

    $stmt = $conn->prepare("SELECT accessibility_profile, a11y_settings_json FROM Users WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result && $result->num_rows > 0 ? $result->fetch_assoc() : null;
    $stmt->close();
    $conn->close();

    if (!$row) {
        return [
            "accessibility_profile" => "none",
            "a11y_settings_json" => ""
        ];
    }

    return [
        "accessibility_profile" => (string) ($row["accessibility_profile"] ?? "none"),
        "a11y_settings_json" => (string) ($row["a11y_settings_json"] ?? "")
    ];
}

function normalizeA11yProfileForDb(string $profile): string {
    $profile = trim(strtolower($profile));
    $dbSupported = ["none", "vision", "blind", "adhd", "motor", "color_blind", "dyslexic"];
    if (in_array($profile, $dbSupported, true)) {
        return $profile;
    }
    return "none";
}

function updateUserAccessibilitySettings(int $userId, string $profile, string $settingsJson): bool {
    $allowedProfiles = ["none", "vision", "adhd", "motor", "color_blind", "blind", "dyslexic"];
    if (!in_array($profile, $allowedProfiles, true)) {
        return false;
    }

    $conn = dbConnect();
    if (!$conn) {
        return false;
    }

    $dbProfile = normalizeA11yProfileForDb($profile);
    $stmt = $conn->prepare("UPDATE Users SET accessibility_profile = ?, a11y_settings_json = ? WHERE id = ?");
    $stmt->bind_param("ssi", $dbProfile, $settingsJson, $userId);
    $ok = $stmt->execute();
    $stmt->close();
    $conn->close();
    return $ok;
}

function getAllBookings() {
    $conn = dbConnect();
    if (!$conn) {
        return [];
    }

    $sql = "SELECT Bookings.id, Bookings.start_time, Bookings.end_time, Bookings.total_price, Bookings.status,
                   Users.name AS user_name, Rooms.name AS room_name
            FROM Bookings
            JOIN Users ON Bookings.user_id = Users.id
            JOIN Rooms ON Bookings.room_id = Rooms.id
            ORDER BY Bookings.start_time DESC";

    $result = $conn->query($sql);
    $bookings = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $bookings[] = $row;
        }
    }

    $conn->close();
    return $bookings;
}

function getBookingDetails($bookingId, $userId) {
    $conn = dbConnect();
    if (!$conn) {
        return null;
    }

    $stmt = $conn->prepare(
        "SELECT Bookings.*, Rooms.name AS room_name, Rooms.capacity, Rooms.description, Rooms.equipment,
                Rooms.status AS room_status, Rooms.hourly_rate, Rooms.image_url, Rooms.image_alt, Rooms.maintenance_notes,
                Transactions.amount AS paid_amount, Transactions.payment_status
         FROM Bookings
         JOIN Rooms ON Bookings.room_id = Rooms.id
         LEFT JOIN Transactions ON Transactions.booking_id = Bookings.id
         WHERE Bookings.id = ? AND Bookings.user_id = ?
         ORDER BY Transactions.created_at DESC
         LIMIT 1"
    );
    $stmt->bind_param("ii", $bookingId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    $booking = $result && $result->num_rows > 0 ? $result->fetch_assoc() : null;

    $stmt->close();
    $conn->close();
    return $booking;
}

function cancelBooking($bookingId, $userId) {
    $conn = dbConnect();
    if (!$conn) {
        return false;
    }

    $stmt = $conn->prepare(
        "UPDATE Bookings 
         SET status = 'cancelled' 
         WHERE id = ? AND user_id = ? AND start_time >= NOW() AND status != 'cancelled'"
    );
    $stmt->bind_param("ii", $bookingId, $userId);
    $stmt->execute();

    $success = $stmt->affected_rows > 0;
    $stmt->close();
    $conn->close();
    return $success;
}

function getChatFaqEntries() {
    return [
        [
            "topic" => "booking_steps",
            "answer" => "Users can browse rooms, open the room details page, choose a booking date and time slots, then confirm the booking from the booking form."
        ],
        [
            "topic" => "cancellation_policy",
            "answer" => "Upcoming bookings can be cancelled before the booking start time from the booking details page."
        ],
        [
            "topic" => "accessibility_support",
            "answer" => "InclusiveSpace focuses on accessible rooms and workspaces. Equipment and accessibility-related features are listed in each room's equipment field."
        ],
        [
            "topic" => "room_rules",
            "answer" => "Rooms can only be booked when their status is available. Rooms marked maintenance or offline should not be booked."
        ]
    ];
}

function findRoomsForChat($criteria = [], $limit = 3) {
    $criteria = is_array($criteria) ? $criteria : [];
    $minCapacity = isset($criteria["capacity"]) ? (int) $criteria["capacity"] : 0;
    $visibility = ($criteria["visibility"] ?? "available") === "all" ? "all" : "available";
    $equipmentFilters = $criteria["equipment"] ?? [];
    $equipmentFilters = is_array($equipmentFilters) ? $equipmentFilters : [$equipmentFilters];
    $equipmentFilters = array_values(array_filter(array_map("trim", $equipmentFilters)));

    $rooms = getFilteredRooms($minCapacity, $equipmentFilters, $visibility);
    $limit = max(1, (int) $limit);
    $rooms = array_slice($rooms, 0, $limit);

    return array_map(static function ($room) {
        $equipment = array_values(array_filter(array_map("trim", explode(",", (string) ($room["equipment"] ?? "")))));

        return [
            "id" => (int) ($room["id"] ?? 0),
            "name" => (string) ($room["name"] ?? ""),
            "capacity" => (int) ($room["capacity"] ?? 0),
            "hourly_rate" => (float) ($room["hourly_rate"] ?? 0),
            "status" => (string) ($room["status"] ?? ""),
            "description" => (string) ($room["description"] ?? ""),
            "equipment" => $equipment,
            "maintenance_notes" => (string) ($room["maintenance_notes"] ?? ""),
            "image_url" => (string) ($room["image_url"] ?? ""),
            "image_alt" => (string) ($room["image_alt"] ?? ($room["name"] ?? "Room")),
            "booking_url" => "book_room.php?room_id=" . (int) ($room["id"] ?? 0)
        ];
    }, $rooms);
}

function getBookedSlotsForRoomDate($roomId, $bookingDate) {
    $conn = dbConnect();
    if (!$conn) {
        return [];
    }

    $stmt = $conn->prepare(
        "SELECT start_time, end_time FROM Bookings
         WHERE room_id = ? AND DATE(start_time) = ? AND status != 'cancelled'"
    );
    $stmt->bind_param("is", $roomId, $bookingDate);
    $stmt->execute();
    $result = $stmt->get_result();

    $bookedSlots = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $start = date("H:i", strtotime((string) $row["start_time"]));
            $end = date("H:i", strtotime((string) $row["end_time"]));
            $bookedSlots[] = $start . " - " . $end;
        }
    }

    $stmt->close();
    $conn->close();

    return $bookedSlots;
}

function saveContactMessage($name, $email, $subject, $message) {
    $conn = dbConnect();
    if (!$conn) {
        return false;
    }

    $stmt = $conn->prepare("INSERT INTO ContactMessages (name, email, subject, message) VALUES (?, ?, ?, ?)");
    if (!$stmt) {
        $conn->close();
        return false;
    }

    $stmt->bind_param("ssss", $name, $email, $subject, $message);
    
    $success = $stmt->execute();
    
    $stmt->close();
    $conn->close();
    
    return $success;
}

function getAllContactMessages() {
    $conn = dbConnect();
    if (!$conn) {
        return [];
    }

    $result = $conn->query("SELECT * FROM ContactMessages ORDER BY created_at DESC");
    
    $messages = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $messages[] = $row;
        }
    }

    $conn->close();
    return $messages;
}

function getContactMessagesCount(): int {
    $conn = dbConnect();
    if (!$conn) {
        return 0;
    }

    $result = $conn->query("SELECT COUNT(*) AS total FROM ContactMessages");
    $count = 0;
    if ($result) {
        $row = $result->fetch_assoc();
        $count = (int) ($row["total"] ?? 0);
    }

    $conn->close();
    return $count;
}

function getAllUsersWithBookings() {
    $conn = dbConnect();
    if (!$conn) {
        return [];
    }

    $result = $conn->query("
        SELECT u.id, u.name, u.email, u.role, u.status, u.created_at,
               (SELECT COUNT(*) FROM Bookings b WHERE b.user_id = u.id) AS history_count
        FROM Users u 
        ORDER BY u.id DESC
    ");
    
    $users = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
    }

    $conn->close();
    return $users;
}

?>
