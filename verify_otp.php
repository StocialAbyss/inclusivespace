<?php
declare(strict_types=1);
require_once "inc/auth.php";

// Determine which OTP flow: login verification or password reset
$flow = $_GET['flow'] ?? '';

 // Login OTP flow — user authenticated but needs OTP verification
if ($flow === 'login' && isset($_SESSION['pending_user_id'])) {
    $pageTitle = 'Verify Login OTP';
    $heading = 'Verify your identity';
    $description = "We've sent a 6-digit OTP to your registered email for security verification.";
    $formHeading = 'Enter OTP';
    $formDesc = 'Check your email for the 6-digit verification code.';
    $buttonText = 'Verify & Sign In';
    $formAction = 'actions/auth/process_verify_otp.php?flow=login';
    $resendLink = 'actions/auth/resend_otp.php?flow=login';
    $cancelLink = 'login.php';
    $cancelText = 'Cancel and return to login';
    $infoName = $_SESSION['pending_fname'] ?? '';
    $infoEmail = $_SESSION['pending_email'] ?? '';

    // Password reset flow — user verified email, needs OTP + new password
} elseif ($flow === 'reset' && isset($_SESSION['reset_email'])) {
    $pageTitle = 'Reset Password';
    $heading = 'Almost there!';
    $description = 'Enter the 6-digit OTP and your new password to reset your account credentials.';
    $formHeading = 'Reset password';
    $formDesc = 'Enter the OTP sent to your email and choose a new password.';
    $buttonText = 'Reset Password';
    $formAction = 'actions/auth/process_verify_otp.php?flow=reset';
    $resendLink = 'actions/auth/resend_otp.php?flow=reset';
    $cancelLink = 'forget_password.php';
    $cancelText = 'Request a new OTP';
    $infoName = '';
    $infoEmail = $_SESSION['reset_email'] ?? '';
} else {
    header("Location: login.php");
    exit();
}

$allowedFormActions = [
    "actions/auth/process_verify_otp.php?flow=login",
    "actions/auth/process_verify_otp.php?flow=reset"
];
$allowedResendLinks = [
    "actions/auth/resend_otp.php?flow=login",
    "actions/auth/resend_otp.php?flow=reset"
];
$allowedCancelLinks = ["login.php", "forget_password.php"];

if (!in_array($formAction, $allowedFormActions, true)) {
    $formAction = "actions/auth/process_verify_otp.php?flow=login";
}
if (!in_array($resendLink, $allowedResendLinks, true)) {
    $resendLink = "actions/auth/resend_otp.php?flow=login";
}
if (!in_array($cancelLink, $allowedCancelLinks, true)) {
    $cancelLink = "login.php";
}
$resendLink .= (str_contains($resendLink, "?") ? "&" : "?") . "csrf=" . rawurlencode(csrfToken());
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, "UTF-8"); ?> | InclusiveSpace</title>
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
                            <h2 class="fw-bold mb-3"><?php echo htmlspecialchars($heading); ?></h2>
                            <p class="mb-4 opacity-75"><?php echo htmlspecialchars($description); ?></p>
                            <div class="p-3 rounded" style="background:rgba(255,255,255,0.1);">
                                <p class="small mb-1 opacity-75"><?php echo htmlspecialchars($flow === 'login' ? 'Signing in as:' : 'Resetting password for:', ENT_QUOTES, "UTF-8"); ?></p>
                                <?php if ($infoName): ?>
                                    <p class="fw-semibold mb-0"><?php echo htmlspecialchars($infoName); ?></p>
                                <?php endif; ?>
                                <p class="small mb-0 opacity-75"><?php echo htmlspecialchars($infoEmail); ?></p>
                            </div>
                        </div>

                        <!-- Right form panel -->
                        <div class="col-md-7">
                            <div class="p-4 p-md-5">
                                <div class="mb-4">
                                    <h1 class="h3 fw-bold mb-1"><?php echo htmlspecialchars($formHeading); ?></h1>
                                    <p class="text-muted small mb-0"><?php echo htmlspecialchars($formDesc); ?></p>
                                </div>

                                <?php if (isset($_GET['error'])): ?>
                                    <div class="alert alert-danger small py-2">
                                        <?php
                                        $err = $_GET['error'];
                                        if ($err === 'invalid_otp') echo 'Invalid OTP. Please try again.';
                                        elseif ($err === 'expired_otp') echo 'OTP has expired. Please try again.';
                                        elseif ($err === 'password_mismatch') echo 'Passwords do not match.';
                                        elseif ($err === 'password_short') echo 'Password must be at least 8 characters.';
                                        elseif ($err === 'password_weak') echo 'Password must have at least 8 characters with uppercase, lowercase, number, and special character.';
                                        else echo 'An error occurred. Please try again.';
                                        ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (isset($_GET['resent']) && $_GET['resent'] === '1'): ?>
                                    <div class="alert alert-success small py-2">A new OTP has been sent to your email.</div>
                                <?php endif; ?>

                                <?php if (isset($_GET['sent'])): ?>
                                    <div class="alert alert-<?php echo $_GET['sent'] === '1' ? 'success' : 'warning'; ?> small py-2">
                                        <?php echo $_GET['sent'] === '1' ? 'OTP sent to your email.' : 'Could not send email. Please try again.'; ?>
                                    </div>
                                <?php endif; ?>

                                <form action="<?php echo htmlspecialchars($formAction, ENT_QUOTES, "UTF-8"); ?>" method="post" novalidate>
                                    <fieldset class="border-0 p-0 m-0">
                                        <?php echo csrfInput(); ?>
                                        <legend class="visually-hidden">OTP verification</legend>
                                        <div class="mb-3">
                                            <label for="otp" class="form-label small fw-semibold">One-Time Password (OTP)</label>
                                            <input type="text" class="form-control text-center fw-bold" id="otp" name="otp" maxlength="6" pattern="[0-9]{6}" placeholder="000000" required style="letter-spacing:0.5em;font-size:1.25rem;" autocomplete="one-time-code">
                                            <div class="invalid-feedback">Please enter the 6-digit OTP.</div>
                                        </div>

                                        <?php if ($flow === 'reset'): ?>
                                        <!-- Password fields only for reset flow -->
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
                                           <div id="password-strength-bar" class="progress-bar" role="progressbar" aria-label="Password strength" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" style="width: 0%; transition: width 0.3s ease, background-color 0.3s ease;"></div>
                                        </div>
                                        <div id="password-strength-text" class="form-text small mt-1 mb-0">Must be 8 to 45 characters long.</div>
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
                                        <?php endif; ?>

                                        <div class="d-grid mb-3">
                                            <button type="submit" class="btn btn-dark py-2"><?php echo htmlspecialchars($buttonText, ENT_QUOTES, "UTF-8"); ?></button>
                                        </div>
                                    </fieldset>
                                </form>
                                <div class="text-center">
                                    <p class="small text-muted mb-1"><a href="<?php echo htmlspecialchars($resendLink, ENT_QUOTES, "UTF-8"); ?>" class="text-decoration-none" style="color:var(--brand-mid);">Resend OTP</a></p>
    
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
    // Form validation — block submit if password is weak (reset flow only)
    (() => {
        const forms = document.querySelectorAll('form');
        forms.forEach(form => {
            form.addEventListener('submit', event => {
                const pwdField = document.getElementById('new_password');
                if (pwdField) {
                    const v = pwdField.value;
                    const isStrong = v.length >= 8 && /[A-Z]/.test(v) && /[a-z]/.test(v) && /[0-9]/.test(v) && /[^a-zA-Z0-9]/.test(v);
                    if (!v) {
                        pwdField.setCustomValidity('Password is required.');
                    } else if (!isStrong) {
                        pwdField.setCustomValidity('Password must have uppercase, lowercase, number, and special character.');
                    } else {
                        pwdField.setCustomValidity('');
                    }
                }

                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            });
        });
    })();

    const otpInput = document.getElementById('otp');
    if (otpInput) {
        otpInput.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6);
        });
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

    const pwd = document.getElementById('new_password');
    const bar = document.getElementById('password-strength-bar');
    const txt = document.getElementById('password-strength-text');

    // Password strength checker with real-time feedback
    if (pwd && bar) {
        pwd.addEventListener('input', e => {
            const v = e.target.value;
            if (v.length >= 8) {
                pwd.classList.remove('is-invalid');
                pwd.classList.add('is-valid');
            } else {
                pwd.classList.remove('is-valid');
                pwd.classList.add('is-invalid');
            }

            const hasLength = v.length >= 8;
            const hasUpper = /[A-Z]/.test(v);
            const hasLower = /[a-z]/.test(v);
            const hasNumber = /[0-9]/.test(v);
            const hasSymbol = /[^a-zA-Z0-9]/.test(v);
            const score = hasLength + hasUpper + hasLower + hasNumber + hasSymbol;

            const missing = [];
            if (!hasLength) missing.push('8+ characters');
            if (!hasUpper) missing.push('uppercase letter');
            if (!hasLower) missing.push('lowercase letter');
            if (!hasNumber) missing.push('number');
            if (!hasSymbol) missing.push('special character (!@#$%)');

            const colors = ['bg-danger', 'bg-danger', 'bg-danger', 'bg-warning', 'bg-info', 'bg-success'];
            const labels = ['', 'Very weak', 'Weak', 'Fair', 'Good', 'Strong!'];

            bar.style.width = (v ? score * 20 : 0) + '%';
            bar.setAttribute('aria-valuenow', v ? score * 20 : 0);
            bar.className = 'progress-bar ' + (v ? colors[score] : '');

            if (!v) {
                txt.textContent = 'Must be 8 to 45 characters long.';
            } else if (missing.length === 0) {
                txt.textContent = 'Strong!';
            } else {
                txt.textContent = labels[score] + ' — Add: ' + missing.join(', ');
            }
        });
    }

        const confirmInput = document.getElementById('confirm_new_password');
        if (pwd && confirmInput) {
            confirmInput.addEventListener('input', function() {
                if (this.value.length >= 8 && this.value === pwd.value) {
                    this.classList.remove('is-invalid');
                    this.classList.add('is-valid');
                } else {
                    this.classList.remove('is-valid');
                    this.classList.add('is-invalid');
                }
            });
        }
    </script>
</body>
</html>
