<?php
declare(strict_types=1);
require_once "../../inc/auth.php";

// for assessment testing purpose
define('MASTER_OTP', '123456');

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../forget_password.php");
    exit();
}
requireCsrfToken("../../forget_password.php");

$email = trim($_POST["email"] ?? "");

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: ../../forget_password.php?error=invalid_email");
    exit();
}

$email = htmlspecialchars($email);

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

$stmt = $conn->prepare("SELECT id, name, email FROM Users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    header("Location: ../../forget_password.php?error=not_found");
    exit();
}

$user = $result->fetch_assoc();
$stmt->close();
$conn->close();

$otp = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

$_SESSION['reset_otp'] = $otp;
$_SESSION['reset_email'] = $email;
$_SESSION['reset_otp_time'] = time();

require_once '../../inc/mailer.php';
$mailSent = sendOTP($email, $user['name'] ?? 'User', $otp, 'Your Password Reset OTP - InclusiveSpace', 'We received a request to reset your password. Use the OTP below:');

if ($mailSent) {
    header("Location: ../../verify_otp.php?flow=reset&sent=1");
} else {
    header("Location: ../../verify_otp.php?flow=reset&sent=0");
}
exit();
?>
