<?php
declare(strict_types=1);
session_start();

require_once "../../inc/database.php";
require_once "../../inc/mailer.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // 1. Sanitize user inputs
    $name = trim(htmlspecialchars($_POST['name'] ?? ''));
    $email = trim(filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL));
    $subject = trim(htmlspecialchars($_POST['subject'] ?? ''));
    $message = trim(htmlspecialchars($_POST['message'] ?? ''));

    // 2. Basic Validation
    if (empty($name) || empty($email) || empty($subject) || empty($message) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<script>alert('Please fill in all fields with a valid email address.'); window.location.href='../../about.php';</script>";
        exit;
    }

    // 3. Save to Database
    $dbSuccess = saveContactMessage($name, $email, $subject, $message);

    if ($dbSuccess) {
        // 4. Send the confirmation email
        sendContactConfirmationEmail($email, $name, $subject);
        
        // 5. Redirect back to the About page with a success message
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