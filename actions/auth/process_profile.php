<?php
declare(strict_types=1);
require_once "../../inc/auth.php";
require_once "../../inc/database.php";

requireLogin();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../profile.php");
    exit();
}

$allowedProfiles = ["none", "vision", "adhd", "motor", "color_blind", "blind", "dyslexic"];
$profile = (string) ($_POST["accessibility_profile"] ?? "none");
if (!in_array($profile, $allowedProfiles, true)) {
    $profile = "none";
}

$rawJson = (string) ($_POST["a11y_settings_json"] ?? "");
$settings = json_decode($rawJson, true);
if (!is_array($settings)) {
    $settings = [];
}
$incomingContrast = (string) ($settings["contrastMode"] ?? "normal");
if ($incomingContrast === "high") {
    $incomingContrast = "dark";
}
if ($incomingContrast === "invert") {
    $incomingContrast = "normal";
}
if ($incomingContrast === "light") {
    $incomingContrast = "normal";
}

$clean = [
    "contrastMode" => in_array($incomingContrast, ["normal", "dark"], true) ? $incomingContrast : "normal",
    "profile" => $profile,
    "dyslexia" => !empty($settings["dyslexia"]),
    "screenReader" => !empty($settings["screenReader"]),
    "language" => in_array(($settings["language"] ?? "en"), ["en", "zh-CN", "ms", "ta", "es"], true) ? (string) $settings["language"] : "en",
    "placement" => in_array(($settings["placement"] ?? "br"), ["br", "bl", "tr", "tl"], true) ? (string) $settings["placement"] : "br",
    "cursorMode" => in_array(($settings["cursorMode"] ?? "medium"), ["default", "medium", "large"], true) ? (string) $settings["cursorMode"] : "medium",
    "fontScale" => max(0.9, min(1.8, (float) ($settings["fontScale"] ?? 1))),
    "speechRate" => max(0.85, min(1.55, (float) ($settings["speechRate"] ?? 1.1)))
];

$settingsJson = json_encode($clean, JSON_UNESCAPED_UNICODE);
if ($settingsJson === false) {
    header("Location: ../../profile.php?error=1");
    exit();
}

$ok = updateUserAccessibilitySettings((int) $_SESSION["user_id"], $profile, $settingsJson);
if (!$ok) {
    header("Location: ../../profile.php?error=1");
    exit();
}

$_SESSION["a11y_profile"] = $profile;
$_SESSION["a11y_settings_json"] = $settingsJson;

header("Location: ../../profile.php?updated=1");
exit();
