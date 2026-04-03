<?php
require_once "../../inc/auth.php";

$email = $pwd = $errorMsg = "";
$fname = $lname = $pwd_hashed = "";
$success = true;
$user_row = null;

function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function authenticateUser() {
    global $fname, $lname, $email, $pwd_hashed, $errorMsg, $success, $user_row;

    $config = parse_ini_file('/var/www/private/db-config.ini');
    if (!$config) {
        $errorMsg = "Failed to read database config file.";
        $success = false;
    } else {
        $conn = new mysqli(
            $config['servername'],
            $config['username'],
            $config['password'],
            $config['dbname']
        );

        if ($conn->connect_error) {
            $errorMsg = "Connection failed: " . $conn->connect_error;
            $success = false;
        } else {
            $stmt = $conn->prepare("SELECT * FROM Users WHERE LOWER(email) = LOWER(?) LIMIT 1");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $user_row = $row;
                $fname = $row["name"];
                $lname = "";
                $pwd_hashed = $row["password"];

                if (isset($row['status']) && $row['status'] === 'suspended') {
                    $errorMsg = "Your account is suspended. Please contact admin support.";
                    $success = false;
                }
                
                elseif (!password_verify($_POST["password"], $pwd_hashed)) {
                    $errorMsg = "Email not found or password doesn't match...";
                    $success = false;
                }
            } else {
                $errorMsg = "Email not found or password doesn't match...";
                $success = false;
            }
            $stmt->close();
        }
        $conn->close();
    }
}

// Process form BEFORE any HTML output
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    requireCsrfToken("../../login.php");
    if (empty($_POST["email"])) {
        $errorMsg .= "Email is required.<br>";
        $success = false;
    } else {
        $email = sanitize_input($_POST["email"]);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMsg .= "Invalid email format.<br>";
            $success = false;
        }
    }

    if (empty($_POST["password"])) {
        $errorMsg .= "Password is required.<br>";
        $success = false;
    } else {
        $pwd = $_POST["password"];
    }

    if ($success) {
        authenticateUser();
    }

    // If authentication succeeded, redirect to OTP page BEFORE any HTML
    if ($success) {
        $_SESSION["pending_user_id"] = $user_row["id"];
        $_SESSION["pending_fname"] = $user_row["name"];
        $_SESSION["pending_lname"] = "";
        $_SESSION["pending_email"] = $email;
        $_SESSION["pending_role"] = $user_row["role"];
        $_SESSION["pending_a11y_profile"] = $user_row["accessibility_profile"] ?? "none";
        $_SESSION["pending_a11y_settings_json"] = $user_row["a11y_settings_json"] ?? "";

        $otp = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $_SESSION["login_otp"] = $otp;
        $_SESSION["login_otp_time"] = time();

        require_once '../../inc/mailer.php';
        $mailSent = sendOTP($email, $user_row["name"] ?? 'User', $otp, 'Your Login OTP - InclusiveSpace', 'Use the OTP below to complete your login:');
        if (!$mailSent) {
            unset(
                $_SESSION["pending_user_id"],
                $_SESSION["pending_fname"],
                $_SESSION["pending_lname"],
                $_SESSION["pending_email"],
                $_SESSION["pending_role"],
                $_SESSION["pending_a11y_profile"],
                $_SESSION["pending_a11y_settings_json"],
                $_SESSION["login_otp"],
                $_SESSION["login_otp_time"]
            );
            $errorMsg = "Unable to send login OTP email right now. Please try again later.";
            $success = false;
        }

        if ($success) {
            header("Location: ../../verify_otp.php?flow=login");
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Login Results</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="/">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body>

<?php include "../../inc/nav.inc.php"; ?>

<main class="container">
<?php

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Only reaches here if login FAILED
    echo '<div class="row justify-content-center align-items-center" style="min-height:60vh;">';
    echo '  <div class="col-md-8 col-lg-5">';
    echo '    <div class="card border-0 shadow-sm text-center p-5">';
    echo '      <div class="mb-4"><svg xmlns="http://www.w3.org/2000/svg" width="60" height="60" fill="#dc3545" class="bi bi-exclamation-circle-fill" viewBox="0 0 16 16"><path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zM8 4a.905.905 0 0 0-.9.995l.35 3.507a.552.552 0 0 0 1.1 0l.35-3.507A.905.905 0 0 0 8 4zm.002 6a1 1 0 1 0 0 2 1 1 0 0 0 0-2z"/></svg></div>';
    echo '      <h1 class="h3 fw-bold mb-2">Sign In Failed</h1>';
    echo '      <p class="text-muted small mb-4">We encountered a problem with your request.</p>';
    echo '      <div class="alert alert-danger small text-start mb-4">' . $errorMsg . '</div>';
    echo '      <a href="/login.php" class="btn btn-dark py-2 px-4">Return to Login</a>';
    echo '    </div>';
    echo '  </div>';
    echo '</div>';
} else {
    echo '<div class="row justify-content-center align-items-center" style="min-height:60vh;">';
    echo '  <div class="col-md-8 col-lg-5">';
    echo '    <div class="card border-0 shadow-sm text-center p-5">';
    echo '      <h1 class="h3 fw-bold mb-3">Access Denied</h1>';
    echo '      <p class="text-muted small mb-4">This page is not meant to be run directly.</p>';
    echo '      <a href="/login.php" class="btn btn-dark py-2 px-4">Go to Login</a>';
    echo '    </div>';
    echo '  </div>';
    echo '</div>';
}

?>
</main>

<?php include "../../inc/footer.inc.php"; ?>

</body>
</html>
