import "./theme";
document.documentElement.classList.add("js");

document.querySelectorAll("[data-lock-submit]").forEach(form => {
    form.addEventListener("submit", event => {
        if (form.dataset.submitting) { event.preventDefault(); return; }
        form.dataset.submitting = "true";
        form.setAttribute("aria-busy", "true");
        form.querySelectorAll("button").forEach(button => { button.disabled = true; });
    });
});
window.addEventListener("pageshow", () => {
    document.querySelectorAll("[data-lock-submit]").forEach(form => {
        delete form.dataset.submitting;
        form.removeAttribute("aria-busy");
        form.querySelectorAll("button").forEach(button => { button.disabled = false; });
    });
});

const toggle = document.querySelector("[data-menu-toggle]");
const menu = document.getElementById("mobile-menu");
function closeMenu() {
    if (!toggle || !menu) return;
    menu.hidden = true;
    toggle.setAttribute("aria-expanded", "false");
    toggle.setAttribute("aria-label", "Цэс нээх");
}
toggle?.addEventListener("click", () => {
    const open = toggle.getAttribute("aria-expanded") !== "true";
    toggle.setAttribute("aria-expanded", String(open));
    toggle.setAttribute("aria-label", open ? "Цэс хаах" : "Цэс нээх");
    menu.hidden = !open;
});
document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && menu && !menu.hidden) {
        closeMenu();
        toggle.focus();
    }
});
window.matchMedia("(min-width: 901px)").addEventListener("change", (event) => {
    if (event.matches) closeMenu();
});
const filters = document.querySelector(".filters");
if (filters && window.matchMedia("(max-width: 640px)").matches)
    filters.open = false;
document.querySelectorAll("[data-auto-submit]").forEach((select) => {
    select.addEventListener("change", () => select.form.requestSubmit());
});
document.querySelectorAll(".cart-quantity-form").forEach((form) => {
    const input = form.querySelector('input[name="quantity"]');
    const original = input.value;
    let timer;
    let submitting = false;
    form.querySelector('[type="submit"]').hidden = true;

    const scheduleUpdate = () => {
        clearTimeout(timer);
        if (submitting || input.value === original) return;
        timer = setTimeout(() => {
            if (input.reportValidity()) form.requestSubmit();
        }, 500);
    };

    input.addEventListener("input", scheduleUpdate);
    input.addEventListener("change", scheduleUpdate);
    form.addEventListener("submit", (event) => {
        clearTimeout(timer);
        if (submitting) {
            event.preventDefault();
            return;
        }
        submitting = true;
        form.setAttribute("aria-busy", "true");
    });
});

document.querySelectorAll("[data-quantity-step]").forEach((button) => {
    button.addEventListener("click", () => {
        const input = button
            .closest(".quantity-control")
            .querySelector("input");
        const value = Number.parseInt(input.value, 10) || 1;
        input.value = String(
            Math.max(
                Number(input.min),
                Math.min(
                    Number(input.max),
                    value + Number(button.dataset.quantityStep),
                ),
            ),
        );
        input.dispatchEvent(new Event("change", { bubbles: true }));
    });
});
document.querySelectorAll("[data-gallery-src]").forEach((button) => {
    button.addEventListener("click", () => {
        const image = document.getElementById("main-product-image");
        image.src = button.dataset.gallerySrc;
        image.alt = button.dataset.galleryAlt;
        document
            .querySelectorAll("[data-gallery-src]")
            .forEach((thumbnail) =>
                thumbnail.setAttribute(
                    "aria-pressed",
                    String(thumbnail === button),
                ),
            );
    });
});
function fallback(image) {
    if (
        image.dataset.imageFallback &&
        image.src !==
            new URL(image.dataset.imageFallback, document.baseURI).href
    ) {
        image.src = image.dataset.imageFallback;
    } else if (image.hasAttribute("data-brand-fallback")) {
        image.hidden = true;
        image.nextElementSibling.hidden = false;
    }
}
document
    .querySelectorAll("img[data-image-fallback], img[data-brand-fallback]")
    .forEach((image) => {
        image.addEventListener("error", () => fallback(image));
        if (image.complete && image.naturalWidth === 0) fallback(image);
    });
