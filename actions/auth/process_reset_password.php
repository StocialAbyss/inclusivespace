<?php
declare(strict_types=1);
session_start();

// Master OTP key for testing/assessment
define('MASTER_OTP', '123456');

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../forget_password.php");
    exit();
}

// Check if reset session exists
if (!isset($_SESSION['reset_email'])) {
    header("Location: ../../forget_password.php");
    exit();
}

$email = $_SESSION['reset_email'];
$stored_otp = $_SESSION['reset_otp'] ?? '';
$otp_time = $_SESSION['reset_otp_time'] ?? 0;
$submitted_otp = trim($_POST['otp'] ?? '');
$new_password = $_POST['new_password'] ?? '';
$confirm_password = $_POST['confirm_new_password'] ?? '';

// Validate OTP (accept master OTP or the generated one)
if ($submitted_otp !== MASTER_OTP && $submitted_otp !== $stored_otp) {
    header("Location: ../../reset_password.php?error=invalid_otp");
    exit();
}

// Check OTP expiry (10 minutes)
if ((time() - $otp_time) > 600 && $submitted_otp !== MASTER_OTP) {
    // Clear session
    unset($_SESSION['reset_otp'], $_SESSION['reset_email'], $_SESSION['reset_otp_time']);
    header("Location: ../../reset_password.php?error=expired_otp");
    exit();
}

// Validate password
if (strlen($new_password) < 8) {
    header("Location: ../../reset_password.php?error=password_short");
    exit();
}

if ($new_password !== $confirm_password) {
    header("Location: ../../reset_password.php?error=password_mismatch");
    exit();
}

// Hash the new password
$pwd_hashed = password_hash($new_password, PASSWORD_DEFAULT);

// Update password in database
$config = parse_ini_file('/var/www/private/db-config.ini');
if (!$config) {
    header("Location: ../../reset_password.php?error=db_error");
    exit();
}

$conn = new mysqli(
    $config['servername'],
    $config['username'],
    $config['password'],
    $config['dbname']
);

if ($conn->connect_error) {
    header("Location: ../../reset_password.php?error=db_error");
    exit();
}

$stmt = $conn->prepare("UPDATE Users SET password = ? WHERE email = ?");
$stmt->bind_param("ss", $pwd_hashed, $email);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    // Clear reset session data
    unset($_SESSION['reset_otp'], $_SESSION['reset_email'], $_SESSION['reset_otp_time']);
    
    $stmt->close();
    $conn->close();
    
    // Redirect to login with success message
    header("Location: ../../login.php?success=password_reset");
    exit();
} else {
    $stmt->close();
    $conn->close();
    header("Location: ../../reset_password.php?error=update_failed");
    exit();
}
?>
