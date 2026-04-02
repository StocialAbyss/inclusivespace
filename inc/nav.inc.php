<?php
declare(strict_types=1);
require_once __DIR__ . "/auth.php";
$currentPage = basename($_SERVER["PHP_SELF"] ?? "");
$loggedIn = isLoggedIn();
$admin = isAdmin();
$isAdminArea = in_array($currentPage, ["admin_dashboard.php", "admin_dashboard_users.php", "admin_dashboard_rooms.php", "admin_dashboard_bookings.php", "admin_edit_room.php", "admin_dashboard_messages.php"], true);
$serverA11yPayload = null;
if ($loggedIn) {
    $sessionProfile = (string) ($_SESSION["a11y_profile"] ?? "none");
    $sessionSettingsRaw = (string) ($_SESSION["a11y_settings_json"] ?? "");
    $decodedSettings = json_decode($sessionSettingsRaw, true);
    if (!is_array($decodedSettings)) {
        $decodedSettings = [];
    }
    $serverA11yPayload = [
        "profile" => $sessionProfile,
        "settings" => $decodedSettings
    ];
}
?>
<aside aria-label="Accessibility Tools" id="a11yWidgetShell" class="a11y-widget-shell">
    <button type="button" class="a11y-widget-trigger" id="a11yWidgetTrigger" aria-expanded="false" aria-controls="a11yWidgetPanel" aria-label="Open accessibility menu">
        <span class="a11y-widget-trigger-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" role="img" focusable="false"><path d="M12 2a2 2 0 1 1 0 4 2 2 0 0 1 0-4Zm8 4v2h-4.1l-2 3.2V22h-2v-6h-2v6H8v-10.8L6.1 8H2V6h5.2l2 3h5.6l2-3H20Z"/></svg>
        </span>
        <span class="a11y-widget-trigger-text">Accessibility</span>
    </button>
    <div class="a11y-widget-panel" id="a11yWidgetPanel" role="dialog" aria-modal="false" aria-labelledby="a11yWidgetTitle">
        <div class="a11y-widget-head">
            <div>
                <h2 class="a11y-widget-title mb-0" id="a11yWidgetTitle">Accessibility Menu</h2>
                <p class="a11y-widget-subtitle mb-0">Adjust your browsing experience</p>
            </div>
            <button class="a11y-widget-close" type="button" id="a11yWidgetClose" aria-label="Close accessibility menu">&times;</button>
        </div>
        <div class="a11y-widget-body">
            <section class="a11y-widget-block">
                <h3 class="a11y-widget-label">Accessibility Profiles</h3>
                <div class="a11y-profile-grid" role="group" aria-label="Accessibility profiles">
                    <button type="button" class="a11y-profile-card" data-profile="none"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/></svg></span>No profile</button>
                    <button type="button" class="a11y-profile-card" data-profile="vision"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 5C6.5 5 2.1 9.1 1 12c1.1 2.9 5.5 7 11 7s9.9-4.1 11-7c-1.1-2.9-5.5-7-11-7Zm0 11a4 4 0 1 1 0-8 4 4 0 0 1 0 8Z"/></svg></span>Vision Impaired</button>
                    <button type="button" class="a11y-profile-card" data-profile="seizure"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M13 2 4 14h6l-1 8 9-12h-6l1-8Z"/></svg></span>Seizure Safe</button>
                    <button type="button" class="a11y-profile-card" data-profile="adhd"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3a9 9 0 1 0 9 9h-2a7 7 0 1 1-2-4.9V10h6V4h-2v2.2A8.9 8.9 0 0 0 12 3Z"/></svg></span>ADHD Friendly</button>
                    <button type="button" class="a11y-profile-card" data-profile="motor"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M13 3a2 2 0 1 1-2 2 2 2 0 0 1 2-2Zm0 5a6 6 0 1 0 5.7 8h-2.1A4 4 0 1 1 13 12V9h4V7h-4Z"/></svg></span>Motor Impaired</button>
                    <button type="button" class="a11y-profile-card" data-profile="color_blind"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3a9 9 0 0 0-9 9h9V3Zm0 18a9 9 0 0 0 9-9h-9v9Z"/></svg></span>Color Blind Friendly</button>
                    <button type="button" class="a11y-profile-card" data-profile="dyslexic"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 4h14v3H5V4Zm0 6h10v3H5v-3Zm0 6h14v3H5v-3Z"/></svg></span>Dyslexic Friendly</button>
                </div>
            </section>
            <section class="a11y-widget-block">
                <h3 class="a11y-widget-label">Visual & Reading</h3>
                <div class="a11y-tile-grid">
                    <article class="a11y-tile">
                        <h4 class="a11y-tile-title"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3a9 9 0 1 0 0 18V3Z"/></svg></span>Contrast</h4>
                        <div class="a11y-chip-row" role="group" aria-label="Contrast modes">
                            <button type="button" class="a11y-chip" data-contrast-mode="normal">Normal</button>
                            <button type="button" class="a11y-chip" data-contrast-mode="dark">Dark</button>
                            <button type="button" class="a11y-chip" data-contrast-mode="high">High</button>
                            <button type="button" class="a11y-chip" data-contrast-mode="invert">Invert</button>
                        </div>
                    </article>
                    <article class="a11y-tile">
                        <h4 class="a11y-tile-title"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 3v18l5.8-5.8h4.4L9.9 9H15L4 3Z"/></svg></span>Cursor</h4>
                        <div class="a11y-chip-row" role="group" aria-label="Cursor size">
                            <button type="button" class="a11y-chip" data-cursor-mode="default">Default</button>
                            <button type="button" class="a11y-chip" data-cursor-mode="medium">Medium</button>
                            <button type="button" class="a11y-chip" data-cursor-mode="large">Large</button>
                        </div>
                    </article>
                    <article class="a11y-tile">
                        <h4 class="a11y-tile-title"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 6h7v2H4V6Zm0 5h10v2H4v-2Zm0 5h7v2H4v-2Zm12-9h4v2h-4V7Zm0 8h4v2h-4v-2Z"/></svg></span>Font Size</h4>
                        <div class="a11y-chip-row" role="group" aria-label="Font size controls">
                            <button type="button" class="a11y-chip" data-font-scale="0.95">A-</button>
                            <button type="button" class="a11y-chip" data-font-scale="1">A</button>
                            <button type="button" class="a11y-chip" data-font-scale="1.12">A+</button>
                            <button type="button" class="a11y-chip" data-font-scale="1.4">A++</button>
                            <button type="button" class="a11y-chip" data-font-scale="1.7">A+++</button>
                        </div>
                    </article>
                    <article class="a11y-tile">
                        <div class="a11y-inline-row">
                            <h4 class="a11y-tile-title mb-0"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 4h16v3H4V4Zm0 6h12v3H4v-3Zm0 6h16v3H4v-3Z"/></svg></span>Dyslexia Friendly</h4>
                            <button type="button" class="a11y-switch" id="a11yDyslexiaToggle" aria-pressed="false">Off</button>
                        </div>
                    </article>
                    <article class="a11y-tile">
                        <div class="a11y-inline-row">
                            <h4 class="a11y-tile-title mb-0"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 12a9 9 0 0 1 9-9 8.9 8.9 0 0 1 8.8 7h-2.1A6.9 6.9 0 0 0 12 5a7 7 0 0 0-6.9 6h2.4l-3.5 4-3.4-4H3Zm18 0h2.4l-3.5 4-3.4-4H19a7 7 0 0 1-6.9 7 6.9 6.9 0 0 1-6.7-5H3.3a8.9 8.9 0 0 0 8.8 7 9 9 0 0 0 9-9Z"/></svg></span>Screen Reader</h4>
                            <button type="button" class="a11y-switch" id="a11yReaderToggle" aria-pressed="false">Off</button>
                        </div>
                        <div class="a11y-chip-row mt-2" role="group" aria-label="Screen reader actions">
                            <button type="button" class="a11y-chip" id="a11yReadPage">Read Selection</button>
                            <button type="button" class="a11y-chip" id="a11yStopRead">Stop</button>
                        </div>
                        <p class="a11y-reader-note mb-0" id="a11yReaderStatus" aria-live="polite">Highlight text or tab to an element to hear it.</p>
                    </article>
                </div>
            </section>
            <section class="a11y-widget-block">
                <h3 class="a11y-widget-label">Language & Position</h3>
                <div class="a11y-tile-grid">
                    <div class="a11y-tile">
                        <label class="a11y-tile-title" for="a11yLanguage"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2Zm6.9 9h-3.2a15.6 15.6 0 0 0-1.3-5A8.1 8.1 0 0 1 18.9 11ZM12 4.1c.9 1.2 1.7 3.6 1.9 6.9h-3.8c.2-3.3 1-5.7 1.9-6.9ZM4.1 13h3.2a15.6 15.6 0 0 0 1.3 5A8.1 8.1 0 0 1 4.1 13Zm3.2-2H4.1a8.1 8.1 0 0 1 4.5-5 15.6 15.6 0 0 0-1.3 5Zm2 2h5.4c-.2 3.3-1 5.7-1.9 6.9-.9-1.2-1.7-3.6-1.9-6.9Zm0-2c.2-3.3 1-5.7 1.9-6.9.9 1.2 1.7 3.6 1.9 6.9Zm5.1 7a15.6 15.6 0 0 0 1.3-5h3.2a8.1 8.1 0 0 1-4.5 5Z"/></svg></span>Language</label>
                        <select class="form-select form-select-sm" id="a11yLanguage">
                            <option value="en">English</option>
                            <option value="zh-CN">Chinese (Simplified)</option>
                            <option value="ms">Bahasa Melayu</option>
                            <option value="ta">Tamil</option>
                            <option value="es">Spanish</option>
                        </select>
                        <div id="google_translate_element" class="a11y-translate-host" aria-hidden="true"></div>
                    </div>
                    <article class="a11y-tile">
                        <h4 class="a11y-tile-title"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 3h8v8H3V3Zm10 0h8v8h-8V3ZM3 13h8v8H3v-8Zm10 8v-8h8v8h-8Z"/></svg></span>Widget Placement</h4>
                        <div class="a11y-chip-row" role="group" aria-label="Widget placement">
                            <button type="button" class="a11y-chip" data-widget-pos="br">Bottom Right</button>
                            <button type="button" class="a11y-chip" data-widget-pos="bl">Bottom Left</button>
                            <button type="button" class="a11y-chip" data-widget-pos="tr">Top Right</button>
                            <button type="button" class="a11y-chip" data-widget-pos="tl">Top Left</button>
                        </div>
                    </article>
                </div>
            </section>
            <button type="button" class="btn btn-sm btn-outline-primary w-100" id="a11yReset">Reset Settings</button>
        </div>
    </div>
</aside>
<?php if ($serverA11yPayload !== null): ?>
<script>
window.serverA11ySettings = <?php echo json_encode($serverA11yPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
</script>
<?php endif; ?>
<nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top app-nav shadow-sm">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <img src="assets/images/InclusiveSpaceLightLogo.png" alt="InclusiveSpace Home" width="180" height="52" class="img-fluid logo-default" onerror="this.onerror=null;this.src='assets/images/InclusiveSpaceLightLogo.png';">
            <img src="assets/images/InclusiveSpaceDarkLogo.png" alt="InclusiveSpace Home high contrast" width="180" height="52" class="img-fluid logo-contrast" onerror="this.onerror=null;this.src='assets/images/InclusiveSpaceDarkLogo.png';">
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
                    <li class="nav-item">
                        <a class="nav-link <?php echo $currentPage === 'profile.php' ? 'active' : ''; ?>"
                            href="profile.php">Profile</a>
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
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="admin_dashboard_messages.php">Messages</a></li>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul> 
            <ul class="navbar-nav mb-2 mb-lg-0 align-items-lg-center">
                <li class="nav-item me-lg-3">
                    <a class="nav-link <?php echo $currentPage === 'about.php' ? 'active' : ''; ?>"
                        href="about.php">About Us</a>
                </li>
            </ul>

            <div class="d-flex flex-column flex-lg-row gap-2 mt-3 mt-lg-0">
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