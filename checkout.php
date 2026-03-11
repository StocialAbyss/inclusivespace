<?php
declare(strict_types=1);
require_once "inc/db_functions.php";

$bookingId = filter_input(INPUT_GET, 'booking_id', FILTER_VALIDATE_INT);

if (!$bookingId) {
    die("Invalid booking reference. <a href='dashboard.php'>Go to dashboard</a>");
}

$config = parse_ini_file('/var/www/private/db-config.ini');
$conn = new mysqli($config['servername'], $config['username'], $config['password'], $config['dbname']);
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
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Checkout | Nimbus Rooms</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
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
                    
                    <form action="actions/process_payment.php" method="post">
                        <input type="hidden" name="booking_id" value="<?php echo $bookingId; ?>">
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
</body>
</html>