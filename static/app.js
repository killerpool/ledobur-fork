// Номер счётчика Метрики приходит с сервера (window.SHOP, см. views/footer.html).
function metricaId() {
    return window.SHOP && window.SHOP.metricaId;
}

// «21800» -> «21 800»; формат совпадает с серверным (Util::formatPrice).
function formatPrice(value) {
    return String(value).replace(/\B(?=(\d{3})+(?!\d))/g, " ");
}

// Данные строки таблицы конфигураций из её data-атрибутов (экранирует сервер, здесь строки только читаются).
function readConfigRow(row) {
    return {
        price: row.getAttribute("data-price") || "",
        mode: (row.getAttribute("data-mode") || "").trim(),
        diameter: (row.getAttribute("data-diameter") || "").trim(),
        sku: row.getAttribute("data-sku") || "",
        rotation: (row.getAttribute("data-rotation") || "").trim(),
        name: row.getAttribute("data-name") || ""
    };
}

// «130 мм, правое вращение»: подпись выбранной конфигурации.
function configLabel(config) {
    var parts = [];
    if (config.diameter !== "") {
        parts.push(config.diameter + " мм");
    }
    if (config.mode !== "") {
        parts.push(config.mode);
    }
    return parts.join(", ");
}

function reachGoal(goal, params) {
    try {
        ym(metricaId(), "reachGoal", goal, params);
    } catch (error) {
        console.error(error);
    }
}

function updateImgSrc() {
    var ATTRIBUTE = "img-defer";
    var imgDefer = document.getElementsByClassName(ATTRIBUTE);
    for (var i = 0; i < imgDefer.length; i++) {
        if (window.getComputedStyle(imgDefer[i], null).display !== "none") {
            if (imgDefer[i].getAttribute(ATTRIBUTE)) {
                var deferDest = imgDefer[i].getAttribute("defer-dest");
                switch (deferDest) {
                    case "backgroundImage":
                        imgDefer[i].setAttribute("style", 'background-image:url(' + imgDefer[i].getAttribute(ATTRIBUTE) + ');');
                        break;
                    case "poster":
                        imgDefer[i].setAttribute("poster", imgDefer[i].getAttribute(ATTRIBUTE));
                        break;
                }
            }
        }
    }
}

function initPlayer() {
    if (!document.getElementById("video")) return;
    var player = new Plyr("#video", {
        controls: ["play-large", "play", "progress", "current-time", "duration", "mute", "volume", "settings", "pip", "fullscreen"],
        settings: ["speed"],
        speed: { selected: 1, options: [0.75, 1, 1.25, 1.5, 2] },
        i18n: { play: "Смотреть", pause: "Пауза", mute: "Без звука", unmute: "Со звуком", enterFullscreen: "На весь экран", exitFullscreen: "Свернуть", settings: "Настройки", speed: "Скорость", normal: "Обычная", pip: "Картинка в картинке" },
        captions: {
            active: true
        }
    });
    window.player = player;
    // Значок длительности на обложке убираем после первого запуска.
    var figure = document.getElementById("videoPlayer");
    if (figure && player.on) {
        player.on("play", function () { figure.classList.add("is-started"); });
    }
}

function initTopButton() {
    var buttons = document.getElementsByClassName("button-scroll-top");
    for (var i = 0; i < buttons.length; i++) {
        buttons[i].addEventListener("click", function () {
            document.body.scrollTop = 0;
            document.documentElement.scrollTop = 0;
        });
    }
    if (!buttons.length) return;
    window.addEventListener("scroll", function () {
        for (var i = 0; i < buttons.length; i++) {
            buttons[i].style.opacity = document.body.scrollTop > 250 || document.documentElement.scrollTop > 250 ? 1 : 0
        }
    }, { passive: true });
}

// Адрес страницы отражает выбранную конфигурацию: ?name=...&d=...&mod=...
function updateConfigUrl(row) {
    var name = new URLSearchParams(window.location.search).get("name");
    var diameter = row.getAttribute("data-d");
    var mod = row.getAttribute("data-mod");
    if (!name || !diameter || !window.history || !history.replaceState) {
        return;
    }
    var query = "?name=" + encodeURIComponent(name) + "&d=" + encodeURIComponent(diameter);
    if (mod && mod !== "base") {
        query += "&mod=" + encodeURIComponent(mod);
    }
    history.replaceState(null, "", query);
}

// Позиция для e-commerce Метрики по выбранной строке таблицы конфигураций.
function getSelectedProductItem(button) {
    var row = document.querySelector("#productConfigTable tbody tr.table-active");
    if (!row) {
        return null;
    }
    var config = readConfigRow(row);
    return {
        id: config.sku,
        name: config.name,
        price: Number(config.price),
        brand: button.getAttribute("data-brand"),
        category: button.getAttribute("data-category"),
        variant: configLabel(config),
        quantity: 1
    };
}

function initEcommerce() {
    var orderOpenButton = document.getElementById("orderOpenButton");
    if (!orderOpenButton) return;
    orderOpenButton.addEventListener("click", function () {
        var item = getSelectedProductItem(orderOpenButton);
        if (!item) return;
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push({ ecommerce: { currencyCode: "RUB", add: { products: [item] } } });
        if (typeof gtag === "function") {
            gtag("event", "begin_checkout", {
                currency: "RUB",
                value: item.price,
                items: [{ item_id: item.id, item_name: item.name, price: item.price, item_brand: item.brand, item_category: item.category, item_variant: item.variant, quantity: 1 }]
            });
        }
    });
}

function initContactGoals() {
    document.addEventListener("click", function (event) {
        var link = event.target.closest ? event.target.closest("a[href]") : null;
        if (!link) return;
        var href = link.getAttribute("href");
        if (href.indexOf("tel:") === 0) {
            reachGoal("PhoneClick");
        } else if (href.indexOf("mailto:") === 0) {
            reachGoal("EmailClick");
        }
    });
}

function initProductConfig() {
    var productConfigRows = document.querySelectorAll("#productConfigTable tbody tr");
    var productPriceLabel = document.getElementById("productPriceLabel");
    var productConfigDropdown = document.getElementById("productConfigDropdown");
    var modalOrderProduct = document.getElementById("modalOrderProduct");
    var modalOrderPrice = document.getElementById("modalOrderPrice");
    var modalOrderConfigCode = document.getElementById("modalOrderConfigCode");
    var modalOrderConfigMode = document.getElementById("modalOrderConfigMode");
    var modalOrderConfigPrice = document.getElementById("modalOrderConfigPrice");
    var modalOrderTitle = document.getElementById("modalOrderTitle");
    var productTitleDiameter = document.getElementById("productTitleDiameter");

    for (var i = 0; i < productConfigRows.length; i++) {
        productConfigRows[i].addEventListener("click", function () {
            var config = readConfigRow(this);
            var priceLabel = formatPrice(config.price) + " ₽";
            productPriceLabel.textContent = priceLabel;
            modalOrderPrice.value = config.price;
            var modalOrderSku = document.getElementById("modalOrderSku");
            if (modalOrderSku) {
                modalOrderSku.value = config.sku;
            }
            for (var r = 0; r < productConfigRows.length; r++) {
                productConfigRows[r].classList.remove("table-active");
            }
            this.classList.add("table-active");
            updateConfigUrl(this);
            productConfigDropdown.textContent = configLabel(config);
            var shortDescription = "на " + config.diameter + " мм";
            if (productTitleDiameter) {
                productTitleDiameter.textContent = shortDescription;
            }
            var orderKind = modalOrderProduct.getAttribute("data-order-kind");
            if (orderKind) {
                // Шнеки: в заказе только выбранная головка/модификация, без общего названия товара.
                modalOrderProduct.value = orderProductForAuger(orderKind, modalOrderProduct.getAttribute("data-order-head"), config);
                // В окне заказа шнек показываем одной строкой, как в заказе.
                if (modalOrderTitle) {
                    modalOrderTitle.textContent = modalOrderProduct.value;
                }
            } else {
                modalOrderProduct.value = "Ледобур титановый " + shortDescription + " - " + modalOrderProduct.getAttribute("data-displayname") + (config.rotation ? ", " + config.rotation : "");
            }
            if (modalOrderConfigCode) {
                modalOrderConfigCode.textContent = shortDescription;
            }
            if (modalOrderConfigMode) {
                // Запятая принадлежит подписи режима: без режима её нет.
                modalOrderConfigMode.textContent = config.mode === "" ? "" : ", " + config.mode;
            }
            if (modalOrderConfigPrice) {
                modalOrderConfigPrice.textContent = priceLabel;
            }
            productConfigDropdown.click();
        });

    }
}

// Строка заказа на шнек; должна совпадать с views/buttonOrder.php.
function orderProductForAuger(orderKind, orderHead, config) {
    var tail = "";
    if (orderKind === "auger-head") {
        tail = " под головку " + config.mode;
    } else {
        if (orderHead) {
            tail = " под головку " + orderHead;
        }
        if (config.mode) {
            tail += ", " + config.mode.charAt(0).toLowerCase() + config.mode.slice(1);
        }
    }
    return "Шнек титановый на " + config.diameter + " мм" + tail;
}

function initOrderSubmit() {
    var modalOrderCancel = document.getElementById("modalOrderCancel");
    var modalOrderSubmit = document.getElementById("modalOrderSubmit");
    var modalOrderEmail = document.getElementById("modalOrderEmail");
    var modalOrderComment = document.getElementById("modalOrderComment");
    var modalOrderForm = document.getElementById("modalOrderForm");
    var modalOrderName = document.getElementById("modalOrderName");
    var modalOrderPrice = document.getElementById("modalOrderPrice");
    var modalOrderAmount = document.getElementById("modalOrderAmount");
    var modalOrderPhone = document.getElementById("modalOrderPhone");
    if (modalOrderCancel) {
        modalOrderCancel.addEventListener("click", function () {
            modalOrderEmail.value = "";
            modalOrderName.value = "";
            modalOrderPhone.value = "";
            $(modalOrderAmount).val(1);
            modalOrderComment.value = "";
        });
    }
    if (modalOrderSubmit) {
        modalOrderSubmit.addEventListener("click", function () {
            // Пометки с прошлой попытки снимаем: исправленное поле не должно оставаться красным.
            modalOrderName.classList.remove("is-invalid");
            modalOrderComment.classList.remove("is-invalid");
            modalOrderPhone.classList.remove("is-invalid");
            if (modalOrderForm.checkValidity() === true) {
                if (hasUrl(modalOrderComment.value)) {
                    modalOrderComment.classList.add("is-invalid");
                } else if (hasUrl(modalOrderName.value)) {
                    modalOrderName.classList.add("is-invalid");
                } else if (hasUrl(modalOrderPhone.value)) {
                    modalOrderPhone.classList.add("is-invalid");
                } else {
                    reachGoal("OrderSubmit", {
                        order_price: modalOrderPrice.value,
                        currency: "RUB"
                    });
                    modalOrderForm.classList.add("was-validated");
                    modalOrderForm.submit();
                }
            } else {
                // Без этого кнопка молча не срабатывала: показываем «Пожалуйста, укажите корректный E-mail»
                // и ставим курсор в первое ошибочное поле (на телефоне оно может быть за краем окна).
                modalOrderForm.classList.add("was-validated");
                var firstInvalid = modalOrderForm.querySelector ? modalOrderForm.querySelector(":invalid") : null;
                if (firstInvalid && firstInvalid.focus) {
                    firstInvalid.focus();
                }
            }
        });
    }
}

function initReviewSubmit() {
    var modalReviewCancel = document.getElementById("modalReviewCancel");
    var modalReviewSubmit = document.getElementById("modalReviewSubmit");
    var modalReviewComment = document.getElementById("modalReviewComment");
    var modalReviewForm = document.getElementById("modalReviewForm");
    var modalReviewName = document.getElementById("modalReviewName");
    var modalReviewProduct = document.getElementById("modalReviewProduct");
    var modalReviewValue = document.getElementById("modalReviewValue");
    modalReviewCancel && modalReviewCancel.addEventListener("click", function (event) {
        modalReviewName.value = "";
        modalReviewComment.value = "";
        modalReviewProduct.value = "standard";
        modalReviewValue.value = "5";
    });
    modalReviewSubmit && modalReviewSubmit.addEventListener("click", function (event) {
        if (hasUrl(modalReviewComment.value)) {
            modalReviewComment.classList.add("is-invalid");
        } else if (hasUrl(modalReviewName.value)) {
            modalReviewName.classList.add("is-invalid");
        } else if (modalReviewForm.checkValidity() === true) {
            modalReviewForm.classList.add("was-validated");
            modalReviewForm.submit();
        }
    });
}

// Ссылка в тексте: протокол, «www.» или адрес сайта в известной зоне. E-mail и десятичные дроби не считаются.
// Правило совпадает с Util::containsLink() в model/util.php (общие примеры: tests/fixtures/links.json).
var LINK_PATTERN = /https?:\/\/|(?:^|[^\p{L}\p{N}_@.-])(?:www\.|[\p{L}\p{N}-]+\.(?:ru|com|net|org|рф|su|info|biz|xyz)(?![\p{L}\p{N}_@-]))/iu;

function hasUrl(text) {
    return LINK_PATTERN.test(text);
}

// Карусели создаём сразу после разбора страницы (скрипты с defer уже выполнены), а не после загрузки
// всех картинок: на медленном мобильном интернете иначе слайды долго стоят неразмеченными.
document.addEventListener("DOMContentLoaded", function () {
    initAutoplayVideos();
    initStickyHeader();
    initReviewPagination();
});

window.addEventListener("load", function (event) {
    updateImgSrc();
    initPlayer();
    initTopButton();
    initProductConfig();
    initEcommerce();
    initContactGoals();
    initOrderSubmit();
    initReviewSubmit();
    initStickyBuy();
});

// Фоновые ролики карточек (data-autoplay, preload="none") играют, только пока видны на экране (с запасом 300px
// по вертикали, чтобы загрузка началась чуть раньше, чем карточка доедет до экрана). Скрытые копии (десктопная сетка
// на телефоне, мобильная карусель на компьютере) и слайды карусели за краем экрана ничего не скачивают, кроме
// следующего слайда: его ролик подгружается заранее, и после свайпа играет сразу.
// Вызывается после создания каруселей, чтобы клоны слайдов (loop) тоже играли.
var autoplayObserver = null;

function playMuted(video) {
    video.muted = true;
    var playing = video.play();
    if (playing && playing.catch) {
        playing.catch(function () {});
    }
}

// Ролик следующей карточки ленты начинает загружаться, пока смотрят текущую.
function preloadNextSlideVideo(video) {
    var slide = video.closest ? video.closest(".rail__item") : null;
    var next = slide ? slide.nextElementSibling : null;
    var nextVideo = next ? next.querySelector("video[data-autoplay]") : null;
    if (nextVideo && nextVideo.getAttribute("preload") === "none") {
        nextVideo.setAttribute("preload", "auto");
        if (nextVideo.readyState === 0) {
            nextVideo.load();
        }
    }
}

function initAutoplayVideos() {
    var videos = document.querySelectorAll("video[data-autoplay]");
    var connection = navigator.connection;
    if (connection && connection.saveData) return;
    if (window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    if (!("IntersectionObserver" in window)) {
        for (var k = 0; k < videos.length; k++) {
            if (videos[k].offsetParent) playMuted(videos[k]);
        }
        return;
    }
    if (!autoplayObserver) {
        autoplayObserver = new IntersectionObserver(function (entries) {
            for (var e = 0; e < entries.length; e++) {
                var video = entries[e].target;
                if (entries[e].isIntersecting) {
                    playMuted(video);
                    preloadNextSlideVideo(video);
                } else if (!video.paused) {
                    video.pause();
                }
            }
        }, { rootMargin: "300px 0px" });
    }
    for (var i = 0; i < videos.length; i++) {
        // Метка — свойство, а не атрибут: клоны слайдов (cloneNode) должны наблюдаться заново.
        if (!videos[i].autoplayObserved) {
            videos[i].autoplayObserved = true;
            autoplayObserver.observe(videos[i]);
        }
    }
}

// Тень у шапки, когда страница прокручена: шапка «прилипает» к верху экрана.
function initStickyHeader() {
    var header = document.getElementById("siteHeader");
    if (!header) return;
    var update = function () {
        header.classList.toggle("is-scrolled", (window.scrollY || document.documentElement.scrollTop) > 8);
    };
    update();
    window.addEventListener("scroll", update, { passive: true });
}

// Нижняя панель «Оформить заказ» на телефоне: появляется, когда основная кнопка ушла за верхний край экрана.
// Нажатие передаётся основной кнопке, поэтому окно заказа и цели аналитики те же.
function initStickyBuy() {
    var bar = document.getElementById("stickyBuy");
    var cta = document.getElementById("orderOpenButton");
    if (!bar || !cta) return;
    var button = document.getElementById("stickyBuyButton");
    var price = document.getElementById("stickyBuyPrice");
    var source = document.getElementById("productPriceLabel");
    document.body.classList.add("has-sticky-buy");
    button.addEventListener("click", function () { cta.click(); });
    if (source && price && "MutationObserver" in window) {
        new MutationObserver(function () { price.textContent = source.textContent; })
            .observe(source, { childList: true, characterData: true, subtree: true });
    }
    if (!("IntersectionObserver" in window)) return;
    new IntersectionObserver(function (entries) {
        var shown = !entries[0].isIntersecting && entries[0].boundingClientRect.top < 0;
        bar.classList.toggle("is-visible", shown);
        bar.setAttribute("aria-hidden", shown ? "false" : "true");
        button.tabIndex = shown ? 0 : -1;
    }).observe(cta);
}

// Постраничный вывод отзывов. Без JS видны все отзывы (их же индексируют поисковики); с JS — по 10 на странице,
// номера страниц и кнопка «Показать ещё». Ссылка /review#review-ID открывает страницу, на которой этот отзыв.
function initReviewPagination() {
    var list = document.querySelector("[data-paginate]");
    if (!list) return;
    var size = parseInt(list.getAttribute("data-paginate"), 10) || 10;
    var items = Array.prototype.filter.call(list.children, function (el) { return el.classList.contains("r-item"); });
    if (items.length <= size) return;
    var pages = Math.ceil(items.length / size);
    var params = new URLSearchParams(window.location.search);
    var page = parseInt(params.get("page"), 10) || 1;
    var target = window.location.hash.indexOf("#review-") === 0 ? document.getElementById(window.location.hash.slice(1)) : null;
    if (target && target.closest(".r-item")) {
        page = Math.floor(items.indexOf(target.closest(".r-item")) / size) + 1;
    }
    var state = { from: Math.min(Math.max(page, 1), pages), to: 0 };
    state.to = state.from;

    var nav = document.createElement("nav");
    nav.className = "pager";
    nav.setAttribute("aria-label", "Страницы отзывов");
    list.parentNode.insertBefore(nav, list.nextSibling);

    // label — строка или узел; number === null — неактивный пункт (многоточие, крайняя стрелка).
    function pageLink(label, number, extra) {
        var li = document.createElement("li");
        li.className = "page-item" + (extra || "");
        var el = document.createElement(number === null ? "span" : "a");
        el.className = "page-link";
        el.appendChild(typeof label === "string" ? document.createTextNode(label) : label);
        if (number !== null) {
            el.href = "?" + withPage(number);
            el.setAttribute("data-page", number);
            if (number === state.to && state.from === state.to) el.setAttribute("aria-current", "page");
        }
        li.appendChild(el);
        return li;
    }

    function arrow(icon, text) {
        var frag = document.createDocumentFragment();
        var svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
        svg.setAttribute("class", "icon");
        svg.setAttribute("aria-hidden", "true");
        var use = document.createElementNS("http://www.w3.org/2000/svg", "use");
        use.setAttribute("href", "/static/icons.svg?v=1#" + icon);
        svg.appendChild(use);
        var label = document.createElement("span");
        label.className = "sr-only";
        label.textContent = text;
        frag.appendChild(svg);
        frag.appendChild(label);
        return frag;
    }

    function withPage(number) {
        var q = new URLSearchParams(window.location.search);
        if (number > 1) { q.set("page", number); } else { q.delete("page"); }
        return q.toString();
    }

    function render() {
        for (var i = 0; i < items.length; i++) {
            items[i].hidden = i < (state.from - 1) * size || i >= state.to * size;
        }
        var shownTo = Math.min(state.to * size, items.length);
        var narrow = window.matchMedia && window.matchMedia("(max-width: 575.98px)").matches;
        var spread = narrow ? 1 : 2;
        while (nav.firstChild) nav.removeChild(nav.firstChild);
        var status = document.createElement("p");
        status.className = "pager__status";
        status.textContent = "Показаны " + ((state.from - 1) * size + 1) + "–" + shownTo + " из " + items.length;
        nav.appendChild(status);
        if (state.to < pages) {
            var more = document.createElement("button");
            more.type = "button";
            more.className = "btn btn-outline-primary btn-block pager__more";
            more.textContent = "Показать ещё " + Math.min(size, items.length - shownTo);
            more.addEventListener("click", function () { state.to++; render(); syncUrl(); });
            nav.appendChild(more);
        }
        var ul = document.createElement("ul");
        ul.className = "pagination";
        var current = state.to;
        ul.appendChild(pageLink(arrow("chevron-left", "Назад"), current > 1 ? current - 1 : null, current > 1 ? "" : " disabled"));
        var last = 0;
        for (var n = 1; n <= pages; n++) {
            if (n === 1 || n === pages || Math.abs(n - current) <= spread) {
                if (last && n - last > 1) ul.appendChild(pageLink("…", null, " disabled"));
                ul.appendChild(pageLink(String(n), n, n >= state.from && n <= state.to ? " active" : ""));
                last = n;
            }
        }
        ul.appendChild(pageLink(arrow("chevron-right", "Вперёд"), current < pages ? current + 1 : null, current < pages ? "" : " disabled"));
        nav.appendChild(ul);
    }

    function syncUrl() {
        if (window.history && history.replaceState) {
            var q = withPage(state.from === state.to ? state.to : state.from);
            history.replaceState(null, "", window.location.pathname + (q ? "?" + q : ""));
        }
    }

    nav.addEventListener("click", function (event) {
        var link = event.target.closest ? event.target.closest("a[data-page]") : null;
        if (!link) return;
        event.preventDefault();
        state.from = state.to = parseInt(link.getAttribute("data-page"), 10);
        render();
        syncUrl();
        var top = list.getBoundingClientRect().top + window.pageYOffset - 96;
        window.scrollTo({ top: top, behavior: "smooth" });
    });

    render();
    if (target) target.scrollIntoView();
}

// Для тестов под Node (tests/js); в браузере module не определён.
if (typeof module !== "undefined" && module.exports) {
    module.exports = {
        formatPrice: formatPrice, hasUrl: hasUrl, readConfigRow: readConfigRow, configLabel: configLabel, orderProductForAuger: orderProductForAuger,
        getSelectedProductItem: getSelectedProductItem, metricaId: metricaId, reachGoal: reachGoal, updateConfigUrl: updateConfigUrl,
        initProductConfig: initProductConfig, initOrderSubmit: initOrderSubmit, initReviewSubmit: initReviewSubmit,
        initEcommerce: initEcommerce, initContactGoals: initContactGoals
    };
}
