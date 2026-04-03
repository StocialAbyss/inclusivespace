<?php
declare(strict_types=1);
require_once "inc/auth.php";
require_once "inc/database.php";
requireLogin();

$userId = (int) $_SESSION["user_id"];
$bookingId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
$successMsg = $_SESSION["booking_success"] ?? "";
$errorMsg = $_SESSION["booking_error"] ?? "";
unset($_SESSION["booking_success"], $_SESSION["booking_error"]);

if (!$bookingId) {
    die("Invalid booking reference. <a href='user_dashboard.php'>Go back</a>");
}

$booking = getBookingDetails($bookingId, $userId);
if (!$booking) {
    die("Booking not found. <a href='user_dashboard.php'>Go back</a>");
}

$equipmentList = array_filter(array_map("trim", explode(",", (string) $booking["equipment"])));
$statusLabel = ucfirst($booking["status"]);
$paidAmount = $booking["paid_amount"] !== null ? (float) $booking["paid_amount"] : 0.0;
$paymentStatus = $booking["payment_status"] ?? "unpaid";
$canCancel = $booking["status"] !== "cancelled" && strtotime($booking["start_time"]) >= time();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Booking Details | InclusiveSpace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="assets/css/book-room.css">
</head>
<body class="bg-light">
    <?php include "inc/nav.inc.php"; ?>

    <main class="container py-4 py-md-5">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h1 class="h2 mb-1">Booking Details</h1>
                <p class="text-muted mb-0">Review your booking information and status.</p>
            </div>
            <a href="user_dashboard.php" class="btn btn-outline-dark">Back to My Bookings</a>
        </div>

        <?php if ($successMsg): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($successMsg); ?></div>
        <?php endif; ?>
        <?php if ($errorMsg): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($errorMsg); ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm h-100">
                    <img src="<?php echo htmlspecialchars((string) ($booking["image_url"] ?? "assets/images/default.jpg")); ?>"
                        class="card-img-top booking-hero-img"
                        alt="<?php echo htmlspecialchars((string) ($booking["image_alt"] ?? $booking["room_name"])); ?>">
                    <div class="card-body">
                        <h2 class="h4 mb-2"><?php echo htmlspecialchars($booking["room_name"]); ?></h2>
                        <p class="text-muted mb-3"><?php echo htmlspecialchars((string) ($booking["description"] ?? "")); ?></p>
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <span class="badge room-badge">Capacity: <?php echo (int) $booking["capacity"]; ?></span>
                            <span class="badge room-badge">Rate: $<?php echo number_format((float) $booking["hourly_rate"], 2); ?>/hr</span>
                            <?php foreach ($equipmentList as $feature): ?>
                                <span class="badge room-badge"><?php echo htmlspecialchars($feature); ?></span>
                            <?php endforeach; ?>
                        </div>
                        <dl class="row mb-0">
                            <dt class="col-5 text-muted">Booking Date</dt>
                            <dd class="col-7"><?php echo htmlspecialchars(date("Y-m-d", strtotime($booking["start_time"]))); ?></dd>
                            <dt class="col-5 text-muted">Time</dt>
                            <dd class="col-7">
                                <?php echo htmlspecialchars(date("g:i A", strtotime($booking["start_time"]))); ?> -
                                <?php echo htmlspecialchars(date("g:i A", strtotime($booking["end_time"]))); ?>
                            </dd>
                            <dt class="col-5 text-muted">Status</dt>
                            <dd class="col-7"><?php echo htmlspecialchars($statusLabel); ?></dd>
                            <dt class="col-5 text-muted">Amount Paid</dt>
                            <dd class="col-7">$<?php echo number_format($paidAmount, 2); ?></dd>
                            <dt class="col-5 text-muted">Payment Status</dt>
                            <dd class="col-7"><?php echo htmlspecialchars(ucfirst($paymentStatus)); ?></dd>
                        </dl>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Manage Booking</h2>
                        <p class="text-muted">You can cancel upcoming bookings before they start.</p>
                        
                        <button type="button" class="btn btn-outline-danger w-100" data-bs-toggle="modal" data-bs-target="#cancelBookingModal" <?php echo $canCancel ? "" : "disabled"; ?>>
                            Cancel Booking
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="modal fade" id="cancelBookingModal" tabindex="-1" aria-labelledby="cancelBookingModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-danger">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title" id="cancelBookingModalLabel">Confirm Cancellation</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    
                    <form action="actions/bookings/process_cancel_booking.php" method="post">
                        <?php echo csrfInput(); ?>
                        <div class="modal-body">
                            <p>Are you sure you want to cancel your booking for <strong><?php echo htmlspecialchars($booking["room_name"]); ?></strong>?</p>
                            
                            <input type="hidden" name="booking_id" value="<?php echo (int) $booking["id"]; ?>">
                            
                            <div class="form-check mt-4 p-3 bg-danger-subtle border border-danger rounded">
                                <input class="form-check-input ms-1" type="checkbox" id="confirmRefundCheck" required>
                                <label class="form-check-label fw-bold text-danger ms-2" for="confirmRefundCheck">
                                    I understand my booking will be cancelled and my refund will be processed in 1-3 working days.
                                </label>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep Booking</button>
                            <button type="submit" class="btn btn-danger" id="confirmCancelBtn" disabled>Confirm Cancellation</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </main>

    <?php include "inc/footer.inc.php"; ?>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const refundCheck = document.getElementById('confirmRefundCheck');
            const cancelBtn = document.getElementById('confirmCancelBtn');
            
            if(refundCheck && cancelBtn) {
                refundCheck.addEventListener('change', function() {
                    cancelBtn.disabled = !this.checked;
                });
                
                // Reset checkbox state if they close the modal without submitting
                const cancelModal = document.getElementById('cancelBookingModal');
                cancelModal.addEventListener('hidden.bs.modal', function () {
                    refundCheck.checked = false;
                    cancelBtn.disabled = true;
                });
            }
        });
    </script>
</body>
</html>
