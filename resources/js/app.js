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


// Payment page: ask QPay on every poll whether the invoice is paid (the server calls QPay at most once
// per 10 seconds per order), so the order confirms on its own even if the callback is late or lost.
// Pauses while the tab is hidden, checks at once on return from a bank app; stops after 20 minutes.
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
        if (!document.hidden && Date.now() < stopAt) timer = setTimeout(() => check(true), delay);
    };
    document.addEventListener("visibilitychange", () => {
        if (document.hidden) clearTimeout(timer);
        else check(true); // back from the bank app
    });
    window.addEventListener("pageshow", event => { if (event.persisted) check(true); });
    schedule(4000);
}

// 6-digit code fields: split one input into six boxes (typing advances, Backspace goes back,
// pasting "123456" fills all). The original input stays in the form and receives the value.
document.querySelectorAll("[data-pin]").forEach(field => {
    const real = field.querySelector("input");
    const toggle = field.querySelector("[data-pin-toggle]");
    const label = field.querySelector("label");
    const boxes = document.createElement("div");
    boxes.className = "pin-boxes";
    boxes.setAttribute("role", "group");
    boxes.setAttribute("aria-label", label.textContent);
    const cells = Array.from({ length: 6 }, (_, index) => {
        const cell = document.createElement("input");
        Object.assign(cell, { type: "password", inputMode: "numeric", maxLength: 1, autocomplete: "off", id: `${real.id}-${index + 1}` });
        cell.setAttribute("aria-label", `${index + 1}-р орон`);
        if (real.getAttribute("aria-invalid")) cell.setAttribute("aria-invalid", "true");
        boxes.append(cell);
        return cell;
    });
    const sync = () => {
        real.value = cells.map(cell => cell.value).join("");
        cells.forEach(cell => cell.classList.toggle("filled", cell.value !== ""));
    };
    const fill = (start, digits) => {
        [...digits].slice(0, 6 - start).forEach((digit, offset) => { cells[start + offset].value = digit; });
        sync();
        cells[Math.min(start + digits.length, 5)].focus();
    };
    cells.forEach((cell, index) => {
        cell.addEventListener("input", () => {
            const digits = cell.value.replace(/\D/g, "");
            cell.value = "";
            if (digits) fill(index, digits); else sync();
        });
        cell.addEventListener("keydown", event => {
            if (event.key === "Backspace" && !cell.value && index > 0) { cells[index - 1].value = ""; cells[index - 1].focus(); sync(); event.preventDefault(); }
            if (event.key === "ArrowLeft" && index > 0) cells[index - 1].focus();
            if (event.key === "ArrowRight" && index < 5) cells[index + 1].focus();
        });
        cell.addEventListener("paste", event => {
            const digits = (event.clipboardData?.getData("text") || "").replace(/\D/g, "");
            if (digits) { event.preventDefault(); fill(index, digits); }
        });
        cell.addEventListener("focus", () => cell.select());
    });
    real.type = "hidden";
    real.after(boxes);
    label.htmlFor = cells[0].id;
    real.form?.addEventListener("submit", event => {
        const empty = cells.find(cell => !cell.value);
        if (empty) { event.preventDefault(); event.stopImmediatePropagation(); empty.focus(); }
    }, true);
    toggle?.addEventListener("click", () => {
        const show = toggle.getAttribute("aria-pressed") !== "true";
        cells.forEach(cell => { cell.type = show ? "text" : "password"; });
        toggle.setAttribute("aria-pressed", String(show));
        toggle.setAttribute("aria-label", show ? "Кодыг нуух" : "Кодыг харуулах");
    });
});
