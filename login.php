<?php declare(strict_types=1); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | InclusiveSpace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/main.css">
</head>
<body class="bg-light">
    <?php include "inc/nav.inc.php"; ?>

    <a href="#mainContent" class="visually-hidden-focusable">Skip to main content</a>

    <main id="mainContent" class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4 p-md-5">
                        <h1 class="h3 mb-3">Welcome back</h1>
                        <p class="text-muted">Sign in to manage your room bookings.</p>
                        <form action="actions/auth/process_login.php" method="post" novalidate>
                            <fieldset class="border-0 p-0 m-0">
                                <legend class="visually-hidden">Login details</legend>
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password</label>
                                    <input type="password" class="form-control" id="password" name="password" minlength="8" required>
                                </div>
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-dark">Log In</button>
                                </div>
                            </fieldset>
                        </form>
                        <p class="small text-muted mt-3 mb-0">No account yet? <a href="register.php">Create one</a>.</p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include "inc/footer.inc.php"; ?>
</body>
</html>
