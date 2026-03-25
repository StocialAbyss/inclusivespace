<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function isLoggedIn(): bool {
    return isset($_SESSION["user_id"]) && (int) $_SESSION["user_id"] > 0;
}

function isAdmin(): bool {
    //return isLoggedIn() && (($_SESSION["user_role"] ?? "user") === "admin");
    return isLoggedIn() && (($_SESSION["role"] ?? "user") === "admin");
}

function authRedirectPath(string $target): string {
    $self = $_SERVER["PHP_SELF"] ?? "";
    $normalized = str_replace("\\", "/", $self);
    $actionsPos = strpos($normalized, "/actions/");
    if ($actionsPos !== false) {
        $suffix = trim(substr($normalized, $actionsPos + strlen("/actions/")), "/");
        $depth = max(1, count(array_filter(explode("/", $suffix))));
        return str_repeat("../", $depth) . ltrim($target, "/");
    }
    return $target;
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header("Location: " . authRedirectPath("login.php?error=login_required"));
        exit();
    }
}

function requireAdmin(): void {
    if (!isAdmin()) {
        header("Location: " . authRedirectPath("login.php?error=admin_required"));
        exit();
    }
}
?>
