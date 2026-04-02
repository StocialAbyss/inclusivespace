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

$defaults = [
    "contrastMode" => "normal",
    "dyslexia" => false,
    "screenReader" => false,
    "language" => "en",
    "placement" => "br",
    "cursorMode" => "medium",
    "fontScale" => 1
];
$settings = array_merge($defaults, $settings);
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
                    <div class="col-12">
                        <p class="a11y-widget-label mb-1">Accessibility Profiles</p>
                    </div>
                    <div class="col-md-6">
                        <label for="accessibility_profile" class="form-label"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3a9 9 0 0 0-9 9h9V3Zm0 18a9 9 0 0 0 9-9h-9v9Z"/></svg></span> Accessibility Profile</label>
                        <select id="accessibility_profile" name="accessibility_profile" class="form-select" required>
                            <option value="none" <?php echo $profile === "none" ? "selected" : ""; ?>>No profile</option>
                            <option value="vision" <?php echo $profile === "vision" ? "selected" : ""; ?>>Vision Impaired</option>
                            <option value="seizure" <?php echo $profile === "seizure" ? "selected" : ""; ?>>Seizure Safe</option>
                            <option value="adhd" <?php echo $profile === "adhd" ? "selected" : ""; ?>>ADHD Friendly</option>
                            <option value="motor" <?php echo $profile === "motor" ? "selected" : ""; ?>>Motor Impaired</option>
                            <option value="color_blind" <?php echo $profile === "color_blind" ? "selected" : ""; ?>>Color Blind Friendly</option>
                            <option value="dyslexic" <?php echo $profile === "dyslexic" ? "selected" : ""; ?>>Dyslexic Friendly</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="contrast_mode" class="form-label"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3a9 9 0 1 0 0 18V3Z"/></svg></span> Default Contrast</label>
                        <select id="contrast_mode" class="form-select">
                            <option value="normal" <?php echo $settings["contrastMode"] === "normal" ? "selected" : ""; ?>>Normal</option>
                            <option value="dark" <?php echo $settings["contrastMode"] === "dark" ? "selected" : ""; ?>>Dark</option>
                            <option value="high" <?php echo $settings["contrastMode"] === "high" ? "selected" : ""; ?>>High Contrast</option>
                            <option value="invert" <?php echo $settings["contrastMode"] === "invert" ? "selected" : ""; ?>>Invert</option>
                        </select>
                    </div>
                    <div class="col-12 mt-2">
                        <p class="a11y-widget-label mb-1">Visual and Reading</p>
                    </div>
                    <div class="col-md-4">
                        <label for="language" class="form-label"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2Z"/></svg></span> Language</label>
                        <select id="language" class="form-select">
                            <option value="en" <?php echo $settings["language"] === "en" ? "selected" : ""; ?>>English</option>
                            <option value="zh-CN" <?php echo $settings["language"] === "zh-CN" ? "selected" : ""; ?>>Chinese (Simplified)</option>
                            <option value="ms" <?php echo $settings["language"] === "ms" ? "selected" : ""; ?>>Bahasa Melayu</option>
                            <option value="ta" <?php echo $settings["language"] === "ta" ? "selected" : ""; ?>>Tamil</option>
                            <option value="es" <?php echo $settings["language"] === "es" ? "selected" : ""; ?>>Spanish</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="placement" class="form-label"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 3h8v8H3V3Zm10 0h8v8h-8V3ZM3 13h8v8H3v-8Zm10 8v-8h8v8h-8Z"/></svg></span> Widget Placement</label>
                        <select id="placement" class="form-select">
                            <option value="br" <?php echo $settings["placement"] === "br" ? "selected" : ""; ?>>Bottom Right</option>
                            <option value="bl" <?php echo $settings["placement"] === "bl" ? "selected" : ""; ?>>Bottom Left</option>
                            <option value="tr" <?php echo $settings["placement"] === "tr" ? "selected" : ""; ?>>Top Right</option>
                            <option value="tl" <?php echo $settings["placement"] === "tl" ? "selected" : ""; ?>>Top Left</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="cursor_mode" class="form-label"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 3v18l5.8-5.8h4.4L9.9 9H15L4 3Z"/></svg></span> Cursor Size</label>
                        <select id="cursor_mode" class="form-select">
                            <option value="default" <?php echo $settings["cursorMode"] === "default" ? "selected" : ""; ?>>Default</option>
                            <option value="medium" <?php echo $settings["cursorMode"] === "medium" ? "selected" : ""; ?>>Medium</option>
                            <option value="large" <?php echo $settings["cursorMode"] === "large" ? "selected" : ""; ?>>Large</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="font_scale" class="form-label"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 6h7v2H4V6Zm0 5h10v2H4v-2Zm0 5h7v2H4v-2Zm12-9h4v2h-4V7Zm0 8h4v2h-4v-2Z"/></svg></span> Font Scale</label>
                        <input id="font_scale" type="number" min="0.9" max="1.8" step="0.01" class="form-control" value="<?php echo htmlspecialchars((string) $settings["fontScale"]); ?>">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check" id="dyslexia_field_wrap">
                            <input id="dyslexia" class="form-check-input" type="checkbox" <?php echo !empty($settings["dyslexia"]) ? "checked" : ""; ?>>
                            <label class="form-check-label" for="dyslexia" id="dyslexia_label"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 4h16v3H4V4Zm0 6h12v3H4v-3Zm0 6h16v3H4v-3Z"/></svg></span> Dyslexia Friendly</label>
                        </div>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check">
                            <input id="screen_reader" class="form-check-input" type="checkbox" <?php echo !empty($settings["screenReader"]) ? "checked" : ""; ?>>
                            <label class="form-check-label" for="screen_reader"><span class="a11y-ui-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 12a9 9 0 0 1 9-9 8.9 8.9 0 0 1 8.8 7h-2.1A6.9 6.9 0 0 0 12 5a7 7 0 0 0-6.9 6h2.4l-3.5 4-3.4-4H3Z"/></svg></span> Screen Reader Enabled</label>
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
        const profileSelect = document.getElementById("accessibility_profile");
        const contrastSelect = document.getElementById("contrast_mode");
        const languageSelect = document.getElementById("language");
        const placementSelect = document.getElementById("placement");
        const cursorSelect = document.getElementById("cursor_mode");
        const fontScaleInput = document.getElementById("font_scale");
        const dyslexiaCheckbox = document.getElementById("dyslexia");
        const dyslexiaLabel = document.getElementById("dyslexia_label");

        function buildPayload() {
            return {
                contrastMode: contrastSelect.value,
                profile: profileSelect.value,
                dyslexia: dyslexiaCheckbox.checked,
                screenReader: document.getElementById("screen_reader").checked,
                language: languageSelect.value,
                placement: placementSelect.value,
                cursorMode: cursorSelect.value,
                fontScale: Number(fontScaleInput.value || 1)
            };
        }

        function applyProfilePreset(profile) {
            const presets = {
                none: { contrastMode: "normal", dyslexia: false, cursorMode: "medium", fontScale: 1 },
                vision: { contrastMode: "high", dyslexia: true, cursorMode: "large", fontScale: 1.2, screenReader: true },
                seizure: { contrastMode: "normal", dyslexia: false, cursorMode: "medium", fontScale: 1 },
                adhd: { contrastMode: "normal", dyslexia: false, cursorMode: "medium", fontScale: 1.06 },
                motor: { contrastMode: "normal", dyslexia: false, cursorMode: "large", fontScale: 1.08 },
                color_blind: { contrastMode: "high", dyslexia: false, cursorMode: "medium", fontScale: 1.05 },
                dyslexic: { contrastMode: "normal", dyslexia: true, cursorMode: "medium", fontScale: 1.15 }
            };
            const preset = presets[profile];
            if (!preset) {
                return;
            }

            contrastSelect.value = preset.contrastMode;
            cursorSelect.value = preset.cursorMode;
            fontScaleInput.value = String(preset.fontScale);
            dyslexiaCheckbox.checked = Boolean(preset.dyslexia);
            if (typeof preset.screenReader !== "undefined") {
                document.getElementById("screen_reader").checked = Boolean(preset.screenReader);
            }
        }

        function syncDyslexiaControl(profile) {
            const lockedByProfile = profile === "dyslexic";
            dyslexiaCheckbox.disabled = lockedByProfile;
            if (lockedByProfile) {
                dyslexiaCheckbox.checked = true;
            }
            if (dyslexiaLabel) {
                dyslexiaLabel.textContent = lockedByProfile ? "Included in Dyslexic Profile" : "Dyslexia Friendly";
            }
        }

        function applyLivePreview() {
            const payload = buildPayload();
            root.classList.remove("a11y-dark", "a11y-contrast", "a11y-invert", "a11y-dyslexia", "a11y-focus-mode", "a11y-reduce-motion", "a11y-motor", "a11y-colorblind", "a11y-cursor-medium", "a11y-cursor-large");
            root.style.setProperty("--font-scale", String(Math.max(0.9, Math.min(1.8, Number(payload.fontScale) || 1))));

            if (payload.contrastMode === "dark") root.classList.add("a11y-dark");
            if (payload.contrastMode === "high") root.classList.add("a11y-contrast");
            if (payload.contrastMode === "invert") root.classList.add("a11y-invert");
            if (payload.dyslexia) root.classList.add("a11y-dyslexia");
            if (payload.cursorMode === "medium") root.classList.add("a11y-cursor-medium");
            if (payload.cursorMode === "large") root.classList.add("a11y-cursor-large");

            if (payload.profile === "seizure") root.classList.add("a11y-reduce-motion");
            if (payload.profile === "adhd") root.classList.add("a11y-focus-mode");
            if (payload.profile === "motor") root.classList.add("a11y-motor");
            if (payload.profile === "color_blind") root.classList.add("a11y-colorblind");
            if (payload.profile === "dyslexic") root.classList.add("a11y-dyslexia");
            if (payload.profile === "vision") {
                root.classList.add("a11y-contrast", "a11y-dyslexia");
            }
        }

        if (form && payloadInput) {
            form.addEventListener("submit", () => {
                payloadInput.value = JSON.stringify(buildPayload());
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
                    if (data.contrastMode) contrastSelect.value = data.contrastMode;
                    if (data.profile) profileSelect.value = data.profile;
                    if (data.language) languageSelect.value = data.language;
                    if (data.placement) placementSelect.value = data.placement;
                    if (data.cursorMode) cursorSelect.value = data.cursorMode;
                    if (typeof data.fontScale !== "undefined") fontScaleInput.value = data.fontScale;
                    dyslexiaCheckbox.checked = Boolean(data.dyslexia);
                    document.getElementById("screen_reader").checked = Boolean(data.screenReader);
                } catch {}
                syncDyslexiaControl(profileSelect.value);
                applyLivePreview();
            });
        }

        if (profileSelect) {
            profileSelect.addEventListener("change", () => {
                applyProfilePreset(profileSelect.value);
                syncDyslexiaControl(profileSelect.value);
                applyLivePreview();
            });
        }

        ["contrast_mode", "accessibility_profile", "dyslexia", "screen_reader", "language", "placement", "cursor_mode", "font_scale"].forEach((id) => {
            const el = document.getElementById(id);
            if (!el) return;
            el.addEventListener("change", applyLivePreview);
            el.addEventListener("input", applyLivePreview);
        });

        syncDyslexiaControl(profileSelect.value);
        applyLivePreview();
    })();
    </script>
</body>
</html>
