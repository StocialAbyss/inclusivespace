<?php
declare(strict_types=1);
session_start();

// Master OTP key for testing/assessment purposes
define('MASTER_OTP', '123456');

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../forget_password.php");
    exit();
}

$email = trim($_POST["email"] ?? "");

// Validate email
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: ../../forget_password.php?error=invalid_email");
    exit();
}

$email = htmlspecialchars($email);

// Check if email exists in database
$config = parse_ini_file('/var/www/private/db-config.ini');
if (!$config) {
    header("Location: ../../forget_password.php?error=db_error");
    exit();
}

$conn = new mysqli(
    $config['servername'],
    $config['username'],
    $config['password'],
    $config['dbname']
);

if ($conn->connect_error) {
    header("Location: ../../forget_password.php?error=db_error");
    exit();
}

$stmt = $conn->prepare("SELECT id, email FROM Users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    header("Location: ../../forget_password.php?error=not_found");
    exit();
}

$stmt->close();
$conn->close();

// Generate a 6-digit OTP
$otp = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

// Store OTP and email in session
$_SESSION['reset_otp'] = $otp;
$_SESSION['reset_email'] = $email;
$_SESSION['reset_otp_time'] = time();

// will implement send $otp via email ltr.
// For testing/assessment, use the master OTP: 123456
// The generated OTP is also stored in session for reference.

// Redirect to reset password page
header("Location: ../../reset_password.php");
exit();
?>
