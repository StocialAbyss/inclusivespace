<?php
declare(strict_types=1);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$currentPage = basename($_SERVER["PHP_SELF"] ?? "");
?>
<nav class="navbar navbar-expand-lg navbar-dark sticky-top app-nav">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <img src="/assets/images/nimbus_logo.png" alt="SIT Facility Booking Home" width="140" height="40" class="img-fluid">
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
            aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
            <span class="navbar-toggler-label ms-2">Menu</span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage === 'index.php' ? 'active' : ''; ?>"
                        href="/index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>"
                        href="/dashboard.php">Room Booking</a>
                </li>
            </ul>
            <div class="d-flex gap-2">
                <?php if (isset($_SESSION["user_id"])): ?>
                    <span class="navbar-text me-2">Hi, <?php echo $_SESSION["fname"]; ?></span>
                    <?php if ($_SESSION["role"] === "admin"): ?>
                        <a class="btn btn-warning btn-sm" href="/dashboard.php">Admin</a>
                    <?php endif; ?>
                    <a class="btn btn-secondary btn-sm" href="/actions/process_logout.php">Log Out</a>
                <?php else: ?>
                    <a class="btn btn-secondary btn-sm <?php echo $currentPage === 'login.php' ? 'active' : ''; ?>"
                        href="/login.php">Log In</a>
                    <a class="btn btn-dark btn-sm <?php echo $currentPage === 'register.php' ? 'active' : ''; ?>"
                        href="/register.php">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>