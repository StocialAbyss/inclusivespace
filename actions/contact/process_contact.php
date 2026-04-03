<?php
declare(strict_types=1);
require_once "../../inc/auth.php";

require_once "../../inc/database.php";
require_once "../../inc/mailer.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    requireCsrfToken("../../about.php");
    
    // If the hidden 'website_url' field is NOT empty, a bot filled it out.
    if (!empty($_POST['website_url'])) {
        // Silently drop it, but fake a success message
        echo "<script>alert('Thank you! Your message has been sent successfully.'); window.location.href='../../about.php';</script>";
        exit;
    }

    $cooldown_seconds = 60; // User must wait 60 seconds between submissions
    
    if (isset($_SESSION['last_contact_time'])) {
        $time_since_last_submission = time() - $_SESSION['last_contact_time'];
        
        if ($time_since_last_submission < $cooldown_seconds) {
            $time_left = $cooldown_seconds - $time_since_last_submission;
            echo "<script>alert('Please wait {$time_left} seconds before sending another message.'); window.location.href='../../about.php';</script>";
            exit;
        }
    }

    // Sanitize user inputs
    $name = trim(htmlspecialchars($_POST['name'] ?? ''));
    $email = trim(filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL));
    $subject = trim(htmlspecialchars($_POST['subject'] ?? ''));
    $message = trim(htmlspecialchars($_POST['message'] ?? ''));

    // Basic Validation
    if (empty($name) || empty($email) || empty($subject) || empty($message) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<script>alert('Please fill in all fields with a valid email address.'); window.location.href='../../about.php';</script>";
        exit;
    }

    // Save to Database
    $dbSuccess = saveContactMessage($name, $email, $subject, $message);

    if ($dbSuccess) {
        $_SESSION['last_contact_time'] = time();

        // Send the confirmation email
        sendContactConfirmationEmail($email, $name, $subject);
        
        // Redirect back to the About page with a success message
        echo "<script>alert('Thank you! Your message has been sent successfully.'); window.location.href='../../about.php';</script>";
        exit;
    } else {
        echo "<script>alert('An error occurred while saving your message. Please try again later.'); window.location.href='../../about.php';</script>";
        exit;
    }
} else {
    // If someone tries to visit this file directly without submitting the form
    header("Location: ../../about.php");
    exit;
}
