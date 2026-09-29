// The initial theme is set by the inline script in <head> (before paint); this wires the toggle.
const KEY = "novytas-theme";
const root = document.documentElement;
const system = window.matchMedia("(prefers-color-scheme: dark)");

function stored() {
    try { return localStorage.getItem(KEY); } catch { return null; }
}

function apply(theme) {
    root.dataset.theme = theme;
    document.querySelectorAll("[data-theme-toggle]").forEach(button => {
        const dark = theme === "dark";
        button.setAttribute("aria-pressed", String(dark));
        button.setAttribute("aria-label", dark ? "Гэрэл горим руу шилжих" : "Харанхуй горим руу шилжих");
        button.title = button.getAttribute("aria-label");
    });
    document.querySelector('meta[name="theme-color"]')?.setAttribute("content", theme === "dark" ? "#141a16" : "#196646");
}

apply(root.dataset.theme === "dark" ? "dark" : "light");

document.querySelectorAll("[data-theme-toggle]").forEach(button => {
    button.addEventListener("click", () => {
        const next = root.dataset.theme === "dark" ? "light" : "dark";
        try { localStorage.setItem(KEY, next); } catch { /* private mode: still switch for this page */ }
        apply(next);
    });
});

// Follow the OS setting until the visitor picks a theme themselves.
system.addEventListener("change", event => {
    if (!stored()) apply(event.matches ? "dark" : "light");
});
