<?php
require_once "../../inc/auth.php";
requireLogin();

require_once '../../vendor/autoload.php'; 

// Read the secure vault file
$config = parse_ini_file('/var/www/private/db-config.ini');

// Pass the secret key to Stripe
\Stripe\Stripe::setApiKey($config['stripe_secret']);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $userId = (int) ($_SESSION["user_id"] ?? 0);
    $token = isset($_POST["checkout_token"]) ? trim((string) $_POST["checkout_token"]) : "";
    $amountDue = null;
    $cartData = null;

    if ($token !== "" && isset($_SESSION["pending_bookings"][$token]) && is_array($_SESSION["pending_bookings"][$token])) {
        $cartData = $_SESSION["pending_bookings"][$token];
        $amountDue = (float) ($cartData["total_price"] ?? 0);
    } else {
        $bookingIdsRaw = trim((string) ($_POST["booking_ids"] ?? ""));
        $singleBookingId = filter_input(INPUT_POST, "booking_id", FILTER_VALIDATE_INT);
        $bookingIds = [];

        if ($bookingIdsRaw !== "") {
            $bookingIds = array_values(array_filter(array_map("intval", explode(",", $bookingIdsRaw))));
        } elseif ($singleBookingId) {
            $bookingIds = [(int) $singleBookingId];
        }

        if (count($bookingIds) === 0) {
            die("Invalid or expired checkout session.");
        }

        $db = new mysqli($config['servername'], $config['username'], $config['password'], $config['dbname']);
        if ($db->connect_error) {
            die("Database connection failed.");
        }

        $placeholders = implode(",", array_fill(0, count($bookingIds), "?"));
        $types = "i" . str_repeat("i", count($bookingIds));
        $sql = "
            SELECT id, room_id, total_price, start_time, end_time
            FROM Bookings
            WHERE user_id = ?
              AND status = 'pending'
              AND created_at >= NOW() - INTERVAL 10 MINUTE
              AND id IN ($placeholders)
        ";
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            $db->close();
            die("Unable to prepare checkout session.");
        }

        $bindValues = array_merge([$userId], $bookingIds);
        $stmt->bind_param($types, ...$bindValues);
        $stmt->execute();
        $result = $stmt->get_result();

        $resolvedIds = [];
        $roomId = 0;
        $bookingDate = "";
        $timeSlots = [];
        $dbTotal = 0.0;

        while ($row = $result->fetch_assoc()) {
            $resolvedIds[] = (int) $row["id"];
            $roomId = $roomId ?: (int) $row["room_id"];
            $bookingDate = $bookingDate !== "" ? $bookingDate : date("Y-m-d", strtotime((string) $row["start_time"]));
            $timeSlots[] = date("H:i", strtotime((string) $row["start_time"])) . " - " . date("H:i", strtotime((string) $row["end_time"]));
            $dbTotal += (float) $row["total_price"];
        }

        $stmt->close();
        $db->close();

        if (count($resolvedIds) !== count($bookingIds) || $dbTotal <= 0) {
            die("Invalid or expired checkout session.");
        }

        $token = bin2hex(random_bytes(16));
        if (!isset($_SESSION["pending_bookings"]) || !is_array($_SESSION["pending_bookings"])) {
            $_SESSION["pending_bookings"] = [];
        }

        $cartData = [
            "user_id" => $userId,
            "room_id" => $roomId,
            "booking_date" => $bookingDate,
            "time_slots" => $timeSlots,
            "booking_ids" => $resolvedIds,
            "total_price" => $dbTotal,
            "expires_at" => time() + 600
        ];
        $_SESSION["pending_bookings"][$token] = $cartData;
        $amountDue = $dbTotal;
    }

    if (!$cartData || $amountDue === null || $amountDue <= 0) {
        die("Invalid or expired checkout session.");
    }

    // Create the Stripe Checkout Session
    $checkout_session = \Stripe\Checkout\Session::create([
        'payment_method_types' => ['card'],
        'line_items' => [[
            'price_data' => [
                'currency' => 'sgd',
                'product_data' => [
                    'name' => 'Room Booking ID: ' . $cartData['room_id'],
                ],
                'unit_amount' => intval($amountDue * 100),
            ],
            'quantity' => 1,
        ]],
        'mode' => 'payment',
        // These URLs tell Stripe where to send the user after they pay (or cancel)
        'success_url' => 'http://' . $_SERVER['HTTP_HOST'] . '/actions/bookings/process_payment.php?session_id={CHECKOUT_SESSION_ID}&token=' . $token,
        'cancel_url' => 'http://' . $_SERVER['HTTP_HOST'] . '/checkout.php?token=' . $token,
    ]);

    // Send the user to Stripe's hosted checkout page
    header("HTTP/1.1 303 See Other");
    header("Location: " . $checkout_session->url);
    exit();
}
