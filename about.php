<?php
declare(strict_types=1);
require_once "inc/auth.php";
require_once "inc/database.php";
$currentPage = 'about.php';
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

<body class="about-page">
    <nav aria-label="Skip navigation">
        <a href="#mainContent" class="visually-hidden-focusable">Skip to main content</a>
    </nav>

    <?php include "inc/nav.inc.php"; ?>

    <header class="about-hero py-5">
        <div class="container py-4 text-center">
            <p class="about-hero-kicker mb-2">Our Mission</p>
            <h1 class="about-hero-title fw-bold mb-3">Inclusive Access First</h1>
            <p class="about-hero-lead lead mx-auto mb-0">
                We believe that finding an accessible space should not be a challenge. InclusiveSpace is built to make room booking cleaner, smarter, and genuinely accessible for everyone.
            </p>
        </div>
    </header>

    <main id="mainContent">
        <section class="container py-5">
            <div class="row g-5 align-items-center">
                <div class="col-lg-6">
                    <article class="card section-card border-0 h-100 about-content-card">
                        <div class="card-body p-4 p-md-5">
                            <h2 class="mb-3">Bridging the Accessibility Gap</h2>
                            <p>Traditional booking platforms often overlook mobility, sensory, and communication needs. It can be hard to verify if a room truly supports your requirements before arrival.</p>
                            <p class="mb-0"><strong>Our solution:</strong> InclusiveSpace helps users quickly identify sensory-friendly, wheelchair-accessible, and assistive-tech-ready rooms while keeping accessibility options integrated into the booking flow.</p>
                        </div>
                    </article>
                </div>
                <div class="col-lg-6">
                    <article class="card section-card border-0 h-100 about-values-card">
                        <div class="card-body p-4 p-md-5">
                            <h3 class="h5 mb-3">Core Values</h3>
                            <ul class="list-unstyled mb-0 about-values-list">
                                <li class="mb-3">
                                    <strong>Transparency</strong>
                                    <span>Detailed maintenance notes keep expectations clear before booking.</span>
                                </li>
                                <li class="mb-3">
                                    <strong>Universal Design</strong>
                                    <span>The interface adapts with contrast modes, reading aids, and screen reader support.</span>
                                </li>
                                <li class="mb-0">
                                    <strong>Empowerment</strong>
                                    <span>Saved accessibility profiles restore user preferences every time they log in.</span>
                                </li>
                            </ul>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section class="about-contact-band py-5 border-top border-bottom">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="text-center mb-4">
                            <h2>Get In Touch</h2>
                            <p class="about-contact-subtitle">Have a question about room accessibility features or need support? Send us a message.</p>
                        </div>

                        <div class="card shadow-sm border-0 about-contact-card">
                            <div class="card-body p-4 p-md-5">
                                <form action="actions/contact/process_contact.php" method="POST">
                                    <?php echo csrfInput(); ?>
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
