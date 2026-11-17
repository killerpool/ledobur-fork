// Сценарии страницы на заглушке DOM: выбор конфигурации, отправка заказа и отзыва, цели Метрики.
const test = require("node:test");
const assert = require("node:assert/strict");

function element(id, attributes) {
    const listeners = {};
    const classes = new Set();
    const node = {
        id: id,
        value: "",
        textContent: "",
        style: {},
        attributes: Object.assign({}, attributes),
        listeners: listeners,
        classList: {
            add(name) { classes.add(name); },
            remove(name) { classes.delete(name); },
            contains(name) { return classes.has(name); }
        },
        getAttribute(name) { return Object.prototype.hasOwnProperty.call(node.attributes, name) ? node.attributes[name] : null; },
        setAttribute(name, value) { node.attributes[name] = value; },
        addEventListener(type, handler) { (listeners[type] = listeners[type] || []).push(handler); },
        fire(type) { (listeners[type] || []).forEach((handler) => handler.call(node, { target: node })); },
        clicks: 0,
        click() { node.clicks++; },
        checkValidity() { return node.valid !== false; },
        submit() { node.submitted = true; },
        valid: true,
        submitted: false
    };
    return node;
}

function setup(rows) {
    const byId = {};
    const document = {
        listeners: {},
        getElementById(id) { return byId[id] || null; },
        querySelectorAll(selector) { return selector === "#productConfigTable tbody tr" ? rows : []; },
        querySelector(selector) { return selector.includes("table-active") ? rows.find((r) => r.classList.contains("table-active")) || null : null; },
        getElementsByClassName() { return []; },
        addEventListener(type, handler) { (document.listeners[type] = document.listeners[type] || []).push(handler); }
    };
    const calls = { ym: [], history: [], dataLayer: [] };
    global.document = document;
    global.history = { replaceState: (...args) => calls.history.push(args) };
    global.window = { addEventListener() {}, SHOP: { metricaId: 777 }, location: { search: "?name=sport" }, history: global.history, dataLayer: calls.dataLayer };
    global.ym = (...args) => calls.ym.push(args);
    global.$ = () => ({ val(v) { calls.amount = v; } });
    global.URLSearchParams = URLSearchParams;
    return { byId, calls };
}

function freshApp() {
    delete require.cache[require.resolve("../../static/app.js")];
    return require("../../static/app.js");
}

function configRow(attrs) {
    return element("row", Object.assign({ "data-d": attrs["data-diameter"], "data-mod": "base" }, attrs));
}

test("choosing a configuration updates the price, the modal and the order text", () => {
    const rows = [
        configRow({ "data-price": "20000", "data-mode": "", "data-diameter": "130", "data-sku": "SPT-130", "data-name": "Спорт 130" }),
        configRow({ "data-price": "22000", "data-mode": "Тонар & Неро", "data-diameter": "150", "data-sku": "SPT-150", "data-name": "Спорт 150" })
    ];
    const { byId, calls } = setup(rows);
    for (const id of ["productPriceLabel", "productConfigDropdown", "modalOrderPrice", "modalOrderConfigCode", "modalOrderConfigMode", "modalOrderConfigPrice", "modalOrderTitle", "modalOrderSku", "productTitleDiameter"]) {
        byId[id] = element(id);
    }
    byId.modalOrderProduct = element("modalOrderProduct", { "data-displayname": "Спорт" });
    const app = freshApp();
    app.initProductConfig();

    rows[1].fire("click");
    assert.equal(byId.productPriceLabel.textContent, "22 000 ₽");
    assert.equal(byId.modalOrderPrice.value, "22000");
    assert.equal(byId.modalOrderSku.value, "SPT-150");
    assert.equal(byId.productConfigDropdown.textContent, "150 мм, Тонар & Неро", "an ampersand in the mode is shown as is");
    assert.equal(byId.modalOrderConfigMode.textContent, ", Тонар & Неро");
    assert.equal(byId.modalOrderConfigCode.textContent, "на 150 мм");
    assert.equal(byId.modalOrderConfigPrice.textContent, "22 000 ₽");
    assert.equal(byId.modalOrderProduct.value, "Ледобур титановый на 150 мм - Спорт");
    assert.equal(byId.productTitleDiameter.textContent, "на 150 мм");
    assert.ok(rows[1].classList.contains("table-active"));
    assert.ok(!rows[0].classList.contains("table-active"));
    assert.equal(byId.productConfigDropdown.clicks, 1, "the dropdown closes");
    assert.equal(calls.history[0][2], "?name=sport&d=150", "the address reflects the choice");
});

test("the rotation chosen on the page goes into the order text", () => {
    const rows = [
        configRow({ "data-price": "20000", "data-mode": "", "data-diameter": "130", "data-sku": "SPT-130", "data-rotation": "левого вращения", "data-name": "Спорт 130" }),
        configRow({ "data-price": "21000", "data-mode": "Правое вращение", "data-diameter": "130", "data-sku": "SPT-130-R", "data-rotation": "правого вращения", "data-name": "Спорт 130 R" })
    ];
    const { byId } = setup(rows);
    for (const id of ["productPriceLabel", "productConfigDropdown", "modalOrderPrice", "modalOrderConfigCode", "modalOrderConfigMode"]) {
        byId[id] = element(id);
    }
    byId.modalOrderProduct = element("modalOrderProduct", { "data-displayname": "\"Спорт\"" });
    freshApp().initProductConfig();
    rows[0].fire("click");
    assert.equal(byId.modalOrderProduct.value, "Ледобур титановый на 130 мм - \"Спорт\", левого вращения");
    rows[1].fire("click");
    assert.equal(byId.modalOrderProduct.value, "Ледобур титановый на 130 мм - \"Спорт\", правого вращения");
});

test("no separator comma in the order dialog when the configuration has no mode", () => {
    const rows = [configRow({ "data-price": "20000", "data-mode": "", "data-diameter": "100", "data-sku": "S", "data-name": "С" })];
    const { byId } = setup(rows);
    for (const id of ["productPriceLabel", "productConfigDropdown", "modalOrderPrice", "modalOrderConfigCode", "modalOrderConfigMode"]) {
        byId[id] = element(id);
    }
    byId.modalOrderProduct = element("modalOrderProduct", { "data-displayname": "Спорт" });
    freshApp().initProductConfig();
    rows[0].fire("click");
    assert.equal(byId.modalOrderConfigMode.textContent, "");
});

test("auger products put only the chosen head and modification into the order", () => {
    const rows = [configRow({ "data-price": "9000", "data-mode": "Mora Nova System", "data-diameter": "130", "data-sku": "SCH-M-130", "data-name": "Шнек" })];
    const { byId } = setup(rows);
    for (const id of ["productPriceLabel", "productConfigDropdown", "modalOrderPrice", "modalOrderTitle"]) {
        byId[id] = element(id);
    }
    byId.modalOrderProduct = element("modalOrderProduct", { "data-order-kind": "auger-head", "data-order-head": "" });
    freshApp().initProductConfig();
    rows[0].fire("click");
    assert.equal(byId.modalOrderProduct.value, "Шнек титановый на 130 мм под головку Mora Nova System");
    assert.equal(byId.modalOrderTitle.textContent, byId.modalOrderProduct.value);
});

test("updateConfigUrl keeps mod only when it is not the base", () => {
    const { calls } = setup([]);
    const app = freshApp();
    app.updateConfigUrl(element("r", { "data-d": "130", "data-mod": "left" }));
    app.updateConfigUrl(element("r", { "data-d": "110", "data-mod": "base" }));
    assert.equal(calls.history[0][2], "?name=sport&d=130&mod=left");
    assert.equal(calls.history[1][2], "?name=sport&d=110");
});

test("updateConfigUrl does nothing without a product name", () => {
    const { calls } = setup([]);
    global.window.location.search = "";
    freshApp().updateConfigUrl(element("r", { "data-d": "130", "data-mod": "base" }));
    assert.equal(calls.history.length, 0);
});

test("order form: a link blocks the submit and shows the error", () => {
    const { byId, calls } = setup([]);
    for (const id of ["modalOrderCancel", "modalOrderSubmit", "modalOrderEmail", "modalOrderComment", "modalOrderForm", "modalOrderName", "modalOrderPrice", "modalOrderAmount", "modalOrderPhone"]) {
        byId[id] = element(id);
    }
    byId.modalOrderPrice.value = "20000";
    freshApp().initOrderSubmit();

    byId.modalOrderComment.value = "http://spam.ru";
    byId.modalOrderSubmit.fire("click");
    assert.ok(byId.modalOrderComment.classList.contains("is-invalid"));
    assert.equal(byId.modalOrderForm.submitted, false);

    byId.modalOrderComment.value = "";
    byId.modalOrderName.value = "www.spam.ru";
    byId.modalOrderSubmit.fire("click");
    assert.ok(byId.modalOrderName.classList.contains("is-invalid"));

    byId.modalOrderName.value = "";
    byId.modalOrderPhone.value = "shop.ru";
    byId.modalOrderSubmit.fire("click");
    assert.ok(byId.modalOrderPhone.classList.contains("is-invalid"));
    assert.equal(byId.modalOrderForm.submitted, false);
    assert.equal(calls.ym.length, 0);
});

test("order form: a normal order is submitted and counted as a goal", () => {
    const { byId, calls } = setup([]);
    for (const id of ["modalOrderCancel", "modalOrderSubmit", "modalOrderEmail", "modalOrderComment", "modalOrderForm", "modalOrderName", "modalOrderPrice", "modalOrderAmount", "modalOrderPhone"]) {
        byId[id] = element(id);
    }
    byId.modalOrderPrice.value = "20000";
    byId.modalOrderComment.value = "Длина шнека 1.5 м, пишите ivan@mail.ru";
    byId.modalOrderPhone.value = "+7 912.857.17.28";
    freshApp().initOrderSubmit();
    byId.modalOrderSubmit.fire("click");
    assert.equal(byId.modalOrderForm.submitted, true);
    assert.deepEqual(calls.ym[0], [777, "reachGoal", "OrderSubmit", { order_price: "20000", currency: "RUB" }]);
});

test("order form: an invalid form is not submitted", () => {
    const { byId } = setup([]);
    for (const id of ["modalOrderCancel", "modalOrderSubmit", "modalOrderEmail", "modalOrderComment", "modalOrderForm", "modalOrderName", "modalOrderPrice", "modalOrderAmount", "modalOrderPhone"]) {
        byId[id] = element(id);
    }
    byId.modalOrderForm.valid = false;
    freshApp().initOrderSubmit();
    byId.modalOrderSubmit.fire("click");
    assert.equal(byId.modalOrderForm.submitted, false);
});

test("order form: cancel clears the fields (comment becomes empty, not the string null)", () => {
    const { byId, calls } = setup([]);
    for (const id of ["modalOrderCancel", "modalOrderSubmit", "modalOrderEmail", "modalOrderComment", "modalOrderForm", "modalOrderName", "modalOrderPrice", "modalOrderAmount", "modalOrderPhone"]) {
        byId[id] = element(id);
    }
    byId.modalOrderEmail.value = "a@b.ru";
    byId.modalOrderComment.value = "text";
    byId.modalOrderName.value = "Иван";
    byId.modalOrderPhone.value = "123";
    freshApp().initOrderSubmit();
    byId.modalOrderCancel.fire("click");
    assert.equal(byId.modalOrderEmail.value, "");
    assert.equal(byId.modalOrderComment.value, "");
    assert.equal(byId.modalOrderName.value, "");
    assert.equal(byId.modalOrderPhone.value, "");
    assert.equal(calls.amount, 1);
});

test("review form: links are blocked, a normal review is submitted", () => {
    const { byId } = setup([]);
    for (const id of ["modalReviewCancel", "modalReviewSubmit", "modalReviewComment", "modalReviewForm", "modalReviewName", "modalReviewProduct", "modalReviewValue"]) {
        byId[id] = element(id);
    }
    freshApp().initReviewSubmit();
    byId.modalReviewComment.value = "заходи на shop.ru";
    byId.modalReviewSubmit.fire("click");
    assert.ok(byId.modalReviewComment.classList.contains("is-invalid"));
    byId.modalReviewComment.value = "Хорошо";
    byId.modalReviewName.value = "http://x.ru";
    byId.modalReviewSubmit.fire("click");
    assert.ok(byId.modalReviewName.classList.contains("is-invalid"));
    assert.equal(byId.modalReviewForm.submitted, false);
    byId.modalReviewName.value = "Пётр";
    byId.modalReviewSubmit.fire("click");
    assert.equal(byId.modalReviewForm.submitted, true);
    byId.modalReviewName.value = "x";
    byId.modalReviewCancel.fire("click");
    assert.equal(byId.modalReviewName.value, "");
    assert.equal(byId.modalReviewComment.value, "");
    assert.equal(byId.modalReviewValue.value, "5");
});

test("e-commerce: opening the order modal pushes the selected item", () => {
    const active = configRow({ "data-price": "20000", "data-mode": "", "data-diameter": "130", "data-sku": "SPT-130", "data-name": "Спорт 130" });
    active.classList.add("table-active");
    const { byId, calls } = setup([active]);
    byId.orderOpenButton = element("orderOpenButton", { "data-brand": "Титан-М", "data-category": "Ледобуры" });
    freshApp().initEcommerce();
    byId.orderOpenButton.fire("click");
    const pushed = calls.dataLayer[0].ecommerce;
    assert.equal(pushed.currencyCode, "RUB");
    assert.deepEqual(pushed.add.products[0], { id: "SPT-130", name: "Спорт 130", price: 20000, brand: "Титан-М", category: "Ледобуры", variant: "130 мм", quantity: 1 });
});

test("e-commerce does nothing on pages without an order button", () => {
    setup([]);
    freshApp().initEcommerce();
});

test("contact links are counted as Metrica goals", () => {
    const { calls } = setup([]);
    const app = freshApp();
    app.initContactGoals();
    const click = (href) => document.listeners.click.forEach((handler) => handler({ target: { closest() { return href === null ? null : { getAttribute() { return href; } }; } } }));
    click("tel:+70000000000");
    click("mailto:a@b.ru");
    click("/product");
    click(null);
    assert.deepEqual(calls.ym.map((call) => call[2]), ["PhoneClick", "EmailClick"]);
});

test("reachGoal never throws when Metrica is missing", () => {
    setup([]);
    global.ym = undefined;
    const errors = [];
    const original = console.error;
    console.error = (e) => errors.push(e);
    try {
        freshApp().reachGoal("X");
    } finally {
        console.error = original;
    }
    assert.equal(errors.length, 1);
});
