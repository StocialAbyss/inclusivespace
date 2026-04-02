<?php
declare(strict_types=1);
require_once "inc/database.php";

$featuredRooms = getFeaturedRooms(9);

$featuredSlidesDesktop = array_chunk($featuredRooms, 3);
$featuredSlidesMobile = array_chunk($featuredRooms, 1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>InclusiveSpace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/main.css">
</head>

<body>
    <nav aria-label="Skip navigation">
        <a href="#mainContent" class="visually-hidden-focusable">Skip to main content</a>
    </nav>
    <?php
        include "inc/nav.inc.php";
    ?>

    <?php
        include "inc/header.inc.php";
    ?>

    <main id="mainContent">
        <section id="rooms" class="container py-5">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <h2 class="mb-0">Featured Rooms</h2>
                <a href="room_booking.php" class="btn btn-dark">Explore Availability</a>
            </div>
            
            <?php if (count($featuredRooms) > 0): ?>

                <div id="carouselDesktop" class="carousel slide mb-4 featured-carousel d-none d-md-block" data-bs-ride="carousel" data-bs-interval="4000">
                    <div class="carousel-inner">
                        <?php foreach ($featuredSlidesDesktop as $slideIndex => $slideItems): ?>
                            <div class="carousel-item <?php echo $slideIndex === 0 ? "active" : ""; ?>">
                                <div class="row g-4">
                                    <?php foreach ($slideItems as $room): ?>
                                        <div class="col-md-4">
                                            <article class="card section-card h-100">
                                                <?php $equipmentList = array_filter(array_map("trim", explode(",", (string) $room["equipment"]))); ?>
                                                <img src="<?php echo htmlspecialchars((string) $room["image_url"]); ?>" class="card-img-top" alt="<?php echo htmlspecialchars((string) ($room["image_alt"] ?? $room["name"])); ?>">
                                                <div class="card-body">
                                                    <p class="small text-uppercase fw-semibold text-muted mb-2">Room</p>
                                                    <h3 class="h5">
                                                        <a href="book_room.php?room_id=<?php echo (int) $room["id"]; ?>" class="text-decoration-none text-dark stretched-link">
                                                            <?php echo htmlspecialchars((string) $room["name"]); ?>
                                                        </a>
                                                    </h3>
                                                    <p class="mb-3"><?php echo htmlspecialchars((string) ($room["description"] ?? "")); ?></p>
                                                    <span class="badge tag">Up to <?php echo (int) $room["capacity"]; ?> pax</span>
                                                    <span class="badge tag">$<?php echo number_format((float) $room["hourly_rate"], 2); ?>/hr</span>
                                                    <?php if (count($equipmentList) > 0): ?>
                                                        <span class="badge tag"><?php echo htmlspecialchars($equipmentList[0]); ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </article>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button class="carousel-control-prev" type="button" data-bs-target="#carouselDesktop" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Previous</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#carouselDesktop" data-bs-slide="next">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Next</span>
                    </button>
                </div>

                <div id="carouselMobile" class="carousel slide mb-4 featured-carousel d-block d-md-none" data-bs-ride="carousel" data-bs-interval="4000">
                    <div class="carousel-inner pb-3">
                        <?php foreach ($featuredSlidesMobile as $slideIndex => $slideItems): ?>
                            <div class="carousel-item <?php echo $slideIndex === 0 ? "active" : ""; ?>">
                                <div class="row g-4">
                                    <?php foreach ($slideItems as $room): ?>
                                        <div class="col-12">
                                            <article class="card section-card h-100">
                                                <?php $equipmentList = array_filter(array_map("trim", explode(",", (string) $room["equipment"]))); ?>
                                                <img src="<?php echo htmlspecialchars((string) $room["image_url"]); ?>" class="card-img-top" alt="<?php echo htmlspecialchars((string) ($room["image_alt"] ?? $room["name"])); ?>">
                                                <div class="card-body">
                                                    <p class="small text-uppercase fw-semibold text-muted mb-2">Room</p>
                                                    <h4 class="h5">
                                                        <a href="book_room.php?room_id=<?php echo (int) $room["id"]; ?>" class="text-decoration-none text-dark stretched-link">
                                                            <?php echo htmlspecialchars((string) $room["name"]); ?>
                                                        </a>
                                                    </h4>
                                                    <p class="mb-3"><?php echo htmlspecialchars((string) ($room["description"] ?? "")); ?></p>
                                                    <span class="badge tag">Up to <?php echo (int) $room["capacity"]; ?> pax</span>
                                                    <span class="badge tag">$<?php echo number_format((float) $room["hourly_rate"], 2); ?>/hr</span>
                                                    <?php if (count($equipmentList) > 0): ?>
                                                        <span class="badge tag"><?php echo htmlspecialchars($equipmentList[0]); ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </article>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button class="carousel-control-prev" type="button" data-bs-target="#carouselMobile" data-bs-slide="prev" style="left: -15px;">
                        <span class="carousel-control-prev-icon" aria-hidden="true" style="filter: invert(1);"></span>
                        <span class="visually-hidden">Previous</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#carouselMobile" data-bs-slide="next" style="right: -15px;">
                        <span class="carousel-control-next-icon" aria-hidden="true" style="filter: invert(1);"></span>
                        <span class="visually-hidden">Next</span>
                    </button>
                </div>

            <?php else: ?>
                <div class="alert alert-warning mb-4">No rooms available right now. Please check back soon.</div>
            <?php endif; ?>
        </section>

        <section id="how-booking-works" class="container py-5">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h2 class="mb-1">How Booking Works</h2>
                    <p class="text-muted mb-0">A simple 4-step flow to help users reserve an accessible room confidently.</p>
                </div>
                <a href="room_booking.php" class="btn btn-dark">Start Booking</a>
            </div>
            <div class="card section-card mb-4">
                <div class="card-body">
                    <h3 class="h5 mb-2">Save Accessibility Profile for Future Visits</h3>
                    <p class="mb-2">Users can select an accessibility profile during registration and fine-tune settings from the profile page.</p>
                    <p class="mb-0">Your selected options are saved to your account, so when you log in again, your preferred contrast mode, reading support, cursor style, and other accessibility settings are already applied.</p>
                </div>
            </div>
            <div class="booking-timeline mb-4" role="group" aria-label="Booking steps timeline">
                <article class="card section-card booking-step-card booking-timeline-item">
                    <div class="card-body">
                        <span class="booking-step-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M3 5h18v2H3V5Zm2 4h14v10H5V9Zm2 2v6h10v-6H7Z"/></svg>
                        </span>
                        <p class="small text-uppercase fw-semibold text-muted mb-2">Step 1</p>
                        <h3 class="h5">Browse Rooms</h3>
                        <p class="mb-3">Use filters to find rooms by capacity, equipment, and accessibility features.</p>
                        <div class="timeline-image-frame" data-step="1" role="img" aria-label="Browse rooms walkthrough image">
                            <img
                                src="assets/images/browse_rooms_normal.png"
                                alt="Browse rooms image"
                                class="timeline-card-img contrast-aware-image"
                                data-normal-src="assets/images/browse_rooms_normal.png"
                                data-dark-src="assets/images/browse_rooms_dark.png"
                                data-high-src="assets/images/browse_rooms_high.png"
                                data-inverted-src="assets/images/browse_rooms_inverted.png">
                        </div>
                    </div>
                </article>
                <article class="card section-card booking-step-card booking-timeline-item">
                    <div class="card-body">
                        <span class="booking-step-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M7 2h2v2h6V2h2v2h3v18H4V4h3V2Zm11 8H6v10h12V10Z"/></svg>
                        </span>
                        <p class="small text-uppercase fw-semibold text-muted mb-2">Step 2</p>
                        <h3 class="h5">Pick Date & Time</h3>
                        <p class="mb-3">Select available slots and avoid conflicts with real-time booking availability.</p>
                        <div class="timeline-image-frame" data-step="2" role="img" aria-label="Book rooms timeline image">
                            <img
                                src="assets/images/book_rooms_normal.png"
                                alt="Book rooms image"
                                class="timeline-card-img contrast-aware-image"
                                data-normal-src="assets/images/book_rooms_normal.png"
                                data-dark-src="assets/images/book_rooms_dark.png"
                                data-high-src="assets/images/book_rooms_high.png"
                                data-inverted-src="assets/images/book_rooms_inverted.png">
                        </div>
                    </div>
                </article>
                <article class="card section-card booking-step-card booking-timeline-item">
                    <div class="card-body">
                        <span class="booking-step-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M12 2 2 7l10 5 8-4v6h2V7L12 2Zm-6 9v5l6 3 6-3v-5l-6 3-6-3Z"/></svg>
                        </span>
                        <p class="small text-uppercase fw-semibold text-muted mb-2">Step 3</p>
                        <h3 class="h5">Confirm Details</h3>
                        <p class="mb-3">Review room details, pricing, and accessibility support before submission.</p>
                        <div class="timeline-image-frame" data-step="3" role="img" aria-label="Book rooms confirmation image">
                            <img
                                src="assets/images/confirm_booking_normal.png"
                                alt="Confirm booking image"
                                class="timeline-card-img contrast-aware-image"
                                data-normal-src="assets/images/confirm_booking_normal.png"
                                data-dark-src="assets/images/confirm_booking_dark.png"
                                data-high-src="assets/images/confirm_booking_high.png"
                                data-inverted-src="assets/images/confirm_booking_inverted.png">
                        </div>
                    </div>
                </article>
                <article class="card section-card booking-step-card booking-timeline-item">
                    <div class="card-body">
                        <span class="booking-step-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M20 6h-3.2A5 5 0 0 0 7.2 6H4v16h16V6Zm-8-2a3 3 0 0 1 2.8 2H9.2A3 3 0 0 1 12 4Zm6 16H6V8h12v12Z"/></svg>
                        </span>
                        <p class="small text-uppercase fw-semibold text-muted mb-2">Step 4</p>
                        <h3 class="h5">Manage Booking</h3>
                        <p class="mb-3">Track upcoming reservations in your dashboard and update when needed.</p>
                        <div class="timeline-image-frame" data-step="4" role="img" aria-label="Manage booking image">
                            <img
                                src="assets/images/manage_bookings_normal.png"
                                alt="Manage bookings image"
                                class="timeline-card-img contrast-aware-image"
                                data-normal-src="assets/images/manage_bookings_normal.png"
                                data-dark-src="assets/images/manage_bookings_dark.png"
                                data-high-src="assets/images/manage_bookings_high.png"
                                data-inverted-src="assets/images/manage_bookings_inverted.png">
                        </div>
                    </div>
                </article>
            </div>
        </section>
    </main>

    <?php
        include "inc/footer.inc.php";
    ?>
    <script>
    (() => {
        const html = document.documentElement;
        const imgs = document.querySelectorAll(".contrast-aware-image");
        if (!imgs.length) return;

        const resolveMode = () => {
            if (html.classList.contains("a11y-invert")) return "inverted";
            if (html.classList.contains("a11y-contrast")) return "high";
            if (html.classList.contains("a11y-dark")) return "dark";
            return "normal";
        };

        const syncImages = () => {
            const mode = resolveMode();
            imgs.forEach((img) => {
                const nextSrc = img.dataset[`${mode}Src`];
                if (nextSrc && img.getAttribute("src") !== nextSrc) {
                    img.setAttribute("src", nextSrc);
                }
            });
        };

        syncImages();
        window.addEventListener("a11yModeChanged", syncImages);
        window.addEventListener("a11yContrastChanged", syncImages);
        new MutationObserver(syncImages).observe(html, { attributes: true, attributeFilter: ["class"] });
    })();
    </script>

</body>

</html>
