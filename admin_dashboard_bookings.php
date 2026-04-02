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
    <link rel="stylesheet" href="assets/css/admin-bookings.css">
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
            
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h2 class="h5 mb-0">All Bookings</h2>
                <div class="d-flex align-items-center gap-2">
                    <label for="statusFilter" class="form-label mb-0 text-muted small fw-bold text-uppercase" style="letter-spacing: 0.5px;">Filter Status:</label>
                    <select id="statusFilter" class="form-select form-select-sm shadow-none border-secondary-subtle" style="width: auto;">
                        <option value="all">All Bookings</option>
                        <option value="pending">Pending</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table align-middle table-hover" id="bookingsTable">
                    <thead>
                        <tr>
                            <th data-sort="number">Booking ID</th>
                            <th data-sort="string">User</th>
                            <th data-sort="string">Room</th>
                            <th data-sort="number">Date</th>
                            <th data-sort="number">Time</th>
                            <th data-sort="string">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($bookings as $booking): ?>
                        <?php
                        $statusValue = strtolower((string) ($booking['status'] ?? ''));
                        $statusClass = match ($statusValue) {
                            'confirmed' => 'status-confirmed',
                            'pending' => 'status-pending',
                            'cancelled' => 'status-cancelled',
                            default => 'status-cancelled'
                        };
                        ?>
                        <tr>
                            <td data-sort="<?php echo (int) $booking['id']; ?>">
                                #BK-<?php echo (int) $booking['id']; ?>
                            </td>
                            <td data-sort="<?php echo htmlspecialchars($booking['user_name']); ?>">
                                <?php echo htmlspecialchars($booking['user_name']); ?>
                            </td>
                            <td data-sort="<?php echo htmlspecialchars($booking['room_name']); ?>">
                                <?php echo htmlspecialchars($booking['room_name']); ?>
                            </td>
                            <td data-sort="<?php echo strtotime($booking['start_time']); ?>">
                                <?php echo htmlspecialchars(date('Y-m-d', strtotime($booking['start_time']))); ?>
                            </td>
                            <td data-sort="<?php echo strtotime($booking['start_time']); ?>">
                                <?php echo htmlspecialchars(date('g:i A', strtotime($booking['start_time']))); ?> - <?php echo htmlspecialchars(date('g:i A', strtotime($booking['end_time']))); ?>
                            </td>
                            <td data-sort="<?php echo htmlspecialchars($statusValue); ?>">
                                <span class="<?php echo $statusClass; ?>"><?php echo htmlspecialchars(ucfirst($booking['status'])); ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>
<?php include "inc/footer.inc.php"; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const table = document.getElementById('bookingsTable');
    const headers = table.querySelectorAll('th');
    const tbody = table.querySelector('tbody');
    const statusFilter = document.getElementById('statusFilter');

    // Filter Engine
    statusFilter.addEventListener('change', function() {
        const filterValue = this.value;
        const rows = tbody.querySelectorAll('tr');
        
        rows.forEach(row => {
            const statusCell = row.children[5]; 
            const statusText = statusCell.getAttribute('data-sort');
            
            if (filterValue === 'all' || statusText === filterValue) {
                row.style.display = ''; 
            } else {
                row.style.display = 'none'; 
            }
        });
    });

    // Sorting Engine
    const getCellValue = (tr, idx) => tr.children[idx].getAttribute('data-sort');

    const comparer = (idx, asc) => (a, b) => {
        const v1 = getCellValue(asc ? a : b, idx);
        const v2 = getCellValue(asc ? b : a, idx);
        
        if (v1 !== '' && v2 !== '' && !isNaN(v1) && !isNaN(v2)) {
            return v1 - v2;
        } else {
            return v1.toString().localeCompare(v2);
        }
    };

    headers.forEach(th => th.addEventListener('click', function() {
        const currentIsAscending = this.classList.contains('sort-asc');
        
        headers.forEach(header => {
            header.classList.remove('sort-asc', 'sort-desc');
        });

        const newDirectionIsAscending = !currentIsAscending;
        this.classList.add(newDirectionIsAscending ? 'sort-asc' : 'sort-desc');

        const columnIndex = Array.from(this.parentNode.children).indexOf(this);

        Array.from(tbody.querySelectorAll('tr'))
            .sort(comparer(columnIndex, newDirectionIsAscending))
            .forEach(tr => tbody.appendChild(tr));
    }));
});
</script>
</body>
</html>
