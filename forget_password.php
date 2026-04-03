<?php
declare(strict_types=1);
require_once "inc/auth.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Forgot Password | InclusiveSpace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/main.css">
</head>
<body class="bg-light">
    <?php include "inc/nav.inc.php"; ?>

    <main id="mainContent" class="container py-5">
        <nav aria-label="Skip navigation">
            <a href="#mainContent" class="visually-hidden-focusable">
                Skip to main content
            </a>
        </nav>
        <div class="row justify-content-center align-items-center" style="min-height:60vh;">
            <div class="col-lg-10">
                <div class="card border-0 shadow-sm overflow-hidden">
                    <div class="row g-0">
                        <!-- Left brand panel -->
                        <div class="col-md-5 d-none d-md-flex flex-column justify-content-center text-white p-5" style="background:linear-gradient(135deg,#0f1b2d 0%,#1d3557 60%,#2c4a74 100%);">
                            <h2 class="fw-bold mb-3">Reset your password</h2>
                            <p class="mb-4 opacity-75">Enter your registered email and we'll send you a one-time password to reset your credentials.</p>
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="#f4a261" viewBox="0 0 16 16"><path d="M8 1a2 2 0 0 1 2 2v4H6V3a2 2 0 0 1 2-2zm3 6V3a3 3 0 0 0-6 0v4a2 2 0 0 0-2 2v5a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2z"/></svg>
                                <small>Secure OTP verification</small>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="#f4a261" viewBox="0 0 16 16"><path d="M0 4a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V4Zm2-1a1 1 0 0 0-1 1v.217l7 4.2 7-4.2V4a1 1 0 0 0-1-1H2Zm13 2.383-4.708 2.825L15 11.105V5.383Zm-.034 6.876-5.64-3.471L8 9.583l-1.326-.795-5.64 3.47A1 1 0 0 0 2 13h12a1 1 0 0 0 .966-.741ZM1 11.105l4.708-2.897L1 5.383v5.722Z"/></svg>
                                <small>Check your email for the OTP</small>
                            </div>
                        </div>

                        <!-- Right form panel -->
                        <div class="col-md-7">
                            <div class="p-4 p-md-5">
                                <div class="mb-4">
                                    <h1 class="h3 fw-bold mb-1">Forgot password?</h1>
                                    <p class="text-muted small mb-0">Enter the email address associated with your account.</p>
                                </div>

                                <?php if (isset($_GET['error'])): ?>
                                    <div class="alert alert-danger small py-2">
                                        <?php
                                        $err = $_GET['error'];
                                        if ($err === 'not_found') echo 'No account found with that email address.';
                                        elseif ($err === 'invalid_email') echo 'Please enter a valid email address.';
                                        else echo 'An error occurred. Please try again.';
                                        ?>
                                    </div>
                                <?php endif; ?>

                                <form action="actions/auth/process_forgot_password.php" method="post" novalidate>
                                    <fieldset class="border-0 p-0 m-0">
                                        <?php echo csrfInput(); ?>
                                        <legend class="visually-hidden">Forgot password</legend>
                                        <div class="mb-3">
                                            <label for="email" class="form-label small fw-semibold">Email address</label>
                                            <input type="email" class="form-control" id="email" name="email" placeholder="john@example.com" required>
                                            <div class="invalid-feedback">Please enter a valid email address.</div>
                                        </div>
                                        <div class="d-grid mb-3">
                                            <button type="submit" class="btn btn-dark py-2">Send OTP</button>
                                        </div>
                                    </fieldset>
                                </form>
                                <div class="text-center">
                                    <p class="small text-muted mb-0">Remember your password? <a href="login.php" class="text-decoration-none fw-semibold" style="color:var(--brand-mid);">Sign in</a></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include "inc/footer.inc.php"; ?>

    <script>
    (() => {
        const forms = document.querySelectorAll('form');
        forms.forEach(form => {
            form.addEventListener('submit', event => {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            });
        });
    })();
    </script>
</body>
</html>
