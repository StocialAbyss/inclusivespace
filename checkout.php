<?php
declare(strict_types=1);
require_once "inc/database.php";
require_once "inc/auth.php";
requireLogin();
session_start();

$bookingId = filter_input(INPUT_GET, 'booking_id', FILTER_VALIDATE_INT);
$bookingIdsRaw = $_GET["booking_ids"] ?? null;
$bookingIds = [];
$checkoutToken = $_GET["token"] ?? null;

if ($bookingIdsRaw) {
    $bookingIds = array_filter(array_map("intval", explode(",", $bookingIdsRaw)));
}

if (!$bookingId && count($bookingIds) === 0 && !$checkoutToken) {
    die("Invalid booking reference. <a href='dashboard.php'>Go to dashboard</a>");
}

$config = parse_ini_file('/var/www/private/db-config.ini');
$conn = new mysqli($config['servername'], $config['username'], $config['password'], $config['dbname']);
$amountDue = 0.0;
$placeholders = "";
$pendingBooking = null;

if ($checkoutToken && isset($_SESSION["pending_bookings"][$checkoutToken])) {
    $pendingBooking = $_SESSION["pending_bookings"][$checkoutToken];
    $amountDue = (float) $pendingBooking["total_price"];
} elseif (count($bookingIds) > 0) {
    $placeholders = implode(",", array_fill(0, count($bookingIds), "?"));
    $types = str_repeat("i", count($bookingIds));
    $stmt = $conn->prepare("SELECT SUM(total_price) AS total_amount FROM Bookings WHERE id IN ($placeholders) AND status = 'pending'");
    $stmt->bind_param($types, ...$bookingIds);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $amountDue = $row["total_amount"] ?? 0.0;
    $stmt->close();
} else {
    $stmt = $conn->prepare("SELECT total_price FROM Bookings WHERE id = ? AND status = 'pending'");
    $stmt->bind_param("i", $bookingId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        die("Booking not found or already paid. <a href='dashboard.php'>Go to dashboard</a>");
    }
    $booking = $result->fetch_assoc();
    $amountDue = $booking['total_price'];
    $stmt->close();
}

if (!$amountDue || $amountDue <= 0) {
    die("Booking not found or already paid. <a href='dashboard.php'>Go to dashboard</a>");
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Checkout | InclusiveSpace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/main.css">
</head>
<body class="bg-light">
    <?php include "inc/nav.inc.php"; ?>

    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-5 text-center">
                <div class="card shadow-sm border-0 p-4">
                    <h2 class="h4 mb-3">Complete Your Payment</h2>
                    <p class="text-muted mb-4">You are confirming your room reservation. Please complete the payment below.</p>
                    
                    <h3 class="display-6 mb-4">$<?php echo $amountDue; ?></h3>
                    
                    <form action="actions/bookings/create_stripe_session.php" method="post">
                        <?php if ($checkoutToken && $pendingBooking): ?>
                            <input type="hidden" name="checkout_token" value="<?php echo htmlspecialchars($checkoutToken); ?>">
                        <?php elseif (count($bookingIds) > 0): ?>
                            <input type="hidden" name="booking_ids" value="<?php echo htmlspecialchars(implode(",", $bookingIds)); ?>">
                        <?php else: ?>
                            <input type="hidden" name="booking_id" value="<?php echo $bookingId; ?>">
                        <?php endif; ?>
                        <input type="hidden" name="amount" value="<?php echo $amountDue; ?>">
                        <button type="submit" class="btn btn-success btn-lg w-100">
                            Pay Now
                        </button>
                    </form>
                    
                    <a href="dashboard.php" class="btn btn-link mt-3 text-muted">Cancel and return to dashboard</a>
                </div>
            </div>
        </div>
    </main>
    <?php include "inc/footer.inc.php"; ?>
</body>
</html>
