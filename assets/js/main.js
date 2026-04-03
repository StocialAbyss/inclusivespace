const yearTarget = document.getElementById("yearNow");
if (yearTarget) {
    yearTarget.textContent = new Date().getFullYear();
}

function initBootstrapTooltips() {
    if (!window.bootstrap || !window.bootstrap.Tooltip) {
        return;
    }
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
        window.bootstrap.Tooltip.getOrCreateInstance(el);
    });
}

function injectCsrfIntoPostForms() {
    const token = typeof window.appCsrfToken === "string" ? window.appCsrfToken : "";
    if (!token) {
        return;
    }
    const forms = document.querySelectorAll("form");
    forms.forEach((form) => {
        const method = (form.getAttribute("method") || "get").toLowerCase();
        if (method !== "post") {
            return;
        }
        let input = form.querySelector('input[name="csrf_token"]');
        if (!(input instanceof HTMLInputElement)) {
            input = document.createElement("input");
            input.type = "hidden";
            input.name = "csrf_token";
            form.appendChild(input);
        }
        input.value = token;
    });
}

injectCsrfIntoPostForms();

const root = document.documentElement;
const shell = document.getElementById("a11yWidgetShell");
const trigger = document.getElementById("a11yWidgetTrigger");
const panel = document.getElementById("a11yWidgetPanel");
const closeBtn = document.getElementById("a11yWidgetClose");
const profileButtons = document.querySelectorAll("[data-profile]");
const dyslexiaToggle = document.getElementById("a11yDyslexiaToggle");
const readerToggle = document.getElementById("a11yReaderToggle");
const readerStatus = document.getElementById("a11yReaderStatus");
const readPageBtn = document.getElementById("a11yReadPage");
const stopReadBtn = document.getElementById("a11yStopRead");
const languageSelect = document.getElementById("a11yLanguage");
const resetBtn = document.getElementById("a11yReset");
const contrastButtons = document.querySelectorAll("[data-contrast-mode]");
const placementButtons = document.querySelectorAll("[data-widget-pos]");
const cursorButtons = document.querySelectorAll("[data-cursor-mode]");
const fontButtons = document.querySelectorAll("[data-font-scale]");
const speechRateButtons = document.querySelectorAll("[data-speech-rate]");
const a11yChatbotPanel = document.getElementById("chatbotPanel");
const chatbotShell = document.querySelector(".chatbot-shell");
const navBar = document.querySelector(".app-nav");
const panelBody = panel ? panel.querySelector(".a11y-widget-body") : null;
const serverPayload = typeof window.serverA11ySettings === "object" && window.serverA11ySettings !== null ? window.serverA11ySettings : null;

const storageKey = "a11y_widget_settings_v2";
const defaults = {
    contrastMode: "normal",
    profile: "none",
    dyslexia: false,
    screenReader: false,
    language: "en",
    placement: "br",
    cursorMode: "medium",
    fontScale: 1,
    speechRate: 1.1
};

let settings = loadSettings();
if (settings.profile === "dyslexic") {
    settings.dyslexia = true;
}
if (settings.profile === "cognitive") {
    settings.profile = "none";
}
if (settings.profile === "seizure") {
    settings.profile = "none";
}
if (settings.contrastMode === "high") {
    settings.contrastMode = "dark";
}
if (settings.contrastMode === "invert" || settings.contrastMode === "light") {
    settings.contrastMode = "normal";
}
let readerEnabled = false;
let googleTranslateReady = false;
let lastSpoken = "";
let lastSpeechAt = 0;
let syncTimer = null;
let suppressSync = true;

function loadSettings() {
    const raw = localStorage.getItem(storageKey);
    let localSettings = null;
    try {
        localSettings = raw ? JSON.parse(raw) : null;
    } catch {
        localSettings = null;
    }

    if (serverPayload && typeof serverPayload.settings === "object" && serverPayload.settings !== null) {
        const merged = {
            ...defaults,
            ...serverPayload.settings,
            ...(localSettings && typeof localSettings === "object" ? localSettings : {})
        };
        if (typeof serverPayload.profile === "string" && serverPayload.profile.trim() !== "" && (!localSettings || typeof localSettings.profile === "undefined")) {
            merged.profile = serverPayload.profile;
        }
        localStorage.setItem(storageKey, JSON.stringify(merged));
        return merged;
    }

    return { ...defaults, ...(localSettings && typeof localSettings === "object" ? localSettings : {}) };
}

function saveSettings() {
    localStorage.setItem(storageKey, JSON.stringify(settings));
    if (!suppressSync) {
        scheduleServerSync();
    }
}

function scheduleServerSync() {
    if (!serverPayload) {
        return;
    }
    if (syncTimer) {
        window.clearTimeout(syncTimer);
    }
    syncTimer = window.setTimeout(() => {
        syncTimer = null;
        syncServerSettings();
    }, 280);
}

function syncServerSettings() {
    if (!serverPayload) {
        return;
    }
    fetch("actions/auth/process_a11y_settings.php", {
        method: "POST",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify({
            profile: settings.profile,
            settings
        })
    }).catch(() => {
        // Keep UI responsive even if save fails; next change retries.
    });
}

function setPanelOpen(isOpen) {
    panel.classList.toggle("is-open", isOpen);
    trigger.setAttribute("aria-expanded", isOpen ? "true" : "false");
    updateWidgetGeometry();
}

function setActiveButton(nodeList, matchAttr, value) {
    nodeList.forEach((button) => {
        const isActive = button.getAttribute(matchAttr) === value;
        button.classList.toggle("is-active", isActive);
        button.setAttribute("aria-pressed", isActive ? "true" : "false");
    });
}

function announce(text) {
    if (readerStatus) {
        readerStatus.textContent = text;
    }
}

function setContrastMode(mode) {
    if (mode === "high") {
        mode = "dark";
    }
    if (mode === "invert" || mode === "light") {
        mode = "normal";
    }
    settings.contrastMode = mode;
    root.classList.remove("a11y-dark", "a11y-contrast", "a11y-invert");

    if (mode === "dark") {
        root.classList.add("a11y-dark");
    }

    setActiveButton(contrastButtons, "data-contrast-mode", mode);
    saveSettings();
    window.dispatchEvent(new CustomEvent("a11yContrastChanged", { detail: { enabled: mode !== "normal", mode } }));
    window.dispatchEvent(new CustomEvent("a11yModeChanged", { detail: { mode } }));
}

function setPlacement(pos) {
    settings.placement = pos;
    applyPlacementForLayout();
    setActiveButton(placementButtons, "data-widget-pos", pos);
    saveSettings();
}

function getEffectivePlacement() {
    const chatbotOpen = a11yChatbotPanel instanceof HTMLElement ? !a11yChatbotPanel.hidden : false;
    if (!chatbotOpen) {
        return settings.placement;
    }
    if (settings.placement === "br") {
        return "tr";
    }
    if (settings.placement === "bl") {
        return "tl";
    }
    return settings.placement;
}

function applyPlacementForLayout() {
    const effectivePlacement = getEffectivePlacement();
    shell.classList.remove("pos-br", "pos-bl", "pos-tr", "pos-tl");
    shell.classList.add(`pos-${effectivePlacement}`);
    root.setAttribute("data-a11y-pos", effectivePlacement);
    updateWidgetGeometry();
}

function getActivePlacement() {
    if (!shell) {
        return "br";
    }
    if (shell.classList.contains("pos-bl")) return "bl";
    if (shell.classList.contains("pos-tr")) return "tr";
    if (shell.classList.contains("pos-tl")) return "tl";
    return "br";
}

function getChatbotRect() {
    if (!(chatbotShell instanceof HTMLElement)) {
        return null;
    }
    const style = window.getComputedStyle(chatbotShell);
    if (style.display === "none" || style.visibility === "hidden") {
        return null;
    }
    const rect = chatbotShell.getBoundingClientRect();
    if (rect.width <= 0 || rect.height <= 0) {
        return null;
    }
    return rect;
}

function updateWidgetGeometry() {
    if (!(shell instanceof HTMLElement) || !(panel instanceof HTMLElement) || !(trigger instanceof HTMLElement)) {
        return;
    }

    const placement = getActivePlacement();
    const isBottomPlacement = placement === "br" || placement === "bl";
    const isRightPlacement = placement === "br" || placement === "tr";
    const viewportW = window.innerWidth;
    const viewportH = window.innerHeight;
    const margin = viewportW <= 768 ? 12 : 16;

    const navBottom = navBar instanceof HTMLElement ? Math.ceil(navBar.getBoundingClientRect().bottom) : 0;
    const topSafe = Math.max(margin, navBottom + 8);
    const chatbotRect = getChatbotRect();

    shell.style.removeProperty("top");
    shell.style.removeProperty("right");
    shell.style.removeProperty("bottom");
    shell.style.removeProperty("left");

    if (isRightPlacement) {
        shell.style.setProperty("right", `${margin}px`, "important");
    } else {
        shell.style.setProperty("left", `${margin}px`, "important");
    }

    if (isBottomPlacement) {
        let bottomOffset = margin;
        if (chatbotRect) {
            const reserve = Math.max(0, viewportH - chatbotRect.top + 10);
            bottomOffset = Math.max(bottomOffset, reserve);
        }
        shell.style.setProperty("bottom", `${bottomOffset}px`, "important");
    } else {
        shell.style.setProperty("top", `${topSafe}px`, "important");
    }

    if (panel.classList.contains("is-open")) {
        const bottomReserve = chatbotRect ? Math.max(margin, viewportH - chatbotRect.top + 8) : margin;
        const panelTop = topSafe;
        const panelWidth = Math.min(390, viewportW - margin * 2);
        let panelLeft = isRightPlacement ? viewportW - margin - panelWidth : margin;

        if (chatbotRect) {
            const overlapsVertically = chatbotRect.bottom > panelTop && chatbotRect.top < viewportH - bottomReserve;
            if (overlapsVertically) {
                if (isRightPlacement && chatbotRect.left < panelLeft + panelWidth + 8) {
                    panelLeft = Math.max(margin, chatbotRect.left - panelWidth - 12);
                }
                if (!isRightPlacement && chatbotRect.right > panelLeft - 8) {
                    panelLeft = Math.min(viewportW - margin - panelWidth, chatbotRect.right + 12);
                }
            }
        }

        panelLeft = Math.max(margin, Math.min(panelLeft, viewportW - margin - panelWidth));
        const panelMaxHeight = Math.max(220, viewportH - panelTop - bottomReserve);

        panel.style.setProperty("position", "fixed", "important");
        panel.style.setProperty("left", `${Math.round(panelLeft)}px`, "important");
        panel.style.setProperty("right", "auto", "important");
        panel.style.setProperty("top", `${Math.round(panelTop)}px`, "important");
        panel.style.setProperty("bottom", "auto", "important");
        panel.style.setProperty("width", `${Math.round(panelWidth)}px`, "important");
        panel.style.setProperty("max-height", `${Math.round(panelMaxHeight)}px`, "important");

        if (panelBody instanceof HTMLElement) {
            const bodyMax = Math.max(150, panelMaxHeight - 78);
            panelBody.style.setProperty("max-height", `${Math.round(bodyMax)}px`, "important");
            panelBody.style.setProperty("overflow", "auto", "important");
        }
    }
}

function setCursorMode(mode) {
    settings.cursorMode = mode;
    root.classList.remove("a11y-cursor-medium", "a11y-cursor-large");
    if (mode === "medium") {
        root.classList.add("a11y-cursor-medium");
    }
    if (mode === "large") {
        root.classList.add("a11y-cursor-large");
    }
    setActiveButton(cursorButtons, "data-cursor-mode", mode);
    saveSettings();
}

function setFontScale(scale) {
    const normalized = Math.max(0.9, Math.min(1.8, Number(scale) || 1));
    settings.fontScale = normalized;
    root.style.setProperty("--font-scale", String(normalized));
    setActiveButton(fontButtons, "data-font-scale", String(normalized));
    saveSettings();
}

function setDyslexia(enabled) {
    settings.dyslexia = enabled;
    root.classList.toggle("a11y-dyslexia", enabled);
    if (dyslexiaToggle) {
        dyslexiaToggle.textContent = enabled ? "On" : "Off";
        dyslexiaToggle.setAttribute("aria-pressed", enabled ? "true" : "false");
        dyslexiaToggle.classList.toggle("is-on", enabled);
    }
    saveSettings();
}

function setSpeechRate(rate) {
    const normalized = Math.max(0.85, Math.min(1.55, Number(rate) || 1.1));
    settings.speechRate = normalized;
    setActiveButton(speechRateButtons, "data-speech-rate", String(normalized));
    saveSettings();
}

function syncDyslexiaToggleAvailability() {
    if (!dyslexiaToggle) {
        return;
    }
    dyslexiaToggle.disabled = false;
    dyslexiaToggle.classList.remove("is-locked");
    dyslexiaToggle.textContent = settings.dyslexia ? "On" : "Off";
    dyslexiaToggle.setAttribute("aria-pressed", settings.dyslexia ? "true" : "false");
    dyslexiaToggle.classList.toggle("is-on", settings.dyslexia);
}

function setReader(enabled) {
    settings.screenReader = enabled;
    readerEnabled = enabled;
    root.classList.toggle("a11y-screen-reader", enabled);
    if (readerToggle) {
        readerToggle.textContent = enabled ? "On" : "Off";
        readerToggle.setAttribute("aria-pressed", enabled ? "true" : "false");
        readerToggle.classList.toggle("is-on", enabled);
    }
    if (!enabled && "speechSynthesis" in window) {
        window.speechSynthesis.cancel();
    }
    announce(enabled ? "Screen reader enabled." : "Screen reader disabled.");
    if (enabled) {
        window.setTimeout(() => readPageContent(), 120);
    }
    saveSettings();
}

function speakText(text) {
    const normalized = String(text || "").replace(/\s+/g, " ").trim();
    if (!normalized || !("speechSynthesis" in window)) {
        return;
    }

    const now = Date.now();
    if (normalized === lastSpoken && now - lastSpeechAt < 60) {
        return;
    }

    window.speechSynthesis.cancel();
    const utterance = new SpeechSynthesisUtterance(normalized.slice(0, 280));
    utterance.lang = settings.language === "en" ? "en-US" : settings.language;
    utterance.rate = Math.max(0.85, Math.min(1.55, Number(settings.speechRate) || 1.1));
    utterance.pitch = 1;
    window.speechSynthesis.speak(utterance);
    lastSpoken = normalized;
    lastSpeechAt = now;
}

function announceSetting(text) {
    announce(text);
    if (readerEnabled) {
        speakText(text);
    }
}

function getReadableTextFromElement(element) {
    if (!(element instanceof HTMLElement)) {
        return "";
    }
    const aria = element.getAttribute("aria-label");
    if (aria && aria.trim() !== "") {
        return aria.trim();
    }
    if (element instanceof HTMLInputElement || element instanceof HTMLTextAreaElement) {
        if (element.labels && element.labels.length > 0) {
            return `${element.labels[0].textContent || "Input"}: ${element.value || element.placeholder || ""}`;
        }
        return element.value || element.placeholder || element.name || "Input field";
    }
    return element.textContent ? element.textContent.trim() : "";
}

function isInsideA11yWidget(node) {
    if (!shell || !(node instanceof Node)) {
        return false;
    }
    return shell.contains(node);
}

function speakSelectionIfAny() {
    if (!readerEnabled) {
        return;
    }
    const selection = window.getSelection();
    if (!selection) {
        return;
    }
    const text = selection.toString().trim();
    if (text.length > 1) {
        speakText(text);
        announce("Reading highlighted text.");
    }
}

function readPageContent() {
    if (!readerEnabled) {
        return;
    }
    const chunks = [];
    const sourceRoot = document.querySelector("main") || document.body;
    const nodes = sourceRoot.querySelectorAll("h1, h2, h3, p, li, label, button, a");
    nodes.forEach((node) => {
        if (isInsideA11yWidget(node)) {
            return;
        }
        const text = node.textContent ? node.textContent.trim() : "";
        if (text.length > 1) {
            chunks.push(text);
        }
    });
    if (chunks.length === 0) {
        return;
    }
    speakText(chunks.slice(0, 45).join(". "));
    announce("Reading page content.");
}

function setSeizureSafeMotion(disable) {
    const carousels = document.querySelectorAll(".carousel");
    carousels.forEach((carousel) => {
        if (!(carousel instanceof HTMLElement)) {
            return;
        }
        if (disable) {
            if (!carousel.dataset.a11yOriginalRide) {
                carousel.dataset.a11yOriginalRide = carousel.getAttribute("data-bs-ride") || "";
            }
            if (!carousel.dataset.a11yOriginalInterval) {
                carousel.dataset.a11yOriginalInterval = carousel.getAttribute("data-bs-interval") || "";
            }
            carousel.setAttribute("data-bs-ride", "false");
            carousel.setAttribute("data-bs-interval", "false");
            if (window.bootstrap && window.bootstrap.Carousel) {
                const instance = window.bootstrap.Carousel.getOrCreateInstance(carousel);
                instance.pause();
            }
            return;
        }
        if (carousel.dataset.a11yOriginalRide) {
            carousel.setAttribute("data-bs-ride", carousel.dataset.a11yOriginalRide);
        }
        if (carousel.dataset.a11yOriginalInterval) {
            carousel.setAttribute("data-bs-interval", carousel.dataset.a11yOriginalInterval);
        }
    });
}

function applyProfile(profile) {
    settings.profile = profile;
    applyProfileVisualStates(profile);

    if (profile === "vision") {
        setContrastMode("dark");
        setDyslexia(false);
        setCursorMode("large");
        setFontScale(1.45);
        root.classList.add("a11y-vision");
        announceSetting("Low vision profile enabled.");
    }
    if (profile === "blind") {
        setReader(true);
        announceSetting("Blind profile enabled. Screen reader activated.");
    }
    if (profile === "adhd") {
        setContrastMode("normal");
        setDyslexia(false);
        setCursorMode("medium");
        setFontScale(1.06);
        root.classList.add("a11y-focus-mode");
        root.classList.add("a11y-adhd");
        root.classList.add("a11y-reduce-motion");
        announceSetting("ADHD profile enabled.");
    }
    if (profile === "motor") {
        setContrastMode("normal");
        setDyslexia(false);
        setCursorMode("large");
        setFontScale(1.08);
        root.classList.add("a11y-motor");
        announceSetting("Motor impaired profile enabled.");
    }
    if (profile === "color_blind") {
        setContrastMode("normal");
        setDyslexia(false);
        setCursorMode("medium");
        setFontScale(1.05);
        root.classList.add("a11y-colorblind");
        announceSetting("Color blind profile enabled.");
    }
    if (profile === "dyslexic") {
        setContrastMode("normal");
        setDyslexia(true);
        setCursorMode("medium");
        setFontScale(1.15);
        announceSetting("Dyslexia profile enabled.");
    }
    if (profile === "none") {
        setContrastMode("normal");
        setDyslexia(false);
        setCursorMode("medium");
        setFontScale(1);
        announceSetting("Accessibility profile reset.");
    }

    setActiveButton(profileButtons, "data-profile", profile);
    syncDyslexiaToggleAvailability();
    saveSettings();
}

function applyProfileVisualStates(profile) {
    root.classList.remove("a11y-reduce-motion", "a11y-focus-mode", "a11y-motor", "a11y-colorblind", "a11y-seizure", "a11y-vision", "a11y-blind", "a11y-adhd");
    setSeizureSafeMotion(false);

    if (profile === "vision") {
        root.classList.add("a11y-vision");
    }
    if (profile === "adhd") {
        root.classList.add("a11y-focus-mode");
        root.classList.add("a11y-adhd");
        root.classList.add("a11y-reduce-motion");
    }
    if (profile === "motor") {
        root.classList.add("a11y-motor");
    }
    if (profile === "color_blind") {
        root.classList.add("a11y-colorblind");
    }
}

function readPageAloud() {
    if (!readerEnabled) {
        announce("Enable screen reader first.");
        return;
    }
    const selection = window.getSelection();
    const selected = selection ? selection.toString().trim() : "";
    if (selected.length > 1) {
        speakText(selected);
        announce("Reading highlighted text.");
        return;
    }
    readPageContent();
}

function setLanguage(lang) {
    settings.language = lang;
    root.setAttribute("lang", lang);
    if (languageSelect) {
        languageSelect.value = lang;
    }
    saveSettings();
    applyGoogleTranslate(lang);
}

function applyGoogleTranslate(lang) {
    if (!googleTranslateReady) {
        return;
    }
    const combo = document.querySelector(".goog-te-combo");
    if (!combo) {
        return;
    }
    combo.value = lang;
    combo.dispatchEvent(new Event("change"));
}

function loadGoogleTranslate() {
    if (window.google && window.google.translate && window.google.translate.TranslateElement) {
        initGoogleTranslate();
        return;
    }
    window.googleTranslateElementInit = () => {
        initGoogleTranslate();
    };
    const script = document.createElement("script");
    script.src = "https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit";
    script.defer = true;
    document.body.appendChild(script);
}

function initGoogleTranslate() {
    const host = document.getElementById("google_translate_element");
    if (!host) {
        return;
    }
    // @ts-ignore
    new window.google.translate.TranslateElement(
        {
            pageLanguage: "en",
            autoDisplay: false,
            includedLanguages: "en,zh-CN,ms,ta,es"
        },
        "google_translate_element"
    );
    googleTranslateReady = true;
    setTimeout(() => applyGoogleTranslate(settings.language), 350);
}

function resetAll() {
    settings = { ...defaults };
    applySettings();
}

function applySettings() {
    settings.dyslexia = settings.profile === "dyslexic";
    setContrastMode(settings.contrastMode);
    setPlacement(settings.placement);
    setCursorMode(settings.cursorMode || "medium");
    setFontScale(settings.fontScale || 1);
    setSpeechRate(settings.speechRate || 1.1);
    setDyslexia(Boolean(settings.dyslexia));
    setReader(Boolean(settings.screenReader));
    applyProfileVisualStates(settings.profile || "none");
    setActiveButton(profileButtons, "data-profile", settings.profile || "none");
    setLanguage(settings.language);
}

    if (shell && trigger && panel) {
    trigger.addEventListener("click", () => {
        setPanelOpen(!panel.classList.contains("is-open"));
    });

    if (closeBtn) {
        closeBtn.addEventListener("click", () => setPanelOpen(false));
    }

    document.addEventListener("click", (event) => {
        const target = event.target;
        if (!(target instanceof Node)) {
            return;
        }
        if (shell.contains(target)) {
            return;
        }
        setPanelOpen(false);
    });

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape") {
            setPanelOpen(false);
            return;
        }
        if (event.key === "Tab" && readerEnabled) {
            window.setTimeout(() => {
                const target = document.activeElement;
                const text = getReadableTextFromElement(target);
                if (text) {
                    speakText(text);
                    announce(`Reading focused item: ${text.slice(0, 60)}.`);
                }
            }, 0);
        }
    });

    document.addEventListener("mouseup", () => {
        speakSelectionIfAny();
    });

    document.addEventListener("keyup", (event) => {
        if (!readerEnabled) {
            return;
        }
        if (event.key === "Shift" || event.key.startsWith("Arrow")) {
            speakSelectionIfAny();
        }
    });

    shell.addEventListener("click", (event) => {
        if (!readerEnabled) {
            return;
        }
        const target = event.target;
        const text = getReadableTextFromElement(target);
        if (text) {
            speakText(text);
            announce(`Reading menu item: ${text.slice(0, 70)}.`);
        }
    });

    contrastButtons.forEach((button) => {
        button.addEventListener("click", () => {
            const mode = button.getAttribute("data-contrast-mode") || "normal";
            setContrastMode(mode);
            const modeLabel = mode === "normal" ? "Light contrast mode enabled." : `${mode.charAt(0).toUpperCase()}${mode.slice(1)} mode enabled.`;
            announceSetting(modeLabel);
        });
    });

    placementButtons.forEach((button) => {
        button.addEventListener("click", () => {
            const pos = button.getAttribute("data-widget-pos") || "br";
            setPlacement(pos);
            announceSetting(`Widget moved to ${button.textContent || "selected"} position.`);
        });
    });

    if (a11yChatbotPanel instanceof HTMLElement) {
        const syncPositionAgainstChatbot = () => {
            updateWidgetGeometry();
        };
        const observer = new MutationObserver(syncPositionAgainstChatbot);
        observer.observe(a11yChatbotPanel, { attributes: true, attributeFilter: ["hidden"] });
        document.addEventListener("chatbot:toggle", syncPositionAgainstChatbot);
    }

    window.addEventListener("resize", updateWidgetGeometry);
    window.addEventListener("orientationchange", updateWidgetGeometry);
    window.addEventListener("scroll", updateWidgetGeometry, { passive: true });

    cursorButtons.forEach((button) => {
        button.addEventListener("click", () => {
            const mode = button.getAttribute("data-cursor-mode") || "medium";
            setCursorMode(mode);
            announceSetting(`${mode.charAt(0).toUpperCase()}${mode.slice(1)} cursor enabled.`);
        });
    });

    fontButtons.forEach((button) => {
        button.addEventListener("click", () => {
            const scale = button.getAttribute("data-font-scale") || "1";
            setFontScale(scale);
            announceSetting(`Font size set to ${scale} times.`);
        });
    });

    speechRateButtons.forEach((button) => {
        button.addEventListener("click", () => {
            const rate = button.getAttribute("data-speech-rate") || "1.1";
            setSpeechRate(rate);
            announceSetting(`Screen reader pace set to ${button.textContent || "selected"}.`);
        });
    });

    profileButtons.forEach((button) => {
        button.addEventListener("click", () => {
            const profile = button.getAttribute("data-profile") || "none";
            applyProfile(profile);
        });
    });

    if (dyslexiaToggle) {
        dyslexiaToggle.addEventListener("click", () => {
            const enabled = !settings.dyslexia;
            setDyslexia(enabled);
            announceSetting(enabled ? "Dyslexia friendly mode enabled." : "Dyslexia friendly mode disabled.");
        });
    }

    if (readerToggle) {
        readerToggle.addEventListener("click", () => {
            const enabled = !settings.screenReader;
            setReader(enabled);
        });
    }

    if (readPageBtn) {
        readPageBtn.addEventListener("click", readPageAloud);
    }

    if (stopReadBtn) {
        stopReadBtn.addEventListener("click", () => {
            if ("speechSynthesis" in window) {
                window.speechSynthesis.cancel();
            }
            announce("Reading stopped.");
        });
    }

    if (languageSelect) {
        languageSelect.addEventListener("change", () => {
            setLanguage(languageSelect.value);
        });
    }

    if (resetBtn) {
        resetBtn.addEventListener("click", resetAll);
    }

    applySettings();
    updateWidgetGeometry();
    syncDyslexiaToggleAvailability();
    suppressSync = false;
    loadGoogleTranslate();
    initBootstrapTooltips();
}
