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

function sendWelcomeEmail($toEmail, $toName) {
    try {
        $mail = getMailer();
        $mail->setFrom('inf1005p7group10@gmail.com', 'InclusiveSpace');
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = 'Welcome to InclusiveSpace!';
        $mail->Body = '
            <div style="font-family:Arial,sans-serif;max-width:500px;margin:0 auto;padding:20px;">
                <div style="background:linear-gradient(135deg,#0f1b2d,#1d3557);padding:20px;border-radius:8px 8px 0 0;text-align:center;">
                    <h1 style="color:#fff;margin:0;font-size:20px;">Welcome to InclusiveSpace</h1>
                </div>
                <div style="background:#fff;padding:30px;border:1px solid #e3e3e3;border-radius:0 0 8px 8px;">
                    <p style="color:#333;font-size:15px;">Hi ' . htmlspecialchars($toName) . ',</p>
                    <p style="color:#555;font-size:14px;">Thank you for creating an account with us. We are thrilled to have you on board!</p>
                    <p style="color:#555;font-size:14px;">You can now browse and book accessible spaces instantly.</p>
                    <hr style="border:none;border-top:1px solid #eee;margin:20px 0;">
                    <p style="color:#999;font-size:12px;text-align:center;">InclusiveSpace - Accessible spaces for everyone</p>
                </div>
            </div>';
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Welcome Mail error: " . $e->getMessage());
        return false;
    }
}

function sendBookingConfirmationEmail($toEmail, $toName, $roomName, $date, $slots, $totalPrice, $transactionId) {
    try {
        $mail = getMailer();
        $mail->setFrom('inf1005p7group10@gmail.com', 'InclusiveSpace');
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = 'Booking Confirmation - InclusiveSpace';
        
        $slotsHtml = implode("<br>", $slots);
        
        $mail->Body = '
            <div style="font-family:Arial,sans-serif;max-width:500px;margin:0 auto;padding:20px;">
                <div style="background:linear-gradient(135deg,#198754,#146c43);padding:20px;border-radius:8px 8px 0 0;text-align:center;">
                    <h1 style="color:#fff;margin:0;font-size:20px;">Booking Confirmed!</h1>
                </div>
                <div style="background:#fff;padding:30px;border:1px solid #e3e3e3;border-radius:0 0 8px 8px;">
                    <p style="color:#333;font-size:15px;">Hi ' . htmlspecialchars($toName) . ',</p>
                    <p style="color:#555;font-size:14px;">Your payment was successful and your booking is confirmed. Here are your details:</p>
                    <div style="background:#f5f7fb;border-radius:8px;padding:15px;margin:20px 0;">
                        <p style="margin:5px 0;"><strong>Transaction ID:</strong> ' . htmlspecialchars($transactionId) . '</p>
                        <p style="margin:5px 0;"><strong>Room:</strong> ' . htmlspecialchars($roomName) . '</p>
                        <p style="margin:5px 0;"><strong>Date:</strong> ' . htmlspecialchars($date) . '</p>
                        <p style="margin:5px 0;"><strong>Time Slots:</strong><br>' . $slotsHtml . '</p>
                        <p style="margin:5px 0;"><strong>Total Paid:</strong> $' . number_format($totalPrice, 2) . '</p>
                    </div>
                    <hr style="border:none;border-top:1px solid #eee;margin:20px 0;">
                    <p style="color:#999;font-size:12px;text-align:center;">InclusiveSpace - Accessible spaces for everyone</p>
                </div>
            </div>';
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Booking Mail error: " . $e->getMessage());
        return false;
    }
}

function sendContactConfirmationEmail($toEmail, $toName, $subjectText) {
    try {
        $mail = getMailer();
        $mail->setFrom('inf1005p7group10@gmail.com', 'InclusiveSpace Support');
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = 'We received your message: ' . $subjectText;

        $mail->Body = '
            <div style="font-family:Arial,sans-serif;max-width:500px;margin:0 auto;padding:20px;">
                <div style="background:linear-gradient(135deg,#0f1b2d,#1d3557);padding:20px;border-radius:8px 8px 0 0;text-align:center;">
                    <h1 style="color:#fff;margin:0;font-size:20px;">Message Received</h1>
                </div>
                <div style="background:#fff;padding:30px;border:1px solid #e3e3e3;border-radius:0 0 8px 8px;">
                    <p style="color:#333;font-size:15px;">Hi ' . htmlspecialchars($toName) . ',</p>
                    <p style="color:#555;font-size:14px;">Thank you for reaching out to InclusiveSpace. We have received your message regarding "<strong>' . htmlspecialchars($subjectText) . '</strong>".</p>
                    <p style="color:#555;font-size:14px;">Our support team will review it and get back to you as soon as possible.</p>
                    <hr style="border:none;border-top:1px solid #eee;margin:20px 0;">
                    <p style="color:#999;font-size:12px;text-align:center;">InclusiveSpace - Accessible spaces for everyone</p>
                </div>
            </div>';
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Contact Mail error: " . $e->getMessage());
        return false;
    }
}
?>