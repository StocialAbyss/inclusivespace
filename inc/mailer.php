<?php
require_once '../../vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function getMailer() {
    $config = parse_ini_file('/var/www/private/db-config.ini');
    
    if (!$config) {
        throw new Exception("Failed to load configuration file.");
    }

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = $config['mail_host'];
    $mail->SMTPAuth   = true;
    $mail->Username   = $config['mail_username'];
    $mail->Password   = $config['mail_password'];
    $mail->SMTPSecure = "tls";
    $mail->Port       = $config['mail_port'];

    return $mail;
}

function sendOTP($toEmail, $toName, $otp, $subject, $purpose) {
    try {
        $mail = getMailer();

        $mail->setFrom('inf1005p7group10@gmail.com', 'InclusiveSpace');
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = '
            <div style="font-family:Arial,sans-serif;max-width:500px;margin:0 auto;padding:20px;">
                <div style="background:linear-gradient(135deg,#0f1b2d,#1d3557);padding:20px;border-radius:8px 8px 0 0;text-align:center;">
                    <h1 style="color:#fff;margin:0;font-size:20px;">InclusiveSpace</h1>
                </div>
                <div style="background:#fff;padding:30px;border:1px solid #e3e3e3;border-radius:0 0 8px 8px;">
                    <p style="color:#333;font-size:15px;">Hi ' . htmlspecialchars($toName) . ',</p>
                    <p style="color:#555;font-size:14px;">' . $purpose . '</p>
                    <div style="background:#f5f7fb;border-radius:8px;padding:20px;text-align:center;margin:20px 0;">
                        <span style="font-size:32px;font-weight:bold;letter-spacing:0.3em;color:#1d3557;">' . $otp . '</span>
                    </div>
                    <p style="color:#555;font-size:14px;">This OTP is valid for <strong>3 minutes</strong>.</p>
                    <hr style="border:none;border-top:1px solid #eee;margin:20px 0;">
                    <p style="color:#999;font-size:12px;text-align:center;">InclusiveSpace - Accessible spaces for everyone</p>
                </div>
            </div>';
        $mail->AltBody = 'Your InclusiveSpace OTP is: ' . $otp;
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mail error: " . $e->getMessage());
        return false;
    }
}
?>