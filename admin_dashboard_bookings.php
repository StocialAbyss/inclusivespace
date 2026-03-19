<?php
declare(strict_types=1);
require_once "inc/auth.php";
require_once "inc/database.php";
requireAdmin();
$bookings = getAllBookings();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Bookings | InclusiveSpace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body class="bg-light">
<?php include "inc/nav.inc.php"; ?>
<main class="container py-4 py-md-5">
    <header class="mb-4">
        <h1 class="h2 mb-1">Admin - Bookings</h1>
        <p class="text-muted mb-0">View all booking records.</p>
    </header>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h2 class="h5">All Bookings</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Booking ID</th><th>User</th><th>Room</th><th>Date</th><th>Time</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($bookings as $booking): ?>
                        <?php $statusClass = $booking['status'] === 'confirmed' ? 'status-online' : 'status-offline'; ?>
                        <tr>
                            <td>#BK-<?php echo (int) $booking['id']; ?></td>
                            <td><?php echo htmlspecialchars($booking['user_name']); ?></td>
                            <td><?php echo htmlspecialchars($booking['room_name']); ?></td>
                            <td><?php echo htmlspecialchars(date('Y-m-d', strtotime($booking['start_time']))); ?></td>
                            <td><?php echo htmlspecialchars(date('g:i A', strtotime($booking['start_time']))); ?> - <?php echo htmlspecialchars(date('g:i A', strtotime($booking['end_time']))); ?></td>
                            <td><span class="<?php echo $statusClass; ?>"><?php echo htmlspecialchars(ucfirst($booking['status'])); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>
<?php include "inc/footer.inc.php"; ?>
</body>
</html>