<?php
declare(strict_types=1);
require_once "../../inc/auth.php";

define('MASTER_OTP', '123456');

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../login.php");
    exit();
}
requireCsrfToken("../../login.php");

$flow = $_GET['flow'] ?? '';
$submitted_otp = trim($_POST['otp'] ?? '');

// === LOGIN FLOW ===
if ($flow === 'login') {
    if (!isset($_SESSION['pending_user_id'])) {
        header("Location: ../../login.php");
        exit();
    }

    $stored_otp = $_SESSION['login_otp'] ?? '';
    $otp_time = $_SESSION['login_otp_time'] ?? 0;

    // Validate OTP
    if ($submitted_otp !== MASTER_OTP && $submitted_otp !== $stored_otp) {
        header("Location: ../../verify_otp.php?flow=login&error=invalid_otp");
        exit();
    }

    // Check expiry (3 min) — master OTP bypasses
    if ((time() - $otp_time) > 180 && $submitted_otp !== MASTER_OTP) {
        unset($_SESSION['pending_user_id'], $_SESSION['pending_fname'], $_SESSION['pending_email'], $_SESSION['pending_role']);
        unset($_SESSION['login_otp'], $_SESSION['login_otp_time']);
        header("Location: ../../login.php?error=otp_expired");
        exit();
    }


    $_SESSION["user_id"] = $_SESSION["pending_user_id"];
    $_SESSION["fname"] = $_SESSION["pending_fname"];
    $_SESSION["lname"] = "";
    $_SESSION["email"] = $_SESSION["pending_email"];
    $_SESSION["role"] = $_SESSION["pending_role"];
    $_SESSION["a11y_profile"] = $_SESSION["pending_a11y_profile"] ?? "none";
    $_SESSION["a11y_settings_json"] = $_SESSION["pending_a11y_settings_json"] ?? "";

    // Clear pending data
    unset($_SESSION['pending_user_id'], $_SESSION['pending_fname'], $_SESSION['pending_lname'], $_SESSION['pending_email'], $_SESSION['pending_role'], $_SESSION['pending_a11y_profile'], $_SESSION['pending_a11y_settings_json']);
    unset($_SESSION['login_otp'], $_SESSION['login_otp_time']);

    header("Location: ../../index.php");
    exit();
}

// === RESET PASSWORD FLOW ===
if ($flow === 'reset') {
    if (!isset($_SESSION['reset_email'])) {
        header("Location: ../../forget_password.php");
        exit();
    }

    $stored_otp = $_SESSION['reset_otp'] ?? '';
    $otp_time = $_SESSION['reset_otp_time'] ?? 0;
    $email = $_SESSION['reset_email'];
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_new_password'] ?? '';

    // Validate OTP
    if ($submitted_otp !== MASTER_OTP && $submitted_otp !== $stored_otp) {
        header("Location: ../../verify_otp.php?flow=reset&error=invalid_otp");
        exit();
    }

    // Check expiry
    if ((time() - $otp_time) > 180 && $submitted_otp !== MASTER_OTP) {
        unset($_SESSION['reset_otp'], $_SESSION['reset_email'], $_SESSION['reset_otp_time']);
        header("Location: ../../forget_password.php?error=expired");
        exit();
    }

   
   // Validate strong password
    if (strlen($new_password) < 8 ||
        !preg_match('/[A-Z]/', $new_password) ||
        !preg_match('/[a-z]/', $new_password) ||
        !preg_match('/[0-9]/', $new_password) ||
        !preg_match('/[^a-zA-Z0-9]/', $new_password)) {
        header("Location: ../../verify_otp.php?flow=reset&error=password_weak");
        exit();
    }

    if ($new_password !== $confirm_password) {
        header("Location: ../../verify_otp.php?flow=reset&error=password_mismatch");
        exit();
    }

    // Update password in database
    $pwd_hashed = password_hash($new_password, PASSWORD_DEFAULT);
    $config = parse_ini_file('/var/www/private/db-config.ini');

    if (!$config) {
        header("Location: ../../verify_otp.php?flow=reset&error=db_error");
        exit();
    }

    $conn = new mysqli($config['servername'], $config['username'], $config['password'], $config['dbname']);

    if ($conn->connect_error) {
        header("Location: ../../verify_otp.php?flow=reset&error=db_error");
        exit();
    }

    $stmt = $conn->prepare("UPDATE Users SET password = ? WHERE email = ?");
    $stmt->bind_param("ss", $pwd_hashed, $email);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        unset($_SESSION['reset_otp'], $_SESSION['reset_email'], $_SESSION['reset_otp_time']);
        $stmt->close();
        $conn->close();
        header("Location: ../../login.php?success=password_reset");
        exit();
    } else {
        $stmt->close();
        $conn->close();
        header("Location: ../../verify_otp.php?flow=reset&error=update_failed");
        exit();
    }
}

// Unknown flow
header("Location: ../../login.php");
exit();
?>
