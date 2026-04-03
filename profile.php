<?php
declare(strict_types=1);
require_once "inc/auth.php";
require_once "inc/database.php";
requireLogin();

$userId = (int) $_SESSION["user_id"];
$stored = getUserAccessibilitySettings($userId);
$profile = (string) ($stored["accessibility_profile"] ?? "none");
$settings = json_decode((string) ($stored["a11y_settings_json"] ?? ""), true);
if (!is_array($settings)) {
    $settings = [];
}
$allowedProfiles = ["none", "vision", "blind", "adhd", "motor", "color_blind", "dyslexic"];

$defaults = [
    "contrastMode" => "normal",
    "dyslexia" => false,
    "screenReader" => false,
    "language" => "en",
    "placement" => "br",
    "cursorMode" => "medium",
    "fontScale" => 1,
    "speechRate" => 1.1
];
$settings = array_merge($defaults, $settings);
if (($settings["contrastMode"] ?? "normal") === "high") {
    $settings["contrastMode"] = "dark";
}
if (($settings["contrastMode"] ?? "normal") === "invert" || ($settings["contrastMode"] ?? "normal") === "light") {
    $settings["contrastMode"] = "normal";
}
if ($profile === "cognitive") {
    $profile = "none";
}
if (!in_array($profile, $allowedProfiles, true)) {
    $profile = "none";
}
$settingsProfile = (string) ($settings["profile"] ?? "");
if ($profile === "none" && in_array($settingsProfile, $allowedProfiles, true)) {
    $profile = $settingsProfile;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profile | InclusiveSpace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/main.css">
</head>
<body class="bg-light">
    <?php include "inc/nav.inc.php"; ?>
    <main id="mainContent" class="container py-4 py-md-5">
        <header class="mb-4">
            <h1 class="h2 mb-1">Profile Settings</h1>
            <p class="text-muted mb-0">Set your default accessibility preferences for future logins.</p>
        </header>

        <?php if (isset($_GET["updated"]) && $_GET["updated"] === "1"): ?>
            <div class="alert alert-success">Profile updated successfully.</div>
        <?php endif; ?>
        <?php if (isset($_GET["error"]) && $_GET["error"] === "1"): ?>
            <div class="alert alert-danger">Unable to update profile. Please try again.</div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form method="post" action="actions/auth/process_profile.php" id="profileA11yForm" class="row g-3 profile-a11y-form">
                    <?php echo csrfInput(); ?>
                    <div class="col-12">
                        <p class="a11y-widget-label mb-1">Accessibility Profiles</p>
                    </div>
                    <div class="col-12">
                        <input type="hidden" id="accessibility_profile" name="accessibility_profile" value="<?php echo htmlspecialchars($profile); ?>" required>
                        <div class="profile-profile-grid" role="group" aria-label="Accessibility profile choices">
                            <button type="button" class="profile-profile-card" data-profile-choice="none">No profile</button>
                            <button type="button" class="profile-profile-card" data-profile-choice="vision"><span class="a11y-ui-icon" aria-hidden="true"><i class="fa-solid fa-eye"></i></span>Low Vision</button>
                            <button type="button" class="profile-profile-card" data-profile-choice="blind"><span class="a11y-ui-icon" aria-hidden="true"><i class="fa-solid fa-wave-square"></i></span>Blind</button>
                            <button type="button" class="profile-profile-card" data-profile-choice="adhd"><span class="a11y-ui-icon" aria-hidden="true"><i class="fa-solid fa-bullseye"></i></span>ADHD</button>
                            <button type="button" class="profile-profile-card" data-profile-choice="motor"><span class="a11y-ui-icon" aria-hidden="true"><i class="fa-solid fa-wheelchair"></i></span>Motor Impaired</button>
                            <button type="button" class="profile-profile-card" data-profile-choice="color_blind"><span class="a11y-ui-icon" aria-hidden="true"><i class="fa-solid fa-circle-half-stroke"></i></span>Color Blind</button>
                            <button type="button" class="profile-profile-card" data-profile-choice="dyslexic"><span class="a11y-ui-icon" aria-hidden="true"><i class="fa-solid fa-font"></i></span>Dyslexia</button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="contrast_mode" class="form-label"><span class="a11y-ui-icon" aria-hidden="true"><i class="fa-solid fa-circle-half-stroke"></i></span> Default Contrast</label>
                        <select id="contrast_mode" class="form-select">
                            <option value="normal" <?php echo $settings["contrastMode"] === "normal" ? "selected" : ""; ?>>Light</option>
                            <option value="dark" <?php echo $settings["contrastMode"] === "dark" ? "selected" : ""; ?>>Dark</option>
                        </select>
                    </div>
                    <div class="col-12 mt-2">
                        <p class="a11y-widget-label mb-1">Visual and Reading</p>
                    </div>
                    <div class="col-md-4">
                        <label for="language" class="form-label"><span class="a11y-ui-icon" aria-hidden="true"><i class="fa-solid fa-language"></i></span> Language</label>
                        <select id="language" class="form-select">
                            <option value="en" <?php echo $settings["language"] === "en" ? "selected" : ""; ?>>English</option>
                            <option value="zh-CN" <?php echo $settings["language"] === "zh-CN" ? "selected" : ""; ?>>Chinese (Simplified)</option>
                            <option value="ms" <?php echo $settings["language"] === "ms" ? "selected" : ""; ?>>Bahasa Melayu</option>
                            <option value="ta" <?php echo $settings["language"] === "ta" ? "selected" : ""; ?>>Tamil</option>
                            <option value="es" <?php echo $settings["language"] === "es" ? "selected" : ""; ?>>Spanish</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="placement" class="form-label"><span class="a11y-ui-icon" aria-hidden="true"><i class="fa-solid fa-up-down-left-right"></i></span> Widget Placement</label>
                        <select id="placement" class="form-select">
                            <option value="br" <?php echo $settings["placement"] === "br" ? "selected" : ""; ?>>Bottom Right</option>
                            <option value="bl" <?php echo $settings["placement"] === "bl" ? "selected" : ""; ?>>Bottom Left</option>
                            <option value="tr" <?php echo $settings["placement"] === "tr" ? "selected" : ""; ?>>Top Right</option>
                            <option value="tl" <?php echo $settings["placement"] === "tl" ? "selected" : ""; ?>>Top Left</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="cursor_mode" class="form-label"><span class="a11y-ui-icon" aria-hidden="true"><i class="fa-solid fa-arrow-pointer"></i></span> Cursor Size</label>
                        <select id="cursor_mode" class="form-select">
                            <option value="default" <?php echo $settings["cursorMode"] === "default" ? "selected" : ""; ?>>Default</option>
                            <option value="medium" <?php echo $settings["cursorMode"] === "medium" ? "selected" : ""; ?>>Medium</option>
                            <option value="large" <?php echo $settings["cursorMode"] === "large" ? "selected" : ""; ?>>Large</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="font_scale" class="form-label"><span class="a11y-ui-icon" aria-hidden="true"><i class="fa-solid fa-text-height"></i></span> Font Scale</label>
                        <input id="font_scale" type="number" min="0.9" max="1.8" step="0.01" class="form-control" value="<?php echo htmlspecialchars((string) $settings["fontScale"]); ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="speech_rate" class="form-label"><span class="a11y-ui-icon" aria-hidden="true"><i class="fa-solid fa-gauge-high"></i></span> Reader Pace</label>
                        <select id="speech_rate" class="form-select">
                            <option value="0.9" <?php echo (string) $settings["speechRate"] === "0.9" ? "selected" : ""; ?>>Slow</option>
                            <option value="1.1" <?php echo (string) $settings["speechRate"] === "1.1" ? "selected" : ""; ?>>Normal</option>
                            <option value="1.35" <?php echo (string) $settings["speechRate"] === "1.35" ? "selected" : ""; ?>>Fast</option>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="profile-toggle-card">
                            <input id="screen_reader" class="form-check-input" type="checkbox" <?php echo !empty($settings["screenReader"]) ? "checked" : ""; ?>>
                            <label class="profile-toggle-label" for="screen_reader"><span class="a11y-ui-icon" aria-hidden="true"><i class="fa-solid fa-volume-high"></i></span> Screen Reader Enabled</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <input type="hidden" name="a11y_settings_json" id="a11y_settings_json" value="">
                        <button type="submit" class="btn btn-dark">Save Profile</button>
                        <button type="button" class="btn btn-outline-dark ms-2" id="loadLocalA11y">Use Current Widget Settings</button>
                    </div>
                </form>
                <hr class="my-4">
                <section class="profile-preview" aria-label="Accessibility preview">
                    <p class="small text-muted mb-2">Live Preview</p>
                    <p class="mb-1">This preview updates as you adjust settings before saving.</p>
                    <div class="d-flex gap-2 flex-wrap">
                        <button type="button" class="btn btn-sm btn-dark">Primary Action</button>
                        <button type="button" class="btn btn-sm btn-outline-dark">Secondary Action</button>
                        <span class="badge tag">Example Badge</span>
                    </div>
                </section>
            </div>
        </div>
    </main>
    <?php include "inc/footer.inc.php"; ?>
    <script>
    (() => {
        const key = "a11y_widget_settings_v2";
        const form = document.getElementById("profileA11yForm");
        const payloadInput = document.getElementById("a11y_settings_json");
        const loadBtn = document.getElementById("loadLocalA11y");
        const root = document.documentElement;
        const profileInput = document.getElementById("accessibility_profile");
        const profileCards = document.querySelectorAll("[data-profile-choice]");
        const contrastSelect = document.getElementById("contrast_mode");
        const languageSelect = document.getElementById("language");
        const placementSelect = document.getElementById("placement");
        const cursorSelect = document.getElementById("cursor_mode");
        const fontScaleInput = document.getElementById("font_scale");
        const speechRateSelect = document.getElementById("speech_rate");
        const normalizeContrast = (mode) => {
            if (mode === "high") return "dark";
            if (mode === "invert" || mode === "light") return "normal";
            return mode === "dark" ? "dark" : "normal";
        };

        function buildPayload() {
            return {
                contrastMode: contrastSelect.value,
                profile: profileInput.value,
                dyslexia: profileInput.value === "dyslexic",
                screenReader: document.getElementById("screen_reader").checked,
                language: languageSelect.value,
                placement: placementSelect.value,
                cursorMode: cursorSelect.value,
                fontScale: Number(fontScaleInput.value || 1),
                speechRate: Number(speechRateSelect.value || 1.1)
            };
        }

        function applyProfilePreset(profile) {
            const presets = {
                none: { contrastMode: "normal", dyslexia: false, cursorMode: "medium", fontScale: 1 },
                vision: { contrastMode: "dark", dyslexia: false, cursorMode: "large", fontScale: 1.45, screenReader: true },
                blind: { contrastMode: "normal", dyslexia: false, cursorMode: "medium", fontScale: 1, screenReader: true },
                adhd: { contrastMode: "normal", dyslexia: false, cursorMode: "medium", fontScale: 1.06 },
                motor: { contrastMode: "normal", dyslexia: false, cursorMode: "large", fontScale: 1.08 },
                color_blind: { contrastMode: "normal", dyslexia: false, cursorMode: "medium", fontScale: 1.05 },
                dyslexic: { contrastMode: "normal", dyslexia: true, cursorMode: "medium", fontScale: 1.15 }
            };
            const preset = presets[profile];
            if (!preset) {
                return;
            }

            contrastSelect.value = preset.contrastMode;
            cursorSelect.value = preset.cursorMode;
            fontScaleInput.value = String(preset.fontScale);
            if (typeof preset.screenReader !== "undefined") {
                document.getElementById("screen_reader").checked = Boolean(preset.screenReader);
            }
        }

        function syncProfileCards(profile) {
            profileCards.forEach((card) => {
                const isActive = card.getAttribute("data-profile-choice") === profile;
                card.classList.toggle("is-active", isActive);
                card.setAttribute("aria-pressed", isActive ? "true" : "false");
            });
        }

        function setProfileSelection(profile) {
            profileInput.value = profile;
            syncProfileCards(profile);
        }

        function applyLivePreview() {
            const payload = buildPayload();
            payload.contrastMode = normalizeContrast(payload.contrastMode);
            root.classList.remove("a11y-dark", "a11y-contrast", "a11y-invert", "a11y-dyslexia", "a11y-focus-mode", "a11y-reduce-motion", "a11y-motor", "a11y-colorblind", "a11y-seizure", "a11y-cursor-medium", "a11y-cursor-large", "a11y-vision", "a11y-blind", "a11y-adhd");
            root.style.setProperty("--font-scale", String(Math.max(0.9, Math.min(1.8, Number(payload.fontScale) || 1))));

            if (payload.contrastMode === "dark") root.classList.add("a11y-dark");
            if (payload.dyslexia) root.classList.add("a11y-dyslexia");
            if (payload.cursorMode === "medium") root.classList.add("a11y-cursor-medium");
            if (payload.cursorMode === "large") root.classList.add("a11y-cursor-large");

            if (payload.profile === "adhd") root.classList.add("a11y-focus-mode");
            if (payload.profile === "adhd") root.classList.add("a11y-adhd", "a11y-reduce-motion");
            if (payload.profile === "motor") root.classList.add("a11y-motor");
            if (payload.profile === "color_blind") root.classList.add("a11y-colorblind");
            if (payload.profile === "dyslexic") root.classList.add("a11y-dyslexia");
            if (payload.profile === "vision") {
                root.classList.add("a11y-vision");
            }
        }

        if (form && payloadInput) {
            form.addEventListener("submit", () => {
                const activeCard = document.querySelector(".profile-profile-card.is-active");
                if (activeCard) {
                    const selectedProfile = activeCard.getAttribute("data-profile-choice");
                    if (selectedProfile) {
                        profileInput.value = selectedProfile;
                    }
                }
                const payload = buildPayload();
                payloadInput.value = JSON.stringify(payload);
                try {
                    localStorage.setItem(key, JSON.stringify(payload));
                } catch {}
            });
        }

        if (loadBtn) {
            loadBtn.addEventListener("click", () => {
                const raw = localStorage.getItem(key);
                if (!raw) {
                    return;
                }
                try {
                    const data = JSON.parse(raw);
                    if (data.contrastMode) contrastSelect.value = normalizeContrast(data.contrastMode);
                    if (data.profile) setProfileSelection(data.profile);
                    if (data.language) languageSelect.value = data.language;
                    if (data.placement) placementSelect.value = data.placement;
                    if (data.cursorMode) cursorSelect.value = data.cursorMode;
                    if (typeof data.fontScale !== "undefined") fontScaleInput.value = data.fontScale;
                    if (typeof data.speechRate !== "undefined" && speechRateSelect) speechRateSelect.value = String(data.speechRate);
                    document.getElementById("screen_reader").checked = Boolean(data.screenReader);
                } catch {}
                applyLivePreview();
            });
        }

        if (profileCards.length > 0) {
            profileCards.forEach((card) => {
                card.addEventListener("click", () => {
                    const profile = card.getAttribute("data-profile-choice") || "none";
                    setProfileSelection(profile);
                    applyProfilePreset(profile);
                    applyLivePreview();
                });
            });
        }

        if (profileInput) {
            profileInput.addEventListener("change", () => {
                applyProfilePreset(profileInput.value);
                applyLivePreview();
            });
        }

        ["contrast_mode", "screen_reader", "language", "placement", "cursor_mode", "font_scale", "speech_rate"].forEach((id) => {
            const el = document.getElementById(id);
            if (!el) return;
            el.addEventListener("change", applyLivePreview);
            el.addEventListener("input", applyLivePreview);
        });

        setProfileSelection(profileInput.value || "none");
        applyLivePreview();
    })();
    </script>
</body>
</html>
