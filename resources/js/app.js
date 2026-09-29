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

// Desktop nav: slide one pill under the hovered or focused item, and back to the current page on leave.
const navSlider = document.querySelector("[data-nav-slider]");
if (navSlider) {
    const indicator = navSlider.querySelector(".nav-indicator");
    const links = [...navSlider.querySelectorAll("a")];
    const current = navSlider.querySelector("a.active");
    const moveTo = (link, instant = false) => {
        links.forEach(item => item.classList.toggle("is-lit", item === link));
        if (!link || !link.offsetWidth) {
            indicator.style.opacity = "0";
            return;
        }
        // Appear in place (no slide in from the left edge) when it was hidden or on first paint.
        const jump = instant || indicator.style.opacity !== "1";
        if (jump) indicator.style.transition = "none";
        indicator.style.width = link.offsetWidth + "px";
        indicator.style.transform = `translateX(${link.offsetLeft}px)`;
        indicator.style.opacity = "1";
        if (jump) {
            void indicator.offsetWidth;
            indicator.style.transition = "";
        }
    };
    const resting = () => navSlider.querySelector("a.is-lit") || current;
    moveTo(current, true);
    navSlider.dataset.navReady = "";
    links.forEach(link => {
        link.addEventListener("mouseenter", () => moveTo(link));
        link.addEventListener("focus", () => moveTo(link));
    });
    navSlider.addEventListener("mouseleave", () => moveTo(current));
    navSlider.addEventListener("focusout", event => {
        if (!navSlider.contains(event.relatedTarget)) moveTo(current);
    });
    window.addEventListener("resize", () => moveTo(resting(), true));
    document.fonts?.ready.then(() => moveTo(resting(), true));
}

// "Resend code" stays disabled until the server's cooldown has passed.
document.querySelectorAll("[data-cooldown]").forEach(button => {
    let left = Number(button.dataset.cooldown) || 0;
    const label = button.textContent;
    const tick = () => {
        button.disabled = left > 0;
        button.textContent = left > 0 ? `${label} (${left})` : label;
        if (left-- > 0) setTimeout(tick, 1000);
    };
    tick();
});

// Payment page: watch for the QPay callback to mark the order paid, and ask QPay directly when the
// customer returns from a bank app. Pauses while the tab is hidden; stops after 20 minutes.
const paymentPoll = document.querySelector("[data-payment-poll]");
if (paymentPoll) {
    const url = paymentPoll.dataset.paymentPoll;
    const stopAt = Date.now() + 20 * 60 * 1000;
    let timer = null;
    let busy = false;
    const check = async (verify = false) => {
        if (busy || Date.now() > stopAt) return;
        busy = true;
        let delay = 4000;
        try {
            const response = await fetch(url + (verify ? "?verify=1" : ""), { headers: { Accept: "application/json" }, credentials: "same-origin" });
            if (response.status === 429) delay = 15000;
            if (response.ok) {
                const result = await response.json();
                if (result.paid && result.redirect) {
                    paymentPoll.textContent = "Төлбөр баталгаажлаа. Шилжүүлж байна…";
                    window.location.assign(result.redirect);
                    return;
                }
            }
        } catch {
            delay = 10000; // offline or network hiccup: keep trying, a little slower
        } finally {
            busy = false;
        }
        schedule(delay);
    };
    const schedule = delay => {
        clearTimeout(timer);
        if (!document.hidden && Date.now() < stopAt) timer = setTimeout(() => check(), delay);
    };
    document.addEventListener("visibilitychange", () => {
        if (document.hidden) clearTimeout(timer);
        else check(true); // back from the bank app
    });
    window.addEventListener("pageshow", event => { if (event.persisted) check(true); });
    schedule(4000);
}
