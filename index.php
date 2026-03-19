<?php
declare(strict_types=1);
require_once "inc/database.php";

$featuredRooms = getFeaturedRooms(9);
$featuredSlides = array_chunk($featuredRooms, 3);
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
    <link rel="stylesheet" href="assets/css/chatbot.css">
</head>

<body>
    <?php
        include "inc/nav.inc.php";
    ?>

    <?php
        include "inc/header.inc.php";
    ?>

    <a href="#mainContent" class="visually-hidden-focusable">Skip to main content</a>

    <main id="mainContent">
        <section id="rooms" class="container py-5">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <h2 class="mb-0">Featured Rooms</h2>
                <a href="room_booking.php" class="btn btn-dark">Explore Availability</a>
            </div>
            <?php if (count($featuredSlides) > 0): ?>
                <div id="featuredHighlightsCarousel" class="carousel slide mb-4 featured-carousel" data-bs-ride="carousel" data-bs-interval="3000" data-bs-pause="hover">
                    <div class="carousel-inner">
                        <?php foreach ($featuredSlides as $slideIndex => $slideItems): ?>
                            <div class="carousel-item <?php echo $slideIndex === 0 ? "active" : ""; ?>">
                                <div class="row g-4">
                                    <?php foreach ($slideItems as $room): ?>
                                        <div class="col-md-6 col-lg-4">
                                            <article class="card section-card h-100">
                                                <?php $equipmentList = array_filter(array_map("trim", explode(",", (string) $room["equipment"]))); ?>
                                                <img src="<?php echo htmlspecialchars((string) $room["image_url"]); ?>"
                                                    class="card-img-top"
                                                    alt="<?php echo htmlspecialchars((string) ($room["image_alt"] ?? $room["name"])); ?>">
                                                <div class="card-body">
                                                    <p class="small text-uppercase fw-semibold text-muted mb-2">Room</p>
                                                    <h4 class="h5"><?php echo htmlspecialchars((string) $room["name"]); ?></h4>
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
                    <button class="carousel-control-prev" type="button" data-bs-target="#featuredHighlightsCarousel" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Previous</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#featuredHighlightsCarousel" data-bs-slide="next">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Next</span>
                    </button>
                </div>
            <?php else: ?>
                <div class="alert alert-warning mb-4">No rooms available right now. Please check back soon.</div>
            <?php endif; ?>
        </section>

        <section id="about" class="py-5 bg-white border-top border-bottom">
            <div class="container">
                <div class="row g-4 align-items-center">
                    <div class="col-lg-7">
                        <h2>About InclusiveSpace</h2>
                        <p class="lead mb-3">InclusiveSpace provides accessible rooms and workspaces designed for people with diverse mobility, sensory, and communication needs.</p>
                        <p class="mb-0">Use filters to find wheelchair-friendly rooms, quiet spaces, hearing assistance, and other accessibility features tailored to every user.</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <?php include "inc/chatbot.inc.php"; ?>

    <?php
        include "inc/footer.inc.php";
    ?>
    <script src="assets/js/chatbot.js" defer></script>

</body>

</html>
