<?php
declare(strict_types=1);
require_once "inc/auth.php";
require_once "inc/database.php";
requireAdmin();

$conn = dbConnect();
$totalUsers = 0;
$totalRooms = 0;
$totalBookings = 0;
$activeBookings = 0;
$monthlyLabels = [];
$monthlyData = [];
$mtdRevenue = 0.00;
//$roomStatusLabels = ["Online", "Maintenance", "Unlisted"];
$roomStatusLabels = ["Online", "Maintenance", "Offline"];
$roomStatusData = [0, 0, 0];

$popularRoomLabels = [];
$popularRoomData = [];

$revenueRoomLabels = [];
$revenueRoomData = [];

if ($conn) {
    $totalUsers = (int) (($conn->query("SELECT COUNT(*) AS c FROM Users")->fetch_assoc()["c"] ?? 0));
    $totalRooms = (int) (($conn->query("SELECT COUNT(*) AS c FROM Rooms")->fetch_assoc()["c"] ?? 0));
    $totalBookings = (int) (($conn->query("SELECT COUNT(*) AS c FROM Bookings")->fetch_assoc()["c"] ?? 0));
    $activeBookings = (int) (($conn->query("SELECT COUNT(*) AS c FROM Bookings WHERE status IN ('pending','confirmed')")->fetch_assoc()["c"] ?? 0));

    $mtdResult = $conn->query("SELECT SUM(total_price) AS rev FROM Bookings WHERE status = 'confirmed' AND MONTH(start_time) = MONTH(CURRENT_DATE()) AND YEAR(start_time) = YEAR(CURRENT_DATE())");
    if ($mtdResult) {
        $mtdRevenue = (float) ($mtdResult->fetch_assoc()["rev"] ?? 0);
    }

    $monthlyResult = $conn->query("SELECT DATE_FORMAT(start_time, '%Y-%m') AS ym, COUNT(*) AS total FROM Bookings GROUP BY ym ORDER BY ym ASC LIMIT 12");
    if ($monthlyResult) {
        while ($row = $monthlyResult->fetch_assoc()) {
            $monthlyLabels[] = $row["ym"];
            $monthlyData[] = (int) $row["total"];
        }
    }

    $statusResult = $conn->query("SELECT status, COUNT(*) AS total FROM Rooms GROUP BY status");
    if ($statusResult) {
        while ($row = $statusResult->fetch_assoc()) {
            if ($row["status"] === "available") {
                $roomStatusData[0] = (int) $row["total"];
            }
            if ($row["status"] === "maintenance") {
                $roomStatusData[1] = (int) $row["total"];
            }
            if ($row["status"] === "offline") {
                $roomStatusData[2] = (int) $row["total"];
            }
        }
    }

    $popularResult = $conn->query("
        SELECT r.name, COUNT(b.id) AS total_bookings 
        FROM Bookings b 
        JOIN Rooms r ON b.room_id = r.id 
        GROUP BY r.id 
        ORDER BY total_bookings DESC 
        LIMIT 5
    ");
    if ($popularResult) {
        while ($row = $popularResult->fetch_assoc()) {
            $popularRoomLabels[] = $row["name"];
            $popularRoomData[] = (int) $row["total_bookings"];
        }
    }

    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Overview | InclusiveSpace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body class="bg-light">
    <?php include "inc/nav.inc.php"; ?>

    <main class="container py-4 py-md-5">
        <header class="mb-4">
            <h1 class="h2 mb-1">Admin Overview</h1>
            <p class="text-muted mb-0">Live platform statistics powered by backend data.</p>
        </header>

        <section class="row g-3 mb-4">
            <div class="col-6 col-md-4 col-xl">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <p class="text-muted small mb-1">MTD Revenue</p>
                        <p class="h4 mb-0 text-success fw-bold">$<?php echo number_format($mtdRevenue, 2); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-3"><div class="card border-0 shadow-sm h-100"><div class="card-body"><p class="text-muted small mb-1">Total Users</p><p class="h4 mb-0"><?php echo $totalUsers; ?></p></div></div></div>
            <div class="col-md-3"><div class="card border-0 shadow-sm h-100"><div class="card-body"><p class="text-muted small mb-1">Total Rooms</p><p class="h4 mb-0"><?php echo $totalRooms; ?></p></div></div></div>
            <div class="col-md-3"><div class="card border-0 shadow-sm h-100"><div class="card-body"><p class="text-muted small mb-1">Total Bookings</p><p class="h4 mb-0"><?php echo $totalBookings; ?></p></div></div></div>
            <div class="col-md-3"><div class="card border-0 shadow-sm h-100"><div class="card-body"><p class="text-muted small mb-1">Active Bookings</p><p class="h4 mb-0"><?php echo $activeBookings; ?></p></div></div></div>
        </section>

        <section class="row g-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5">Monthly Bookings</h2>
                        <div class="chart-shell chart-shell-lg">
                            <canvas id="bookingTrendChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5">Room Status Distribution</h2>
                        <div class="chart-shell chart-shell-md">
                            <canvas id="roomStatusChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5">Most Popular Rooms (Top 5)</h2>
                        <div class="chart-shell chart-shell-md">
                            <canvas id="popularRoomsChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <script>
        window.adminStats = {
            bookingLabels: <?php echo json_encode($monthlyLabels); ?>,
            bookingData: <?php echo json_encode($monthlyData); ?>,
            roomStatusLabels: <?php echo json_encode($roomStatusLabels); ?>,
            roomStatusData: <?php echo json_encode($roomStatusData); ?>,

            popularRoomLabels: <?php echo json_encode($popularRoomLabels); ?>,
            popularRoomData: <?php echo json_encode($popularRoomData); ?>
        };
    </script>
    <?php include "inc/footer.inc.php"; ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" defer></script>
    <script src="assets/js/admin-overview.js?v=3" defer></script>
</body>
</html>
