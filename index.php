<?php 
declare(strict_types=1); 
require_once "inc/db_functions.php";

$allRooms = getAllRooms();
$featuredRooms = array_filter($allRooms, function($room) {
    return $room['status'] === 'available';
});

// If you only have 2 or 3 rooms, the screen might look empty during the scroll.
// This quick PHP trick ensures we always have enough items to fill a wide screen.
$displayRooms = $featuredRooms;
while (count($displayRooms) < 6 && count($displayRooms) > 0) {
    $displayRooms = array_merge($displayRooms, $featuredRooms);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SIT Facility Booking</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/main.css?v=2">
</head>

<body>
    <?php include "inc/nav.inc.php"; ?>
    <?php include "inc/header.inc.php"; ?>

    <a href="#mainContent" class="visually-hidden-focusable">Skip to main content</a>

    <main id="mainContent">
        <section id="rooms" class="py-5">
            <div class="container d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <h2 class="mb-0">Featured Rooms & Services</h2>
                <a href="dashboard.php" class="btn btn-dark">Explore Availability</a>
            </div>
            
            <?php if (count($displayRooms) > 0): ?>
                <div class="infinite-slider-wrapper">
                    <div class="infinite-slider-track">
                        
                        <div class="slider-group">
                            <?php foreach ($displayRooms as $room): ?>
                                <a href="book_room.php?id=<?php echo $room['id']; ?>" class="card border-0 shadow-sm slider-card">
                                    <img src="<?php echo htmlspecialchars($room['image_url']); ?>" 
                                         class="card-img-top" 
                                         alt="<?php echo htmlspecialchars($room['image_alt']); ?>">
                                    <div class="card-body">
                                        <h3 class="h5 mb-2"><?php echo htmlspecialchars($room['name']); ?></h3>
                                        <p class="text-muted small mb-3 text-truncate"><?php echo htmlspecialchars($room['description']); ?></p>
                                        
                                        <div class="d-flex flex-wrap gap-2">
                                            <span class="badge bg-light text-dark border">Up to <?php echo $room['capacity']; ?> pax</span>
                                            <span class="badge bg-light text-dark border">$<?php echo $room['hourly_rate']; ?>/hr</span>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>

                        <div class="slider-group">
                            <?php foreach ($displayRooms as $room): ?>
                                <a href="book_room.php?id=<?php echo $room['id']; ?>" class="card border-0 shadow-sm slider-card">
                                    <img src="<?php echo htmlspecialchars($room['image_url']); ?>" 
                                         class="card-img-top" 
                                         alt="<?php echo htmlspecialchars($room['image_alt']); ?>">
                                    <div class="card-body">
                                        <h3 class="h5 mb-2"><?php echo htmlspecialchars($room['name']); ?></h3>
                                        <p class="text-muted small mb-3 text-truncate"><?php echo htmlspecialchars($room['description']); ?></p>
                                        
                                        <div class="d-flex flex-wrap gap-2">
                                            <span class="badge bg-light text-dark border">Up to <?php echo $room['capacity']; ?> pax</span>
                                            <span class="badge bg-light text-dark border">$<?php echo $room['hourly_rate']; ?>/hr</span>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>

                    </div>
                </div>
                <?php else: ?>
                <div class="container">
                    <div class="alert alert-info">No rooms are currently available. Check back soon!</div>
                </div>
            <?php endif; ?>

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

    <?php include "inc/footer.inc.php"; ?>

</body>
</html>