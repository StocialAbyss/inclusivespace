<?php
declare(strict_types=1);

header("Content-Type: application/json");

require_once "../../inc/auth.php";
require_once "../../inc/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["ok" => false, "message" => "Method not allowed"]);
    exit();
}

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(["ok" => false, "message" => "Login required"]);
    exit();
}

$raw = file_get_contents("php://input");
$payload = json_decode((string) $raw, true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(["ok" => false, "message" => "Invalid payload"]);
    exit();
}

$allowedProfiles = ["none", "vision", "adhd", "motor", "color_blind", "blind", "dyslexic"];
$profile = (string) ($payload["profile"] ?? "none");
if (!in_array($profile, $allowedProfiles, true)) {
    $profile = "none";
}

$incoming = $payload["settings"] ?? [];
if (!is_array($incoming)) {
    $incoming = [];
}
$incomingContrast = (string) ($incoming["contrastMode"] ?? "normal");
if ($incomingContrast === "high") {
    $incomingContrast = "dark";
}
if ($incomingContrast === "invert") {
    $incomingContrast = "normal";
}
if ($incomingContrast === "light") {
    $incomingContrast = "normal";
}

$cleanSettings = [
    "contrastMode" => in_array($incomingContrast, ["normal", "dark"], true) ? $incomingContrast : "normal",
    "profile" => $profile,
    "dyslexia" => !empty($incoming["dyslexia"]),
    "screenReader" => !empty($incoming["screenReader"]),
    "language" => in_array(($incoming["language"] ?? "en"), ["en", "zh-CN", "ms", "ta", "es"], true) ? (string) $incoming["language"] : "en",
    "placement" => in_array(($incoming["placement"] ?? "br"), ["br", "bl", "tr", "tl"], true) ? (string) $incoming["placement"] : "br",
    "cursorMode" => in_array(($incoming["cursorMode"] ?? "medium"), ["default", "medium", "large"], true) ? (string) $incoming["cursorMode"] : "medium",
    "fontScale" => max(0.9, min(1.8, (float) ($incoming["fontScale"] ?? 1))),
    "speechRate" => max(0.85, min(1.55, (float) ($incoming["speechRate"] ?? 1.1)))
];

$settingsJson = json_encode($cleanSettings, JSON_UNESCAPED_UNICODE);
if ($settingsJson === false) {
    http_response_code(500);
    echo json_encode(["ok" => false, "message" => "Encoding error"]);
    exit();
}

$userId = (int) $_SESSION["user_id"];
$ok = updateUserAccessibilitySettings($userId, $profile, $settingsJson);

if (!$ok) {
    http_response_code(500);
    echo json_encode(["ok" => false, "message" => "Unable to update settings"]);
    exit();
}

$_SESSION["a11y_profile"] = $profile;
$_SESSION["a11y_settings_json"] = $settingsJson;

echo json_encode(["ok" => true]);
