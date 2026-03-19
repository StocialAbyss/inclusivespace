<?php
declare(strict_types=1);
session_start();
require_once "../../inc/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../register.php");
    exit();
}

$firstName = trim((string) ($_POST["first_name"] ?? ""));
$lastName = trim((string) ($_POST["last_name"] ?? ""));
$email = trim((string) ($_POST["email"] ?? ""));
$password = (string) ($_POST["password"] ?? "");
$confirmPassword = (string) ($_POST["confirm_password"] ?? "");
$accountType = "user";

if ($firstName === "" || $lastName === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: ../../register.php?error=invalid_input");
    exit();
}

if (strlen($password) < 8 || $password !== $confirmPassword) {
    header("Location: ../../register.php?error=password");
    exit();
}

$conn = dbConnect();
if (!$conn) {
    header("Location: ../../register.php?error=server");
    exit();
}

$emailCheckStmt = $conn->prepare("SELECT id FROM Users WHERE email = ?");
$emailCheckStmt->bind_param("s", $email);
$emailCheckStmt->execute();
$existingResult = $emailCheckStmt->get_result();
if ($existingResult && $existingResult->num_rows > 0) {
    $emailCheckStmt->close();
    $conn->close();
    header("Location: ../../register.php?error=email_exists");
    exit();
}
$emailCheckStmt->close();

$fullName = $firstName . " " . $lastName;
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
$status = "active";

$stmt = $conn->prepare("INSERT INTO Users (name, email, password, role, status) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssss", $fullName, $email, $hashedPassword, $accountType, $status);

if (!$stmt->execute()) {
    $stmt->close();
    $conn->close();
    header("Location: ../../register.php?error=server");
    exit();
}

$newUserId = (int) $conn->insert_id;
$stmt->close();
$conn->close();

session_regenerate_id(true);
$_SESSION["user_id"] = $newUserId;
$_SESSION["user_name"] = $fullName;
$_SESSION["user_role"] = $accountType;

header("Location: " . ($accountType === "admin" ? "../../admin_dashboard.php" : "../../user_dashboard.php"));
exit();
?>
