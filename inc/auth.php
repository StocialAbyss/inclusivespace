<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
    session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/",
        "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
        "httponly" => true,
        "samesite" => "Lax"
    ]);
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!headers_sent()) {
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: SAMEORIGIN");
    header("Referrer-Policy: strict-origin-when-cross-origin");
    header("Permissions-Policy: geolocation=(), microphone=(), camera=()");
    header(
        "Content-Security-Policy: default-src 'self'; " .
        "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://translate.google.com https://translate.googleapis.com https://translate-pa.googleapis.com https://www.gstatic.com; " .
        "script-src-elem 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://translate.google.com https://translate.googleapis.com https://translate-pa.googleapis.com https://www.gstatic.com; " .
        "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com https://www.gstatic.com; " .
        "style-src-elem 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com https://www.gstatic.com; " .
        "font-src 'self' https://cdnjs.cloudflare.com https://fonts.gstatic.com data:; " .
        "img-src 'self' data: https:; " .
        "connect-src 'self' https://translate-pa.googleapis.com https://translate.googleapis.com http://translate.googleapis.com https://translate.google.com https:; " .
        "frame-src 'self' https://translate.google.com https://translate.googleapis.com http://translate.googleapis.com; " .
        "object-src 'none'; base-uri 'self'; frame-ancestors 'self'; " .
        "form-action 'self' https://translate.googleapis.com http://translate.googleapis.com;"
    );
}

function csrfToken(): string {
    if (empty($_SESSION["csrf_token"]) || !is_string($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf_token"];
}

function csrfInput(): string {
    $token = htmlspecialchars(csrfToken(), ENT_QUOTES, "UTF-8");
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

function validateCsrfToken(?string $token): bool {
    if (!is_string($token) || $token === "") {
        return false;
    }
    $sessionToken = $_SESSION["csrf_token"] ?? "";
    return is_string($sessionToken) && $sessionToken !== "" && hash_equals($sessionToken, $token);
}

function requireCsrfToken(?string $redirectPath = null): void {
    $token = $_POST["csrf_token"] ?? "";
    if (validateCsrfToken(is_string($token) ? $token : null)) {
        return;
    }

    if ($redirectPath) {
        $sep = str_contains($redirectPath, "?") ? "&" : "?";
        header("Location: " . $redirectPath . $sep . "error=csrf");
    } else {
        http_response_code(403);
        header("Content-Type: text/plain; charset=UTF-8");
        echo "Invalid CSRF token.";
    }
    exit();
}

function shouldEnforceCsrfForCurrentRequest(): bool {
    if (PHP_SAPI === "cli") {
        return false;
    }
    if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
        return false;
    }
    $script = str_replace("\\", "/", (string) ($_SERVER["SCRIPT_NAME"] ?? ""));
    if (!str_contains($script, "/actions/")) {
        return false;
    }
    $contentType = strtolower((string) ($_SERVER["CONTENT_TYPE"] ?? ""));
    if (str_contains($contentType, "application/json")) {
        return false;
    }
    return true;
}

if (shouldEnforceCsrfForCurrentRequest()) {
    $token = $_POST["csrf_token"] ?? "";
    if (!validateCsrfToken(is_string($token) ? $token : null)) {
        http_response_code(403);
        header("Content-Type: text/plain; charset=UTF-8");
        echo "Invalid CSRF token.";
        exit();
    }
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
