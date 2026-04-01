<?php declare(strict_types=1); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register | InclusiveSpace</title>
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
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card border-0 shadow-sm overflow-hidden">
                    <div class="row g-0">
                        <div class="col-md-5 d-none d-md-flex flex-column justify-content-center text-white p-5" style="background:linear-gradient(135deg,#0f1b2d 0%,#1d3557 60%,#2c4a74 100%);">
                            <h2 class="fw-bold mb-3">Join InclusiveSpace</h2>
                            <p class="mb-4 opacity-75">Create an account to start booking accessible rooms and workspaces.</p>
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="#f4a261" viewBox="0 0 16 16"><path d="M2 2a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v13.5a.5.5 0 0 1-.777.416L8 13.101l-5.223 2.815A.5.5 0 0 1 2 15.5V2zm2-1a1 1 0 0 0-1 1v12.566l4.723-2.482a.5.5 0 0 1 .554 0L13 14.566V2a1 1 0 0 0-1-1H4z"/></svg>
                                <small>Quick and easy registration</small>
                            </div>
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="#f4a261" viewBox="0 0 16 16"><path d="M8 1a2 2 0 0 1 2 2v4H6V3a2 2 0 0 1 2-2zm3 6V3a3 3 0 0 0-6 0v4a2 2 0 0 0-2 2v5a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2z"/></svg>
                                <small>Secure password protection</small>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="#f4a261" viewBox="0 0 16 16"><path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16zm.93-9.412-1 4.705c-.07.34.029.533.304.533.194 0 .487-.07.686-.246l-.088.416c-.287.346-.92.598-1.465.598-.703 0-1.002-.422-.808-1.319l.738-3.468c.064-.293.006-.399-.287-.399l-.451.003.082-.381 1.97-.413h.32L8.93 6.588zM8 5.5a1 1 0 1 1 0-2 1 1 0 0 1 0 2z"/></svg>
                                <small>Designed for accessibility</small>
                            </div>
                        </div>

                        <div class="col-md-7">
                            <div class="p-4 p-md-5">
                                <div class="mb-4">
                                    <h1 class="h3 fw-bold mb-1">Create account</h1>
                                    <p class="text-muted small mb-0">Register to start booking rooms and tracking reservations.</p>
                                </div>
                                <form action="actions/auth/process_register.php" method="post" class="row g-3" novalidate>
                                    <fieldset class="row g-3 border-0 p-0 m-0">
                                        <legend class="visually-hidden">Register details</legend>
                                        <div class="col-md-6">
                                            <label for="first_name" class="form-label small fw-semibold">First Name</label>
                                            <input type="text" class="form-control" id="first_name" name="first_name" required>
                                            <div class="invalid-feedback">Please enter your first name.</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="last_name" class="form-label small fw-semibold">Last Name</label>
                                            <input type="text" class="form-control" id="last_name" name="last_name" required>
                                            <div class="invalid-feedback">Please enter your last name.</div>
                                        </div>
                                        <div class="col-12">
                                            <label for="reg_email" class="form-label small fw-semibold">Email address</label>
                                            <input type="email" class="form-control" id="reg_email" name="email" placeholder="john@example.com" required>
                                            <div class="invalid-feedback">Please enter a valid email address.</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="reg_password" class="form-label small fw-semibold">Password</label>
                                            <div class="input-group">
                                                <input type="password" class="form-control" id="reg_password" name="password" minlength="8" maxlength="45" required>
                                                <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('reg_password', this)" aria-label="Toggle password visibility">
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
                                            <div class="invalid-feedback" id="password-feedback">Password is required.</div>
                                            </div>
                                        <div class="col-md-6">
                                            <label for="confirm_password" class="form-label small fw-semibold">Confirm Password</label>
                                            <div class="input-group">
                                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="8" maxlength="45" required>
                                                <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('confirm_password', this)" aria-label="Toggle password visibility">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                                                        <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8zM1.173 8a13.133 13.133 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.133 13.133 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5c-2.12 0-3.879-1.168-5.168-2.457A13.134 13.134 0 0 1 1.172 8z"/>
                                                        <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zM4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0z"/>
                                                    </svg>
                                                </button>
                                            </div>
                                            <div class="invalid-feedback">Passwords must match.</div>
                                        </div>
                                        <div class="col-12">
                                            <label for="accessibility_profile" class="form-label small fw-semibold">Accessibility Profile</label>
                                            <select class="form-select" id="accessibility_profile" name="accessibility_profile" required>
                                                <option value="none" selected>No profile</option>
                                                <option value="vision">Vision Impaired</option>
                                                <option value="seizure">Seizure Safe</option>
                                                <option value="adhd">ADHD Friendly</option>
                                                <option value="motor">Motor Impaired</option>
                                                <option value="color_blind">Color Blind Friendly</option>
                                                <option value="dyslexic">Dyslexic Friendly</option>
                                            </select>
                                            <div class="form-text">You can change this later in your profile page.</div>
                                            <div class="invalid-feedback">Please choose an accessibility profile.</div>
                                        </div>

                                        <input type="hidden" name="account_type" value="user">

                                        <div class="col-12 form-check">
                                            <input class="form-check-input" type="checkbox" id="agree" required>
                                            <label class="form-check-label small" for="agree">I agree to the <a href="#" class="text-decoration-none" style="color:var(--brand-mid);">terms and privacy policy</a>.</label>
                                            <div class="invalid-feedback">You must agree before submitting.</div>
                                        </div>
                                        <div class="col-12 d-grid">
                                            <button type="submit" class="btn btn-dark py-2">Register</button>
                                        </div>
                                    </fieldset>
                                </form>
                                <div class="text-center mt-3">
                                    <p class="small text-muted mb-0">Already have an account? <a href="login.php" class="text-decoration-none fw-semibold" style="color:var(--brand-mid);">Sign in</a></p>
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
                const pwdField = document.getElementById('reg_password');
                const feedback = document.getElementById('password-feedback');
                if (pwdField) {
                    const v = pwdField.value;
                    const isStrong = v.length >= 8 && /[A-Z]/.test(v) && /[a-z]/.test(v) && /[0-9]/.test(v) && /[^a-zA-Z0-9]/.test(v);
                    if (!v) {
                        pwdField.setCustomValidity('Password is required.');
                        if (feedback) feedback.textContent = 'Password is required.';
                    } else if (!isStrong) {
                        const missing = [];
                        if (v.length < 8) missing.push('8+ characters');
                        if (!/[A-Z]/.test(v)) missing.push('uppercase letter');
                        if (!/[a-z]/.test(v)) missing.push('lowercase letter');
                        if (!/[0-9]/.test(v)) missing.push('number');
                        if (!/[^a-zA-Z0-9]/.test(v)) missing.push('special character');
                        pwdField.setCustomValidity('Password needs: ' + missing.join(', '));
                        if (feedback) feedback.textContent = 'Password needs: ' + missing.join(', ');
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

    //  Password Strength + Minlength Validation
    const pwd = document.getElementById('reg_password');
    const bar = document.getElementById('password-strength-bar');
    const txt = document.getElementById('password-strength-text');
    const pwdFeedback = document.getElementById('password-feedback');

    if (pwd && bar) {
        pwd.addEventListener('input', e => {
            const v = e.target.value;

            const hasLength = v.length >= 8;
            const hasUpper = /[A-Z]/.test(v);
            const hasLower = /[a-z]/.test(v);
            const hasNumber = /[0-9]/.test(v);
            const hasSymbol = /[^a-zA-Z0-9]/.test(v);
            const score = hasLength + hasUpper + hasLower + hasNumber + hasSymbol;
            const isStrong = hasLength && hasUpper && hasLower && hasNumber && hasSymbol;

            const missing = [];
            if (!hasLength) missing.push('8+ characters');
            if (!hasUpper) missing.push('uppercase letter');
            if (!hasLower) missing.push('lowercase letter');
            if (!hasNumber) missing.push('number');
            if (!hasSymbol) missing.push('special character (!@#$%)');

            if (isStrong) {
                pwd.setCustomValidity('');
                pwd.classList.remove('is-invalid');
                pwd.classList.add('is-valid');
            } else if (v.length === 0) {
                pwd.setCustomValidity('Password is required.');
                if (pwdFeedback) pwdFeedback.textContent = 'Password is required.';
            } else {
                pwd.setCustomValidity('Password needs: ' + missing.join(', '));
                if (pwdFeedback) pwdFeedback.textContent = 'Password needs: ' + missing.join(', ');
                pwd.classList.remove('is-valid');
                pwd.classList.add('is-invalid');
            }

            const colors = ['bg-danger', 'bg-danger', 'bg-danger', 'bg-warning', 'bg-info', 'bg-success'];
            const labels = ['', 'Very weak', 'Weak', 'Fair', 'Good', 'Strong!'];

            bar.style.width = (v ? score * 20 : 0) + '%';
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

    const confirmInput = document.getElementById('confirm_password');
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

    // toggle visibility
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

    // Real-time check to ensure both passwords match
    const regPassword = document.getElementById('reg_password');
    const confirmPassword = document.getElementById('confirm_password');

    function checkPasswordMatch() {
        if (regPassword.value !== confirmPassword.value) {
            confirmPassword.setCustomValidity("Passwords do not match.");
        } else {
            confirmPassword.setCustomValidity(""); 
        }
    }

    if (regPassword && confirmPassword) {
        regPassword.addEventListener('input', checkPasswordMatch);
        confirmPassword.addEventListener('input', checkPasswordMatch);
    }
    </script>
</body>
</html>
