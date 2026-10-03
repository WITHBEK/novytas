import "./theme";
const toggle = document.querySelector("[data-sidebar-toggle]");
const sidebar = document.getElementById("admin-sidebar");
function closeSidebar() {
    sidebar?.classList.remove("open");
    toggle?.setAttribute("aria-expanded", "false");
}
toggle?.addEventListener("click", () => {
    const open = sidebar.classList.toggle("open");
    toggle.setAttribute("aria-expanded", String(open));
});
document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && sidebar?.classList.contains("open")) {
        closeSidebar(); toggle.focus();
    }
});
document.addEventListener("click", (event) => {
    if (sidebar?.classList.contains("open") && !sidebar.contains(event.target) && !toggle?.contains(event.target)) closeSidebar();
});
const dialog = document.getElementById("delete-dialog");
let pendingForm;
document.querySelectorAll("form[data-confirm]").forEach(form => {
    form.addEventListener("submit", event => {
        if (form.dataset.confirmed === "true") return;
        event.preventDefault();
        pendingForm = form;
        dialog.querySelector("[data-confirm-text]").textContent = form.dataset.confirm;
        dialog.querySelector("[data-confirm-delete]").textContent = form.dataset.confirmLabel || "Устгах";
        dialog.showModal();
    });
});
dialog?.querySelector("[data-cancel-delete]").addEventListener("click", () => dialog.close());
dialog?.querySelector("[data-confirm-delete]").addEventListener("click", () => {
    if (!pendingForm) return;
    pendingForm.dataset.confirmed = "true";
    pendingForm.requestSubmit();
    dialog.close();
});
const rows = document.querySelector("[data-spec-rows]");
let nextIndex = Math.max(-1, ...[...(rows?.querySelectorAll("input[name]") || [])].map(input => Number(input.name.match(/specifications\[(\d+)\]/)?.[1] ?? -1))) + 1;
document.querySelector("[data-add-spec]")?.addEventListener("click", () => {
    const template = document.getElementById("spec-template");
    rows.insertAdjacentHTML("beforeend", template.innerHTML.replaceAll("__INDEX__", String(nextIndex++)));
    rows.lastElementChild.querySelector("input")?.focus();
});
rows?.addEventListener("click", event => {
    if (event.target.closest("[data-remove-spec]")) event.target.closest("[data-spec-row]").remove();
});
document.querySelectorAll(".admin-app img").forEach(image => {
    const fallback = () => {
        if (image.dataset.imageFallback && image.src !== new URL(image.dataset.imageFallback, document.baseURI).href) {
            image.src = image.dataset.imageFallback;
        }
    };
    image.addEventListener("error", fallback);
    if (image.complete && image.naturalWidth === 0) fallback();
});

document.querySelectorAll("[data-image-upload]").forEach(input => {
    const panel = input.closest(".image-upload-panel");
    const previews = panel.querySelector("[data-upload-previews]");
    const error = panel.querySelector("[data-upload-error]");
    const status = panel.querySelector("[data-upload-status]");
    let urls = [];
    const clearPreviews = () => {
        urls.forEach(url => URL.revokeObjectURL(url));
        urls = [];
        previews.replaceChildren();
    };
    input.addEventListener("change", () => {
        clearPreviews();
        const files = [...input.files];
        const message = files.length > 10 ? "Нэг удаа 10 хүртэл зураг сонгоно уу."
            : files.some(file => file.size > 10 * 1024 * 1024) ? "Зураг тус бүр 10MB-аас бага хэмжээтэй байх ёстой."
            : files.some(file => !["image/jpeg", "image/png", "image/webp"].includes(file.type)) ? "JPG, PNG эсвэл WebP зураг сонгоно уу." : "";
        input.setCustomValidity(message);
        input.setAttribute("aria-invalid", String(Boolean(message)));
        error.textContent = message;
        status.textContent = message ? "" : files.length ? `${files.length} зураг сонгогдлоо. Хадгалах товчийг дарж оруулна.` : "";
        if (message) return;
        files.forEach(file => {
            const figure = document.createElement("figure");
            const image = document.createElement("img");
            const caption = document.createElement("figcaption");
            const url = URL.createObjectURL(file);
            urls.push(url);
            image.src = url;
            image.alt = file.name;
            image.width = 160;
            image.height = 120;
            caption.textContent = file.name;
            figure.append(image, caption);
            previews.append(figure);
        });
    });
    window.addEventListener("pagehide", clearPreviews);
});

// Native details preserve keyboard support; position table menus outside scroll containers.
const menus = [...document.querySelectorAll('.action-menu, .profile-menu')];
function closeMenus(except = null) { menus.forEach(menu => { if (menu !== except) menu.open = false; }); }
function positionMenu(menu) {
    const popover = menu.querySelector('.action-popover');
    if (!popover) return;
    const rect = menu.querySelector('summary').getBoundingClientRect();
    popover.style.left = Math.max(12, Math.min(rect.right - popover.offsetWidth, innerWidth - popover.offsetWidth - 12)) + 'px';
    popover.style.top = Math.max(12, Math.min(rect.bottom + 6, innerHeight - popover.offsetHeight - 12)) + 'px';
}
menus.forEach(menu => {
    menu.addEventListener('toggle', () => {
        if (!menu.open) return;
        closeMenus(menu);
        positionMenu(menu);
    });
});
document.addEventListener('click', event => { if (!event.target.closest('.action-menu, .profile-menu')) closeMenus(); });
document.addEventListener('keydown', event => {
    if (event.key === 'Escape') { const opened = menus.find(menu => menu.open); closeMenus(); opened?.querySelector('summary').focus(); }
});
window.addEventListener('resize', () => { closeMenus(); if (innerWidth >= 768) closeSidebar(); });
document.addEventListener('scroll', () => menus.filter(menu => menu.open).forEach(positionMenu), true);

// Courier dashboard: tabs (remembered for this browser session) and a gentle auto-refresh so new
// orders appear without pressing anything. Without JavaScript every section simply stays visible.
const courierTabs = document.querySelector("[data-courier-tabs]");
if (courierTabs) {
    const buttons = [...courierTabs.querySelectorAll("[data-tab]")];
    const store = { get: () => { try { return sessionStorage.getItem("courier-tab"); } catch { return null; } },
        set: value => { try { sessionStorage.setItem("courier-tab", value); } catch { /* private mode */ } } };
    const select = (name, focus = false) => {
        buttons.forEach(button => {
            const on = button.dataset.tab === name;
            button.setAttribute("aria-selected", String(on));
            button.tabIndex = on ? 0 : -1;
            document.getElementById(button.getAttribute("aria-controls")).hidden = !on;
            if (on && focus) button.focus();
        });
        store.set(name);
    };
    const names = buttons.map(button => button.dataset.tab);
    const saved = store.get();
    select(names.includes(saved) ? saved : courierTabs.dataset.default);
    courierTabs.classList.add("is-ready");
    buttons.forEach(button => button.addEventListener("click", () => select(button.dataset.tab)));
    courierTabs.addEventListener("keydown", event => {
        if (!["ArrowLeft", "ArrowRight"].includes(event.key)) return;
        const current = names.indexOf(document.activeElement?.dataset.tab);
        if (current < 0) return;
        event.preventDefault();
        select(names[(current + (event.key === "ArrowRight" ? 1 : names.length - 1)) % names.length], true);
    });

    const refresh = document.querySelector("[data-courier-refresh]");
    let timer = null;
    const schedule = () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            const busy = document.hidden || document.querySelector("dialog[open], form[aria-busy=true]");
            if (busy) return schedule();
            window.location.reload();
        }, 60000);
    };
    document.addEventListener("visibilitychange", () => { if (!document.hidden) schedule(); });
    if (refresh) refresh.textContent = "Хуудас минут тутам автоматаар шинэчлэгдэнэ · " + (now => String(now.getHours()).padStart(2, "0") + ":" + String(now.getMinutes()).padStart(2, "0"))(new Date()) + "-д шинэчилсэн";
    schedule();
}
