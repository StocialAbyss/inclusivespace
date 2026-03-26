<?php
session_start();
require_once "../../inc/auth.php";
requireLogin();

require_once '../../vendor/autoload.php'; 

// Read the secure vault file
$config = parse_ini_file('/var/www/private/db-config.ini');

// Pass the secret key to Stripe
\Stripe\Stripe::setApiKey($config['stripe_secret']);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $token = $_POST['checkout_token'] ?? null;
    $amountDue = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);

    if (!$token || !isset($_SESSION["pending_bookings"][$token])) {
        die("Invalid or expired checkout session.");
    }

    $cartData = $_SESSION["pending_bookings"][$token];

    // Create the Stripe Checkout Session
    $checkout_session = \Stripe\Checkout\Session::create([
        'payment_method_types' => ['card'],
        'line_items' => [[
            'price_data' => [
                'currency' => 'sgd',
                'product_data' => [
                    'name' => 'Room Booking ID: ' . $cartData['room_id'],
                ],
                'unit_amount' => intval($amountDue * 100),
            ],
            'quantity' => 1,
        ]],
        'mode' => 'payment',
        // These URLs tell Stripe where to send the user after they pay (or cancel)
        'success_url' => 'http://' . $_SERVER['HTTP_HOST'] . '/actions/bookings/process_payment.php?session_id={CHECKOUT_SESSION_ID}&token=' . $token,
        'cancel_url' => 'http://' . $_SERVER['HTTP_HOST'] . '/checkout.php?token=' . $token,
    ]);

    // Send the user to Stripe's hosted checkout page
    header("HTTP/1.1 303 See Other");
    header("Location: " . $checkout_session->url);
    exit();
}