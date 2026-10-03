import { spawn } from "node:child_process";
import { randomBytes } from "node:crypto";
import { createServer } from "node:net";
import { existsSync } from "node:fs";
import { mkdtemp, readFile, mkdir, writeFile, rm, readdir, rmdir } from "node:fs/promises";
import { tmpdir } from "node:os";
import { join, resolve, dirname, basename } from "node:path";
import assert from "node:assert/strict";

const temporary = await mkdtemp(join(tmpdir(), "novytas-admin-ui-"));
const database = join(temporary, "browser.sqlite");
await writeFile(database, "");
const password = randomBytes(24).toString("hex");
// The admin form has no slug field; the product name is chosen so its generated slug equals this.
const uploadSlug = "browser-upload-" + randomBytes(10).toString("hex");
const uploadFile = join(temporary, "browser-upload.png");
const uploadBytes = Buffer.from("iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=", "base64");
await writeFile(uploadFile, uploadBytes);
const publicImagesRoot = resolve("storage/app/public");
const originalProductDirectories = new Set(await readdir(join(publicImagesRoot, "products")).catch(error => {
    if (error.code === "ENOENT") return [];
    throw error;
}));
const php = process.env.PHP_BINARY || (process.platform === "win32"
    ? join(process.env.USERPROFILE, ".config/herd/bin/php84/php.exe") : "php");
const portProbe = createServer();
await new Promise(done => portProbe.listen(0, "127.0.0.1", done));
const appPort = portProbe.address().port;
await new Promise(done => portProbe.close(done));
const origin = "http://127.0.0.1:" + appPort;
const env = { ...process.env, APP_ENV:"testing", APP_DEBUG:"false", APP_URL:origin,
    APP_KEY:"base64:" + randomBytes(32).toString("base64"), DB_CONNECTION:"sqlite",
    APP_CONFIG_CACHE:join(temporary,"config.php"),
    DB_DATABASE:database, DB_URL:"", SESSION_DRIVER:"database", CACHE_STORE:"array",
    SESSION_COOKIE:"novytas_browser_test", SESSION_SECURE_COOKIE:"false", SESSION_DOMAIN:"",
    PAYMENT_DRIVER:"fake", QPAY_CLIENT_ID:"", QPAY_CLIENT_SECRET:"", QPAY_INVOICE_CODE:"", QPAY_CALLBACK_URL:"",
    ADMIN_TEST_PASSWORD:password, ADMIN_UPLOAD_SLUG:uploadSlug };
const ownedUploads = async () => {
    const code = `
        $database = getenv('DB_DATABASE');
        if (getenv('APP_ENV') !== 'testing' || !str_contains($database, 'novytas-admin-ui-') || !is_file($database)) { exit(1); }
        $database = new PDO('sqlite:'.$database);
        $query = $database->prepare('SELECT product_images.path, product_images.product_id FROM product_images JOIN products ON products.id = product_images.product_id WHERE products.slug = ?');
        $query->execute([getenv('ADMIN_UPLOAD_SLUG')]);
        echo json_encode($query->fetchAll(PDO::FETCH_ASSOC));
    `;
    const child = spawn(php, ["-r", code], { env, windowsHide:true });
    let stdout = "", stderr = "";
    child.stdout.on("data", data => stdout += data);
    child.stderr.on("data", data => stderr += data);
    const status = await new Promise((done, fail) => { child.on("exit", done); child.on("error", fail); });
    assert.equal(status, 0, stderr);
    return JSON.parse(stdout);
};
const fixture = spawn(php, ["tests/Browser/admin-fixture.php"], {env, windowsHide:true});
let fixtureOutput = "", fixtureError = "";
fixture.stdout.on("data", data => fixtureOutput += data);
fixture.stderr.on("data", data => fixtureError += data);
const fixtureCode = await new Promise(done => fixture.on("exit", done));
assert.equal(fixtureCode, 0, fixtureError);
const ids = JSON.parse(fixtureOutput);
const server = spawn(php, ["-S", "127.0.0.1:" + appPort,
    resolve("tests/Browser/storefront-server.php")],
    {cwd:resolve("public"),env,windowsHide:true,stdio:"ignore"});

const chrome =
    process.env.CHROME_PATH ||
    [
        "C:/Program Files/Google/Chrome/Application/chrome.exe",
        "C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe",
        "/usr/bin/chromium",
        "/usr/bin/google-chrome",
    ].find(existsSync);
assert(chrome, "Set CHROME_PATH to an installed Chromium browser.");
const profile = await mkdtemp(join(tmpdir(), "novytas-ui-"));
// UI_THEME=dark reruns the same checks with the OS dark preference and keeps its screenshots apart.
const dark = process.env.UI_THEME === "dark";
const output = resolve("storage/app/admin-ui-checks" + (dark ? "-dark" : ""));
await mkdir(output, { recursive: true });
const browser = spawn(
    chrome,
    [
        "--headless=new",
        "--disable-gpu",
        "--no-first-run",
        "--no-default-browser-check",
        "--remote-debugging-port=0",
        "--user-data-dir=" + profile,
        "about:blank",
    ],
    { windowsHide: true, stdio: "ignore" },
);
const sleep = (ms) => new Promise((done) => setTimeout(done, ms));
let socket;
try {
    let port;
    for (let i = 0; i < 100; i++) {
        try {
            port = (
                await readFile(join(profile, "DevToolsActivePort"), "utf8")
            ).split("\n")[0];
            break;
        } catch {
            await sleep(100);
        }
    }
    assert(port, "Browser did not start.");
    const targets = await (
        await fetch("http://127.0.0.1:" + port + "/json")
    ).json();
    socket = new WebSocket(
        targets.find((target) => target.type === "page").webSocketDebuggerUrl,
    );
    await new Promise((done, fail) => {
        socket.onopen = done;
        socket.onerror = fail;
    });
    let sequence = 0;
    const pending = new Map();
    const errors = [];
    socket.onmessage = ({ data }) => {
        const message = JSON.parse(data);
        if (message.id && pending.has(message.id)) {
            const entry = pending.get(message.id);
            pending.delete(message.id);
            clearTimeout(entry.timer);
            message.error
                ? entry.reject(new Error(JSON.stringify(message.error)))
                : entry.resolve(message.result);
        }
        if (message.method === "Runtime.exceptionThrown")
            errors.push(message.params.exceptionDetails.text);
    };
    const call = (method, params = {}) =>
        new Promise((resolve, reject) => {
            const id = ++sequence;
            const timer = setTimeout(() => {
                pending.delete(id);
                reject(new Error("CDP timeout: " + method));
            }, 15000);
            pending.set(id, { resolve, reject, timer });
            socket.send(JSON.stringify({ id, method, params }));
        });
    const evaluate = async (expression) => {
        const result = await call("Runtime.evaluate", {
            expression,
            returnByValue: true,
            awaitPromise: true,
        });
        assert(
            !result.exceptionDetails,
            JSON.stringify(result.exceptionDetails),
        );
        return result.result.value;
    };
    const until = async (expression) => {
        for (let i = 0; i < 100; i++) {
            if (await evaluate(expression)) return;
            await sleep(100);
        }
        throw new Error("Timed out: " + expression);
    };
    const go = async (path) => {
        await call("Page.navigate", { url: origin + path });
        await until(
            "location.href === " +
                JSON.stringify(origin + path) +
                ' && document.readyState === "complete" && (!!document.querySelector("#admin-main") || !!document.querySelector(".site-footer"))',
        );
        await evaluate("document.fonts.ready.then(() => true)");
        await evaluate(
            'Promise.all([...document.images].map(i => { i.loading="eager"; return i.decode().catch(() => {}); })).then(() => true)',
        );
    };
    await call("Page.enable");
    await call("Emulation.setEmulatedMedia", { features: [{ name: "prefers-color-scheme", value: dark ? "dark" : "light" }] });
    await call("Runtime.enable");
    for (let attempt = 0; attempt < 100; attempt++) {
        try { if ((await fetch(origin + "/admin/login")).ok) break; } catch {}
        await sleep(100);
    }
    await go("/products/patient-monitor");
    await evaluate('document.querySelector(".detail-cart-form").requestSubmit()');
    await until('!!document.querySelector(".notice-success")');
    await go("/admin/login");
    for (const width of [375, 1440]) {
        await call("Emulation.setDeviceMetricsOverride", {width,height:1000,deviceScaleFactor:1,mobile:false});
        assert((await evaluate('document.documentElement.scrollWidth')) <= width, 'Login overflow');
        const shot = await call("Page.captureScreenshot", {format:"png",captureBeyondViewport:true});
        await writeFile(join(output,"login-"+width+".png"),Buffer.from(shot.data,"base64"));
    }
    await evaluate('document.querySelector("[name=username]").value="browser-test";document.querySelector("[name=password]").value=' + JSON.stringify(password) + ';document.querySelector(".login-card form").requestSubmit()');
    await until('location.pathname==="/admin" && document.readyState==="complete" && !!document.querySelector(".stats-grid")');
    const checked = [];
    for (const width of [320,375,768,1024,1440]) {
        await call("Emulation.setDeviceMetricsOverride", {width,height:1000,deviceScaleFactor:1,mobile:false});
        for (const path of ["/admin", "/admin/products", "/admin/products/create",
            "/admin/products/"+ids.product+"/edit", "/admin/categories", "/admin/categories/create",
            "/admin/categories/"+ids.category+"/edit", "/admin/brands", "/admin/brands/create",
            "/admin/brands/"+ids.brand+"/edit", "/admin/orders", "/admin/orders/"+ids.order, "/admin/payments", "/admin/customers", "/admin/deliveries", "/admin/couriers"]) {
            await go(path);
            const result = await evaluate('({scroll:document.documentElement.scrollWidth,broken:[...document.images].filter(i=>!i.hidden&&i.complete&&i.naturalWidth===0).length})');
            assert(result.scroll <= width, JSON.stringify({width,path,...result}));
            assert.equal(result.broken,0, path);
            assert.equal(await evaluate('document.body.textContent.includes("@include(")'),false, 'Uncompiled Blade include: '+path);
            assert.equal(await evaluate('document.body.textContent.includes("MUST-NOT-RENDER")'),false);
            checked.push({width,path});
            const shotName = {"/admin": "dashboard", "/admin/products": "products", "/admin/customers": "customers", "/admin/deliveries": "deliveries", "/admin/couriers": "couriers", ["/admin/products/"+ids.product+"/edit"]: "product-edit"}[path];
            if (shotName && (path === "/admin" || [375,1440].includes(width))) {
                const shot = await call("Page.captureScreenshot",{format:"png",captureBeyondViewport:true});
                await writeFile(join(output,shotName+"-"+width+".png"),Buffer.from(shot.data,"base64"));
            }
        }
    }
    await call("Emulation.setDeviceMetricsOverride",{width:375,height:900,deviceScaleFactor:1,mobile:false});
    await go("/admin");
    await evaluate('document.querySelector("[data-sidebar-toggle]").click()');
    assert.equal(await evaluate('document.querySelector("[data-sidebar-toggle]").getAttribute("aria-expanded")'),"true");
    await call("Input.dispatchKeyEvent",{type:"keyDown",key:"Escape",code:"Escape",windowsVirtualKeyCode:27});
    assert.equal(await evaluate('document.querySelector("[data-sidebar-toggle]").getAttribute("aria-expanded")'),"false");
    await go("/admin/products/"+ids.product+"/edit");
    await evaluate('document.querySelectorAll("[data-spec-row]").forEach(r=>r.remove());document.querySelector("[data-add-spec]").click()');
    assert.equal(await evaluate('document.querySelectorAll("[data-spec-row]").length'),1);
    await evaluate('document.querySelectorAll("[data-spec-row] input")[0].value="Browser label";document.querySelectorAll("[data-spec-row] input")[1].value="Browser value";document.querySelector("#admin-main>form").requestSubmit()');
    await until('!!document.querySelector(".notice.success") && document.readyState==="complete"');
    assert.equal(await evaluate('document.querySelectorAll("[data-spec-row]").length'),1);
    assert.equal(await evaluate('document.querySelectorAll("[data-spec-row] input")[1].value'),"Browser value");
    await go("/admin/products/create");
    assert.equal(await evaluate('document.querySelector("#admin-main>form").enctype'), "multipart/form-data");
    assert(await evaluate('document.querySelector("#product-images")?.name === "images[]"'), "Product create must offer image selection before saving");
    const { root } = await call("DOM.getDocument");
    const { nodeId } = await call("DOM.querySelector", { nodeId:root.nodeId, selector:"#product-images" });
    assert(nodeId, "Image file input is missing");
    await call("DOM.setFileInputFiles", { nodeId, files:[uploadFile] });
    await until('document.querySelector("[data-upload-previews] img")?.naturalWidth === 1');
    assert(await evaluate('document.querySelector("[data-upload-previews] img").getBoundingClientRect().width > 0'), "Selected image preview must be visible");
    assert.equal(await evaluate('document.querySelector("[data-upload-error]").textContent.trim()'), "");
    const preview = await call("Page.captureScreenshot", { format:"png", captureBeyondViewport:true });
    await writeFile(join(output,"product-create-image-preview-375.png"),Buffer.from(preview.data,"base64"));
    await evaluate('document.querySelector("[name=name_mn]").value='+JSON.stringify(uploadSlug.replaceAll("-", " "))+';document.querySelector("[name=category_id]").value='+JSON.stringify(String(ids.category))+';document.querySelector("[name=price]").value="12500";document.querySelector("[name=stock_quantity]").value="2";document.querySelector("#admin-main>form").requestSubmit()');
    await until('location.pathname.endsWith("/edit") && !!document.querySelector(".notice.success") && !!document.querySelector(".image-card img") && document.readyState === "complete"');
    const createdProductPath = await evaluate("location.pathname");
    const uploads = await ownedUploads();
    assert.equal(uploads.length, 1, "The new product must save one image");
    const uploadedImagePath = "/storage/" + uploads[0].path;
    await go(createdProductPath);
    assert.equal(await evaluate('new URL(document.querySelector(".image-card img").src).pathname'), uploadedImagePath, "Admin image must use the persisted upload rather than a fallback");
    assert.equal(await evaluate('document.querySelector(".image-card img").naturalWidth'), 1);
    await go("/products/" + uploadSlug);
    assert.equal(await evaluate('new URL(document.querySelector("#main-product-image").src).pathname'), uploadedImagePath, "Public product must show the new upload");
    assert.equal(await evaluate('document.querySelector("#main-product-image").naturalWidth'), 1);
    const uploadedProduct = await call("Page.captureScreenshot", { format:"png", captureBeyondViewport:true });
    await writeFile(join(output,"product-with-upload-375.png"),Buffer.from(uploadedProduct.data,"base64"));
    await go("/admin/categories/create");
    await evaluate('document.querySelector("[name=name_mn]").value="Browser category";document.querySelector("#admin-main>form").requestSubmit()');
    await until('location.pathname==="/admin/categories" && !!document.querySelector(".notice.success")');
    await evaluate('[...document.querySelectorAll("tbody tr")].find(r=>r.textContent.includes("Browser category")).querySelector("form[data-confirm]").requestSubmit()');
    assert.equal(await evaluate('document.querySelector("#delete-dialog").open'),true);
    await evaluate('document.querySelector("[data-cancel-delete]").click()');
    assert.equal(await evaluate('document.querySelector("#delete-dialog").open'),false);
    await evaluate('[...document.querySelectorAll("tbody tr")].find(r=>r.textContent.includes("Browser category")).querySelector("form[data-confirm]").requestSubmit();document.querySelector("[data-confirm-delete]").click()');
    await until('!document.body.textContent.includes("Browser category") && document.readyState==="complete"');
    await go("/cart");
    assert.equal(await evaluate('document.querySelector(".cart-count").textContent'),"1");
    await go("/admin");
    await evaluate('[...document.forms].find(form=>form.action.endsWith("/admin/logout")).requestSubmit()');
    await until('location.pathname==="/admin/login" && !!document.querySelector(".login-card")');
    await go("/cart");
    assert.equal(await evaluate('document.querySelector(".cart-count").textContent'),"1");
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
    await call("Page.navigate", { url: origin + "/register?next=checkout" });
    await until('location.pathname === "/register" && document.readyState === "complete" && !!document.getElementById("register-password-1")');
    await registerCustomer("95556677");
    const checkoutPages = [];
    const checkResponsive = async (label) => {
        for (const width of [320,375,768,1024,1440]) {
            await call('Emulation.setDeviceMetricsOverride',{width,height:1000,deviceScaleFactor:1,mobile:false});
            assert((await evaluate('document.documentElement.scrollWidth')) <= width, label+' overflow '+width);
            checkoutPages.push({label,width});
            if ([375,1440].includes(width)) {
                const shot=await call('Page.captureScreenshot',{format:'png',captureBeyondViewport:true});
                await writeFile(join(output,label+'-'+width+'.png'),Buffer.from(shot.data,'base64'));
            }
        }
    };
    await checkResponsive('checkout');
    await evaluate('document.querySelector("[name=customer_name]").value="Browser Guest Checkout";document.querySelector("[name=phone]").value="99-11-22-33";document.querySelector("[name=delivery_address]").value="Browser test delivery address";document.querySelector(".checkout-form").requestSubmit()');
    await until('location.pathname.startsWith("/payment/NV-") && document.readyState==="complete" && !!document.querySelector(".payment-panel")');
    const paymentPath=await evaluate('location.pathname');
    const number=paymentPath.split('/').pop();
    await checkResponsive('payment');
    await evaluate('[...document.forms].find(f=>f.action.endsWith("/check")).requestSubmit()');
    await until('!!document.querySelector(".payment-panel [role=status]") && document.readyState==="complete"');
    assert.equal(await evaluate('location.pathname'),paymentPath);
    await evaluate('(()=>{const f=document.createElement("form");f.method="POST";f.action=location.pathname+"/test-paid";const t=document.createElement("input");t.type="hidden";t.name="_token";t.value=document.querySelector("input[name=_token]").value;f.append(t);document.body.append(f);f.submit();})()');
    await until('document.readyState==="complete" && (location.pathname.endsWith("/success") || !!document.querySelector(".payment-panel"))');
    await evaluate('[...document.forms].find(form=>form.action.endsWith("/check"))?.requestSubmit()');
    await until('location.pathname.endsWith("/success") && document.readyState==="complete" && !!document.querySelector(".confirmation-heading")');
    assert(await evaluate('document.body.textContent.includes("Browser Guest Checkout")'));
    assert.equal(await evaluate('document.querySelector(".cart-count")?.textContent || "0"'),'0');
    await checkResponsive('confirmation');
    await go('/admin/login');
    await evaluate('document.querySelector("[name=username]").value="browser-test";document.querySelector("[name=password]").value=' + JSON.stringify(password) + ';document.querySelector(".login-card form").requestSubmit()');
    await until('location.pathname==="/admin" && !!document.querySelector(".stats-grid")');
    await go('/admin/orders');
    assert(await evaluate('document.body.textContent.includes('+JSON.stringify(number)+')'));
    const orderRow=await evaluate('[...document.querySelectorAll("tbody tr")].find(r=>r.textContent.includes('+JSON.stringify(number)+')).textContent');
    assert(orderRow.includes('Төлөгдсөн') && orderRow.includes('Баталгаажсан'),orderRow);
    await go('/admin/products/'+ids.product+'/edit');
    assert.equal(await evaluate('document.querySelector("[name=stock_quantity]").value'),'11');
    assert.equal(errors.length,0,errors.join("\n"));
    const report={passed:true,responsivePages:checked.length,widths:[320,375,768,1024,1440],
        interactions:["real login/logout + CSRF", "guest cart survives admin session", "mobile sidebar", "dynamic specs persisted", "product create image input + selected preview + persisted admin/public image", "delete confirmation cancel/confirm"],javascriptErrors:errors,checkoutPages,guestCheckout:"pending → verified paid/confirmed; stock 12 → 11; admin visible",
        isolation:"Temporary SQLite database; fake payments; built assets without touching public/hot; exact owned image cleanup"};
    await writeFile(join(output,"report.json"),JSON.stringify(report,null,2));
    console.log(JSON.stringify(report));
    await call("Browser.close").catch(()=>{});
} finally {
    socket?.close();
    for (const child of [server, browser]) {
        if (child.exitCode !== null) continue;
        const exited = new Promise(done => child.once("exit", done));
        child.kill();
        await Promise.race([exited, sleep(1000)]);
    }
    for (const upload of await ownedUploads()) {
        assert.match(upload.path, /^products\/[1-9]\d*\/[a-zA-Z0-9]{40}\.png$/);
        const target = resolve(publicImagesRoot, upload.path);
        const expectedDirectory = resolve(publicImagesRoot, "products", String(upload.product_id));
        assert.equal(dirname(target), expectedDirectory);
        const bytes = await readFile(target).catch(error => {
            if (error.code === "ENOENT") return null;
            throw error;
        });
        if (bytes) {
            assert(bytes.equals(uploadBytes), "Only the exact image uploaded by this isolated test may be removed");
            await rm(target);
        }
        if (!originalProductDirectories.has(String(upload.product_id))) {
            await rmdir(expectedDirectory).catch(error => {
                if (!["ENOENT", "ENOTEMPTY"].includes(error.code)) throw error;
            });
        }
    }
    // This temporary directory is uniquely created by this test process.
    assert(
        resolve(profile).startsWith(
            resolve(tmpdir()) + (process.platform === "win32" ? "\\" : "/"),
        ),
    );
    assert(profile.includes("novytas-ui-"));
    assert.equal(dirname(resolve(temporary)), resolve(tmpdir()));
    assert(basename(temporary).startsWith("novytas-admin-ui-"));
    await rm(temporary, { recursive: true, force: true, maxRetries:5, retryDelay:200 });
    await rm(profile, { recursive: true, force: true, maxRetries:5, retryDelay:200 });
}
