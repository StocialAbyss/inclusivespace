<?php
declare(strict_types=1);
require_once __DIR__ . "/auth.php";
$currentPage = basename($_SERVER["PHP_SELF"] ?? "");
$loggedIn = isLoggedIn();
$admin = isAdmin();
$accountDisplayName = trim((string) ($_SESSION["fname"] ?? ""));
$accountDisplayEmail = trim((string) ($_SESSION["email"] ?? ""));
$accountRoleLabel = $admin ? "Admin" : "User";
if ($accountDisplayName === "") {
    $accountDisplayName = $accountDisplayEmail !== "" ? $accountDisplayEmail : "Account";
}
$isAdminArea = in_array($currentPage, ["admin_dashboard.php", "admin_dashboard_users.php", "admin_dashboard_rooms.php", "admin_dashboard_bookings.php", "admin_edit_room.php", "admin_dashboard_messages.php"], true);
$adminMessagesCount = 0;
if ($admin) {
    require_once __DIR__ . "/database.php";
    if (function_exists("getContactMessagesCount")) {
        $adminMessagesCount = max(0, (int) getContactMessagesCount());
    }
}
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
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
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
            <div class="a11y-widget-block">
                <p class="a11y-widget-label">Accessibility Profiles</p>
                <div class="a11y-profile-grid" role="group" aria-label="Accessibility profiles">
                    <button type="button" class="a11y-profile-card" data-profile="none">No profile</button>
                    <button type="button" class="a11y-profile-card" data-profile="vision"><span class="a11y-ui-icon" aria-hidden="true"><i class="fa-solid fa-eye"></i></span>Low Vision</button>
                    <button type="button" class="a11y-profile-card" data-profile="blind"><span class="a11y-ui-icon" aria-hidden="true"><i class="fa-solid fa-wave-square"></i></span>Blind</button>
                    <button type="button" class="a11y-profile-card" data-profile="adhd"><span class="a11y-ui-icon" aria-hidden="true"><i class="fa-solid fa-bullseye"></i></span>ADHD</button>
                    <button type="button" class="a11y-profile-card" data-profile="motor"><span class="a11y-ui-icon" aria-hidden="true"><i class="fa-solid fa-wheelchair"></i></span>Motor Impaired</button>
                    <button type="button" class="a11y-profile-card" data-profile="color_blind"><span class="a11y-ui-icon" aria-hidden="true"><i class="fa-solid fa-circle-half-stroke"></i></span>Color Blind</button>
                    <button type="button" class="a11y-profile-card" data-profile="dyslexic"><span class="a11y-ui-icon" aria-hidden="true"><i class="fa-solid fa-font"></i></span>Dyslexia</button>
                </div>
            </div>
            <div class="a11y-widget-block">
                <p class="a11y-widget-label">Visual & Reading</p>
                <div class="a11y-tile-grid">
                    <div class="a11y-tile">
                        <p class="a11y-tile-title"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3a9 9 0 1 0 0 18V3Z"/></svg></span>Contrast</p>
                        <div class="a11y-chip-row" role="group" aria-label="Contrast modes">
                            <button type="button" class="a11y-chip" data-contrast-mode="normal">Light</button>
                            <button type="button" class="a11y-chip" data-contrast-mode="dark">Dark</button>
                        </div>
                    </div>
                    <div class="a11y-tile">
                        <p class="a11y-tile-title"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 3v18l5.8-5.8h4.4L9.9 9H15L4 3Z"/></svg></span>Cursor</p>
                        <div class="a11y-chip-row" role="group" aria-label="Cursor size">
                            <button type="button" class="a11y-chip" data-cursor-mode="default">Default</button>
                            <button type="button" class="a11y-chip" data-cursor-mode="medium">Medium</button>
                            <button type="button" class="a11y-chip" data-cursor-mode="large">Large</button>
                        </div>
                    </div>
                    <div class="a11y-tile">
                        <p class="a11y-tile-title"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 6h7v2H4V6Zm0 5h10v2H4v-2Zm0 5h7v2H4v-2Zm12-9h4v2h-4V7Zm0 8h4v2h-4v-2Z"/></svg></span>Font Size</p>
                        <div class="a11y-chip-row" role="group" aria-label="Font size controls">
                            <button type="button" class="a11y-chip" data-font-scale="0.95">A-</button>
                            <button type="button" class="a11y-chip" data-font-scale="1">A</button>
                            <button type="button" class="a11y-chip" data-font-scale="1.12">A+</button>
                            <button type="button" class="a11y-chip" data-font-scale="1.4">A++</button>
                            <button type="button" class="a11y-chip" data-font-scale="1.7">A+++</button>
                        </div>
                    </div>
                    <div class="a11y-tile">
                        <div class="a11y-inline-row">
                            <p class="a11y-tile-title mb-0"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 12a9 9 0 0 1 9-9 8.9 8.9 0 0 1 8.8 7h-2.1A6.9 6.9 0 0 0 12 5a7 7 0 0 0-6.9 6h2.4l-3.5 4-3.4-4H3Zm18 0h2.4l-3.5 4-3.4-4H19a7 7 0 0 1-6.9 7 6.9 6.9 0 0 1-6.7-5H3.3a8.9 8.9 0 0 0 8.8 7 9 9 0 0 0 9-9Z"/></svg></span>Screen Reader</p>
                            <button type="button" class="a11y-switch" id="a11yReaderToggle" aria-pressed="false">Off</button>
                        </div>
                        <div class="a11y-chip-row mt-2" role="group" aria-label="Screen reader pace">
                            <button type="button" class="a11y-chip" data-speech-rate="0.9">Slow</button>
                            <button type="button" class="a11y-chip" data-speech-rate="1.1">Normal</button>
                            <button type="button" class="a11y-chip" data-speech-rate="1.35">Fast</button>
                        </div>
                        <div class="a11y-chip-row mt-2" role="group" aria-label="Screen reader actions">
                            <button type="button" class="a11y-chip" id="a11yReadPage">Read Selection</button>
                            <button type="button" class="a11y-chip" id="a11yStopRead">Stop</button>
                        </div>
                        <p class="a11y-reader-note mb-0" id="a11yReaderStatus" aria-live="polite">Highlight text or tab to an element to hear it.</p>
                    </div>
                </div>
            </div>
            <div class="a11y-widget-block">
                <p class="a11y-widget-label">Language & Position</p>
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
                    <div class="a11y-tile">
                        <p class="a11y-tile-title"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 3h8v8H3V3Zm10 0h8v8h-8V3ZM3 13h8v8H3v-8Zm10 8v-8h8v8h-8Z"/></svg></span>Widget Placement</p>
                        <div class="a11y-chip-row" role="group" aria-label="Widget placement">
                            <button type="button" class="a11y-chip" data-widget-pos="br">Bottom Right</button>
                            <button type="button" class="a11y-chip" data-widget-pos="bl">Bottom Left</button>
                            <button type="button" class="a11y-chip" data-widget-pos="tr">Top Right</button>
                            <button type="button" class="a11y-chip" data-widget-pos="tl">Top Left</button>
                        </div>
                    </div>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary w-100" id="a11yReset">Reset Settings</button>
        </div>
    </div>
</aside>
<?php if ($serverA11yPayload !== null): ?>
<script>
window.serverA11ySettings = <?php echo json_encode($serverA11yPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
</script>
<?php endif; ?>
<script>
window.appCsrfToken = <?php echo json_encode(csrfToken(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
</script>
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
                    <a class="nav-link <?php echo $currentPage === 'about.php' ? 'active' : ''; ?>"
                        href="about.php">About Us</a>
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
                        <a class="nav-link dropdown-toggle <?php echo $isAdminArea ? 'active' : ''; ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false"
                           <?php echo $adminMessagesCount > 0 ? 'title="' . htmlspecialchars((string)$adminMessagesCount) . ' message(s) in inbox"' : ''; ?>>
                            Admin Dashboard
                            <?php if ($adminMessagesCount > 0): ?>
                                <span class="nav-alert-dot" aria-hidden="true"></span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="admin_dashboard.php">Overview</a></li>
                            <li><a class="dropdown-item" href="admin_dashboard_users.php">Users</a></li>
                            <li><a class="dropdown-item" href="admin_dashboard_rooms.php">Rooms</a></li>
                            <li><a class="dropdown-item" href="admin_dashboard_bookings.php">Bookings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item d-flex justify-content-between align-items-center" href="admin_dashboard_messages.php"
                                   <?php echo $adminMessagesCount > 0 ? 'data-bs-toggle="tooltip" data-bs-placement="right" title="' . htmlspecialchars((string)$adminMessagesCount) . ' message(s) available"' : ''; ?>>
                                    <span>Messages</span>
                                    <?php if ($adminMessagesCount > 0): ?>
                                        <span class="nav-alert-count"><?php echo (int) $adminMessagesCount; ?></span>
                                    <?php endif; ?>
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul> 
            <div class="d-flex flex-column flex-lg-row gap-2 mt-3 mt-lg-0">
                <?php if ($loggedIn): ?>
                    <div class="nav-account-chip" aria-label="Current signed in account">
                        <span class="nav-account-role"><?php echo htmlspecialchars($accountRoleLabel); ?></span>
                        <span class="nav-account-name"><?php echo htmlspecialchars($accountDisplayName); ?></span>
                    </div>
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
