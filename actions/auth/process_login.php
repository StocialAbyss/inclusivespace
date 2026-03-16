<?php
declare(strict_types=1);
session_start();
require_once "../../inc/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../login.php");
    exit();
}

$email = trim((string) ($_POST["email"] ?? ""));
$password = (string) ($_POST["password"] ?? "");

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === "") {
    header("Location: ../../login.php?error=invalid_input");
    exit();
}

$conn = dbConnect();
if (!$conn) {
    header("Location: ../../login.php?error=server");
    exit();
}

$stmt = $conn->prepare("SELECT id, name, email, password, role, status FROM Users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    header("Location: ../../login.php?error=invalid_credentials");
    exit();
}

$user = $result->fetch_assoc();
$stmt->close();
$conn->close();

if (($user["status"] ?? "active") !== "active") {
    header("Location: ../../login.php?error=account_suspended");
    exit();
}

if (!password_verify($password, (string) $user["password"])) {
    header("Location: ../../login.php?error=invalid_credentials");
    exit();
}

session_regenerate_id(true);
$_SESSION["user_id"] = (int) $user["id"];
$_SESSION["user_name"] = (string) $user["name"];
$_SESSION["user_role"] = (string) $user["role"];

header("Location: " . ($user["role"] === "admin" ? "../../admin_dashboard.php" : "../../user_dashboard.php"));
exit();
?>
