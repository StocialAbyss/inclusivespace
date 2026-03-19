const yearTarget = document.getElementById("yearNow");
if (yearTarget) {
    yearTarget.textContent = new Date().getFullYear();
}

const contrastToggle = document.getElementById("contrastToggle");
const fontButtons = document.querySelectorAll("[data-font]");
const cursorButtons = document.querySelectorAll("[data-cursor]");
const a11yTopbar = document.getElementById("a11yTopbar");
const a11yMobileToggle = document.getElementById("a11yMobileToggle");
const root = document.documentElement;

function setFontScale(scale) {
    root.style.setProperty("--font-scale", String(scale));
    localStorage.setItem("a11y_font_scale", String(scale));
}

function setContrast(enabled) {
    root.classList.toggle("a11y-contrast", enabled);
    localStorage.setItem("a11y_contrast", enabled ? "1" : "0");
    window.dispatchEvent(new CustomEvent("a11yContrastChanged", { detail: { enabled } }));
}

function setCursor(mode) {
    root.classList.remove("a11y-cursor-large", "a11y-cursor-yellow");
    if (mode === "large") {
        root.classList.add("a11y-cursor-large");
    }
    if (mode === "yellow") {
        root.classList.add("a11y-cursor-yellow");
    }
    localStorage.setItem("a11y_cursor", mode);
}

function loadA11ySettings() {
    const savedScale = localStorage.getItem("a11y_font_scale");
    const savedContrast = localStorage.getItem("a11y_contrast");
    const savedCursor = localStorage.getItem("a11y_cursor");

    if (savedScale) {
        setFontScale(savedScale);
    }
    setContrast(savedContrast === "1");
    if (savedCursor) {
        setCursor(savedCursor);
    }
}

if (contrastToggle) {
    contrastToggle.addEventListener("click", () => {
        setContrast(!root.classList.contains("a11y-contrast"));
    });
}

if (a11yMobileToggle && a11yTopbar) {
    const toggleMenu = (event) => {
        event.preventDefault();
        event.stopPropagation();
        const isOpen = a11yTopbar.classList.toggle("is-open");
        a11yMobileToggle.setAttribute("aria-expanded", isOpen ? "true" : "false");
    };

    a11yMobileToggle.addEventListener("click", toggleMenu);

    document.addEventListener("click", (event) => {
        if (!a11yTopbar.classList.contains("is-open")) {
            return;
        }
        const target = event.target;
        if (!(target instanceof Node)) {
            return;
        }
        if (a11yTopbar.contains(target) || a11yMobileToggle.contains(target)) {
            return;
        }
        a11yTopbar.classList.remove("is-open");
        a11yMobileToggle.setAttribute("aria-expanded", "false");
    });

    window.addEventListener("resize", () => {
        if (window.innerWidth > 767.98) {
            a11yTopbar.classList.remove("is-open");
            a11yMobileToggle.setAttribute("aria-expanded", "false");
        }
    });

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape") {
            a11yTopbar.classList.remove("is-open");
            a11yMobileToggle.setAttribute("aria-expanded", "false");
        }
    });
}

fontButtons.forEach((button) => {
    button.addEventListener("click", () => {
        const scale = button.dataset.font || "1";
        setFontScale(scale);
    });
});

cursorButtons.forEach((button) => {
    button.addEventListener("click", () => {
        const mode = button.dataset.cursor || "default";
        setCursor(mode);
    });
});

loadA11ySettings();
