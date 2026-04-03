<?php
declare(strict_types=1);
require_once "../../inc/auth.php";

require_once '../../inc/mailer.php';

$flow = $_GET['flow'] ?? '';
$csrf = $_GET['csrf'] ?? '';
if (!validateCsrfToken(is_string($csrf) ? $csrf : null)) {
    header("Location: ../../login.php?error=csrf");
    exit();
}

if ($flow === 'login' && isset($_SESSION['pending_user_id'])) {
    $email = $_SESSION['pending_email'] ?? '';
    $name = $_SESSION['pending_fname'] ?? 'User';

    $otp = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    $_SESSION['login_otp'] = $otp;
    $_SESSION['login_otp_time'] = time();

    sendOTP($email, $name, $otp, 'Your New Login OTP - InclusiveSpace', 'Here is your new login OTP:');

    header("Location: ../../verify_otp.php?flow=login&resent=1");
    exit();

} elseif ($flow === 'reset' && isset($_SESSION['reset_email'])) {
    $email = $_SESSION['reset_email'];
    $name = 'User';

    $otp = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
    $_SESSION['reset_otp'] = $otp;
    $_SESSION['reset_otp_time'] = time();

    sendOTP($email, $name, $otp, 'Your New Password Reset OTP - InclusiveSpace', 'Here is your new password reset OTP:');

    header("Location: ../../verify_otp.php?flow=reset&resent=1");
    exit();

} else {
    header("Location: ../../login.php");
    exit();
}
?>
