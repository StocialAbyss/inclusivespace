<?php declare(strict_types=1); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SIT Facility Booking</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/main.css">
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
                <h2 class="mb-0">Featured Rooms & Services</h2>
                <a href="dashboard.php" class="btn btn-dark">Explore Availability</a>
            </div>
            <div class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <article class="card section-card h-100">
                        <img src="assets/images/summit_room.avif"
                            class="card-img-top" alt="Modern conference room with big screen">
                        <div class="card-body">
                            <h3 class="h5">Summit Room</h3>
                            <p class="mb-3">Spacious meeting space for workshops and board meetings.</p>
                            <span class="badge tag">Up to 20 pax</span>
                            <span class="badge tag">$65/hr</span>
                            <span class="badge tag">Projector</span>
                        </div>
                    </article>
                </div>
                <div class="col-md-6 col-lg-4">
                    <article class="card section-card h-100">
                        <img src="assets/images/huddle_room.jpg"
                            class="card-img-top" alt="Small huddle room with video conferencing setup">
                        <div class="card-body">
                            <h3 class="h5">Huddle Room</h3>
                            <p class="mb-3">Ideal for interviews, quick standups, and hybrid meetings.</p>
                            <span class="badge tag">Up to 6 pax</span>
                            <span class="badge tag">$28/hr</span>
                            <span class="badge tag">Video Call Kit</span>
                        </div>
                    </article>
                </div>
                <div class="col-md-6 col-lg-4">
                    <article class="card section-card h-100">
                        <img src="assets/images/studio_classroom.jpg"
                            class="card-img-top" alt="Training room with rows of seats and whiteboard">
                        <div class="card-body">
                            <h3 class="h5">Studio Classroom</h3>
                            <p class="mb-3">Built for training sessions, demos, and course delivery.</p>
                            <span class="badge tag">Up to 30 pax</span>
                            <span class="badge tag">$80/hr</span>
                            <span class="badge tag">Whiteboard + Audio</span>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section id="about" class="py-5 bg-white border-top border-bottom">
            <div class="container">
                <div class="row g-4 align-items-center">
                    <div class="col-lg-7">
                        <h2>About Nimbus Rooms</h2>
                        <p class="lead mb-3">Nimbus Rooms is a workspace provider focused on flexible bookings for students, teams, and startups.</p>
                        <p class="mb-0">Our platform allows you to discover and reserve rooms/workspaces and manage your booking history</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <?php
        include "inc/footer.inc.php";
    ?>

</body>

</html>
