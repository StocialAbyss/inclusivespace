<?php
declare(strict_types=1);
require_once "inc/database.php";
$currentPage = 'about.php'; // For potential nav highlighting
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>About Us - InclusiveSpace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/main.css">
</head>

<body>
    <nav aria-label="Skip navigation">
        <a href="#mainContent" class="visually-hidden-focusable">Skip to main content</a>
    </nav>
    
    <?php include "inc/nav.inc.php"; ?>

    <header class="bg-dark text-white py-5">
        <div class="container py-4 text-center">
            <p class="text-uppercase fw-semibold text-muted mb-2">Our Mission</p>
            <h1 class="fw-bold mb-3">Inclusive Access First</h1>
            <p class="lead mx-auto" style="max-width: 700px;">
                We believe that finding an accessible space shouldn't be a challenge. InclusiveSpace is dedicated to providing room booking with a cleaner, smarter, and truly accessible experience for everyone.
            </p>
        </div>
    </header>

    <main id="mainContent">
        <section class="container py-5">
            <div class="row g-5 align-items-center">
                <div class="col-lg-6">
                    <h2 class="mb-4">Bridging the Accessibility Gap</h2>
                    <p>Traditional booking platforms often overlook diverse mobility, sensory, and communication needs. It can be incredibly difficult to know if a room truly accommodates specific requirements before you arrive.</p>
                    <p><strong>Our Solution:</strong> We have built a platform that allows you to easily find sensory-friendly environments, wheelchair-accessible rooms, and spaces equipped with specific assistive technologies. We integrate support features directly into your booking journey.</p>
                </div>
                <div class="col-lg-6">
                    <div class="card bg-light border-0 p-4">
                        <h3 class="h5 mb-3">Core Values</h3>
                        <ul class="list-unstyled mb-0">
                            <li class="mb-3">
                                <strong>✓ Radical Transparency</strong><br>
                                <span class="text-muted">We provide detailed, up-to-date maintenance notes for all rooms so you know exactly what to expect.</span>
                            </li>
                            <li class="mb-3">
                                <strong>✓ Universal Design</strong><br>
                                <span class="text-muted">Our interface itself adapts to you—featuring contrast modes, dyslexia-friendly reading, and screen-reader tools.</span>
                            </li>
                            <li>
                                <strong>✓ Empowerment</strong><br>
                                <span class="text-muted">Saving your accessibility profile means your preferences are ready the moment you log in.</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <section class="bg-light py-5 border-top border-bottom">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="text-center mb-4">
                            <h2>Get In Touch</h2>
                            <p class="text-muted">Have a question about a room's accessibility features or need support? Send us a message.</p>
                        </div>
                        
                        <div class="card shadow-sm border-0">
                            <div class="card-body p-4 p-md-5">
                                <form action="actions/contact/process_contact.php" method="POST">
                                    <div style="display: none;" aria-hidden="true">
                                        <label for="website_url">Website URL</label>
                                        <input type="text" id="website_url" name="website_url" tabindex="-1" autocomplete="off">
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label for="contactName" class="form-label">Full Name</label>
                                            <input type="text" class="form-control" id="contactName" name="name" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="contactEmail" class="form-label">Email Address</label>
                                            <input type="email" class="form-control" id="contactEmail" name="email" required>
                                        </div>
                                        <div class="col-12">
                                            <label for="contactSubject" class="form-label">Subject</label>
                                            <input type="text" class="form-control" id="contactSubject" name="subject" required>
                                        </div>
                                        <div class="col-12">
                                            <label for="contactMessage" class="form-label">Message</label>
                                            <textarea class="form-control" id="contactMessage" name="message" rows="5" required></textarea>
                                        </div>
                                        <div class="col-12 mt-4 text-end">
                                            <button type="submit" class="btn btn-dark px-4">Send Message</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <?php include "inc/footer.inc.php"; ?>

</body>
</html>