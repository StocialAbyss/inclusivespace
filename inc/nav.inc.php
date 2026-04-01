<?php
declare(strict_types=1);
require_once __DIR__ . "/auth.php";
$currentPage = basename($_SERVER["PHP_SELF"] ?? "");
$loggedIn = isLoggedIn();
$admin = isAdmin();
$isAdminArea = in_array($currentPage, ["admin_dashboard.php", "admin_dashboard_users.php", "admin_dashboard_rooms.php", "admin_dashboard_bookings.php", "admin_edit_room.php"], true);
?>
<aside aria-label="Accessibility Tools">
    <div class="a11y-topbar border-bottom" id="a11yTopbar">
        <div class="container">
            <div class="a11y-menu-bar" aria-label="Accessibility menu" id="a11yMenuBar">
                <div class="a11y-label mb-0">
                    <span class="a11y-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" role="img" focusable="false"><path d="M12 2a2 2 0 110 4 2 2 0 010-4zm7 6h-4.6l-1.4 2.2V22h-2v-6h-2v6H7V10.2L5.6 8H1V6h5.7l2 3h6.6l2-3H23v2z"/></svg>
                    </span>
                    <span class="fw-semibold">Accessibility</span>
                </div>
                <div class="a11y-controls" id="a11yControls">
                    <div class="a11y-row">
                        <span class="small fw-semibold">High Contrast</span>
                        <button class="btn btn-sm btn-outline-dark" type="button" id="contrastToggle">Toggle</button>
                    </div>
                    <div class="a11y-row a11y-text-controls">
                        <span class="small fw-semibold">Text Size</span>
                        <div class="btn-group" role="group" aria-label="Text size adjuster">
                            <button class="btn btn-sm btn-outline-dark" type="button" data-font="0.9">A-</button>
                            <button class="btn btn-sm btn-outline-dark" type="button" data-font="1">A</button>
                            <button class="btn btn-sm btn-outline-dark" type="button" data-font="1.8">A+</button>
                        </div>
                    </div>
                    <div class="a11y-row">
                        <span class="small fw-semibold">Cursor</span>
                        <div class="btn-group" role="group" aria-label="Cursor size and color">
                            <button class="btn btn-sm btn-outline-dark" type="button" data-cursor="default">Default</button>
                            <button class="btn btn-sm btn-outline-dark" type="button" data-cursor="large">Large</button>
                            <button class="btn btn-sm btn-outline-dark" type="button" data-cursor="yellow">Visible</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <button class="a11y-mobile-toggle" type="button" id="a11yMobileToggle" aria-expanded="false" aria-controls="a11yControls" aria-label="Open accessibility tools">
        <span class="a11y-mobile-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" focusable="false" role="img"><path d="M12 2a2 2 0 110 4 2 2 0 010-4zm8 5v2h-3.8l-2 3.2V22h-2v-6h-1v6H9v-9.8L7 9H4V7h4.1l2.1 3h3.6l2.1-3z"/></svg>
        </span>
        <span class="visually-hidden">Accessibility</span>
    </button>
</aside>
<nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top app-nav shadow-sm">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <img src="assets/images/InclusiveSpaceDarkLogo.png" alt="InclusiveSpace Home" width="180" height="52" class="img-fluid logo-default" onerror="this.onerror=null;this.src='assets/images/nimbus_logo.png';">
            <img src="assets/images/InclusiveSpaceLightLogo.png" alt="InclusiveSpace Home high contrast" width="180" height="52" class="img-fluid logo-contrast" onerror="this.onerror=null;this.src='assets/images/nimbus_logo.png';">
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
                        href="index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage === 'room_booking.php' ? 'active' : ''; ?>"
                        href="room_booking.php">Room Booking</a>
                </li>
                <?php if ($loggedIn): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'user_dashboard.php' ? 'active' : ''; ?>"
                            href="user_dashboard.php">My Bookings</a>
                    </li>
                <?php endif; ?>
                <?php if ($admin): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?php echo $isAdminArea ? 'active' : ''; ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Admin Dashboard
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="admin_dashboard.php">Overview</a></li>
                            <li><a class="dropdown-item" href="admin_dashboard_users.php">Users</a></li>
                            <li><a class="dropdown-item" href="admin_dashboard_rooms.php">Rooms</a></li>
                            <li><a class="dropdown-item" href="admin_dashboard_bookings.php">Bookings</a></li>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex flex-column flex-lg-row gap-2 ms-lg-2 mt-3 mt-lg-0">
                <?php if ($loggedIn): ?>
                    <a class="btn btn-outline-dark btn-sm" href="actions/auth/process_logout.php">Log Out</a>
                <?php else: ?>
                    <a class="btn btn-secondary btn-sm <?php echo $currentPage === 'login.php' ? 'active' : ''; ?>"
                        href="login.php">Log In</a>
                    <a class="btn btn-dark btn-sm <?php echo $currentPage === 'register.php' ? 'active' : ''; ?>"
                        href="register.php">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
