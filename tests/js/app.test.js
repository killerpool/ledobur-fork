// Тесты static/app.js под Node: node --test tests/js
// Браузерного окружения нет, поэтому подставляем заглушки window/document и проверяем чистые функции.
const test = require("node:test");
const assert = require("node:assert/strict");
const fs = require("node:fs");
const path = require("node:path");

global.window = { addEventListener() {}, SHOP: { metricaId: 123 } };
global.document = { addEventListener() {}, querySelector() { return null; } };

const app = require("../../static/app.js");

function row(attributes) {
    return { getAttribute(name) { return Object.prototype.hasOwnProperty.call(attributes, name) ? attributes[name] : null; } };
}

test("hasUrl agrees with the PHP rule on the shared fixtures", () => {
    const cases = JSON.parse(fs.readFileSync(path.join(__dirname, "../fixtures/links.json"), "utf8"));
    for (const item of cases) {
        assert.equal(app.hasUrl(item.text), item.link, item.text);
    }
});

test("orders that used to be rejected are accepted", () => {
    for (const text of ["Длина шнека 1.5 м", "пишите ivan@mail.ru", "Ivanov I.I.", "+7 912.857.17.28"]) {
        assert.equal(app.hasUrl(text), false, text);
    }
    assert.equal(app.hasUrl("http://x.ru"), true);
});

test("formatPrice groups thousands like Util::formatPrice", () => {
    assert.equal(app.formatPrice(21800), "21 800");
    assert.equal(app.formatPrice("999"), "999");
    assert.equal(app.formatPrice("1000000"), "1 000 000");
});

test("readConfigRow reads data attributes and trims them", () => {
    const config = app.readConfigRow(row({ "data-price": "21800", "data-mode": " Правое вращение ", "data-diameter": "130 ", "data-sku": "SPT-130", "data-name": "Ледобур" }));
    assert.deepEqual(config, { price: "21800", mode: "Правое вращение", diameter: "130", sku: "SPT-130", rotation: "", name: "Ледобур" });
});

test("readConfigRow tolerates missing attributes", () => {
    assert.deepEqual(app.readConfigRow(row({})), { price: "", mode: "", diameter: "", sku: "", rotation: "", name: "" });
});

test("a mode containing an ampersand survives (no packed price&mode&diameter string)", () => {
    const config = app.readConfigRow(row({ "data-price": "22000", "data-mode": "Тонар & Неро", "data-diameter": "150" }));
    assert.equal(config.mode, "Тонар & Неро");
    assert.equal(config.price, "22000");
    assert.equal(config.diameter, "150");
    assert.equal(app.configLabel(config), "150 мм, Тонар & Неро");
});

test("configLabel skips empty parts", () => {
    assert.equal(app.configLabel({ diameter: "130", mode: "" }), "130 мм");
    assert.equal(app.configLabel({ diameter: "", mode: "Длина 230 мм" }), "Длина 230 мм");
    assert.equal(app.configLabel({ diameter: "", mode: "" }), "");
});

test("orderProductForAuger matches views/buttonOrder.php", () => {
    const config = { diameter: "130", mode: "Правое вращение" };
    assert.equal(app.orderProductForAuger("auger", "", config), "Шнек титановый на 130 мм, правое вращение");
    assert.equal(app.orderProductForAuger("auger", "Хейнола/Рапала", config), "Шнек титановый на 130 мм под головку Хейнола/Рапала, правое вращение");
    assert.equal(app.orderProductForAuger("auger-head", "", { diameter: "110", mode: "Mora Ice" }), "Шнек титановый на 110 мм под головку Mora Ice");
    assert.equal(app.orderProductForAuger("auger", "", { diameter: "110", mode: "" }), "Шнек титановый на 110 мм");
});

test("getSelectedProductItem builds the e-commerce item from the active row", () => {
    const active = row({ "data-price": "21800", "data-mode": "", "data-diameter": "130", "data-sku": "SPT-130", "data-name": "Ледобур титановый «Спорт» 130 мм" });
    global.document.querySelector = () => active;
    const button = row({ "data-brand": "Титан-М", "data-category": "Ледобуры" });
    assert.deepEqual(app.getSelectedProductItem(button), {
        id: "SPT-130", name: "Ледобур титановый «Спорт» 130 мм", price: 21800, brand: "Титан-М", category: "Ледобуры", variant: "130 мм", quantity: 1
    });
    global.document.querySelector = () => null;
    assert.equal(app.getSelectedProductItem(button), null);
});

test("the Metrica counter id comes from window.SHOP, not from the script", () => {
    assert.equal(app.metricaId(), 123);
    assert.ok(!/61852231/.test(fs.readFileSync(path.join(__dirname, "../../static/app.js"), "utf8")));
});

test("app.js no longer parses the packed config code or writes mode with innerHTML", () => {
    const source = fs.readFileSync(path.join(__dirname, "../../static/app.js"), "utf8");
    assert.ok(!source.includes("data-value"));
    assert.ok(!source.includes("innerHTML"));
});
