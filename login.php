<?php
declare(strict_types=1);
require_once "inc/auth.php";
?>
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
                        <div class="col-md-5 d-none d-md-flex flex-column justify-content-center text-white p-5 auth-side-panel">
                            <h2 class="fw-bold mb-3">Welcome back</h2>
                            <p class="mb-4 auth-side-subtitle">Sign in to manage your accessible room bookings and reservations.</p>
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="#f4a261" viewBox="0 0 16 16"><path d="M8 0a8 8 0 1 0 0 16A8 8 0 0 0 8 0zm3.5 7.5h-3v3a.5.5 0 0 1-1 0v-3h-3a.5.5 0 0 1 0-1h3v-3a.5.5 0 0 1 1 0v3h3a.5.5 0 0 1 0 1z"/></svg>
                                <small>Browse &amp; book rooms instantly</small>
                            </div>
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="#f4a261" viewBox="0 0 16 16"><path d="M11 6a3 3 0 1 1-6 0 3 3 0 0 1 6 0z"/><path d="M2 0a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V2a2 2 0 0 0-2-2H2zm12 1a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1v-1c0-1-1-4-6-4s-6 3-6 4v1a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h12z"/></svg>
                                <small>Manage bookings from your dashboard</small>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="#f4a261" viewBox="0 0 16 16"><path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16zm.93-9.412-1 4.705c-.07.34.029.533.304.533.194 0 .487-.07.686-.246l-.088.416c-.287.346-.92.598-1.465.598-.703 0-1.002-.422-.808-1.319l.738-3.468c.064-.293.006-.399-.287-.399l-.451.003.082-.381 1.97-.413h.32L8.93 6.588zM8 5.5a1 1 0 1 1 0-2 1 1 0 0 1 0 2z"/></svg>
                                <small>Accessible spaces for everyone</small>
                            </div>
                        </div>

                        <div class="col-md-7">
                            <div class="p-4 p-md-5">
                                <div class="mb-4">
                                    <h1 class="h3 fw-bold mb-1">Sign in</h1>
                                    <p class="text-muted small mb-0">Enter your credentials to access your account.</p>
                                </div>

                                <?php if (isset($_GET['error'])): ?>
                                    <div class="alert alert-danger small py-2">
                                        <?php
                                        $err = $_GET['error'];
                                        if ($err === 'login_required') echo 'Please log in to access that page.';
                                        elseif ($err === 'admin_required') echo 'Admin access required.';
                                        else echo 'An error occurred. Please try again.';
                                        ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (isset($_GET['success']) && $_GET['success'] === 'password_reset'): ?>
                                    <div class="alert alert-success small py-2">Password reset successfully. Please log in with your new password.</div>
                                <?php endif; ?>

                                <form action="actions/auth/process_login.php" method="post" novalidate>
                                    <fieldset class="border-0 p-0 m-0">
                                        <?php echo csrfInput(); ?>
                                        <legend class="visually-hidden">Login details</legend>
                                        <div class="mb-3">
                                            <label for="email" class="form-label small fw-semibold">Email address</label>
                                            <input type="email" class="form-control" id="email" name="email" placeholder="john@example.com" required>
                                            <div class="invalid-feedback">Please enter a valid email address.</div>
                                        </div>
                                        <div class="mb-3">
                                            <label for="password" class="form-label small fw-semibold">Password</label>
                                            <div class="input-group">
                                                <input type="password" class="form-control" id="password" name="password" minlength="8" maxlength="45" required>
                                                <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('password', this)" aria-label="Toggle password visibility">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                                                        <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8zM1.173 8a13.133 13.133 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.133 13.133 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5c-2.12 0-3.879-1.168-5.168-2.457A13.134 13.134 0 0 1 1.172 8z"/>
                                                        <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zM4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0z"/>
                                                    </svg>
                                                </button>
                                            </div>
                                            <div class="invalid-feedback">Password is required (minimum 8 characters).</div>
                                        </div>
                                        <div class="d-grid mb-3">
                                            <button type="submit" class="btn btn-dark py-2">Log In</button>
                                        </div>
                                    </fieldset>
                                </form>
                                <div class="text-center">
                                    <p class="small text-muted mb-1"><a href="forget_password.php" class="text-decoration-none" style="color:var(--brand-mid);">Forgot password?</a></p>
                                    <p class="small text-muted mb-0">No account yet? <a href="register.php" class="text-decoration-none fw-semibold" style="color:var(--brand-mid);">Create one</a></p>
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

        // Real-time validation for the password field
        const passwordInput = document.getElementById('password');
        if (passwordInput) {
            passwordInput.addEventListener('input', function() {
                if (this.value.length >= 8) {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                } else {
                    this.classList.remove('is-valid');
                    this.classList.add('is-invalid');
                }
            });
        }
    })();

    // Password visibility toggle
    function togglePassword(fieldId, btn) {
        const input = document.getElementById(fieldId);
        if (input.type === 'password') {
            input.type = 'text';
            btn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M13.359 11.238C15.06 9.72 16 8 16 8s-3-5.5-8-5.5a7.028 7.028 0 0 0-2.79.588l.77.771A5.944 5.944 0 0 1 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.134 13.134 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755-.165.165-.337.328-.517.486l.708.709z"/><path d="M11.297 9.176a3.5 3.5 0 0 0-4.474-4.474l.823.823a2.5 2.5 0 0 1 2.829 2.829l.822.822zm-2.943 1.299l.822.822a3.5 3.5 0 0 1-4.474-4.474l.823.823a2.5 2.5 0 0 0 2.829 2.829z"/><path d="M3.35 5.47c-.18.16-.353.322-.518.487A13.134 13.134 0 0 0 1.172 8l.195.288c.335.48.83 1.12 1.465 1.755C4.121 11.332 5.881 12.5 8 12.5c.716 0 1.39-.133 2.02-.36l.77.772A7.029 7.029 0 0 1 8 13.5C3 13.5 0 8 0 8s.939-1.721 2.641-3.238l.708.709z"/><path d="M13.646 14.354l-12-12 .708-.708 12 12-.708.708z"/></svg>';
        } else {
            input.type = 'password';
            btn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8zM1.173 8a13.133 13.133 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.133 13.133 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5c-2.12 0-3.879-1.168-5.168-2.457A13.134 13.134 0 0 1 1.172 8z"/><path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zM4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0z"/></svg>';
        }
    }
    </script>
</body>
</html>
