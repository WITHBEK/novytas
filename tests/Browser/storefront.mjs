import { spawn } from "node:child_process";
import { randomBytes } from "node:crypto";
import { createServer } from "node:net";
import { existsSync } from "node:fs";
import { mkdtemp, readFile, mkdir, writeFile, rm } from "node:fs/promises";
import { tmpdir } from "node:os";
import { join, resolve, dirname, basename } from "node:path";
import assert from "node:assert/strict";

const widths = [320, 375, 768, 1024, 1440];
const temporary = await mkdtemp(join(tmpdir(), "novytas-storefront-ui-"));
const database = join(temporary, "browser.sqlite");
const profile = join(temporary, "chromium");
// UI_THEME=dark reruns the same checks with the OS dark preference and keeps its screenshots apart.
const dark = process.env.UI_THEME === "dark";
const output = resolve("storage/app/ui-checks" + (dark ? "-dark" : ""));
const php = process.env.PHP_BINARY || (process.platform === "win32"
    ? join(process.env.USERPROFILE, ".config/herd/bin/php84/php.exe") : "php");
const chrome = process.env.CHROME_PATH || [
    "C:/Program Files/Google/Chrome/Application/chrome.exe",
    "C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe",
    "/usr/bin/chromium",
    "/usr/bin/google-chrome",
].find(existsSync);
const sleep = ms => new Promise(done => setTimeout(done, ms));
const portProbe = createServer();
await new Promise(done => portProbe.listen(0, "127.0.0.1", done));
const appPort = portProbe.address().port;
await new Promise(done => portProbe.close(done));
const origin = "http://127.0.0.1:" + appPort;
const env = {
    ...process.env,
    APP_ENV: "testing", APP_DEBUG: "false", APP_URL: origin,
    APP_KEY: "base64:" + randomBytes(32).toString("base64"),
    APP_CONFIG_CACHE: join(temporary, "config.php"),
    DB_CONNECTION: "sqlite", DB_DATABASE: database, DB_URL: "",
    SESSION_DRIVER: "database", SESSION_COOKIE: "novytas_storefront_browser",
    SESSION_SECURE_COOKIE: "false", SESSION_DOMAIN: "", CACHE_STORE: "array",
    PAYMENT_DRIVER: "fake", QPAY_CLIENT_ID: "", QPAY_CLIENT_SECRET: "",
    QPAY_INVOICE_CODE: "", QPAY_CALLBACK_URL: "",
};
let server, browser, socket;
const fixture = async (mode = "seed") => {
    const process = spawn(php, ["tests/Browser/storefront-fixture.php", mode], { env, windowsHide: true });
    let stdout = "", stderr = "";
    process.stdout.on("data", data => stdout += data);
    process.stderr.on("data", data => stderr += data);
    const code = await new Promise((done, fail) => {
        process.on("exit", done);
        process.on("error", fail);
    });
    assert.equal(code, 0, stderr || stdout);
    return JSON.parse(stdout);
};

try {
    assert(chrome, "Set CHROME_PATH to an installed Chromium browser.");
    await mkdir(output, { recursive: true });
    await mkdir(profile);
    await writeFile(database, "");
    assert.equal((await fixture()).products, 12);
    server = spawn(php, ["-S", "127.0.0.1:" + appPort,
        resolve("tests/Browser/storefront-server.php")],
        { cwd: resolve("public"), env, windowsHide: true, stdio: "ignore" });
    let serverReady = false;
    for (let attempt = 0; attempt < 100; attempt++) {
        try { if ((await fetch(origin + "/up")).ok) { serverReady = true; break; } } catch {}
        await sleep(100);
    }
    assert(serverReady, "Isolated PHP server did not start.");
    browser = spawn(chrome, ["--headless=new", "--disable-gpu", "--no-first-run",
        "--no-default-browser-check", "--remote-debugging-port=0",
        "--user-data-dir=" + profile, "about:blank"],
        { windowsHide: true, stdio: "ignore" });
    let port;
    for (let attempt = 0; attempt < 100; attempt++) {
        try { port = (await readFile(join(profile, "DevToolsActivePort"), "utf8")).split("\n")[0]; break; } catch {}
        await sleep(100);
    }
    assert(port, "Browser did not start.");
    const targets = await (await fetch("http://127.0.0.1:" + port + "/json")).json();
    socket = new WebSocket(targets.find(target => target.type === "page").webSocketDebuggerUrl);
    await new Promise((done, fail) => { socket.onopen = done; socket.onerror = fail; });
    let sequence = 0;
    const pending = new Map();
    const errors = [];
    const failedResponses = [];
    socket.onmessage = ({ data }) => {
        const message = JSON.parse(data);
        if (message.id && pending.has(message.id)) {
            const entry = pending.get(message.id);
            pending.delete(message.id);
            clearTimeout(entry.timer);
            message.error ? entry.reject(new Error(JSON.stringify(message.error))) : entry.resolve(message.result);
        }
        if (message.method === "Runtime.exceptionThrown") errors.push(message.params.exceptionDetails.text);
        if (message.method === "Network.responseReceived" && message.params.response.status >= 400) {
            failedResponses.push({ url: message.params.response.url, status: message.params.response.status });
        }
    };
    const call = (method, params = {}) => new Promise((resolve, reject) => {
        const id = ++sequence;
        const timer = setTimeout(() => { pending.delete(id); reject(new Error("CDP timeout: " + method)); }, 15000);
        pending.set(id, { resolve, reject, timer });
        socket.send(JSON.stringify({ id, method, params }));
    });
    const evaluate = async expression => {
        const result = await call("Runtime.evaluate", { expression, returnByValue: true, awaitPromise: true });
        assert(!result.exceptionDetails, JSON.stringify(result.exceptionDetails));
        return result.result.value;
    };
    const until = async expression => {
        for (let attempt = 0; attempt < 100; attempt++) {
            if (await evaluate(expression)) return;
            await sleep(100);
        }
        throw new Error("Timed out: " + expression);
    };
    const settle = async () => {
        await until('document.readyState === "complete" && !!document.querySelector(".site-footer")');
        await evaluate("document.fonts.ready.then(() => true)");
        await evaluate('Promise.all([...document.images].map(image => { image.loading="eager"; return image.decode().catch(() => {}); })).then(() => true)');
        await sleep(50);
    };
    const go = async (path, expected = path) => {
        await call("Page.navigate", { url: origin + path });
        await until("location.href === " + JSON.stringify(origin + expected) + ' && document.readyState === "complete"');
        await settle();
    };
    const viewport = width => call("Emulation.setDeviceMetricsOverride", { width, height: 1000, deviceScaleFactor: 1, mobile: false });
    const screenshot = async (label, width) => {
        const { cssContentSize } = await call("Page.getLayoutMetrics");
        const shot = await call("Page.captureScreenshot", { format: "png", captureBeyondViewport: true,
            clip: { x: 0, y: 0, width: cssContentSize.width, height: cssContentSize.height, scale: 1 } });
        await writeFile(join(output, label + "-" + width + ".png"), Buffer.from(shot.data, "base64"));
    };
    const checked = [];
    const inspect = async (label, width) => {
        const result = await evaluate(`({
            width:innerWidth, scroll:document.documentElement.scrollWidth,
            broken:[...document.images].filter(image=>!image.hidden && image.complete && image.naturalWidth===0).length,
            overflow:[...document.querySelectorAll("body *")].filter(element=>{
                const style=getComputedStyle(element), rect=element.getBoundingClientRect();
                return style.position!=="fixed" && rect.width>0 && rect.right>innerWidth+1;
            }).slice(0,8).map(element=>({tag:element.tagName,class:element.className})),
        })`);
        if (result.scroll > width || result.broken) await screenshot("failed-" + label, width);
        assert(result.scroll <= width, JSON.stringify({ label, width, ...result }));
        assert.equal(result.broken, 0, "Broken image: " + label);
        checked.push({ label, width });
        if ([375, 1440].includes(width) || label === "home") await screenshot(label, width);
    };
    const responsive = async label => {
        for (const width of widths) {
            await viewport(width);
            await settle();
            await inspect(label, width);
        }
    };
    await call("Page.enable");
    await call("Emulation.setEmulatedMedia", { features: [{ name: "prefers-color-scheme", value: dark ? "dark" : "light" }] });
    await call("Runtime.enable");
    await call("Network.enable");
    for (const width of widths) {
        await viewport(width);
        for (const [label, path] of [["home", "/"], ["catalog", "/products"],
            ["product", "/products/patient-monitor"], ["empty-cart", "/cart"],
            ["about", "/about"], ["news", "/news"], ["contact", "/contact"], ["login", "/login"], ["register", "/register"]]) {
            await go(path);
            await inspect(label, width);
        }
        await go("/checkout", "/login");
        assert(await evaluate('!!document.querySelector(".auth-form")'), "Guests are asked to sign in before checkout");
    }

    await viewport(1440);
    await go("/");
    const pill = () => evaluate('(() => { const i = document.querySelector(".nav-indicator"); return [i.style.opacity, i.style.transform, i.style.width].join("|"); })()');
    const resting = await pill();
    assert(resting.startsWith("1|"), "Nav pill must rest under the current page");
    const target = JSON.parse(await evaluate('JSON.stringify(document.querySelectorAll(".desktop-nav a")[2].getBoundingClientRect())'));
    await call("Input.dispatchMouseEvent", { type: "mouseMoved", x: target.x + target.width / 2, y: target.y + target.height / 2 });
    assert.notEqual(await pill(), resting, "Nav pill must slide to the hovered item");
    assert(await evaluate('document.querySelectorAll(".desktop-nav a")[2].classList.contains("is-lit")'));
    await call("Input.dispatchMouseEvent", { type: "mouseMoved", x: 5, y: 600 });
    assert.equal(await pill(), resting, "Nav pill must return to the current page");

    await viewport(375);
    await go("/");
    await evaluate('document.querySelector("[data-menu-toggle]").focus()');
    assert(await evaluate('document.activeElement.matches("[data-menu-toggle]")'), "Mobile menu must accept keyboard focus");
    await call("Input.dispatchKeyEvent", { type: "keyDown", key: "Enter", code: "Enter", windowsVirtualKeyCode: 13, text: "\r", unmodifiedText: "\r" });
    await call("Input.dispatchKeyEvent", { type: "keyUp", key: "Enter", code: "Enter", windowsVirtualKeyCode: 13 });
    assert.equal(await evaluate('document.querySelector("[data-menu-toggle]").getAttribute("aria-expanded")'), "true");
    await call("Input.dispatchKeyEvent", { type: "keyDown", key: "Escape", code: "Escape", windowsVirtualKeyCode: 27 });
    assert.equal(await evaluate('document.getElementById("mobile-menu").hidden'), true);
    assert(await evaluate('document.activeElement.matches("[data-menu-toggle]")'));
    assert(await evaluate('getComputedStyle(document.activeElement).outlineStyle !== "none" && parseFloat(getComputedStyle(document.activeElement).outlineWidth) > 0'));

    const initialTheme = dark ? "dark" : "light";
    const flippedTheme = dark ? "light" : "dark";
    assert.equal(await evaluate("document.documentElement.dataset.theme"), initialTheme, "Theme must follow the OS preference");
    await evaluate('document.querySelector("[data-theme-toggle]").click()');
    assert.equal(await evaluate("document.documentElement.dataset.theme"), flippedTheme);
    assert.equal(await evaluate('document.querySelector("[data-theme-toggle]").getAttribute("aria-pressed")'), String(flippedTheme === "dark"));
    await go("/");
    assert.equal(await evaluate("document.documentElement.dataset.theme"), flippedTheme, "Chosen theme must persist across pages");
    await evaluate('document.querySelector("[data-theme-toggle]").click()');
    await evaluate('localStorage.removeItem("novytas-theme")');

    await go("/register");
    assert.equal(await evaluate('document.querySelectorAll("#register-password ~ .pin-boxes input").length'), 6, "Code field must split into six boxes");
    await evaluate('document.getElementById("register-password-1").focus()');
    for (const digit of "4829157") await call("Input.insertText", { text: digit });
    assert.equal(await evaluate('document.getElementById("register-password").value'), "482915", "Boxes must fill in order and stop at six digits");
    await call("Input.dispatchKeyEvent", { type: "keyDown", key: "Backspace", code: "Backspace", windowsVirtualKeyCode: 8 });
    await call("Input.dispatchKeyEvent", { type: "keyUp", key: "Backspace", code: "Backspace", windowsVirtualKeyCode: 8 });
    assert.equal((await evaluate('document.getElementById("register-password").value')).length, 5, "Backspace must clear a digit");
    await evaluate('document.querySelector("#register-password ~ .pin-boxes").parentElement.querySelector("[data-pin-toggle]").click()');
    assert.equal(await evaluate('document.getElementById("register-password-1").type'), "text", "Eye button must reveal the code");

    await go("/products");
    assert.equal(await evaluate('document.querySelector(".filters").open'), false);
    await evaluate('document.querySelector(".filters summary").click(); document.querySelector("input[value=home-healthcare]").checked=true; document.querySelector(".filter-form").requestSubmit()');
    await until('location.search.includes("category=home-healthcare") && document.readyState === "complete"');
    assert.equal(await evaluate('document.querySelectorAll("[data-product]").length'), 4);
    await go("/products/patient-monitor");
    await evaluate('document.querySelectorAll("[data-gallery-src]")[1].click()');
    assert((await evaluate('document.getElementById("main-product-image").src')).endsWith("hero-equipment.svg"));
    assert.equal(await evaluate('document.querySelectorAll("[data-gallery-src]")[1].getAttribute("aria-pressed")'), "true");
    await evaluate('document.querySelectorAll("[data-quantity-step]")[1].click(); document.querySelector(".detail-cart-form").requestSubmit()');
    await until('!!document.querySelector(".notice-success") && document.readyState === "complete"');
    await go("/cart");
    assert.equal(await evaluate('document.querySelector(".cart-count").textContent'), "2");
    await evaluate('document.querySelectorAll(".cart-quantity-form [data-quantity-step]")[1].click()');
    await until('document.querySelector(".cart-count")?.textContent === "3" && document.readyState === "complete"');
    assert(await evaluate('document.querySelector(".summary-total").textContent.includes("7,350,000")'));
    await responsive("cart");
    await go("/checkout", "/login");
    // Placing an order needs an account: register (the code goes into the six boxes) and land on checkout.
    const registerCustomer = async (phone) => {
        await evaluate(`document.getElementById("register-name").value="Browser Customer"; document.getElementById("register-phone").value="${phone}"`);
        for (const id of ["register-password-1", "register-password-confirm-1"]) {
            await evaluate(`document.getElementById("${id}").focus()`);
            for (const digit of "482915") await call("Input.insertText", { text: digit });
        }
        await evaluate('document.querySelector(".auth-form").requestSubmit()');
        await until('document.readyState === "complete" && (location.pathname !== "/register" || !!document.querySelector(".notice-error"))');
        const landed = await evaluate('JSON.stringify({ path: location.pathname, errors: document.querySelector(".notice-error")?.textContent.trim() || null })');
        assert.equal(JSON.parse(landed).path, "/checkout", "Registration should continue to checkout: " + landed);
        await until('!!document.querySelector(".checkout-form")');
    };
    await go("/register?next=checkout");
    await registerCustomer("99112233");
    assert(await evaluate('!!document.querySelector(".checkout-form [name=checkout_token]")'));
    await responsive("checkout");
    await evaluate('document.querySelector("[name=customer_name]").value="Browser Guest Checkout"; document.querySelector("[name=phone]").value="99112233"; document.querySelector("[name=delivery_address]").value="Browser test delivery address"; document.querySelector(".checkout-form").requestSubmit()');
    await until('location.pathname.startsWith("/payment/NV-") && document.readyState === "complete" && !!document.querySelector(".payment-panel")');
    const paymentPath = await evaluate("location.pathname");
    await responsive("payment");
    let state = await fixture("state");
    assert.equal(state.payment_status, "pending");
    assert.equal(state.stock, 9);
    assert.equal(state.payment_provider, "fake_qpay");
    assert.equal(Number(state.order_total), 7350000);
    await evaluate('[...document.forms].find(form=>form.action.endsWith("/check")).requestSubmit()');
    await until('document.readyState === "complete" && !!document.querySelector(".payment-panel [role=status]") && !document.querySelector("form[aria-busy=true]")');
    assert.equal(await evaluate("location.pathname"), paymentPath);
    state = await fixture("state");
    assert.equal(state.payment_status, "pending");
    assert.equal(state.stock, 9);
    await evaluate('(()=>{const f=document.createElement("form");f.method="POST";f.action=location.pathname+"/test-paid";const t=document.createElement("input");t.type="hidden";t.name="_token";t.value=document.querySelector("input[name=_token]").value;f.append(t);document.body.append(f);f.submit();})()');
    await until('document.readyState==="complete" && (location.pathname.endsWith("/success") || !!document.querySelector(".payment-panel"))');
    await evaluate('[...document.forms].find(form=>form.action.endsWith("/check"))?.requestSubmit()');
    await until('location.pathname.endsWith("/success") && document.readyState === "complete" && !!document.querySelector(".confirmation-heading")');
    assert(await evaluate('document.body.textContent.includes("Browser Guest Checkout")'));
    assert.equal(await evaluate('document.querySelector(".cart-count")?.textContent || "0"'), "0");
    await responsive("confirmation");
    state = await fixture("state");
    assert.equal(state.order_status, "confirmed");
    assert.equal(state.payment_status, "paid");
    assert.equal(state.payment_count, 1);
    assert.equal(Number(state.payment_amount), Number(state.order_total));
    assert.equal(state.stock, 9);

    await go("/products/patient-monitor");
    await evaluate('document.querySelector(".detail-cart-form").requestSubmit()');
    await until('!!document.querySelector(".notice-success") && document.readyState === "complete"');
    await go("/cart");
    await evaluate('document.querySelector(".remove-button").click()');
    await until('!!document.querySelector(".empty-state") && document.readyState === "complete"');
    assert.equal(errors.length, 0, errors.join("\n"));
    assert.deepEqual(failedResponses, [], JSON.stringify(failedResponses));
    const report = {
        passed: true, responsivePages: checked.length, widths,
        pages: checked,
        interactions: ["keyboard mobile menu + Escape restores visible focus", "theme toggle + persistence", "nav pill follows hover", "six-box code input","mobile category filter",
            "gallery selection", "guest add/update/remove", "empty checkout redirect",
            "populated checkout", "pending manual payment check", "fake verified payment confirmation"],
        payment: { driver: "fake", status: state.payment_status, stockBefore: 12, stockAfter: state.stock },
        javascriptErrors: errors, failedResponses,
        isolation: "Temporary SQLite database; no real QPay requests",
    };
    await writeFile(join(output, "report.json"), JSON.stringify(report, null, 2));
    console.log(JSON.stringify(report));
    await call("Browser.close").catch(() => {});
} finally {
    socket?.close();
    for (const process of [server, browser]) {
        if (!process || process.exitCode !== null) continue;
        const exited = new Promise(done => process.once("exit", done));
        process.kill();
        await Promise.race([exited, sleep(1000)]);
    }
    // Only remove the exact unique temporary directory created by this harness.
    assert.equal(dirname(resolve(temporary)), resolve(tmpdir()));
    assert(basename(temporary).startsWith("novytas-storefront-ui-"));
    await rm(temporary, { recursive: true, force: true, maxRetries: 5, retryDelay: 200 });
}
