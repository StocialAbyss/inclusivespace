<?php
declare(strict_types=1);
session_start();

// Redirect if no reset session
if (!isset($_SESSION['reset_email'])) {
    header("Location: forget_password.php");
    exit();
}

$reset_email = $_SESSION['reset_email'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Password | InclusiveSpace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/main.css">
</head>
<body class="bg-light">
    <?php include "inc/nav.inc.php"; ?>

    <main id="mainContent" class="container py-5">
        <a href="#mainContent" class="visually-hidden-focusable">Skip to main content</a>
        <div class="row justify-content-center align-items-center" style="min-height:60vh;">
            <div class="col-lg-10">
                <div class="card border-0 shadow-sm overflow-hidden">
                    <div class="row g-0">
                        <div class="col-md-5 d-none d-md-flex flex-column justify-content-center text-white p-5" style="background:linear-gradient(135deg,#0f1b2d 0%,#1d3557 60%,#2c4a74 100%);">
                            <h2 class="fw-bold mb-3">Almost there!</h2>
                            <p class="mb-4 opacity-75">Enter the 6-digit OTP and your new password to reset your account credentials.</p>
                            <div class="p-3 rounded" style="background:rgba(255,255,255,0.1);">
                                <p class="small mb-1 opacity-75">Resetting password for:</p>
                                <p class="fw-semibold mb-0"><?php echo htmlspecialchars($reset_email); ?></p>
                            </div>
                        </div>

                        <div class="col-md-7">
                            <div class="p-4 p-md-5">
                                <div class="mb-4">
                                    <h1 class="h3 fw-bold mb-1">Reset password</h1>
                                    <p class="text-muted small mb-0">Enter the OTP sent to your email and choose a new password.</p>
                                </div>

                                <?php if (isset($_GET['error'])): ?>
                                    <div class="alert alert-danger small py-2">
                                        <?php
                                        $err = $_GET['error'];
                                        if ($err === 'invalid_otp') echo 'Invalid OTP. Please try again.';
                                        elseif ($err === 'expired_otp') echo 'OTP has expired. Please request a new one.';
                                        elseif ($err === 'password_mismatch') echo 'Passwords do not match.';
                                        elseif ($err === 'password_short') echo 'Password must be at least 8 characters.';
                                        else echo 'An error occurred. Please try again.';
                                        ?>
                                    </div>
                                <?php endif; ?>

                                <div class="alert alert-info small py-2">
                                    <strong>For testing:</strong> Use master OTP <code>123456</code>
                                </div>

                                <form action="actions/auth/process_reset_password.php" method="post" novalidate>
                                    <fieldset class="border-0 p-0 m-0">
                                        <legend class="visually-hidden">Reset password</legend>
                                        <div class="mb-3">
                                            <label for="otp" class="form-label small fw-semibold">One-Time Password (OTP)</label>
                                            <input type="text" class="form-control text-center fw-bold" id="otp" name="otp" maxlength="6" pattern="[0-9]{6}" placeholder="000000" required style="letter-spacing:0.5em;font-size:1.25rem;">
                                            <div class="invalid-feedback">Please enter the 6-digit OTP.</div>
                                        </div>
                                        <div class="mb-3">
                                            <label for="new_password" class="form-label small fw-semibold">New Password</label>
                                            <div class="input-group">
                                                <input type="password" class="form-control" id="new_password" name="new_password" minlength="8" maxlength="45" required>
                                                <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('new_password', this)" aria-label="Toggle password visibility">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                                                        <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8zM1.173 8a13.133 13.133 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.133 13.133 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5c-2.12 0-3.879-1.168-5.168-2.457A13.134 13.134 0 0 1 1.172 8z"/>
                                                        <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zM4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0z"/>
                                                    </svg>
                                                </button>
                                            </div>
                                            <div class="progress mt-2" style="height: 5px;">
                                                <div id="password-strength-bar" class="progress-bar" role="progressbar" style="width: 0%; transition: width 0.3s ease, background-color 0.3s ease;"></div>
                                            </div>
                                            <div id="password-strength-text" class="form-text small mt-1 mb-0">Must be 8 to 45 characters long.</div>
                                            <div class="invalid-feedback">Password is required (8-45 characters).</div>
                                        </div>
                                        <div class="mb-3">
                                            <label for="confirm_new_password" class="form-label small fw-semibold">Confirm New Password</label>
                                            <div class="input-group">
                                                <input type="password" class="form-control" id="confirm_new_password" name="confirm_new_password" minlength="8" maxlength="45" required>
                                                <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('confirm_new_password', this)" aria-label="Toggle password visibility">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                                                        <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8zM1.173 8a13.133 13.133 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.133 13.133 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5c-2.12 0-3.879-1.168-5.168-2.457A13.134 13.134 0 0 1 1.172 8z"/>
                                                        <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zM4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0z"/>
                                                    </svg>
                                                </button>
                                            </div>
                                            <div class="invalid-feedback">Passwords must match.</div>
                                        </div>
                                        <div class="d-grid mb-3">
                                            <button type="submit" class="btn btn-dark py-2">Reset Password</button>
                                        </div>
                                    </fieldset>
                                </form>
                                <div class="text-center">
                                    <p class="small text-muted mb-0"><a href="forget_password.php" class="text-decoration-none" style="color:var(--brand-mid);">Request a new OTP</a></p>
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

    // Auto-focus and format OTP input
    const otpInput = document.getElementById('otp');
    if (otpInput) {
        otpInput.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6);
        });
    }

    // Password Strength + MinLength Validation
    const pwd = document.getElementById('new_password');
    const bar = document.getElementById('password-strength-bar');
    const txt = document.getElementById('password-strength-text');

    if (pwd && bar) {
        pwd.addEventListener('input', e => {
            const v = e.target.value;

            // 1. Green/Red Box Validation (Minimum 8 chars)
            if (v.length >= 8) {
                pwd.classList.remove('is-invalid');
                pwd.classList.add('is-valid');
            } else {
                pwd.classList.remove('is-valid');
                pwd.classList.add('is-invalid');
            }

            // 2. Password Strength Progress Bar
            const score = (v.length >= 8) + /[A-Z]/.test(v) + /[0-9]/.test(v) + /[^a-zA-Z0-9]/.test(v);
            const colors = ['bg-danger', 'bg-danger', 'bg-warning', 'bg-info', 'bg-success'];
            const msgs = ['Must be 8 to 45 characters long.', 'Weak (Add numbers/caps)', 'Fair (Add symbols)', 'Good', 'Strong!'];
            
            bar.style.width = (v ? score * 25 : 0) + '%';
            bar.className = 'progress-bar ' + (v ? colors[score] : '');
            txt.textContent = v ? msgs[score] : msgs[0];
        });
    }

    // Green/Red Box Validation for Confirm Password
    const confirmInput = document.getElementById('confirm_new_password');
    if (confirmInput) {
        confirmInput.addEventListener('input', function() {
            if (this.value.length >= 8) {
                this.classList.remove('is-invalid');
                this.classList.add('is-valid');
            } else {
                this.classList.remove('is-valid');
                this.classList.add('is-invalid');
            }
        });
    }

    // Password Match Validator
    function checkPasswordMatch() {
        if (pwd.value !== confirmInput.value) {
            confirmInput.setCustomValidity("Passwords do not match.");
        } else {
            confirmInput.setCustomValidity(""); 
        }
    }

    if (pwd && confirmInput) {
        pwd.addEventListener('input', checkPasswordMatch);
        confirmInput.addEventListener('input', checkPasswordMatch);
    }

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